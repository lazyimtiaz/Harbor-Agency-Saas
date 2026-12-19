<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\IdempotencyKey;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Policies\HarborPolicy;
use App\Services\InvoiceWriter;
use App\Services\PlanLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResourceController extends Controller
{
    public function clients(Request $request, Team $team, HarborPolicy $policy): JsonResponse
    {
        abort_unless($policy->manageClients($request->user(), $team), 403);

        $clients = Client::query()
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->orderBy($this->sort($request, ['name', 'created_at'], 'name'), $this->direction($request))
            ->paginate($this->perPage($request));

        return response()->json($clients);
    }

    public function storeClient(Request $request, Team $team, HarborPolicy $policy, PlanLimiter $limiter): JsonResponse
    {
        abort_unless($policy->manageClients($request->user(), $team), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email'],
            'company' => ['nullable', 'string', 'max:255'],
        ]);

        $client = DB::transaction(function () use ($team, $data, $limiter) {
            $limiter->assertCanAddClient($team);

            return Client::query()->create($data + ['status' => 'active']);
        });

        return response()->json($client, 201);
    }

    public function projects(Request $request, Team $team, HarborPolicy $policy): JsonResponse
    {
        abort_unless($policy->viewAgency($request->user(), $team), 403);

        $projects = Project::query()
            ->with('client:id,name')
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->orderBy($this->sort($request, ['name', 'due_on', 'created_at'], 'created_at'), $this->direction($request))
            ->paginate($this->perPage($request));

        return response()->json($projects);
    }

    public function tasks(Request $request, Team $team, HarborPolicy $policy): JsonResponse
    {
        abort_unless($policy->viewAgency($request->user(), $team), 403);

        $tasks = Task::query()
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($request->integer('project_id'), fn ($query, $projectId) => $query->where('project_id', $projectId))
            ->orderBy($this->sort($request, ['title', 'due_on', 'created_at'], 'created_at'), $this->direction($request))
            ->paginate($this->perPage($request));

        return response()->json($tasks);
    }

    public function invoices(Request $request, Team $team, HarborPolicy $policy): JsonResponse
    {
        abort_unless($policy->viewInvoices($request->user(), $team), 403);

        $invoices = Invoice::query()
            ->with('client:id,name')
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->orderBy($this->sort($request, ['number', 'created_at', 'total_cents'], 'created_at'), $this->direction($request))
            ->paginate($this->perPage($request));

        return response()->json($invoices);
    }

    public function storeInvoice(Request $request, Team $team, HarborPolicy $policy, InvoiceWriter $writer): JsonResponse
    {
        abort_unless($policy->viewInvoices($request->user(), $team), 403);

        return $this->idempotent($request, $team, function () use ($request, $team, $writer) {
            $data = $request->validate([
                'client_id' => ['required', 'integer'],
                'due_on' => ['nullable', 'date'],
                'tax_cents' => ['nullable', 'integer', 'min:0'],
                'lines' => ['required', 'array', 'min:1'],
                'lines.*.description' => ['required', 'string'],
                'lines.*.quantity' => ['required', 'integer', 'min:1'],
                'lines.*.unit_cents' => ['required', 'integer', 'min:0'],
            ]);

            $invoice = $writer->create($team, $data);

            return response()->json($invoice, 201);
        });
    }

    public function storePayment(Request $request, Team $team, Invoice $invoice, HarborPolicy $policy): JsonResponse
    {
        abort_unless($invoice->team_id === $team->id, 404);
        abort_unless($policy->viewInvoices($request->user(), $team), 403);

        return $this->idempotent($request, $team, function () use ($request, $team, $invoice) {
            $data = $request->validate([
                'amount_cents' => ['required', 'integer', 'min:1'],
                'reference' => ['nullable', 'string', 'max:255'],
            ]);

            $payment = DB::transaction(function () use ($team, $invoice, $data, $request) {
                $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

                $payment = Payment::query()->create([
                    'team_id' => $team->id,
                    'invoice_id' => $locked->id,
                    'amount_cents' => $data['amount_cents'],
                    'paid_at' => now(),
                    'reference' => $data['reference'] ?? null,
                    'idempotency_key' => $request->header('Idempotency-Key'),
                ]);

                $locked->update(['status' => 'paid', 'paid_at' => now()]);

                return $payment;
            });

            return response()->json($payment, 201);
        });
    }

    public function token(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        return response()->json([
            'token' => $user->createToken($data['device_name'])->plainTextToken,
        ]);
    }

    /**
     * @param  callable(): JsonResponse  $callback
     */
    private function idempotent(Request $request, Team $team, callable $callback): JsonResponse
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || $key === '') {
            return response()->json(['message' => 'Idempotency-Key header is required.'], 422);
        }

        $hash = hash('sha256', $request->getContent());

        return DB::transaction(function () use ($team, $key, $hash, $callback) {
            $existing = IdempotencyKey::query()
                ->where('team_id', $team->id)
                ->where('key', $key)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                abort_unless($existing->request_hash === $hash, 409, 'Idempotency key reused with a different payload.');

                return response()->json($existing->response_body, $existing->response_code ?? 200);
            }

            $response = $callback();

            IdempotencyKey::query()->create([
                'team_id' => $team->id,
                'key' => $key,
                'request_hash' => $hash,
                'response_code' => $response->getStatusCode(),
                'response_body' => $response->getData(true),
            ]);

            return $response;
        });
    }

    /**
     * @param  list<string>  $allowed
     */
    private function sort(Request $request, array $allowed, string $default): string
    {
        $sort = $request->string('sort')->toString();

        return in_array($sort, $allowed, true) ? $sort : $default;
    }

    /**
     * @return 'asc'|'desc'
     */
    private function direction(Request $request): string
    {
        return $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 15), 1), 100);
    }
}

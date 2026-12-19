<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Team;
use App\Policies\HarborPolicy;
use App\Services\PlanLimiter;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request, Team $current_team, HarborPolicy $policy): Response
    {
        abort_unless($policy->manageClients($request->user(), $current_team), 403);

        $search = $request->string('search')->toString();
        $escaped = addcslashes($search, '%_\\');

        $clients = Client::query()
            ->withCount('projects')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$escaped.'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('clients/index', [
            'clients' => $clients,
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function store(Request $request, Team $current_team, HarborPolicy $policy, PlanLimiter $limiter): RedirectResponse
    {
        abort_unless($policy->manageClients($request->user(), $current_team), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($current_team, $data, $limiter) {
            $limiter->assertCanAddClient($current_team);
            Client::query()->create($data + ['status' => 'active']);
        });

        return Toast::back('Client added.');
    }

    public function show(Request $request, Team $current_team, Client $client, HarborPolicy $policy): Response
    {
        abort_unless($policy->manageClients($request->user(), $current_team), 403);
        abort_unless($client->team_id === $current_team->id, 404);

        return Inertia::render('clients/show', [
            'client' => $client->load(['projects', 'invoices']),
        ]);
    }
}

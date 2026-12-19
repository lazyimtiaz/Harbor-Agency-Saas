<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Deliverable;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Policies\HarborPolicy;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function dashboard(Request $request, Team $current_team, HarborPolicy $policy): Response
    {
        $clientId = $policy->clientId($request->user(), $current_team);
        abort_unless($request->user()->teamRole($current_team)?->value === 'client' && $clientId, 403);

        return Inertia::render('portal/dashboard', [
            'projects' => Project::query()->where('client_id', $clientId)->withCount('tasks')->get(),
            'invoices' => Invoice::query()->where('client_id', $clientId)->latest()->get(),
        ]);
    }

    public function project(Request $request, Team $current_team, Project $project, HarborPolicy $policy): Response
    {
        abort_unless($project->team_id === $current_team->id, 404);
        abort_unless($policy->viewProject($request->user(), $project), 403);

        return Inertia::render('portal/project', [
            'project' => $project->load(['milestones', 'deliverables', 'tasks']),
        ]);
    }

    public function review(Request $request, Team $current_team, Deliverable $deliverable, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($deliverable->team_id === $current_team->id, 404);

        $project = Project::query()->withoutGlobalScopes()->findOrFail($deliverable->project_id);
        abort_unless($policy->viewProject($request->user(), $project), 403);
        abort_unless($request->user()->teamRole($current_team)?->value === 'client', 403);

        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
        ]);

        $deliverable->update([
            'status' => $data['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return Toast::back($data['status'] === 'approved' ? 'Deliverable approved.' : 'Deliverable rejected.');
    }
}

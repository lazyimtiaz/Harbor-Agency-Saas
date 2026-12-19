<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Project;
use App\Models\Team;
use App\Policies\HarborPolicy;
use App\Services\PlanLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request, Team $current_team, HarborPolicy $policy): Response
    {
        abort_unless($policy->viewAgency($request->user(), $current_team), 403);

        $projects = Project::query()
            ->with('client')
            ->when(! $policy->manageProjects($request->user(), $current_team), function ($query) use ($request) {
                $query->where(function ($inner) use ($request) {
                    $inner->whereHas('members', fn ($members) => $members->where('users.id', $request->user()->id))
                        ->orWhereHas('tasks', fn ($tasks) => $tasks->where('assignee_id', $request->user()->id));
                });
            })
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%');
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('projects/index', [
            'projects' => $projects,
            'clients' => $policy->manageProjects($request->user(), $current_team)
                ? Client::query()->orderBy('name')->get(['id', 'name'])
                : [],
            'canManage' => $policy->manageProjects($request->user(), $current_team),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function store(Request $request, Team $current_team, HarborPolicy $policy, PlanLimiter $limiter): RedirectResponse
    {
        abort_unless($policy->manageProjects($request->user(), $current_team), 403);

        $data = $request->validate([
            'client_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'budget_cents' => ['nullable', 'integer', 'min:0'],
            'cost_cents' => ['nullable', 'integer', 'min:0'],
            'due_on' => ['nullable', 'date'],
        ]);

        abort_unless(
            Client::query()->whereKey($data['client_id'])->exists(),
            404,
        );

        $project = DB::transaction(function () use ($current_team, $data, $limiter) {
            $limiter->assertCanAddProject($current_team);

            return Project::query()->create($data + ['status' => 'active']);
        });

        return to_route('projects.show', ['current_team' => $current_team, 'project' => $project]);
    }

    public function show(Request $request, Team $current_team, Project $project, HarborPolicy $policy): Response
    {
        abort_unless($project->team_id === $current_team->id, 404);
        abort_unless($policy->viewProject($request->user(), $project), 403);

        $project->load([
            'client',
            'milestones',
            'deliverables',
            'tasks' => fn ($query) => $query->with(['assignee', 'dependencies', 'comments.user'])->orderBy('position'),
        ]);

        return Inertia::render('projects/show', [
            'project' => $project,
            'members' => $current_team->members()
                ->wherePivot('role', '!=', 'client')
                ->get(['users.id', 'users.name']),
            'canManage' => $policy->manageProjects($request->user(), $current_team),
        ]);
    }
}

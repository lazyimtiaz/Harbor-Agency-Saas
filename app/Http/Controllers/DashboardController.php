<?php

namespace App\Http\Controllers;

use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Support\CurrentTeam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $email = strtolower($request->user()->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $team = app(CurrentTeam::class)->get();

        if (! $team instanceof Team) {
            $routeTeam = $request->route('current_team');
            $team = $routeTeam instanceof Team ? $routeTeam : $request->user()->currentTeam;
        }

        $role = $team ? $request->user()->teamRole($team) : null;

        if ($team && $role?->value === 'client') {
            return redirect()->route('portal.dashboard', ['current_team' => $team->slug]);
        }

        $overdueTasks = $this->visibleTasks($request, $role)
            ->where('status', '!=', 'done')
            ->whereDate('due_on', '<', now()->toDateString())
            ->orderBy('due_on')
            ->limit(8)
            ->get(['id', 'title', 'due_on', 'project_id', 'status']);

        $openTasks = $this->visibleTasks($request, $role)
            ->where('status', '!=', 'done')
            ->orderBy('due_on')
            ->limit(8)
            ->get(['id', 'title', 'due_on', 'project_id', 'status']);

        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'role' => $role?->value,
            'stats' => [
                'clients' => $team && $role !== TeamRole::Member ? Client::query()->count() : null,
                'projects' => $team ? $this->visibleProjects($request, $role)->count() : 0,
                'overdue' => $this->visibleTasks($request, $role)
                    ->where('status', '!=', 'done')
                    ->whereDate('due_on', '<', now()->toDateString())
                    ->count(),
                'open' => $this->visibleTasks($request, $role)->where('status', '!=', 'done')->count(),
            ],
            'overdueTasks' => $overdueTasks->map(fn (Task $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'due_on' => $task->due_on,
                'project' => $task->project?->name,
                'project_id' => $task->project_id,
            ]),
            'openTasks' => $openTasks->map(fn (Task $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'due_on' => $task->due_on,
                'status' => $task->status,
                'project' => $task->project?->name,
                'project_id' => $task->project_id,
            ]),
            'projects' => $this->visibleProjects($request, $role)->latest()->limit(6)->get()->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'due_on' => $project->due_on,
                'client' => $project->client?->name,
            ]),
        ]);
    }

    /**
     * @return Builder<Task>
     */
    private function visibleTasks(Request $request, ?TeamRole $role): Builder
    {
        $tasks = Task::query()->with('project:id,name');

        if ($role === TeamRole::Member) {
            $tasks->where('assignee_id', $request->user()->id);
        }

        return $tasks;
    }

    /**
     * @return Builder<Project>
     */
    private function visibleProjects(Request $request, ?TeamRole $role): Builder
    {
        $projects = Project::query()->with('client:id,name')->where('status', 'active');

        if ($role === TeamRole::Member) {
            $projects->where(function ($query) use ($request) {
                $query->whereHas('members', fn ($members) => $members->where('users.id', $request->user()->id))
                    ->orWhereHas('tasks', fn ($assigned) => $assigned->where('assignee_id', $request->user()->id));
            });
        }

        return $projects;
    }
}

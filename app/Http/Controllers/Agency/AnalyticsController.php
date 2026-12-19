<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Policies\HarborPolicy;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function show(Request $request, Team $current_team, HarborPolicy $policy): Response
    {
        abort_unless($policy->viewAnalytics($request->user(), $current_team), 403);

        $projects = Project::query()->get()->map(fn (Project $project) => [
            'id' => $project->id,
            'name' => $project->name,
            'budget_cents' => $project->budget_cents,
            'cost_cents' => $project->cost_cents,
            'profit_cents' => $project->budget_cents - $project->cost_cents,
        ]);

        $workload = Task::query()
            ->selectRaw('assignee_id, count(*) as open_tasks')
            ->where('status', '!=', 'done')
            ->whereNotNull('assignee_id')
            ->groupBy('assignee_id')
            ->with('assignee:id,name')
            ->get();

        $overdue = Task::query()
            ->with('project:id,name')
            ->where('status', '!=', 'done')
            ->whereDate('due_on', '<', now()->toDateString())
            ->orderBy('due_on')
            ->get(['id', 'title', 'due_on', 'project_id', 'assignee_id']);

        return Inertia::render('analytics/show', [
            'projects' => $projects,
            'workload' => $workload,
            'overdue' => $overdue,
        ]);
    }
}

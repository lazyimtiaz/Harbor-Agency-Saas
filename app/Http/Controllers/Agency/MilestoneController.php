<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Team;
use App\Policies\HarborPolicy;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    public function store(Request $request, Team $current_team, Project $project, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($project->team_id === $current_team->id, 404);
        abort_unless($policy->manageProjects($request->user(), $current_team), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'due_on' => ['nullable', 'date'],
        ]);

        $project->milestones()->create($data + ['team_id' => $current_team->id]);

        return Toast::back('Milestone added.');
    }

    public function complete(Request $request, Team $current_team, Milestone $milestone, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($milestone->team_id === $current_team->id, 404);
        abort_unless($policy->manageProjects($request->user(), $current_team), 403);

        $milestone->update(['completed_at' => now()]);

        return Toast::back('Milestone completed.');
    }
}

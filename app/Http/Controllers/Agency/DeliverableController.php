<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Team;
use App\Policies\HarborPolicy;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeliverableController extends Controller
{
    public function store(Request $request, Team $current_team, Project $project, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($project->team_id === $current_team->id, 404);
        abort_unless($policy->manageProjects($request->user(), $current_team), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $project->deliverables()->create($data + [
            'team_id' => $current_team->id,
            'status' => 'pending',
        ]);

        return Toast::back('Deliverable added.');
    }
}

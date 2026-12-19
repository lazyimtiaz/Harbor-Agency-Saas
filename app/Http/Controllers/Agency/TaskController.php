<?php

namespace App\Http\Controllers\Agency;

use App\Events\CommentPosted;
use App\Events\TaskUpdated;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Notifications\TaskCommentNotification;
use App\Policies\HarborPolicy;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    public function store(Request $request, Team $current_team, Project $project, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($project->team_id === $current_team->id, 404);
        abort_unless($policy->manageProjects($request->user(), $current_team), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assignee_id' => ['nullable', 'integer'],
            'milestone_id' => ['nullable', 'integer'],
            'due_on' => ['nullable', 'date'],
            'depends_on_task_id' => ['nullable', 'integer'],
        ]);

        DB::transaction(function () use ($project, $data, $current_team) {
            if (! empty($data['milestone_id'])) {
                abort_unless($project->milestones()->whereKey($data['milestone_id'])->exists(), 404);
            }

            $task = $project->tasks()->create([
                'team_id' => $current_team->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'assignee_id' => $data['assignee_id'] ?? null,
                'milestone_id' => $data['milestone_id'] ?? null,
                'due_on' => $data['due_on'] ?? null,
                'status' => 'backlog',
                'position' => $project->tasks()->count(),
            ]);

            if (! empty($data['assignee_id'])) {
                $assignable = $current_team->memberships()
                    ->where('user_id', $data['assignee_id'])
                    ->where('role', '!=', 'client')
                    ->exists();

                if (! $assignable) {
                    throw ValidationException::withMessages([
                        'assignee_id' => 'Choose a teammate from this agency.',
                    ]);
                }
            }

            if (! empty($data['depends_on_task_id'])) {
                $dependsOn = Task::query()->whereKey($data['depends_on_task_id'])->where('project_id', $project->id)->first();
                abort_unless($dependsOn !== null, 404);
                $task->dependencies()->attach($dependsOn->id, ['team_id' => $current_team->id]);
            }
        });

        return Toast::back('Task added.');
    }

    public function update(Request $request, Team $current_team, Task $task, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($task->team_id === $current_team->id, 404);
        abort_unless($policy->updateTask($request->user(), $task), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(Task::STATUSES)],
            'title' => ['sometimes', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($task, $data) {
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($data['status'] !== 'backlog') {
                $blocked = $locked->dependencies()->where('tasks.status', '!=', 'done')->exists();

                if ($blocked) {
                    throw ValidationException::withMessages([
                        'status' => 'Finish dependent tasks before moving this one.',
                    ]);
                }
            }

            $locked->update($data);
            TaskUpdated::dispatch($locked->fresh());
        });

        return Toast::back('Task moved.');
    }

    public function comment(Request $request, Team $current_team, Task $task, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($task->team_id === $current_team->id, 404);
        abort_unless($policy->updateTask($request->user(), $task), 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $comment = Comment::query()->create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        CommentPosted::dispatch($comment);

        $task->loadMissing('assignee');

        if ($task->assignee && $task->assignee->id !== $request->user()->id) {
            $task->assignee->notify(new TaskCommentNotification($task, $comment));
        }

        return Toast::back('Comment posted.');
    }
}

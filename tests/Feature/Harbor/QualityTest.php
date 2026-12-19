<?php

use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\Comment;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskCommentNotification;

test('a task cannot be assigned to someone outside the agency', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $team = $owner->currentTeam;
    $client = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Assign Client',
        'status' => 'active',
    ]);
    $project = Project::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'client_id' => $client->id,
        'name' => 'Assign Project',
        'status' => 'active',
    ]);

    $this->actingAs($owner)
        ->post("/{$team->slug}/projects/{$project->id}/tasks", [
            'title' => 'Foreign assignee',
            'assignee_id' => $outsider->id,
        ])
        ->assertSessionHasErrors('assignee_id');

    expect(Task::query()->withoutGlobalScopes()->where('project_id', $project->id)->count())->toBe(0);
});

test('creating a client flashes a confirmation', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    $this->actingAs($owner)
        ->post("/{$team->slug}/clients", ['name' => 'Flash Client'])
        ->assertRedirect()
        ->assertSessionHas('toast.message', 'Client added.');
});

test('an employee dashboard only counts assigned overdue work', function () {
    $owner = User::factory()->create();
    $employee = User::factory()->create();
    $team = $owner->currentTeam;
    $team->memberships()->create([
        'user_id' => $employee->id,
        'role' => TeamRole::Member->value,
    ]);
    $employee->update(['current_team_id' => $team->id]);

    $client = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Scope Client',
        'status' => 'active',
    ]);
    $project = Project::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'client_id' => $client->id,
        'name' => 'Scope Project',
        'status' => 'active',
    ]);
    Task::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'project_id' => $project->id,
        'title' => 'Owner overdue',
        'status' => 'backlog',
        'due_on' => now()->subDay()->toDateString(),
    ]);
    Task::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'project_id' => $project->id,
        'assignee_id' => $employee->id,
        'title' => 'Employee overdue',
        'status' => 'backlog',
        'due_on' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($employee)
        ->get("/{$team->slug}/dashboard")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('stats.overdue', 1)
            ->where('stats.clients', null)
            ->has('overdueTasks', 1)
            ->where('overdueTasks.0.title', 'Employee overdue'));
});

test('a user can mark only their own notification as read', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $team = $owner->currentTeam;
    $client = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Notice Client',
        'status' => 'active',
    ]);
    $project = Project::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'client_id' => $client->id,
        'name' => 'Notice Project',
        'status' => 'active',
    ]);
    $task = Task::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'project_id' => $project->id,
        'title' => 'Notice task',
        'status' => 'backlog',
    ]);

    $owner->notify(new TaskCommentNotification($task, new Comment([
        'body' => 'Please review',
    ])));

    $notification = $owner->unreadNotifications()->first();

    $this->actingAs($other)
        ->post("/notifications/{$notification->id}/read")
        ->assertNotFound();

    $this->actingAs($owner)
        ->post("/notifications/{$notification->id}/read")
        ->assertRedirect();

    expect($owner->fresh()->unreadNotifications)->toHaveCount(0);
});

test('invoice download shows dollar amounts', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $client = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Money Client',
        'status' => 'active',
    ]);

    $this->actingAs($owner)->post("/{$team->slug}/invoices", [
        'client_id' => $client->id,
        'lines' => [
            ['description' => 'Design', 'quantity' => 1, 'unit_cents' => 12550],
        ],
    ])->assertRedirect();

    $invoice = Invoice::query()->withoutGlobalScopes()->where('team_id', $team->id)->first();

    $response = $this->actingAs($owner)
        ->get("/{$team->slug}/invoices/{$invoice->id}/download")
        ->assertOk();

    expect($response->streamedContent())->toContain('$125.50');
});

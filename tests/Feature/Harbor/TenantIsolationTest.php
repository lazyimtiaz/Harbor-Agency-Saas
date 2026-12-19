<?php

use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;

function agencyPair(): array
{
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    $teamA = $ownerA->currentTeam;
    $teamB = $ownerB->currentTeam;

    $clientA = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $teamA->id,
        'name' => 'Alpha Client',
        'email' => 'alpha@example.com',
        'status' => 'active',
    ]);
    $clientB = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $teamB->id,
        'name' => 'Beta Client',
        'email' => 'beta@example.com',
        'status' => 'active',
    ]);

    $projectB = Project::query()->withoutGlobalScopes()->create([
        'team_id' => $teamB->id,
        'client_id' => $clientB->id,
        'name' => 'Beta Project',
        'status' => 'active',
    ]);

    $taskB = Task::query()->withoutGlobalScopes()->create([
        'team_id' => $teamB->id,
        'project_id' => $projectB->id,
        'title' => 'Secret task',
        'status' => 'backlog',
    ]);

    $invoiceB = Invoice::query()->withoutGlobalScopes()->create([
        'team_id' => $teamB->id,
        'client_id' => $clientB->id,
        'number' => 'INV-B',
        'status' => 'sent',
        'total_cents' => 1000,
    ]);

    return compact('ownerA', 'ownerB', 'teamA', 'teamB', 'clientA', 'clientB', 'projectB', 'taskB', 'invoiceB');
}

test('users cannot read another agency client project task or invoice', function () {
    $data = agencyPair();

    $this->actingAs($data['ownerA'])
        ->get('/'.$data['teamA']->slug.'/clients/'.$data['clientB']->id)
        ->assertNotFound();

    $this->actingAs($data['ownerA'])
        ->get('/'.$data['teamA']->slug.'/projects/'.$data['projectB']->id)
        ->assertNotFound();

    $this->actingAs($data['ownerA'])
        ->patch('/'.$data['teamA']->slug.'/tasks/'.$data['taskB']->id, ['status' => 'done'])
        ->assertNotFound();

    $this->actingAs($data['ownerA'])
        ->get('/'.$data['teamA']->slug.'/invoices/'.$data['invoiceB']->id.'/download')
        ->assertNotFound();
});

test('users cannot open another agency workspace url', function () {
    $data = agencyPair();

    $this->actingAs($data['ownerA'])
        ->get('/'.$data['teamB']->slug.'/clients')
        ->assertForbidden();
});

test('client portal users cannot see another client invoice', function () {
    $data = agencyPair();
    $clientUser = User::factory()->create();
    $data['teamA']->members()->attach($clientUser, [
        'role' => TeamRole::Client->value,
        'client_id' => $data['clientA']->id,
    ]);
    $clientUser->switchTeam($data['teamA']);

    $this->actingAs($clientUser)
        ->get('/'.$data['teamA']->slug.'/invoices/'.$data['invoiceB']->id.'/download')
        ->assertNotFound();
});

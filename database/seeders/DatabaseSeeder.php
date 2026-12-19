<?php

namespace Database\Seeders;

use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Services\RoleSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $owner = User::withoutEvents(fn () => User::query()->create([
            'name' => 'Avery Owner',
            'email' => 'owner@harbor.test',
            'email_verified_at' => now(),
            'password' => $password,
        ]));
        $manager = User::withoutEvents(fn () => User::query()->create([
            'name' => 'Morgan Manager',
            'email' => 'manager@harbor.test',
            'email_verified_at' => now(),
            'password' => $password,
        ]));
        $employee = User::withoutEvents(fn () => User::query()->create([
            'name' => 'Eden Employee',
            'email' => 'employee@harbor.test',
            'email_verified_at' => now(),
            'password' => $password,
        ]));
        $clientUser = User::withoutEvents(fn () => User::query()->create([
            'name' => 'Casey Client',
            'email' => 'client@harbor.test',
            'email_verified_at' => now(),
            'password' => $password,
        ]));
        $outsider = User::withoutEvents(fn () => User::query()->create([
            'name' => 'Other Owner',
            'email' => 'other@harbor.test',
            'email_verified_at' => now(),
            'password' => $password,
        ]));

        $agency = Team::query()->create(['name' => 'Northwind Studio', 'slug' => 'northwind', 'plan' => 'studio']);
        $other = Team::query()->create(['name' => 'Isolated Agency', 'slug' => 'isolated', 'plan' => 'starter']);

        $client = Client::query()->withoutGlobalScopes()->create([
            'team_id' => $agency->id,
            'name' => 'Brightleaf Retail',
            'email' => 'billing@brightleaf.test',
            'company' => 'Brightleaf',
            'status' => 'active',
        ]);

        Client::query()->withoutGlobalScopes()->create([
            'team_id' => $other->id,
            'name' => 'Secret Client',
            'email' => 'secret@isolated.test',
            'status' => 'active',
        ]);

        $this->join($agency, $owner, TeamRole::Owner);
        $this->join($agency, $manager, TeamRole::Admin);
        $this->join($agency, $employee, TeamRole::Member);
        $this->join($agency, $clientUser, TeamRole::Client, $client->id);
        $this->join($other, $outsider, TeamRole::Owner);

        $owner->update(['current_team_id' => $agency->id]);
        $manager->update(['current_team_id' => $agency->id]);
        $employee->update(['current_team_id' => $agency->id]);
        $clientUser->update(['current_team_id' => $agency->id]);
        $outsider->update(['current_team_id' => $other->id]);

        $project = Project::query()->withoutGlobalScopes()->create([
            'team_id' => $agency->id,
            'client_id' => $client->id,
            'name' => 'Storefront refresh',
            'description' => 'Rebuild the catalog and checkout.',
            'status' => 'active',
            'budget_cents' => 1800000,
            'cost_cents' => 920000,
            'due_on' => now()->addWeeks(3)->toDateString(),
        ]);

        $project->members()->attach($employee->id, ['team_id' => $agency->id]);

        $project->milestones()->create([
            'team_id' => $agency->id,
            'name' => 'Design approval',
            'due_on' => now()->addWeek()->toDateString(),
        ]);

        $design = Task::query()->withoutGlobalScopes()->create([
            'team_id' => $agency->id,
            'project_id' => $project->id,
            'assignee_id' => $employee->id,
            'title' => 'Homepage design',
            'status' => 'in_progress',
            'due_on' => now()->subDay()->toDateString(),
        ]);

        $build = Task::query()->withoutGlobalScopes()->create([
            'team_id' => $agency->id,
            'project_id' => $project->id,
            'assignee_id' => $manager->id,
            'title' => 'Checkout build',
            'status' => 'backlog',
            'due_on' => now()->addWeeks(2)->toDateString(),
        ]);

        $build->dependencies()->attach($design->id, ['team_id' => $agency->id]);

        $project->deliverables()->create([
            'team_id' => $agency->id,
            'title' => 'Homepage mockups',
            'status' => 'pending',
        ]);

        $invoice = Invoice::query()->withoutGlobalScopes()->create([
            'team_id' => $agency->id,
            'client_id' => $client->id,
            'number' => 'INV-0001',
            'status' => 'sent',
            'subtotal_cents' => 450000,
            'tax_cents' => 0,
            'total_cents' => 450000,
            'due_on' => now()->addDays(14)->toDateString(),
            'sent_at' => now(),
        ]);

        $invoice->lines()->create([
            'team_id' => $agency->id,
            'description' => 'Discovery sprint',
            'quantity' => 1,
            'unit_cents' => 450000,
            'amount_cents' => 450000,
        ]);
    }

    private function join(Team $team, User $user, TeamRole $role, ?int $clientId = null): void
    {
        $team->memberships()->create([
            'user_id' => $user->id,
            'role' => $role,
            'client_id' => $clientId,
        ]);

        app(RoleSync::class)->sync($user, $team, $role);
    }
}

<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;

class HarborPolicy
{
    public function viewAgency(User $user, Team $team): bool
    {
        return $user->teamRole($team)?->isStaff() ?? false;
    }

    public function manageClients(User $user, Team $team): bool
    {
        return in_array($user->teamRole($team), [TeamRole::Owner, TeamRole::Admin], true);
    }

    public function manageProjects(User $user, Team $team): bool
    {
        return in_array($user->teamRole($team), [TeamRole::Owner, TeamRole::Admin], true);
    }

    public function viewProject(User $user, Project $project): bool
    {
        $team = Team::query()->find($project->team_id);
        $role = $team ? $user->teamRole($team) : null;

        if ($role === null) {
            return false;
        }

        if (in_array($role, [TeamRole::Owner, TeamRole::Admin], true)) {
            return true;
        }

        if ($role === TeamRole::Member) {
            return $project->members()->where('users.id', $user->id)->exists()
                || $project->tasks()->where('assignee_id', $user->id)->exists();
        }

        return $this->clientId($user, $team) === $project->client_id;
    }

    public function updateTask(User $user, Task $task): bool
    {
        $project = Project::query()->withoutGlobalScopes()->find($task->project_id);

        if ($project === null || ! $this->viewProject($user, $project)) {
            return false;
        }

        $role = $user->teamRole(Team::query()->find($task->team_id));

        return $role?->isStaff() ?? false;
    }

    public function viewInvoices(User $user, Team $team): bool
    {
        return in_array($user->teamRole($team), [TeamRole::Owner, TeamRole::Admin], true);
    }

    public function viewInvoice(User $user, Invoice $invoice): bool
    {
        $team = Team::query()->find($invoice->team_id);
        $role = $team ? $user->teamRole($team) : null;

        if (in_array($role, [TeamRole::Owner, TeamRole::Admin], true)) {
            return true;
        }

        return $role === TeamRole::Client && $this->clientId($user, $team) === $invoice->client_id;
    }

    public function manageBilling(User $user, Team $team): bool
    {
        return $user->teamRole($team) === TeamRole::Owner;
    }

    public function viewAnalytics(User $user, Team $team): bool
    {
        return in_array($user->teamRole($team), [TeamRole::Owner, TeamRole::Admin], true);
    }

    public function clientId(User $user, Team $team): ?int
    {
        $membership = $user->teamMemberships()->where('team_id', $team->id)->first();

        return $membership?->client_id;
    }

    public function viewClient(User $user, Client $client): bool
    {
        $team = Team::query()->find($client->team_id);

        return $team !== null && $this->manageClients($user, $team);
    }
}

<?php

namespace App\Services;

use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Validation\ValidationException;

class PlanLimiter
{
    /**
     * @return array{name: string, price_cents: int, seats: int, clients: int, projects: int, stripe_price: string|null}
     */
    public function plan(Team $team): array
    {
        $plans = config('harbor.plans');
        $key = $team->plan ?: 'starter';

        return $plans[$key] ?? $plans['starter'];
    }

    public function assertCanAddSeat(Team $team): void
    {
        $this->lock($team);

        $seats = $team->memberships()
            ->where('role', '!=', TeamRole::Client->value)
            ->count();

        $pending = $team->invitations()
            ->whereNull('accepted_at')
            ->where('role', '!=', TeamRole::Client->value)
            ->count();

        if (($seats + $pending) >= $this->plan($team)['seats']) {
            throw ValidationException::withMessages([
                'email' => 'This plan has no remaining seats.',
            ]);
        }
    }

    public function assertCanAddClient(Team $team): void
    {
        $this->lock($team);

        if (Client::query()->withoutGlobalScopes()->where('team_id', $team->id)->count() >= $this->plan($team)['clients']) {
            throw ValidationException::withMessages([
                'name' => 'This plan has reached its client limit.',
            ]);
        }
    }

    public function assertCanAddProject(Team $team): void
    {
        $this->lock($team);

        $active = Project::query()
            ->withoutGlobalScopes()
            ->where('team_id', $team->id)
            ->where('status', 'active')
            ->count();

        if ($active >= $this->plan($team)['projects']) {
            throw ValidationException::withMessages([
                'name' => 'This plan has reached its active project limit.',
            ]);
        }
    }

    private function lock(Team $team): void
    {
        Team::query()->whereKey($team->id)->lockForUpdate()->first();
    }
}

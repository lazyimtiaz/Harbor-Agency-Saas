<?php

namespace App\Models\Concerns;

use App\Models\Team;
use App\Support\CurrentTeam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTeam
{
    public static function bootBelongsToTeam(): void
    {
        static::addGlobalScope('team', function (Builder $builder): void {
            $teamId = app(CurrentTeam::class)->id();

            if ($teamId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('team_id'), $teamId);
            }
        });

        static::creating(function (Model $model): void {
            if (! $model->getAttribute('team_id') && app(CurrentTeam::class)->id()) {
                $model->setAttribute('team_id', app(CurrentTeam::class)->id());
            }
        });
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function resolveRouteBinding($value, $field = null): ?Model
    {
        $team = $this->teamFromRoute();

        $query = static::query()->withoutGlobalScope('team');

        if ($team !== null) {
            $query->where('team_id', $team->id);
        }

        return $query->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    private function teamFromRoute(): ?Team
    {
        $team = request()->route('current_team') ?? request()->route('team');

        if ($team instanceof Team) {
            return $team;
        }

        if (is_string($team) && $team !== '') {
            return Team::query()->where('slug', $team)->first();
        }

        return app(CurrentTeam::class)->get();
    }
}

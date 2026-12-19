<?php

namespace App\Http\Middleware;

use App\Models\Team;
use App\Support\CurrentTeam;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class BindCurrentTeam
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $team = $request->route('current_team') ?? $request->route('team');

        if (is_string($team)) {
            $team = Team::query()->where('slug', $team)->first();
        }

        if ($team instanceof Team) {
            app(CurrentTeam::class)->set($team);
            app(PermissionRegistrar::class)->setPermissionsTeamId($team->id);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Team;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgencyStaff
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $team = $request->route('current_team') ?? $request->route('team');

        if (is_string($team)) {
            $team = Team::query()->where('slug', $team)->first();
        }

        abort_if(! $user || ! $team instanceof Team, 403);

        $role = $user->teamRole($team);

        if ($role?->value === 'client') {
            return redirect()->route('portal.dashboard', ['current_team' => $team->slug]);
        }

        abort_unless($role?->isStaff() ?? false, 403);

        return $next($request);
    }
}

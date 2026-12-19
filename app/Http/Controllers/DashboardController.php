<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $email = strtolower($request->user()->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $team = $request->user()->currentTeam;
        $role = $team ? $request->user()->teamRole($team) : null;

        if ($team && $role?->value === 'client') {
            return redirect()->route('portal.dashboard', ['current_team' => $team->slug]);
        }

        $overdue = $team
            ? Task::query()->where('status', '!=', 'done')->whereDate('due_on', '<', now()->toDateString())->count()
            : 0;

        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'stats' => [
                'clients' => $team ? Client::query()->count() : 0,
                'projects' => $team ? Project::query()->where('status', 'active')->count() : 0,
                'overdue' => $overdue,
            ],
        ]);
    }
}

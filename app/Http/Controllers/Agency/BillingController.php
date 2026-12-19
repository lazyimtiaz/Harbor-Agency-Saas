<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Policies\HarborPolicy;
use App\Services\PlanLimiter;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function show(Request $request, Team $current_team, HarborPolicy $policy, PlanLimiter $limiter): Response
    {
        abort_unless($policy->manageBilling($request->user(), $current_team), 403);

        $plan = $limiter->plan($current_team);

        return Inertia::render('billing/show', [
            'plan' => $current_team->plan,
            'plans' => config('harbor.plans'),
            'usage' => [
                'seats' => $current_team->memberships()->where('role', '!=', 'client')->count(),
                'seatLimit' => $plan['seats'],
                'clients' => $current_team->clients()->count(),
                'clientLimit' => $plan['clients'],
                'projects' => $current_team->projects()->where('status', 'active')->count(),
                'projectLimit' => $plan['projects'],
            ],
            'stripeConfigured' => filled(config('cashier.secret')),
            'payments' => $current_team->invoices()->with('payments')->latest()->limit(10)->get(),
        ]);
    }

    public function update(Request $request, Team $current_team, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($policy->manageBilling($request->user(), $current_team), 403);

        $data = $request->validate([
            'plan' => ['required', Rule::in(array_keys(config('harbor.plans')))],
        ]);

        if (filled(config('cashier.secret')) && filled(config('harbor.plans.'.$data['plan'].'.stripe_price'))) {
            $current_team->newSubscription('default', config('harbor.plans.'.$data['plan'].'.stripe_price'))
                ->checkout([
                    'success_url' => route('billing.show', $current_team),
                    'cancel_url' => route('billing.show', $current_team),
                ]);
        }

        $current_team->update(['plan' => $data['plan']]);

        return Toast::back('Plan updated.');
    }
}

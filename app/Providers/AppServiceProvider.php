<?php

namespace App\Providers;

use App\Models\Team;
use App\Policies\HarborPolicy;
use App\Support\CurrentTeam;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CurrentTeam::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();

        Cashier::useCustomerModel(Team::class);
        Cashier::ignoreRoutes();

        Gate::define('manage-billing', fn ($user, Team $team) => app(HarborPolicy::class)->manageBilling($user, $team));
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

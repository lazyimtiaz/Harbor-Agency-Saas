<?php

use App\Http\Controllers\Agency\AnalyticsController;
use App\Http\Controllers\Agency\BillingController;
use App\Http\Controllers\Agency\ClientController;
use App\Http\Controllers\Agency\DeliverableController;
use App\Http\Controllers\Agency\InvoiceController;
use App\Http\Controllers\Agency\MilestoneController;
use App\Http\Controllers\Agency\ProjectController;
use App\Http\Controllers\Agency\TaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\BindCurrentTeam;
use App\Http\Middleware\EnsureAgencyStaff;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class, BindCurrentTeam::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::middleware(EnsureAgencyStaff::class)->group(function () {
            Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
            Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
            Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show');

            Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
            Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
            Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
            Route::post('projects/{project}/tasks', [TaskController::class, 'store'])->name('tasks.store');
            Route::patch('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
            Route::post('tasks/{task}/comments', [TaskController::class, 'comment'])->name('tasks.comments.store');
            Route::post('projects/{project}/milestones', [MilestoneController::class, 'store'])->name('milestones.store');
            Route::post('projects/{project}/deliverables', [DeliverableController::class, 'store'])->name('deliverables.store');
            Route::patch('milestones/{milestone}/complete', [MilestoneController::class, 'complete'])->name('milestones.complete');

            Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store');
            Route::post('invoices/{invoice}/send', [InvoiceController::class, 'send'])->name('invoices.send');
            Route::get('analytics', [AnalyticsController::class, 'show'])->name('analytics.show');

            Route::get('billing', [BillingController::class, 'show'])->name('billing.show');
            Route::post('billing', [BillingController::class, 'update'])->name('billing.update');
        });

        Route::get('invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('invoices.download');

        Route::get('portal', [PortalController::class, 'dashboard'])->name('portal.dashboard');
        Route::get('portal/projects/{project}', [PortalController::class, 'project'])->name('portal.projects.show');
        Route::post('portal/deliverables/{deliverable}', [PortalController::class, 'review'])->name('portal.deliverables.review');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
});

require __DIR__.'/settings.php';

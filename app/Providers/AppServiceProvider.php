<?php

namespace App\Providers;

use App\Models\Contribution;
use App\Observers\ContributionObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            \URL::forceScheme('https');
        }

        // Fires PaymentReceived emails automatically whenever a Contribution's
        // status becomes 'Paid' — covers RecordController::store(), Overdue's
        // markPaid(), and both admin/collector "Update Status" modals from
        // this one place, instead of duplicating the trigger in each of them.
        Contribution::observe(ContributionObserver::class);
    }
}
<?php

namespace App\Providers;

use App\Models\Contribution;
use App\Observers\ContributionObserver;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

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

        // Teaches Laravel how to build the 'brevo+api' transport declared in
        // config/mail.php. Brevo's API transport sends mail over HTTPS
        // (port 443) instead of SMTP — required on Railway, which blocks
        // outbound SMTP ports on Free/Trial/Hobby plans. Locally this is
        // registered but unused, since MAIL_MAILER stays 'smtp' (Gmail).
        Mail::extend('brevo+api', function (array $config) {
            return (new BrevoTransportFactory)->create(
                new Dsn('brevo+api', 'default', null, $config['key'])
            );
        });
    }
}
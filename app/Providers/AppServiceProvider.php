<?php

namespace App\Providers;

use App\Models\Contribution;
use App\Observers\ContributionObserver;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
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
            URL::forceScheme('https');
        }

        // @asset('js/x.js') → versioned URL from App\Helpers\AssetHelper, used for the project CSS/JS.
        Blade::directive('asset', function (string $expression) {
            return "<?php echo e(\\App\\Helpers\\AssetHelper::url({$expression})); ?>";
        });

        // Syncs farmers.total_paid and sends the Payment Received email (app/Observers/ContributionObserver.php).
        Contribution::observe(ContributionObserver::class);

        // Builds the 'brevo+api' mailer declared in config/mail.php. It sends over
        // HTTPS for hosts that block outbound SMTP; local development uses MAIL_MAILER=smtp.
        Mail::extend('brevo+api', function (array $config) {
            return (new BrevoTransportFactory)->create(
                new Dsn('brevo+api', 'default', null, $config['key'])
            );
        });
    }
}

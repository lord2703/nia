<?php

namespace App\Providers;

use App\Models\Contribution;
use App\Observers\ContributionObserver;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The breached-password check below asks api.pwnedpasswords.com (only the first 5 characters of
        // the password's SHA-1 are sent). If that site is slow or down the password is accepted after
        // 5 seconds, instead of the 30-second default holding up the form.
        $this->app->extend(UncompromisedVerifier::class, fn ($verifier, $app) => new NotPwnedVerifier($app->make(HttpFactory::class), 5));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
            // Links in emails (password reset) always use APP_URL, never the Host header a visitor sent.
            URL::forceRootUrl(config('app.url'));
        }

        // Used by every form that sets a staff password (Users, Profile, reset link): at least
        // 8 characters and not in a known data breach (e.g. "password123").
        Password::defaults(fn () => Password::min(8)->uncompromised());

        // @asset('js/x.js') → versioned URL from App\Helpers\AssetHelper, used for the project CSS/JS.
        Blade::directive('asset', function (string $expression) {
            return "<?php echo e(\\App\\Helpers\\AssetHelper::url({$expression})); ?>";
        });

        // Outside production, saving a column that isn't in a model's $fillable throws instead of being
        // silently dropped, so a missing field shows up in testing rather than as lost data.
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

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

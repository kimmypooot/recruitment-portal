<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Application;
use App\Models\Document;
use App\Models\Vacancy;
use App\Observers\ApplicationObserver;
use App\Observers\VacancyObserver;
use App\Policies\ApplicationPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\VacancyPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Lets $request->secure() see HTTPS behind a TLS-terminating proxy. Set here,
        // not in bootstrap/app.php, because .env is not loaded yet when that runs.
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies);
        }

        // Tag every outgoing email subject with [CSC RO VIII] (once).
        Event::listen(MessageSending::class, function (MessageSending $event) {
            $subject = (string) $event->message->getSubject();
            if (! str_starts_with($subject, '[CSC RO VIII]')) {
                $event->message->subject('[CSC RO VIII] '.$subject);
            }
        });

        Gate::policy(Vacancy::class, VacancyPolicy::class);
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);

        // EvaluationPolicy gates are keyed by ability name, not model class,
        // because evaluation access depends on HRMPSB board composition.
        Gate::define('evaluate-application', [EvaluationPolicy::class, 'evaluate']);
        Gate::define('lock-evaluation', [EvaluationPolicy::class, 'lock']);
        Gate::define('unmask-identities', [EvaluationPolicy::class, 'unmask']);

        Application::observe(ApplicationObserver::class);
        Vacancy::observe(VacancyObserver::class);

        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinutes(60, 3)->by($request->ip());
        });

        // Keyed by email+IP like 'login' — a reference code is short enough
        // that IP-only throttling would still allow a lot of guesses across
        // different codes, so tie the limit to the email being probed too.
        RateLimiter::for('track', function (Request $request) {
            $key = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });
    }
}

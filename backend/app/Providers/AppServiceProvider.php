<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Blueprint::macro('ulidColumn', function (string $name) {
            /** @var Blueprint $this */
            return $this->char($name, 26)->charset('ascii')->collation('ascii_bin');
        });

        // use in development throws exception in case of lazy loading and trying to fill a field thats not in fillable
        // or when trying to read an attribute that wasnt selected
        Model::shouldBeStrict(! app()->isProduction());

        // Build the verification link for the API route, since there is no web route.
        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            return URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                [
                    'id' => $notifiable->getKey(),
                    // Ties the link to the current email, so changing it voids old links.
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
            );
        });

        RateLimiter::for('auth-mail', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip().'|'.Str::lower((string) $request->input('email')));
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()->id ?? $request->ip());
        });
    }
}

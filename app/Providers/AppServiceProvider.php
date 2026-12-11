<?php

namespace App\Providers;

use App\Mail\AccountVerifiedWelcome;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Send the welcome email only after Laravel confirms successful email verification.
        // Email delivery failures must not undo verification or block the user's sign-in.
        Event::listen(Verified::class, function (Verified $event): void {
            if (! $event->user instanceof \App\Models\User || ! $event->user->isClient()) {
                return;
            }

            try {
                Mail::to($event->user->getEmailForVerification())
                    ->send(new AccountVerifiedWelcome($event->user));
            } catch (\Throwable $exception) {
                Log::error('Account verification welcome email could not be sent.', [
                    'user_id' => $event->user->getKey(),
                    'error' => $exception->getMessage(),
                ]);
            }
        });

        Blade::directive('money', function ($expression) {
            return "<?php echo e(\\App\\Support\\NumberFormatter::money($expression)); ?>";
        });

        Blade::directive('decimal', function ($expression) {
            return "<?php echo e(\\App\\Support\\NumberFormatter::decimal($expression)); ?>";
        });

        // Sign only the path and query so localhost and 127.0.0.1 aliases
        // do not invalidate an otherwise genuine verification link.
        VerifyEmail::createUrlUsing(function ($notifiable): string {
            $relativeUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(config('auth.verification.expire', 60)),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
                absolute: false
            );

            return url($relativeUrl);
        });
    }
}

<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // add-ons that belong to one installation only, never part of the product
        if (class_exists(LocalServiceProvider::class)) {
            $this->app->register(LocalServiceProvider::class);
        }
        // ClientSpace Pro, downloaded with a licence key (see App\Support\License)
        if (is_file($pro = storage_path('app/pro/ProServiceProvider.php'))) {
            try {
                require_once $pro;
                $this->app->register(\ClientSpacePro\ProServiceProvider::class);
            } catch (\Throwable $e) {
                error_log('ClientSpace Pro could not be loaded: '.$e->getMessage()); // the panel goes on without it
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Support\Gateways::add('paypal', 'Pay with PayPal', [\App\Support\PayPal::class, 'canPay'], 'client.invoices.pay');

        // the messages of the framework look like all the others, in the language of who reads them
        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(fn ($user, $token) => $this->letter($user, 'Choose a new password',
            ['We received a request to change the password of your account. The link works for :count minutes.', 'If you did not ask for it, ignore this message: nothing changes.'],
            \App\Support\Letter::link(url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false))), 'Choose a new password'));
        \Illuminate\Auth\Notifications\VerifyEmail::toMailUsing(fn ($user, $url) => $this->letter($user, 'Confirm your e-mail',
            ['Click the button to confirm your e-mail address.'], $url, 'Confirm your e-mail'));

        try {
            \App\Models\Setting::applyMail();
        } catch (\Throwable) {
            // no database yet (first install)
        }
    }

    private function letter($user, string $subject, array $lines, string $url, string $button): \Illuminate\Notifications\Messages\MailMessage
    {
        $lang = $user->locale ?: app()->getLocale();
        $subject = __($subject, [], $lang);
        $data = ['count' => config('auth.passwords.users.expire')];

        return (new \Illuminate\Notifications\Messages\MailMessage)->subject($subject)->view(['emails.notice', 'emails.notice-text'],
            ['subject' => $subject] + \App\Support\Letter::body($lang, __('Hello :name,', ['name' => $user->first_name ?: $user->name], $lang),
                array_map(fn ($line) => __($line, $data, $lang), $lines), $url, __($button, [], $lang)));
    }
}

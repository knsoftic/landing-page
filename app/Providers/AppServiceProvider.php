<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Mailer\EventListener\DkimSignedMessageListener;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Crypto\DkimSigner;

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
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower((string) $request->string('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        // The server's own mail service, with our DKIM signature so that inboxes trust the mail.
        Mail::extend('server', function (array $config) {
            $signer = new DkimSigner('file://'.$config['dkim_key'], $config['dkim_domain'], $config['dkim_selector']);
            $events = new EventDispatcher;
            $events->addSubscriber(new DkimSignedMessageListener($signer));

            return (new EsmtpTransport($config['host'], $config['port'], false, $events))->setAutoTls(false);
        });
    }
}

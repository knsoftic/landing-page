<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Str;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Mailer\EventListener\DkimSignedMessageListener;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mime\Crypto\DkimSigner;

/** Sends through the SMTP account from the admin panel, or through the server's own mail service without one. */
class ServerMail
{
    /** @param  array<string, mixed>  $config */
    public static function transport(array $config): EsmtpTransport
    {
        $smtp = Setting::read('smtp');

        if ($smtp) {
            config(['mail.from.address' => $smtp['from']]);
        }

        // Our DKIM signature makes inboxes trust the mail. It is only valid for our own domain.
        $events = new EventDispatcher;
        if (Str::endsWith(config('mail.from.address'), '@'.$config['dkim_domain'])) {
            $signer = new DkimSigner('file://'.$config['dkim_key'], $config['dkim_domain'], $config['dkim_selector']);
            $events->addSubscriber(new DkimSignedMessageListener($signer));
        }

        return $smtp
            ? self::account($smtp, $events)
            : (new EsmtpTransport($config['host'], $config['port'], false, $events))->setAutoTls(false);
    }

    /** @param  array{host: string, port: int, username: string, password: string}  $smtp */
    public static function account(array $smtp, ?EventDispatcher $events = null): EsmtpTransport
    {
        $transport = new EsmtpTransport($smtp['host'], $smtp['port'], $smtp['port'] === 465, $events);
        $transport->setRequireTls(true)->setUsername($smtp['username'])->setPassword($smtp['password']);

        $stream = $transport->getStream();
        if ($stream instanceof SocketStream) {
            $stream->setTimeout(10);
        }

        return $transport;
    }
}

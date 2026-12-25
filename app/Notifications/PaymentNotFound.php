<?php

namespace App\Notifications;

use App\Models\SubdomainRequest;
use App\Support\NamePrice;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentNotFound extends Notification
{
    public function __construct(private SubdomainRequest $request, private ?string $note) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Your payment for {$this->request->address()}")
            ->greeting('We could not find your payment')
            ->line("You ordered {$this->request->address()} for {$this->request->priceText()}, but we do not see the money yet.")
            ->lineIf((bool) $this->note, "Our note: {$this->note}")
            ->line('Please check the transaction number and send it again. We keep the name for you for '.NamePrice::HOLD_DAYS.' more days.')
            ->action('Open my order', route('orders.show', $this->request));
    }
}

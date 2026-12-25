<?php

namespace App\Notifications;

use App\Models\SubdomainRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AddressRequested extends Notification
{
    public function __construct(private SubdomainRequest $request) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New request: {$this->request->address()}")
            ->greeting('New address request')
            ->line("Someone asked for {$this->request->address()}.")
            ->lineIf((bool) $this->request->price, "They say they paid {$this->request->priceText()} by {$this->request->payment?->method}. Check your account before you approve.")
            ->line('The admin panel shows who asked and what the website is for.')
            ->action('Review the request', route('admin.requests.index'));
    }
}

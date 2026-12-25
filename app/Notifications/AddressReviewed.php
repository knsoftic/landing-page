<?php

namespace App\Notifications;

use App\Enums\RequestStatus;
use App\Models\SubdomainRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AddressReviewed extends Notification
{
    public function __construct(private SubdomainRequest $request) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $address = $this->request->address();

        if ($this->request->status === RequestStatus::Approved) {
            return (new MailMessage)
                ->subject("{$address} is yours")
                ->greeting('Your request is approved')
                ->line("{$address} now belongs to you. Open the page builder to make your website.")
                ->action('Open my services', route('services.index'));
        }

        return (new MailMessage)
            ->subject("Your request for {$address}")
            ->greeting('Your request was not approved')
            ->line("We could not give you {$address}.")
            ->lineIf((bool) $this->request->rejection_reason, "Reason: {$this->request->rejection_reason}")
            ->line('You can ask for another address at any time.')
            ->action('Check another name', route('domains'));
    }
}

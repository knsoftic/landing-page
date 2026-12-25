<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderReceived extends Notification
{
    public function __construct(private Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable->hasVerifiedEmail() ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order;
        $mail = (new MailMessage)
            ->subject("Order #{$order->number} on {$order->site->address()}")
            ->greeting("New order for {$order->money($order->total)}");
        foreach ($order->items as $item) {
            $mail->line("{$item->quantity} × {$item->name}".($item->option ? " ({$item->option})" : ''));
        }

        return $mail->line('The name, phone number and address of the customer are in your store.')
            ->action('Open the order', route('store.orders.show', [$order->site_id, $order]));
    }
}

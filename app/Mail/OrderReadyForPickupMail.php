<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReadyForPickupMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.order.ready.subject', [
                'number' => $this->order->order_number,
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order.ready',
            with: [
                'order'    => $this->order,
                'tenant'   => $this->order->tenant,
                'location' => $this->order->location,
            ],
        );
    }
}

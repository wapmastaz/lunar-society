<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * January: invites a December holiday member to renew for 2027 at the renewal price.
 */
class RenewalOffer extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Renew your Lunar Society membership for only $'.config('lunar.holiday_offer.renewal_price'),
            replyTo: [new Address((string) config('lunar.email'), config('lunar.brand'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.renewal-offer');
    }
}

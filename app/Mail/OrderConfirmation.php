<?php

namespace App\Mail;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        $subject = match (true) {
            $this->order->isFounder() => "Welcome to the Frontier, Founder {$this->order->slotLabel()}! Your Lunar Society Network confirmation",
            $this->order->product?->slug === 'holiday-member' => 'Welcome! Your December Holiday Membership',
            $this->isMemberEcard() => 'Welcome New Member! Your Lunar Society Network certificate',
            $this->order->product?->slug === 'supporter' => 'Thank you! Your Founding Contributor certificate',
            (bool) $this->order->purchase_category => 'Thank you for your purchase',
            $this->order->product?->slug === 'founding-donor' => 'Thank you, Founding Donor!',
            (bool) $this->order->product?->ships => 'Your order with '.config('lunar.brand').' is confirmed',
            default => 'Thank you for supporting the Lunar Society Network',
        };

        return new Envelope(
            subject: $subject,
            replyTo: [new Address((string) config('lunar.email'), config('lunar.brand'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: match (true) {
            $this->order->isFounder() => 'mail.founder-welcome',
            $this->isMemberEcard() => 'mail.member-ecard',
            default => 'mail.souvenir-receipt',
        });
    }

    /**
     * Memberships get a welcome email instead of a receipt.
     */
    protected function isMemberEcard(): bool
    {
        return (bool) $this->order->product?->isMembership();
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($certificate = $this->order->product?->certificate()) {
            return [
                Attachment::fromData(
                    fn () => Pdf::loadView('pdf.member-certificate', ['order' => $this->order, 'certificate' => $certificate])->setPaper('letter', 'landscape')->output(),
                    'Lunar-Society-'.$certificate['file'].'-Certificate.pdf',
                )->withMime('application/pdf'),
            ];
        }

        if (! $this->order->isFounder()) {
            return [];
        }

        return [
            Attachment::fromData(
                fn () => Pdf::loadView('pdf.certificate', ['order' => $this->order])->setPaper('letter', 'landscape')->output(),
                'Lunar-Society-Certificate-'.$this->order->slot_number.'.pdf',
            )->withMime('application/pdf'),
        ];
    }
}

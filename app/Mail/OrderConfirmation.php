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
            $this->order->isContest() => "Congratulations! You're a Moon Base Contest player",
            $this->order->isFounder() => "Welcome to the Frontier, Founder {$this->order->slotLabel()}! Your Lunar Society Network confirmation",
            $this->order->product?->slug === 'holiday-member' => 'Welcome! Your December Holiday Membership',
            $this->order->product?->slug === 'luna-bucks' => 'Your '.number_format((int) config('lunar.luna_bucks_offer.bucks')).' Luna Bucks and complimentary membership',
            $this->order->product?->slug === 'moon-acreage' => 'Welcome! Your Moon Acreage Package',
            $this->order->isLifetime() => 'Welcome, Honorary Lifetime Member!',
            $this->order->product?->slug === 'open-contribution' => 'Thank you for your contribution!',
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
            bcc: array_values(array_filter(array_map('trim', explode(',', (string) config('lunar.confirmation_bcc'))))),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: match (true) {
            $this->order->isContest() => 'mail.contest-confirmation',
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
        return (bool) $this->order->product?->isMembership() || $this->order->isLifetime();
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($certificate = $this->order->certificate()) {
            $files = [];

            if ($this->order->product?->slug === 'luna-bucks') {
                $files[] = Attachment::fromData(
                    fn () => self::lunaBucksPdf($this->order),
                    'Luna-Bucks-'.($this->order->lunaSerialLabel() ?? 'scrip').'.pdf',
                )->withMime('application/pdf');
            }

            $files[] = Attachment::fromData(
                fn () => Pdf::loadView('pdf.member-certificate', ['order' => $this->order, 'certificate' => $certificate])->setPaper('letter', 'landscape')->output(),
                'Lunar-Society-'.$certificate['file'].'-Certificate.pdf',
            )->withMime('application/pdf');

            return $files;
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

    /**
     * The Luna Bucks member scrip: Dan's artwork with this order's serial and date.
     */
    public static function lunaBucksPdf(Order $order): string
    {
        // 1280 x 640 artwork at 2:1, so the page is 720 x 360 points.
        return Pdf::loadView('pdf.luna-bucks', ['order' => $order])->setPaper([0, 0, 720, 360])->output();
    }
}

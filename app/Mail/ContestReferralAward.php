<?php

namespace App\Mail;

use App\Models\ContestPlayer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A player's referrals earned them free selections.
 */
class ContestReferralAward extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ContestPlayer $player, public int $count) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You earned a free Moon Base Contest selection!',
            replyTo: [new Address((string) config('lunar.email'), config('lunar.brand'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contest-referral-award');
    }
}

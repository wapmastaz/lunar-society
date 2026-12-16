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
use Illuminate\Support\Collection;

/**
 * A fresh signed link to the player page, on request.
 */
class ContestPlayerLink extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, ContestPlayer>  $players
     */
    public function __construct(public Collection $players) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Moon Base Contest player page',
            replyTo: [new Address((string) config('lunar.email'), config('lunar.brand'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contest-player-link');
    }
}

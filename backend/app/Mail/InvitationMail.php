<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The raw token is only ever held here: the database stores its hash.
     */
    public function __construct(public Invitation $invitation, public string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You're invited to join {$this->invitation->workspace->name} on FlowSync",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.invitation',
            with: [
                'workspaceName' => $this->invitation->workspace->name,
                'inviterName' => $this->invitation->inviter->name,
                'role' => $this->invitation->role->value,
                // Same /app/... prefix as the reset-password link; the token is URL-encoded in case of odd characters.
                'url' => url('/app/invitations/'.rawurlencode($this->token)),
                'expiresAt' => $this->invitation->expires_at->utc()->format('F j, Y H:i'),
            ],
        );
    }
}

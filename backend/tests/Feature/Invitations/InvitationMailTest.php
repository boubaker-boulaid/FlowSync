<?php

use App\Mail\InvitationMail;
use App\Models\Invitation;
use Illuminate\Support\Str;

it('links to the invitation with the raw token', function (): void {
    $token = Str::random(48);
    $invitation = Invitation::factory()->create(['token_hash' => hash('sha256', $token)]);

    $mail = new InvitationMail($invitation, $token);

    $mail->assertSeeInHtml(url("/app/invitations/{$token}"));
    $mail->assertSeeInText(url("/app/invitations/{$token}"));
    // The hash is for lookups only and has no place in the email.
    $mail->assertDontSeeInHtml($invitation->token_hash);
});

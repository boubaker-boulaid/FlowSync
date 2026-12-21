<x-mail::message>
# You're invited to {{ $workspaceName }}

{{ $inviterName }} invited you to join the **{{ $workspaceName }}** workspace on FlowSync as **{{ $role }}**.

<x-mail::button :url="$url">
Accept invitation
</x-mail::button>

This invitation expires on {{ $expiresAt }} (UTC). If you weren't expecting it, you can ignore this email and nothing will happen.

If the button doesn't work, copy this link into your browser:

{{ $url }}
</x-mail::message>

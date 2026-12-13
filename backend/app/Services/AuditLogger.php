<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Support\CurrentMember;
use Illuminate\Support\Facades\DB;

/**
 * Writes an append-only record of a privileged or recovery action.
 *
 * The Workspace and actor always come from the current Member, so callers
 * cannot attribute an action to another tenant or user.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function record(string $action, string $subjectType, string $subjectId, array $metadata = []): void
    {
        // Resolve first so an unknown action fails before any row is written.
        $action = AuditAction::from($action);

        $member = app(CurrentMember::class)->member();

        DB::table('audit_events')->insert([
            'workspace_id' => $member->workspace_id,
            'actor_user_id' => $member->user_id,
            'action' => $action->value,
            'subject_id' => $subjectId,
            'subject_type' => $subjectType,
            'metadata' => json_encode(Redactor::redact($metadata), JSON_THROW_ON_ERROR),
            'created_at' => now()->format('Y-m-d H:i:s.v'),
        ]);
    }
}

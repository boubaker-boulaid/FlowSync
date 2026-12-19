<?php

namespace App\Models;

use App\Enums\AuditAction;
use App\Exceptions\InvalidState;
use Database\Factories\AuditEventFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read string $workspace_id
 * @property-read string $actor_user_id
 * @property-read AuditAction $action
 * @property-read string $subject_type
 * @property-read string $subject_id
 * @property-read array<string, mixed>|null $metadata
 * @property Carbon $created_at
 */
class AuditEvent extends Model
{
    /** @use HasFactory<AuditEventFactory> */
    use HasFactory;

    /**
     * Audit rows never change, so there is no updated_at to maintain.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * DATETIME(3) columns must keep milliseconds.
     *
     * @var string
     */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'workspace_id',
        'actor_user_id',
        'action',
        'subject_type',
        'subject_id',
        'metadata',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The model maintains no timestamps, so set the only one manually.
        static::creating(function (self $event): void {
            $event->created_at ??= now();
        });

        // Fail before SQL; the database trigger is the second, final guard.
        static::updating(function (): void {
            throw new InvalidState('append-only', [], 'Audit events are append-only.');
        });
    }

    protected function serializeDate(DateTimeInterface $date): string
    {
        // Match API timestamps: UTC ISO 8601 with milliseconds.
        return Carbon::instance($date)->utc()->format('Y-m-d\TH:i:s.v\Z');
    }
}

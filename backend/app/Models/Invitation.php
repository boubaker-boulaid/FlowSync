<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\HasUppercaseUlids;
use Carbon\CarbonImmutable;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property-read string $id
 * @property-read string $workspace_id
 * @property-read string $email
 * @property-read Role $role
 * @property-read string $token_hash
 * @property-read string $invited_by_user_id
 * @property-read CarbonImmutable $expires_at
 * @property-read CarbonImmutable|null $accepted_at
 * @property-read string|null $accepted_user_id
 * @property-read CarbonImmutable|null $revoked_at
 * @property-read string|null $pending_email
 * @property-read Carbon|null $created_at
 * @property-read Carbon|null $updated_at
 */
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory, HasUppercaseUlids;

    protected $table = 'workspace_invitations';

    // pending_email is not fillable: MySQL computes it from email and the two end dates.
    protected $fillable = [
        'workspace_id',
        'email',
        'role',
        'token_hash',
        'invited_by_user_id',
        'expires_at',
        'accepted_at',
        'accepted_user_id',
        'revoked_at',
    ];

    // The hash must never appear in JSON output.
    protected $hidden = [
        'token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'expires_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function acceptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_user_id');
    }
}

<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\HasUppercaseUlids;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property Role $role
 * @property-read string $id
 * @property-read string $workspace_id
 * @property-read string $user_id
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 */
class Member extends Pivot
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, HasUppercaseUlids;

    public $incrementing = false;

    protected $table = 'workspace_user';

    protected $fillable = [
        'workspace_id',
        'user_id',
        'role',
        'created_at',
        'updated_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

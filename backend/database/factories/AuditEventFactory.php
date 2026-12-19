<?php

namespace Database\Factories;

use App\Enums\AuditAction;
use App\Models\AuditEvent;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AuditEvent>
 */
class AuditEventFactory extends Factory
{
    protected $model = AuditEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'actor_user_id' => User::factory(),
            'action' => fake()->randomElement(AuditAction::cases()),
            'subject_type' => fake()->randomElement([
                'workflow',
                'credential',
                'member',
                'invitation',
                'execution',
                'endpoint',
                'workspace',
            ]),
            'subject_id' => (string) Str::ulid(),
            'metadata' => [],
        ];
    }
}

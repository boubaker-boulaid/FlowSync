<?php

use App\Models\Member;

use function Pest\Laravel\actingAs;

it('forbids a builder from renaming the workspace', function () {
    $builder = Member::factory()->builder()->create();

    $originalWorkspaceName = $builder->workspace->name;

    $response = actingAs($builder->user)->patchJson("api/v1/workspaces/{$builder->workspace->id}", [
        'name' => 'testname',
    ]);

    $response->assertStatus(403)->assertJsonPath('error.code', 'forbidden');

    expect($builder->workspace->fresh()->name)->toBe($originalWorkspaceName);
});

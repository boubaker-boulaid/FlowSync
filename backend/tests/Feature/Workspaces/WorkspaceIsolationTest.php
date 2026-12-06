<?php

use App\Models\Member;

use function Pest\Laravel\actingAs;

it('hides another workspace from a member', function () {
    $member1 = Member::factory()->create();
    $member2 = Member::factory()->create();

    $response = actingAs($member1->user)->getJson("api/v1/workspaces/{$member2->workspace->id}");

    $response->assertStatus(404)->assertJsonPath('error.code', 'not_found');
});

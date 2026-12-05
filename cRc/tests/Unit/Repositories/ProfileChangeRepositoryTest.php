<?php

use App\Models\User;
use App\Repositories\Contracts\ProfileChangeRepository;

test('pending lists counts cancels and claims once', function () {
    $repo = app(ProfileChangeRepository::class);
    $admin = User::factory()->admin()->create();
    [$a, $b] = User::factory()->agent()->count(2)->create();
    $first = $repo->create(['user_id' => $a->user_id, 'new_values' => ['phone' => '1'], 'status' => 'pending']);
    $second = $repo->create(['user_id' => $b->user_id, 'new_values' => ['phone' => '2'], 'status' => 'pending']);

    expect($repo->pendingFor($a->user_id)->request_id)->toBe($first->request_id);
    expect($repo->allPending()->pluck('request_id')->all())->toBe([$first->request_id, $second->request_id]);

    expect($repo->claim($first->request_id, 'approved', $admin->user_id))->toBeTrue();
    expect($repo->claim($first->request_id, 'rejected', $admin->user_id))->toBeFalse();
    expect($repo->cancelPending($b->user_id))->toBe(1);
    expect($repo->pendingCount())->toBe(0);
    expect($repo->pendingFor($a->user_id))->toBeNull();
});

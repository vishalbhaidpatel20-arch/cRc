<?php

namespace Tests\Unit\Repositories;

use App\Models\User;
use App\Repositories\Contracts\ProfileChangeRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileChangeRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_lists_counts_cancels_and_claims_once(): void
    {
        $repo = app(ProfileChangeRepository::class);
        $admin = User::factory()->admin()->create();
        [$a, $b] = User::factory()->agent()->count(2)->create();
        $first = $repo->create(['user_id' => $a->user_id, 'new_values' => ['phone' => '1'], 'status' => 'pending']);
        $second = $repo->create(['user_id' => $b->user_id, 'new_values' => ['phone' => '2'], 'status' => 'pending']);

        $this->assertSame($first->request_id, $repo->pendingFor($a->user_id)->request_id);
        $this->assertSame([$first->request_id, $second->request_id], $repo->allPending()->pluck('request_id')->all());

        $this->assertTrue($repo->claim($first->request_id, 'approved', $admin->user_id));
        $this->assertFalse($repo->claim($first->request_id, 'rejected', $admin->user_id));
        $this->assertSame(1, $repo->cancelPending($b->user_id));
        $this->assertSame(0, $repo->pendingCount());
        $this->assertNull($repo->pendingFor($a->user_id));
    }
}

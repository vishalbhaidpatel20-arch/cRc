<?php

namespace Database\Factories;

use App\Models\CrmCampaign;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmCampaign>
 */
class CrmCampaignFactory extends Factory
{
    protected $model = CrmCampaign::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->catchPhrase(),
            'channel' => 'email',
            'status' => 'planned',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(30)->toDateString(),
            'budget' => 50000,
            'owner_id' => User::factory(),
            'is_active' => true,
        ];
    }

    public function ownedBy(User $user): static
    {
        return $this->state(fn () => ['owner_id' => $user->user_id]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

<?php

namespace Database\Factories;

use App\Models\CrmAccount;
use App\Models\CrmDeal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmDeal>
 */
class CrmDealFactory extends Factory
{
    protected $model = CrmDeal::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'crm_account_id' => CrmAccount::factory(),
            'stage' => 'qualified',
            'amount' => fake()->numberBetween(50, 2000) * 1000,
            'chance' => 20,
            'expected_close' => now()->addDays(fake()->numberBetween(5, 90))->toDateString(),
            'owner_id' => User::factory(),
            'is_active' => true,
        ];
    }

    public function ownedBy(User $user): static
    {
        return $this->state(fn () => ['owner_id' => $user->user_id]);
    }

    public function stage(string $stage): static
    {
        return $this->state(fn () => ['stage' => $stage, 'chance' => CrmDeal::STAGE_CHANCE[$stage]]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

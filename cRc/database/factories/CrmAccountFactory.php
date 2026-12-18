<?php

namespace Database\Factories;

use App\Models\CrmAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmAccount>
 */
class CrmAccountFactory extends Factory
{
    protected $model = CrmAccount::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'industry' => fake()->randomElement(['Manufacturing', 'Retail', 'Healthcare', 'Logistics', 'Education']),
            'website' => fake()->url(),
            'email' => fake()->companyEmail(),
            'phone' => fake()->numerify('079#######'),
            'city' => fake()->city(),
            'country' => 'India',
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

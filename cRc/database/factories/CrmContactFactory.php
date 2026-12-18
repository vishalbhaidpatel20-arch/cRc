<?php

namespace Database\Factories;

use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmContact>
 */
class CrmContactFactory extends Factory
{
    protected $model = CrmContact::class;

    public function definition(): array
    {
        return [
            'crm_account_id' => CrmAccount::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('98########'),
            'whatsapp' => fake()->numerify('98########'),
            'designation' => fake()->jobTitle(),
            'department' => fake()->word(),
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

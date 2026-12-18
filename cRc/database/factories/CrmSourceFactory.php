<?php

namespace Database\Factories;

use App\Models\CrmSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmSource>
 */
class CrmSourceFactory extends Factory
{
    protected $model = CrmSource::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->bothify('Source ####'), 'is_active' => true];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

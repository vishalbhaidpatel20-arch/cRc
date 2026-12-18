<?php

namespace Database\Factories;

use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmActivity>
 */
class CrmActivityFactory extends Factory
{
    protected $model = CrmActivity::class;

    public function definition(): array
    {
        return [
            'crm_lead_id' => CrmLead::factory(),
            'user_id' => User::factory(),
            'kind' => 'call',
            'body' => fake()->sentence(),
            'occurred_at' => now()->utc(),
            'status' => 'done',
        ];
    }

    /** Planned work (Tasks, Meetings, Calls pages): open, due later. */
    public function planned(string $kind = 'task'): static
    {
        return $this->state(fn () => [
            'kind' => $kind, 'title' => fake()->sentence(4), 'body' => null, 'status' => 'open',
            'due_at' => now()->utc()->addDay(), 'occurred_at' => null, 'crm_lead_id' => null,
        ]);
    }
}

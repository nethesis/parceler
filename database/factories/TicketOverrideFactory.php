<?php

namespace Database\Factories;

use App\Models\TicketOverride;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketOverride>
 */
class TicketOverrideFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'system_id' => fake()->unique()->uuid(),
            'ticket' => fake()->numberBetween(0, 99),
        ];
    }
}

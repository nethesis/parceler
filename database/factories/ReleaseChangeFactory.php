<?php

namespace Database\Factories;

use App\Models\Release;
use App\Models\ReleaseChange;
use App\ReleaseState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReleaseChange>
 */
class ReleaseChangeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'release_id' => Release::factory(),
            'snapshot_id' => fn (array $attributes): int => Release::find($attributes['release_id'])->snapshot_id,
            'state' => ReleaseState::ROLLING,
            'percentage' => 0,
        ];
    }
}

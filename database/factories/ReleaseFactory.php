<?php

namespace Database\Factories;

use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Release>
 */
class ReleaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'snapshot_id' => Snapshot::factory(),
            'repository' => fn (array $attributes): string => Snapshot::find($attributes['snapshot_id'])->repository,
            'percentage' => 0,
            'state' => ReleaseState::ROLLING,
        ];
    }

    /**
     * Indicate that the release reached every machine.
     *
     * @return Factory<Release>
     */
    public function complete(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'percentage' => 100,
            'state' => ReleaseState::COMPLETE,
        ]);
    }

    /**
     * Indicate that the release is held at its percentage.
     *
     * @return Factory<Release>
     */
    public function held(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'state' => ReleaseState::HELD,
        ]);
    }

    /**
     * Indicate that the release waits for the rolling one to complete.
     *
     * @return Factory<Release>
     */
    public function waiting(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'percentage' => 0,
            'state' => ReleaseState::WAITING,
        ]);
    }
}

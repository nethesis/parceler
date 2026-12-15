<?php

namespace Database\Factories;

use App\Models\Snapshot;
use App\SnapshotState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Snapshot>
 */
class SnapshotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $repository = fake()->unique()->word();

        return [
            'repository' => $repository,
            'path' => "$repository/".fake()->unique()->numerify('##############'),
            'state' => SnapshotState::READY,
            'manifest' => [],
        ];
    }

    /**
     * Indicate that the snapshot is still being pulled.
     *
     * @return Factory<Snapshot>
     */
    public function pulling(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'state' => SnapshotState::PULLING,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\ScreenCluster;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScreenCluster>
 */
class ScreenClusterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city().' Cluster',
            'location' => fake()->city(),
            'active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Device;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id' => fake()->unique()->bothify('SCREEN-####??'),
            'code' => fake()->numerify('######'),
            'code_expires_at' => now()->addMinutes(10),
            'activated' => false,
        ];
    }
}

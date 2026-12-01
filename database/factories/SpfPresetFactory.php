<?php

namespace Database\Factories;

use App\Models\SpfPreset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpfPreset>
 */
class SpfPresetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => $this->faker->unique()->company(),
            'mechanisms' => 'include:_spf.'.$this->faker->unique()->domainName(),
        ];
    }
}

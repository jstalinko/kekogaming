<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Promo>
 */
class PromoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'code' => $this->faker->unique()->word,
            'type' => $this->faker->randomElement(['percent', 'nominal']),
            'value' => $this->faker->numberBetween(1, 100),
            'quota' => $this->faker->numberBetween(1, 100),
            'used' => $this->faker->numberBetween(1, 100),
            'status' => $this->faker->randomElement(['active', 'inactive']),
            'description' => $this->faker->sentence,
            
        ];
    }
}

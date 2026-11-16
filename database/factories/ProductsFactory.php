<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Products>
 */
class ProductsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'item' => $this->faker->text(10),
            'name' => $this->faker->text(10),
            'price' => $this->faker->randomNumber(),
            'service_id' => rand(1,50),
            'provider_id' => 1,
            'provider_item' => rand(1,100),
        ];
    }
}

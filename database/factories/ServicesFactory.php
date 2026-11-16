<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Services>
 */
class ServicesFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'name' => $this->faker->text(10),
            'category' => $this->faker->randomElement(['game','pulsa','voucher','token','pln','prepaid','postpaid','sosmed','internet','lainnya']),
            'description' => $this->faker->text(100),
            'image' => $this->faker->imageUrl(),
            'slug' => $this->faker->slug(),
            'required_form' => rand(1,3),
            'form_fields' => json_encode([
                $this->faker->randomElement(['Zone ID','User ID','Password','Token']),
                $this->faker->randomElement(['Zone ID','User ID','Password','Token']),
                $this->faker->randomElement(['Zone ID','User ID','Password','Token']),
            ]),
        ];
    }
}

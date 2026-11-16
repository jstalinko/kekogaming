<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Orders>
 */
class OrdersFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'user_id' => rand(1,100),
            'product_id' => rand(1,10),
            'invoice' => 'INV'.rand(100000,999999),
            'quantity' => 1,
            'reference' => $this->faker->word(),
            'note' => $this->faker->text(10),
            'data' => $this->faker->userName().'|'. $this->faker->password(),
            'total' => $this->faker->randomNumber(),
            'phone' => $this->faker->phoneNumber(),
            'payment_method' => $this->faker->word(),
            'status' => $this->faker->randomElement(['pending','processing','completed','cancelled']),
            'order_status' => $this->faker->randomElement(['pending','processing','completed','cancelled']),
            'fee' => $this->faker->randomNumber(),
            
        ];
    }
}

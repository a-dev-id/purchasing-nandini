<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\PurchaseRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'purchase_request_id' => PurchaseRequest::factory(),
            'name' => fake()->words(3, true),
            'file' => null,
            'specification' => fake()->optional()->sentence(),
            'qty' => fake()->randomFloat(3, 1, 1000),
            'unit' => fake()->randomElement(['piece', 'box', 'kilogram']),
            'status' => 'draft',
        ];
    }
}

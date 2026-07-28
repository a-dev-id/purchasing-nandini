<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\ItemVendor;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemVendor>
 */
class ItemVendorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'vendor_id' => Vendor::factory(),
            'file' => null,
            'price' => fake()->randomFloat(2, 1, 1000000),
            'last_purchase' => fake()->optional()->date(),
            'stock' => fake()->optional()->randomFloat(3, 0, 10000),
            'payment_method' => fake()->randomElement(['cash', 'bank_transfer', 'credit']),
            'status' => 'quoted',
        ];
    }
}

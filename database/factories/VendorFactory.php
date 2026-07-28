<?php

namespace Database\Factories;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' Test Vendor',
            'bank_account' => fake()->optional()->randomElement([
                'TEST BANK - 000000001 - Example Vendor One',
                'TEST BANK - 000000002 - Example Vendor Two',
            ]),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\PrMessage;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrMessage>
 */
class PrMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'purchase_request_id' => PurchaseRequest::factory(),
            'user_id' => User::factory(),
            'message' => fake()->sentence(),
        ];
    }
}

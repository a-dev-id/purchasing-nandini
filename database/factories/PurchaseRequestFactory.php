<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseRequest>
 */
class PurchaseRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'requester_id' => User::factory(),
            'title' => fake()->sentence(4),
            'date_needed' => fake()->dateTimeBetween('+1 day', '+2 months')->format('Y-m-d'),
            'priority' => fake()->randomElement(['normal', 'urgent']),
            'remarks' => fake()->optional()->sentence(),
            'status' => 'draft',
        ];
    }
}

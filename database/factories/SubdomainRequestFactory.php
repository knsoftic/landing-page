<?php

namespace Database\Factories;

use App\Models\SubdomainRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubdomainRequest>
 */
class SubdomainRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subdomain' => fake()->unique()->lexify('site-??????'),
            'purpose' => fake()->sentence(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\ApiEndpoint;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ApiEndpointFactory extends Factory
{
    protected $model = ApiEndpoint::class;

    public function definition(): array
    {
        $name = $this->faker->words(3, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'endpoint' => '/api/v1/'.Str::slug($name),
            'method' => $this->faker->randomElement(['GET', 'POST', 'PUT', 'DELETE']),
            'table_name' => null,
            'permission_id' => null,
            'is_active' => $this->faker->boolean(90),
            'use_ip_restriction' => $this->faker->boolean(20),
            'ip_whitelist' => null,
            'ip_blacklist' => null,
            'use_rate_limit' => $this->faker->boolean(50),
            'rate_limit_max' => $this->faker->numberBetween(10, 100),
            'rate_limit_period' => 60,
            'description' => $this->faker->sentence(),
        ];
    }
}

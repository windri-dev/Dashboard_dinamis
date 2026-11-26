<?php

namespace Database\Factories;

use App\Models\ApiAccessLog;
use App\Models\ApiEndpoint;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApiAccessLogFactory extends Factory
{
    protected $model = ApiAccessLog::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement([200, 201, 400, 401, 403, 404, 500]);
        $granted = in_array($status, [200, 201]);

        return [
            'api_endpoint_id' => ApiEndpoint::factory(),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
            'request_method' => $this->faker->randomElement(['GET', 'POST', 'PUT', 'DELETE']),
            'request_uri' => $this->faker->url(),
            'request_payload' => ['key' => 'value'],
            'response_status' => $status,
            'response_message' => $granted ? 'Success' : 'Error occurred',
            'access_granted' => $granted,
            'block_reason' => $granted ? null : 'Access denied',
            'execution_time' => $this->faker->randomFloat(4, 0.01, 2.0),
            'created_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }
}

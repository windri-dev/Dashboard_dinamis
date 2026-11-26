<?php

namespace Database\Seeders;

use App\Models\ApiAccessLog;
use App\Models\ApiEndpoint;
use Illuminate\Database\Seeder;

class ApiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create 10 API Endpoints
        ApiEndpoint::factory()
            ->count(10)
            ->create()
            ->each(function ($endpoint) {
                // For each endpoint, create 50 randomized access logs
                ApiAccessLog::factory()
                    ->count(50)
                    ->create([
                        'api_endpoint_id' => $endpoint->id,
                        'request_method' => $endpoint->method,
                        // Match request_uri with endpoint for better realism
                        'request_uri' => $endpoint->endpoint,
                    ]);
            });

        $this->command->info('API dummy data seeded successfully!');
    }
}

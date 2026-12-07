<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_user_endpoint_is_rate_limited(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $statuses = [];

        for ($i = 0; $i < 70; $i++) {
            $statuses[] = $this->getJson('/api/user')->status();
        }

        $this->assertContains(429, $statuses);
    }
}

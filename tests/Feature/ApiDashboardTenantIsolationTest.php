<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiDashboardTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_only_authenticated_users_current_team(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $teamA = $userA->personalTeam;
        $teamB = $userB->personalTeam;

        Sanctum::actingAs($userA);

        $response = $this->getJson('/api/subscriptions/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.team.id', $teamA->id)
            ->assertJsonPath('data.team.name', $teamA->name)
            ->assertJsonMissing([
                'id' => $teamB->id,
                'name' => $teamB->name,
            ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Feature;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_see_projects_from_another_team(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();

        /** @var User $userA */
        $userA = User::factory()->create(['current_team_id' => $teamA->id]);
        $teamA->users()->attach($userA->id, ['role' => 'owner']);

        Subscription::factory()->create([
            'team_id' => $teamA->id,
            'status' => 'active',
        ]);

        $projectA = Project::create([
            'team_id' => $teamA->id,
            'name' => 'Team A Project',
        ]);

        $projectB = Project::create([
            'team_id' => $teamB->id,
            'name' => 'Team B Project',
        ]);

        $response = $this->actingAs($userA)
            ->getJson('/projects');

        $response->assertOk();

        // مطابقة الهيكل المفروض من الكنترولر ['projects' => [...]]
        $response->assertJsonFragment([
            'id' => $projectA->id,
            'name' => 'Team A Project',
        ]);

        $response->assertJsonMissing([
            'id' => $projectB->id,
            'name' => 'Team B Project',
        ]);
    }

    public function test_user_cannot_delete_project_from_another_team(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();

        /** @var User $userA */
        $userA = User::factory()->create(['current_team_id' => $teamA->id]);
        $teamA->users()->attach($userA->id, ['role' => 'owner']);

        $projectB = Project::create([
            'team_id' => $teamB->id,
            'name' => 'Team B Project',
        ]);

        $this->actingAs($userA)
            ->deleteJson("/projects/{$projectB->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $projectB->id,
            'team_id' => $teamB->id,
        ]);
    }

    public function test_project_creation_always_uses_the_users_current_team(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();

        /** @var User $userA */
        $userA = User::factory()->create(['current_team_id' => $teamA->id]);
        $teamA->users()->attach($userA->id, ['role' => 'owner']);

        $plan = Plan::factory()->create();

        $feature = Feature::firstOrCreate(
            ['code' => 'projects_limit'],
            [
                'name' => 'Projects Limit',
                'unit' => null,
                'is_metered' => false,
                'is_boolean' => false,
                'sort_order' => 0,
            ]
        );

        PlanFeature::firstOrCreate(
            [
                'plan_id' => $plan->id,
                'feature_id' => $feature->id,
            ],
            [
                'limit_value' => 10,
                'bool_value' => false,
                'is_enabled' => true,
            ]
        );

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
        ]);

        // 3. إنشاء اشتراك فعال مرتبط بالسعر والفريق
        Subscription::factory()->create([
            'team_id' => $teamA->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($userA)
            ->postJson('/projects', [
                'name' => 'Created Project',
                'team_id' => $teamB->id,
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('projects', [
            'name' => 'Created Project',
            'team_id' => $teamA->id,
        ]);

        $this->assertDatabaseMissing('projects', [
            'name' => 'Created Project',
            'team_id' => $teamB->id,
        ]);
    }

    public function test_billing_manager_cannot_see_invoices_from_another_team(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();

        /** @var User $billingManager */
        $billingManager = User::factory()->create(['current_team_id' => $teamA->id]);

        $teamA->users()->attach($billingManager->id, [
            'role' => 'billing_manager',
        ]);

        $invoiceA = Invoice::create([
            'team_id' => $teamA->id,
            'status' => 'paid',
            'currency' => 'usd',
            'subtotal' => 1000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'paid_at' => now(),
        ]);

        $invoiceB = Invoice::create([
            'team_id' => $teamB->id,
            'status' => 'paid',
            'currency' => 'usd',
            'subtotal' => 2000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($billingManager)
            ->getJson('/subscriptions/invoices');

        $response->assertOk();

        $response->assertJsonFragment([
            'id' => $invoiceA->id,
        ]);

        $response->assertJsonMissing([
            'id' => $invoiceB->id,
        ]);
    }

    public function test_team_member_can_view_only_invoices_from_their_current_team(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();

        $member = User::factory()->create([
            'current_team_id' => $teamA->id,
        ]);

        $teamA->users()->attach($member->id, [
            'role' => 'member',
        ]);

        $invoiceA = Invoice::create([
            'team_id' => $teamA->id,
            'status' => 'paid',
            'currency' => 'usd',
            'subtotal' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $invoiceB = Invoice::create([
            'team_id' => $teamB->id,
            'status' => 'paid',
            'currency' => 'usd',
            'subtotal' => 200,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $response = $this->actingAs($member)
            ->get(route('invoices.index'));

        $response->assertOk();
        $response->assertViewHas('invoices', function ($invoices) use ($invoiceA, $invoiceB) {
            return $invoices->contains('id', $invoiceA->id)
                && ! $invoices->contains('id', $invoiceB->id);
        });
    }

    public function test_non_member_cannot_view_another_teams_invoices_page(): void
    {
        $team = Team::factory()->create();
        $outsider = User::factory()->create();

        $foreignInvoice = Invoice::create([
            'team_id' => $team->id,
            'status' => 'paid',
            'currency' => 'usd',
            'subtotal' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $response = $this->actingAs($outsider)
            ->get(route('invoices.index'));

        $response->assertOk();
        $response->assertViewHas('invoices', function ($invoices) use ($foreignInvoice) {
            return ! $invoices->contains('id', $foreignInvoice->id);
        });
    }
}

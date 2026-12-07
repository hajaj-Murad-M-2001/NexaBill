<?php

use App\Models\Feature;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamUser;
use App\Models\UsageRecord;
use App\Models\User;

function attachBillingRole(User $user, Team $team, string $role): void
{
    $team->users()->attach($user->id, [
        'role' => $role,
    ]);
}

it('uses the current team for the subscription dashboard', function () {
    $user = User::factory()->create();

    $team = Team::factory()->create([
        'owner_id' => $user->id,
        'personal_team' => false,
    ]);

    $team->users()->attach($user->id, [
        'role' => TeamUser::ROLE_OWNER,
    ]);

    $user->setCurrentTeam($team);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/subscriptions/dashboard');

    $response
        ->assertOk()
        ->assertJsonPath('data.team.id', $team->id);
});

it('returns grace usage separately in the subscription dashboard', function () {
    $user = User::factory()->create();
    $team = $user->personalTeam;

    $plan = Plan::factory()->create();

    $planPrice = PlanPrice::factory()->create([
        'plan_id' => $plan->id,
        'billing_interval' => 'monthly',
    ]);

    $pastDueSince = now()->subDay();

    $subscription = Subscription::factory()->create([
        'team_id' => $team->id,
        'plan_price_id' => $planPrice->id,
        'status' => 'past_due',
        'starts_at' => now()->subMonth(),
        'current_period_start' => now()->subMonth(),
        'ends_at' => now()->addDays(10),
        'past_due_since' => $pastDueSince,
    ]);

    $feature = Feature::create([
        'name' => 'API Grace Usage Test',
        'code' => 'api_grace_usage_test',
        'unit' => 'items',
        'is_metered' => true,
        'is_boolean' => false,
        'sort_order' => 30,
    ]);

    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'limit_value' => 100,
        'bool_value' => false,
        'is_enabled' => true,
    ]);

    UsageRecord::create([
        'subscription_id' => $subscription->id,
        'feature_id' => $feature->id,
        'used_quantity' => 5,
        'period_start' => $pastDueSince,
        'period_end' => $pastDueSince->copy()->addDays(
            (int) config('billing.grace_days', 7)
        ),
        'period_type' => UsageRecord::TYPE_GRACE,
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/subscriptions/dashboard');

    $response
        ->assertOk()
        ->assertJsonPath('data.features.0.grace_used', 5)
        ->assertJsonPath('data.features.0.used', 0);
});

it('denies invoice access to a normal member', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    attachBillingRole(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    $member->setCurrentTeam($team);

    $response = $this->actingAs($member, 'sanctum')
        ->getJson('/api/subscriptions/invoices');

    $response
        ->assertForbidden()
        ->assertJsonPath(
            'message',
            'You are not authorized to view this team invoices.'
        );
});

it('allows a billing manager to access invoices', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $billingManager = User::factory()->create();

    attachBillingRole(
        $billingManager,
        $team,
        TeamUser::ROLE_BILLING_MANAGER
    );

    $billingManager->setCurrentTeam($team);

    $response = $this->actingAs($billingManager, 'sanctum')
        ->getJson('/api/subscriptions/invoices');

    $response
        ->assertOk()
        ->assertJsonStructure([
            'status',
            'invoices',
        ]);
});

it('denies checkout access to a normal member', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    attachBillingRole(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    $member->setCurrentTeam($team);

    $planPrice = PlanPrice::factory()->create();

    $response = $this->actingAs($member, 'sanctum')
        ->postJson('/api/subscriptions/checkout', [
            'plan_price_id' => $planPrice->id,
        ]);

    $response
        ->assertForbidden()
        ->assertJsonPath(
            'message',
            'ليس لديك صلاحية إدارة الفوترة لهذا الفريق.'
        );
});
it('does not allow a billing manager to access invoices of another team', function () {
    $ownerA = User::factory()->create();
    $teamA = $ownerA->personalTeam;

    $billingManager = User::factory()->create();

    attachBillingRole(
        $billingManager,
        $teamA,
        TeamUser::ROLE_BILLING_MANAGER
    );

    $ownerB = User::factory()->create();
    $teamB = $ownerB->personalTeam;

    attachBillingRole(
        $billingManager,
        $teamB,
        TeamUser::ROLE_MEMBER
    );

    $billingManager->setCurrentTeam($teamB);

    $response = $this->actingAs($billingManager, 'sanctum')
        ->getJson('/api/subscriptions/invoices');

    $response->assertForbidden();
});

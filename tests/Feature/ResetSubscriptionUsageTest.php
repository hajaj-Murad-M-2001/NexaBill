<?php

use App\Models\Feature;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\UsageRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createUsageSubscription(string $billingInterval = 'monthly'): array
{
    $user = User::factory()->create();

    $team = Team::factory()->create([
        'owner_id' => $user->id,
    ]);

    $team->users()->attach($user->id, [
        'role' => 'owner',
    ]);

    $plan = Plan::factory()->create();

    $planPrice = PlanPrice::factory()->create([
        'plan_id' => $plan->id,
        'billing_interval' => $billingInterval,
    ]);

    $subscription = Subscription::factory()->create([
        'team_id' => $team->id,
        'plan_price_id' => $planPrice->id,
        'status' => 'active',
        'starts_at' => now()->subDays(30),
        'ends_at' => now()->addDays(30),
    ]);

    return compact(
        'user',
        'team',
        'plan',
        'planPrice',
        'subscription'
    );
}

function createTestFeature(bool $metered = true): Feature
{
    return Feature::create([
        'code' => 'test_feature_' . uniqid(),
        'name' => 'Test Feature',
        'unit' => 'items',
        'is_metered' => $metered,
        'is_boolean' => false,
        'sort_order' => 1,
    ]);
}

function attachTestPlanFeature(
    int $planId,
    int $featureId,
    bool $enabled = true
): PlanFeature {
    return PlanFeature::create([
        'plan_id' => $planId,
        'feature_id' => $featureId,
        'limit_value' => 100,
        'is_enabled' => $enabled,
    ]);
}

it('creates a new usage record for an expired metered feature period', function () {
    $data = createUsageSubscription();

    $feature = createTestFeature();

    attachTestPlanFeature(
        $data['plan']->id,
        $feature->id
    );

    $periodStart = now()->subDays(30);
    $periodEnd = now()->subDay();

    UsageRecord::create([
        'subscription_id' => $data['subscription']->id,
        'feature_id' => $feature->id,
        'used_quantity' => 25,
        'period_start' => $periodStart,
        'period_end' => $periodEnd,
    ]);

    $this->artisan('subscription:reset-usage')
        ->assertExitCode(0);

    expect(
        UsageRecord::where('subscription_id', $data['subscription']->id)
            ->where('feature_id', $feature->id)
            ->count()
    )->toBe(2);

    $newRecord = UsageRecord::where('subscription_id', $data['subscription']->id)
        ->where('feature_id', $feature->id)
        ->orderByDesc('period_start')
        ->first();

    expect($newRecord->used_quantity)->toBe(0)
        ->and($newRecord->period_start->toDateString())
        ->toBe($periodEnd->toDateString())
        ->and($newRecord->period_end->toDateString())
        ->toBe($periodEnd->copy()->addDays(30)->toDateString());
});

it('does not create another record when the current usage period has not expired', function () {
    $data = createUsageSubscription();

    $feature = createTestFeature();

    attachTestPlanFeature(
        $data['plan']->id,
        $feature->id
    );

    UsageRecord::create([
        'subscription_id' => $data['subscription']->id,
        'feature_id' => $feature->id,
        'used_quantity' => 10,
        'period_start' => now()->subDays(5),
        'period_end' => now()->addDays(25),
    ]);

    $this->artisan('subscription:reset-usage')
        ->assertExitCode(0);

    expect(
        UsageRecord::where('subscription_id', $data['subscription']->id)
            ->where('feature_id', $feature->id)
            ->count()
    )->toBe(1);
});

it('does not create usage records for non metered features', function () {
    $data = createUsageSubscription();

    $feature = createTestFeature(metered: false);

    attachTestPlanFeature(
        $data['plan']->id,
        $feature->id
    );

    $this->artisan('subscription:reset-usage')
        ->assertExitCode(0);

    expect(
        UsageRecord::where('subscription_id', $data['subscription']->id)
            ->where('feature_id', $feature->id)
            ->count()
    )->toBe(0);
});

it('does not create usage records for disabled metered features', function () {
    $data = createUsageSubscription();

    $feature = createTestFeature();

    attachTestPlanFeature(
        $data['plan']->id,
        $feature->id,
        enabled: false
    );

    $this->artisan('subscription:reset-usage')
        ->assertExitCode(0);

    expect(
        UsageRecord::where('subscription_id', $data['subscription']->id)
            ->where('feature_id', $feature->id)
            ->count()
    )->toBe(0);
});
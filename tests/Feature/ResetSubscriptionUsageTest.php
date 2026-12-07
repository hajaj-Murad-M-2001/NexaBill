
<?php

use App\Models\Feature;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\UsageRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createUsageSubscription(): array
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
        'billing_interval' => 'monthly',
    ]);

    $subscription = Subscription::factory()->create([
        'team_id' => $team->id,
        'plan_price_id' => $planPrice->id,
        'status' => 'active',
        'starts_at' => now()->subDays(30),
        'ends_at' => now()->addDays(30),
    ]);

    return compact('subscription');
}

function createTestFeature(): Feature
{
    return Feature::create([
        'code' => 'test_feature_'.uniqid(),
        'name' => 'Test Feature',
        'unit' => 'items',
        'is_metered' => true,
        'is_boolean' => false,
        'sort_order' => 1,
    ]);
}

it('does not create or modify usage records', function () {
    $data = createUsageSubscription();
    $feature = createTestFeature();

    $record = UsageRecord::create([
        'subscription_id' => $data['subscription']->id,
        'feature_id' => $feature->id,
        'used_quantity' => 25,
        'period_start' => now()->subDays(30),
        'period_end' => now()->addDays(30),
        'period_type' => UsageRecord::TYPE_BILLING,
    ]);

    $this->artisan('subscription:reset-usage')
        ->assertExitCode(0);

    $record->refresh();

    expect(UsageRecord::count())->toBe(1)
        ->and($record->used_quantity)->toBe(25);
});

it('reports invalid usage records without modifying them', function () {
    $data = createUsageSubscription();
    $feature = createTestFeature();

    $record = UsageRecord::create([
        'subscription_id' => $data['subscription']->id,
        'feature_id' => $feature->id,
        'used_quantity' => 10,
        'period_start' => now(),
        'period_end' => now()->subDay(),
        'period_type' => UsageRecord::TYPE_BILLING,
    ]);

    $this->artisan('subscription:reset-usage')
        ->expectsOutputToContain('Invalid records: 1')
        ->assertExitCode(0);

    $record->refresh();

    expect(UsageRecord::count())->toBe(1)
        ->and($record->used_quantity)->toBe(10)
        ->and($record->period_end->lessThanOrEqualTo($record->period_start))->toBeTrue();
});

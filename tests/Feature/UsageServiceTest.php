<?php

namespace Tests\Feature;

use App\Models\Feature;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\UsageRecord;
use App\Models\User;
use App\Notifications\FeatureUsageWarning;
use App\Services\UsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UsageServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_subscription_records_usage_in_billing_period(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();
        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
            'past_due_since' => null,
        ]);

        $feature = Feature::create([
            'name' => 'Usage Test',
            'code' => 'usage_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 1,
        ]);

        app(UsageService::class)->recordUsage($team, $feature->code, 3);

        $this->assertDatabaseHas('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 3,
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        $this->assertDatabaseMissing('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'period_type' => UsageRecord::TYPE_GRACE,
        ]);
    }

    public function test_past_due_subscription_records_usage_in_grace_period(): void
    {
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
            'name' => 'Grace Usage Test',
            'code' => 'grace_usage_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 2,
        ]);

        app(UsageService::class)->recordUsage($team, $feature->code, 5);

        $this->assertDatabaseHas('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 5,
            'period_type' => UsageRecord::TYPE_GRACE,
            'period_start' => $pastDueSince->toDateTimeString(),
        ]);

        $this->assertDatabaseMissing('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);
    }

    public function test_usage_warning_is_not_sent_during_grace_period(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $pastDueSince = now()->subDay();

        Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'past_due',
            'starts_at' => now()->subMonth(),
            'current_period_start' => now()->subMonth(),
            'ends_at' => now()->addDays(10),
            'past_due_since' => $pastDueSince,
        ]);

        $feature = Feature::create([
            'name' => 'Grace Warning Test',
            'code' => 'grace_warning_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 13,
        ]);

        PlanFeature::create([
            'plan_id' => $plan->id,
            'feature_id' => $feature->id,
            'limit_value' => 100,
            'bool_value' => false,
            'is_enabled' => true,
        ]);

        app(UsageService::class)->recordUsage(
            $team,
            $feature->code,
            85
        );

        Notification::assertNothingSent();

        $this->assertDatabaseHas('usage_records', [
            'feature_id' => $feature->id,
            'used_quantity' => 85,
            'period_type' => UsageRecord::TYPE_GRACE,
        ]);
    }

    public function test_record_usage_ignores_zero_quantity(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Zero Quantity Test',
            'code' => 'zero_quantity_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 14,
        ]);

        app(UsageService::class)->recordUsage($team, $feature->code, 0);

        $this->assertDatabaseMissing('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
        ]);
    }

    public function test_record_usage_ignores_negative_quantity(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Negative Quantity Test',
            'code' => 'negative_quantity_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 15,
        ]);

        app(UsageService::class)->recordUsage($team, $feature->code, -5);

        $this->assertDatabaseMissing('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
        ]);
    }

    public function test_release_usage_does_not_modify_another_subscription_record(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $otherUser = User::factory()->create();
        $otherTeam = $otherUser->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $otherSubscription = Subscription::factory()->create([
            'team_id' => $otherTeam->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Release Isolation Test',
            'code' => 'release_isolation_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 16,
        ]);

        $record = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 10,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        $otherRecord = UsageRecord::create([
            'subscription_id' => $otherSubscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 20,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->releaseUsage(
            $team,
            $feature->code,
            5
        );

        $this->assertSame(5, $record->fresh()->used_quantity);
        $this->assertSame(20, $otherRecord->fresh()->used_quantity);
    }

    public function test_release_usage_only_modifies_matching_period_type(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Period Type Isolation Test',
            'code' => 'period_type_isolation_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 17,
        ]);

        $billingRecord = UsageRecord::create([
            'subscription_id' => $team->activeSubscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 10,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        $graceRecord = UsageRecord::create([
            'subscription_id' => $team->activeSubscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 20,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_GRACE,
        ]);

        app(UsageService::class)->releaseUsage(
            $team,
            $feature->code,
            5
        );

        $this->assertSame(5, $billingRecord->fresh()->used_quantity);
        $this->assertSame(20, $graceRecord->fresh()->used_quantity);
    }

    public function test_release_usage_never_goes_below_zero(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Release Minimum Test',
            'code' => 'release_minimum_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 18,
        ]);

        $record = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 3,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->releaseUsage(
            $team,
            $feature->code,
            10
        );

        $this->assertSame(0, $record->fresh()->used_quantity);
    }

    public function test_release_usage_does_not_modify_records_after_grace_period_expires(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'past_due',
            'starts_at' => now()->subMonth(),
            'current_period_start' => now()->subMonth(),
            'ends_at' => now()->subDays(10),
            'past_due_since' => now()->subDays(10),
        ]);

        $feature = Feature::create([
            'name' => 'Expired Grace Release Test',
            'code' => 'expired_grace_release_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 19,
        ]);

        $record = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 15,
            'period_start' => now()->subDays(10),
            'period_end' => now()->subDay(),
            'period_type' => UsageRecord::TYPE_GRACE,
        ]);

        app(UsageService::class)->releaseUsage(
            $team,
            $feature->code,
            5
        );

        $this->assertSame(15, $record->fresh()->used_quantity);
    }

    public function test_release_usage_does_not_modify_records_after_canceled_subscription_expires(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'canceled',
            'starts_at' => now()->subMonth(),
            'current_period_start' => now()->subMonth(),
            'ends_at' => now()->subDay(),
            'canceled_at' => now()->subDays(2),
        ]);

        $feature = Feature::create([
            'name' => 'Expired Cancellation Release Test',
            'code' => 'expired_cancellation_release_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 20,
        ]);

        $record = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 15,
            'period_start' => now()->subMonth(),
            'period_end' => now()->subDay(),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->releaseUsage(
            $team,
            $feature->code,
            5
        );

        $this->assertSame(15, $record->fresh()->used_quantity);
    }

    public function test_release_usage_works_during_remaining_canceled_period(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'canceled',
            'starts_at' => now()->subMonth(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(10),
            'canceled_at' => now()->subDay(),
        ]);

        $feature = Feature::create([
            'name' => 'Canceled Active Period Test',
            'code' => 'canceled_active_period_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 21,
        ]);

        $record = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 15,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(10),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->releaseUsage(
            $team,
            $feature->code,
            5
        );

        $this->assertSame(10, $record->fresh()->used_quantity);
    }

    public function test_canceled_subscription_with_future_end_records_billing_usage(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();
        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'canceled',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(10),
            'canceled_at' => now()->subDay(),
            'past_due_since' => null,
        ]);

        $feature = Feature::create([
            'name' => 'Canceled Usage Test',
            'code' => 'canceled_usage_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 3,
        ]);

        app(UsageService::class)->recordUsage($team, $feature->code, 4);

        $this->assertDatabaseHas('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 4,
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        $this->assertDatabaseMissing('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'period_type' => UsageRecord::TYPE_GRACE,
        ]);
    }

    public function test_past_due_subscription_after_grace_period_does_not_record_usage(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $pastDueSince = now()->subDays(
            (int) config('billing.grace_days', 7) + 1
        );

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
            'name' => 'Expired Grace Test',
            'code' => 'expired_grace_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 4,
        ]);

        app(UsageService::class)->recordUsage(
            $team,
            $feature->code,
            2
        );

        $this->assertDatabaseMissing('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
        ]);
    }

    public function test_canceled_subscription_after_end_date_does_not_record_usage(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'canceled',
            'starts_at' => now()->subMonth(),
            'current_period_start' => now()->subMonth(),
            'ends_at' => now()->subDay(),
            'canceled_at' => now()->subDays(2),
            'past_due_since' => null,
        ]);

        $feature = Feature::create([
            'name' => 'Expired Cancellation Test',
            'code' => 'expired_cancellation_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 5,
        ]);

        app(UsageService::class)->recordUsage(
            $team,
            $feature->code,
            2
        );

        $this->assertDatabaseMissing('usage_records', [
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
        ]);
    }

    public function test_release_usage_during_past_due_decrements_grace_only(): void
    {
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
            'name' => 'Release Usage Test',
            'code' => 'release_usage_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 6,
        ]);

        $billingRecord = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 10,
            'period_start' => now()->subMonth(),
            'period_end' => now()->addDays(10),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        $graceRecord = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 5,
            'period_start' => $pastDueSince,
            'period_end' => $pastDueSince->copy()->addDays(
                (int) config('billing.grace_days', 7)
            ),
            'period_type' => UsageRecord::TYPE_GRACE,
        ]);

        app(UsageService::class)->releaseUsage(
            $team,
            $feature->code,
            2
        );

        $this->assertDatabaseHas('usage_records', [
            'id' => $graceRecord->id,
            'used_quantity' => 3,
        ]);

        $this->assertDatabaseHas('usage_records', [
            'id' => $billingRecord->id,
            'used_quantity' => 10,
        ]);
    }

    public function test_release_usage_never_reduces_usage_below_zero(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
            'past_due_since' => null,
        ]);

        $feature = Feature::create([
            'name' => 'Release Limit Test',
            'code' => 'release_limit_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 7,
        ]);

        $record = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 3,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->releaseUsage(
            $team,
            $feature->code,
            10
        );

        $this->assertDatabaseHas('usage_records', [
            'id' => $record->id,
            'used_quantity' => 0,
        ]);
    }

    public function test_release_usage_ignores_zero_or_negative_quantity(): void
    {
        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Invalid Release Test',
            'code' => 'invalid_release_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 8,
        ]);

        $record = UsageRecord::create([
            'subscription_id' => $subscription->id,
            'feature_id' => $feature->id,
            'used_quantity' => 5,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        $service = app(UsageService::class);

        $service->releaseUsage($team, $feature->code, 0);
        $service->releaseUsage($team, $feature->code, -3);

        $this->assertDatabaseHas('usage_records', [
            'id' => $record->id,
            'used_quantity' => 5,
        ]);
    }

    public function test_usage_warning_is_not_sent_for_missing_feature(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        app(UsageService::class)->checkAndNotifyUsageThreshold(
            $team,
            'non_existing_feature'
        );

        Notification::assertNothingSent();
    }

    public function test_usage_warning_is_not_sent_for_boolean_feature(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Boolean Feature Test',
            'code' => 'boolean_feature_test',
            'unit' => null,
            'is_metered' => false,
            'is_boolean' => true,
            'sort_order' => 9,
        ]);

        app(UsageService::class)->checkAndNotifyUsageThreshold(
            $team,
            $feature->code
        );

        Notification::assertNothingSent();
    }

    public function test_usage_warning_is_not_sent_for_unlimited_feature(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Unlimited Feature Test',
            'code' => 'unlimited_feature_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 10,
        ]);

        PlanFeature::create([
            'plan_id' => $plan->id,
            'feature_id' => $feature->id,
            'limit_value' => null,
            'bool_value' => false,
            'is_enabled' => true,
        ]);

        app(UsageService::class)->checkAndNotifyUsageThreshold(
            $team,
            $feature->code
        );

        Notification::assertNothingSent();
    }

    public function test_usage_warning_is_sent_when_usage_reaches_80_percent(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Warning Threshold Test',
            'code' => 'warning_threshold_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 11,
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
            'used_quantity' => 80,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->checkAndNotifyUsageThreshold(
            $team,
            $feature->code
        );

        Notification::assertSentTo(
            $user,
            FeatureUsageWarning::class,
            function ($notification) {
                return $notification->currentUsage === 80
                    && $notification->limit === 100
                    && $notification->percentage === 80.0;
            }
        );
    }

    public function test_usage_warning_can_be_sent_again_in_a_new_billing_period(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDays(31),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'New Billing Period Warning',
            'code' => 'new_billing_period_warning',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 22,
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
            'used_quantity' => 80,
            'period_start' => $subscription->current_period_start,
            'period_end' => $subscription->ends_at,
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->checkAndNotifyUsageThreshold(
            $team,
            $feature->code
        );

        Notification::assertSentTo(
            $user,
            FeatureUsageWarning::class
        );
    }

    public function test_usage_warning_is_not_sent_when_limit_is_reached(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Full Limit Test',
            'code' => 'full_limit_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 12,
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
            'used_quantity' => 100,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->checkAndNotifyUsageThreshold(
            $team,
            $feature->code
        );

        Notification::assertNothingSent();
    }

    public function test_usage_warning_is_not_sent_below_80_percent(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $team = $user->personalTeam;

        $plan = Plan::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ]);

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'current_period_start' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $feature = Feature::create([
            'name' => 'Below 80 Test',
            'code' => 'below_80_test',
            'unit' => 'items',
            'is_metered' => true,
            'is_boolean' => false,
            'sort_order' => 12,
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
            'used_quantity' => 79,
            'period_start' => now()->subDay(),
            'period_end' => now()->addDays(29),
            'period_type' => UsageRecord::TYPE_BILLING,
        ]);

        app(UsageService::class)->checkAndNotifyUsageThreshold(
            $team,
            $feature->code
        );

        Notification::assertNothingSent();
    }
}

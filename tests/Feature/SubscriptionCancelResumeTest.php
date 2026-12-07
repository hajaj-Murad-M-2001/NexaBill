<?php

namespace Tests\Feature;

use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\StripeSubscriptionGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Stripe\Exception\ApiConnectionException;
use Tests\TestCase;

class SubscriptionCancelResumeTest extends TestCase
{
    use RefreshDatabase;

    private function subscriptionFor(User $user, array $attributes = []): Subscription
    {
        return Subscription::factory()->create(array_merge([
            'team_id' => $user->personalTeam->id,
            'status' => 'active',
            'gateway' => 'stripe',
            'gateway_subscription_id' => 'sub_ui_1',
            'ends_at' => now()->addDays(10),
        ], $attributes));
    }

    public function test_cancel_tells_stripe_and_schedules_cancellation(): void
    {
        $user = User::factory()->create();
        $subscription = $this->subscriptionFor($user);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')->once()->with('sub_ui_1', true);
        });
        /** @var User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.cancel'))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $fresh = $subscription->fresh();

        $this->assertNotNull($fresh->canceled_at);
        $this->assertSame('active', $fresh->status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'team_id' => $user->personalTeam->id,
            'action' => 'subscription.cancellation_scheduled',
            'category' => 'subscription',
            'subject_id' => $subscription->id,
        ]);
    }

    public function test_cancel_does_nothing_locally_if_stripe_fails(): void
    {
        $user = User::factory()->create();
        $subscription = $this->subscriptionFor($user);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')->once()->andThrow(new ApiConnectionException('boom'));
        });
        /** @var User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.cancel'))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('error');

        $this->assertNull($subscription->fresh()->canceled_at);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'subscription.cancellation_scheduled',
            'subject_id' => $subscription->id,
        ]);
    }

    public function test_cancel_without_subscription_does_not_call_stripe(): void
    {
        $user = User::factory()->create();

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });
        /** @var User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.cancel'))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('error');
    }

    public function test_cancel_of_local_only_subscription_does_not_call_stripe(): void
    {
        $user = User::factory()->create();
        $subscription = $this->subscriptionFor($user, ['gateway' => null, 'gateway_subscription_id' => null]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });
        /** @var User $user */
        $this->actingAs($user)->post(route('subscriptions.cancel'))->assertSessionHas('success');

        $this->assertNotNull($subscription->fresh()->canceled_at);
    }

    public function test_resume_tells_stripe_and_clears_cancellation(): void
    {
        $user = User::factory()->create();
        $subscription = $this->subscriptionFor($user, ['canceled_at' => now()->subDay()]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')->once()->with('sub_ui_1', false);
        });
        /** @var User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.resume'))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $this->assertNull($subscription->fresh()->canceled_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'team_id' => $user->personalTeam->id,
            'action' => 'subscription.resumed',
            'category' => 'subscription',
            'subject_id' => $subscription->id,
        ]);
    }

    public function test_resume_is_refused_when_nothing_is_scheduled_for_cancellation(): void
    {
        $user = User::factory()->create();
        $this->subscriptionFor($user, ['canceled_at' => null]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });
        /** @var User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.resume'))
            ->assertSessionHas('error');
    }

    public function test_free_plan_activation_creates_audit_log(): void
    {
        $user = User::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'price' => 0,
            'gateway' => null,
            'gateway_price_id' => null,
        ]);

        $this->actingAs($user)
            ->post(route('subscriptions.subscribe'), [
                'plan_price_id' => $planPrice->id,
            ])
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $subscription = Subscription::where(
            'team_id',
            $user->personalTeam->id
        )->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'team_id' => $user->personalTeam->id,
            'action' => 'subscription.activated',
            'category' => 'subscription',
            'subject_id' => $subscription->id,
        ]);
    }

    public function test_free_plan_subscription_has_no_expiration_and_keeps_access(): void
    {
        $user = User::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'price' => 0,
            'gateway' => null,
            'gateway_price_id' => null,
        ]);

        $this->actingAs($user)
            ->post(route('subscriptions.subscribe'), [
                'plan_price_id' => $planPrice->id,
            ])
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $subscription = Subscription::where(
            'team_id',
            $user->personalTeam->id
        )->firstOrFail();

        $this->assertNull($subscription->ends_at);

        $subscription->forceFill([
            'starts_at' => now()->subYears(2),
            'current_period_start' => now()->subYears(2),
        ])->save();

        $this->assertTrue($subscription->fresh()->isWithinAccessPeriod());
        $this->assertTrue(
            $user->personalTeam->fresh()->activeSubscription !== null
        );
    }

    public function test_resume_does_not_modify_subscription_if_stripe_fails(): void
    {
        $user = User::factory()->create();

        $subscription = $this->subscriptionFor($user, [
            'canceled_at' => now()->subDay(),
            'cancellation_reason' => 'Too expensive',
        ]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')
                ->once()
                ->with('sub_ui_1', false)
                ->andThrow(new ApiConnectionException('Stripe unavailable'));
        });

        $this->actingAs($user)
            ->post(route('subscriptions.resume'))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('error');

        $fresh = $subscription->fresh();

        $this->assertNotNull($fresh->canceled_at);
        $this->assertSame('Too expensive', $fresh->cancellation_reason);

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'subscription.resumed',
            'subject_id' => $subscription->id,
        ]);
    }
}

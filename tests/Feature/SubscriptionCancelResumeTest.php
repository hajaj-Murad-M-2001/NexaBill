<?php

namespace Tests\Feature;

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
            /** @var \App\Models\User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.cancel'))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $fresh = $subscription->fresh();

        $this->assertNotNull($fresh->canceled_at);
        $this->assertSame('active', $fresh->status); // فعّال لحد نهاية الدورة
    }

    public function test_cancel_does_nothing_locally_if_stripe_fails(): void
    {
        $user = User::factory()->create();
        $subscription = $this->subscriptionFor($user);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')->once()->andThrow(new ApiConnectionException('boom'));
        });
            /** @var \App\Models\User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.cancel'))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('error');

        $this->assertNull($subscription->fresh()->canceled_at);
    }

    public function test_cancel_without_subscription_does_not_call_stripe(): void
    {
        $user = User::factory()->create();

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });
        /** @var \App\Models\User $user */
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
            /** @var \App\Models\User $user */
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
            /** @var \App\Models\User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.resume'))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('success');

        $this->assertNull($subscription->fresh()->canceled_at);
    }

    public function test_resume_is_refused_when_nothing_is_scheduled_for_cancellation(): void
    {
        $user = User::factory()->create();
        $this->subscriptionFor($user, ['canceled_at' => null]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });
                /** @var \App\Models\User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.resume'))
            ->assertSessionHas('error');
    }
}
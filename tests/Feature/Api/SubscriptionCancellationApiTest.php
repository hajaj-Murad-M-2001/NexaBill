<?php

namespace Tests\Feature\Api;

use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamUser;
use App\Models\User;
use App\Services\Billing\StripeSubscriptionGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Stripe\Exception\ApiConnectionException;
use Tests\TestCase;

class SubscriptionCancellationApiTest extends TestCase
{
    use RefreshDatabase;

    private function subscriptionFor(Team $team, array $attributes = []): Subscription
    {
        return Subscription::factory()->create(array_merge([
            'team_id' => $team->id,
            'status' => 'active',
            'gateway' => 'stripe',
            'gateway_subscription_id' => 'sub_api_1',
            'ends_at' => now()->addDays(10),
        ], $attributes));
    }

    private function teamWithOwner(): array
    {
        $owner = User::factory()->create();

        $team = Team::factory()->create([
            'owner_id' => $owner->id,
        ]);

        $team->users()->attach($owner->id, [
            'role' => TeamUser::ROLE_OWNER,
        ]);

        $owner->setCurrentTeam($team);

        return [$owner, $team];
    }

    public function test_owner_can_schedule_subscription_cancellation_via_api(): void
    {
        [$owner, $team] = $this->teamWithOwner();

        $subscription = $this->subscriptionFor($team);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')
                ->once()
                ->with('sub_api_1', true);
        });

        $response = $this->actingAs($owner)
            ->postJson('/api/subscriptions/cancel', [
                'reason' => 'Too expensive',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $fresh = $subscription->fresh();

        $this->assertNotNull($fresh->canceled_at);
        $this->assertSame('active', $fresh->status);
        $this->assertSame('Too expensive', $fresh->cancellation_reason);
    }

    public function test_billing_manager_can_schedule_subscription_cancellation_via_api(): void
    {
        [$owner, $team] = $this->teamWithOwner();

        $billingManager = User::factory()->create();

        $team->users()->attach($billingManager->id, [
            'role' => TeamUser::ROLE_BILLING_MANAGER,
        ]);

        $billingManager->setCurrentTeam($team);

        $this->subscriptionFor($team);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')
                ->once()
                ->with('sub_api_1', true);
        });
        
        /** @var \App\Models\User $billingManager */
        $response = $this->actingAs($billingManager)
            ->postJson('/api/subscriptions/cancel');

        $response->assertStatus(200);
    }

    public function test_member_cannot_schedule_subscription_cancellation_via_api(): void
    {
        [$owner, $team] = $this->teamWithOwner();

        $member = User::factory()->create();

        $team->users()->attach($member->id, [
            'role' => TeamUser::ROLE_MEMBER,
        ]);

        $member->setCurrentTeam($team);

        $this->subscriptionFor($team);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });
    /** @var \App\Models\User $member */     
       $response = $this->actingAs($member)
            ->postJson('/api/subscriptions/cancel');

        $response->assertStatus(403);
    }

    public function test_api_cancel_does_not_modify_database_when_stripe_fails(): void
    {
        [$owner, $team] = $this->teamWithOwner();

        $subscription = $this->subscriptionFor($team);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')
                ->once()
                ->with('sub_api_1', true)
                ->andThrow(new ApiConnectionException('Stripe unavailable'));
        });

        $response = $this->actingAs($owner)
            ->postJson('/api/subscriptions/cancel');

        $response->assertStatus(502);

        $fresh = $subscription->fresh();

        $this->assertNull($fresh->canceled_at);
        $this->assertSame('active', $fresh->status);
    }

    public function test_owner_can_resume_scheduled_subscription_via_api(): void
    {
        [$owner, $team] = $this->teamWithOwner();

        $subscription = $this->subscriptionFor($team, [
            'canceled_at' => now()->subDay(),
        ]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('setCancelAtPeriodEnd')
                ->once()
                ->with('sub_api_1', false);
        });

        $response = $this->actingAs($owner)
            ->postJson('/api/subscriptions/resume');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $this->assertNull($subscription->fresh()->canceled_at);
        $this->assertSame('active', $subscription->fresh()->status);
    }

    public function test_member_cannot_resume_scheduled_subscription_via_api(): void
    {
        [$owner, $team] = $this->teamWithOwner();

        $member = User::factory()->create();

        $team->users()->attach($member->id, [
            'role' => TeamUser::ROLE_MEMBER,
        ]);

        $member->setCurrentTeam($team);

        $subscription = $this->subscriptionFor($team, [
            'canceled_at' => now()->subDay(),
        ]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });
            /** @var \App\Models\User $member */
        $response = $this->actingAs($member)
            ->postJson('/api/subscriptions/resume');

        $response->assertStatus(403);

        $this->assertNotNull($subscription->fresh()->canceled_at);
    }

    public function test_api_resume_is_rejected_when_cancellation_is_not_scheduled(): void
    {
        [$owner, $team] = $this->teamWithOwner();

        $this->subscriptionFor($team, [
            'canceled_at' => null,
        ]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });

        $response = $this->actingAs($owner)
            ->postJson('/api/subscriptions/resume');

        $response->assertStatus(400);
    }
}

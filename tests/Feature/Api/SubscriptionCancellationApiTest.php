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
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'team_id' => $team->id,
            'action' => 'subscription.cancellation_scheduled',
            'category' => 'subscription',
            'subject_id' => $subscription->id,
        ]);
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

        /** @var User $billingManager */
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
        /** @var User $member */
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
        $this->assertDatabaseMissing('audit_logs', [
            'team_id' => $team->id,
            'action' => 'subscription.cancellation_scheduled',
        ]);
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
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'team_id' => $team->id,
            'action' => 'subscription.resumed',
            'category' => 'subscription',
            'subject_id' => $subscription->id,
        ]);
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
        /** @var User $member */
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

    public function test_admin_in_another_team_cannot_cancel_or_resume_subscription(): void
    {
        [$ownerA, $teamA] = $this->teamWithOwner();
        [$ownerB, $teamB] = $this->teamWithOwner();

        $admin = User::factory()->create();

        $teamA->users()->attach($admin->id, [
            'role' => TeamUser::ROLE_ADMIN,
        ]);

        $teamB->users()->attach($admin->id, [
            'role' => TeamUser::ROLE_MEMBER,
        ]);

        $admin->setCurrentTeam($teamB);

        $subscription = $this->subscriptionFor($teamB, [
            'canceled_at' => now()->subDay(),
        ]);

        $this->mock(StripeSubscriptionGateway::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('setCancelAtPeriodEnd');
        });

        $this->actingAs($admin)
            ->postJson('/api/subscriptions/cancel')
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson('/api/subscriptions/resume')
            ->assertForbidden();

        $this->assertNotNull($subscription->fresh()->canceled_at);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionDeletedWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $uri = '/stripe/webhook';

    private string $secret = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.webhook_secret' => $this->secret]);
    }

    private function postStripeEvent(array $event)
    {
        $payload = json_encode($event);
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->secret);

        return $this->call('POST', $this->uri, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload);
    }

    public function test_subscription_deleted_ends_the_subscription_and_access(): void
    {
        $team = Team::factory()->create();
        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'active',
            'ends_at' => now()->subSecond(),
            'canceled_at' => now()->subDays(5),
            'gateway_subscription_id' => 'sub_deleted_1',
        ]);

        $this->postStripeEvent([
            'id' => 'evt_deleted_1',
            'object' => 'event',
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => 'sub_deleted_1', 'status' => 'canceled']],
        ])->assertOk();

        $this->assertSame('canceled', $subscription->fresh()->status);
        $this->assertFalse($team->fresh()->hasActiveSubscription());
    }

    public function test_subscription_deleted_preserves_cancellation_reason(): void
    {
        $team = Team::factory()->create();

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'active',
            'canceled_at' => now()->subDays(5),
            'cancellation_reason' => 'Too expensive',
            'gateway_subscription_id' => 'sub_deleted_reason_1',
        ]);

        $this->postStripeEvent([
            'id' => 'evt_deleted_reason_1',
            'object' => 'event',
            'type' => 'customer.subscription.deleted',
            'data' => [
                'object' => [
                    'id' => 'sub_deleted_reason_1',
                    'status' => 'canceled',
                ],
            ],
        ])->assertOk();

        $fresh = $subscription->fresh();

        $this->assertSame('canceled', $fresh->status);
        $this->assertSame('Too expensive', $fresh->cancellation_reason);
        $this->assertNotNull($fresh->canceled_at);
    }

    public function test_subscription_deleted_preserves_access_until_period_end(): void
    {
        $team = Team::factory()->create();

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'active',
            'canceled_at' => now()->subDays(5),
            'ends_at' => now()->addDays(5),
            'gateway_subscription_id' => 'sub_deleted_future_1',
        ]);

        $this->postStripeEvent([
            'id' => 'evt_deleted_future_1',
            'object' => 'event',
            'type' => 'customer.subscription.deleted',
            'data' => [
                'object' => [
                    'id' => 'sub_deleted_future_1',
                    'status' => 'canceled',
                ],
            ],
        ])->assertOk();

        $this->assertSame('canceled', $subscription->fresh()->status);
        $this->assertTrue($team->fresh()->hasActiveSubscription());
    }

    public function test_subscription_deleted_creates_one_audit_log(): void
    {
        $team = Team::factory()->create();

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'active',
            'gateway_subscription_id' => 'sub_deleted_audit_1',
        ]);

        $event = [
            'object' => 'event',
            'type' => 'customer.subscription.deleted',
            'data' => [
                'object' => [
                    'id' => 'sub_deleted_audit_1',
                    'status' => 'canceled',
                ],
            ],
        ];

        $this->postStripeEvent([
            ...$event,
            'id' => 'evt_deleted_audit_1',
        ])->assertOk();

        $this->postStripeEvent([
            ...$event,
            'id' => 'evt_deleted_audit_2',
        ])->assertOk();

        $this->assertSame(
            1,
            AuditLog::where('team_id', $team->id)
                ->where('action', 'subscription.canceled')
                ->count()
        );

        $this->assertDatabaseHas('audit_logs', [
            'team_id' => $team->id,
            'action' => 'subscription.canceled',
            'category' => 'subscription',
            'subject_id' => $subscription->id,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PlanPrice;
use App\Models\StripeWebhookEvent;
use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StripeWebhookIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private string $webhookUri = '/stripe/webhook';

    private string $secret = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.webhook_secret' => $this->secret,
        ]);
    }

    private function sendStripeEvent(
        array $event,
        ?string $secret = null
    ): TestResponse {
        $payload = json_encode($event);
        $timestamp = time();

        $signature = hash_hmac(
            'sha256',
            "{$timestamp}.{$payload}",
            $secret ?? $this->secret
        );

        return $this->call(
            'POST',
            $this->webhookUri,
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            ],
            $payload
        );
    }

    private function checkoutCompletedEvent(
        string $eventId,
        Team $team,
        PlanPrice $planPrice
    ): array {
        return [
            'id' => $eventId,
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_1',
                    'object' => 'checkout.session',
                    'subscription' => 'sub_test_1',
                    'customer' => 'cus_test_1',
                    'metadata' => [
                        'team_id' => (string) $team->id,
                        'plan_price_id' => (string) $planPrice->id,
                    ],
                ],
            ],
        ];
    }

    private function paymentSucceededEvent(string $eventId): array
    {
        return [
            'id' => $eventId,
            'object' => 'event',
            'type' => 'invoice.payment_succeeded',
            'data' => [
                'object' => [
                    'id' => 'in_test_1',
                    'object' => 'invoice',
                    'subscription' => 'sub_test_1',
                    'currency' => 'usd',
                    'subtotal' => 1000,
                    'amount_paid' => 1000,
                    'lines' => [
                        'data' => [
                            [
                                'period' => [
                                    'start' => now()->timestamp,
                                    'end' => now()->addMonth()->timestamp,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_same_event_sent_twice_is_processed_only_once(): void
    {
        $team = Team::factory()->create();
        $planPrice = PlanPrice::factory()->create();

        $event = $this->checkoutCompletedEvent(
            'evt_test_1',
            $team,
            $planPrice
        );

        $first = $this->sendStripeEvent($event);
        $second = $this->sendStripeEvent($event);

        $first
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $second
            ->assertOk()
            ->assertJson(['status' => 'already_processed']);

        $this->assertSame(
            1,
            Subscription::where(
                'gateway_subscription_id',
                'sub_test_1'
            )->count()
        );

        $this->assertDatabaseHas('audit_logs', [
            'team_id' => $team->id,
            'action' => 'subscription.activated',
            'category' => 'subscription',
        ]);

        $this->assertSame(
            1,
            AuditLog::where('action', 'subscription.activated')
                ->where('team_id', $team->id)
                ->count()
        );

        $this->assertSame(
            1,
            StripeWebhookEvent::where(
                'event_id',
                'evt_test_1'
            )->count()
        );

        $this->assertNotNull(
            StripeWebhookEvent::where(
                'event_id',
                'evt_test_1'
            )->first()->processed_at
        );
    }

    public function test_failed_event_is_not_marked_processed_and_succeeds_on_retry(): void
    {
        $team = Team::factory()->create();
        $planPrice = PlanPrice::factory()->create();

        $event = $this->paymentSucceededEvent('evt_test_2');

        $this->sendStripeEvent($event)->assertStatus(500);

        $record = StripeWebhookEvent::where(
            'event_id',
            'evt_test_2'
        )->first();

        $this->assertNotNull($record);
        $this->assertNull($record->processed_at);
        $this->assertNotNull($record->error);
        $this->assertSame(0, Invoice::count());

        $team->subscriptions()->create([
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'starts_at' => now(),
            'gateway' => 'stripe',
            'gateway_subscription_id' => 'sub_test_1',
            'gateway_customer_id' => 'cus_test_1',
        ]);

        $this->sendStripeEvent($event)
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $record->refresh();

        $this->assertNotNull($record->processed_at);
        $this->assertNull($record->error);

        $this->assertSame(
            1,
            Invoice::where(
                'gateway_invoice_id',
                'in_test_1'
            )->count()
        );
        $this->assertDatabaseHas('audit_logs', [
            'team_id' => $team->id,
            'action' => 'subscription.payment_succeeded',
            'category' => 'subscription',
        ]);

        $this->assertSame(
            1,
            AuditLog::where('action', 'subscription.payment_succeeded')
                ->where('team_id', $team->id)
                ->count()
        );
    }

    public function test_invalid_signature_is_rejected_and_nothing_is_stored(): void
    {
        $team = Team::factory()->create();
        $planPrice = PlanPrice::factory()->create();

        $event = $this->checkoutCompletedEvent(
            'evt_test_3',
            $team,
            $planPrice
        );

        $this->sendStripeEvent(
            $event,
            'whsec_wrong_secret'
        )->assertStatus(400);

        $this->assertSame(0, StripeWebhookEvent::count());
        $this->assertSame(0, Subscription::count());
    }
}

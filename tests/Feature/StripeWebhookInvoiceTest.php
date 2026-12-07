<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PlanPrice;
use App\Models\StripeWebhookEvent;
use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StripeWebhookInvoiceTest extends TestCase
{
    use RefreshDatabase;

    // غيّر المسار حسب routes عندك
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

    private function event(string $id, string $type, array $object): array
    {
        return [
            'id' => $id,
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $object],
        ];
    }

    private function invoiceObject(string $invoiceId, string $subscriptionId): array
    {
        return [
            'id' => $invoiceId,
            'object' => 'invoice',
            'subscription' => $subscriptionId,
            'currency' => 'usd',
            'subtotal' => 1000,
            'amount_paid' => 1000,
            'lines' => ['data' => [[
                'period' => [
                    'start' => now()->timestamp,
                    'end' => now()->addMonth()->timestamp,
                ],
            ]]],
        ];
    }

    private function checkoutObject(Team $team, PlanPrice $planPrice, string $subscriptionId): array
    {
        return [
            'id' => 'cs_test_'.$subscriptionId,
            'object' => 'checkout.session',
            'subscription' => $subscriptionId,
            'customer' => 'cus_test_1',
            'metadata' => [
                'team_id' => (string) $team->id,
                'plan_price_id' => (string) $planPrice->id,
            ],
        ];
    }

    public function test_two_checkout_events_for_same_subscription_create_one_subscription(): void
    {
        $team = Team::factory()->create();
        $planPrice = PlanPrice::factory()->create();
        $object = $this->checkoutObject($team, $planPrice, 'sub_checkout_1');

        // event ids مختلفة، نفس الاشتراك
        $this->postStripeEvent($this->event('evt_co_1', 'checkout.session.completed', $object))->assertOk();
        $this->postStripeEvent($this->event('evt_co_2', 'checkout.session.completed', $object))->assertOk();

        $this->assertSame(1, Subscription::where('gateway_subscription_id', 'sub_checkout_1')->count());
    }

    public function test_same_event_replayed_creates_one_invoice(): void
    {
        Subscription::factory()->create(['gateway_subscription_id' => 'sub_inv_1']);

        $event = $this->event('evt_inv_1', 'invoice.payment_succeeded', $this->invoiceObject('in_test_1', 'sub_inv_1'));

        $this->postStripeEvent($event)->assertOk()->assertJson(['status' => 'success']);
        $this->postStripeEvent($event)->assertOk()->assertJson(['status' => 'already_processed']);

        $this->assertSame(1, Invoice::where('gateway_invoice_id', 'in_test_1')->count());
    }

    public function test_same_invoice_in_two_different_events_creates_one_invoice(): void
    {
        Subscription::factory()->create(['gateway_subscription_id' => 'sub_inv_2']);

        $invoice = $this->invoiceObject('in_test_2', 'sub_inv_2');

        $this->postStripeEvent($this->event('evt_inv_2a', 'invoice.payment_succeeded', $invoice))->assertOk();
        $this->postStripeEvent($this->event('evt_inv_2b', 'invoice.payment_succeeded', $invoice))->assertOk();

        $this->assertSame(1, Invoice::where('gateway_invoice_id', 'in_test_2')->count());
    }

    public function test_invoice_arriving_before_checkout_is_retried_successfully(): void
    {
        $team = Team::factory()->create();
        $planPrice = PlanPrice::factory()->create();

        $invoiceEvent = $this->event(
            'evt_ooo_invoice',
            'invoice.payment_succeeded',
            $this->invoiceObject('in_test_3', 'sub_ooo_1')
        );

        // 1) الفاتورة توصل قبل الـ checkout => 500 وما بتنعلّم processed
        $this->postStripeEvent($invoiceEvent)->assertStatus(500);
        $this->assertNull(StripeWebhookEvent::where('event_id', 'evt_ooo_invoice')->first()->processed_at);
        $this->assertSame(0, Invoice::count());

        // 2) بعدين الـ checkout بيوصل وبينشئ الاشتراك
        $this->postStripeEvent($this->event(
            'evt_ooo_checkout',
            'checkout.session.completed',
            $this->checkoutObject($team, $planPrice, 'sub_ooo_1')
        ))->assertOk();

        // 3) Stripe بيعيد إرسال نفس حدث الفاتورة => بينجح وبتنعمل فاتورة وحدة
        $this->postStripeEvent($invoiceEvent)->assertOk()->assertJson(['status' => 'success']);

        $this->assertSame(1, Invoice::where('gateway_invoice_id', 'in_test_3')->count());
        $this->assertNotNull(StripeWebhookEvent::where('event_id', 'evt_ooo_invoice')->first()->processed_at);
    }

    public function test_stripe_invoice_fields_are_mapped_correctly(): void
    {
        $subscription = Subscription::factory()->create([
            'gateway_subscription_id' => 'sub_mapping_1',
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->addMonth(),
        ]);

        $periodStart = now()->startOfMonth()->timestamp;
        $periodEnd = now()->addMonth()->startOfMonth()->timestamp;

        $invoice = $this->invoiceObject(
            'in_mapping_1',
            'sub_mapping_1'
        );

        $invoice['currency'] = 'eur';
        $invoice['subtotal'] = 10000;
        $invoice['amount_paid'] = 8500;
        $invoice['total_discount_amounts'] = [
            ['amount' => 1000],
        ];
        $invoice['tax'] = 500;
        $invoice['lines']['data'][0]['period'] = [
            'start' => $periodStart,
            'end' => $periodEnd,
        ];

        $event = $this->event(
            'evt_mapping_1',
            'invoice.payment_succeeded',
            $invoice
        );

        $this->postStripeEvent($event)
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $saved = Invoice::where(
            'gateway_invoice_id',
            'in_mapping_1'
        )->firstOrFail();

        $this->assertSame($subscription->team_id, $saved->team_id);
        $this->assertSame($subscription->id, $saved->subscription_id);
        $this->assertSame('paid', $saved->status);
        $this->assertSame('EUR', $saved->currency);

        $this->assertSame('100.00', $saved->subtotal);
        $this->assertSame('10.00', $saved->discount_amount);
        $this->assertSame('5.00', $saved->tax_amount);
        $this->assertSame('95.00', $saved->total);

        $this->assertEquals(
            $periodStart,
            $saved->billing_period_start->timestamp
        );

        $this->assertEquals(
            $periodEnd,
            $saved->billing_period_end->timestamp
        );

        $this->assertEquals(
            $periodEnd,
            $saved->billing_period_end->timestamp
        );

        $updatedSubscription = $subscription->fresh();

        $this->assertEquals(
            $periodStart,
            $updatedSubscription->current_period_start->timestamp
        );

        $this->assertEquals(
            $periodEnd,
            $updatedSubscription->ends_at->timestamp
        );
    }

    public function test_invoice_period_ignores_proration_line(): void
    {
        $team = Team::factory()->create();

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'active',
            'gateway_subscription_id' => 'sub_proration_1',
        ]);

        $periodStart = now()->startOfMonth()->timestamp;
        $periodEnd = now()->addMonth()->startOfMonth()->timestamp;

        $prorationStart = now()->subDays(3)->timestamp;
        $prorationEnd = now()->subDays(1)->timestamp;

        $invoice = $this->invoiceObject(
            'in_proration_1',
            'sub_proration_1'
        );

        $invoice['lines']['data'] = [
            [
                'period' => [
                    'start' => $prorationStart,
                    'end' => $prorationEnd,
                ],
                'parent' => [
                    'type' => 'subscription_item_details',
                    'subscription_item_details' => [
                        'subscription' => 'sub_proration_1',
                        'proration' => true,
                    ],
                ],
            ],
            [
                'period' => [
                    'start' => $periodStart,
                    'end' => $periodEnd,
                ],
                'parent' => [
                    'type' => 'subscription_item_details',
                    'subscription_item_details' => [
                        'subscription' => 'sub_proration_1',
                        'proration' => false,
                    ],
                ],
            ],
        ];

        $this->postStripeEvent(
            $this->event(
                'evt_proration_period',
                'invoice.payment_succeeded',
                $invoice
            )
        )->assertOk();

        $savedInvoice = Invoice::where(
            'gateway_invoice_id',
            'in_proration_1'
        )->firstOrFail();

        $freshSubscription = $subscription->fresh();

        $this->assertEquals(
            $periodStart,
            $savedInvoice->billing_period_start->timestamp
        );

        $this->assertEquals(
            $periodEnd,
            $savedInvoice->billing_period_end->timestamp
        );

        $this->assertEquals(
            $periodStart,
            $freshSubscription->current_period_start->timestamp
        );

        $this->assertEquals(
            $periodEnd,
            $freshSubscription->ends_at->timestamp
        );
    }

    public function test_repeated_payment_failures_create_one_audit_log(): void
    {
        Notification::fake();

        $subscription = Subscription::factory()->create([
            'status' => 'active',
            'past_due_since' => null,
            'gateway_subscription_id' => 'sub_failed_1',
        ]);

        $invoice = [
            'id' => 'in_failed_1',
            'object' => 'invoice',
            'subscription' => 'sub_failed_1',
            'currency' => 'usd',
            'amount_due' => 1000,
        ];

        $firstEvent = $this->event(
            'evt_failed_1',
            'invoice.payment_failed',
            $invoice
        );

        $secondEvent = $this->event(
            'evt_failed_2',
            'invoice.payment_failed',
            $invoice
        );

        $this->postStripeEvent($firstEvent)->assertOk();

        $firstPastDueSince = $subscription->fresh()->past_due_since;

        $this->assertNotNull($firstPastDueSince);

        $this->postStripeEvent($secondEvent)->assertOk();

        $this->assertSame(
            1,
            AuditLog::where('team_id', $subscription->team_id)
                ->where('action', 'subscription.payment_failed')
                ->count()
        );

        $this->assertEquals(
            $firstPastDueSince,
            $subscription->fresh()->past_due_since
        );
    }
}

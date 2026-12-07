<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionTrialWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $uri = '/stripe/webhook';

    private string $secret = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.webhook_secret' => $this->secret]);
    }

    private function postStripeEvent(string $id, string $type, array $object)
    {
        $payload = json_encode([
            'id' => $id,
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $object],
        ]);

        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->secret);

        return $this->call('POST', $this->uri, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload);
    }

    private function invoiceObject(string $id, string $subscriptionId, int $amountPaid): array
    {
        return [
            'id' => $id,
            'subscription' => $subscriptionId,
            'currency' => 'usd',
            'subtotal' => $amountPaid,
            'amount_paid' => $amountPaid,
            'lines' => ['data' => [[
                'period' => [
                    'start' => now()->timestamp,
                    'end' => now()->addDays(14)->timestamp,
                ],
            ]]],
        ];
    }

    public function test_checkout_with_trial_days_creates_a_trialing_subscription(): void
    {
        $team = Team::factory()->create();
        $planPrice = PlanPrice::factory()->create(['trial_period_days' => 14]);

        $this->postStripeEvent('evt_trial_co', 'checkout.session.completed', [
            'id' => 'cs_trial_1',
            'subscription' => 'sub_trial_1',
            'customer' => 'cus_trial_1',
            'metadata' => [
                'team_id' => (string) $team->id,
                'plan_price_id' => (string) $planPrice->id,
                'trial_days' => '14',
            ],
        ])->assertOk();

        $subscription = Subscription::where('gateway_subscription_id', 'sub_trial_1')->firstOrFail();

        $this->assertSame('trialing', $subscription->status);
        $this->assertTrue($subscription->trial_ends_at->between(now()->addDays(13), now()->addDays(14)->addMinute()));
        $this->assertTrue($team->fresh()->hasActiveSubscription());
    }

    public function test_checkout_without_trial_days_creates_an_active_subscription(): void
    {
        $team = Team::factory()->create();
        $planPrice = PlanPrice::factory()->create();

        $this->postStripeEvent('evt_notrial_co', 'checkout.session.completed', [
            'id' => 'cs_notrial_1',
            'subscription' => 'sub_notrial_1',
            'customer' => 'cus_notrial_1',
            'metadata' => [
                'team_id' => (string) $team->id,
                'plan_price_id' => (string) $planPrice->id,
            ],
        ])->assertOk();

        $subscription = Subscription::where('gateway_subscription_id', 'sub_notrial_1')->firstOrFail();

        $this->assertSame('active', $subscription->status);
        $this->assertNull($subscription->trial_ends_at);
    }

    public function test_free_trial_invoice_keeps_the_subscription_trialing(): void
    {
        $team = Team::factory()->create();
        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'trialing',
            'trial_ends_at' => now()->addDays(14),
            'gateway_subscription_id' => 'sub_trial_2',
        ]);

        $this->postStripeEvent('evt_trial_inv0', 'invoice.payment_succeeded',
            $this->invoiceObject('in_trial_0', 'sub_trial_2', 0)
        )->assertOk();

        $this->assertSame('trialing', $subscription->fresh()->status);
        $this->assertSame(1, Invoice::where('gateway_invoice_id', 'in_trial_0')->count());
    }

    public function test_first_paid_invoice_after_trial_activates_the_subscription(): void
    {
        $team = Team::factory()->create();
        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'trialing',
            'gateway_subscription_id' => 'sub_trial_3',
        ]);

        $this->postStripeEvent('evt_trial_inv1', 'invoice.payment_succeeded',
            $this->invoiceObject('in_trial_1', 'sub_trial_3', 1000)
        )->assertOk();

        $this->assertSame('active', $subscription->fresh()->status);
    }

    public function test_subscription_updated_syncs_trial_end_status_and_billing_period(): void
    {
        $team = Team::factory()->create();

        $subscription = Subscription::factory()->create([
            'team_id' => $team->id,
            'status' => 'trialing',
            'trial_ends_at' => now()->addDays(5),
            'gateway_subscription_id' => 'sub_trial_4',
        ]);

        $trialEnd = now()->subHour()->timestamp;
        $periodStart = now()->subDays(15)->timestamp;
        $periodEnd = now()->addMonth()->timestamp;

        $this->postStripeEvent('evt_trial_upd', 'customer.subscription.updated', [
            'id' => 'sub_trial_4',
            'status' => 'active',
            'cancel_at_period_end' => false,
            'trial_end' => $trialEnd,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
            'items' => ['data' => [['price' => ['id' => 'price_unknown']]]],
        ])->assertOk();

        $fresh = $subscription->fresh();

        $this->assertSame('active', $fresh->status);
        $this->assertSame($trialEnd, $fresh->trial_ends_at->timestamp);
        $this->assertSame($periodStart, $fresh->current_period_start->timestamp);
        $this->assertSame($periodEnd, $fresh->ends_at->timestamp);
        $this->assertDatabaseHas('audit_logs', [
            'team_id' => $team->id,
            'action' => 'subscription.updated',
            'category' => 'subscription',
            'subject_id' => $subscription->id,
        ]);

        $auditLog = AuditLog::where('team_id', $team->id)
            ->where('action', 'subscription.updated')
            ->firstOrFail();

        $this->assertSame(
            'trialing',
            $auditLog->properties['old_values']['status']
        );

        $this->assertSame(
            'active',
            $auditLog->properties['new_values']['status']
        );
    }
}

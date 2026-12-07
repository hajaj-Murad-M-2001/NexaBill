<?php

namespace Tests\Feature;

use App\Models\ManualPaymentRequest;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paypal.me_url' => 'https://paypal.me/Moaaidhajaj',
        ]);
    }

    private function platformAdmin(): User
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'is_platform_admin' => true,
        ])->save();

        return $admin;
    }

    public function test_user_can_create_pending_paypal_payment_request(): void
    {
        $user = User::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'price' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
        ]);

        $response = $this->actingAs($user)->post(
            route('subscriptions.manual-payment'),
            ['plan_price_id' => $planPrice->id]
        );

        $response->assertRedirect('https://paypal.me/Moaaidhajaj/10.00USD');

        $this->assertDatabaseHas('manual_payment_requests', [
            'team_id' => $user->currentTeam()->id,
            'requested_by' => $user->id,
            'plan_price_id' => $planPrice->id,
            'amount' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
            'gateway' => 'paypal',
            'status' => ManualPaymentRequest::STATUS_PENDING,
        ]);

        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_user_cannot_create_paypal_request_when_paid_subscription_exists(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'team_id' => $user->currentTeam()->id,
            'status' => 'active',
        ]);

        $planPrice = PlanPrice::factory()->create();

        $this->actingAs($user)
            ->post(route('subscriptions.manual-payment'), [
                'plan_price_id' => $planPrice->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('manual_payment_requests', 0);
    }

    public function test_regular_user_cannot_approve_manual_payment(): void
    {
        $user = User::factory()->create();
        $paymentRequest = ManualPaymentRequest::factory()->create();

        $this->actingAs($user)
            ->post(route('platform-admin.manual-payments.approve', $paymentRequest))
            ->assertForbidden();

        $this->assertSame(
            ManualPaymentRequest::STATUS_PENDING,
            $paymentRequest->fresh()->status
        );
    }

    public function test_regular_user_cannot_reject_manual_payment(): void
    {
        $user = User::factory()->create();
        $paymentRequest = ManualPaymentRequest::factory()->create();

        $this->actingAs($user)
            ->post(route('platform-admin.manual-payments.reject', $paymentRequest), [
                'admin_note' => 'Unauthorized attempt.',
            ])
            ->assertForbidden();

        $this->assertSame(
            ManualPaymentRequest::STATUS_PENDING,
            $paymentRequest->fresh()->status
        );
    }

    public function test_platform_admin_can_approve_manual_payment_and_activate_subscription(): void
    {
        $admin = $this->platformAdmin();
        $requester = User::factory()->create();

        $freePlanPrice = PlanPrice::factory()->create([
            'price' => 0,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
        ]);

        $oldSubscription = Subscription::factory()->create([
            'team_id' => $requester->currentTeam()->id,
            'plan_price_id' => $freePlanPrice->id,
            'status' => 'active',
            'gateway' => null,
            'gateway_subscription_id' => null,
        ]);

        $planPrice = PlanPrice::factory()->create([
            'price' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
        ]);

        $paymentRequest = ManualPaymentRequest::factory()->create([
            'team_id' => $requester->currentTeam()->id,
            'requested_by' => $requester->id,
            'plan_price_id' => $planPrice->id,
            'amount' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
            'gateway' => 'paypal',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('platform-admin.manual-payments.approve', $paymentRequest), [
                'admin_note' => 'Payment verified.',
            ])
            ->assertRedirect(route('platform-admin.dashboard'))
            ->assertSessionHas('success');

        $paymentRequest->refresh();

        $this->assertSame('approved', $paymentRequest->status);
        $this->assertSame($admin->id, $paymentRequest->reviewed_by);
        $this->assertNotNull($paymentRequest->reviewed_at);
        $this->assertNotNull($paymentRequest->invoice_id);
        $this->assertNotNull($paymentRequest->subscription_id);

        $subscription = Subscription::findOrFail($paymentRequest->subscription_id);

        $this->assertSame('active', $subscription->status);
        $this->assertSame($planPrice->id, $subscription->plan_price_id);
        $this->assertSame('paypal', $subscription->gateway);
        $this->assertNull($subscription->gateway_subscription_id);

        $this->assertDatabaseHas('invoices', [
            'id' => $paymentRequest->invoice_id,
            'status' => 'paid',
            'gateway' => 'paypal',
            'currency' => 'USD',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $oldSubscription->id,
            'plan_price_id' => $freePlanPrice->id,
            'status' => 'expired',
            'gateway' => null,
        ]);

        $this->assertDatabaseCount('subscriptions', 2);

        $this->assertNotSame(
            $oldSubscription->id,
            $subscription->id
        );

        $this->assertSame(
            $subscription->id,
            $paymentRequest->subscription_id
        );
    }

    public function test_platform_admin_cannot_approve_same_payment_request_twice(): void
    {
        $admin = $this->platformAdmin();
        $requester = User::factory()->create();

        $planPrice = PlanPrice::factory()->create();

        $paymentRequest = ManualPaymentRequest::factory()->create([
            'team_id' => $requester->currentTeam()->id,
            'requested_by' => $requester->id,
            'plan_price_id' => $planPrice->id,
            'amount' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
            'gateway' => 'paypal',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('platform-admin.manual-payments.approve', $paymentRequest))
            ->assertRedirect(route('platform-admin.dashboard'));

        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('subscriptions', 1);

        $this->post(route('platform-admin.manual-payments.approve', $paymentRequest))
            ->assertStatus(422);

        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_platform_admin_cannot_approve_paypal_when_older_stripe_subscription_exists(): void
    {
        $admin = $this->platformAdmin();
        $requester = User::factory()->create();
        $teamId = $requester->currentTeam()->id;

        $freePlanPrice = PlanPrice::factory()->create([
            'price' => 0,
        ]);

        $paidPlanPrice = PlanPrice::factory()->create([
            'price' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
        ]);

        Subscription::factory()->create([
            'team_id' => $teamId,
            'plan_price_id' => $freePlanPrice->id,
            'status' => 'active',
            'gateway' => 'stripe',
            'gateway_subscription_id' => 'sub_old_stripe',
        ]);

        Subscription::factory()->create([
            'team_id' => $teamId,
            'plan_price_id' => $freePlanPrice->id,
            'status' => 'active',
            'gateway' => null,
            'gateway_subscription_id' => null,
        ]);

        $paymentRequest = ManualPaymentRequest::factory()->create([
            'team_id' => $teamId,
            'requested_by' => $requester->id,
            'plan_price_id' => $paidPlanPrice->id,
            'amount' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
            'gateway' => 'paypal',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('platform-admin.manual-payments.approve', $paymentRequest))
            ->assertStatus(422);

        $this->assertSame(
            ManualPaymentRequest::STATUS_PENDING,
            $paymentRequest->fresh()->status
        );

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_platform_admin_cannot_approve_payment_when_plan_price_has_changed(): void
    {
        $admin = $this->platformAdmin();
        $requester = User::factory()->create();

        $planPrice = PlanPrice::factory()->create([
            'price' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
        ]);

        $paymentRequest = ManualPaymentRequest::factory()->create([
            'team_id' => $requester->currentTeam()->id,
            'requested_by' => $requester->id,
            'plan_price_id' => $planPrice->id,
            'amount' => 10,
            'currency' => 'USD',
            'billing_interval' => 'monthly',
            'gateway' => 'paypal',
            'status' => 'pending',
        ]);

        $planPrice->update([
            'price' => 20,
        ]);

        $this->actingAs($admin)
            ->post(route('platform-admin.manual-payments.approve', $paymentRequest))
            ->assertStatus(422);

        $this->assertSame(
            ManualPaymentRequest::STATUS_PENDING,
            $paymentRequest->fresh()->status
        );

        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('subscriptions', 0);
    }
}

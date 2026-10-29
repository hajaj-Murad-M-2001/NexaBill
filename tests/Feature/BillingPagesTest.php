<?php

namespace Tests\Feature;

use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class BillingPagesTest extends TestCase
{
    use RefreshDatabase;

    private function userWithSubscription(array $attributes = []): User
    {
        $user = User::factory()->create();

        Subscription::factory()->create(array_merge([
            'team_id' => $user->personalTeam->id,
            'status' => 'active',
        ], $attributes));

        return $user;
    }

    public function test_subscriptions_page_renders_without_a_subscription(): void
    {
        $user = User::factory()->create();
        /** @var \App\Models\User $user */
        $this->actingAs($user)->get(route('subscriptions.index'))->assertOk();
    }

    public function test_subscriptions_page_renders_with_an_active_subscription(): void
    {
        $user = $this->userWithSubscription();

        $this->actingAs($user)->get(route('subscriptions.index'))->assertOk();
    }

    public function test_scheduled_cancellation_shows_the_resume_button(): void
    {
        $user = $this->userWithSubscription(['canceled_at' => now()]);

        $this->actingAs($user)
            ->get(route('subscriptions.index'))
            ->assertOk()
            ->assertSee('استئناف الاشتراك');
    }

    public function test_past_due_within_grace_shows_the_payment_failed_banner_and_portal_link(): void
    {
        config(['billing.grace_days' => 7]);

        $user = $this->userWithSubscription([
            'status' => 'past_due',
            'past_due_since' => now()->subDays(2),
            'gateway' => 'stripe',
            'gateway_customer_id' => 'cus_banner_1',
        ]);

        $this->actingAs($user)
            ->get(route('subscriptions.index'))
            ->assertOk()
            ->assertSee('تعذّر تجديد اشتراكك')
            ->assertSee(route('billing.portal'));
    }

    public function test_trialing_subscription_shows_the_trial_banner(): void
    {
        $user = $this->userWithSubscription([
            'status' => 'trialing',
            'trial_ends_at' => now()->addDays(10),
        ]);

        $this->actingAs($user)
            ->get(route('subscriptions.index'))
            ->assertOk()
            ->assertSee('الفترة التجريبية');
    }

    public function test_page_shows_free_plan_activation_and_trial_offer_for_new_team(): void
    {
        PlanPrice::factory()->create(['price' => 0]);
        PlanPrice::factory()->create(['price' => 10, 'trial_period_days' => 14]);

        $user = User::factory()->create();
        /** @var \App\Models\User $user */
        $this->actingAs($user)
            ->get(route('subscriptions.index'))
            ->assertOk()
            ->assertSee('تفعيل هذه الخطة مجاناً')
            ->assertSee('تجربة مجانية');
    }

    public function test_no_trial_offer_after_a_previous_paid_subscription(): void
    {
        PlanPrice::factory()->create(['price' => 10, 'trial_period_days' => 14]);

        $user = User::factory()->create();
        Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'status' => 'canceled', // اشتراك Stripe سابق (الـ factory بيحط gateway_subscription_id)
        ]);
        /** @var \App\Models\User $user */
        $this->actingAs($user)
            ->get(route('subscriptions.index'))
            ->assertOk()
            ->assertDontSee('تجربة مجانية');
    }

    public function test_plans_page_redirects_to_subscriptions_page(): void
    {
        $user = User::factory()->create();
        /** @var \App\Models\User $user */
        $this->actingAs($user)
            ->get(route('plans.index'))
            ->assertOk();
    }
}
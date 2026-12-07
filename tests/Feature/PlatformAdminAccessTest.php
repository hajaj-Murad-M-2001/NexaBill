<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_access_platform_dashboard(): void
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'is_platform_admin' => true,
        ])->save();

        $response = $this->actingAs($admin)
            ->get(route('platform-admin.dashboard'));

        $response->assertOk();
        $response->assertViewIs('platform-admin.dashboard');
    }

    public function test_regular_user_cannot_access_platform_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('platform-admin.dashboard'));

        $response->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_platform_dashboard(): void
    {
        $response = $this->get(route('platform-admin.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_platform_dashboard_separates_canceled_subscriptions_with_access(): void
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'is_platform_admin' => true,
        ])->save();

        Subscription::factory()->create([
            'status' => 'canceled',
            'canceled_at' => now(),
            'ends_at' => now()->addDays(5),
        ]);

        Subscription::factory()->create([
            'status' => 'canceled',
            'canceled_at' => now(),
            'ends_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('platform-admin.dashboard'));

        $response->assertOk();

        $response->assertViewHas('stats', function (array $stats) {
            return $stats['canceled_subscriptions'] === 2
                && $stats['canceled_with_access'] === 1;
        });
    }

    public function test_platform_dashboard_counts_invoice_statuses_correctly(): void
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'is_platform_admin' => true,
        ])->save();

        $team = $admin->personalTeam;
        $team->invoices()->createMany([
            [
                'status' => 'paid',
                'currency' => 'USD',
                'subtotal' => 100,
                'discount_amount' => 0,
                'tax_amount' => 0,
            ],
            [
                'status' => 'pending',
                'currency' => 'USD',
                'subtotal' => 50,
                'discount_amount' => 0,
                'tax_amount' => 0,
            ],
            [
                'status' => 'open',
                'currency' => 'USD',
                'subtotal' => 30,
                'discount_amount' => 0,
                'tax_amount' => 0,
            ],
            [
                'status' => 'overdue',
                'currency' => 'USD',
                'subtotal' => 20,
                'discount_amount' => 0,
                'tax_amount' => 0,
            ],

            [
                'status' => 'paid',
                'currency' => 'EUR',
                'subtotal' => 75,
                'discount_amount' => 0,
                'tax_amount' => 0,
            ],
        ]);

        $response = $this->actingAs($admin)
            ->get(route('platform-admin.dashboard'));

        $response->assertOk();

        $response->assertViewHas('stats', function (array $stats) {
            return $stats['paid_invoices'] === 2
                && $stats['pending_invoices'] === 1
                && $stats['unpaid_invoices'] === 2
                && $stats['overdue_invoices'] === 1
                && $stats['failed_invoices'] === 0;
        });

        $response->assertViewHas('revenueByCurrency', function ($revenue) {
            $usd = $revenue->firstWhere('currency', 'USD');
            $eur = $revenue->firstWhere('currency', 'EUR');

            return $revenue->count() === 2
                && $usd !== null
                && $eur !== null
                && (float) $usd->amount === 100.0
                && (float) $eur->amount === 75.0;
        });
    }

    public function test_platform_dashboard_displays_latest_five_users_in_order(): void
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'is_platform_admin' => true,
        ])->save();

        $admin->forceFill([
            'created_at' => now()->subDays(10),
        ])->save();

        $users = collect();

        for ($i = 0; $i < 6; $i++) {
            $user = User::factory()->create();

            $user->forceFill([
                'created_at' => now()->subDays($i),
            ])->save();

            $users->push($user);
        }

        $expectedIds = $users->take(5)->pluck('id')->all();

        $response = $this->actingAs($admin)
            ->get(route('platform-admin.dashboard'));

        $response->assertOk();

        $response->assertViewHas('recentUsers', function ($recentUsers) use ($expectedIds) {
            return $recentUsers->count() === 5
                && $recentUsers->pluck('id')->all() === $expectedIds;
        });
    }

    public function test_platform_dashboard_displays_latest_five_subscriptions_with_teams(): void
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'is_platform_admin' => true,
        ])->save();

        $subscriptions = collect();

        for ($i = 0; $i < 6; $i++) {
            $subscription = Subscription::factory()->create();

            $subscription->forceFill([
                'created_at' => now()->subDays($i),
            ])->save();

            $subscriptions->push($subscription);
        }

        $expectedIds = $subscriptions->take(5)->pluck('id')->all();

        $response = $this->actingAs($admin)
            ->get(route('platform-admin.dashboard'));

        $response->assertOk();

        $response->assertViewHas('recentSubscriptions', function ($recentSubscriptions) use ($expectedIds) {
            return $recentSubscriptions->count() === 5
                && $recentSubscriptions->pluck('id')->all() === $expectedIds
                && $recentSubscriptions->every(
                    fn ($subscription) => $subscription->relationLoaded('team')
                        && $subscription->team !== null
                );
        });
    }

    public function test_platform_dashboard_displays_latest_five_invoices_with_teams(): void
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'is_platform_admin' => true,
        ])->save();

        $team = $admin->personalTeam;
        $invoices = collect();

        for ($i = 0; $i < 6; $i++) {
            $invoice = $team->invoices()->create([
                'status' => 'paid',
                'currency' => 'USD',
                'subtotal' => 100,
                'discount_amount' => 0,
                'tax_amount' => 0,
            ]);

            $invoice->forceFill([
                'created_at' => now()->subDays($i),
            ])->save();

            $invoices->push($invoice);
        }

        $expectedIds = $invoices->take(5)->pluck('id')->all();

        $response = $this->actingAs($admin)
            ->get(route('platform-admin.dashboard'));

        $response->assertOk();

        $response->assertViewHas('recentInvoices', function ($recentInvoices) use ($expectedIds) {
            return $recentInvoices->count() === 5
                && $recentInvoices->pluck('id')->all() === $expectedIds
                && $recentInvoices->every(
                    fn ($invoice) => $invoice->relationLoaded('team')
                        && $invoice->team !== null
                );
        });
    }
}

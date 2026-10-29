<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PlanPrice;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillingSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function userWithActiveSubscription(): User
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'status' => 'active',
        ]);

        return $user;
    }

    public function test_user_cannot_self_activate_a_paid_plan_without_paying(): void
    {
        $user = User::factory()->create();
        $planPrice = PlanPrice::factory()->create(['price' => 49.00]);
        /** @var \App\Models\User $user */
        $this->actingAs($user)
            ->post(route('subscriptions.subscribe'), ['plan_price_id' => $planPrice->id])
            ->assertForbidden();

        $this->assertSame(0, Subscription::count());
    }

    public function test_user_cannot_delete_another_teams_project(): void
    {
        $attacker = $this->userWithActiveSubscription();
        $victim = $this->userWithActiveSubscription();

        $project = Project::create(['team_id' => $victim->personalTeam->id, 'name' => 'Secret']);

        $this->actingAs($attacker)
            ->deleteJson("/projects/{$project->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_project_list_only_contains_own_team_projects(): void
    {
        $mine = $this->userWithActiveSubscription();
        $other = $this->userWithActiveSubscription();

        Project::create(['team_id' => $mine->personalTeam->id, 'name' => 'Mine']);
        Project::create(['team_id' => $other->personalTeam->id, 'name' => 'Theirs']);

        $names = collect(
            $this->actingAs($mine)->getJson('/projects')->assertOk()->json('projects')
        )->pluck('name')->all();

        $this->assertSame(['Mine'], $names);
    }

    public function test_invoice_list_only_contains_own_team_invoices(): void
    {
        $mine = $this->userWithActiveSubscription();
        $other = $this->userWithActiveSubscription();

        $base = [
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 10,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'paid_at' => now(),
        ];

        $myInvoice = Invoice::create($base + ['team_id' => $mine->personalTeam->id, 'gateway_invoice_id' => 'in_iso_a']);
        Invoice::create($base + ['team_id' => $other->personalTeam->id, 'gateway_invoice_id' => 'in_iso_b']);

        Sanctum::actingAs($mine);

        $numbers = collect(
            $this->getJson('/api/subscriptions/invoices')->assertOk()->json('invoices')
        )->pluck('number')->all();

        $this->assertSame([$myInvoice->refresh()->invoice_number], $numbers);
    }
}
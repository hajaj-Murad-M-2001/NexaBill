<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckFeatureLimit;
use App\Models\Feature;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\FeatureUsageWarning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProjectLimitTest extends TestCase
{
    use RefreshDatabase;

    private function userWithProjectLimit(int $limit, int $existingProjects = 0): User
    {
        $user = User::factory()->create();
        $planPrice = PlanPrice::factory()->create();

        $feature = Feature::create([
            'name' => 'Projects Limit',
            'code' => 'projects_limit',
            'is_metered' => false,
            'is_boolean' => false,
            'sort_order' => 0,
        ]);

        PlanFeature::create([
            'plan_id' => $planPrice->plan_id,
            'feature_id' => $feature->id,
            'limit_value' => $limit,
            'bool_value' => false,
            'is_enabled' => true,
        ]);

        Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
        ]);

        for ($i = 0; $i < $existingProjects; $i++) {
            Project::create(['team_id' => $user->personalTeam->id, 'name' => "Existing {$i}"]);
        }

        return $user;
    }

    public function test_project_is_created_below_the_limit(): void
    {
        $user = $this->userWithProjectLimit(limit: 3, existingProjects: 1);

        $this->actingAs($user)
            ->postJson('/projects', ['name' => 'New project'])
            ->assertCreated();

        $this->assertSame(2, Project::where('team_id', $user->personalTeam->id)->count());
    }

    public function test_project_creation_is_blocked_at_the_limit(): void
    {
        $user = $this->userWithProjectLimit(limit: 1, existingProjects: 1);

        $this->actingAs($user)
            ->postJson('/projects', ['name' => 'One too many'])
            ->assertForbidden();

        $this->assertSame(1, Project::where('team_id', $user->personalTeam->id)->count());
    }

    public function test_controller_enforces_the_limit_even_if_the_middleware_is_bypassed(): void
    {
        $user = $this->userWithProjectLimit(limit: 1, existingProjects: 1);

        // هون بنعطّل فحص الـ middleware لنثبت إنه الكنترولر نفسه بيحمي (الفحص جوّا الـ transaction)
        $this->withoutMiddleware(CheckFeatureLimit::class);

        $this->actingAs($user)
            ->postJson('/projects', ['name' => 'One too many'])
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertSame(1, Project::where('team_id', $user->personalTeam->id)->count());
    }

    public function test_usage_warning_is_sent_when_reaching_80_percent(): void
    {
        Notification::fake();

        $user = $this->userWithProjectLimit(limit: 5, existingProjects: 3);

        // المشروع الرابع = 4/5 = 80%
        $this->actingAs($user)->postJson('/projects', ['name' => 'Fourth'])->assertCreated();

        Notification::assertSentTo($user, FeatureUsageWarning::class);
    }

    public function test_no_usage_warning_below_80_percent(): void
    {
        Notification::fake();

        $user = $this->userWithProjectLimit(limit: 10, existingProjects: 1);

        $this->actingAs($user)->postJson('/projects', ['name' => 'Second'])->assertCreated();

        Notification::assertNothingSent();
    }
}

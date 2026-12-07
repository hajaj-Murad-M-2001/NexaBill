<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Feature;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\TeamUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogProjectTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithActiveSubscription(): User
    {
        $user = User::factory()->create();

        $planPrice = PlanPrice::factory()->create();

        Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
        ]);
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
            'limit_value' => 10,
            'bool_value' => false,
            'is_enabled' => true,
        ]);

        return $user;
    }

    public function test_project_creation_is_logged(): void
    {
        $user = $this->createUserWithActiveSubscription();
        $team = $user->personalTeam;

        $this->actingAs($user)
            ->postJson('/projects', [
                'name' => 'Audit Test Project',
            ])
            ->assertCreated();

        $project = Project::where('team_id', $team->id)
            ->where('name', 'Audit Test Project')
            ->firstOrFail();

        $log = AuditLog::where('action', 'project.created')->first();

        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($team->id, $log->team_id);
        $this->assertSame($project->id, $log->subject_id);
        $this->assertSame('Project', class_basename($log->subject_type));
        $this->assertSame('Audit Test Project', $log->properties['project_name']);
        $this->assertSame('project', $log->category);
    }

    public function test_project_deletion_is_logged(): void
    {
        $user = $this->createUserWithActiveSubscription();
        $team = $user->personalTeam;

        $project = Project::create([
            'team_id' => $team->id,
            'name' => 'Project To Delete',
        ]);

        $this->actingAs($user)
            ->deleteJson("/projects/{$project->id}")
            ->assertOk();

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);

        $log = AuditLog::where('action', 'project.deleted')->first();

        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($team->id, $log->team_id);
        $this->assertSame($project->id, $log->subject_id);
        $this->assertSame('Project To Delete', $log->properties['project_name']);
        $this->assertSame('project', $log->category);
    }

    public function test_project_deletion_is_not_logged_when_user_lacks_permission(): void
    {
        $owner = $this->createUserWithActiveSubscription();
        $member = User::factory()->create();

        $team = $owner->personalTeam;

        $team->users()->attach($member->id, [
            'role' => TeamUser::ROLE_MEMBER,
        ]);

        $project = Project::create([
            'team_id' => $team->id,
            'name' => 'Protected Project',
        ]);

        $this->actingAs($member)
            ->deleteJson("/projects/{$project->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'project.deleted',
            'subject_id' => $project->id,
        ]);
    }
}

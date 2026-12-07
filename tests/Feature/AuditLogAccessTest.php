<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_owner_can_view_audit_logs(): void
    {
        $team = Team::factory()->create();

        $owner = User::factory()->create([
            'current_team_id' => $team->id,
        ]);

        $team->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $log = AuditLog::create([
            'user_id' => $owner->id,
            'team_id' => $team->id,
            'action' => 'project.created',
            'category' => 'project',
            'description' => 'Project created',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('audit-logs.index'));

        $response->assertOk();

        $response->assertViewHas('logs', function ($logs) use ($log) {
            return $logs->contains('id', $log->id);
        });
    }

    public function test_team_admin_can_view_audit_logs(): void
    {
        $team = Team::factory()->create();

        $admin = User::factory()->create([
            'current_team_id' => $team->id,
        ]);

        $team->users()->attach($admin->id, [
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('audit-logs.index'));

        $response->assertOk();
    }

    public function test_regular_member_cannot_view_audit_logs(): void
    {
        $team = Team::factory()->create();

        $member = User::factory()->create([
            'current_team_id' => $team->id,
        ]);

        $team->users()->attach($member->id, [
            'role' => 'member',
        ]);

        $response = $this->actingAs($member)
            ->get(route('audit-logs.index'));

        $response->assertForbidden();
    }

    public function test_billing_manager_cannot_view_audit_logs(): void
    {
        $team = Team::factory()->create();

        $billingManager = User::factory()->create([
            'current_team_id' => $team->id,
        ]);

        $team->users()->attach($billingManager->id, [
            'role' => 'billing_manager',
        ]);

        $response = $this->actingAs($billingManager)
            ->get(route('audit-logs.index'));

        $response->assertForbidden();
    }

    public function test_user_can_only_view_audit_logs_from_current_team(): void
    {
        $teamA = Team::factory()->create();
        $teamB = Team::factory()->create();

        $owner = User::factory()->create([
            'current_team_id' => $teamA->id,
        ]);

        $teamA->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $logA = AuditLog::create([
            'user_id' => $owner->id,
            'team_id' => $teamA->id,
            'action' => 'project.created',
            'category' => 'project',
            'description' => 'Team A project',
        ]);

        $logB = AuditLog::create([
            'team_id' => $teamB->id,
            'action' => 'project.deleted',
            'category' => 'project',
            'description' => 'Team B project',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('audit-logs.index'));

        $response->assertOk();

        $response->assertViewHas('logs', function ($logs) use ($logA, $logB) {
            return $logs->contains('id', $logA->id)
                && ! $logs->contains('id', $logB->id);
        });
    }

    public function test_guest_cannot_view_audit_logs(): void
    {
        $response = $this->get(route('audit-logs.index'));

        $response->assertRedirect(route('login'));
    }
}

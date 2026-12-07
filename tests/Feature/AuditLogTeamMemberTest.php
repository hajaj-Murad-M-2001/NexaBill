<?php

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\TeamUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create([
        'name' => 'Owner User',
    ]);

    $this->admin = User::factory()->create([
        'name' => 'Admin User',
    ]);

    $this->member = User::factory()->create([
        'name' => 'Member User',
    ]);

    $this->outsideUser = User::factory()->create([
        'name' => 'Outside User',
    ]);

    $this->team = Team::factory()->create([
        'owner_id' => $this->owner->id,
    ]);

    $this->team->users()->attach($this->owner->id, [
        'role' => TeamUser::ROLE_OWNER,
    ]);

    $this->team->users()->attach($this->admin->id, [
        'role' => TeamUser::ROLE_ADMIN,
    ]);

    $this->team->users()->attach($this->member->id, [
        'role' => TeamUser::ROLE_MEMBER,
    ]);
});

test('logs when a member is added to a team', function () {
    $newUser = User::factory()->create();

    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/members", [
            'email' => $newUser->email,
            'role' => TeamUser::ROLE_MEMBER,
        ]);

    $response->assertStatus(201);

    $log = AuditLog::where('action', 'team.member_added')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($this->owner->id)
        ->and($log->team_id)->toBe($this->team->id)
        ->and($log->subject_id)->toBe($newUser->id)
        ->and($log->properties)->toMatchArray([
            'role' => TeamUser::ROLE_MEMBER,
        ]);
});

test('logs when a team member role is updated', function () {
    $response = $this->actingAs($this->owner)
        ->patchJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}",
            [
                'role' => TeamUser::ROLE_BILLING_MANAGER,
            ]
        );

    $response->assertStatus(200);

    $log = AuditLog::where(
        'action',
        'team.member_role_updated'
    )->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($this->owner->id)
        ->and($log->subject_id)->toBe($this->member->id)
        ->and($log->properties)->toMatchArray([
            'old_role' => TeamUser::ROLE_MEMBER,
            'new_role' => TeamUser::ROLE_BILLING_MANAGER,
        ]);
});

test('logs when a member is removed from a team', function () {
    $response = $this->actingAs($this->owner)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}"
        );

    $response->assertStatus(200);

    $log = AuditLog::where(
        'action',
        'team.member_removed'
    )->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($this->owner->id)
        ->and($log->subject_id)->toBe($this->member->id)
        ->and($log->properties)->toMatchArray([
            'role' => TeamUser::ROLE_MEMBER,
            'self_removal' => false,
        ]);
});

test('logs when team ownership is transferred', function () {
    $response = $this->actingAs($this->owner)
        ->postJson(
            "/api/teams/{$this->team->id}/transfer-ownership",
            [
                'new_owner_id' => $this->admin->id,
            ]
        );

    $response->assertStatus(200);

    $log = AuditLog::where(
        'action',
        'team.ownership_transferred'
    )->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($this->owner->id)
        ->and($log->team_id)->toBe($this->team->id)
        ->and($log->subject_id)->toBe($this->admin->id)
        ->and($log->properties)->toMatchArray([
            'old_owner_id' => $this->owner->id,
            'new_owner_id' => $this->admin->id,
        ]);
});

test('does not create an audit log when ownership transfer is forbidden', function () {
    $response = $this->actingAs($this->admin)
        ->postJson(
            "/api/teams/{$this->team->id}/transfer-ownership",
            [
                'new_owner_id' => $this->member->id,
            ]
        );

    $response->assertStatus(403);

    expect(
        AuditLog::where(
            'action',
            'team.ownership_transferred'
        )->exists()
    )->toBeFalse();
});
test('logs when a member leaves their own team', function () {
    $this->member->forceFill([
        'current_team_id' => $this->team->id,
    ])->save();

    $response = $this->actingAs($this->member)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}"
        );

    $response->assertStatus(200);

    $log = AuditLog::where(
        'action',
        'team.member_left'
    )->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($this->member->id)
        ->and($log->subject_id)->toBe($this->member->id)
        ->and($log->properties)->toMatchArray([
            'role' => TeamUser::ROLE_MEMBER,
            'self_removal' => true,
        ]);

    expect($this->member->fresh()->current_team_id)->toBeNull();
});

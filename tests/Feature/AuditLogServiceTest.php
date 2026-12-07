<?php

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records an audit log with the authenticated user and team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $this->actingAs($user);

    $log = app(AuditLogService::class)->log(
        action: 'project.created',
        team: $team,
        description: 'Project created successfully',
        category: 'project',
    );

    expect($log)
        ->toBeInstanceOf(AuditLog::class)
        ->and($log->user_id)->toBe($user->id)
        ->and($log->team_id)->toBe($team->id)
        ->and($log->action)->toBe('project.created')
        ->and($log->category)->toBe('project');
});

it('records the supplied user instead of the authenticated user', function () {
    $authenticatedUser = User::factory()->create();
    $actor = User::factory()->create();

    $this->actingAs($authenticatedUser);

    $log = app(AuditLogService::class)->log(
        action: 'team.updated',
        user: $actor,
    );

    expect($log->user_id)->toBe($actor->id);
});

it('records the subject type and id', function () {
    $team = Team::factory()->create();
    $project = Project::factory()->create();

    $log = app(AuditLogService::class)->log(
        action: 'project.deleted',
        team: $team,
        subject: $project,
    );

    expect($log->subject_type)->toBe($project->getMorphClass())
        ->and($log->subject_id)->toBe($project->getKey());
});

it('removes sensitive properties including nested values', function () {
    $log = app(AuditLogService::class)->log(
        action: 'settings.updated',
        properties: [
            'name' => 'NexaBill',
            'password' => 'secret-password',
            'access_token' => 'secret-token',
            'stripe_secret_key' => 'sk_test_secret',
            'stripe_api_key' => 'api-secret',
            'settings' => [
                'api_key' => 'secret-api-key',
                'webhook_access_token' => 'webhook-token',
                'private_key' => 'private-secret',
                'timezone' => 'Asia/Gaza',
            ],
        ],
    );

    expect($log->properties)
        ->toHaveKey('name', 'NexaBill')
        ->not->toHaveKey('password')
        ->not->toHaveKey('access_token')
        ->not->toHaveKey('stripe_secret_key')
        ->not->toHaveKey('stripe_api_key')
        ->and($log->properties['settings'])
        ->not->toHaveKey('api_key')
        ->not->toHaveKey('webhook_access_token')
        ->not->toHaveKey('private_key')
        ->toHaveKey('timezone', 'Asia/Gaza');
});

it('records an audit log without an authenticated user', function () {
    $log = app(AuditLogService::class)->log(
        action: 'system.maintenance',
        category: 'system',
    );

    expect($log->user_id)->toBeNull()
        ->and($log->action)->toBe('system.maintenance');
});

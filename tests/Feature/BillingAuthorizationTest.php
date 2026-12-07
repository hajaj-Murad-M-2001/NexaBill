<?php

use App\Models\Team;
use App\Models\TeamUser;
use App\Models\User;

function addUserToTeam(User $user, Team $team, string $role): void
{
    $team->users()->attach($user->id, [
        'role' => $role,
    ]);
}

it('allows the team owner to manage billing', function () {
    $user = User::factory()->create();

    $team = $user->personalTeam;

    expect($user->canManageBilling($team))
        ->toBeTrue();
});

it('allows an admin to manage billing', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $admin = User::factory()->create();

    addUserToTeam(
        $admin,
        $team,
        TeamUser::ROLE_ADMIN
    );

    expect($admin->canManageBilling($team))
        ->toBeTrue();
});

it('allows a billing manager to manage billing', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $billingManager = User::factory()->create();

    addUserToTeam(
        $billingManager,
        $team,
        TeamUser::ROLE_BILLING_MANAGER
    );

    expect($billingManager->canManageBilling($team))
        ->toBeTrue();
});

it('does not allow a normal member to manage billing', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    addUserToTeam(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    expect($member->canManageBilling($team))
        ->toBeFalse();
});

it('does not allow an admin to manage billing for another team', function () {
    $ownerA = User::factory()->create();
    $teamA = $ownerA->personalTeam;

    $admin = User::factory()->create();
    addUserToTeam($admin, $teamA, TeamUser::ROLE_ADMIN);

    $ownerB = User::factory()->create();
    $teamB = $ownerB->personalTeam;

    addUserToTeam($admin, $teamB, TeamUser::ROLE_MEMBER);

    expect($admin->isTeamAdmin($teamA))->toBeTrue()
        ->and($admin->canManageBilling($teamA))->toBeTrue()
        ->and($admin->isTeamAdmin($teamB))->toBeFalse()
        ->and($admin->canManageBilling($teamB))->toBeFalse();
});

it('does not allow an outsider to manage billing', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $outsider = User::factory()->create();

    expect($outsider->canManageBilling($team))
        ->toBeFalse();

});

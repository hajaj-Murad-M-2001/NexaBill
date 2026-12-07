<?php

use App\Models\Team;
use App\Models\User;

it('defaults to the personal team', function () {
    $user = User::factory()->create();

    expect($user->currentTeam()?->id)
        ->toBe($user->personalTeam?->id);
});

it('can switch to a team the user belongs to', function () {
    $user = User::factory()->create();

    $team = Team::factory()->create([
        'owner_id' => $user->id,
        'personal_team' => false,
    ]);

    $team->users()->attach($user->id, [
        'role' => 'owner',
    ]);

    $user->setCurrentTeam($team);

    expect($user->fresh()->currentTeam()?->id)
        ->toBe($team->id);
});

it('cannot switch to a team the user does not belong to', function () {
    $user = User::factory()->create();

    $otherUser = User::factory()->create();

    $team = Team::factory()->create([
        'owner_id' => $otherUser->id,
        'personal_team' => false,
    ]);

    expect(fn () => $user->setCurrentTeam($team))
        ->toThrow(InvalidArgumentException::class);
});

it('ignores a current team that the user does not belong to', function () {
    $user = User::factory()->create();

    $otherUser = User::factory()->create();

    $team = Team::factory()->create([
        'owner_id' => $otherUser->id,
        'personal_team' => false,
    ]);

    $user->forceFill([
        'current_team_id' => $team->id,
    ])->save();

    expect($user->fresh()->currentTeam()?->id)
        ->toBe($user->personalTeam?->id);
});

it('can switch between multiple teams', function () {
    $user = User::factory()->create();

    $teamA = Team::factory()->create([
        'owner_id' => $user->id,
        'personal_team' => false,
    ]);

    $teamB = Team::factory()->create([
        'owner_id' => $user->id,
        'personal_team' => false,
    ]);

    $teamA->users()->attach($user->id, [
        'role' => 'owner',
    ]);

    $teamB->users()->attach($user->id, [
        'role' => 'owner',
    ]);

    $user->setCurrentTeam($teamA);

    expect($user->fresh()->currentTeam()?->id)
        ->toBe($teamA->id);

    $user->setCurrentTeam($teamB);

    expect($user->fresh()->currentTeam()?->id)
        ->toBe($teamB->id);
});

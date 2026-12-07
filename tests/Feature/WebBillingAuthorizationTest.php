<?php

use App\Models\PlanPrice;
use App\Models\Team;
use App\Models\TeamUser;
use App\Models\User;

function addWebBillingMember(
    User $user,
    Team $team,
    string $role
): void {
    $team->users()->attach($user->id, [
        'role' => $role,
    ]);
}

it('uses the current team on the subscriptions page', function () {
    $user = User::factory()->create();

    $team = Team::factory()->create([
        'owner_id' => $user->id,
        'personal_team' => false,
    ]);

    $team->users()->attach($user->id, [
        'role' => TeamUser::ROLE_OWNER,
    ]);

    $user->setCurrentTeam($team);

    $response = $this->actingAs($user)
        ->get(route('subscriptions.index'));

    $response->assertOk();

    expect($response->viewData('team')->id)
        ->toBe($team->id);
});

it('denies a normal member from activating a free plan', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    addWebBillingMember(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    $member->setCurrentTeam($team);

    $freePlanPrice = PlanPrice::factory()->create([
        'price' => 0,
    ]);

    $response = $this->actingAs($member)
        ->post(route('subscriptions.subscribe'), [
            'plan_price_id' => $freePlanPrice->id,
        ]);

    $response->assertForbidden();
});

it('denies a normal member from opening the billing portal', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    addWebBillingMember(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    $member->setCurrentTeam($team);

    $response = $this->actingAs($member)
        ->get(route('billing.portal'));

    $response->assertForbidden();
});

it('denies a normal member from canceling a subscription', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    addWebBillingMember(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    $member->setCurrentTeam($team);

    $response = $this->actingAs($member)
        ->post(route('subscriptions.cancel'), [
            'reason' => 'test',
        ]);

    $response->assertForbidden();
});

it('denies a normal member from resuming a subscription', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    addWebBillingMember(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    $member->setCurrentTeam($team);

    $response = $this->actingAs($member)
        ->post(route('subscriptions.resume'));

    $response->assertForbidden();
});

it('does not expose another team through the current team context', function () {
    $user = User::factory()->create();

    $teamA = Team::factory()->create([
        'owner_id' => $user->id,
        'personal_team' => false,
        'name' => 'Team A',
    ]);

    $teamB = Team::factory()->create([
        'owner_id' => $user->id,
        'personal_team' => false,
        'name' => 'Team B',
    ]);

    $teamA->users()->attach($user->id, [
        'role' => TeamUser::ROLE_OWNER,
    ]);

    $teamB->users()->attach($user->id, [
        'role' => TeamUser::ROLE_OWNER,
    ]);

    $user->setCurrentTeam($teamB);

    $response = $this->actingAs($user)
        ->get(route('subscriptions.index'));

    $response->assertOk();

    expect($response->viewData('team')->id)
        ->toBe($teamB->id)
        ->and($response->viewData('team')->name)
        ->toBe('Team B');
});

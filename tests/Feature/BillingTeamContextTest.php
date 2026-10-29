<?php

use App\Models\PlanPrice;
use App\Models\Team;
use App\Models\TeamUser;
use App\Models\User;

function attachBillingRole(User $user, Team $team, string $role): void
{
    $team->users()->attach($user->id, [
        'role' => $role,
    ]);
}

it('uses the current team for the subscription dashboard', function () {
    $user = User::factory()->create();

    $team = Team::factory()->create([
        'owner_id' => $user->id,
        'personal_team' => false,
    ]);

    $team->users()->attach($user->id, [
        'role' => TeamUser::ROLE_OWNER,
    ]);

    $user->setCurrentTeam($team);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/subscriptions/dashboard');

    $response
        ->assertOk()
        ->assertJsonPath('data.team.id', $team->id);
});

it('denies invoice access to a normal member', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    attachBillingRole(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    $member->setCurrentTeam($team);

    $response = $this->actingAs($member, 'sanctum')
        ->getJson('/api/subscriptions/invoices');

    $response
        ->assertForbidden()
        ->assertJsonPath(
            'message',
            'ليس لديك صلاحية عرض فواتير هذا الفريق.'
        );
});

it('allows a billing manager to access invoices', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $billingManager = User::factory()->create();

    attachBillingRole(
        $billingManager,
        $team,
        TeamUser::ROLE_BILLING_MANAGER
    );

    $billingManager->setCurrentTeam($team);

    $response = $this->actingAs($billingManager, 'sanctum')
        ->getJson('/api/subscriptions/invoices');

    $response
        ->assertOk()
        ->assertJsonStructure([
            'status',
            'invoices',
        ]);
});

it('denies checkout access to a normal member', function () {
    $owner = User::factory()->create();

    $team = $owner->personalTeam;

    $member = User::factory()->create();

    attachBillingRole(
        $member,
        $team,
        TeamUser::ROLE_MEMBER
    );

    $member->setCurrentTeam($team);

    $planPrice = PlanPrice::factory()->create();

    $response = $this->actingAs($member, 'sanctum')
        ->postJson('/api/subscriptions/checkout', [
            'plan_price_id' => $planPrice->id,
        ]);

    $response
        ->assertForbidden()
        ->assertJsonPath(
            'message',
            'ليس لديك صلاحية إدارة الفوترة لهذا الفريق.'
        );
});
<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_active_subscription_cannot_delete_account(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotSoftDeleted($user);
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_who_owns_a_real_team_cannot_delete_account(): void
    {
        $user = User::factory()->create();

        Team::factory()->create(['owner_id' => $user->id, 'personal_team' => false]);

        $this->actingAs($user)
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotSoftDeleted($user);
    }

    public function test_user_with_only_canceled_subscription_can_delete_account(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'team_id' => $user->personalTeam->id,
            'status' => 'canceled',
        ]);

        $this->actingAs($user)
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted($user);
    }
}

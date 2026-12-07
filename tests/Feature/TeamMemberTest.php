<?php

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

test('يمكن لأي عضو في الفريق عرض قائمة الأعضاء', function () {
    $response = $this->actingAs($this->member)
        ->getJson("/api/teams/{$this->team->id}/members");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'joined_at',
                ],
            ],
        ]);
});

test('يُمنع أي مستخدم خارج الفريق من عرض قائمة الأعضاء', function () {
    $response = $this->actingAs($this->outsideUser)
        ->getJson("/api/teams/{$this->team->id}/members");

    $response->assertStatus(403);
});

test('يمكن للـ Admin إضافة عضو جديد للفريق', function () {
    $newUser = User::factory()->create([
        'email' => 'newmember@example.com',
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson("/api/teams/{$this->team->id}/members", [
            'email' => 'newmember@example.com',
            'role' => TeamUser::ROLE_MEMBER,
        ]);

    $response->assertStatus(201)
        ->assertJson([
            'status' => 'success',
            'data' => [
                'email' => 'newmember@example.com',
                'role' => TeamUser::ROLE_MEMBER,
            ],
        ]);

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $newUser->id,
        'role' => TeamUser::ROLE_MEMBER,
    ]);
});

test('يمكن للمالك إضافة عضو جديد للفريق', function () {
    $newUser = User::factory()->create([
        'email' => 'owner-added@example.com',
    ]);

    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/members", [
            'email' => $newUser->email,
            'role' => TeamUser::ROLE_MEMBER,
        ]);

    $response->assertStatus(201);

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $newUser->id,
        'role' => TeamUser::ROLE_MEMBER,
    ]);
});

test('يُمنع العضو العادي من إضافة أفراد للفريق', function () {
    User::factory()->create([
        'email' => 'someone@example.com',
    ]);

    $response = $this->actingAs($this->member)
        ->postJson("/api/teams/{$this->team->id}/members", [
            'email' => 'someone@example.com',
            'role' => TeamUser::ROLE_MEMBER,
        ]);

    $response->assertStatus(403);
});

test('يتم الرفض إذا كان المستخدم عضوًا في الفريق بالفعل', function () {
    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/members", [
            'email' => $this->member->email,
            'role' => TeamUser::ROLE_MEMBER,
        ]);

    $response->assertStatus(422);
});

test('لا يمكن إضافة مستخدم بدور Owner', function () {
    $newUser = User::factory()->create();

    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/members", [
            'email' => $newUser->email,
            'role' => TeamUser::ROLE_OWNER,
        ]);

    $response->assertStatus(422);
});

test('يمكن للمالك تغيير دور أي عضو في الفريق', function () {
    $response = $this->actingAs($this->owner)
        ->patchJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}",
            [
                'role' => TeamUser::ROLE_ADMIN,
            ]
        );

    $response->assertStatus(200);

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->member->id,
        'role' => TeamUser::ROLE_ADMIN,
    ]);
});

test('يمكن للـ Admin تغيير دور عضو عادي', function () {
    $response = $this->actingAs($this->admin)
        ->patchJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}",
            [
                'role' => TeamUser::ROLE_BILLING_MANAGER,
            ]
        );

    $response->assertStatus(200);

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->member->id,
        'role' => TeamUser::ROLE_BILLING_MANAGER,
    ]);
});

test('يُمنع الـ Admin من ترقية عضو عادي إلى Admin', function () {
    $response = $this->actingAs($this->admin)
        ->patchJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}",
            [
                'role' => TeamUser::ROLE_ADMIN,
            ]
        );

    $response->assertForbidden();

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->member->id,
        'role' => TeamUser::ROLE_MEMBER,
    ]);
});

test('يُمنع الـ Admin من تعديل دور Admin آخر', function () {
    $anotherAdmin = User::factory()->create();

    $this->team->users()->attach($anotherAdmin->id, [
        'role' => TeamUser::ROLE_ADMIN,
    ]);

    $response = $this->actingAs($this->admin)
        ->patchJson(
            "/api/teams/{$this->team->id}/members/{$anotherAdmin->id}",
            [
                'role' => TeamUser::ROLE_MEMBER,
            ]
        );

    $response->assertStatus(403);
});

test('يُمنع أي شخص من تعديل دور مالك الفريق', function () {
    $response = $this->actingAs($this->admin)
        ->patchJson(
            "/api/teams/{$this->team->id}/members/{$this->owner->id}",
            [
                'role' => TeamUser::ROLE_MEMBER,
            ]
        );

    $response->assertStatus(403);
});

test('لا يمكن تغيير الدور إلى Owner من خلال تحديث الدور', function () {
    $response = $this->actingAs($this->owner)
        ->patchJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}",
            [
                'role' => TeamUser::ROLE_OWNER,
            ]
        );

    $response->assertStatus(422);
});

test('يُمنع تحديث دور مستخدم ليس عضوًا في الفريق', function () {
    $response = $this->actingAs($this->owner)
        ->patchJson(
            "/api/teams/{$this->team->id}/members/{$this->outsideUser->id}",
            [
                'role' => TeamUser::ROLE_MEMBER,
            ]
        );

    $response->assertStatus(404);
});

test('يمكن للعضو العادي مغادرة الفريق بنفسه', function () {
    $response = $this->actingAs($this->member)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}"
        );

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'لقد قمت بمغادرة الفريق بنجاح.',
        ]);

    $this->assertDatabaseMissing('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->member->id,
    ]);
});

test('يُمنع المالك من مغادرة الفريق مباشرة دون نقل الملكية', function () {
    $response = $this->actingAs($this->owner)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$this->owner->id}"
        );

    $response->assertStatus(403);
});

test('يمكن للمالك إزالة عضو من الفريق', function () {
    $response = $this->actingAs($this->owner)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}"
        );

    $response->assertStatus(200);

    $this->assertDatabaseMissing('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->member->id,
    ]);
});

test('يمكن للـ Admin إزالة عضو عادي', function () {
    $response = $this->actingAs($this->admin)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$this->member->id}"
        );

    $response->assertStatus(200);

    $this->assertDatabaseMissing('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->member->id,
    ]);
});

test('يُمنع الـ Admin من إزالة Admin آخر', function () {
    $anotherAdmin = User::factory()->create();

    $this->team->users()->attach($anotherAdmin->id, [
        'role' => TeamUser::ROLE_ADMIN,
    ]);

    $response = $this->actingAs($this->admin)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$anotherAdmin->id}"
        );

    $response->assertStatus(403);
});

test('يُمنع إزالة مالك الفريق', function () {
    $response = $this->actingAs($this->member)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$this->owner->id}"
        );

    $response->assertStatus(403);
});

test('يُمنع إزالة مستخدم ليس عضوًا في الفريق', function () {
    $response = $this->actingAs($this->owner)
        ->deleteJson(
            "/api/teams/{$this->team->id}/members/{$this->outsideUser->id}"
        );

    $response->assertStatus(404);
});

test('يمكن للمالك نقل ملكية الفريق لعضو آخر', function () {
    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/transfer-ownership", [
            'new_owner_id' => $this->member->id,
        ]);

    $response->assertStatus(200)
        ->assertJson(['message' => 'تم نقل ملكية الفريق بنجاح.']);

    // التأكد من تحديث owner_id في جدول الفرق
    $this->assertDatabaseHas('teams', [
        'id' => $this->team->id,
        'owner_id' => $this->member->id,
    ]);

    // التأكد من تحويل المالك القديم إلى Admin والجديد إلى Owner
    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->owner->id,
        'role' => TeamUser::ROLE_ADMIN,
    ]);

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->member->id,
        'role' => TeamUser::ROLE_OWNER,
    ]);
});

test('يُمنع غير المالك من نقل الملكية', function () {
    $response = $this->actingAs($this->admin)
        ->postJson("/api/teams/{$this->team->id}/transfer-ownership", [
            'new_owner_id' => $this->member->id,
        ]);

    $response->assertStatus(403);
});

test('يُمنع نقل الملكية لشخص خارج الفريق', function () {
    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/transfer-ownership", [
            'new_owner_id' => $this->outsideUser->id,
        ]);

    $response->assertStatus(422);

});
it('يمنع عضو الفريق من عرض أعضاء فريق آخر', function () {
    $teamB = Team::factory()->create();

    $response = $this->actingAs($this->member, 'sanctum')
        ->getJson("/api/teams/{$teamB->id}/members");

    $response->assertForbidden();
});

it('يمنع عضو الفريق من إضافة عضو إلى فريق آخر', function () {
    $teamB = Team::factory()->create();

    $outsideUser = User::factory()->create();

    $response = $this->actingAs($this->member, 'sanctum')
        ->postJson("/api/teams/{$teamB->id}/members", [
            'email' => $outsideUser->email,
            'role' => TeamUser::ROLE_MEMBER,
        ]);

    $response->assertForbidden();

    expect(
        $teamB->users()->where('user_id', $outsideUser->id)->exists()
    )->toBeFalse();
});

it('يمنع عضو الفريق من تعديل عضو في فريق آخر', function () {
    $teamB = Team::factory()->create();

    $targetUser = User::factory()->create();

    $teamB->users()->attach($targetUser->id, [
        'role' => TeamUser::ROLE_MEMBER,
    ]);

    $response = $this->actingAs($this->member, 'sanctum')
        ->patchJson(
            "/api/teams/{$teamB->id}/members/{$targetUser->id}",
            [
                'role' => TeamUser::ROLE_ADMIN,
            ]
        );

    $response->assertForbidden();

    expect(
        $teamB->users()
            ->where('user_id', $targetUser->id)
            ->first()
            ->pivot
            ->role
    )->toBe(TeamUser::ROLE_MEMBER);
});

it('يمنع عضو الفريق من حذف عضو من فريق آخر', function () {
    $teamB = Team::factory()->create();

    $targetUser = User::factory()->create();

    $teamB->users()->attach($targetUser->id, [
        'role' => TeamUser::ROLE_MEMBER,
    ]);

    $response = $this->actingAs($this->member, 'sanctum')
        ->deleteJson(
            "/api/teams/{$teamB->id}/members/{$targetUser->id}"
        );

    $response->assertForbidden();

    expect(
        $teamB->users()
            ->where('user_id', $targetUser->id)
            ->exists()
    )->toBeTrue();
});

it('يمنع عضو الفريق من نقل ملكية فريق آخر', function () {
    $teamB = Team::factory()->create();

    $targetUser = User::factory()->create();

    $teamB->users()->attach($targetUser->id, [
        'role' => TeamUser::ROLE_MEMBER,
    ]);

    $originalOwnerId = $teamB->owner_id;

    $response = $this->actingAs($this->member, 'sanctum')
        ->postJson(
            "/api/teams/{$teamB->id}/transfer-ownership",
            [
                'new_owner_id' => $targetUser->id,
            ]
        );

    $response->assertForbidden();

    expect($teamB->fresh()->owner_id)->toBe($originalOwnerId);

    expect(
        $teamB->users()
            ->where('user_id', $targetUser->id)
            ->first()
            ->pivot
            ->role
    )->toBe(TeamUser::ROLE_MEMBER);
});
test('team members response does not expose sensitive user fields', function () {
    $response = $this->actingAs($this->member)
        ->getJson("/api/teams/{$this->team->id}/members");

    $response->assertOk()
        ->assertJsonMissingPath('data.0.password')
        ->assertJsonMissingPath('data.0.remember_token')
        ->assertJsonMissingPath('data.0.email_verified_at');
});
test('transfer ownership validates new owner id', function () {
    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/transfer-ownership", [
            'new_owner_id' => 'not-a-valid-id',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('new_owner_id');
});
test('owner can add a new admin to the team', function () {
    $newUser = User::factory()->create([
        'email' => 'newadmin@example.com',
    ]);

    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/members", [
            'email' => $newUser->email,
            'role' => TeamUser::ROLE_ADMIN,
        ]);

    $response->assertCreated();

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $newUser->id,
        'role' => TeamUser::ROLE_ADMIN,
    ]);
});

test('admin cannot add another admin to the team', function () {
    $newUser = User::factory()->create([
        'email' => 'anotheradmin@example.com',
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson("/api/teams/{$this->team->id}/members", [
            'email' => $newUser->email,
            'role' => TeamUser::ROLE_ADMIN,
        ]);

    $response->assertForbidden();

    $this->assertDatabaseMissing('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $newUser->id,
    ]);
});
test('يرفض نقل الملكية إلى مستخدم غير موجود', function () {
    $nonexistentUserId = User::query()->max('id') + 1;

    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/transfer-ownership", [
            'new_owner_id' => $nonexistentUserId,
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('new_owner_id');

    $this->assertDatabaseHas('teams', [
        'id' => $this->team->id,
        'owner_id' => $this->owner->id,
    ]);
});
test('يبقى المالك السابق والمالك الجديد أعضاء في الفريق بعد نقل الملكية', function () {
    $response = $this->actingAs($this->owner)
        ->postJson("/api/teams/{$this->team->id}/transfer-ownership", [
            'new_owner_id' => $this->member->id,
        ]);

    $response->assertOk();

    $this->assertDatabaseHas('teams', [
        'id' => $this->team->id,
        'owner_id' => $this->member->id,
    ]);

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->owner->id,
        'role' => TeamUser::ROLE_ADMIN,
    ]);

    $this->assertDatabaseHas('team_users', [
        'team_id' => $this->team->id,
        'user_id' => $this->member->id,
        'role' => TeamUser::ROLE_OWNER,
    ]);

    expect($this->team->fresh()->users()->whereKey($this->owner->id)->exists())->toBeTrue();
    expect($this->team->fresh()->users()->whereKey($this->member->id)->exists())->toBeTrue();
});

<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('allows authenticated users to view their own notifications', function () {
    $user = User::factory()->create();

    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test_notification',
        'data' => [
            'title' => 'إشعار المستخدم',
        ],
    ]);

    $response = $this->actingAs($user)
        ->get(route('notifications.index'));

    $response->assertOk();
    $response->assertSee('إشعار المستخدم');
});

it('prevents users from marking another user notification as read', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $notification = $userB->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test_notification',
        'data' => [
            'title' => 'إشعار خاص بالمستخدم الآخر',
        ],
    ]);

    $response = $this->actingAs($userA)
        ->patch(route('notifications.read', $notification->id));

    $response->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

it('allows users to mark their own notifications as read', function () {
    $user = User::factory()->create();

    $notification = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test_notification',
        'data' => [
            'title' => 'إشعار للاختبار',
        ],
    ]);

    $response = $this->actingAs($user)
        ->patch(route('notifications.read', $notification->id));

    $response->assertRedirect();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('marks all own notifications as read without affecting other users', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    foreach ([1, 2] as $number) {
        $userA->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test_notification',
            'data' => ['title' => 'إشعار '.$number],
        ]);
    }

    $otherNotification = $userB->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test_notification',
        'data' => ['title' => 'إشعار المستخدم الآخر'],
    ]);

    $response = $this->actingAs($userA)
        ->patch(route('notifications.read-all'));

    $response->assertRedirect();

    expect($userA->unreadNotifications()->count())->toBe(0)
        ->and($otherNotification->fresh()->read_at)->toBeNull();
});

it('redirects guests when accessing the notification center', function () {
    $response = $this->get(route('notifications.index'));

    $response->assertRedirect(route('login'));
});

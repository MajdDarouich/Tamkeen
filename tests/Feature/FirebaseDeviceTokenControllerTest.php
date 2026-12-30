<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

it('registers a notification token for the authenticated superadmin only', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);
    $otherUser = User::factory()->create();

    $this->actingAs($admin)->postJson(route('firebase.device-tokens.store'), [
        'token' => 'admin-browser-token',
        'device_type' => 'web',
        'user_id' => $otherUser->id,
    ])->assertNoContent();

    $this->assertDatabaseHas('device_tokens', [
        'user_id' => $admin->id,
        'token' => 'admin-browser-token',
        'device_type' => 'web',
    ]);
});

it('rejects guests and non-superadmins from registering notification tokens', function () {
    $this->postJson(route('firebase.device-tokens.store'), [
        'token' => 'untrusted-browser-token',
    ])->assertUnauthorized();

    $this->actingAs(User::factory()->create())
        ->postJson(route('firebase.device-tokens.store'), [
            'token' => 'untrusted-browser-token',
        ])->assertForbidden();

    $this->assertDatabaseCount('device_tokens', 0);
});

it('rejects missing and oversized notification tokens without storing them', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    $this->actingAs($admin)->postJson(route('firebase.device-tokens.store'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['token'])
        ->assertJsonPath('errors.token.0', 'The token field is required.');

    $this->actingAs($admin)->postJson(route('firebase.device-tokens.store'), [
        'token' => str_repeat('x', 513),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['token'])
        ->assertJsonPath('errors.token.0', 'The token field must not be greater than 512 characters.');

    $this->assertDatabaseCount('device_tokens', 0);
});

it('shows the notification opt-in on a superadmin dashboard', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Enable product notifications');
});

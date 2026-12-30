<?php

use App\Models\DeviceToken;
use App\Models\User;
use App\Services\FirebaseMessagingService;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Kreait\Firebase\Messaging\SendReport;
use Spatie\Permission\Models\Role;

it('sends product notifications to registered superadmin devices and removes stale tokens', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $firstAdmin = User::factory()->create();
    $firstAdmin->assignRole($role);
    $secondAdmin = User::factory()->create();
    $secondAdmin->assignRole($role);
    $customer = User::factory()->create();

    DeviceToken::query()->create([
        'user_id' => $firstAdmin->id,
        'token' => 'first-admin-token',
        'device_type' => 'web',
    ]);
    DeviceToken::query()->create([
        'user_id' => $secondAdmin->id,
        'token' => 'stale-admin-token',
        'device_type' => 'web',
    ]);
    DeviceToken::query()->create([
        'user_id' => $customer->id,
        'token' => 'customer-token',
        'device_type' => 'web',
    ]);

    $staleToken = 'stale-admin-token';
    $report = MulticastSendReport::withItems([
        SendReport::failure(
            MessageTarget::with(MessageTarget::TOKEN, $staleToken),
            new NotFound('Registration token no longer exists.'),
        ),
    ]);
    $messaging = Mockery::mock(Messaging::class);
    $messaging->shouldReceive('sendMulticast')
        ->once()
        ->withArgs(function ($message, array $tokens): bool {
            sort($tokens);

            return $tokens === ['first-admin-token', 'stale-admin-token'];
        })
        ->andReturn($report);
    app()->instance(Messaging::class, $messaging);

    app(FirebaseMessagingService::class)->sendNewProductNotification(17, 'Desk');

    $this->assertDatabaseHas('device_tokens', ['token' => 'first-admin-token']);
    $this->assertDatabaseMissing('device_tokens', ['token' => 'stale-admin-token']);
    $this->assertDatabaseHas('device_tokens', ['token' => 'customer-token']);
});

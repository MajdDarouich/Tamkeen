<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;

class FirebaseDeviceTokenService
{
    public function register(User $user, string $token, ?string $deviceType): DeviceToken
    {
        return DeviceToken::query()->updateOrCreate(
            ['token' => $token],
            [
                'user_id' => $user->getKey(),
                'device_type' => $deviceType,
            ],
        );
    }
}

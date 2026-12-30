<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FirebaseDeviceTokenService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FirebaseDeviceTokenController extends Controller
{
    public function store(Request $request, FirebaseDeviceTokenService $firebaseDeviceTokenService): Response
    {
        $attributes = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'device_type' => ['sometimes', 'nullable', 'string', 'max:50'],
        ]);

        $user = $request->user('web');

        abort_unless($user instanceof User, 403);

        $firebaseDeviceTokenService->register(
            $user,
            $attributes['token'],
            $attributes['device_type'] ?? null,
        );

        return response()->noContent();
    }
}

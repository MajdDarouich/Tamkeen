<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Database\Eloquent\Builder;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FirebaseMessagingService
{
    public function __construct(private Messaging $messaging) {}

    public function sendNewProductNotification(int $productId, string $productName): void
    {
        $tokens = DeviceToken::query()
            ->whereHas('user', fn (Builder $query) => $query->role('SuperAdmin'))
            ->pluck('token');

        if ($tokens->isEmpty()) {
            return;
        }

        $message = CloudMessage::new()
            ->withNotification(Notification::create(
                'New product added',
                $productName.' is now available.',
            ))
            ->withData([
                'type' => 'product.created',
                'product_id' => (string) $productId,
            ]);

        foreach ($tokens->chunk(500) as $tokenChunk) {
            $report = $this->messaging->sendMulticast($message, $tokenChunk->values()->all());
            $invalidTokens = array_unique([
                ...$report->invalidTokens(),
                ...$report->unknownTokens(),
            ]);

            if ($invalidTokens !== []) {
                DeviceToken::query()->whereIn('token', $invalidTokens)->delete();
            }
        }
    }
}

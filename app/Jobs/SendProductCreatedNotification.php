<?php

namespace App\Jobs;

use App\Services\FirebaseMessagingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendProductCreatedNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [5, 30];

    public function __construct(
        public int $productId,
        public string $productName,
    ) {}

    public function handle(FirebaseMessagingService $firebaseMessagingService): void
    {
        $firebaseMessagingService->sendNewProductNotification($this->productId, $this->productName);
    }
}

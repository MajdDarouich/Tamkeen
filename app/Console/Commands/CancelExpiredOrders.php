<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:cancel-expired')]
#[Description('Cancel orders left unconfirmed for more than 30 minutes')]
class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Cancel orders left unconfirmed for more than 30 minutes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Order::with('customer')
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subMinutes(30))
            ->chunkById(100, function ($orders) {
                foreach ($orders as $order) {
                    $cancelled = Order::whereKey($order->id)
                        ->where('status', 'pending')
                        ->update(['status' => 'cancelled']);
                }
            });
    }
}

<?php

namespace App\Services;

use App\Mail\OrderMail;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderConfirmationEmailService
{
    public function queueForAdmin(Order $order, User $admin): bool
    {
        try {
            Mail::to($admin->email)->queue((new OrderMail($order))->afterCommit());
        } catch (Throwable $exception) {
            Log::error('Could not queue the order confirmation email.', [
                'order_id' => $order->getKey(),
                'admin_id' => $admin->getKey(),
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }
}

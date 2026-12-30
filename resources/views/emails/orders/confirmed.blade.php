<x-mail::message>
# Order confirmation notification

Order **#{{ $order->getKey() }}** has been confirmed by an administrator.

**Status:** {{ $order->status->value }}

**Total:** {{ number_format((float) $order->total_amount, 2) }}

This is an administrative notification sent to the administrator who confirmed the order.
</x-mail::message>

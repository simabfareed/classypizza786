@php($store = settings())
<!DOCTYPE html>
<html lang="en">
<body style="margin:0;background:#f4efe8;font-family:Arial,Helvetica,sans-serif;color:#262a2e;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4efe8;padding:24px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;">
            <tr><td style="background:#b8361b;padding:24px;color:#fff;">
                <div style="font-size:22px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;">{{ $store->get('store_name') }}</div>
                <div style="margin-top:6px;font-size:14px;opacity:.9;">
                    @if ($forStore)
                        New {{ strtolower($order->fulfillmentLabel()) }} order received
                    @else
                        Thanks {{ $order->customer_name }}! We've received your order.
                    @endif
                </div>
            </td></tr>
            <tr><td style="padding:24px;">
                <p style="margin:0 0 4px;font-size:13px;color:#6b7280;">Order number</p>
                <p style="margin:0 0 16px;font-size:20px;font-weight:bold;">{{ $order->order_number }}</p>
                <p style="margin:0 0 16px;font-size:14px;">
                    <strong>{{ $order->fulfillmentLabel() }}</strong> ·
                    {{ $order->scheduled_for ? $order->scheduled_for->format('D, M j \a\t g:i A') : 'As soon as possible' }}<br>
                    @if ($order->isDelivery())
                        {{ $order->fullDeliveryAddress() }}<br>
                    @else
                        Pickup at {{ $store->fullAddress() }}<br>
                    @endif
                    {{ $order->customer_phone }} · Pay by {{ strtolower($order->paymentLabel()) }}
                </p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-top:1px solid #ebe4da;">
                    @foreach ($order->items as $item)
                        <tr>
                            <td style="padding:10px 0;border-bottom:1px solid #ebe4da;">
                                <strong>{{ $item->quantity }}× {{ $item->name }}</strong>
                                @if ($item->variant_name) <span style="color:#6b7280;">({{ $item->variant_name }})</span> @endif
                                @foreach ($item->modifierSummary() as $group => $names)
                                    <div style="font-size:12px;color:#6b7280;">{{ $group }}: {{ $names }}</div>
                                @endforeach
                                @if ($item->special_instructions)
                                    <div style="font-size:12px;color:#6b7280;font-style:italic;">“{{ $item->special_instructions }}”</div>
                                @endif
                            </td>
                            <td align="right" style="padding:10px 0;border-bottom:1px solid #ebe4da;vertical-align:top;">{{ money($item->line_total) }}</td>
                        </tr>
                    @endforeach
                    <tr><td style="padding:8px 0 0;color:#6b7280;">Subtotal</td><td align="right" style="padding:8px 0 0;">{{ money($order->subtotal) }}</td></tr>
                    @if ((float) $order->discount > 0)
                        <tr><td style="color:#568d35;">Discount ({{ $order->coupon_code }})</td><td align="right" style="color:#568d35;">-{{ money($order->discount) }}</td></tr>
                    @endif
                    @if ($order->isDelivery())
                        <tr><td style="color:#6b7280;">Delivery</td><td align="right">{{ money($order->delivery_fee) }}</td></tr>
                    @endif
                    <tr><td style="color:#6b7280;">GST</td><td align="right">{{ money($order->tax) }}</td></tr>
                    <tr><td style="padding-top:8px;font-size:16px;font-weight:bold;">Total</td><td align="right" style="padding-top:8px;font-size:16px;font-weight:bold;color:#b8361b;">{{ money($order->total) }}</td></tr>
                </table>
                <p style="margin:24px 0 0;text-align:center;">
                    <a href="{{ $forStore ? route('admin.orders.show', $order) : $order->trackingUrl() }}" style="display:inline-block;background:#fdb420;color:#1c1f22;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:999px;">
                        {{ $forStore ? 'Open in admin panel' : 'Track your order' }}
                    </a>
                </p>
            </td></tr>
            <tr><td style="padding:16px 24px;background:#1c1f22;color:#ddd3c5;font-size:12px;">
                {{ $store->get('store_name') }} · {{ $store->fullAddress() }} · {{ $store->get('phone_primary') }}
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>

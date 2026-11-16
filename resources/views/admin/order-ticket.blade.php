<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Ticket {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-monospace, 'SFMono-Regular', Menlo, Consolas, monospace; font-size: 13px; color: #000; margin: 0; padding: 12px; width: 80mm; }
        h1 { font-size: 18px; margin: 0; text-align: center; }
        .center { text-align: center; }
        .big { font-size: 22px; font-weight: 700; }
        .muted { color: #444; }
        hr { border: 0; border-top: 1px dashed #000; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }
        .qty { width: 28px; font-weight: 700; }
        .r { text-align: right; white-space: nowrap; }
        .mod { padding-left: 10px; font-size: 12px; }
        .note { border: 1px solid #000; padding: 4px 6px; margin-top: 3px; font-size: 12px; }
        .tag { display: inline-block; border: 2px solid #000; padding: 2px 8px; font-weight: 700; font-size: 16px; margin-top: 4px; }
        .no-print { margin-top: 16px; text-align: center; }
        @media print { .no-print { display: none; } @page { size: 80mm auto; margin: 0; } }
    </style>
</head>
<body onload="window.print()">
    <h1>{{ settings('store_name') }}</h1>
    <p class="center muted" style="margin:2px 0 0">{{ settings()->fullAddress() }}<br>{{ settings('phone_primary') }}</p>
    <hr>
    <p class="center big" style="margin:0">{{ $order->order_number }}</p>
    <p class="center" style="margin:2px 0"><span class="tag">{{ strtoupper($order->fulfillmentLabel()) }}</span></p>
    <p class="center" style="margin:6px 0 0">
        {{ $order->scheduled_for ? 'SCHEDULED: '.$order->scheduled_for->format('D M j g:i A') : 'ASAP' }}<br>
        <span class="muted">Placed {{ $order->created_at->format('M j, Y g:i A') }}</span>
    </p>
    <hr>
    <strong>{{ $order->customer_name }}</strong><br>
    {{ $order->customer_phone }}
    @if ($order->isDelivery())
        <br>{{ $order->fullDeliveryAddress() }}
        @if ($order->delivery_instructions)<div class="note">{{ $order->delivery_instructions }}</div>@endif
    @endif
    <hr>
    <table>
        @foreach ($order->items as $item)
            <tr>
                <td class="qty">{{ $item->quantity }}x</td>
                <td>{{ $item->name }}@if ($item->variant_name) ({{ $item->variant_name }})@endif</td>
                <td class="r">{{ money($item->line_total) }}</td>
            </tr>
            @foreach ($item->modifierSummary() as $group => $names)
                <tr><td></td><td class="mod" colspan="2">- {{ $group }}: {{ $names }}</td></tr>
            @endforeach
            @if ($item->special_instructions)
                <tr><td></td><td colspan="2"><div class="note">** {{ $item->special_instructions }}</div></td></tr>
            @endif
        @endforeach
    </table>
    @if ($order->notes)<hr><strong>Order notes:</strong><div class="note">{{ $order->notes }}</div>@endif
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="r">{{ money($order->subtotal) }}</td></tr>
        @if ((float) $order->discount > 0)<tr><td>Discount {{ $order->coupon_code }}</td><td class="r">-{{ money($order->discount) }}</td></tr>@endif
        @if ($order->isDelivery())<tr><td>Delivery</td><td class="r">{{ money($order->delivery_fee) }}</td></tr>@endif
        <tr><td>GST</td><td class="r">{{ money($order->tax) }}</td></tr>
        <tr><td><strong>TOTAL</strong></td><td class="r"><strong>{{ money($order->total) }}</strong></td></tr>
    </table>
    <p class="center" style="margin-top:8px"><strong>{{ strtoupper($order->paymentLabel()) }} · {{ strtoupper($order->payment_status) }}</strong></p>
    <hr>
    <p class="center muted">Thank you!</p>
    <div class="no-print"><button onclick="window.print()">Print again</button> <button onclick="window.close()">Close</button></div>
</body>
</html>

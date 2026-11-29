<div>
    <!-- Order your soul. Reduce your wants. - Augustine -->
</div>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt #{{ $order->id }} - {{ $order->cafe->name }}</title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; background: #f1f5f9; padding: 20px; color: #0f172a; }
        .ticket { max-width: 320px; margin: 0 auto; background: #fff; padding: 18px; border: 1px dashed #94a3b8; }
        .center { text-align: center; }
        .divider { border-top: 1px dashed #64748b; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        td { padding: 3px 0; vertical-align: top; }
        .right { text-align: right; }
        .note { font-size: 11px; color: #475569; padding-left: 10px; }
        .actions { max-width: 320px; margin: 14px auto; display: flex; gap: 8px; }
        .btn { flex: 1; padding: 10px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; text-align: center; text-decoration: none; font-family: sans-serif; font-size: 13px; }
        .btn-print { background: #09315a; color: #fff; }
        .btn-back { background: #cbd5e1; color: #0f172a; }
        @media print {
            body { background: #fff; padding: 0; }
            .ticket { border: none; max-width: 100%; padding: 4px; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()" class="btn btn-print">🖨️ Print Receipt / KOT</button>
        <a href="{{ route('staff.dashboard') }}" class="btn btn-back">← Back</a>
    </div>

    <div class="ticket">
        <div class="center">
            <strong style="font-size: 17px;">{{ strtoupper($order->cafe->name) }}</strong><br>
            <small>{{ $order->cafe->address }}, {{ $order->cafe->city }}</small><br>
            @if ($order->cafe->contact_phone)
                <small>Tel: {{ $order->cafe->contact_phone }}</small>
            @endif
        </div>

        <div class="divider"></div>

        <div style="font-size: 12px;">
            <strong>Order #:</strong> {{ $order->id }} ({{ strtoupper($order->status) }})<br>
            <strong>Table:</strong> {{ $order->table?->label ?? 'Counter / Parcel' }}<br>
            <strong>Guest:</strong> {{ $order->customer_name }}<br>
            <strong>Date:</strong> {{ $order->created_at->format('d M Y, h:i A') }}<br>
            <strong>Staff:</strong> {{ $staff->name }}
        </div>

        <div class="divider"></div>

        <table>
            @foreach ($order->items as $line)
                <tr>
                    <td>{{ $line->quantity }}x {{ $line->menuItem?->name }}</td>
                    <td class="right">₹{{ number_format($line->unit_price * $line->quantity, 2) }}</td>
                </tr>
                @if ($line->notes)
                    <tr>
                        <td colspan="2" class="note">* {{ $line->notes }}</td>
                    </tr>
                @endif
            @endforeach
        </table>

        <div class="divider"></div>

        <table>
            <tr>
                <td><strong>GRAND TOTAL</strong></td>
                <td class="right"><strong>₹{{ number_format($order->total_amount, 2) }}</strong></td>
            </tr>
        </table>

        @if ($order->cafe->upi_id && $order->status !== 'paid')
            <div class="divider"></div>
            <div class="center">
                <small><strong>Scan to Pay via UPI</strong></small>
                <div id="receiptUpiQr" style="display: inline-block; margin-top: 6px;"></div>
            </div>
        @endif

        <div class="divider"></div>
        <div class="center"><small>Thank you for visiting {{ $order->cafe->name }}!</small></div>
    </div>

    @if ($order->cafe->upi_id && $order->status !== 'paid')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            new QRCode(document.getElementById('receiptUpiQr'), {
                text: @json("upi://pay?pa={$order->cafe->upi_id}&pn=" . urlencode($order->cafe->name) . "&am=" . number_format((float) $order->total_amount, 2, '.', '') . "&cu=INR"),
                width: 110,
                height: 110
            });
        </script>
    @endif
</body>
</html>
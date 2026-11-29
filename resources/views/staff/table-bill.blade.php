<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Table Bill - {{ $table->label }} ({{ $cafe->name }})</title>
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
    @php
        $location = collect([$cafe?->address, $cafe?->city])->filter()->implode(', ');
        $amountFormatted = number_format((float) $billTotal, 2, '.', '');
    @endphp

    <div class="actions">
        <button type="button" onclick="window.print()" class="btn btn-print">🖨️ Print Combined Bill</button>
        <a href="{{ route('staff.dashboard') }}" class="btn btn-back">← Back</a>
    </div>

    <div class="ticket">
        <div class="center">
            <strong style="font-size: 17px;">{{ strtoupper($cafe?->name ?? 'CAFEOS') }}</strong>
            @if ($location !== '')
                <br><small>{{ $location }}</small>
            @endif
        </div>

        <div class="divider"></div>

        <div style="font-size: 12px;">
            <strong>Table:</strong> {{ $table->label }} ({{ $table->room?->name ?? 'Floor' }})<br>
            <strong>Orders Included:</strong> {{ $orders->pluck('id')->map(fn ($id) => "#{$id}")->implode(', ') ?: 'None' }}<br>
            <strong>Date:</strong> {{ now()->format('d M Y, h:i A') }}
        </div>

        <div class="divider"></div>

        @foreach ($orders as $order)
            <div style="font-size: 12px; font-weight: bold; margin-top: 6px;">
                Order #{{ $order->id }} ({{ $order->customer_name }})
            </div>
            <table>
                @foreach ($order->items as $line)
                    <tr>
                        <td>{{ $line->quantity }}x {{ $line->menuItem?->name ?? 'Item' }}</td>
                        <td class="right">₹{{ number_format((float) ($line->unit_price * $line->quantity), 2) }}</td>
                    </tr>
                    @if (!empty($line->notes))
                        <tr>
                            <td colspan="2" class="note">* {{ $line->notes }}</td>
                        </tr>
                    @endif
                @endforeach
            </table>
        @endforeach

        <div class="divider"></div>

        <table>
            <tr>
                <td><strong>COMBINED TOTAL</strong></td>
                <td class="right"><strong>₹{{ number_format((float) $billTotal, 2) }}</strong></td>
            </tr>
        </table>

        @if (!empty($cafe?->upi_id) && $billTotal > 0)
            <div class="divider"></div>
            <div class="center">
                <small><strong>Scan to Pay via UPI</strong></small>
                <div id="tableBillQr" style="display: inline-block; margin-top: 6px;"></div>
            </div>
        @endif
    </div>

    @if (!empty($cafe?->upi_id) && $billTotal > 0)
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const box = document.getElementById('tableBillQr');
                if (box && typeof QRCode !== 'undefined') {
                    new QRCode(box, {
                        text: @json("upi://pay?pa={$cafe->upi_id}&pn=" . urlencode($cafe->name) . "&am={$amountFormatted}&cu=INR"),
                        width: 110,
                        height: 110
                    });
                }
            });
        </script>
    @endif
</body>
</html>
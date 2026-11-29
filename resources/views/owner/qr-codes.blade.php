@extends('layouts.app')

@section('title', 'Table QR Codes - ' . $cafe->name)

@section('content')
<section class="owner-dashboard">
    <div class="dashboard-header">
        <div>
            <a href="{{ route('owner.dashboard') }}" class="text-decoration-none" style="color: #c1a88b;">
                ← Back to Dashboard
            </a>
            <h1 class="mt-2">QR Codes: {{ $cafe->name }}</h1>
            <p class="dashboard-subtitle">Print or download scannable QR cards linked to your live storefront.</p>
        </div>

        <button type="button" onclick="window.print()" class="hero-btn primary-btn">
            🖨️ Print All QR Cards
        </button>
    </div>

    <div class="row g-4">
        <!-- Main Storefront QR -->
        <div class="col-md-4">
            <div class="cafe-card text-center h-100">
                <span class="hero-label d-block mb-1">ENTRANCE / COUNTER</span>
                <h4 class="text-white fw-bold mb-3">Main Menu &amp; Booking</h4>
                <div class="bg-white p-3 rounded-3 d-inline-block mb-3 qr-box"
                     data-url="{{ route('cafes.show', $cafe->slug) }}"></div>
                <p class="small text-break mb-0" style="color: #c1a88b;">
                    {{ route('cafes.show', $cafe->slug) }}
                </p>
            </div>
        </div>

        <!-- Per-Table QR Cards -->
        @foreach ($cafe->rooms as $room)
            @foreach ($room->tables as $table)
                @php
                    $tableUrl = route('cafes.show', ['cafe' => $cafe->slug, 'table' => $table->id]);
                @endphp
                <div class="col-md-4">
                    <div class="cafe-card text-center h-100">
                        <span class="hero-label d-block mb-1">{{ strtoupper($room->name) }}</span>
                        <h4 class="text-white fw-bold mb-3">{{ $table->label }}</h4>
                        <div class="bg-white p-3 rounded-3 d-inline-block mb-3 qr-box"
                             data-url="{{ $tableUrl }}"></div>
                        <p class="small text-break mb-0" style="color: #c1a88b;">
                            {{ $tableUrl }}
                        </p>
                    </div>
                </div>
            @endforeach
        @endforeach
    </div>
</section>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    document.querySelectorAll('.qr-box').forEach(box => {
        new QRCode(box, {
            text: box.dataset.url,
            width: 180,
            height: 180,
            colorDark: '#062240',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });
    });
</script>
@endsection
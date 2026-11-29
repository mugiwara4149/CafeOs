@extends('layouts.app')

@section('title', 'About CafeOS - Smart Cafe & Table Management')

@section('content')
<div class="container py-5">
    <div class="cafe-card p-4 p-md-5 mb-4">
        <span class="hero-label d-block mb-2">ABOUT CAFEOS</span>
        <h1 class="text-white fw-bold mb-3" style="font-family: 'Playfair Display', serif;">
            Built for Modern Cafes &amp; Seamless Table Service
        </h1>
        <p class="lead mb-4" style="color: #cbd5e1; max-width: 720px;">
            CafeOS connects your floor plan, live digital menu, QR table service calls, and staff shift tracking in one fast platform—designed to work effortlessly across desktop and mobile devices.
        </p>

        <div class="row g-4 mt-2">
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background: rgba(6, 34, 64, 0.55); border: 1px solid rgba(193, 168, 139, 0.3);">
                    <h5 class="fw-bold mb-2" style="color: #c1a88b;">Interactive Floor Plans</h5>
                    <p class="small mb-0" style="color: #e2e8f0;">
                        Design custom rooms and table layouts so guests can pick their exact seat when reserving online.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background: rgba(6, 34, 64, 0.55); border: 1px solid rgba(193, 168, 139, 0.3);">
                    <h5 class="fw-bold mb-2" style="color: #c1a88b;">Instant QR Table Service</h5>
                    <p class="small mb-0" style="color: #e2e8f0;">
                        Guests scan a table QR to browse live menu availability, call a waiter, request water, or ask for the bill.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background: rgba(6, 34, 64, 0.55); border: 1px solid rgba(193, 168, 139, 0.3);">
                    <h5 class="fw-bold mb-2" style="color: #c1a88b;">Live Staff Operations</h5>
                    <p class="small mb-0" style="color: #e2e8f0;">
                        Mobile-ready staff portal with shift clock-in logs, real-time bell alerts, and instant menu stock toggles.
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-2">
            <a href="{{ route('welcome') }}" class="hero-btn primary-btn">Explore Cafes</a>
        </div>
    </div>
</div>
@endsection
@extends('layouts.app')

@section('title', 'Sales & Analytics - ' . $cafe->name)

@section('content')
<section class="owner-dashboard">
    <div class="dashboard-header">
        <div>
            <a href="{{ route('owner.dashboard') }}" class="text-decoration-none" style="color: #c1a88b;">
                ← Back to Dashboard
            </a>
            <h1 class="mt-2">Sales &amp; Analytics: {{ $cafe->name }}</h1>
            <p class="dashboard-subtitle">Live revenue metrics, best-selling menu items, and team performance.</p>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-pill">
                <div class="stat-pill-value" style="color: #4ade80;">₹{{ number_format($todayRevenue, 0) }}</div>
                <div class="stat-pill-label">Today's Revenue</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-pill">
                <div class="stat-pill-value" style="color: #e6cda9;">₹{{ number_format($monthRevenue, 0) }}</div>
                <div class="stat-pill-label">This Month</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-pill">
                <div class="stat-pill-value">{{ $paidCount }}</div>
                <div class="stat-pill-label">Paid Orders</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-pill">
                <div class="stat-pill-value" style="color: #c1a88b;">₹{{ number_format($avgOrderValue, 0) }}</div>
                <div class="stat-pill-label">Avg Order Value</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Best-Selling Menu Items -->
        <div class="col-lg-6">
            <div class="cafe-card h-100">
                <span class="hero-label d-block">MENU PERFORMANCE</span>
                <h4 class="text-white fw-bold mb-3">Top-Selling Items</h4>

                <div class="d-flex flex-column gap-2">
                    @forelse ($topItems as $row)
                        <div class="p-3 rounded-3 d-flex justify-content-between align-items-center"
                            style="background: rgba(6, 34, 64, 0.7); border: 1px solid rgba(193,168,139,0.28);">
                            <div>
                                <strong class="text-white d-block">{{ $row->menuItem?->name ?? 'Item' }}</strong>
                                <small style="color: #94a3b8;">{{ $row->total_qty }} units sold</small>
                            </div>
                            <strong style="color: #c1a88b;">₹{{ number_format($row->total_sales, 0) }}</strong>
                        </div>
                    @empty
                        <p class="small text-light opacity-75 mb-0">No paid orders recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Staff Performance Leaderboard -->
        <div class="col-lg-6">
            <div class="cafe-card h-100">
                <span class="hero-label d-block">TEAM EFFICIENCY</span>
                <h4 class="text-white fw-bold mb-3">Staff Service Leaderboard</h4>

                <div class="d-flex flex-column gap-2">
                    @forelse ($staffLeaderboard as $entry)
                        <div class="p-3 rounded-3 d-flex justify-content-between align-items-center"
                            style="background: rgba(6, 34, 64, 0.7); border: 1px solid rgba(193,168,139,0.28);">
                            <div>
                                <strong class="text-white d-block">{{ $entry->staff?->name ?? 'Staff' }}</strong>
                                <small style="color: #94a3b8;">{{ $entry->staff?->role }} • {{ $entry->shift_count }} shifts</small>
                            </div>
                            <div class="text-end small">
                                <span class="d-block" style="color: #86efac;"><strong>{{ $entry->total_orders }}</strong> orders served</span>
                                <span style="color: #c1a88b;"><strong>{{ $entry->total_calls }}</strong> calls resolved</span>
                            </div>
                        </div>
                    @empty
                        <p class="small text-light opacity-75 mb-0">No shift performance data logged yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
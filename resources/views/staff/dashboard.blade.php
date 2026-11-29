@extends('layouts.app')

@section('title', 'Staff Portal - ' . $cafe->name)

@section('content')
    <section class="owner-dashboard">

        <!-- Header & Quick Shift Identity -->
        <div class="dashboard-header">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="shift-badge">
                        <span class="live-dot"></span> ON SHIFT • {{ strtoupper($staff->shift) }}
                    </span>
                    <span class="hero-label">{{ strtoupper($cafe->name) }} • {{ strtoupper($staff->role) }}</span>
                </div>
                <h1>Hello, {{ $staff->name }}!</h1>
                <p class="dashboard-subtitle">Role-based station workspace for {{ $staff->role }} operations.</p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('cafes.show', $cafe->slug) }}" target="_blank" class="hero-btn secondary-btn">
                    Public Storefront ↗
                </a>
                <form method="POST" action="{{ route('staff.logout') }}">
                    @csrf
                    <button type="submit" class="hero-btn primary-btn">
                        End Shift &amp; Logout
                    </button>
                </form>
            </div>
        </div>

        @if (session('success'))
            <div class="alert-cafe mb-4">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger mb-4">{{ session('error') }}</div>
        @endif

        @php
            $staffUser = Auth::guard('staff')->user();
            $activeShift = \App\Models\StaffShift::where('staff_id', $staffUser->id)
                ->whereNull('clock_out_at')
                ->latest('clock_in_at')
                ->first();
            $pendingCalls = $staff->hasPermission('resolve_calls')
                ? \App\Models\TableCall::with('table.room')
                    ->where('cafe_id', $staffUser->cafe_id)
                    ->where('status', 'pending')
                    ->latest()
                    ->get()
                : collect();
        @endphp

        <!-- 1. SHIFT CLOCK-IN / CLOCK-OUT BAR (ALL STAFF ROLES) -->
        <div class="cafe-card mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="hero-label d-block">ATTENDANCE &amp; SHIFT LOG</span>
                    @if ($activeShift)
                        <h4 class="text-white fw-bold mb-1">
                            🟢 On Shift — {{ $activeShift->duration_formatted }}
                        </h4>
                        <p class="small mb-0" style="color: #cbd5e1;">
                            Clocked in at {{ $activeShift->clock_in_at->format('h:i A') }} •
                            <strong style="color: #c1a88b;">{{ $activeShift->orders_served }}</strong> Orders Served •
                            <strong style="color: #c1a88b;">{{ $activeShift->calls_resolved }}</strong> Calls Answered
                        </p>
                    @else
                        <h4 class="text-white fw-bold mb-1">⚪ Off Shift</h4>
                        <p class="small mb-0" style="color: #cbd5e1;">
                            Clock in to track your shift hours and service stats.
                        </p>
                    @endif
                </div>

                <div>
                    @if ($activeShift)
                        <form method="POST" action="{{ route('staff.shift.clock-out') }}">
                            @csrf
                            <button type="submit" class="hero-btn secondary-btn">
                                End Shift (Clock Out)
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('staff.shift.clock-in') }}">
                            @csrf
                            <button type="submit" class="hero-btn primary-btn">
                                Start Shift (Clock In)
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- 2. LIVE TABLE SERVICE CALLS (MANAGER, FLOOR HOST, CASHIER) -->
        @if ($staff->hasPermission('resolve_calls'))
            <div class="cafe-card mb-4" id="liveCallsCard" style="{{ $pendingCalls->isEmpty() ? 'display:none;' : '' }}">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="hero-label d-block">LIVE TABLE ALERTS</span>
                        <h4 class="text-white fw-bold mb-0">
                            🔔 Active Table Calls (<span id="liveCallsCount">{{ $pendingCalls->count() }}</span>)
                        </h4>
                    </div>
                    <button type="button" id="enableSoundBtn" class="hero-btn secondary-btn py-1 px-3 small">
                        🔊 Enable Bell Chime
                    </button>
                </div>

                <div class="row g-3" id="liveCallsList">
                    @foreach ($pendingCalls as $call)
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 d-flex justify-content-between align-items-center gap-2"
                                style="background: rgba(193, 168, 139, 0.14); border: 1px solid #c1a88b;">
                                <div>
                                    <span class="badge text-uppercase mb-1" style="background: #c1a88b; color: #062240;">
                                        {{ $call->request_type === 'bill' ? '🧾 Request Bill' : ($call->request_type === 'water' ? '💧 Water / Cutlery' : '🔔 Call Waiter') }}
                                    </span>
                                    <h5 class="text-white fw-bold mb-0">
                                        {{ $call->table?->label ?? 'Table' }}
                                        <small class="fw-normal"
                                            style="color: #cbd5e1;">({{ $call->table?->room?->name ?? 'Floor' }})</small>
                                    </h5>
                                    <small style="color: #c1a88b;">{{ $call->created_at->diffForHumans() }}</small>
                                </div>

                                <form method="POST" action="{{ route('staff.calls.resolve', $call->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="hero-btn primary-btn py-2 px-3">
                                        ✓ Resolve
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Live Shift KPI Bar -->
        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="stat-pill">
                    <div class="stat-pill-value" id="kpiUpcoming">{{ $bookings->where('status', 'confirmed')->count() }}
                    </div>
                    <div class="stat-pill-label">Upcoming</div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-pill">
                    <div class="stat-pill-value" id="kpiSeated" style="color: #4ade80;">
                        {{ $bookings->where('status', 'seated')->count() }}
                    </div>
                    <div class="stat-pill-label">Seated Now</div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-pill">
                    <div class="stat-pill-value" id="kpiStock" style="color: #e6cda9;">
                        {{ $menuItems->where('is_available', true)->count() }}/{{ $menuItems->count() }}
                    </div>
                    <div class="stat-pill-label">Items In Stock</div>
                </div>
            </div>
        </div>

        <!-- 3. FLOOR TABLES: ASSIGN OCCUPIED / CUSTOM LABEL & FREE TABLES -->
        @if ($staff->hasPermission('manage_tables'))
            <div class="cafe-card mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <span class="hero-label d-block">LIVE FLOOR STATUS</span>
                        <h4 class="mb-0" style="color: #e6cda9;">Tables &amp; Guest Labels</h4>
                    </div>
                    <small style="color: #94a3b8;">Seat walk-ins with a custom label or free a table when guests
                        leave</small>
                </div>

                <div class="row g-3">
                    @forelse ($cafe->rooms as $room)
                        @foreach ($room->tables as $table)
                            @php
                                $activeSeat = $occupiedByTable->get($table->id);
                            @endphp
                            <div class="col-md-4 col-sm-6">
                                <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                                    id="tableCard-{{ $table->id }}"
                                    style="background: rgba(6, 34, 64, 0.72); border: 1px solid {{ $activeSeat ? '#fbbf24' : 'rgba(193, 168, 139, 0.3)' }};">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <strong class="text-white fs-6">{{ $table->label }}</strong>
                                            <small class="d-block" style="color: #94a3b8;">
                                                {{ $room->name }} • {{ $table->seats ?? 2 }} Seats
                                            </small>
                                        </div>

                                        <span id="tableBadge-{{ $table->id }}"
                                            class="badge {{ $activeSeat ? 'bg-warning text-dark' : '' }}"
                                            style="{{ $activeSeat ? '' : 'background: rgba(74,222,128,0.18); color: #86efac;' }}">
                                            {{ $activeSeat ? 'OCCUPIED' : 'AVAILABLE' }}
                                        </span>
                                    </div>

                                    <div id="tableGuestBox-{{ $table->id }}"
                                        class="mb-2 px-2 py-1 rounded {{ $activeSeat ? '' : 'd-none' }}"
                                        style="background: rgba(251, 191, 36, 0.12); color: #fde68a; font-size: 0.82rem;">
                                        Label: <strong
                                            id="tableGuestName-{{ $table->id }}">{{ $activeSeat?->customer_name ?? '' }}</strong>
                                    </div>

                                    <form method="POST" action="{{ route('staff.tables.occupy', $table) }}"
                                        class="d-flex gap-1 mt-auto">
                                        @csrf
                                        <input type="text" id="tableGuestInput-{{ $table->id }}"
                                            name="guest_label" value="{{ $activeSeat?->customer_name }}"
                                            class="form-control form-control-sm" placeholder="Guest / table label...">
                                        <button type="submit" id="tableOccupyBtn-{{ $table->id }}"
                                            class="btn btn-sm fw-bold"
                                            style="background: #c1a88b; color: #062240; white-space: nowrap;">
                                            {{ $activeSeat ? 'Save' : 'Occupy' }}
                                        </button>
                                    </form>

                                    <div id="tableActions-{{ $table->id }}"
                                        class="{{ $activeSeat ? '' : 'd-none' }}">
                                        <a href="{{ route('staff.tables.bill', $table) }}" target="_blank"
                                            class="btn btn-sm fw-bold w-100 mt-2"
                                            style="background: #c1a88b; color: #062240;">
                                            🧾 Combined Table Bill
                                        </a>
                                        @if ($staff->hasPermission('settle_bills'))
                                            <form method="POST" action="{{ route('staff.tables.pay-bill', $table) }}"
                                                class="mt-2"
                                                onsubmit="return confirm('Mark all open orders on {{ $table->label }} as Paid and free the table?');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success w-100 fw-bold">
                                                    ✓ Mark Table Bill Paid
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('staff.tables.free', $table) }}"
                                            class="mt-2">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-light w-100">
                                                ✓ Free Table
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @empty
                        <div class="col-12">
                            <p class="small text-light opacity-75 mb-0">No tables configured yet. Add rooms and tables in
                                the Owner Dashboard.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        @endif

        <!-- 4. STAFF ORDER ENTRY -->
        @if ($staff->hasPermission('take_orders'))
            <div class="cafe-card mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <span class="hero-label d-block">COUNTER &amp; TABLE POS</span>
                        <h4 class="mb-0" style="color: #e6cda9;">Take Customer Order</h4>
                    </div>
                    <small style="color: #94a3b8;">Selecting an available table automatically marks it Occupied</small>
                </div>

                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="row g-2" style="max-height: 290px; overflow-y: auto;">
                            @forelse ($menuItems->where('is_available', true) as $item)
                                <div class="col-sm-6">
                                    <div class="p-2 rounded-3 d-flex justify-content-between align-items-center gap-2"
                                        style="background: rgba(6, 34, 64, 0.65); border: 1px solid rgba(193, 168, 139, 0.25);">
                                        <div>
                                            <strong class="text-white small d-block">{{ $item->name }}</strong>
                                            <small style="color: #c1a88b;">₹{{ number_format($item->price, 0) }}</small>
                                        </div>
                                        <button type="button" class="btn btn-sm fw-bold staff-add-item-btn"
                                            style="background: #c1a88b; color: #062240;" data-id="{{ $item->id }}"
                                            data-name="{{ $item->name }}" data-price="{{ $item->price }}">
                                            + Add
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12">
                                    <p class="small text-light opacity-75 mb-0">No in-stock menu items available.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <form method="POST" action="{{ route('staff.orders.store') }}" class="p-3 rounded-3"
                            style="background: rgba(6, 34, 64, 0.72); border: 1px solid rgba(193, 168, 139, 0.35);">
                            @csrf

                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label text-light small mb-1">Table (Optional)</label>
                                    <select name="floor_element_id" class="form-select form-select-sm status-select">
                                        <option value="">Counter / Parcel</option>
                                        @foreach ($cafe->rooms as $room)
                                            @foreach ($room->tables as $table)
                                                <option value="{{ $table->id }}">
                                                    {{ $table->label }} ({{ $room->name }})
                                                </option>
                                            @endforeach
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-light small mb-1">Customer / Label</label>
                                    <input type="text" name="customer_label" class="form-control form-control-sm"
                                        placeholder="e.g. Rohan / VIP">
                                </div>
                            </div>

                            <div id="staffCartList" class="d-flex flex-column gap-1 my-2" style="min-height: 70px;">
                                <small class="text-light opacity-75">Tap <strong>+ Add</strong> on menu items to build an
                                    order.</small>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 mb-2"
                                style="border-top: 1px solid rgba(193,168,139,0.28);">
                                <span class="small text-light fw-semibold">Order Total</span>
                                <strong style="color: #c1a88b;" id="staffCartTotal">₹0</strong>
                            </div>

                            <button type="submit" id="staffSubmitOrderBtn" class="hero-btn primary-btn w-100 py-2"
                                disabled>
                                Send Order to Kitchen
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <!-- 5. LIVE CUSTOMER TABLE ORDERS -->
        @if ($staff->hasPermission('prepare_orders') || $staff->hasPermission('settle_bills'))
            <div class="cafe-card mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="hero-label d-block">
                            {{ $staff->hasPermission('prepare_orders') && !$staff->hasPermission('settle_bills') ? 'KITCHEN & BAR QUEUE' : ($staff->hasPermission('settle_bills') && !$staff->hasPermission('prepare_orders') ? 'BILLING & CHECKOUT' : 'LIVE ORDER QUEUE') }}
                        </span>
                        <h4 class="mb-0" style="color: #e6cda9;">Live Table Orders</h4>
                    </div>
                    <span class="badge rounded-pill" id="liveOrdersBadge"
                        style="background: rgba(193,168,139,0.2); color: #e6cda9;">
                        {{ $orders->count() }} Active
                    </span>
                </div>

                <div class="row g-3" id="liveOrdersGrid">
                    @forelse ($orders as $order)
                        <div class="col-md-6">
                            <div class="booking-row status-seated">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <span class="table-chip">{{ $order->table?->label ?? 'Counter' }}</span>
                                        <strong class="text-white ms-1">#{{ $order->id }} —
                                            {{ $order->customer_name }}</strong>
                                        <small class="d-block mt-1" style="color: #c1a88b;">
                                            Status: <strong class="text-uppercase">{{ $order->status }}</strong> •
                                            Total: ₹{{ number_format($order->total_amount, 2) }} •
                                            {{ $order->created_at->diffForHumans() }}
                                        </small>
                                    </div>

                                    <div class="d-flex gap-1 align-items-center">
                                        <a href="{{ route('staff.orders.receipt', $order) }}" target="_blank"
                                            class="btn btn-sm btn-outline-light" title="View / Print Receipt">
                                            🖨️
                                        </a>
                                        <form method="POST" action="{{ route('staff.orders.status', $order) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="form-select form-select-sm status-select"
                                                onchange="this.form.submit()">
                                                <option value="{{ $order->status }}" selected disabled>
                                                    {{ ucfirst($order->status) }}
                                                </option>
                                                @if ($staff->hasPermission('prepare_orders'))
                                                    @foreach (['pending', 'preparing', 'served'] as $st)
                                                        @if ($st !== $order->status)
                                                            <option value="{{ $st }}">{{ ucfirst($st) }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                @endif
                                                @if ($staff->hasPermission('settle_bills'))
                                                    @foreach (['paid', 'cancelled'] as $st)
                                                        @if ($st !== $order->status)
                                                            <option value="{{ $st }}">{{ ucfirst($st) }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                @endif
                                            </select>
                                        </form>
                                    </div>
                                </div>

                                <ul class="small mb-0 ps-3" style="color: #e2e8f0;">
                                    @foreach ($order->items as $line)
                                        <li>
                                            {{ $line->quantity }}× {{ $line->menuItem?->name }}
                                            (₹{{ number_format($line->unit_price * $line->quantity, 0) }})
                                            @if ($line->notes)
                                                <em style="color: #c1a88b;">({{ $line->notes }})</em>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <p class="small text-light opacity-75 mb-0">No active table orders right now.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        @endif

        <!-- 6. RESERVATIONS & LIVE MENU STOCK -->
        @if ($staff->hasPermission('manage_bookings') || $staff->hasPermission('toggle_menu'))
            <div class="row g-4">
                @if ($staff->hasPermission('manage_bookings'))
                    <div class="{{ $staff->hasPermission('toggle_menu') ? 'col-lg-7' : 'col-12' }}">
                        <div class="cafe-card h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="mb-0" style="color: #e6cda9;">Table Reservations</h4>
                                <span class="badge rounded-pill"
                                    style="background: rgba(193,168,139,0.2); color: #e6cda9;">
                                    {{ $bookings->count() }} Total
                                </span>
                            </div>

                            <div class="d-flex flex-column gap-3">
                                @forelse ($bookings as $booking)
                                    <div class="booking-row status-{{ $booking->status }}">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <strong class="text-white fs-6">{{ $booking->customer_name }}</strong>
                                                    <span class="table-chip">
                                                        {{ $booking->table?->label ?? 'Table' }}
                                                        ({{ $booking->guest_count }}p)
                                                    </span>
                                                </div>
                                                <small class="d-block mt-1" style="color: #94a3b8;">
                                                    {{ $booking->booking_date->format('D, M d') }} at
                                                    <strong
                                                        class="text-light">{{ date('g:i A', strtotime($booking->time_slot)) }}</strong>
                                                    • {{ $booking->table?->room?->name }} • 📞
                                                    {{ $booking->customer_phone }}
                                                </small>
                                            </div>

                                            <form method="POST" action="{{ route('staff.bookings.status', $booking) }}">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status" class="form-select form-select-sm status-select"
                                                    onchange="this.form.submit()">
                                                    @foreach (['confirmed', 'seated', 'completed', 'cancelled'] as $status)
                                                        <option value="{{ $status }}" @selected($booking->status === $status)>
                                                            {{ ucfirst($status) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </div>
                                    </div>
                                @empty
                                    <div class="empty-state-card py-5">
                                        <p class="mb-1 fw-semibold text-white">No upcoming reservations right now</p>
                                        <small style="color: #94a3b8;">New table bookings from your QR storefront will
                                            appear here automatically.</small>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif

                @if ($staff->hasPermission('toggle_menu'))
                    <div class="{{ $staff->hasPermission('manage_bookings') ? 'col-lg-5' : 'col-12' }}">
                        <div class="cafe-card h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="mb-0" style="color: #e6cda9;">Live Menu Stock</h4>
                                <small style="color: #94a3b8;">Tap to toggle</small>
                            </div>

                            <div class="d-flex flex-column gap-2">
                                @forelse ($menuItems as $item)
                                    <div id="stockRow-{{ $item->id }}"
                                        class="stock-item-row {{ $item->is_available ? '' : 'is-sold-out' }}">
                                        <div>
                                            <strong class="text-white d-block">{{ $item->name }}</strong>
                                            <small style="color: #c1a88b;">₹{{ number_format($item->price, 2) }}</small>
                                        </div>

                                        <form method="POST" action="{{ route('staff.menu.toggle', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" id="stockBtn-{{ $item->id }}"
                                                class="stock-toggle-btn {{ $item->is_available ? 'in-stock' : 'sold-out' }}">
                                                <span class="toggle-dot"></span>
                                                <span
                                                    class="stock-label">{{ $item->is_available ? 'In Stock' : 'Sold Out' }}</span>
                                            </button>
                                        </form>
                                    </div>
                                @empty
                                    <p class="text-light opacity-75 small mb-0">No menu items configured yet.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- 7. MANAGER-ONLY SUPERVISOR PANEL -->
        @if ($staff->hasPermission('manage_team'))
            <div class="cafe-card mt-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <span class="hero-label d-block">MANAGER SUPERVISOR ACCESS</span>
                        <h4 class="mb-0" style="color: #e6cda9;">Team Duty Status &amp; Today's Shifts</h4>
                    </div>
                    <span class="badge" style="background: #c1a88b; color: #062240;">Manager Only</span>
                </div>

                <div class="row g-3">
                    @foreach ($teamMembers as $member)
                        @php
                            $memberShift = $todayShifts->firstWhere('staff_id', $member->id);
                        @endphp
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 d-flex justify-content-between align-items-center gap-2"
                                style="background: rgba(6, 34, 64, 0.7); border: 1px solid rgba(193,168,139,0.3);">
                                <div>
                                    <strong class="text-white d-block">{{ $member->name }}</strong>
                                    <small style="color: #c1a88b;">{{ $member->role }} • {{ $member->shift }}</small>
                                    <small class="d-block mt-1"
                                        style="color: {{ $memberShift && !$memberShift->clock_out_at ? '#86efac' : '#94a3b8' }};">
                                        @if ($memberShift && !$memberShift->clock_out_at)
                                            ● Clocked in ({{ $memberShift->clock_in_at->format('h:i A') }})
                                        @elseif ($memberShift)
                                            Shift completed ({{ $memberShift->duration_formatted }})
                                        @else
                                            Not clocked in today
                                        @endif
                                    </small>
                                </div>

                                @unless ($member->isManager())
                                    <form method="POST" action="{{ route('staff.team.toggle', $member) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm"
                                            style="border: 1px solid #c1a88b; color: #e6cda9;">
                                            {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </section>

    <script>
        (function() {
            let knownCallIds = new Set(@json($pendingCalls->pluck('id')));
            let knownOrderIds = new Set(@json($orders->pluck('id')));
            let audioCtx = null;
            const canPrepare = @json($staff->hasPermission('prepare_orders'));
            const canSettle = @json($staff->hasPermission('settle_bills'));

            document.getElementById('enableSoundBtn')?.addEventListener('click', function() {
                audioCtx = new(window.AudioContext || window.webkitAudioContext)();
                playServiceBell();
                this.textContent = '🔔 Bell Active';
            });

            function playServiceBell() {
                if (!audioCtx) return;
                [880, 1174.66].forEach((freq, i) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, audioCtx.currentTime + i * 0.18);
                    gain.gain.setValueAtTime(0.18, audioCtx.currentTime + i * 0.18);
                    gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + i * 0.18 + 0.5);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(audioCtx.currentTime + i * 0.18);
                    osc.stop(audioCtx.currentTime + i * 0.18 + 0.5);
                });
            }

            function syncTables(occupiedMap) {
                if (!occupiedMap) return;
                document.querySelectorAll('[id^="tableCard-"]').forEach(card => {
                    const tableId = card.id.replace('tableCard-', '');
                    const seat = occupiedMap[tableId] || null;
                    const badge = document.getElementById('tableBadge-' + tableId);
                    const guestBox = document.getElementById('tableGuestBox-' + tableId);
                    const guestName = document.getElementById('tableGuestName-' + tableId);
                    const guestInput = document.getElementById('tableGuestInput-' + tableId);
                    const occupyBtn = document.getElementById('tableOccupyBtn-' + tableId);
                    const actions = document.getElementById('tableActions-' + tableId);

                    card.style.borderColor = seat ? '#fbbf24' : 'rgba(193, 168, 139, 0.3)';
                    if (badge) {
                        badge.textContent = seat ? 'OCCUPIED' : 'AVAILABLE';
                        badge.className = 'badge ' + (seat ? 'bg-warning text-dark' : '');
                        badge.style.background = seat ? '' : 'rgba(74,222,128,0.18)';
                        badge.style.color = seat ? '' : '#86efac';
                    }
                    if (guestBox && guestName) {
                        guestBox.classList.toggle('d-none', !seat);
                        guestName.textContent = seat ? seat.customer_name : '';
                    }
                    if (guestInput && document.activeElement !== guestInput) {
                        guestInput.value = seat ? seat.customer_name : '';
                    }
                    if (occupyBtn) {
                        occupyBtn.textContent = seat ? 'Save' : 'Occupy';
                    }
                    if (actions) {
                        actions.classList.toggle('d-none', !seat);
                    }
                });
            }

            function syncMenuStock(stockMap) {
                if (!stockMap) return;
                Object.entries(stockMap).forEach(([id, isAvail]) => {
                    const row = document.getElementById('stockRow-' + id);
                    const btn = document.getElementById('stockBtn-' + id);
                    const label = btn?.querySelector('.stock-label');
                    if (row) row.classList.toggle('is-sold-out', !isAvail);
                    if (btn) {
                        btn.classList.toggle('in-stock', Boolean(isAvail));
                        btn.classList.toggle('sold-out', !isAvail);
                    }
                    if (label) label.textContent = isAvail ? 'In Stock' : 'Sold Out';
                });
            }

            setInterval(async () => {
                try {
                    const res = await fetch('{{ route('staff.live-feed') }}', {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ||
                        '{{ csrf_token() }}';

                    let hasNew = false;
                    (data.calls || []).forEach(c => {
                        if (!knownCallIds.has(c.id)) hasNew = true;
                    });
                    (data.orders || []).forEach(o => {
                        if (!knownOrderIds.has(o.id)) hasNew = true;
                    });
                    knownCallIds = new Set((data.calls || []).map(c => c.id));
                    knownOrderIds = new Set((data.orders || []).map(o => o.id));
                    if (hasNew) playServiceBell();

                    if (data.kpis) {
                        const up = document.getElementById('kpiUpcoming');
                        const se = document.getElementById('kpiSeated');
                        const st = document.getElementById('kpiStock');
                        if (up) up.textContent = data.kpis.upcoming;
                        if (se) se.textContent = data.kpis.seated;
                        if (st) st.textContent = `${data.kpis.in_stock}/${data.kpis.total_menu}`;
                    }

                    syncTables(data.occupied_tables);
                    syncMenuStock(data.menu_stock);

                    const callsCard = document.getElementById('liveCallsCard');
                    const callsList = document.getElementById('liveCallsList');
                    const callsCount = document.getElementById('liveCallsCount');
                    if (callsCard && callsList && Array.isArray(data.calls)) {
                        callsCount.textContent = data.calls.length;
                        callsCard.style.display = data.calls.length > 0 ? '' : 'none';
                        callsList.innerHTML = data.calls.map(c => {
                            const badge = c.request_type === 'bill' ? '🧾 Request Bill' :
                                (c.request_type === 'water' ? '💧 Water / Cutlery' :
                                    '🔔 Call Waiter');
                            return `
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 d-flex justify-content-between align-items-center gap-2"
                                         style="background: rgba(193, 168, 139, 0.14); border: 1px solid #c1a88b;">
                                        <div>
                                            <span class="badge text-uppercase mb-1" style="background: #c1a88b; color: #062240;">${badge}</span>
                                            <h5 class="text-white fw-bold mb-0">${c.table_label} <small class="fw-normal" style="color: #cbd5e1;">(${c.room_name})</small></h5>
                                            <small style="color: #c1a88b;">${c.created_ago}</small>
                                        </div>
                                        <form method="POST" action="${c.resolve_url}">
                                            <input type="hidden" name="_token" value="${csrf}">
                                            <input type="hidden" name="_method" value="PATCH">
                                            <button type="submit" class="hero-btn primary-btn py-2 px-3">✓ Resolve</button>
                                        </form>
                                    </div>
                                </div>`;
                        }).join('');
                    }

                    const ordersGrid = document.getElementById('liveOrdersGrid');
                    const ordersBadge = document.getElementById('liveOrdersBadge');
                    if (ordersGrid && Array.isArray(data.orders)) {
                        if (ordersBadge) ordersBadge.textContent = `${data.orders.length} Active`;
                        if (data.orders.length === 0) {
                            ordersGrid.innerHTML =
                                '<div class="col-12"><p class="small text-light opacity-75 mb-0">No active table orders right now.</p></div>';
                        } else {
                            ordersGrid.innerHTML = data.orders.map(o => {
                                let opts =
                                    `<option value="${o.status}" selected disabled>${o.status[0].toUpperCase() + o.status.slice(1)}</option>`;
                                if (canPrepare)['pending', 'preparing', 'served'].forEach(st => {
                                    if (st !== o.status) opts +=
                                        `<option value="${st}">${st[0].toUpperCase() + st.slice(1)}</option>`;
                                });
                                if (canSettle)['paid', 'cancelled'].forEach(st => {
                                    if (st !== o.status) opts +=
                                        `<option value="${st}">${st[0].toUpperCase() + st.slice(1)}</option>`;
                                });

                                const lines = (o.items || []).map(i =>
                                    `<li>${i.qty}× ${i.name} (₹${i.total})${i.notes ? ` <em style="color: #c1a88b;">(${i.notes})</em>` : ''}</li>`
                                ).join('');

                                return `
                                    <div class="col-md-6">
                                        <div class="booking-row status-seated">
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                <div>
                                                    <span class="table-chip">${o.table_label}</span>
                                                    <strong class="text-white ms-1">#${o.id} — ${o.customer}</strong>
                                                    <small class="d-block mt-1" style="color: #c1a88b;">
                                                        Status: <strong class="text-uppercase">${o.status}</strong> • Total: ₹${o.total_amount} • ${o.created_ago}
                                                    </small>
                                                </div>
                                                <div class="d-flex gap-1 align-items-center">
                                                    <a href="${o.receipt_url}" target="_blank" class="btn btn-sm btn-outline-light" title="View / Print Receipt">🖨️</a>
                                                    <form method="POST" action="${o.status_url}">
                                                        <input type="hidden" name="_token" value="${csrf}">
                                                        <input type="hidden" name="_method" value="PATCH">
                                                        <select name="status" class="form-select form-select-sm status-select" onchange="this.form.submit()">${opts}</select>
                                                    </form>
                                                </div>
                                            </div>
                                            <ul class="small mb-0 ps-3" style="color: #e2e8f0;">${lines}</ul>
                                        </div>
                                    </div>`;
                            }).join('');
                        }
                    }
                } catch (e) {}
            }, 8000);
        })();
    </script>

    @if ($staff->hasPermission('take_orders'))
        <script>
            (function() {
                const staffCart = new Map();
                const staffCartList = document.getElementById('staffCartList');
                const staffCartTotal = document.getElementById('staffCartTotal');
                const staffSubmitBtn = document.getElementById('staffSubmitOrderBtn');

                function renderStaffCart() {
                    if (!staffCartList) return;
                    if (staffCart.size === 0) {
                        staffCartList.innerHTML =
                            '<small class="text-light opacity-75">Tap <strong>+ Add</strong> on menu items to build an order.</small>';
                        staffCartTotal.textContent = '₹0';
                        staffSubmitBtn.disabled = true;
                        return;
                    }

                    let total = 0;
                    let idx = 0;
                    staffCartList.innerHTML = '';

                    staffCart.forEach((item, id) => {
                        total += item.price * item.qty;
                        const row = document.createElement('div');
                        row.className = 'd-flex justify-content-between align-items-center py-1 px-2 rounded';
                        row.style.background = 'rgba(15, 72, 129, 0.55)';
                        row.innerHTML = `
                            <div class="small">
                                <strong class="text-white">${item.name}</strong>
                                <span style="color: #c1a88b;"> × ${item.qty}</span>
                                <input type="hidden" name="items[${idx}][id]" value="${id}">
                                <input type="hidden" name="items[${idx}][qty]" value="${item.qty}">
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" onclick="staffUpdateQty('${id}', -1)">−</button>
                                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" onclick="staffUpdateQty('${id}', 1)">+</button>
                            </div>
                        `;
                        staffCartList.appendChild(row);
                        idx++;
                    });

                    staffCartTotal.textContent = '₹' + total.toFixed(0);
                    staffSubmitBtn.disabled = false;
                }

                window.staffUpdateQty = function(id, delta) {
                    const current = staffCart.get(id);
                    if (!current) return;
                    current.qty += delta;
                    if (current.qty <= 0) staffCart.delete(id);
                    renderStaffCart();
                };

                document.querySelectorAll('.staff-add-item-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const id = btn.dataset.id;
                        const existing = staffCart.get(id);
                        if (existing) {
                            existing.qty += 1;
                        } else {
                            staffCart.set(id, {
                                name: btn.dataset.name,
                                price: parseFloat(btn.dataset.price),
                                qty: 1
                            });
                        }
                        renderStaffCart();
                    });
                });
            })();
        </script>
    @endif
@endsection

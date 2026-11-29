@extends('layouts.app')

@section('title', $cafe->name . ' - Menu & Table Ordering')

@section('content')
    @php
        $primary = $cafe->primary_color ?? '#0f4881';
        $accent = $cafe->accent_color ?? '#c1a88b';
        $bg = $cafe->bg_color ?? '#09315a';
        $categories = $cafe->menuItems->pluck('category')->filter()->unique()->values();
        $activeTable = $scannedTable ?? null;
    @endphp

    <div class="storefront-wrapper"
        style="--brand-primary: {{ $primary }}; --brand-accent: {{ $accent }}; --brand-bg: {{ $bg }};">

        <!-- 1. HERO BANNER & BRAND HEADER -->
        <div class="storefront-hero">
            <div class="storefront-cover">
                @if ($cafe->banner_path)
                    <img src="{{ asset('storage/' . $cafe->banner_path) }}" alt="{{ $cafe->name }} Banner">
                @else
                    <div class="storefront-cover-fallback"></div>
                @endif
                <div class="storefront-cover-overlay"></div>
            </div>

            <div class="storefront-identity">
                <div class="storefront-avatar">
                    @if ($cafe->logo_path)
                        <img src="{{ asset('storage/' . $cafe->logo_path) }}" alt="{{ $cafe->name }}">
                    @else
                        <span>{{ strtoupper(substr($cafe->name, 0, 1)) }}</span>
                    @endif
                </div>

                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if ($activeTable)
                            <span class="storefront-open-pill" style="background: rgba(251, 191, 36, 0.2); border-color: #fbbf24; color: #fde68a;">
                                ● OCCUPIED • {{ strtoupper($activeTable->label) }} ({{ strtoupper($activeTable->room->name) }})
                            </span>
                        @else
                            <span class="storefront-open-pill">● OPEN FOR BOOKINGS</span>
                        @endif

                        @if ($cafe->city)
                            <span class="small text-uppercase fw-semibold"
                                style="color: var(--brand-accent); letter-spacing: 1px;">
                                📍 {{ $cafe->city }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-white fw-bold mt-1 mb-1">{{ $cafe->name }}</h1>
                    <p class="mb-0 small" style="color: #cbd5e1; max-width: 680px;">
                        {{ $cafe->description ?? 'Craft beverages, fresh bakes, and instant table ordering.' }}
                    </p>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <a href="#menu-section" class="hero-btn primary-btn"
                        style="background: var(--brand-accent); border-color: var(--brand-accent); color: #062240 !important;">
                        View Menu
                    </a>
                    @unless ($activeTable)
                        <a href="#booking-section" class="hero-btn secondary-btn">Reserve Table</a>
                    @endunless
                </div>
            </div>
        </div>

        @if ($activeTable)
            <div class="alert-cafe mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>
                    📍 Checked in at <strong>{{ $activeTable->label }}</strong> ({{ $activeTable->room->name }}) — Table registered as <strong>Occupied</strong>. Browse the menu below to order!
                </span>
                <a href="{{ route('cafes.show', $cafe->slug) }}" class="small text-decoration-underline" style="color: #e6cda9;">
                    Switch / Leave Table
                </a>
            </div>
        @endif

        @if (session('success') || session('booking_success'))
            <div class="alert-cafe mb-4">{{ session('success') ?? session('booking_success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4">
            <!-- 2. DIGITAL MENU SECTION -->
            <div class="col-lg-7" id="menu-section">
                <div class="cafe-card">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <span class="hero-label d-block">FRESHLY PREPARED</span>
                            <h3 class="text-white fw-bold mb-0">Digital Menu</h3>
                        </div>

                        @if ($categories->isNotEmpty())
                            <div class="d-flex gap-2 flex-wrap" id="menuCategoryFilters">
                                <button type="button" class="category-chip active" data-category="all">All</button>
                                @foreach ($categories as $category)
                                    <button type="button" class="category-chip"
                                        data-category="{{ Str::slug($category) }}">
                                        {{ $category }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="row g-3 mt-1" id="menuItemsGrid">
                        @forelse ($cafe->menuItems as $item)
                            <div class="col-md-6 menu-card-col"
                                data-category="{{ Str::slug($item->category ?? 'general') }}">
                                <div class="menu-item-card {{ $item->is_available ? '' : 'sold-out' }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            @if ($item->category)
                                                <span class="menu-cat-tag">{{ $item->category }}</span>
                                            @endif
                                            <h5 class="text-white fw-bold mb-1 mt-1">{{ $item->name }}</h5>
                                        </div>
                                        <span class="menu-price-tag">₹{{ number_format($item->price, 0) }}</span>
                                    </div>

                                    @if ($item->description)
                                        <p class="small mb-2" style="color: #94a3b8; line-height: 1.45;">
                                            {{ $item->description }}
                                        </p>
                                    @endif

                                    <div class="mt-auto pt-2 d-flex justify-content-between align-items-center"
                                        style="border-top: 1px solid rgba(193,168,139,0.18);">
                                        @if ($item->is_available)
                                            <span class="small fw-semibold" style="color: #86efac;">● Available</span>
                                            @if ($activeTable)
                                                <button type="button"
                                                    class="btn btn-sm fw-bold add-to-cart-btn"
                                                    style="background: var(--brand-accent); color: #062240;"
                                                    data-id="{{ $item->id }}"
                                                    data-name="{{ $item->name }}"
                                                    data-price="{{ $item->price }}">
                                                    + Add
                                                </button>
                                            @endif
                                        @else
                                            <span class="small fw-semibold" style="color: #fca5a5;">● Sold Out</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-light opacity-75 mb-0">Menu items are being updated. Check back soon!</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- 3. RIGHT COLUMN: TABLE ORDER CART (WHEN QR SCANNED) OR RESERVATION FORM -->
            <div class="col-lg-5" id="booking-section">
                @if ($activeTable)
                    <div class="cafe-card position-sticky" style="top: 20px;">
                        <span class="hero-label d-block">DINE-IN ORDERING</span>
                        <h3 class="text-white fw-bold mb-1">Your Order — {{ $activeTable->label }}</h3>
                        <p class="small mb-3" style="color: #cbd5e1;">
                            Tap <strong>+ Add</strong> on any menu item to send your order straight to our bar &amp; kitchen.
                        </p>

                        <form method="POST" action="{{ route('cafes.orders.store', $cafe->slug) }}" id="tableOrderForm">
                            @csrf
                            <input type="hidden" name="floor_element_id" value="{{ $activeTable->id }}">

                            <div class="mb-3">
                                <label class="form-label text-light small">Your Name (Optional)</label>
                                <input type="text" name="customer_name" class="form-control"
                                    placeholder="e.g. Ankit">
                            </div>

                            <div id="cartItemsContainer" class="d-flex flex-column gap-2 mb-3">
                                <p class="small text-light opacity-75 mb-0" id="emptyCartMsg">
                                    Your order tray is empty. Select items from the menu!
                                </p>
                            </div>

                            <div class="d-flex justify-content-between align-items-center py-2 mb-3"
                                style="border-top: 1px solid rgba(193,168,139,0.3);">
                                <span class="text-light fw-semibold">Total</span>
                                <strong class="fs-5" style="color: var(--brand-accent);" id="cartTotalDisplay">₹0</strong>
                            </div>

                            <button type="submit" id="placeOrderBtn" class="hero-btn primary-btn w-100 py-3" disabled
                                style="background: var(--brand-accent); border-color: var(--brand-accent); color: #062240 !important;">
                                Place Table Order
                            </button>
                        </form>
                    </div>
                @else
                    <div class="cafe-card position-sticky" style="top: 20px;">
                        <span class="hero-label d-block">INSTANT CONFIRMATION</span>
                        <h3 class="text-white fw-bold mb-1">Reserve a Table</h3>
                        <p class="small mb-3" style="color: #cbd5e1;">
                            Pick your preferred table, date, and arrival time.
                        </p>

                        <form method="POST" action="{{ route('cafes.book', $cafe->slug) }}">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label small fw-semibold" style="color: var(--brand-accent);">
                                    Select Your Table
                                </label>
                                <div class="visual-table-grid">
                                    @forelse ($cafe->rooms as $room)
                                        @foreach ($room->tables as $table)
                                            @php
                                                $isOccupied = in_array($table->id, $occupiedTableIds ?? []);
                                            @endphp
                                            <label class="visual-table-option" style="{{ $isOccupied ? 'opacity: 0.55; cursor: not-allowed;' : '' }}">
                                                <input type="radio" name="floor_element_id" value="{{ $table->id }}"
                                                    @disabled($isOccupied)
                                                    @checked(old('floor_element_id') == $table->id) required>
                                                <div class="visual-table-box">
                                                    <strong class="d-block text-white">
                                                        {{ $table->label }}
                                                        @if ($isOccupied)
                                                            <span class="badge bg-warning text-dark ms-1" style="font-size: 10px;">OCCUPIED</span>
                                                        @endif
                                                    </strong>
                                                    <small style="color: var(--brand-accent);">
                                                        {{ $room->name }} • {{ $table->seats ?? 2 }} Seats
                                                    </small>
                                                </div>
                                            </label>
                                        @endforeach
                                    @empty
                                        <p class="small text-light opacity-75 mb-0">No tables configured yet.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label text-light small">Date</label>
                                    <input type="date" name="booking_date" class="form-control"
                                        min="{{ now()->toDateString() }}"
                                        value="{{ old('booking_date', now()->toDateString()) }}" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-light small">Time Slot</label>
                                    <input type="time" name="time_slot" class="form-control"
                                        value="{{ old('time_slot', '19:00') }}" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-light small">Number of Guests</label>
                                <input type="number" name="guest_count" class="form-control" min="1"
                                    max="20" value="{{ old('guest_count', 2) }}" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-light small">Your Full Name</label>
                                <input type="text" name="customer_name" class="form-control"
                                    placeholder="e.g. Ankit Lodhari" value="{{ old('customer_name') }}" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-light small">Mobile Number</label>
                                <input type="tel" name="customer_phone" class="form-control"
                                    placeholder="e.g. 9876543210" value="{{ old('customer_phone') }}" required>
                            </div>

                            <button type="submit" class="hero-btn primary-btn w-100 py-3"
                                style="background: var(--brand-accent); border-color: var(--brand-accent); color: #062240 !important;">
                                Confirm Table Reservation
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Sticky Bottom Table Service & Call Waiter Bar -->
    <div class="table-service-dock">
        <div class="container d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <span class="small text-uppercase fw-bold" style="color: var(--brand-accent); letter-spacing: 0.08em;">
                    {{ $activeTable ? '📍 ' . $activeTable->label . ' (' . $activeTable->room->name . ') • OCCUPIED' : 'SELECT YOUR TABLE TO CALL SERVICE' }}
                </span>
            </div>

            <form method="POST" action="{{ route('cafes.call-waiter', $cafe->slug) }}" class="d-flex align-items-center gap-2 flex-wrap">
                @csrf
                <select name="floor_element_id" class="form-select form-select-sm status-select" style="width: auto;" required>
                    <option value="">Choose Table...</option>
                    @foreach ($cafe->rooms as $room)
                        @foreach ($room->tables as $table)
                            <option value="{{ $table->id }}" @selected($activeTable?->id === $table->id)>
                                {{ $table->label }} ({{ $room->name }})
                            </option>
                        @endforeach
                    @endforeach
                </select>

                <button type="submit" name="request_type" value="waiter" class="hero-btn primary-btn py-2 px-3"
                        style="background: var(--brand-accent); border-color: var(--brand-accent); color: #062240 !important;">
                    🔔 Call Waiter
                </button>
                <button type="submit" name="request_type" value="water" class="hero-btn secondary-btn py-2 px-3">
                    💧 Water
                </button>
                <button type="submit" name="request_type" value="bill" class="hero-btn secondary-btn py-2 px-3">
                    🧾 Request Bill
                </button>
            </form>
        </div>
    </div>

    <script>
        // Category filter chips
        document.querySelectorAll('#menuCategoryFilters .category-chip').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#menuCategoryFilters .category-chip').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                const selected = btn.dataset.category;
                document.querySelectorAll('#menuItemsGrid .menu-card-col').forEach(card => {
                    card.style.display = (selected === 'all' || card.dataset.category === selected) ? '' : 'none';
                });
            });
        });

        // Auto-scroll straight to the Digital Menu when a Table QR is scanned
        @if (request()->has('table') && $activeTable)
            window.addEventListener('load', () => {
                document.getElementById('menu-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        @endif

        // Interactive Table Cart
        const cart = new Map();
        const container = document.getElementById('cartItemsContainer');
        const totalEl = document.getElementById('cartTotalDisplay');
        const placeBtn = document.getElementById('placeOrderBtn');

        function renderCart() {
            if (!container) return;
            if (cart.size === 0) {
                container.innerHTML = '<p class="small text-light opacity-75 mb-0">Your order tray is empty. Select items from the menu!</p>';
                totalEl.textContent = '₹0';
                placeBtn.disabled = true;
                return;
            }

            let total = 0;
            let idx = 0;
            container.innerHTML = '';

            cart.forEach((item, id) => {
                total += item.price * item.qty;
                const row = document.createElement('div');
                row.className = 'p-2 rounded-2 d-flex justify-content-between align-items-center';
                row.style.cssText = 'background: rgba(6, 34, 64, 0.7); border: 1px solid rgba(193,168,139,0.28);';
                row.innerHTML = `
                    <div>
                        <strong class="text-white small d-block">${item.name}</strong>
                        <small style="color: #c1a88b;">₹${item.price} × ${item.qty}</small>
                        <input type="hidden" name="items[${idx}][id]" value="${id}">
                        <input type="hidden" name="items[${idx}][qty]" value="${item.qty}">
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" onclick="updateQty('${id}', -1)">−</button>
                        <span class="text-white small fw-bold px-1">${item.qty}</span>
                        <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" onclick="updateQty('${id}', 1)">+</button>
                    </div>
                `;
                container.appendChild(row);
                idx++;
            });

            totalEl.textContent = '₹' + total.toFixed(0);
            placeBtn.disabled = false;
        }

        window.updateQty = function (id, delta) {
            const current = cart.get(id);
            if (!current) return;
            current.qty += delta;
            if (current.qty <= 0) cart.delete(id);
            renderCart();
        };

        document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                const existing = cart.get(id);
                if (existing) {
                    existing.qty += 1;
                } else {
                    cart.set(id, { name: btn.dataset.name, price: parseFloat(btn.dataset.price), qty: 1 });
                }
                renderCart();
            });
        });
    </script>
@endsection
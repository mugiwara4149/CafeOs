@extends('layouts.app')

@section('title', $cafe->name . ' - Menu')

@section('content')
    @php
        $primary = $cafe->primary_color ?? '#0f4881';
        $accent = $cafe->accent_color ?? '#c1a88b';
        $bg = $cafe->bg_color ?? '#09315a';
        $categories = $cafe->menuItems->pluck('category')->filter()->unique()->values();
        $activeTable = $scannedTable ?? null;
        $tabTotal = $tableOrders->sum('total_amount');
        $unavailableIds = array_unique(array_merge($occupiedTableIds ?? [], $bookedTableIds ?? []));
    @endphp

    <div class="storefront-wrapper"
        style="--brand-primary: {{ $primary }}; --brand-accent: {{ $accent }}; --brand-bg: {{ $bg }}; {{ $activeTable ? 'padding-bottom: 105px;' : 'padding-bottom: 40px;' }}">

        <!-- 1. COMPACT BRAND HEADER -->
        <div class="storefront-hero">
            <div class="storefront-cover" style="{{ $activeTable ? 'height: 130px;' : '' }}">
                @if ($cafe->banner_path)
                    <img src="{{ Storage::url($cafe->banner_path) }}" alt="{{ $cafe->name }} Banner">
                @else
                    <div class="storefront-cover-fallback"></div>
                @endif
                <div class="storefront-cover-overlay"></div>
            </div>

            <div class="storefront-identity">
                <div class="storefront-avatar">
                    @if ($cafe->logo_path)
                        <img src="{{ Storage::url($cafe->logo_path) }}" alt="{{ $cafe->name }}">
                    @else
                        <span>{{ strtoupper(substr($cafe->name, 0, 1)) }}</span>
                    @endif
                </div>

                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if ($activeTable)
                            <span class="storefront-open-pill"
                                style="background: rgba(251, 191, 36, 0.2); border-color: #fbbf24; color: #fde68a;">
                                📍 {{ strtoupper($activeTable->label) }} • {{ strtoupper($activeTable->room->name) }}
                            </span>
                        @else
                            <span class="storefront-open-pill">● OPEN ({{ $cafe->opening_time ?? '09:00' }} – {{ $cafe->closing_time ?? '22:00' }})</span>
                            @if ($cafe->city)
                                <span class="small text-uppercase fw-semibold"
                                    style="color: var(--brand-accent); letter-spacing: 1px;">
                                    📍 {{ $cafe->city }}
                                </span>
                            @endif
                        @endif
                    </div>
                    <h1 class="text-white fw-bold mt-1 mb-1">{{ $cafe->name }}</h1>
                    @unless ($activeTable)
                        <p class="mb-0 small" style="color: #cbd5e1; max-width: 680px;">
                            {{ $cafe->description ?? 'Craft beverages, fresh bakes, and instant table reservations.' }}
                        </p>
                    @endunless
                </div>

                @unless ($activeTable)
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="#menu-section" class="hero-btn secondary-btn">Explore Menu</a>
                        <a href="#booking-section" class="hero-btn primary-btn"
                            style="background: var(--brand-accent); border-color: var(--brand-accent); color: #062240 !important;">
                            Reserve Table
                        </a>
                    </div>
                @endunless
            </div>
        </div>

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
            <!-- 2. DIGITAL MENU WITH DISH PHOTOS -->
            <div class="col-lg-7" id="menu-section">
                <div class="cafe-card">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <span class="hero-label d-block">FRESHLY PREPARED</span>
                            <h3 class="text-white fw-bold mb-0">Menu</h3>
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
                                    @if ($item->image_path)
                                        <img src="{{ Storage::url($item->image_path) }}" alt="{{ $item->name }}"
                                            class="w-100 rounded-3 mb-2"
                                            style="height: 130px; object-fit: cover; border: 1px solid rgba(193,168,139,0.25);">
                                    @endif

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

            <!-- 3. RIGHT PANEL: LIVE ORDER TRACKER + CART (QR) OR INTERACTIVE FLOOR BOOKING (PUBLIC) -->
            <div class="col-lg-5" id="booking-section">
                @if ($activeTable)
                    <div class="position-sticky d-flex flex-column gap-4" style="top: 20px;">
                        <!-- Live Order Status & Running Tab -->
                        <div class="cafe-card" id="liveTabCard" style="{{ $tableOrders->isEmpty() ? 'display:none;' : '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <span class="hero-label d-block">LIVE KITCHEN TRACKER</span>
                                    <h4 class="text-white fw-bold mb-0">Active Orders &amp; Tab</h4>
                                </div>
                                <span class="badge fs-6" style="background: var(--brand-accent); color: #062240;" id="runningTabTotal">
                                    ₹{{ number_format($tabTotal, 0) }}
                                </span>
                            </div>

                            <div id="liveTableOrdersList" class="d-flex flex-column gap-2 mt-3">
                                @foreach ($tableOrders as $ord)
                                    <div class="p-2 rounded-3" style="background: rgba(6, 34, 64, 0.72); border: 1px solid rgba(193,168,139,0.3);">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <strong class="text-white small">Order #{{ $ord->id }}</strong>
                                            <span class="badge text-uppercase"
                                                style="background: {{ $ord->status === 'served' ? '#4ade80' : ($ord->status === 'preparing' ? '#fbbf24' : '#c1a88b') }}; color: #062240;">
                                                {{ $ord->status }}
                                            </span>
                                        </div>
                                        <ul class="small mb-0 ps-3" style="color: #cbd5e1;">
                                            @foreach ($ord->items as $line)
                                                <li>
                                                    {{ $line->quantity }}× {{ $line->menuItem?->name }}
                                                    @if ($line->notes)
                                                        <em style="color: var(--brand-accent);">({{ $line->notes }})</em>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>

                            @if ($cafe->upi_id)
                                <div class="mt-3 pt-3 text-center" style="border-top: 1px solid rgba(193,168,139,0.28);">
                                    <small class="d-block fw-bold text-uppercase mb-2" style="color: var(--brand-accent); letter-spacing: 0.08em;">
                                        Scan to Pay via UPI ({{ $cafe->upi_id }})
                                    </small>
                                    <div id="upiQrBox" class="bg-white p-2 rounded-3 d-inline-block"></div>
                                </div>
                            @endif
                        </div>

                        <!-- New Order Tray with Kitchen Notes -->
                        <div class="cafe-card">
                            <span class="hero-label d-block">{{ strtoupper($activeTable->label) }}</span>
                            <h3 class="text-white fw-bold mb-1">Add to Your Order</h3>
                            <p class="small mb-3" style="color: #cbd5e1;">
                                Tap <strong>+ Add</strong> on any dish and add optional kitchen notes (e.g. less sugar, extra hot).
                            </p>

                            <form method="POST" action="{{ route('cafes.orders.store', $cafe->slug) }}" id="tableOrderForm">
                                @csrf
                                <input type="hidden" name="floor_element_id" value="{{ $activeTable->id }}">

                                <div class="mb-3">
                                    <input type="text" name="customer_name" class="form-control"
                                        placeholder="Your Name (Optional)">
                                </div>

                                <div id="cartItemsContainer" class="d-flex flex-column gap-2 mb-3">
                                    <p class="small text-light opacity-75 mb-0">
                                        No items selected yet.
                                    </p>
                                </div>

                                <div class="d-flex justify-content-between align-items-center py-2 mb-3"
                                    style="border-top: 1px solid rgba(193,168,139,0.3);">
                                    <span class="text-light fw-semibold">New Order Total</span>
                                    <strong class="fs-5" style="color: var(--brand-accent);" id="cartTotalDisplay">₹0</strong>
                                </div>

                                <button type="submit" id="placeOrderBtn" class="hero-btn primary-btn w-100 py-3" disabled
                                    style="background: var(--brand-accent); border-color: var(--brand-accent); color: #062240 !important;">
                                    Send Order to Kitchen
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <!-- PUBLIC BROWSER: INTERACTIVE VISUAL FLOOR MAP & RESERVATION -->
                    <div class="cafe-card position-sticky" style="top: 20px;">
                        <span class="hero-label d-block">INSTANT CONFIRMATION</span>
                        <h3 class="text-white fw-bold mb-1">Reserve a Table</h3>
                        <p class="small mb-3" style="color: #cbd5e1;">
                            Pick a date &amp; slot, then tap an available table on the floor map.
                        </p>

                        <!-- Date & Slot Filter Form (GET) -->
                        <form method="GET" action="{{ route('cafes.show', $cafe->slug) }}#booking-section" class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label text-light small">Date</label>
                                <input type="date" name="date" class="form-control form-control-sm"
                                    min="{{ now()->toDateString() }}"
                                    value="{{ $selectedDate }}"
                                    onchange="this.form.submit()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-light small">Time Slot</label>
                                <select name="slot" class="form-select form-select-sm status-select" onchange="this.form.submit()">
                                    @foreach ($timeSlots as $slot)
                                        <option value="{{ $slot }}" @selected($selectedSlot === $slot)>
                                            {{ date('g:i A', strtotime($slot)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </form>

                        <!-- Interactive Visual Floor Map -->
                        @if ($cafe->rooms->isNotEmpty())
                            <div class="mb-3">
                                <div class="d-flex gap-1 flex-wrap mb-2" id="publicRoomTabs">
                                    @foreach ($cafe->rooms as $idx => $room)
                                        <button type="button"
                                            class="category-chip {{ $idx === 0 ? 'active' : '' }}"
                                            data-room-target="room-map-{{ $room->id }}">
                                            {{ $room->name }}
                                        </button>
                                    @endforeach
                                </div>

                                @foreach ($cafe->rooms as $idx => $room)
                                    <div class="public-room-map overflow-auto rounded-3"
                                        id="room-map-{{ $room->id }}"
                                        style="{{ $idx === 0 ? '' : 'display:none;' }} border: 1px solid rgba(193,168,139,0.4);">
                                        <div class="floor-canvas" style="width: 720px; height: 340px;">
                                            @foreach ($room->elements as $el)
                                                @php
                                                    $isTable = $el->element_type === 'table';
                                                    $isBusy = $isTable && in_array($el->id, $unavailableIds);
                                                    $scaleX = 0.8;
                                                    $scaleY = 0.63;
                                                @endphp
                                                <div class="floor-item floor-{{ $el->element_type }} shape-{{ $el->shape }} {{ $isTable && ! $isBusy ? 'public-selectable-table' : '' }}"
                                                    @if ($isTable && ! $isBusy)
                                                        data-table-id="{{ $el->id }}"
                                                        data-table-label="{{ $el->label }} ({{ $room->name }} • {{ $el->seats }} Seats)"
                                                    @endif
                                                    style="left: {{ round($el->x * $scaleX) }}px;
                                                           top: {{ round($el->y * $scaleY) }}px;
                                                           width: {{ max(36, round($el->width * $scaleX)) }}px;
                                                           height: {{ max(24, round($el->height * $scaleY)) }}px;
                                                           transform: rotate({{ $el->rotation }}deg);
                                                           font-size: 11px;
                                                           {{ $isBusy ? 'background: #704b39; border-color: #f87171; opacity: 0.7; cursor: not-allowed;' : ($isTable ? 'cursor: pointer;' : 'cursor: default;') }}">
                                                    @if ($isTable)
                                                        <strong>{{ $el->label }}</strong>
                                                        <small style="font-size: 9px;">{{ $isBusy ? 'Booked' : $el->seats . 'p' }}</small>
                                                    @else
                                                        <span style="font-size: 10px;">{{ $el->label }}</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                                <small class="d-block mt-1" style="color: var(--brand-accent);" id="selectedTableBanner">
                                    Tap an available table above to select it.
                                </small>
                            </div>
                        @endif

                        <!-- Reservation Submission Form (POST) -->
                        <form method="POST" action="{{ route('cafes.book', $cafe->slug) }}">
                            @csrf
                            <input type="hidden" name="booking_date" value="{{ $selectedDate }}">
                            <input type="hidden" name="time_slot" value="{{ $selectedSlot }}">
                            <input type="hidden" name="floor_element_id" id="selectedTableInput" value="{{ old('floor_element_id') }}" required>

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

    <!-- LOCKED STICKY BOTTOM BAR: ONLY VISIBLE FOR SEATED QR CUSTOMERS -->
    @if ($activeTable)
        <div class="table-service-dock">
            <div class="container d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="small text-uppercase fw-bold" style="color: var(--brand-accent); letter-spacing: 0.08em;">
                    📍 {{ $activeTable->label }} ({{ $activeTable->room->name }})
                </span>

                <form method="POST" action="{{ route('cafes.call-waiter', $cafe->slug) }}" class="d-flex align-items-center gap-2 flex-wrap">
                    @csrf
                    <input type="hidden" name="floor_element_id" value="{{ $activeTable->id }}">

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
    @endif

    @if ($activeTable && $cafe->upi_id)
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @endif

    <script>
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

        @if ($activeTable)
            // 1. Cart with Per-Item Kitchen Notes
            const cart = new Map();
            const container = document.getElementById('cartItemsContainer');
            const totalEl = document.getElementById('cartTotalDisplay');
            const placeBtn = document.getElementById('placeOrderBtn');

            function renderCart() {
                if (!container) return;
                if (cart.size === 0) {
                    container.innerHTML = '<p class="small text-light opacity-75 mb-0">No items selected yet.</p>';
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
                    row.className = 'p-2 rounded-2';
                    row.style.cssText = 'background: rgba(6, 34, 64, 0.7); border: 1px solid rgba(193,168,139,0.28);';
                    row.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-1">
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
                        </div>
                        <input type="text" name="items[${idx}][notes]" value="${item.notes || ''}"
                            oninput="updateNote('${id}', this.value)"
                            class="form-control form-control-sm mt-1"
                            placeholder="Kitchen note (e.g. less sugar, extra hot)...">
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

            window.updateNote = function (id, val) {
                const current = cart.get(id);
                if (current) current.notes = val;
            };

            document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const id = btn.dataset.id;
                    const existing = cart.get(id);
                    if (existing) {
                        existing.qty += 1;
                    } else {
                        cart.set(id, { name: btn.dataset.name, price: parseFloat(btn.dataset.price), qty: 1, notes: '' });
                    }
                    renderCart();
                });
            });

            // 2. Render Dynamic UPI QR Code
            function renderUpiQr(amount) {
                const box = document.getElementById('upiQrBox');
                if (!box || typeof QRCode === 'undefined') return;
                box.innerHTML = '';
                const upiUri = `upi://pay?pa={{ urlencode($cafe->upi_id ?? '') }}&pn={{ urlencode($cafe->name) }}&am=${Number(amount).toFixed(2)}&cu=INR`;
                new QRCode(box, { text: upiUri, width: 140, height: 140, colorDark: '#062240', colorLight: '#ffffff' });
            }
            renderUpiQr({{ $tabTotal }});

            // 3. Auto-Poll Live Order Status Every 8 Seconds
            setInterval(async () => {
                try {
                    const res = await fetch('{{ route('cafes.table-status', ['cafe' => $cafe->slug, 'table' => $activeTable->id]) }}');
                    if (!res.ok) return;
                    const data = await res.json();

                    const tabCard = document.getElementById('liveTabCard');
                    const listEl = document.getElementById('liveTableOrdersList');
                    const totalTag = document.getElementById('runningTabTotal');

                    if (!data.orders || data.orders.length === 0) {
                        tabCard.style.display = 'none';
                        return;
                    }

                    tabCard.style.display = '';
                    totalTag.textContent = '₹' + Number(data.tab_total).toFixed(0);
                    renderUpiQr(data.tab_total);

                    listEl.innerHTML = data.orders.map(ord => {
                        const badgeBg = ord.status === 'served' ? '#4ade80' : (ord.status === 'preparing' ? '#fbbf24' : '#c1a88b');
                        const itemsHtml = ord.items.map(i =>
                            `<li>${i.qty}× ${i.name}${i.notes ? ` <em style="color: var(--brand-accent);">(${i.notes})</em>` : ''}</li>`
                        ).join('');
                        return `
                            <div class="p-2 rounded-3" style="background: rgba(6, 34, 64, 0.72); border: 1px solid rgba(193,168,139,0.3);">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-white small">Order #${ord.id}</strong>
                                    <span class="badge text-uppercase" style="background: ${badgeBg}; color: #062240;">${ord.status}</span>
                                </div>
                                <ul class="small mb-0 ps-3" style="color: #cbd5e1;">${itemsHtml}</ul>
                            </div>`;
                    }).join('');
                } catch (e) {}
            }, 8000);
        @else
            // Public Floor Map Room Tabs & Table Click Selection
            document.querySelectorAll('#publicRoomTabs .category-chip').forEach(tab => {
                tab.addEventListener('click', () => {
                    document.querySelectorAll('#publicRoomTabs .category-chip').forEach(t => t.classList.remove('active'));
                    tab.classList.add('active');
                    document.querySelectorAll('.public-room-map').forEach(m => m.style.display = 'none');
                    const target = document.getElementById(tab.dataset.roomTarget);
                    if (target) target.style.display = '';
                });
            });

            const tableInput = document.getElementById('selectedTableInput');
            const banner = document.getElementById('selectedTableBanner');
            document.querySelectorAll('.public-selectable-table').forEach(el => {
                el.addEventListener('click', () => {
                    document.querySelectorAll('.public-selectable-table').forEach(t => t.classList.remove('selected'));
                    el.classList.add('selected');
                    tableInput.value = el.dataset.tableId;
                    banner.textContent = '✓ Selected: ' + el.dataset.tableLabel;
                });
            });
        @endif
    </script>
@endsection
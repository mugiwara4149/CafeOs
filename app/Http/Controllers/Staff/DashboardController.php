<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\FloorElement;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\StaffMember;
use App\Models\StaffShift;
use App\Models\TableCall;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $staff = Auth::guard('staff')->user();
        $cafe = $staff->cafe->load('rooms.tables');

        $bookings = $cafe->bookings()
            ->with('table.room')
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->orderBy('booking_date')
            ->orderBy('time_slot')
            ->get();

        $occupiedByTable = Booking::where('cafe_id', $cafe->id)
            ->whereDate('booking_date', now()->toDateString())
            ->where('status', 'seated')
            ->latest()
            ->get()
            ->keyBy('floor_element_id');

        $menuItems = $cafe->menuItems()->get();

        $orders = Order::with(['table.room', 'items.menuItem'])
            ->where('cafe_id', $cafe->id)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->latest()
            ->get();

        $teamMembers = $staff->isManager()
            ? $cafe->staffMembers()->get()
            : collect();

        $todayShifts = $staff->isManager()
            ? StaffShift::with('staff')
                ->where('cafe_id', $cafe->id)
                ->whereDate('clock_in_at', now()->toDateString())
                ->latest('clock_in_at')
                ->get()
            : collect();

        return view('staff.dashboard', compact(
            'staff',
            'cafe',
            'bookings',
            'occupiedByTable',
            'menuItems',
            'orders',
            'teamMembers',
            'todayShifts'
        ));
    }

    public function occupyTable(Request $request, FloorElement $table): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($table->element_type === 'table' && $table->room?->cafe_id === $staff->cafe_id, 403);

        $validated = $request->validate([
            'guest_label' => ['nullable', 'string', 'max:80'],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $label = trim($validated['guest_label'] ?? '') ?: "Walk-in ({$table->label})";

        $existing = Booking::where('cafe_id', $staff->cafe_id)
            ->where('floor_element_id', $table->id)
            ->whereDate('booking_date', now()->toDateString())
            ->where('status', 'seated')
            ->latest()
            ->first();

        if ($existing) {
            $existing->update([
                'customer_name' => $label,
                'guest_count'   => $validated['guest_count'] ?? $existing->guest_count,
            ]);
        } else {
            Booking::create([
                'cafe_id'          => $staff->cafe_id,
                'floor_element_id' => $table->id,
                'customer_name'    => $label,
                'customer_phone'   => 'Staff Assigned',
                'booking_date'     => now()->toDateString(),
                'time_slot'        => now()->format('H:i'),
                'guest_count'      => $validated['guest_count'] ?? ($table->seats ?: 2),
                'status'           => 'seated',
            ]);
        }

        return redirect()
            ->route('staff.dashboard')
            ->with('success', "{$table->label} marked Occupied ({$label}).");
    }

    public function freeTable(FloorElement $table): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($table->element_type === 'table' && $table->room?->cafe_id === $staff->cafe_id, 403);

        Booking::where('cafe_id', $staff->cafe_id)
            ->where('floor_element_id', $table->id)
            ->whereDate('booking_date', now()->toDateString())
            ->where('status', 'seated')
            ->update(['status' => 'completed']);

        return redirect()
            ->route('staff.dashboard')
            ->with('success', "{$table->label} is now Available.");
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();

        $validated = $request->validate([
            'floor_element_id' => ['nullable', 'integer'],
            'customer_label'   => ['nullable', 'string', 'max:120'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.id'       => ['required', 'exists:menu_items,id'],
            'items.*.qty'      => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $table = null;
        if (! empty($validated['floor_element_id'])) {
            $table = FloorElement::where('id', $validated['floor_element_id'])
                ->where('element_type', 'table')
                ->whereHas('room', fn ($q) => $q->where('cafe_id', $staff->cafe_id))
                ->firstOrFail();
        }

        $label = trim($validated['customer_label'] ?? '')
            ?: ($table ? "{$table->label} Guest" : 'Counter / Takeaway');

        DB::transaction(function () use ($staff, $table, $label, $validated) {
            $order = Order::create([
                'cafe_id'             => $staff->cafe_id,
                'floor_element_id'    => $table?->id,
                'customer_name'       => $label,
                'status'              => 'preparing',
                'total_amount'        => 0,
                'handled_by_staff_id' => $staff->id,
            ]);

            $total = 0;

            foreach ($validated['items'] as $entry) {
                $menuItem = MenuItem::where('cafe_id', $staff->cafe_id)
                    ->where('is_available', true)
                    ->findOrFail($entry['id']);

                $total += $menuItem->price * $entry['qty'];

                $order->items()->create([
                    'menu_item_id' => $menuItem->id,
                    'quantity'     => $entry['qty'],
                    'unit_price'   => $menuItem->price,
                ]);
            }

            $order->update(['total_amount' => $total]);

            if ($table) {
                $alreadySeated = Booking::where('cafe_id', $staff->cafe_id)
                    ->where('floor_element_id', $table->id)
                    ->whereDate('booking_date', now()->toDateString())
                    ->where('status', 'seated')
                    ->exists();

                if (! $alreadySeated) {
                    Booking::create([
                        'cafe_id'          => $staff->cafe_id,
                        'floor_element_id' => $table->id,
                        'customer_name'    => $label,
                        'customer_phone'   => 'Staff Order',
                        'booking_date'     => now()->toDateString(),
                        'time_slot'        => now()->format('H:i'),
                        'guest_count'      => $table->seats ?: 2,
                        'status'           => 'seated',
                    ]);
                }
            }
        });

        return redirect()
            ->route('staff.dashboard')
            ->with('success', "Order placed for {$label}!");
    }

    public function updateBookingStatus(Request $request, Booking $booking): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($booking->cafe_id === $staff->cafe_id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,seated,completed,cancelled'],
        ]);

        $booking->update($validated);

        return back()->with('success', "Updated {$booking->customer_name}'s table to {$validated['status']}.");
    }

    public function toggleMenuItem(MenuItem $menuItem): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($menuItem->cafe_id === $staff->cafe_id, 403);

        $menuItem->update([
            'is_available' => ! $menuItem->is_available,
        ]);

        return back()->with('success', "Updated stock status for {$menuItem->name}.");
    }

    public function toggleStaffActive(StaffMember $staffMember): RedirectResponse
    {
        $manager = Auth::guard('staff')->user();
        abort_unless($manager->hasPermission('manage_team') && $staffMember->cafe_id === $manager->cafe_id, 403);

        if ($staffMember->isManager()) {
            return back()->with('error', 'Only the Cafe Owner can change a Manager account.');
        }

        $staffMember->update([
            'is_active' => ! $staffMember->is_active,
        ]);

        return back()->with('success', "Updated duty status for {$staffMember->name}.");
    }

    public function liveFeed(): JsonResponse
    {
        $staff = Auth::guard('staff')->user();
        $cafeId = $staff->cafe_id;

        $calls = $staff->hasPermission('resolve_calls')
            ? TableCall::with('table.room')
                ->where('cafe_id', $cafeId)
                ->where('status', 'pending')
                ->latest()
                ->get()
                ->map(fn (TableCall $call) => [
                    'id'           => $call->id,
                    'table_label'  => $call->table?->label ?? 'Table',
                    'room_name'    => $call->table?->room?->name ?? 'Floor',
                    'request_type' => $call->request_type,
                    'created_ago'  => $call->created_at->diffForHumans(),
                    'resolve_url'  => route('staff.calls.resolve', $call->id),
                ])
            : collect();

        $orders = ($staff->hasPermission('prepare_orders') || $staff->hasPermission('settle_bills'))
            ? Order::with(['table.room', 'items.menuItem'])
                ->where('cafe_id', $cafeId)
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->latest()
                ->get()
                ->map(fn (Order $order) => [
                    'id'           => $order->id,
                    'table_label'  => $order->table?->label ?? 'Counter',
                    'customer'     => $order->customer_name,
                    'status'       => $order->status,
                    'total_amount' => number_format((float) $order->total_amount, 2),
                    'created_ago'  => $order->created_at->diffForHumans(),
                    'status_url'   => route('staff.orders.status', $order),
                    'receipt_url'  => route('staff.orders.receipt', $order),
                    'items'        => $order->items->map(fn ($line) => [
                        'qty'   => $line->quantity,
                        'name'  => $line->menuItem?->name ?? 'Item',
                        'total' => number_format((float) ($line->unit_price * $line->quantity), 0),
                        'notes' => $line->notes,
                    ])->values(),
                ])
            : collect();

        $occupiedTables = Booking::where('cafe_id', $cafeId)
            ->whereDate('booking_date', now()->toDateString())
            ->where('status', 'seated')
            ->latest()
            ->get()
            ->keyBy('floor_element_id')
            ->map(fn (Booking $b) => [
                'table_id'      => $b->floor_element_id,
                'customer_name' => $b->customer_name,
            ]);

        $menuStock = MenuItem::where('cafe_id', $cafeId)
            ->get(['id', 'is_available'])
            ->mapWithKeys(fn (MenuItem $m) => [$m->id => (bool) $m->is_available]);

        $upcomingCount = Booking::where('cafe_id', $cafeId)
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->where('status', 'confirmed')
            ->count();

        $seatedCount = Booking::where('cafe_id', $cafeId)
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->where('status', 'seated')
            ->count();

        return response()->json([
            'calls'           => $calls,
            'orders'          => $orders,
            'occupied_tables' => $occupiedTables,
            'menu_stock'      => $menuStock,
            'kpis'            => [
                'upcoming' => $upcomingCount,
                'seated'   => $seatedCount,
                'in_stock' => $menuStock->filter()->count(),
                'total_menu' => $menuStock->count(),
            ],
        ]);
    }

    public function receipt(Order $order): View
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($order->cafe_id === $staff->cafe_id, 403);

        $order->load(['cafe', 'table.room', 'items.menuItem']);

        return view('staff.receipt', compact('order', 'staff'));
    }

    public function tableBill(FloorElement $table): View
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($table->room?->cafe_id === $staff->cafe_id, 403);

        $orders = Order::with(['cafe', 'table.room', 'items.menuItem'])
            ->where('cafe_id', $staff->cafe_id)
            ->where('floor_element_id', $table->id)
            ->whereDate('created_at', now()->toDateString())
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->orderBy('id')
            ->get();

        $cafe = $staff->cafe;
        $billTotal = $orders->sum('total_amount');

        return view('staff.table-bill', compact('cafe', 'table', 'orders', 'billTotal', 'staff'));
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Cafe;
use App\Models\FloorElement;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicCafeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $cafes = Cafe::where('is_active', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('city', 'like', "%{$search}%")
                      ->orWhere('state', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        return view('welcome', compact('cafes', 'search'));
    }

    public function show(Request $request, Cafe $cafe): View
    {
        abort_unless($cafe->is_active, 404);

        $cafe->load(['rooms.elements', 'menuItems']);

        $scannedTable = null;
        $requestedTableId = $request->query('table') ?? session("active_table_{$cafe->id}");

        if ($requestedTableId) {
            $scannedTable = FloorElement::with('room')
                ->where('id', (int) $requestedTableId)
                ->where('element_type', 'table')
                ->whereHas('room', fn ($q) => $q->where('cafe_id', $cafe->id))
                ->first();

            if ($scannedTable) {
                session(["active_table_{$cafe->id}" => $scannedTable->id]);

                $alreadyOccupied = Booking::where('cafe_id', $cafe->id)
                    ->where('floor_element_id', $scannedTable->id)
                    ->whereDate('booking_date', now()->toDateString())
                    ->where('status', 'seated')
                    ->exists();

                if (! $alreadyOccupied) {
                    Booking::create([
                        'cafe_id'          => $cafe->id,
                        'floor_element_id' => $scannedTable->id,
                        'customer_name'    => "Walk-in ({$scannedTable->label})",
                        'customer_phone'   => 'QR Table Scan',
                        'booking_date'     => now()->toDateString(),
                        'time_slot'        => now()->format('H:i'),
                        'guest_count'      => $scannedTable->seats ?: 2,
                        'status'           => 'seated',
                    ]);
                }
            }
        }

        $tableOrders = $scannedTable
            ? Order::with('items.menuItem')
                ->where('cafe_id', $cafe->id)
                ->where('floor_element_id', $scannedTable->id)
                ->whereDate('created_at', now()->toDateString())
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->latest()
                ->get()
            : collect();

        $allSlots = $cafe->generateTimeSlots();
        $selectedDate = $request->query('date', now()->toDateString());

        $timeSlots = $selectedDate === now()->toDateString()
            ? array_values(array_filter($allSlots, fn ($s) => $s > now()->format('H:i')))
            : $allSlots;

        if (empty($timeSlots)) {
            $timeSlots = $allSlots;
        }

        $selectedSlot = in_array($request->query('slot'), $timeSlots, true)
            ? $request->query('slot')
            : $timeSlots[0];

        $occupiedTableIds = Booking::where('cafe_id', $cafe->id)
            ->whereDate('booking_date', now()->toDateString())
            ->where('status', 'seated')
            ->pluck('floor_element_id')
            ->unique()
            ->all();

        $bookedTableIds = Booking::where('cafe_id', $cafe->id)
            ->whereDate('booking_date', $selectedDate)
            ->where('time_slot', $selectedSlot)
            ->whereIn('status', ['confirmed', 'seated'])
            ->pluck('floor_element_id')
            ->unique()
            ->all();

        return view('cafes.show', compact(
            'cafe',
            'scannedTable',
            'tableOrders',
            'timeSlots',
            'selectedDate',
            'selectedSlot',
            'occupiedTableIds',
            'bookedTableIds'
        ));
    }

    // In app/Http/Controllers/PublicCafeController.php -> tableStatus()
    public function tableStatus(Request $request, Cafe $cafe): JsonResponse
    {
        $tableId = (int) $request->query('table');

        $validTable = FloorElement::where('id', $tableId)
            ->where('element_type', 'table')
            ->whereHas('room', fn ($q) => $q->where('cafe_id', $cafe->id))
            ->exists();

        if (! $validTable) {
            return response()->json([
                'orders'    => [],
                'tab_total' => 0,
            ]);
        }

        $orders = Order::with('items.menuItem')
            ->where('cafe_id', $cafe->id)
            ->where('floor_element_id', $tableId)
            ->whereDate('created_at', now()->toDateString())
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->latest()
            ->get()
            ->map(fn (Order $order) => [
                'id'           => $order->id,
                'status'       => $order->status,
                'total_amount' => (float) $order->total_amount,
                'created_ago'  => $order->created_at->diffForHumans(),
                'items'        => $order->items->map(fn ($line) => [
                    'name'  => $line->menuItem?->name ?? 'Item',
                    'qty'   => $line->quantity,
                    'notes' => $line->notes,
                ])->values(),
            ]);

        return response()->json([
            'orders'    => $orders,
            'tab_total' => $orders->sum('total_amount'),
        ]);
    }
}
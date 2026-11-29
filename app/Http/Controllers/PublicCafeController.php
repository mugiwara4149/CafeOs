<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Cafe;
use App\Models\FloorElement;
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

                // Automatically mark this table as Occupied (seated) if not already active today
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

        $timeSlots = ['09:00', '11:00', '13:00', '15:00', '17:00', '19:00', '21:00'];
        $selectedDate = $request->query('date', now()->toDateString());
        $selectedSlot = $request->query('slot', '19:00');

        // Tables currently occupied (seated today) or booked for the selected slot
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
            'timeSlots',
            'selectedDate',
            'selectedSlot',
            'occupiedTableIds',
            'bookedTableIds'
        ));
    }
}
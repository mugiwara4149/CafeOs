<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Cafe;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\StaffShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TableOrderController extends Controller
{
    public function store(Request $request, Cafe $cafe): RedirectResponse
    {
        $validated = $request->validate([
            'floor_element_id' => ['required', 'exists:floor_elements,id'],
            'customer_name'    => ['nullable', 'string', 'max:120'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.id'       => ['required', 'exists:menu_items,id'],
            'items.*.qty'      => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.notes'    => ['nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($cafe, $validated) {
            $order = Order::create([
                'cafe_id'          => $cafe->id,
                'floor_element_id' => $validated['floor_element_id'],
                'customer_name'    => $validated['customer_name'] ?: 'Table Guest',
                'status'           => 'pending',
                'total_amount'     => 0,
            ]);

            $total = 0;

            foreach ($validated['items'] as $entry) {
                $menuItem = MenuItem::where('cafe_id', $cafe->id)
                    ->where('is_available', true)
                    ->findOrFail($entry['id']);

                $total += $menuItem->price * $entry['qty'];

                $order->items()->create([
                    'menu_item_id' => $menuItem->id,
                    'quantity'     => $entry['qty'],
                    'unit_price'   => $menuItem->price,
                    'notes'        => trim($entry['notes'] ?? '') ?: null,
                ]);
            }

            $order->update(['total_amount' => $total]);
        });

        return redirect()
            ->route('cafes.show', ['cafe' => $cafe->slug, 'table' => $validated['floor_element_id']])
            ->with('success', 'Order sent to the kitchen! Track its live status on the right.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($order->cafe_id === $staff->cafe_id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,preparing,served,paid,cancelled'],
        ]);

        if (in_array($validated['status'], ['paid', 'cancelled'], true) && ! $staff->hasPermission('settle_bills')) {
            return back()->with('error', 'Only a Manager or Cashier can mark orders as Paid or Cancelled.');
        }

        if (in_array($validated['status'], ['pending', 'preparing', 'served'], true) && ! $staff->hasPermission('prepare_orders')) {
            return back()->with('error', 'Only kitchen/bar staff or a Manager can update preparation status.');
        }

        $order->update([
            'status'              => $validated['status'],
            'handled_by_staff_id' => $staff->id,
        ]);

        if ($validated['status'] === 'served') {
            StaffShift::where('staff_id', $staff->id)
                ->whereNull('clock_out_at')
                ->increment('orders_served');
        }
        if ($validated['status'] === 'paid' && $order->floor_element_id) {
            $remainingUnpaid = Order::where('cafe_id', $staff->cafe_id)
                ->where('floor_element_id', $order->floor_element_id)
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->exists();

            if (! $remainingUnpaid) {
                Booking::where('cafe_id', $staff->cafe_id)
                    ->where('floor_element_id', $order->floor_element_id)
                    ->whereDate('booking_date', now()->toDateString())
                    ->where('status', 'seated')
                    ->update(['status' => 'completed']);
            }
        }

        // Linked Checkout: if Paid and no unpaid orders remain on this table, free the table automatically
        if ($validated['status'] === 'paid' && $order->floor_element_id) {
            $remainingUnpaid = Order::where('cafe_id', $staff->cafe_id)
                ->where('floor_element_id', $order->floor_element_id)
                ->whereDate('created_at', now()->toDateString())
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->exists();

            if (! $remainingUnpaid) {
                Booking::where('cafe_id', $staff->cafe_id)
                    ->where('floor_element_id', $order->floor_element_id)
                    ->whereDate('booking_date', now()->toDateString())
                    ->where('status', 'seated')
                    ->update(['status' => 'completed']);
            }
        }

        return back()->with('success', "Order #{$order->id} marked as {$validated['status']}.");
    }

    // In app/Http/Controllers/TableOrderController.php
    public function payTableBill(\App\Models\FloorElement $table): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($table->element_type === 'table' && $table->room?->cafe_id === $staff->cafe_id, 403);
        abort_unless($staff->hasPermission('settle_bills'), 403);

        $updatedCount = 0;

        DB::transaction(function () use ($staff, $table, &$updatedCount) {
            $unpaidOrders = Order::where('cafe_id', $staff->cafe_id)
                ->where('floor_element_id', $table->id)
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->get();

            $updatedCount = $unpaidOrders->count();

            foreach ($unpaidOrders as $order) {
                $order->update([
                    'status'              => 'paid',
                    'handled_by_staff_id' => $staff->id,
                ]);
            }

            Booking::where('cafe_id', $staff->cafe_id)
                ->where('floor_element_id', $table->id)
                ->whereDate('booking_date', now()->toDateString())
                ->where('status', 'seated')
                ->update(['status' => 'completed']);
        });

        return back()->with('success', "Settled {$updatedCount} order(s) for {$table->label} and freed the table.");
    }
}
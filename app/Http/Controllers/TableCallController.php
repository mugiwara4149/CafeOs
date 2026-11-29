<?php

namespace App\Http\Controllers;

use App\Models\Cafe;
use App\Models\FloorElement;
use App\Models\StaffShift;
use App\Models\TableCall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TableCallController extends Controller
{
    public function store(Request $request, Cafe $cafe): RedirectResponse
    {
        $validated = $request->validate([
            'floor_element_id' => ['required', 'integer'],
            'request_type'     => ['required', 'in:waiter,water,bill'],
            'note'             => ['nullable', 'string', 'max:160'],
        ]);

        $table = FloorElement::where('id', $validated['floor_element_id'])
            ->where('element_type', 'table')
            ->whereHas('room', fn ($q) => $q->where('cafe_id', $cafe->id))
            ->firstOrFail();

        TableCall::create([
            'cafe_id'          => $cafe->id,
            'floor_element_id' => $table->id,
            'request_type'     => $validated['request_type'],
            'note'             => $validated['note'] ?? null,
            'status'           => 'pending',
        ]);

        $labels = [
            'waiter' => "Waiter notified for {$table->label}!",
            'water'  => "Water request sent for {$table->label}!",
            'bill'   => "Bill request sent for {$table->label}!",
        ];

        return redirect()
            ->route('cafes.show', ['cafe' => $cafe->slug, 'table' => $table->id])
            ->with('success', $labels[$validated['request_type']]);
    }

    public function resolve(TableCall $tableCall): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($tableCall->cafe_id === $staff->cafe_id, 403);

        $tableCall->update([
            'status'               => 'resolved',
            'resolved_by_staff_id' => $staff->id,
            'resolved_at'          => now(),
        ]);

        StaffShift::where('staff_id', $staff->id)
            ->whereNull('clock_out_at')
            ->increment('calls_resolved');

        return back()->with('success', 'Table call marked as resolved.');
    }
}
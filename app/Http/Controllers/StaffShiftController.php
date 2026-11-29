<?php

namespace App\Http\Controllers;

use App\Models\StaffShift;
use App\Models\TableCall;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class StaffShiftController extends Controller
{
    public function clockIn(): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();

        $activeShift = StaffShift::where('staff_id', $staff->id)
            ->whereNull('clock_out_at')
            ->first();

        if (! $activeShift) {
            StaffShift::create([
                'cafe_id'     => $staff->cafe_id,
                'staff_id'    => $staff->id,
                'clock_in_at' => now(),
            ]);
        }

        return back()->with('success', 'Shift started! You are now clocked in.');
    }

    public function clockOut(): RedirectResponse
    {
        $staff = Auth::guard('staff')->user();

        $activeShift = StaffShift::where('staff_id', $staff->id)
            ->whereNull('clock_out_at')
            ->latest('clock_in_at')
            ->first();

        if ($activeShift) {
            $activeShift->update([
                'clock_out_at' => now(),
            ]);
        }

        return back()->with('success', 'Shift ended and logged to your staff record.');
    }

    public function liveCalls(): JsonResponse
    {
        $staff = Auth::guard('staff')->user();

        $calls = TableCall::with('table.room')
            ->where('cafe_id', $staff->cafe_id)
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
            ]);

        return response()->json([
            'count' => $calls->count(),
            'calls' => $calls,
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Cafe;
use App\Models\StaffMember;
use App\Models\StaffShift;
use App\Models\TableCall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OwnerStaffRecordController extends Controller
{
    public function index(Request $request): View
    {
        $cafes = Cafe::where('owner_id', Auth::id())->orderBy('name')->get();
        abort_if($cafes->isEmpty(), 404);

        $selectedId = (int) $request->query('cafe', $cafes->first()->id);
        $cafe = $cafes->firstWhere('id', $selectedId) ?? $cafes->first();

        $staffMembers = StaffMember::where('cafe_id', $cafe->id)->get();

        $shifts = StaffShift::with('staff')
            ->where('cafe_id', $cafe->id)
            ->latest('clock_in_at')
            ->paginate(20);

        $recentCalls = TableCall::with(['table.room', 'resolvedBy'])
            ->where('cafe_id', $cafe->id)
            ->latest()
            ->take(15)
            ->get();

        return view('owner.staff-records', compact('cafe', 'cafes', 'staffMembers', 'shifts', 'recentCalls'));
    }
}
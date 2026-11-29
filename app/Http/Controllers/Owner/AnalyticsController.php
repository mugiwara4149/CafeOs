<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Cafe;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StaffShift;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Cafe $cafe): View
    {
        abort_unless($cafe->owner_id === auth()->id(), 403);

        $todayRevenue = Order::where('cafe_id', $cafe->id)
            ->where('status', 'paid')
            ->whereDate('created_at', now()->toDateString())
            ->sum('total_amount');

        $monthRevenue = Order::where('cafe_id', $cafe->id)
            ->where('status', 'paid')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_amount');

        $paidCount = Order::where('cafe_id', $cafe->id)
            ->where('status', 'paid')
            ->count();

        $avgOrderValue = $paidCount > 0
            ? Order::where('cafe_id', $cafe->id)->where('status', 'paid')->avg('total_amount')
            : 0;

        $topItems = OrderItem::select(
                'menu_item_id',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(quantity * unit_price) as total_sales')
            )
            ->whereHas('order', fn ($q) => $q->where('cafe_id', $cafe->id)->where('status', 'paid'))
            ->with('menuItem')
            ->groupBy('menu_item_id')
            ->orderByDesc('total_qty')
            ->take(6)
            ->get();

        $staffLeaderboard = StaffShift::select(
                'staff_id',
                DB::raw('COUNT(*) as shift_count'),
                DB::raw('SUM(orders_served) as total_orders'),
                DB::raw('SUM(calls_resolved) as total_calls')
            )
            ->where('cafe_id', $cafe->id)
            ->with('staff')
            ->groupBy('staff_id')
            ->orderByDesc('total_orders')
            ->get();

        return view('owner.analytics', compact(
            'cafe',
            'todayRevenue',
            'monthRevenue',
            'paidCount',
            'avgOrderValue',
            'topItems',
            'staffLeaderboard'
        ));
    }
}
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Owner\BookingController as OwnerBookingController;
use App\Http\Controllers\Owner\CafeController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\FloorPlanController;
use App\Http\Controllers\Owner\MenuItemController;
use App\Http\Controllers\Owner\RoomController;
use App\Http\Controllers\Owner\StaffController;
use App\Http\Controllers\OwnerStaffRecordController;
use App\Http\Controllers\PublicCafeController;
use App\Http\Controllers\Staff\AuthController as StaffAuthController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\StaffShiftController;
use App\Http\Controllers\TableCallController;
use App\Http\Controllers\TableOrderController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Owner\AnalyticsController;

// Public Homepage & Cafe Directory
Route::get('/', [PublicCafeController::class, 'index'])->name('welcome');

// Individual Customized Cafe Storefront, Booking, Ordering & Table Waiter Calls
Route::get('/cafes/{cafe:slug}', [PublicCafeController::class, 'show'])->name('cafes.show');
Route::post('/cafes/{cafe:slug}/book', [BookingController::class, 'store'])->name('cafes.book');
Route::post('/cafes/{cafe:slug}/call-waiter', [TableCallController::class, 'store'])->name('cafes.call-waiter');
Route::post('/cafes/{cafe:slug}/order', [TableOrderController::class, 'store'])->name('cafes.orders.store');
Route::get('/cafes/{cafe:slug}/table-status', [PublicCafeController::class, 'tableStatus'])->name('cafes.table-status');

Route::get('/login', function () {
    return redirect()->route('welcome')->with('open_modal', 'login');
})->name('login');

Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/register', function () {
    return redirect()->route('welcome')->with('open_modal', 'register');
})->name('register');

Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

Route::get('/about', function () {
    return view('about');
})->name('about');

// Convenience Portal Redirects
Route::redirect('/owner', '/owner/dashboard');
Route::redirect('/staff', '/staff/dashboard');

// Owner Portal Routes
Route::middleware('auth')
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/staff-records', [OwnerStaffRecordController::class, 'index'])->name('staff-records');

        Route::post('/cafes', [CafeController::class, 'store'])->name('cafes.store');
        Route::get('/cafes/{cafe}/edit', [CafeController::class, 'edit'])->name('cafes.edit');
        Route::put('/cafes/{cafe}', [CafeController::class, 'update'])->name('cafes.update');
        Route::delete('/cafes/{cafe}', [CafeController::class, 'destroy'])->name('cafes.destroy');

        // Rooms & Visual Floor Planner
        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
        Route::get('/rooms/{room}/editor', [FloorPlanController::class, 'edit'])->name('rooms.editor');
        Route::put('/rooms/{room}/layout', [FloorPlanController::class, 'saveLayout'])->name('rooms.layout.save');

        // Owner Reservation Management
        Route::get('/cafes/{cafe}/bookings', [OwnerBookingController::class, 'index'])->name('bookings.index');
        Route::patch('/cafes/{cafe}/bookings/{booking}', [OwnerBookingController::class, 'updateStatus'])->name('bookings.status');

        // Digital Cafe Menu Management
        Route::get('/cafes/{cafe}/menu', [MenuItemController::class, 'index'])->name('menu.index');
        Route::post('/cafes/{cafe}/menu', [MenuItemController::class, 'store'])->name('menu.store');
        Route::patch('/cafes/{cafe}/menu/{menuItem}/toggle', [MenuItemController::class, 'toggleAvailability'])->name('menu.toggle');
        Route::delete('/cafes/{cafe}/menu/{menuItem}', [MenuItemController::class, 'destroy'])->name('menu.destroy');

        // Cafe Staff Management
        Route::get('/cafes/{cafe}/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/cafes/{cafe}/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/cafes/{cafe}/staff/{staffMember}', [StaffController::class, 'update'])->name('staff.update');
        Route::patch('/cafes/{cafe}/staff/{staffMember}/toggle', [StaffController::class, 'toggleActive'])->name('staff.toggle');
        Route::delete('/cafes/{cafe}/staff/{staffMember}', [StaffController::class, 'destroy'])->name('staff.destroy');

        Route::get('/cafes/{cafe}/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

        // Printable Table QR Codes
        Route::get('/cafes/{cafe}/qr-codes', function (\App\Models\Cafe $cafe) {
            abort_unless($cafe->owner_id === auth()->id(), 403);
            $cafe->load('rooms.tables');

            return view('owner.qr-codes', compact('cafe'));
        })->name('cafes.qr');
    });

// Staff Portal Authentication & Role-Based Operations
Route::prefix('staff')->name('staff.')->group(function () {
    Route::middleware('guest:staff')->group(function () {
        Route::get('/login', [StaffAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [StaffAuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware('auth:staff')->group(function () {
        Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');

        // Shift Clock-In / Clock-Out (All Staff Roles)
        Route::post('/shift/clock-in', [StaffShiftController::class, 'clockIn'])->name('shift.clock-in');
        Route::post('/shift/clock-out', [StaffShiftController::class, 'clockOut'])->name('shift.clock-out');

        // Tables & Reservations
        Route::middleware('staff.can:manage_tables')->group(function () {
            Route::post('/tables/{table}/occupy', [StaffDashboardController::class, 'occupyTable'])->name('tables.occupy');
            Route::post('/tables/{table}/free', [StaffDashboardController::class, 'freeTable'])->name('tables.free');
        });

        Route::patch('/bookings/{booking}/status', [StaffDashboardController::class, 'updateBookingStatus'])
            ->middleware('staff.can:manage_bookings')
            ->name('bookings.status');

        // Orders & Kitchen/Billing Workflow
        Route::post('/orders', [StaffDashboardController::class, 'storeOrder'])
            ->middleware('staff.can:take_orders')
            ->name('orders.store');

        Route::patch('/orders/{order}/status', [TableOrderController::class, 'updateStatus'])
            ->middleware('staff.can:prepare_orders|settle_bills')
            ->name('orders.status');

        // Live Waiter / Water / Bill Calls
        Route::middleware('staff.can:resolve_calls')->group(function () {
            Route::get('/live-calls', [StaffShiftController::class, 'liveCalls'])->name('calls.live');
            Route::patch('/calls/{tableCall}/resolve', [TableCallController::class, 'resolve'])->name('calls.resolve');
        });

        // Menu Availability
        Route::patch('/menu/{menuItem}/toggle', [StaffDashboardController::class, 'toggleMenuItem'])
            ->middleware('staff.can:toggle_menu')
            ->name('menu.toggle');

        // Manager-Only Team Supervision
        Route::patch('/team/{staffMember}/toggle', [StaffDashboardController::class, 'toggleStaffActive'])
            ->middleware('staff.can:manage_team')
            ->name('team.toggle');

        Route::get('/live-feed', [StaffDashboardController::class, 'liveFeed'])->name('live-feed');
        Route::get('/orders/{order}/receipt', [StaffDashboardController::class, 'receipt'])
            ->middleware('staff.can:prepare_orders|settle_bills')
            ->name('orders.receipt');

        Route::get('/tables/{table}/bill', [StaffDashboardController::class, 'tableBill'])
            ->middleware('staff.can:prepare_orders|settle_bills')
            ->name('tables.bill');

        // In routes/web.php inside Route::prefix('staff')->name('staff.')->middleware('auth:staff')
        Route::post('/tables/{table}/pay-bill', [TableOrderController::class, 'payTableBill'])
            ->middleware('staff.can:settle_bills')
            ->name('tables.pay-bill');

        Route::post('/logout', [StaffAuthController::class, 'logout'])->name('logout');
    });
});
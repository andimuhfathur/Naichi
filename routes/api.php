
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\MenuCategoryController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\MenuOptionGroupController;
use App\Http\Controllers\Api\MenuOptionController;
use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\CafeTableController;
use App\Http\Controllers\Api\TableCombinationController;
use App\Http\Controllers\Api\TableAvailabilityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\DineInController;
use App\Http\Controllers\Api\TableSessionController;
use App\Http\Controllers\Api\CafeSettingController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\SettlementController;
use App\Http\Controllers\Api\Kitchen\KitchenController;
use App\Http\Controllers\Api\CashierController;
use App\Http\Controllers\Api\Admin\CashAdvanceController;


use Illuminate\Support\Facades\DB;

Route::get('/debug/db-timing', function () {
    $start = microtime(true);

    DB::connection()->getPdo();

    $connectionTime = (microtime(true) - $start) * 1000;

    $start = microtime(true);

    DB::select('SELECT 1');

    $queryTime = (microtime(true) - $start) * 1000;

    return response()->json([
        'connection_ms' => round($connectionTime, 2),
        'query_ms' => round($queryTime, 2),
        'total_ms' => round(
            $connectionTime + $queryTime,
            2
        ),
    ]);
});
/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

// Login
Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// Authenticated user
Route::middleware('auth:sanctum')
    ->prefix('auth')
    ->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/me', [AuthController::class, 'me']);
    });


/*
|--------------------------------------------------------------------------
| PUBLIC CATALOG
|--------------------------------------------------------------------------
*/

// Menu categories
Route::get('/menu-categories', [MenuCategoryController::class, 'index']);
Route::get('/menu-categories/{menuCategory}', [MenuCategoryController::class, 'show']);

// Menus
Route::get('/menus', [MenuController::class, 'index']);
Route::get('/menus/{menu}', [MenuController::class, 'show']);

Route::get(
    '/menus/{menu}/option-groups',
    [MenuOptionGroupController::class, 'index']
);

// Areas
Route::get('/areas', [AreaController::class, 'index']);

// Tables
Route::get('/tables', [CafeTableController::class, 'index']);

Route::get(
    '/areas/{area}/tables',
    [CafeTableController::class, 'indexByArea']
);

Route::get(
    '/tables/{table}',
    [CafeTableController::class, 'show']
);

// Table combinations
Route::get(
    '/table-combinations',
    [TableCombinationController::class, 'index']
);


/*
|--------------------------------------------------------------------------
| PUBLIC BOOKING & AVAILABILITY
|--------------------------------------------------------------------------
*/

// Table availability
Route::prefix('availability')->group(function () {

    Route::get(
        '/tables',
        [TableAvailabilityController::class, 'byDate']
    );

    Route::get(
        '/tables/operational',
        [TableAvailabilityController::class, 'operational']
    );
});

// Customer booking
Route::post('/bookings', [BookingController::class, 'store'])
    ->middleware('throttle:10,1');

// Customer check-in
Route::post(
    '/bookings/check-in',
    [BookingController::class, 'checkIn']
)->middleware('throttle:10,1');

// Customer dine-in
Route::post('/dine-in/start', [DineInController::class, 'start'])
    ->middleware('throttle:10,1');

// Read table session
Route::get(
    '/table-sessions/{sessionCode}',
    [TableSessionController::class, 'show']
);

// Customer creates an order
Route::post(
    '/table-sessions/{sessionCode}/orders',
    [OrderController::class, 'store']
)->middleware('throttle:10,1');


/*
|--------------------------------------------------------------------------
| PUBLIC PAYMENT
|--------------------------------------------------------------------------
*/

// Create booking DP payment through Midtrans Snap
Route::post(
    '/payments/{payment}/snap',
    [PaymentController::class, 'snap']
)->middleware('throttle:10,1');

// Read payment status
Route::get(
    '/payments/{paymentCode}/status',
    [PaymentController::class, 'status']
)->middleware('throttle:30,1');

// Midtrans webhook
Route::post(
    '/payments/webhook/midtrans',
    [PaymentController::class, 'midtransWebhook']
)->middleware('throttle:60,1');


/*
|--------------------------------------------------------------------------
| ADMIN 
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->group(function () {

    Route::get('/cash-advances', [
        CashAdvanceController::class,
        'index'
    ]);

    Route::post('/cash-advances', [
        CashAdvanceController::class,
        'store'
    ]);

    Route::get('/cash-advances/{id}', [
        CashAdvanceController::class,
        'show'
    ]);

    Route::put('/cash-advances/{id}', [
        CashAdvanceController::class,
        'update'
    ]);

    Route::delete('/cash-advances/{id}', [
        CashAdvanceController::class,
        'destroy'
    ]);

    Route::post('/cash-advances/{id}/settle', [
        CashAdvanceController::class,
        'settle'
    ]);

    // Staff management
    Route::get('/users', [UserController::class, 'index']);

    Route::get('/users/{user}', [UserController::class, 'show']);

    Route::post('/users', [UserController::class, 'store']);

    Route::put('/users/{user}', [UserController::class, 'update']);

    Route::delete('/users/{user}', [UserController::class, 'destroy']);

        // Menu category management
        Route::post(
            '/menu-categories',
            [MenuCategoryController::class, 'store']
        );

        Route::put(
            '/menu-categories/{menuCategory}',
            [MenuCategoryController::class, 'update']
        );

        Route::delete(
            '/menu-categories/{menuCategory}',
            [MenuCategoryController::class, 'destroy']
        );

        // Menu management
        Route::post('/menus', [MenuController::class, 'store']);

        Route::put(
            '/menus/{menu}',
            [MenuController::class, 'update']
        );

        Route::delete(
            '/menus/{menu}',
            [MenuController::class, 'destroy']
        );

        // Menu option groups
        Route::post(
            '/menus/{menu}/option-groups',
            [MenuOptionGroupController::class, 'store']
        );

        Route::put(
            '/menu-option-groups/{menuOptionGroup}',
            [MenuOptionGroupController::class, 'update']
        );

        // Menu options
        Route::post(
            '/menu-option-groups/{menuOptionGroup}/options',
            [MenuOptionController::class, 'store']
        );

        Route::put(
            '/menu-options/{menuOption}',
            [MenuOptionController::class, 'update']
        );

        // Area management
        Route::get('/areas', [AreaController::class, 'adminIndex']);

        Route::post('/areas', [AreaController::class, 'store']);

        Route::put(
            '/areas/{area}',
            [AreaController::class, 'update']
        );

        // Table management
        Route::get('/tables', [CafeTableController::class, 'adminIndex']);

        Route::post('/tables', [CafeTableController::class, 'store']);

        Route::put(
            '/tables/{table}',
            [CafeTableController::class, 'update']
        );

        // Table combination management
        Route::get(
            '/table-combinations',
            [TableCombinationController::class, 'adminIndex']
        );

        Route::post(
            '/table-combinations',
            [TableCombinationController::class, 'store']
        );

        Route::put(
            '/table-combinations/{tableCombination}',
            [TableCombinationController::class, 'update']
        );

        Route::delete(
            '/table-combinations/{tableCombination}',
            [TableCombinationController::class, 'destroy']
        );

        // Cafe settings
        Route::get(
            '/cafe-settings',
            [CafeSettingController::class, 'show']
        );

        Route::put(
            '/cafe-settings',
            [CafeSettingController::class, 'update']
        );
    });


/*
|--------------------------------------------------------------------------
| KITCHEN 
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:kitchen'])
    ->group(function () {

        // Menu availability: mark available / sold out
        Route::patch(
            '/menus/{menu}/availability',
            [MenuController::class, 'updateAvailability']
        );

        // Kitchen order queue
        Route::get('/orders', [KitchenController::class, 'index']);

        // Order detail
        Route::get('/orders/{order}', [KitchenController::class, 'show']);

        // Update individual order item status
        Route::patch(
            '/order-items/{item}/status',
            [KitchenController::class, 'updateItemStatus']
        );

        // Item status history
        Route::get(
            '/order-items/{item}/logs',
            [KitchenController::class, 'itemLogs']
        );
    });


/*
|--------------------------------------------------------------------------
| CASHIER
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:cashier'])
    ->prefix('admin')
    ->group(function () {

        Route::get(
            '/cashier/table-sessions',
            [CashierController::class, 'index']
        );

        // Booking management
        Route::post(
            '/bookings/{booking}/cancel',
            [BookingController::class, 'cancel']
        );

        Route::post(
            '/bookings/{booking}/complete',
            [BookingController::class, 'complete']
        );

        // Verify booking DP payment
        Route::post(
            '/payments/{payment}/verify',
            [PaymentController::class, 'verify']
        );

        // Complete table session
        Route::post(
            '/table-sessions/{session}/complete',
            [TableSessionController::class, 'complete']
        );

        // Create settlement from table session
        Route::post(
            '/table-sessions/{session}/settlement',
            [SettlementController::class, 'store']
        );

        // Create QRIS payment for settlement
        Route::post(
            '/settlements/{settlement}/payments/qris',
            [PaymentController::class, 'createSettlementQris']
        );

        // Record cash payment
        Route::post(
            '/settlements/{settlement}/payments/cash',
            [PaymentController::class, 'recordSettlementCash']
        );

        // Record bank transfer payment
        Route::post(
            '/settlements/{settlement}/payments/transfer',
            [PaymentController::class, 'recordSettlementTransfer']
        );
    });
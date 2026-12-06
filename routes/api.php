<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{AuthController, UserController, MenuCategoryController, MenuController, MenuOptionGroupController, MenuOptionController, AreaController, CafeTableController, TableCombinationController, TableAvailabilityController, BookingController, PaymentController, DineInController, TableSessionController, CafeSettingController, OrderController, SettlementController, CashierController};
use App\Http\Controllers\Api\Kitchen\KitchenController;
use App\Http\Controllers\Api\Admin\CashAdvanceController;
use App\Http\Controllers\Api\Inventory\{IngredientController, IngredientUnitController, RecipeController, PurchaseController, GoodsReceiptController, StockController, StockShortageController, SupplierController, PurchaseLocationController};
use App\Http\Controllers\Api\AI\AiController;

/* AUTH */

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::middleware('auth:sanctum')->prefix('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
});

/* PUBLIC CATALOG */
Route::get('/menu-categories', [MenuCategoryController::class, 'index']);
Route::get('/menu-categories/{menuCategory}', [MenuCategoryController::class, 'show']);
Route::get('/menus', [MenuController::class, 'index']);
Route::get('/menus/{menu}', [MenuController::class, 'show']);
Route::get('/menus/{menu}/option-groups', [MenuOptionGroupController::class, 'index']);
Route::get('/areas', [AreaController::class, 'index']);
Route::get('/tables', [CafeTableController::class, 'index']);
Route::get('/areas/{area}/tables', [CafeTableController::class, 'indexByArea']);
Route::get('/tables/{table}', [CafeTableController::class, 'show']);
Route::get('/table-combinations', [TableCombinationController::class, 'index']);

/* PUBLIC BOOKING & DINE-IN */
Route::prefix('availability')->group(function () {
    Route::get('/tables', [TableAvailabilityController::class, 'byDate']);
    Route::get('/tables/operational', [TableAvailabilityController::class, 'operational']);
});
Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:10,1');
Route::post('/bookings/check-in', [BookingController::class, 'checkIn'])->middleware('throttle:10,1');
Route::post('/dine-in/start', [DineInController::class, 'start'])->middleware('throttle:10,1');
Route::get('/table-sessions/{sessionCode}', [TableSessionController::class, 'show']);
Route::post('/table-sessions/{sessionCode}/orders', [OrderController::class, 'store'])->middleware('throttle:10,1');

/* PUBLIC PAYMENT: QRIS Core API only for booking DP and settlement */
Route::post('/payments/{payment}/qris', [PaymentController::class, 'createQris'])->middleware('throttle:10,1');
// Temporary compatibility alias. It now returns Core API QRIS data, not a Snap token.
Route::post('/payments/{payment}/snap', [PaymentController::class, 'createQris'])->middleware('throttle:10,1');
Route::get('/payments/{paymentCode}/status', [PaymentController::class, 'status'])->middleware('throttle:30,1');
Route::post('/payments/webhook/midtrans', [PaymentController::class, 'midtransWebhook'])->middleware('throttle:60,1');

/* ADMIN */
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/cash-advances', [CashAdvanceController::class, 'index']);
    Route::post('/cash-advances', [CashAdvanceController::class, 'store']);
    Route::get('/cash-advances/{id}', [CashAdvanceController::class, 'show']);
    Route::put('/cash-advances/{id}', [CashAdvanceController::class, 'update']);
    Route::delete('/cash-advances/{id}', [CashAdvanceController::class, 'destroy']);
    Route::post('/cash-advances/{id}/settle', [CashAdvanceController::class, 'settle']);
    Route::apiResource('users', UserController::class);
    Route::post('/menu-categories', [MenuCategoryController::class, 'store']);
    Route::put('/menu-categories/{menuCategory}', [MenuCategoryController::class, 'update']);
    Route::delete('/menu-categories/{menuCategory}', [MenuCategoryController::class, 'destroy']);
    Route::post('/menus', [MenuController::class, 'store']);
    Route::put('/menus/{menu}', [MenuController::class, 'update']);
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy']);
    Route::post('/menus/{menu}/option-groups', [MenuOptionGroupController::class, 'store']);
    Route::put('/menu-option-groups/{menuOptionGroup}', [MenuOptionGroupController::class, 'update']);
    Route::post('/menu-option-groups/{menuOptionGroup}/options', [MenuOptionController::class, 'store']);
    Route::put('/menu-options/{menuOption}', [MenuOptionController::class, 'update']);
    Route::get('/areas', [AreaController::class, 'adminIndex']);
    Route::post('/areas', [AreaController::class, 'store']);
    Route::put('/areas/{area}', [AreaController::class, 'update']);
    Route::get('/tables', [CafeTableController::class, 'adminIndex']);
    Route::post('/tables', [CafeTableController::class, 'store']);
    Route::put('/tables/{table}', [CafeTableController::class, 'update']);
    Route::get('/table-combinations', [TableCombinationController::class, 'adminIndex']);
    Route::post('/table-combinations', [TableCombinationController::class, 'store']);
    Route::put('/table-combinations/{tableCombination}', [TableCombinationController::class, 'update']);
    Route::delete('/table-combinations/{tableCombination}', [TableCombinationController::class, 'destroy']);
    Route::get('/cafe-settings', [CafeSettingController::class, 'show']);
    Route::put('/cafe-settings', [CafeSettingController::class, 'update']);
    Route::get('/recipes', [RecipeController::class, 'index']);
    Route::post('/recipes', [RecipeController::class, 'store']);
    Route::get('/recipes/{recipe}', [RecipeController::class, 'show']);
    Route::put('/recipes/{recipe}', [RecipeController::class, 'update']);
    Route::post('/recipes/{recipe}/activate', [RecipeController::class, 'activate']);
    Route::post('/recipes/{recipe}/archive', [RecipeController::class, 'archive']);
});

/* KITCHEN */
Route::middleware(['auth:sanctum', 'role:kitchen'])->group(function () {
    Route::patch('/menus/{menu}/availability', [MenuController::class, 'updateAvailability']);
    Route::get('/orders', [KitchenController::class, 'index']);
    Route::get('/orders/{order}', [KitchenController::class, 'show']);
    Route::patch('/order-items/{item}/status', [KitchenController::class, 'updateItemStatus']);
    Route::get('/order-items/{item}/logs', [KitchenController::class, 'itemLogs']);
});

/* CASHIER */
Route::middleware(['auth:sanctum', 'role:cashier'])->prefix('admin')->group(function () {
    Route::get('/cashier/table-sessions', [CashierController::class, 'index']);
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    Route::post('/bookings/{booking}/complete', [BookingController::class, 'complete']);
    Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify']);
    Route::post('/table-sessions/{session}/complete', [TableSessionController::class, 'complete']);
    Route::post('/table-sessions/{session}/settlement', [SettlementController::class, 'store']);
    Route::post('/settlements/{settlement}/payments/qris', [PaymentController::class, 'createSettlementQris']);
    Route::post('/settlements/{settlement}/payments/cash', [PaymentController::class, 'recordSettlementCash']);
    Route::post('/settlements/{settlement}/payments/transfer', [PaymentController::class, 'recordSettlementTransfer']);
});

/* INVENTORY: read access for admin/stocker/kitchen; writes for admin/stocker */
Route::middleware('auth:sanctum')->prefix('inventory')->group(function () {
    Route::middleware('role:admin,stocker,kitchen')->group(function () {
        Route::get('/units', [IngredientUnitController::class, 'index']);
        Route::get('/units/{ingredientUnit}', [IngredientUnitController::class, 'show']);
        Route::get('/ingredients', [IngredientController::class, 'index']);
        Route::get('/ingredients/{ingredient}', [IngredientController::class, 'show']);
        Route::get('/stocks', [StockController::class, 'index']);
        Route::get('/movements', [StockController::class, 'movements']);
        Route::get('/shortages', [StockShortageController::class, 'index']);
    });
    Route::middleware('role:admin,stocker')->group(function () {
        Route::post('/units', [IngredientUnitController::class, 'store']);
        Route::put('/units/{ingredientUnit}', [IngredientUnitController::class, 'update']);
        Route::delete('/units/{ingredientUnit}', [IngredientUnitController::class, 'destroy']);
        Route::post('/ingredients', [IngredientController::class, 'store']);
        Route::put('/ingredients/{ingredient}', [IngredientController::class, 'update']);
        Route::delete('/ingredients/{ingredient}', [IngredientController::class, 'destroy']);
        Route::apiResource('suppliers', SupplierController::class);
        Route::apiResource('purchase-locations', PurchaseLocationController::class)->parameters(['purchase-locations' => 'purchaseLocation']);
        Route::get('/purchases', [PurchaseController::class, 'index']);
        Route::post('/purchases', [PurchaseController::class, 'store']);
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show']);
        Route::get('/purchases/{purchase}/receipts', [GoodsReceiptController::class, 'index']);
        Route::post('/purchases/{purchase}/receipts', [GoodsReceiptController::class, 'store']);
        Route::post('/stock-adjustments', [StockController::class, 'adjust']);
    });
});

/* AI: operational settings, forecast generation and global procurement review are admin-only */
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('ai')->group(function () {
    Route::get('/health', [AiController::class, 'health']);
    Route::get('/ingredients', [AiController::class, 'baselineIngredients']);
    Route::get('/audits', [AiController::class, 'audits']);
    Route::post('/audits/{audit}/feedback', [AiController::class, 'auditFeedback']);
    Route::post('/ingredients/{ingredient}/baseline', [AiController::class, 'registerIngredientBaseline']);
    Route::put('/ingredients/{ingredient}/baseline', [AiController::class, 'updateIngredientBaseline']);
    Route::get('/operational-factors', [AiController::class, 'factors']);
    Route::put('/operational-factors', [AiController::class, 'saveFactors']);
    Route::post('/forecasts', [AiController::class, 'forecast']);
    Route::get('/notifications', [AiController::class, 'notifications']);
    Route::patch('/notifications/{notification}/read', [AiController::class, 'readNotification']);
});

/* Stocker reads demand recommendations and only their own procurement audit trail. */
Route::middleware(['auth:sanctum', 'role:admin,stocker,kitchen'])->prefix('ai')->group(function () {
    Route::get('/forecasts', [AiController::class, 'predictions']);
    Route::get('/forecasts/{prediction}', [AiController::class, 'showPrediction']);
});

Route::middleware(['auth:sanctum', 'role:admin,stocker'])->prefix('ai')->group(function () {
    Route::get('/stocker/audits', [AiController::class, 'stockerAudits']);
    Route::get('/stocker/notifications', [AiController::class, 'stockerNotifications']);
    Route::patch('/stocker/notifications/{notification}/read', [AiController::class, 'readStockerNotification']);
});

/* Kitchen records production decisions; Admin retains override and prediction configuration. */
Route::middleware(['auth:sanctum', 'role:admin,kitchen'])->prefix('ai')->group(function () {
    Route::patch('/forecast-items/{item}/production', [AiController::class, 'updateProduction']);
    Route::post('/forecast-items/{item}/approve', [AiController::class, 'approveProduction']);
    Route::patch('/forecast-items/{item}/actual', [AiController::class, 'actual']);
    Route::post('/forecast-items/{item}/feedback', [AiController::class, 'predictionFeedback']);
});

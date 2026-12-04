<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\Dashboard\DashboardController;
use App\Http\Controllers\Admin\Orders\OrderController;
use App\Http\Controllers\Admin\Orders\OrderDocumentController;
use App\Http\Controllers\Admin\Returns\ReturnController;
use App\Http\Controllers\Admin\Returns\DepotReturnScanController;
use App\Http\Controllers\Admin\Drivers\StaffController;
use App\Http\Controllers\Admin\Drivers\DriverController;
use App\Http\Controllers\Admin\Depots\DepotController;
use App\Http\Controllers\Admin\Depots\DepotReceptionScanController;
use App\Http\Controllers\Admin\Integrations\IntegrationController;
use App\Http\Controllers\Admin\Attendance\DepotAttendanceController;
use App\Http\Controllers\Admin\Drivers\ShipperController;
use App\Http\Controllers\Admin\Runsheets\RunsheetController;
use App\Http\Controllers\Admin\Stock\StockController;
use App\Http\Controllers\Admin\Notifications\NotificationController;
use App\Http\Controllers\Admin\Payments\PaymentController;
use App\Http\Controllers\Driver\DriverPortalController;
use App\Http\Controllers\Admin\Api\AdminApiController;
use App\Http\Controllers\Api\ShipperApiController;
use App\Http\Controllers\Hr\HrAttendanceController;
use App\Http\Controllers\Hr\HrImportController;
use App\Http\Controllers\Hr\HrPortalController;
use App\Http\Controllers\Shipper\ShipperApiPortalController;
use App\Http\Controllers\Shipper\ShipperOrderController;
use App\Http\Controllers\Shipper\ShipperPortalController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Integrations\IntegrationPilotageController;
use App\Http\Controllers\Admin\IzoNetwork\IzoNetworkController;
use App\Http\Controllers\Admin\Settings\SettingsController;
use App\Http\Controllers\Admin\Transfers\TransferController;
use App\Http\Controllers\Admin\Cash\CashRegisterController;
use App\Http\Middleware\EnsureUserCanAccessAdminRoute;
use App\Http\Controllers\System\PlatformHealthController;
use App\Support\Roles\RoleCatalog;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/status', PlatformHealthController::class)->name('platform.status');

Route::get('/dashboard', function () {
    $user = auth()->user();
    $role = (string) ($user?->role ?? '');

    if (!$user) {
        return redirect()->route('profile.edit');
    }

    $portal = RoleCatalog::portal($role);

    if ($portal === 'hr') {
        return redirect()->route('hr.dashboard');
    }

    if ($portal === 'driver') {
        return redirect()->route('driver.dashboard');
    }

    if ($portal === 'shipper') {
        return redirect()->route('shipper.dashboard');
    }

    if ($role === 'chef_stock') {
        return redirect()->route('admin.depot-dashboard');
    }

    if ($role === 'magasinier') {
        return redirect()->route('admin.depot-dashboard');
    }

    if ($role === 'commercial') {
        return redirect()->route('commercial.dashboard');
    }

    if (in_array($role, ['expediteur', 'shipper'], true) && (string) ($user->status ?? '') === 'pending') {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('error', 'Votre compte est en attente de validation. L\'équipe commerciale vous contactera sous peu.');
    }

    if ($role === 'agent_stock') {
        return redirect()->route('admin.stock.index');
    }

    if ($user->canAccessAdminScope('dashboard')) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->canAccessAdminScope('stock')) {
        return redirect()->route('admin.stock.index');
    }

    if ($user->canAccessAdminScope('attendance')) {
        return redirect()->route('admin.depot-attendance.today');
    }

    if ($user->canAccessAdminScope('runsheets')) {
        return redirect()->route('admin.runsheets.index');
    }

    if ($user->canAccessAdminScope('transfers')) {
        return redirect()->route('admin.transfers.manifests.index');
    }

    if ($portal === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('profile.edit');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/photo/{user}', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| ADMIN PORTAL
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', EnsureUserCanAccessAdminRoute::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/depot-dashboard', [DashboardController::class, 'depotDashboard'])->name('depot-dashboard');

        Route::get('/depot-space/scan-reception', [DepotReceptionScanController::class, 'index'])
            ->name('depot.scan-reception.index');

        Route::post('/depot-space/scan-reception', [DepotReceptionScanController::class, 'store'])
            ->name('depot.scan-reception.store');

        Route::get('/depot-space/returns-driver-scan', [DepotReturnScanController::class, 'index'])
            ->name('depot.returns-driver-scan.index');

        Route::post('/depot-space/returns-driver-scan', [DepotReturnScanController::class, 'store'])
            ->name('depot.returns-driver-scan.store');

        Route::get('/cash', [CashRegisterController::class, 'index'])->name('cash.index');
        Route::post('/cash/entry', [CashRegisterController::class, 'recordEntry'])->name('cash.entry.store');
        Route::post('/cash/driver', [CashRegisterController::class, 'addDriver'])->name('cash.driver.add');
        Route::post('/cash/{register}/close', [CashRegisterController::class, 'close'])->name('cash.close');
        Route::post('/cash/{register}/reopen', [CashRegisterController::class, 'reopen'])->name('cash.reopen');
        Route::post('/cash/magasinier', [CashRegisterController::class, 'createMagasinier'])->name('cash.magasinier.create');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/import', [OrderController::class, 'import'])->name('orders.import');
        Route::get('/orders/exchange/search', [OrderController::class, 'searchExchangeOrders'])->name('orders.exchange.search');
        Route::post('/orders/documents/manifest', [OrderDocumentController::class, 'printManifest'])->name('orders.documents.manifest');
        Route::post('/orders/documents/delivery-notes', [OrderDocumentController::class, 'printDeliveryNotes'])->name('orders.documents.delivery-notes');
        Route::post('/orders/export/excel', [OrderDocumentController::class, 'exportExcel'])->name('orders.export.excel');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::put('/orders/{order}/sensitive', [OrderController::class, 'updateSensitive'])->name('orders.update-sensitive');
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('/depots', [DepotController::class, 'index'])->name('depots.index');
        Route::get('/depots/create', [DepotController::class, 'create'])->name('depots.create');
        Route::post('/depots', [DepotController::class, 'store'])->name('depots.store');
        Route::get('/depots/images/{depotImage}', [DepotController::class, 'image'])->name('depots.images.show');
        Route::post('/depots/alerts', [DepotController::class, 'storeAlert'])->name('depots.alerts.store');
        Route::post('/depots/alerts/{depotAlert}/read', [DepotController::class, 'readAlert'])->name('depots.alerts.read');
        Route::post('/depots/alerts/{depotAlert}/resolve', [DepotController::class, 'resolveAlert'])->name('depots.alerts.resolve');
        Route::get('/depots/{depot}', [DepotController::class, 'show'])->name('depots.show');
        Route::get('/depots/{depot}/edit', [DepotController::class, 'edit'])->name('depots.edit');
        Route::put('/depots/{depot}', [DepotController::class, 'update'])->name('depots.update');
        Route::delete('/depots/{depot}', [DepotController::class, 'destroy'])->name('depots.destroy');

        Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
        Route::post('/stock/scan', [StockController::class, 'scan'])->name('stock.scan');
        Route::post('/stock/confirm', [StockController::class, 'confirm'])->name('stock.confirm');
        Route::put('/stock/rule', [StockController::class, 'updateRule'])->name('stock.rule.update');
        Route::post('/stock/depots', [StockController::class, 'storeDepot'])->name('stock.depots.store');
        Route::put('/stock/depots/{depot}', [StockController::class, 'updateDepot'])->name('stock.depots.update');
        Route::delete('/stock/depots/{depot}', [StockController::class, 'destroyDepot'])->name('stock.depots.destroy');
        Route::get('/stock/inventory', [StockController::class, 'inventory'])->name('stock.inventory');
        Route::post('/stock/inventory/scan', [StockController::class, 'inventoryScan'])->name('stock.inventory.scan');
        Route::post('/stock/inventory/update', [StockController::class, 'inventoryUpdate'])->name('stock.inventory.update');
        Route::get('/stock/accept-parcel', [StockController::class, 'acceptParcel'])->name('stock.accept-parcel');
        Route::post('/stock/accept-parcel', [StockController::class, 'acceptParcelStore'])->name('stock.accept-parcel.store');

        Route::prefix('transfers')->name('transfers.')->group(function () {
            Route::get('/manifests', [TransferController::class, 'manifests'])->name('manifests.index');
            Route::post('/manifests', [TransferController::class, 'storeManifest'])->name('manifests.store');

            Route::get('/sessions', [TransferController::class, 'sessions'])->name('sessions.index');
            Route::post('/sessions', [TransferController::class, 'openSession'])->name('sessions.store');
            Route::post('/sessions/{session}/scan', [TransferController::class, 'scanSession'])->name('sessions.scan');
            Route::post('/sessions/{session}/close', [TransferController::class, 'closeSession'])->name('sessions.close');

            Route::get('/loadings', [TransferController::class, 'loadings'])->name('loadings.index');
            Route::post('/loadings', [TransferController::class, 'storeLoading'])->name('loadings.store');
            Route::post('/loadings/{loading}/scan-manifest', [TransferController::class, 'scanLoadingManifest'])->name('loadings.scan-manifest');
            Route::post('/loadings/{loading}/close', [TransferController::class, 'closeLoading'])->name('loadings.close');
            Route::post('/loadings/leg2', [TransferController::class, 'storeLeg2Loading'])->name('loadings.leg2.store');
            Route::post('/loadings/select-manifest', [TransferController::class, 'selectManifestForLoading'])->name('loadings.select-manifest');
            Route::post('/loadings/{loading}/status', [TransferController::class, 'updateLoadingStatus'])->name('loadings.status');

            Route::get('/unloading', [TransferController::class, 'unloading'])->name('unloading.index');
            Route::post('/unloading/{loading}/scan', [TransferController::class, 'scanUnloading'])->name('unloading.scan');
            Route::post('/unloading/{loading}/confirm-all', [TransferController::class, 'confirmAllUnloaded'])->name('unloading.confirm-all');
            Route::post('/unloading/{loading}/finalize', [TransferController::class, 'finalizeUnloading'])->name('unloading.finalize');

            Route::post('/scan-manifest', [TransferController::class, 'scanManifestRedirect'])->name('scan-manifest');

            Route::get('/traceability', [TransferController::class, 'traceability'])->name('traceability.index');
            Route::get('/history', [TransferController::class, 'history'])->name('history.index');
            Route::get('/runsheet-transfer', [TransferController::class, 'runsheetTransfer'])->name('runsheet-transfer.index');
            Route::get('/manifests/{manifest}/print', [TransferController::class, 'printManifest'])->name('manifests.print');
        });

        Route::get('/depot-space/presence', [DepotAttendanceController::class, 'today'])->name('depot-attendance.today');
        Route::post('/depot-space/presence', [DepotAttendanceController::class, 'save'])->name('depot-attendance.save');
        Route::post('/depot-space/presence/submit', [DepotAttendanceController::class, 'submit'])->name('depot-attendance.submit');
        Route::get('/depot-space/history', [DepotAttendanceController::class, 'history'])->name('depot-attendance.history');

        Route::get('/runsheets', [RunsheetController::class, 'index'])->name('runsheets.index');
        Route::get('/runsheets/create', [RunsheetController::class, 'create'])->name('runsheets.create');
        Route::post('/runsheets', [RunsheetController::class, 'store'])->name('runsheets.store');
        Route::get('/runsheets/{runsheet}', [RunsheetController::class, 'show'])->name('runsheets.show');
        Route::get('/runsheets/{runsheet}/print', [RunsheetController::class, 'print'])->name('runsheets.print');
        Route::post('/runsheets/{runsheet}/orders', [RunsheetController::class, 'addOrders'])->name('runsheets.orders.store');
        Route::post('/runsheets/{runsheet}/orders/{order}/status', [RunsheetController::class, 'updateOrderStatus'])->name('runsheets.orders.status.update');
        Route::post('/runsheets/{runsheet}/driver', [RunsheetController::class, 'updateDriver'])->name('runsheets.driver.update');
        Route::post('/runsheets/{runsheet}/close', [RunsheetController::class, 'close'])->name('runsheets.close');
        Route::post('/runsheets/{runsheet}/reopen', [RunsheetController::class, 'reopen'])->name('runsheets.reopen');

        Route::get('/returns', [ReturnController::class, 'index'])->name('returns.index');
        Route::get('/returns/create', [ReturnController::class, 'create'])->name('returns.create');
        Route::post('/returns', [ReturnController::class, 'store'])->name('returns.store');
        Route::get('/returns/{returnOperation}', [ReturnController::class, 'show'])->name('returns.show');
        Route::get('/returns/{returnOperation}/print', [ReturnController::class, 'print'])->name('returns.print');
        Route::post('/returns/{returnOperation}/export', [ReturnController::class, 'export'])->name('returns.export');
        Route::post('/returns/{returnOperation}/close', [ReturnController::class, 'close'])->name('returns.close');
        Route::post('/returns/{returnOperation}/receive', [ReturnController::class, 'receive'])->name('returns.receive');
        Route::post('/returns/{returnOperation}/reopen', [ReturnController::class, 'reopen'])->name('returns.reopen');

        Route::get('/integrations/pilotage', IntegrationPilotageController::class)->name('integrations.pilotage');
        Route::post('/integrations/{integration}/{type}/operations/{operation}/calculate', [IntegrationController::class, 'calculateOperation'])->name('integrations.operations.calculate');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/branding', [SettingsController::class, 'updateBranding'])->name('settings.branding.update');
        Route::put('/settings/workflow', [SettingsController::class, 'updateWorkflow'])->name('settings.workflow.update');
        Route::put('/settings/stock-rule', [SettingsController::class, 'updateStockRule'])->name('settings.stock-rule.update');
        Route::put('/settings/announcements', [SettingsController::class, 'updateAnnouncement'])->name('settings.announcements.update');
        Route::put('/settings/integration-rules/{ruleKey}', [SettingsController::class, 'updateIntegrationRule'])->name('settings.integration-rule.update');
        Route::post('/settings/roles', [SettingsController::class, 'storeRole'])->name('settings.roles.store');
        Route::put('/settings/roles/{roleKey}', [SettingsController::class, 'updateRole'])->name('settings.roles.update');
        Route::delete('/settings/roles/{roleKey}', [SettingsController::class, 'destroyRole'])->name('settings.roles.destroy');

        Route::get('/integrations', [IntegrationController::class, 'index'])->name('integrations.index');
        Route::get('/integrations/create', [IntegrationController::class, 'create'])->name('integrations.create');
        Route::post('/integrations', [IntegrationController::class, 'store'])->name('integrations.store');
        Route::get('/integrations/{integration}/edit', [IntegrationController::class, 'edit'])->name('integrations.edit');
        Route::put('/integrations/{integration}', [IntegrationController::class, 'update'])->name('integrations.update');
        Route::delete('/integrations/{integration}', [IntegrationController::class, 'destroy'])->name('integrations.destroy');
        Route::get('/integrations/{integration}/{type}/operations', [IntegrationController::class, 'operations'])->name('integrations.operations');
        Route::post('/integrations/{integration}/{type}/operations', [IntegrationController::class, 'createOperation'])->name('integrations.operations.create');
        Route::get('/integrations/{integration}/{type}/eligible', [IntegrationController::class, 'eligible'])->name('integrations.eligible');
        Route::get('/integrations/{integration}/{type}/operations/{operation}', [IntegrationController::class, 'showOperation'])->name('integrations.operations.show');
        Route::get('/integrations/{integration}/{type}/operations/{operation}/print', [IntegrationController::class, 'printOperation'])->name('integrations.operations.print');
        Route::get('/integrations/{integration}/{type}/operations/{operation}/scan', [IntegrationController::class, 'scan'])->name('integrations.operations.scan');
        Route::post('/integrations/{integration}/{type}/operations/{operation}/scan', [IntegrationController::class, 'scanStore'])->name('integrations.operations.scan.store');
        Route::post('/integrations/{integration}/{type}/operations/{operation}/close', [IntegrationController::class, 'closeOperation'])->name('integrations.operations.close');
        Route::delete('/integrations/{integration}/{type}/operations/{operation}/orders/{order}', [IntegrationController::class, 'removeOrder'])->name('integrations.operations.orders.remove');

        Route::post('/integrations/{integration}/payment/import', [IntegrationController::class, 'importPayment'])->name('integrations.payment.import');
        Route::get('/integrations/{integration}/payment/create', [IntegrationController::class, 'paymentCreate'])->name('integrations.operations.payment.create');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{staff}/status', [StaffController::class, 'setStatus'])->name('staff.status');
        Route::post('/staff/{staff}/revoke-access', [StaffController::class, 'revokeAccess'])->name('staff.revoke-access');
        Route::post('/staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])->name('staff.reset-password');

        Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index');
        Route::get('/drivers/create', [DriverController::class, 'create'])->name('drivers.create');
        Route::post('/drivers', [DriverController::class, 'store'])->name('drivers.store');
        Route::get('/drivers/{driver}', [DriverController::class, 'show'])->name('drivers.show');
        Route::get('/drivers/{driver}/edit', [DriverController::class, 'edit'])->name('drivers.edit');
        Route::put('/drivers/{driver}', [DriverController::class, 'update'])->name('drivers.update');
        Route::delete('/drivers/{driver}', [DriverController::class, 'destroy'])->name('drivers.destroy');
        Route::post('/drivers/{driver}/toggle-status', [DriverController::class, 'toggleStatus'])->name('drivers.toggle-status');

        Route::get('/shippers', [ShipperController::class, 'index'])->name('shippers.index');
        Route::get('/shippers/create', [ShipperController::class, 'create'])->name('shippers.create');
        Route::get('/shippers/{shipper}', [ShipperController::class, 'show'])->name('shippers.show');
        Route::get('/shippers/{shipper}/edit', [ShipperController::class, 'edit'])->name('shippers.edit');
        Route::post('/shippers', [ShipperController::class, 'store'])->name('shippers.store');
        Route::put('/shippers/{shipper}', [ShipperController::class, 'update'])->name('shippers.update');
        Route::delete('/shippers/{shipper}', [ShipperController::class, 'destroy'])->name('shippers.destroy');
        Route::post('/shippers/{shipper}/status', [ShipperController::class, 'setStatus'])->name('shippers.status');
        Route::post('/shippers/{shipper}/toggle-status', [ShipperController::class, 'toggleStatus'])->name('shippers.toggle-status');

        Route::get('/izo-network', [IzoNetworkController::class, 'index'])->name('izo-network.index');
        Route::post('/izo-network', [IzoNetworkController::class, 'store'])->name('izo-network.store');
        Route::put('/izo-network/{post}', [IzoNetworkController::class, 'update'])->name('izo-network.update');
        Route::delete('/izo-network/{post}', [IzoNetworkController::class, 'destroy'])->name('izo-network.destroy');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/print', [PaymentController::class, 'print'])->name('payments.print');
        Route::post('/payments/{payment}/export', [PaymentController::class, 'export'])->name('payments.export');
        Route::post('/payments/{payment}/reopen', [PaymentController::class, 'reopen'])->name('payments.reopen');
        Route::post('/payments/{payment}/close', [PaymentController::class, 'close'])->name('payments.close');

        Route::prefix('api-management')->name('api.')->group(function () {
            Route::get('/', [AdminApiController::class, 'index'])->name('index');
            Route::post('/shippers/{shipper}/toggle', [AdminApiController::class, 'toggleShipperApi'])->name('shippers.toggle');
            Route::post('/shippers/{shipper}/generate', [AdminApiController::class, 'generateShipperToken'])->name('shippers.generate');
            Route::post('/shippers/{shipper}/revoke', [AdminApiController::class, 'revokeShipperToken'])->name('shippers.revoke');
        });
    });

/*
|--------------------------------------------------------------------------
| SHIPPER PORTAL
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:portal:shipper'])
    ->prefix('shipper')
    ->name('shipper.')
    ->group(function () {
        Route::get('/pending', function () {
            $user = auth()->user();

            if ($user && in_array($user->role, ['expediteur', 'shipper'], true) && $user->status === 'active') {
                return redirect()->route('shipper.dashboard');
            }

            $appSettings = app(\App\Services\Settings\AppSettingsService::class)->all();

            return view('shipper.pending', compact('appSettings'));
        })->name('pending');

        Route::get('/dashboard', [ShipperPortalController::class, 'dashboard'])->name('dashboard');

        Route::get('/orders', [ShipperOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/pending', [ShipperOrderController::class, 'pending'])->name('orders.pending');
        Route::get('/orders/to-verify', [ShipperOrderController::class, 'toVerify'])->name('orders.to-verify');
        Route::post('/orders', [ShipperOrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/import', [ShipperOrderController::class, 'import'])->name('orders.import');
        Route::get('/orders/import/template', [ShipperOrderController::class, 'downloadImportTemplate'])->name('orders.import.template');
        Route::post('/orders/documents/manifest', [OrderDocumentController::class, 'printManifest'])->name('orders.documents.manifest');
        Route::post('/orders/documents/delivery-notes', [OrderDocumentController::class, 'printDeliveryNotes'])->name('orders.documents.delivery-notes');
        Route::put('/orders/{order}', [ShipperOrderController::class, 'update'])->name('orders.update');
        Route::delete('/orders/{order}', [ShipperOrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('/payments', [ShipperPortalController::class, 'payments'])->name('payments.index');
        Route::get('/payments/{payment}', [ShipperPortalController::class, 'showPayment'])->name('payments.show');
        Route::get('/payments/{payment}/print', [ShipperPortalController::class, 'printPayment'])->name('payments.print');
        Route::post('/payments/{payment}/export', [ShipperPortalController::class, 'exportPayment'])->name('payments.export');
        Route::post('/payments/{payment}/accept', [ShipperPortalController::class, 'acceptPayment'])->name('payments.accept');
        Route::get('/returns', [ShipperPortalController::class, 'returns'])->name('returns.index');
        Route::post('/returns/{returnOperation}/receive', [ShipperPortalController::class, 'receiveReturn'])->name('returns.receive');

        Route::get('/traceability', \App\Http\Controllers\Shipper\ShipperTraceabilityController::class)->name('traceability');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');

        Route::get('/api', [ShipperApiPortalController::class, 'index'])->name('api.index');
        Route::post('/api/generate', [ShipperApiPortalController::class, 'generate'])->name('api.generate');
        Route::post('/api/revoke', [ShipperApiPortalController::class, 'revoke'])->name('api.revoke');
        Route::post('/api/toggle', [ShipperApiPortalController::class, 'toggle'])->name('api.toggle');
    });

/*
|--------------------------------------------------------------------------
| WASSILI ROUTE — API PUBLIQUE v1
|--------------------------------------------------------------------------
*/

Route::prefix('api/v1')
    ->name('api.v1.')
    ->group(function () {
        Route::middleware('throttle:api-public')->group(function () {
            Route::post('/track', [ShipperApiController::class, 'track'])->name('track');
            Route::get('/zones', [ShipperApiController::class, 'zones'])->name('zones');
            Route::post('/zones', [ShipperApiController::class, 'zones'])->name('zones.post');
        });

        Route::middleware(['api.shipper', 'throttle:api-shipper'])->group(function () {
            Route::post('/pickups', [ShipperApiController::class, 'createPickup'])->name('pickups.create');
            Route::post('/pickups/statuses', [ShipperApiController::class, 'getManyStatuses'])->name('pickups.statuses');
            Route::post('/pickups/{trackingNumber}/status', [ShipperApiController::class, 'getStatus'])->name('pickups.status');
            Route::post('/profile', [ShipperApiController::class, 'profile'])->name('profile');
        });
    });

/*
|--------------------------------------------------------------------------
| HR PORTAL
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:portal:hr'])
    ->prefix('hr')
    ->name('hr.')
    ->group(function () {
        Route::get('/dashboard', [HrPortalController::class, 'dashboard'])->name('dashboard');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');

        Route::get('/employees', [HrPortalController::class, 'employees'])->name('employees.index');

        Route::get('/drivers', [HrPortalController::class, 'drivers'])->name('drivers.index');
        Route::get('/drivers/create', [DriverController::class, 'create'])->name('drivers.create');
        Route::post('/drivers', [DriverController::class, 'store'])->name('drivers.store');
        Route::get('/drivers/{driver}', [DriverController::class, 'show'])->name('drivers.show');
        Route::get('/drivers/{driver}/edit', [DriverController::class, 'edit'])->name('drivers.edit');
        Route::put('/drivers/{driver}', [DriverController::class, 'update'])->name('drivers.update');
        Route::post('/drivers/{driver}/toggle-status', [DriverController::class, 'toggleStatus'])->name('drivers.toggle-status');

        Route::get('/managers', [HrPortalController::class, 'managers'])->name('managers.index');
        Route::get('/organigram', [HrPortalController::class, 'organigram'])->name('organigram.index');

        Route::get('/contracts', [HrPortalController::class, 'contracts'])->name('contracts.index');

        Route::get('/documents', [HrPortalController::class, 'documents'])->name('documents.index');
        Route::post('/documents/{document}/status', [HrPortalController::class, 'updateDocumentStatus'])->name('documents.status');

        Route::get('/payroll', [HrPortalController::class, 'payroll'])->name('payroll.index');
        Route::get('/payroll/monthly', [HrPortalController::class, 'payroll'])->name('payroll.monthly');
        Route::get('/payroll/slips', [HrPortalController::class, 'payrollSlips'])->name('payroll.slips.index');
        Route::get('/payroll/slips/{employee}', [HrPortalController::class, 'payrollEmployee'])->name('payroll.employee.show');
        Route::get('/payroll/adjustments', [HrPortalController::class, 'payrollAdjustments'])->name('payroll.adjustments.index');
        Route::get('/payroll/exports', [HrPortalController::class, 'payrollExports'])->name('payroll.exports');
        Route::get('/payroll/legal', [HrPortalController::class, 'payrollLegal'])->name('payroll.legal');
        Route::post('/payroll/mass-generate', [HrPortalController::class, 'generatePayrollMass'])->name('payroll.mass-generate');
        Route::post('/payroll/profile/{employee}', [HrPortalController::class, 'updatePayrollProfile'])->name('payroll.profile.update');
        Route::post('/payroll/period', [HrPortalController::class, 'updatePayrollPeriod'])->name('payroll.period.update');
        Route::post('/payroll/period/close', [HrPortalController::class, 'closePayrollPeriod'])->name('payroll.period.close');
        Route::post('/payroll/period/reopen', [HrPortalController::class, 'reopenPayrollPeriod'])->name('payroll.period.reopen');
        Route::post('/payroll/adjustments', [HrPortalController::class, 'storePayrollAdjustment'])->name('payroll.adjustments.store');
        Route::post('/payroll/slips', [HrPortalController::class, 'generatePayrollSlip'])->name('payroll.slips.store');
        Route::post('/payroll/slips/mass', [HrPortalController::class, 'generatePayrollMass'])->name('payroll.slips.mass');
        Route::post('/payroll/slips/{slip}/paid', [HrPortalController::class, 'markPayrollSlipPaid'])->name('payroll.slips.paid');
        Route::post('/payroll/slips/{slip}/status', [HrPortalController::class, 'updatePayrollSlipStatus'])->name('payroll.slips.status');

        Route::get('/payroll/import', [HrImportController::class, 'page'])->name('payroll.import');
        Route::get('/payroll/import/template/adjustments', [HrImportController::class, 'downloadAdjustmentsTemplate'])->name('payroll.import.template.adjustments');
        Route::get('/payroll/import/template/profiles', [HrImportController::class, 'downloadProfilesTemplate'])->name('payroll.import.template.profiles');
        Route::post('/payroll/import/adjustments', [HrImportController::class, 'importAdjustments'])->name('payroll.import.adjustments');
        Route::post('/payroll/import/profiles', [HrImportController::class, 'importProfiles'])->name('payroll.import.profiles');

        Route::get('/attendance', [HrAttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/history', [HrAttendanceController::class, 'history'])->name('attendance.history');
        Route::post('/attendance/validate', [HrAttendanceController::class, 'validateDay'])->name('attendance.validate');

        Route::get('/leaves', [HrPortalController::class, 'leaves'])->name('leaves.index');
        Route::get('/leaves/create', [HrPortalController::class, 'createLeave'])->name('leaves.create');
        Route::post('/leaves', [HrPortalController::class, 'storeLeave'])->name('leaves.store');
        Route::post('/leaves/{leave}/approve', [HrPortalController::class, 'approveLeave'])->name('leaves.approve');
        Route::post('/leaves/{leave}/reject', [HrPortalController::class, 'rejectLeave'])->name('leaves.reject');
    });

/*
|--------------------------------------------------------------------------
| DRIVER PORTAL
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:portal:driver'])
    ->prefix('driver')
    ->name('driver.')
    ->group(function () {
        Route::get('/dashboard', [DriverPortalController::class, 'dashboard'])->name('dashboard');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');

        Route::get('/carte-itineraire', [DriverPortalController::class, 'routeMap'])->name('route-map');

        Route::get('/runsheet', [DriverPortalController::class, 'currentRunsheet'])->name('runsheets.current');
        Route::get('/runsheets/history', [DriverPortalController::class, 'history'])->name('runsheets.history');
        Route::post('/runsheets/{runsheet}/close', [DriverPortalController::class, 'closeRunsheet'])->name('runsheets.close');
        Route::get('/runsheets/{runsheet}', [DriverPortalController::class, 'showRunsheet'])->name('runsheets.show');
        Route::post('/runsheets/{runsheet}/orders/{order}/status', [DriverPortalController::class, 'updateOrderStatus'])->name('runsheets.orders.status.update');
        Route::post('/runsheets/{runsheet}/orders/{order}/contact', [DriverPortalController::class, 'recordOrderContact'])->name('runsheets.orders.contact.store');
    });

/*
|--------------------------------------------------------------------------
| MAGASINIER PORTAL
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])
    ->prefix('magasinier')
    ->name('magasinier.')
    ->group(function () {
        Route::get('/scan-depot', [\App\Http\Controllers\Magasinier\MagasinierScanController::class, 'index'])
            ->name('scan-depot.index');

        Route::post('/scan-depot', [\App\Http\Controllers\Magasinier\MagasinierScanController::class, 'scan'])
            ->name('scan-depot.scan');
    });

/*
|--------------------------------------------------------------------------
| COMMERCIAL PORTAL
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:portal:commercial'])
    ->prefix('commercial')
    ->name('commercial.')
    ->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Commercial\CommercialController::class, 'dashboard'])->name('dashboard');
        Route::get('/shippers', [\App\Http\Controllers\Commercial\CommercialController::class, 'shippers'])->name('shippers');
        // ⚠️ /create DOIT être avant /{shipper} pour ne pas être capturé comme paramètre
        Route::get('/shippers/create', [\App\Http\Controllers\Commercial\CommercialController::class, 'createShipper'])->name('shippers.create');
        Route::post('/shippers', [\App\Http\Controllers\Commercial\CommercialController::class, 'storeShipper'])->name('shippers.store');
        Route::get('/shippers/{shipper}/edit', [\App\Http\Controllers\Commercial\CommercialController::class, 'editShipper'])->name('shippers.edit');
        Route::put('/shippers/{shipper}', [\App\Http\Controllers\Commercial\CommercialController::class, 'updateShipper'])->name('shippers.update');
        Route::get('/shippers/{shipper}', [\App\Http\Controllers\Commercial\CommercialController::class, 'showShipper'])->name('shippers.show');
        Route::get('/orders', [\App\Http\Controllers\Commercial\CommercialController::class, 'orders'])->name('orders');
        Route::get('/payments', [\App\Http\Controllers\Commercial\CommercialController::class, 'payments'])->name('payments');
        Route::get('/returns', [\App\Http\Controllers\Commercial\CommercialController::class, 'returns'])->name('returns');
        Route::post('/returns/{returnOperation}/receive', [\App\Http\Controllers\Commercial\CommercialController::class, 'receiveReturn'])->name('returns.receive');
        Route::get('/requests', [\App\Http\Controllers\Commercial\CommercialController::class, 'requests'])->name('requests');
        Route::post('/requests/{shipper}/accept', [\App\Http\Controllers\Commercial\CommercialController::class, 'acceptRequest'])->name('requests.accept');
        Route::delete('/requests/{shipper}/reject', [\App\Http\Controllers\Commercial\CommercialController::class, 'rejectRequest'])->name('requests.reject');
        Route::get('/sessions', [\App\Http\Controllers\Commercial\CommercialController::class, 'sessions'])->name('sessions');
    });

require __DIR__ . '/auth.php';
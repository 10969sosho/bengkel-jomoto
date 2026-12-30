<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GlobalStockController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PromoVoucherController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\SaController;
use App\Http\Controllers\ServiceAdditionController;
use App\Http\Controllers\TeknisiController;
use App\Http\Controllers\WorkOrderAdministrationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/ping', fn () => response()->json([
    'status' => 'ok',
    'app' => 'Bengkel Jomoto',
    'timestamp' => now()->toISOString(),
]));

Route::get('/', fn () => redirect()->route('dashboard'));
Route::get('/dashboard', DashboardController::class)->name('dashboard');

Route::middleware('role:sa')->prefix('sa')->name('sa.')->group(function () {
    Route::get('/stok', [GlobalStockController::class, 'index'])->name('stock');
    Route::get('/', [SaController::class, 'index'])->name('index');
    Route::get('/wo/create', [SaController::class, 'create'])->name('create');
    Route::post('/wo', [SaController::class, 'store'])->name('store');
    Route::get('/customers', [SaController::class, 'customers'])->name('customers.index');
    Route::post('/customers', [SaController::class, 'storeCustomer'])->name('customers.store');
    Route::post('/customers/sync-jomoto', [SaController::class, 'syncJomotoCustomers'])->name('customers.syncJomoto');
    Route::get('/customers/{customer}', [SaController::class, 'showCustomer'])->name('customers.show');
    Route::post('/customers/{customer}/vehicles', [SaController::class, 'storeVehicle'])->name('vehicles.store');
    Route::put('/vehicles/{vehicle}', [SaController::class, 'updateVehicle'])->name('vehicles.update');
    Route::get('/payments', [SaController::class, 'payments'])->name('payments.index');
    Route::post('/payments/{invoice}/pay', [InvoiceController::class, 'pay'])->name('payments.pay');
    Route::get('/wo/{serviceOrder}', [SaController::class, 'show'])->name('show');
    Route::get('/wo/{serviceOrder}/work-timer', [SaController::class, 'workTimer'])->name('workTimer');
    Route::post('/wo/{serviceOrder}/assign', [SaController::class, 'assign'])->name('assign');
    Route::post('/wo/{serviceOrder}/estimate', [SaController::class, 'estimate'])->name('estimate');
    Route::post('/wo/{serviceOrder}/approve', [SaController::class, 'approve'])->name('approve');
    Route::post('/wo/{serviceOrder}/additions/{addition}/review', [ServiceAdditionController::class, 'review'])->name('additions.review');
    Route::post('/wo/{serviceOrder}/final-check', [SaController::class, 'finalCheck'])->name('finalCheck');
    Route::post('/wo/{serviceOrder}/confirm', [SaController::class, 'confirmResult'])->name('confirm');
    Route::get('/bookings/{booking}', [SaController::class, 'showBooking'])->name('bookings.show');
    Route::get('/checkin', [SaController::class, 'createCheckin'])->name('checkin.create');
    Route::post('/checkin', [SaController::class, 'storeCheckin'])->name('checkin.store');
    Route::get('/wo/{serviceOrder}/print-checkin', [SaController::class, 'printCheckin'])->name('print.checkin');
    Route::post('/wo/{serviceOrder}/spk', [SaController::class, 'issueSpk'])->name('spk.issue');
    Route::get('/wo/{serviceOrder}/print-spk', [SaController::class, 'printSpk'])->name('print.spk');
    Route::post('/wo/{serviceOrder}/invoice', [SaController::class, 'issueInvoice'])->name('invoice');
    Route::get('/wo/{serviceOrder}/print-estimate', [SaController::class, 'printEstimate'])->name('print.estimate');
    Route::post('/invoices/{invoice}/pay', [InvoiceController::class, 'pay'])->name('invoices.pay');
});

Route::middleware('role:teknisi')->prefix('teknisi')->name('teknisi.')->group(function () {
    Route::get('/', [TeknisiController::class, 'index'])->name('index');
    Route::get('/semua-tugas', [TeknisiController::class, 'history'])->name('history');
    Route::get('/wo/{serviceOrder}/inspect', [TeknisiController::class, 'inspect'])->name('inspect');
    Route::post('/wo/{serviceOrder}/inspect', [TeknisiController::class, 'saveInspection'])->name('inspect.save');
    Route::post('/wo/{serviceOrder}/confirm-inspection', [TeknisiController::class, 'confirmInspection'])->name('confirmInspection');
    Route::post('/wo/{serviceOrder}/timer', [TeknisiController::class, 'timer'])->name('timer');
    Route::post('/wo/{serviceOrder}/additions/{addition}/complete', [ServiceAdditionController::class, 'complete'])->name('additions.complete');
    Route::post('/wo/{serviceOrder}/complete', [TeknisiController::class, 'complete'])->name('complete');
});

Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
    Route::get('/', [CustomerController::class, 'index'])->name('index');
    Route::patch('/service-orders/{serviceOrder}/rating', [RatingController::class, 'update'])->name('rating');
    Route::get('/vehicles', [CustomerController::class, 'vehicles'])->name('vehicles');
    Route::get('/booking/create', [CustomerController::class, 'createBooking'])->name('booking.create');
    Route::post('/vehicles', [CustomerController::class, 'storeVehicle'])->name('vehicles.store');
    Route::patch('/vehicles/{vehicle}/chassis', [CustomerController::class, 'updateChassis'])->name('vehicles.chassis');
    Route::post('/service-orders', [CustomerController::class, 'storeOrder'])->name('orders.store');
    Route::get('/service-orders/{serviceOrder}/estimate', [CustomerController::class, 'showEstimate'])->name('orders.estimate');
    Route::post('/service-orders/{serviceOrder}/additions', [ServiceAdditionController::class, 'store'])->name('additions.store');
    Route::post('/service-orders/{serviceOrder}/approve', [CustomerController::class, 'approveEstimate'])->name('orders.approve');
    Route::post('/service-orders/{serviceOrder}/confirm', [CustomerController::class, 'confirmResult'])->name('orders.confirm');
});

Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::post('/invoices/{invoice}/settlement', [InvoiceController::class, 'settle'])->name('settle');
    Route::get('/ratings', [RatingController::class, 'index'])->name('ratings');
    Route::get('/motor-types', [AdminController::class, 'motorTypes'])->name('motorTypes');
    Route::patch('/motor-types/{motorType}', [AdminController::class, 'updateMotorType'])->name('motorTypes.update');
    Route::get('/wo-arsip', [WorkOrderAdministrationController::class, 'archive'])->name('workOrder.archive');
    Route::post('/wo-arsip/{serviceOrder}/restore', [WorkOrderAdministrationController::class, 'restore'])->name('workOrder.restore');
    Route::delete('/wo/{serviceOrder}', [WorkOrderAdministrationController::class, 'destroy'])->name('workOrder.destroy');
    Route::post('/wo/{serviceOrder}/cancel', [WorkOrderAdministrationController::class, 'cancel'])->name('workOrder.cancel');
    Route::get('/wo/{serviceOrder}', [AdminController::class, 'workOrder'])->name('workOrder');
    Route::get('/wo/{serviceOrder}/invoice', [AdminController::class, 'downloadInvoice'])->name('downloadInvoice');
    Route::get('/customers', [AdminController::class, 'customers'])->name('customers');
    Route::get('/customers/{customer}', [AdminController::class, 'customer'])->name('customer');
    Route::patch('/customers/{customer}', [AdminController::class, 'updateContact'])->name('customer.update');
    Route::get('/stok', [GlobalStockController::class, 'index'])->name('stock');
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::get('/promo', [PromoVoucherController::class, 'index'])->name('promo.index');
    Route::post('/promo', [PromoVoucherController::class, 'store'])->name('promo.store');
    Route::get('/pricelist', [AdminController::class, 'pricelist'])->name('pricelist');
    Route::post('/pricelist', [AdminController::class, 'storePricelist'])->name('pricelist.store');
    Route::put('/pricelist/{pricelist}', [AdminController::class, 'updatePricelist'])->name('pricelist.update');
    Route::delete('/pricelist/{pricelist}', [AdminController::class, 'destroyPricelist'])->name('pricelist.destroy');

    Route::get('/sub-materials', [AdminController::class, 'subMaterials'])->name('subMaterials');
    Route::post('/sub-materials', [AdminController::class, 'storeSubMaterial'])->name('subMaterials.store');
    Route::put('/sub-materials/{subMaterial}', [AdminController::class, 'updateSubMaterial'])->name('subMaterials.update');
    Route::delete('/sub-materials/{subMaterial}', [AdminController::class, 'destroySubMaterial'])->name('subMaterials.destroy');

    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
});

Route::get('/api-docs', fn () => view('api-docs'))
    ->middleware('role:admin,sa')->name('api-docs');

Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])
    ->middleware('role:admin,sa,customer')->name('invoices.print');

Route::post('/invoices/{invoice}/close-free', [InvoiceController::class, 'closeFree'])->middleware('role:sa,teknisi')->name('invoices.close-free');

Route::match(['get', 'post'], '/invoices/{invoice}/qris', [InvoiceController::class, 'qr'])->middleware(['role:sa,teknisi', 'throttle:40,1'])->name('invoices.qris');

<?php

use App\Http\Controllers\Billing\DocumentController;
use App\Http\Controllers\Billing\ObligationController;
use App\Http\Controllers\Billing\PaymentAttachmentController;
use App\Http\Controllers\Billing\PaymentController;
use App\Http\Controllers\Billing\PaymentMethodController;
use App\Http\Controllers\Billing\PaymentStateController;
use App\Http\Controllers\Billing\SummaryController;
use App\Models\Payment;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pagos y facturación
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Exige facturacion.ver; cada acción se autoriza
| además con su policy. Solo se puede quitar un comprobante, y solo mientras
| el pago está pendiente.
|
*/

Route::middleware('can:viewAny,'.Payment::class)
    ->prefix('facturacion')
    ->name('billing.')
    ->group(function () {
        Route::get('/', SummaryController::class)->name('index');

        Route::get('cuentas', [ObligationController::class, 'index'])->name('obligations.index');
        Route::get('cuentas/nueva', [ObligationController::class, 'create'])->name('obligations.create');
        Route::post('cuentas', [ObligationController::class, 'store'])->name('obligations.store');
        Route::get('cuentas/{obligation}', [ObligationController::class, 'show'])->name('obligations.show');
        Route::put('cuentas/{obligation}', [ObligationController::class, 'update'])->name('obligations.update');
        Route::post('cuentas/{obligation}/cancelar', [ObligationController::class, 'cancel'])->name('obligations.cancel');

        Route::get('pagos', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('pagos/nuevo', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('pagos', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('pagos/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('pagos/{payment}/editar', [PaymentController::class, 'edit'])->name('payments.edit');
        Route::put('pagos/{payment}', [PaymentController::class, 'update'])->name('payments.update');

        Route::post('pagos/{payment}/confirmar', [PaymentStateController::class, 'confirm'])->name('payments.confirm');
        Route::post('pagos/{payment}/rechazar', [PaymentStateController::class, 'reject'])->name('payments.reject');
        Route::post('pagos/{payment}/saldo', [PaymentStateController::class, 'applyCredit'])->name('payments.credit');
        Route::middleware('throttle:6,1')->group(function () {
            Route::post('pagos/{payment}/anular', [PaymentStateController::class, 'void'])->name('payments.void');
            Route::post('pagos/{payment}/reembolsar', [PaymentStateController::class, 'refund'])->name('payments.refund');
        });

        Route::scopeBindings()->prefix('pagos/{payment}/comprobantes')->name('payments.attachments.')->group(function () {
            Route::post('/', [PaymentAttachmentController::class, 'store'])->middleware('throttle:30,1')->name('store');
            Route::get('{attachment}', [PaymentAttachmentController::class, 'show'])->name('show');
            Route::delete('{attachment}', [PaymentAttachmentController::class, 'destroy'])->name('destroy');
        });

        Route::post('cuentas/{obligation}/proforma', [DocumentController::class, 'storeProforma'])->name('documents.proforma');
        Route::post('pagos/{payment}/recibo', [DocumentController::class, 'storeReceipt'])->name('documents.receipt');
        Route::prefix('documentos')->name('documents.')->group(function () {
            Route::get('/', [DocumentController::class, 'index'])->name('index');
            Route::get('facturas/nueva', [DocumentController::class, 'createInvoice'])->name('invoices.create');
            Route::post('facturas', [DocumentController::class, 'storeInvoice'])->name('invoices.store');
            Route::put('emisor', [DocumentController::class, 'updateIssuer'])->name('issuer');
            Route::get('{document}', [DocumentController::class, 'show'])->name('show');
            Route::get('{document}/archivo', [DocumentController::class, 'file'])->middleware('throttle:60,1')->name('file');
            Route::post('{document}/archivo', [DocumentController::class, 'attach'])->middleware('throttle:30,1')->name('attach');
            Route::post('{document}/anular', [DocumentController::class, 'void'])->name('void');
        });

        Route::get('metodos', [PaymentMethodController::class, 'index'])->name('methods.index');
        Route::post('metodos', [PaymentMethodController::class, 'store'])->name('methods.store');
        Route::post('metodos/habituales', [PaymentMethodController::class, 'storeDefaults'])->name('methods.defaults');
        Route::put('metodos/{method}', [PaymentMethodController::class, 'update'])->name('methods.update');
        Route::patch('metodos/{method}/activo', [PaymentMethodController::class, 'toggle'])->name('methods.toggle');
    });

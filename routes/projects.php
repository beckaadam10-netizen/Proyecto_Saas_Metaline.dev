<?php

use App\Http\Controllers\Projects\DeliverableController;
use App\Http\Controllers\Projects\DeploymentController;
use App\Http\Controllers\Projects\MaintenanceController;
use App\Http\Controllers\Projects\MilestoneController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Projects\QuotationController;
use App\Http\Controllers\Projects\TicketController;
use App\Http\Controllers\Projects\WorkController;
use App\Models\CustomProject;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sistemas a la medida
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Cada acción se autoriza además con
| la policy del proyecto, la cotización, el contrato o el ticket.
|
*/

Route::middleware('can:viewAny,'.CustomProject::class)
    ->prefix('sistemas')
    ->name('projects.')
    ->group(function () {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('nuevo', [ProjectController::class, 'create'])->name('create');
        Route::post('/', [ProjectController::class, 'store'])->name('store');
        Route::prefix('cotizaciones')->name('quotations.')->group(function () {
            Route::get('/', [QuotationController::class, 'index'])->name('index');
            Route::get('nueva', [QuotationController::class, 'create'])->name('create');
            Route::post('/', [QuotationController::class, 'store'])->name('store');
            Route::get('{quotation}', [QuotationController::class, 'show'])->name('show');
            Route::get('{quotation}/editar', [QuotationController::class, 'edit'])->name('edit');
            Route::put('{quotation}', [QuotationController::class, 'update'])->name('update');
            Route::delete('{quotation}', [QuotationController::class, 'destroy'])->name('destroy');
            Route::get('{quotation}/pdf', [QuotationController::class, 'file'])->middleware('throttle:60,1')->name('file');
            Route::post('{quotation}/enviar', [QuotationController::class, 'send'])->name('send');
            Route::post('{quotation}/revisar', [QuotationController::class, 'revise'])->name('revise');
            Route::post('{quotation}/aprobar', [QuotationController::class, 'approve'])->name('approve');
            Route::post('{quotation}/rechazar', [QuotationController::class, 'reject'])->name('reject');
            Route::post('{quotation}/convertir', [QuotationController::class, 'convert'])->name('convert');
        });

        Route::prefix('mantenimiento')->name('maintenance.')->group(function () {
            Route::get('/', [MaintenanceController::class, 'index'])->name('index');
            Route::post('/', [MaintenanceController::class, 'store'])->name('store');
            Route::get('{contract}', [MaintenanceController::class, 'show'])->name('show');
            Route::put('{contract}', [MaintenanceController::class, 'update'])->name('update');
            Route::post('{contract}/renovar', [MaintenanceController::class, 'renew'])->name('renew');
            Route::post('{contract}/cancelar', [MaintenanceController::class, 'cancel'])->name('cancel');
            Route::post('{contract}/cuotas', [MaintenanceController::class, 'charge'])->name('charge');
        });

        Route::prefix('soporte')->name('tickets.')->group(function () {
            Route::get('/', [TicketController::class, 'index'])->name('index');
            Route::post('/', [TicketController::class, 'store'])->name('store');
            Route::get('{ticket}', [TicketController::class, 'show'])->name('show');
            Route::put('{ticket}', [TicketController::class, 'update'])->name('update');
            Route::post('{ticket}/estado', [TicketController::class, 'updateStatus'])->name('status');
        });

        Route::get('{project}', [ProjectController::class, 'show'])->name('show');
        Route::get('{project}/editar', [ProjectController::class, 'edit'])->name('edit');
        Route::put('{project}', [ProjectController::class, 'update'])->name('update');
        Route::post('{project}/estado', [ProjectController::class, 'updateStatus'])->name('status');
        Route::scopeBindings()->prefix('{project}/cobros')->name('milestones.')->group(function () {
            Route::post('/', [MilestoneController::class, 'store'])->name('store');
            Route::post('plan', [MilestoneController::class, 'preset'])->name('preset');
            Route::post('vincular', [MilestoneController::class, 'link'])->name('link');
            Route::put('{milestone}', [MilestoneController::class, 'update'])->name('update');
            Route::delete('{milestone}', [MilestoneController::class, 'destroy'])->name('destroy');
            Route::post('{milestone}/generar', [MilestoneController::class, 'charge'])->name('charge');
        });
        Route::scopeBindings()->prefix('{project}')->group(function () {
            Route::post('requerimientos', [WorkController::class, 'storeRequirement'])->name('requirements.store');
            Route::post('requerimientos/cotizacion', [WorkController::class, 'importRequirements'])->name('requirements.import');
            Route::put('requerimientos/{requirement}', [WorkController::class, 'updateRequirement'])->name('requirements.update');
            Route::delete('requerimientos/{requirement}', [WorkController::class, 'destroyRequirement'])->name('requirements.destroy');

            Route::post('etapas', [WorkController::class, 'storeStage'])->name('stages.store');
            Route::post('etapas/habituales', [WorkController::class, 'defaultStages'])->name('stages.defaults');
            Route::put('etapas/{stage}', [WorkController::class, 'updateStage'])->name('stages.update');
            Route::patch('etapas/{stage}/mover', [WorkController::class, 'moveStage'])->name('stages.move');
            Route::delete('etapas/{stage}', [WorkController::class, 'destroyStage'])->name('stages.destroy');

            Route::post('tareas', [WorkController::class, 'storeTask'])->name('tasks.store');
            Route::put('tareas/{task}', [WorkController::class, 'updateTask'])->name('tasks.update');
            Route::patch('tareas/{task}/terminar', [WorkController::class, 'finishTask'])->name('tasks.finish');
            Route::delete('tareas/{task}', [WorkController::class, 'destroyTask'])->name('tasks.destroy');

            Route::post('instalaciones', [DeploymentController::class, 'store'])->name('deployments.store');
            Route::put('instalaciones/{deployment}', [DeploymentController::class, 'update'])->name('deployments.update');

            Route::post('entregables', [DeliverableController::class, 'store'])->name('deliverables.store');
            Route::put('entregables/{deliverable}', [DeliverableController::class, 'update'])->name('deliverables.update');
            Route::delete('entregables/{deliverable}', [DeliverableController::class, 'destroy'])->name('deliverables.destroy');
            Route::post('entregables/{deliverable}/versiones', [DeliverableController::class, 'storeVersion'])->middleware('throttle:30,1')->name('versions.store');
            Route::post('versiones/{version}/respuesta', [DeliverableController::class, 'decide'])->name('versions.decide');
            Route::delete('versiones/{version}', [DeliverableController::class, 'destroyVersion'])->name('versions.destroy');
            Route::post('versiones/{version}/archivos', [DeliverableController::class, 'storeFile'])->middleware('throttle:30,1')->name('files.store');
            Route::get('versiones/{version}/archivos/{attachment}', [DeliverableController::class, 'showFile'])->name('files.show');
            Route::delete('versiones/{version}/archivos/{attachment}', [DeliverableController::class, 'destroyFile'])->name('files.destroy');
        });
        Route::post('{project}/archivar', [ProjectController::class, 'archive'])->name('archive');
        Route::post('{project}/desarchivar', [ProjectController::class, 'restore'])->name('restore');
        Route::delete('{project}', [ProjectController::class, 'destroy'])->middleware('throttle:6,1')->name('destroy');
    });

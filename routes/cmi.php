<?php

use App\Http\Controllers\KpiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('/admin/cmi/indicadores', [KpiController::class, 'index'])->name('cmi.indicators.index');
    Route::get('/admin/cmi/portafolio/exportar/{format}', [KpiController::class, 'exportPortfolio'])->whereIn('format', ['pdf', 'xlsx'])->name('cmi.portfolio.export');
    Route::post('/admin/cmi/indicadores', [KpiController::class, 'storeDefinition'])->name('cmi.indicators.store');
    Route::patch('/admin/cmi/indicadores/{definition}', [KpiController::class, 'updateDefinition'])->name('cmi.indicators.update');
    Route::get('/proyectos/{project}/cmi-completo', [KpiController::class, 'showProject'])->name('projects.cmi.full');
    Route::get('/proyectos/{project}/cmi-completo/exportar/{format}', [KpiController::class, 'exportProject'])->whereIn('format', ['pdf', 'xlsx'])->name('projects.cmi.export');
    Route::post('/proyectos/{project}/cmi/encuestas-sponsor', [KpiController::class, 'recordSponsorSurvey'])->name('projects.cmi.surveys.store');
    Route::post('/proyectos/{project}/cmi/capacitaciones', [KpiController::class, 'recordTraining'])->name('projects.cmi.trainings.store');
    Route::post('/proyectos/{project}/cmi/bajas-equipo', [KpiController::class, 'recordDeparture'])->name('projects.cmi.departures.store');
    Route::post('/proyectos/{project}/cmi/instantaneas', [KpiController::class, 'snapshot'])->name('projects.cmi.snapshots.store');
});

<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\PhaseTemplateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\PhaseTransitionController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\ProjectCharterController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectDeliverableController;
use App\Http\Controllers\ScorecardController;
use App\Http\Controllers\StakeholderController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

// Spec 001 · estado y spec 011 · métricas (públicas; /metrics admite token opcional)
Route::get('/estado', StatusController::class)->name('status');
Route::get('/metrics', MetricsController::class)->name('metrics');

// Spec 002 · autenticación
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('/recuperar-contrasena', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recuperar-contrasena', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer-contrasena', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    // Spec 003 · portafolio y motor de fases
    Route::resource('proyectos', ProjectController::class)
        ->parameters(['proyectos' => 'project'])
        ->except(['destroy'])
        ->names('projects');
    Route::get('/proyectos/{project}/cmi', ScorecardController::class)->name('projects.scorecard');
    Route::patch('/proyectos/{project}/entregables/{key}', [ProjectDeliverableController::class, 'update'])
        ->name('projects.deliverables.update');
    Route::post('/proyectos/{project}/paso-de-fase', [PhaseTransitionController::class, 'store'])
        ->name('projects.transitions.store');
    Route::post('/proyectos/{project}/paso-de-fase/decision', [PhaseTransitionController::class, 'decide'])
        ->name('projects.transitions.decide');

    // Spec 004 · fase de Inicio (acta de constitución e interesados)
    Route::post('/proyectos/{project}/acta', [ProjectCharterController::class, 'store'])
        ->name('projects.charter.store');
    Route::post('/proyectos/{project}/acta/enviar', [ProjectCharterController::class, 'submit'])
        ->name('projects.charter.submit');
    Route::post('/proyectos/{project}/acta/aprobar', [ProjectCharterController::class, 'approve'])
        ->name('projects.charter.approve');
    Route::post('/proyectos/{project}/acta/rechazar', [ProjectCharterController::class, 'reject'])
        ->name('projects.charter.reject');
    Route::post('/proyectos/{project}/interesados', [StakeholderController::class, 'store'])
        ->name('projects.stakeholders.store');
    Route::patch('/proyectos/{project}/interesados/{stakeholder}', [StakeholderController::class, 'update'])
        ->name('projects.stakeholders.update');
    Route::delete('/proyectos/{project}/interesados/{stakeholder}', [StakeholderController::class, 'destroy'])
        ->name('projects.stakeholders.destroy');

    // Spec 006 · fase de Planificación (entrega 1: enfoque, EDT/backlog y cronograma)
    Route::post('/proyectos/{project}/planificacion/enfoque', [PlanningController::class, 'storeApproach'])
        ->name('projects.planning.approach.store');
    Route::post('/proyectos/{project}/planificacion/edt', [PlanningController::class, 'storeWbs'])
        ->name('projects.planning.wbs.store');
    Route::delete('/proyectos/{project}/planificacion/edt/{wbsItem}', [PlanningController::class, 'destroyWbs'])
        ->name('projects.planning.wbs.destroy');
    Route::post('/proyectos/{project}/planificacion/backlog', [PlanningController::class, 'storeBacklog'])
        ->name('projects.planning.backlog.store');
    Route::delete('/proyectos/{project}/planificacion/backlog/{backlogItem}', [PlanningController::class, 'destroyBacklog'])
        ->name('projects.planning.backlog.destroy');
    Route::post('/proyectos/{project}/planificacion/actividades', [PlanningController::class, 'storeActivity'])
        ->name('projects.planning.activities.store');
    Route::patch('/proyectos/{project}/planificacion/actividades/{activity}', [PlanningController::class, 'updateActivity'])
        ->name('projects.planning.activities.update');
    Route::delete('/proyectos/{project}/planificacion/actividades/{activity}', [PlanningController::class, 'destroyActivity'])
        ->name('projects.planning.activities.destroy');
    Route::post('/proyectos/{project}/planificacion/presupuesto', [PlanningController::class, 'storeBudget'])
        ->name('projects.planning.budget.store');
    Route::delete('/proyectos/{project}/planificacion/presupuesto/{budgetItem}', [PlanningController::class, 'destroyBudget'])
        ->name('projects.planning.budget.destroy');
    Route::post('/proyectos/{project}/planificacion/lineas-base/aprobar', [PlanningController::class, 'approveBaseline'])
        ->name('projects.planning.baselines.approve');

    // Spec 002 y 003 · administración (solo Superadmin)
    Route::prefix('admin')->name('admin.')->middleware('role:superadmin')->group(function () {
        Route::resource('usuarios', UserController::class)
            ->parameters(['usuarios' => 'user'])
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->names('users');
        Route::get('/auditoria', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/plantillas-de-fase', [PhaseTemplateController::class, 'index'])->name('phase-templates.index');
        Route::post('/plantillas-de-fase', [PhaseTemplateController::class, 'store'])->name('phase-templates.store');
        Route::patch('/plantillas-de-fase/{phaseTemplate}', [PhaseTemplateController::class, 'update'])->name('phase-templates.update');
        Route::delete('/plantillas-de-fase/{phaseTemplate}', [PhaseTemplateController::class, 'destroy'])->name('phase-templates.destroy');
    });
});

<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\PhaseTemplateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\ClosureController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvmHistoryController;
use App\Http\Controllers\ExecutionController;
use App\Http\Controllers\LessonLearnedController;
use App\Http\Controllers\LessonRepositoryController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\PhaseTransitionController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\PlanningRegisterController;
use App\Http\Controllers\ProjectCharterController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectDeliverableController;
use App\Http\Controllers\RiskController;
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
    Route::middleware('phase:inicio')->group(function () {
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
    });

    // Spec 006 · fase de Planificación
    Route::middleware('phase:planificacion')->group(function () {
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

        // Entrega 3: equipo, RACI, riesgos, comunicaciones y calidad (editables tras la línea base)
        Route::post('/proyectos/{project}/planificacion/raci', [PlanningRegisterController::class, 'storeRaci'])
            ->name('projects.planning.raci.store');
        Route::delete('/proyectos/{project}/planificacion/raci/{raciAssignment}', [PlanningRegisterController::class, 'destroyRaci'])
            ->name('projects.planning.raci.destroy');
        Route::post('/proyectos/{project}/planificacion/riesgos', [PlanningRegisterController::class, 'storeRisk'])
            ->name('projects.planning.risks.store');
        Route::patch('/proyectos/{project}/planificacion/riesgos/{risk}', [PlanningRegisterController::class, 'updateRisk'])
            ->name('projects.planning.risks.update');
        Route::delete('/proyectos/{project}/planificacion/riesgos/{risk}', [PlanningRegisterController::class, 'destroyRisk'])
            ->name('projects.planning.risks.destroy');
        Route::post('/proyectos/{project}/planificacion/comunicaciones', [PlanningRegisterController::class, 'storeCommunication'])
            ->name('projects.planning.communications.store');
        Route::delete('/proyectos/{project}/planificacion/comunicaciones/{communicationItem}', [PlanningRegisterController::class, 'destroyCommunication'])
            ->name('projects.planning.communications.destroy');
        Route::post('/proyectos/{project}/planificacion/calidad', [PlanningRegisterController::class, 'storeQuality'])
            ->name('projects.planning.quality.store');
        Route::delete('/proyectos/{project}/planificacion/calidad/{qualityCriterion}', [PlanningRegisterController::class, 'destroyQuality'])
            ->name('projects.planning.quality.destroy');
    });

    // Spec 007 · fase de Ejecución
    Route::middleware('phase:ejecucion')->group(function () {
        Route::post('/proyectos/{project}/ejecucion/tareas/sincronizar-linea-base', [ExecutionController::class, 'syncBaselineTasks'])
            ->name('projects.execution.tasks.sync-baseline');
        Route::post('/proyectos/{project}/ejecucion/tareas', [ExecutionController::class, 'storeTask'])
            ->name('projects.execution.tasks.store');
        Route::patch('/proyectos/{project}/ejecucion/tareas/{task}', [ExecutionController::class, 'updateTask'])
            ->name('projects.execution.tasks.update');
        Route::post('/proyectos/{project}/ejecucion/horas', [ExecutionController::class, 'storeTimeEntry'])
            ->name('projects.execution.time-entries.store');
        Route::post('/proyectos/{project}/ejecucion/costos-directos', [ExecutionController::class, 'storeDirectCost'])
            ->name('projects.execution.direct-costs.store');
        Route::post('/proyectos/{project}/ejecucion/incidentes', [ExecutionController::class, 'storeIncident'])
            ->name('projects.execution.incidents.store');
        Route::patch('/proyectos/{project}/ejecucion/incidentes/{incident}', [ExecutionController::class, 'updateIncident'])
            ->name('projects.execution.incidents.update');
        Route::post('/proyectos/{project}/ejecucion/entregables-cliente', [ExecutionController::class, 'storeClientDeliverable'])
            ->name('projects.execution.client-deliverables.store');
        Route::post('/proyectos/{project}/ejecucion/entregables-cliente/{clientDeliverable}/presentar', [ExecutionController::class, 'presentClientDeliverable'])
            ->name('projects.execution.client-deliverables.present');
        Route::post('/proyectos/{project}/ejecucion/entregables-cliente/{clientDeliverable}/aceptar', [ExecutionController::class, 'acceptClientDeliverable'])
            ->name('projects.execution.client-deliverables.accept');
        Route::post('/proyectos/{project}/ejecucion/entregables-cliente/{clientDeliverable}/rechazar', [ExecutionController::class, 'rejectClientDeliverable'])
            ->name('projects.execution.client-deliverables.reject');
    });

    // Spec 006 y 007 · el equipo se arma en Planificación (RACI) y se amplía en Ejecución (tarifas para el AC)
    Route::post('/proyectos/{project}/ejecucion/equipo', [ExecutionController::class, 'storeTeamMember'])
        ->middleware('phase:planificacion,ejecucion')
        ->name('projects.execution.team-members.store');

    // Spec 008 · Seguimiento y control. Las consultas siempre están disponibles; los registros,
    // desde Ejecución (el EVM se usa desde Ejecución y sus entregables son de Seguimiento y control).
    Route::get('/proyectos/{project}/seguimiento-control/evm', [EvmHistoryController::class, 'index'])
        ->name('projects.evm.history');
    Route::get('/proyectos/{project}/seguimiento-control/cambios', [ChangeRequestController::class, 'index'])
        ->name('projects.changes.index');
    Route::get('/proyectos/{project}/seguimiento-control/riesgos', [RiskController::class, 'index'])
        ->name('projects.risks.index');
    Route::get('/proyectos/{project}/seguimiento-control/lecciones', [LessonLearnedController::class, 'index'])
        ->name('projects.lessons.index');
    Route::middleware('phase:ejecucion,seguimiento_control')->group(function () {
        Route::post('/proyectos/{project}/seguimiento-control/evm', [EvmHistoryController::class, 'store'])
            ->name('projects.evm.store');
        Route::post('/proyectos/{project}/seguimiento-control/cambios', [ChangeRequestController::class, 'store'])
            ->name('projects.changes.store');
        Route::post('/proyectos/{project}/seguimiento-control/cambios/{changeRequest}/aprobar', [ChangeRequestController::class, 'approve'])
            ->name('projects.changes.approve');
        Route::post('/proyectos/{project}/seguimiento-control/cambios/{changeRequest}/rechazar', [ChangeRequestController::class, 'reject'])
            ->name('projects.changes.reject');
        Route::post('/proyectos/{project}/seguimiento-control/riesgos', [RiskController::class, 'store'])
            ->name('projects.risks.store');
        Route::patch('/proyectos/{project}/seguimiento-control/riesgos/{risk}', [RiskController::class, 'updateStatus'])
            ->name('projects.risks.status.update');
        Route::post('/proyectos/{project}/seguimiento-control/lecciones', [LessonLearnedController::class, 'store'])
            ->name('projects.lessons.store');
    });

    // Spec 009 · fase de Cierre y repositorio de lecciones del portafolio
    Route::post('/proyectos/{project}/cierre/aceptacion-formal', [ClosureController::class, 'confirmFormalAcceptance'])
        ->middleware('phase:cierre')
        ->name('projects.closure.formal-acceptance');
    Route::post('/proyectos/{project}/cierre/informe-final', [ClosureController::class, 'storeFinalReport'])
        ->middleware('phase:cierre')
        ->name('projects.closure.final-report.store');
    Route::get('/proyectos/{project}/cierre/informe-final.pdf', [ClosureController::class, 'downloadFinalReportPdf'])
        ->name('projects.closure.final-report.pdf');
    Route::post('/proyectos/{project}/cierre/lecciones', [ClosureController::class, 'storeConsolidatedLesson'])
        ->middleware('phase:cierre')
        ->name('projects.closure.lessons.store');
    Route::post('/proyectos/{project}/cierre/solicitar', [ClosureController::class, 'requestClosure'])
        ->middleware('phase:cierre')
        ->name('projects.closure.request');
    Route::post('/proyectos/{project}/cierre/decision', [ClosureController::class, 'decideClosure'])
        ->name('projects.closure.decide');
    Route::get('/lecciones-aprendidas', LessonRepositoryController::class)
        ->name('lessons.repository');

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

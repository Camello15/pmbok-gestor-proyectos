<?php

namespace App\Http\Middleware;

use App\Enums\Phase;
use App\Models\Project;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo deja registrar artefactos de una fase mientras el proyecto está en esa fase
 * (uso en rutas: ->middleware('phase:planificacion')). Evita, por ejemplo, crear una EDT
 * o un incidente en un proyecto que sigue en Inicio, lo que además marcaría entregables
 * de fases futuras.
 *
 * Si el usuario no puede gestionar el proyecto deja pasar la petición, para que el
 * controlador responda 403 como siempre. Las lecturas (GET) no se restringen.
 */
class EnsureProjectPhase
{
    public function handle(Request $request, Closure $next, string ...$phases): Response
    {
        $project = $request->route('project');

        if (! $project instanceof Project || $request->isMethodSafe() || ! ($request->user()?->can('manage', $project) ?? false)) {
            return $next($request);
        }

        $current = $project->current_phase;
        if (in_array($current->value, $phases, true)) {
            return $next($request);
        }

        $allowed = implode(' o ', array_map(fn (string $p) => Phase::from($p)->label(), $phases));

        return redirect()->route('projects.show', $project)->withErrors([
            'phase' => "Esta acción corresponde a la fase de {$allowed}, y el proyecto está en {$current->label()}.",
        ]);
    }
}

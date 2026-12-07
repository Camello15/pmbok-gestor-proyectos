<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Aislamiento por proyecto (principio II de la constitución).
 *
 * - Superadmin: crea proyectos, asigna gerente, ve todo en modo lectura y aprueba pasos de fase.
 * - Gerente: gestiona solo los proyectos asignados.
 *
 * Las specs 004-009 deben usar la habilidad "manage" para cualquier escritura en un proyecto.
 */
class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->active;
    }

    public function view(User $user, Project $project): bool
    {
        return $user->isSuperadmin() || $this->owns($user, $project);
    }

    public function create(User $user): bool
    {
        return $user->isSuperadmin();
    }

    /** Editar los datos generales y reasignar el gerente (solo la PMO). */
    public function update(User $user, Project $project): bool
    {
        return $user->isSuperadmin() && ! $project->isReadOnly();
    }

    /** Gestionar el contenido del proyecto: entregables, artefactos de cada fase, etc. */
    public function manage(User $user, Project $project): bool
    {
        return $this->owns($user, $project) && ! $project->isReadOnly();
    }

    public function requestAdvance(User $user, Project $project): bool
    {
        return $this->manage($user, $project);
    }

    public function decideAdvance(User $user, Project $project): bool
    {
        return $user->isSuperadmin() && ! $project->isReadOnly();
    }

    private function owns(User $user, Project $project): bool
    {
        return $user->isGerente() && $project->manager_id === (string) $user->getKey();
    }
}

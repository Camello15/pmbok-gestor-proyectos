<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Bitácora de auditoría (spec 002). Todas las specs registran sus acciones aquí.
 *
 * Uso: app(AuditService::class)->record('acta.aprobada', $project, $antes, $despues);
 */
class AuditService
{
    /** Campos que nunca se guardan en la bitácora. */
    private const HIDDEN = ['password', 'remember_token'];

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function record(
        string $action,
        ?Model $entity = null,
        array $old = [],
        array $new = [],
        ?User $actor = null,
        ?string $projectId = null,
    ): AuditLog {
        $actor ??= Auth::user();

        if ($projectId === null && $entity instanceof Project) {
            $projectId = (string) $entity->getKey();
        }

        return AuditLog::create([
            'user_id' => $actor ? (string) $actor->getKey() : null,
            'user_name' => $actor?->name,
            'action' => $action,
            'entity_type' => $entity ? class_basename($entity) : null,
            'entity_id' => $entity ? (string) $entity->getKey() : null,
            'project_id' => $projectId,
            'old_values' => $this->clean($old),
            'new_values' => $this->clean($new),
            'ip' => Request::ip(),
        ]);
    }

    /**
     * Devuelve solo los campos que cambiaron entre $old y $new, en ambos sentidos.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function diff(array $old, array $new): array
    {
        $before = [];
        $after = [];
        foreach ($new as $key => $value) {
            if (($old[$key] ?? null) != $value) {
                $before[$key] = $old[$key] ?? null;
                $after[$key] = $value;
            }
        }

        return [$before, $after];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function clean(array $values): array
    {
        $out = [];
        foreach ($values as $key => $value) {
            if (in_array($key, self::HIDDEN, true)) {
                continue;
            }
            $out[$key] = $value instanceof \BackedEnum ? $value->value : $value;
        }

        return $out;
    }
}

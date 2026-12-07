<?php

namespace App\Models;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Proyecto del portafolio (spec 003).
 *
 * Subdocumentos embebidos (sin cast, se guardan como BSON nativo):
 *  - deliverables: lista de entregables por fase (ver PhaseTemplate::toDeliverable()).
 *  - transitions:  historial de solicitudes de paso de fase.
 *  - phase_history: fecha de inicio y fin de cada fase.
 *
 * @property string $id
 * @property string $code
 * @property string $name
 * @property ?string $description
 * @property string $manager_id
 * @property ProjectStatus $status
 * @property Phase $current_phase
 * @property ?string $start_date
 * @property ?string $end_date
 * @property float $budget
 * @property array<int, array<string, mixed>> $deliverables
 * @property array<int, array<string, mixed>> $transitions
 * @property array<string, array<string, ?string>> $phase_history
 * @property-read ?User $manager
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'projects';

    protected $fillable = [
        'code', 'name', 'description', 'manager_id', 'status', 'current_phase',
        'start_date', 'end_date', 'budget', 'deliverables', 'transitions', 'phase_history',
    ];

    protected $attributes = [
        'status' => 'activo',
        'current_phase' => 'inicio',
        'deliverables' => [],
        'transitions' => [],
        'phase_history' => [],
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'current_phase' => Phase::class,
            'budget' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Restringe la consulta a lo que el usuario puede ver (aislamiento por proyecto).
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isSuperadmin() ? $query : $query->where('manager_id', $user->id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function deliverablesFor(Phase $phase): array
    {
        return array_values(array_filter(
            $this->deliverables ?? [],
            fn (array $d) => $d['phase'] === $phase->value,
        ));
    }

    /**
     * Entregables obligatorios de la fase actual que aún no están completos.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pendingRequiredDeliverables(): array
    {
        return array_values(array_filter(
            $this->deliverablesFor($this->current_phase),
            fn (array $d) => $d['required'] && ! $d['completed'],
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function pendingTransition(): ?array
    {
        foreach (array_reverse($this->transitions ?? []) as $t) {
            if ($t['status'] === 'pendiente') {
                return $t;
            }
        }

        return null;
    }

    public function isReadOnly(): bool
    {
        return $this->status === ProjectStatus::Cerrado;
    }

    /**
     * Días que el proyecto lleva en la fase actual (lo usa el CMI de la spec 005).
     */
    public function daysInCurrentPhase(): int
    {
        $started = $this->phase_history[$this->current_phase->value]['started_at'] ?? null;

        if ($started === null) {
            return 0;
        }

        return max(0, (int) Carbon::parse($started)->startOfDay()->diffInDays(now()->startOfDay()));
    }
}

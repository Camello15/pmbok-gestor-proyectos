<?php

namespace App\Services;

use App\Models\Baseline;
use App\Models\EvmSnapshot;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class EvmSnapshotService
{
    public function __construct(
        private readonly EvmService $evm,
        private readonly AuditService $audit,
    ) {}

    /**
     * Persiste de forma append-only el cálculo entregado por una integración confiable.
     * EV, AC y PV deben provenir de los servicios reales de sus Specs; este servicio no
     * consulta colecciones de ejecución ni calcula una curva PV diaria.
     */
    public function record(
        Project $project,
        Baseline $baseline,
        Carbon $cutoffDate,
        int|float|null $pv,
        int|float|null $ev,
        int|float|null $ac,
        User $actor,
        array $inputs = [],
    ): EvmSnapshot {
        $projectId = (string) $project->getKey();

        if ((string) $baseline->project_id !== $projectId) {
            throw new InvalidArgumentException('La línea base no pertenece al proyecto del informe EVM.');
        }

        if ($pv === null || $ev === null || $ac === null) {
            throw new InvalidArgumentException('El informe EVM requiere PV, EV y AC verificables.');
        }

        $latestBaseline = Baseline::where('project_id', $projectId)
            ->orderByDesc('version')
            ->first();

        if ($latestBaseline === null || (string) $latestBaseline->getKey() !== (string) $baseline->getKey()) {
            throw new InvalidArgumentException('El informe EVM debe usar la línea base vigente del proyecto.');
        }

        $indicators = $this->evm->calculate($baseline->bac, $pv, $ev, $ac);
        $snapshot = EvmSnapshot::create([
            'project_id' => $projectId,
            'baseline_id' => (string) $baseline->getKey(),
            'baseline_version' => (int) $baseline->version,
            'cutoff_date' => $cutoffDate->toDateString(),
            'indicators' => $indicators,
            'inputs' => $inputs + ['pv' => (float) $pv, 'ev' => (float) $ev, 'ac' => (float) $ac],
        ]);

        $this->audit->record(
            'seguimiento.informe_valor_ganado_guardado',
            $snapshot,
            [],
            [
                'baseline_version' => $snapshot->baseline_version,
                'cutoff_date' => $snapshot->cutoff_date->toDateString(),
                'indicators' => $indicators,
                'inputs' => $snapshot->inputs,
            ],
            $actor,
            $projectId,
        );

        return $snapshot;
    }

    /** @return Collection<int, EvmSnapshot> */
    public function history(Project $project): Collection
    {
        return EvmSnapshot::where('project_id', (string) $project->getKey())
            ->orderByDesc('cutoff_date')
            // Con la misma fecha de corte, el informe más reciente va primero.
            ->orderByDesc('created_at')
            ->get();
    }
}

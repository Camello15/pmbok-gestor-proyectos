<?php

namespace App\Services;

use App\Models\Baseline;
use App\Models\BudgetItem;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\Project;
use App\Models\User;
use App\Models\WbsItem;
use DomainException;
use Illuminate\Support\Carbon;

class EvmReportService
{
    public function __construct(
        private readonly PlanningService $planning,
        private readonly ExecutionDataService $execution,
        private readonly EvmSnapshotService $snapshots,
        private readonly PhaseService $phases,
        private readonly KpiService $kpis,
    ) {}

    public function generate(Project $project, string $cutoffDate, User $actor): EvmSnapshot
    {
        $baseline = $this->planning->latestBaseline($project);
        if ($baseline === null) {
            throw new DomainException('El proyecto no tiene una línea base aprobada para generar el informe EVM.');
        }

        $cutoff = Carbon::parse($cutoffDate)->startOfDay();
        $pv = $this->plannedValue($baseline, $cutoff);
        $ev = $this->execution->earnedValue($project, $cutoff);
        $ac = $this->execution->actualCost($project, $cutoff);
        $budgetItems = BudgetItem::where('project_id', (string) $project->getKey())->get();
        $budgetTotal = 0.0;
        $wbsAmounts = [];
        $unallocated = 0.0;
        foreach ($budgetItems as $item) {
            $amount = (float) $item->amount;
            $budgetTotal += $amount;
            if ($item->activity_id !== null) {
                continue;
            }
            if ($item->wbs_item_id !== null) {
                $wbsId = (string) $item->wbs_item_id;
                $wbsAmounts[$wbsId] = round(($wbsAmounts[$wbsId] ?? 0.0) + $amount, 2);
            } else {
                $unallocated += $amount;
            }
        }
        $changeCost = (float) ChangeRequest::where('project_id', (string) $project->getKey())
            ->where('status', ChangeRequest::STATUS_APPROVED)
            ->where('applied_baseline_version', '<=', $baseline->version)
            ->get()
            ->sum(static fn (ChangeRequest $request): float => (float) $request->impact_cost);
        $budgetTotal = round($budgetTotal + $changeCost, 2);
        if (abs($budgetTotal - (float) $baseline->bac) > 0.01) {
            throw new DomainException('No se puede verificar el BAC contra las partidas y cambios aprobados del proyecto.');
        }

        $wbsIds = array_keys($wbsAmounts);
        $wbsItems = $wbsIds === [] ? collect() : WbsItem::where('project_id', (string) $project->getKey())->whereIn('_id', $wbsIds)->get()->keyBy(fn (WbsItem $item): string => (string) $item->getKey());
        $wbsBreakdown = [];
        foreach ($wbsAmounts as $wbsId => $amount) {
            $wbs = $wbsItems->get($wbsId);
            $wbsBreakdown[$wbsId] = [
                'code' => $wbs?->code,
                'name' => $wbs?->name,
                'amount' => $amount,
            ];
        }
        $wbsBudget = array_sum($wbsAmounts);
        $activityBudget = array_sum(array_map(
            static fn (array $activity): float => (float) ($activity['planned_cost'] ?? 0.0),
            $baseline->activities ?? [],
        ));
        $unclassified = max(0.0, (float) $baseline->bac - $activityBudget - $wbsBudget - $unallocated - $changeCost);

        $snapshot = $this->snapshots->record(
            $project,
            $baseline,
            $cutoff,
            $pv,
            $ev,
            $ac,
            $actor,
            [
                'pv' => $pv,
                'ev' => $ev,
                'ac' => $ac,
                'wbs_budget_by_item' => $wbsBreakdown,
                'wbs_budget_without_activity' => round($wbsBudget, 2),
                'unallocated_budget' => round($unallocated, 2),
                'approved_change_cost_without_activity' => round($changeCost, 2),
                'unclassified_budget' => round($unclassified, 2),
                'pv_rule' => 'prorrateo_lineal_dias_calendario_inclusivo',
            ],
        );

        $this->kpis->captureEvmReport($project, $snapshot);

        $this->phases->completeDeliverable($project, 'informe_valor_ganado', $actor, "Informe EVM guardado para el corte {$cutoff->toDateString()} sobre baseline v{$baseline->version}.");

        return $snapshot;
    }

    public function plannedValue(Baseline $baseline, Carbon $cutoff): float
    {
        $cutoffMonth = $cutoff->format('Y-m');
        $total = 0.0;

        foreach ($baseline->planned_value_by_month ?? [] as $month => $amount) {
            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month)) {
                throw new DomainException("La línea base contiene un mes PV inválido: {$month}.");
            }
            if ((string) $month > $cutoffMonth) {
                continue;
            }

            $monthlyAmount = (float) $amount;
            if ((string) $month === $cutoffMonth) {
                $daysInMonth = (int) $cutoff->daysInMonth;
                $total += $monthlyAmount * ((int) $cutoff->day / $daysInMonth);
            } else {
                $total += $monthlyAmount;
            }
        }

        return round($total, 2);
    }
}

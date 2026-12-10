<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\EvmSnapshot;
use App\Models\KpiDefinition;
use App\Models\KpiSnapshot;
use App\Models\Project;
use App\Models\SponsorSurvey;
use App\Models\TeamChange;
use App\Models\TeamMember;
use App\Models\Training;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class KpiService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly ScorecardService $scorecards,
    ) {}

    /** @param array<string, mixed> $data */
    public function saveDefinition(array $data, User $actor, ?KpiDefinition $definition = null): KpiDefinition
    {
        abort_unless($actor->isSuperadmin(), 403);
        $old = $definition?->only(['name', 'perspective', 'formula', 'goal', 'thresholds', 'sense']) ?? [];
        $definition ??= new KpiDefinition;
        // Los formularios envían cadenas: se guardan como número para que meta y umbrales tengan un tipo coherente.
        if (array_key_exists('goal', $data)) {
            $data['goal'] = $data['goal'] === null ? null : (float) $data['goal'];
        }
        if (isset($data['thresholds']) && is_array($data['thresholds'])) {
            $data['thresholds'] = array_map(static fn ($limit) => $limit === null ? null : (float) $limit, $data['thresholds']);
        }
        $definition->fill($data)->save();
        $this->audit->record($old === [] ? 'cmi.indicador.creado' : 'cmi.indicador.actualizado', $definition, $old,
            $definition->only(['name', 'perspective', 'formula', 'goal', 'thresholds', 'sense']), $actor);

        return $definition;
    }

    /** @param array<string, mixed> $data */
    public function recordSponsorSurvey(Project $project, array $data, User $actor): SponsorSurvey
    {
        $activity = Activity::where('_id', $data['activity_id'])->where('project_id', (string) $project->getKey())
            ->where('is_milestone', true)->first();
        if ($activity === null) {
            throw ValidationException::withMessages(['activity_id' => 'Seleccione un hito del mismo proyecto.']);
        }

        // Se guarda como número: los datos de formulario llegan como cadenas y MongoDB no las convierte.
        $data['rating'] = (int) $data['rating'];
        $survey = SponsorSurvey::create(array_merge($data, ['project_id' => (string) $project->getKey(), 'recorded_at' => now()]));
        $this->audit->record('cmi.encuesta_sponsor.registrada', $survey, [], $survey->getAttributes(), $actor, (string) $project->getKey());

        return $survey;
    }

    /** @param array<string, mixed> $data */
    public function recordTraining(Project $project, array $data, User $actor): Training
    {
        $this->assertMemberBelongsToProject($project, $data['team_member_id']);
        // Se guarda como número para que la suma de horas no ignore el registro.
        $data['hours'] = (float) $data['hours'];
        $training = Training::create(array_merge($data, ['project_id' => (string) $project->getKey(), 'recorded_at' => now()]));
        $this->audit->record('cmi.capacitacion.registrada', $training, [], $training->getAttributes(), $actor, (string) $project->getKey());

        return $training;
    }

    /** @param array<string, mixed> $data */
    public function recordDeparture(Project $project, array $data, User $actor): TeamChange
    {
        $this->assertMemberBelongsToProject($project, $data['team_member_id']);
        if (($data['change_type'] ?? 'baja') !== 'baja') {
            throw ValidationException::withMessages(['change_type' => 'Solo se admite registrar una baja.']);
        }
        if (TeamChange::where('project_id', (string) $project->getKey())->where('team_member_id', $data['team_member_id'])->where('change_type', 'baja')->exists()) {
            throw ValidationException::withMessages(['team_member_id' => 'La baja de este miembro ya está registrada.']);
        }

        $change = TeamChange::create(array_merge($data, ['project_id' => (string) $project->getKey(), 'change_type' => 'baja']));
        $this->audit->record('cmi.equipo.baja_registrada', $change, [], $change->getAttributes(), $actor, (string) $project->getKey());

        return $change;
    }

    /** @param array<string, mixed> $indicators */
    public function snapshot(
        Project $project,
        array $indicators,
        string $source = 'manual',
        ?string $sourceEventId = null,
    ): KpiSnapshot {
        $projectId = (string) $project->getKey();
        if ($sourceEventId !== null) {
            $snapshot = KpiSnapshot::firstOrCreate(
                ['source_event_id' => $sourceEventId],
                [
                    'project_id' => $projectId,
                    'captured_at' => now(),
                    'source' => $source,
                    'indicators' => $indicators,
                ],
            );

            if ((string) $snapshot->project_id !== $projectId) {
                throw new InvalidArgumentException('El evento fuente pertenece a otro proyecto.');
            }

            return $snapshot;
        }

        return KpiSnapshot::create([
            'project_id' => $projectId,
            'captured_at' => now(),
            'source' => $source,
            'indicators' => $indicators,
        ]);
    }

    public function captureEvmReport(Project $project, EvmSnapshot $evmSnapshot): KpiSnapshot
    {
        if ((string) $evmSnapshot->project_id !== (string) $project->getKey()) {
            throw new InvalidArgumentException('El snapshot EVM no pertenece al proyecto indicado.');
        }

        return $this->snapshot(
            $project,
            $this->scorecards->projectKpis($project)['cmi_signals'],
            'evm_report',
            (string) $evmSnapshot->getKey(),
        );
    }

    /** Capture one idempotent portfolio snapshot per project and ISO week. */
    public function captureWeeklySnapshots(): int
    {
        $week = now((string) config('app.timezone'))->format('o-\\WW');
        $captured = 0;

        foreach (Project::query()->orderBy('_id')->get() as $project) {
            $projectId = (string) $project->getKey();
            $this->snapshot(
                $project,
                $this->scorecards->projectKpis($project)['cmi_signals'],
                'weekly',
                "weekly:{$projectId}:{$week}",
            );
            $captured++;
        }

        return $captured;
    }

    /** @return Collection<int, KpiSnapshot> */
    public function history(Project $project, ?string $from = null, ?string $to = null): Collection
    {
        $query = KpiSnapshot::where('project_id', (string) $project->getKey());
        $timezone = (string) config('app.timezone');

        if ($from !== null) {
            $query->where('captured_at', '>=', Carbon::parse($from, $timezone)->startOfDay());
        }

        if ($to !== null) {
            $query->where('captured_at', '<=', Carbon::parse($to, $timezone)->endOfDay());
        }

        return $query->orderByDesc('captured_at')->get();
    }

    private function assertMemberBelongsToProject(Project $project, string $memberId): void
    {
        if (! TeamMember::where('_id', $memberId)->where('project_id', (string) $project->getKey())->exists()) {
            throw ValidationException::withMessages(['team_member_id' => 'Seleccione un miembro del mismo proyecto.']);
        }
    }
}

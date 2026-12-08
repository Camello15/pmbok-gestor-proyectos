<?php

namespace App\Services;

use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class LessonLearnedService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseService $phases,
    ) {}

    /** @return Collection<int, LessonLearned> */
    public function forProject(Project $project): Collection
    {
        return LessonLearned::where('project_id', (string) $project->getKey())
            ->orderByDesc('created_at')
            ->get();
    }

    /** @param array{situation: string, what_worked_or_not: string, recommendation: string, domain: string} $data */
    public function create(Project $project, array $data, User $actor): LessonLearned
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }

        $lesson = LessonLearned::create([
            'project_id' => (string) $project->getKey(),
            'situation' => $data['situation'],
            'what_worked_or_not' => $data['what_worked_or_not'],
            'recommendation' => $data['recommendation'],
            'domain' => $data['domain'],
        ]);

        $this->audit->record(
            'seguimiento.leccion_aprendida_creada',
            $lesson,
            [],
            $lesson->only(['situation', 'what_worked_or_not', 'recommendation', 'domain']),
            $actor,
            (string) $project->getKey(),
        );

        $this->phases->completeDeliverable(
            $project,
            'lecciones_en_curso',
            $actor,
            'Lección aprendida registrada durante el seguimiento y control.',
        );

        return $lesson;
    }
}

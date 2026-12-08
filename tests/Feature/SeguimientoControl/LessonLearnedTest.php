<?php

namespace Tests\Feature\SeguimientoControl;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\LessonLearned;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\User;
use Tests\TestCase;

class LessonLearnedTest extends TestCase
{
    public function test_manager_registers_audited_lesson_and_completes_deliverable(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);

        $template = PhaseTemplate::where('key', 'lecciones_en_curso')->firstOrFail();
        $this->assertTrue($template->auto);

        $this->actingAs($manager)
            ->post(route('projects.lessons.store', $project), $this->validLesson())
            ->assertRedirect(route('projects.lessons.index', $project));

        $lesson = LessonLearned::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($lesson);
        $this->assertSame('Integración con proveedor externo', $lesson->situation);
        $this->assertSame('La prueba temprana detectó el límite de cuota.', $lesson->what_worked_or_not);
        $this->assertSame('Validar límites del proveedor antes de estimar.', $lesson->recommendation);
        $this->assertSame(PerformanceDomain::TrabajoProyecto->value, $lesson->domain);
        $this->assertSame((string) $project->getKey(), (string) $lesson->project->getKey());

        $audit = AuditLog::where('action', 'seguimiento.leccion_aprendida_creada')->first();
        $this->assertNotNull($audit);
        $this->assertSame((string) $manager->getKey(), $audit->user_id);
        $this->assertSame((string) $project->getKey(), $audit->project_id);

        $project->refresh();
        $deliverable = collect($project->deliverables)->firstWhere('key', 'lecciones_en_curso');
        $this->assertTrue($deliverable['completed']);
        $this->assertTrue($deliverable['auto']);
    }

    public function test_automatic_lesson_deliverable_cannot_be_completed_manually(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->create([
            'code' => 'PRY-LESSON-AUTO',
            'manager_id' => (string) $manager->getKey(),
            'current_phase' => Phase::SeguimientoControl->value,
        ]);

        $this->actingAs($manager)
            ->patch(route('projects.deliverables.update', [$project, 'lecciones_en_curso']), [
                'completed' => true,
                'evidence' => 'Intento de marcado manual',
            ])
            ->assertSessionHasErrors('deliverable');

        $deliverable = collect($project->fresh()->deliverables)->firstWhere('key', 'lecciones_en_curso');
        $this->assertFalse($deliverable['completed']);
        $this->assertTrue($deliverable['auto']);
    }

    public function test_manager_can_consult_registered_lessons_for_their_project(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $this->createLesson($manager, $project);

        $this->actingAs($manager)
            ->get(route('projects.lessons.index', $project))
            ->assertOk()
            ->assertSee('Lecciones aprendidas en curso')
            ->assertSee('Integración con proveedor externo')
            ->assertSee('La prueba temprana detectó el límite de cuota.')
            ->assertSee('Validar límites del proveedor antes de estimar.')
            ->assertSee('Trabajo del proyecto');
    }

    public function test_rejects_missing_lesson_fields_and_domains_outside_the_pmbok_enum(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $invalid = $this->validLesson();
        $invalid['situation'] = '';
        $invalid['domain'] = 'calidad';

        $this->actingAs($manager)
            ->post(route('projects.lessons.store', $project), $invalid)
            ->assertSessionHasErrors(['situation', 'domain']);

        $this->assertSame(0, LessonLearned::count());
        $this->assertSame(0, AuditLog::where('action', 'seguimiento.leccion_aprendida_creada')->count());
    }

    public function test_accepts_the_existing_pmbok_performance_domains(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);

        foreach (PerformanceDomain::cases() as $domain) {
            $this->actingAs($manager)
                ->post(route('projects.lessons.store', $project), array_merge($this->validLesson(), [
                    'domain' => $domain->value,
                    'situation' => 'Situación de '.$domain->value,
                ]))
                ->assertRedirect(route('projects.lessons.index', $project));
        }

        $this->assertSame(count(PerformanceDomain::cases()), LessonLearned::where('project_id', (string) $project->getKey())->count());
        $this->assertSame(count(PerformanceDomain::cases()), AuditLog::where('action', 'seguimiento.leccion_aprendida_creada')->count());
    }

    public function test_respects_project_isolation_and_manager_write_authorization(): void
    {
        $manager = $this->gerente();
        $otherManager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $otherProject = $this->projectFor($otherManager, 'PRY-LESSON-OTHER');
        $lesson = $this->createLesson($manager, $project);

        $this->actingAs($otherManager)
            ->get(route('projects.lessons.index', $project))
            ->assertForbidden();
        $this->actingAs($otherManager)
            ->post(route('projects.lessons.store', $project), $this->validLesson())
            ->assertForbidden();
        $this->actingAs($superadmin)
            ->post(route('projects.lessons.store', $project), $this->validLesson())
            ->assertForbidden();
        $this->actingAs($manager)
            ->get(route('projects.lessons.index', $otherProject))
            ->assertForbidden();

        $this->assertSame(1, LessonLearned::where('project_id', (string) $project->getKey())->count());
        $this->assertSame((string) $project->getKey(), $lesson->project_id);
    }

    public function test_closed_project_cannot_receive_new_lessons(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->closed()->create([
            'manager_id' => (string) $manager->getKey(),
        ]);

        $this->actingAs($manager)
            ->post(route('projects.lessons.store', $project), $this->validLesson())
            ->assertForbidden();

        $this->assertSame(0, LessonLearned::count());
    }

    /** @return array<string, string> */
    private function validLesson(): array
    {
        return [
            'situation' => 'Integración con proveedor externo',
            'what_worked_or_not' => 'La prueba temprana detectó el límite de cuota.',
            'recommendation' => 'Validar límites del proveedor antes de estimar.',
            'domain' => PerformanceDomain::TrabajoProyecto->value,
        ];
    }

    private function projectFor(User $manager, string $code = 'PRY-LESSON'): Project
    {
        return Project::factory()->create([
            'code' => $code,
            'manager_id' => (string) $manager->getKey(),
            'current_phase' => Phase::SeguimientoControl->value,
        ]);
    }

    private function createLesson(User $manager, Project $project): LessonLearned
    {
        $this->actingAs($manager)
            ->post(route('projects.lessons.store', $project), $this->validLesson())
            ->assertRedirect(route('projects.lessons.index', $project));

        return LessonLearned::where('project_id', (string) $project->getKey())->firstOrFail();
    }
}

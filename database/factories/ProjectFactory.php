<?php

namespace Database\Factories;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Para tests. Copia los entregables de la plantilla vigente igual que ProjectService::create().
 *
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'code' => 'PRY-'.fake()->unique()->numberBetween(100, 999),
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'manager_id' => fn () => (string) User::factory()->gerente()->create()->getKey(),
            'status' => ProjectStatus::Activo->value,
            'current_phase' => Phase::Inicio->value,
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addMonths(6)->format('Y-m-d'),
            'budget' => 10000,
            'deliverables' => fn () => PhaseTemplate::orderBy('order')->get()->map->toDeliverable()->values()->all(),
            'transitions' => [],
            'phase_history' => [Phase::Inicio->value => ['started_at' => now()->toIso8601String(), 'completed_at' => null]],
        ];
    }

    public function managedBy(User $manager): static
    {
        return $this->state(['manager_id' => (string) $manager->getKey()]);
    }

    public function closed(): static
    {
        return $this->state(['status' => ProjectStatus::Cerrado->value, 'current_phase' => Phase::Cierre->value]);
    }
}

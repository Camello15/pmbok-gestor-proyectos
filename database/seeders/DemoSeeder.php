<?php

namespace Database\Seeders;

use App\Enums\Phase;
use App\Enums\Role;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseService;
use App\Services\ProjectService;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración: 1 Superadmin, 3 gerentes y 5 proyectos en fases distintas.
 * Contraseña de todos los usuarios: "password".
 *
 * La spec 012 (Bryan) amplía este seeder con datos de cada fase y estados de salud variados.
 */
class DemoSeeder extends Seeder
{
    public function run(ProjectService $projects, PhaseService $phases): void
    {
        $pmo = $this->user('PMO Superadmin', 'pmo@demo.test', Role::Superadmin);
        $managers = [
            $this->user('Ana Torres', 'ana@demo.test', Role::Gerente),
            $this->user('Luis Paredes', 'luis@demo.test', Role::Gerente),
            $this->user('María Jaramillo', 'maria@demo.test', Role::Gerente),
        ];

        $demo = [
            ['PRY-001', 'Portal de matrículas', 0, Phase::Inicio, 45000],
            ['PRY-002', 'App móvil de biblioteca', 1, Phase::Planificacion, 30000],
            ['PRY-003', 'ERP de inventarios', 2, Phase::Ejecucion, 120000],
            ['PRY-004', 'Sistema de tutorías', 0, Phase::SeguimientoControl, 25000],
            ['PRY-005', 'Migración a la nube', 1, Phase::Cierre, 80000],
        ];

        foreach ($demo as [$code, $name, $managerIndex, $targetPhase, $budget]) {
            if (Project::where('code', $code)->exists()) {
                continue;
            }

            $manager = $managers[$managerIndex];
            $project = $projects->create([
                'code' => $code,
                'name' => $name,
                'description' => "Proyecto de demostración «{$name}».",
                'manager_id' => (string) $manager->getKey(),
                'start_date' => now()->subMonths(4)->format('Y-m-d'),
                'end_date' => now()->addMonths(6)->format('Y-m-d'),
                'budget' => $budget,
            ]);

            // Recorre las fases completando entregables y aprobando cada paso, como en la vida real.
            while ($project->current_phase !== $targetPhase) {
                foreach ($project->deliverablesFor($project->current_phase) as $d) {
                    $phases->completeDeliverable($project, $d['key'], $manager, 'Dato de demostración');
                }
                $phases->requestAdvance($project, $manager, 'Entregables completos.');
                $phases->approveAdvance($project, $pmo, 'Aprobado en la revisión de la PMO.');
            }
        }
    }

    private function user(string $name, string $email, Role $role): User
    {
        return User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'password',
            'role' => $role->value,
            'active' => true,
        ]);
    }
}

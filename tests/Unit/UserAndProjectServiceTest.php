<?php

namespace Tests\Unit;

use App\Enums\Phase;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ProjectService;
use App\Services\UserService;
use DomainException;
use Tests\TestCase;

class UserAndProjectServiceTest extends TestCase
{
    public function test_crear_usuario_queda_auditado_sin_la_contrasena(): void
    {
        $this->actingAs($admin = $this->superadmin());

        $user = app(UserService::class)->create([
            'name' => 'Nuevo Gerente', 'email' => 'NUEVO@demo.test', 'password' => 'secreto123', 'role' => 'gerente',
        ]);

        $this->assertSame('nuevo@demo.test', $user->email);
        $log = AuditLog::where('action', 'usuario.creado')->first();
        $this->assertNotNull($log);
        $this->assertSame((string) $admin->getKey(), $log->user_id);
        $this->assertArrayNotHasKey('password', $log->new_values);
        $this->assertSame('gerente', $log->new_values['role']);
    }

    public function test_no_se_puede_quitar_el_ultimo_superadmin(): void
    {
        $admin = $this->superadmin();

        $this->expectException(DomainException::class);
        app(UserService::class)->changeRole($admin, Role::Gerente, $this->gerente());
    }

    public function test_no_se_puede_desactivar_a_si_mismo(): void
    {
        $admin = $this->superadmin();

        $this->expectException(DomainException::class);
        app(UserService::class)->setActive($admin, false, $admin);
    }

    public function test_cambio_de_rol_y_desactivacion_quedan_auditados(): void
    {
        $this->actingAs($admin = $this->superadmin());
        $user = $this->gerente();
        $service = app(UserService::class);

        $service->changeRole($user, Role::Superadmin, $admin);
        $service->setActive($user, false, $admin);

        $this->assertSame(Role::Superadmin, $user->fresh()->role);
        $this->assertFalse($user->fresh()->active);
        $rol = AuditLog::where('action', 'usuario.rol_cambiado')->first();
        $this->assertSame(['role' => 'gerente'], $rol->old_values);
        $this->assertSame(['role' => 'superadmin'], $rol->new_values);
        $this->assertTrue(AuditLog::where('action', 'usuario.desactivado')->exists());
    }

    public function test_crear_proyecto_copia_la_plantilla_y_empieza_en_inicio(): void
    {
        $manager = $this->gerente();

        $project = app(ProjectService::class)->create([
            'code' => 'pry-100', 'name' => 'Demo', 'manager_id' => (string) $manager->getKey(), 'budget' => '1500.50',
        ]);

        $this->assertSame('PRY-100', $project->code);
        $this->assertSame(Phase::Inicio, $project->current_phase);
        $this->assertSame(1500.5, $project->budget);
        $this->assertCount(PhaseTemplate::count(), $project->deliverables);
        $this->assertNotNull($project->phase_history['inicio']['started_at']);
        $this->assertTrue(AuditLog::where('action', 'proyecto.creado')->exists());
    }

    public function test_el_gerente_debe_tener_rol_de_administrador_y_estar_activo(): void
    {
        $service = app(ProjectService::class);

        try {
            $service->create(['code' => 'A-1', 'name' => 'X', 'manager_id' => (string) $this->superadmin()->getKey()]);
            $this->fail('Se esperaba DomainException');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(DomainException::class);
        $inactive = User::factory()->gerente()->inactive()->create();
        $service->create(['code' => 'A-2', 'name' => 'X', 'manager_id' => (string) $inactive->getKey()]);
    }

    public function test_editar_proyecto_audita_solo_lo_que_cambia(): void
    {
        $project = Project::factory()->create(['name' => 'Antes', 'budget' => 100]);

        app(ProjectService::class)->update($project, ['name' => 'Después', 'budget' => '100']);

        $log = AuditLog::where('action', 'proyecto.actualizado')->first();
        $this->assertSame(['name' => 'Antes'], $log->old_values);
        $this->assertSame(['name' => 'Después'], $log->new_values);
    }

    public function test_editar_sin_cambios_no_audita(): void
    {
        $project = Project::factory()->create(['name' => 'Igual']);

        app(ProjectService::class)->update($project, ['name' => 'Igual']);

        $this->assertFalse(AuditLog::where('action', 'proyecto.actualizado')->exists());
    }

    public function test_un_proyecto_cerrado_no_se_edita(): void
    {
        $project = Project::factory()->closed()->create();

        $this->expectException(DomainException::class);
        app(ProjectService::class)->update($project, ['name' => 'Otro']);
    }

    public function test_diff_de_auditoria(): void
    {
        [$old, $new] = app(AuditService::class)->diff(['a' => 1, 'b' => 2], ['a' => 1, 'b' => 3, 'c' => 4]);

        $this->assertSame(['b' => 2, 'c' => null], $old);
        $this->assertSame(['b' => 3, 'c' => 4], $new);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Tests\TestCase;

class UserAdministrationTest extends TestCase
{
    public function test_un_gerente_no_accede_a_la_administracion(): void
    {
        $this->actingAs($this->gerente());

        $this->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin/auditoria')->assertForbidden();
        $this->get('/admin/plantillas-de-fase')->assertForbidden();
        $this->post('/admin/usuarios', [])->assertForbidden();
    }

    public function test_el_superadmin_crea_un_gerente(): void
    {
        $this->actingAs($this->superadmin());

        $this->post('/admin/usuarios', [
            'name' => 'Carla Ruiz',
            'email' => 'carla@demo.test',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
            'role' => 'gerente',
        ])->assertRedirect('/admin/usuarios');

        $user = User::where('email', 'carla@demo.test')->first();
        $this->assertNotNull($user);
        $this->assertSame(Role::Gerente, $user->role);
    }

    public function test_correo_duplicado(): void
    {
        $this->actingAs($this->superadmin());
        User::factory()->create(['email' => 'dup@demo.test']);

        $this->post('/admin/usuarios', [
            'name' => 'Otro', 'email' => 'dup@demo.test', 'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura', 'role' => 'gerente',
        ])->assertSessionHasErrors('email');
    }

    public function test_el_superadmin_desactiva_y_cambia_el_rol(): void
    {
        $this->actingAs($this->superadmin());
        $user = $this->gerente();

        $this->put("/admin/usuarios/{$user->id}", ['role' => 'superadmin', 'active' => '0'])
            ->assertRedirect('/admin/usuarios');

        $user->refresh();
        $this->assertSame(Role::Superadmin, $user->role);
        $this->assertFalse($user->active);
    }

    public function test_la_auditoria_se_consulta_y_filtra(): void
    {
        $this->actingAs($admin = $this->superadmin());
        $this->post('/admin/usuarios', [
            'name' => 'Filtro', 'email' => 'filtro@demo.test', 'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura', 'role' => 'gerente',
        ]);

        $this->assertTrue(AuditLog::where('action', 'usuario.creado')->exists());

        $this->get('/admin/auditoria?action=usuario.')
            ->assertOk()
            ->assertSee('usuario.creado');

        $this->get('/admin/auditoria?action=fase.')
            ->assertOk()
            ->assertSee('No hay registros con esos filtros.');
    }
}

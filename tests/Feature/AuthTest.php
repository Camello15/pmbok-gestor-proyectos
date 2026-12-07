<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_inicio_de_sesion_correcto_y_auditado(): void
    {
        $user = User::factory()->create(['email' => 'ana@demo.test']);

        $this->post('/login', ['email' => 'ANA@demo.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(AuditLog::where('action', 'sesion.inicio')->where('user_id', (string) $user->getKey())->exists());
    }

    public function test_credenciales_incorrectas(): void
    {
        User::factory()->create(['email' => 'ana@demo.test']);

        $this->from('/login')->post('/login', ['email' => 'ana@demo.test', 'password' => 'mala'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'sesion.fallida')->exists());
    }

    public function test_un_usuario_desactivado_no_puede_entrar(): void
    {
        User::factory()->inactive()->create(['email' => 'baja@demo.test']);

        $this->post('/login', ['email' => 'baja@demo.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_un_usuario_desactivado_con_sesion_abierta_es_expulsado(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->update(['active' => false]);

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_recuperacion_de_contrasena(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ana@demo.test']);

        $this->post('/recuperar-contrasena', ['email' => 'ana@demo.test'])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post('/restablecer-contrasena', [
            'token' => $token,
            'email' => 'ana@demo.test',
            'password' => 'nueva-clave-1',
            'password_confirmation' => 'nueva-clave-1',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('nueva-clave-1', $user->fresh()->password));
    }

    public function test_la_recuperacion_no_revela_si_el_correo_existe(): void
    {
        Notification::fake();

        $this->post('/recuperar-contrasena', ['email' => 'nadie@demo.test'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }
}

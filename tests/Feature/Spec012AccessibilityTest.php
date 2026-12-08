<?php

namespace Tests\Feature;

use Tests\TestCase;

class Spec012AccessibilityTest extends TestCase
{
    public function test_login_tiene_idioma_salto_al_contenido_y_campos_sin_descripciones_vacias(): void
    {
        $response = $this->get('/login')->assertOk();
        $html = (string) $response->getContent();

        $this->assertStringContainsString('<html lang="es">', $html);
        $this->assertStringContainsString('href="#contenido"', $html);
        $this->assertStringNotContainsString('autofocus', $html);
        $this->assertStringNotContainsString('aria-describedby=""', $html);
        $this->assertStringNotContainsString('aria-describedby="  "', $html);
        $this->assertStringContainsString('<label for="f-email"', $html);
        $this->assertStringContainsString('id="remember" name="remember" type="checkbox" class="h-6 w-6"', $html);
        $this->assertStringContainsString('inline-flex min-h-6 items-center text-brand-700 underline', $html);
    }

    public function test_navegacion_autenticada_tiene_nombre_accesible(): void
    {
        $this->actingAs($this->gerente())->get('/')
            ->assertOk()
            ->assertSee('aria-label="Navegación principal"', false);
    }

    public function test_error_de_login_se_asocia_al_campo_invalidado(): void
    {
        $this->from('/login')->post('/login', ['email' => 'no-es-correo', 'password' => ''])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('id="f-email"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="f-email-error"', false)
            ->assertSee('id="f-password-error"', false)
            ->assertSee('El campo correo electrónico debe contener una dirección de correo electrónico válida.')
            ->assertSee('El campo contraseña es obligatorio.')
            ->assertDontSee('validation.email');
    }

    public function test_enlace_de_navegacion_cumple_el_tamano_minimo_de_objetivo(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($css);
        $this->assertStringContainsString('.nav-link', $css);
        $this->assertStringContainsString('min-h-6', $css);
    }
}

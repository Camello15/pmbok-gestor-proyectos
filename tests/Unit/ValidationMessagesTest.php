<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ValidationMessagesTest extends TestCase
{
    /**
     * Sin lang/es/validation.php la interfaz mostraba la clave en bruto («validation.min.string»).
     */
    public function test_los_mensajes_de_validacion_estan_en_espanol(): void
    {
        $errors = Validator::make(
            ['comment' => 'ok', 'power' => 9, 'month' => '2026-13', 'email' => 'x'],
            ['comment' => 'min:5', 'power' => 'between:1,5', 'month' => ['regex:/^\d{4}-(0[1-9]|1[0-2])$/'], 'email' => 'email', 'name' => 'required'],
        )->errors();

        foreach ($errors->all() as $message) {
            $this->assertStringNotContainsString('validation.', $message);
        }

        $this->assertSame('El campo comentario debe tener al menos 5 caracteres.', $errors->first('comment'));
        $this->assertSame('El campo nombre es obligatorio.', $errors->first('name'));
    }
}

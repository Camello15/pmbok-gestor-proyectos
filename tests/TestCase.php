<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\PhaseTemplateSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Cada test arranca con una base de datos de pruebas vacía (DB_DATABASE=pmbok_test).
        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $connection->getDatabase()->drop();

        $this->seed(PhaseTemplateSeeder::class);
    }

    protected function superadmin(): User
    {
        return User::factory()->superadmin()->create();
    }

    protected function gerente(): User
    {
        return User::factory()->gerente()->create();
    }
}

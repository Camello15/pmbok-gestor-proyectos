<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de MongoDB de las specs 002 y 003 (ver specs/003-portafolio-fases/data-model.md).
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('users', function (Blueprint $collection) {
            $collection->unique('email');
            $collection->index('role');
        });

        Schema::connection('mongodb')->table('projects', function (Blueprint $collection) {
            $collection->unique('code');
            $collection->index('manager_id');
            $collection->index(['current_phase' => 1, 'status' => 1]);
        });

        Schema::connection('mongodb')->table('phase_templates', function (Blueprint $collection) {
            $collection->unique('key');
            $collection->index('order');
        });

        Schema::connection('mongodb')->table('audit_logs', function (Blueprint $collection) {
            $collection->index(['created_at' => -1]);
            $collection->index('user_id');
            $collection->index('project_id');
            $collection->index('action');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('users', function (Blueprint $c) {
            $c->dropIndex('email_1');
            $c->dropIndex('role_1');
        });
        Schema::connection('mongodb')->table('projects', function (Blueprint $c) {
            $c->dropIndex('code_1');
            $c->dropIndex('manager_id_1');
            $c->dropIndex('current_phase_1_status_1');
        });
        Schema::connection('mongodb')->table('phase_templates', function (Blueprint $c) {
            $c->dropIndex('key_1');
            $c->dropIndex('order_1');
        });
        Schema::connection('mongodb')->table('audit_logs', function (Blueprint $c) {
            $c->dropIndex('created_at_-1');
            $c->dropIndex('user_id_1');
            $c->dropIndex('project_id_1');
            $c->dropIndex('action_1');
        });
    }
};

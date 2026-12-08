<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('kpi_definitions', function (Blueprint $collection) {
            $collection->unique('code');
        });
        Schema::connection('mongodb')->table('kpi_snapshots', function (Blueprint $collection) {
            $collection->unique('source_event_id', null, null, ['sparse' => true]);
        });
        foreach (['kpi_snapshots', 'sponsor_surveys', 'trainings', 'team_changes'] as $table) {
            Schema::connection('mongodb')->table($table, function (Blueprint $collection) {
                $collection->index(['project_id' => 1, 'created_at' => -1]);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('kpi_definitions', function (Blueprint $collection) {
            $collection->dropIndex('code_1');
        });
        Schema::connection('mongodb')->table('kpi_snapshots', function (Blueprint $collection) {
            $collection->dropIndex('source_event_id_1');
        });
        foreach (['kpi_snapshots', 'sponsor_surveys', 'trainings', 'team_changes'] as $table) {
            Schema::connection('mongodb')->table($table, function (Blueprint $collection) {
                $collection->dropIndex('project_id_1_created_at_-1');
            });
        }
    }
};

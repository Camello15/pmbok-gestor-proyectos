<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('evm_snapshots', function (Blueprint $collection) {
            $collection->index(['project_id' => 1, 'cutoff_date' => -1]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('evm_snapshots', function (Blueprint $collection) {
            $collection->dropIndex('project_id_1_cutoff_date_-1');
        });
    }
};

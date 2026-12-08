<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        DB::connection('mongodb')
            ->getDatabase()
            ->selectCollection('baselines')
            ->createIndex(
                ['change_request_id' => 1],
                ['name' => 'change_request_id_unique_sparse', 'unique' => true, 'sparse' => true],
            );
    }

    public function down(): void
    {
        DB::connection('mongodb')
            ->getDatabase()
            ->selectCollection('baselines')
            ->dropIndex('change_request_id_unique_sparse');
    }
};

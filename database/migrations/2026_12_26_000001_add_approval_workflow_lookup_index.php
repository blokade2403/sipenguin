<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->index(
                ['workflow_instance_id', 'sequence', 'created_at'],
                'approvals_instance_sequence_created_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->dropIndex('approvals_instance_sequence_created_idx');
        });
    }
};

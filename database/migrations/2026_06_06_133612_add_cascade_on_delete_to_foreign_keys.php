<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('mines', function (Blueprint $table) {
            $table->dropForeign(['headquarters_id']);
            $table->foreign('headquarters_id')
                ->references('id')->on('headquarters')
                ->cascadeOnDelete();
        });

        // Аналогично для production_processes, если нужно
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('foreign_keys', function (Blueprint $table) {
            //
        });
    }
};

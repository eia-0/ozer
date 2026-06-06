<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('production_processes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('headquarters_id')->constrained()->cascadeOnDelete();
        $table->string('type');                     // 'brick' или 'steel'
        $table->integer('total_products');          // всего будет произведено
        $table->integer('completed_products')->default(0);
        $table->json('resources_consumed');         // сколько ресурсов потрачено на весь процесс
        $table->timestamp('started_at');
        $table->integer('cycle_duration')->default(10); // секунд на 1 продукт
        $table->timestamp('stopped_at')->nullable();
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_processes');
    }
};

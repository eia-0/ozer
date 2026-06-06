<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mines', function (Blueprint $table) {
    $table->id();
    $table->foreignId('headquarters_id')->constrained()->cascadeOnDelete();
    $table->decimal('latitude', 10, 7);
    $table->decimal('longitude', 10, 7);
    $table->string('type');                    // iron_mine, clay_pit ...
    $table->unsignedTinyInteger('level')->default(1);
    $table->unsignedInteger('production_rate')->default(1); // количество единиц ресурса в секунду
    $table->timestamps();
});
    }

    public function down(): void
    {
        Schema::dropIfExists('mines');
    }
};
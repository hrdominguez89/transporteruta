<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('combustible')->nullable();
            $table->unsignedInteger('cantidadGomas')->nullable();
            $table->string('empresaSatelital')->nullable();
            $table->string('titular')->nullable();
            $table->string('jurisdiccion')->nullable();
            $table->string('patentesCuota')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['combustible', 'cantidadGomas', 'empresaSatelital', 'titular', 'jurisdiccion', 'patentesCuota']);
        });
    }
};

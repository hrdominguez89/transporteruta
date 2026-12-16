<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('travel_certificates', function (Blueprint $table) {
            $table->string('comentReference', 250)->nullable();
            $table->string('tipoDeServicio', 250)->nullable();
        });
    }

    public function down()
    {
        Schema::table('travel_certificates', function (Blueprint $table) {
            $table->dropColumn(['comentReference', 'tipoDeServicio']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('condemned_equipments', function (Blueprint $table) {
            $table->string('certification_no')->nullable();
            $table->text('findings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('condemned_equipments', function (Blueprint $table) {
            $table->dropColumn(['certification_no', 'findings']);
        });
    }
};

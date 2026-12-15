<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ojt_attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('ojt_attendances', 'ot_in')) {
                $table->time('ot_in')->nullable()->after('pm_out');
            }
            if (! Schema::hasColumn('ojt_attendances', 'ot_out')) {
                $table->time('ot_out')->nullable()->after('ot_in');
            }
            if (! Schema::hasColumn('ojt_attendances', 'ot_in_photo')) {
                $table->string('ot_in_photo')->nullable()->after('proof_photo');
            }
            if (! Schema::hasColumn('ojt_attendances', 'ot_out_photo')) {
                $table->string('ot_out_photo')->nullable()->after('ot_in_photo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ojt_attendances', function (Blueprint $table) {
            $table->dropColumn(['ot_in', 'ot_out', 'ot_in_photo', 'ot_out_photo']);
        });
    }
};

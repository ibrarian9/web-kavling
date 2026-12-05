<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_unit_payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('worker_unit_payrolls', 'spk_number')) {
                $table->string('spk_number')->nullable()->unique()->after('unit_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('worker_unit_payrolls', function (Blueprint $table) {
            if (Schema::hasColumn('worker_unit_payrolls', 'spk_number')) {
                $table->dropUnique(['spk_number']);
                $table->dropColumn('spk_number');
            }
        });
    }
};


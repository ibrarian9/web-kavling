<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('general_receipts', function (Blueprint $table) {
            $table->boolean('show_signature')->default(true)->after('record_cashflow');
        });
    }

    public function down(): void
    {
        Schema::table('general_receipts', function (Blueprint $table) {
            $table->dropColumn('show_signature');
        });
    }
};


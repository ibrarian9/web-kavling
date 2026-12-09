<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('general_receipts', function (Blueprint $table) {
            $table->string('category', 120)->default('lainnya')->change();
        });
    }

    public function down(): void
    {
        Schema::table('general_receipts', function (Blueprint $table) {
            $table->enum('category', ['unit', 'gaji', 'operasional', 'lainnya'])->default('lainnya')->change();
        });
    }
};


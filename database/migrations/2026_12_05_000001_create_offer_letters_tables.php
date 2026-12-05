<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_letters', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('letter_number');
            $table->string('document_title')->default('PENAWARAN HARGA');
            $table->string('category')->default('kavling');
            $table->string('letter_city')->default('Pekanbaru');
            $table->date('letter_date');
            $table->string('attachment')->default('-');
            $table->string('subject');

            // Tujuan penerima surat
            $table->string('recipient_name');
            $table->string('recipient_title')->nullable();
            $table->text('recipient_address')->nullable();

            // Isi surat
            $table->text('opening_paragraph');
            $table->text('closing_paragraph');
            $table->boolean('show_total_row')->default(true);
            $table->decimal('total_amount', 18, 2)->default(0);

            // Pembuat / penandatangan surat (otomatis dari akun login)
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('signer_name');
            $table->string('signer_position');
            $table->string('signer_phone')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('offer_letter_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_letter_id')->constrained('offer_letters')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('description');
            $table->string('specification')->nullable();
            $table->decimal('price', 18, 2)->default(0);
            $table->string('unit_label')->default('1 Unit');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_letter_items');
        Schema::dropIfExists('offer_letters');
    }
};


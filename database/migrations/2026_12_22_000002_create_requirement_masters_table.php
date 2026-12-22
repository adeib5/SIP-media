<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requirement_masters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama_dokumen');
            $table->string('tipe')->default('khusus');
            $table->boolean('is_wajib')->default(true);
            $table->boolean('bisa_tidak_berlaku')->default(false);
            $table->unsignedInteger('versi')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requirement_masters');
    }
};

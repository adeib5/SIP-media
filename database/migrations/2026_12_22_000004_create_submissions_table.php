<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_registrasi')->unique();
            $table->foreignId('media_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('tahun_anggaran');
            $table->string('status')->default('draf')->index();
            $table->unsignedInteger('jumlah_revisi')->default(0);
            $table->date('batas_revisi')->nullable();
            $table->text('rekomendasi_verifikator')->nullable();
            $table->text('catatan_pimpinan')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['media_profile_id', 'category_id', 'tahun_anggaran'],
                'submissions_profile_category_year_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};

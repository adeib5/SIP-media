<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agenda_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('judul_berita')->nullable();
            $table->string('link_berita')->nullable();
            $table->string('file_bukti')->nullable();
            $table->string('status')->default('pending')->index();
            $table->text('catatan_evaluasi')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['partnership_id', 'agenda_id'],
                'monthly_reports_partnership_agenda_unique'
            );
            $table->index(['tahun', 'bulan'], 'monthly_reports_year_month_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_reports');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requirement_master_id')->constrained()->restrictOnDelete();
            $table->string('file_path')->nullable();
            $table->string('status_dokumen')->default('menunggu');
            $table->text('alasan_tidak_berlaku')->nullable();
            $table->text('catatan_verifikator')->nullable();
            $table->boolean('is_revised')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['submission_id', 'requirement_master_id'],
                'submission_documents_submission_requirement_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_documents');
    }
};

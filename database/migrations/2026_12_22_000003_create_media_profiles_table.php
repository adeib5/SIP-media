<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nama_perusahaan');
            $table->string('nama_media');
            $table->text('alamat');
            $table->string('nama_direktur');
            $table->string('nama_pic');
            $table->string('kontak_pic');
            $table->string('nib')->nullable();
            $table->string('kbli')->nullable();
            $table->string('npwp')->nullable();
            $table->string('website_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_profiles');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_matkul');
            $table->string('nama_kelas');
            $table->string('prodi')->nullable();
            $table->string('semester')->nullable();
            $table->string('kode_kelas', 12)->unique();
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->index('dosen_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};

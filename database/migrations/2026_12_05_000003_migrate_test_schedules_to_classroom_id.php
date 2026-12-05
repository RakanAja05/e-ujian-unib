<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::drop('test_schedules');
            Schema::create('test_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
                $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
                $table->date('tanggal');
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->timestamps();

                $table->unique(['test_id', 'classroom_id']);
                $table->index('classroom_id');
            });

            return;
        }

        DB::table('test_schedules')->delete();

        Schema::table('test_schedules', function (Blueprint $table) {
            $table->dropUnique(['test_id', 'prodi', 'kelas']);
        });

        Schema::table('test_schedules', function (Blueprint $table) {
            $table->dropColumn(['prodi', 'kelas']);
        });

        Schema::table('test_schedules', function (Blueprint $table) {
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->unique(['test_id', 'classroom_id']);
            $table->index('classroom_id');
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::drop('test_schedules');
            Schema::create('test_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
                $table->string('prodi')->nullable();
                $table->string('kelas');
                $table->date('tanggal');
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->timestamps();

                $table->unique(['test_id', 'prodi', 'kelas']);
            });

            return;
        }

        Schema::table('test_schedules', function (Blueprint $table) {
            $table->dropUnique(['test_id', 'classroom_id']);
            $table->dropIndex(['classroom_id']);
            $table->dropConstrainedForeignId('classroom_id');
        });

        Schema::table('test_schedules', function (Blueprint $table) {
            $table->string('prodi')->nullable();
            $table->string('kelas');
            $table->unique(['test_id', 'prodi', 'kelas']);
        });
    }
};

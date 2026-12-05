<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Bersihkan baris jawaban duplikat sebelum memasang unique constraint (simpan id terbaru)
        DB::statement('
            DELETE FROM answers
            WHERE id NOT IN (
                SELECT max_id FROM (
                    SELECT MAX(id) AS max_id
                    FROM answers
                    GROUP BY attempt_id, question_id
                ) AS kept_answers
            )
        ');

        Schema::table('answers', function (Blueprint $table) {
            $table->unique(['attempt_id', 'question_id'], 'answers_attempt_question_unique');
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS attempts_active_test_user_unique ON attempts (test_id, user_id) WHERE finished_at IS NULL');
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS users_nomor_induk_unique ON users (nomor_induk) WHERE nomor_induk IS NOT NULL AND nomor_induk <> ''");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (in_array(Schema::getConnection()->getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS users_nomor_induk_unique');
            DB::statement('DROP INDEX IF EXISTS attempts_active_test_user_unique');
        }

        Schema::table('answers', function (Blueprint $table) {
            $table->dropUnique('answers_attempt_question_unique');
        });
    }
};

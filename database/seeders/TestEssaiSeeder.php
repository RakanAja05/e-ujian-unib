<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\Question;
use App\Models\Test;
use App\Models\TestSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestEssaiSeeder extends Seeder
{
    public function run(): void
    {
        $requiredEmails = [
            'dosen@unib.ac.id',
            'mhs1@unib.ac.id',
            'mhs2@unib.ac.id',
            'mhs3@unib.ac.id',
            'mhs5@unib.ac.id',
        ];

        if (User::whereIn('email', $requiredEmails)->count() < count($requiredEmails)) {
            $this->call(UserSeeder::class);
        }

        $dosen = User::where('email', 'dosen@unib.ac.id')->firstOrFail();
        $mhs1 = User::where('email', 'mhs1@unib.ac.id')->firstOrFail();
        $mhs2 = User::where('email', 'mhs2@unib.ac.id')->firstOrFail();
        $mhs3 = User::where('email', 'mhs3@unib.ac.id')->firstOrFail();
        $mhs5 = User::where('email', 'mhs5@unib.ac.id')->firstOrFail();

        DB::transaction(function () use ($dosen, $mhs1, $mhs2, $mhs3, $mhs5): void {
            // Hapus test essai demo sebelumnya jika ada agar idempotent saat re-seed
            Test::where('judul', 'Ujian Tengah Semester: Analisis Kompleksitas Algoritma')->delete();

            $now = now();

            $testEssai = Test::create([
                'dosen_id' => $dosen->id,
                'judul' => 'Ujian Tengah Semester: Analisis Kompleksitas Algoritma',
                'mata_kuliah' => 'Analisis Kompleksitas Algoritma',
                'materi' => 'Analisis Kompleksitas Algoritma',
                'tipe_ujian' => 'essai',
                'tanggal' => $now->toDateString(),
                'jam_mulai' => '00:01',
                'jam_selesai' => '23:59',
                'durasi' => 90,
                'sifat' => 'fleksibel',
                'jumlah_soal_tampil' => 5,
                'kkm' => 70,
            ]);

            $kelasA = Classroom::updateOrCreate(
                ['kode_kelas' => 'AKAA26'],
                [
                    'dosen_id' => $dosen->id,
                    'nama_matkul' => 'Analisis Kompleksitas Algoritma',
                    'nama_kelas' => 'A',
                    'prodi' => 'Informatika',
                    'semester' => 'Genap 2025/2026',
                    'is_open' => true,
                ]
            );
            $kelasB = Classroom::updateOrCreate(
                ['kode_kelas' => 'AKAB26'],
                [
                    'dosen_id' => $dosen->id,
                    'nama_matkul' => 'Analisis Kompleksitas Algoritma',
                    'nama_kelas' => 'B',
                    'prodi' => 'Informatika',
                    'semester' => 'Genap 2025/2026',
                    'is_open' => true,
                ]
            );

            $kelasA->mahasiswas()->sync([$mhs1->id, $mhs2->id, $mhs5->id]);
            $kelasB->mahasiswas()->sync([$mhs3->id]);

            // Jadwal per kelas
            TestSchedule::create([
                'test_id' => $testEssai->id,
                'classroom_id' => $kelasA->id,
                'tanggal' => $now->toDateString(),
                'jam_mulai' => '00:01',
                'jam_selesai' => '23:59',
            ]);
            TestSchedule::create([
                'test_id' => $testEssai->id,
                'classroom_id' => $kelasB->id,
                'tanggal' => $now->toDateString(),
                'jam_mulai' => '00:01',
                'jam_selesai' => '23:59',
            ]);

            $pertanyaanList = [
                'Jelaskan perbedaan mendasar antara kompleksitas waktu O(1), O(log n), dan O(n^2) beserta contoh kasusnya pada algoritma sorting!',
                'Bagaimana cara kerja algoritma Dijkstra dalam menemukan lintasan terpendek (shortest path) pada sebuah directed weighted graph?',
                'Jelaskan prinsip kerja Binary Search Tree (BST) dan bagaimana skenario worst-case pohon menjadi skewed list (seperti linked list)?',
                'Jelaskan konsep Dynamic Programming (DP) serta bandingkan pendekatan Memoization (Top-Down) vs Tabulation (Bottom-Up)!',
                'Apa yang dimaksud dengan paradigma Divide and Conquer? Jelaskan implementasinya pada algoritma Merge Sort!',
            ];

            $questionRows = [];
            foreach ($pertanyaanList as $pertanyaan) {
                $questionRows[] = [
                    'test_id' => $testEssai->id,
                    'tipe' => 'essai',
                    'pertanyaan' => $pertanyaan,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Question::insert($questionRows);

            $essaiQuestions = Question::where('test_id', $testEssai->id)
                ->orderBy('id')
                ->get()
                ->all();
            $essaiQuestionIds = array_map(fn ($q) => $q->id, $essaiQuestions);

            $answerRows = [];

            // 1. mhs2 (Kelas A): Sedang Berlangsung / Live (finished_at = null, nilai = null)
            $attemptEssaiLive = Attempt::create([
                'test_id' => $testEssai->id,
                'user_id' => $mhs2->id,
                'started_at' => $now->copy()->subMinutes(25),
                'finished_at' => null,
                'nilai' => null,
                'question_ids' => $essaiQuestionIds,
            ]);

            $liveAnswers = [
                'Kompleksitas O(1) berarti waktu eksekusi konstan independen terhadap ukuran input n, misalnya array indexing. O(log n) membagi ruang pencarian menjadi setengah tiap langkah seperti binary search. Sedangkan O(n^2) biasanya terjadi pada nested loop seperti Bubble Sort...',
                'Algoritma Dijkstra menggunakan greedy approach dengan priority queue. Pada setiap langkah, algoritma mengekstrak simpul dengan jarak tentatif terkecil yang belum dikunjungi, lalu melakukan proses relaksasi (relaxation) pada semua sisi tetangganya...',
            ];
            foreach ($liveAnswers as $idx => $teks) {
                $answerRows[] = [
                    'attempt_id' => $attemptEssaiLive->id,
                    'question_id' => $essaiQuestions[$idx]->id,
                    'jawaban' => null,
                    'jawaban_essai' => $teks,
                    'benar' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // 2. mhs3 (Kelas B): Sudah Selesai, Menunggu Penilaian Manual Dosen (nilai = null, dengan \n untuk uji nl2br)
            $attemptEssaiFinished = Attempt::create([
                'test_id' => $testEssai->id,
                'user_id' => $mhs3->id,
                'started_at' => $now->copy()->subMinutes(60),
                'finished_at' => $now->copy()->subMinutes(10),
                'nilai' => null,
                'question_ids' => $essaiQuestionIds,
            ]);

            $mhs3Answers = [
                "1. O(1): waktu konstan, contoh akses indeks array.\n2. O(log n): ruang masalah mengecil setengah tiap langkah, contoh Binary Search.\n3. O(n^2): loop bersarang, contoh Bubble Sort dan Selection Sort.",
                "Langkah algoritma Dijkstra:\n1. Inisialisasi jarak simpul asal = 0 dan lainnya = tak hingga.\n2. Pilih simpul belum dikunjungi dengan jarak terkecil via priority queue.\n3. Lakukan relaksasi bobot sisi pada seluruh tetangganya hingga selesai.",
                "Prinsip BST:\n- Subtree kiri bernilai lebih kecil dari root.\n- Subtree kanan bernilai lebih besar dari root.\nSkenario worst-case terjadi saat data masuk terurut menaik/menurun sehingga membentuk skewed tree dengan pencarian O(n).",
                "Dynamic Programming menyimpan hasil sub-masalah tumpang tindih:\n- Memoization (Top-Down): fungsi rekursif dengan cache.\n- Tabulation (Bottom-Up): pengisian tabel iteratif dari base case.",
                "Divide and Conquer pada Merge Sort:\n1. Divide: membagi array menjadi dua bagian sama besar hingga ukuran 1.\n2. Conquer: mengurutkan tiap bagian secara rekursif.\n3. Combine: menggabungkan dua array terurut kembali menjadi satu.",
            ];
            foreach ($mhs3Answers as $idx => $teks) {
                $answerRows[] = [
                    'attempt_id' => $attemptEssaiFinished->id,
                    'question_id' => $essaiQuestions[$idx]->id,
                    'jawaban' => null,
                    'jawaban_essai' => $teks,
                    'benar' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // 3. mhs5 (Kelas A): Sudah Selesai & Sudah Dinilai Dosen (nilai = 85.0)
            $attemptEssaiGraded = Attempt::create([
                'test_id' => $testEssai->id,
                'user_id' => $mhs5->id,
                'started_at' => $now->copy()->subMinutes(75),
                'finished_at' => $now->copy()->subMinutes(20),
                'nilai' => 85.0,
                'question_ids' => $essaiQuestionIds,
            ]);

            $mhs5Answers = [
                'O(1) adalah kompleksitas konstan seperti akses array langsung. O(log n) membelah masalah menjadi dua bagian secara berulang, sedangkan O(n^2) muncul pada perbandingan berpasangan seperti Insertion Sort atau Bubble Sort kasus terburuk.',
                'Dijkstra mencari lintasan terpendek dari satu simpul sumber pada graf berbobot non-negatif dengan mempertahankan jarak minimum sementara dan melakukan relaksasi sisi keluar dari simpul minimum berikutnya.',
                'Pada BST, nilai anak kiri selalu lebih kecil dan anak kanan lebih besar daripada parent. Jika penyisipan dilakukan secara terurut (ascending/descending), pohon menjadi miring (skewed) menyerupai linked list dengan kompleksitas O(n).',
                'Dynamic Programming menghindari komputasi ulang pada sub-masalah yang tumpang tindih. Memoization berjalan secara top-down memakai rekursi + tabel cache, sedangkan Tabulation mengisi tabel solusi secara bottom-up secara iteratif.',
                'Divide and Conquer memecah persoalan besar menjadi sub-persoalan sejenis yang lebih kecil, menyelesaikannya, lalu menggabungkan hasilnya. Merge Sort membagi array menjadi dua paruh hingga elemen tunggal, lalu melakukan proses merge terurut.',
            ];
            foreach ($mhs5Answers as $idx => $teks) {
                $answerRows[] = [
                    'attempt_id' => $attemptEssaiGraded->id,
                    'question_id' => $essaiQuestions[$idx]->id,
                    'jawaban' => null,
                    'jawaban_essai' => $teks,
                    'benar' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            Answer::insert($answerRows);
        });
    }
}

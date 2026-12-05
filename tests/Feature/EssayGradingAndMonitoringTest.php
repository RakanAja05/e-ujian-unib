<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\Question;
use App\Models\Test;
use App\Models\TestSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EssayGradingAndMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;

    private User $otherDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::create([
            'name' => 'Dosen Utama',
            'email' => 'dosen_essay@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'dosen',
            'nomor_induk' => '19800101001',
        ]);

        $this->otherDosen = User::create([
            'name' => 'Dosen Lain',
            'email' => 'dosen_lain_essay@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'dosen',
            'nomor_induk' => '19800101002',
        ]);
    }

    public function test_dosen_can_view_essay_answers_and_save_grade_between_0_and_100(): void
    {
        $mhs = User::create([
            'name' => 'Mahasiswa Esai',
            'email' => 'mhs_essai_ui@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022001',
        ]);

        $test = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => 'UTS Esai Algoritma',
            'tipe_ujian' => 'essai',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 90,
            'sifat' => 'fleksibel',
            'kkm' => 70,
        ]);

        $q1 = Question::create([
            'test_id' => $test->id,
            'tipe' => 'essai',
            'pertanyaan' => 'Jelaskan Big-O Notation!',
        ]);

        $attempt = Attempt::create([
            'test_id' => $test->id,
            'user_id' => $mhs->id,
            'started_at' => now()->subMinutes(40),
            'finished_at' => now()->subMinutes(5),
            'nilai' => null,
            'question_ids' => [$q1->id],
        ]);

        Answer::create([
            'attempt_id' => $attempt->id,
            'question_id' => $q1->id,
            'jawaban_essai' => "Baris pertama\n<script>alert(1)</script>",
            'benar' => false,
        ]);

        $page = $this->actingAs($this->dosen)->get(route('dosen.nilai', $test));
        $page->assertOk()
            ->assertSee('Lihat Jawaban Esai')
            ->assertSee('Jelaskan Big-O Notation!')
            ->assertSee('Baris pertama<br />', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Simpan Nilai');

        // Simpan nilai 0 (boundary bawah)
        $this->actingAs($this->dosen)->from(route('dosen.nilai', $test))
            ->post(route('dosen.nilai.update', [$test, $attempt]), ['nilai' => 0])
            ->assertRedirect(route('dosen.nilai', $test))
            ->assertSessionHas('ok');
        $this->assertEquals(0.0, (float) $attempt->fresh()->nilai);

        // Simpan nilai desimal
        $this->actingAs($this->dosen)->from(route('dosen.nilai', $test))
            ->post(route('dosen.nilai.update', [$test, $attempt]), ['nilai' => 87.5])
            ->assertRedirect(route('dosen.nilai', $test))
            ->assertSessionHas('ok');
        $this->assertEquals(87.5, (float) $attempt->fresh()->nilai);

        // Simpan nilai 100 (boundary atas)
        $this->actingAs($this->dosen)->from(route('dosen.nilai', $test))
            ->post(route('dosen.nilai.update', [$test, $attempt]), ['nilai' => 100])
            ->assertRedirect(route('dosen.nilai', $test))
            ->assertSessionHas('ok');
        $this->assertEquals(100.0, (float) $attempt->fresh()->nilai);
    }

    public function test_update_nilai_rejects_invalid_scores(): void
    {
        $mhs = User::create([
            'name' => 'Mahasiswa Invalid Nilai',
            'email' => 'mhs_invalid_score@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022002',
        ]);

        $test = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => 'Ujian Validasi Nilai',
            'tipe_ujian' => 'essai',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 60,
            'sifat' => 'fleksibel',
        ]);

        $attempt = Attempt::create([
            'test_id' => $test->id,
            'user_id' => $mhs->id,
            'started_at' => now()->subMinutes(20),
            'finished_at' => now()->subMinutes(2),
            'nilai' => 75.0,
        ]);

        foreach ([-1, 100.01, 'bukan-angka', ''] as $invalidValue) {
            $this->actingAs($this->dosen)
                ->postJson(route('dosen.nilai.update', [$test, $attempt]), ['nilai' => $invalidValue])
                ->assertStatus(422)
                ->assertJsonValidationErrors('nilai');

            $this->actingAs($this->dosen)
                ->from(route('dosen.nilai', $test))
                ->post(route('dosen.nilai.update', [$test, $attempt]), ['nilai' => $invalidValue])
                ->assertRedirect(route('dosen.nilai', $test))
                ->assertSessionHasErrors('nilai');
        }

        $this->assertEquals(75.0, (float) $attempt->fresh()->nilai);
    }

    public function test_update_nilai_rejects_unfinished_attempt(): void
    {
        $mhs = User::create([
            'name' => 'Mahasiswa Aktif',
            'email' => 'mhs_unfinished@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022003',
        ]);

        $test = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => 'Ujian Belum Selesai',
            'tipe_ujian' => 'essai',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 60,
            'sifat' => 'fleksibel',
        ]);

        $attempt = Attempt::create([
            'test_id' => $test->id,
            'user_id' => $mhs->id,
            'started_at' => now()->subMinutes(10),
            'finished_at' => null,
            'nilai' => null,
        ]);

        $this->actingAs($this->dosen)
            ->postJson(route('dosen.nilai.update', [$test, $attempt]), ['nilai' => 80])
            ->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'Nilai hanya dapat diberikan setelah mahasiswa menyelesaikan ujian.',
            ]);

        $this->actingAs($this->dosen)
            ->from(route('dosen.nilai', $test))
            ->post(route('dosen.nilai.update', [$test, $attempt]), ['nilai' => 80])
            ->assertRedirect(route('dosen.nilai', $test))
            ->assertSessionHas('err');

        $this->assertNull($attempt->fresh()->nilai);

        // View dosen.nilai tidak menampilkan tombol Simpan Nilai untuk attempt yang belum selesai
        $this->actingAs($this->dosen)
            ->get(route('dosen.nilai', $test))
            ->assertOk()
            ->assertSee('Sedang Mengerjakan')
            ->assertDontSee('Simpan Nilai');
    }

    public function test_update_nilai_enforces_anti_idor_across_dosen_and_across_tests(): void
    {
        $mhs = User::create([
            'name' => 'Mahasiswa IDOR',
            'email' => 'mhs_idor@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022004',
        ]);

        $testA = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => 'Tes A',
            'tipe_ujian' => 'essai',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 60,
            'sifat' => 'fleksibel',
        ]);

        $testB = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => 'Tes B',
            'tipe_ujian' => 'essai',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 60,
            'sifat' => 'fleksibel',
        ]);

        $attemptB = Attempt::create([
            'test_id' => $testB->id,
            'user_id' => $mhs->id,
            'started_at' => now()->subMinutes(15),
            'finished_at' => now()->subMinutes(1),
            'nilai' => null,
        ]);

        // Dosen lain ditolak 403 saat akses nilai & updateNilai
        $this->actingAs($this->otherDosen)
            ->get(route('dosen.nilai', $testB))
            ->assertForbidden();

        $this->actingAs($this->otherDosen)
            ->postJson(route('dosen.nilai.update', [$testB, $attemptB]), ['nilai' => 90])
            ->assertForbidden();

        // Attempt milik testB tidak boleh dinilai lewat URL testA (404)
        $this->actingAs($this->dosen)
            ->postJson(route('dosen.nilai.update', [$testA, $attemptB]), ['nilai' => 90])
            ->assertNotFound();

        $this->assertNull($attemptB->fresh()->nilai);
    }

    public function test_nilai_filters_by_classroom_status_nilai_and_search_name_or_nim(): void
    {
        $kelasA = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Kecerdasan Buatan',
            'nama_kelas' => 'A',
            'prodi' => 'Informatika',
            'kode_kelas' => 'KBA001',
            'is_open' => true,
        ]);
        $kelasB = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Kecerdasan Buatan',
            'nama_kelas' => 'B',
            'prodi' => 'Informatika',
            'kode_kelas' => 'KBB001',
            'is_open' => true,
        ]);

        $mhsA1 = User::create([
            'name' => 'Andi Wijaya',
            'email' => 'andi_filter@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022101',
        ]);
        $mhsA2 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi_filter@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022102',
        ]);
        $mhsB1 = User::create([
            'name' => 'Citra Dewi',
            'email' => 'citra_filter@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022201',
        ]);

        $kelasA->mahasiswas()->attach([$mhsA1->id, $mhsA2->id]);
        $kelasB->mahasiswas()->attach([$mhsB1->id]);

        $test = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => 'UTS Kecerdasan Buatan',
            'tipe_ujian' => 'essai',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 60,
            'sifat' => 'fleksibel',
        ]);

        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasA->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
        ]);
        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasB->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
        ]);

        $q1 = Question::create([
            'test_id' => $test->id,
            'tipe' => 'essai',
            'pertanyaan' => 'Jelaskan algoritma A*!',
        ]);

        foreach ([
            [$mhsA1, 88.0],
            [$mhsA2, null],
            [$mhsB1, null],
        ] as [$mhs, $score]) {
            $att = Attempt::create([
                'test_id' => $test->id,
                'user_id' => $mhs->id,
                'started_at' => now()->subMinutes(30),
                'finished_at' => now()->subMinutes(5),
                'nilai' => $score,
                'question_ids' => [$q1->id],
            ]);
            Answer::create([
                'attempt_id' => $att->id,
                'question_id' => $q1->id,
                'jawaban_essai' => 'Jawaban '.$mhs->name,
            ]);
        }

        // Filter classroom_id = kelasA -> 2 mahasiswa (Andi, Budi)
        $resKelasA = $this->actingAs($this->dosen)->get(route('dosen.nilai', $test).'?classroom_id='.$kelasA->id);
        $resKelasA->assertOk();
        $this->assertCount(2, $resKelasA->viewData('attempts'));

        // Filter status_nilai=dinilai -> 1 mahasiswa (Andi)
        $resDinilai = $this->actingAs($this->dosen)->get(route('dosen.nilai', $test).'?status_nilai=dinilai');
        $resDinilai->assertOk();
        $this->assertCount(1, $resDinilai->viewData('attempts'));
        $this->assertEquals($mhsA1->id, $resDinilai->viewData('attempts')->first()->user_id);

        // Filter status_nilai=belum -> 2 mahasiswa (Budi, Citra)
        $resBelum = $this->actingAs($this->dosen)->get(route('dosen.nilai', $test).'?status_nilai=belum');
        $resBelum->assertOk();
        $this->assertCount(2, $resBelum->viewData('attempts'));

        // Pencarian nama case-insensitive
        $resNama = $this->actingAs($this->dosen)->get(route('dosen.nilai', $test).'?q=citra');
        $resNama->assertOk();
        $this->assertCount(1, $resNama->viewData('attempts'));
        $this->assertEquals($mhsB1->id, $resNama->viewData('attempts')->first()->user_id);

        // Pencarian NIM
        $resNim = $this->actingAs($this->dosen)->get(route('dosen.nilai', $test).'?q=G1A022102');
        $resNim->assertOk();
        $this->assertCount(1, $resNim->viewData('attempts'));
        $this->assertEquals($mhsA2->id, $resNim->viewData('attempts')->first()->user_id);

        // Kombinasi classroom_id + status_nilai=belum -> hanya Budi
        $resCombo = $this->actingAs($this->dosen)->get(route('dosen.nilai', $test).'?classroom_id='.$kelasA->id.'&status_nilai=belum');
        $resCombo->assertOk();
        $this->assertCount(1, $resCombo->viewData('attempts'));
        $this->assertEquals($mhsA2->id, $resCombo->viewData('attempts')->first()->user_id);

        // Pastikan tanpa N+1: jumlah query konstan (< 15 query) saat render halaman lengkap
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($this->dosen)->get(route('dosen.nilai', $test))->assertOk();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThan(15, $queryCount);
    }

    public function test_live_monitoring_escapes_xss_payloads_and_removes_innerhtml_while_keeping_json_contract(): void
    {
        $xssJudul = '<script>alert("judul")</script>';
        $xssMatkul = '<img src=x onerror=alert("matkul")>';
        $xssKelas = '<svg onload=alert("kelas")>';
        $xssNama = '<img src=x onerror=alert("nama")>';
        $xssNim = '"><script>alert("nim")</script>';
        $xssSoal = '<b onmouseover=alert("soal")>Soal XSS</b>';
        $xssJawaban = '<script>alert("jawaban")</script>';

        $classroom = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => $xssMatkul,
            'nama_kelas' => $xssKelas,
            'prodi' => 'Informatika',
            'kode_kelas' => 'XSS001',
            'is_open' => true,
        ]);

        $mhs = User::create([
            'name' => $xssNama,
            'email' => 'mhs_xss@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => $xssNim,
        ]);
        $classroom->mahasiswas()->attach($mhs->id);

        $test = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => $xssJudul,
            'materi' => 'Keamanan Web',
            'tipe_ujian' => 'essai',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 60,
            'sifat' => 'fleksibel',
        ]);

        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $classroom->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
        ]);

        $question = Question::create([
            'test_id' => $test->id,
            'tipe' => 'essai',
            'pertanyaan' => $xssSoal,
        ]);

        $attempt = Attempt::create([
            'test_id' => $test->id,
            'user_id' => $mhs->id,
            'started_at' => now()->subMinutes(5),
            'question_ids' => [$question->id],
        ]);

        Answer::create([
            'attempt_id' => $attempt->id,
            'question_id' => $question->id,
            'jawaban_essai' => $xssJawaban,
        ]);

        // 1. HTML view: Blade melakukan escaping dan script polling tidak memakai innerHTML
        $htmlRes = $this->actingAs($this->dosen)->get(route('dosen.live-monitoring', $test));
        $htmlRes->assertOk()
            ->assertDontSee($xssJudul, false)
            ->assertDontSee($xssMatkul, false)
            ->assertDontSee($xssKelas, false)
            ->assertDontSee('innerHTML', false)
            ->assertSee('replaceChildren', false)
            ->assertSee('textContent', false);

        // 2. JSON endpoint mempertahankan kontrak struktur yang sama
        $jsonRes = $this->actingAs($this->dosen)->getJson(route('dosen.live-monitoring', $test));
        $jsonRes->assertOk()
            ->assertJson([
                'status' => 'success',
                'test' => [
                    'id' => $test->id,
                    'judul' => $xssJudul,
                    'tipe_ujian' => 'essai',
                ],
            ])
            ->assertJsonPath('attempts.0.user.name', $xssNama)
            ->assertJsonPath('attempts.0.user.nomor_induk', $xssNim)
            ->assertJsonPath('attempts.0.answers.0.pertanyaan', $xssSoal)
            ->assertJsonPath('attempts.0.answers.0.jawaban_essai', $xssJawaban)
            ->assertJsonStructure([
                'status',
                'test' => ['id', 'judul', 'materi', 'tipe_ujian', 'kkm', 'jumlah_soal_tampil', 'peserta_count'],
                'server_time',
                'attempts' => [
                    '*' => [
                        'attempt_id',
                        'attempt_count',
                        'user' => ['id', 'name', 'nomor_induk', 'avatar', 'prodi', 'kelas', 'prodi_kelas'],
                        'started_at',
                        'finished_at',
                        'is_finished',
                        'is_expired',
                        'nilai',
                        'is_passed',
                        'updated_at',
                        'answers' => [
                            '*' => ['id', 'question_id', 'pertanyaan', 'tipe', 'pilihan', 'jawaban_essai', 'updated_at'],
                        ],
                    ],
                ],
            ]);
    }

    public function test_nilai_view_renders_essay_master_detail_per_question_and_pg_compact_table(): void
    {
        $mhsSelesai = User::create([
            'name' => 'Mahasiswa Selesai',
            'email' => 'mhs_master_1@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022301',
        ]);
        $mhsAktif = User::create([
            'name' => 'Mahasiswa Aktif',
            'email' => 'mhs_master_2@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A022302',
        ]);

        $essayTest = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => 'UTS Esai Arsitektur',
            'tipe_ujian' => 'essai',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 90,
            'sifat' => 'fleksibel',
            'kkm' => 75,
        ]);

        $q1 = Question::create([
            'test_id' => $essayTest->id,
            'tipe' => 'essai',
            'pertanyaan' => 'Jelaskan konsep pipeline CPU!',
        ]);
        $q2 = Question::create([
            'test_id' => $essayTest->id,
            'tipe' => 'essai',
            'pertanyaan' => 'Bandingkan RISC dan CISC!',
        ]);

        $attSelesai = Attempt::create([
            'test_id' => $essayTest->id,
            'user_id' => $mhsSelesai->id,
            'started_at' => now()->subMinutes(50),
            'finished_at' => now()->subMinutes(10),
            'nilai' => null,
            'question_ids' => [$q1->id, $q2->id],
        ]);
        Attempt::create([
            'test_id' => $essayTest->id,
            'user_id' => $mhsAktif->id,
            'started_at' => now()->subMinutes(15),
            'finished_at' => null,
            'nilai' => null,
            'question_ids' => [$q1->id, $q2->id],
        ]);

        Answer::create([
            'attempt_id' => $attSelesai->id,
            'question_id' => $q1->id,
            'jawaban_essai' => "Tahap fetch decode execute\n<b>bold</b>",
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $essayRes = $this->actingAs($this->dosen)->get(route('dosen.nilai', $essayTest));
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(15, $queryCount);
        $essayRes->assertOk()
            ->assertSee('Lihat Jawaban Esai')
            ->assertSee('Per Mahasiswa')
            ->assertSee('Per Soal')
            ->assertSee('Soal #1')
            ->assertSee('Soal #2')
            ->assertSee('1/2')
            ->assertSee('Belum dijawab')
            ->assertSee('Simpan Nilai')
            ->assertSee('Sedang Mengerjakan')
            ->assertSee('Tahap fetch decode execute<br />', false)
            ->assertSee('&lt;b&gt;bold&lt;/b&gt;', false)
            ->assertDontSee('innerHTML', false)
            ->assertDontSee('outerHTML', false);

        $pgTest = Test::create([
            'dosen_id' => $this->dosen->id,
            'judul' => 'Kuis PG Murni',
            'tipe_ujian' => 'pilihan_ganda',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 45,
            'sifat' => 'fleksibel',
            'kkm' => 70,
        ]);

        Attempt::create([
            'test_id' => $pgTest->id,
            'user_id' => $mhsSelesai->id,
            'started_at' => now()->subMinutes(30),
            'finished_at' => now()->subMinutes(5),
            'nilai' => 85,
        ]);

        $this->actingAs($this->dosen)->get(route('dosen.nilai', $pgTest))
            ->assertOk()
            ->assertSee('Mahasiswa Selesai')
            ->assertSee('85')
            ->assertDontSee('Per Soal')
            ->assertDontSee('Per Mahasiswa');
    }
}

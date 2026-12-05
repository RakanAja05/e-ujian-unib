<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\Test;
use App\Models\TestSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassroomWorkspaceAndGradesTest extends TestCase
{
    use RefreshDatabase;

    private User $dosenA;

    private User $dosenB;

    private User $mhsA;

    private User $mhsB;

    private User $mhsLuar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosenA = User::create([
            'name' => 'Dosen Alpha',
            'email' => 'dosen_alpha@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'dosen',
            'nomor_induk' => '19880101',
        ]);

        $this->dosenB = User::create([
            'name' => 'Dosen Beta',
            'email' => 'dosen_beta@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'dosen',
            'nomor_induk' => '19880102',
        ]);

        $this->mhsA = User::create([
            'name' => 'Andi Pratama',
            'email' => 'andi.rahasia@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A024001',
            'prodi' => 'Informatika',
            'kelas' => 'A',
        ]);

        $this->mhsB = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.rahasia@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A024002',
            'prodi' => 'Sistem Informasi',
            'kelas' => 'A',
        ]);

        $this->mhsLuar = User::create([
            'name' => 'Citra Luar',
            'email' => 'citra@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A024003',
            'prodi' => 'Informatika',
            'kelas' => 'A',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeClassroom(User $dosen, string $matkul, string $kelas, string $kode): Classroom
    {
        return Classroom::create([
            'dosen_id' => $dosen->id,
            'nama_matkul' => $matkul,
            'nama_kelas' => $kelas,
            'prodi' => 'Informatika',
            'semester' => 'Ganjil 2026/2027',
            'kode_kelas' => $kode,
            'is_open' => true,
        ]);
    }

    private function makeTest(User $dosen, string $judul, array $overrides = []): Test
    {
        return Test::create(array_merge([
            'dosen_id' => $dosen->id,
            'judul' => $judul,
            'tipe_ujian' => 'pilihan_ganda',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'durasi' => 60,
            'sifat' => 'fleksibel',
            'jumlah_soal_tampil' => 10,
            'kkm' => 70,
        ], $overrides));
    }

    public function test_dashboards_are_classroom_first_and_bank_tes_and_legacy_kelas_routes_work(): void
    {
        $kelasA = $this->makeClassroom($this->dosenA, 'Basis Data', 'TI-A', 'BASDA2');
        $test = $this->makeTest($this->dosenA, 'Kuis Rahasia Bank Tes');

        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasA->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ]);

        // Dashboard Dosen menampilkan daftar kelas (bukan daftar tes mentah)
        $this->actingAs($this->dosenA)
            ->get(route('dosen.index'))
            ->assertOk()
            ->assertSee('Basis Data')
            ->assertSee('Masuk Kelas')
            ->assertSee('Bank Tes')
            ->assertDontSee('Kuis Rahasia Bank Tes');

        // /dosen/kelas sinkron (tidak 404)
        $this->actingAs($this->dosenA)
            ->get(route('dosen.kelas.index'))
            ->assertOk()
            ->assertSee('Basis Data');

        // Bank Tes berada di /dosen/tes
        $this->actingAs($this->dosenA)
            ->get(route('dosen.tes.index'))
            ->assertOk()
            ->assertSee('Kuis Rahasia Bank Tes');

        // Dashboard Mahasiswa sebelum gabung: form gabung kelas tampil, kelas belum ada
        $this->actingAs($this->mhsA)
            ->get(route('mhs.index'))
            ->assertOk()
            ->assertSee('GABUNG KELAS MATA KULIAH')
            ->assertDontSee('Basis Data')
            ->assertDontSee('Kuis Rahasia Bank Tes');

        // Gabung kelas dari dashboard /mahasiswa berhasil
        $this->actingAs($this->mhsA)
            ->post(route('mhs.kelas.join'), ['kode_kelas' => 'BASDA2'])
            ->assertRedirect(route('mhs.index'))
            ->assertSessionHas('ok');

        // Dashboard Mahasiswa menampilkan kartu kelas (bukan tes mentah), dan /mahasiswa/kelas tidak 404
        $this->actingAs($this->mhsA)
            ->get(route('mhs.index'))
            ->assertOk()
            ->assertSee('Basis Data')
            ->assertSee('Masuk Kelas')
            ->assertDontSee('Kuis Rahasia Bank Tes');

        $this->actingAs($this->mhsA)
            ->get(route('mhs.kelas.index'))
            ->assertOk()
            ->assertSee('Basis Data');
    }

    public function test_workspace_isolation_blocks_non_member_and_other_dosen_and_hides_student_emails(): void
    {
        $kelasA = $this->makeClassroom($this->dosenA, 'Algoritma', 'TI-A', 'ALGOA2');
        $kelasA->mahasiswas()->attach([$this->mhsA->id, $this->mhsB->id]);

        $test = $this->makeTest($this->dosenA, 'UTS Algoritma');
        $schedule = TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasA->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ]);

        // Mahasiswa bukan anggota ditolak 403 di seluruh tab
        foreach (['tes', 'mahasiswa', 'nilai'] as $tab) {
            $this->actingAs($this->mhsLuar)
                ->get(route('mhs.kelas.show', [$kelasA, 'tab' => $tab]))
                ->assertForbidden();
        }

        // Mahasiswa anggota dapat melihat Tab Mahasiswa tanpa kebocoran email
        $this->actingAs($this->mhsA)
            ->get(route('mhs.kelas.show', [$kelasA, 'tab' => 'mahasiswa']))
            ->assertOk()
            ->assertSee('Dosen Alpha')
            ->assertSee('Andi Pratama')
            ->assertSee('Budi Santoso')
            ->assertSee('G1A024002')
            ->assertSee('Sistem Informasi')
            ->assertDontSee('andi.rahasia@unib.ac.id')
            ->assertDontSee('budi.rahasia@unib.ac.id');

        // Dosen B ditolak 403 di semua tab dan aksi attach/detach kelas Dosen A
        foreach (['tes', 'mahasiswa', 'nilai'] as $tab) {
            $this->actingAs($this->dosenB)
                ->get(route('dosen.kelas.show', [$kelasA, 'tab' => $tab]))
                ->assertForbidden();
        }

        $testB = $this->makeTest($this->dosenB, 'Tes Dosen B');
        $this->actingAs($this->dosenB)
            ->post(route('dosen.kelas.attach-test', $kelasA), [
                'test_id' => $testB->id,
                'tanggal' => now()->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ])
            ->assertForbidden();

        $this->actingAs($this->dosenB)
            ->delete(route('dosen.kelas.detach-test', [$kelasA, $schedule]))
            ->assertForbidden();
    }

    public function test_dosen_can_attach_and_detach_existing_test_across_classes_with_anti_idor(): void
    {
        $kelasA = $this->makeClassroom($this->dosenA, 'Pemrograman Web', 'TI-A', 'WEBA23');
        $kelasB = $this->makeClassroom($this->dosenA, 'Pemrograman Web', 'TI-B', 'WEBB23');

        $testA = $this->makeTest($this->dosenA, 'Kuis HTML & CSS');
        $testMilikDosenB = $this->makeTest($this->dosenB, 'Tes Milik Dosen B');

        TestSchedule::create([
            'test_id' => $testA->id,
            'classroom_id' => $kelasA->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
        ]);

        // Anti-IDOR: Dosen A tidak boleh melampirkan tes milik Dosen B
        $this->actingAs($this->dosenA)
            ->post(route('dosen.kelas.attach-test', $kelasB), [
                'test_id' => $testMilikDosenB->id,
                'tanggal' => now()->toDateString(),
                'jam_mulai' => '13:00',
                'jam_selesai' => '15:00',
            ])
            ->assertForbidden();

        // Dosen A melampirkan tes yang sudah ada ke Kelas B
        $this->actingAs($this->dosenA)
            ->post(route('dosen.kelas.attach-test', $kelasB), [
                'test_id' => $testA->id,
                'tanggal' => now()->addDay()->toDateString(),
                'jam_mulai' => '13:00',
                'jam_selesai' => '15:00',
            ])
            ->assertRedirect(route('dosen.kelas.show', [$kelasB, 'tab' => 'tes']))
            ->assertSessionHas('ok');

        // Hanya ada 1 record Test, namun 2 TestSchedule
        $this->assertSame(1, Test::where('judul', 'Kuis HTML & CSS')->count());
        $scheduleB = TestSchedule::where('test_id', $testA->id)
            ->where('classroom_id', $kelasB->id)
            ->firstOrFail();

        // Menjadwalkan tes yang sama kedua kali ke kelas yang sama ditolak validasi
        $this->actingAs($this->dosenA)
            ->post(route('dosen.kelas.attach-test', $kelasB), [
                'test_id' => $testA->id,
                'tanggal' => now()->addDay()->toDateString(),
                'jam_mulai' => '15:30',
                'jam_selesai' => '17:00',
            ])
            ->assertSessionHasErrors('test_id');

        // Lepas tes dari Kelas B tidak menghapus Test maupun jadwal di Kelas A
        $this->actingAs($this->dosenA)
            ->delete(route('dosen.kelas.detach-test', [$kelasB, $scheduleB]))
            ->assertRedirect(route('dosen.kelas.show', [$kelasB, 'tab' => 'tes']))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('test_schedules', ['id' => $scheduleB->id]);
        $this->assertDatabaseHas('tests', ['id' => $testA->id]);
        $this->assertDatabaseHas('test_schedules', [
            'test_id' => $testA->id,
            'classroom_id' => $kelasA->id,
        ]);
    }

    public function test_mahasiswa_grades_tab_calculates_totals_averages_remedial_and_essay_null_accurately(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(10, 0));

        $kelas = $this->makeClassroom($this->dosenA, 'Struktur Data', 'TI-A', 'STRD23');
        $kelas->mahasiswas()->attach($this->mhsA->id);

        $tesPg1 = $this->makeTest($this->dosenA, 'Kuis Stack & Queue', ['kkm' => 70]);
        $tesPg2 = $this->makeTest($this->dosenA, 'Kuis Tree & Graph', ['kkm' => 70]);
        $tesEsai = $this->makeTest($this->dosenA, 'UTS Esai Struktur Data', ['tipe_ujian' => 'essai', 'kkm' => 70]);
        $tesAktif = $this->makeTest($this->dosenA, 'Kuis Sedang Jalan', ['kkm' => 70]);

        foreach ([$tesPg1, $tesPg2, $tesEsai, $tesAktif] as $i => $t) {
            TestSchedule::create([
                'test_id' => $t->id,
                'classroom_id' => $kelas->id,
                'tanggal' => now()->toDateString(),
                'jam_mulai' => sprintf('%02d:00', 8 + $i),
                'jam_selesai' => '23:00',
            ]);
        }

        // Tes PG 1: remedial (attempt 1 = 50, attempt 2 = 85 -> primary 85)
        Attempt::create([
            'test_id' => $tesPg1->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subHours(3),
            'finished_at' => now()->subHours(2),
            'nilai' => 50,
        ]);
        Attempt::create([
            'test_id' => $tesPg1->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHour(),
            'nilai' => 85,
        ]);

        // Tes PG 2: nilai 0 valid (bukan null!) -> harus ikut dihitung (Total = 85 + 0 = 85, Rata-rata = 42.5)
        Attempt::create([
            'test_id' => $tesPg2->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHour(),
            'nilai' => 0,
        ]);

        // Tes Esai: selesai tapi nilai null -> Menunggu Penilaian (tidak menurunkan rata-rata)
        Attempt::create([
            'test_id' => $tesEsai->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(10),
            'nilai' => null,
        ]);

        // Tes Aktif: belum selesai -> Sedang Dikerjakan, tombol Lihat Hasil tidak boleh muncul
        Attempt::create([
            'test_id' => $tesAktif->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subMinutes(5),
            'finished_at' => null,
            'nilai' => null,
        ]);

        $res = $this->actingAs($this->mhsA)
            ->get(route('mhs.kelas.show', [$kelas, 'tab' => 'nilai']))
            ->assertOk();

        $res->assertSee('85')
            ->assertSee('42.5')
            ->assertSee('2 dari 4 tes sudah dinilai')
            ->assertSee('Lulus')
            ->assertSee('Perlu Remedial')
            ->assertSee('Menunggu Penilaian')
            ->assertSee('Sedang Dikerjakan');

        // Link Lihat Hasil hanya boleh untuk 3 tes yang selesai, tidak untuk $tesAktif
        $res->assertSee(route('mhs.hasil', [$tesPg1, 'classroom_id' => $kelas->id]), false);
        $res->assertSee(route('mhs.hasil', [$tesEsai, 'classroom_id' => $kelas->id]), false);
        $res->assertDontSee(route('mhs.hasil', [$tesAktif, 'classroom_id' => $kelas->id]), false);
    }

    public function test_dosen_gradebook_matrix_renders_accurate_scores_totals_averages_and_search(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(10, 0));

        $kelas = $this->makeClassroom($this->dosenA, 'Jaringan Komputer', 'TI-A', 'JARK23');
        $kelas->mahasiswas()->attach([$this->mhsA->id, $this->mhsB->id]);

        $tesPg = $this->makeTest($this->dosenA, 'Kuis TCP/IP', ['kkm' => 70]);
        $tesEsai = $this->makeTest($this->dosenA, 'Esai Routing', ['tipe_ujian' => 'essai', 'kkm' => 70]);
        $tesAktif = $this->makeTest($this->dosenA, 'Praktikum Subnetting', ['kkm' => 70]);

        foreach ([$tesPg, $tesEsai, $tesAktif] as $i => $t) {
            TestSchedule::create([
                'test_id' => $t->id,
                'classroom_id' => $kelas->id,
                'tanggal' => now()->toDateString(),
                'jam_mulai' => sprintf('%02d:00', 8 + $i),
                'jam_selesai' => '23:00',
            ]);
        }

        // mhsA: PG remedial (60 -> 80), Esai menunggu nilai (null), Praktikum sedang mengerjakan
        Attempt::create([
            'test_id' => $tesPg->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHours(1),
            'nilai' => 60,
        ]);
        Attempt::create([
            'test_id' => $tesPg->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(30),
            'nilai' => 80,
        ]);
        Attempt::create([
            'test_id' => $tesEsai->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(20),
            'nilai' => null,
        ]);
        Attempt::create([
            'test_id' => $tesAktif->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subMinutes(10),
            'finished_at' => null,
            'nilai' => null,
        ]);

        // mhsB: PG = 90, Esai = 75 -> Total = 165, Rata-rata = 82.5
        Attempt::create([
            'test_id' => $tesPg->id,
            'user_id' => $this->mhsB->id,
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHour(),
            'nilai' => 90,
        ]);
        Attempt::create([
            'test_id' => $tesEsai->id,
            'user_id' => $this->mhsB->id,
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(15),
            'nilai' => 75,
        ]);

        $res = $this->actingAs($this->dosenA)
            ->get(route('dosen.kelas.show', [$kelas, 'tab' => 'nilai']))
            ->assertOk();

        $res->assertSee('Andi Pratama')
            ->assertSee('Budi Santoso')
            ->assertSee('80')
            ->assertSee('Menunggu Nilai')
            ->assertSee(route('dosen.nilai', [$tesEsai, 'classroom_id' => $kelas->id]), false)
            ->assertSee('Sedang Mengerjakan')
            ->assertSee('165')
            ->assertSee('82.5');

        // Pencarian berdasarkan NIM
        $searchRes = $this->actingAs($this->dosenA)
            ->get(route('dosen.kelas.show', [$kelas, 'tab' => 'nilai', 'q' => 'G1A024002']))
            ->assertOk();

        $searchRes->assertSee('Budi Santoso')
            ->assertDontSee('Andi Pratama');
    }
}

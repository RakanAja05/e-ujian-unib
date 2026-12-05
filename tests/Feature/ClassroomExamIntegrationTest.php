<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\Question;
use App\Models\Test;
use App\Models\TestSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClassroomExamIntegrationTest extends TestCase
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
            'name' => 'Mahasiswa Alpha',
            'email' => 'mhs_alpha@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A024101',
            'prodi' => 'Informatika',
            'kelas' => 'A',
        ]);

        $this->mhsB = User::create([
            'name' => 'Mahasiswa Beta',
            'email' => 'mhs_beta@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A024102',
            'prodi' => 'Informatika',
            'kelas' => 'B',
        ]);

        $this->mhsLuar = User::create([
            'name' => 'Mahasiswa Luar',
            'email' => 'mhs_luar@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A024103',
            'prodi' => 'Informatika',
            'kelas' => 'A', // Sengaja sama dengan kelas A untuk bukti akses tidak lagi memakai users.kelas
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createTestWithQuestion(User $dosen, array $overrides = []): Test
    {
        $test = Test::create(array_merge([
            'dosen_id' => $dosen->id,
            'judul' => 'UTS Basis Data',
            'tipe_ujian' => 'pilihan_ganda',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 60,
            'sifat' => 'fleksibel',
            'jumlah_soal_tampil' => 1,
            'kkm' => 70,
        ], $overrides));

        Question::create([
            'test_id' => $test->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Apa kepanjangan SQL?',
            'opsi_a' => 'Structured Query Language',
            'opsi_b' => 'Simple Query List',
            'opsi_c' => 'Sequential Query Language',
            'opsi_d' => 'Standard Question Language',
            'jawaban_benar' => 'a',
        ]);

        return $test;
    }

    public function test_single_test_scheduled_for_two_classes_enforces_per_class_window_and_membership(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(10, 0));

        $kelasA = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Basis Data',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'BASDA2',
            'is_open' => true,
        ]);
        $kelasB = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Basis Data',
            'nama_kelas' => 'TI-B',
            'kode_kelas' => 'BASDB2',
            'is_open' => true,
        ]);

        $kelasA->mahasiswas()->attach($this->mhsA->id);
        $kelasB->mahasiswas()->attach($this->mhsB->id);

        $test = $this->createTestWithQuestion($this->dosenA);

        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasA->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ]);
        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasB->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ]);

        // Mahasiswa Kelas A: melihat kelasnya di dashboard, melihat tes di ruang kelas, & bisa mulai ujian
        $this->actingAs($this->mhsA)
            ->get(route('mhs.index'))
            ->assertOk()
            ->assertSee('Basis Data')
            ->assertSee('TI-A')
            ->assertDontSee('UTS Basis Data');
        $this->actingAs($this->mhsA)
            ->get(route('mhs.kelas.show', $kelasA))
            ->assertOk()
            ->assertSee('UTS Basis Data');
        $this->actingAs($this->mhsA)
            ->get(route('mhs.mulai', $test))
            ->assertOk();

        // Mahasiswa Kelas B: jadwal besok -> ditolak mulai ujian
        $this->actingAs($this->mhsB)
            ->get(route('mhs.mulai', $test))
            ->assertRedirect()
            ->assertSessionHas('err', 'Tes belum dibuka atau sudah berakhir.');
        $this->assertDatabaseMissing('attempts', [
            'test_id' => $test->id,
            'user_id' => $this->mhsB->id,
        ]);

        // Mahasiswa di luar kedua kelas (meskipun users.kelas === 'A'): ditolak di ruang kelas & semua endpoint ujian
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.index'))
            ->assertOk()
            ->assertDontSee('Basis Data');
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.kelas.show', $kelasA))
            ->assertForbidden();
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.mulai', $test))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('err');
        $this->actingAs($this->mhsLuar)
            ->postJson(route('mhs.autosave', $test), ['question_id' => 1, 'pilihan' => 'a'])
            ->assertForbidden();
        $this->actingAs($this->mhsLuar)
            ->post(route('mhs.kirim', $test), [])
            ->assertForbidden();
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.remedial', $test))
            ->assertRedirect(route('dashboard'));
    }

    public function test_dosen_cannot_schedule_test_to_another_dosens_classroom_anti_idor(): void
    {
        $kelasMilikDosenA = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Algoritma',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'ALGOA2',
            'is_open' => true,
        ]);
        $kelasMilikDosenB = Classroom::create([
            'dosen_id' => $this->dosenB->id,
            'nama_matkul' => 'Grafika',
            'nama_kelas' => 'TI-B',
            'kode_kelas' => 'GRAFB2',
            'is_open' => true,
        ]);

        // Store dengan classroom_id milik Dosen B harus ditolak
        $this->actingAs($this->dosenA)
            ->post(route('dosen.store'), [
                'judul' => 'Tes IDOR Store',
                'durasi' => 60,
                'sifat' => 'fleksibel',
                'schedules' => [
                    [
                        'classroom_id' => $kelasMilikDosenB->id,
                        'tanggal' => now()->toDateString(),
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '10:00',
                    ],
                ],
            ])
            ->assertSessionHasErrors('schedules.0.classroom_id');

        $this->assertDatabaseMissing('tests', ['judul' => 'Tes IDOR Store']);

        // Store dengan classroom_id milik sendiri berhasil
        $this->actingAs($this->dosenA)
            ->post(route('dosen.store'), [
                'judul' => 'Tes Sah Dosen A',
                'durasi' => 60,
                'sifat' => 'fleksibel',
                'schedules_submitted' => '1',
                'schedules' => [
                    [
                        'classroom_id' => $kelasMilikDosenA->id,
                        'tanggal' => now()->toDateString(),
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '10:00',
                    ],
                ],
            ])
            ->assertRedirect();

        $test = Test::where('judul', 'Tes Sah Dosen A')->firstOrFail();
        $this->assertDatabaseHas('test_schedules', [
            'test_id' => $test->id,
            'classroom_id' => $kelasMilikDosenA->id,
        ]);

        // Update mencoba mengganti ke classroom_id milik Dosen B harus ditolak tanpa mengubah jadwal lama
        $this->actingAs($this->dosenA)
            ->put(route('dosen.update', $test), [
                'judul' => 'Tes Sah Dosen A',
                'durasi' => 60,
                'sifat' => 'fleksibel',
                'schedules_submitted' => '1',
                'schedules' => [
                    [
                        'classroom_id' => $kelasMilikDosenB->id,
                        'tanggal' => now()->toDateString(),
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '10:00',
                    ],
                ],
            ])
            ->assertSessionHasErrors('schedules.0.classroom_id');

        $this->assertDatabaseHas('test_schedules', [
            'test_id' => $test->id,
            'classroom_id' => $kelasMilikDosenA->id,
        ]);
        $this->assertDatabaseMissing('test_schedules', [
            'test_id' => $test->id,
            'classroom_id' => $kelasMilikDosenB->id,
        ]);
    }

    public function test_student_joining_class_by_code_immediately_sees_and_can_access_class_exam(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(9, 0));

        $kelas = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Sistem Operasi',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'SYS234',
            'is_open' => true,
        ]);

        $test = $this->createTestWithQuestion($this->dosenA, ['judul' => 'Kuis Proses & Thread']);
        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelas->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '11:00',
        ]);

        // Sebelum gabung kelas: kelas & ruang kelas tidak bisa diakses dan ujian ditolak
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.index'))
            ->assertOk()
            ->assertDontSee('Sistem Operasi');
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.kelas.show', $kelas))
            ->assertForbidden();
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.mulai', $test))
            ->assertRedirect(route('dashboard'));

        // Gabung kelas dengan kode
        $this->actingAs($this->mhsLuar)
            ->post(route('mhs.kelas.join'), ['kode_kelas' => 'sys234'])
            ->assertRedirect(route('mhs.index'))
            ->assertSessionHas('ok');

        // Langsung melihat kelas di dashboard, melihat ujian di ruang kelas, & bisa mengakses ujian kelas
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.index'))
            ->assertOk()
            ->assertSee('Sistem Operasi')
            ->assertSee('TI-A');
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.kelas.show', $kelas))
            ->assertOk()
            ->assertSee('Kuis Proses &amp; Thread', false);
        $this->actingAs($this->mhsLuar)
            ->get(route('mhs.mulai', $test))
            ->assertOk();
    }

    public function test_single_device_lock_blocks_second_login_during_active_classroom_scheduled_exam(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(10, 0));

        $kelasAktif = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Jaringan Komputer',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'JARKM2',
            'is_open' => true,
        ]);
        $kelasBesok = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Jaringan Komputer',
            'nama_kelas' => 'TI-B',
            'kode_kelas' => 'JARKM3',
            'is_open' => true,
        ]);

        $kelasAktif->mahasiswas()->attach($this->mhsA->id);
        $kelasBesok->mahasiswas()->attach($this->mhsB->id);

        $test = $this->createTestWithQuestion($this->dosenA, ['judul' => 'Ujian Jaringan']);
        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasAktif->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ]);
        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasBesok->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ]);

        // Device 1 aktif untuk mhsA & mhsB
        DB::table('sessions')->insert([
            [
                'id' => 'device-1-mhs-a',
                'user_id' => $this->mhsA->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Device 1',
                'payload' => 'dummy',
                'last_activity' => now()->timestamp,
            ],
            [
                'id' => 'device-1-mhs-b',
                'user_id' => $this->mhsB->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Device 1',
                'payload' => 'dummy',
                'last_activity' => now()->timestamp,
            ],
        ]);

        Attempt::create([
            'test_id' => $test->id,
            'user_id' => $this->mhsA->id,
            'started_at' => now()->subMinutes(10),
            'finished_at' => null,
        ]);
        Attempt::create([
            'test_id' => $test->id,
            'user_id' => $this->mhsB->id,
            'started_at' => now()->subMinutes(10),
            'finished_at' => null,
        ]);

        // mhsA sedang dalam jadwal kelas aktif -> login perangkat kedua ditolak
        $this->post('/login', [
            'email' => $this->mhsA->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // mhsB jadwal kelasnya besok -> tidak terblokir multi-device lock
        $this->post('/login', [
            'email' => $this->mhsB->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->mhsB);
    }

    public function test_mahasiswa_cannot_update_nomor_induk_via_profile(): void
    {
        $this->actingAs($this->mhsA)
            ->get(route('profil'))
            ->assertOk()
            ->assertDontSee('name="nomor_induk"', false)
            ->assertSee($this->mhsA->nomor_induk);

        $this->actingAs($this->mhsA)
            ->post(route('profil.update'), [
                'name' => 'Nama Diubah',
                'nomor_induk' => 'G1A999999',
                'prodi' => 'Arsitektur',
                'kelas' => 'E',
            ])
            ->assertRedirect();

        $fresh = $this->mhsA->fresh();
        $this->assertSame('Nama Diubah', $fresh->name);
        $this->assertSame('G1A024101', $fresh->nomor_induk);
        $this->assertSame('Informatika', $fresh->prodi);
        $this->assertSame('A', $fresh->kelas);
    }

    public function test_live_monitoring_uses_per_student_classroom_schedule_for_ketat_deadline(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(10, 30));

        $kelasA = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Kalkulus',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'KALK23',
            'is_open' => true,
        ]);
        $kelasB = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Kalkulus',
            'nama_kelas' => 'TI-B',
            'kode_kelas' => 'KALK24',
            'is_open' => true,
        ]);

        $kelasA->mahasiswas()->attach($this->mhsA->id);
        $kelasB->mahasiswas()->attach($this->mhsB->id);

        // Fallback jam_selesai = 14:00, tetapi jadwal kelas A berakhir jam 10:00
        $test = $this->createTestWithQuestion($this->dosenA, [
            'judul' => 'Ujian Ketat Live',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '14:00',
            'durasi' => 120,
            'sifat' => 'ketat',
        ]);

        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasA->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
        ]);
        TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasB->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '12:00',
        ]);

        // Kedua mahasiswa mulai 09:30 (durasi penuh = 11:30).
        // Pada jam 10:30, kelas A (ketat 10:00) sudah expired, kelas B (ketat 12:00) belum expired.
        Attempt::create([
            'test_id' => $test->id,
            'user_id' => $this->mhsA->id,
            'started_at' => Carbon::today()->setTime(9, 30),
            'finished_at' => null,
        ]);
        Attempt::create([
            'test_id' => $test->id,
            'user_id' => $this->mhsB->id,
            'started_at' => Carbon::today()->setTime(9, 30),
            'finished_at' => null,
        ]);

        $response = $this->actingAs($this->dosenA)->getJson(route('dosen.live-monitoring', $test));
        $response->assertOk();

        $byUser = collect($response->json('attempts'))->keyBy('user.id');
        $this->assertTrue($byUser->get($this->mhsA->id)['is_expired']);
        $this->assertFalse($byUser->get($this->mhsB->id)['is_expired']);
    }

    public function test_schedule_for_is_deterministic_when_student_enrolled_in_multiple_scheduled_classes(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(10, 0));

        $kelasBesok = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Matkul',
            'nama_kelas' => 'Reguler',
            'kode_kelas' => 'REG234',
            'is_open' => true,
        ]);
        $kelasAktif = Classroom::create([
            'dosen_id' => $this->dosenA->id,
            'nama_matkul' => 'Matkul',
            'nama_kelas' => 'Tambahan',
            'kode_kelas' => 'TMB234',
            'is_open' => true,
        ]);

        $this->mhsA->enrolledClassrooms()->attach([$kelasBesok->id, $kelasAktif->id]);

        $test = $this->createTestWithQuestion($this->dosenA);

        $schBesok = TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasBesok->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
        ]);
        $schAktif = TestSchedule::create([
            'test_id' => $test->id,
            'classroom_id' => $kelasAktif->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]);

        $test->load('schedules');
        $picked = $test->scheduleFor($this->mhsA);
        $this->assertNotNull($picked);
        $this->assertSame($schAktif->id, $picked->id);
        $this->assertNotSame($schBesok->id, $picked->id);
    }
}

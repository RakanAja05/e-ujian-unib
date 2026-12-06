<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\Question;
use App\Models\Test;
use App\Models\TestSchedule;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Mockery;
use Tests\TestCase;

class SecurityAndAuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::create([
            'name' => 'Dosen Sec',
            'email' => 'dosen_sec@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'dosen',
            'nomor_induk' => '19900101',
        ]);

        $this->mahasiswa = User::create([
            'name' => 'Mhs Sec',
            'email' => 'mhs_sec@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => '240509500',
            'prodi' => 'Informatika',
            'kelas' => 'A',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeTest(array $overrides = []): Test
    {
        return Test::create(array_merge([
            'dosen_id' => $this->dosen->id,
            'judul' => 'Ujian Sec',
            'tipe_ujian' => 'pilihan_ganda',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'durasi' => 60,
            'sifat' => 'fleksibel',
            'jumlah_soal_tampil' => 1,
            'kkm' => 70,
        ], $overrides));
    }

    private function makeQuestion(Test $test, string $benar = 'b'): Question
    {
        return Question::create([
            'test_id' => $test->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Soal rahasia?',
            'opsi_a' => 'A1', 'opsi_b' => 'B1', 'opsi_c' => 'C1', 'opsi_d' => 'D1',
            'jawaban_benar' => $benar,
        ]);
    }

    public function test_hasil_blocked_when_attempt_not_finished_including_active_remedial(): void
    {
        $test = $this->makeTest(['kkm' => 75]);
        $q = $this->makeQuestion($test);

        $this->actingAs($this->mahasiswa)->get(route('mhs.mulai', $test))->assertOk();
        $this->actingAs($this->mahasiswa)->postJson(route('mhs.autosave', $test), [
            'question_id' => $q->id,
            'pilihan' => 'a',
        ])->assertOk();

        $this->actingAs($this->mahasiswa)->get(route('mhs.hasil', $test))
            ->assertRedirect(route('mhs.mulai', $test))
            ->assertSessionHas('err');

        // selesaikan attempt 1 (salah -> 0 < KKM), lalu remedial aktif
        $this->actingAs($this->mahasiswa)->post(route('mhs.kirim', $test), ['jawaban' => [$q->id => 'a']]);
        $this->actingAs($this->mahasiswa)->get(route('mhs.mulai', $test))->assertOk();
        $this->assertSame(2, Attempt::where('user_id', $this->mahasiswa->id)->count());

        $this->actingAs($this->mahasiswa)->get(route('mhs.hasil', $test))
            ->assertRedirect(route('mhs.mulai', $test))
            ->assertSessionHas('err');
    }

    public function test_hasil_hides_answer_key_until_student_schedule_ends(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(12, 0));
        $test = $this->makeTest();
        $q = $this->makeQuestion($test);

        $this->actingAs($this->mahasiswa)->get(route('mhs.mulai', $test))->assertOk();
        $this->actingAs($this->mahasiswa)->post(route('mhs.kirim', $test), ['jawaban' => [$q->id => 'b']]);

        $res = $this->actingAs($this->mahasiswa)->get(route('mhs.hasil', $test));
        $res->assertOk()
            ->assertDontSee('Kunci:')
            ->assertSee('Kunci jawaban baru ditampilkan setelah jadwal ujian berakhir.')
            ->assertDontSee('body good', false)
            ->assertDontSee('body bad', false);

        Carbon::setTestNow(Carbon::tomorrow()->setTime(1, 0));
        $this->actingAs($this->mahasiswa)->get(route('mhs.hasil', $test))
            ->assertOk()
            ->assertSee('Kunci: B');
    }

    public function test_hasil_key_visibility_follows_per_class_schedule(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(12, 0));
        $test = $this->makeTest();
        $q = $this->makeQuestion($test);

        $kelasA = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Pemrograman',
            'nama_kelas' => 'A',
            'prodi' => 'Informatika',
            'kode_kelas' => 'KLSSEC2',
            'is_open' => true,
        ]);
        $kelasB = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Pemrograman',
            'nama_kelas' => 'B',
            'prodi' => 'Informatika',
            'kode_kelas' => 'KLSSEC3',
            'is_open' => true,
        ]);

        TestSchedule::create([
            'test_id' => $test->id, 'classroom_id' => $kelasA->id,
            'tanggal' => now()->toDateString(), 'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
        ]);
        TestSchedule::create([
            'test_id' => $test->id, 'classroom_id' => $kelasB->id,
            'tanggal' => now()->toDateString(), 'jam_mulai' => '11:00', 'jam_selesai' => '14:00',
        ]);

        $mhsB = User::create([
            'name' => 'Mhs B', 'email' => 'mhs_b@unib.ac.id', 'password' => bcrypt('password'),
            'role' => 'mahasiswa', 'nomor_induk' => '240509501', 'prodi' => 'Informatika', 'kelas' => 'B',
        ]);

        $kelasA->mahasiswas()->attach($this->mahasiswa->id);
        $kelasB->mahasiswas()->attach($mhsB->id);

        // Kelas A: jadwal sudah lewat, attempt selesai
        Attempt::create([
            'test_id' => $test->id, 'user_id' => $this->mahasiswa->id, 'question_ids' => [$q->id],
            'started_at' => now()->subHours(3), 'finished_at' => now()->subHours(2), 'nilai' => 100,
        ])->answers()->create(['question_id' => $q->id, 'jawaban' => 'b', 'benar' => true]);

        // Kelas B: jadwal berlangsung, sudah submit
        $this->actingAs($mhsB)->get(route('mhs.mulai', $test))->assertOk();
        $this->actingAs($mhsB)->post(route('mhs.kirim', $test), ['jawaban' => [$q->id => 'b']]);

        $this->actingAs($this->mahasiswa)->get(route('mhs.hasil', $test))
            ->assertOk()->assertSee('Kunci: B');
        $this->actingAs($mhsB)->get(route('mhs.hasil', $test))
            ->assertOk()->assertDontSee('Kunci:');
    }

    public function test_question_hides_jawaban_benar_on_serialization_without_breaking_dosen_soal_view(): void
    {
        $test = $this->makeTest();
        $q = $this->makeQuestion($test, 'c');

        $this->assertArrayNotHasKey('jawaban_benar', $q->toArray());
        $this->assertStringNotContainsString('jawaban_benar', $q->toJson());

        $res = $this->actingAs($this->dosen)->get(route('dosen.soal', $test));
        $res->assertOk();
        $this->assertMatchesRegularExpression('/<div class="good">\s*C\. C1/', $res->getContent());
    }

    public function test_public_registration_always_forces_mahasiswa_role(): void
    {
        $this->get(route('register'))->assertOk()
            ->assertDontSee('name="role"', false)
            ->assertDontSee('value="dosen"', false);

        foreach (['dosen' => 'a', 'admin' => 'b'] as $role => $suffix) {
            $this->post(route('register'), [
                'name' => "Reg {$suffix}",
                'email' => "reg_{$suffix}@unib.ac.id",
                'nomor_induk' => "9900{$suffix}",
                'role' => $role,
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ]);
            $this->assertSame('mahasiswa', User::where('email', "reg_{$suffix}@unib.ac.id")->firstOrFail()->role);
            auth()->logout();
        }
    }

    public function test_mahasiswa_cannot_update_prodi_or_kelas_in_profile_while_dosen_still_can(): void
    {
        $res = $this->actingAs($this->mahasiswa)->get(route('profil'));
        $res->assertOk()
            ->assertSee('readonly disabled', false)
            ->assertDontSee('name="prodi"', false)
            ->assertDontSee('name="kelas"', false);

        $this->actingAs($this->mahasiswa)->post(route('profil.update'), [
            'name' => 'Mahasiswa Baru', 'prodi' => 'Teknik Sipil', 'kelas' => 'E',
        ]);
        $m = $this->mahasiswa->fresh();
        $this->assertSame('Mahasiswa Baru', $m->name);
        $this->assertSame('Informatika', $m->prodi);
        $this->assertSame('A', $m->kelas);

        $this->actingAs($this->dosen)->post(route('profil.update'), [
            'name' => 'Dosen Update', 'prodi' => 'Sistem Informasi', 'kelas' => 'B',
        ]);
        $d = $this->dosen->fresh();
        $this->assertSame('Dosen Update', $d->name);
        $this->assertSame('Sistem Informasi', $d->prodi);
        $this->assertSame('B', $d->kelas);
    }

    public function test_nonaktif_account_blocked_on_password_login_google_callback_and_otp_verify(): void
    {
        $user = User::create([
            'name' => 'Nonaktif', 'email' => 'nonaktif@unib.ac.id', 'password' => bcrypt('password'),
            'role' => 'mahasiswa', 'status' => 'nonaktif',
        ]);

        $this->post(route('login'), ['email' => 'nonaktif@unib.ac.id', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getEmail')->andReturn('nonaktif@unib.ac.id');
        $googleUser->shouldReceive('getName')->andReturn('Nonaktif');
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('google_otp');
        $this->assertGuest();

        $this->withSession([
            'google_otp' => [
                'user_id' => $user->id,
                'code_hash' => bcrypt('123456'),
                'expires_at' => now()->addMinutes(10)->timestamp,
                'attempts' => 0,
            ],
        ])->post(route('google.otp.verify'), ['code' => '123456'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('google_otp');
        $this->assertGuest();
    }

    public function test_google_callback_removes_stateless_fallback_logs_error_and_hides_raw_exception_message(): void
    {
        Log::spy();

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andThrow(new InvalidStateException('RAW_INTERNAL_OAUTH_SECRET'));
        $provider->shouldNotReceive('stateless');
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $msg = session('errors')->first('email');
        $this->assertSame('Gagal masuk dengan Google. Silakan coba lagi.', $msg);
        $this->assertStringNotContainsString('RAW_INTERNAL_OAUTH_SECRET', $msg);
        Log::shouldHaveReceived('error')->atLeast()->once();
    }

    public function test_app_service_provider_forces_https_urls_only_in_production(): void
    {
        (new AppServiceProvider($this->app))->boot();
        $this->assertStringStartsWith('http://', asset('css/app.css'));
        $this->assertStringStartsWith('http://', route('login'));

        try {
            $this->app->detectEnvironment(fn () => 'production');
            (new AppServiceProvider($this->app))->boot();

            $this->assertStringStartsWith('https://', asset('css/app.css'));
            $this->assertStringStartsWith('https://', route('login'));
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
            URL::forceScheme(null);
        }
    }
}

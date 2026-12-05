<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClassroomManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;

    private User $dosenB;

    private User $mahasiswa;

    private User $mahasiswaB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::create([
            'name' => 'Dosen A',
            'email' => 'dosen_a@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'dosen',
            'nomor_induk' => '19900101',
        ]);

        $this->dosenB = User::create([
            'name' => 'Dosen B',
            'email' => 'dosen_b@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'dosen',
            'nomor_induk' => '19900102',
        ]);

        $this->mahasiswa = User::create([
            'name' => 'Mahasiswa A',
            'email' => 'mhs_a@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A024001',
            'prodi' => 'Informatika',
            'kelas' => 'A',
        ]);

        $this->mahasiswaB = User::create([
            'name' => 'Mahasiswa B',
            'email' => 'mhs_b@unib.ac.id',
            'password' => bcrypt('password'),
            'role' => 'mahasiswa',
            'nomor_induk' => 'G1A024002',
            'prodi' => 'Informatika',
            'kelas' => 'B',
        ]);
    }

    public function test_generate_kode_kelas_is_six_chars_uppercase_without_ambiguous_chars_and_unique(): void
    {
        $existing = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Basis Data',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'ABCDEF',
            'is_open' => true,
        ]);

        for ($i = 0; $i < 50; $i++) {
            $kode = Classroom::generateKodeKelas();
            $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/', $kode);
            $this->assertNotSame($existing->kode_kelas, $kode);
        }
    }

    public function test_classroom_user_enforces_unique_pair_and_cascades_on_classroom_delete(): void
    {
        $classroom = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Pemrograman Web',
            'nama_kelas' => 'TI-B',
            'kode_kelas' => Classroom::generateKodeKelas(),
            'is_open' => true,
        ]);

        $classroom->mahasiswas()->attach($this->mahasiswa->id);

        $this->assertDatabaseHas('classroom_user', [
            'classroom_id' => $classroom->id,
            'user_id' => $this->mahasiswa->id,
        ]);

        try {
            DB::table('classroom_user')->insert([
                'classroom_id' => $classroom->id,
                'user_id' => $this->mahasiswa->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected QueryException on duplicate classroom_user pair.');
        } catch (QueryException $e) {
            $this->assertTrue(true);
        }

        $classroom->delete();

        $this->assertDatabaseMissing('classroom_user', [
            'classroom_id' => $classroom->id,
            'user_id' => $this->mahasiswa->id,
        ]);
    }

    public function test_dosen_can_crud_classroom_and_auto_generate_unique_kode_kelas(): void
    {
        $this->actingAs($this->dosen)
            ->get(route('dosen.kelas.index'))
            ->assertOk()
            ->assertSee('Kelas');

        $this->actingAs($this->dosen)
            ->get(route('dosen.kelas.create'))
            ->assertOk();

        $res1 = $this->actingAs($this->dosen)->post(route('dosen.kelas.store'), [
            'nama_matkul' => 'Algoritma & Struktur Data',
            'nama_kelas' => 'TI-A',
            'prodi' => 'Informatika',
            'semester' => 'Ganjil 2026/2027',
        ]);

        $classroom1 = Classroom::where('nama_matkul', 'Algoritma & Struktur Data')->firstOrFail();
        $res1->assertRedirect(route('dosen.kelas.show', $classroom1));
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/', $classroom1->kode_kelas);
        $this->assertTrue($classroom1->is_open);

        $this->actingAs($this->dosen)->post(route('dosen.kelas.store'), [
            'nama_matkul' => 'Jaringan Komputer',
            'nama_kelas' => 'TI-B',
        ]);

        $classroom2 = Classroom::where('nama_matkul', 'Jaringan Komputer')->firstOrFail();
        $this->assertNotSame($classroom1->kode_kelas, $classroom2->kode_kelas);

        $this->actingAs($this->dosen)
            ->get(route('dosen.kelas.show', $classroom1))
            ->assertOk()
            ->assertSee('Algoritma &amp; Struktur Data', false)
            ->assertSee('TI-A')
            ->assertSee($classroom1->kode_kelas);

        $this->actingAs($this->dosen)
            ->get(route('dosen.kelas.edit', $classroom1))
            ->assertOk();

        $oldKode = $classroom1->kode_kelas;

        $this->actingAs($this->dosen)
            ->put(route('dosen.kelas.update', $classroom1), [
                'nama_matkul' => 'Struktur Data Lanjut',
                'nama_kelas' => 'TI-A1',
                'prodi' => 'Sistem Informasi',
                'semester' => 'Genap 2026/2027',
            ])
            ->assertRedirect(route('dosen.kelas.show', $classroom1));

        $classroom1->refresh();
        $this->assertSame('Struktur Data Lanjut', $classroom1->nama_matkul);
        $this->assertSame('TI-A1', $classroom1->nama_kelas);
        $this->assertSame('Sistem Informasi', $classroom1->prodi);
        $this->assertSame('Genap 2026/2027', $classroom1->semester);
        $this->assertSame($oldKode, $classroom1->kode_kelas);

        $this->actingAs($this->dosen)
            ->delete(route('dosen.kelas.destroy', $classroom1))
            ->assertRedirect(route('dosen.index'));

        $this->assertDatabaseMissing('classrooms', ['id' => $classroom1->id]);
    }

    public function test_dosen_ownership_isolation_blocks_other_dosen(): void
    {
        $classroom = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Kecerdasan Buatan',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'KDBUAT',
            'is_open' => true,
        ]);
        $classroom->mahasiswas()->attach($this->mahasiswa->id);

        $this->actingAs($this->dosenB)->get(route('dosen.kelas.show', $classroom))->assertForbidden();
        $this->actingAs($this->dosenB)->get(route('dosen.kelas.edit', $classroom))->assertForbidden();
        $this->actingAs($this->dosenB)->put(route('dosen.kelas.update', $classroom), [
            'nama_matkul' => 'Dibajak',
            'nama_kelas' => 'XX',
        ])->assertForbidden();
        $this->actingAs($this->dosenB)->delete(route('dosen.kelas.destroy', $classroom))->assertForbidden();
        $this->actingAs($this->dosenB)->post(route('dosen.kelas.regenerate', $classroom))->assertForbidden();
        $this->actingAs($this->dosenB)->post(route('dosen.kelas.toggle-open', $classroom))->assertForbidden();
        $this->actingAs($this->dosenB)->delete(route('dosen.kelas.remove-mahasiswa', [$classroom, $this->mahasiswa]))->assertForbidden();

        $classroom->refresh();
        $this->assertSame('Kecerdasan Buatan', $classroom->nama_matkul);
        $this->assertSame('KDBUAT', $classroom->kode_kelas);
        $this->assertTrue($classroom->is_open);
        $this->assertDatabaseHas('classroom_user', [
            'classroom_id' => $classroom->id,
            'user_id' => $this->mahasiswa->id,
        ]);
    }

    public function test_dosen_can_toggle_is_open_and_regenerate_kode(): void
    {
        $classroom = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Sistem Operasi',
            'nama_kelas' => 'TI-C',
            'kode_kelas' => 'SYSOP2',
            'is_open' => true,
        ]);

        $this->actingAs($this->dosen)
            ->post(route('dosen.kelas.toggle-open', $classroom))
            ->assertRedirect(route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa']));
        $this->assertFalse($classroom->fresh()->is_open);

        $this->actingAs($this->dosen)
            ->post(route('dosen.kelas.toggle-open', $classroom))
            ->assertRedirect(route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa']));
        $this->assertTrue($classroom->fresh()->is_open);

        $this->actingAs($this->dosen)
            ->post(route('dosen.kelas.regenerate', $classroom))
            ->assertRedirect(route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa']));

        $newKode = $classroom->fresh()->kode_kelas;
        $this->assertNotSame('SYSOP2', $newKode);
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/', $newKode);
    }

    public function test_mahasiswa_join_flow_handles_normalization_closed_invalid_duplicate_and_leave(): void
    {
        $classroom = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Rekayasa Perangkat Lunak',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'RPL234',
            'is_open' => false,
        ]);

        $this->actingAs($this->mahasiswa)
            ->get(route('mhs.kelas.index'))
            ->assertOk()
            ->assertSee('Kelas');

        $this->actingAs($this->mahasiswa)
            ->post(route('mhs.kelas.join'), ['kode_kelas' => 'TIDAKADA'])
            ->assertRedirect()
            ->assertSessionHas('err');
        $this->assertDatabaseCount('classroom_user', 0);

        $this->actingAs($this->mahasiswa)
            ->post(route('mhs.kelas.join'), ['kode_kelas' => 'RPL234'])
            ->assertRedirect()
            ->assertSessionHas('err');
        $this->assertDatabaseCount('classroom_user', 0);

        $classroom->update(['is_open' => true]);

        $this->actingAs($this->mahasiswa)
            ->post(route('mhs.kelas.join'), ['kode_kelas' => '  rpl234  '])
            ->assertRedirect(route('mhs.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('classroom_user', [
            'classroom_id' => $classroom->id,
            'user_id' => $this->mahasiswa->id,
        ]);

        $this->actingAs($this->mahasiswa)
            ->get(route('mhs.kelas.index'))
            ->assertOk()
            ->assertSee('Rekayasa Perangkat Lunak');

        $this->actingAs($this->mahasiswa)
            ->post(route('mhs.kelas.join'), ['kode_kelas' => 'RPL234'])
            ->assertRedirect()
            ->assertSessionHas('err');
        $this->assertSame(1, $classroom->mahasiswas()->where('users.id', $this->mahasiswa->id)->count());

        $this->actingAs($this->mahasiswa)
            ->delete(route('mhs.kelas.leave', $classroom))
            ->assertRedirect(route('mhs.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('classroom_user', [
            'classroom_id' => $classroom->id,
            'user_id' => $this->mahasiswa->id,
        ]);
    }

    public function test_dosen_can_remove_mahasiswa_from_classroom(): void
    {
        $classroom = Classroom::create([
            'dosen_id' => $this->dosen->id,
            'nama_matkul' => 'Keamanan Informasi',
            'nama_kelas' => 'TI-A',
            'kode_kelas' => 'SEC234',
            'is_open' => true,
        ]);
        $classroom->mahasiswas()->attach($this->mahasiswa->id);

        $this->actingAs($this->dosen)
            ->delete(route('dosen.kelas.remove-mahasiswa', [$classroom, $this->mahasiswa]))
            ->assertRedirect(route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa']))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('classroom_user', [
            'classroom_id' => $classroom->id,
            'user_id' => $this->mahasiswa->id,
        ]);
    }

    public function test_role_isolation_between_dosen_and_mahasiswa_classroom_routes(): void
    {
        $this->actingAs($this->mahasiswa)->get('/dosen/kelas')->assertForbidden();
        $this->actingAs($this->dosen)->get('/mahasiswa/kelas')->assertForbidden();
    }
}

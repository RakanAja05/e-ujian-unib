<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    private function own(Classroom $classroom): Classroom
    {
        abort_unless($classroom->dosen_id === auth()->id(), 403);

        return $classroom;
    }

    private function rules(): array
    {
        return [
            'nama_matkul' => 'required|string|max:255',
            'nama_kelas' => 'required|string|max:100',
            'prodi' => 'nullable|string|max:255',
            'semester' => 'nullable|string|max:100',
        ];
    }

    public function dosenIndex(): View
    {
        $classrooms = auth()->user()
            ->classrooms()
            ->withCount('mahasiswas')
            ->latest()
            ->get();

        return view('dosen.kelas.index', compact('classrooms'));
    }

    public function create(): View
    {
        return view('dosen.kelas.form', [
            'classroom' => new Classroom(['is_open' => true]),
            'prodiList' => User::PRODI_LIST,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $classroom = auth()->user()->classrooms()->create([
            ...$data,
            'kode_kelas' => Classroom::generateKodeKelas(),
            'is_open' => true,
        ]);

        return redirect()
            ->route('dosen.kelas.show', $classroom)
            ->with('ok', 'Kelas berhasil dibuat.');
    }

    public function show(Classroom $classroom): View
    {
        $this->own($classroom);
        $classroom->load(['mahasiswas' => fn ($query) => $query->orderBy('name')]);

        return view('dosen.kelas.show', compact('classroom'));
    }

    public function edit(Classroom $classroom): View
    {
        $this->own($classroom);

        return view('dosen.kelas.form', [
            'classroom' => $classroom,
            'prodiList' => User::PRODI_LIST,
        ]);
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $this->own($classroom);
        $data = $request->validate($this->rules());
        $classroom->update($data);

        return redirect()
            ->route('dosen.kelas.show', $classroom)
            ->with('ok', 'Kelas berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        $this->own($classroom)->delete();

        return redirect()
            ->route('dosen.kelas.index')
            ->with('ok', 'Kelas berhasil dihapus.');
    }

    public function regenerateKode(Classroom $classroom): RedirectResponse
    {
        $this->own($classroom);
        $classroom->update(['kode_kelas' => Classroom::generateKodeKelas()]);

        return redirect()
            ->route('dosen.kelas.show', $classroom)
            ->with('ok', 'Kode kelas berhasil diperbarui.');
    }

    public function toggleOpen(Classroom $classroom): RedirectResponse
    {
        $this->own($classroom);
        $nextState = ! $classroom->is_open;
        $classroom->update(['is_open' => $nextState]);

        $msg = $nextState
            ? 'Pendaftaran kelas berhasil dibuka.'
            : 'Pendaftaran kelas berhasil ditutup.';

        return redirect()
            ->route('dosen.kelas.show', $classroom)
            ->with('ok', $msg);
    }

    public function removeMahasiswa(Classroom $classroom, User $mahasiswa): RedirectResponse
    {
        $this->own($classroom);
        $classroom->mahasiswas()->detach($mahasiswa->id);

        return redirect()
            ->route('dosen.kelas.show', $classroom)
            ->with('ok', 'Mahasiswa berhasil dikeluarkan dari kelas.');
    }

    public function mahasiswaIndex(): View
    {
        $classrooms = auth()->user()
            ->enrolledClassrooms()
            ->with('dosen:id,name,nomor_induk')
            ->withCount('mahasiswas')
            ->orderByPivot('created_at', 'desc')
            ->get();

        return view('mahasiswa.kelas', compact('classrooms'));
    }

    public function join(Request $request): RedirectResponse
    {
        $request->validate(
            ['kode_kelas' => 'required|string|max:32'],
            ['kode_kelas.required' => 'Kode kelas wajib diisi.']
        );

        $kode = strtoupper(trim((string) $request->input('kode_kelas')));
        $classroom = Classroom::where('kode_kelas', $kode)->first();

        if (! $classroom) {
            return back()->withInput()->with('err', 'Kode kelas tidak ditemukan.');
        }

        $userId = auth()->id();

        if ($classroom->mahasiswas()->where('users.id', $userId)->exists()) {
            return back()->withInput()->with('err', 'Anda sudah bergabung di kelas ini.');
        }

        if (! $classroom->is_open) {
            return back()->withInput()->with('err', 'Pendaftaran kelas ini sedang ditutup.');
        }

        try {
            $classroom->mahasiswas()->attach($userId);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->with('err', 'Anda sudah bergabung di kelas ini.');
        }

        return redirect()
            ->route('mhs.kelas.index')
            ->with('ok', "Berhasil bergabung ke kelas {$classroom->nama_matkul} ({$classroom->nama_kelas}).");
    }

    public function leave(Classroom $classroom): RedirectResponse
    {
        auth()->user()->enrolledClassrooms()->detach($classroom->id);

        return redirect()
            ->route('mhs.kelas.index')
            ->with('ok', 'Anda berhasil keluar dari kelas.');
    }
}

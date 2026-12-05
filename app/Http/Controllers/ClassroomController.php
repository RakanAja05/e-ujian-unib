<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\Test;
use App\Models\TestSchedule;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            ->withCount(['mahasiswas', 'testSchedules'])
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

    public function show(Request $request, Classroom $classroom): View
    {
        $this->own($classroom);
        $tab = in_array($request->query('tab'), ['tes', 'mahasiswa', 'nilai'], true)
            ? $request->query('tab')
            : 'tes';

        $classroom->loadCount(['mahasiswas', 'testSchedules']);

        $schedules = $classroom->testSchedules()
            ->with(['test' => fn ($query) => $query->withCount('questions')])
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();

        $availableTests = collect();
        $gradebookRows = collect();
        $searchQuery = trim((string) $request->query('q', ''));

        if ($tab === 'tes') {
            $scheduledTestIds = $schedules->pluck('test_id')->all();
            $availableTests = auth()->user()
                ->tests()
                ->when($scheduledTestIds !== [], fn ($query) => $query->whereNotIn('id', $scheduledTestIds))
                ->orderByDesc('id')
                ->get(['id', 'judul', 'tipe_ujian', 'durasi', 'sifat']);
        } elseif ($tab === 'mahasiswa') {
            $classroom->load([
                'mahasiswas' => fn ($query) => $query
                    ->select('users.id', 'users.name', 'users.nomor_induk', 'users.prodi', 'users.kelas')
                    ->orderBy('users.name')
                    ->orderBy('users.nomor_induk'),
            ]);
        } elseif ($tab === 'nilai') {
            $students = $classroom->mahasiswas()
                ->select('users.id', 'users.name', 'users.nomor_induk', 'users.prodi', 'users.kelas')
                ->orderBy('users.name')
                ->orderBy('users.nomor_induk')
                ->get();

            if ($searchQuery !== '') {
                $keyword = mb_strtolower($searchQuery);
                $students = $students->filter(function ($student) use ($keyword) {
                    $name = mb_strtolower($student->name ?? '');
                    $nim = mb_strtolower($student->nomor_induk ?? '');

                    return str_contains($name, $keyword) || str_contains($nim, $keyword);
                })->values();
            }

            $testIds = $schedules->pluck('test_id')->unique()->values()->all();
            $studentIds = $students->pluck('id')->values()->all();

            $attemptsByKey = ($testIds !== [] && $studentIds !== [])
                ? Attempt::select('id', 'test_id', 'user_id', 'started_at', 'finished_at', 'nilai')
                    ->whereIn('test_id', $testIds)
                    ->whereIn('user_id', $studentIds)
                    ->orderBy('id')
                    ->get()
                    ->groupBy(fn ($attempt) => $attempt->test_id.'_'.$attempt->user_id)
                : collect();

            $gradebookRows = $students->map(function ($student) use ($schedules, $attemptsByKey) {
                $cells = [];
                $scoredValues = [];

                foreach ($schedules as $schedule) {
                    $test = $schedule->test;
                    $userAttempts = $attemptsByKey->get($schedule->test_id.'_'.$student->id, collect());

                    if ($userAttempts->isEmpty()) {
                        $cells[$schedule->test_id] = [
                            'status' => 'belum',
                            'nilai' => null,
                            'is_passed' => false,
                            'attempt_count' => 0,
                            'test_id' => $schedule->test_id,
                        ];

                        continue;
                    }

                    $latest = $userAttempts->last();
                    $primary = Test::pickPrimaryAttempt($userAttempts);

                    if ($latest->finished_at === null) {
                        $cells[$schedule->test_id] = [
                            'status' => 'mengerjakan',
                            'nilai' => null,
                            'is_passed' => false,
                            'attempt_count' => $userAttempts->count(),
                            'test_id' => $schedule->test_id,
                        ];

                        continue;
                    }

                    if ($primary->nilai === null) {
                        $cells[$schedule->test_id] = [
                            'status' => 'menunggu',
                            'nilai' => null,
                            'is_passed' => false,
                            'attempt_count' => $primary->attempt_count,
                            'test_id' => $schedule->test_id,
                        ];

                        continue;
                    }

                    $score = (float) $primary->nilai;
                    $kkm = (float) ($test?->kkm ?? 70);
                    $scoredValues[] = $score;

                    $cells[$schedule->test_id] = [
                        'status' => 'dinilai',
                        'nilai' => $score,
                        'is_passed' => $score >= $kkm,
                        'attempt_count' => $primary->attempt_count,
                        'test_id' => $schedule->test_id,
                    ];
                }

                $gradedCount = count($scoredValues);

                return [
                    'student' => $student,
                    'cells' => $cells,
                    'graded_count' => $gradedCount,
                    'total_nilai' => $gradedCount > 0 ? round(array_sum($scoredValues), 2) : null,
                    'rata_rata' => $gradedCount > 0 ? round(array_sum($scoredValues) / $gradedCount, 2) : null,
                ];
            });
        }

        return view('dosen.kelas.show', [
            'classroom' => $classroom,
            'tab' => $tab,
            'schedules' => $schedules,
            'availableTests' => $availableTests,
            'gradebookRows' => $gradebookRows,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function attachTest(Request $request, Classroom $classroom): RedirectResponse
    {
        $this->own($classroom);

        if ($request->filled('test_id')) {
            $targetTest = Test::find($request->input('test_id'));
            if ($targetTest && $targetTest->dosen_id !== auth()->id()) {
                abort(403, 'Anda tidak berhak menjadwalkan tes milik dosen lain.');
            }
        }

        $data = $request->validate([
            'test_id' => [
                'required',
                'integer',
                Rule::exists('tests', 'id')->where('dosen_id', auth()->id()),
                Rule::unique('test_schedules', 'test_id')->where('classroom_id', $classroom->id),
            ],
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
        ], [
            'test_id.exists' => 'Tes yang dipilih tidak valid atau bukan milik Anda.',
            'test_id.unique' => 'Tes tersebut sudah terjadwal di kelas ini.',
        ]);

        try {
            $classroom->testSchedules()->create($data);
        } catch (UniqueConstraintViolationException) {
            return redirect()
                ->route('dosen.kelas.show', [$classroom, 'tab' => 'tes'])
                ->with('err', 'Tes tersebut sudah terjadwal di kelas ini.');
        }

        return redirect()
            ->route('dosen.kelas.show', [$classroom, 'tab' => 'tes'])
            ->with('ok', 'Tes berhasil dijadwalkan ke kelas ini.');
    }

    public function detachTest(Classroom $classroom, TestSchedule $schedule): RedirectResponse
    {
        $this->own($classroom);
        abort_unless($schedule->classroom_id === $classroom->id, 404);

        $schedule->delete();

        return redirect()
            ->route('dosen.kelas.show', [$classroom, 'tab' => 'tes'])
            ->with('ok', 'Tes berhasil dilepas dari kelas ini.');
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
            ->route('dosen.index')
            ->with('ok', 'Kelas berhasil dihapus.');
    }

    public function regenerateKode(Classroom $classroom): RedirectResponse
    {
        $this->own($classroom);
        $classroom->update(['kode_kelas' => Classroom::generateKodeKelas()]);

        return redirect()
            ->route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa'])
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
            ->route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa'])
            ->with('ok', $msg);
    }

    public function removeMahasiswa(Classroom $classroom, User $mahasiswa): RedirectResponse
    {
        $this->own($classroom);
        $classroom->mahasiswas()->detach($mahasiswa->id);

        return redirect()
            ->route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa'])
            ->with('ok', 'Mahasiswa berhasil dikeluarkan dari kelas.');
    }

    public function mahasiswaIndex(): View
    {
        $classrooms = auth()->user()
            ->enrolledClassrooms()
            ->with([
                'dosen:id,name,nomor_induk',
                'testSchedules:id,classroom_id,test_id,tanggal,jam_mulai,jam_selesai',
            ])
            ->withCount(['mahasiswas', 'testSchedules'])
            ->orderByPivot('created_at', 'desc')
            ->get();

        foreach ($classrooms as $classroom) {
            $classroom->active_tests_count = $classroom->testSchedules
                ->filter(fn (TestSchedule $schedule) => $schedule->berlangsung())
                ->count();
        }

        return view('mahasiswa.kelas', compact('classrooms'));
    }

    public function mahasiswaShow(Request $request, Classroom $classroom): View
    {
        $user = auth()->user();
        abort_unless(
            $classroom->mahasiswas()->where('users.id', $user->id)->exists(),
            403,
            'Anda tidak terdaftar di kelas ini.'
        );

        $tab = in_array($request->query('tab'), ['tes', 'mahasiswa', 'nilai'], true)
            ? $request->query('tab')
            : 'tes';

        $classroom->load('dosen:id,name,nomor_induk')
            ->loadCount(['mahasiswas', 'testSchedules']);

        $schedules = $classroom->testSchedules()
            ->with('test:id,dosen_id,judul,materi,tipe_ujian,durasi,sifat,kkm,tanggal,jam_mulai,jam_selesai')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();

        $participants = collect();
        $testItems = collect();
        $gradedCount = 0;
        $totalTestsCount = $schedules->count();
        $totalNilai = null;
        $rataRata = null;

        if ($tab === 'mahasiswa') {
            $participants = $classroom->mahasiswas()
                ->select('users.id', 'users.name', 'users.nomor_induk', 'users.prodi')
                ->orderBy('users.name')
                ->orderBy('users.nomor_induk')
                ->get();
        } else {
            $testIds = $schedules->pluck('test_id')->unique()->values()->all();
            $attemptsByTest = $testIds !== []
                ? Attempt::select('id', 'test_id', 'user_id', 'started_at', 'finished_at', 'nilai')
                    ->where('user_id', $user->id)
                    ->whereIn('test_id', $testIds)
                    ->orderBy('id')
                    ->get()
                    ->groupBy('test_id')
                : collect();

            $scoredValues = [];

            $testItems = $schedules->map(function (TestSchedule $schedule) use ($attemptsByTest, &$scoredValues) {
                $test = $schedule->test;
                $userAttempts = $attemptsByTest->get($schedule->test_id, collect());
                $latest = $userAttempts->last();
                $primary = Test::pickPrimaryAttempt($userAttempts);

                $isActive = $latest && $latest->finished_at === null;
                $canViewResult = $latest && $latest->finished_at !== null;
                $kkm = (float) ($test?->kkm ?? 70);

                if ($schedule->berlangsung()) {
                    $windowStatus = 'berlangsung';
                } elseif ($schedule->selesai()) {
                    $windowStatus = 'selesai';
                } else {
                    $windowStatus = 'akan_datang';
                }

                $canRemedial = ! $isActive
                    && $latest
                    && $latest->finished_at !== null
                    && $test
                    && $test->isPilihanGanda()
                    && $latest->nilai !== null
                    && (float) $latest->nilai < $kkm
                    && $windowStatus === 'berlangsung';

                if ($userAttempts->isEmpty()) {
                    $gradeStatus = 'Belum Dikerjakan';
                } elseif ($isActive) {
                    $gradeStatus = 'Sedang Dikerjakan';
                } elseif ($primary?->nilai === null) {
                    $gradeStatus = 'Menunggu Penilaian';
                } elseif ((float) $primary->nilai >= $kkm) {
                    $gradeStatus = 'Lulus';
                } else {
                    $gradeStatus = 'Perlu Remedial';
                }

                $displayScore = (! $isActive && $primary?->nilai !== null)
                    ? (float) $primary->nilai
                    : null;

                if ($primary?->nilai !== null) {
                    $scoredValues[] = (float) $primary->nilai;
                }

                return [
                    'schedule' => $schedule,
                    'test' => $test,
                    'window_status' => $windowStatus,
                    'latest_attempt' => $latest,
                    'primary_attempt' => $primary,
                    'is_active' => $isActive,
                    'can_view_result' => $canViewResult,
                    'can_remedial' => $canRemedial,
                    'grade_status' => $gradeStatus,
                    'display_score' => $displayScore,
                ];
            });

            $gradedCount = count($scoredValues);
            if ($gradedCount > 0) {
                $totalNilai = round(array_sum($scoredValues), 2);
                $rataRata = round($totalNilai / $gradedCount, 2);
            }
        }

        return view('mahasiswa.kelas-show', [
            'classroom' => $classroom,
            'tab' => $tab,
            'schedules' => $schedules,
            'participants' => $participants,
            'testItems' => $testItems,
            'gradedCount' => $gradedCount,
            'totalTestsCount' => $totalTestsCount,
            'totalNilai' => $totalNilai,
            'rataRata' => $rataRata,
        ]);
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

        auth()->user()->unsetRelation('enrolledClassrooms');

        return redirect()
            ->route('mhs.index')
            ->with('ok', "Berhasil bergabung ke kelas {$classroom->nama_matkul} ({$classroom->nama_kelas}).");
    }

    public function leave(Classroom $classroom): RedirectResponse
    {
        auth()->user()->enrolledClassrooms()->detach($classroom->id);
        auth()->user()->unsetRelation('enrolledClassrooms');

        return redirect()
            ->route('mhs.index')
            ->with('ok', 'Anda berhasil keluar dari kelas.');
    }
}

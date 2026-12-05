<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Test;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MahasiswaController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $user->load('enrolledClassrooms:id');

        $tests = Test::with('schedules.classroom')->orderByDesc('tanggal')->get()
            ->filter(fn ($t) => $t->isAccessibleBy($user))
            ->values();

        $attempts = Attempt::where('user_id', $user->id)
            ->orderBy('id')
            ->get()
            ->groupBy('test_id');

        $latestAttempts = $attempts->map(fn ($list) => $list->last());

        $aktif = $tests->filter(function ($t) use ($latestAttempts, $user) {
            if ($t->selesai($user)) {
                return false;
            }
            $att = $latestAttempts->get($t->id);
            if (! $att || ! $att->finished_at) {
                return true;
            }

            return $att->canRemedial();
        });

        $riwayat = $tests->reject(fn ($t) => $aktif->contains('id', $t->id));
        $schedulesByTest = $tests->mapWithKeys(fn ($t) => [$t->id => $t->scheduleFor($user)]);

        return view('mahasiswa.index', [
            'aktif' => $aktif,
            'riwayat' => $riwayat,
            'attempts' => $latestAttempts,
            'schedulesByTest' => $schedulesByTest,
        ]);
    }

    public function mulai(Test $test)
    {
        $test->loadMissing('schedules');
        $user = auth()->user();
        $user->loadMissing('enrolledClassrooms:id');

        if (! $test->isAccessibleBy($user)) {
            return redirect()->route('dashboard')->with('err', 'Ujian ini tidak diperuntukkan bagi kelas Anda.');
        }

        $userId = $user->id;

        $result = DB::transaction(function () use ($test, $user, $userId) {
            // Lock baris user untuk serialisasi per mahasiswa (mencegah double attempt simultan)
            User::where('id', $userId)->lockForUpdate()->first();

            $attempt = Attempt::where('test_id', $test->id)
                ->where('user_id', $userId)
                ->latest('id')
                ->first();

            // Tugas 4: Jika attempt belum selesai tapi deadline sudah lewat, auto-finalize
            if ($attempt && $attempt->finished_at === null) {
                $attempt->setRelation('user', $user);
                $deadline = $this->deadline($attempt, $test);
                if (now()->gt($deadline)) {
                    $this->finalizeAttempt($attempt, $test, $deadline);
                    $attempt->refresh();
                }
            }

            // Jika attempt sudah selesai (atau baru saja di-finalize karena expired)
            if ($attempt && $attempt->finished_at !== null) {
                $kkm = $test->kkm ?? 70;
                $canRemedial = ($test->tipe_ujian === 'pilihan_ganda' || empty($test->tipe_ujian))
                    && $attempt->nilai !== null
                    && (float) $attempt->nilai < (float) $kkm
                    && $test->berlangsung($user);

                if (! $canRemedial) {
                    return redirect()->route('mhs.hasil', $test);
                }

                // Memenuhi syarat remedial: siapkan pembuatan attempt baru
                $attempt = null;
            }

            // Jika belum ada attempt atau sedang memulai remedial baru
            if (! $attempt) {
                if (! $test->berlangsung($user)) {
                    return back()->with('err', 'Tes belum dibuka atau sudah berakhir.');
                }

                // Tugas 2: Guard bank soal kosong
                $isPilgan = ($test->tipe_ujian === 'pilihan_ganda' || empty($test->tipe_ujian));
                $availableCount = $isPilgan
                    ? $test->questions()->where('tipe', 'pilihan_ganda')->count()
                    : $test->questions()->count();

                if ($availableCount === 0) {
                    return redirect()->route('dashboard')->with('err', 'Soal ujian belum tersedia. Silakan hubungi dosen pengampu.');
                }

                // Pastikan tidak ada attempt aktif yang menggantung
                $existingActive = Attempt::where('test_id', $test->id)
                    ->where('user_id', $userId)
                    ->whereNull('finished_at')
                    ->first();

                if ($existingActive) {
                    $attempt = $existingActive;
                } else {
                    $limit = min($availableCount, $test->jumlah_soal_tampil ?? 30);
                    $questionIds = $isPilgan
                        ? $test->questions()->where('tipe', 'pilihan_ganda')->inRandomOrder()->limit($limit)->pluck('id')->toArray()
                        : $test->questions()->inRandomOrder()->limit($limit)->pluck('id')->toArray();

                    $attempt = Attempt::create([
                        'test_id' => $test->id,
                        'user_id' => $userId,
                        'started_at' => now(),
                        'question_ids' => $questionIds,
                    ]);
                }
            }

            return $attempt;
        });

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        $attempt = $result;
        $attempt->setRelation('user', $user);
        $deadline = $this->deadline($attempt, $test);

        if (! empty($attempt->question_ids) && is_array($attempt->question_ids)) {
            $questions = $test->questions()
                ->whereIn('id', $attempt->question_ids)
                ->get()
                ->sortBy(fn ($q) => array_search($q->id, $attempt->question_ids))
                ->values();
        } else {
            $questions = $test->questions()->orderBy('id')->get();
        }

        return view('mahasiswa.ujian', [
            'test' => $test,
            'attempt' => $attempt,
            'questions' => $questions,
            'sisaDetik' => max(0, now()->diffInSeconds($deadline, false)),
            'savedAnswers' => $attempt->answers()->get()->keyBy('question_id'),
        ]);
    }

    public function autosave(Request $r, Test $test)
    {
        $test->loadMissing('schedules');
        $user = auth()->user();
        $user->loadMissing('enrolledClassrooms:id');

        if (! $test->isAccessibleBy($user)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ujian ini tidak diperuntukkan bagi kelas Anda.',
            ], 403);
        }

        $validated = $r->validate([
            'question_id' => 'required|integer|exists:questions,id',
            'pilihan' => 'nullable|in:a,b,c,d',
            'jawaban' => 'nullable|in:a,b,c,d',
            'jawaban_essai' => 'nullable|string|max:65535',
        ]);

        $question = $test->questions()->where('id', $validated['question_id'])->first();

        return DB::transaction(function () use ($test, $user, $validated, $question) {
            $attempt = Attempt::where('test_id', $test->id)
                ->where('user_id', $user->id)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $attempt) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Sesi ujian tidak ditemukan. Silakan mulai ujian terlebih dahulu.',
                ], 404);
            }

            $attempt->setRelation('user', $user);
            $deadline = $this->deadline($attempt, $test);
            $wasFinished = $attempt->finished_at !== null;

            if ($wasFinished || now()->gt($deadline)) {
                if (! $wasFinished) {
                    $this->finalizeAttempt($attempt, $test, $deadline);
                }

                return response()->json([
                    'expired' => true,
                    'message' => $wasFinished ? 'Ujian sudah diselesaikan.' : 'Waktu ujian telah habis.',
                    'redirect' => route('mhs.hasil', $test),
                ], 409);
            }

            $allowedIds = is_array($attempt->question_ids)
                ? array_map('intval', $attempt->question_ids)
                : [];

            if (! $question || (! empty($allowedIds) && ! in_array((int) $validated['question_id'], $allowedIds, true))) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Soal tidak termasuk dalam daftar soal sesi ujian Anda.',
                ], 422);
            }

            $pilihan = $validated['pilihan'] ?? $validated['jawaban'] ?? null;
            $isPilgan = ($test->tipe_ujian === 'pilihan_ganda' || empty($test->tipe_ujian));
            $now = now();
            $nowStr = $now->toDateTimeString();

            $row = [
                'attempt_id' => $attempt->id,
                'question_id' => $question->id,
                'jawaban' => null,
                'jawaban_essai' => null,
                'benar' => false,
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ];
            $updateColumns = [];

            if ($isPilgan && $pilihan !== null) {
                $row['jawaban'] = $pilihan;
                $row['benar'] = strtolower($pilihan) === strtolower((string) $question->jawaban_benar);
                $updateColumns = ['jawaban', 'benar', 'updated_at'];
            } elseif (! $isPilgan && array_key_exists('jawaban_essai', $validated)) {
                $row['jawaban_essai'] = $validated['jawaban_essai'] ?? '';
                $row['benar'] = false;
                $updateColumns = ['jawaban_essai', 'benar', 'updated_at'];
            } else {
                if ($pilihan !== null) {
                    $row['jawaban'] = $pilihan;
                    $row['benar'] = strtolower($pilihan) === strtolower((string) $question->jawaban_benar);
                    $updateColumns[] = 'jawaban';
                    $updateColumns[] = 'benar';
                }
                if (array_key_exists('jawaban_essai', $validated)) {
                    $row['jawaban_essai'] = $validated['jawaban_essai'] ?? '';
                    $updateColumns[] = 'jawaban_essai';
                }
                if (! empty($updateColumns)) {
                    $updateColumns[] = 'updated_at';
                }
            }

            if (! empty($updateColumns)) {
                Answer::upsert(
                    [$row],
                    ['attempt_id', 'question_id'],
                    array_values(array_unique($updateColumns))
                );
            }

            $attempt->touch();

            return response()->json([
                'status' => 'saved',
                'updated_at' => $now->toIso8601String(),
            ]);
        });
    }

    public function remedial(Request $r, Test $test)
    {
        $test->loadMissing('schedules');
        auth()->user()->loadMissing('enrolledClassrooms:id');

        if (! $test->isAccessibleBy(auth()->user())) {
            return redirect()->route('dashboard')->with('err', 'Ujian ini tidak diperuntukkan bagi kelas Anda.');
        }

        return redirect()->route('mhs.mulai', $test);
    }

    public function kirim(Request $r, Test $test)
    {
        $test->loadMissing('schedules');
        $user = auth()->user();
        $user->loadMissing('enrolledClassrooms:id');

        if (! $test->isAccessibleBy($user)) {
            abort(403, 'Ujian ini tidak diperuntukkan bagi kelas Anda.');
        }

        $validated = $r->validate([
            'jawaban' => 'nullable|array',
            'jawaban.*' => 'nullable|in:a,b,c,d',
            'jawaban_essai' => 'nullable|array',
            'jawaban_essai.*' => 'nullable|string|max:65535',
        ]);
        $jawab = $validated['jawaban'] ?? [];
        $jawabanEssai = $validated['jawaban_essai'] ?? [];

        $result = DB::transaction(function () use ($test, $user, $jawab, $jawabanEssai) {
            $attempt = Attempt::where('test_id', $test->id)
                ->where('user_id', $user->id)
                ->latest('id')
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotensi kirim: jika attempt sudah selesai, jangan dinilai ulang dan jangan menimpa nilai
            if ($attempt->finished_at !== null) {
                return ['err' => null];
            }

            $attempt->setRelation('user', $user);
            $deadline = $this->deadline($attempt, $test);
            $graceSeconds = (int) config('exam.submit_grace_seconds', 60);
            $deadlineWithGrace = $deadline->copy()->addSeconds($graceSeconds);

            if (now()->gt($deadlineWithGrace)) {
                // Lewat batas toleransi (grace period): abaikan payload baru, finalize dari DB
                $this->finalizeAttempt($attempt, $test, $deadline);

                return ['err' => 'Waktu ujian telah habis.'];
            }

            if (! empty($attempt->question_ids) && is_array($attempt->question_ids)) {
                // Tugas 3: Ambil hanya soal yang MASIH ADA di database
                $questions = $test->questions()
                    ->whereIn('id', $attempt->question_ids)
                    ->get()
                    ->sortBy(fn ($q) => array_search($q->id, $attempt->question_ids))
                    ->values();
            } else {
                $questions = $test->questions()->get();
            }

            $existingAnswers = $attempt->answers()->get()->keyBy('question_id');
            $pilihanGanda = $questions->where('tipe', 'pilihan_ganda');
            $benar = 0;
            $nowStr = now()->toDateTimeString();
            $upsertRows = [];

            foreach ($questions as $q) {
                $existing = $existingAnswers->get($q->id);

                if ($q->tipe === 'pilihan_ganda') {
                    $submitted = $jawab[$q->id] ?? null;
                    $effectiveJawaban = ($submitted !== null && $submitted !== '') ? $submitted : $existing?->jawaban;
                    $ok = ($effectiveJawaban !== null && strtolower($effectiveJawaban) === strtolower((string) $q->jawaban_benar));
                    $benar += $ok ? 1 : 0;

                    $upsertRows[] = [
                        'attempt_id' => $attempt->id,
                        'question_id' => $q->id,
                        'jawaban' => $effectiveJawaban,
                        'jawaban_essai' => $existing?->jawaban_essai,
                        'benar' => $ok,
                        'created_at' => $nowStr,
                        'updated_at' => $nowStr,
                    ];
                } else {
                    $submittedEssay = $jawabanEssai[$q->id] ?? null;
                    $effectiveEssay = ($submittedEssay !== null && trim($submittedEssay) !== '')
                        ? $submittedEssay
                        : ($existing?->jawaban_essai ?? '');

                    $upsertRows[] = [
                        'attempt_id' => $attempt->id,
                        'question_id' => $q->id,
                        'jawaban' => $existing?->jawaban,
                        'jawaban_essai' => $effectiveEssay,
                        'benar' => false,
                        'created_at' => $nowStr,
                        'updated_at' => $nowStr,
                    ];
                }
            }

            if (! empty($upsertRows)) {
                Answer::upsert(
                    $upsertRows,
                    ['attempt_id', 'question_id'],
                    ['jawaban', 'jawaban_essai', 'benar', 'updated_at']
                );
            }

            // Jika tipe ujian adalah essai, nilai bernilai null (status: Menunggu Penilaian)
            // Jika pilihan ganda, pembagi = jumlah soal yang MASIH ADA di database
            if ($test->tipe_ujian === 'essai') {
                $nilai = null;
            } else {
                // Tugas 3: pembagi = jumlah soal pilgan yang MASIH ADA di database
                // Jika 0, nilai = 0 tanpa division by zero error
                $pembagi = $pilihanGanda->count();
                $nilai = $pembagi > 0 ? round($benar / $pembagi * 100, 2) : 0;
            }

            $attempt->update([
                'finished_at' => now()->min($deadline),
                'nilai' => $nilai,
            ]);

            return ['err' => null];
        });

        $redirect = redirect()->route('mhs.hasil', $test);

        return $result['err'] !== null ? $redirect->with('err', $result['err']) : $redirect;
    }

    public function hasil(Test $test)
    {
        $test->loadMissing('schedules');
        auth()->user()->loadMissing('enrolledClassrooms:id');

        $attempt = Attempt::with('answers.question')
            ->where('test_id', $test->id)
            ->where('user_id', auth()->id())
            ->latest('id')
            ->firstOrFail();

        if ($attempt->finished_at === null) {
            return redirect()->route('mhs.mulai', $test)
                ->with('err', 'Ujian masih berlangsung. Selesaikan dan kumpulkan ujian terlebih dahulu untuk melihat hasil.');
        }

        $showAnswerKey = $test->selesai(auth()->user());

        $selesaiEfektif = ($attempt->finished_at ?? now())->min($this->deadline($attempt, $test));
        $durasiDetik = max(0, $attempt->started_at->diffInSeconds($selesaiEfektif, false));

        $allAttempts = Attempt::where('test_id', $test->id)
            ->where('user_id', auth()->id())
            ->orderByDesc('id')
            ->get();

        return view('mahasiswa.hasil', compact('test', 'attempt', 'durasiDetik', 'allAttempts', 'showAnswerKey'));
    }

    private function finalizeAttempt(Attempt $attempt, Test $test, Carbon $deadline): void
    {
        if ($test->tipe_ujian === 'essai') {
            $nilai = null;
        } else {
            if (! empty($attempt->question_ids) && is_array($attempt->question_ids)) {
                $questions = $test->questions()->whereIn('id', $attempt->question_ids)->get();
            } else {
                $questions = $test->questions;
            }

            $pilihanGanda = $questions->where('tipe', 'pilihan_ganda');
            $pembagi = $pilihanGanda->count();
            $answers = $attempt->answers()->get()->keyBy('question_id');
            $benar = 0;

            foreach ($pilihanGanda as $q) {
                $ans = $answers->get($q->id);
                if ($ans && $ans->jawaban !== null && $ans->jawaban === $q->jawaban_benar) {
                    $benar++;
                }
            }

            $nilai = $pembagi > 0 ? round($benar / $pembagi * 100, 2) : 0;
        }

        $attempt->update([
            'finished_at' => $deadline,
            'nilai' => $nilai,
        ]);
    }

    private function deadline(Attempt $attempt, Test $test): Carbon
    {
        $deadline = $attempt->started_at->copy()->addMinutes($test->durasi);
        $selesaiAt = $test->selesai_at;
        if ($test->schedules->isNotEmpty()) {
            $sch = $test->scheduleFor($attempt->user ?? auth()->user());
            if ($sch) {
                $selesaiAt = $sch->selesai_at;
            }
        }
        if ($test->sifat === 'ketat' && $selesaiAt->lt($deadline)) {
            $deadline = $selesaiAt;
        }

        return $deadline;
    }
}

@extends('layouts.app')
@section('title', 'Nilai Tes')
@section('content')
<div class="container">
  <div class="page-heading">
    <a href="{{ $backUrl ?? route('dosen.tes.index') }}" class="back-button" aria-label="Kembali" title="Kembali">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </a>
    <div>
      <h1>Nilai: {{ $test->judul }}</h1>
      <div class="nilai-meta">
        <span class="badge badge-blue">{{ $test->tipe_ujian_label }}</span>
        <span aria-hidden="true">&bull;</span>
        <span>KKM: <strong class="mono">{{ $test->kkm ?? 70 }}</strong></span>
      </div>
    </div>
  </div>
  <hr>

  @if(session('ok'))<div class="alert ok" role="status" aria-live="polite">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err" role="alert">{{ session('err') }}</div>@endif
  @if($errors->any())<div class="alert err" role="alert">{{ $errors->first() }}</div>@endif

  @if($test->schedules->isNotEmpty())
    <div class="schedule-strip">
      <span>Jadwal Kelas:</span>
      @foreach($test->schedules as $s)
        <span class="schedule-chip">
          {{ $s->classroom ? $s->classroom->nama_matkul . ' (' . $s->classroom->nama_kelas . ')' : '-' }} &bull; {{ $s->tanggal_indo }} ({{ $s->waktu }})
        </span>
      @endforeach
    </div>
  @endif

  <div class="panel filter-panel">
    <form method="GET" action="{{ route('dosen.nilai', $test) }}" class="filter-form">
      <div class="filter-field">
        <label for="filter-classroom">Kelas</label>
        <select id="filter-classroom" name="classroom_id">
          <option value="">Semua Kelas</option>
          @foreach($scheduledClassrooms as $c)
            <option value="{{ $c->id }}" @selected((string) request('classroom_id') === (string) $c->id)>
              {{ $c->nama_matkul }} ({{ $c->nama_kelas }})
            </option>
          @endforeach
        </select>
      </div>
      <div class="filter-field">
        <label for="filter-status-nilai">Status Nilai</label>
        <select id="filter-status-nilai" name="status_nilai">
          <option value="">Semua Status Nilai</option>
          <option value="dinilai" @selected(request('status_nilai') === 'dinilai')>Sudah Dinilai</option>
          <option value="belum" @selected(request('status_nilai') === 'belum')>Belum Dinilai</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="filter-q">Cari Mahasiswa</label>
        <input id="filter-q" type="text" name="q" value="{{ request('q') }}" autocomplete="off" placeholder="Cari nama atau NIM…">
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn btn-blue">Filter</button>
        @if(request()->filled('classroom_id') || request()->filled('status_nilai') || request()->filled('q') || request()->filled('prodi') || request()->filled('kelas'))
          <a href="{{ route('dosen.nilai', $test) }}" class="btn btn-gray">Reset</a>
        @endif
      </div>
    </form>
  </div>

  @php
    $scheduledClassroomIds = $scheduledClassrooms->pluck('id')->all();
    $isEssai = $test->isEssai();

    $attemptEntries = $attempts->map(function ($a) use ($scheduledClassroomIds, $test, $isEssai) {
      $matchedClasses = $scheduledClassroomIds !== []
        ? $a->user->enrolledClassrooms->filter(fn ($c) => in_array($c->id, $scheduledClassroomIds, true))
        : collect();
      $kelasLabel = $matchedClasses->isNotEmpty()
        ? $matchedClasses->map(fn ($c) => $c->nama_matkul . ' (' . $c->nama_kelas . ')')->implode(', ')
        : $a->user->prodi_kelas;

      $answersByQid = collect();
      $orderedQuestions = collect();
      $answeredCount = 0;

      if ($isEssai) {
        $answersByQid = $a->answers->keyBy('question_id');
        if (is_array($a->question_ids) && $a->question_ids !== []) {
          $questionsById = $test->questions->keyBy('id');
          foreach ($a->question_ids as $qid) {
            if ($questionsById->has($qid)) {
              $orderedQuestions->push($questionsById->get($qid));
            } elseif ($answersByQid->has($qid) && $answersByQid->get($qid)->question) {
              $orderedQuestions->push($answersByQid->get($qid)->question);
            }
          }
        }
        if ($orderedQuestions->isEmpty()) {
          $orderedQuestions = $test->questions->isNotEmpty()
            ? $test->questions
            : $a->answers->pluck('question')->filter()->values();
        }
        $answeredCount = $orderedQuestions->filter(function ($q) use ($answersByQid) {
          $ans = $answersByQid->get($q->id);
          if (! $ans) {
            return false;
          }
          if (($q->tipe ?? 'essai') === 'pilihan_ganda') {
            return trim((string) $ans->pilihan) !== '';
          }
          return trim((string) $ans->jawaban_essai) !== '';
        })->count();
      }

      return [
        'attempt' => $a,
        'kelasLabel' => $kelasLabel,
        'answersByQid' => $answersByQid,
        'orderedQuestions' => $orderedQuestions,
        'answeredCount' => $answeredCount,
        'totalQuestions' => $orderedQuestions->count(),
      ];
    })->values();
  @endphp

  @if(!$isEssai)
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>NIM</th>
            <th>Nama</th>
            <th>Kelas</th>
            <th>Mulai</th>
            <th>Selesai</th>
            <th>Nilai</th>
          </tr>
        </thead>
        <tbody>
          @forelse($attemptEntries as $entry)
            @php $a = $entry['attempt']; @endphp
            <tr>
              <td class="mono">{{ $a->user->nomor_induk ?: '-' }}</td>
              <td>{{ $a->user->name }}</td>
              <td>{{ $entry['kelasLabel'] }}</td>
              <td class="mono">{{ $a->started_at->format('H:i') }}</td>
              <td class="mono">{{ $a->finished_at?->format('H:i') ?? '-' }}</td>
              <td>
                @if($a->nilai !== null)
                  <strong class="mono">{{ $a->nilai }}</strong>
                @elseif($a->finished_at === null)
                  <span class="badge badge-blue">Sedang Mengerjakan</span>
                @else
                  <span class="badge badge-yellow">Belum Dinilai</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6">Belum ada peserta.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @else
    @php
      $allQuestionsMap = $test->questions->keyBy('id');
      foreach ($attemptEntries as $entry) {
        foreach ($entry['orderedQuestions'] as $q) {
          if (! $allQuestionsMap->has($q->id)) {
            $allQuestionsMap->put($q->id, $q);
          }
        }
      }
      $allQuestions = $allQuestionsMap->values();

      $gradedCount = $attemptEntries->filter(fn ($e) => $e['attempt']->nilai !== null)->count();
      $pendingCount = $attemptEntries->filter(fn ($e) => $e['attempt']->nilai === null && $e['attempt']->finished_at !== null)->count();
      $inProgressCount = $attemptEntries->filter(fn ($e) => $e['attempt']->finished_at === null)->count();

      $activeMode = request('mode') === 'soal' ? 'soal' : 'mahasiswa';

      $requestedAttemptId = (int) request('attempt');
      $activeAttemptId = $attemptEntries->contains(fn ($e) => $e['attempt']->id === $requestedAttemptId)
        ? $requestedAttemptId
        : ($attemptEntries->first()['attempt']->id ?? null);

      $requestedQuestionId = (int) request('soal');
      $activeQuestionId = $allQuestions->contains('id', $requestedQuestionId)
        ? $requestedQuestionId
        : ($allQuestions->first()->id ?? null);
    @endphp

    <div class="grading-toolbar">
      <div class="grading-toolbar-left">
        <h2 class="grading-toolbar-title">Lihat Jawaban Esai</h2>
        <div class="grading-summary-pills">
          <span class="badge badge-gray mono">{{ $attemptEntries->count() }} peserta</span>
          @if($gradedCount > 0)
            <span class="badge badge-green mono">{{ $gradedCount }} sudah dinilai</span>
          @endif
          @if($pendingCount > 0)
            <span class="badge badge-yellow mono">{{ $pendingCount }} belum dinilai</span>
          @endif
          @if($inProgressCount > 0)
            <span class="badge badge-blue mono">{{ $inProgressCount }} mengerjakan</span>
          @endif
        </div>
      </div>

      @if($attemptEntries->isNotEmpty())
        <div class="mode-tabs" role="tablist" aria-label="Mode tampilan penilaian">
          <button
            type="button"
            role="tab"
            id="tab-mode-mahasiswa"
            class="mode-tab {{ $activeMode === 'mahasiswa' ? 'is-active' : '' }}"
            aria-selected="{{ $activeMode === 'mahasiswa' ? 'true' : 'false' }}"
            aria-controls="panel-mode-mahasiswa"
            data-mode-tab="mahasiswa"
          >Per Mahasiswa</button>
          <button
            type="button"
            role="tab"
            id="tab-mode-soal"
            class="mode-tab {{ $activeMode === 'soal' ? 'is-active' : '' }}"
            aria-selected="{{ $activeMode === 'soal' ? 'true' : 'false' }}"
            aria-controls="panel-mode-soal"
            data-mode-tab="soal"
          >Per Soal</button>
        </div>
      @endif
    </div>

    @if($attemptEntries->isEmpty())
      <div class="empty-state">
        <p class="empty-state-title">Belum ada peserta.</p>
        <p class="empty-state-desc">Peserta yang sesuai filter atau sudah memulai ujian akan muncul di sini.</p>
      </div>
    @else
      <section
        id="panel-mode-mahasiswa"
        role="tabpanel"
        aria-labelledby="tab-mode-mahasiswa"
        data-mode-panel="mahasiswa"
        @if($activeMode !== 'mahasiswa') hidden @endif
      >
        <div class="grading-master-detail">
          <aside class="grading-sidebar" aria-label="Daftar peserta">
            <div class="grading-sidebar-head">
              <span>Daftar Peserta</span>
              <span class="mono">{{ $attemptEntries->count() }}</span>
            </div>
            <div class="participant-list">
              @foreach($attemptEntries as $entry)
                @php
                  $a = $entry['attempt'];
                  $isActive = $a->id === $activeAttemptId;
                @endphp
                <button
                  type="button"
                  class="participant-item {{ $isActive ? 'is-active' : '' }}"
                  data-attempt-btn="{{ $a->id }}"
                  aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                >
                  <div class="participant-top">
                    <span class="participant-name">{{ $a->user->name }}</span>
                    <span class="participant-progress mono">{{ $entry['answeredCount'] }}/{{ $entry['totalQuestions'] }}</span>
                  </div>
                  <div class="participant-sub">
                    <span class="mono">{{ $a->user->nomor_induk ?: '-' }}</span>
                    <span aria-hidden="true">&bull;</span>
                    <span>{{ $entry['kelasLabel'] }}</span>
                  </div>
                  <div class="participant-foot">
                    @if($a->nilai !== null)
                      <span class="badge badge-green">Sudah Dinilai &bull; <span class="mono">{{ $a->nilai }}</span></span>
                    @elseif($a->finished_at === null)
                      <span class="badge badge-blue">Sedang Mengerjakan</span>
                    @else
                      <span class="badge badge-yellow">Belum Dinilai</span>
                    @endif
                  </div>
                </button>
              @endforeach
            </div>
          </aside>

          <div class="grading-detail">
            @foreach($attemptEntries as $idx => $entry)
              @php
                $a = $entry['attempt'];
                $isActive = $a->id === $activeAttemptId;
              @endphp
              <article
                class="grading-sheet"
                data-attempt-panel="{{ $a->id }}"
                @if(!$isActive) hidden @endif
              >
                <div class="grading-sticky-bar">
                  <div class="grading-sticky-head">
                    <div>
                      <h3 class="grading-student-title">{{ $a->user->name }}</h3>
                      <div class="grading-student-meta">
                        <span class="mono">{{ $a->user->nomor_induk ?: '-' }}</span>
                        <span aria-hidden="true">&bull;</span>
                        <span>{{ $entry['kelasLabel'] }}</span>
                        <span aria-hidden="true">&bull;</span>
                        <span class="mono">{{ $a->started_at->format('H:i') }} – {{ $a->finished_at?->format('H:i') ?? 'Aktif' }}</span>
                        <span aria-hidden="true">&bull;</span>
                        <span class="mono">{{ $entry['answeredCount'] }}/{{ $entry['totalQuestions'] }} soal terjawab</span>
                      </div>
                    </div>
                    <div class="grading-sticky-actions">
                      @if($a->nilai !== null)
                        <span class="badge badge-green">Nilai: <span class="mono">{{ $a->nilai }}</span></span>
                      @elseif($a->finished_at === null)
                        <span class="badge badge-blue">Sedang Mengerjakan</span>
                      @else
                        <span class="badge badge-yellow">Belum Dinilai</span>
                      @endif
                      @if($attemptEntries->count() > 1)
                        <div class="grading-nav-btns">
                          <button type="button" class="btn btn-gray btn-sm" data-step-attempt="prev" aria-label="Peserta sebelumnya" @if($idx === 0) disabled @endif>&lsaquo; Sebelumnya</button>
                          <button type="button" class="btn btn-gray btn-sm" data-step-attempt="next" aria-label="Peserta berikutnya" @if($idx === $attemptEntries->count() - 1) disabled @endif>Berikutnya &rsaquo;</button>
                        </div>
                      @endif
                    </div>
                  </div>

                  @if($a->finished_at !== null)
                    <form method="POST" action="{{ route('dosen.nilai.update', [$test, $a]) }}" class="grading-score-form">
                      @csrf
                      <label for="nilai-{{ $a->id }}" class="grading-score-label">Nilai Esai (0–100):</label>
                      <input id="nilai-{{ $a->id }}" type="number" name="nilai" min="0" max="100" step="0.01" inputmode="decimal" autocomplete="off" value="{{ old('nilai', $a->nilai) }}" required class="grading-score-input mono">
                      <button type="submit" class="btn btn-green">Simpan Nilai</button>
                    </form>
                  @else
                    <div class="grading-in-progress">
                      Mahasiswa sedang mengerjakan ujian. Nilai dapat diberikan setelah ujian diselesaikan.
                    </div>
                  @endif
                </div>

                <div class="answer-list">
                  @forelse($entry['orderedQuestions'] as $qIdx => $q)
                    @php
                      $ans = $entry['answersByQid']->get($q->id);
                      $isPgQuestion = ($q->tipe ?? 'essai') === 'pilihan_ganda';
                      $hasPg = $isPgQuestion && $ans && trim((string) $ans->pilihan) !== '';
                      $hasEssay = ! $isPgQuestion && $ans && trim((string) $ans->jawaban_essai) !== '';
                      $hasAnswer = $hasPg || $hasEssay;
                    @endphp
                    <section class="answer-card {{ $hasAnswer ? '' : 'answer-card--empty' }}">
                      <div class="answer-question">
                        <div class="answer-q-tag">Soal #{{ $qIdx + 1 }}</div>
                        <p class="answer-q-text">{{ $q->pertanyaan }}</p>
                      </div>
                      @if($hasEssay)
                        <div class="answer-body">{!! nl2br(e($ans->jawaban_essai)) !!}</div>
                      @elseif($hasPg)
                        <div class="answer-body mono">Pilihan: {{ strtoupper((string) $ans->pilihan) }}</div>
                      @else
                        <div class="answer-empty">Belum dijawab</div>
                      @endif
                    </section>
                  @empty
                    <div class="answer-card answer-card--empty">
                      <div class="answer-empty">Belum ada soal atau jawaban tersimpan.</div>
                    </div>
                  @endforelse
                </div>
              </article>
            @endforeach
          </div>
        </div>
      </section>

      <section
        id="panel-mode-soal"
        role="tabpanel"
        aria-labelledby="tab-mode-soal"
        data-mode-panel="soal"
        @if($activeMode !== 'soal') hidden @endif
      >
        @if($allQuestions->isEmpty())
          <div class="empty-state">
            <p class="empty-state-title">Belum ada soal pada tes ini.</p>
            <p class="empty-state-desc">Tambahkan soal terlebih dahulu untuk membandingkan jawaban per soal.</p>
          </div>
        @else
          <div class="question-selector" role="group" aria-label="Pilih nomor soal">
            @foreach($allQuestions as $qIdx => $q)
              @php $isQActive = $q->id === $activeQuestionId; @endphp
              <button
                type="button"
                class="question-pill {{ $isQActive ? 'is-active' : '' }}"
                data-question-btn="{{ $q->id }}"
                aria-pressed="{{ $isQActive ? 'true' : 'false' }}"
              >Soal #{{ $qIdx + 1 }}</button>
            @endforeach
          </div>

          @foreach($allQuestions as $qIdx => $q)
            @php
              $isQActive = $q->id === $activeQuestionId;
              $isPgQuestion = ($q->tipe ?? 'essai') === 'pilihan_ganda';
              $qAnsweredCount = $attemptEntries->filter(function ($entry) use ($q, $isPgQuestion) {
                $ans = $entry['answersByQid']->get($q->id);
                if (! $ans) {
                  return false;
                }
                return $isPgQuestion
                  ? trim((string) $ans->pilihan) !== ''
                  : trim((string) $ans->jawaban_essai) !== '';
              })->count();
            @endphp
            <div class="question-compare-pane" data-question-panel="{{ $q->id }}" @if(!$isQActive) hidden @endif>
              <div class="question-prompt-card">
                <div class="question-prompt-head">
                  <span class="answer-q-tag">Soal #{{ $qIdx + 1 }}</span>
                  <span class="badge badge-blue mono">{{ $qAnsweredCount }}/{{ $attemptEntries->count() }} menjawab</span>
                </div>
                <p class="question-prompt-text">{{ $q->pertanyaan }}</p>
              </div>

              <div class="compare-list">
                @foreach($attemptEntries as $entry)
                  @php
                    $a = $entry['attempt'];
                    $ans = $entry['answersByQid']->get($q->id);
                    $inSubset = ! (is_array($a->question_ids) && $a->question_ids !== []) || in_array($q->id, $a->question_ids, false);
                    $hasPg = $inSubset && $isPgQuestion && $ans && trim((string) $ans->pilihan) !== '';
                    $hasEssay = $inSubset && ! $isPgQuestion && $ans && trim((string) $ans->jawaban_essai) !== '';
                    $hasAnswer = $hasPg || $hasEssay;
                  @endphp
                  <article class="compare-card {{ $hasAnswer ? '' : 'compare-card--empty' }}">
                    <div class="compare-card-head">
                      <div class="compare-student">
                        <strong>{{ $a->user->name }}</strong>
                        <span class="mono muted">{{ $a->user->nomor_induk ?: '-' }}</span>
                        <span class="muted">&bull; {{ $entry['kelasLabel'] }}</span>
                      </div>
                      <div class="compare-actions">
                        @if($a->nilai !== null)
                          <span class="badge badge-green">Sudah Dinilai &bull; <span class="mono">{{ $a->nilai }}</span></span>
                        @elseif($a->finished_at === null)
                          <span class="badge badge-blue">Sedang Mengerjakan</span>
                        @else
                          <span class="badge badge-yellow">Belum Dinilai</span>
                        @endif
                        <button type="button" class="btn btn-gray btn-sm" data-jump-attempt="{{ $a->id }}">Buka Koreksi</button>
                      </div>
                    </div>
                    @if(!$inSubset)
                      <div class="answer-empty">Tidak termasuk paket soal peserta ini.</div>
                    @elseif($hasEssay)
                      <div class="answer-body">{!! nl2br(e($ans->jawaban_essai)) !!}</div>
                    @elseif($hasPg)
                      <div class="answer-body mono">Pilihan: {{ strtoupper((string) $ans->pilihan) }}</div>
                    @else
                      <div class="answer-empty">Belum dijawab</div>
                    @endif
                  </article>
                @endforeach
              </div>
            </div>
          @endforeach
        @endif
      </section>
    @endif
  @endif
</div>

@if($isEssai && $attemptEntries->isNotEmpty())
<script>
(() => {
  const modeTabs = Array.from(document.querySelectorAll('[data-mode-tab]'));
  const modePanels = Array.from(document.querySelectorAll('[data-mode-panel]'));
  const attemptBtns = Array.from(document.querySelectorAll('[data-attempt-btn]'));
  const attemptPanels = Array.from(document.querySelectorAll('[data-attempt-panel]'));
  const questionBtns = Array.from(document.querySelectorAll('[data-question-btn]'));
  const questionPanels = Array.from(document.querySelectorAll('[data-question-panel]'));
  const jumpBtns = Array.from(document.querySelectorAll('[data-jump-attempt]'));
  const stepBtns = Array.from(document.querySelectorAll('[data-step-attempt]'));

  let activeMode = @json($activeMode);
  let activeAttemptId = @json((string) ($activeAttemptId ?? ''));
  let activeQuestionId = @json((string) ($activeQuestionId ?? ''));

  const syncUrl = () => {
    if (!window.history || typeof window.history.replaceState !== 'function') {
      return;
    }
    const url = new URL(window.location.href);
    url.searchParams.set('mode', activeMode);
    if (activeAttemptId) {
      url.searchParams.set('attempt', activeAttemptId);
    }
    if (activeQuestionId) {
      url.searchParams.set('soal', activeQuestionId);
    }
    window.history.replaceState(null, '', url.toString());
  };

  const setMode = (mode, shouldSync = true) => {
    activeMode = mode === 'soal' ? 'soal' : 'mahasiswa';
    modeTabs.forEach((tab) => {
      const active = tab.getAttribute('data-mode-tab') === activeMode;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    modePanels.forEach((panel) => {
      panel.hidden = panel.getAttribute('data-mode-panel') !== activeMode;
    });
    if (shouldSync) {
      syncUrl();
    }
  };

  const setAttempt = (attemptId, shouldSync = true) => {
    const idStr = String(attemptId);
    if (!attemptPanels.some((p) => p.getAttribute('data-attempt-panel') === idStr)) {
      return;
    }
    activeAttemptId = idStr;
    attemptBtns.forEach((btn) => {
      const active = btn.getAttribute('data-attempt-btn') === idStr;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    attemptPanels.forEach((panel) => {
      panel.hidden = panel.getAttribute('data-attempt-panel') !== idStr;
    });
    if (shouldSync) {
      syncUrl();
    }
  };

  const setQuestion = (questionId, shouldSync = true) => {
    const idStr = String(questionId);
    if (!questionPanels.some((p) => p.getAttribute('data-question-panel') === idStr)) {
      return;
    }
    activeQuestionId = idStr;
    questionBtns.forEach((btn) => {
      const active = btn.getAttribute('data-question-btn') === idStr;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    questionPanels.forEach((panel) => {
      panel.hidden = panel.getAttribute('data-question-panel') !== idStr;
    });
    if (shouldSync) {
      syncUrl();
    }
  };

  modeTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => setMode(tab.getAttribute('data-mode-tab')));
    tab.addEventListener('keydown', (event) => {
      if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
        return;
      }
      event.preventDefault();
      const nextIndex = (index + (event.key === 'ArrowRight' ? 1 : -1) + modeTabs.length) % modeTabs.length;
      const targetTab = modeTabs[nextIndex];
      targetTab.focus();
      setMode(targetTab.getAttribute('data-mode-tab'));
    });
  });

  attemptBtns.forEach((btn) => {
    btn.addEventListener('click', () => setAttempt(btn.getAttribute('data-attempt-btn')));
  });

  questionBtns.forEach((btn) => {
    btn.addEventListener('click', () => setQuestion(btn.getAttribute('data-question-btn')));
  });

  stepBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const dir = btn.getAttribute('data-step-attempt') === 'next' ? 1 : -1;
      const ids = attemptBtns.map((b) => b.getAttribute('data-attempt-btn'));
      const currentIdx = ids.indexOf(activeAttemptId);
      const nextIdx = currentIdx + dir;
      if (nextIdx >= 0 && nextIdx < ids.length) {
        setAttempt(ids[nextIdx]);
      }
    });
  });

  jumpBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-jump-attempt');
      setMode('mahasiswa', false);
      setAttempt(targetId, true);
      const input = document.getElementById('nilai-' + targetId);
      const panel = document.querySelector('[data-attempt-panel="' + targetId + '"]');
      const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (panel) {
        panel.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth', block: 'start' });
      }
      if (input) {
        input.focus({ preventScroll: true });
      }
    });
  });
})();
</script>
@endif
@endsection

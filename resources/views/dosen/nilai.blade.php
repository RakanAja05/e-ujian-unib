@extends('layouts.app')
@section('title','Nilai Tes')
@section('content')
<div class="container">
  <div class="page-heading">
    <a href="{{ $backUrl ?? route('dosen.tes.index') }}" class="back-button" aria-label="Kembali" title="Kembali"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
    <div>
      <h2>Nilai: {{ $test->judul }}</h2>
      <div style="font-size:13px;color:#555">Tipe: <b>{{ $test->tipe_ujian_label }}</b> &bull; KKM: <b>{{ $test->kkm ?? 70 }}</b></div>
    </div>
  </div>
  <hr>

  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err">{{ session('err') }}</div>@endif
  @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

  @if($test->schedules->isNotEmpty())
    <div style="margin-bottom:12px;font-size:13px;color:#555">
      Jadwal Kelas:
      @foreach($test->schedules as $s)
        <span style="display:inline-block;background:#eaf2fd;color:#1d2b6b;padding:2px 8px;border-radius:10px;margin-right:4px;margin-bottom:4px;font-weight:700">
          {{ $s->classroom ? $s->classroom->nama_matkul . ' (' . $s->classroom->nama_kelas . ')' : '-' }} &bull; {{ $s->tanggal_indo }} ({{ $s->waktu }})
        </span>
      @endforeach
    </div>
  @endif

  <div class="panel" style="padding:14px 18px;margin-bottom:16px">
    <form method="GET" action="{{ route('dosen.nilai', $test) }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:1 1 200px">
        <label style="margin:0 0 4px;font-size:12px;color:#555">Kelas</label>
        <select name="classroom_id">
          <option value="">Semua Kelas</option>
          @foreach($scheduledClassrooms as $c)
            <option value="{{ $c->id }}" @selected((string) request('classroom_id') === (string) $c->id)>
              {{ $c->nama_matkul }} ({{ $c->nama_kelas }})
            </option>
          @endforeach
        </select>
      </div>
      <div style="flex:1 1 170px">
        <label style="margin:0 0 4px;font-size:12px;color:#555">Status Nilai</label>
        <select name="status_nilai">
          <option value="">Semua Status Nilai</option>
          <option value="dinilai" @selected(request('status_nilai') === 'dinilai')>Sudah Dinilai</option>
          <option value="belum" @selected(request('status_nilai') === 'belum')>Belum Dinilai</option>
        </select>
      </div>
      <div style="flex:1 1 220px">
        <label style="margin:0 0 4px;font-size:12px;color:#555">Cari Mahasiswa</label>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau NIM...">
      </div>
      <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn-blue">Filter</button>
        @if(request()->filled('classroom_id') || request()->filled('status_nilai') || request()->filled('q') || request()->filled('prodi') || request()->filled('kelas'))
          <a href="{{ route('dosen.nilai', $test) }}" class="btn btn-gray" style="background:#777">Reset</a>
        @endif
      </div>
    </form>
  </div>

  @php
    $scheduledClassroomIds = $scheduledClassrooms->pluck('id')->all();
  @endphp

  <table>
    <tr><th>NIM</th><th>Nama</th><th>Kelas</th><th>Mulai</th><th>Selesai</th><th>Nilai</th></tr>
    @forelse($attempts as $a)
      @php
        $matchedClasses = $scheduledClassroomIds !== []
          ? $a->user->enrolledClassrooms->filter(fn($c) => in_array($c->id, $scheduledClassroomIds, true))
          : collect();
        $kelasLabel = $matchedClasses->isNotEmpty()
          ? $matchedClasses->map(fn($c) => $c->nama_matkul . ' (' . $c->nama_kelas . ')')->implode(', ')
          : $a->user->prodi_kelas;
      @endphp
      <tr>
        <td>{{ $a->user->nomor_induk ?: '-' }}</td>
        <td>{{ $a->user->name }}</td>
        <td>{{ $kelasLabel }}</td>
        <td>{{ $a->started_at->format('H:i') }}</td>
        <td>{{ $a->finished_at?->format('H:i') ?? '-' }}</td>
        <td>
          @if($a->nilai !== null)
            <b>{{ $a->nilai }}</b>
            @if($test->isEssai())
              <span style="display:inline-block;background:#e3f6df;color:#256c1a;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;margin-left:4px">Sudah Dinilai</span>
            @endif
          @elseif($a->finished_at === null)
            <span style="display:inline-block;background:#eaf2fd;color:#1d65c1;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700">Sedang Mengerjakan</span>
          @else
            <span style="display:inline-block;background:#fff3cd;color:#856404;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700">Belum Dinilai</span>
          @endif
        </td>
      </tr>
      @if($test->isEssai())
        @php
          $answersByQid = $a->answers->keyBy('question_id');
          $orderedQuestions = collect();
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
            return $ans && trim((string) $ans->jawaban_essai) !== '';
          })->count();
        @endphp
        <tr style="background:#fafbfc">
          <td colspan="6" style="padding:8px 14px 14px">
            <details>
              <summary style="cursor:pointer;font-weight:700;color:#1d2b6b;font-size:13px">
                Lihat Jawaban Esai &amp; Input Nilai ({{ $answeredCount }}/{{ $orderedQuestions->count() }} soal terjawab)
              </summary>
              <div style="margin-top:12px;display:flex;flex-direction:column;gap:10px">
                @forelse($orderedQuestions as $idx => $q)
                  @php $ans = $answersByQid->get($q->id); @endphp
                  <div style="background:#fff;border:1px solid #e3e8f0;border-left:4px solid #3182e0;border-radius:6px;padding:10px 12px">
                    <div style="font-size:13px;font-weight:700;color:#1d2b6b;margin-bottom:6px">
                      Soal #{{ $idx + 1 }}: {{ $q->pertanyaan }}
                    </div>
                    @if($ans && trim((string) $ans->jawaban_essai) !== '')
                      <div style="font-size:13px;line-height:1.6;color:#222">{!! nl2br(e($ans->jawaban_essai)) !!}</div>
                    @else
                      <div style="font-size:13px;color:#888;font-style:italic">(Belum dijawab)</div>
                    @endif
                  </div>
                @empty
                  <div style="font-size:13px;color:#888;font-style:italic">Belum ada soal atau jawaban tersimpan.</div>
                @endforelse

                @if($a->finished_at !== null)
                  <form method="POST" action="{{ route('dosen.nilai.update', [$test, $a]) }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #dce6f5;border-radius:6px;padding:10px 12px;margin-top:4px">
                    @csrf
                    <label for="nilai-{{ $a->id }}" style="margin:0;font-weight:700;font-size:13px">Nilai Esai (0–100):</label>
                    <input id="nilai-{{ $a->id }}" type="number" name="nilai" min="0" max="100" step="0.01" value="{{ old('nilai', $a->nilai) }}" required style="width:130px;padding:6px 12px">
                    <button type="submit" class="btn btn-green" style="color:#111;font-weight:700">Simpan Nilai</button>
                  </form>
                @else
                  <div style="font-size:13px;color:#1d65c1;background:#eaf2fd;padding:8px 12px;border-radius:6px">
                    Mahasiswa sedang mengerjakan ujian. Nilai dapat diberikan setelah ujian diselesaikan.
                  </div>
                @endif
              </div>
            </details>
          </td>
        </tr>
      @endif
    @empty
      <tr><td colspan="6">Belum ada peserta.</td></tr>
    @endforelse
  </table>
</div>
@endsection

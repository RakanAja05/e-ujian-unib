@extends('layouts.app')
@section('title','Hasil Tes')
@section('content')
<div class="container">
  <div class="page-heading"><a href="{{ $backUrl ?? route('mhs.index') }}" class="back-button" aria-label="Kembali" title="Kembali"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></a><h2>Hasil: {{ $test->judul }}</h2></div><hr>
  <div class="panel hasil-score-panel">
    <div class="hasil-score-label">Nilai pilihan ganda</div>
    <div class="hasil-score-value mono">@if($attempt->nilai !== null){{ (float)$attempt->nilai }}@else &mdash; @endif</div>
    @if($attempt->nilai === null)<div class="hasil-meta-note">Tidak ada soal pilihan ganda pada ujian ini.</div>@endif
  </div>
  <div class="panel hasil-meta-panel">
    <b>Durasi pengerjaan:</b> <span class="mono">{{ gmdate('H:i:s', $durasiDetik) }}</span>
    @if($attempt->answers->contains(fn ($answer) => $answer->question->tipe === 'essai'))
      <div class="hasil-meta-note">Jawaban esai ditampilkan untuk ditinjau. Nilai otomatis hanya menghitung soal pilihan ganda.</div>
    @endif
  </div>
  @php $showAnswerKey = $showAnswerKey ?? $test->selesai(auth()->user()); @endphp
  <h3>Pembahasan</h3>
  @if(!$showAnswerKey)<div class="alert hasil-info-alert">Kunci jawaban baru ditampilkan setelah jadwal ujian berakhir.</div>@endif
  @foreach($attempt->answers as $i => $a)
  <div class="card hasil-card"><div class="body {{ $showAnswerKey ? ($a->benar ? 'good' : 'bad') : '' }}">
    <b>{{ $i+1 }}. [{{ $a->question->tipe === 'essai' ? 'Esai' : 'Pilihan Ganda' }}] {{ $a->question->pertanyaan }}</b>
    @if($a->question->tipe === 'essai')
      <div class="hasil-answer-meta">Jawaban Anda:</div><div class="hasil-essay-text">{{ $a->jawaban_essai ?: '-' }}</div>
    @else
      <div class="hasil-answer-meta">Jawaban Anda: {{ $a->jawaban ? strtoupper($a->jawaban) : '-' }}@if($showAnswerKey) &middot; Kunci: {{ strtoupper($a->question->jawaban_benar) }}@endif</div>
    @endif
  </div></div>
  @endforeach
</div>
@endsection

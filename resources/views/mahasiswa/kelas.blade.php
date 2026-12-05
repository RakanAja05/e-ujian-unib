@extends('layouts.app')
@section('title','Dashboard Mahasiswa - Kelas Saya')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok" role="status" aria-live="polite">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err" role="alert">{{ session('err') }}</div>@endif
  @if($errors->any())<div class="alert err" role="alert">{{ $errors->first() }}</div>@endif

  <section class="panel join-panel" aria-labelledby="join-heading">
    <h2 id="join-heading">GABUNG KELAS MATA KULIAH</h2>
    <p class="page-subtitle">Masukkan kode kelas 6 karakter yang diberikan oleh dosen pengampu.</p>
    <form method="POST" action="{{ route('mhs.kelas.join') }}" class="join-form">
      @csrf
      <label for="kode_kelas" class="sr-only">Kode Kelas</label>
      <input id="kode_kelas" name="kode_kelas" class="join-code-input mono" value="{{ old('kode_kelas') }}" autocomplete="off" spellcheck="false" placeholder="Contoh: ABC234" required>
      <button type="submit" class="btn btn-blue btn-lg">Gabung Kelas</button>
    </form>
  </section>

  <div class="section-header">
    <h2>KELAS SAYA</h2>
    <span class="badge badge-gray tabular-nums">{{ $classrooms->count() }} Kelas</span>
  </div>
  <hr>

  <div class="grid">
    @forelse($classrooms as $c)
    <article class="card">
      <div class="body">
        <div class="card-head">
          <h3 class="card-title">{{ $c->nama_matkul }}</h3>
          <span class="badge {{ ($c->active_tests_count ?? 0) > 0 ? 'badge-green' : 'badge-gray' }}">
            {{ $c->nama_kelas }}
          </span>
        </div>

        <div class="card-meta">
          <div class="card-meta-row">
            <span class="card-meta-label">Kelas</span>
            <span class="card-meta-val">{{ $c->nama_kelas }}</span>
          </div>
          <div class="card-meta-row">
            <span class="card-meta-label">Dosen</span>
            <span class="card-meta-val">{{ $c->dosen?->name ?: '-' }}</span>
          </div>
          <div class="card-meta-row">
            <span class="card-meta-label">Prodi</span>
            <span class="card-meta-val">{{ $c->prodi ?: '-' }}</span>
          </div>
          <div class="card-meta-row">
            <span class="card-meta-label">Semester</span>
            <span class="card-meta-val">{{ $c->semester ?: '-' }}</span>
          </div>
        </div>

        <div class="card-stats">
          <span>Tes : <b>{{ $c->active_tests_count ?? 0 }}</b> aktif</span>
          <span aria-hidden="true">&bull;</span>
          <span><b>{{ $c->test_schedules_count ?? 0 }}</b> terjadwal</span>
        </div>
      </div>

      <div class="foot split">
        <span class="muted tabular-nums" style="font-size:12.5px">Anggota: {{ $c->mahasiswas_count }} mhs</span>
        <a href="{{ route('mhs.kelas.show', $c) }}" class="btn btn-blue">Masuk Kelas</a>
      </div>
    </article>
    @empty
    <div class="empty-state">
      <div class="empty-state-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
      </div>
      <p class="empty-state-title">Belum ada kelas</p>
      <p class="empty-state-desc">Anda belum bergabung di kelas mana pun. Masukkan kode kelas di atas untuk bergabung.</p>
    </div>
    @endforelse
  </div>
</div>
@endsection

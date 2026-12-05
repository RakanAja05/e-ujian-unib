@extends('layouts.app')
@section('title','Dashboard Dosen - Kelas Saya')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok" role="status" aria-live="polite">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err" role="alert">{{ session('err') }}</div>@endif

  <div class="page-header">
    <div>
      <h1>KELAS MATA KULIAH</h1>
      <p class="page-subtitle">Kelola ruang kelas, peserta mahasiswa, jadwal tes, dan rekap nilai.</p>
    </div>
    <a href="{{ route('dosen.kelas.create') }}" class="btn btn-blue btn-lg">+ Buat Kelas</a>
  </div>
  <hr>

  <div class="grid">
    @forelse($classrooms as $c)
    <article class="card">
      <div class="body">
        <div class="card-head">
          <h2 class="card-title">{{ $c->nama_matkul }}</h2>
          <span class="badge {{ $c->is_open ? 'badge-green' : 'badge-red' }}">
            {{ $c->is_open ? 'Dibuka' : 'Ditutup' }}
          </span>
        </div>

        <div class="card-meta">
          <div class="card-meta-row">
            <span class="card-meta-label">Kelas</span>
            <span class="card-meta-val">{{ $c->nama_kelas }}</span>
          </div>
          <div class="card-meta-row">
            <span class="card-meta-label">Prodi</span>
            <span class="card-meta-val">{{ $c->prodi ?: '-' }}</span>
          </div>
          <div class="card-meta-row">
            <span class="card-meta-label">Semester</span>
            <span class="card-meta-val">{{ $c->semester ?: '-' }}</span>
          </div>
          <div class="card-meta-row">
            <span class="card-meta-label">Kode Kelas</span>
            <span class="code-chip mono" translate="no">{{ $c->kode_kelas }}</span>
          </div>
        </div>

        <div class="card-stats">
          <span>Mahasiswa : <b>{{ $c->mahasiswas_count }}</b> orang</span>
          <span aria-hidden="true">&bull;</span>
          <span>Tes Terjadwal : <b>{{ $c->test_schedules_count }}</b> tes</span>
        </div>
      </div>

      <div class="foot split">
        <a href="{{ route('dosen.kelas.show', $c) }}" class="btn btn-green">Masuk Kelas</a>
        <div class="card-actions-group">
          <a href="{{ route('dosen.kelas.edit', $c) }}" class="btn btn-gray btn-sm">Edit</a>
          <form method="POST" action="{{ route('dosen.kelas.destroy', $c) }}" onsubmit="return confirm('Hapus kelas ini beserta keanggotaannya?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-red btn-sm">Hapus</button>
          </form>
        </div>
      </div>
    </article>
    @empty
    <div class="empty-state">
      <div class="empty-state-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
      </div>
      <p class="empty-state-title">Belum ada kelas</p>
      <p class="empty-state-desc">Klik tombol <b>+ Buat Kelas</b> untuk membuat kelas baru.</p>
    </div>
    @endforelse
  </div>
</div>
@endsection

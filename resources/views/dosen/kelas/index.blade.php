@extends('layouts.app')
@section('title','Dashboard Dosen - Kelas Saya')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err">{{ session('err') }}</div>@endif
  <div class="row" style="gap:12px;flex-wrap:wrap">
    <div>
      <h2>KELAS MATA KULIAH</h2>
      <div style="font-size:13px;color:#555">Kelola ruang kelas, peserta mahasiswa, jadwal tes, dan rekap nilai.</div>
    </div>
    <a href="{{ route('dosen.kelas.create') }}" class="btn btn-blue" style="padding:9px 16px;font-weight:700">+ Buat Kelas</a>
  </div><hr>
  <div class="grid">
    @forelse($classrooms as $c)
    <div class="card">
      <div class="body">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:6px">
          <b style="margin:0">{{ $c->nama_matkul }}</b>
          <span class="badge {{ $c->is_open ? 'badge-green' : 'badge-red' }}">
            {{ $c->is_open ? 'Dibuka' : 'Ditutup' }}
          </span>
        </div>
        Kelas : {{ $c->nama_kelas }}<br>
        Prodi : {{ $c->prodi ?: '-' }}<br>
        Semester : {{ $c->semester ?: '-' }}<br>
        Kode Kelas : <strong style="letter-spacing:1px;color:#1d2b6b">{{ $c->kode_kelas }}</strong><br>
        Mahasiswa : <b>{{ $c->mahasiswas_count }}</b> orang &bull; Tes Terjadwal : <b>{{ $c->test_schedules_count }}</b> tes
      </div>
      <div class="foot split">
        <a href="{{ route('dosen.kelas.show', $c) }}" class="btn btn-green" style="color:#111;font-weight:700">Masuk Kelas</a>
        <div style="display:flex;gap:6px">
          <a href="{{ route('dosen.kelas.edit', $c) }}" class="btn btn-blue">Edit</a>
          <form method="POST" action="{{ route('dosen.kelas.destroy', $c) }}" onsubmit="return confirm('Hapus kelas ini beserta keanggotaannya?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-red">Hapus</button>
          </form>
        </div>
      </div>
    </div>
    @empty
    <p>Belum ada kelas. Klik tombol <b>+ Buat Kelas</b> untuk membuat kelas baru.</p>
    @endforelse
  </div>
</div>
@endsection

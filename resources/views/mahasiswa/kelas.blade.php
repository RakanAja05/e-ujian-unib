@extends('layouts.app')
@section('title','Dashboard Mahasiswa - Kelas Saya')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err">{{ session('err') }}</div>@endif
  @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

  <div class="panel" style="margin-bottom:24px;padding:18px 22px">
    <h2 style="margin-bottom:4px">GABUNG KELAS MATA KULIAH</h2>
    <p style="margin:0 0 12px;font-size:14px;color:#555">Masukkan kode kelas 6 karakter yang diberikan oleh dosen pengampu.</p>
    <form method="POST" action="{{ route('mhs.kelas.join') }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      @csrf
      <input name="kode_kelas" value="{{ old('kode_kelas') }}" placeholder="Contoh: ABC234" style="max-width:260px;text-transform:uppercase;letter-spacing:2px;font-weight:700" required>
      <button class="btn btn-blue" style="padding:10px 20px">Gabung Kelas</button>
    </form>
  </div>

  <h2>KELAS SAYA</h2><hr>
  <div class="grid">
    @forelse($classrooms as $c)
    <div class="card">
      <div class="body">
        <b>{{ $c->nama_matkul }}</b>
        Kelas : {{ $c->nama_kelas }}<br>
        Dosen : {{ $c->dosen?->name ?: '-' }}<br>
        Prodi : {{ $c->prodi ?: '-' }}<br>
        Semester : {{ $c->semester ?: '-' }}<br>
        Tes : <b>{{ $c->active_tests_count ?? 0 }}</b> aktif &bull; <b>{{ $c->test_schedules_count ?? 0 }}</b> terjadwal
      </div>
      <div class="foot split">
        <span style="font-size:12px;color:#666">Anggota: {{ $c->mahasiswas_count }} mhs</span>
        <a href="{{ route('mhs.kelas.show', $c) }}" class="btn btn-blue" style="font-weight:700">Masuk Kelas</a>
      </div>
    </div>
    @empty
    <p>Anda belum bergabung di kelas mana pun. Masukkan kode kelas di atas untuk bergabung.</p>
    @endforelse
  </div>
</div>
@endsection

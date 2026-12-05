@extends('layouts.app')
@section('title','Kelas Saya')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err">{{ session('err') }}</div>@endif
  @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

  <div class="panel" style="margin-bottom:24px">
    <h2 style="margin-bottom:4px">GABUNG KELAS MATA KULIAH</h2>
    <p style="margin:0 0 12px;font-size:14px;color:#555">Masukkan kode kelas 6 karakter yang diberikan oleh dosen pengampu.</p>
    <form method="POST" action="{{ route('mhs.kelas.join') }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      @csrf
      <input name="kode_kelas" value="{{ old('kode_kelas') }}" placeholder="Contoh: ABC234" style="max-width:260px;text-transform:uppercase;letter-spacing:2px;font-weight:700" required>
      <button class="btn btn-blue" style="padding:10px 20px">Gabung Kelas</button>
    </form>
  </div>

  <h2>KELAS YANG DIIKUTI</h2><hr>
  <div class="grid">
    @forelse($classrooms as $c)
    <div class="card">
      <div class="body">
        <b>{{ $c->nama_matkul }}</b>
        Kelas : {{ $c->nama_kelas }}<br>
        Dosen : {{ $c->dosen?->name ?: '-' }}<br>
        Prodi : {{ $c->prodi ?: '-' }}<br>
        Semester : {{ $c->semester ?: '-' }}<br>
        Anggota : {{ $c->mahasiswas_count }} mahasiswa
      </div>
      <div class="foot split">
        <span style="font-size:13px;color:#555">Kode: <b>{{ $c->kode_kelas }}</b></span>
        <form method="POST" action="{{ route('mhs.kelas.leave', $c) }}" onsubmit="return confirm('Keluar dari kelas {{ $c->nama_matkul }} ({{ $c->nama_kelas }})?')">
          @csrf
          @method('DELETE')
          <button class="btn btn-red">Keluar Kelas</button>
        </form>
      </div>
    </div>
    @empty
    <p>Anda belum bergabung di kelas mana pun.</p>
    @endforelse
  </div>
</div>
@endsection

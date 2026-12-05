@extends('layouts.app')
@section('title','Daftar Kelas')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err">{{ session('err') }}</div>@endif
  <div class="row">
    <h2>KELAS MATA KULIAH</h2>
    <a href="{{ route('dosen.kelas.create') }}" class="plus" title="Tambah kelas" aria-label="Tambah kelas"><span aria-hidden="true"></span></a>
  </div><hr>
  <div class="grid">
    @forelse($classrooms as $c)
    <div class="card">
      <div class="body">
        <b>{{ $c->nama_matkul }}</b>
        Kelas : {{ $c->nama_kelas }}<br>
        Prodi : {{ $c->prodi ?: '-' }}<br>
        Semester : {{ $c->semester ?: '-' }}<br>
        Kode Kelas : <strong style="letter-spacing:1px;color:#1d2b6b">{{ $c->kode_kelas }}</strong><br>
        Mahasiswa : {{ $c->mahasiswas_count }} orang<br>
        Pendaftaran :
        <span style="display:inline-block;padding:1px 8px;border-radius:10px;font-size:12px;font-weight:700;{{ $c->is_open ? 'background:#e3f6df;color:#256c1a' : 'background:#fde4e4;color:#a12525' }}">
          {{ $c->is_open ? 'Dibuka' : 'Ditutup' }}
        </span>
      </div>
      <div class="foot actions">
        <a href="{{ route('dosen.kelas.show', $c) }}" class="btn btn-green">Detail</a>
        <a href="{{ route('dosen.kelas.edit', $c) }}" class="btn btn-blue">Edit</a>
        <form method="POST" action="{{ route('dosen.kelas.destroy', $c) }}" onsubmit="return confirm('Hapus kelas ini beserta keanggotaannya?')">
          @csrf
          @method('DELETE')
          <button class="btn btn-red">Hapus</button>
        </form>
      </div>
    </div>
    @empty
    <p>Belum ada kelas. Klik tombol + untuk membuat kelas baru.</p>
    @endforelse
  </div>
</div>
@endsection

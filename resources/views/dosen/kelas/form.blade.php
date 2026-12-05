@extends('layouts.app')
@section('title', $classroom->exists ? 'Edit Kelas' : 'Tambah Kelas')
@section('content')
<div class="container">
  <div class="panel">
    <div class="page-heading">
      <a href="{{ $classroom->exists ? route('dosen.kelas.show', $classroom) : route('dosen.kelas.index') }}" class="back-button" aria-label="Kembali" title="Kembali">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </a>
      <h2>{{ $classroom->exists ? 'Edit Kelas' : 'Tambah Kelas' }}</h2>
    </div><hr>
    @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ $classroom->exists ? route('dosen.kelas.update', $classroom) : route('dosen.kelas.store') }}">
      @csrf
      @if($classroom->exists) @method('PUT') @endif
      <label for="nama_matkul">Nama Mata Kuliah</label>
      <input id="nama_matkul" name="nama_matkul" value="{{ old('nama_matkul', $classroom->nama_matkul) }}" placeholder="Mis. Algoritma & Struktur Data" required>

      <label for="nama_kelas">Nama Kelas</label>
      <input id="nama_kelas" name="nama_kelas" value="{{ old('nama_kelas', $classroom->nama_kelas) }}" placeholder="Mis. TI-A" required>

      <label for="prodi">Program Studi (opsional)</label>
      <input id="prodi" name="prodi" list="prodi-options" value="{{ old('prodi', $classroom->prodi) }}" placeholder="Pilih atau ketik program studi">
      <datalist id="prodi-options">
        @foreach($prodiList as $p)
          <option value="{{ $p }}">
        @endforeach
      </datalist>

      <label for="semester">Semester (opsional)</label>
      <input id="semester" name="semester" value="{{ old('semester', $classroom->semester) }}" placeholder="Mis. Ganjil 2026/2027">

      <div style="margin-top:20px;display:flex;gap:8px">
        <button class="btn btn-blue">Simpan</button>
        <a href="{{ $classroom->exists ? route('dosen.kelas.show', $classroom) : route('dosen.kelas.index') }}" class="btn btn-gray">Batal</a>
      </div>
    </form>
  </div>
</div>
@endsection

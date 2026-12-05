@extends('layouts.app')
@section('title','Buat Akun - E-Ujian UNIB')
@section('content')
<div class="login-wrap">
  <div class="login-box">
    <div class="auth-brand">
      <img src="{{ asset('images/logo-unib.png') }}" width="64" height="64" alt="Logo Universitas Bengkulu">
      <div class="auth-eyebrow" translate="no">E-Ujian Universitas Bengkulu</div>
      <h1 class="auth-title">Buat Akun</h1>
      <p class="auth-subtitle">Daftar akun mahasiswa untuk mengikuti ujian kelas.</p>
    </div>

    @if($errors->any())
      <div class="alert err" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('register') }}">
      @csrf
      <div class="form-group">
        <label for="name">Nama Lengkap</label>
        <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" placeholder="Nama lengkap sesuai KTM…" required>
      </div>
      <div class="form-group">
        <label for="nomor_induk">NIM</label>
        <input id="nomor_induk" name="nomor_induk" class="mono" value="{{ old('nomor_induk') }}" autocomplete="off" spellcheck="false" placeholder="Contoh: G1A024001" required>
      </div>
      <div class="form-group">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" spellcheck="false" placeholder="nama@unib.ac.id" required>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter…" required>
      </div>
      <div class="form-group">
        <label for="password_confirmation">Konfirmasi Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi password…" required>
      </div>
      <button type="submit" class="btn-pill primary" style="margin-top:18px">Buat Akun</button>
    </form>

    <div class="auth-footer">
      <a href="{{ route('login') }}" class="btn-pill">Sudah punya akun? Masuk</a>
    </div>
  </div>
</div>
@endsection

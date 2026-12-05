@extends('layouts.app')
@section('title','Masuk - E-Ujian UNIB')
@section('content')
<div class="login-wrap">
  <div class="login-box">
    <div class="auth-brand">
      <img src="{{ asset('images/logo-unib.png') }}" width="64" height="64" alt="Logo Universitas Bengkulu">
      <div class="auth-eyebrow" translate="no">E-Ujian Universitas Bengkulu</div>
      <h1 class="auth-title">Masuk ke Akun</h1>
      <p class="auth-subtitle">Gunakan akun kampus atau email terdaftar Anda.</p>
    </div>

    @if($errors->any())
      <div class="alert err" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
      @csrf
      <div class="form-group">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" spellcheck="false" placeholder="nama@unib.ac.id" required>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Masukkan password…" required>
      </div>
      <button type="submit" class="btn-pill primary" style="margin-top:18px">Masuk</button>
    </form>

    <div class="or">atau</div>

    <a href="{{ route('google') }}" class="btn-pill">
      <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24">
        <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.7-2.4 3.6v3h3.8c2.2-2.1 3.6-5.1 3.6-8.8z"/>
        <path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-2.9l-3.8-3c-1.1.7-2.5 1.2-4.2 1.2-3.2 0-5.9-2.2-6.9-5.1H1.2v3.1C3.2 21.3 7.3 24 12 24z"/>
        <path fill="#FBBC05" d="M5.1 14.2c-.2-.7-.4-1.5-.4-2.2s.1-1.5.4-2.2V6.7H1.2C.4 8.3 0 10.1 0 12s.4 3.7 1.2 5.3l3.9-3.1z"/>
        <path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4C18 1.2 15.2 0 12 0 7.3 0 3.2 2.7 1.2 6.7l3.9 3.1c1-2.9 3.7-5 6.9-5z"/>
      </svg>
      <span>Log in dengan Google</span>
    </a>

    <div class="auth-footer">
      Belum punya akun mahasiswa?
      <a href="{{ route('register') }}" class="btn-pill" style="margin-top:10px">Buat Akun</a>
    </div>
  </div>
</div>
@endsection

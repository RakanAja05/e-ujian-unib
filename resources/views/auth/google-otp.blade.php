@extends('layouts.app')
@section('title','Verifikasi OTP - E-Ujian UNIB')
@section('content')
<div class="login-wrap">
  <div class="login-box">
    <div class="auth-brand">
      <img src="{{ asset('images/logo-unib.png') }}" width="64" height="64" alt="Logo Universitas Bengkulu">
      <div class="auth-eyebrow" translate="no">Verifikasi Keamanan</div>
      <h1 class="auth-title">Verifikasi kode OTP</h1>
      <p class="auth-subtitle">Masukkan kode 6 digit yang dikirim ke <strong translate="no">{{ $email }}</strong>. Kode berlaku selama 10 menit.</p>
    </div>

    @if(session('status'))
      <div class="alert ok" role="status" aria-live="polite">{{ session('status') }}</div>
    @endif
    @if($errors->any())
      <div class="alert err" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('google.otp.verify') }}">
      @csrf
      <div class="form-group">
        <label for="code">Kode OTP</label>
        <input id="code" type="text" name="code" class="otp-input mono" inputmode="numeric" autocomplete="one-time-code" spellcheck="false" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required autofocus>
      </div>
      <button type="submit" class="btn-pill primary" style="margin-top:18px">Verifikasi dan masuk</button>
    </form>

    <form method="POST" action="{{ route('google.otp.resend') }}" style="margin-top:8px">
      @csrf
      <button type="submit" class="btn-pill">Kirim ulang kode</button>
    </form>
  </div>
</div>
@endsection

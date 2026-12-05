<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#162d59">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'E-Ujian Universitas Bengkulu')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : 1 }}">
</head>
<body class="@auth has-topbar @endauth">
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>
@auth
@php
  $authUser = auth()->user();
  $nameParts = preg_split('/\s+/', trim((string) $authUser->name)) ?: [];
  $initials = collect($nameParts)->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'U';
@endphp
<header class="topbar">
  <div class="topbar-inner">
    <a href="{{ route('dashboard') }}" class="brand" translate="no">
      <img src="{{ asset('images/logo-unib.png') }}" width="40" height="40" alt="Logo Universitas Bengkulu">
      <span class="brand-text">
        <span class="brand-eyebrow">E-Ujian</span>
        <span class="brand-title">UNIVERSITAS BENGKULU</span>
      </span>
    </a>
    @if($authUser->role === 'dosen')
    <nav class="topnav" aria-label="Navigasi utama">
      <a href="{{ route('dosen.index') }}" class="{{ request()->routeIs('dosen.index', 'dosen.kelas.*') ? 'active' : '' }}" @if(request()->routeIs('dosen.index', 'dosen.kelas.*')) aria-current="page" @endif>Kelas Saya</a>
      <a href="{{ route('dosen.tes.index') }}" class="{{ request()->routeIs('dosen.tes.*', 'dosen.create', 'dosen.edit', 'dosen.soal', 'dosen.nilai', 'dosen.live-monitoring') ? 'active' : '' }}" @if(request()->routeIs('dosen.tes.*', 'dosen.create', 'dosen.edit', 'dosen.soal', 'dosen.nilai', 'dosen.live-monitoring')) aria-current="page" @endif>Bank Tes</a>
      <a href="{{ route('profil') }}" class="{{ request()->routeIs('profil') ? 'active' : '' }}" @if(request()->routeIs('profil')) aria-current="page" @endif>Profil</a>
    </nav>
    @elseif($authUser->role === 'mahasiswa')
    <nav class="topnav" aria-label="Navigasi utama">
      <a href="{{ route('mhs.index') }}" class="{{ request()->routeIs('mhs.index', 'mhs.kelas.*', 'mhs.mulai', 'mhs.hasil') ? 'active' : '' }}" @if(request()->routeIs('mhs.index', 'mhs.kelas.*', 'mhs.mulai', 'mhs.hasil')) aria-current="page" @endif>Kelas Saya</a>
      <a href="{{ route('profil') }}" class="{{ request()->routeIs('profil') ? 'active' : '' }}" @if(request()->routeIs('profil')) aria-current="page" @endif>Profil</a>
    </nav>
    @endif
    <div class="user">
      <div class="user-meta">
        <b>{{ $authUser->name }}</b>
        <small>{{ $authUser->subtitle }}</small>
      </div>
      <a href="{{ route('profil') }}" class="avatar" title="Profil" aria-label="Profil {{ $authUser->name }}"
         style="{{ $authUser->avatar ? 'background-image:url('.asset('storage/'.$authUser->avatar).')' : '' }}">
        @if(!$authUser->avatar)
          <span class="avatar-initials" aria-hidden="true">{{ $initials }}</span>
        @endif
      </a>
      <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-gray btn-sm">Keluar</button></form>
    </div>
  </div>
</header>
@endauth
<main id="main-content" class="app-main" tabindex="-1">
@yield('content')
</main>
</body>
</html>

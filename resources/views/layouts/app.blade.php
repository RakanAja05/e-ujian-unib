<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'E-Ujian Universitas Bengkulu')</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:'Lato','Segoe UI',Arial,sans-serif;background:#f4f5f7;color:#222}
a{text-decoration:none;color:inherit}
.topbar{background:#fff;display:flex;justify-content:space-between;align-items:center;padding:12px 32px;border-bottom:2px solid #ddd;gap:16px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;color:#1d2b6b}
.brand img{height:48px}
.topnav{display:flex;align-items:center;gap:8px}
.topnav a{padding:7px 14px;border-radius:18px;font-size:14px;font-weight:700;color:#1d2b6b}
.topnav a:hover{background:#eaf2ff}
.topnav a.active{background:#3182e0;color:#fff}
.user{display:flex;align-items:center;gap:12px;text-align:right;font-size:13px}
.user b{display:block}.user small{color:#777;font-weight:700}
.avatar{width:42px;height:42px;border-radius:50%;border:1px solid #3182e0;background:#fff center/cover}
.container{max-width:1100px;margin:24px auto;padding:0 20px}
h2{margin:0 0 6px;font-size:20px}h3{font-size:15px;margin:28px 0 12px}
hr{border:0;border-top:1px solid #ddd;margin:8px 0 16px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px}
.card{background:#fff;border-radius:6px;box-shadow:0 1px 6px rgba(0,0,0,.18);overflow:hidden}
.card .body{padding:14px 16px;font-size:14px;line-height:1.7}
.card .body b{font-size:15px;display:block;margin-bottom:6px}
.card .foot{display:flex;border-top:1px solid #e5e5e5;padding:8px 14px;gap:8px;justify-content:space-between;align-items:center}
.card .foot.actions{justify-content:flex-end}
.card .foot form{margin:0}
.card .foot.split{justify-content:space-between}
.card .foot.split>*{flex:initial;text-align:center}
.btn{display:inline-block;border:0;border-radius:4px;padding:6px 14px;color:#fff;font-size:13px;cursor:pointer;font-family:inherit}
.btn-blue,.btn-gray{background:#3182e0}.btn-red{background:#e0393e}.btn-green{background:#5cd24a}.btn-yellow{background:#f2c94c;color:#111}
.btn,.btn-pill,.plus,.tabs a,button{transition:background-color .2s ease,color .2s ease,border-color .2s ease,filter .2s ease,transform .2s ease}
.btn:hover,.btn-pill:hover,.plus:hover,.tabs a:hover,button:hover{filter:brightness(.9);transform:translateY(-1px)}
.btn:focus-visible,.btn-pill:focus-visible,.plus:focus-visible,.tabs a:focus-visible,button:focus-visible{outline:3px solid rgba(49,130,224,.35);outline-offset:2px}
.btn.off{opacity:.45;pointer-events:none}
.plus{width:42px;height:42px;flex:0 0 42px;padding:0;border:0;border-radius:50%;background:#3182e0;color:#fff;display:inline-flex;align-items:center;justify-content:center;box-shadow:0 3px 8px rgba(29,43,107,.2)}
.plus span{position:relative;width:16px;height:16px;display:block}
.plus span:before,.plus span:after{content:'';position:absolute;top:50%;left:50%;background:#fff;border-radius:2px;transform:translate(-50%,-50%)}
.plus span:before{width:16px;height:2px}
.plus span:after{width:2px;height:16px}
.back-button{width:42px;height:42px;flex:0 0 42px;padding:0;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:#fff;color:#1d2b6b;border:1px solid #d8e3f3;box-shadow:0 2px 6px rgba(29,43,107,.12)}
.back-button svg{display:block;width:20px;height:20px;flex:none}
.plus:hover{background:#246bc1;filter:none;box-shadow:0 5px 12px rgba(29,43,107,.28);transform:translateY(-2px)}
.back-button:hover{background:#eaf2ff;color:#185ca8;border-color:#a9c7ef;filter:none;box-shadow:0 4px 10px rgba(29,43,107,.2);transform:translateY(-2px)}
.plus:active,.back-button:active{transform:translateY(0) scale(.96)}
.plus:focus-visible,.back-button:focus-visible{outline:3px solid rgba(49,130,224,.35);outline-offset:3px}
.page-heading{display:flex;align-items:center;gap:14px;min-width:0}
.page-heading h2{margin:0;line-height:1.3}
.row{display:flex;justify-content:space-between;align-items:center}
.row>h2{margin:0}
.tabs{display:flex;gap:10px;margin-bottom:20px}
.tabs a{padding:7px 22px;border-radius:20px;font-size:14px}
.tabs a.active{background:#3182e0;color:#fff}
.panel{background:#fff;border-radius:10px;padding:28px;box-shadow:0 1px 6px rgba(0,0,0,.15)}
label{display:block;font-size:14px;margin:12px 0 4px}
input,select,textarea{width:100%;padding:9px 14px;border:1px solid #3182e0;border-radius:20px;font-family:inherit;font-size:14px}
textarea{border-radius:12px}
.login-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center}
.login-box{background:#fff;border:1px solid #888;border-radius:28px;width:380px;padding:30px 22px}
.login-box .logo{text-align:center;margin-bottom:12px}.login-box .logo img{height:80px}
.or{display:flex;align-items:center;gap:8px;color:#999;font-size:13px;margin:16px 0}
.or:before,.or:after{content:'';flex:1;border-top:1px solid #ccc}
.btn-pill{display:block;width:100%;text-align:center;padding:9px;border-radius:20px;border:1px solid #888;background:#fff;font-size:14px;margin-top:8px;cursor:pointer}
.btn-pill.primary{background:#3182e0;color:#fff;border-color:#3182e0}
.alert{padding:10px 14px;border-radius:6px;margin-bottom:14px;font-size:14px}
.ok{background:#e3f6df;color:#256c1a}.err{background:#fde4e4;color:#a12525}
table{width:100%;border-collapse:collapse;font-size:14px;background:#fff}
th,td{padding:10px 12px;border-bottom:1px solid #eee;text-align:left}th{background:#f0f4fb}
.profile-head{text-align:center}.profile-head .avatar{width:100px;height:100px;margin:0 auto 8px}
.pgrid{display:grid;grid-template-columns:1fr 1fr;gap:0 30px;font-size:14px}
.pgrid div{margin-bottom:14px}.pgrid b{display:block}
.opt{display:block;padding:8px 12px;border:1px solid #ddd;border-radius:8px;margin:6px 0;cursor:pointer}
.opt input{width:auto;margin-right:8px}
.timer{position:sticky;top:0;background:#1d2b6b;color:#fff;padding:10px 20px;text-align:center;font-weight:700;z-index:5}
.good{background:#e3f6df}.bad{background:#fde4e4}
.ws-header{background:#fff;border-radius:10px;padding:20px 24px 0;box-shadow:0 1px 6px rgba(0,0,0,.12);margin-bottom:20px}
.ws-tabs{display:flex;gap:4px;border-top:1px solid #e5e7eb;margin-top:16px;overflow-x:auto}
.ws-tabs a{padding:12px 18px;font-size:14px;font-weight:700;color:#555;border-bottom:3px solid transparent;white-space:nowrap}
.ws-tabs a:hover{color:#1d2b6b;background:#f5f8fe}
.ws-tabs a.active{color:#1d2b6b;border-bottom-color:#3182e0}
.badge{display:inline-block;padding:2px 9px;border-radius:10px;font-size:12px;font-weight:700;white-space:nowrap}
.badge-green{background:#e3f6df;color:#256c1a}
.badge-red{background:#fde4e4;color:#a12525}
.badge-blue{background:#eaf2fd;color:#1d65c1}
.badge-yellow{background:#fff3cd;color:#856404}
.badge-gray{background:#eef1f5;color:#4b5563}
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:20px}
.summary-card{background:#fff;border-radius:8px;padding:16px 20px;box-shadow:0 1px 6px rgba(0,0,0,.1)}
.summary-card small{display:block;color:#666;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.4px}
.summary-card .val{font-size:28px;font-weight:700;color:#1d2b6b;margin-top:4px}
.grade-table th,.grade-table td{white-space:nowrap}
.grade-table .sticky-col{position:sticky;left:0;background:#fff;z-index:2;border-right:1px solid #e5e7eb}
.grade-table thead .sticky-col{background:#f0f4fb;z-index:3}
@media(max-width:700px){.pgrid{grid-template-columns:1fr}.topbar{padding:10px 14px}.topnav{order:3;width:100%}.plus,.back-button{width:44px;height:44px;flex-basis:44px}.page-heading{gap:10px}.ws-header{padding:16px 14px 0}}
</style>
</head>
<body>
@auth
<header class="topbar">
  <a href="{{ route('dashboard') }}" class="brand">
    <img src="{{ asset('images/logo-unib.png') }}" alt="Logo Universitas Bengkulu">
    <span>UNIVERSITAS BENGKULU</span>
  </a>
  @if(auth()->user()->role === 'dosen')
  <nav class="topnav" aria-label="Navigasi utama">
    <a href="{{ route('dosen.index') }}" class="{{ request()->routeIs('dosen.index', 'dosen.kelas.*') ? 'active' : '' }}">Kelas Saya</a>
    <a href="{{ route('dosen.tes.index') }}" class="{{ request()->routeIs('dosen.tes.*', 'dosen.create', 'dosen.edit', 'dosen.soal', 'dosen.nilai', 'dosen.live-monitoring') ? 'active' : '' }}">Bank Tes</a>
    <a href="{{ route('profil') }}" class="{{ request()->routeIs('profil') ? 'active' : '' }}">Profil</a>
  </nav>
  @elseif(auth()->user()->role === 'mahasiswa')
  <nav class="topnav" aria-label="Navigasi utama">
    <a href="{{ route('mhs.index') }}" class="{{ request()->routeIs('mhs.index', 'mhs.kelas.*', 'mhs.mulai', 'mhs.hasil') ? 'active' : '' }}">Kelas Saya</a>
    <a href="{{ route('profil') }}" class="{{ request()->routeIs('profil') ? 'active' : '' }}">Profil</a>
  </nav>
  @endif
  <div class="user">
    <div><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->subtitle }}</small></div>
    <a href="{{ route('profil') }}" class="avatar" title="Profil"
       style="{{ auth()->user()->avatar ? 'background-image:url('.asset('storage/'.auth()->user()->avatar).')' : '' }}"></a>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-gray">Keluar</button></form>
  </div>
</header>
@endauth
@yield('content')
</body>
</html>

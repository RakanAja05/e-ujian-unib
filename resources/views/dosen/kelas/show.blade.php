@extends('layouts.app')
@section('title', 'Detail Kelas - ' . $classroom->nama_matkul)
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err">{{ session('err') }}</div>@endif

  <div class="panel" style="margin-bottom:20px">
    <div class="row" style="gap:12px;flex-wrap:wrap">
      <div class="page-heading">
        <a href="{{ route('dosen.kelas.index') }}" class="back-button" aria-label="Kembali" title="Kembali">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <div>
          <h2>{{ $classroom->nama_matkul }} ({{ $classroom->nama_kelas }})</h2>
          <small style="color:#666">
            {{ $classroom->prodi ?: 'Prodi -' }} &bull; {{ $classroom->semester ?: 'Semester -' }}
          </small>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="{{ route('dosen.kelas.edit', $classroom) }}" class="btn btn-blue">Edit Kelas</a>
        <form method="POST" action="{{ route('dosen.kelas.destroy', $classroom) }}" onsubmit="return confirm('Hapus kelas ini beserta keanggotaannya?')">
          @csrf
          @method('DELETE')
          <button class="btn btn-red">Hapus Kelas</button>
        </form>
      </div>
    </div><hr>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:#f7f9fd;border:1px solid #d8e3f3;border-radius:8px;padding:14px 18px">
      <div>
        <div style="font-size:13px;color:#555;margin-bottom:4px">Kode Kelas</div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
          <span id="kode-kelas-text" style="font-size:24px;font-weight:700;letter-spacing:3px;color:#1d2b6b">{{ $classroom->kode_kelas }}</span>
          <button type="button" id="copy-kode-btn" class="btn btn-blue" onclick="copyKodeKelas()">Salin Kode</button>
          <span style="padding:3px 10px;border-radius:12px;font-size:12px;font-weight:700;{{ $classroom->is_open ? 'background:#e3f6df;color:#256c1a' : 'background:#fde4e4;color:#a12525' }}">
            {{ $classroom->is_open ? 'Pendaftaran Dibuka' : 'Pendaftaran Ditutup' }}
          </span>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="POST" action="{{ route('dosen.kelas.regenerate', $classroom) }}" onsubmit="return confirm('Buat kode kelas baru? Kode lama tidak akan berlaku.')">
          @csrf
          <button class="btn btn-yellow">Regenerate Kode</button>
        </form>
        <form method="POST" action="{{ route('dosen.kelas.toggle-open', $classroom) }}">
          @csrf
          <button class="btn {{ $classroom->is_open ? 'btn-red' : 'btn-green' }}">
            {{ $classroom->is_open ? 'Tutup Pendaftaran' : 'Buka Pendaftaran' }}
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="row">
      <h3 style="margin:0">Daftar Mahasiswa ({{ $classroom->mahasiswas->count() }})</h3>
    </div><hr>
    @if($classroom->mahasiswas->isEmpty())
      <p style="margin:0;color:#666">Belum ada mahasiswa yang bergabung di kelas ini.</p>
    @else
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Nama</th>
              <th>NPM</th>
              <th>Prodi / Kelas</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($classroom->mahasiswas as $idx => $mhs)
            <tr>
              <td>{{ $idx + 1 }}</td>
              <td>{{ $mhs->name }}</td>
              <td>{{ $mhs->nomor_induk ?: '-' }}</td>
              <td>{{ $mhs->prodi_kelas }}</td>
              <td>
                <form method="POST" action="{{ route('dosen.kelas.remove-mahasiswa', [$classroom, $mhs]) }}" onsubmit="return confirm('Keluarkan {{ $mhs->name }} dari kelas ini?')">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-red">Keluarkan</button>
                </form>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>

<script>
function copyKodeKelas() {
  var kode = document.getElementById('kode-kelas-text').textContent.trim();
  var btn = document.getElementById('copy-kode-btn');
  function markCopied() {
    var original = btn.textContent;
    btn.textContent = 'Tersalin!';
    setTimeout(function () { btn.textContent = original; }, 1500);
  }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(kode).then(markCopied).catch(function () {
      fallbackCopy(kode, markCopied);
    });
  } else {
    fallbackCopy(kode, markCopied);
  }
}
function fallbackCopy(text, done) {
  var input = document.createElement('input');
  input.value = text;
  document.body.appendChild(input);
  input.select();
  document.execCommand('copy');
  document.body.removeChild(input);
  done();
}
</script>
@endsection

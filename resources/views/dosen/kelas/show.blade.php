@extends('layouts.app')
@section('title', $classroom->nama_matkul . ' (' . $classroom->nama_kelas . ')')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err">{{ session('err') }}</div>@endif
  @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

  <div class="ws-header">
    <div class="row" style="gap:12px;flex-wrap:wrap">
      <div class="page-heading">
        <a href="{{ route('dosen.index') }}" class="back-button" aria-label="Kembali" title="Kembali">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <div>
          <h2>{{ $classroom->nama_matkul }} ({{ $classroom->nama_kelas }})</h2>
          <div style="font-size:13px;color:#666;margin-top:2px">
            {{ $classroom->prodi ?: 'Prodi -' }} &bull; {{ $classroom->semester ?: 'Semester -' }}
            &bull; Kode: <strong style="color:#1d2b6b;letter-spacing:1px">{{ $classroom->kode_kelas }}</strong>
            <span class="badge {{ $classroom->is_open ? 'badge-green' : 'badge-red' }}" style="margin-left:6px">
              {{ $classroom->is_open ? 'Dibuka' : 'Ditutup' }}
            </span>
          </div>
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
    </div>

    <nav class="ws-tabs" aria-label="Tab ruang kelas">
      <a href="{{ route('dosen.kelas.show', [$classroom, 'tab' => 'tes']) }}" class="{{ $tab === 'tes' ? 'active' : '' }}">
        Daftar Tes ({{ $classroom->test_schedules_count }})
      </a>
      <a href="{{ route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa']) }}" class="{{ $tab === 'mahasiswa' ? 'active' : '' }}">
        Mahasiswa ({{ $classroom->mahasiswas_count }})
      </a>
      <a href="{{ route('dosen.kelas.show', [$classroom, 'tab' => 'nilai']) }}" class="{{ $tab === 'nilai' ? 'active' : '' }}">
        Nilai
      </a>
    </nav>
  </div>

  @if($tab === 'tes')
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px">
      <h3 style="margin:0">Tes Terjadwal di Kelas Ini</h3>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="{{ route('dosen.create', ['classroom_id' => $classroom->id]) }}" class="btn btn-blue" style="font-weight:700">+ Buat Tes Baru</a>
      </div>
    </div>

    <div class="panel" style="padding:18px 20px;margin-bottom:20px">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px">
        <b style="font-size:15px;color:#1d2b6b">+ Jadwalkan Tes yang Sudah Ada</b>
        <span style="font-size:12px;color:#666">Gunakan ulang kuis yang sudah dibuat di Bank Tes tanpa membuat ulang soal.</span>
      </div>
      @if($availableTests->isEmpty())
        <p style="margin:0;font-size:13px;color:#666">Semua tes milik Anda sudah dijadwalkan di kelas ini, atau belum ada tes di Bank Tes.</p>
      @else
        <form method="POST" action="{{ route('dosen.kelas.attach-test', $classroom) }}" style="display:grid;grid-template-columns:minmax(220px,2fr) repeat(3,minmax(130px,1fr)) auto;gap:10px;align-items:end">
          @csrf
          <div>
            <label for="attach-test-id" style="margin:0 0 4px;font-size:12px;color:#555">Pilih Tes</label>
            <select id="attach-test-id" name="test_id" required>
              <option value="">-- Pilih Tes --</option>
              @foreach($availableTests as $avail)
                <option value="{{ $avail->id }}" @selected((int) old('test_id') === $avail->id)>
                  {{ $avail->judul }} ({{ $avail->tipe_ujian_label }}, {{ $avail->durasi }} mnt)
                </option>
              @endforeach
            </select>
          </div>
          <div>
            <label for="attach-tanggal" style="margin:0 0 4px;font-size:12px;color:#555">Tanggal</label>
            <input id="attach-tanggal" type="date" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required>
          </div>
          <div>
            <label for="attach-jam-mulai" style="margin:0 0 4px;font-size:12px;color:#555">Jam Mulai</label>
            <input id="attach-jam-mulai" type="time" name="jam_mulai" value="{{ old('jam_mulai') }}" required>
          </div>
          <div>
            <label for="attach-jam-selesai" style="margin:0 0 4px;font-size:12px;color:#555">Jam Selesai</label>
            <input id="attach-jam-selesai" type="time" name="jam_selesai" value="{{ old('jam_selesai') }}" required>
          </div>
          <div>
            <button type="submit" class="btn btn-green" style="color:#111;font-weight:700;padding:10px 16px">Jadwalkan</button>
          </div>
        </form>
      @endif
    </div>

    <div class="grid">
      @forelse($schedules as $s)
        @php
          $t = $s->test;
          $isRunning = $s->berlangsung();
          $isEnded = $s->selesai();
        @endphp
        @if($t)
        <div class="card">
          <div class="body">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:6px">
              <b style="margin:0">{{ $t->judul }}</b>
              @if($isRunning)
                <span class="badge badge-green">Berlangsung</span>
              @elseif($isEnded)
                <span class="badge badge-gray">Selesai</span>
              @else
                <span class="badge badge-blue">Akan Datang</span>
              @endif
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px">
              <span class="badge badge-blue">{{ $t->tipe_ujian_label }}</span>
              <span class="badge badge-yellow">{{ ucfirst($t->sifat) }}</span>
              <span class="badge badge-gray">{{ $t->questions_count ?? 0 }} Soal</span>
            </div>
            Tanggal : {{ $s->tanggal_indo }}<br>
            Waktu : {{ $s->waktu }}<br>
            Durasi : {{ $t->durasi }} Menit &bull; KKM : {{ $t->kkm ?? 70 }}
          </div>
          <div class="foot" style="flex-wrap:wrap;justify-content:flex-start;gap:6px">
            <a href="{{ route('dosen.soal', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue">Kelola Soal</a>
            <a href="{{ route('dosen.live-monitoring', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-green" style="color:#111">Live Monitoring</a>
            <a href="{{ route('dosen.nilai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-yellow">Detail Nilai/Esai</a>
            <a href="{{ route('dosen.edit', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-gray">Edit</a>
            <form method="POST" action="{{ route('dosen.kelas.detach-test', [$classroom, $s]) }}" onsubmit="return confirm('Lepas tes ini dari kelas {{ $classroom->nama_kelas }}? Soal dan data tes tetap tersimpan di Bank Tes.')">
              @csrf
              @method('DELETE')
              <button class="btn btn-red">Lepas dari Kelas</button>
            </form>
          </div>
        </div>
        @endif
      @empty
        <p style="color:#666">Belum ada tes yang dijadwalkan di kelas ini.</p>
      @endforelse
    </div>

  @elseif($tab === 'mahasiswa')
    <div class="panel" style="margin-bottom:20px;padding:18px 22px">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <div>
          <div style="font-size:13px;color:#555;margin-bottom:4px">Kode Kelas</div>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <span id="kode-kelas-text" style="font-size:24px;font-weight:700;letter-spacing:3px;color:#1d2b6b">{{ $classroom->kode_kelas }}</span>
            <button type="button" id="copy-kode-btn" class="btn btn-blue" onclick="copyKodeKelas()">Salin Kode</button>
            <span class="badge {{ $classroom->is_open ? 'badge-green' : 'badge-red' }}">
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

  @elseif($tab === 'nilai')
    <div class="panel" style="padding:18px 20px">
      <div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:14px">
        <h3 style="margin:0">Gradebook Matriks Kelas</h3>
        <form method="GET" action="{{ route('dosen.kelas.show', $classroom) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <input type="hidden" name="tab" value="nilai">
          <input id="gradebook-search" type="text" name="q" value="{{ $searchQuery }}" placeholder="Cari nama atau NIM..." style="width:240px">
          <button type="submit" class="btn btn-blue">Cari</button>
          @if($searchQuery !== '')
            <a href="{{ route('dosen.kelas.show', [$classroom, 'tab' => 'nilai']) }}" class="btn btn-gray">Reset</a>
          @endif
        </form>
      </div>

      @if($schedules->isEmpty())
        <p style="margin:0;color:#666">Belum ada tes yang dijadwalkan di kelas ini.</p>
      @elseif($gradebookRows->isEmpty())
        <p style="margin:0;color:#666">
          {{ $searchQuery !== '' ? 'Tidak ada mahasiswa yang cocok dengan pencarian.' : 'Belum ada mahasiswa di kelas ini.' }}
        </p>
      @else
        <div style="overflow-x:auto">
          <table class="grade-table" id="gradebook-table">
            <thead>
              <tr>
                <th class="sticky-col">Nama &amp; NIM Mahasiswa</th>
                @foreach($schedules as $s)
                  <th>
                    <div>{{ $s->test?->judul ?? 'Tes' }}</div>
                    <small style="font-weight:400;color:#555">
                      {{ $s->test?->tipe_ujian_label }} &bull; KKM {{ $s->test?->kkm ?? 70 }}
                    </small>
                  </th>
                @endforeach
                <th>Total Nilai</th>
                <th>Rata-rata</th>
              </tr>
            </thead>
            <tbody>
              @foreach($gradebookRows as $row)
                @php $student = $row['student']; @endphp
                <tr class="gradebook-row" data-search="{{ mb_strtolower(($student->name ?? '').' '.($student->nomor_induk ?? '')) }}">
                  <td class="sticky-col">
                    <b>{{ $student->name }}</b><br>
                    <small style="color:#666">{{ $student->nomor_induk ?: '-' }}</small>
                  </td>
                  @foreach($schedules as $s)
                    @php
                      $cell = $row['cells'][$s->test_id] ?? ['status' => 'belum', 'nilai' => null, 'is_passed' => false, 'attempt_count' => 0];
                    @endphp
                    <td>
                      @if($cell['status'] === 'dinilai')
                        <span class="badge {{ $cell['is_passed'] ? 'badge-green' : 'badge-red' }}" style="font-size:13px">
                          {{ \App\Models\Test::formatScore($cell['nilai']) }}
                        </span>
                        @if(($cell['attempt_count'] ?? 1) > 1)
                          <small style="color:#666;display:block;font-size:11px">({{ $cell['attempt_count'] }}x)</small>
                        @endif
                      @elseif($cell['status'] === 'menunggu')
                        <a href="{{ route('dosen.nilai', [$s->test, 'classroom_id' => $classroom->id]) }}" class="badge badge-yellow" title="Klik untuk memberi nilai">
                          Menunggu Nilai
                        </a>
                      @elseif($cell['status'] === 'mengerjakan')
                        <span class="badge badge-blue">Sedang Mengerjakan</span>
                      @else
                        <span style="color:#999">&mdash;</span>
                      @endif
                    </td>
                  @endforeach
                  <td><b>{{ \App\Models\Test::formatScore($row['total_nilai']) }}</b></td>
                  <td><b>{{ \App\Models\Test::formatScore($row['rata_rata']) }}</b></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

    <script>
    (function () {
      var input = document.getElementById('gradebook-search');
      if (!input) return;
      input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        document.querySelectorAll('.gradebook-row').forEach(function (tr) {
          var hay = tr.getAttribute('data-search') || '';
          tr.style.display = q === '' || hay.indexOf(q) !== -1 ? '' : 'none';
        });
      });
    })();
    </script>
  @endif
</div>
@endsection

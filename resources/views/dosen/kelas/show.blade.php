@extends('layouts.app')
@section('title', $classroom->nama_matkul . ' (' . $classroom->nama_kelas . ')')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok" role="status" aria-live="polite">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err" role="alert">{{ session('err') }}</div>@endif
  @if($errors->any())<div class="alert err" role="alert">{{ $errors->first() }}</div>@endif

  <section class="ws-header">
    <div class="ws-header-top">
      <div class="page-heading">
        <a href="{{ route('dosen.index') }}" class="back-button" aria-label="Kembali" title="Kembali">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <div>
          <h1>{{ $classroom->nama_matkul }} ({{ $classroom->nama_kelas }})</h1>
          <div class="ws-meta">
            <span>{{ $classroom->prodi ?: 'Prodi -' }}</span>
            <span aria-hidden="true">&bull;</span>
            <span>{{ $classroom->semester ?: 'Semester -' }}</span>
            <span aria-hidden="true">&bull;</span>
            <span>Kode: <span class="code-chip mono" translate="no">{{ $classroom->kode_kelas }}</span></span>
            <span class="badge {{ $classroom->is_open ? 'badge-green' : 'badge-gray' }}">
              {{ $classroom->is_open ? 'Dibuka' : 'Ditutup' }}
            </span>
          </div>
        </div>
      </div>

      <div class="ws-actions">
        <a href="{{ route('dosen.kelas.edit', $classroom) }}" class="btn btn-ghost">Edit Kelas</a>
        <form method="POST" action="{{ route('dosen.kelas.destroy', $classroom) }}" onsubmit="return confirm('Hapus kelas ini beserta keanggotaannya?')">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-ghost-danger">Hapus Kelas</button>
        </form>
      </div>
    </div>

    <nav class="ws-tabs" aria-label="Tab ruang kelas">
      <a href="{{ route('dosen.kelas.show', [$classroom, 'tab' => 'tes']) }}" class="{{ $tab === 'tes' ? 'active' : '' }}" @if($tab === 'tes') aria-current="page" @endif>
        <span>Daftar Tes</span>
        <span class="tab-count">{{ $classroom->test_schedules_count }}</span>
      </a>
      <a href="{{ route('dosen.kelas.show', [$classroom, 'tab' => 'mahasiswa']) }}" class="{{ $tab === 'mahasiswa' ? 'active' : '' }}" @if($tab === 'mahasiswa') aria-current="page" @endif>
        <span>Mahasiswa</span>
        <span class="tab-count">{{ $classroom->mahasiswas_count }}</span>
      </a>
      <a href="{{ route('dosen.kelas.show', [$classroom, 'tab' => 'nilai']) }}" class="{{ $tab === 'nilai' ? 'active' : '' }}" @if($tab === 'nilai') aria-current="page" @endif>
        <span>Nilai</span>
      </a>
    </nav>
  </section>

  @if($tab === 'tes')
    <div class="section-header">
      <h2>Tes Terjadwal di Kelas Ini</h2>
      <a href="{{ route('dosen.create', ['classroom_id' => $classroom->id]) }}" class="btn btn-blue">+ Buat Tes Baru</a>
    </div>

    <details class="attach-details" @if($errors->any() || old('test_id')) open @endif>
      <summary class="attach-summary">
        <span class="attach-summary-main">
          <span class="attach-summary-title">+ Jadwalkan Tes yang Sudah Ada</span>
          <span class="attach-summary-desc">Gunakan ulang kuis yang sudah dibuat di Bank Tes tanpa membuat ulang soal.</span>
        </span>
        <span class="attach-summary-toggle" aria-hidden="true">
          <span class="attach-toggle-closed">Buka form</span>
          <span class="attach-toggle-open">Tutup</span>
          <svg class="attach-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </span>
      </summary>
      <div class="attach-details-body">
        @if($availableTests->isEmpty())
          <p class="muted attach-empty-msg">Semua tes milik Anda sudah dijadwalkan di kelas ini, atau belum ada tes di Bank Tes.</p>
        @else
          <form method="POST" action="{{ route('dosen.kelas.attach-test', $classroom) }}" class="attach-form-grid">
            @csrf
            <div>
              <label for="attach-test-id">Pilih Tes</label>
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
              <label for="attach-tanggal">Tanggal</label>
              <input id="attach-tanggal" type="date" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required>
            </div>
            <div>
              <label for="attach-jam-mulai">Jam Mulai</label>
              <input id="attach-jam-mulai" type="time" name="jam_mulai" value="{{ old('jam_mulai') }}" required>
            </div>
            <div>
              <label for="attach-jam-selesai">Jam Selesai</label>
              <input id="attach-jam-selesai" type="time" name="jam_selesai" value="{{ old('jam_selesai') }}" required>
            </div>
            <div>
              <button type="submit" class="btn btn-blue">Jadwalkan</button>
            </div>
          </form>
        @endif
      </div>
    </details>

    <div class="schedule-list">
      @forelse($schedules as $s)
        @php
          $t = $s->test;
          $isRunning = $s->berlangsung();
          $isEnded = $s->selesai();
          $statusMod = $isRunning ? 'schedule-card--running' : ($isEnded ? 'schedule-card--ended' : 'schedule-card--upcoming');
        @endphp
        @if($t)
        <article class="schedule-card {{ $statusMod }}">
          <div class="schedule-card-info">
            <div class="schedule-card-head">
              <h3 class="schedule-card-title">{{ $t->judul }}</h3>
              @if($isRunning)
                <span class="badge badge-green">Berlangsung</span>
              @elseif($isEnded)
                <span class="badge badge-gray">Selesai</span>
              @else
                <span class="badge badge-blue">Akan Datang</span>
              @endif
            </div>

            <div class="schedule-card-meta">
              <span class="meta-chip">{{ $t->tipe_ujian_label }}</span>
              <span class="meta-chip">{{ ucfirst($t->sifat) }}</span>
              <span class="meta-chip tabular-nums">{{ $t->questions_count ?? 0 }} Soal</span>
            </div>

            <div class="schedule-card-timing mono">
              <span>{{ $s->tanggal_indo }}</span>
              <span class="timing-sep" aria-hidden="true">&bull;</span>
              <span>{{ $s->waktu }}</span>
              <span class="timing-sep" aria-hidden="true">&bull;</span>
              <span>{{ $t->durasi }} Menit</span>
              <span class="timing-sep" aria-hidden="true">&bull;</span>
              <span>KKM {{ $t->kkm ?? 70 }}</span>
            </div>
          </div>

          <div class="schedule-card-actions">
            <div class="schedule-actions-main">
              @if($isRunning)
                <a href="{{ route('dosen.live-monitoring', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue btn-sm">Live Monitoring</a>
                <a href="{{ route('dosen.soal', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-gray btn-sm">Kelola Soal</a>
                <a href="{{ route('dosen.nilai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-gray btn-sm">Detail Nilai/Esai</a>
                <a href="{{ route('dosen.edit', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-gray btn-sm">Edit</a>
              @else
                <a href="{{ route('dosen.nilai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue btn-sm">Detail Nilai/Esai</a>
                <a href="{{ route('dosen.soal', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-gray btn-sm">Kelola Soal</a>
                <a href="{{ route('dosen.live-monitoring', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-gray btn-sm">Live Monitoring</a>
                <a href="{{ route('dosen.edit', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-gray btn-sm">Edit</a>
              @endif
            </div>
            <div class="schedule-actions-danger">
              <form method="POST" action="{{ route('dosen.kelas.detach-test', [$classroom, $s]) }}" onsubmit="return confirm('Lepas tes ini dari kelas {{ $classroom->nama_kelas }}? Soal dan data tes tetap tersimpan di Bank Tes.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-ghost-danger btn-sm" title="Lepas dari Kelas" aria-label="Lepas {{ $t->judul }} dari kelas">Lepas</button>
              </form>
            </div>
          </div>
        </article>
        @endif
      @empty
        <div class="empty-state">
          <div class="empty-state-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          </div>
          <p class="empty-state-title">Belum ada tes terjadwal</p>
          <p class="empty-state-desc">Belum ada tes yang dijadwalkan di kelas ini. Buat tes baru atau pilih dari Bank Tes di atas.</p>
        </div>
      @endforelse
    </div>

  @elseif($tab === 'mahasiswa')
    <div class="panel code-banner">
      <div class="code-banner-inner">
        <div>
          <div class="code-banner-label">Kode Kelas</div>
          <div class="code-banner-row">
            <span id="kode-kelas-text" class="code-display mono" translate="no">{{ $classroom->kode_kelas }}</span>
            <button type="button" id="copy-kode-btn" class="btn btn-blue btn-sm" onclick="copyKodeKelas()">Salin Kode</button>
            <span id="copy-kode-status" class="sr-only" aria-live="polite"></span>
            <span class="badge {{ $classroom->is_open ? 'badge-green' : 'badge-gray' }}">
              {{ $classroom->is_open ? 'Pendaftaran Dibuka' : 'Pendaftaran Ditutup' }}
            </span>
          </div>
        </div>
        <div class="ws-actions">
          <form method="POST" action="{{ route('dosen.kelas.regenerate', $classroom) }}" onsubmit="return confirm('Buat kode kelas baru? Kode lama tidak akan berlaku.')">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm">Regenerate Kode</button>
          </form>
          <form method="POST" action="{{ route('dosen.kelas.toggle-open', $classroom) }}">
            @csrf
            <button type="submit" class="btn btn-sm {{ $classroom->is_open ? 'btn-ghost-danger' : 'btn-blue' }}">
              {{ $classroom->is_open ? 'Tutup Pendaftaran' : 'Buka Pendaftaran' }}
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="section-header" style="margin-bottom:0">
        <h2>Daftar Mahasiswa ({{ $classroom->mahasiswas->count() }})</h2>
      </div>
      <hr>
      @if($classroom->mahasiswas->isEmpty())
        <div class="empty-state" style="border-style:solid">
          <p class="empty-state-title">Belum ada peserta</p>
          <p class="empty-state-desc">Belum ada mahasiswa yang bergabung di kelas ini. Bagikan kode kelas di atas kepada mahasiswa.</p>
        </div>
      @else
        <div class="table-wrap">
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
                <td class="tabular-nums">{{ $idx + 1 }}</td>
                <td><b>{{ $mhs->name }}</b></td>
                <td class="mono">{{ $mhs->nomor_induk ?: '-' }}</td>
                <td>{{ $mhs->prodi_kelas }}</td>
                <td>
                  <form method="POST" action="{{ route('dosen.kelas.remove-mahasiswa', [$classroom, $mhs]) }}" onsubmit="return confirm('Keluarkan {{ $mhs->name }} dari kelas ini?')" style="margin:0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost-danger btn-sm">Keluarkan</button>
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
      var status = document.getElementById('copy-kode-status');
      function markCopied() {
        var original = btn.textContent;
        btn.textContent = 'Tersalin!';
        if (status) status.textContent = 'Kode kelas berhasil disalin.';
        setTimeout(function () {
          btn.textContent = original;
          if (status) status.textContent = '';
        }, 1500);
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
    <div class="panel">
      <div class="gradebook-toolbar">
        <h2>Gradebook Matriks Kelas</h2>
        <form method="GET" action="{{ route('dosen.kelas.show', $classroom) }}" class="gradebook-search-form">
          <input type="hidden" name="tab" value="nilai">
          <label for="gradebook-search" class="sr-only">Cari nama atau NIM</label>
          <input id="gradebook-search" type="text" name="q" value="{{ $searchQuery }}" class="gradebook-search-input" autocomplete="off" placeholder="Cari nama atau NIM…">
          <button type="submit" class="btn btn-blue">Cari</button>
          @if($searchQuery !== '')
            <a href="{{ route('dosen.kelas.show', [$classroom, 'tab' => 'nilai']) }}" class="btn btn-gray">Reset</a>
          @endif
        </form>
      </div>

      @if($schedules->isEmpty())
        <div class="empty-state" style="border-style:solid">
          <p class="empty-state-title">Belum ada tes terjadwal</p>
          <p class="empty-state-desc">Belum ada tes yang dijadwalkan di kelas ini.</p>
        </div>
      @elseif($gradebookRows->isEmpty())
        <div class="empty-state" style="border-style:solid">
          <p class="empty-state-title">{{ $searchQuery !== '' ? 'Mahasiswa tidak ditemukan' : 'Belum ada mahasiswa' }}</p>
          <p class="empty-state-desc">
            {{ $searchQuery !== '' ? 'Tidak ada mahasiswa yang cocok dengan pencarian.' : 'Belum ada mahasiswa di kelas ini.' }}
          </p>
        </div>
      @else
        <div class="table-wrap">
          <table class="grade-table" id="gradebook-table">
            <thead>
              <tr>
                <th class="sticky-col">Nama &amp; NIM Mahasiswa</th>
                @foreach($schedules as $s)
                  <th class="score-col">
                    <div>{{ $s->test?->judul ?? 'Tes' }}</div>
                    <small class="th-meta">
                      {{ $s->test?->tipe_ujian_label }} &bull; KKM {{ $s->test?->kkm ?? 70 }}
                    </small>
                  </th>
                @endforeach
                <th class="score-col">Total Nilai</th>
                <th class="score-col">Rata-rata</th>
              </tr>
            </thead>
            <tbody>
              @foreach($gradebookRows as $row)
                @php $student = $row['student']; @endphp
                <tr class="gradebook-row" data-search="{{ mb_strtolower(($student->name ?? '').' '.($student->nomor_induk ?? '')) }}">
                  <td class="sticky-col">
                    <b>{{ $student->name }}</b><br>
                    <small class="mono muted">{{ $student->nomor_induk ?: '-' }}</small>
                  </td>
                  @foreach($schedules as $s)
                    @php
                      $cell = $row['cells'][$s->test_id] ?? ['status' => 'belum', 'nilai' => null, 'is_passed' => false, 'attempt_count' => 0];
                    @endphp
                    <td class="score-col">
                      @if($cell['status'] === 'dinilai')
                        <span class="badge mono {{ $cell['is_passed'] ? 'badge-green' : 'badge-red' }}" style="font-size:13px">
                          {{ \App\Models\Test::formatScore($cell['nilai']) }}
                        </span>
                        @if(($cell['attempt_count'] ?? 1) > 1)
                          <small class="attempt-note tabular-nums">({{ $cell['attempt_count'] }}x)</small>
                        @endif
                      @elseif($cell['status'] === 'menunggu')
                        <a href="{{ route('dosen.nilai', [$s->test, 'classroom_id' => $classroom->id]) }}" class="badge badge-yellow" title="Klik untuk memberi nilai">
                          Menunggu Nilai
                        </a>
                      @elseif($cell['status'] === 'mengerjakan')
                        <span class="badge badge-blue">Sedang Mengerjakan</span>
                      @else
                        <span class="muted">&mdash;</span>
                      @endif
                    </td>
                  @endforeach
                  <td class="score-col mono"><b>{{ \App\Models\Test::formatScore($row['total_nilai']) }}</b></td>
                  <td class="score-col mono"><b>{{ \App\Models\Test::formatScore($row['rata_rata']) }}</b></td>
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

@extends('layouts.app')
@section('title', $classroom->nama_matkul . ' (' . $classroom->nama_kelas . ')')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok" role="status" aria-live="polite">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err" role="alert">{{ session('err') }}</div>@endif

  <section class="ws-header">
    <div class="ws-header-top">
      <div class="page-heading">
        <a href="{{ route('mhs.index') }}" class="back-button" aria-label="Kembali" title="Kembali">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <div>
          <h1>{{ $classroom->nama_matkul }} ({{ $classroom->nama_kelas }})</h1>
          <div class="ws-meta">
            <span>Dosen: <b>{{ $classroom->dosen?->name ?: '-' }}</b></span>
            <span aria-hidden="true">&bull;</span>
            <span>{{ $classroom->prodi ?: 'Prodi -' }}</span>
            <span aria-hidden="true">&bull;</span>
            <span>{{ $classroom->semester ?: 'Semester -' }}</span>
          </div>
        </div>
      </div>
    </div>

    <nav class="ws-tabs" aria-label="Tab ruang kelas">
      <a href="{{ route('mhs.kelas.show', [$classroom, 'tab' => 'tes']) }}" class="{{ $tab === 'tes' ? 'active' : '' }}" @if($tab === 'tes') aria-current="page" @endif>
        <span>Daftar Tes</span>
        <span class="tab-count">{{ $classroom->test_schedules_count }}</span>
      </a>
      <a href="{{ route('mhs.kelas.show', [$classroom, 'tab' => 'mahasiswa']) }}" class="{{ $tab === 'mahasiswa' ? 'active' : '' }}" @if($tab === 'mahasiswa') aria-current="page" @endif>
        <span>Mahasiswa</span>
        <span class="tab-count">{{ $classroom->mahasiswas_count }}</span>
      </a>
      <a href="{{ route('mhs.kelas.show', [$classroom, 'tab' => 'nilai']) }}" class="{{ $tab === 'nilai' ? 'active' : '' }}" @if($tab === 'nilai') aria-current="page" @endif>
        <span>Nilai</span>
      </a>
    </nav>
  </section>

  @if($tab === 'tes')
    <div class="section-header">
      <h2>Daftar Tes di Kelas Ini</h2>
    </div>

    <div class="grid">
      @forelse($testItems as $item)
        @php
          $s = $item['schedule'];
          $t = $item['test'];
          $windowStatus = $item['window_status'];
          $isActive = $item['is_active'];
          $canViewResult = $item['can_view_result'];
          $canRemedial = $item['can_remedial'];
        @endphp
        @if($t)
        <article class="card class-card">
          <div class="body">
            <div class="card-head">
              <h3 class="card-title">{{ $t->judul }}</h3>
              @if($windowStatus === 'berlangsung')
                <span class="badge badge-green">Sedang Berlangsung</span>
              @elseif($windowStatus === 'selesai')
                <span class="badge badge-gray">Selesai</span>
              @else
                <span class="badge badge-blue">Akan Datang</span>
              @endif
            </div>

            <div class="test-card-chips">
              <span class="meta-chip">{{ $t->tipe_ujian_label }}</span>
              <span class="meta-chip">{{ ucfirst($t->sifat) }}</span>
            </div>

            <div class="card-meta">
              <div class="card-meta-row">
                <span class="card-meta-label">Tanggal</span>
                <span class="card-meta-val">{{ $s->tanggal_indo }}</span>
              </div>
              <div class="card-meta-row">
                <span class="card-meta-label">Waktu</span>
                <span class="card-meta-val mono">{{ $s->waktu }}</span>
              </div>
              <div class="card-meta-row">
                <span class="card-meta-label">Durasi</span>
                <span class="card-meta-val tabular-nums">{{ $t->durasi }} Menit</span>
              </div>
            </div>

            <div class="card-stats" style="justify-content:space-between">
              <span>Nilai</span>
              <span>
                @if($item['display_score'] !== null)
                  <b class="mono">{{ \App\Models\Test::formatScore($item['display_score']) }}</b>
                @elseif($isActive)
                  <span class="badge badge-blue">Sedang Dikerjakan</span>
                @elseif($item['latest_attempt'] && $item['latest_attempt']->finished_at !== null)
                  <span class="badge badge-yellow">Menunggu Penilaian</span>
                @else
                  <span class="muted">&mdash;</span>
                @endif
              </span>
            </div>
          </div>

          <div class="foot split">
            @if($isActive)
              <a href="{{ route('mhs.mulai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue btn-sm">Lanjutkan</a>
            @elseif($canRemedial)
              <a href="{{ route('mhs.mulai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue btn-sm">Remedial</a>
              @if($canViewResult)
                <a href="{{ route('mhs.hasil', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-ghost btn-sm">Lihat Hasil</a>
              @endif
            @elseif($canViewResult)
              <a href="{{ route('mhs.hasil', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue btn-sm">Lihat Hasil</a>
            @elseif($windowStatus === 'berlangsung')
              <a href="{{ route('mhs.mulai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue btn-sm">Mulai Ujian</a>
            @elseif($windowStatus === 'akan_datang')
              <span class="btn btn-ghost btn-sm off">Belum Dibuka</span>
            @else
              <span class="btn btn-ghost-danger btn-sm off">Tidak Mengerjakan</span>
            @endif
          </div>
        </article>
        @endif
      @empty
        <div class="empty-state">
          <div class="empty-state-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          </div>
          <p class="empty-state-title">Belum ada tes terjadwal</p>
          <p class="empty-state-desc">Belum ada tes yang dijadwalkan di kelas ini.</p>
        </div>
      @endforelse
    </div>

  @elseif($tab === 'mahasiswa')
    <div class="panel code-banner">
      <div class="code-banner-inner">
        <div>
          <div class="code-banner-label">Dosen Pengampu</div>
          <div style="font-size:17px;font-weight:700;color:var(--primary)">{{ $classroom->dosen?->name ?: '-' }}</div>
          @if($classroom->dosen?->nomor_induk)
            <div class="muted" style="font-size:13px;margin-top:2px">NIP/NIDN: <span class="mono">{{ $classroom->dosen->nomor_induk }}</span></div>
          @endif
        </div>
        <form method="POST" action="{{ route('mhs.kelas.leave', $classroom) }}" onsubmit="return confirm('Keluar dari kelas {{ $classroom->nama_matkul }} ({{ $classroom->nama_kelas }})?')" style="margin:0">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-ghost-danger btn-sm">Keluar Kelas</button>
        </form>
      </div>
    </div>

    <div class="panel">
      <div class="section-header" style="margin-bottom:0">
        <h2>Peserta Kelas ({{ $participants->count() }})</h2>
      </div>
      <hr>
      @if($participants->isEmpty())
        <div class="empty-state" style="border-style:solid">
          <p class="empty-state-title">Belum ada peserta</p>
          <p class="empty-state-desc">Belum ada peserta terdaftar.</p>
        </div>
      @else
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>No</th>
                <th>Nama</th>
                <th>NIM</th>
                <th>Prodi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($participants as $idx => $p)
              <tr>
                <td class="tabular-nums">{{ $idx + 1 }}</td>
                <td><b>{{ $p->name }}</b></td>
                <td class="mono">{{ $p->nomor_induk ?: '-' }}</td>
                <td>{{ $p->prodi ?: '-' }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

  @elseif($tab === 'nilai')
    <div class="summary-grid">
      <div class="summary-card">
        <small>Total Nilai</small>
        <div class="val mono">{{ \App\Models\Test::formatScore($totalNilai) }}</div>
      </div>
      <div class="summary-card">
        <small>Rata-rata Nilai</small>
        <div class="val mono">{{ \App\Models\Test::formatScore($rataRata) }}</div>
      </div>
      <div class="summary-card">
        <small>Progres Penilaian</small>
        <div class="val val-text">{{ $gradedCount }} dari {{ $totalTestsCount }} tes sudah dinilai</div>
      </div>
    </div>

    <div class="panel">
      <div class="section-header" style="margin-bottom:0">
        <h2>Detail Nilai Tiap Ujian</h2>
      </div>
      <hr>
      @if($testItems->isEmpty())
        <div class="empty-state" style="border-style:solid">
          <p class="empty-state-title">Belum ada ujian</p>
          <p class="empty-state-desc">Belum ada ujian yang dijadwalkan di kelas ini.</p>
        </div>
      @else
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Judul Tes</th>
                <th>Tipe</th>
                <th>Jadwal</th>
                <th>Status</th>
                <th>Nilai</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($testItems as $item)
                @php
                  $s = $item['schedule'];
                  $t = $item['test'];
                  $status = $item['grade_status'];
                  $badgeClass = match ($status) {
                    'Lulus' => 'badge-green',
                    'Perlu Remedial' => 'badge-red',
                    'Menunggu Penilaian' => 'badge-yellow',
                    'Sedang Dikerjakan' => 'badge-blue',
                    default => 'badge-gray',
                  };
                @endphp
                @if($t)
                <tr>
                  <td><b>{{ $t->judul }}</b></td>
                  <td>{{ $t->tipe_ujian_label }}</td>
                  <td class="tabular-nums">{{ $s->tanggal_indo }} ({{ $s->waktu }})</td>
                  <td><span class="badge {{ $badgeClass }}">{{ $status }}</span></td>
                  <td>
                    @if($item['display_score'] !== null)
                      <b class="mono">{{ \App\Models\Test::formatScore($item['display_score']) }}</b>
                    @else
                      <span class="muted">&mdash;</span>
                    @endif
                  </td>
                  <td>
                    @if($item['can_view_result'])
                      <a href="{{ route('mhs.hasil', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue btn-sm">Lihat Hasil</a>
                    @else
                      <span class="muted">&mdash;</span>
                    @endif
                  </td>
                </tr>
                @endif
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  @endif
</div>
@endsection

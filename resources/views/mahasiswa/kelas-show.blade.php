@extends('layouts.app')
@section('title', $classroom->nama_matkul . ' (' . $classroom->nama_kelas . ')')
@section('content')
<div class="container">
  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert err">{{ session('err') }}</div>@endif

  <div class="ws-header">
    <div class="row" style="gap:12px;flex-wrap:wrap">
      <div class="page-heading">
        <a href="{{ route('mhs.index') }}" class="back-button" aria-label="Kembali" title="Kembali">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <div>
          <h2>{{ $classroom->nama_matkul }} ({{ $classroom->nama_kelas }})</h2>
          <div style="font-size:13px;color:#666;margin-top:2px">
            Dosen: <b>{{ $classroom->dosen?->name ?: '-' }}</b>
            &bull; {{ $classroom->prodi ?: 'Prodi -' }} &bull; {{ $classroom->semester ?: 'Semester -' }}
          </div>
        </div>
      </div>
    </div>

    <nav class="ws-tabs" aria-label="Tab ruang kelas">
      <a href="{{ route('mhs.kelas.show', [$classroom, 'tab' => 'tes']) }}" class="{{ $tab === 'tes' ? 'active' : '' }}">
        Daftar Tes ({{ $classroom->test_schedules_count }})
      </a>
      <a href="{{ route('mhs.kelas.show', [$classroom, 'tab' => 'mahasiswa']) }}" class="{{ $tab === 'mahasiswa' ? 'active' : '' }}">
        Mahasiswa ({{ $classroom->mahasiswas_count }})
      </a>
      <a href="{{ route('mhs.kelas.show', [$classroom, 'tab' => 'nilai']) }}" class="{{ $tab === 'nilai' ? 'active' : '' }}">
        Nilai
      </a>
    </nav>
  </div>

  @if($tab === 'tes')
    <h3 style="margin-top:0">Daftar Tes di Kelas Ini</h3>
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
        <div class="card">
          <div class="body">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:6px">
              <b style="margin:0">{{ $t->judul }}</b>
              @if($windowStatus === 'berlangsung')
                <span class="badge badge-green">Sedang Berlangsung</span>
              @elseif($windowStatus === 'selesai')
                <span class="badge badge-gray">Selesai</span>
              @else
                <span class="badge badge-blue">Akan Datang</span>
              @endif
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px">
              <span class="badge badge-blue">{{ $t->tipe_ujian_label }}</span>
              <span class="badge badge-yellow">{{ ucfirst($t->sifat) }}</span>
            </div>
            Tanggal : {{ $s->tanggal_indo }}<br>
            Waktu : {{ $s->waktu }}<br>
            Durasi : {{ $t->durasi }} Menit<br>
            Nilai :
            @if($item['display_score'] !== null)
              <b>{{ \App\Models\Test::formatScore($item['display_score']) }}</b>
            @elseif($isActive)
              <span class="badge badge-blue">Sedang Dikerjakan</span>
            @elseif($item['latest_attempt'] && $item['latest_attempt']->finished_at !== null)
              <span class="badge badge-yellow">Menunggu Penilaian</span>
            @else
              <span>&mdash;</span>
            @endif
          </div>
          <div class="foot split" style="flex-wrap:wrap;gap:6px">
            @if($isActive)
              <a href="{{ route('mhs.mulai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-green" style="color:#111;font-weight:700">Lanjutkan</a>
            @elseif($canRemedial)
              <a href="{{ route('mhs.mulai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-yellow" style="font-weight:700">Remedial</a>
              @if($canViewResult)
                <a href="{{ route('mhs.hasil', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue">Lihat Hasil</a>
              @endif
            @elseif($canViewResult)
              <a href="{{ route('mhs.hasil', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue">Lihat Hasil</a>
            @elseif($windowStatus === 'berlangsung')
              <a href="{{ route('mhs.mulai', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-green" style="color:#111;font-weight:700">Mulai Ujian</a>
            @elseif($windowStatus === 'akan_datang')
              <span class="btn btn-gray off">Belum Dibuka</span>
            @else
              <span class="btn btn-red off">Tidak Mengerjakan</span>
            @endif
          </div>
        </div>
        @endif
      @empty
        <p style="color:#666">Belum ada tes yang dijadwalkan di kelas ini.</p>
      @endforelse
    </div>

  @elseif($tab === 'mahasiswa')
    <div class="panel" style="margin-bottom:20px;padding:18px 22px">
      <div class="row" style="gap:12px;flex-wrap:wrap">
        <div>
          <div style="font-size:12px;color:#666;font-weight:700;text-transform:uppercase">Dosen Pengampu</div>
          <div style="font-size:17px;font-weight:700;color:#1d2b6b;margin-top:4px">{{ $classroom->dosen?->name ?: '-' }}</div>
          @if($classroom->dosen?->nomor_induk)
            <div style="font-size:13px;color:#666">NIP/NIDN: {{ $classroom->dosen->nomor_induk }}</div>
          @endif
        </div>
        <form method="POST" action="{{ route('mhs.kelas.leave', $classroom) }}" onsubmit="return confirm('Keluar dari kelas {{ $classroom->nama_matkul }} ({{ $classroom->nama_kelas }})?')">
          @csrf
          @method('DELETE')
          <button class="btn btn-red">Keluar Kelas</button>
        </form>
      </div>
    </div>

    <div class="panel">
      <h3 style="margin-top:0">Peserta Kelas ({{ $participants->count() }})</h3><hr>
      @if($participants->isEmpty())
        <p style="margin:0;color:#666">Belum ada peserta terdaftar.</p>
      @else
        <div style="overflow-x:auto">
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
                <td>{{ $idx + 1 }}</td>
                <td>{{ $p->name }}</td>
                <td>{{ $p->nomor_induk ?: '-' }}</td>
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
        <div class="val">{{ \App\Models\Test::formatScore($totalNilai) }}</div>
      </div>
      <div class="summary-card">
        <small>Rata-rata Nilai</small>
        <div class="val">{{ \App\Models\Test::formatScore($rataRata) }}</div>
      </div>
      <div class="summary-card">
        <small>Progres Penilaian</small>
        <div class="val" style="font-size:22px">{{ $gradedCount }} dari {{ $totalTestsCount }} tes sudah dinilai</div>
      </div>
    </div>

    <div class="panel">
      <h3 style="margin-top:0">Detail Nilai Tiap Ujian</h3><hr>
      @if($testItems->isEmpty())
        <p style="margin:0;color:#666">Belum ada ujian yang dijadwalkan di kelas ini.</p>
      @else
        <div style="overflow-x:auto">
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
                  <td>{{ $s->tanggal_indo }} ({{ $s->waktu }})</td>
                  <td><span class="badge {{ $badgeClass }}">{{ $status }}</span></td>
                  <td>
                    @if($item['display_score'] !== null)
                      <b>{{ \App\Models\Test::formatScore($item['display_score']) }}</b>
                    @else
                      <span style="color:#999">&mdash;</span>
                    @endif
                  </td>
                  <td>
                    @if($item['can_view_result'])
                      <a href="{{ route('mhs.hasil', [$t, 'classroom_id' => $classroom->id]) }}" class="btn btn-blue">Lihat Hasil</a>
                    @else
                      <span style="color:#999">&mdash;</span>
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

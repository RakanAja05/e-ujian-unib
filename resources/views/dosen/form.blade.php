@extends('layouts.app')
@section('title','Form Tes')
@section('content')
<div class="container"><div class="panel">
  @php $backTarget = $backUrl ?? route('dosen.tes.index'); @endphp
  <div class="page-heading"><a href="{{ $backTarget }}" class="back-button" aria-label="Kembali" title="Kembali"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 7-7m-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></a><h2>{{ $test->exists ? 'Edit Tes' : 'Tambah Tes' }}</h2></div><hr>
  @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
  @php
    $initialSchedules = old('schedules');
    if ($initialSchedules === null) {
        if ($test->exists) {
            $initialSchedules = $test->schedules->map(fn ($s) => [
                'classroom_id' => $s->classroom_id,
                'tanggal' => $s->tanggal?->format('Y-m-d'),
                'jam_mulai' => substr($s->jam_mulai ?? '', 0, 5),
                'jam_selesai' => substr($s->jam_selesai ?? '', 0, 5),
            ])->values()->all();
        } elseif (!empty($prefillClassroomId)) {
            $initialSchedules = [[
                'classroom_id' => $prefillClassroomId,
                'tanggal' => now()->format('Y-m-d'),
                'jam_mulai' => '',
                'jam_selesai' => '',
            ]];
        } else {
            $initialSchedules = [];
        }
    }
    $hasSchedules = !empty($initialSchedules);
  @endphp
  <form method="POST" action="{{ $test->exists ? route('dosen.update',$test) : route('dosen.store') }}">
    @csrf @if($test->exists) @method('PUT') @endif
    @if(!empty($returnClassroomId))
      <input type="hidden" name="return_classroom_id" value="{{ $returnClassroomId }}">
    @endif
    @if($classrooms->isNotEmpty())
      <input type="hidden" name="schedules_submitted" value="1">
    @endif
    <label>Judul Tes</label><input name="judul" value="{{ old('judul',$test->judul) }}" required>
    <label>Mata Kuliah (opsional)</label><input name="mata_kuliah" value="{{ old('mata_kuliah',$test->mata_kuliah) }}">
    <label>Materi (opsional)</label><input name="materi" value="{{ old('materi',$test->materi) }}">
    <label>Tipe Ujian</label>
    <select name="tipe_ujian">
      <option value="pilihan_ganda" @selected(old('tipe_ujian',$test->tipe_ujian ?? 'pilihan_ganda')=='pilihan_ganda')>Pilihan Ganda</option>
      <option value="essai" @selected(old('tipe_ujian',$test->tipe_ujian)=='essai')>Esai</option>
    </select>
    <label>Tanggal (Default / Umum)</label><input type="date" id="default-tanggal" name="tanggal" value="{{ old('tanggal',$test->tanggal?->format('Y-m-d')) }}" @if(!$hasSchedules) required @endif>
    <label>Jam Mulai (Default / Umum)</label><input type="time" id="default-jam-mulai" name="jam_mulai" value="{{ old('jam_mulai',substr($test->jam_mulai ?? '',0,5)) }}" @if(!$hasSchedules) required @endif>
    <label>Jam Selesai (Default / Umum)</label><input type="time" id="default-jam-selesai" name="jam_selesai" value="{{ old('jam_selesai',substr($test->jam_selesai ?? '',0,5)) }}" @if(!$hasSchedules) required @endif>
    <label>Durasi (menit)</label><input type="number" name="durasi" value="{{ old('durasi',$test->durasi) }}" required>
    <label>Sifat</label>
    <select name="sifat">
      <option value="fleksibel" @selected(old('sifat',$test->sifat)=='fleksibel')>Fleksibel (durasi penuh sejak mulai)</option>
      <option value="ketat" @selected(old('sifat',$test->sifat)=='ketat')>Ketat (berhenti di jam selesai)</option>
    </select>
    <label>Jumlah Soal Tampil</label><input type="number" name="jumlah_soal_tampil" value="{{ old('jumlah_soal_tampil',$test->jumlah_soal_tampil ?? 30) }}" min="1" max="1000">
    <label>KKM</label><input type="number" name="kkm" value="{{ old('kkm',$test->kkm ?? 70) }}" min="0" max="100">

    <h3 style="margin-top:24px">Jadwal Per Kelas (Opsional)</h3>
    @if($classrooms->isEmpty())
      <div style="background:#f7f9fd;border:1px solid #d8e3f3;border-radius:8px;padding:14px 16px;font-size:14px">
        Anda belum memiliki kelas mata kuliah. Tes tanpa jadwal kelas akan terbuka untuk semua mahasiswa, atau buat kelas terlebih dahulu:
        <div style="margin-top:10px">
          <a href="{{ route('dosen.kelas.create') }}" class="btn btn-blue">Buat Kelas</a>
        </div>
      </div>
    @else
      <p style="font-size:13px;color:#555;margin:0 0 10px">Pilih kelas yang dapat mengakses tes ini beserta jadwal khususnya. Kosongkan jika tes terbuka untuk umum.</p>
      <div id="schedules-list" style="display:flex;flex-direction:column;gap:12px">
        @foreach($initialSchedules as $idx => $sch)
        <div class="schedule-row" style="border:1px solid #d8e3f3;background:#f7f9fd;border-radius:8px;padding:12px">
          <label style="margin-top:0">Kelas</label>
          <select name="schedules[{{ $idx }}][classroom_id]" required>
            <option value="">-- Pilih Kelas --</option>
            @foreach($classrooms as $c)
              <option value="{{ $c->id }}" @selected((int)($sch['classroom_id'] ?? 0) === $c->id)>{{ $c->nama_matkul }} — {{ $c->nama_kelas }}</option>
            @endforeach
          </select>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-top:8px">
            <div><label style="margin-top:0">Tanggal</label><input type="date" name="schedules[{{ $idx }}][tanggal]" value="{{ $sch['tanggal'] ?? '' }}" required></div>
            <div><label style="margin-top:0">Jam Mulai</label><input type="time" name="schedules[{{ $idx }}][jam_mulai]" value="{{ $sch['jam_mulai'] ?? '' }}" required></div>
            <div><label style="margin-top:0">Jam Selesai</label><input type="time" name="schedules[{{ $idx }}][jam_selesai]" value="{{ $sch['jam_selesai'] ?? '' }}" required></div>
          </div>
          <div style="margin-top:10px;text-align:right">
            <button type="button" class="btn btn-red" onclick="removeScheduleRow(this)">Hapus Jadwal</button>
          </div>
        </div>
        @endforeach
      </div>
      <div style="margin-top:10px">
        <button type="button" class="btn btn-green" onclick="addScheduleRow()">+ Tambah Jadwal Kelas</button>
      </div>
    @endif

    <div style="margin-top:20px;display:flex;gap:8px"><button class="btn btn-blue">Simpan</button><a href="{{ $backTarget }}" class="btn btn-gray">Batal</a></div>
  </form>
</div></div>

@if($classrooms->isNotEmpty())
<template id="schedule-row-template">
  <div class="schedule-row" style="border:1px solid #d8e3f3;background:#f7f9fd;border-radius:8px;padding:12px">
    <label style="margin-top:0">Kelas</label>
    <select name="schedules[__IDX__][classroom_id]" required>
      <option value="">-- Pilih Kelas --</option>
      @foreach($classrooms as $c)
        <option value="{{ $c->id }}">{{ $c->nama_matkul }} — {{ $c->nama_kelas }}</option>
      @endforeach
    </select>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-top:8px">
      <div><label style="margin-top:0">Tanggal</label><input type="date" name="schedules[__IDX__][tanggal]" required></div>
      <div><label style="margin-top:0">Jam Mulai</label><input type="time" name="schedules[__IDX__][jam_mulai]" required></div>
      <div><label style="margin-top:0">Jam Selesai</label><input type="time" name="schedules[__IDX__][jam_selesai]" required></div>
    </div>
    <div style="margin-top:10px;text-align:right">
      <button type="button" class="btn btn-red" onclick="removeScheduleRow(this)">Hapus Jadwal</button>
    </div>
  </div>
</template>
<script>
var scheduleIndex = {{ count($initialSchedules) }};
function syncDefaultRequired() {
  var hasRows = document.querySelectorAll('#schedules-list .schedule-row').length > 0;
  ['default-tanggal', 'default-jam-mulai', 'default-jam-selesai'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) el.required = !hasRows;
  });
}
function addScheduleRow() {
  var tpl = document.getElementById('schedule-row-template').innerHTML.replace(/__IDX__/g, scheduleIndex++);
  var wrapper = document.createElement('div');
  wrapper.innerHTML = tpl.trim();
  document.getElementById('schedules-list').appendChild(wrapper.firstElementChild);
  syncDefaultRequired();
}
function removeScheduleRow(btn) {
  var row = btn.closest('.schedule-row');
  if (row) row.remove();
  syncDefaultRequired();
}
</script>
@endif
@endsection

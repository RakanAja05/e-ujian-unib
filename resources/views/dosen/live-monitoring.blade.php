@extends('layouts.app')
@section('title', 'Live Monitoring - ' . $test->judul)
@section('content')
<div class="container">
  <div class="row">
    <div>
      <h2>Live Monitoring: {{ $test->judul }}</h2>
      <div style="font-size:14px;color:#555">
        Materi: <b>{{ $test->materi ?: '-' }}</b> &middot; Tipe: <b>{{ $test->tipe_ujian_label }}</b>
        @if($test->schedules->isNotEmpty())
          &middot; Kelas: <b>{{ $test->schedules->map(fn($s) => $s->classroom ? $s->classroom->nama_matkul.' ('.$s->classroom->nama_kelas.')' : '-')->implode(', ') }}</b>
        @endif
      </div>
    </div>
    <div style="display:flex;gap:10px">
      <button onclick="fetchData()" class="btn btn-blue" id="btn-refresh">Perbarui Data</button>
      <a href="{{ $backUrl ?? route('dosen.tes.index') }}" class="btn btn-gray">Kembali</a>
    </div>
  </div>
  <hr>

  <div class="panel" style="padding:14px 18px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <span id="polling-badge" style="display:inline-block;padding:4px 12px;border-radius:14px;background:#e3f6df;color:#256c1a;font-weight:700;font-size:13px">
        🟢 Live Polling Aktif (Tiap 3 Detik)
      </span>
      <span style="font-size:13px;color:#666;margin-left:12px">Pembaruan Terakhir: <b id="last-sync">-</b></span>
    </div>
    <div style="font-size:14px">
      Peserta Terdeteksi: <b id="peserta-count">{{ $test->peserta_count }}</b> Mahasiswa
    </div>
  </div>

  <div id="attempts-container" style="display:flex;flex-direction:column;gap:18px">
    <div class="panel" style="text-align:center;padding:40px;color:#666">
      Sedang menghubungkan ke stream live monitoring...
    </div>
  </div>
</div>

<script>
  // Gunakan window.location.href agar selalu cocok di localhost, 127.0.0.1, subfolder Laragon, maupun virtual host
  const endpoint = window.location.href;
  const container = document.getElementById('attempts-container');
  const syncLabel = document.getElementById('last-sync');
  const countLabel = document.getElementById('peserta-count');
  let isFetching = false;

  async function fetchData() {
    if (isFetching) return;
    isFetching = true;

    try {
      const res = await fetch(endpoint, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      if (!res.ok) throw new Error('Gagal mengambil data monitoring.');
      const data = await res.json();
      renderData(data);
      syncLabel.textContent = new Date().toLocaleTimeString('id-ID');
    } catch (err) {
      console.error(err);
      syncLabel.textContent = 'Gagal sync (' + new Date().toLocaleTimeString('id-ID') + ')';
    } finally {
      isFetching = false;
    }
  }

  function createEl(tag, styleText, text) {
    const node = document.createElement(tag);
    if (styleText) node.style.cssText = styleText;
    if (typeof text !== 'undefined' && text !== null) node.textContent = String(text);
    return node;
  }

  function renderData(data) {
    if (data.test && typeof data.test.peserta_count !== 'undefined') {
      countLabel.textContent = String(data.test.peserta_count);
    }

    if (!data.attempts || data.attempts.length === 0) {
      const emptyPanel = createEl(
        'div',
        'text-align:center;padding:40px;color:#777',
        'Belum ada mahasiswa yang sedang membuka atau mengerjakan ujian ini.'
      );
      emptyPanel.className = 'panel';
      container.replaceChildren(emptyPanel);
      return;
    }

    const fragment = document.createDocumentFragment();
    const sectionTitle = (data.test && data.test.tipe_ujian === 'pilihan_ganda')
      ? 'Pantauan Jawaban Pilihan Ganda Real-Time:'
      : 'Pantauan Jawaban Essai Real-Time:';

    data.attempts.forEach(item => {
      const u = item.user || {};
      const card = createEl('div', 'box-shadow:0 2px 8px rgba(0,0,0,.1)');
      card.className = 'card';

      const header = createEl(
        'div',
        'background:#fafbfc;border-bottom:1px solid #eee;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px'
      );
      header.className = 'body';

      const userBox = document.createElement('div');
      userBox.appendChild(createEl('b', 'font-size:16px;margin:0', u.name || '-'));
      const nimDiv = createEl('div', 'font-size:13px;color:#666', 'NPM: ');
      nimDiv.appendChild(createEl('b', 'display:inline;font-size:13px;margin:0', u.nomor_induk || '-'));
      if (u.prodi_kelas && u.prodi_kelas !== '-') {
        nimDiv.appendChild(document.createTextNode(' \u00b7 '));
        nimDiv.appendChild(createEl('span', '', u.prodi_kelas));
      }
      userBox.appendChild(nimDiv);

      const metaBox = createEl('div', 'display:flex;align-items:center;gap:8px;flex-wrap:wrap');
      if (Number(item.attempt_count) > 1) {
        metaBox.appendChild(createEl(
          'span',
          'background:#fff3cd;color:#856404;padding:3px 8px;border-radius:10px;font-size:12px;font-weight:700',
          'Percobaan ke-' + String(item.attempt_count)
        ));
      }

      if (item.is_finished) {
        metaBox.appendChild(createEl(
          'span',
          'background:#e3f6df;color:#256c1a;padding:3px 8px;border-radius:10px;font-size:12px;font-weight:700',
          '\u2713 Selesai Dikirim'
        ));
      } else if (item.is_expired) {
        metaBox.appendChild(createEl(
          'span',
          'background:#fee2e2;color:#991b1b;padding:3px 8px;border-radius:10px;font-size:12px;font-weight:700',
          '\u23f1 Waktu Habis'
        ));
      } else {
        metaBox.appendChild(createEl(
          'span',
          'background:#eaf2fd;color:#1d65c1;padding:3px 8px;border-radius:10px;font-size:12px;font-weight:700',
          '\u26a1 Sedang Mengerjakan'
        ));
      }

      const lastActivityTime = item.updated_at ? new Date(item.updated_at).toLocaleTimeString('id-ID') : '-';
      const activitySpan = createEl('span', 'font-size:12px;color:#777', 'Aktivitas Terakhir: ');
      activitySpan.appendChild(createEl('b', 'display:inline;font-size:12px;margin:0', lastActivityTime));
      metaBox.appendChild(activitySpan);

      header.appendChild(userBox);
      header.appendChild(metaBox);

      const body = createEl('div', 'padding:16px');
      body.className = 'body';
      body.appendChild(createEl('h4', 'margin:0 0 12px;font-size:14px;color:#333', sectionTitle));

      if (!item.answers || item.answers.length === 0) {
        body.appendChild(createEl(
          'div',
          'font-style:italic;color:#888;font-size:13px',
          'Mahasiswa belum mulai menjawab butir soal mana pun.'
        ));
      } else {
        item.answers.forEach(ans => {
          const ansCard = createEl(
            'div',
            'margin-bottom:14px;padding:12px;background:#f8f9fa;border-left:4px solid #3182e0;border-radius:4px'
          );

          const ansHead = createEl('div', 'display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;gap:8px');
          ansHead.appendChild(createEl('b', 'display:inline;font-size:13px;margin:0', 'Soal: ' + (ans.pertanyaan || 'Soal')));
          const answerTime = ans.updated_at ? new Date(ans.updated_at).toLocaleTimeString('id-ID') : '-';
          ansHead.appendChild(createEl('small', 'color:#777;white-space:nowrap', 'Update: ' + answerTime));
          ansCard.appendChild(ansHead);

          if (ans.pilihan) {
            ansCard.appendChild(createEl(
              'div',
              'font-weight:bold;font-size:14px;color:#1d65c1;background:#eaf2fd;padding:8px 14px;border-radius:6px;display:inline-block',
              'Pilihan: Opsi ' + String(ans.pilihan).toUpperCase()
            ));
          } else if (typeof ans.jawaban_essai === 'string' && ans.jawaban_essai.trim() !== '') {
            ansCard.appendChild(createEl(
              'div',
              'white-space:pre-wrap;font-family:inherit;font-size:14px;background:#fff;padding:10px;border-radius:6px;border:1px solid #ddd;min-height:48px;line-height:1.6',
              ans.jawaban_essai
            ));
          } else {
            ansCard.appendChild(createEl('span', 'color:#aaa;font-style:italic', '(Belum ada jawaban tersimpan)'));
          }

          body.appendChild(ansCard);
        });
      }

      card.appendChild(header);
      card.appendChild(body);
      fragment.appendChild(card);
    });

    container.replaceChildren(fragment);
  }

  // Load awal dan polling tiap 3 detik
  fetchData();
  setInterval(fetchData, 3000);
</script>
@endsection

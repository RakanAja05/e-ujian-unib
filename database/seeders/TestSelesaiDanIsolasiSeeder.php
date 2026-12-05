<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\Question;
use App\Models\Test;
use App\Models\TestSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestSelesaiDanIsolasiSeeder extends Seeder
{
    public function run(): void
    {
        $requiredEmails = [
            'dosen@unib.ac.id',
            'dosen2@unib.ac.id',
            'mhs1@unib.ac.id',
            'mhs2@unib.ac.id',
            'mhs3@unib.ac.id',
            'mhs5@unib.ac.id',
        ];

        if (User::whereIn('email', $requiredEmails)->count() < count($requiredEmails)) {
            $this->call(UserSeeder::class);
        }

        $dosen1 = User::where('email', 'dosen@unib.ac.id')->firstOrFail();
        $dosen2 = User::where('email', 'dosen2@unib.ac.id')->firstOrFail();
        $mhs1 = User::where('email', 'mhs1@unib.ac.id')->firstOrFail();
        $mhs2 = User::where('email', 'mhs2@unib.ac.id')->firstOrFail();
        $mhs3 = User::where('email', 'mhs3@unib.ac.id')->firstOrFail();
        $mhs5 = User::where('email', 'mhs5@unib.ac.id')->firstOrFail();

        DB::transaction(function () use ($dosen1, $dosen2, $mhs1, $mhs2, $mhs3, $mhs5): void {
            $now = now();

            // =========================================================================
            // PART A: Tes PG Sudah Selesai (Arsip — milik dosen1, terjadwal ke SDAA26)
            // =========================================================================
            $kelasSDAA = Classroom::updateOrCreate(
                ['kode_kelas' => 'SDAA26'],
                [
                    'dosen_id' => $dosen1->id,
                    'nama_matkul' => 'Struktur Data & Algoritma',
                    'nama_kelas' => 'A',
                    'prodi' => 'Informatika',
                    'semester' => 'Genap 2025/2026',
                    'is_open' => true,
                ]
            );
            $kelasSDAA->mahasiswas()->sync([$mhs1->id, $mhs2->id, $mhs5->id]);

            Test::where('judul', 'Kuis Arsip: Dasar Struktur Data')->delete();

            $yesterday = $now->copy()->subDay();

            $testArsip = Test::create([
                'dosen_id' => $dosen1->id,
                'judul' => 'Kuis Arsip: Dasar Struktur Data',
                'mata_kuliah' => 'Struktur Data & Algoritma',
                'materi' => 'Fundamental Struktur Data',
                'tipe_ujian' => 'pilihan_ganda',
                'tanggal' => $yesterday->toDateString(),
                'jam_mulai' => '08:00',
                'jam_selesai' => '12:00',
                'durasi' => 60,
                'sifat' => 'ketat',
                'jumlah_soal_tampil' => 5,
                'kkm' => 70,
            ]);

            TestSchedule::create([
                'test_id' => $testArsip->id,
                'classroom_id' => $kelasSDAA->id,
                'tanggal' => $yesterday->toDateString(),
                'jam_mulai' => '08:00',
                'jam_selesai' => '12:00',
            ]);

            $arsipSoalList = [
                [
                    'pertanyaan' => 'Struktur data yang menyimpan elemen secara bersebelahan di memori adalah...',
                    'opsi_a' => 'Array',
                    'opsi_b' => 'Linked List',
                    'opsi_c' => 'Binary Tree',
                    'opsi_d' => 'Hash Map',
                    'jawaban_benar' => 'a',
                ],
                [
                    'pertanyaan' => 'Notasi Big-O yang menggambarkan kompleksitas waktu konstan adalah...',
                    'opsi_a' => 'O(n)',
                    'opsi_b' => 'O(1)',
                    'opsi_c' => 'O(log n)',
                    'opsi_d' => 'O(n^2)',
                    'jawaban_benar' => 'b',
                ],
                [
                    'pertanyaan' => 'Elemen paling awal pada Singly Linked List biasanya ditunjuk oleh pointer bernama...',
                    'opsi_a' => 'Tail',
                    'opsi_b' => 'Root',
                    'opsi_c' => 'Head',
                    'opsi_d' => 'Leaf',
                    'jawaban_benar' => 'c',
                ],
                [
                    'pertanyaan' => 'Pada struktur data Stack, operasi melihat elemen teratas tanpa menghapusnya disebut...',
                    'opsi_a' => 'Pop',
                    'opsi_b' => 'Dequeue',
                    'opsi_c' => 'Shift',
                    'opsi_d' => 'Peek',
                    'jawaban_benar' => 'd',
                ],
                [
                    'pertanyaan' => 'Jumlah maksimum anak (child) yang dapat dimiliki sebuah simpul pada Binary Tree adalah...',
                    'opsi_a' => '2',
                    'opsi_b' => '3',
                    'opsi_c' => '4',
                    'opsi_d' => 'Tidak terbatas',
                    'jawaban_benar' => 'a',
                ],
                [
                    'pertanyaan' => 'Simpul pada pohon (tree) yang tidak memiliki anak sama sekali disebut...',
                    'opsi_a' => 'Root',
                    'opsi_b' => 'Leaf',
                    'opsi_c' => 'Sibling',
                    'opsi_d' => 'Parent',
                    'jawaban_benar' => 'b',
                ],
                [
                    'pertanyaan' => 'Implementasi antrean melingkar agar slot kosong awal array dapat dipakai ulang disebut...',
                    'opsi_a' => 'Priority Queue',
                    'opsi_b' => 'Double Stack',
                    'opsi_c' => 'Circular Queue',
                    'opsi_d' => 'Deque',
                    'jawaban_benar' => 'c',
                ],
                [
                    'pertanyaan' => 'Graf yang seluruh sisinya memiliki arah panah tertentu disebut...',
                    'opsi_a' => 'Undirected Graph',
                    'opsi_b' => 'Complete Graph',
                    'opsi_c' => 'Null Graph',
                    'opsi_d' => 'Directed Graph',
                    'jawaban_benar' => 'd',
                ],
                [
                    'pertanyaan' => 'Struktur data yang paling cocok untuk fitur Undo/Redo pada editor teks adalah...',
                    'opsi_a' => 'Stack',
                    'opsi_b' => 'Queue',
                    'opsi_c' => 'Binary Heap',
                    'opsi_d' => 'Trie',
                    'jawaban_benar' => 'a',
                ],
                [
                    'pertanyaan' => 'Kondisi ketika mencoba melakukan operasi Pop pada Stack yang kosong disebut...',
                    'opsi_a' => 'Stack Overflow',
                    'opsi_b' => 'Stack Underflow',
                    'opsi_c' => 'Memory Leak',
                    'opsi_d' => 'Hash Collision',
                    'jawaban_benar' => 'b',
                ],
            ];

            $arsipRows = [];
            foreach ($arsipSoalList as $index => $item) {
                $nomor = $index + 1;
                $arsipRows[] = [
                    'test_id' => $testArsip->id,
                    'tipe' => 'pilihan_ganda',
                    'pertanyaan' => "Soal Arsip #{$nomor}: {$item['pertanyaan']}",
                    'opsi_a' => $item['opsi_a'],
                    'opsi_b' => $item['opsi_b'],
                    'opsi_c' => $item['opsi_c'],
                    'opsi_d' => $item['opsi_d'],
                    'jawaban_benar' => $item['jawaban_benar'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Question::insert($arsipRows);

            $arsipQuestions = Question::where('test_id', $testArsip->id)
                ->orderBy('id')
                ->get()
                ->all();

            $subsetArsip = array_slice($arsipQuestions, 0, 5);
            $attemptArsip = Attempt::create([
                'test_id' => $testArsip->id,
                'user_id' => $mhs1->id,
                'started_at' => $yesterday->copy()->setTime(10, 0, 0),
                'finished_at' => $yesterday->copy()->setTime(10, 25, 0),
                'nilai' => 80.0,
                'question_ids' => array_map(fn ($q) => $q->id, $subsetArsip),
            ]);

            $arsipAnswerRows = [];
            foreach ($subsetArsip as $idx => $q) {
                $isCorrect = ($idx < 4);
                $ans = $isCorrect ? $q->jawaban_benar : ($q->jawaban_benar === 'a' ? 'b' : 'a');
                $arsipAnswerRows[] = [
                    'attempt_id' => $attemptArsip->id,
                    'question_id' => $q->id,
                    'jawaban' => $ans,
                    'jawaban_essai' => null,
                    'benar' => $ans === $q->jawaban_benar,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Answer::insert($arsipAnswerRows);

            // =========================================================================
            // PART B: Tes Ketat Milik Dosen Kedua (dosen2, kelas JK26AA, anggota mhs3)
            // =========================================================================
            $kelasJK = Classroom::updateOrCreate(
                ['kode_kelas' => 'JK26AA'],
                [
                    'dosen_id' => $dosen2->id,
                    'nama_matkul' => 'Jaringan Komputer',
                    'nama_kelas' => 'A',
                    'prodi' => 'Sistem Informasi',
                    'semester' => 'Genap 2025/2026',
                    'is_open' => true,
                ]
            );
            $kelasJK->mahasiswas()->sync([$mhs3->id]);

            Test::where('judul', 'Kuis Ketat: Dasar Jaringan Komputer')->delete();

            $startOfToday = $now->copy()->setTime(0, 0, 0);
            $endOfToday = $now->copy()->setTime(23, 59, 0);
            $mulaiTime = $now->copy()->subMinutes(15)->max($startOfToday);
            $selesaiTime = $now->copy()->addMinutes(45)->min($endOfToday);
            if ($selesaiTime->lte($mulaiTime)) {
                $mulaiTime = $startOfToday;
                $selesaiTime = $endOfToday;
            }

            $testKetat = Test::create([
                'dosen_id' => $dosen2->id,
                'judul' => 'Kuis Ketat: Dasar Jaringan Komputer',
                'mata_kuliah' => 'Jaringan Komputer',
                'materi' => 'OSI Layer, TCP/IP & Subnetting',
                'tipe_ujian' => 'pilihan_ganda',
                'tanggal' => $now->toDateString(),
                'jam_mulai' => $mulaiTime->format('H:i'),
                'jam_selesai' => $selesaiTime->format('H:i'),
                'durasi' => 60,
                'sifat' => 'ketat',
                'jumlah_soal_tampil' => 5,
                'kkm' => 70,
            ]);

            TestSchedule::create([
                'test_id' => $testKetat->id,
                'classroom_id' => $kelasJK->id,
                'tanggal' => $now->toDateString(),
                'jam_mulai' => $mulaiTime->format('H:i'),
                'jam_selesai' => $selesaiTime->format('H:i'),
            ]);

            $jkSoalList = [
                [
                    'pertanyaan' => 'Jumlah lapisan (layer) pada model referensi OSI adalah...',
                    'opsi_a' => '7 layer',
                    'opsi_b' => '4 layer',
                    'opsi_c' => '5 layer',
                    'opsi_d' => '6 layer',
                    'jawaban_benar' => 'a',
                ],
                [
                    'pertanyaan' => 'Perangkat jaringan yang bekerja pada Layer 3 (Network Layer) untuk meneruskan paket antar jaringan adalah...',
                    'opsi_a' => 'Hub',
                    'opsi_b' => 'Router',
                    'opsi_c' => 'Repeater',
                    'opsi_d' => 'Switch Layer 2',
                    'jawaban_benar' => 'b',
                ],
                [
                    'pertanyaan' => 'Nomor port standar untuk protokol HTTPS adalah...',
                    'opsi_a' => '22',
                    'opsi_b' => '80',
                    'opsi_c' => '443',
                    'opsi_d' => '53',
                    'jawaban_benar' => 'c',
                ],
                [
                    'pertanyaan' => 'Protokol yang bertugas menerjemahkan nama domain menjadi alamat IP adalah...',
                    'opsi_a' => 'DHCP',
                    'opsi_b' => 'SMTP',
                    'opsi_c' => 'FTP',
                    'opsi_d' => 'DNS',
                    'jawaban_benar' => 'd',
                ],
                [
                    'pertanyaan' => 'Protokol transport yang bersifat connection-oriented dan menjamin pengiriman paket secara andal adalah...',
                    'opsi_a' => 'TCP',
                    'opsi_b' => 'UDP',
                    'opsi_c' => 'ICMP',
                    'opsi_d' => 'ARP',
                    'jawaban_benar' => 'a',
                ],
                [
                    'pertanyaan' => 'Panjang alamat IPv4 adalah...',
                    'opsi_a' => '16 bit',
                    'opsi_b' => '32 bit',
                    'opsi_c' => '64 bit',
                    'opsi_d' => '128 bit',
                    'jawaban_benar' => 'b',
                ],
                [
                    'pertanyaan' => 'Subnet mask default untuk jaringan IPv4 dengan prefix /24 adalah...',
                    'opsi_a' => '255.0.0.0',
                    'opsi_b' => '255.255.0.0',
                    'opsi_c' => '255.255.255.0',
                    'opsi_d' => '255.255.255.128',
                    'jawaban_benar' => 'c',
                ],
                [
                    'pertanyaan' => 'Protokol yang digunakan untuk memberikan konfigurasi IP address secara otomatis ke client adalah...',
                    'opsi_a' => 'SNMP',
                    'opsi_b' => 'NTP',
                    'opsi_c' => 'SSH',
                    'opsi_d' => 'DHCP',
                    'jawaban_benar' => 'd',
                ],
                [
                    'pertanyaan' => 'Alamat fisik unik sepanjang 48-bit yang tertanam pada Network Interface Card (NIC) disebut...',
                    'opsi_a' => 'MAC Address',
                    'opsi_b' => 'IP Address',
                    'opsi_c' => 'Default Gateway',
                    'opsi_d' => 'Loopback Address',
                    'jawaban_benar' => 'a',
                ],
                [
                    'pertanyaan' => 'Utilitas baris perintah yang menggunakan paket ICMP Echo Request untuk menguji keterjangkauan host adalah...',
                    'opsi_a' => 'netstat',
                    'opsi_b' => 'ping',
                    'opsi_c' => 'nslookup',
                    'opsi_d' => 'chmod',
                    'jawaban_benar' => 'b',
                ],
            ];

            $jkRows = [];
            foreach ($jkSoalList as $index => $item) {
                $nomor = $index + 1;
                $jkRows[] = [
                    'test_id' => $testKetat->id,
                    'tipe' => 'pilihan_ganda',
                    'pertanyaan' => "Soal JK #{$nomor}: {$item['pertanyaan']}",
                    'opsi_a' => $item['opsi_a'],
                    'opsi_b' => $item['opsi_b'],
                    'opsi_c' => $item['opsi_c'],
                    'opsi_d' => $item['opsi_d'],
                    'jawaban_benar' => $item['jawaban_benar'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Question::insert($jkRows);
        });
    }
}

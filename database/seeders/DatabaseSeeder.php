<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            TestPilganSeeder::class,
            TestEssaiSeeder::class,
            TestBesokSeeder::class,
            TestSelesaiDanIsolasiSeeder::class,
        ]);

        if ($this->command) {
            $this->command->newLine();
            $this->command->info('=== CHEAT SHEET AKUN QA ===');
            $this->command->table(
                ['Email', 'Password', 'Role', 'Status', 'Peran QA Singkat'],
                [
                    ['admin@unib.ac.id', 'password', 'admin', 'aktif', 'Admin utama'],
                    ['dosen@unib.ac.id', 'password', 'dosen', 'aktif', 'Dosen 1 (SDA, AKA, PWB)'],
                    ['dosen2@unib.ac.id', 'password', 'dosen', 'aktif', 'Dosen 2 (JK - uji isolasi)'],
                    ['mhs1@unib.ac.id', 'password', 'mahasiswa', 'aktif', 'Kelas A; fresh PG & Esai aktif; lulus Arsip (80)'],
                    ['mhs2@unib.ac.id', 'password', 'mahasiswa', 'aktif', 'Kelas A; remedial lulus PG (40->80); live Esai'],
                    ['mhs3@unib.ac.id', 'password', 'mahasiswa', 'aktif', 'Kelas B & JK26AA; PG gagal (50); Esai belum dinilai'],
                    ['mhs4@unib.ac.id', 'password', 'mahasiswa', 'aktif', 'Tanpa kelas; uji Gabung Kelas via kode'],
                    ['mhs5@unib.ac.id', 'password', 'mahasiswa', 'aktif', 'Kelas A; live PG (5 jwb); Esai sudah dinilai (85)'],
                    ['mhs_nonaktif@unib.ac.id', 'password', 'mahasiswa', 'nonaktif', 'Uji blokir login & OTP akun nonaktif'],
                ]
            );

            $this->command->info('=== CHEAT SHEET KODE KELAS QA ===');
            $this->command->table(
                ['Kode', 'Matkul - Kelas', 'Dosen', 'Status'],
                [
                    ['SDAA26', 'Struktur Data & Algoritma - A', 'dosen@unib.ac.id', 'Buka'],
                    ['SDAB26', 'Struktur Data & Algoritma - B', 'dosen@unib.ac.id', 'Buka'],
                    ['SDAC26', 'Struktur Data & Algoritma - C', 'dosen@unib.ac.id', 'Tutup'],
                    ['AKAA26', 'Analisis Kompleksitas Algoritma - A', 'dosen@unib.ac.id', 'Buka'],
                    ['AKAB26', 'Analisis Kompleksitas Algoritma - B', 'dosen@unib.ac.id', 'Buka'],
                    ['PWBA26', 'Pemrograman Web & Basis Data - A', 'dosen@unib.ac.id', 'Buka'],
                    ['PWBB26', 'Pemrograman Web & Basis Data - B', 'dosen@unib.ac.id', 'Buka'],
                    ['JK26AA', 'Jaringan Komputer - A', 'dosen2@unib.ac.id', 'Buka'],
                ]
            );
        }
    }
}

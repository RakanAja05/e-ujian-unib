<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1 Admin
        User::updateOrCreate(
            ['email' => 'admin@unib.ac.id'],
            [
                'name' => 'Administrator UNIB',
                'password' => 'password',
                'role' => 'admin',
                'nomor_induk' => null,
                'status' => 'aktif',
                'no_hp' => '081234567890',
            ]
        );

        // 2 Dosen
        User::updateOrCreate(
            ['email' => 'dosen@unib.ac.id'],
            [
                'name' => 'Dr. Ir. Dosen Pengampu, M.Kom.',
                'password' => 'password',
                'role' => 'dosen',
                'nomor_induk' => '198001012005012001',
                'status' => 'aktif',
                'fakultas' => 'Teknik',
                'prodi' => 'Informatika',
                'kelas' => null,
                'no_hp' => '081234567891',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '1980-01-01',
            ]
        );

        User::updateOrCreate(
            ['email' => 'dosen2@unib.ac.id'],
            [
                'name' => 'Dr. Budi Hartono, M.T. (Dosen 2)',
                'password' => 'password',
                'role' => 'dosen',
                'nomor_induk' => '198505122010011002',
                'status' => 'aktif',
                'fakultas' => 'Teknik',
                'prodi' => 'Sistem Informasi',
                'kelas' => null,
                'no_hp' => '081234567892',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '1985-05-12',
            ]
        );

        // 6 Mahasiswa (5 aktif + 1 nonaktif)
        User::updateOrCreate(
            ['email' => 'mhs1@unib.ac.id'],
            [
                'name' => 'Aditya Pratama (Mhs 1 - Fresh)',
                'password' => 'password',
                'role' => 'mahasiswa',
                'nomor_induk' => 'G1A021001',
                'status' => 'aktif',
                'fakultas' => 'Teknik',
                'prodi' => 'Informatika',
                'kelas' => 'A',
                'no_hp' => '082100000001',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '2003-05-10',
            ]
        );

        User::updateOrCreate(
            ['email' => 'mhs2@unib.ac.id'],
            [
                'name' => 'Budi Santoso (Mhs 2 - Remedial & Live)',
                'password' => 'password',
                'role' => 'mahasiswa',
                'nomor_induk' => 'G1A021002',
                'status' => 'aktif',
                'fakultas' => 'Teknik',
                'prodi' => 'Informatika',
                'kelas' => 'A',
                'no_hp' => '082100000002',
                'tempat_lahir' => 'Curup',
                'tanggal_lahir' => '2003-08-17',
            ]
        );

        User::updateOrCreate(
            ['email' => 'mhs3@unib.ac.id'],
            [
                'name' => 'Citra Lestari (Mhs 3 - Remedial PG & Esai)',
                'password' => 'password',
                'role' => 'mahasiswa',
                'nomor_induk' => 'G1A021003',
                'status' => 'aktif',
                'fakultas' => 'Teknik',
                'prodi' => 'Informatika',
                'kelas' => 'B',
                'no_hp' => '082100000003',
                'tempat_lahir' => 'Manna',
                'tanggal_lahir' => '2003-11-20',
            ]
        );

        $mhs4 = User::updateOrCreate(
            ['email' => 'mhs4@unib.ac.id'],
            [
                'name' => 'Dina Marlina (Mhs 4 - Tanpa Kelas)',
                'password' => 'password',
                'role' => 'mahasiswa',
                'nomor_induk' => 'G1A021004',
                'status' => 'aktif',
                'fakultas' => 'Teknik',
                'prodi' => 'Informatika',
                'kelas' => 'C',
                'no_hp' => '082100000004',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '2003-04-12',
            ]
        );

        User::updateOrCreate(
            ['email' => 'mhs5@unib.ac.id'],
            [
                'name' => 'Eko Prasetyo (Mhs 5 - Live PG & Esai Dinilai)',
                'password' => 'password',
                'role' => 'mahasiswa',
                'nomor_induk' => 'G1A021005',
                'status' => 'aktif',
                'fakultas' => 'Teknik',
                'prodi' => 'Informatika',
                'kelas' => 'A',
                'no_hp' => '082100000005',
                'tempat_lahir' => 'Lubuklinggau',
                'tanggal_lahir' => '2003-09-25',
            ]
        );

        $mhsNonaktif = User::updateOrCreate(
            ['email' => 'mhs_nonaktif@unib.ac.id'],
            [
                'name' => 'Farah Nabila (Mhs Nonaktif)',
                'password' => 'password',
                'role' => 'mahasiswa',
                'nomor_induk' => 'G1A021006',
                'status' => 'nonaktif',
                'fakultas' => 'Teknik',
                'prodi' => 'Informatika',
                'kelas' => 'A',
                'no_hp' => '082100000006',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '2003-01-15',
            ]
        );

        // Pastikan mhs4 dan mhs_nonaktif tidak terdaftar di kelas mana pun saat re-seed
        $mhs4->enrolledClassrooms()->sync([]);
        $mhsNonaktif->enrolledClassrooms()->sync([]);
    }
}

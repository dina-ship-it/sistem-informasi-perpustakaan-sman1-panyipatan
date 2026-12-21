<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    private const PASSWORD = 'eperpus2026'; // di-hash otomatis oleh cast 'hashed'

    public function run(): void
    {
        $accounts = [
            // ---------- Admin, Petugas, Kepala (login pakai username) ----------
            ['role' => 'admin',   'name' => 'Ahmad Fauzan, S.Kom.',          'username' => 'admin',
             'nip' => null, 'no_wa' => '081234567801', 'email' => 'admin@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'Administrator Sistem'],

            ['role' => 'petugas', 'name' => 'Siti Rahmawati, S.Pd.',         'username' => 'petugas',
             'nip' => null, 'no_wa' => '081234567802', 'email' => 'petugas@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'Petugas Sirkulasi'],

            ['role' => 'kepala',  'name' => 'Drs. H. Muhammad Yusuf, M.Pd.', 'username' => 'kepala',
             'nip' => '196805121994031004', 'no_wa' => '081234567803', 'email' => 'kepala@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'Kepala Sekolah'],

            // ---------- Guru (login pakai NIP) ----------
            ['role' => 'guru', 'name' => 'Nurhaliza, S.Pd.',        'nip' => '198501012010011001',
             'no_wa' => '081322114455', 'email' => 'nurhaliza@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'Guru Matematika'],

            ['role' => 'guru', 'name' => 'Budi Santoso, S.Pd.',     'nip' => '197903252005011003',
             'no_wa' => '081355667788', 'email' => 'budi.santoso@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'Guru Bahasa Indonesia'],

            ['role' => 'guru', 'name' => 'Rina Wulandari, S.Si.',   'nip' => '199002172015042002',
             'no_wa' => '081399001122', 'email' => 'rina.wulandari@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'Guru Biologi'],

            // ---------- Siswa (login pakai NISN) ----------
            ['role' => 'siswa', 'name' => 'Muhammad Rizky Pratama', 'nisn' => '0051234567',
             'no_wa' => '081234567890', 'email' => 'rizky.pratama@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'XI IPA 2'],

            ['role' => 'siswa', 'name' => 'Siti Aminah',            'nisn' => '0059876543',
             'no_wa' => '085788991122', 'email' => 'siti.aminah@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'XII IPS 1'],

            ['role' => 'siswa', 'name' => 'Ahmad Fadillah',         'nisn' => '0061122334',
             'no_wa' => '082144557788', 'email' => 'ahmad.fadillah@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'X MIPA 3'],

            ['role' => 'siswa', 'name' => 'Dewi Kartika Sari',      'nisn' => '0052233445',
             'no_wa' => '089511223344', 'email' => 'dewi.kartika@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'XI IPS 2'],

            ['role' => 'siswa', 'name' => 'Rahmat Hidayat',         'nisn' => '0063344556',
             'no_wa' => '081277889900', 'email' => 'rahmat.hidayat@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'X MIPA 1'],

            ['role' => 'siswa', 'name' => 'Putri Maharani',         'nisn' => '0054455667',
             'no_wa' => '085211002200', 'email' => 'putri.maharani@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'XI IPA 1'],

            ['role' => 'siswa', 'name' => 'Dimas Aditya',           'nisn' => '0065566778',
             'no_wa' => '082233445566', 'email' => 'dimas.aditya@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'X IPS 1'],

            ['role' => 'siswa', 'name' => 'Nabila Azzahra',         'nisn' => '0056677889',
             'no_wa' => '089677889911', 'email' => 'nabila.azzahra@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'XII IPA 2'],

            ['role' => 'siswa', 'name' => 'Fajar Ramadhan',         'nisn' => '0047788990',
             'no_wa' => '081288990011', 'email' => 'fajar.ramadhan@sman1panyipatan.sch.id',
             'kelas_atau_mapel' => 'XII IPS 2', 'is_active' => false],
        ];

        foreach ($accounts as $account) {
            // Kunci unik sesuai cara login masing-masing peran
            $key = match ($account['role']) {
                'siswa' => ['nisn' => $account['nisn']],
                'guru'  => ['nip' => $account['nip']],
                default => ['username' => $account['username']],
            };

            User::updateOrCreate(
                $key,
                array_merge(
                    ['password' => self::PASSWORD, 'is_active' => true],
                    $account
                )
            );
        }
    }
}
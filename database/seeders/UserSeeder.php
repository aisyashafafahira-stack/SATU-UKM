<?php

namespace Database\Seeders;

use App\Models\Lecturer;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Semua akun contoh memakai kata sandi: password
     * (hanya untuk pengembangan, jangan dipakai di server sungguhan).
     * Kata sandi otomatis di-hash oleh cast 'hashed' pada model User.
     */
    public function run(): void
    {
        $prodi = StudyProgram::where('code', 'ILKOM')->firstOrFail();

        User::create([
            'name' => 'Admin Prodi',
            'email' => 'admin@satu-ukm.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);

        $dosen = [
            ['Dr. Hendra Gunawan, M.Kom.', 'dosen1@satu-ukm.test', '0401018801', 'Lektor'],
            ['Ratna Wulandari, M.T.', 'dosen2@satu-ukm.test', '0415079002', 'Asisten Ahli'],
        ];

        foreach ($dosen as [$name, $email, $nidn, $title]) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => 'password',
                'role' => User::ROLE_DOSEN,
            ]);

            Lecturer::create([
                'user_id' => $user->id,
                'study_program_id' => $prodi->id,
                'nidn' => $nidn,
                'academic_title' => $title,
            ]);
        }

        $mahasiswa = [
            ['Rizky Pratama', 'mahasiswa1@satu-ukm.test', '2506901'],
            ['Salsabila Putri', 'mahasiswa2@satu-ukm.test', '2506902'],
            ['Dimas Anggara', 'mahasiswa3@satu-ukm.test', '2506903'],
            ['Nadia Kusuma', 'mahasiswa4@satu-ukm.test', '2506904'],
            ['Fajar Ramadhan', 'mahasiswa5@satu-ukm.test', '2506905'],
            ['Putri Maharani', 'mahasiswa6@satu-ukm.test', '2506906'],
        ];

        foreach ($mahasiswa as [$name, $email, $nim]) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => 'password',
                'role' => User::ROLE_MAHASISWA,
            ]);

            Student::create([
                'user_id' => $user->id,
                'study_program_id' => $prodi->id,
                'nim' => $nim,
                'angkatan' => 2025,
            ]);
        }
    }
}

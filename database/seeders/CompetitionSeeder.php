<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\CompetitionCategory;
use App\Models\CompetitionRegistration;
use App\Models\Student;
use App\Models\Ukm;
use App\Models\UkmCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class CompetitionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@satu-ukm.test')->firstOrFail();

        // [nama, kategori lomba, penyelenggara, tingkat, hari ke tenggat, hari ke pelaksanaan, [kategori UKM terkait]]
        // Hari ke tenggat negatif = tenggat sudah lewat (untuk menguji filter rekomendasi).
        $competitions = [
            ['Kejuaraan Futsal Antar Perguruan Tinggi', 'Pertandingan Olahraga', 'Asosiasi Olahraga Mahasiswa Jawa Barat', 'provinsi', 30, 60, ['Olahraga']],
            ['Lomba Karya Tulis Ilmiah Nasional', 'Karya Tulis Ilmiah', 'Forum Ilmiah Mahasiswa Indonesia', 'nasional', 45, 90, ['Penalaran']],
            ['Olimpiade Sains dan Teknologi Mahasiswa', 'Olimpiade dan Akademik', 'Pusat Prestasi Mahasiswa Nasional', 'nasional', 40, 80, ['Penalaran']],
            ['Festival Paduan Suara Mahasiswa', 'Seni Pertunjukan', 'Dewan Kesenian Kampus Nusantara', 'nasional', 60, 100, ['Seni']],
            ['Lomba Desain Poster Digital', 'Desain dan Kreatif', 'Komunitas Kreatif Mahasiswa', 'nasional', 35, 70, ['Seni', 'Penalaran']],
            ['Festival Teater Kampus', 'Seni Pertunjukan', 'Dewan Kesenian Kampus Nusantara', 'provinsi', -5, 30, ['Seni']],
        ];

        foreach ($competitions as [$name, $categoryName, $organizer, $level, $deadlineIn, $eventIn, $ukmCategoryNames]) {
            $competition = Competition::create([
                'competition_category_id' => CompetitionCategory::where('name', $categoryName)->firstOrFail()->id,
                'created_by' => $admin->id,
                'name' => $name,
                'organizer' => $organizer,
                'description' => 'Informasi lengkap mengenai ' . $name . '.',
                'level' => $level,
                'event_date' => now()->addDays($eventIn)->toDateString(),
                'registration_deadline' => now()->addDays($deadlineIn)->toDateString(),
                'registration_url' => 'https://example.com/lomba/' . str($name)->slug(),
                'requirements' => 'Mahasiswa aktif S1. Melampirkan surat tugas dari program studi.',
                'is_public' => true,
            ]);

            $competition->ukmCategories()->attach(
                UkmCategory::whereIn('name', $ukmCategoryNames)->pluck('id')
            );
        }

        // ---------- Contoh pendaftaran lomba ----------
        $register = function (string $nim, string $ukmCode, string $competitionName, string $status) {
            $student = Student::where('nim', $nim)->firstOrFail();

            CompetitionRegistration::create([
                'competition_id' => Competition::where('name', $competitionName)->firstOrFail()->id,
                'student_id' => $student->id,
                'ukm_id' => Ukm::where('code', $ukmCode)->firstOrFail()->id,
                'status' => $status,
                'registered_at' => now(),
            ]);
        };

        $register('2506904', 'PENALARAN', 'Lomba Karya Tulis Ilmiah Nasional', 'terverifikasi');
        $register('2506905', 'FUTSAL', 'Kejuaraan Futsal Antar Perguruan Tinggi', 'menunggu');
        $register('2506901', 'PENALARAN', 'Olimpiade Sains dan Teknologi Mahasiswa', 'menunggu');
    }
}

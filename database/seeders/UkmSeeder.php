<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\ActivityParticipant;
use App\Models\Lecturer;
use App\Models\LecturerUkmAssignment;
use App\Models\ManagementPeriod;
use App\Models\Membership;
use App\Models\Position;
use App\Models\Student;
use App\Models\Ukm;
use App\Models\UkmCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class UkmSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@satu-ukm.test')->firstOrFail();
        $periodNow = ManagementPeriod::where('name', '2026/2027')->firstOrFail();
        $periodOld = ManagementPeriod::where('name', '2025/2026')->firstOrFail();

        // ---------- UKM ----------
        $ukmData = [
            ['FUTSAL', 'UKM Futsal', 'Olahraga', 'Wadah pembinaan atlet futsal mahasiswa dan persiapan turnamen antar kampus.'],
            ['PSM', 'UKM Paduan Suara Mahasiswa', 'Seni', 'Wadah mahasiswa yang menyukai olah vokal dan penampilan paduan suara.'],
            ['PENALARAN', 'UKM Penalaran dan Karya Ilmiah', 'Penalaran', 'Wadah pengembangan penulisan ilmiah, olimpiade, dan kompetisi akademik.'],
            ['TEATER', 'UKM Teater', 'Seni', 'Wadah mahasiswa untuk berlatih akting, penyutradaraan, dan produksi pentas.'],
        ];

        foreach ($ukmData as [$code, $name, $categoryName, $description]) {
            Ukm::create([
                'ukm_category_id' => UkmCategory::where('name', $categoryName)->firstOrFail()->id,
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'contact' => '@' . strtolower($code) . '.upi',
            ]);
        }

        $ukm = fn (string $code) => Ukm::where('code', $code)->firstOrFail();
        $student = fn (string $nim) => Student::where('nim', $nim)->firstOrFail();
        $position = fn (string $name) => Position::where('name', $name)->firstOrFail();

        // ---------- Penugasan dosen pembimbing ----------
        $dosen1 = Lecturer::where('nidn', '0401018801')->firstOrFail();
        $dosen2 = Lecturer::where('nidn', '0415079002')->firstOrFail();

        $assignments = [
            [$dosen1, 'PENALARAN'],
            [$dosen1, 'FUTSAL'],
            [$dosen2, 'PSM'],
            [$dosen2, 'TEATER'],
        ];

        foreach ($assignments as [$lecturer, $code]) {
            LecturerUkmAssignment::create([
                'lecturer_id' => $lecturer->id,
                'ukm_id' => $ukm($code)->id,
                'start_date' => '2026-08-01',
                'is_active' => true,
            ]);
        }

        // ---------- Keanggotaan ----------
        // [NIM, kode UKM, jabatan, periode, status, tanggal bergabung, alasan penolakan]
        $memberships = [
            ['2506901', 'PENALARAN', 'Ketua', $periodNow, 'aktif', '2026-08-10', null],
            ['2506901', 'FUTSAL', 'Anggota', $periodNow, 'aktif', '2026-08-12', null],
            ['2506901', 'PENALARAN', 'Anggota', $periodOld, 'nonaktif', '2025-09-05', null],
            ['2506902', 'PSM', 'Ketua', $periodNow, 'aktif', '2026-08-10', null],
            ['2506902', 'TEATER', 'Anggota', $periodNow, 'aktif', '2026-08-14', null],
            ['2506903', 'FUTSAL', 'Ketua', $periodNow, 'aktif', '2026-08-10', null],
            ['2506904', 'PENALARAN', 'Anggota', $periodNow, 'aktif', '2026-08-15', null],
            ['2506904', 'PSM', 'Anggota', $periodNow, 'aktif', '2026-08-16', null],
            ['2506905', 'FUTSAL', 'Anggota', $periodNow, 'aktif', '2026-08-15', null],
            ['2506905', 'PENALARAN', 'Anggota', $periodNow, 'menunggu', null, null],
            ['2506906', 'TEATER', 'Ketua', $periodNow, 'aktif', '2026-08-10', null],
            ['2506906', 'PSM', 'Bendahara', $periodNow, 'aktif', '2026-08-11', null],
            ['2506906', 'FUTSAL', 'Anggota', $periodNow, 'ditolak', null, 'Kuota anggota periode ini belum tersedia.'],
        ];

        foreach ($memberships as [$nim, $code, $positionName, $period, $status, $joinedAt, $reason]) {
            Membership::create([
                'student_id' => $student($nim)->id,
                'ukm_id' => $ukm($code)->id,
                'position_id' => $position($positionName)->id,
                'management_period_id' => $period->id,
                'status' => $status,
                'joined_at' => $joinedAt,
                'rejection_reason' => $reason,
                'processed_by' => $status === 'menunggu' ? null : $admin->id,
                'processed_at' => $status === 'menunggu' ? null : now(),
            ]);
        }

        // ---------- Kegiatan dan peserta ----------
        $category = fn (string $name) => ActivityCategory::where('name', $name)->firstOrFail();

        // [kode UKM, kategori, judul, lokasi, mulai (hari lalu), pembuat NIM, [peserta: NIM => peran]]
        $activities = [
            ['PENALARAN', 'Pelatihan dan Workshop', 'Workshop Penulisan Karya Ilmiah', 'Ruang Seminar Gedung FPMIPA', 40, '2506901',
                ['2506901' => 'panitia', '2506904' => 'peserta', '2506905' => 'peserta']],
            ['FUTSAL', 'Latihan Rutin', 'Latihan Rutin Semester Ganjil', 'Lapangan Futsal Kampus', 20, '2506903',
                ['2506903' => 'panitia', '2506901' => 'peserta', '2506905' => 'peserta']],
            ['PSM', 'Latihan Rutin', 'Latihan Gabungan Menjelang Festival', 'Aula Serbaguna', 15, '2506902',
                ['2506902' => 'panitia', '2506904' => 'peserta', '2506906' => 'panitia']],
            ['TEATER', 'Pelatihan dan Workshop', 'Workshop Akting Dasar', 'Studio Teater', 30, '2506906',
                ['2506906' => 'panitia', '2506902' => 'peserta']],
        ];

        foreach ($activities as [$code, $categoryName, $title, $location, $daysAgo, $creatorNim, $participants]) {
            $activity = Activity::create([
                'ukm_id' => $ukm($code)->id,
                'activity_category_id' => $category($categoryName)->id,
                'management_period_id' => $periodNow->id,
                'created_by' => $student($creatorNim)->user_id,
                'title' => $title,
                'description' => 'Kegiatan rutin ' . $ukm($code)->name . '.',
                'location' => $location,
                'start_date' => now()->subDays($daysAgo)->toDateString(),
            ]);

            foreach ($participants as $nim => $role) {
                ActivityParticipant::create([
                    'activity_id' => $activity->id,
                    'student_id' => $student($nim)->id,
                    'participation_role' => $role,
                    'attendance_status' => 'hadir',
                ]);
            }
        }
    }
}

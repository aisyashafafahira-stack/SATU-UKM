<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Student;
use App\Models\Ukm;
use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationNote;
use Illuminate\Database\Seeder;

class AchievementSeeder extends Seeder
{
    /**
     * Berkas sertifikat sengaja tidak dibuat di seeder, karena berkas asli
     * baru ada setelah fitur unggah dokumen kita bangun.
     */
    public function run(): void
    {
        $userOf = fn (string $nim) => Student::where('nim', $nim)->firstOrFail()->user;
        $dosen1 = User::where('email', 'dosen1@satu-ukm.test')->firstOrFail();
        $dosen2 = User::where('email', 'dosen2@satu-ukm.test')->firstOrFail();

        $makeAchievement = function (string $nim, string $ukmCode, array $data) {
            return Achievement::create(array_merge($data, [
                'student_id' => Student::where('nim', $nim)->firstOrFail()->id,
                'ukm_id' => Ukm::where('code', $ukmCode)->firstOrFail()->id,
            ]));
        };

        // Setiap keputusan = satu baris riwayat baru di verifications (tidak menimpa yang lama).
        $verify = function (Achievement $achievement, User $verifier, string $stage, string $decision, string $from, string $to, ?string $note = null) {
            $verification = Verification::create([
                'achievement_id' => $achievement->id,
                'verifier_id' => $verifier->id,
                'stage' => $stage,
                'decision' => $decision,
                'from_status' => $from,
                'to_status' => $to,
                'verified_at' => now(),
            ]);

            if ($note) {
                VerificationNote::create([
                    'verification_id' => $verification->id,
                    'created_by' => $verifier->id,
                    'note' => $note,
                ]);
            }
        };

        // 1. Disetujui dan dipublikasikan (melewati dua tahap)
        $a1 = $makeAchievement('2506904', 'PENALARAN', [
            'title' => 'Juara 2 Lomba Karya Tulis Ilmiah Tingkat Nasional',
            'organizer' => 'Forum Ilmiah Mahasiswa Indonesia',
            'participation_type' => 'juara',
            'level' => 'nasional',
            'result' => 'Juara 2',
            'achievement_date' => now()->subMonths(2)->toDateString(),
            'status' => 'disetujui',
            'is_published' => true,
        ]);
        $verify($a1, $userOf('2506901'), 'pengurus', 'disetujui', 'menunggu_pengurus', 'menunggu_dosen');
        $verify($a1, $dosen1, 'dosen', 'disetujui', 'menunggu_dosen', 'disetujui');

        // 2. Menunggu validasi dosen
        $a2 = $makeAchievement('2506904', 'PSM', [
            'title' => 'Finalis Festival Paduan Suara Mahasiswa Tingkat Provinsi',
            'organizer' => 'Dewan Kesenian Kampus Nusantara',
            'participation_type' => 'peserta',
            'level' => 'provinsi',
            'result' => 'Finalis',
            'achievement_date' => now()->subMonth()->toDateString(),
            'status' => 'menunggu_dosen',
        ]);
        $verify($a2, $userOf('2506902'), 'pengurus', 'disetujui', 'menunggu_pengurus', 'menunggu_dosen');

        // 3. Baru diinput, menunggu pemeriksaan pengurus
        $makeAchievement('2506905', 'FUTSAL', [
            'title' => 'Juara 3 Turnamen Futsal Antar Fakultas',
            'organizer' => 'BEM Fakultas',
            'participation_type' => 'juara',
            'level' => 'kampus',
            'result' => 'Juara 3',
            'achievement_date' => now()->subWeeks(3)->toDateString(),
            'status' => 'menunggu_pengurus',
        ]);

        // 4. Perlu revisi dari dosen (lengkap dengan catatan)
        $a4 = $makeAchievement('2506902', 'TEATER', [
            'title' => 'Peserta Festival Teater Kampus',
            'organizer' => 'Dewan Kesenian Kampus Nusantara',
            'participation_type' => 'peserta',
            'level' => 'provinsi',
            'achievement_date' => now()->subWeeks(5)->toDateString(),
            'status' => 'perlu_revisi',
        ]);
        $verify($a4, $userOf('2506906'), 'pengurus', 'disetujui', 'menunggu_pengurus', 'menunggu_dosen');
        $verify($a4, $dosen2, 'dosen', 'perlu_revisi', 'menunggu_dosen', 'perlu_revisi',
            'Mohon lampirkan sertifikat yang memuat nama penyelenggara dan tanggal acara.');

        // 5. Ditolak pengurus (lengkap dengan catatan)
        $a5 = $makeAchievement('2506901', 'FUTSAL', [
            'title' => 'Juara 1 Turnamen Futsal Fakultas',
            'organizer' => 'BEM Fakultas',
            'participation_type' => 'juara',
            'level' => 'kampus',
            'result' => 'Juara 1',
            'achievement_date' => now()->subWeeks(6)->toDateString(),
            'status' => 'ditolak',
        ]);
        $verify($a5, $userOf('2506903'), 'pengurus', 'ditolak', 'menunggu_pengurus', 'ditolak',
            'Nama pemohon tidak tercantum dalam daftar tim pada bukti yang diunggah.');
    }
}

<?php

namespace Database\Seeders;

use App\Models\ActivityCategory;
use App\Models\CompetitionCategory;
use App\Models\ManagementPeriod;
use App\Models\Position;
use App\Models\StudyProgram;
use App\Models\UkmCategory;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // CONTOH data prodi. Silakan ganti dengan prodi yang sebenarnya.
        StudyProgram::create([
            'code' => 'ILKOM',
            'name' => 'Ilmu Komputer',
            'faculty' => 'FPMIPA',
        ]);

        foreach ([
            ['Olahraga', 'UKM bidang olahraga dan kebugaran.'],
            ['Seni', 'UKM bidang seni, budaya, dan kreativitas.'],
            ['Penalaran', 'UKM bidang penalaran, keilmuan, dan karya ilmiah.'],
        ] as [$name, $description]) {
            UkmCategory::create(['name' => $name, 'description' => $description]);
        }

        foreach ([
            ['Ketua', true],
            ['Wakil Ketua', true],
            ['Sekretaris', true],
            ['Bendahara', true],
            ['Anggota', false],
        ] as [$name, $isManagement]) {
            Position::create(['name' => $name, 'is_management' => $isManagement]);
        }

        ManagementPeriod::create([
            'name' => '2025/2026',
            'start_date' => '2025-08-01',
            'end_date' => '2026-07-31',
            'is_active' => false,
        ]);
        ManagementPeriod::create([
            'name' => '2026/2027',
            'start_date' => '2026-08-01',
            'end_date' => '2027-07-31',
            'is_active' => true,
        ]);

        foreach ([
            'Rapat dan Konsolidasi',
            'Pelatihan dan Workshop',
            'Latihan Rutin',
            'Pertandingan dan Pentas',
            'Bakti Sosial',
        ] as $name) {
            ActivityCategory::create(['name' => $name]);
        }

        foreach ([
            'Pertandingan Olahraga',
            'Karya Tulis Ilmiah',
            'Olimpiade dan Akademik',
            'Seni Pertunjukan',
            'Desain dan Kreatif',
        ] as $name) {
            CompetitionCategory::create(['name' => $name]);
        }
    }
}

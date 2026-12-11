<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan penting: data induk dulu, baru data yang bergantung padanya.
     */
    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
            UserSeeder::class,
            UkmSeeder::class,
            CompetitionSeeder::class,
            AchievementSeeder::class,
        ]);
    }
}

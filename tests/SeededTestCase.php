<?php

namespace Tests;

use App\Models\Ukm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Dasar semua tes SATU-UKM: database dikosongkan lalu diisi seeder yang sama dengan data contoh.
 * Semua akun contoh memakai kata sandi "password".
 */
abstract class SeededTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    protected function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    protected function ukmId(string $code): int
    {
        return Ukm::where('code', $code)->firstOrFail()->id;
    }

    protected function admin(): User
    {
        return $this->user('admin@satu-ukm.test');
    }
}

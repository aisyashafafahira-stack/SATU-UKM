<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\SeededTestCase;

class AuthTest extends SeededTestCase
{
    public function test_halaman_login_dapat_dibuka(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }

    public function test_admin_berhasil_login_dan_diarahkan_ke_dashboard_admin(): void
    {
        $this->post('/login', ['email' => 'admin@satu-ukm.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $this->post('/login', ['email' => 'admin@satu-ukm.test', 'password' => 'salah-banget'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        User::where('email', 'mahasiswa1@satu-ukm.test')->update(['is_active' => false]);

        $this->post('/login', ['email' => 'mahasiswa1@satu-ukm.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_logout(): void
    {
        $this->actingAs($this->admin())->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_setiap_role_diarahkan_ke_dashboard_masing_masing(): void
    {
        $expected = [
            'admin@satu-ukm.test' => 'admin.dashboard',
            'dosen1@satu-ukm.test' => 'dosen.dashboard',
            'mahasiswa4@satu-ukm.test' => 'anggota.dashboard',
        ];

        foreach ($expected as $email => $routeName) {
            $this->actingAs($this->user($email))->get('/dashboard')->assertRedirect(route($routeName));
        }
    }

    public function test_keempat_dashboard_dapat_dibuka(): void
    {
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->assertSee('Mahasiswa');
        $this->actingAs($this->user('dosen1@satu-ukm.test'))->get(route('dosen.dashboard'))->assertOk()->assertSee('UKM Binaan');
        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))->get(route('anggota.dashboard'))->assertOk()->assertSee('Rekomendasi Lomba');
        $this->actingAs($this->user('mahasiswa1@satu-ukm.test'))->get(route('pengurus.dashboard'))->assertOk()->assertSee('Susunan Pengurus');
    }

    public function test_pengurus_dua_ukm_bisa_berpindah_ukm(): void
    {
        $this->actingAs($this->user('mahasiswa6@satu-ukm.test'))
            ->get(route('pengurus.dashboard', ['ukm' => $this->ukmId('PSM')]))
            ->assertOk()
            ->assertSee('UKM Paduan Suara Mahasiswa');
    }
}

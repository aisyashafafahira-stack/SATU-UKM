<?php

namespace Tests\Feature;

use Tests\SeededTestCase;

class AccessControlTest extends SeededTestCase
{
    public function test_mahasiswa_tidak_boleh_membuka_halaman_admin(): void
    {
        $mahasiswa = $this->user('mahasiswa4@satu-ukm.test');

        $this->actingAs($mahasiswa)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('users.index'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('study-programs.create'))->assertForbidden();
    }

    public function test_dosen_tidak_boleh_mengubah_data_master(): void
    {
        $dosen = $this->user('dosen1@satu-ukm.test');

        $this->actingAs($dosen)->get(route('users.index'))->assertForbidden();
        $this->actingAs($dosen)
            ->post(route('study-programs.store'), ['code' => 'XX', 'name' => 'Coba'])
            ->assertForbidden();
    }

    public function test_panel_pengurus_hanya_untuk_pengurus(): void
    {
        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))->get(route('pengurus.dashboard'))->assertForbidden();
        $this->actingAs($this->user('mahasiswa1@satu-ukm.test'))->get(route('pengurus.dashboard'))->assertOk();
    }

    public function test_laporan_hanya_untuk_admin_dan_dosen(): void
    {
        $mahasiswa = $this->user('mahasiswa4@satu-ukm.test');

        $this->actingAs($mahasiswa)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('reports.mine'))->assertOk();
        $this->actingAs($this->user('dosen1@satu-ukm.test'))->get(route('reports.index'))->assertOk();
    }

    public function test_dosen_hanya_melihat_ukm_binaannya(): void
    {
        $this->actingAs($this->user('dosen1@satu-ukm.test'))
            ->get(route('ukms.index'))
            ->assertOk()
            ->assertSee('UKM Futsal')
            ->assertDontSee('UKM Paduan Suara Mahasiswa');
    }

    public function test_pengurus_tidak_boleh_mengubah_ukm_lain(): void
    {
        $ketuaPenalaran = $this->user('mahasiswa1@satu-ukm.test');

        $this->actingAs($ketuaPenalaran)->get(route('ukms.edit', $this->ukmId('PENALARAN')))->assertOk();
        $this->actingAs($ketuaPenalaran)->get(route('ukms.edit', $this->ukmId('FUTSAL')))->assertForbidden();
    }

    public function test_pengurus_hanya_melihat_keanggotaan_ukm_sendiri(): void
    {
        $this->actingAs($this->user('mahasiswa1@satu-ukm.test'))
            ->get(route('memberships.index'))
            ->assertOk()
            ->assertSee('Nadia Kusuma')
            ->assertDontSee('Dimas Anggara');
    }

    public function test_anggota_biasa_tidak_boleh_membuka_data_keanggotaan(): void
    {
        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))->get(route('memberships.index'))->assertForbidden();
    }

    public function test_dosen_lain_tidak_boleh_memvalidasi_ukm_yang_bukan_binaannya(): void
    {
        $achievement = \App\Models\Achievement::where('title', 'Finalis Festival Paduan Suara Mahasiswa Tingkat Provinsi')->firstOrFail();

        // Prestasi ini milik UKM PSM yang dibina dosen2, bukan dosen1
        $this->actingAs($this->user('dosen1@satu-ukm.test'))
            ->post(route('verifications.store', $achievement), ['decision' => 'disetujui'])
            ->assertForbidden();

        $this->actingAs($this->user('dosen1@satu-ukm.test'))
            ->get(route('achievements.show', $achievement))
            ->assertForbidden();
    }
}

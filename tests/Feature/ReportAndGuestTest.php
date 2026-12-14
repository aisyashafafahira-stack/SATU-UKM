<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\Student;
use Tests\SeededTestCase;

class ReportAndGuestTest extends SeededTestCase
{
    public function test_halaman_publik_hanya_menampilkan_prestasi_yang_disetujui_dan_dipublikasikan(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('UKM Futsal')
            ->assertSee('Juara 2 Lomba Karya Tulis Ilmiah Tingkat Nasional')
            ->assertDontSee('Finalis Festival Paduan Suara Mahasiswa Tingkat Provinsi')
            ->assertDontSee('Festival Teater Kampus')          // tenggat pendaftaran sudah lewat
            ->assertDontSee('mahasiswa4@satu-ukm.test')        // data pribadi tidak tampil
            ->assertDontSee('2506904');
    }

    public function test_prestasi_yang_dibatalkan_publikasinya_hilang_dari_halaman_publik(): void
    {
        Achievement::where('title', 'Juara 2 Lomba Karya Tulis Ilmiah Tingkat Nasional')->update(['is_published' => false]);

        $this->get('/')->assertOk()->assertDontSee('Juara 2 Lomba Karya Tulis Ilmiah Tingkat Nasional');
    }

    public function test_admin_mengunduh_csv_rekap_dengan_filter_bawaan_hanya_prestasi_disetujui(): void
    {
        $response = $this->actingAs($this->admin())->get(route('reports.export'));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('NIM', $csv);
        $this->assertStringContainsString('Juara 2 Lomba Karya Tulis Ilmiah Tingkat Nasional', $csv);
        $this->assertStringNotContainsString('Finalis Festival Paduan Suara', $csv);
    }

    public function test_filter_status_semua_menampilkan_prestasi_yang_belum_disetujui(): void
    {
        $csv = $this->actingAs($this->admin())
            ->get(route('reports.export', ['status' => 'menunggu_dosen']))
            ->streamedContent();

        $this->assertStringContainsString('Finalis Festival Paduan Suara', $csv);
        $this->assertStringNotContainsString('Juara 2 Lomba Karya Tulis Ilmiah', $csv);
    }

    public function test_daftar_rekap_dapat_dicari_berdasarkan_nama(): void
    {
        $this->actingAs($this->admin())
            ->get(route('reports.index', ['q' => 'Nadia']))
            ->assertOk()
            ->assertSee('Nadia Kusuma')
            ->assertDontSee('Rizky Pratama');
    }

    public function test_dosen_hanya_mendapat_data_ukm_binaannya(): void
    {
        $dosen1 = $this->user('dosen1@satu-ukm.test'); // membina Penalaran dan Futsal

        $csv = $this->actingAs($dosen1)->get(route('reports.export'))->streamedContent();

        $this->assertStringContainsString('UKM Penalaran dan Karya Ilmiah', $csv);
        $this->assertStringNotContainsString('UKM Paduan Suara Mahasiswa', $csv);

        // Meminta UKM di luar binaan menghasilkan data kosong
        $kosong = $this->actingAs($dosen1)
            ->get(route('reports.export', ['ukm_id' => $this->ukmId('PSM')]))
            ->streamedContent();

        $this->assertStringNotContainsString('Nadia Kusuma', $kosong);
    }

    public function test_detail_rekap_per_mahasiswa_dan_pembatasannya(): void
    {
        $nadia = Student::where('nim', '2506904')->firstOrFail();
        $rizky = Student::where('nim', '2506901')->firstOrFail();

        $this->actingAs($this->admin())->get(route('reports.show', $nadia))->assertOk()->assertSee('Juara 2 Lomba Karya Tulis Ilmiah');

        // Dosen1 membina Penalaran, tempat Nadia aktif
        $this->actingAs($this->user('dosen1@satu-ukm.test'))->get(route('reports.show', $nadia))->assertOk();

        // Dosen2 tidak membina UKM milik Rizky (Penalaran dan Futsal)
        $this->actingAs($this->user('dosen2@satu-ukm.test'))->get(route('reports.show', $rizky))->assertForbidden();

        // Mahasiswa hanya boleh melihat rekap dirinya sendiri
        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))->get(route('reports.show', $nadia))->assertOk();
        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))->get(route('reports.show', $rizky))->assertForbidden();
    }

    public function test_halaman_error_berbahasa_indonesia(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');

        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }
}

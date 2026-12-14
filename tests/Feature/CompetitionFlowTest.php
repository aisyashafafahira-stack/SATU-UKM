<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionRegistration;
use Tests\SeededTestCase;

class CompetitionFlowTest extends SeededTestCase
{
    public function test_rekomendasi_sesuai_kategori_ukm_yang_diikuti(): void
    {
        // Nadia anggota Penalaran dan Paduan Suara (Seni)
        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))
            ->get(route('recommendations.index'))
            ->assertOk()
            ->assertSee('Lomba Karya Tulis Ilmiah Nasional')
            ->assertSee('Festival Paduan Suara Mahasiswa')
            ->assertDontSee('Kejuaraan Futsal Antar Perguruan Tinggi')   // kategori Olahraga, bukan miliknya
            ->assertDontSee('Festival Teater Kampus');                    // tenggat sudah lewat
    }

    public function test_rekomendasi_ketua_futsal_hanya_lomba_olahraga(): void
    {
        $this->actingAs($this->user('mahasiswa3@satu-ukm.test'))
            ->get(route('recommendations.index'))
            ->assertOk()
            ->assertSee('Kejuaraan Futsal Antar Perguruan Tinggi')
            ->assertDontSee('Lomba Karya Tulis Ilmiah Nasional');
    }

    public function test_scope_rekomendasi_pada_model(): void
    {
        $kategoriOlahraga = \App\Models\UkmCategory::where('name', 'Olahraga')->firstOrFail();

        $names = Competition::open()->forUkmCategories([$kategoriOlahraga->id])->pluck('name')->all();

        $this->assertSame(['Kejuaraan Futsal Antar Perguruan Tinggi'], $names);
    }

    public function test_anggota_mendaftar_lomba(): void
    {
        $nadia = $this->user('mahasiswa4@satu-ukm.test');
        $olimpiade = Competition::where('name', 'Olimpiade Sains dan Teknologi Mahasiswa')->firstOrFail();
        $payload = ['competition_id' => $olimpiade->id, 'ukm_id' => $this->ukmId('PENALARAN')];

        $this->actingAs($nadia)->post(route('registrations.store'), $payload)->assertRedirect(route('registrations.index'));

        $this->assertDatabaseHas('competition_registrations', [
            'competition_id' => $olimpiade->id, 'student_id' => $nadia->student->id, 'status' => 'menunggu',
        ]);

        // Tidak boleh daftar dua kali
        $this->actingAs($nadia)->post(route('registrations.store'), $payload)->assertSessionHasErrors('competition_id');
    }

    public function test_tidak_bisa_mendaftar_lomba_yang_sudah_ditutup(): void
    {
        $ditutup = Competition::where('name', 'Festival Teater Kampus')->firstOrFail();

        $this->actingAs($this->user('mahasiswa2@satu-ukm.test'))
            ->post(route('registrations.store'), ['competition_id' => $ditutup->id, 'ukm_id' => $this->ukmId('TEATER')])
            ->assertSessionHasErrors('competition_id');
    }

    public function test_tidak_bisa_mendaftar_atas_nama_ukm_yang_bukan_miliknya(): void
    {
        $olimpiade = Competition::where('name', 'Olimpiade Sains dan Teknologi Mahasiswa')->firstOrFail();

        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))
            ->post(route('registrations.store'), ['competition_id' => $olimpiade->id, 'ukm_id' => $this->ukmId('FUTSAL')])
            ->assertSessionHasErrors('ukm_id');
    }

    public function test_pengurus_memeriksa_partisipasi_anggota(): void
    {
        $nadia = $this->user('mahasiswa4@satu-ukm.test');
        $olimpiade = Competition::where('name', 'Olimpiade Sains dan Teknologi Mahasiswa')->firstOrFail();

        $this->actingAs($nadia)->post(route('registrations.store'), ['competition_id' => $olimpiade->id, 'ukm_id' => $this->ukmId('PENALARAN')]);
        $registration = CompetitionRegistration::where('student_id', $nadia->student->id)->where('competition_id', $olimpiade->id)->firstOrFail();

        $ketua = $this->user('mahasiswa1@satu-ukm.test'); // Ketua Penalaran

        // Menolak wajib punya catatan
        $this->actingAs($ketua)->put(route('registrations.update', $registration->id), ['status' => 'ditolak'])->assertSessionHasErrors('note');

        $this->actingAs($ketua)->put(route('registrations.update', $registration->id), ['status' => 'terverifikasi'])->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame('terverifikasi', $registration->status);
        $this->assertSame($ketua->id, $registration->checked_by);

        // Pengurus UKM lain tidak bisa mengakses pendaftaran ini
        $this->actingAs($this->user('mahasiswa3@satu-ukm.test'))
            ->put(route('registrations.update', $registration->id), ['status' => 'ditolak', 'note' => 'x'])
            ->assertNotFound();
    }

    public function test_pengurus_tidak_bisa_memverifikasi_pendaftarannya_sendiri(): void
    {
        $rizky = $this->user('mahasiswa1@satu-ukm.test');
        $registration = CompetitionRegistration::where('student_id', $rizky->student->id)->firstOrFail();

        $this->actingAs($rizky)->put(route('registrations.update', $registration->id), [
            'status' => 'terverifikasi', 'ukm_id' => $this->ukmId('PENALARAN'),
        ]);

        $this->assertSame('menunggu', $registration->fresh()->status);
    }
}

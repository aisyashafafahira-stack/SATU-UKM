<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\Verification;
use App\Models\VerificationNote;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\SeededTestCase;

class AchievementFlowTest extends SeededTestCase
{
    private function achievement(string $title): Achievement
    {
        return Achievement::where('title', $title)->firstOrFail();
    }

    private function newAchievementPayload(array $override = []): array
    {
        return array_merge([
            'ukm_id' => $this->ukmId('FUTSAL'),
            'title' => 'Juara 1 Lomba Baru',
            'organizer' => 'Penyelenggara Uji',
            'participation_type' => 'juara',
            'level' => 'kota',
            'result' => 'Juara 1',
            'achievement_date' => now()->subDay()->toDateString(),
            'document_type' => 'sertifikat',
            'document' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        ], $override);
    }

    public function test_mahasiswa_menginput_prestasi_dengan_bukti(): void
    {
        Storage::fake('local');
        $fajar = $this->user('mahasiswa5@satu-ukm.test');

        $this->actingAs($fajar)->post(route('achievements.store'), $this->newAchievementPayload());

        $achievement = $this->achievement('Juara 1 Lomba Baru');

        $this->assertSame('menunggu_pengurus', $achievement->status);
        $this->assertCount(1, $achievement->documents);
        Storage::disk('local')->assertExists($achievement->documents->first()->file_path);
        $this->assertSame(1, $achievement->verifications()->where('stage', 'mahasiswa')->where('decision', 'diajukan')->count());

        // Pemilik boleh membuka berkas, mahasiswa lain tidak
        $document = $achievement->documents->first();
        $this->actingAs($fajar)->get(route('documents.show', $document))->assertOk();
        $this->actingAs($this->user('mahasiswa6@satu-ukm.test'))->get(route('documents.show', $document))->assertForbidden();
    }

    public function test_berkas_yang_tidak_valid_ditolak(): void
    {
        Storage::fake('local');
        $fajar = $this->user('mahasiswa5@satu-ukm.test');

        $this->actingAs($fajar)
            ->post(route('achievements.store'), $this->newAchievementPayload(['document' => UploadedFile::fake()->create('virus.exe', 10)]))
            ->assertSessionHasErrors('document');

        $this->actingAs($fajar)
            ->post(route('achievements.store'), $this->newAchievementPayload(['document' => UploadedFile::fake()->create('besar.pdf', 3000, 'application/pdf')]))
            ->assertSessionHasErrors('document');

        $this->assertDatabaseMissing('achievements', ['title' => 'Juara 1 Lomba Baru']);
    }

    public function test_prestasi_hanya_boleh_untuk_ukm_yang_diikuti(): void
    {
        Storage::fake('local');

        // Fajar bukan anggota aktif PSM
        $this->actingAs($this->user('mahasiswa5@satu-ukm.test'))
            ->post(route('achievements.store'), $this->newAchievementPayload(['ukm_id' => $this->ukmId('PSM')]))
            ->assertSessionHasErrors('ukm_id');
    }

    public function test_prestasi_melewati_dua_tahap_validasi(): void
    {
        $achievement = $this->achievement('Juara 3 Turnamen Futsal Antar Fakultas'); // milik Fajar, UKM Futsal
        $url = route('verifications.store', $achievement);

        // Pemilik, pengurus UKM lain, dan dosen (belum gilirannya) tidak boleh memeriksa
        $this->actingAs($this->user('mahasiswa5@satu-ukm.test'))->post($url, ['decision' => 'disetujui'])->assertForbidden();
        $this->actingAs($this->user('mahasiswa2@satu-ukm.test'))->post($url, ['decision' => 'disetujui'])->assertForbidden();
        $this->actingAs($this->user('dosen1@satu-ukm.test'))->post($url, ['decision' => 'disetujui'])->assertForbidden();

        // Tahap 1: Ketua Futsal
        $this->actingAs($this->user('mahasiswa3@satu-ukm.test'))
            ->post($url, ['decision' => 'disetujui'])
            ->assertRedirect(route('achievements.show', $achievement));
        $this->assertSame('menunggu_dosen', $achievement->fresh()->status);

        // Dosen yang bukan pembimbing Futsal tidak boleh
        $this->actingAs($this->user('dosen2@satu-ukm.test'))->post($url, ['decision' => 'disetujui'])->assertForbidden();

        // Tahap 2: dosen pembimbing Futsal, sekaligus mengizinkan publikasi
        $this->actingAs($this->user('dosen1@satu-ukm.test'))->post($url, ['decision' => 'disetujui', 'publish' => '1']);

        $fresh = $achievement->fresh();
        $this->assertSame('disetujui', $fresh->status);
        $this->assertTrue($fresh->is_published);
        $this->assertSame(2, $fresh->verifications()->whereIn('stage', ['pengurus', 'dosen'])->count());
    }

    public function test_revisi_dan_penolakan_wajib_ada_catatan(): void
    {
        $achievement = $this->achievement('Finalis Festival Paduan Suara Mahasiswa Tingkat Provinsi'); // menunggu dosen2

        $this->actingAs($this->user('dosen2@satu-ukm.test'))
            ->post(route('verifications.store', $achievement), ['decision' => 'perlu_revisi'])
            ->assertSessionHasErrors('note');

        $this->assertSame('menunggu_dosen', $achievement->fresh()->status);

        $this->actingAs($this->user('dosen2@satu-ukm.test'))
            ->post(route('verifications.store', $achievement), ['decision' => 'perlu_revisi', 'note' => 'Lengkapi sertifikat.']);

        $this->assertSame('perlu_revisi', $achievement->fresh()->status);
        $this->assertDatabaseHas('verification_notes', ['note' => 'Lengkapi sertifikat.']);
    }

    public function test_mahasiswa_memperbaiki_prestasi_yang_diminta_revisi(): void
    {
        $achievement = $this->achievement('Peserta Festival Teater Kampus'); // perlu revisi, milik Salsabila
        $salsabila = $this->user('mahasiswa2@satu-ukm.test');

        $this->actingAs($salsabila)->put(route('achievements.update', $achievement), [
            'ukm_id' => $this->ukmId('TEATER'),
            'title' => 'Peserta Festival Teater Kampus',
            'organizer' => 'Dewan Kesenian Kampus Nusantara',
            'participation_type' => 'peserta',
            'level' => 'provinsi',
            'achievement_date' => now()->subWeeks(5)->toDateString(),
            'revision_note' => 'Sertifikat sudah dilengkapi.',
        ])->assertRedirect(route('achievements.show', $achievement));

        $this->assertSame('menunggu_pengurus', $achievement->fresh()->status);
        $this->assertDatabaseHas('verifications', ['achievement_id' => $achievement->id, 'decision' => 'diajukan_ulang']);
        $this->assertDatabaseHas('verification_notes', ['note' => 'Sertifikat sudah dilengkapi.']);
    }

    public function test_prestasi_yang_sudah_disetujui_tidak_bisa_diubah_atau_dihapus(): void
    {
        $achievement = $this->achievement('Juara 2 Lomba Karya Tulis Ilmiah Tingkat Nasional');
        $nadia = $this->user('mahasiswa4@satu-ukm.test');

        $this->actingAs($nadia)->get(route('achievements.edit', $achievement))->assertForbidden();
        $this->actingAs($nadia)->delete(route('achievements.destroy', $achievement))->assertSessionHas('error');

        $this->assertDatabaseHas('achievements', ['id' => $achievement->id]);
    }

    public function test_prestasi_yang_belum_diperiksa_dapat_ditarik_pemiliknya(): void
    {
        $achievement = $this->achievement('Juara 3 Turnamen Futsal Antar Fakultas');

        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))->delete(route('achievements.destroy', $achievement))->assertForbidden();

        $this->actingAs($this->user('mahasiswa5@satu-ukm.test'))
            ->delete(route('achievements.destroy', $achievement))
            ->assertRedirect(route('achievements.index'));

        $this->assertDatabaseMissing('achievements', ['id' => $achievement->id]);
    }

    public function test_catatan_verifikasi_hanya_bisa_diubah_penulisnya_dan_catatan_terakhir_ditolak_tidak_bisa_dihapus(): void
    {
        $achievement = $this->achievement('Juara 3 Turnamen Futsal Antar Fakultas');
        $ketua = $this->user('mahasiswa3@satu-ukm.test');

        $this->actingAs($ketua)->post(route('verifications.store', $achievement), ['decision' => 'ditolak', 'note' => 'Bukti tidak sesuai.']);

        $note = VerificationNote::where('note', 'Bukti tidak sesuai.')->firstOrFail();

        // Orang lain tidak boleh mengubah
        $this->actingAs($this->user('dosen1@satu-ukm.test'))->put(route('notes.update', $note), ['note' => 'Diubah paksa'])->assertForbidden();

        // Penulis boleh mengubah
        $this->actingAs($ketua)->put(route('notes.update', $note), ['note' => 'Bukti belum sesuai.'])->assertSessionHas('success');
        $this->assertDatabaseHas('verification_notes', ['id' => $note->id, 'note' => 'Bukti belum sesuai.']);

        // Catatan terakhir pada keputusan "ditolak" tidak boleh dihapus
        $this->actingAs($ketua)->delete(route('notes.destroy', $note))->assertSessionHas('error');
        $this->assertDatabaseHas('verification_notes', ['id' => $note->id]);

        // Riwayat verifikasi tidak ikut hilang
        $this->assertGreaterThanOrEqual(1, Verification::where('achievement_id', $achievement->id)->where('decision', 'ditolak')->count());
    }

    public function test_publikasi_prestasi_dikendalikan_admin_atau_dosen(): void
    {
        $achievement = $this->achievement('Juara 2 Lomba Karya Tulis Ilmiah Tingkat Nasional'); // disetujui dan dipublikasikan

        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))->patch(route('achievements.publish', $achievement))->assertForbidden();

        $this->actingAs($this->admin())->patch(route('achievements.publish', $achievement));
        $this->assertFalse($achievement->fresh()->is_published);
    }

    public function test_daftar_prestasi_dibatasi_sesuai_peran(): void
    {
        // Fajar hanya melihat prestasinya sendiri
        $this->actingAs($this->user('mahasiswa5@satu-ukm.test'))
            ->get(route('achievements.index'))
            ->assertOk()
            ->assertSee('Juara 3 Turnamen Futsal Antar Fakultas')
            ->assertDontSee('Peserta Festival Teater Kampus');

        // Admin melihat semuanya
        $this->actingAs($this->admin())
            ->get(route('achievements.index'))
            ->assertOk()
            ->assertSee('Peserta Festival Teater Kampus');
    }
}

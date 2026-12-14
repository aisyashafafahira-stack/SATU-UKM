<?php

namespace Tests\Feature;

use App\Models\ActivityCategory;
use App\Models\CompetitionCategory;
use App\Models\Competition;
use App\Models\ManagementPeriod;
use App\Models\Membership;
use App\Models\Position;
use App\Models\StudyProgram;
use App\Models\Ukm;
use App\Models\UkmCategory;
use App\Models\User;
use Tests\SeededTestCase;

class CrudTest extends SeededTestCase
{
    public function test_admin_dapat_membuka_halaman_daftar_semua_modul(): void
    {
        $this->actingAs($this->admin());

        foreach ([
            'users', 'study-programs', 'students', 'lecturers', 'ukm-categories', 'ukms', 'assignments',
            'periods', 'positions', 'activity-categories', 'competition-categories', 'memberships',
            'activities', 'participants', 'competitions', 'registrations',
        ] as $module) {
            $this->get(route($module . '.index'))->assertOk();
        }

        $this->get(route('achievements.index'))->assertOk();
        $this->get(route('reports.index'))->assertOk();
    }

    public function test_admin_dapat_membuka_form_tambah_semua_modul(): void
    {
        $this->actingAs($this->admin());

        foreach ([
            'users', 'study-programs', 'students', 'lecturers', 'ukm-categories', 'ukms', 'assignments',
            'periods', 'positions', 'activity-categories', 'competition-categories', 'memberships',
            'activities', 'participants', 'competitions', 'registrations',
        ] as $module) {
            $this->get(route($module . '.create'))->assertOk();
        }
    }

    public function test_crud_program_studi(): void
    {
        $this->actingAs($this->admin());

        // Create
        $this->post(route('study-programs.store'), ['code' => 'SI', 'name' => 'Sistem Informasi', 'faculty' => 'FPMIPA'])
            ->assertRedirect(route('study-programs.index'));
        $this->assertDatabaseHas('study_programs', ['code' => 'SI', 'name' => 'Sistem Informasi']);

        // Read
        $this->get(route('study-programs.index'))->assertSee('Sistem Informasi');

        // Update
        $program = StudyProgram::where('code', 'SI')->firstOrFail();
        $this->put(route('study-programs.update', $program->id), ['code' => 'SI', 'name' => 'Sistem Informasi Terapan', 'faculty' => 'FPMIPA'])
            ->assertRedirect(route('study-programs.index'));
        $this->assertDatabaseHas('study_programs', ['code' => 'SI', 'name' => 'Sistem Informasi Terapan']);

        // Delete
        $this->delete(route('study-programs.destroy', $program->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('study_programs', ['code' => 'SI']);
    }

    public function test_validasi_kode_program_studi_tidak_boleh_kembar(): void
    {
        $this->actingAs($this->admin())
            ->post(route('study-programs.store'), ['code' => 'ILKOM', 'name' => 'Duplikat'])
            ->assertSessionHasErrors('code');
    }

    public function test_program_studi_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $program = StudyProgram::where('code', 'ILKOM')->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('study-programs.destroy', $program->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('study_programs', ['code' => 'ILKOM']);
    }

    public function test_ukm_yang_sudah_punya_anggota_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->admin())
            ->delete(route('ukms.destroy', $this->ukmId('FUTSAL')))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('ukms', ['code' => 'FUTSAL']);
    }

    public function test_crud_kategori_ukm_dan_ukm_baru(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('ukm-categories.store'), ['name' => 'Sosial', 'description' => 'Kegiatan sosial'])
            ->assertRedirect(route('ukm-categories.index'));

        $category = UkmCategory::where('name', 'Sosial')->firstOrFail();

        $this->post(route('ukms.store'), [
            'ukm_category_id' => $category->id, 'code' => 'BAKSOS', 'name' => 'UKM Bakti Sosial',
            'description' => 'Contoh', 'contact' => '@baksos', 'is_active' => 1,
        ])->assertRedirect(route('ukms.index'));

        $this->assertDatabaseHas('ukms', ['code' => 'BAKSOS', 'is_active' => true]);

        $ukm = Ukm::where('code', 'BAKSOS')->firstOrFail();
        $this->delete(route('ukms.destroy', $ukm->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('ukms', ['code' => 'BAKSOS']);
    }

    public function test_crud_akun_pengguna_dan_perlindungan_akun_sendiri(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('users.store'), [
            'name' => 'Akun Uji', 'email' => 'uji@satu-ukm.test', 'password' => 'rahasia123', 'role' => 'mahasiswa', 'is_active' => 1,
        ])->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['email' => 'uji@satu-ukm.test', 'role' => 'mahasiswa']);

        // Email tidak boleh kembar
        $this->post(route('users.store'), [
            'name' => 'Kembar', 'email' => 'uji@satu-ukm.test', 'password' => 'rahasia123', 'role' => 'dosen',
        ])->assertSessionHasErrors('email');

        // Admin tidak boleh menghapus akun yang sedang dipakai
        $this->delete(route('users.destroy', $this->admin()->id))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['email' => 'admin@satu-ukm.test']);
    }

    public function test_periode_aktif_hanya_satu(): void
    {
        $this->actingAs($this->admin())->post(route('periods.store'), [
            'name' => '2027/2028', 'start_date' => '2027-08-01', 'end_date' => '2028-07-31', 'is_active' => 1,
        ])->assertRedirect(route('periods.index'));

        $this->assertSame(1, ManagementPeriod::where('is_active', true)->count());
        $this->assertTrue(ManagementPeriod::where('name', '2027/2028')->firstOrFail()->is_active);
    }

    public function test_jabatan_pengurus_disimpan_dengan_benar(): void
    {
        $this->actingAs($this->admin())->post(route('positions.store'), [
            'name' => 'Koordinator Humas', 'is_management' => 1,
        ])->assertRedirect(route('positions.index'));

        $this->assertTrue(Position::where('name', 'Koordinator Humas')->firstOrFail()->is_management);
    }

    public function test_keanggotaan_yang_pernah_aktif_tidak_dihapus(): void
    {
        $membership = Membership::where('status', 'aktif')->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('memberships.destroy', $membership->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('memberships', ['id' => $membership->id]);
    }

    public function test_admin_menambah_lomba_dengan_kategori_ukm_terkait(): void
    {
        $olahraga = UkmCategory::where('name', 'Olahraga')->firstOrFail();

        $this->actingAs($this->admin())->post(route('competitions.store'), [
            'name' => 'Lomba Uji Coba',
            'organizer' => 'Penyelenggara Uji',
            'competition_category_id' => CompetitionCategory::first()->id,
            'level' => 'nasional',
            'event_date' => now()->addDays(40)->toDateString(),
            'registration_deadline' => now()->addDays(20)->toDateString(),
            'ukm_category_ids' => [$olahraga->id],
            'is_public' => 1,
        ])->assertRedirect(route('competitions.index'));

        $competition = Competition::where('name', 'Lomba Uji Coba')->firstOrFail();
        $this->assertSame([$olahraga->id], $competition->ukmCategories->pluck('id')->all());
    }

    public function test_lomba_wajib_punya_kategori_ukm_dan_tenggat_tidak_melewati_pelaksanaan(): void
    {
        $this->actingAs($this->admin())->post(route('competitions.store'), [
            'name' => 'Lomba Salah', 'organizer' => 'X', 'competition_category_id' => CompetitionCategory::first()->id,
            'level' => 'kampus', 'event_date' => now()->addDays(5)->toDateString(),
            'registration_deadline' => now()->addDays(10)->toDateString(),
        ])->assertSessionHasErrors(['ukm_category_ids', 'registration_deadline']);
    }

    public function test_pengurus_tidak_boleh_mengubah_lomba_milik_orang_lain(): void
    {
        $competition = Competition::firstOrFail(); // dibuat oleh admin

        $this->actingAs($this->user('mahasiswa1@satu-ukm.test'))
            ->get(route('competitions.edit', $competition->id))
            ->assertForbidden();
    }

    public function test_pengurus_hanya_boleh_membuat_kegiatan_untuk_ukm_sendiri(): void
    {
        $payload = [
            'activity_category_id' => ActivityCategory::first()->id,
            'management_period_id' => ManagementPeriod::where('is_active', true)->firstOrFail()->id,
            'title' => 'Kegiatan Uji',
            'start_date' => now()->toDateString(),
        ];

        $ketuaPenalaran = $this->user('mahasiswa1@satu-ukm.test');

        $this->actingAs($ketuaPenalaran)
            ->post(route('activities.store'), $payload + ['ukm_id' => $this->ukmId('FUTSAL')])
            ->assertSessionHasErrors('ukm_id');

        $this->actingAs($ketuaPenalaran)
            ->post(route('activities.store'), $payload + ['ukm_id' => $this->ukmId('PENALARAN')])
            ->assertRedirect(route('activities.index'));

        $this->assertDatabaseHas('activities', ['title' => 'Kegiatan Uji', 'created_by' => $ketuaPenalaran->id]);
    }

    public function test_profil_sendiri_dapat_diubah(): void
    {
        $user = $this->user('mahasiswa4@satu-ukm.test');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nadia Kusuma', 'email' => $user->email, 'phone' => '08123456789', 'address' => 'Bandung',
        ])->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('students', ['user_id' => $user->id, 'phone' => '08123456789']);
    }
}

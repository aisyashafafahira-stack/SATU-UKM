<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\ActivityParticipant;
use App\Models\ManagementPeriod;
use App\Models\Membership;
use Tests\SeededTestCase;

class MembershipFlowTest extends SeededTestCase
{
    public function test_pengajuan_keanggotaan_diterima_pengurus(): void
    {
        $nadia = $this->user('mahasiswa4@satu-ukm.test');
        $futsal = $this->ukmId('FUTSAL');

        $this->actingAs($nadia)
            ->post(route('applications.store'), ['ukm_id' => $futsal])
            ->assertRedirect(route('applications.index'));

        $this->assertDatabaseHas('memberships', ['student_id' => $nadia->student->id, 'ukm_id' => $futsal, 'status' => 'menunggu']);

        // Pengajuan ganda ditolak
        $this->actingAs($nadia)->post(route('applications.store'), ['ukm_id' => $futsal])->assertSessionHas('error');

        $membership = Membership::where('student_id', $nadia->student->id)->where('ukm_id', $futsal)->firstOrFail();

        // Anggota biasa tidak boleh memproses
        $this->actingAs($this->user('mahasiswa5@satu-ukm.test'))
            ->patch(route('applications.process', $membership), ['decision' => 'terima'])
            ->assertForbidden();

        // Ketua Futsal menerima
        $this->actingAs($this->user('mahasiswa3@satu-ukm.test'))
            ->patch(route('applications.process', $membership), ['decision' => 'terima'])
            ->assertSessionHas('success');

        $membership->refresh();
        $this->assertSame('aktif', $membership->status);
        $this->assertNotNull($membership->joined_at);
    }

    public function test_penolakan_wajib_disertai_alasan(): void
    {
        $putri = $this->user('mahasiswa6@satu-ukm.test'); // pengajuannya ke Futsal sebelumnya ditolak
        $ketuaFutsal = $this->user('mahasiswa3@satu-ukm.test');

        $this->actingAs($putri)->post(route('applications.store'), ['ukm_id' => $this->ukmId('FUTSAL')])->assertSessionHas('success');

        $membership = Membership::where('student_id', $putri->student->id)->where('ukm_id', $this->ukmId('FUTSAL'))->firstOrFail();
        $this->assertSame('menunggu', $membership->status);

        $this->actingAs($ketuaFutsal)
            ->patch(route('applications.process', $membership), ['decision' => 'tolak'])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($ketuaFutsal)
            ->patch(route('applications.process', $membership), ['decision' => 'tolak', 'rejection_reason' => 'Kuota penuh.'])
            ->assertSessionHas('success');

        $membership->refresh();
        $this->assertSame('ditolak', $membership->status);
        $this->assertSame('Kuota penuh.', $membership->rejection_reason);
    }

    public function test_pengajuan_yang_menunggu_dapat_dibatalkan_pemiliknya(): void
    {
        $fajar = $this->user('mahasiswa5@satu-ukm.test'); // punya pengajuan menunggu ke Penalaran
        $membership = Membership::where('student_id', $fajar->student->id)->where('status', 'menunggu')->firstOrFail();

        $this->actingAs($this->user('mahasiswa4@satu-ukm.test'))
            ->delete(route('applications.destroy', $membership))
            ->assertForbidden();

        $this->actingAs($fajar)->delete(route('applications.destroy', $membership))->assertSessionHas('success');
        $this->assertDatabaseMissing('memberships', ['id' => $membership->id]);
    }

    public function test_pengurus_membuat_kegiatan_lalu_anggota_mendaftar(): void
    {
        $this->actingAs($this->user('mahasiswa1@satu-ukm.test'))->post(route('activities.store'), [
            'ukm_id' => $this->ukmId('PENALARAN'),
            'activity_category_id' => ActivityCategory::first()->id,
            'management_period_id' => ManagementPeriod::where('is_active', true)->firstOrFail()->id,
            'title' => 'Seminar Penalaran',
            'start_date' => now()->addDays(3)->toDateString(),
        ])->assertRedirect(route('activities.index'));

        $activity = Activity::where('title', 'Seminar Penalaran')->firstOrFail();
        $nadia = $this->user('mahasiswa4@satu-ukm.test');

        $this->actingAs($nadia)->post(route('activities.join', $activity))->assertSessionHas('success');
        $this->actingAs($nadia)->post(route('activities.join', $activity)); // dua kali tidak membuat data ganda

        $this->assertSame(1, ActivityParticipant::where('activity_id', $activity->id)->where('student_id', $nadia->student->id)->count());

        // Mahasiswa yang bukan anggota Penalaran tidak boleh mendaftar
        $this->actingAs($this->user('mahasiswa3@satu-ukm.test'))->post(route('activities.join', $activity))->assertForbidden();
    }

    public function test_kegiatan_yang_sudah_punya_peserta_tidak_bisa_dihapus(): void
    {
        $activity = Activity::where('title', 'Workshop Penulisan Karya Ilmiah')->firstOrFail();

        $this->actingAs($this->user('mahasiswa1@satu-ukm.test'))
            ->delete(route('activities.destroy', $activity->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('activities', ['id' => $activity->id]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\InteractsWithRoles;
use App\Models\ManagementPeriod;
use App\Models\Membership;
use App\Models\Position;
use App\Models\Ukm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengajuan keanggotaan:
 * - Mahasiswa mengajukan, melihat statusnya, dan membatalkan pengajuan yang masih menunggu.
 * - Pengurus UKM menerima atau menolak pengajuan (dengan alasan jika ditolak).
 */
class MembershipApplicationController extends Controller
{
    use InteractsWithRoles;

    public function index(): View
    {
        abort_unless(auth()->user()->isMahasiswa(), 403);

        $student = $this->currentStudent();
        abort_unless($student, 403, 'Profil mahasiswa untuk akun ini belum dibuat. Hubungi Admin Prodi.');

        $mine = Membership::with(['ukm', 'position', 'managementPeriod'])
            ->where('student_id', $student->id)
            ->latest()
            ->get();

        $managed = $this->managedUkmIds();

        $incoming = $managed
            ? Membership::with(['student.user', 'ukm'])
                ->whereIn('ukm_id', $managed)
                ->where('status', 'menunggu')
                ->latest()
                ->get()
            : collect();

        return view('applications.index', [
            'mine' => $mine,
            'incoming' => $incoming,
            'ownStudentId' => $student->id,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless(auth()->user()->isMahasiswa() && $this->currentStudent(), 403);

        $period = ManagementPeriod::where('is_active', true)->first();

        // UKM yang belum diikuti atau diajukan pada periode aktif
        $blocked = $period
            ? Membership::where('student_id', $this->currentStudent()->id)
                ->where('management_period_id', $period->id)
                ->whereIn('status', ['menunggu', 'aktif'])
                ->pluck('ukm_id')
            : collect();

        $ukms = Ukm::with('category')->where('is_active', true)
            ->whereNotIn('id', $blocked)->orderBy('name')->get();

        return view('applications.create', [
            'ukms' => $ukms,
            'period' => $period,
            'selected' => (int) $request->query('ukm'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isMahasiswa() && $this->currentStudent(), 403);

        $data = $request->validate([
            'ukm_id' => ['required', 'exists:ukms,id'],
        ], ['ukm_id.required' => 'Pilih UKM yang ingin diikuti.']);

        $period = ManagementPeriod::where('is_active', true)->first();
        $position = Position::where('is_management', false)->orderBy('id')->first();

        if (! $period || ! $position) {
            return back()->with('error', 'Periode aktif atau jabatan Anggota belum diatur oleh Admin Prodi.');
        }

        if (! Ukm::where('id', $data['ukm_id'])->where('is_active', true)->exists()) {
            return back()->with('error', 'UKM tersebut tidak aktif.');
        }

        $student = $this->currentStudent();

        $existing = Membership::where('student_id', $student->id)
            ->where('ukm_id', $data['ukm_id'])
            ->where('management_period_id', $period->id)
            ->first();

        if ($existing && in_array($existing->status, ['menunggu', 'aktif'], true)) {
            return back()->with('error', $existing->status === 'aktif'
                ? 'Anda sudah menjadi anggota UKM tersebut.'
                : 'Pengajuan Anda ke UKM tersebut masih menunggu diproses.');
        }

        // Pengajuan sebelumnya yang ditolak atau nonaktif diajukan ulang pada baris yang sama.
        Membership::updateOrCreate(
            [
                'student_id' => $student->id,
                'ukm_id' => $data['ukm_id'],
                'management_period_id' => $period->id,
            ],
            [
                'position_id' => $position->id,
                'status' => 'menunggu',
                'joined_at' => null,
                'rejection_reason' => null,
                'processed_by' => null,
                'processed_at' => null,
            ]
        );

        return redirect()->route('applications.index')->with('success', 'Pengajuan keanggotaan berhasil dikirim.');
    }

    /** Membatalkan pengajuan milik sendiri yang masih menunggu. */
    public function destroy(Membership $membership): RedirectResponse
    {
        $student = $this->currentStudent();

        abort_unless($student && $membership->student_id === $student->id, 403);

        if ($membership->status !== 'menunggu') {
            return back()->with('error', 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.');
        }

        $membership->delete();

        return back()->with('success', 'Pengajuan dibatalkan.');
    }

    /** Pengurus menerima atau menolak pengajuan. */
    public function process(Request $request, Membership $membership): RedirectResponse
    {
        abort_unless(in_array($membership->ukm_id, $this->managedUkmIds(), true), 403);
        abort_if($membership->student_id === $this->currentStudent()?->id, 403, 'Anda tidak dapat memproses pengajuan Anda sendiri.');

        if ($membership->status !== 'menunggu') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $data = $request->validate([
            'decision' => ['required', 'in:terima,tolak'],
            'rejection_reason' => ['nullable', 'string', 'max:500', 'required_if:decision,tolak'],
        ], ['rejection_reason.required_if' => 'Alasan penolakan wajib diisi.']);

        if ($data['decision'] === 'terima') {
            $membership->update([
                'status' => 'aktif',
                'joined_at' => today(),
                'rejection_reason' => null,
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);

            return back()->with('success', 'Pengajuan diterima. Anggota kini berstatus aktif.');
        }

        $membership->update([
            'status' => 'ditolak',
            'rejection_reason' => $data['rejection_reason'],
            'processed_by' => $request->user()->id,
            'processed_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan ditolak.');
    }
}

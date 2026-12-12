<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\InteractsWithRoles;
use App\Models\Achievement;
use App\Models\ManagementPeriod;
use App\Models\Membership;
use App\Models\Student;
use App\Models\Ukm;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekapitulasi aktivitas UKM mahasiswa sebagai bahan pendukung SKPI.
 * Admin Prodi melihat semua UKM, dosen hanya UKM binaannya, mahasiswa hanya rekap dirinya sendiri.
 * Laporan ini bukan pengganti dokumen SKPI resmi.
 */
class ReportController extends Controller
{
    use InteractsWithRoles;

    // ------------------------------------------------------------------
    // Halaman
    // ------------------------------------------------------------------

    public function index(Request $request): View
    {
        $this->authorizeStaff();

        $filters = $this->filters($request);
        $scope = $this->ukmScope($filters);

        $students = $this->studentsQuery($filters, $scope)
            ->with([
                'user', 'studyProgram',
                'memberships' => fn ($query) => $this->applyMemberships($query, $filters, $scope)->with(['ukm', 'position', 'managementPeriod']),
            ])
            ->withCount([
                'activityParticipations as activity_count' => fn ($query) => $this->applyParticipations($query, $filters, $scope),
                'competitionRegistrations as competition_count' => fn ($query) => $this->applyRegistrations($query, $filters, $scope),
                'achievements as achievement_count' => fn ($query) => $this->applyAchievements($query, $filters, $scope),
            ])
            ->paginate(15)
            ->withQueryString();

        return view('reports.index', [
            'students' => $students,
            'filters' => $filters,
            'ukmOptions' => $this->ukmOptions(),
            'periodOptions' => ManagementPeriod::orderByDesc('start_date')->pluck('name', 'id')->all(),
            'statusOptions' => Achievement::STATUS_LABELS,
        ]);
    }

    /** Rekap lengkap satu mahasiswa (dengan tombol cetak / simpan PDF dari browser). */
    public function show(Request $request, Student $student): View
    {
        $user = auth()->user();

        if ($user->isMahasiswa()) {
            abort_unless($this->currentStudent()?->id === $student->id, 403);

            return $this->renderStudent($request, $student, '', null);
        }

        $this->authorizeStaff();

        $filters = $this->filters($request);
        $scope = $this->ukmScope($filters);

        if (! $user->isAdminProdi()) {
            $allowed = Membership::where('student_id', $student->id)->whereIn('ukm_id', $this->binaanUkmIds())->exists();
            abort_unless($allowed, 403);
        }

        return $this->renderStudent($request, $student, $filters['status'], $scope);
    }

    public function mine(Request $request): View
    {
        abort_unless(auth()->user()->isMahasiswa() && $this->currentStudent(), 403);

        return $this->renderStudent($request, $this->currentStudent(), '', null);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeStaff();

        $filters = $this->filters($request);
        $scope = $this->ukmScope($filters);
        $filename = 'rekap-skpi-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($filters, $scope) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca huruf UTF-8 dengan benar

            fputcsv($out, ['NIM', 'Nama', 'Program Studi', 'Jenis Data', 'UKM', 'Keterangan', 'Periode/Tanggal', 'Tingkat', 'Jabatan/Peran/Hasil', 'Status', 'Bukti']);

            $this->studentsQuery($filters, $scope)->with(['user', 'studyProgram'])->chunk(100, function ($students) use ($out, $filters, $scope) {
                foreach ($students as $student) {
                    $detail = $this->detail($student, $filters, $scope);
                    $base = [$student->nim, $student->user->name, $student->studyProgram->name ?? ''];

                    foreach ($detail['memberships'] as $m) {
                        fputcsv($out, array_merge($base, ['Keanggotaan', $m->ukm->name, 'Anggota UKM', $m->managementPeriod->name, '', $m->position->name, $m->status_label, '']));
                    }

                    foreach ($detail['participations'] as $p) {
                        fputcsv($out, array_merge($base, ['Kegiatan', $p->activity->ukm->name, $p->activity->title, $p->activity->start_date->format('d/m/Y'), '', ucfirst($p->participation_role), ucfirst(str_replace('_', ' ', $p->attendance_status)), '']));
                    }

                    foreach ($detail['registrations'] as $r) {
                        fputcsv($out, array_merge($base, ['Perlombaan', $r->ukm->name, $r->competition->name, $r->registered_at->format('d/m/Y'), ucfirst($r->competition->level), '', $r->status_label, '']));
                    }

                    foreach ($detail['achievements'] as $a) {
                        fputcsv($out, array_merge($base, ['Prestasi', $a->ukm->name, $a->title, $a->achievement_date->format('d/m/Y'), ucfirst($a->level), $a->result ?: ucfirst($a->participation_type), $a->status_label, $a->documents->pluck('original_name')->join('; ')]));
                    }
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ------------------------------------------------------------------
    // Bagian dalam
    // ------------------------------------------------------------------

    private function authorizeStaff(): void
    {
        abort_unless(auth()->user()->isAdminProdi() || auth()->user()->isDosen(), 403);
    }

    private function renderStudent(Request $request, Student $student, string $status, ?array $scope): View
    {
        $filters = $this->filters($request, $status);
        $filters['status'] = $request->has('status') ? (string) $request->query('status') : $status;

        return view('reports.student', [
            'student' => $student->load(['user', 'studyProgram']),
            'detail' => $this->detail($student, $filters, $scope),
            'filters' => $filters,
        ]);
    }

    private function filters(Request $request, string $defaultStatus = 'disetujui'): array
    {
        $periodId = $request->query('period_id') ?: null;

        return [
            'q' => trim((string) $request->query('q', '')),
            'ukm_id' => $request->query('ukm_id') ?: null,
            'period_id' => $periodId,
            'period' => $periodId ? ManagementPeriod::find($periodId) : null,
            'status' => (string) $request->query('status', $defaultStatus),
        ];
    }

    /** UKM yang boleh dimasukkan ke laporan: null = semua UKM, array = hanya UKM tersebut. */
    private function ukmScope(array $filters): ?array
    {
        $allowed = auth()->user()->isAdminProdi() ? null : $this->binaanUkmIds();

        if ($filters['ukm_id']) {
            $id = (int) $filters['ukm_id'];

            return ($allowed !== null && ! in_array($id, $allowed, true)) ? [] : [$id];
        }

        return $allowed;
    }

    private function ukmOptions(): array
    {
        $query = Ukm::orderBy('name');

        if (! auth()->user()->isAdminProdi()) {
            $query->whereIn('id', $this->binaanUkmIds());
        }

        return $query->pluck('name', 'id')->all();
    }

    private function studentsQuery(array $filters, ?array $scope)
    {
        return Student::query()
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($where) use ($filters) {
                    $where->where('nim', 'like', "%{$filters['q']}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$filters['q']}%"));
                });
            })
            ->when($scope !== null, function ($query) use ($scope) {
                $query->whereHas('memberships', fn ($member) => $member
                    ->whereIn('status', ['aktif', 'nonaktif'])->whereIn('ukm_id', $scope));
            })
            ->orderBy('nim');
    }

    /** Seluruh data aktivitas satu mahasiswa, dengan filter yang sama seperti daftar. */
    private function detail(Student $student, array $filters, ?array $scope): array
    {
        return [
            'memberships' => $this->applyMemberships($student->memberships()->with(['ukm', 'position', 'managementPeriod']), $filters, $scope)
                ->orderByDesc('management_period_id')->get(),
            'participations' => $this->applyParticipations($student->activityParticipations()->with('activity.ukm'), $filters, $scope)
                ->get()->sortByDesc(fn ($participation) => $participation->activity->start_date)->values(),
            'registrations' => $this->applyRegistrations($student->competitionRegistrations()->with(['competition', 'ukm']), $filters, $scope)
                ->orderByDesc('registered_at')->get(),
            'achievements' => $this->applyAchievements($student->achievements()->with(['ukm', 'documents']), $filters, $scope)
                ->orderByDesc('achievement_date')->get(),
        ];
    }

    // Filter yang dipakai bersama oleh daftar, detail, dan ekspor ---------

    private function applyMemberships($query, array $filters, ?array $scope)
    {
        $query->whereIn('status', ['aktif', 'nonaktif']);

        if ($scope !== null) {
            $query->whereIn('ukm_id', $scope);
        }

        if ($filters['period_id']) {
            $query->where('management_period_id', $filters['period_id']);
        }

        return $query;
    }

    private function applyParticipations($query, array $filters, ?array $scope)
    {
        return $query->whereHas('activity', function ($activity) use ($filters, $scope) {
            if ($scope !== null) {
                $activity->whereIn('ukm_id', $scope);
            }

            if ($filters['period_id']) {
                $activity->where('management_period_id', $filters['period_id']);
            }
        });
    }

    /** Riwayat perlombaan: hanya yang partisipasinya sudah diverifikasi pengurus. */
    private function applyRegistrations($query, array $filters, ?array $scope)
    {
        $query->where('status', 'terverifikasi');

        if ($scope !== null) {
            $query->whereIn('ukm_id', $scope);
        }

        if ($filters['period']) {
            $query->whereBetween('registered_at', [
                $filters['period']->start_date->copy()->startOfDay(),
                $filters['period']->end_date->copy()->endOfDay(),
            ]);
        }

        return $query;
    }

    private function applyAchievements($query, array $filters, ?array $scope)
    {
        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($scope !== null) {
            $query->whereIn('ukm_id', $scope);
        }

        if ($filters['period']) {
            $query->whereBetween('achievement_date', [
                $filters['period']->start_date->toDateString(),
                $filters['period']->end_date->toDateString(),
            ]);
        }

        return $query;
    }
}

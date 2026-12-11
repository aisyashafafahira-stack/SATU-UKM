<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\Competition;
use App\Models\CompetitionRegistration;
use App\Models\Membership;
use App\Models\Student;
use App\Models\Ukm;
use App\Models\Verification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** /dashboard hanya mengarahkan ke dashboard sesuai role. */
    public function index(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            'admin_prodi' => redirect()->route('admin.dashboard'),
            'dosen' => redirect()->route('dosen.dashboard'),
            default => redirect()->route('anggota.dashboard'),
        };
    }

    // =====================================================================
    // ADMIN PRODI
    // =====================================================================
    public function admin(): View
    {
        $stats = [
            ['label' => 'Mahasiswa', 'value' => Student::count()],
            ['label' => 'UKM', 'value' => Ukm::count()],
            ['label' => 'Anggota UKM Aktif', 'value' => Membership::where('status', 'aktif')->count()],
            ['label' => 'Kegiatan', 'value' => Activity::count()],
            ['label' => 'Perlombaan', 'value' => Competition::count()],
            ['label' => 'Prestasi', 'value' => Achievement::count()],
            ['label' => 'Pengajuan Anggota Menunggu', 'value' => Membership::where('status', 'menunggu')->count()],
            ['label' => 'Prestasi Menunggu Verifikasi', 'value' => Achievement::whereIn('status', [
                Achievement::STATUS_MENUNGGU_PENGURUS,
                Achievement::STATUS_MENUNGGU_DOSEN,
            ])->count()],
        ];

        // Jumlah prestasi per status verifikasi, contoh hasil: ['disetujui' => 1, 'ditolak' => 1, ...]
        $statusCounts = Achievement::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // Jumlah anggota aktif per UKM
        $ukmMembers = Ukm::withCount([
            'memberships as active_members' => fn ($query) => $query->where('status', 'aktif'),
        ])->orderByDesc('active_members')->get();

        $latestAchievements = Achievement::with(['student.user', 'ukm'])->latest()->take(5)->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'statusCounts' => $statusCounts,
            'statusLabels' => Achievement::STATUS_LABELS,
            'ukmMembers' => $ukmMembers,
            'latestAchievements' => $latestAchievements,
        ]);
    }

    // =====================================================================
    // DOSEN PEMBIMBING (hanya UKM binaannya)
    // =====================================================================
    public function dosen(Request $request): View
    {
        $lecturer = $request->user()->lecturer;
        abort_unless($lecturer, 403, 'Profil dosen untuk akun ini belum dibuat. Hubungi Admin Prodi.');

        $ukms = $lecturer->ukms()
            ->wherePivot('is_active', true)
            ->with('category')
            ->withCount(['memberships as active_members' => fn ($query) => $query->where('status', 'aktif')])
            ->orderBy('name')
            ->get();

        $ukmIds = $ukms->pluck('id');

        $pendingAchievements = Achievement::with(['student.user', 'ukm'])
            ->where('status', Achievement::STATUS_MENUNGGU_DOSEN)
            ->whereIn('ukm_id', $ukmIds)
            ->latest()
            ->take(5)
            ->get();

        $recentActivities = Activity::with('ukm')
            ->whereIn('ukm_id', $ukmIds)
            ->latest('start_date')
            ->take(5)
            ->get();

        $validationHistory = Verification::with(['achievement.student.user', 'achievement.ukm'])
            ->where('stage', 'dosen')
            ->where('verifier_id', $request->user()->id)
            ->latest('verified_at')
            ->take(5)
            ->get();

        $stats = [
            ['label' => 'UKM Binaan', 'value' => $ukms->count()],
            ['label' => 'Total Anggota Aktif', 'value' => $ukms->sum('active_members')],
            ['label' => 'Menunggu Validasi Anda', 'value' => Achievement::where('status', Achievement::STATUS_MENUNGGU_DOSEN)->whereIn('ukm_id', $ukmIds)->count()],
            ['label' => 'Prestasi Disetujui', 'value' => Achievement::where('status', Achievement::STATUS_DISETUJUI)->whereIn('ukm_id', $ukmIds)->count()],
        ];

        return view('dosen.dashboard', compact('stats', 'ukms', 'pendingAchievements', 'recentActivities', 'validationHistory'));
    }

    // =====================================================================
    // PENGURUS UKM (hanya UKM yang dikelolanya)
    // =====================================================================
    public function pengurus(Request $request): View
    {
        $ukms = Ukm::with('category')
            ->whereIn('id', $request->user()->managedUkmIds())
            ->orderBy('name')
            ->get();

        // Jika pengurus memegang lebih dari satu UKM, dipilih lewat ?ukm=ID
        $ukm = $ukms->firstWhere('id', (int) $request->query('ukm')) ?? $ukms->first();

        $managementTeam = Membership::with(['student.user', 'position'])
            ->where('ukm_id', $ukm->id)
            ->where('status', 'aktif')
            ->whereHas('position', fn ($query) => $query->where('is_management', true))
            ->get();

        $pendingMemberships = Membership::with(['student.user', 'position'])
            ->where('ukm_id', $ukm->id)
            ->where('status', 'menunggu')
            ->latest()
            ->get();

        $recentActivities = Activity::with('category')
            ->where('ukm_id', $ukm->id)
            ->latest('start_date')
            ->take(5)
            ->get();

        $recentParticipants = ActivityParticipant::with(['student.user', 'activity'])
            ->whereHas('activity', fn ($query) => $query->where('ukm_id', $ukm->id))
            ->latest()
            ->take(6)
            ->get();

        $competitions = Competition::with('category')
            ->open()
            ->forUkmCategories([$ukm->ukm_category_id])
            ->orderBy('registration_deadline')
            ->take(5)
            ->get();

        $lecturers = $ukm->lecturers()->wherePivot('is_active', true)->with('user')->get();

        $stats = [
            ['label' => 'Anggota Aktif', 'value' => Membership::where('ukm_id', $ukm->id)->where('status', 'aktif')->count()],
            ['label' => 'Pengurus', 'value' => $managementTeam->count()],
            ['label' => 'Pengajuan Anggota', 'value' => $pendingMemberships->count()],
            ['label' => 'Prestasi Menunggu Anda', 'value' => Achievement::where('ukm_id', $ukm->id)->where('status', Achievement::STATUS_MENUNGGU_PENGURUS)->count()],
        ];

        return view('pengurus.dashboard', compact(
            'ukms', 'ukm', 'stats', 'managementTeam', 'pendingMemberships',
            'recentActivities', 'recentParticipants', 'competitions', 'lecturers'
        ));
    }

    // =====================================================================
    // ANGGOTA UKM (mahasiswa)
    // =====================================================================
    public function anggota(Request $request): View
    {
        $user = $request->user();
        $student = $user->student;
        abort_unless($student, 403, 'Profil mahasiswa untuk akun ini belum dibuat. Hubungi Admin Prodi.');

        $student->load('studyProgram');

        $memberships = $student->memberships()
            ->with(['ukm.category', 'position', 'managementPeriod'])
            ->orderByDesc('management_period_id')
            ->orderBy('id')
            ->get();

        // Rekomendasi lomba: cocokkan kategori UKM yang diikuti dengan kategori UKM terkait pada lomba
        $recommended = Competition::with('category')
            ->open()
            ->forUkmCategories($student->activeUkmCategoryIds())
            ->orderBy('registration_deadline')
            ->take(5)
            ->get();

        $registrations = CompetitionRegistration::with(['competition', 'ukm'])
            ->where('student_id', $student->id)
            ->latest('registered_at')
            ->take(5)
            ->get();

        $participations = ActivityParticipant::with('activity.ukm')
            ->where('student_id', $student->id)
            ->latest()
            ->take(5)
            ->get();

        $achievements = $student->achievements()->with('ukm')->latest()->take(5)->get();

        $stats = [
            ['label' => 'UKM Diikuti (Aktif)', 'value' => $memberships->where('status', 'aktif')->count()],
            ['label' => 'Kegiatan Diikuti', 'value' => $student->activityParticipations()->count()],
            ['label' => 'Lomba Didaftar', 'value' => $student->competitionRegistrations()->count()],
            ['label' => 'Prestasi Disetujui', 'value' => $student->achievements()->where('status', Achievement::STATUS_DISETUJUI)->count()],
        ];

        return view('anggota.dashboard', [
            'student' => $student,
            'stats' => $stats,
            'memberships' => $memberships,
            'recommended' => $recommended,
            'registrations' => $registrations,
            'participations' => $participations,
            'achievements' => $achievements,
            'isPengurus' => $user->isPengurus(),
        ]);
    }
}

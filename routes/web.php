<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\AchievementDocumentController;
use App\Http\Controllers\ActivityCategoryController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityParticipantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompetitionCategoryController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\CompetitionRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\LecturerAssignmentController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\ManagementPeriodController;
use App\Http\Controllers\MembershipApplicationController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudyProgramController;
use App\Http\Controllers\UkmCategoryController;
use App\Http\Controllers\UkmController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\VerificationNoteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Guest (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', [GuestController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

/*
|--------------------------------------------------------------------------
| Halaman yang butuh login
| Pembatasan akses detail (per role dan per UKM) ada di dalam controller masing-masing.
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Dashboard per role
    Route::middleware('role:admin_prodi')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    });

    Route::middleware('role:dosen')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'dosen'])->name('dashboard');
    });

    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/anggota/dashboard', [DashboardController::class, 'anggota'])->name('anggota.dashboard');

        Route::middleware('pengurus')->prefix('pengurus')->name('pengurus.')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'pengurus'])->name('dashboard');
        });
    });

    // Profil pribadi
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    // Modul CRUD: 'alamat-url' => [Controller, awalan nama route]
    $modules = [
        'akun' => [UserController::class, 'users'],
        'program-studi' => [StudyProgramController::class, 'study-programs'],
        'data-mahasiswa' => [StudentController::class, 'students'],
        'data-dosen' => [LecturerController::class, 'lecturers'],
        'kategori-ukm' => [UkmCategoryController::class, 'ukm-categories'],
        'ukm' => [UkmController::class, 'ukms'],
        'penugasan-dosen' => [LecturerAssignmentController::class, 'assignments'],
        'keanggotaan' => [MembershipController::class, 'memberships'],
        'jabatan' => [PositionController::class, 'positions'],
        'periode' => [ManagementPeriodController::class, 'periods'],
        'kegiatan' => [ActivityController::class, 'activities'],
        'kategori-kegiatan' => [ActivityCategoryController::class, 'activity-categories'],
        'peserta-kegiatan' => [ActivityParticipantController::class, 'participants'],
        'lomba' => [CompetitionController::class, 'competitions'],
        'kategori-lomba' => [CompetitionCategoryController::class, 'competition-categories'],
        'pendaftaran-lomba' => [CompetitionRegistrationController::class, 'registrations'],
    ];

    foreach ($modules as $uri => [$controller, $name]) {
        Route::resource($uri, $controller)->except('show')->names($name);
    }

    // Mahasiswa mendaftar kegiatan
    Route::post('/kegiatan/{activity}/daftar', [ActivityController::class, 'join'])->name('activities.join');

    // Pengajuan keanggotaan
    Route::get('/pengajuan-keanggotaan', [MembershipApplicationController::class, 'index'])->name('applications.index');
    Route::get('/pengajuan-keanggotaan/buat', [MembershipApplicationController::class, 'create'])->name('applications.create');
    Route::post('/pengajuan-keanggotaan', [MembershipApplicationController::class, 'store'])->name('applications.store');
    Route::delete('/pengajuan-keanggotaan/{membership}', [MembershipApplicationController::class, 'destroy'])->name('applications.destroy');
    Route::patch('/pengajuan-keanggotaan/{membership}/proses', [MembershipApplicationController::class, 'process'])->name('applications.process');

    // Rekomendasi lomba
    Route::get('/rekomendasi-lomba', [RecommendationController::class, 'index'])->name('recommendations.index');

    // Prestasi, dokumen, verifikasi, dan catatan
    Route::resource('prestasi', AchievementController::class)
        ->parameters(['prestasi' => 'achievement'])
        ->names('achievements');
    Route::patch('/prestasi/{achievement}/publikasi', [AchievementController::class, 'togglePublish'])->name('achievements.publish');
    Route::post('/prestasi/{achievement}/verifikasi', [VerificationController::class, 'store'])->name('verifications.store');

    Route::post('/prestasi/{achievement}/dokumen', [AchievementDocumentController::class, 'store'])->name('documents.store');
    Route::get('/dokumen/{document}', [AchievementDocumentController::class, 'show'])->name('documents.show');
    Route::get('/dokumen/{document}/ubah', [AchievementDocumentController::class, 'edit'])->name('documents.edit');
    Route::put('/dokumen/{document}', [AchievementDocumentController::class, 'update'])->name('documents.update');
    Route::delete('/dokumen/{document}', [AchievementDocumentController::class, 'destroy'])->name('documents.destroy');

    Route::post('/verifikasi/{verification}/catatan', [VerificationNoteController::class, 'store'])->name('notes.store');
    Route::put('/catatan/{note}', [VerificationNoteController::class, 'update'])->name('notes.update');
    Route::delete('/catatan/{note}', [VerificationNoteController::class, 'destroy'])->name('notes.destroy');

    // Laporan rekap SKPI
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/ekspor', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/laporan/saya', [ReportController::class, 'mine'])->name('reports.mine');
    Route::get('/laporan/mahasiswa/{student}', [ReportController::class, 'show'])->name('reports.show');
});

<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    /**
     * Rekomendasi lomba untuk mahasiswa: dicocokkan lewat kategori UKM yang sedang diikuti.
     * Hasilnya dikelompokkan per UKM supaya jelas "mengapa lomba ini disarankan".
     */
    public function index(): View
    {
        abort_unless(auth()->user()->isMahasiswa(), 403);

        $student = auth()->user()->student;
        abort_unless($student, 403, 'Profil mahasiswa untuk akun ini belum dibuat. Hubungi Admin Prodi.');

        $memberships = $student->memberships()->with(['ukm.category', 'position'])
            ->where('status', 'aktif')->get();

        $groups = $memberships->map(function ($membership) {
            return [
                'membership' => $membership,
                'competitions' => Competition::with(['category', 'ukmCategories'])
                    ->open()
                    ->forUkmCategories([$membership->ukm->ukm_category_id])
                    ->orderBy('registration_deadline')
                    ->get(),
            ];
        });

        $registeredIds = $student->competitionRegistrations()->pluck('competition_id')->all();

        return view('recommendations.index', compact('groups', 'registeredIds'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\Competition;
use App\Models\Ukm;
use Illuminate\View\View;

class GuestController extends Controller
{
    /** Landing page / etalase publik. Tidak menampilkan data pribadi selain prestasi yang sudah dipublikasikan. */
    public function home(): View
    {
        $ukms = Ukm::with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $competitions = Competition::with('category')
            ->publicOnly()
            ->open()
            ->orderBy('registration_deadline')
            ->take(6)
            ->get();

        $highlights = Achievement::with(['student.user', 'ukm'])
            ->where('status', Achievement::STATUS_DISETUJUI)
            ->where('is_published', true)
            ->latest('achievement_date')
            ->take(6)
            ->get();

        return view('guest.home', compact('ukms', 'competitions', 'highlights'));
    }
}

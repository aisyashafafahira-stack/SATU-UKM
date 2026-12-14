@php
    $authUser = auth()->user();

    // Format tiap menu: [nama route, tulisan menu, pola route untuk menandai menu aktif]
    if ($authUser->isAdminProdi()) {
        $groups = [
            'Admin Prodi' => [
                ['admin.dashboard', 'Dashboard', 'admin.dashboard'],
            ],
            'Data Master' => [
                ['users.index', 'Akun Pengguna', 'users.*'],
                ['study-programs.index', 'Program Studi', 'study-programs.*'],
                ['students.index', 'Profil Mahasiswa', 'students.*'],
                ['lecturers.index', 'Profil Dosen', 'lecturers.*'],
                ['ukm-categories.index', 'Kategori UKM', 'ukm-categories.*'],
                ['ukms.index', 'UKM', 'ukms.*'],
                ['assignments.index', 'Penugasan Dosen', 'assignments.*'],
                ['periods.index', 'Periode Kepengurusan', 'periods.*'],
                ['positions.index', 'Jabatan UKM', 'positions.*'],
                ['activity-categories.index', 'Kategori Kegiatan', 'activity-categories.*'],
                ['competition-categories.index', 'Kategori Lomba', 'competition-categories.*'],
            ],
            'Aktivitas UKM' => [
                ['memberships.index', 'Keanggotaan', 'memberships.*'],
                ['activities.index', 'Kegiatan', 'activities.*'],
                ['participants.index', 'Peserta Kegiatan', 'participants.*'],
                ['competitions.index', 'Katalog Lomba', 'competitions.*'],
                ['registrations.index', 'Pendaftaran Lomba', 'registrations.*'],
                ['achievements.index', 'Prestasi', 'achievements.*'],
            ],
            'Laporan' => [
                ['reports.index', 'Rekap SKPI', 'reports.*'],
            ],
        ];
    } elseif ($authUser->isDosen()) {
        $groups = [
            'Dosen Pembimbing' => [
                ['dosen.dashboard', 'Dashboard', 'dosen.dashboard'],
            ],
            'Pantauan UKM Binaan' => [
                ['ukms.index', 'UKM Binaan', 'ukms.*'],
                ['memberships.index', 'Anggota UKM', 'memberships.*'],
                ['activities.index', 'Kegiatan', 'activities.*'],
                ['participants.index', 'Peserta Kegiatan', 'participants.*'],
                ['competitions.index', 'Katalog Lomba', 'competitions.*'],
                ['registrations.index', 'Pendaftaran Lomba', 'registrations.*'],
                ['achievements.index', 'Validasi Prestasi', 'achievements.*'],
            ],
            'Laporan' => [
                ['reports.index', 'Rekap SKPI', 'reports.*'],
            ],
        ];
    } else {
        $groups = [
            'Mahasiswa' => [
                ['anggota.dashboard', 'Dashboard Saya', 'anggota.dashboard'],
            ],
            'Keanggotaan' => [
                ['ukms.index', 'Daftar UKM', 'ukms.*'],
                ['applications.index', 'Pengajuan Keanggotaan', 'applications.*'],
                ['activities.index', 'Kegiatan UKM', 'activities.*'],
                ['participants.index', 'Partisipasi Kegiatan', 'participants.*'],
            ],
            'Perlombaan' => [
                ['competitions.index', 'Katalog Lomba', 'competitions.*'],
                ['recommendations.index', 'Rekomendasi Lomba', 'recommendations.*'],
                ['registrations.index', 'Pendaftaran Lomba', 'registrations.*'],
            ],
            'Prestasi' => [
                ['achievements.index', 'Prestasi', 'achievements.*'],
                ['reports.mine', 'Rekap Saya', 'reports.*'],
            ],
        ];

        if ($authUser->isPengurus()) {
            $groups['Pengurus UKM'] = [
                ['pengurus.dashboard', 'Panel Pengurus', 'pengurus.dashboard'],
                ['memberships.index', 'Data Keanggotaan', 'memberships.*'],
            ];
        }
    }
@endphp
<aside class="sidebar" id="sidebar">
    <a href="{{ route('home') }}" class="sidebar-brand">
        <img src="{{ asset('images/logo.svg') }}" alt="Logo SATU-UKM" class="brand-logo">
        <span class="brand-text">
            <strong>SATU-UKM</strong>
            <small>Sistem Aktivitas Terpadu UKM</small>
        </span>
    </a>

    <nav class="sidebar-nav">
        @foreach ($groups as $groupLabel => $items)
            <p class="nav-label">{{ $groupLabel }}</p>
            @foreach ($items as [$routeName, $text, $pattern])
                <a href="{{ route($routeName) }}" class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}">{{ $text }}</a>
            @endforeach
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">Profil Saya</a>
        <a href="{{ route('home') }}" class="nav-link">Halaman Publik</a>
    </div>
</aside>

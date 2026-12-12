<?php

namespace App\Support;

/**
 * Daftar pilihan tetap yang dipakai di banyak form (supaya tidak ditulis berulang).
 */
final class Options
{
    public const ROLES = [
        'admin_prodi' => 'Admin Prodi',
        'dosen' => 'Dosen Pembimbing',
        'mahasiswa' => 'Mahasiswa',
    ];

    public const LEVELS = [
        'kampus' => 'Kampus',
        'kota' => 'Kota',
        'provinsi' => 'Provinsi',
        'nasional' => 'Nasional',
        'internasional' => 'Internasional',
    ];

    public const PARTICIPATION_TYPES = [
        'peserta' => 'Peserta',
        'juara' => 'Juara',
        'panitia' => 'Panitia',
        'delegasi' => 'Delegasi',
    ];

    public const ACTIVITY_ROLES = [
        'peserta' => 'Peserta',
        'panitia' => 'Panitia',
        'pemateri' => 'Pemateri',
    ];

    public const ATTENDANCE = [
        'terdaftar' => 'Terdaftar',
        'hadir' => 'Hadir',
        'tidak_hadir' => 'Tidak hadir',
    ];

    public const DOCUMENT_TYPES = [
        'sertifikat' => 'Sertifikat',
        'foto' => 'Foto kegiatan',
        'surat_tugas' => 'Surat tugas',
        'lainnya' => 'Lainnya',
    ];

    public const REGISTRATION_STATUS = [
        'menunggu' => 'Menunggu pemeriksaan',
        'terverifikasi' => 'Terverifikasi',
        'ditolak' => 'Ditolak',
    ];
}

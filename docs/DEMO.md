# Skenario Demonstrasi SATU-UKM (sekitar 10 menit)

Persiapan: `php artisan migrate:fresh --seed`, lalu `php artisan serve`. Siapkan satu berkas PDF kecil dan buka dua jendela browser (satu biasa, satu mode privat) agar bisa berganti akun cepat.

1. **Latar belakang (1 menit)**: data keaktifan UKM tersebar di tiap UKM dan belum tercatat di sistem prestasi prodi. SATU-UKM memusatkannya untuk bahan SKPI.
2. **Halaman publik**: tampilkan daftar UKM, lomba terbuka, dan sorotan prestasi. Tekankan tidak ada data pribadi.
3. **Admin Prodi** (`admin@satu-ukm.test`): dashboard dan grafik, lalu satu contoh CRUD (tambah program studi, ubah, coba hapus yang sedang dipakai agar ditolak).
4. **Anggota** (`mahasiswa5@satu-ukm.test`): ajukan keanggotaan, buka Rekomendasi Lomba (jelaskan pencocokan kategori UKM), input prestasi dan unggah PDF.
5. **Pengurus** (`mahasiswa3@satu-ukm.test`): proses pengajuan anggota, periksa prestasi Fajar (tahap 1).
6. **Dosen** (`dosen1@satu-ukm.test`): validasi akhir dan izinkan publikasi. Tunjukkan prestasi muncul di halaman publik. Tunjukkan dosen hanya melihat UKM binaannya.
7. **Riwayat verifikasi**: buka detail prestasi, tunjukkan linimasa dan catatan revisi (contoh: prestasi Salsabila).
8. **Rekap SKPI** (admin): filter, unduh CSV, buka detail mahasiswa, Cetak lalu Simpan PDF. Tegaskan laporan adalah bahan pendukung, bukan SKPI resmi.
9. **Pembatasan akses**: login `mahasiswa4`, buka `/admin/dashboard` agar muncul 403.
10. **Penutup**: `php artisan test` (semua hijau), tampilkan repository GitHub.

Pertanyaan yang mungkin muncul:

- **Mengapa Pengurus bukan role tersendiri?** Satu mahasiswa bisa menjadi anggota di UKM A dan pengurus di UKM B. Karena itu pengurus diturunkan dari jabatan pada tabel `memberships`.
- **Bagaimana riwayat dijaga?** Tabel `verifications` hanya menambah baris, foreign key memakai `restrict`, dan keanggotaan yang pernah aktif hanya dinonaktifkan.
- **Mengapa CSS dan JavaScript murni?** Sesuai ketentuan tugas, dan tampilan dapat disesuaikan penuh dengan identitas SATU-UKM.

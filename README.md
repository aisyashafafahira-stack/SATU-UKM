# SATU-UKM

**Sistem Aktivitas Terpadu Unit Kegiatan Mahasiswa**

Tugas Besar Pemrograman Internet. Sistem ini dipakai **Program Studi** untuk mengumpulkan dan memantau data keaktifan UKM mahasiswa: keanggotaan, jabatan, kegiatan, lomba yang diikuti, dan prestasi. Data yang sudah diverifikasi menjadi **bahan pendukung pendataan SKPI** (bukan pengganti dokumen SKPI resmi).

## Fitur Utama

1. **Manajemen keanggotaan dan profil**: pengajuan keanggotaan, proses oleh pengurus, jabatan, periode, riwayat kepengurusan.
2. **Katalog dan rekomendasi lomba**: rekomendasi dicocokkan dengan kategori UKM yang diikuti mahasiswa (bukan acak).
3. **Pencatatan jejak prestasi**: data prestasi dan unggah sertifikat (PDF, JPG, PNG, maksimal 2 MB).
4. **Validasi bertingkat**: mahasiswa, pengurus UKM, lalu dosen pembimbing. Setiap keputusan tercatat di riwayat, dan catatan wajib untuk revisi atau penolakan.
5. **Rekapitulasi SKPI**: filter mahasiswa, UKM, periode, dan status verifikasi; unduh CSV (bisa dibuka di Excel); cetak atau simpan PDF dari browser.
6. **Portal etalase publik**: profil UKM, lomba terbuka, dan sorotan prestasi yang sudah disetujui dan diizinkan tampil.

## Peran Pengguna

| Peran | Keterangan |
|---|---|
| Admin Prodi | Mengelola semua data master, akun, penugasan dosen, dan rekap SKPI |
| Dosen Pembimbing | Memantau dan memvalidasi **hanya UKM binaannya** |
| Pengurus UKM | Mahasiswa dengan jabatan pengurus; mengelola **hanya UKM-nya** |
| Anggota UKM | Mahasiswa; mengajukan keanggotaan, mendaftar kegiatan dan lomba, mencatat prestasi |
| Guest | Pengunjung tanpa login; hanya melihat halaman publik |

Pengurus bukan role terpisah di database. Role `users.role` hanya berisi `admin_prodi`, `dosen`, `mahasiswa`. Seorang mahasiswa menjadi pengurus jika punya keanggotaan aktif dengan jabatan yang bertanda **pengurus** (`positions.is_management`).

## Teknologi

Laravel (PHP 8.2), MySQL, Laravel Blade, HTML, **CSS murni**, **JavaScript murni** (tanpa Bootstrap dan tanpa library tambahan), Eloquent ORM, migration dan seeder Laravel.

## Cara Menjalankan

```bash
git clone https://github.com/aisyashafafahira-stack/SATU-UKM.git
cd SATU-UKM
composer install
cp .env.example .env
php artisan key:generate
```

Buat database kosong bernama `satu_ukm` (utf8mb4), lalu atur `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=satu_ukm
DB_USERNAME=root
DB_PASSWORD=
APP_LOCALE=id
```

Opsional: di `config/app.php` ubah `'timezone'` menjadi `'Asia/Jakarta'`.

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`.

## Akun Contoh

Kata sandi semua akun: `password` (hanya untuk pengembangan).

| Email | Peran |
|---|---|
| `admin@satu-ukm.test` | Admin Prodi |
| `dosen1@satu-ukm.test` | Dosen pembimbing UKM Penalaran dan Futsal |
| `dosen2@satu-ukm.test` | Dosen pembimbing UKM Paduan Suara dan Teater |
| `mahasiswa1@satu-ukm.test` | Ketua UKM Penalaran, anggota Futsal |
| `mahasiswa2@satu-ukm.test` | Ketua UKM Paduan Suara, anggota Teater |
| `mahasiswa3@satu-ukm.test` | Ketua UKM Futsal |
| `mahasiswa4@satu-ukm.test` | Anggota Penalaran dan Paduan Suara |
| `mahasiswa5@satu-ukm.test` | Anggota Futsal, pengajuan ke Penalaran menunggu |
| `mahasiswa6@satu-ukm.test` | Ketua Teater, bendahara Paduan Suara |

## Pengujian Otomatis

```bash
php artisan test
```

Tes memakai SQLite di memori (diatur di `phpunit.xml`), sehingga database MySQL `satu_ukm` tidak tersentuh. Isi tes: login, hak akses per peran dan per UKM, CRUD, alur keanggotaan, rekomendasi lomba, pendaftaran lomba, validasi bertingkat, unggah dokumen, dan laporan.

## Struktur Penting

```
app/Http/Controllers/CrudController.php   kelas dasar modul CRUD (tambah, lihat, ubah, hapus, pencarian, hak akses)
app/Http/Controllers/*Controller.php      satu file per modul (kolom, isian, aturan validasi)
app/Http/Middleware/                      pembatas role dan pengurus
app/Models/                               model Eloquent beserta relasinya
database/migrations/                      21 tabel
database/seeders/                         data contoh
resources/views/                          template Blade
public/css/ , public/js/                  CSS dan JavaScript murni
tests/Feature/                            tes otomatis
docs/                                     daftar uji manual dan skenario demo
```

## Aturan Data

- Data yang masih dipakai tabel lain tidak dapat dihapus (foreign key `restrict`).
- Keanggotaan yang pernah aktif tidak dihapus, hanya dinonaktifkan.
- Riwayat verifikasi tidak pernah ditimpa atau dihapus. Prestasi hanya dapat ditarik pemiliknya selama belum pernah diperiksa.
- Pengurus tidak dapat memeriksa prestasi atau pendaftaran dirinya sendiri.
- Berkas bukti disimpan privat di `storage/app` dan hanya dapat dibuka oleh pihak yang berhak.

## Batasan

- Laporan PDF dibuat lewat fitur cetak browser, tanpa paket tambahan.
- Unggah logo UKM dan foto profil belum tersedia.
- Tidak ada notifikasi email.

# Daftar Uji Manual SATU-UKM

Kata sandi semua akun contoh: `password`.
Uji otomatis dijalankan dengan `php artisan test` (lihat README).

## 1. Login dan Hak Akses

| No | Skenario | Hasil yang diharapkan | Lulus |
|---|---|---|---|
| 1 | Login admin dengan data benar | Masuk ke Dashboard Admin Prodi | [LULUS] |
| 2 | Login dengan kata sandi salah | Pesan kesalahan, tetap di halaman login | [LULUS] |
| 3 | Buka `/admin/dashboard` tanpa login | Diarahkan ke halaman login | [LULUS] |
| 4 | Mahasiswa membuka `/admin/dashboard` | Halaman 403 "Akses ditolak" | [LULUS] |
| 5 | Mahasiswa non-pengurus membuka `/pengurus/dashboard` | 403 | [LULUS] |
| 6 | Dosen1 membuka daftar UKM | Hanya UKM binaannya | [LULUS] |
| 7 | Ketua Penalaran membuka Data Keanggotaan | Hanya anggota UKM Penalaran | [LULUS] |
| 8 | Logout | Kembali ke halaman utama | [LULUS] |

## 2. Dua Puluh Modul CRUD (login sebagai admin kecuali disebut lain)

Untuk setiap modul: **Tambah**, **Lihat**, **Ubah**, **Hapus**, dan satu **validasi gagal** (isian wajib dikosongkan).

| No | Modul | Menu | T | L | U | H | Validasi |
|---|---|---|---|---|---|---|---|
| 1 | Akun pengguna | Akun Pengguna | [ ] | [ ] | [ ] | [ ] | [ ] |
| 2 | Profil mahasiswa | Profil Mahasiswa | [ ] | [ ] | [ ] | [ ] | [ ] |
| 3 | Program studi | Program Studi | [ ] | [ ] | [ ] | [ ] | [ ] |
| 4 | Profil dosen | Profil Dosen | [ ] | [ ] | [ ] | [ ] | [ ] |
| 5 | Profil UKM | UKM | [ ] | [ ] | [ ] | [ ] | [ ] |
| 6 | Kategori UKM | Kategori UKM | [ ] | [ ] | [ ] | [ ] | [ ] |
| 7 | Penugasan dosen | Penugasan Dosen | [ ] | [ ] | [ ] | [ ] | [ ] |
| 8 | Pengajuan keanggotaan (mahasiswa5, lalu ketua UKM) | Pengajuan Keanggotaan | [ ] | [ ] | [ ] | [ ] | [ ] |
| 9 | Data keanggotaan | Keanggotaan | [ ] | [ ] | [ ] | [ ] | [ ] |
| 10 | Jabatan | Jabatan UKM | [ ] | [ ] | [ ] | [ ] | [ ] |
| 11 | Periode kepengurusan | Periode Kepengurusan | [ ] | [ ] | [ ] | [ ] | [ ] |
| 12 | Kegiatan | Kegiatan | [ ] | [ ] | [ ] | [ ] | [ ] |
| 13 | Kategori kegiatan | Kategori Kegiatan | [ ] | [ ] | [ ] | [ ] | [ ] |
| 14 | Peserta kegiatan | Peserta Kegiatan | [ ] | [ ] | [ ] | [ ] | [ ] |
| 15 | Katalog lomba | Katalog Lomba | [ ] | [ ] | [ ] | [ ] | [ ] |
| 16 | Kategori lomba | Kategori Lomba | [ ] | [ ] | [ ] | [ ] | [ ] |
| 17 | Pendaftaran lomba (mahasiswa4) | Pendaftaran Lomba | [ ] | [ ] | [ ] | [ ] | [ ] |
| 18 | Prestasi (mahasiswa5) | Prestasi | [ ] | [ ] | [ ] | [ ] | [ ] |
| 19 | Dokumen/sertifikat (di detail prestasi) | Prestasi, Detail | [ ] | [ ] | [ ] | [ ] | [ ] |
| 20 | Catatan verifikasi (di riwayat verifikasi) | Prestasi, Detail | [ ] | [ ] | [ ] | [ ] | [ ] |

Catatan: beberapa penghapusan **sengaja ditolak** untuk menjaga riwayat (UKM yang punya anggota, anggota yang pernah aktif, kegiatan yang punya peserta, catatan terakhir pada keputusan ditolak). Pesan penolakan harus muncul, dan itu dihitung lulus.

## 3. Rekomendasi Lomba

| No | Skenario | Hasil yang diharapkan | Lulus |
|---|---|---|---|
| 1 | mahasiswa4 (Penalaran dan Paduan Suara) membuka Rekomendasi Lomba | Lomba Penalaran dan Seni, tanpa lomba futsal | [ ] |
| 2 | mahasiswa3 (Ketua Futsal) membuka Rekomendasi Lomba | Hanya lomba olahraga | [ ] |
| 3 | Lomba yang tenggatnya sudah lewat | Tidak muncul di rekomendasi | [ ] |

## 4. Validasi Bertingkat

| No | Skenario | Hasil yang diharapkan | Lulus |
|---|---|---|---|
| 1 | mahasiswa5 input prestasi + unggah PDF | Status "Menunggu pemeriksaan pengurus" | [ ] |
| 2 | Unggah berkas `.exe` atau lebih dari 2 MB | Ditolak dengan pesan | [ ] |
| 3 | mahasiswa3 (Ketua Futsal) memeriksa: sesuai | Status "Menunggu validasi dosen" | [ ] |
| 4 | Pengurus memilih revisi tanpa catatan | Ditolak, catatan wajib | [ ] |
| 5 | dosen1 validasi akhir: setujui + publikasi | Status "Disetujui", tampil di halaman publik | [ ] |
| 6 | mahasiswa5 memeriksa prestasinya sendiri | Tidak ada tombol pemeriksaan / 403 | [ ] |
| 7 | dosen2 membuka prestasi UKM Futsal | 403 | [ ] |
| 8 | mahasiswa2 memperbaiki prestasi "perlu revisi" | Kembali ke "Menunggu pemeriksaan pengurus", riwayat bertambah | [ ] |

## 5. Dokumen

| No | Skenario | Hasil yang diharapkan | Lulus |
|---|---|---|---|
| 1 | Unggah, lihat, dan unduh berkas | Berkas terbuka dan terunduh | [ ] |
| 2 | Mahasiswa lain membuka alamat berkas | 403 | [ ] |
| 3 | Hapus berkas terakhir pada prestasi | Ditolak (minimal satu bukti) | [ ] |

## 6. Laporan SKPI

| No | Skenario | Hasil yang diharapkan | Lulus |
|---|---|---|---|
| 1 | Admin membuka Rekap SKPI | Daftar mahasiswa, jumlah kegiatan, lomba, prestasi | [ ] |
| 2 | Filter UKM, periode, status, dan cari nama | Data menyesuaikan filter | [ ] |
| 3 | Unduh CSV lalu buka di Excel | Huruf Indonesia terbaca, kolom lengkap | [ ] |
| 4 | Detail mahasiswa lalu Cetak, Simpan PDF | PDF tanpa menu samping | [ ] |
| 5 | dosen1 membuka Rekap SKPI | Hanya UKM Penalaran dan Futsal | [ ] |
| 6 | mahasiswa4 membuka Rekap Saya | Hanya data dirinya | [ ] |

## 7. Tampilan

| No | Skenario | Lulus |
|---|---|---|
| 1 | Lebar jendela dipersempit (mode HP): menu samping menjadi tombol, tabel bisa digeser | [ ] |
| 2 | Notifikasi sukses dan gagal tampil dan dapat ditutup | [ ] |
| 3 | Modal konfirmasi hapus muncul sebelum data dihapus | [ ] |
| 4 | Halaman error 403 dan 404 berbahasa Indonesia | [ ] |

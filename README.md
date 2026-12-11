# Layanan Online Akademik (BAAK)

Kantor admisi dan akademik versi daring: mahasiswa mengajukan surat dan layanan dari rumah, petugas memproses dengan batas waktu layanan, kaprodi menyetujui, surat terbit dengan QR yang bisa diverifikasi publik.

> Proyek portofolio. Kampus **Universitas Cendekia Nusantara** beserta seluruh nama orang, NIM, nominal, dan dokumen di dalamnya **fiktif**. Fitur dimodelkan dari layanan umum perguruan tinggi di Indonesia, tanpa memakai nama, logo, atau identitas kampus nyata.

![01-home](docs/screenshots/01-home.png)
![10-katalog](docs/screenshots/10-katalog.png)

## Fitur

| Modul | Isi |
| --- | --- |
| **Katalog layanan** | Surat aktif kuliah, pengantar penelitian/magang, legalisir (berbayar per lembar), cuti, pindah prodi, surat keterangan lulus |
| **Formulir dinamis** | Isian berbeda per jenis layanan, lampiran, syarat status mahasiswa |
| **Pembayaran** | Layanan berbayar dilunasi dengan QRIS sebelum diproses |
| **Antrean petugas** | Ambil, teruskan ke kaprodi, tolak, selesaikan; tenggat dihitung hari kerja |
| **Persetujuan kaprodi** | Cuti & pindah prodi butuh persetujuan kaprodi dari prodi yang sama |
| **Surat ber-QR** | Nomor surat otomatis, PDF dengan kode verifikasi 10 karakter, halaman verifikasi publik |
| **Laporan** | Rekap per jenis layanan, ketepatan waktu, pendapatan layanan |
| **Inti bersama** | Login + 2FA, peran & izin yang bisa diubah dari layar, audit log, profil kampus, website publik + pengumuman + sitemap, pencarian cepat Ctrl K, ekspor Excel/PDF |

## Teknologi

PHP 8.3 · Laravel 13 · Livewire 4 · Fortify · spatie/laravel-permission 7 · dompdf · OpenSpout · Tailwind CSS 4 (Vite) · PostgreSQL 16.

**33 test (175 assertion)** lulus di SQLite **dan** PostgreSQL.

## Instalasi (Windows PowerShell)

```powershell
.\install.ps1
```

Pemasang akan: membuat proyek Laravel 13, memasang paket, menyalin kode, **menanyakan kata sandi PostgreSQL lalu membuat database `kampus_layanan` sendiri**, membangun aset, mengisi data contoh, dan menjalankan test.

Nyalakan dengan `php artisan serve --port=8002` (atau `2-NYALAKAN-SEMUA.bat` untuk semua aplikasi), lalu buka **http://localhost:8002**. macOS/Linux: `bash install.sh`.

### Akun contoh (kata sandi semua: `password`)

| Email | Peran |
| --- | --- |
| `mahasiswa@kampus.test` | Mahasiswa |
| `alumni@kampus.test` | Alumni |
| `baak@kampus.test` | Petugas BAAK |
| `kaprodi.si@kampus.test` | Kaprodi SI |
| `rektor@kampus.test` | Pimpinan |
| `admin@kampus.test` | Admin |

## Sebelum dipakai sungguhan

1. Ubah `KAMPUS_DEMO=false` di `.env`, lalu `php artisan migrate:fresh --force` (tanpa data contoh) dan `php artisan kampus:admin` untuk membuat admin pertama.
2. Ganti semua kata sandi contoh; jangan memasukkan data asli ke server demo.
3. Isi profil kampus dan rekening di menu **Profil Kampus**.
4. Untuk QRIS sungguhan isi `PAYMENT_GATEWAY_MODE` dan `MIDTRANS_SERVER_KEY`.
5. Jangan pernah meng-commit berkas `.env`.

## Test

```powershell
php vendor/bin/phpunit
```

Dikembangkan oleh **Daman Sembiring**.

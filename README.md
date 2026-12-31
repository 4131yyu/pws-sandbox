# API Peminjaman Aset Kampus

REST API untuk pengelolaan peminjaman aset kampus (proyektor, kamera, ruang kelas, alat lab). Dibangun dengan **Laravel 13** dan **MySQL/MariaDB**, autentikasi **JWT**, otorisasi via **Gate middleware `can:`**, log setiap request ke `/api` dalam format JSON dengan data sensitif disamarkan, serta dokumentasi API memakai **Scramble** yang dipublikasikan lewat **Postman Documenter**.

Mengelola 12 resource dengan 3 role: `mahasiswa`, `petugas`, dan `admin`.

- Kelas: B
- Repository: https://github.com/4131yyu/uas-pws-24010110085

## Anggota dan Resource

| Peran | Nama | NIM | GitHub | Resource |
|---|---|---|---|---|
| Ketua | Muhammad Abiyyu Salam | 24010110085 | [4131yyu](https://github.com/4131yyu) | R1 `categories`, R2 `assets`, R7 `departments`, R8 `announcements` |
| Anggota 1 | Muhammad Irham Fahrozi Ashar | 24010110090 | [cryslhpro776](https://github.com/cryslhpro776) | R3 `loans`, R4 `loan_items`, R9 `loan_extensions`, R10 `fines` |
| Anggota 2 | Muhammad Aji Haekal Ukasah | 24010110077 | [haekalukasah359-del](https://github.com/haekalukasah359-del) | R5 `locations`, R6 `maintenances`, R11 `vendors`, R12 `feedbacks` |

| Kode | Resource | Kegunaan |
|---|---|---|
| R1 | `categories` | Mengelompokkan aset kampus berdasarkan jenis |
| R2 | `assets` | Data master aset: kode unik, nama, status, soft delete |
| R3 | `loans` | Transaksi pengajuan peminjaman aset beserta alur status |
| R4 | `loan_items` | Detail daftar aset pada setiap pengajuan pinjaman |
| R5 | `locations` | Lokasi penyimpanan/penempatan aset (gedung, lantai, ruangan) |
| R6 | `maintenances` | Laporan kerusakan dan riwayat perawatan/perbaikan aset |
| R7 | `departments` | Data unit kerja pengelola/pemilik aset kampus |
| R8 | `announcements` | Pengumuman layanan peminjaman dan info perawatan aset |
| R9 | `loan_extensions` | Pengajuan perpanjangan tanggal kembali pinjaman |
| R10 | `fines` | Denda keterlambatan atau ganti rugi kerusakan aset |
| R11 | `vendors` | Vendor/teknisi eksternal rekanan perawatan aset |
| R12 | `feedbacks` | Ulasan dan penilaian kondisi aset pasca-kembali |

## Prasyarat

- PHP >= 8.5
- [Composer](https://getcomposer.org)
- MySQL/MariaDB
- Node.js & npm (untuk build aset frontend)
- JWT (`php artisan jwt:secret`)

> Di Windows, bila `composer install` error `ext-sodium`, tambahkan flag `--ignore-platform-req=ext-sodium`.

## Menjalankan dari Hasil Clone

```bash
git clone https://github.com/4131yyu/uas-pws-24010110085.git
cd uas-pws-24010110085

composer install

cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Konfigurasi database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=uas_pws_24010110085
DB_USERNAME=root
DB_PASSWORD=
```

Buat database `uas_pws_24010110085` di MySQL, lalu:

```bash
php artisan migrate --seed   # termasuk akun uji setiap role

npm install
npm run build

php artisan serve           # http://localhost:8000
```

API berjalan di `http://localhost:8000/api/v1`.

## Akun Uji

Terisi otomatis oleh `php artisan migrate --seed` (`database/seeders/DatabaseSeeder.php`).

| Role | Email | Password |
|---|---|---|
| Admin | `admin@kampus.ac.id` | `admin123` |
| Petugas | `petugas@kampus.ac.id` | `petugas123` |
| Mahasiswa | `mahasiswa@kampus.ac.id` | `mahasiswa123` |

Contoh login:

```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"mahasiswa@kampus.ac.id","password":"mahasiswa123"}'
```

## Dokumentasi API

- **Terpublikasi (Postman Documenter):** `[ISI_LINK_POSTMAN]`
  > Isi link setelah publikasi: `php artisan scramble:export`, impor `api.json` ke Postman, ganti contoh respons dengan contoh asli, publikasikan lewat Postman Documenter, lalu cek link di jendela penyamaran.
- **Lokal (Scramble):** buka `http://localhost:8000/docs/api` saat `APP_DEBUG=true`.

## Pengujian

```bash
php artisan test
```

Suite Unit dan Feature berjalan dengan SQLite in-memory (`phpunit.xml`), tanpa perlu database terpisah.

## Hak Akses Singkat

| Role | Ringkasan |
|---|---|
| `mahasiswa` | Melihat katalog aset/kategori/lokasi/unit/pengumuman, mengajukan peminjaman & perpanjangan, membatalkan pengajuan sendiri, menulis feedback |
| `petugas` | Memproses approve/reject/handover/return, mengelola denda, perawatan, pengumuman, melihat vendor |
| `admin` | Akses penuh seluruh data master (termasuk restore aset), vendor, dan laporan `GET /api/reports/loans-summary` |

Detail endpoint dan pembagian hak akses lengkap ada di dokumentasi API.

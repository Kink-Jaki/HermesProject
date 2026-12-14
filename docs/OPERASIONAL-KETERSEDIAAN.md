# Operasional Ketersediaan e-Agenda

Dokumen ini menjelaskan perilaku e-Agenda saat database atau server bermasalah, cara memverifikasi status, dan langkah yang perlu dilakukan operator.

## Ringkasan

e-Agenda memakai React SPA dengan Laravel sebagai API. Halaman utama (`GET /`) menggunakan middleware `web` sehingga membutuhkan session. Secara default session disimpan di database. Jika database mati, request halaman utama dapat gagal sebelum React sempat dirender.

Untuk mengurangi dampak tersebut:

1. Session database otomatis dialihkan ke file saat koneksi database gagal.
2. Frontend tetap dirender, lalu menampilkan status koneksi.
3. API mengembalikan `503` dengan kode `database_unavailable`.
4. Endpoint kesehatan `/up` mengembalikan `503` saat database tidak tersedia.
5. Profil pengguna terakhir disimpan di perangkat agar shell aplikasi tetap tampil ketika server sedang bermasalah.

## Perilaku Session

- `.env` tetap menggunakan `SESSION_DRIVER=database`.
- `AppServiceProvider` mengganti driver runtime menjadi `database_or_file` hanya ketika driver awal adalah `database`.
- Driver `database_or_file` menulis session ke database dan file secara bersamaan.
- Jika database gagal, session dibaca dan ditulis ke file.
- Setelah database pulih, data session dari file dimigrasikan kembali ke database saat session dibaca.
- Kegagalan koneksi ditandai selama 5 menit di `storage/framework/database-health.json`. Marker ini mencegah percobaan koneksi berulang pada setiap request.
- Operasi database yang berhasil akan menghapus marker lebih cepat.

Driver fallback menggunakan direktori `session.files` yang dikonfigurasi Laravel, biasanya `storage/framework/sessions`.

## Endpoint Kesehatan

`GET /up` digunakan oleh frontend dan monitoring.

Respons sehat:

```json
{
  "status": "up"
}
```

Respons database bermasalah:

```json
{
  "status": "down",
  "code": "database_unavailable"
}
```

Status HTTP untuk kondisi database bermasalah adalah `503`.

Endpoint ini hanya memeriksa database. Endpoint tidak dapat merespons jika PHP, web server, atau seluruh proses Laravel mati.

## Status di Antarmuka

- `online`: server dan database dapat dihubungi.
- `database_unavailable`: server merespons, tetapi database tidak tersedia.
- `server_unavailable`: server tidak merespons, timeout, atau gagal dihubungi.
- `offline`: peramban melaporkan tidak ada koneksi internet.
- `checking`: pemeriksaan status sedang berjalan.

Frontend memeriksa status setiap 15 detik saat bermasalah dan setiap 60 detik saat normal. Pemeriksaan juga dilakukan saat tab kembali aktif.

## Perilaku Frontend

- Token dan profil pengguna terakhir disimpan di perangkat.
- Jika API gagal karena jaringan, timeout, `5xx`, atau database, sesi pengguna tidak langsung dihapus.
- Pengguna dengan profil tersimpan tetap melihat shell aplikasi dan banner status.
- Pengguna tanpa profil tersimpan melihat halaman "Sesi Anda belum dapat diverifikasi", bukan halaman login.
- Respons `401` atau `403` tetap mengakhiri sesi dan mengarahkan ke halaman login.
- Halaman login menampilkan halaman ketersediaan jika server tidak dapat memverifikasi sesi.
- Splash screen pada `app.blade.php` mencegah layar kosong saat bundle React lambat dimuat.
- Error boundary menampilkan halaman pemulihan jika React gagal merender.

## Tindakan Operator

### Database tidak tersedia

1. Periksa ketersediaan database dan kredensial koneksi.
2. Periksa `/up` dengan header `Accept: application/json`.
3. Periksa log Laravel dan log database.
4. Setelah database pulih, marker kesehatan akan dibersihkan otomatis atau dapat dihapus manual:
   `storage/framework/database-health.json`
5. Pastikan direktori `storage/framework/sessions` dapat ditulis oleh proses PHP.

### Server atau PHP mati total

Frontend tidak dapat dirender karena seluruh HTML awal berasal dari Laravel. Pada kondisi ini:

- Pastikan web server, PHP-FPM, dan proses Laravel berjalan.
- Gunakan load balancer atau health check eksternal untuk mengarahkan lalu lintas ke instance sehat.
- Halaman statis terpisah di luar aplikasi dapat disiapkan jika institusi membutuhkan fallback saat total outage, tetapi bukan bagian dari implementasi ini.

Contoh konfigurasi reverse proxy (file `maintenance.html` harus disediakan operator secara terpisah):

```nginx
error_page 502 503 504 /maintenance.html;

location = /maintenance.html {
    internal;
    root /var/www/e-agenda/public;
}
```

```apache
ErrorDocument 502 /maintenance.html
ErrorDocument 503 /maintenance.html
ErrorDocument 504 /maintenance.html
```

### Vite atau aset frontend bermasalah

- Untuk produksi, jalankan `npm run build`.
- Pastikan `public/hot` tidak ada di produksi.
- Jika muncul error "Unable to locate file in Vite manifest", build ulang aset.

## Batasan

- Fallback session file bersifat lokal per server. Pada deployment multi-instance tanpa sticky session, gunakan penyimpanan session bersama (misalnya Redis atau network storage) agar session konsisten.
- Fallback file tidak menggantikan database sebagai sumber data. Data aplikasi tetap tidak dapat dimuat saat database mati.
- Endpoint `/up` bersifat publik. Jika diperlukan, batasi aksesnya di reverse proxy atau monitoring internal.
- Frontend tidak memakai service worker, sehingga tidak ada mode offline penuh.
- Penghapusan `public/hot` wajib dilakukan untuk deployment produksi.

## Checklist Deployment

1. Jalankan `npm run build`.
2. Hapus `public/hot`.
3. Pastikan `storage/framework` dan `storage/framework/sessions` dapat ditulis.
4. Pastikan tabel `sessions` tersedia jika database digunakan.
5. Jalankan `php artisan config:cache` dan `php artisan route:cache` bila strategi deployment memakai cache konfigurasi.
6. Verifikasi `GET /up` mengembalikan `200` saat normal.
7. Verifikasi `GET /` tetap dapat dirender saat koneksi database diputus.
8. Pastikan monitoring memeriksa status `503` dari `/up`.

## Verifikasi Pengujian

```bash
php artisan test --compact --filter=SystemAvailabilityTest
php artisan test --compact --filter=DatabaseHealthTest
php artisan test --compact --filter=DatabaseOrFileSessionHandlerTest
```

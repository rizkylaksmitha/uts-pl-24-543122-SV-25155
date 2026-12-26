# Rencana Pengerjaan: Pendaftaran Peserta Event

Setiap langkah menjadi satu commit, dikerjakan berurutan. Acceptance criteria
(AC) merujuk ke PRD.md.

## Langkah 1: Bentuk data
- **Isi:** erd.md, migrasi tabel `registrations`, model `Registration`, dan
  relasinya pada `Event`.
- **Selesai jika:** `php artisan test` tetap hijau untuk tes yang sudah ada,
  karena setiap tes menjalankan seluruh migrasi.
- **Commit:** `feat(db): langkah 1 - tabel registrations dan erd`

## Langkah 2: Kontrak API
- **Isi:** openapi.yaml berisi endpoint fitur ini beserta kode sukses dan
  kode error-nya.
- **Selesai jika:** `npx @redocly/cli lint openapi.yaml` menyatakan valid.
- **Commit:** `docs(api): langkah 2 - kontrak openapi pendaftaran`

## Langkah 3: Tes lebih dulu
- **Isi:** PendaftaranTest.php dengan satu tes untuk setiap AC 1 sampai 4.
- **Selesai jika:** keempat tes tersebut merah karena fiturnya belum ada.
- **Commit:** `test: langkah 3 - tes acceptance criteria pendaftaran`

## Langkah 4: Kode backend
- **Isi:** endpoint daftar event publik, endpoint pendaftaran, dan penolakan
  hapus event yang memiliki pendaftar.
- **Selesai jika:** seluruh tes hijau tanpa mengubah berkas tes dari langkah 3.
- **Commit:** `feat(api): langkah 4 - endpoint pendaftaran peserta`

## Langkah 5: Halaman frontend
- **Isi:** halaman publik /daftar untuk peserta dan jumlah pendaftar pada
  dashboard admin.
- **Selesai jika:** aplikasi berjalan lewat docker compose, dan peserta dapat
  mendaftar dari http://localhost:8080/daftar tanpa login.
- **Commit:** `feat(web): langkah 5 - halaman pendaftaran peserta`
# PRD: Pendaftaran Peserta Event

## Masalah
Setiap event di MyEvent memiliki kuota, tetapi angka itu hanya pajangan. Tidak
ada cara untuk mendaftar, sehingga panitia tidak tahu berapa kursi yang sudah
terisi dan kapan event sudah penuh.

## Penggunanya siapa
- **Peserta**: melihat daftar event dan mendaftar sendiri tanpa login, cukup
  dengan nama dan email.
- **Admin**: melihat jumlah pendaftar setiap event di dashboard yang sudah ada.

## Out of scope
- Akun dan login untuk peserta.
- Pembayaran tiket. Harga hanya ditampilkan.
- Pembatalan pendaftaran dan daftar tunggu.
- Email konfirmasi.
- Halaman berisi daftar nama peserta untuk admin.

## Acceptance criteria
1. **Kuota.** Pada event berkuota 2, pendaftar ke-1 dan ke-2 diterima (201),
   pendaftar ke-3 ditolak (422).
2. **Email ganda.** Email yang sudah terdaftar pada suatu event ditolak (422)
   jika mendaftar lagi ke event yang sama, walaupun huruf besar-kecilnya
   berbeda. Email itu tetap diterima (201) pada event lain.
3. **Penutupan H-1 (aturan bisnis).** Hari terakhir mendaftar adalah sehari
   sebelum acara. Untuk acara tanggal 10, pendaftaran tanggal 9 pukul 23.59 WIB
   diterima (201), sedangkan tanggal 10 pukul 00.00 WIB ditolak (422).
4. **Event berpendaftar tidak bisa dihapus.** Jika admin menghapus event yang
   sudah memiliki pendaftar, permintaan ditolak (409) dan event tetap ada.
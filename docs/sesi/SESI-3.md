# Papan Sesi 3: Peran, Izin, dan Kewenangan atas Objek

**Integrator Sesi 2:** Hawari
**Integrator Sesi 3:** Angelo

## Sasaran

Kode aplikasi hanya mengenal izin; peran hanyalah kumpulan izin yang diberi nama (LP-2). Kewenangan atas objek dijawab dengan kueri berlingkup (404) atau Policy (403 DITOLAK).

## Jendela A: Kontrak

| Kode | Isi | Status |
|---|---|---|
| Pembuka | Papan sesi 3 dan pembaruan CODEOWNERS | Papan sesi dibuat pada PR penutup |
| A1 | Peran, izin, middleware izin, matriks otorisasi | Selesai |
| A2 | PengelolaPeran, state factory per peran | Selesai |

## Jendela B: Implementasi

| Kode | Isi | Status |
|---|---|---|
| B1 | Peran pendaftar, /saya, pintu admin peran | Selesai |
| B2 | Ingatan izin, penjaga pintu peran | Selesai |
| B3 | Izin toko dan produk, moderasi oleh admin | Selesai |
| B4 | Izin keranjang, aturan status pesanan | Selesai |
| B5 | Izin dompet, buku besar untuk staf | Selesai |
| Penutup | Uji izin menganggur, papan sesi, tempat penegakan aturan | Selesai |

## Matriks izin per peran

| Izin | pembeli | penjual | admin | keuangan | auditor |
|---|:-:|:-:|:-:|:-:|:-:|
| keranjang.kelola | v | | | | |
| toko.buka | v | | | | |
| produk.kelola | | v | | | |
| dompet.lihat | | v | | | |
| toko.moderasi | | | v | | |
| peran.kelola | | | v | | |
| buku-besar.lihat | | | | v | v |

## Endpoint Sesi 3

API memiliki 33 rute: 7 publik dan 26 terlindung. Dari 26 itu, 19 menyebut sebuah izin dan 7 terbuka bagi siapa pun yang sudah masuk.

| Izin | Rute |
|---|---|
| peran.kelola | GET /admin/pengguna; PUT, DELETE /admin/pengguna/{id}/peran/{peran} (sesi segar) |
| toko.buka | POST /toko-saya |
| produk.kelola | empat rute /toko-saya/produk |
| toko.moderasi | GET /admin/toko; POST /admin/toko/{id}/setujui dan /tangguhkan (sesi segar) |
| keranjang.kelola | empat rute /keranjang |
| dompet.lihat | GET /dompet, GET /dompet/mutasi |
| buku-besar.lihat | GET /buku-besar/dompet, GET /buku-besar/dompet/{id}/mutasi (sesi segar) |

## Catatan penutup Sesi 3

**Status akhir:** seluruh PR jendela A dan B berstatus Merged, `main` hijau (241 uji, 879 asersi), buku besar seimbang. Uji manual Langkah 11 dijalankan terhadap server sungguhan. Tag `sesi-3` dipasang pada commit merge PR penutup.

**Kendala:**
- PR pembuka tidak dibuat; papan sesi ini baru dibuat pada PR penutup.

**Titipan untuk integrator berikutnya (Sesi 4):**
- `AturanTransisi` sudah teruji tetapi belum dipakai sampai tabel pesanan lahir.
- Pesanan milik orang lain dijawab 404, bukan 403.
- `UPDATE` bersyarat belum cukup untuk stok dan saldo.
- Persetujuan toko dan perubahan peran belum masuk log audit.

## Rekap kontribusi

Diisi setelah tag `sesi-3` terpasang, dari keluaran `scripts/rekap-sesi.sh 3`.

# Peta Skema Basis Data Lapak

## Tabel dan Domain
- D1 Identitas | Bambang | pengguna, sesi, alamat
- D2 Toko dan Katalog | Bagas | toko, kategori, produk
- D3 Keranjang dan Pesanan | Rani | keranjang, butir_keranjang, checkout, pesanan, butir_pesanan
- D4 Pembayaran dan Saldo | Dimas | dompet, mutasi_saldo, pembayaran
- D5 Sesi 5 / Sistem | Sekar | kunci_idempotensi

## Urutan kunci baris

Berlaku sejak Sesi 4. Transaksi yang mengunci lebih dari satu baris mengambil kuncinya menurut urutan di bawah ini. Sebuah transaksi boleh melompati anak tangga, tetapi tidak pernah naik kembali.

| Urut | Baris | Dikunci oleh |
|---|---|---|
| 1 | pengguna, lalu alamat miliknya | BukuAlamat |
| 2 | keranjang, lalu butir_keranjang | LayananCheckout |
| 3 | checkout | GembokCheckout |
| 4 | pembayaran | LayananPembayaran |
| 5 | pesanan | MesinStatusPesanan |
| 6 | produk, urut nomor menaik | PenjagaStok |
| 7 | dompet, urut nomor menaik | BukuBesar |

Middleware idempoten mencatat kuncinya sebelum anak tangga pertama. Catatan itu baris baru, dan tidak ada transaksi yang memintanya setelah memegang kunci dari tabel di atas.

Tiga aturan menyertainya:
1. Kunci hanya diambil di dalam DB::transaction(). Di luar transaksi, kunci lepas begitu pernyataannya selesai.
2. Kunci dulu, baca kemudian. Data yang menjadi dasar keputusan dibaca dengan lockForUpdate() setelah kunci induknya didapat. Pada MySQL, SELECT biasa di dalam transaksi melihat potret lama, bukan keadaan terkini.
3. Tidak ada panggilan ke layanan luar dan tidak ada pekerjaan lama di dalam transaksi. Selama transaksi terbuka, pembeli lain menunggu di depan baris yang dikuncinya.
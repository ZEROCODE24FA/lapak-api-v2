# Papan Sesi 4 - Keamanan Transaksi

## Sasaran Sesi
Mahasiswa mampu merancang dan menerapkan transaksi basis data yang tetap benar ketika dipanggil serentak, diulang, atau dipalsukan, serta membuktikannya dengan pengujian otomatis pada mesin basis data MySQL.

## Tujuh Keputusan Rancangan
1. **Checkout Atomik (LP-7)**: Satu checkout menghasilkan satu pesanan per toko dan tepat satu pembayaran dalam satu transaksi basis data[cite: 4].
2. **Kunci Baris (SELECT FOR UPDATE)**: Mencegah rebutan stok dan kondisi balapan dengan urutan kunci baris yang disepakati bersama[cite: 5].
3. **Idempotensi (LP-11)**: Middleware idempoten mencatat header `Idempotency-Key` dan menyimpannya dalam transaksi yang sama dengan efek bisnisnya[cite: 7].
4. **Perintah Relatif Stok (LP-4)**: Penyesuaian stok oleh penjual menggunakan selisih (+/-), bukan nilai mutlak dari layar yang mungkin usang[cite: 7, 8].
5. **Webhook Bertanda Tangan**: Pelunasan pembayaran hanya sah lewat kabar bertanda tangan HMAC-SHA256 dari gerbang pembayaran[cite: 8].
6. **Pembatalan Otomatis (LP-10)**: Pesanan yang tidak dibayar dalam batas waktu 24 jam dibatalkan dan stoknya dikembalikan[cite: 9].
7. **Pengujian Balapan**: Membuktikan ketahanan sistem terhadap proses serentak sungguhan pada MySQL[cite: 9].

## Urutan Merge PR Sesi 4
- PR #34: Pembuka Sesi 4 (Integrator)[cite: 12]
- PR #35: Kontrak Idempotensi & Uji Balapan (Sekar)[cite: 12]
- PR #36: Kontrak Alamat & Penjaga Transaksi (Bambang)[cite: 12]
- PR #37: Kontrak Penjaga Stok (Bagas)[cite: 12]
- PR #38: Kontrak Pesanan & Mesin Status (Rani)[cite: 12]
- PR #39: Kontrak Pembayaran (Dimas)[cite: 12]
- PR #40: Buku Alamat (Bambang)[cite: 12]
- PR #41: Checkout Atomik (Rani)[cite: 12]
- PR #42: Kunci Stok & Penyesuaian Stok (Bagas)[cite: 12]
- PR #43: Webhook Pembayaran (Dimas)[cite: 12]
- PR #44: Uji Balapan & CI MySQL (Sekar)[cite: 12]
- PR #45: Perbaikan Urutan Kunci (Rani)[cite: 12]
- PR #46: Penutup Sesi 4 (Integrator)[cite: 12]
# Papan Sesi 5 — Escrow, Saldo, Audit, dan Rilis

Titik berangkat: tag `sesi-4`. Integrator sesi ini: Sekar.

## Sasaran

- Menyelesaikan perjalanan uang: escrow dilepas kepada penjual atau dikembalikan kepada pembeli,
  lalu dicairkan ke rekening dengan persetujuan orang kedua.
- Mencatat setiap tindakan yang menyentuh uang, stok, atau kewenangan pada log audit berantai hash.
- Merilis `v1.0.0` yang dapat dipasang orang lain dan dinaikkan dari `sesi-4` tanpa kehilangan data.

## Jawaban atas titipan Sesi 4

| Titipan | Jawaban Sesi 5 |
|---|---|
| Webhook pelunasan untuk tagihan kedaluwarsa dijawab 409, padahal uang sudah diterima gerbang | Dibukukan masuk ke escrow lalu langsung dikembalikan; tagihan berstatus dikembalikan; pesanan tetap batal. Webhook dijawab 200. |
| Dana belum pernah keluar dari escrow | `LayananDana`: lepas kepada penjual (dengan komisi) atau kembali kepada pembeli. |
| Pembatalan otomatis mengunci dengan urutan berbeda dari checkout | Seluruh akibat perubahan status ditulis satu kali di `LayananPesanan`. |

## Tujuh keputusan rancangan

1. Seluruh akibat perubahan status berada di satu layanan, `LayananPesanan`; controller dan penjadwal hanya memanggilnya.
2. Dana dilepas tepat satu kali: pintu `terima()` di bawah gembok, ditambah penolakan pelepasan kedua di `LayananDana`.
3. Komisi dihitung saat dana dilepas, dari konfigurasi pada saat itu (pembekuan tarif adalah Latihan 1).
4. Pencairan memindahkan uang ke dompet penahan saat diajukan; keputusan staf hanya menentukan ke mana uang itu pergi.
5. Aturan dua orang (pengaju bukan penyetuju) dijaga di `LayananPencairan`, bukan di controller atau Policy.
6. Jejak audit ditulis di dalam transaksi yang sama dengan tindakannya; rahasia dan nomor rekening tidak dicatat.
7. Log audit berantai hash dengan kepala rantai terkunci; kunci sesi lama yang muncul lagi mencabut sesinya dan dicatat.

## Dua peninjau

Setiap PR memerlukan dua persetujuan. Peninjau pertama menjalankan cabangnya; peninjau kedua membaca
selisihnya dengan satu pertanyaan: adakah akibat tindakan ini yang ditulis di luar pintu tunggalnya,
atau yang tidak berjejak?

| PR | Unggahan | Penulis | Peninjau |
|---|---|---|---|
| #47 | Pembuka | Sekar | Bambang, Bagas |
| #48 | A1 Log audit | Sekar | Bambang, Bagas |
| #49 | A2 Dana dan pencairan | Dimas | Sekar, Bambang |
| #50 | A3 Layanan pesanan | Rani | Dimas, Sekar |
| #51 | B1 Jejak identitas | Bambang | Bagas, Rani |
| #52 | B2 Pesanan toko | Bagas | Rani, Dimas |
| #53 | B3 Tindakan pembeli | Rani | Dimas, Sekar |
| #54 | B4 Pencairan | Dimas | Sekar, Bambang |
| #55 | B5 Rantai audit | Sekar | Bambang, Bagas |
| #56 | Rilis | Sekar | Bambang, Bagas |
| #57 | P1 Jejak stok | Bagas | Rani, Dimas |
| #58 | Catatan perubahan | Bambang | Bagas, Rani |

## Urutan: jendela A (kontrak)

| Langkah | Unggahan | Pelaku | Syarat |
|---|---|---|---|
| 2 | A1 Log audit | Sekar | PR pembuka masuk |
| 3 | A2 Dana dan pencairan | Dimas | PR pembuka masuk; paralel dengan A1 |
| 4 | A3 Layanan pesanan | Rani | A1 dan A2 masuk |

## Urutan: jendela B (implementasi)

Lima PR berangkat dari `main` yang sama setelah A3 masuk. Tenggat merge: H+4.

| Langkah | Unggahan | Pemilik |
|---|---|---|
| 5 | B1 Kunci lama dan jejak identitas | Bambang |
| 6 | B2 Pintu penjual dan jejak moderasi | Bagas |
| 7 | B3 Terima, batal, penyelesaian otomatis | Rani |
| 8 | B4 Pembayaran terlambat, pencairan, invarian keenam | Dimas |
| 9 | B5 Kepala rantai, verifikasi, pintu auditor | Sekar |
| 10 | Merge jendela B | Semua, dipimpin Sekar |

## Urutan: jendela rilis

| Hari | Langkah | Pelaku |
|---|---|---|
| H+5 | 11 Kandidat rilis, verifikasi klon baru, naik versi, perbaikan temuan | Sekar, lalu semua |
| H+5 | 12 Menjalankan alur sesi pada kandidat kedua | Sekar, disaksikan semua |
| H+6 | 13 Catatan perubahan, PR rilis, tag `v1.0.0` dan `sesi-5` | Bambang, Sekar, lalu semua |

## Temuan kandidat

1. **Jejak audit penyesuaian stok (`v1.0.0-rc.1` -> `v1.0.0-rc.2`):** Perubahan stok manual melalui pintu penjual belum mencatat peristiwa `stok.disesuaikan` ke log audit; telah diperbaiki sebelum rilis final.
2. **Jejak pencabutan sesi & kelonggaran validasi input (`v1.0.0-rc.2`):** Pencabutan sesi telah ditambahkan ke pencatat audit (`sesi.dicabut`), sedangkan pembatasan panjang minimal alasan pembatalan pesanan dan penyaringan daftar peristiwa pada parameter kueri audit dicatat sebagai perbaikan lanjutan pasca-kandidat.

## Batasan yang diketahui

1. Pelunasan pembayaran menggunakan perintah simulasi dan *webhook* lokal, belum terhubung ke gerbang pembayaran (*payment gateway*) produksi.
2. Persetujuan pencairan dana bersifat administratif pada sistem, belum terintegrasi transfer bank otomatis (*disbursement API*).
3. Tugas penyelesaian pesanan otomatis dan pemangkasan kunci idempotensi bergantung pada penjadwal tugas (*cron*) server.
4. Jangkar verifikasi rantai audit masih dicatat dan disimpan secara eksternal oleh pengelola server.
5. Bukti pengiriman pesanan disimpan sebagai metadata nomor resi teks, belum mendukung unggahan berkas biner ke penyimpanan objek.
6. Tarif komisi platform bersifat tunggal sebesar 5% dari subtotal produk, belum mendukung skema komisi per kategori atau per toko.
7. Alur pengembalian dana (*refund*) hanya berlaku untuk pembatalan sebelum pengiriman dan pembayaran kedaluwarsa, belum mencakup retur barang pasca-terima.
8. Notifikasi transaksi dan keamanan sesi tercatat pada basis data/log aplikasi, belum terhubung ke layanan pengiriman surel (SMTP) atau *push notification*.

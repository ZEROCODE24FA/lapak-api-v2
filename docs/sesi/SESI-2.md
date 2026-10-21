# Papan Sesi 2: Identitas dan Session dengan Kunci

**Integrator Sesi 1:** Afilin
**Integrator Sesi 2:** Hawari

## Jendela A: Kontrak

| Kode | Isi | Status |
|---|---|---|
| Pembuka | Papan sesi 2 dan pembaruan CODEOWNERS | Belum |
| A1 | Format kunci, tabel sesi, penerbit, pemeriksa | Belum |
| A2 | Guard sesi, sesi segar, pembatas laju, alat bantu uji | Belum |
| A3 | Penanda kepemilikan, GET /toko-saya | Belum |
| A4 | Pemilah butir, GET /keranjang | Belum |
| A5 | GET /dompet | Belum |

## Jendela B: Implementasi

| Kode | Isi | Status |
|---|---|---|
| B1 | Masuk, keluar, daftar sesi, cabut, konfirmasi | Belum |
| B2 | Uji rute terlindung, pangkas sesi, header baku | Belum |
| B3 | Buka toko, kelola produk | Belum |
| B4 | Ubah isi keranjang, LP-5 | Belum |
| B5 | Riwayat mutasi, seeder contoh | Belum |
| Penutup | Papan sesi, tempat penegakan aturan | Belum |

## Catatan penutup Sesi 2

**Status akhir:** 12 PR berstatus Merged, `main` hijau, tag `sesi-2` terpasang.

**Kendala:**
- Konflik pada `config/lapak.php` saat rebase Windows A diselesaikan dengan mempertahankan kedua kurung penutup blok.

**Titipan untuk integrator berikutnya (Rani):**
- Siapa pun yang masuk masih boleh membuka toko; batasi dengan peran dan Policy di Sesi 3.
- Kunci sesi perlu dirotasi saat peran berubah (`PenerbitSesi::rotasi` sudah tersedia).
- Daftar `RUTE_PUBLIK` pada `RuteTerlindungTest` hanya boleh berubah lewat PR yang ditinjau Sekar.
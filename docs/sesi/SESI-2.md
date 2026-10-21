# Papan Sesi 1: Fondasi Tim dan Repositori

**Integrator Sesi 1:** isi nama integrator
**Integrator Sesi 2:** isi nama integrator berikutnya

## Jendela B: implementasi

| Kode | Isi | Status |
|------|-----|--------|
| B1 | Penanganan galat, health, dan gerbang CI | Selesai (Merged) |
| B2 | Registrasi pengguna | BELUM ADA DI main |
| B3 | Katalog publik | Selesai (Merged) |
| B4 | Keranjang dan simulasi belanja | Selesai (Merged) |
| B5 | Buku besar dan pemeriksaannya | Selesai (Merged) |

## Catatan penutup Sesi 1

**Kendala:**
- Berkas .env, vendor/, dan log sempat terlacak Git sehingga git pull ditolak. Dibersihkan lewat PR "bersihkan .env, vendor, cache, dan log dari Git".
- Konflik merge pada database/seeders/DatabaseSeeder.php saat Langkah 18.
- Pesan validasi bawaan masih berbahasa Inggris (Latihan Mandiri 1).

**Titipan untuk integrator berikutnya:**
- Kolom "Ditegakkan di" masih "Sebagian" untuk LP-3, LP-4, LP-6, LP-7, LP-8. Lengkapi saat checkout dan pesanan dibangun.
- Penjaga buku besar hanya di tingkat model. MutasiSaldo::query()->update() lolos (Latihan Mandiri 7).
- Latihan Mandiri 1 sampai 6 wajib selesai sebelum Sesi 2.
- Salin papan ini menjadi docs/sesi/SESI-2.md dan perbarui .github/CODEOWNERS.

## Catatan penutup Sesi 1

**Status akhir:** 12 PR berstatus Merged, `main` hijau, tag `sesi-1` terpasang.

**Kendala:**
- Konflik merge pada `database/seeders/DatabaseSeeder.php` saat Langkah 18 (dua cabang menambah baris pada daftar `$this->call([...])`).
- Pesan validasi bawaan masih berbahasa Inggris (Latihan Mandiri 1).

**Titipan untuk integrator berikutnya (Bagas):**
- Kolom "Ditegakkan di" masih "Sebagian" untuk LP-3, LP-4, LP-6, LP-7, LP-8. Lengkapi saat checkout dan pesanan dibangun.
- Penjaga buku besar hanya di tingkat model. `MutasiSaldo::query()->update()` lolos (Latihan Mandiri 7).
- Latihan Mandiri 1 sampai 6 wajib selesai sebelum Sesi 2.
- Salin kerangka papan ini menjadi `docs/sesi/SESI-2.md` dan perbarui `.github/CODEOWNERS`.

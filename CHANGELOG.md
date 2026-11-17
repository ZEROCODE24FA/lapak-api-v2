# Catatan Perubahan

Semua perubahan penting pada proyek ini dicatat dalam berkas ini.

## [1.0.0] - 2026-11-17

Rilis pertama yang lengkap: sebuah pesanan dapat berjalan dari keranjang sampai uangnya tiba di rekening penjual, dan setiap langkah yang menyentuh uang, stok, atau kewenangan meninggalkan jejak.

### Ditambahkan

- Pintu penjual atas pesanan tokonya: daftar, rincian, kemas, kirim dengan nomor resi, dan batal (`/toko-saya/pesanan`). Izin baru `pesanan.proses`. (#59)
- Pintu pembeli setelah checkout: konfirmasi terima, batal satu pesanan yang sudah dibayar, dan batal seluruh checkout yang belum dibayar. (#60)
- Dana dilepas dari escrow ke penjual saat pesanan diterima, dipotong komisi 5% dari subtotal produk (LP-8, LP-12). Pesanan yang dikirim lebih dari 3 hari diselesaikan otomatis oleh `lapak:selesaikan-otomatis`. (#60, #61)
- Dompet penjual, pengajuan pencairan dana (`POST /dompet/pencairan`), serta persetujuan dan penolakan oleh staf keuangan (`/keuangan/pencairan`). (#61)
- Log audit berantai hash (`log_audit`) dan pintu pemeriksaan auditor (`/audit`, `/audit/rantai`). (#55, #62)
- Pemeriksaan integritas buku besar (`lapak:periksa-buku`) dan rantai audit (`lapak:verifikasi-audit`). (#61, #62)
- Pencatatan jejak penyesuaian stok (`stok.disesuaikan`) pada log audit. (#66)

### Diubah

- **Memutus kompatibilitas.** Kunci sesi yang sudah digantikan lewat `POST /sesi/konfirmasi` lalu dipakai lagi kini MENCABUT sesi itu, termasuk kunci barunya. Klien wajib mengganti kunci simpanannya begitu menerima jawaban konfirmasi. (#58)
- **Memutus kompatibilitas.** `POST /masuk` menolak `surel` yang tidak berbentuk surel dengan 422. Sebelumnya dijawab 401 seperti kredensial salah. (#58)
- **Memutus kompatibilitas.** Webhook pembayaran untuk tagihan yang sudah kedaluwarsa atau dibatalkan kini dijawab 200 dengan `hasil: dikembalikan`, bukan 409. Uangnya dibukukan masuk lalu dikembalikan. (#61)
- `lapak:periksa-buku` memeriksa enam invarian: yang keenam mengikat dompet `pencairan` ke pengajuan yang masih menunggu. (#61)
- Pembatalan otomatis kini berjalan lewat pintu yang sama dengan pembatalan oleh pembeli dan ikut tercatat pada log audit. (#57, #60)

### Keamanan

- Pemakaian ulang kunci sesi lama terdeteksi dan dicatat sebagai `sesi.kunci_lama_dipakai`. (#58)
- Pencabutan sesi tercatat pada log audit sebagai `sesi.dicabut`. (#64)
- Percobaan masuk yang gagal dicatat beserta surel yang dicoba. Kata sandi yang dicoba tidak pernah dicatat. (#58)
- Alamat kirim pembeli baru terlihat oleh penjual setelah pesanannya dibayar. (#59)

### Bagi pengelola server

Urutan naik dari `sesi-4`:

1. `php artisan migrate --force`
2. `php artisan db:seed --class=PeranIzinSeeder --force`. Tanpa langkah ini empat izin baru belum ada di basis data dan seluruh pintu barunya menjawab 403.
3. `php artisan lapak:periksa-buku` dan `php artisan lapak:verifikasi-audit`. Simpan jangkar yang dicetak perintah kedua di luar basis data.
4. Pastikan penjadwal berjalan. Tiga tugas baru: `lapak:selesaikan-otomatis` setiap jam, `lapak:pangkas-idempotensi` dan `lapak:verifikasi-audit` setiap dini hari.

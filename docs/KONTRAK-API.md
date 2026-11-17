# Kontrak Respons API

Seluruh endpoint API pada proyek ini wajib mengembalikan format JSON terpusat.

## 1. Respons Sukses

```json
{
  "status": "success",
  "pesan": "Pesan keberhasilan transaksi/data",
  "data": {
    "id": 1,
    "nama": "Contoh Data"
  }
}
```
## 2. Respons Sukses dengan Paginasi
```json
{
  "status": "success",
  "pesan": "Berhasil mengambil daftar data",
  "data": [],
  "meta": {
    "halaman_saat_ini": 1,
    "total_halaman": 5,
    "total_data": 50,
    "per_halaman": 10
  }
}
```

## 3. Respons Galat (Error)
```json
{
  "status": "error",
  "kode_galat": "NAMA_KODE_GALAT",
  "pesan": "Penjelasan galat yang ramah pengguna",
  "detail": null
}
```
## Otorisasi

- Kewenangan ditentukan izin yang melekat pada peran, bukan nama peran (LP-2). Satu akun boleh
  memegang beberapa peran; izinnya adalah gabungan izin seluruh perannya.
- Rute terlindung menyebut paling banyak satu izin: `->middleware('izin:<nama>')`. Bila dua peran
  membutuhkan pintu yang sama, keduanya diberi izin yang sama. Rute tidak pernah menyebut nama peran.
- Setiap rute terlindung memiliki tepat satu baris pada `tests/Feature/Sistem/matriks/<domain>.php`.
  Rute yang terbuka bagi siapa pun yang sudah masuk ditulis `'*'`, tidak dibiarkan tanpa baris.
- Urutan pemeriksaan selalu sama: kunci sah (401), memegang izin (403 `DITOLAK`), sesi segar bila
  rutenya menuntut (403 `LP-15`). Baru setelah ketiganya lolos, masukan divalidasi dan objek dicari.
  Orang yang tidak berwenang karenanya menerima 403 yang sama untuk nomor yang ada dan yang tidak ada.
- Pertanyaan "objek yang ini boleh?" dijawab di dalam controller: kueri berlingkup (objek milik
  orang lain dijawab 404) atau Policy (403 `DITOLAK`). Lihat `docs/domain/` untuk pilihan tiap domain.
- Badan 403 `DITOLAK` selalu sama dan tidak menyebut izin apa yang kurang.
- `GET /saya` menyertakan `pengguna.peran` dan `izin`. Klien memakainya untuk menata tampilan saja;
  server memutuskan ulang pada setiap permintaan.
- Peran hanya berubah lewat `App\Services\PengelolaPeran`. Setiap perubahan mencabut seluruh sesi
  akun itu. Klien yang tiba-tiba menerima 401 mengarahkan penggunanya masuk ulang.

| Peran | Izin |
| --- | --- |
| `pembeli` | `keranjang.kelola`, `toko.buka` |
| `penjual` | `produk.kelola`, `dompet.lihat` |
| `admin` | `toko.moderasi`, `peran.kelola` |
| `keuangan` | `buku-besar.lihat` |
| `auditor` | `buku-besar.lihat` |

Tabel di atas disalin dari `App\Enums\NamaPeran::izinBawaan()`, satu-satunya tempat pemetaan ini
ditulis. `PeranIzinSeeder` menyalinnya ke basis data. Tidak ada peran yang memegang seluruh izin.

## Idempotensi

- Setiap permintaan yang mengubah uang atau stok wajib membawa header `Idempotency-Key` (LP-11): 16 sampai 64 huruf, angka, garis bawah, atau tanda hubung. UUID memenuhi syarat ini.
- Klien membuat SATU kunci untuk satu niat, misalnya satu kali menekan tombol bayar, dan memakai kunci yang sama setiap kali mengulang permintaan itu karena jaringan putus atau batas waktu habis.
- Permintaan pertama yang berhasil (2xx) dicatat bersama responsnya. Pengulangan dengan kunci dan badan yang sama menerima respons yang sama, ditandai header `Idempotency-Replayed: true`, dan tidak berefek lagi.
- Permintaan yang gagal tidak meninggalkan catatan. Setelah sebabnya dibetulkan, kunci yang sama boleh dipakai lagi.
- Kunci yang sama dengan badan yang berbeda dijawab 422 `LP-11`. Kunci berlaku per pengguna.
- Catatan kunci dan seluruh perubahan data berada dalam satu transaksi basis data. Rute yang memasang `idempoten` karenanya tidak boleh memanggil layanan luar di dalam controller-nya.

## Log audit (Sesi 5)

Log audit mencatat tindakan yang mengubah uang, stok, atau kewenangan, ditambah percobaan masuk
(LP-17). Hanya `PencatatAudit` yang menulisnya; daftar peristiwa hanya ada di `PeristiwaAudit`.

## Log audit (LP-17): pintu auditor

Log audit hanya dapat dibaca lewat API. Tidak ada rute yang menulis: log bertambah lewat tindakan
yang dicatatnya, tidak pernah lewat pintu ini.

Syarat kedua rute: izin `audit.lihat` (hanya peran auditor; staf keuangan dan admin ditolak) dan
sesi segar (LP-15).

| Metode dan alamat | Izin | Keterangan |
|---|---|---|
| `GET /api/v1/audit` | `audit.lihat` | Daftar jejak, terbaru lebih dulu. Dapat disaring dengan `peristiwa`, `sasaran`, dan `pelaku_id`; halaman lewat `halaman`. |
| `GET /api/v1/audit/rantai` | `audit.lihat` | Panjang dan hash ujung rantai saat ini, beserta jangkarnya. |

Satu jejak pada `GET /audit`:

```json
{
  "id": 24,
  "peristiwa": "masuk.gagal",
  "pelaku_id": null,
  "sasaran": "pengguna:8",
  "rincian": { "alasan": "uji_balapan" },
  "dicatat_pada": "2026-11-16T03:45:00+00:00",
  "hash": "ca694b92…",
  "hash_sebelumnya": "e0b1…"
}
```

`GET /audit/rantai`:

```json
{
  "data": {
    "jumlah": 24,
    "hash_terakhir": "ca694b92…",
    "jangkar": "24:ca694b92…"
  }
}
```

Jangkar berbentuk `<jumlah>:<hash 64 huruf>`. Simpan jangkar di luar basis data, misalnya pada
berita acara rilis. Pemeriksaan penuh dijalankan lewat
`php artisan lapak:verifikasi-audit [--jangkar=<jumlah>:<hash>]` dan terjadwal setiap pukul 03:45.
Rantai yang dihitung ulang seluruhnya hanya ketahuan bila jangkar lama diberikan.

| Status | Kode | Sebab |
|---|---|---|
| 401 | | Belum masuk |
| 403 | `DITOLAK` | Tidak memegang izin `audit.lihat` |
| 403 | `LP-15` | Sesi tidak segar |
| 422 | | Saringan tidak sah |

### Kontrak bagi domain yang mencatat

```php
$pencatat->catat(PeristiwaAudit $peristiwa, ?Pengguna $pelaku = null, ?string $sasaran = null, array $rincian = []): LogAudit
```

- Dipanggil DI DALAM transaksi yang sama dengan tindakannya, dan sebagai langkah TERAKHIR.
- `pelaku` null bila pelakunya sistem atau gerbang pembayaran.
- `sasaran` memakai pengenal yang dikenal manusia: `pesanan:LPK-20261027-000412`, bukan `pesanan:17`.
- `rincian` hanya berisi teks, bilangan bulat, boolean, null, dan larik. Pecahan ditolak.
- Kunci `kata_sandi`, `kunci`, `hash_kunci`, `rahasia`, dan `tanda_tangan` ditolak di tingkat mana pun.
- Nomor rekening dan data pribadi lain tidak dicatat.

### Pintu baca (dikerjakan pada Langkah 9)

`GET /audit` dan `GET /audit/rantai`, izin `audit.lihat`, sesi segar. Tidak ada pintu tulis di bawah
`/audit`.

## Pencairan Dana dan Webhook Terlambat (Sesi 5)

- `GET /api/v1/dompet/pencairan` — Daftar pengajuan pencairan milik penjual (`pencairan.ajukan`).
- `POST /api/v1/dompet/pencairan` — Mengajukan pencairan saldo minimal Rp 50.000 (`pencairan.ajukan`, wajib `sesi.segar`, batas laju transaksi, dan `Idempotency-Key`). Saldo langsung dipindahkan ke dompet penahan `pencairan`.
- `GET /api/v1/keuangan/pencairan` — Daftar pengajuan pencairan untuk staf keuangan (`pencairan.setujui`, wajib `sesi.segar`).
- `POST /api/v1/keuangan/pencairan/{kode}/setujui` — Menyetujui pencairan dan memindahkan dana dari `pencairan` ke `eksternal` (`pencairan.setujui`, wajib `sesi.segar`, `Idempotency-Key`, dan penyetuju harus berbeda dari pengaju).
- `POST /api/v1/keuangan/pencairan/{kode}/tolak` — Menolak pencairan dan mengembalikan dana dari `pencairan` ke dompet penjual (`pencairan.setujui`, wajib `sesi.segar`, `Idempotency-Key`, dan penolak harus berbeda dari pengaju).
- `POST /api/v1/webhook/pembayaran` — Bila tagihan sudah berstatus `kedaluwarsa` atau `dibatalkan`, pembayaran terlambat tetap dibukukan masuk ke `escrow` lalu langsung dikembalikan ke `eksternal`, status tagihan menjadi `dikembalikan`, dan gerbang dijawab `200` dengan `hasil: "dikembalikan"`.
---

## Tabel Izin Tiap Peran

| Peran | Izin Utama | Pintu API yang Dapat Diakses | Keterangan |
| :--- | :--- | :--- | :--- |
| **Pembeli** | *(kepemilikan objek)* | `/keranjang/*`, `/checkout`, `/pesanan/*`, `/alamat/*` | Hanya dapat melihat, membayar, menerima, dan membatalkan pesanan miliknya sendiri. |
| **Penjual** | `produk.kelola`, `stok.sesuaikan`, `pesanan.proses`, `pencairan.ajukan` | `/toko-saya/produk/*`, `/toko-saya/pesanan/*`, `/dompet/*` | Hanya dapat memproses pesanan milik tokonya dan mengajukan pencairan dari saldo dompet sendiri. |
| **Keuangan** | `pencairan.setujui` | `/keuangan/pencairan`, `/keuangan/pencairan/{kode}/setujui`, `/keuangan/pencairan/{kode}/tolak` | Mewajibkan konfirmasi ulang kata sandi (`LP-15`) sebelum menyetujui atau menolak pencairan. |
| **Auditor** | `audit.baca` | `/audit`, `/audit/rantai` | Akses baca-saja (*read-only*) terhadap log audit berantai hash; wajib konfirmasi ulang kata sandi (`LP-15`). |
| **Admin / Moderator** | `toko.moderasi` | `/admin/toko/{slug}/tangguhkan`, `/admin/toko/{slug}/aktifkan` | Menangguhkan atau mengaktifkan kembali toko disertai alasan moderasi berjejak. |

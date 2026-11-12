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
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
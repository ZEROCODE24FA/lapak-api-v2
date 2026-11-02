# Tempat Penegakan Aturan Bisnis

| Kode | Ditegakkan di |
| :--- | :--- |
| **LP-2** | `NamaPeran::izinBawaan`, `PemeriksaIzin`, middleware `izin`, `PengelolaPeran`, `MatriksOtorisasiTest` |
| **LP-3** | `unique` pada `toko.pemilik_id`, izin `toko.buka`, `ModerasiToko`, `TokoPolicy` |
| **LP-5** | Sebagian: `PenyusunBelanja::pilah`, `LayananKeranjang::aturButir` |
| **LP-6** | Sebagian: `SimulasiBelanjaRequest`, `PenyusunBelanja`, `LayananKeranjang::lihat` |
| **LP-10** | Sebagian: `App\Domain\Pesanan\AturanTransisi`; belum dipakai sampai tabel pesanan lahir |
| **LP-14** | `KunciSesi`, `PenerbitSesi`, `Sesi::scopeBerlaku`, `lapak:pangkas-sesi` |
| **LP-15** | Sebagian: `SesiSegar`, `SesiController::konfirmasi`; dipakai pada cabut sesi, riwayat mutasi, perubahan peran, keputusan moderasi, dan buku besar |

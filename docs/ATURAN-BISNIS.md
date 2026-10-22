# Tempat Penegakan Aturan Bisnis

| Kode | Ditegakkan di |
| :--- | :--- |
| **LP-3** | Sebagian: `unique` pada `toko.pemilik_id`, `TokoSayaController::store` |
| **LP-5** | Sebagian: `PenyusunBelanja::pilah`, `LayananKeranjang::aturButir` |
| **LP-6** | Sebagian: `SimulasiBelanjaRequest`, `PenyusunBelanja`, `LayananKeranjang::lihat` |
| **LP-14** | `KunciSesi`, `PenerbitSesi`, `Sesi::scopeBerlaku`, `lapak:pangkas-sesi` |
| **LP-15** | Sebagian: `SesiSegar`, `SesiController::konfirmasi`; dipakai pada cabut sesi dan riwayat mutasi |
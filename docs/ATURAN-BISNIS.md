# Tempat Penegakan Aturan Bisnis

| Kode | Ditegakkan di |
| :--- | :--- |
| **LP-2** | `NamaPeran::izinBawaan`, `PemeriksaIzin`, middleware `izin`, `PengelolaPeran`, `MatriksOtorisasiTest` |
| **LP-3** | `unique` pada `toko.pemilik_id`, izin `toko.buka`, `ModerasiToko`, `TokoPolicy` |
| **LP-5** | `PenyusunBelanja::pilah`, `LayananKeranjang::aturButir` |
| **LP-6** | `SimulasiBelanjaRequest`, `PenyusunBelanja`, `LayananKeranjang::lihat` |
| **LP-8** | `PenghitungBelanja`, `LayananDana::komisi` dan `lepaskan`; skenario `terima-serempak` |
| **LP-10** | `AturanTransisi`, `MesinStatusPesanan`, `LayananPesanan`, `PembatalanOtomatis`; skenario `batal-saat-checkout` dan `batal-lawan-kirim` |
| **LP-11** | Middleware `idempoten`, `RuteIdempotenTest` dengan daftar per domain, `lapak:pangkas-idempotensi`; skenario `kunci-ganda` |
| **LP-12** | `LayananPembayaran::terima`, `LayananDana`, `LayananPesanan::terima`, `PenyelesaianOtomatis`; skenario `webhook-ganda` dan `terima-serempak` |
| **LP-13** | `BukuBesar`, `MutasiSaldo::booted`, `lapak:periksa-buku` dengan enam invarian |
| **LP-14** | `KunciSesi`, `PenerbitSesi`, `Sesi::scopeBerlaku`, `lapak:pangkas-sesi`, `PemeriksaSesi::periksaKunciLama` |
| **LP-15** | `SesiSegar`, `SesiController::konfirmasi`; dipakai pada cabut sesi, riwayat mutasi, perubahan peran, keputusan moderasi, buku besar, pencairan, dan log audit |
| **LP-16** | `LayananPencairan`, izin `pencairan.ajukan` dan `pencairan.setujui`; skenario `pencairan-ganda` dan `putusan-ganda` |
| **LP-17** | `PencatatAudit`, `RantaiHash`, `LogAudit::booted`, `PemeriksaRantaiAudit`, `lapak:verifikasi-audit`, `PeristiwaTerpakaiTest`, uji arsitektur; skenario `audit-serempak` |

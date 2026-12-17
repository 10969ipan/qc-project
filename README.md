![QC Apps Cover](docs/images/cover-login.png)

# Quality Control (QC) Checksheet System

**QC Apps** adalah aplikasi web untuk mendigitalisasi dan memantau proses Quality Control di lingkungan manufaktur—mulai dari pemeriksaan barang masuk, pengecekan proses produksi, pengujian kualitas, pengelolaan alat ukur, sampai pencatatan keluhan pelanggan dan evaluasi kerja tim QC.

Sistem ini menghubungkan kerja tim inspeksi di lapangan dengan proses review dan persetujuan berjenjang oleh atasan dalam satu platform terpusat yang mendukung multi-plant. Data yang masuk langsung tervalidasi sehingga membantu mengurangi kesalahan input, mempermudah pelacakan data produksi, dan mempercepat pembuatan laporan.

Setiap data yang sudah disetujui dapat dipantau secara *real-time* melalui dashboard maupun layar monitoring, serta langsung siap diekspor ke format Excel dan PDF resmi.

**Teknologi:** PHP `^8.2`, **Laravel 12**, MySQL, Bootstrap 4, jQuery, DataTables, SweetAlert2, serta dukungan ekspor Excel/PDF dan QR Code.

## Fitur Utama

1. **Master Data Item.** Pengelolaan data item dan kategori produk untuk beberapa plant, lengkap dengan acuan standar pemeriksaan (PDF) yang bisa langsung dilihat saat proses inspeksi.
2. **Checksheet Inspector.** Pencatatan hasil inspeksi harian untuk berbagai tahap—mulai dari barang masuk (*Incoming*), proses produksi (*In-Process & Finishing*), hingga barang siap kirim (*Outgoing*)—dengan perhitungan otomatis jumlah OK/NG dan tindak lanjut jika ditemukan ketidaksesuaian.
3. **Data List Claim.** Pencatatan dan pemantauan daftar keluhan pelanggan beserta rekap jumlah klaim dan PPM.
4. **Kakotora.** Dokumentasi riwayat masalah kualitas (*lesson learned*) beserta langkah pencegahannya sebagai referensi tim.
5. **Kalibrasi.** Pengelolaan daftar alat ukur, jadwal kalibrasi, serta hasil verifikasi kelayakan alat secara berkala.
6. **Performance Test.** Pencatatan hasil pengujian kualitas dan ketahanan produk (*aktual* maupun *trial*) beserta status kelulusannya.

## Menu & Fitur Tambahan

- **Dashboard & TV Monitoring.** Ringkasan data inspeksi, grafik temuan, serta tampilan monitoring *real-time* untuk layar informasi produksi.
- **Audit & Kepatuhan Tim.** Pemantauan kepatuhan kerja operator dan audit standar kerja inspector (*Leveling Inspector*), lengkap dengan catatan perbaikan dan bukti foto hingga verifikasi selesai.
- **Verifikasi QR Code.** Pemindaian QR Code per box (melalui kamera maupun scanner) untuk membantu memastikan kesesuaian item dan mencegah pencatatan ganda.
- **Balance Lot.** Pencatatan sisa part antar-lot agar hasil pemeriksaan dan target packing tetap sinkron.
- **Penelusuran Lot Produksi.** Fitur penelusuran cepat untuk melihat keterkaitan data dalam satu nomor lot (hasil checksheet, sisa part, hasil uji, dan verifikasi QR) dalam satu tampilan.
- **Approval Berjenjang & Pelaporan.** Persetujuan bertahap sesuai peran pengguna (satuan maupun massal), serta ekspor data ke Excel, PDF, dan dokumen cetak resmi.
- **Pengaturan & Administrasi.** Pengelolaan data plant, akun pengguna, hak akses menu, konfigurasi umum, dan log aktivitas.

## Use Case Diagram

```mermaid
flowchart LR
  subgraph Aktor["Peran Pengguna"]
    OP["Inspector / Operator"]
    LD["Leader / Karu / Kashift"]
    SPV["Supervisor / Manager"]
    ADM["Admin"]
  end

  subgraph Proses["Fitur Utama"]
    UC1["Kelola Master Data Item"]
    UC2["Input Checksheet Inspector"]
    UC3["Kelola Data List Claim"]
    UC4["Catat & Pantau Kakotora"]
    UC5["Kelola Kalibrasi Alat"]
    UC6["Input Performance Test"]
  end

  OP --> UC2
  OP --> UC6

  LD --> UC2
  LD --> UC4

  SPV --> UC2
  SPV --> UC3
  SPV --> UC4
  SPV --> UC5
  SPV --> UC6

  ADM --> UC1
  ADM --> UC3
  ADM --> UC5
```

## Prasyarat

- **Lingkungan Server:** PHP `^8.2`, Composer, dan database MySQL.
- **Web Server Lokal:** Laragon, Apache/Nginx, atau server bawaan Laravel (`php artisan serve`).
- **Scan QR via Kamera (Opsional):** browser memerlukan akses `HTTPS` atau `localhost`; jika menggunakan perangkat tanpa kamera, tetap bisa memakai scanner barcode/QR eksternal.

## Alur Sistem

```mermaid
flowchart LR
  UI["Antarmuka Web / QR Scanner"] --> APP["Sistem QC (Validasi & Hak Akses)"]
  APP --> DB[("Database MySQL")]
  APP --> OUT["Dashboard, Approval, & Laporan Excel / PDF"]
```

Secara garis besar, seluruh data input dari pengguna atau scanner divalidasi terlebih dahulu sesuai hak akses masing-masing peran, disimpan ke database, lalu diproses untuk kebutuhan approval berjenjang, monitoring dashboard, hingga ekspor laporan resmi.

## Branch Git & Pengecekan Kode

- **Alur Branch:** pengembangan harian dilakukan di `Production-7.0`, sedangkan `main` disinkronkan dari `Production-7.0`.
- **Pengecekan Mandiri** sebelum commit:

```bash
php scripts/qa-check.php <daftar-file-yang-diubah>
```

## Dokumentasi Lainnya

Panduan teknis dan dokumentasi modul tersedia di folder [`docs/`](docs/):

- [`docs/RULE.md`](docs/RULE.md) — Aturan pengembangan proyek
- [`docs/DESAIN_&_LAYOUT.md`](docs/DESAIN_&_LAYOUT.md) — Pedoman desain antarmuka
- [`docs/optimization_guide.md`](docs/optimization_guide.md) — Panduan optimasi performa
- [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md) — Referensi endpoint API

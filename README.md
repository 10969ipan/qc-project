![QC Apps Cover](docs/images/cover-login.png)

# Quality Control (QC) Checksheet System

**QC Apps** adalah sistem informasi Quality Control terintegrasi berbasis web yang mengelola seluruh alur kendali mutu di lingkungan manufaktur—mulai dari pemeriksaan barang masuk (*Incoming*), pengecekan proses produksi (*In-Process & Finishing*), pengujian kualitas di laboratorium (*Performance Test & Cross Cut*), kontrol kalibrasi & verifikasi alat ukur, hingga penanganan keluhan pelanggan (*Data List Claim*) dan dokumentasi *Kakotora*.

Sistem ini menghubungkan aktivitas harian operator dan inspector di lapangan dengan pengawasan berjenjang oleh Leader/Karu, Kashift, Supervisor, hingga Manager dalam satu platform terpusat lintas plant (*Karawang* dan *Jakarta*). Data yang masuk langsung divalidasi di setiap tahap—termasuk dukungan scan QR Code per box, pencatatan saldo sisa part antar-lot (*Balance Part*), serta pemantauan kepatuhan dan leveling kerja inspector—sehingga membantu mengurangi kesalahan input dan mempercepat penelusuran riwayat lot saat dibutuhkan.

Seluruh hasil inspeksi dan pengujian yang sudah disetujui tersedia langsung untuk dipantau secara *real-time* di Dashboard maupun *TV Live Monitoring*, serta siap diekspor ke laporan Excel dan PDF resmi lengkap dengan tanda tangan digital.

**Stack:** PHP `^8.2`, **Laravel 12**, MySQL, Blade + Bootstrap 4 (SB Admin 2), jQuery, DataTables, SweetAlert2, `laravel/sanctum`, `barryvdh/laravel-dompdf`, `setasign/fpdi`, `phpoffice/phpspreadsheet`, dan `chillerlan/php-qrcode`.

## Fitur Utama

1. **Master Data Item.** Pengelolaan *Data Item* dan *Kategori* per plant (*Karawang* & *Jakarta*), lengkap dengan kode part, kode SAP, dan standar PDF part yang tampil sebagai acuan saat inspeksi.
2. **Checksheet Inspector.** Pencatatan inspeksi harian untuk *Incoming* (*Part, Material, Sub-Part, Chemical*), *Outgoing Export*, *Sub Assy*, *In-Process*, *First Piece Approval (FPA)*, *Sortir*, *Plating*, *Painting*, *Double Tape*, *Cross Cut Plating*, *Cross Cut Painting*, serta *Dandory Quality* (otomatis menghitung `Total Check = OK + NG` dan wajib isi *Next Process* saat NG).
3. **Data List Claim.** Pengelolaan *List Claim* serta *Input PPM dan Total Claim* pelanggan pada menu Quality Assurance.
4. **Kakotora.** Pencatatan histori masalah (*lesson learned*) beserta langkah pencegahannya sebagai referensi tim QC.
5. **Kalibrasi.** Pengelolaan *Jadwal Kalibrasi*, *Hasil Verifikasi*, dan *Daftar Alat* (termasuk jadwal, hasil verifikasi, dan daftar alat pada menu *Verifikasi Alat*).
6. **Performance Test.** Pencatatan hasil uji *Durability / Standard Performance Test* (*Aktual* & *Trial*) yang mencakup uji *Thickness*, *Corrodkote*, *CASS*, *Salt Spray*, dan *Porecount*.

## Menu & Fitur Tambahan

- **Dashboard & Monitoring TV.** Ringkasan statistik inspeksi, defect, serta tampilan *TV Live Monitoring* secara real-time.
- **Audit & Kepatuhan.** Mencakup *Kepatuhan Operator* (jadwal audit, cek kepatuhan, master item) dan *Leveling Inspector* (audit kerja inspector per meja/bagian, foto bukti perbaikan NG, verifikasi, hingga rekap approval siap cetak).
- **Verifikasi QR Code Beruntun.** Scan QR box beruntun lewat kamera maupun scanner hardware pada modul Plating (box ke-2 dst. terkunci otomatis ke lot aktif dengan cek duplikat lintas modul).
- **Balance Lot (*Balance Part*).** Pencatatan sisa part tanggung antar-lot yang otomatis digabungkan (FIFO) ke lot berikutnya dengan penanda `+` agar hitungan cek dan target packing tetap cocok.
- **Production Lot Traceability.** Penelusuran riwayat satu nomor lot produksi di modul Plating dalam satu tampilan (Checksheet Manual, *Balance Part*, *Performance Test*, *Cross Cut Plating*, dan daftar box QR).
- **Approval Berjenjang & Ekspor Laporan.** Alur persetujuan per peran (*Karu/Kashift → SPV → Asst. Manager → Manager → Admin*), *bulk approve*, serta ekspor Excel, PDF, dan cetak dokumen resmi bertanda tangan digital.
- **Pengaturan & Administrasi.** Manajemen *Plant*, *User*, hak akses dinamis per role/menu, Konfigurasi Umum (termasuk pengaturan tampilan data Aktual/Trial pada Traceability), serta *Activity Log*.

## Use Case Diagram

```mermaid
flowchart LR
  subgraph Aktor["Peran Pengguna"]
    OP["Inspector / Operator"]
    LD["Leader / Karu / Kashift"]
    SPV["SPV / Asst. Mgr / Mgr"]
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

- **Runtime:** PHP `^8.2` (ekstensi `gd`, `mbstring`, `pdo_mysql`, `zip`), Composer, dan MySQL.
- **Web Server Lokal:** Laragon, Nginx/Apache, atau server bawaan Laravel (`php artisan serve`).
- **Kamera Scan QR (Opsional):** browser butuh koneksi aman (`HTTPS` atau `localhost`) supaya kamera bisa dipakai; kalau di PC tanpa kamera, bisa tetap pakai scanner barcode/QR hardware.

## Cara Install di Lokal

> **Penting:** Jangan pernah simpan file `.env`, password database, API key, atau data produksi asli ke dalam repository Git.

```bash
# 1. Clone repo
git clone <url-repository>
cd qc-project

# 2. Install package PHP
composer install

# 3. Copy file environment & generate key
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan `APP_URL`), lalu jalankan migrasi:

```bash
php artisan migrate
```

Jalankan server lokal (atau arahkan virtual host Laragon ke folder `public/`):

```bash
php artisan serve
```

## Arsitektur Singkat

```mermaid
flowchart LR
  UI["Browser / QR Scanner (Blade + JS Eksternal)"] --> R["Routes & Middleware (Auth, Plant, Role/Menu)"]
  R --> FR["FormRequest Validation (Rules, Identitas QR, Anti-Duplikat)"]
  FR --> C["Controller (Orchestration & Pre-computation)"]
  C --> S["Service Layer (Checksheet, Balance FIFO, Traceability, Approval)"]
  S --> DB[("MySQL Database")]
  S --> C
  C --> OUT["JSON Response / View / Export PDF & Excel"]
  OUT --> UI
```

Setiap request dari browser atau scanner masuk lewat middleware autentikasi, plant, dan hak akses menu, lalu dicek validasinya di `FormRequest`. Controller tidak menjalankan query berat langsung—semuanya diserahkan ke folder *Service* (`app/Services/`) yang mengurus transaksi database, approval, ekspor dokumen, pemotongan saldo *Balance Part* secara atomik, dan pengecekan QR duplikat lintas modul tanpa query N+1. Semua script frontend ditaruh terpisah di `public/js/`.

## Branch Git, Tes & QA

- **Alur Branch:** kerja harian dilakukan di `Production-7.0`, sedangkan `main` dipakai untuk menyamakan versi rilis stabil dari `Production-7.0`.
- **Cek QA Mandiri** sebelum commit (menjalankan Larastan/PHPStan untuk file PHP, cek sintaks JS, dan cek kompilasi Blade):

```bash
php scripts/qa-check.php <daftar-file-yang-diubah>
```

## Catatan & Batasan

- **Kamera browser:** scan QR lewat kamera hanya jalan di `HTTPS` atau `localhost` karena aturan keamanan browser.
- **Format QR standar:** verifikasi QR memakai format 5 segmen (`Part|Supplier|Qty|UniqueID|SAP`) atau format khusus `CBT-` 6 segmen.
- **Batas antrean QR:** daftar lot terbuka otomatis menampilkan checksheet manual maksimal 24 jam terakhir supaya pilihan lot tetap ringkas dan cepat.
- **Aturan kode UI:** tidak boleh menanam `<script>` JavaScript langsung di file `.blade.php`.

## Dokumentasi Lainnya

Panduan teknis, standar tampilan, dan detail modul bisa dilihat di folder [`docs/`](docs/):

- [`docs/RULE.md`](docs/RULE.md) — Aturan arsitektur & gaya pesan commit
- [`docs/DESAIN_&_LAYOUT.md`](docs/DESAIN_&_LAYOUT.md) — Pedoman desain tabel, modal, dan layout
- [`docs/optimization_guide.md`](docs/optimization_guide.md) — Panduan optimasi query & performa
- [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md) — Daftar endpoint API
- Dokumentasi & PRD tiap modul di folder [`docs/`](docs/)

# PRD: Painting Balance Part & Traceability Part Sisa Lintas Lot

---

## 1. Dokumen Kontrol & Ringkasan

| Parameter | Keterangan |
| :--- | :--- |
| **Nama Fitur** | Painting Balance Part & Traceability Part Sisa Lintas Lot |
| **Modul Terkait** | 1. Checksheet Outgoing Painting (`painting.index`, `painting.create`, `painting.edit`, Dokumen `GeneralSetting::getDocHeader('painting', ...)`)<br>2. Traceability No Lot Painting (perluasan `LotTraceabilityService` & `lot-trace.js`)<br>3. *(Opsional Fase Lanjutan)* Integrasi Cross Cut Painting (`cross_cut_painting_checksheets`) |
| **Acuan Arsitektur & Pola** | [PRD_PLATING_BALANCE_PART.md](file:///d:/laragon/www/qc-project/docs/PRD_PLATING_BALANCE_PART.md), [documentation_painting_checksheet.md](file:///d:/laragon/www/qc-project/docs/documentation_painting_checksheet.md), [optimization_guide.md](file:///d:/laragon/www/qc-project/docs/optimization_guide.md), [RULE.md](file:///d:/laragon/www/qc-project/docs/RULE.md), [ui-standardization.md](file:///d:/laragon/www/qc-project/.agents/rules/ui-standardization.md) |
| **Lingkup Plant** | Multi-Plant (`plant_id` dinamis — mendukung Plant Karawang & Jakarta, sesuai arsitektur `PaintingChecksheet`) |
| **Target Role** | Inspector / Operator QC, Karu QC / Kashift QC, Supervisor, Asst. Manager, Manager, Admin |
| **Status Dokumen** | **Draft Review — Menunggu Konfirmasi User** |

---

## 2. Latar Belakang Masalah & Perbedaan Teknis Painting vs Plating

### 2.1 Masalah Operasional
Pada proses Outgoing Painting, jumlah part OK hasil pemeriksaan dalam satu lot sering tidak genap 1 kemasan/box standar (misal total `215 pcs`, sementara kemasan fisik hanya memuat `200 pcs`). Sisa `15 pcs` tersebut disimpan di penyimpanan sementara (*balance part*) untuk kemudian digabungkan ke pengiriman/lot baru berikutnya pada item part yang sama.

Tanpa pencatatan terstruktur dan traceability di sistem:
1. Saldo sisa mudah selisih saat operator salah catat atau lupa memotong stok lama ketika digabungkan ke lot baru.
2. Pelacakan asal lot dari part sisa yang ikut dikirim bersama lot baru sulit ditelusuri kembali (*trace back*) saat ada temuan kualitas atau klaim.

### 2.2 Perbedaan Karakteristik Painting vs Plating
Berdasarkan kondisi aktual skema database dan kode di modul Plating serta Painting, beberapa perbedaan berikut harus ditangani sejak tahap desain:

| Aspek | Modul Plating (Sudah Berjalan) | Modul Painting (Rencana Implementasi) |
| :--- | :--- | :--- |
| **Format `no_lot`** | Murni numerik (`regex:/^\d+$/`). | **Alfanumerik** (contoh aktual di database: `F09PIPIT26AA`). Di [StorePaintingChecksheetRequest.php](file:///d:/laragon/www/qc-project/app/Http/Requests/StorePaintingChecksheetRequest.php) saat ini masih `nullable\|string`. |
| **Lingkup Plant** | Terkunci khusus Karawang (`restrictToKarawang`). | **Multi-Plant** (`plant_id` per plant Karawang / Jakarta). Query saldo dan log wajib dipisahkan per `plant_id`. |
| **Bahasa UI** | Halaman index & modal memakai Bahasa Inggris. | Halaman `painting` memakai **Bahasa Indonesia** (*Tanggal / Shift / No Lot*, *Cetak*, *Hasil Verifikasi*), kecuali pesan alert tetap Bahasa Indonesia standar aplikasi. |
| **Modul Uji Terkait** | Terhubung ke *Performance Test (Durability)* + *Cross Cut Plating* (`cross_cut_checksheets` sudah punya `no_lot`). | Memiliki *Cross Cut Painting* (`cross_cut_painting_checksheets`), namun **saat ini belum memiliki kolom `no_lot`** (baru ada `production_datetime` dan `production_shift`). |
| **Mode Lanjutan Lot** | Sudah ada kolom `continued_from_id` + `plating-lot-guard.js`. | Kolom `continued_from_id` belum ada pada `painting_checksheets` (dibahas di bagian Keputusan Desain Terbuka). |

> [!IMPORTANT]
> Dokumen ini sudah langsung mengadopsi seluruh penyempurnaan bisnis dan bug-fix produksi yang ditemukan saat implementasi modul Plating Balance Part:
> 1. **1 Saldo Aktif Terbaru per Item Part** (`SUPERSEDED` otomatis saat ada input/koreksi baru).
> 2. **`Balance Qty` tidak terpaku pada `total_ok`** karena `total_ok` adalah hasil cek murni inspector, sedangkan `Balance Qty` adalah aktual sisa fisik di penyimpanan.
> 3. **Status Terhubung (Traceability) yang Akurat**: checksheet yang baru sekadar menyimpan part sisa tanpa dipakai lot lain atau modul uji lain tidak ditandai sebagai *Connected*.

---

## 3. User Persona & Matriks Hak Akses

| Role | Simpan Part Sisa & Gabung di Form Create | Input Saldo Awal Manual | Koreksi Inline Qty / Hapus (`0`) | Cetak Balance Part | Akses Modal Traceability |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Inspector / Operator QC** | Ya (Mode Manual) | Tidak | Tidak | Ya | Ya (Read-only) |
| **Karu QC / Kashift QC** | Ya (Mode Manual) | Ya | Ya (tercatat di Logs) | Ya | Ya |
| **Supervisor / Asst. Mgr / Mgr** | Ya (Mode Manual) | Ya | Ya (tercatat di Logs) | Ya | Ya (Penuh) |
| **Admin** | Ya | Ya | Ya (Penuh) | Ya | Ya (Penuh) |

---

## 4. Desain Skema Database & Indexing (7 Pilar Optimalisasi)

Sesuai [optimization_guide.md](file:///d:/laragon/www/qc-project/docs/optimization_guide.md), seluruh lookup menggunakan B-Tree composite index SARGable tanpa `JOIN` berantai saat merender halaman `painting.index` dan tanpa query ke tabel log saat membuka menu utama.

### 4.1 Tabel `painting_part_balances` (Master Saldo Aktif & Riwayat Lot Sisa)

| Kolom | Tipe Data | Null | Keterangan |
| :--- | :--- | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | No | Primary key. |
| `plant_id` | `CHAR(36)` | No | FK/ID Plant pemilik saldo (Karawang / Jakarta). |
| `item_id` | `CHAR(36)` | No | FK ke `items.id`. |
| `source_checksheet_id` | `BIGINT UNSIGNED` | Yes | FK ke `painting_checksheets.id` penghasil sisa (`NULL` jika input manual). |
| `painting_date` | `DATE` | No | Tanggal produksi painting lot asal. |
| `painting_shift` | `VARCHAR(10)` | No | Shift produksi painting (`1`, `2`, `3`). |
| `no_lot` | `VARCHAR(100)` | No | Nomor lot painting alfanumerik (disimpan `trim` & konsisten). |
| `injection_date` | `DATE` | Yes | Disalin dari lot asal untuk kelengkapan jejak hulu. |
| `injection_shift` | `VARCHAR(10)` | Yes | Shift injection lot asal. |
| `qty_awal_sisa` | `INT UNSIGNED` | No | Jumlah awal part sisa saat masuk ke saldo. |
| `qty_sisa` | `INT UNSIGNED` | No | Saldo aktual aktif yang masih tersedia di penyimpanan. |
| `status` | `VARCHAR(15)` | No | `'OPEN'`, `'COMPLETED'`, atau `'VOID'`. |
| `remarks` | `VARCHAR(255)` | Yes | Keterangan opsional (misal alasan cut-off manual atau koreksi). |
| `created_by` | `BIGINT UNSIGNED` | Yes | ID user pembuat saldo. |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Timestamp standar Laravel. |

**Composite Indexes:**
- `idx_pnpb_open_item (plant_id, status, item_id, updated_at, id)` — lookup cepat saldo `OPEN` terbaru per part pada dropdown Form Create & Modal Balance.
- `idx_pnpb_lot_trace (plant_id, painting_date, painting_shift, no_lot)` — lookup SARGable saat membuka modal Traceability.
- `idx_pnpb_source_cs (source_checksheet_id)` — lookup relasi checksheet asal saat edit, delete, maupun cetak.

### 4.2 Tabel `painting_balance_usages` (Jembatan Traceability Hulu <-> Hilir)
Identitas lot asal didenormalisasi ringan agar modal Traceability dapat menarik rantai sumber dan penyaluran dalam **1x single-index query**.

| Kolom | Tipe Data | Null | Keterangan |
| :--- | :--- | :---: | :--- |
| `id` | `BIGINT UNSIGNED` | No | Primary key. |
| `balance_id` | `BIGINT UNSIGNED` | No | FK ke `painting_part_balances.id`. |
| `source_checksheet_id` | `BIGINT UNSIGNED` | Yes | Denormalisasi dari `balance.source_checksheet_id`. |
| `source_no_lot` | `VARCHAR(100)` | No | Denormalisasi No Lot asal. |
| `source_painting_date` | `DATE` | No | Denormalisasi tanggal painting lot asal. |
| `source_painting_shift` | `VARCHAR(10)` | No | Denormalisasi shift painting lot asal. |
| `target_checksheet_id` | `BIGINT UNSIGNED` | No | FK ke `painting_checksheets.id` (Lot Baru pemakai sisa). |
| `qty_used` | `INT UNSIGNED` | No | Qty part sisa (pcs) yang digabungkan ke Lot Baru. |
| `qty_before` | `INT UNSIGNED` | No | Snapshot `qty_sisa` sebelum pemotongan. |
| `qty_after` | `INT UNSIGNED` | No | Snapshot `qty_sisa` sesudah pemotongan. |
| `created_by` | `BIGINT UNSIGNED` | Yes | ID user yang menyimpan checksheet Lot Baru. |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Timestamp standar Laravel. |

**Composite Indexes:**
- `idx_pnpbu_target (target_checksheet_id)` — mengambil daftar sumber sisa (`upstream_balances`) milik suatu Lot Baru.
- `idx_pnpbu_balance (balance_id, target_checksheet_id)` — mengambil daftar Lot Baru penerima (`downstream_usages`) dari suatu Lot Sisa.
- `idx_pnpbu_source (source_checksheet_id)` — batch check `WHERE source_checksheet_id IN (...)` pada halaman Index.

### 4.3 Tabel `painting_part_balance_logs` (Audit Trail Mutasi Stok)
Kolom `item_name`, `part_number`, `user_name`, dan identitas lot disimpan langsung (denormalisasi) agar tab **Balance Part Logs** tidak perlu `JOIN` dan tetap ringan hingga ribuan baris.

| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Primary key. |
| `balance_id` | `BIGINT UNSIGNED` (`NULL`) | Referensi `painting_part_balances.id`. |
| `plant_id` | `CHAR(36)` | ID Plant terkait. |
| `user_id` | `BIGINT UNSIGNED` (`NULL`) | FK ke `users.id` (null on delete). |
| `user_name` | `VARCHAR(255)` | Nama user pelaku perubahan. |
| `item_name`, `part_number` | `VARCHAR(255)` | Snapshot identitas item saat mutasi terjadi. |
| `painting_date`, `painting_shift`, `no_lot` | `DATE`, `VARCHAR` | Snapshot lot produksi Painting. |
| `action_type` | `VARCHAR(25)` | `IN_CHECK`, `IN_MANUAL`, `OUT_USED`, `RESTORE_DELETE`, `ADJUST_MANUAL`, `SUPERSEDED`, `VOID`. |
| `qty_before`, `qty_change`, `qty_after` | `INT` | Snapshot saldo sebelum, delta perubahan, dan saldo akhir. |
| `description` | `TEXT` (`NULL`) | Keterangan mutasi & catatan manual. |
| `created_at`, `updated_at` | `TIMESTAMP` | Timestamp pencatatan. |

**Composite Indexes:**
- `idx_pnpbl_plant_created (plant_id, created_at, id)` — mendukung `ORDER BY created_at DESC, id DESC` tanpa *filesort*.
- `idx_pnpbl_balance (balance_id)` — audit per record balance.

### 4.4 Kolom Snapshot pada `painting_checksheets`
Menambahkan 2 kolom integer ringan agar [painting/index.blade.php](file:///d:/laragon/www/qc-project/resources/views/painting/index.blade.php) tidak menjalankan subquery agregasi:
- `qty_from_balance` (`INT UNSIGNED DEFAULT 0`): total pcs Balance Part dari lot sebelumnya yang digabungkan ke checksheet ini.
- `qty_leftover_out` (`INT UNSIGNED DEFAULT 0`): total pcs Balance Part dari checksheet ini yang disimpan ke penyimpanan.

### 4.5 Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    items ||--o{ painting_checksheets : "item_id"
    items ||--o{ painting_part_balances : "item_id"
    painting_checksheets ||--o{ painting_part_balances : "source_checksheet_id"
    painting_part_balances ||--o{ painting_balance_usages : "balance_id"
    painting_checksheets ||--o{ painting_balance_usages : "target_checksheet_id"
    painting_part_balances ||--o{ painting_part_balance_logs : "balance_id"

    items {
        char id PK
        varchar name
        varchar part_number
        varchar customer
    }

    painting_checksheets {
        bigint id PK
        char plant_id FK
        char item_id FK
        date painting_date
        varchar painting_shift
        varchar no_lot
        int total_qty
        int total_ok
        int total_ng
        int qty_from_balance
        int qty_leftover_out
    }

    painting_part_balances {
        bigint id PK
        char plant_id
        char item_id FK
        bigint source_checksheet_id FK
        date painting_date
        varchar painting_shift
        varchar no_lot
        int qty_awal_sisa
        int qty_sisa
        varchar status
        varchar remarks
    }

    painting_balance_usages {
        bigint id PK
        bigint balance_id FK
        bigint source_checksheet_id
        varchar source_no_lot
        date source_painting_date
        varchar source_painting_shift
        bigint target_checksheet_id FK
        int qty_used
        int qty_before
        int qty_after
    }

    painting_part_balance_logs {
        bigint id PK
        bigint balance_id FK
        char plant_id
        varchar action_type
        int qty_before
        int qty_change
        int qty_after
        text description
    }
```

---

## 5. Spesifikasi Alur Proses & Aturan Bisnis

```mermaid
flowchart TD
    Start(["Operator Buka Form Create Painting"]) --> SelectItem["Pilih Item Part"]
    SelectItem --> FetchOpen{"Fetch 1x API Saldo OPEN<br/>Item Part Ini"}

    FetchOpen -- "Ada Saldo OPEN" --> ShowBox["Tampilkan Box Info Saldo +<br/>Checkbox Opt-in Gabung Balance Part"]
    FetchOpen -- "Tidak Ada Saldo" --> FillNormal["Isi Data Checksheet Lot Baru"]

    ShowBox --> UseCheck{"Checkbox Gabung<br/>Dicentang?"}
    UseCheck -- "Ya" --> FillQtyUse["Isi Qty Balance Dipakai<br/>(1 s/d qty_sisa tersedia)"]
    UseCheck -- "Tidak" --> FillNormal
    FillQtyUse --> FillNormal

    FillNormal --> CheckLeftover{"Ada Input<br/>+ Balance Part?"}
    CheckLeftover -- "Ya (qty_leftover_out > 0)" --> ValQty["Validasi Angka >= 0<br/>(Bebas dari batas Total OK)"]
    CheckLeftover -- "Tidak (0)" --> Submit["Klik Simpan"]
    ValQty --> Submit

    Submit --> TxStart["DB Transaction + Ordered Lock<br/>(lockForUpdate berdasarkan ID)"]
    TxStart --> HasUsage{"Gabung Balance<br/>Dipilih?"}
    HasUsage -- "Ya" --> DeductOld["Potong qty_sisa Lot Lama +<br/>Catat painting_balance_usages & Log OUT_USED"]
    HasUsage -- "Tidak" --> HasNewLeftover
    DeductOld --> HasNewLeftover{"Ada qty_leftover_out<br/>Baru > 0?"}

    HasNewLeftover -- "Ya" --> ClosePrev["Tutup Saldo OPEN Lama Item Ini<br/>(Log SUPERSEDED dicatat lebih dulu)"]
    ClosePrev --> InsertNew["Simpan Saldo Baru (OPEN) +<br/>Catat Log IN_CHECK paling akhir"]
    HasNewLeftover -- "Tidak" --> CommitDone(["Commit & Update Traceability"])
    InsertNew --> CommitDone
```

### 5.1 Aturan 1 — Satu Saldo Aktif Terbaru per Item Part
- Untuk setiap `(plant_id, item_id)`, sistem hanya mempertahankan **1 saldo aktif terbaru** dengan status `OPEN` (`qty_sisa > 0`).
- Setiap kali saldo baru masuk dari checksheet (`IN_CHECK`), input manual (`IN_MANUAL`), atau koreksi saldo aktif (`ADJUST_MANUAL`), seluruh saldo `OPEN` lama pada item yang sama otomatis ditutup (`status = 'COMPLETED'`, `qty_sisa = 0`) dan dicatat sebagai log `SUPERSEDED` (*Replaced by Newer*).
- **Urutan Pencatatan Log**: Pemanggilan penutupan saldo lama (`SUPERSEDED`) wajib dijalankan **sebelum** insert log utama (`IN_CHECK` / `IN_MANUAL` / `ADJUST_MANUAL` / `VOID`). Dengan demikian, ketika tabel Logs diurutkan `ORDER BY created_at DESC, id DESC`, saldo terbaru selalu tampil di baris atas dan riwayat penggantiannya berada tepat di bawahnya.

### 5.2 Aturan 2 — `Balance Qty` Berdiri Sendiri (Tidak Terpaku `total_ok`)
- `total_ok` adalah hasil pemeriksaan murni oleh inspector pada lot tersebut.
- `Balance Qty` (`qty_sisa` / `qty_leftover_out`) adalah jumlah **aktual sisa part fisik di penyimpanan** (boleh berbeda dari `total_ok`, misal hasil akumulasi fisik di box/rak penyimpanan).
- Oleh karena itu:
  - Validasi backend (`FormRequest` & `PaintingBalanceService`) maupun frontend (`painting-balance.js`) **tidak membatasi** `qty_leftover_out <= total_ok` ataupun `qty_sisa <= sourceChecksheet.total_ok` saat koreksi inline. Batas validasi hanya bilangan bulat non-negatif (`0..1.000.000 pcs`).
  - `total_qty`, `total_ok`, dan `total_ng` pada checksheet Lot Baru tetap murni mencatat hasil pemeriksaan Lot Baru agar laporan [getInspectorDailyRecap](file:///d:/laragon/www/qc-project/app/Services/PaintingChecksheetService.php#L335-L410) dan rekap NG harian tidak terhitung ganda.
  - Pada kolom **OK** di `painting/index.blade.php`, `painting/print.blade.php`, dan `painting/pdf.blade.php`, jika `qty_from_balance > 0`, ditampilkan sub-keterangan `(+{qty_from_balance})` berwarna gelap (`text-dark text-nowrap`) dengan tooltip penjelasan asal balance.

### 5.3 Aturan 3 — Perilaku Form Create (`painting/create.blade.php`)
- Fitur simpan & gabung Balance Part hanya aktif pada **mode manual** (`is_scanned = 0` dan `qrcode` kosong). Saat mode Scan QR aktif, keduanya disembunyikan dan tidak mengirim mutasi saldo.
- **Opt-in Gabung Balance Part**: Checkbox **Gabung Balance Part** default tidak tercentang. Saat dicentang, nilai pakai default terisi penuh sebesar saldo tersedia dan tetap dapat dikurangi sesuai kebutuhan (misal sebagian saja).
- **Proteksi State saat Submit & Reset**:
  - Event `painting:scanModeChanged` wajib melacak perubahan state `lastScanMode` sehingga pemanggilan internal `setScanMode(false)` saat validasi submit manual tidak me-reset centangan checkbox sebelum `FormData` terkirim.
  - Setelah AJAX sukses pada mode non-modal, tombol `#saveBtn` langsung dikembalikan dari state `Saving...` ke label awal sebelum `resetState()`, sehingga inspector bisa langsung klik **Start** untuk input lot berikutnya tanpa harus refresh halaman.
- **Validasi Identitas Lot Berbeda**: Penggabungan hanya sah untuk `item_id` yang sama dengan kombinasi `(painting_date, painting_shift, no_lot)` yang **berbeda** dari lot saldo asal (perbandingan `no_lot` alfanumerik memakai `trim` + case-insensitive).

### 5.4 Aturan 4 — Status Koneksi Traceability di Tabel Index
Nomor lot pada kolom `Painting (Tanggal / Shift / No Lot)` di [painting/index.blade.php](file:///d:/laragon/www/qc-project/resources/views/painting/index.blade.php) **hanya diberi status terhubung (underline & bisa diklik buka modal Traceability)** apabila checksheet tersebut benar-benar sudah terhubung dengan data lain:
1. Checksheet ini **menggabung balance** dari lot sebelumnya (`qty_from_balance > 0`), **atau**
2. Balance yang disimpan dari checksheet ini **sudah dipakai oleh Lot Baru** (`has_used_leftover == true` hasil 1x batch lookup `WHERE source_checksheet_id IN (...)` untuk 10 baris halaman aktif), **atau**
3. Terhubung ke Cross Cut Painting (apabila integrasi Cross Cut Painting diaktifkan pada tahap implementasi).

Jika checksheet hanya menyimpan balance (`qty_leftover_out > 0`) tanpa pemakaian oleh lot baru mana pun dan tanpa data uji lain, statusnya tetap **belum terhubung**.

### 5.5 Aturan 5 — Modal Kelola Balance Part (`.modal-xl`) & Performa Query
Di action bar [painting/index.blade.php](file:///d:/laragon/www/qc-project/resources/views/painting/index.blade.php), ditambahkan tombol **Balance Part** yang membuka modal berstandar [ui-standardization.md](file:///d:/laragon/www/qc-project/.agents/rules/ui-standardization.md) dengan dua tab:

1. **Tab 1 — Balance Part (`OPEN`)**:
   - Paginasi server-side/slicing **minimal 10 data per halaman** (default 10).
   - Kolom tabel: `No`, `Item Part / Part No`, `Customer`, `Tgl / Shift / No Lot`, `Balance Qty` (inline edit untuk Karu QC ke atas; isi `0` untuk menutup/menghapus), `Remarks` (ditampilkan langsung di tabel tanpa badge `Manual` terpisah), dan `Updated At`.
   - Panel collapsible **+ Input Manual** untuk cut-off saldo awal fisik (khusus Karu QC ke atas).
   - Tombol **Cetak / Print** mencetak seluruh saldo aktif tanpa kolom `Remarks`.

2. **Tab 2 — Balance Part Logs**:
   - **Lazy-Load AJAX**: Tidak pernah di-query saat halaman `painting.index` maupun `painting.create` dibuka; baru dimuat saat tab **Balance Part Logs** diklik.
   - Paginasi **10 data per halaman** menggunakan `idx_pnpbl_plant_created`.
   - Filter dropdown status mutasi + pencarian teks (`item_name`, `part_number`, `no_lot`, `user_name`, `description`) dengan jeda *debounce* 350ms, serta menampilkan kolom **Remarks** di sisi kanan.

### 5.6 Aturan 6 — Sinkronisasi Edit, Delete, & Bulk Delete Checksheet
- **Hapus / Bulk Delete Lot Baru (Pemakai Balance)**: Seluruh baris di `painting_balance_usages` milik `target_checksheet_id` yang dihapus dikembalikan (`+qty_used`) ke saldo asal (`status` kembali ke `OPEN` jika sebelumnya `COMPLETED`), disertai log `RESTORE_DELETE`.
- **Hapus Checksheet Penghasil Balance**:
  - Jika belum pernah dipakai (`painting_balance_usages` kosong), record saldo ikut dihapus bersih.
  - Jika sudah pernah dipakai oleh Lot Baru, penghapusan **ditolak (HTTP 422)** dengan pesan yang menyebutkan No Lot pemakainya agar jejak traceability tidak terputus.
- **Edit Checksheet (`updateChecksheet`)**: Mengelola perubahan `qty_leftover_out` secara delta di dalam transaksi `lockForUpdate`, dan menolak jika pengurangan melebihi qty yang sudah telanjur dipakai Lot Baru.

---

## 6. Desain Traceability Dua Arah & Frontend JS

Mengikuti aturan keras [RULE.md](file:///d:/laragon/www/qc-project/docs/RULE.md), **seluruh logika JavaScript berada di file eksternal** `/public/js/checksheet/painting-balance.js`, sementara Blade hanya menyuplai objek konfigurasi `window.paintingBalanceConfig` dan `window.paintingBalanceIndexConfig`.

1. **Perluasan `LotTraceabilityService` & Modal Traceability**:
   - Menambahkan dukungan endpoint trace untuk Painting (`type=painting` atau endpoint terstruktur di [LotTraceabilityService.php](file:///d:/laragon/www/qc-project/app/Services/LotTraceabilityService.php)).
   - **Sumber Balance Part (Dari Lot Sebelumnya)** (`upstream_balances`): menampilkan `source_no_lot`, `source_painting_date`, `source_painting_shift`, `qty_used`, tombol `Lihat Data`, dan tombol navigasi 1-klik **Trace Lot Asal**.
   - **Penyaluran Balance Part (Dipakai oleh Lot Baru)** (`downstream_balances`): menampilkan status saldo awal/aktif serta daftar Lot Baru yang memakainya, lengkap dengan tombol **Trace Lot Baru**.
2. **Validasi Frontend Real-Time `O(1)`**:
   - `1x Fetch` per item saat `#itemSelect` berubah + `AbortController` agar tidak ada *race condition*.
   - Cache in-memory untuk daftar saldo `OPEN` agar pengecekan angka di browser tidak memicu network call tambahan saat operator mengetik.

---

## 7. Daftar File yang Akan Dibuat / Dimodifikasi (Tahap Implementasi)

| Layer | File Baru / Modifikasi | Rencana Perubahan |
| :--- | :--- | :--- |
| **Migration** | *(Baru)* `database/migrations/xxxx_create_painting_part_balances_tables.php` | Membuat `painting_part_balances`, `painting_balance_usages`, `painting_part_balance_logs` dengan composite index + menambah `qty_from_balance` & `qty_leftover_out` di `painting_checksheets`. |
| **Model** | *(Baru)* `PaintingPartBalance`, `PaintingBalanceUsage`, `PaintingPartBalanceLog`<br>*(Edit)* [PaintingChecksheet.php](file:///d:/laragon/www/qc-project/app/Models/PaintingChecksheet.php) | Definisi relasi, casting, scope plant, dan helper log mutasi. |
| **Request** | *(Baru)* `StorePaintingBalanceRequest`<br>*(Edit)* [StorePaintingChecksheetRequest.php](file:///d:/laragon/www/qc-project/app/Http/Requests/StorePaintingChecksheetRequest.php), [UpdatePaintingChecksheetRequest.php](file:///d:/laragon/www/qc-project/app/Http/Requests/UpdatePaintingChecksheetRequest.php) | Validasi `qty_leftover_out` (`min:0\|max:1000000`), `balance_usages`, dan aturan `no_lot` alfanumerik. |
| **Service** | *(Baru)* `PaintingBalanceService`<br>*(Edit)* [PaintingChecksheetService.php](file:///d:/laragon/www/qc-project/app/Services/PaintingChecksheetService.php), [LotTraceabilityService.php](file:///d:/laragon/www/qc-project/app/Services/LotTraceabilityService.php) | Logika `lockForUpdate`, *single latest open balance*, *ordered logging*, *delta update*, *restore delete*, dan trace hulu/hilir Painting. |
| **Controller** | *(Baru)* `PaintingBalanceController`<br>*(Edit)* [PaintingChecksheetController.php](file:///d:/laragon/www/qc-project/app/Http/Controllers/PaintingChecksheetController.php) | Endpoint balance `open`, list terpaginasi (`per_page >= 10`), input manual, adjust/void, logs terpaginasi, cetak balance, serta batch `has_used_leftover` di `index()`. |
| **Route** | [web.php](file:///d:/laragon/www/qc-project/routes/web.php) | Grup route `/painting/balances/...` dan route traceability Painting. |
| **View** | *(Baru)* `resources/views/painting/balance_print.blade.php`<br>*(Edit)* [painting/index.blade.php](file:///d:/laragon/www/qc-project/resources/views/painting/index.blade.php), [painting/create.blade.php](file:///d:/laragon/www/qc-project/resources/views/painting/create.blade.php), `painting/partials/edit_form.blade.php`, `painting/print.blade.php`, `painting/pdf.blade.php`, [lot_traceability_modal.blade.php](file:///d:/laragon/www/qc-project/resources/views/components/lot_traceability_modal.blade.php) | Input `+ Balance Part`, box opt-in `Gabung Balance Part`, badge `(+X)` di OK, modal kelola saldo + logs, dan link traceability bersyarat. |
| **Frontend JS** | *(Baru)* `public/js/checksheet/painting-balance.js`, `public/js/checksheet/painting-balance-print.js`<br>*(Edit)* [painting.js](file:///d:/laragon/www/qc-project/public/js/checksheet/painting.js), [lot-trace.js](file:///d:/laragon/www/qc-project/public/js/traceability/lot-trace.js) | State modal, paginasi, inline edit, *scan mode guard*, reset `#saveBtn`, dan handler trace Painting. |

---

## 8. Keputusan Desain Terbuka (Perlu Konfirmasi Sebelum Coding)

Sebelum tahap implementasi dimulai, mohon konfirmasi 3 hal berikut agar desain kode tepat sejak awal:

1. **Kewajiban `No Lot` pada Form Create Painting (Mode Manual)**:
   Saat ini `no_lot` di [StorePaintingChecksheetRequest.php](file:///d:/laragon/www/qc-project/app/Http/Requests/StorePaintingChecksheetRequest.php#L68) masih `nullable|string`. Apakah `no_lot` dijadikan **wajib diisi** untuk seluruh input manual Painting (format alfanumerik, kecuali Mode Scan QR), atau **hanya diwajibkan saat menyimpan/menggabungkan Balance Part**?
2. **Integrasi dengan Cross Cut Painting (`cross_cut_painting_checksheets`)**:
   Berbeda dengan Cross Cut Plating yang sudah memiliki kolom `no_lot`, tabel `cross_cut_painting_checksheets` saat ini baru memiliki `production_datetime` dan `production_shift`. Apakah ingin **sekalian menambahkan kolom `no_lot` di Cross Cut Painting** agar traceability Painting terhubung ke Cross Cut Painting, atau cukup fokus ke **Traceability Balance Part Painting** terlebih dahulu?
3. **Mode Lanjutan Lot (`continued_from_id`) & Lingkup Plant**:
   - Apakah di Painting juga diperlukan fitur *Lanjutkan Lot yang Sama* (seperti `plating-lot-guard.js`) jika satu nomor lot dicek bertahap di beberapa inputan?
   - Apakah Balance Part Painting diaktifkan untuk **semua plant yang punya menu Painting** (Karawang & Jakarta, masing-masing terisolasi per `plant_id`) atau dibatasi khusus **Karawang** saja?

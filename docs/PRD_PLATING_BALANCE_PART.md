# PRD: Plating Balance Part (Penyimpanan Part Sisa & Penggabungan Lintas Lot)

---

## 1. Dokumen Kontrol & Ringkasan

| Parameter | Keterangan |
| :--- | :--- |
| **Nama Fitur** | Plating Balance Part (Penyimpanan Part Sisa & Penggabungan Lintas Lot) |
| **Modul Terkait** | 1. Checksheet Plating (`plating.index`, `plating.create`, `plating.edit`)<br>2. Traceability No Lot Produksi (`LotTraceabilityService`, `lot-trace.js`) |
| **Acuan Dokumen & Pola** | `QC-KRW-F-0202` (Checksheet Plating), `IncomingPartArrival` & `IncomingPartArrivalLog` (pola saldo), `plating-lot-guard.js` (kompatibilitas Mode Lanjutan Lot), `docs/optimization_guide.md` (7 Pilar Optimalisasi), `docs/DESAIN_&_LAYOUT.md` (UI Standar) |
| **Lingkup Plant** | Plant Karawang (`restrictToKarawang`) |
| **Target Role** | Inspector / Operator QC, Karu QC / Kashift QC, Supervisor, Asst. Manager, Manager, Admin |
| **Status Dokumen** | **Disetujui (Approved by User) — Siap Implementasi** |

---

## 2. Latar Belakang Masalah Aktual & Batasan Ruang Lingkup

### 2.1 Masalah Proses Eksisting
Di lapangan, ketika satu lot Plating selesai diperiksa (misalnya total `320 pcs` sedangkan kemasan fisik hanya memuat `300 pcs`), terdapat sisa `20 pcs` yang disimpan sebagai *balance part* untuk digabungkan dengan lot lain pada part yang sama.

Selama ini, pencatatan sisa serta penggabungannya ke lot berikutnya masih dilakukan manual di luar alur terstruktur sehingga menimbulkan tiga kendala:
1. **Data inkonsisten**: jumlah sisa mudah selisih karena salah catat atau lupa memotong saldo lama saat sudah digabung.
2. **Proses input lambat**: operator harus mencari dan mencocokkan catatan sisa secara manual.
3. **Traceability lambat**: pelacakan balik (*trace*) asal lot dari part sisa yang tergabung di lot baru memakan waktu karena tidak terhubung langsung dengan data lot di sistem.

### 2.2 Batasan Ruang Lingkup (Tanpa Validasi Standar Packing)
Karena kapasitas kemasan fisik di lapangan bervariasi, sistem **tidak menghitung dan tidak memvalidasi kapasitas Standar Packing (`Std Packing`)**. Fitur ini difokuskan pada tiga hal inti:
1. Menyimpan data **Qty Part Sisa** dari lot penghasil sisa ke saldo aktif (`OPEN`).
2. Menggabungkan saldo **Qty Part Sisa** tersebut ke checksheet **Lot Baru (lot berbeda) pada Item Part yang sama**.
3. Menghubungkan **Lot Sisa** dan **Lot Baru** dalam rantai **Traceability dua arah** yang cepat dan akurat.

### 2.3 Perbandingan Karakteristik Modul

| Aspek | Incoming Part Balance (`incoming_part_arrivals`) | Mode Lanjutan Lot Plating (`continued_from_id`) | Plating Balance Part (Fitur Baru) |
| :--- | :--- | :--- | :--- |
| **Sumber Saldo** | Stok kedatangan awal dari supplier (`qty_datang`). | Tidak ada saldo terpisah; melanjutkan pengecekan lot yang belum tuntas. | Output part **OK** sisa dari **Lot Lama** yang diinput oleh operator (`qty_leftover_out`). |
| **Arah Pergerakan** | Top-down: stok awal dipotong bertahap oleh checksheet sampai `0`. | Horizontal pada lot yang sama: tahap #1, #2, dst. | Carry-Over Lintas Lot: saldo **Lot Lama** digabung ke **Lot Baru** pada part yang sama. |
| **Identitas Lot** | Diikat ke `tanggal_datang` dan `shift_datang`. | Tgl Plating, Shift Plating, dan No Lot **dikunci sama** persis. | Lot Sisa dan Lot Baru memiliki Tgl/Shift/No Lot yang **berbeda**, namun terhubung dua arah. |
| **Jejak Traceability** | 1 arrival ke banyak checksheet. | 1 chain `continued_from_id` pada lot yang sama. | Relasi *many-to-many*: 1 Lot Sisa bisa habis di >1 Lot Baru, dan 1 Lot Baru bisa memakai >1 Lot Sisa. |

---

## 3. User Persona & Hak Akses

| Role | Simpan Part Sisa & Gabungkan di Form Create | Input Cut-Off Saldo Awal Manual | Koreksi / Void Saldo Aktif | Akses Modal Traceability Lintas Lot |
| :--- | :---: | :---: | :---: | :---: |
| **Inspector / Operator QC** | Ya (Regular/Manual) | Tidak | Tidak | Ya (Read-only di modal) |
| **Karu QC / Kashift QC** | Ya | Ya | Ya (dengan audit log) | Ya (Link detail sesuai izin menu) |
| **Supervisor / Asst. Mgr / Mgr** | Ya | Ya | Ya (dengan audit log) | Ya (Penuh, termasuk link Durability & Cross Cut) |
| **Admin** | Ya | Ya | Ya (penuh) | Ya (Penuh) |

---

## 4. Desain Skema Database & Indexing (Ramping & Cepat < 5 ms)

Seluruh skema memakai tabel relasional terindeks, denormalisasi kolom identitas lot asal untuk *lookup* instan, dan 2 kolom snapshot integer pada tabel checksheet tanpa menyentuh struktur tabel `items`.

### A. Tabel `plating_part_balances` (Master Saldo per Lot Sisa)
Menyimpan saldo aktif dari setiap lot yang memiliki part sisa.

| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` (PK) | Primary key. |
| `plant_id` | `CHAR(36)` / `VARCHAR` | ID Plant Karawang. |
| `item_id` | `CHAR(36)` / `BIGINT` | FK ke `items.id`. |
| `source_checksheet_id` | `BIGINT UNSIGNED`, `NULL` | ID `plating_checksheets` penghasil sisa (`NULL` jika input cut-off saldo awal manual). |
| `plating_date` | `DATE` | Tanggal produksi plating lot asal. |
| `plating_shift` | `VARCHAR(5)` | Shift produksi plating lot asal (`1`, `2`, `3`). |
| `no_lot` | `VARCHAR(50)` | Nomor lot asal penghasil sisa. |
| `injection_date` | `DATE`, `NULL` | Disalin dari lot asal untuk kelengkapan data hulu. |
| `injection_shift` | `VARCHAR(5)`, `NULL` | Shift injection lot asal. |
| `qty_awal_sisa` | `INT UNSIGNED` | Jumlah awal part sisa saat dimasukkan ke saldo. |
| `qty_sisa` | `INT UNSIGNED` | Saldo aktif tersisa yang masih bisa digabung ke lot baru. |
| `status` | `VARCHAR(15)` | `'OPEN'`, `'COMPLETED'` (jika `qty_sisa == 0`), atau `'VOID'`. |
| `remarks` | `VARCHAR(255)`, `NULL` | Catatan opsional (misal alasan cut-off atau koreksi). |
| `created_by` | `BIGINT UNSIGNED`, `NULL` | ID user pembuat saldo. |
| `created_at`, `updated_at` | `TIMESTAMP` | Waktu pencatatan standar Laravel. |

**Composite Indexes:**
- `idx_ppb_fifo_lookup (plant_id, item_id, status, plating_date, plating_shift, id)` — penarikan daftar saldo `OPEN` per item secara FIFO.
- `idx_ppb_lot_trace (plant_id, plating_date, plating_shift, no_lot)` — lookup SARGable untuk pencocokan traceability.
- `idx_ppb_source_cs (source_checksheet_id)` — lookup cepat ke checksheet penghasil sisa.

### B. Tabel `plating_balance_usages` (Jembatan Traceability Lot Sisa ↔ Lot Baru)
Merekam setiap pemakaian part sisa oleh checksheet Lot Baru. Identitas lot asal didenormalisasi ringan agar data traceability tampil dalam **1x single-index query** (`idx_pbu_target`) tanpa join berantai.

| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` (PK) | Primary key. |
| `balance_id` | `BIGINT UNSIGNED` | FK ke `plating_part_balances.id`. |
| `source_checksheet_id` | `BIGINT UNSIGNED`, `NULL` | Denormalisasi dari `balance.source_checksheet_id`. |
| `source_no_lot` | `VARCHAR(50)` | Denormalisasi No Lot asal agar tampil instan di modal trace. |
| `source_plating_date` | `DATE` | Denormalisasi tanggal plating lot asal. |
| `source_plating_shift` | `VARCHAR(5)` | Denormalisasi shift plating lot asal. |
| `target_checksheet_id` | `BIGINT UNSIGNED` | FK ke `plating_checksheets.id` (checksheet Lot Baru pemakai sisa). |
| `qty_used` | `INT UNSIGNED` | Jumlah pcs part sisa yang digabungkan ke Lot Baru ini. |
| `qty_before` | `INT UNSIGNED` | Snapshot `qty_sisa` tepat sebelum dipakai. |
| `qty_after` | `INT UNSIGNED` | Snapshot `qty_sisa` sesudah dipakai. |
| `created_by` | `BIGINT UNSIGNED`, `NULL` | ID user yang menyimpan checksheet Lot Baru. |
| `created_at`, `updated_at` | `TIMESTAMP` | Waktu pencatatan standar Laravel. |

**Composite Indexes:**
- `idx_pbu_target (target_checksheet_id)` — menarik daftar lot sisa yang digabung ke suatu Lot Baru.
- `idx_pbu_balance (balance_id, target_checksheet_id)` — menarik daftar Lot Baru yang menghabiskan suatu Lot Sisa.
- `idx_pbu_source (source_checksheet_id)` — koneksi langsung antar-checksheet asal dan pemakai.

### C. Tabel `plating_part_balance_logs` (Audit Trail Mutasi Stok)
Setara dengan `incoming_part_arrival_logs`, merekam riwayat mutasi stok:
- Kolom utama: `id`, `balance_id`, `plant_id`, `user_id`, `user_name`, `item_name`, `part_number`, `plating_date`, `plating_shift`, `no_lot`, `action_type` (`IN_CHECK`, `IN_MANUAL`, `OUT_USED`, `RESTORE_DELETE`, `ADJUST_MANUAL`, `VOID`), `qty_before`, `qty_change`, `qty_after`, `description`, `timestamps`.
- Index: `idx_ppbl_plant_created (plant_id, created_at, id)` dan `idx_ppbl_balance (balance_id)`.

### D. Kolom Snapshot di `plating_checksheets` (Pilar 5 & 6)
Menambahkan hanya 2 kolom integer ringan pada `plating_checksheets` agar tabel `plating/index.blade.php` tidak menjalankan subquery `SUM()` saat render:
- `qty_from_balance` (`INT UNSIGNED DEFAULT 0`): total pcs part sisa dari lot lain yang digabungkan ke checksheet ini.
- `qty_leftover_out` (`INT UNSIGNED DEFAULT 0`): total pcs part sisa dari checksheet lot ini yang disimpan ke `plating_part_balances`.

### E. Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    items ||--o{ plating_checksheets : "item_id"
    items ||--o{ plating_part_balances : "item_id"
    plating_checksheets ||--o{ plating_part_balances : "source_checksheet_id"
    plating_part_balances ||--o{ plating_balance_usages : "balance_id"
    plating_checksheets ||--o{ plating_balance_usages : "target_checksheet_id"
    plating_part_balances ||--o{ plating_part_balance_logs : "balance_id"

    items {
        string id PK
        string name
        string part_number
    }

    plating_checksheets {
        bigint id PK
        string item_id FK
        date plating_date
        string plating_shift
        string no_lot
        int total_qty
        int total_ok
        int total_ng
        int qty_from_balance
        int qty_leftover_out
    }

    plating_part_balances {
        bigint id PK
        string item_id FK
        bigint source_checksheet_id FK
        date plating_date
        string plating_shift
        string no_lot
        int qty_awal_sisa
        int qty_sisa
        string status
    }

    plating_balance_usages {
        bigint id PK
        bigint balance_id FK
        bigint source_checksheet_id
        string source_no_lot
        date source_plating_date
        string source_plating_shift
        bigint target_checksheet_id FK
        int qty_used
        int qty_before
        int qty_after
    }

    plating_part_balance_logs {
        bigint id PK
        bigint balance_id FK
        string action_type
        int qty_before
        int qty_change
        int qty_after
    }
```

---

## 5. Spesifikasi Alur Proses & Aturan Bisnis

```mermaid
flowchart TD
    Start(["Operator Buka Form Create Checksheet Plating"]) --> SelectItem["Pilih Item Part"]
    SelectItem --> FetchOpen{"1x API Call: Cek Saldo OPEN<br/>untuk Item Part Ini"}

    FetchOpen -- "Ada Saldo OPEN" --> ShowBanner["Tampilkan Bar Info Saldo Lot Sisa FIFO<br/>+ Tombol Gabungkan Part Sisa"]
    FetchOpen -- "Tidak Ada Saldo" --> InputChecksheet["Isi Data Checksheet Lot Baru Normal"]

    ShowBanner --> UseDecision{"Ingin Menggabungkan<br/>Part Sisa?"}
    UseDecision -- "Ya" --> PickBalance["Pilih Lot Sisa (Default FIFO Tertua)<br/>Isi Qty Pakai (Otomatis = qty_sisa, bisa diubah <= qty_sisa)"]
    UseDecision -- "Tidak" --> InputChecksheet
    PickBalance --> InputChecksheet

    InputChecksheet --> InputLeftover{"Ada Qty Part Sisa<br/>yang Disimpan?"}
    InputLeftover -- "Ya (qty_leftover_out > 0)" --> ValLeftover["Validasi O(1): qty_leftover_out <= total_ok"]
    InputLeftover -- "Tidak (0)" --> SubmitForm["Klik Simpan Data"]
    ValLeftover --> SubmitForm

    SubmitForm --> TxBegin["DB Transaction + Ordered Lock:<br/>PlatingPartBalance::whereIn()->orderBy('id')->lockForUpdate()"]
    TxBegin --> SaveUsage{"Ada Penggabungan<br/>Part Sisa?"}
    SaveUsage -- "Ya" --> DeductOld["Kurangi qty_sisa Lot Lama (COMPLETED jika 0)<br/>+ Batch Insert plating_balance_usages & Logs"]
    SaveUsage -- "Tidak" --> SaveNewBalance
    DeductOld --> SaveNewBalance{"Ada Part Sisa Baru<br/>(qty_leftover_out > 0)?"}

    SaveNewBalance -- "Ya" --> CreateOpen["Insert / Akumulasi ke plating_part_balances (OPEN)<br/>+ Catat Log IN_CHECK"]
    SaveNewBalance -- "Tidak" --> CommitDone(["Commit & Siap Traceability"])
    CreateOpen --> CommitDone
```

### 5.1 Menyimpan Part Sisa dari Suatu Lot (`qty_leftover_out`)
1. **Khusus Mode Regular/Manual**: Penyimpanan dan pemakaian part sisa hanya berlaku pada input checksheet manual (`is_scanned = 0` dan `qrcode` kosong). Input dari Scan Verifikasi QR (`is_scanned = 1`) tidak mengubah saldo part sisa, selaras dengan perilaku di [IncomingPartService.php](file:///d:/laragon/www/qc-project/app/Services/IncomingPartService.php#L345-L363).
2. **Input Langsung Opsional**: Di form `plating/create.blade.php`, tersedia kolom input angka **Qty Part Sisa (Disimpan)** dengan nilai bawaan `0`. Jika dari total `320 pcs` (misal OK semua) ada sisa `20 pcs` untuk disimpan, operator cukup mengetik `20`.
3. **Hanya Part OK**: Nilai sisa yang boleh disimpan tidak boleh melebihi part berstatus OK (`0 <= qty_leftover_out <= total_ok`).
4. **Akumulasi Jika Lot Multi-Tahap**: Jika satu lot yang sama dicek bertahap lewat *Mode Lanjutan Lot* (`continued_from_id`) dan masing-masing menyisakan part untuk `(plant_id, item_id, plating_date, plating_shift, no_lot)` yang sama dan berstatus `OPEN`, nilainya diakumulasikan ke record balance lot tersebut dengan log `IN_CHECK`.

### 5.2 Menggabungkan Part Sisa ke Lot Baru (`qty_from_balance`)
1. **Bar Info FIFO Kompak**: Saat `#itemSelect` dipilih dan item tersebut memiliki saldo `OPEN` (`qty_sisa > 0`), tampil bar ringan di atas tabel form (seirama dengan `#continueLotBanner` di `plating/create.blade.php`):
   - Contoh: `Part Sisa Tersedia: 20 pcs — Lot A07AE26A (01/12/2026 • Shift 1)` + tombol `[Gabungkan Part Sisa]`.
2. **Auto-Fill & Kebebasan Alokasi Multi-Lot (Tanpa Batas Jumlah Lot)**:
   - Saat operator menekan **Gabungkan Part Sisa**, baris alokasi otomatis memilih Lot Sisa tertua (urutan FIFO: `plating_date ASC, plating_shift ASC, id ASC`) dengan `Qty Pakai` langsung terisi sesuai `qty_sisa` lot tersebut.
   - Tidak ada batasan jumlah Lot Sisa yang bisa digabungkan dalam 1 checksheet Lot Baru. Operator dapat memakai sebagian qty saja (sisanya tetap `OPEN`), memilih lot sisa lain untuk part yang sama, menambah baris lewat `+ Tambah Lot Sisa`, atau menggunakan tombol cepat `Gabungkan Semua Sisa` untuk menarik seluruh saldo `OPEN` sekaligus. Identitas setiap lot asal tetap tercatat terpisah pada `plating_balance_usages`.
3. **Syarat Part Sama, Lot Berbeda, & Bebas Quality Gate**:
   - Penggabungan hanya dapat dilakukan pada **`item_id` yang sama**.
   - Identitas `(plating_date, plating_shift, no_lot)` Lot Baru wajib **berbeda** dari Lot Sisa yang dipilih. Jika sama persis, sistem mengarahkan ke *Mode Lanjutan Lot* (`plating-lot-guard.js`).
   - Saldo `OPEN` langsung dapat digabungkan ke Lot Baru kapan saja tanpa menunggu checksheet asal di-*approve* Supervisor/Manager dan tanpa pengecekan status *Cross Cut* maupun *Performance Test*. Endpoint `GET /plating/balances/open` murni hanya membaca index `idx_ppb_fifo_lookup` tanpa join tambahan ke tabel lain.
4. **Pemisahan Angka Produksi Murni vs Gabungan**:
   - Kolom `total_qty`, `total_ok`, dan `total_ng` pada checksheet Lot Baru tetap mencatat hasil pengecekan murni Lot Baru tersebut agar kalkulasi produktivitas inspector (`getInspectorDailyRecap`) dan persentase NG (`getNgDailyRecap`) di [PlatingChecksheetService.php](file:///d:/laragon/www/qc-project/app/Services/PlatingChecksheetService.php#L347-L496) tidak terhitung ganda.
   - Qty part sisa yang digabungkan tercatat terpisah pada `qty_from_balance`, disertai tampilan indikator ringkas `Total Gabungan (OK + Sisa): ... pcs` di form dan tabel.

### 5.3 Kelola Saldo Awal (Cut-Off) & Riwayat di Halaman Index
Menambahkan tombol **Saldo Part Sisa** pada action bar `plating/index.blade.php` yang membuka modal `.modal-xl` sesuai standar [ui-standardization.md](file:///d:/laragon/www/qc-project/.agents/rules/ui-standardization.md) dengan 3 tab:
1. **Tab 1 — Saldo Aktif (`OPEN`)**: Daftar item yang masih memiliki part sisa (Item, Part No, Tgl & Shift Plating Asal, No Lot Asal, Qty Awal Sisa, Qty Sisa Aktif), lengkap dengan aksi Koreksi / Void (khusus Karu/Kashift QC ke atas).
2. **Tab 2 — Input Saldo Cut-Off Manual**: Form untuk mendaftarkan stok part sisa fisik yang sudah ada di area Plating sebelum fitur ini aktif (wajib isi: Item Part, Tgl Plating, Shift Plating, No Lot Asal, Qty Sisa).
3. **Tab 3 — Log Mutasi Part Sisa**: Riwayat masuk/keluar stok terpaginasi AJAX (filter by `action_type` dan search `no_lot` / nama part / nama user).

### 5.4 Sinkronisasi Edit, Delete, & Bulk Delete
- **Hapus / Bulk Delete Lot Baru (Pemakai Sisa)**:
  - Sistem membaca seluruh baris `plating_balance_usages` milik `target_checksheet_id` yang dihapus, lalu mengembalikan (`+qty_used`) ke `plating_part_balances.qty_sisa` secara batch.
  - Status `COMPLETED` otomatis kembali menjadi `OPEN`, disertai catatan log `RESTORE_DELETE`.
- **Hapus Lot Asal (Penghasil Sisa)**:
  - Jika saldo sisa **belum dipakai** (`qty_sisa == qty_awal_sisa` dan belum ada baris `plating_balance_usages`), record balance dihapus bersih.
  - Jika saldo sisa **sudah pernah digabung** ke Lot Baru (`qty_sisa < qty_awal_sisa`), penghapusan **ditolak (HTTP 422)** dengan pesan yang menyebutkan daftar No Lot Baru pemakainya agar rantai traceability tidak putus.
- **Edit Checksheet (`updateChecksheet`)**:
  - Perubahan `qty_leftover_out` divalidasi terhadap `usedQty = qty_awal_sisa - qty_sisa`; ditolak jika `new_qty_leftover_out < usedQty`.
  - Perubahan daftar/jumlah `balance_usages` pada Lot Baru menghitung selisih (*delta adjustment*) dalam transaksi terkunci.

---

## 6. Desain Traceability Dua Arah (`LotTraceabilityService` & `lot-trace.js`)

Integrasi langsung ke [LotTraceabilityService.php](file:///d:/laragon/www/qc-project/app/Services/LotTraceabilityService.php) dan modal [lot_traceability_modal.blade.php](file:///d:/laragon/www/qc-project/resources/views/components/lot_traceability_modal.blade.php):

1. **Penanda Instan di Tabel Index (`plating/index.blade.php`)**:
   - Memakai 2 kolom snapshot tanpa query tambahan saat render halaman:
     - Checksheet pemakai sisa: badge `+20 dari Sisa`.
     - Checksheet penghasil sisa: badge `Sisa: 20 pcs` (disertai info sisa tersedia/habis dari eager load kolom minimal).
   - Klik pada No Lot atau badge membuka modal `Traceability No Lot Produksi`.
2. **Perluasan Endpoint `GET /traceability/lot`**:
   - **`upstream_balances` (Sumber Part Sisa — muncul saat meninjau Lot Baru, 1x lookup `idx_pbu_target`)**:
     Menampilkan daftar Lot Sisa asal yang digabung ke Lot Baru ini: `source_no_lot`, `source_plating_date`, `source_plating_shift`, `qty_used`, link `Lihat Data` checksheet asal bila ada, serta tombol **`Trace Lot Asal`** yang langsung memuat ulang isi modal ke identitas Lot Asal secara *on-demand* dalam 1 klik.
   - **`downstream_usages` (Penyaluran Keluar — muncul saat meninjau Lot Sisa, 1x lookup `idx_pbu_balance`)**:
     Menampilkan ringkasan saldo (`Awal Sisa` • `Sisa Tersedia` • `Status`), daftar Lot Baru yang mengambil sisa tersebut beserta tanggal, shift, inisial QC, `qty_used`, judgment, link `Lihat Data`, dan tombol **`Trace Lot Baru`**.

---

## 7. Arsitektur Validasi Efisien, Cepat, & Ringan

### A. Sisi Frontend (`public/js/checksheet/plating-balance.js`)
Mematuhi larangan *inline script* pada [RULE.md](file:///d:/laragon/www/qc-project/docs/RULE.md); Blade hanya mengirim objek `window.platingBalanceConfig`:

1. **1x Fetch per Item + In-Memory `Map` Cache + `AbortController`**:
   - Saat `#itemSelect` berubah, frontend mengirim 1 request ringan ke `GET /plating/balances/open?item_id=...` dan menyimpan daftar saldo `OPEN` ke `Map<itemId, balances[]>`.
   - `AbortController` membatalkan request sebelumnya bila operator berpindah item dengan cepat agar tidak ada UI *race condition*.
2. **Validasi Real-Time `O(1)` di Memori (0 Network Call saat Mengetik)**:
   - Input `qty_leftover_out`: setiap event `input` mengecek `0 <= qty_leftover_out <= total_ok`. Jika melebihi `total_ok`, tampil `.is-invalid` dan teks peringatan ringan tanpa popup yang mengganggu ketikan.
   - Input `qty_used`: setiap event `input` mengecek `1 <= qty_used <= selectedBalance.qty_sisa` langsung dari objek `Map` di memori.
   - **Duplicate Balance Guard**: Mencegah pemilihan `balance_id` yang sama pada 2 baris penggabungan.
   - **Different-Lot Guard**: Membandingkan `(plating_date, plating_shift, no_lot)` yang diisi operator dengan Lot Sisa yang dipilih; jika sama persis, validasi memblokir di browser dan mengarahkan ke fitur **Lanjutkan Lot** di `plating-lot-guard.js`.
   - **Scan QR Reset**: Saat mode Scan QR aktif (`is_scanned == 1`), input sisa dan penggabungan sisa otomatis dinonaktifkan dan dikosongkan.
3. **Pre-Submit Gate Sinkron (< 1 ms)**:
   - Validasi akhir berjalan sinkron sebelum AJAX submit pada `plating.js` agar timer cycle time tidak berhenti sia-sia jika angka tidak valid.

### B. Sisi Backend (`FormRequest` + `PlatingBalanceService`)
Mengacu pada 7 Pilar Blueprint di [optimization_guide.md](file:///d:/laragon/www/qc-project/docs/optimization_guide.md):

1. **Validasi Struktural & Aritmatika di `FormRequest` (0 Query DB)**:
   - `qty_leftover_out`: `nullable|integer|min:0|lte:total_ok`
   - `balance_usages`: `nullable|array`
   - `balance_usages.*.balance_id`: `required|integer|distinct`
   - `balance_usages.*.qty_used`: `required|integer|min:1`
   - Input yang melanggar aturan dasar langsung ditolak HTTP 422 sebelum menyentuh database.
2. **Single Ordered Pessimistic Lock (`lockForUpdate`) di `DB::transaction()`**:
   - Untuk mencegah stok minus (*race condition*) dan *deadlock* ketika 15 meja QC menyimpan bersamaan, seluruh `balance_id` yang dipakai diurutkan lalu di-lock dalam **1 query tunggal**:
     ```php
     $balanceIds = collect($usages)->pluck('balance_id')->unique()->sort()->values();

     $balances = PlatingPartBalance::whereIn('id', $balanceIds)
         ->orderBy('id')
         ->lockForUpdate()
         ->get()
         ->keyBy('id');
     ```
   - Pengecekan `plant_id`, `item_id` sama, `status === 'OPEN'`, kecukupan `qty_sisa >= qty_used`, dan ketidak-samaan identitas lot dijalankan di memori PHP terhadap `$balances` tanpa query di dalam loop.
   - Jika saldo ternyata baru saja terpakai meja lain sehingga `qty_sisa < qty_used`, backend mengembalikan HTTP 422 terstruktur berisi daftar saldo terbaru agar frontend memperbarui opsi saldo tanpa mereset isian form operator.
3. **Batch Write (`insert`) & Constrained Eager Loading**:
   - Penyimpanan baris `plating_balance_usages` dan `plating_part_balance_logs` dilakukan secara massal dengan `Model::insert(...)`.
   - `PlatingChecksheetController@index` tetap menggunakan `paginate(10)` dengan 2 kolom snapshot dan constrained eager loading kolom minimal hanya untuk 10 baris aktif.

---

## 8. Rencana File yang Akan Dibuat / Dimodifikasi (Tahap Implementasi)

| Layer | File | Keterangan |
| :--- | :--- | :--- |
| **Migration** | `database/migrations/xxxx_create_plating_part_balances_tables.php` | Membuat tabel `plating_part_balances`, `plating_balance_usages`, `plating_part_balance_logs` beserta composite index, dan menambah 2 kolom snapshot (`qty_from_balance`, `qty_leftover_out`) di `plating_checksheets`. |
| **Model** | `app/Models/PlatingPartBalance.php`<br>`app/Models/PlatingBalanceUsage.php`<br>`app/Models/PlatingPartBalanceLog.php`<br>`app/Models/PlatingChecksheet.php` | Definisi relasi, cast tipe integer/date, dan helper audit log `record()`. |
| **FormRequest** | `app/Http/Requests/StorePlatingChecksheetRequest.php`<br>`app/Http/Requests/UpdatePlatingChecksheetRequest.php` | Validasi `qty_leftover_out` dan array `balance_usages`. |
| **Service** | `app/Services/PlatingBalanceService.php`<br>`app/Services/PlatingChecksheetService.php`<br>`app/Services/LotTraceabilityService.php` | Transaksi `lockForUpdate`, *delta edit*, *restore delete*, dan trace `upstream_balances` + `downstream_usages`. |
| **Controller** | `app/Http/Controllers/PlatingChecksheetController.php`<br>`app/Http/Controllers/PlatingBalanceController.php` | Endpoint AJAX `open` balances, cut-off manual, koreksi/void, dan log mutasi terpaginasi. |
| **View** | `resources/views/plating/create.blade.php`<br>`resources/views/plating/index.blade.php`<br>`resources/views/plating/partials/edit_form.blade.php`<br>`resources/views/components/lot_traceability_modal.blade.php` | Input `Qty Part Sisa`, bar FIFO & pemilih lot sisa, modal kelola saldo `.modal-xl`, dan panel trace hulu/hilir. |
| **Frontend JS** | `public/js/checksheet/plating-balance.js`<br>`public/js/checksheet/plating.js`<br>`public/js/traceability/lot-trace.js` | Cache `Map` + `AbortController`, validasi `O(1)` di memori, manajemen modal saldo index, dan render trace dua arah. |

---

## 9. Keputusan Operasional yang Telah Dikunci (Final)

Dua aturan operasional berikut telah dikonfirmasi user dan menjadi acuan tetap implementasi:

1. **Penggabungan Multi-Lot Tanpa Batas**:
   Diizinkan menggabungkan berapa pun baris Lot Sisa berstatus `OPEN` pada `item_id` yang sama ke dalam 1 checksheet Lot Baru selama identitas tiap lot asal tetap tersimpan terpisah di `plating_balance_usages`.
2. **Bebas Quality Gate / Approval**:
   Saldo part sisa `OPEN` dapat langsung digabungkan kapan saja tanpa menunggu status approval maupun hasil *Cross Cut / Performance Test* dari lot asal karena murni merupakan pencatatan sisa part di luar kemasan standar.

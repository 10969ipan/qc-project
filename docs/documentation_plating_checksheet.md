# Documentation: Modul Plating Checksheet

Halo! Ini panduan catatan sederhana buat modul **Plating Checksheet**. Dokumentasi ini dibuat supaya siapa pun (termasuk temen-temen developer lain) bisa paham gimana modul ini dibuat, alur kerja, struktur file, database, sampai contoh kodenya yang ada di modul pemeriksaan elektroplating ini.

---

## Ringkasan Singkat (TL;DR)

Modul **Plating Checksheet** dipake buat nyatet dan ngelola data hasil pemeriksaan kualitas produk plating (*electroplating inspection*) sebelum masuk ke proses perakitan berikutnya atau siap kirim.

Fitur-fitur utama di modul ini:
- **Tombol Defect Interaktif**: Pilih defect tinggal klik tombol (pill buttons), nilainya nambah (+1) atau berkurang (-1), terus otomatis ngesortir dari defect terbanyak.
- **Traceability Lot ID (Injection & Plating)**: Nyatet Inisial Lot ID Injection, Tanggal & Shift Injection, Tanggal & Shift Plating, serta No. Lot secara presisi.
- **Mode Scan QR Code Kontinu & Auto-Fill**: Barcode QR Code di-scan otomatis dengan kamera menyala terus. Pilihan **Meja** tersimpan otomatis di `localStorage` & dipulihkan saat reset form sehingga tidak perlu pilih meja ulang di scan berikutnya.
- **Deteksi Duplikat Sekali Alert (`duplicateAlertShownFor`)**: Alert duplikat muncul seketika tanpa perlu refresh halaman, dan diproteksi agar hanya muncul 1 kali (tanpa spam popup/suara) selama kamera mengarah ke QR yang sama.
- **Instant Delete Super Cepat (< 5 ms)**: Hapus data di-bypass dari query tabel `notifications`, membuat proses delete berjalan instan di di bawah 5 milidetik.
- **Kolom Qty Gabungan**: Total Qty dan Sampling Qty digabung dalam 1 box input & 1 kolom tabel (`Total / Sampling Pcs`).
- **Optimasi Caching Filter per Plant**: Response halaman index super kenceng (**~64 ms**) karena filter dropdown di-cache per plant.
- **Modal Edit Zero-Scroll**: Layout modal pas di tengah layar tanpa scrollbar samping & preservasi input scalar murni.
- **Proteksi Approval Strict Manual Only**: Approval cuma diperbolehin buat data input manual (`regular`), data verifikasi/QR di-lock total.
- **Traceability Balance Part (FIFO Ketat)**: Pencatatan saldo part sisa lintas lot (`+ Balance Part` & `Gabung Balance Part`), wajib gabung penuh sesuai aturan FIFO (maksimal 1 saldo `OPEN` per Item Part), dilengkapi modal kelola saldo, *Balance Part Logs*, cetak saldo, serta penelusuran Hulu/Hilir di modal Lot Traceability.
- **Default Kosong Injection & Plating**: Kolom `Injection` dan `Plating` pada form input manual tidak lagi mengikuti tanggal/shift Quality hari ini dan tidak auto-fill dari transaksi lama untuk mencegah salah input / bentrok lot.

---

## File-File yang Dipakai (Struktur Kode)

Ini daftar file utama tempat logika modul Plating berada:

- **Model**:
  - `app/Models/PlatingChecksheet.php`
  - `app/Models/PlatingPartBalance.php`
  - `app/Models/PlatingBalanceUsage.php`
  - `app/Models/PlatingPartBalanceLog.php`
- **Controller**:
  - `app/Http/Controllers/PlatingChecksheetController.php`
  - `app/Http/Controllers/PlatingBalanceController.php`
- **Service Layer**:
  - `app/Services/PlatingChecksheetService.php`
  - `app/Services/PlatingBalanceService.php`
  - `app/Services/LotTraceabilityService.php`
- **Form Request (Validasi)**:
  - `app/Http/Requests/StorePlatingChecksheetRequest.php`
  - `app/Http/Requests/UpdatePlatingChecksheetRequest.php`
  - `app/Http/Requests/StorePlatingBalanceRequest.php`
- **Blade Views (Tampilan)**:
  - Index & Tabel: `resources/views/plating/index.blade.php`
  - Form Input: `resources/views/plating/create.blade.php`
  - Modal Edit Form: `resources/views/plating/partials/edit_form.blade.php`
  - Modal Approval Form: `resources/views/plating/partials/edit_approval_form.blade.php`
  - Modal Lot Traceability: `resources/views/components/lot_traceability_modal.blade.php`
  - Cetak & PDF: `resources/views/plating/print.blade.php`, `pdf.blade.php`, & `balance_print.blade.php`
- **JavaScript**:
  - `public/js/checksheet/plating.js`
  - `public/js/checksheet/plating-balance.js`
  - `public/js/checksheet/plating-lot-guard.js`
  - `public/js/traceability/lot-trace.js`

---

## Database & Kolom Tabel (`plating_checksheets`)

Ini skema kolom yang ada di database tabel `plating_checksheets`:

| Nama Kolom | Tipe Data | Nullable? | Penjelasan Singkat |
| :--- | :--- | :---: | :--- |
| `id` | `bigint (unsigned)` | No | ID utama (Auto Increment) |
| `plant_id` | `char(36)` | Yes | ID Plant tempat pengecekan |
| `item_id` | `char(36)` | No | ID Barang yang dicek |
| `qrcode` | `text` | Yes | Data raw string hasil scan QR |
| `part_code` | `varchar` | Yes | Kode Part barang |
| `supplier_id` | `varchar` | Yes | ID Supplier |
| `quantity` | `int` | Yes | Qty per kemasan label QR |
| `unique_code_id` | `varchar` | Yes | ID Unik penelusuran (Traceability) |
| `sap_code` | `varchar` | Yes | Kode SAP barang |
| `qrcode_verifikasi` | `varchar` | Yes | Kode QR khusus verifikasi |
| `date` | `date` | No | Tanggal pengecekan |
| `shift` | `varchar` | No | Shift pengecekan (1, 2, atau 3) |
| `line` | `varchar` | No | Nomor meja / Line pengecekan |
| `injection_date` | `date` | Yes | Tanggal lot moulding injection |
| `injection_shift` | `varchar` | Yes | Shift lot moulding injection |
| `injection_initials` | `varchar` | Yes | Inisial operator lot injection |
| `plating_date` | `date` | Yes | Tanggal lot proses plating |
| `plating_shift` | `varchar` | Yes | Shift lot proses plating |
| `no_lot` | `varchar` | Yes | Nomor lot produksi |
| `total_qty` | `int` | No | Total qty produksi / lot |
| `sampling_qty` | `int` | No | Qty barang yang disampling |
| `total_ok` | `int` | Yes | Jumlah barang OK (`total_qty + qty_from_balance - total_ng`) |
| `total_ng` | `int` | Yes | Jumlah barang NG (Default: 0) |
| `qty_from_balance` | `int (unsigned)` | No | Qty part sisa dari lot sebelumnya yang digabung ke lot ini (Default: 0) |
| `qty_leftover_out` | `int (unsigned)` | No | Qty part sisa aktual yang disimpan keluar dari lot ini ke Balance Part (Default: 0) |
| `continued_from_id` | `bigint (unsigned)` | Yes | Referensi ID checksheet tahap sebelumnya (Mode Continue Lot) |
| `judgment` | `enum('OK','NG')` | No | Keputusan akhir (`OK` / `NG`) |
| `operator_initials` | `varchar` | Yes | Inisial QC (otomatis KAPITAL) |
| `remarks` | `text` | Yes | Catatan tambahan |
| `next_proses` | `varchar` | Yes | Proses selanjutnya |
| `defects` | `json` | Yes | Detail defect (JSON array) |
| `cycle_time` | `int` | Yes | Actual cycle time (detik) |
| `standard_cycle_time` | `int` | Yes | Standar cycle time (detik) |
| `approval_status` | `varchar` | Yes | Status approval (`Pending`/`Approved`/`Rejected`) |
| `kashift_qc` | `varchar` | Yes | Nama Ka Shift QC yang approve |
| `supervisor_qc` | `varchar` | Yes | Nama Supervisor QC yang approve |
| `asst_manager_qc` | `varchar` | Yes | Nama Asst Manager QC yang approve |
| `manager_qc` | `varchar` | Yes | Nama Manager QC yang approve |
| `rejection_remarks` | `text` | Yes | Alasan penolakan approval |

> **Tips Performa Index**: Tabel ini dilengkapi B-Tree composite index `idx_plating_plant_date_shift` (`plant_id`, `date`, `shift`), `idx_plating_plant_line` (`plant_id`, `line`), serta index `plating_checksheets_unique_sap_idx` (`unique_code_id`, `sap_code`) agar kueri pencarian filter & validasi QR Code berjalan super cepat (**< 1 ms**).

---

## Contoh Kode & Fitur-Fitur Utama

### 1. Tombol Defect Interaktif (Pill Buttons)
Pas item dipilih di form, JavaScript (`plating.js`) otomatis merender tombol-tombol defect berdasarkan atribut `data-defects` milik barang.

Contoh Kode Handler JS (`public/js/checksheet/plating.js`):
```javascript
// Render tombol defect dinamis dari atribut item yang dipilih
renderDefectButtons(defects) {
    let html = '';
    defects.forEach(d => {
        html += `<button type="button" class="btn btn-outline-danger btn-sm defect-btn-click mr-1 mb-1" data-defect="${d}">
            ${d} <span class="badge badge-light ml-1 defect-count">0</span>
        </button>`;
    });
    $('#defectButtonsContainer').html(html);
}
```

### 2. Dual Input Mode (Scan QR & Manual)
Script otomatis memisah string hasil tembakan barcode scanner untuk mendeteksi `part_code`, `supplier_id`, `quantity`, `unique_code_id`, dan `sap_code`.

Contoh Kode Auto-Parse Scan QR (`public/js/checksheet/plating.js`):
```javascript
// Parsing data string dari barcode QR Code Plating
parseQrData(qrString) {
    const parts = qrString.split('|');
    if (parts.length >= 5) {
        return {
            partCode: parts[0].trim(),
            supplierId: parts[1].trim(),
            quantity: parseInt(parts[2]) || 0,
            uniqueCodeId: parts[3].trim(),
            sapCode: parts[4].trim()
        };
    }
    return null;
}
```

### 3. Tampilan Qty Gabungan (Total / Sampling)
Input `total_qty` dan teks `/ samplingDisplay` disatuin di dalem 1 box input ramping (38px).

Contoh Kode Form Blade (`resources/views/plating/create.blade.php`):
```html
<!-- Input Qty Gabungan Total / Sampling -->
<td class="align-middle" style="min-width: 120px; max-width: 160px;">
    <div class="d-flex align-items-center justify-content-center form-control form-control-sm px-2 py-0 overflow-hidden" style="background-color: #ffffff !important; border: 1px solid #d1d5db; height: 38px; gap: 2px;">
        <input type="number" class="border-0 text-center font-weight-bold shadow-none m-0" name="total_qty" id="totalQtyInput" placeholder="-" min="0" required style="background: transparent !important; box-shadow: none !important; width: 50%; min-width: 40px; font-size: 0.85rem; outline: none; padding: 0;">
        <span class="font-weight-bold text-dark text-nowrap" id="samplingDisplay" style="user-select: none; font-size: 0.85rem; white-space: nowrap;">/ -</span>
    </div>
    <input type="hidden" name="sampling_qty" id="samplingQtyInput" value="0">
</td>
```

Contoh Auto Calculation JS (`public/js/checksheet/plating.js`):
```javascript
// Hitung otomatis sampling_qty saat total_qty diketik
$('input[name="total_qty"]').on("input change", function () {
    const lotSize = parseInt($(this).val()) || 0;
    const sampleSize = getSampleSize(lotSize);
    $('input[name="sampling_qty"]').val(sampleSize).trigger("input");
    $('#samplingDisplay').text("/ " + (sampleSize > 0 ? sampleSize : "-"));
});
```

### 4. Proteksi Approval Strict Manual Only
Approval cuma diperbolehkan buat data input manual (`entry_method = 'regular'`).

Contoh Kode Controller Bulk Approve (`app/Traits/HasChecksheetApproval.php`):
```php
// Filter ketat bulk approval hanya untuk data regular/manual
public function bulkApprove(Request $request)
{
    $query = $this->getModelClass()::where(function ($q) {
        $q->where('entry_method', 'regular')
          ->orWhereNull('entry_method');
    });

    // Proses approve massal...
}
```

---

## Performa & Optimasi Query

Contoh Kode Filter Caching (`app/Http/Controllers/PlatingChecksheetController.php`):
```php
// Cache dropdown filter per Plant ID selama 30 menit
$items = \Illuminate\Support\Facades\Cache::remember("plating_filter_items_{$plantId}", 1800, function () use ($plantId) {
    return Item::where('plant_id', $plantId)->orderBy('name')->get();
});
```

Contoh Kode Preservasi Filter Scalar di Modal Edit (`resources/views/plating/partials/edit_form.blade.php`):
```php
{{-- Preservasi filter scalar agar parameter array tidak terkorupsi --}}
@php
    $formFields = ['item_id', 'date', 'shift', 'line', 'total_qty', 'sampling_qty', 'total_ok', 'total_ng', 'judgment', 'operator_initials', 'remarks', 'next_proses', 'defects', '_token', '_method', 'id'];
@endphp
@foreach(request()->all() as $key => $value)
    @if(!in_array($key, $formFields) && is_scalar($value))
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endif
@endforeach
```

---

## Detail Perubahan Terakhir Blade Views (`create.blade.php` & `index.blade.php`)

### 1. Form Input Plating (`resources/views/plating/create.blade.php`)

* **Mode Scan QR Code & Flag Optional (`data-scan-optional="1"`)**:
  - Kolom lot **Injection** (`injection_date`, `injection_shift`, `injection_initials`) dan **Plating** (`plating_date`, `plating_shift`, `no_lot`) ditambahkan atribut `data-scan-optional="1"`.
  - Saat mode Scan QR aktif, script JS otomatis menyembunyikan header/cell (`thInjection`, `thPlating`, `tdInjection`, `tdPlating`) serta melepas atribut `required` agar input via scanner QR berjalan instan tanpa terhambat validasi form manual.
  
  ```html
  <td class="align-middle" id="tdInjection">
      <input type="date" class="form-control form-control-sm mb-1" name="injection_date" id="injectionDateInput" value="{{ $defaultDate }}" data-scan-optional="1">
      <select class="form-control form-control-sm mb-1" name="injection_shift" id="injectionShiftInput" data-scan-optional="1">...</select>
      <input type="text" class="form-control form-control-sm text-center" name="injection_initials" id="injectionInitialsInput" oninput="this.value = this.value.toUpperCase()" placeholder="Inisial" data-scan-optional="1">
  </td>
  ```

* **Traceability Inisial Lot Injection (`injection_initials`)**:
  - Penambahan field inisial operator lot moulding (`injection_initials`) dengan format uppercase otomatis.
  - Fitur `fetchLastData()` AJAX otomatis mengisi inisial injection, tanggal, shift, dan nomor meja dari transaksi sebelumnya.

* **UI Form Compact**:
  - Penggabungan box input `total_qty` dan label sampling `/ samplingDisplay` dalam satu container `form-control-sm` (height: 38px) untuk menghemat ruang vertical pada layar 1920x1080.

---

### 2. Tabel Index Plating (`resources/views/plating/index.blade.php`)

* **Standardisasi Header Tabel**:
  - Mengubah label header dari `Quality (Tgl / Shift)` menjadi **`Checked (Tgl / Shift)`** untuk membedakan antara tanggal pemeriksaan QC dan tanggal lot produksi.
  - Mengubah label `Total Qty` menjadi **`Qty (Total / Check)`**.

  ```html
  <th rowspan="2" class="bg-light align-middle">Checked<br>(Tgl / Shift)</th>
  <th rowspan="2" class="align-middle">Qty<br>(Total / Check)</th>
  ```

* **Pembersihan Icon & Auto-Fit Layout Detail NG**:
  - Menghapus icon `<i class="fas fa-tag"></i>` pada kolom **Item Part / Part No** agar tampilan tabel lebih bersih.
  - Mengubah `table-layout: fixed` menjadi `table-layout: auto` dan menambahkan `white-space: nowrap;` pada container **Detail NG** (`pcsLines` & `nameLines`) agar rincian nama defect tidak terpotong (wrapping).

  ```html
  <td colspan="2" class="align-middle" style="padding: 0px !important; vertical-align: middle !important; white-space: nowrap;">
      <table style="width: 100% !important; border-collapse: collapse !important; border: none !important; table-layout: auto;">
  ```

* **Dynamic Permission Handling**:
  - Pengecekan izin fitur `export`, `edit`, dan `delete` yang terintegrasi dengan `AppMenu` dan Role `admin`.

---

## Update Performa & Logika Scan Kontinu (September 2026)

### 1. Persistence Pilihan Meja (`selectedLine` & `localStorage`)
* Pilihan **Meja** (`#lineSelect`) disimpan secara otomatis pada `localStorage` (`qc_last_line_plating`) dan memori kelas `PlatingCreate`.
* Saat method `resetState()` dieksekusi setelah simpan data sukses, `restorePersistentFields()` dipanggil secara instan untuk memulihkan pilihan Meja.
* Operator tidak perlu lagi memilih Meja secara manual untuk scan QR ke-2, ke-3, dan seterusnya.

### 2. Peringatan QR Duplikat Sekali Tampil (`duplicateAlertShownFor`)
* Saat QR yang baru saja disimpan atau terdeteksi duplikat dibaca oleh kamera, modal Swal `QR-Code Duplicate` muncul seketika tanpa perlu mereload halaman.
* Diproteksi oleh variabel `duplicateAlertShownFor` dan `lastScannedText` sehingga saat kamera berada di atas QR Code yang sama, peringatan duplikat **hanya muncul 1 kali** (tidak terjadi looping suara atau penumpukan popup Swal).
* Flag di-reset secara otomatis ketika kamera digeser ke QR Code baru.

### 3. Performa Hapus Instan (< 5 ms)
* Pelepasan trait `HasDeleteNotification` dari `PlatingChecksheet.php` meniadakan kueri pencarian ke tabel `notifications`.
* Eksekusi perintah `DELETE` langsung memotong waktu proses menjadi **< 5 milidetik**.

---

---

## Update Fitur Traceability Balance Part (Desember 2026)

Fitur **Balance Part** mencatat dan melacak part sisa (*hasuu*) lintas lot produksi pada modul Plating Checksheet Karawang secara atomik (*pessimistic lock*) dan sesuai standar **FIFO (1 lot lama langsung habis di 1 lot baru)**.

### 1. Skema Tabel Pendukung
Dibangun melalui migrasi `2026_12_02_110000_create_plating_part_balances_tables.php` dan `2026_12_03_140000_deduplicate_open_plating_part_balances.php`:

| Tabel | Fungsi Utama | Kolom Kunci |
| :--- | :--- | :--- |
| `plating_part_balances` | Menyimpan saldo part sisa per lot | `item_id`, `source_checksheet_id` (`null` jika input manual), `plating_date`, `plating_shift`, `no_lot`, `qty_awal_sisa`, `qty_sisa`, `status` (`OPEN`, `COMPLETED`, `SUPERSEDED`, `VOID`), `remarks` |
| `plating_balance_usages` | Relasi *many-to-many* sumber saldo ke lot pemakai | `balance_id`, `source_checksheet_id`, `source_no_lot`, `target_checksheet_id`, `qty_used`, `qty_before`, `qty_after` |
| `plating_part_balance_logs` | Riwayat audit mutasi saldo | `balance_id`, `user_name`, `action_type` (`IN_CHECK`, `IN_MANUAL`, `OUT_USED`, `RESTORE_DELETE`, `ADJUST_MANUAL`, `SUPERSEDED`, `VOID`), `qty_before`, `qty_change`, `qty_after`, `description` |

### 2. Aturan Bisnis & Alur Transaksi
- **Maksimal 1 Saldo `OPEN` per Item Part**: Setiap kali ada saldo baru masuk (`IN_CHECK` atau `IN_MANUAL`) maupun koreksi saldo aktif, saldo `OPEN` lama untuk `item_id` yang sama otomatis ditutup menjadi `SUPERSEDED` (*Replaced by Newer*). Pencatatan log `SUPERSEDED` dieksekusi **sebelum** log saldo terbaru agar saldo paling update selalu berada di baris teratas *Balance Part Logs*.
- **Wajib Gabung Penuh (Strict FIFO)**:
  - Saat memilih Item Part yang memiliki saldo `OPEN`, form Create menampilkan box **Gabung Balance Part** (default tidak tercentang / *opt-in*).
  - Jika dicentang, input qty gabungan disembunyikan (`type="hidden"`) dan otomatis mengirim penuh sebesar `qty_sisa` tersedia; `PlatingBalanceService::consumeBalances()` menolak pengurangan sebagian (`$qtyUsed !== (int) $balance->qty_sisa`).
  - `total_ok` dihitung sebagai `total_qty + qty_from_balance - total_ng`, sedangkan `qty_leftover_out` (`+ Balance Part`) berdiri independen (tidak memotong `total_ok`) agar mencerminkan fisik sisa aktual di penyimpanan.
- **Indikator `(+X)` di Index, Print, dan PDF**: Baris checksheet yang menggabungkan saldo menampilkan `(+qty_from_balance)` dengan warna `text-dark` di bawah angka **OK**.
- **Hak Akses & Audit Alasan (Opsi 1)**:
  - **Inspector (Plant Karawang) ke atas** (`PlatingBalanceService::canEditBalanceQty()`) dapat melakukan **inline edit `Balance Qty`** (termasuk ubah ke `0` untuk menghapus) melalui modal *Manage Plating Balance Part*, dan **wajib mengisi alasan perubahan** minimal 3 karakter pada popup konfirmasi SweetAlert2.
  - Setiap kali saldo diperbarui (inline edit maupun update dari checksheet), kolom `remarks` pada tabel `plating_part_balances` otomatis dikosongkan (`null` / tampil `-`) agar tidak menyimpan keterangan usang dari input manual sebelumnya, sementara alasan lengkap tercatat di `plating_part_balance_logs.description` dan `ActivityLogger`.
  - Tombol **`+ Input Manual`** (`storeManual` / `StorePlatingBalanceRequest`) dan **`void`** tetap dibatasi khusus **Karu/Kashift QC ke atas** (`PlatingBalanceService::MANAGE_ROLES`).
- **Sinkronisasi Edit & Hapus Checksheet**:
  - Edit checksheet menyinkronkan delta `qty_leftover_out` dan identitas lot (`syncOnUpdate`), serta menolak perubahan identitas lot jika part sisa sudah terpakai lot baru.
  - Hapus checksheet (`handleChecksheetDelete`) memblokir hapus jika saldo keluarnya sudah digabung ke lot baru, atau memulihkan saldo (`RESTORE_DELETE`) bila checksheet yang dihapus adalah lot pemakai.

### 3. Integrasi Lot Traceability & Form Input
- **Link Traceability di Tabel Index (`plating/index.blade.php`)**: Nomor lot produksi hanya diberi garis bawah (*clickable*) apabila checksheet sudah terhubung dengan **Performance Test / Cross Cut**, sudah menggabung saldo (`qty_from_balance > 0`), atau part sisanya sudah digabungkan ke lot baru (`has_used_leftover`). Checksheet dengan saldo `OPEN` yang belum dipakai lot mana pun tidak langsung berstatus terhubung.
- **Modal Lot Traceability (`lot_traceability_modal.blade.php` & `lot-trace.js`)**: Menampilkan panel **Sumber Balance Part (Gabungan dari Lot Lama)** dan **Penyaluran Balance Part (Dipakai oleh Lot Baru)** lengkap dengan tombol lompat (`Trace Lot Asal` / `Trace Lot Baru`) 1 sequence langsung sesuai aturan FIFO (maksimal 2 lot dalam 1 packing).
- **Default Kosong Injection & Plating**: Pada `resources/views/plating/create.blade.php`, field `Injection (Date / Shift / Initials)` dan `Plating (Date / Shift / Lot No)` kini kosong secara default (tanpa `$defaultDate`/`$defaultShift` dan tanpa auto-fill `plating.last_data`) agar inspector wajib mengisi identitas lot aktual.

---

## Checklist Perintah Penting (Cheat Sheet)

Kalau abis ngedit kode atau update database pada modul Plating, jalanin perintah ini:
```bash
# Clear cache Laravel
php artisan config:clear
php artisan view:clear
php artisan cache:clear

# Cek syntax PHP, PHPStan, JS, & Blade
php -l app/Services/PlatingChecksheetService.php
php -l app/Services/PlatingBalanceService.php
php -l app/Http/Controllers/PlatingChecksheetController.php
php -l app/Http/Controllers/PlatingBalanceController.php
node -c public/js/checksheet/plating.js
node -c public/js/checksheet/plating-balance.js
php scripts/qa-check.php
```

---
*Dokumentasi ini dibuat oleh Irfan (Service Quality) — diperbarui 7 Desember 2026.*


# Laporan Isu Keseluruhan (Dashboard Dinamis)

Berdasarkan tinjauan keseluruhan pada proyek **Dashboard Dinamis**, berikut adalah beberapa masalah utama yang ditemukan beserta dengan perbaikan yang telah diterapkan:

## 1. Koneksi Database Gagal (No Connection / PDO Exception)
**Deskripsi Masalah:**
Sistem gagal mengkoneksikan ke database kustom saat menambahkan tabel dari database eksternal. Terdapat pesan error: `Gagal: could not find driver` dan `No connection could be made because the target machine actively refused it`.
**Akar Masalah:**
1. Ekstensi PDO driver untuk database spesifik pada server (seperti pdo_mysql / pdo_pgsql) kemungkinan tidak aktif di konfigurasi `php.ini`.
2. Port default pada host tujuan tidak terbuka/menolak koneksi secara aktif (biasanya dikarenakan firewall atau service database sedang mati/terhenti).
**Status:** Solusi tingkat server/environment telah dijelaskan sebelumnya.

## 2. Dropdown Enum Tidak Muncul di Modal Tambah & Edit Data
**Deskripsi Masalah:**
Saat pengguna mencoba untuk menambahkan atau mengedit record data pada sebuah tabel yang memiliki kolom dengan tipe pilihan terbatas (`Enum`), UI menampilkan kolom tersebut sebagai form teks biasa (input textbox) bukan *dropdown select* yang seharusnya.
**Akar Masalah:**
Pada file `_add_modal.blade.php` dan `_edit_modal.blade.php`, logika *conditional rendering* HTML input hanya memvalidasi tipe data native secara harfiah (misal: `$column->type == 'enum'`). Hal ini bermasalah apabila sebuah kolom aslinya didefinisikan sebagai string/varchar di level skema fisik, namun diatur menggunakan struktur *options values* pada metadatanya.
**Penyelesaian:**
Logika condition telah diupdate di kedua file (baris ~41) menjadi:
`@elseif($column->type == 'enum' || $column->type == 'select' || $column->type == 'radio' || $column->type == 'checkbox' || (!empty($column->options['values']) && is_array($column->options['values'])))`
Saat ini form otomatis memprioritaskan rendering dropdown (Select) asalkan kolom tersebut terdeteksi memiliki data opsi valid.

## 3. Bug Potensial: Deteksi Duplikat Kolom Tidak Berfungsi Semestinya
**Deskripsi Masalah:**
Pada saat proses penambahan kolom baru melalui `DynamicTableController@storeColumn`, terdapat proses pengecekan nama kolom agar tidak ganda.
```php
$exists = TableColumn::where('dynamic_table_id', $dynamicTable->id)
    ->where('column_name', $request->input('column_name'))
    ->exists();
```
**Akar Masalah:**
Objek `$request` (dari form UI) tidak pernah mengirimkan field `column_name`, hanya mengirimkan `name` (Label Kolom). Akibatnya, `column_name` yang di-check selalu `null`. Jika pengguna memasukkan kolom duplikat, sistem akan mengabaikan validasi dan mencoba memaksa operasi ke *Schema Manager*, yang pada akhirnya akan menghasilkan *Database Exception (Query Exception)*.
**Penyelesaian:**
Masalah ini telah diperbaiki di dalam `DynamicTableController.php`. Cek validasi sekarang menggunakan hasil konversi format nama, sesuai dengan logika yang akan disimpan ke database:
```php
$columnName = $request->input('column_name') ?: Str::snake(Str::slug($request->input('name'), '_'));
```

## 4. Saran & Optimalisasi Lanjutan (Improvement)
1. **Validasi Tipe Data Dropdown Dinamis:** Sebaiknya menambahkan validasi backend saat baris baru dibuat untuk mengunci nilai agar hanya bisa diisi dari opsi yang terdaftar.
2. **Koneksi Test Database:** Dalam `DatabaseConnectionController`, sebelum menyimpan data kredensial koneksi, sebaiknya ada mekanisme "Test Connection" untuk meminimalisasi error Exception saat pengguna mencoba mendaftarkan tabel eksternal.
3. **Peringatan Auto-Increment Multiple:** Laravel *Schema Builder* tidak mengizinkan lebih dari satu kolom auto increment pada tabel. Walaupun UI sudah ada peringatan `enumWarning` / `autoIncrementWarning`, validasi solid dari sisi backend tetap dipertahankan.

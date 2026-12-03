# MANUAL BOOK MANXMARKET

## Aplikasi Kasir dan Manajemen Grosir

| Informasi dokumen | Keterangan |
| --- | --- |
| Status | Draf 0.8, disesuaikan dengan source dan screening desktop lokal pada 1 Desember 2026; perlu uji lanjut |
| Nama aplikasi | MANXMARKET POS & Grosir System |
| Jenis aplikasi | Aplikasi web |
| Pengguna | Owner, kasir, petugas gudang, pembeli, administrator |
| Versi aplikasi | Laravel Framework `^13.0`; PHP `^8.3` |

> **Catatan:** Repository source code tersedia pada GitHub (lihat [Subbab 2.1](#21-source-code-aplikasi)). Working copy ini tidak memiliki metadata Git, sehingga branch dan commit yang dipakai saat pemeriksaan tidak dapat dipastikan. Konfirmasikan alamat server dan identitas toko dengan administrator. Jangan memasukkan password, API key, atau rahasia konfigurasi. Screenshot masih placeholder; screening lokal bukan pengganti uji penerimaan pada deployment toko.

## PRAKATA

Manual ini menjelaskan pemasangan dan penggunaan MANXMARKET berdasarkan source yang tersedia, termasuk rute, controller, tampilan, konfigurasi, migration, seeder, skrip startup, skrip backup, serta README. Tautan repository dicantumkan pada Subbab 2.1. Working copy tidak memiliki metadata Git, sehingga branch dan commit yang dipakai saat pemeriksaan belum dapat dipastikan.

MANXMARKET mencatat transaksi kasir, produk dan stok, pembayaran piutang, serta laporan. `composer.json` menetapkan Laravel Framework `^13.0` dan PHP `^8.3`; `composer.lock` mengunci Laravel Framework `v13.44.1` pada source yang diperiksa. PHPUnit untuk screening ini dijalankan dengan PHP XAMPP 8.3.37; PHP CLI default yang mula-mula terdeteksi adalah 8.1.10 dan tidak memenuhi syarat proyek. Gunakan PHP 8.3 atau lebih baru untuk Composer, Artisan, dan web server.

Dokumen ini masih berupa draf. Screening desktop lokal pada 1 Desember 2026 mencakup alur baca utama dan simulasi QRIS; belum ada bug terkonfirmasi pada alur yang dicoba. Namun, 125 dari 145 test PHPUnit gagal dengan respons 404, termasuk `GET /login`; penyebabnya belum diketahui. Alur transaksi yang mengubah data belum dijalankan. Administrator tetap perlu menguji alur tersebut dan memvalidasi panduan pada deployment yang akan dipakai.

## DAFTAR ISI

- [Prakata](#prakata)
- [Daftar Isi](#daftar-isi)
- [Daftar Gambar](#daftar-gambar)
- [Bab 1 Pendahuluan](#bab-1-pendahuluan)
- [1.7 Alur operasional](#17-alur-operasional)
- [Bab 2 Instalasi dan Konfigurasi](#bab-2-instalasi-dan-konfigurasi)
- [Bab 3 Petunjuk Penggunaan Program](#bab-3-petunjuk-penggunaan-program)
- [Bab 4 Penutup](#bab-4-penutup)
- [Daftar Pustaka](#daftar-pustaka)
- [Lampiran A: Panduan Screenshot](#lampiran-a-panduan-screenshot)
- [Lampiran B: Daftar Pemeriksaan Operator dan Keamanan](#lampiran-b-daftar-pemeriksaan-operator-dan-keamanan)
- [Riwayat Revisi](#riwayat-revisi)

> Nomor halaman tidak dicantumkan karena dokumen ini berformat Markdown.

## DAFTAR GAMBAR

Daftar gambar memuat flowchart operasional dan placeholder screenshot. Tambahkan screenshot aplikasi hanya setelah aplikasi dijalankan dengan data uji dan semua data pribadi disamarkan.

| Nomor | Halaman/modul | Berkas |
| --- | --- | --- |
| 1 | Login | `01-login.png` |
| 2 | Laporan owner | `02-owner-laporan.png` |
| 3 | POS dan keranjang | `03-kasir-pos.png` |
| 4 | Pembayaran POS | `04-kasir-pembayaran.png` |
| 5 | Riwayat transaksi | `05-riwayat-transaksi.png` |
| 6 | Buku piutang | `06-buku-piutang.png` |
| 7 | Inventaris | `07-inventaris-produk.png` |
| 8 | Form produk | `08-form-produk.png` |
| 9 | Penyesuaian stok | `09-penyesuaian-stok.png` |
| 10 | Manajemen akun | `10-manajemen-akun.png` |
| 11 | Pengaturan toko | `11-pengaturan-toko.png` |
| 12 | Portal pembeli | `12-portal-pembeli.png` |
| 13 | Flowchart alur operasional | `flowchart-manxmarket.svg` |

Screenshot belum dilampirkan. Panduan pengambilannya ada di [Lampiran A](#lampiran-a-panduan-screenshot).

> Nomor halaman belum dicantumkan karena dokumen masih berformat Markdown dan belum memiliki tata letak halaman tetap.

## BAB 1 PENDAHULUAN

### 1.1 Deskripsi program

MANXMARKET adalah aplikasi web untuk operasional kasir dan pengelolaan grosir. Aplikasi menyimpan data pengguna, produk, transaksi, stok, pembayaran piutang, dan pengaturan toko pada database. Setelah login, halaman awal mengikuti peran akun: owner diarahkan ke laporan, kasir ke POS, gudang ke inventaris, dan pembeli ke portal. Source saat ini menggunakan Laravel 13 dan mensyaratkan PHP 8.3 atau lebih baru.

### 1.2 Tujuan dan manfaat

MANXMARKET dibuat untuk membantu pengguna:

- mencatat penjualan dan metode pembayaran melalui POS;
- mencari produk menggunakan nama, SKU, atau barcode;
- mengelola katalog, kategori, harga, gambar produk, dan persediaan;
- mencatat pembayaran tempo secara bertahap;
- melihat riwayat transaksi dan mutasi stok;
- memantau laporan penjualan dan mengunduh laporan CSV sebagai owner;
- membatasi akses menu berdasarkan peran akun.

### 1.3 Pengguna aplikasi

| Peran | Penggunaan utama | Akses yang tersedia |
| --- | --- | --- |
| Owner | Mengawasi kegiatan toko | Laporan, POS, transaksi, piutang, inventaris, akun, pengaturan, portal pembeli, dan endpoint pergantian sesi yang dibatasi ke owner |
| Kasir | Melayani transaksi pelanggan | POS, transaksi, pembayaran piutang, dan pendaftaran pembeli dari POS |
| Gudang | Mengelola barang dan persediaan | Produk, kategori, mutasi stok, opname, dan riwayat stok |
| Pembeli | Melihat informasi akun belanja | Portal, saldo/tagihan, riwayat belanja, dan katalog |

### 1.4 Teknologi yang digunakan

| Komponen | Teknologi atau acuan source |
| --- | --- |
| Bahasa dan framework server | PHP `^8.3`, Laravel Framework `^13.0` (`composer.json`) |
| Database | MySQL; README memakai MySQL 8.x sebagai acuan. Versi database deployment perlu dikonfirmasi administrator. |
| Tampilan | Blade, HTML, CSS, Tailwind CSS, JavaScript |
| Pengelolaan aset | Vite dan npm, untuk membangun ulang aset frontend |
| Autentikasi | Login berbasis sesi Laravel |
| Server lokal untuk pengembangan | Apache/Laragon, `php artisan serve`, atau `start.bat` pada Windows. `start.bat` hanya bind ke `127.0.0.1:8000`. |

### 1.5 Fitur-fitur yang tersedia

| Fitur | Keterangan |
| --- | --- |
| POS | Memilih produk, mengatur kuantitas, menghitung total, memilih pelanggan, dan menyimpan transaksi |
| Harga grosir | Menyediakan aturan harga atau potongan berdasarkan jumlah pembelian produk |
| Pembayaran | Mencatat pembayaran tunai, QRIS, atau tempo sesuai data transaksi |
| Inventaris | Menambah produk dan kategori, menyimpan gambar JPG/JPEG/PNG/WebP maksimal 2 MB di `public/assets/produk/`, mencari katalog, dan melihat stok |
| Mutasi stok | Mencatat stok masuk, koreksi stok, opname fisik, dan riwayat pergerakan |
| Transaksi | Mencari nota berdasarkan kata kunci, rentang tanggal, status, atau metode pembayaran; mencetak ulang struk |
| Void | Owner dapat membatalkan transaksi dengan alasan; catatan transaksi tetap tersimpan |
| Piutang | Melihat tagihan, sisa utang, jatuh tempo, cicilan, dan riwayat pembayaran |
| Laporan | Menampilkan ringkasan penjualan dan menyediakan ekspor CSV untuk owner |
| Manajemen pengguna | Owner dapat membuat akun dengan peran yang tersedia dan mengubah status aktif akun |
| Pengaturan toko | Menyimpan identitas toko, footer struk, payload QRIS, dan nilai hari tempo bawaan. Checkout saat ini menggunakan 14 hari sebagai nilai awal. |
| Portal pembeli | Menampilkan informasi akun pembeli, tagihan, riwayat transaksi, dan katalog |

### 1.6 Ruang lingkup dan batasan aplikasi

MANXMARKET mencakup pencatatan transaksi kasir, data produk, stok, piutang, laporan, pengaturan toko, dan portal pembeli. Portal tidak menyediakan checkout mandiri. Aplikasi membentuk payload QRIS secara lokal dari payload statis merchant dan tidak mengonfirmasi penerimaan dana. Jika payload merchant kosong, frontend memiliki payload contoh, bukan QR untuk menerima pembayaran toko. Kasir harus memverifikasi dana melalui kanal merchant sebelum menyelesaikan transaksi. Source yang diperiksa juga belum menyediakan modul retur parsial, pembelian supplier, atau tutup shift kas.

Aplikasi tidak menggantikan pencatatan akuntansi resmi atau prosedur operasional toko. Pengguna perlu memeriksa data penting, terutama jumlah uang, stok hasil opname, status pembayaran, dan alasan void. Fitur yang belum tersedia pada source tidak dibahas sebagai fungsi aplikasi.

### 1.7 Alur operasional

Flowchart berikut merangkum hubungan antara inventaris, kasir, pembayaran, piutang, portal pembeli, dan laporan. Ikuti pemeriksaan pada setiap langkah sebelum menyelesaikan transaksi. Untuk QRIS, kasir tetap perlu memastikan dana diterima melalui kanal merchant.

![Flowchart rinci alur operasional MANXMARKET](images/manual/13-flowchart-manxmarket.png)

*Gambar 13. Flowchart alur operasional MANXMARKET.* [Buka versi SVG](flowchart-manxmarket.svg).

## BAB 2 INSTALASI DAN KONFIGURASI

> Petunjuk ini menjadi acuan instalasi baru. Sesuaikan nama folder, database, domain, izin file, dan detail server dengan lingkungan yang dipakai. Jangan menjalankan migration atau seeder pada database toko yang sudah berisi data tanpa rencana dan backup.

### 2.1 Source code aplikasi

Source utama berada di direktori proyek yang memuat `artisan`. Repository source code tersedia di [GitHub MANXMARKET](https://github.com/manxx991/manxmarket). Working copy ini tidak memiliki metadata Git, sehingga branch dan commit yang dipakai saat pemeriksaan tidak dapat dipastikan.

| Lokasi | Kegunaan |
| --- | --- |
| `app/` | Model, controller, service, dan aturan aplikasi |
| `routes/web.php` | Rute halaman web dan endpoint aplikasi |
| `resources/views/` | Tampilan Blade |
| `resources/css/` dan `resources/js/` | Source aset frontend |
| `public/` | Aset yang disajikan web server; gambar produk unggahan baru ada di `public/assets/produk/` |
| `database/migrations/` | Definisi skema database |
| `database/seeders/` | Seeder akun awal |
| `start.bat` | Peluncur server pengembangan lokal Windows; tidak memasang dependensi atau mengatur database |
| `backup.bat` | Skrip lokal dengan path dan user database hardcoded; audit serta ubah sebelum digunakan. Keberadaannya tidak memasang jadwal. |
| `database/backups/db_manxmarket.sql` | Dump lokal sensitif yang diabaikan Git dan tidak tersedia otomatis setelah clone. Asal dan kesesuaiannya dengan release deployment belum diverifikasi. Administrator harus mengesahkannya sebelum impor. |
| `.env.example` | Contoh nama konfigurasi lingkungan |
| `composer.json` dan `composer.lock` | Dependensi PHP |
| `package.json` dan `package-lock.json` | Script dan dependensi build frontend |
| `README.md` | Ringkasan fitur dan acuan teknologi proyek |

`backup.bat` menetapkan secara hardcoded executable `mysqldump`, database `db_manxmarket`, user `root`, folder backup `D:\laragon\backups\db_manxmarket\`, folder OneDrive pada profil pengguna tertentu, dan retensi tujuh hari. Skrip tidak meminta password secara interaktif. Jangan jalankan di mesin lain sebelum administrator memeriksa target database, mengamankan autentikasi, dan mengganti seluruh path/koneksi. Skrip tidak membuktikan Task Scheduler atau salinan offsite berfungsi.

Jangan mengirim `.env`, dump database, atau kredensial bersama source code.

#### Diagram struktur folder proyek

Diagram berikut menunjukkan komponen utama, bukan seluruh file Laravel:

```text
MANXMARKET/
├── app/
│   ├── Http/Controllers/
│   ├── Models/
│   ├── Providers/
│   └── Services/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   ├── seeders/
│   └── backups/
├── docs/
├── public/
│   └── assets/
│       ├── js/
│       └── produk/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── storage/
├── tests/Feature/
├── node_modules/
├── vendor/
├── .env.example
├── artisan
├── backup.bat
├── composer.json
├── package.json
├── phpunit.xml
└── start.bat
```

Folder `app/` berisi controller, model, layanan bisnis, dan provider; `database/` memuat migration dan seeder; `resources/views/` memuat tampilan Blade. Gambar produk baru berada di `public/assets/produk/`. `vendor/` dan `node_modules/` dibuat oleh Composer/npm. `database/backups/` adalah folder lokal yang dapat memuat data sensitif dan tidak boleh diunggah ke repository.

### 2.2 Persiapan instalasi

Siapkan hal-hal berikut sebelum memasang aplikasi:

1. Komputer atau hosting dengan PHP 8.3 atau lebih baru, sesuai `composer.json`, beserta ekstensi Laravel dan driver database yang diperlukan.
2. Composer untuk memasang dependensi PHP.
3. MySQL 8.x atau versi yang disetujui administrator proyek.
4. Node.js dan npm bila aset frontend perlu dibangun ulang. CI proyek saat ini menggunakan Node.js 24.
5. Akses terminal dan editor untuk mengatur `.env`.
6. Nama database, username, password database, URL aplikasi, dan domain yang telah disiapkan.
7. Akses backup bila aplikasi dipasang ulang atau dipindahkan dari server lama.

Salin `.env.example` menjadi `.env` hanya untuk instalasi baru. Jangan menimpa `.env` pada aplikasi yang sudah berjalan karena file itu berisi konfigurasi dan rahasia lingkungan. `.env.example` menetapkan `DB_CONNECTION=sqlite`; untuk panduan instalasi MySQL di bawah, ganti koneksi ke `mysql` dan isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, serta `DB_PASSWORD` dengan nilai lingkungan tujuan.

### 2.3 Instalasi pada komputer lokal

Contoh ini menggunakan Windows dan Laragon. Ganti jalur contoh sesuai direktori yang memuat `artisan`.

1. Pasang PHP 8.3 atau lebih baru dan pastikan PHP CLI serta web server menggunakan runtime yang sesuai.
2. Jalankan Laragon, lalu hidupkan Apache dan MySQL.
3. Buka terminal pada direktori proyek.
4. Periksa PHP dan Composer, lalu pasang dependensi terkunci:

   ```powershell
   php -v
   composer --version
   composer install
   ```

   Hentikan proses jika PHP CLI di bawah 8.3. Jangan memakai `php artisan` sebelum beralih ke runtime yang memenuhi syarat.

5. Untuk instalasi baru, salin file konfigurasi contoh:

   ```powershell
   Copy-Item .env.example .env
   ```

6. Buat database kosong melalui HeidiSQL atau alat administrasi MySQL.
7. Atur koneksi database pada bagian [Konfigurasi Database](#25-konfigurasi-database).
8. Isi `APP_URL` sesuai alamat lokal yang dipakai.
9. Pastikan Composer install selesai dengan PHP 8.3 atau lebih baru. Buat kunci aplikasi dan jalankan migration hanya setelah memastikan database target kosong dan benar:

   ```powershell
   php artisan key:generate
   php artisan migrate
   ```

10. Bila perlu membangun aset frontend, jalankan:

   ```powershell
   npm ci
   npm run build
   ```

11. Buat akun awal dengan mengikuti [Pembuatan akun](#26-pembuatan-akun-awal).
12. Jalankan aplikasi melalui virtual host Laragon yang document root-nya mengarah ke folder `public`, atau untuk pengembangan saja:

   ```powershell
   php artisan serve
   ```

   Di Windows, `start.bat` pada root proyek dapat dipakai sebagai alternatif untuk memulai server pengembangan pada `http://127.0.0.1:8000`. Script ini hanya berjalan setelah `composer install` menyiapkan `vendor/autoload.php` dan PHP dapat ditemukan. Script tidak membuat `.env`, database, `APP_KEY`, akun, atau aset build. Biarkan jendela server tetap terbuka; alamat loopback hanya untuk komputer itu sendiri dan bukan server produksi.

13. Buka alamat lokal aplikasi di browser dan masuk menggunakan akun yang sudah disiapkan.

Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data. Perintah tersebut menghapus tabel lalu membuatnya kembali.

### 2.4 Konfigurasi aplikasi

Atur variabel `.env` berdasarkan lingkungan. Contoh berikut hanya menunjukkan nama variabel penting. Ganti seluruh nilai contoh dengan konfigurasi yang sesuai.

```dotenv
APP_NAME="MANXMARKET"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://manxmarket.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_manxmarket
DB_USERNAME=nama_pengguna_database
DB_PASSWORD=password_database
```

Untuk hosting produksi, gunakan `APP_ENV=production` dan `APP_DEBUG=false`. Buat `APP_KEY` menggunakan Artisan, bukan dengan menyalin kunci dari komputer lain. Jangan menaruh `.env` di folder publik atau mengunggahnya ke repository.

### 2.5 Konfigurasi database

Untuk instalasi baru, buat database kosong. Contoh perintah MySQL:

```sql
CREATE DATABASE db_manxmarket
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Jika database bernama sama sudah ada, jangan menimpa atau menghapus isinya. Periksa dulu dengan administrator.

1. Buat database kosong dengan encoding `utf8mb4`.
2. Buat user database khusus aplikasi dan berikan hak yang dibutuhkan aplikasi pada database tersebut.
3. Masukkan host, port, nama database, username, dan password ke `.env`.
4. Pastikan `DB_CONNECTION=mysql` karena `.env.example` proyek menggunakan SQLite sebagai nilai contoh awal, sementara README menetapkan MySQL 8.x.
5. Jalankan `php artisan migrate` pada database yang sudah dipastikan benar.
6. Jalankan `php artisan migrate:status` untuk melihat status migration.
7. Pastikan aplikasi dapat membuka halaman login dan membaca data database.

Jangan mengimpor `docs/schema.sql` ke database produksi tanpa meninjau isinya. File tersebut dapat berisi perintah penghapusan tabel.

#### Alternatif instalasi baru: impor dump lokal

Salinan kerja ini memuat `database/backups/db_manxmarket.sql`, tetapi `.gitignore` mengecualikannya sehingga file tidak tersedia otomatis setelah clone. Pemeriksaan struktur menunjukkan tabel aplikasi, data pengguna, transaksi, produk, piutang dan pengaturan toko, serta enam catatan migration. Ini tidak membuktikan dump sesuai dengan migration/source release mana pun. Dump dapat memuat data pribadi dan transaksi; administrator wajib memeriksa asal, integritas, serta kesesuaiannya sebelum menyetujui pemakaian. Jangan impor ke database yang telah berisi data. Buat database MySQL baru yang kosong dan samakan `DB_DATABASE` pada `.env`.

Impor melalui phpMyAdmin dengan memilih database kosong dan file SQL tersebut, atau dari CMD/Git Bash pada root proyek:

```text
mysql -h 127.0.0.1 -u NAMA_USER_DB -p db_manxmarket < database/backups/db_manxmarket.sql
```

Ganti `NAMA_USER_DB` dan database tujuan sesuai instalasi; `-p` meminta password secara interaktif. Impor hanya setelah administrator mengesahkan dump dan database tujuan kosong. Setelah impor, jalankan `php artisan config:clear` dan `npm run build`. Karena dump mencakup skema, data, serta catatan migration, jangan menjalankan `php artisan migrate` atau `php artisan db:seed` pada alur ini. Login memerlukan kredensial yang disediakan administrator. Saat memulihkan instalasi lama, pertahankan `APP_KEY` asal jika diperlukan untuk membaca data terenkripsi; jangan membuat kunci baru secara sembarang. SQL tidak memuat gambar produk; salin gambar secara terpisah. Gambar baru berada di `public/assets/produk/`; `php artisan storage:link` hanya berlaku untuk gambar lama di `storage/app/public/`.

### 2.6 Pembuatan akun awal

Seeder proyek membuat akun dengan username `owner`, `kasir`, `gudang`, dan `pembeli`. Seeder mengambil password awal dari variabel `SEED_DEFAULT_PASSWORD`. Tetapkan nilai sementara yang kuat di `.env` sebelum menjalankan:

```powershell
php artisan db:seed
```

**Contoh login Owner untuk instalasi lokal:** username `owner`; password adalah nilai `SEED_DEFAULT_PASSWORD` yang ditetapkan sebelum menjalankan seeder. Proyek tidak menetapkan satu password bawaan. Keempat akun yang dibuat seeder memakai nilai password yang sama; akun pembeli contoh memperoleh plafon Rp10.000.000. Tetapkan password sementara yang kuat hanya jika instalasi baru memerlukan akun seed. Seeder tidak mengubah password akun yang sudah ada; mengganti `SEED_DEFAULT_PASSWORD` setelah seeding juga tidak mengganti password mereka. Source tidak menyediakan menu ganti/reset password mandiri. Jangan cantumkan nilai rahasia yang sebenarnya di manual, source, atau repository. Jika database dipulihkan dari dump, jangan jalankan seeder.

### 2.7 Deployment ke hosting

Langkah rinci bergantung pada penyedia. Source lokal tidak mengonfirmasi URL, document root, database, firewall, atau jadwal deployment untuk hosting tertentu. Minta administrator/penyedia memastikan PHP 8.3+, ekstensi Laravel dan PDO yang diperlukan, versi MySQL, izin direktori, HTTPS, serta proses Artisan. Jangan memperlakukan contoh lokal atau tunnel demo sebagai rekomendasi hosting produksi.

1. Siapkan domain, sertifikat HTTPS, database, dan user database pada hosting.
2. Unggah source code ke direktori aplikasi di luar document root publik bila struktur hosting memungkinkan.
3. Arahkan document root domain ke folder `public` proyek. Jangan menjadikan root source code sebagai folder publik.
4. Atur file `.env` produksi dengan kredensial database yang khusus untuk aplikasi, `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` HTTPS yang benar.
5. Pasang dependensi produksi menggunakan Composer sesuai kebijakan hosting, misalnya `composer install --no-dev --optimize-autoloader`.
6. Bangun aset frontend pada lingkungan build tepercaya dengan `npm ci` dan `npm run build`, lalu unggah hasil build yang diperlukan.
7. Buat `APP_KEY` sekali untuk instalasi baru, kemudian jalankan `php artisan migrate --force` setelah memastikan database target dan backup.
8. Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh proses PHP. Jangan memberi izin tulis yang lebih luas dari kebutuhan.
9. Aktifkan HTTPS, uji login dan alur utama dengan akun percobaan, lalu periksa log jika ada kegagalan.
10. Siapkan backup database terjadwal dan uji pemulihan pada database uji.

Jangan menjalankan `php artisan serve` sebagai web server hosting. Source proyek yang diperiksa tidak menyertakan URL staging atau panduan deployment khusus provider. Administrator perlu memvalidasi langkah ini pada hosting tujuan sebelum memindahkan data operasional.

### 2.8 Menjalankan aplikasi

Pada komputer lokal, hidupkan web server dan MySQL melalui Laragon. Buka domain lokal yang telah diarahkan ke folder `public`. Untuk uji pengembangan, jalankan `php artisan serve` dari folder proyek dan akses alamat yang ditampilkan pada terminal.

Pada hosting, buka domain HTTPS yang diberikan administrator. Setelah berhasil login, aplikasi akan mengarahkan pengguna ke halaman awal sesuai peran akun.

## BAB 3 PETUNJUK PENGGUNAAN PROGRAM

### 3.1 Halaman login

1. Buka alamat aplikasi yang diberikan administrator.
2. Masukkan username dan password akun.
3. Tekan **Masuk ke Sistem**.
4. Jika data salah atau akun tidak aktif, baca pesan yang muncul dan hubungi owner untuk memeriksa akun.
5. Gunakan tombol ikon mata untuk melihat atau menyembunyikan password saat mengetik. Tombol tema pada halaman login atau tombol `F9` dapat mengganti mode terang dan gelap.

![Tempat screenshot halaman login](images/manual/01-login.png)
*Gambar 1. Halaman login MANXMARKET. Tambahkan screenshot aplikasi yang sudah berjalan.*

Setelah login, menu yang terlihat bergantung pada peran. Gunakan menu **Keluar** setelah selesai, terutama pada komputer yang dipakai bersama.

### 3.2 Petunjuk untuk owner

Owner memiliki akses ke seluruh menu operasional yang tersedia, termasuk pengaturan akun dan toko.

#### 3.2.1 Melihat laporan

1. Buka menu **Laporan & Analitik**.
2. Tinjau ringkasan yang tersedia pada halaman.
3. Atur rentang tanggal atau filter yang tersedia bila diperlukan.
4. Gunakan fungsi ekspor CSV bila perlu mengolah atau menyimpan laporan.
5. Periksa periode dan angka sebelum menggunakan hasil ekspor.

![Tempat screenshot laporan owner](images/manual/02-owner-laporan.png)
*Gambar 2. Halaman laporan owner. Samarkan nilai atau nama toko bila diperlukan.*

#### 3.2.2 Mengelola transaksi dan void

1. Buka menu **Transaksi**.
2. Cari nota menggunakan kolom pencarian atau filter tanggal, status, dan metode pembayaran.
3. Buka detail untuk memeriksa item dan ringkasan pembayaran.
4. Gunakan cetak ulang struk jika salinan nota dibutuhkan.
5. Untuk membatalkan transaksi, pilih tindakan void pada nota yang sesuai.
6. Masukkan alasan pembatalan dan periksa kembali nomor nota sebelum mengonfirmasi.

Void hanya tersedia untuk owner. Aplikasi menyimpan status, alasan, pelaku, dan waktu pembatalan sebagai riwayat transaksi.

#### 3.2.3 Mengelola piutang

1. Buka menu **Piutang** atau **Buku Piutang**.
2. Cari pelanggan atau tagihan yang akan diperiksa.
3. Periksa nilai tagihan, pembayaran yang sudah masuk, sisa utang, dan tanggal jatuh tempo.
4. Saat menerima pembayaran, pilih tagihan yang benar, masukkan jumlah cicilan dan metode pembayaran.
5. Periksa kembali data sebelum menyimpan.
6. Gunakan riwayat pembayaran untuk mencocokkan cicilan yang tercatat.

![Tempat screenshot buku piutang](images/manual/06-buku-piutang.png)
*Gambar 6. Halaman buku piutang dengan data pelanggan contoh.*

#### 3.2.4 Mengelola inventaris

Owner dapat menggunakan menu inventaris untuk membuat dan mengubah data produk, kategori, stok, serta melihat riwayat mutasi. Ikuti langkah rinci pada [bagian gudang](#34-petunjuk-untuk-gudang).

#### 3.2.5 Mengelola akun

1. Buka menu **Manajemen Akun** atau **Pengguna & Peran**.
2. Gunakan pencarian atau filter peran untuk menemukan akun.
3. Pilih fungsi tambah akun dan isi nama, username, password awal, peran, serta nomor telepon bila diperlukan.
4. Untuk akun pembeli, isi limit kredit sesuai persetujuan toko. Akun pembeli yang dibuat kasir dari POS mendapat limit awal Rp0.
5. Simpan akun dan sampaikan informasi login secara privat.
6. Gunakan tindakan status aktif/nonaktif saat akses akun perlu dihentikan atau dipulihkan.

Owner tidak dapat menonaktifkan akunnya sendiri. Pastikan setidaknya satu akun owner aktif.

![Tempat screenshot manajemen akun](images/manual/10-manajemen-akun.png)
*Gambar 10. Halaman manajemen akun. Samarkan data pengguna.*

#### 3.2.6 Mengatur informasi toko

1. Buka menu **Pengaturan**.
2. Isi identitas toko dan informasi yang ditampilkan pada struk.
3. Periksa payload QRIS sebelum menyimpan. Pastikan data tersebut berasal dari kanal merchant toko.
4. Simpan perubahan dan periksa kembali tampilan struk atau QR pada transaksi uji.

![Tempat screenshot pengaturan toko](images/manual/11-pengaturan-toko.png)
*Gambar 11. Halaman pengaturan toko. Samarkan alamat, nomor telepon, dan payload QRIS.*

### 3.3 Petunjuk untuk kasir

#### 3.3.1 Mencatat transaksi di POS

1. Buka menu **POS**.
2. Cari produk berdasarkan nama, SKU, atau barcode, atau pilih melalui kategori.
3. Tambahkan produk ke keranjang dan sesuaikan kuantitas.
4. Periksa nama item, harga, diskon, dan total pada keranjang.
5. Pilih pelanggan bila transaksi perlu dikaitkan dengan akun pembeli.
6. Pilih metode pembayaran: tunai, QRIS, atau tempo sesuai pilihan yang tersedia dan prosedur toko.
7. Untuk pembayaran tunai, masukkan jumlah yang diterima dan periksa nilai kembalian.
8. Untuk QRIS, tampilkan kode sesuai alur pada aplikasi dan verifikasi dana melalui aplikasi atau kanal merchant sebelum menyerahkan barang.
9. Untuk tempo, pastikan pelanggan yang dipilih benar dan ketentuan kredit disetujui owner.
10. Konfirmasi checkout setelah seluruh data benar. Cetak struk bila diperlukan.

![Tempat screenshot POS](images/manual/03-kasir-pos.png)
*Gambar 3. Halaman POS dengan contoh produk pada keranjang.*

![Tempat screenshot pembayaran](images/manual/04-kasir-pembayaran.png)
*Gambar 4. Pilihan pembayaran pada POS. Gunakan transaksi uji dan QRIS nonaktif atau data yang telah disamarkan.*

#### 3.3.2 Mencari transaksi dan mencetak ulang struk

1. Buka menu **Transaksi**.
2. Cari nomor nota atau nama pelanggan, atau gunakan filter tanggal, status, dan metode pembayaran.
3. Pilih transaksi untuk melihat detail.
4. Gunakan tombol cetak ulang pada transaksi yang tepat.
5. Cocokkan kembali isi struk sebelum memberikannya kepada pelanggan.

Kasir dapat melihat transaksi, tetapi tidak memiliki hak untuk membatalkan nota.

![Tempat screenshot riwayat transaksi](images/manual/05-riwayat-transaksi.png)
*Gambar 5. Daftar transaksi dengan informasi pelanggan yang sudah disamarkan.*

#### 3.3.3 Mencatat pembayaran piutang

1. Buka **Piutang**.
2. Pilih pelanggan dan tagihan yang akan dibayar.
3. Periksa jumlah sisa utang.
4. Catat nominal cicilan dan metode pembayaran yang diterima.
5. Simpan transaksi pembayaran, lalu periksa sisa tagihan dan riwayatnya.

#### 3.3.4 Mendaftarkan pembeli dari POS

1. Buka fungsi tambah atau daftar pelanggan pada halaman POS.
2. Masukkan nama, username, password awal, dan nomor telepon bila tersedia.
3. Simpan data. Sistem membuat akun dengan peran pembeli dan limit kredit awal Rp0.
4. Berikan informasi akun secara privat kepada pelanggan.

Kasir tidak menetapkan limit kredit. Minta owner mengatur kelayakan kredit melalui proses yang berlaku di toko.

### 3.4 Petunjuk untuk gudang

#### 3.4.1 Menambahkan kategori

1. Buka menu **Inventaris**.
2. Pilih fungsi tambah kategori.
3. Masukkan nama kategori dan deskripsi bila diperlukan.
4. Simpan, lalu pastikan kategori muncul pada daftar pilihan.

#### 3.4.2 Menambahkan produk

1. Pada halaman inventaris, pilih **Tambah Produk**.
2. Isi SKU, nama produk, harga jual, harga modal bila dicatat, satuan, dan kategori.
3. Isi barcode, stok awal, dan batas minimum stok bila diperlukan.
4. Untuk produk grosir, aktifkan aturan grosir dan isi jumlah minimum serta jenis/nilai harga atau potongannya.
5. Jika menambahkan gambar, gunakan JPG/JPEG, PNG, atau WebP maksimal 2 MB. Gambar baru disimpan di `public/assets/produk/` dan dapat diakses melalui web; jangan unggah gambar yang memuat data pribadi atau informasi internal.
6. Periksa kembali data, lalu simpan. Saat memindahkan aplikasi, salin folder gambar unggahan secara terpisah dari database.

Saat mengedit produk, ubah jumlah persediaan melalui fungsi mutasi atau opname, bukan dengan mengubah kolom stok pada form edit.

![Tempat screenshot form produk](images/manual/08-form-produk.png)
*Gambar 8. Form produk dengan data contoh.*

#### 3.4.3 Mencatat barang masuk atau koreksi stok

1. Buka fungsi **Mutasi Stok** atau **Penyesuaian Stok**.
2. Pilih produk yang benar.
3. Pilih jenis perubahan, masukkan jumlah, dan tulis catatan yang menjelaskan sumber atau alasan perubahan.
4. Periksa jumlah sebelum dan sesudah perubahan bila ditampilkan.
5. Simpan, lalu pastikan mutasi muncul pada riwayat produk.

#### 3.4.4 Melakukan opname fisik

1. Hitung persediaan produk secara fisik.
2. Buka fungsi opname atau penyesuaian fisik.
3. Pilih produk dan masukkan jumlah hasil hitung.
4. Isi alasan atau catatan, misalnya hasil hitung stok atau barang rusak.
5. Periksa produk dan jumlah, kemudian simpan.
6. Buka riwayat stok untuk memastikan selisih tercatat.

![Tempat screenshot inventaris](images/manual/07-inventaris-produk.png)
*Gambar 7. Halaman katalog dan inventaris produk.*

![Tempat screenshot opname stok](images/manual/09-penyesuaian-stok.png)
*Gambar 9. Form mutasi atau opname stok.*

### 3.5 Petunjuk untuk pembeli

1. Masuk menggunakan username dan password yang diberikan oleh toko.
2. Buka halaman **Portal** untuk melihat informasi akun dan limit kredit.
3. Periksa daftar tagihan, sisa pembayaran, dan tanggal jatuh tempo.
4. Lihat riwayat transaksi atau pembayaran untuk memeriksa catatan belanja.
5. Gunakan katalog untuk melihat produk yang tersedia.
6. Hubungi kasir atau owner bila ada ketidaksesuaian data atau pembayaran.

Portal yang diperiksa menyediakan informasi dan katalog. Pembeli tidak melakukan checkout sendiri dari portal.

![Tempat screenshot portal pembeli](images/manual/12-portal-pembeli.png)
*Gambar 12. Portal pembeli dengan data akun contoh yang sudah disamarkan.*

### 3.6 Pintasan keyboard POS

| Tombol | Fungsi |
| --- | --- |
| `F2` | Memfokuskan kolom pencarian POS |
| `Enter` | Menambahkan produk ketika pemindai memasukkan barcode yang cocok pada kolom pencarian |
| `F4` | Membuka dialog pembayaran POS |
| `F9` | Mengganti tema terang/gelap |
| `Escape` | Menutup dialog yang mendukung tombol ini |

Perilaku dapat dipengaruhi browser atau fokus kontrol. Uji pintasan pada terminal toko sebelum dipakai dalam transaksi.

### 3.7 Keluar dari aplikasi

Pilih menu **Keluar** setelah selesai. Jika menggunakan komputer bersama, jangan menyimpan password di browser dan pastikan halaman login tampil sebelum meninggalkan perangkat.

## BAB 4 PENUTUP

### 4.1 Kesimpulan

MANXMARKET menyediakan fungsi pencatatan penjualan, pengelolaan inventaris, pemantauan piutang, laporan owner, pengaturan toko, dan portal pembeli. Pembagian peran membantu setiap pengguna membuka fungsi sesuai tugasnya. Manual ini menerangkan alur dasar berdasarkan source code yang diperiksa.

### 4.2 Saran

- Owner sebaiknya memeriksa transaksi, stok, dan piutang secara berkala.
- Kasir perlu mencocokkan jumlah pembayaran dan nomor nota sebelum menyelesaikan transaksi.
- Petugas gudang perlu memberi catatan yang jelas pada mutasi dan opname.
- Administrator perlu melakukan backup database terjadwal dan menguji proses pemulihan.
- Administrator perlu menyesuaikan bagian hosting dengan konfigurasi server yang benar-benar dipakai.
- Pengelola perlu memperbarui manual dan screenshot setiap kali menu atau proses aplikasi berubah.

## DAFTAR PUSTAKA

1. MANXMARKET. `README.md`. Ringkasan aplikasi, fitur, dan teknologi proyek.
2. MANXMARKET. `composer.json` dan `composer.lock`. Batas versi PHP dan dependensi Laravel.
3. MANXMARKET. `package.json` dan `package-lock.json`. Script serta dependensi aset frontend.
4. MANXMARKET. `routes/web.php`. Daftar halaman, endpoint, dan pembatasan rute peran.
5. MANXMARKET. `app/Http/Controllers/`. Implementasi proses autentikasi, POS, inventaris, portal, piutang, laporan, transaksi, pengguna, dan pengaturan.
6. MANXMARKET. `resources/views/`. Tampilan halaman aplikasi.
7. MANXMARKET. `database/migrations/` dan `database/seeders/DatabaseSeeder.php`. Skema database dan akun awal.
8. MANXMARKET. `.env.example`. Contoh variabel konfigurasi lingkungan.
9. Apache Friends. [XAMPP Download](https://www.apachefriends.org/download.html). Informasi paket XAMPP; XAMPP menyertakan Apache, MariaDB, PHP, dan Perl. Diakses 29 November 2026.
10. PHP Group. [PHP Manual](https://www.php.net/manual/en/). Dokumentasi resmi bahasa PHP. Diakses 29 November 2026.
11. Oracle. [MySQL 8.4 Reference Manual](https://dev.mysql.com/doc/refman/8.4/en/). Dokumentasi resmi MySQL. Diakses 29 November 2026.
12. Laravel. [Laravel 13.x Documentation](https://laravel.com/docs/13.x). Dokumentasi framework Laravel, termasuk Blade, routing, database, dan autentikasi. Diakses 29 November 2026.
13. Composer. [Composer Documentation](https://getcomposer.org/doc/). Dokumentasi pengelola dependensi PHP. Diakses 29 November 2026.
14. Tailwind CSS. [Documentation](https://tailwindcss.com/docs). Dokumentasi utility CSS dan integrasi Vite. Diakses 29 November 2026.
15. Vite. [Getting Started](https://vite.dev/guide/). Dokumentasi server pengembangan dan build aset frontend. Diakses 29 November 2026.
16. OpenJS Foundation. [Node.js Learn](https://nodejs.org/learn). Panduan resmi runtime Node.js yang digunakan bersama npm/Vite. Diakses 29 November 2026.
17. npm. [About npm](https://docs.npmjs.com/about-npm/). Dokumentasi registry dan CLI npm. Diakses 29 November 2026.
18. Apache Software Foundation. [Apache HTTP Server 2.4 Documentation](https://httpd.apache.org/docs/2.4/). Dokumentasi resmi server web Apache. Diakses 29 November 2026.

## LAMPIRAN A: PANDUAN SCREENSHOT

Gunakan browser desktop dengan ukuran jendela yang sama untuk semua gambar agar hasilnya konsisten. Ambil screenshot hanya setelah masuk dengan akun uji. Jangan sertakan password, data pribadi pelanggan, nomor rekening, QRIS aktif, token, atau informasi rahasia lain.

| Berkas | Cara membuka | Yang perlu terlihat | Catatan keamanan |
| --- | --- | --- | --- |
| `01-login.png` | Keluar dari aplikasi atau buka `/login` | Logo, kolom username/password, tombol masuk | Jangan tampilkan password di kolom |
| `02-owner-laporan.png` | Login owner, buka laporan | Judul halaman, filter periode, ringkasan | Gunakan angka contoh |
| `03-kasir-pos.png` | Login kasir, buka POS | Pencarian produk, daftar produk, keranjang | Gunakan produk contoh |
| `04-kasir-pembayaran.png` | POS, lanjut ke pilihan pembayaran | Metode pembayaran dan ringkasan transaksi | Hindari QRIS merchant aktif |
| `05-riwayat-transaksi.png` | Buka menu transaksi | Pencarian/filter dan daftar nota | Samarkan nomor nota dan nama |
| `06-buku-piutang.png` | Buka menu piutang | Daftar tagihan, status, sisa utang | Gunakan akun pelanggan contoh |
| `07-inventaris-produk.png` | Login gudang atau owner, buka inventaris | Ringkasan stok, pencarian, daftar produk | Gunakan katalog contoh |
| `08-form-produk.png` | Buka form tambah/edit produk | SKU, nama, harga, gambar, aturan grosir | Jangan tampilkan data dagang sensitif; gambar unggahan baru tersimpan di `public/assets/produk/` |
| `09-penyesuaian-stok.png` | Buka form mutasi/opname | Produk, jumlah, kolom catatan | Gunakan data stok uji |
| `10-manajemen-akun.png` | Login owner, buka manajemen akun | Daftar akun dan pilihan peran | Tutup atau samarkan username dan telepon |
| `11-pengaturan-toko.png` | Login owner, buka pengaturan | Nama/alamat toko dan footer struk | Samarkan alamat, nomor telepon, payload QRIS |
| `12-portal-pembeli.png` | Login pembeli, buka portal | Ringkasan akun, tagihan, riwayat/katalog | Samarkan nama dan nilai pribadi |

Simpan screenshot ke `docs/images/manual/`, lalu tambahkan gambar pada subbab yang sesuai dengan sintaks Markdown pada bagian Daftar Gambar. Setelah screenshot masuk, periksa kembali keterbacaan teks dan pastikan informasi pribadi sudah disamarkan.

## LAMPIRAN B: DAFTAR PEMERIKSAAN OPERATOR DAN KEAMANAN

Lengkapi nilai berikut bersama administrator sebelum membagikan panduan atau memindahkan aplikasi. Nilai deployment tidak dapat disimpulkan dari source lokal.

| Pemeriksaan | Diisi atau diverifikasi oleh |
| --- | --- |
| URL aplikasi dan document root yang disetujui | Administrator hosting |
| PHP CLI dan web server versi 8.3 atau lebih baru | Administrator hosting |
| Driver, versi MySQL, database tujuan, dan status migration | Administrator database |
| Pemilik akun Owner, prosedur password, serta status akun seed | Owner/administrator |
| Plafon kredit pembeli dan persetujuan transaksi tempo | Owner |
| Payload merchant QRIS dan verifikasi penerimaan dana | Pemilik merchant |
| Lebar kertas, driver printer, dan hasil uji cetak | Operator toko |
| Lokasi backup, autentikasi database, dan jadwal terdaftar | Administrator sistem |
| Restore backup ke database kosong terisolasi berhasil | Administrator database |
| Direktori gambar unggahan dan prosedur pencadangan | Administrator sistem |
| Jadwal dukungan PHP/Laravel dan pembaruan dependensi | Administrator sistem |

Sebelum menjalankan `backup.bat`, ganti dan tinjau kredensial serta path hardcoded. Jangan simpan dump SQL, ekspor CSV, `.env`, password, atau payload merchant di lokasi publik. Dump dapat memuat data pribadi dan transaksi. Jangan mengimpor dump ke database yang telah berisi data, dan jangan menganggap keberadaan file SQL membuktikan restore dapat dilakukan. Cadangkan gambar di `public/assets/produk/` secara terpisah.

Source yang diperiksa tidak membuktikan bahwa deployment toko sudah diuji, backup terjadwal, restore berhasil, integrasi QRIS otomatis, hosting tertentu dikonfigurasi, printer berfungsi, atau screenshot telah diambil. Minta administrator melengkapi pemeriksaan di atas; jangan mengisi nilai perkiraan.

## RIWAYAT REVISI

| Versi | Perubahan | Persetujuan |
| --- | --- | --- |
| 0.1 | Draf awal panduan penggunaan berdasarkan source. | Belum disetujui |
| 0.2 | Pembaruan sebelumnya tentang path aset, `start.bat`, dan dump lokal. | Belum disetujui |
| 0.3 | Penyelarasan versi source dan koreksi referensi lokal yang tidak terverifikasi. | Belum disetujui |
| 0.4 | Penyelarasan Laravel/PHP, dump sensitif dan `backup.bat`; penambahan batasan operasional, pemeriksaan deployment, dan pintasan POS. | Belum disetujui |
| 0.5 | Penambahan flowchart operasional rinci untuk inventaris, POS, pembayaran, piutang, dan peran pengguna. | Belum disetujui |
| 0.6 | Penambahan rujukan resmi PHP, MySQL, XAMPP, Laravel, Composer, Tailwind CSS, Vite, Node.js, npm, dan Apache. | Belum disetujui |
| 0.7 | Penambahan contoh username Owner dan penjelasan bahwa password berasal dari `SEED_DEFAULT_PASSWORD` saat seeding. | Belum disetujui |
| 0.8 | Pembaruan status screening desktop lokal dan pencatatan kegagalan suite PHPUnit yang masih perlu ditriase. | Belum disetujui |

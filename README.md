# MANXMARKET

MANXMARKET adalah aplikasi web kasir (POS) untuk penjualan ritel dan grosir. Kasir mencatat penjualan, stok berkurang saat transaksi selesai, dan aturan harga grosir berlaku berdasarkan jumlah barang. Owner dapat memantau laporan dan akun, petugas gudang mengelola persediaan, sedangkan pembeli terdaftar melihat riwayat belanja serta piutangnya.

README ini merangkum aplikasi Laravel pada source yang tersedia. `docs/PRD.md` berisi rancangan lama, sedangkan `docs/Manual_Book_MANXMARKET.md` adalah panduan instalasi dan penggunaan yang mengikuti perilaku source saat ini. Gunakan keduanya dengan memeriksa fitur dan versi pada source, bukan menganggap seluruh rancangan lama sudah tersedia.

Status singkat: suite otomatis lulus (174 test PHPUnit dan 33 test `node:test`) dan CI GitHub Actions hijau pada commit terakhir branch `main`. Rincian perintah dan batasannya ada di bagian [Pengujian dan pengembangan](#pengujian-dan-pengembangan).

## Spesifikasi

| Komponen | Spesifikasi |
| --- | --- |
| Repositori | `https://github.com/manxx991/manxmarket`, branch `main` |
| Aplikasi | Laravel Framework `^13.0`, PHP `^8.3`; lock yang diperiksa: Laravel Framework `v13.44.1` |
| Basis data operasional | MySQL; migrasi tersedia di `database/migrations/` |
| Antarmuka | Blade, Tailwind CSS, Vite, dan JavaScript |
| Dependensi | Composer 2 dan Node.js/npm; CI membangun dengan Node.js 24 |
| Akses | Browser desktop atau seluler; tersedia tema terang dan gelap |
| Gambar produk | JPG, PNG, atau WebP, maksimal 2 MB per unggahan |
| Struk | Cetak dari browser dengan pilihan kertas thermal 58 mm atau 80 mm |
| Pengujian | PHPUnit (SQLite `:memory:`) dan `node:test` untuk perilaku JavaScript |

Kode aplikasi berada di `app/`, tampilan di `resources/views/`, rute di `routes/web.php`, dan aset kasir di `public/assets/js/`. Data bisnis disimpan dalam tabel pengguna, kategori, produk, aturan grosir, transaksi dan itemnya, mutasi stok, piutang, pembayaran piutang, serta pengaturan toko. Transaksi kasir dan perubahan stok terkait ditangani dalam transaksi basis data.

## Struktur folder proyek

Diagram ringkas lokasi komponen utama:

```text
MANXMARKET/
├── .github/
│   └── workflows/ci.yml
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
│   └── backups/          (lokal, diabaikan Git)
├── docs/
├── public/
│   ├── assets/
│   │   ├── js/
│   │   └── produk/
│   └── build/            (hasil Vite, diabaikan Git)
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── password/
│       └── vendor/pagination/
├── routes/
├── storage/
├── tests/
│   ├── Feature/
│   └── js/
├── node_modules/         (dibuat npm)
├── vendor/               (dibuat Composer)
├── .env.example
├── artisan
├── backup.bat
├── composer.json
├── package.json
├── phpunit.xml
├── server.php
└── start.bat
```

`app/Http/Controllers/`, `app/Models/`, dan `app/Services/` berisi alur bisnis; migration dan seeder ada di `database/`; tampilan Blade ada di `resources/views/`. Override pagination harus berada di `resources/views/vendor/pagination/` agar namespace `pagination::` memuatnya; berkas dengan nama sama di `resources/views/pagination/` diabaikan Laravel. Gambar produk baru disimpan di `public/assets/produk/` dan disajikan oleh web server. `vendor/` dan `node_modules/` dibuat oleh Composer/npm, bukan source yang perlu ditambahkan ke Git. Folder `database/backups/` bersifat lokal dan dapat berisi dump dengan data sensitif; jangan mengunggahnya ke repositori.

## Fungsi aplikasi

- **Kasir (`/pos`):** Cari produk dengan nama, SKU, atau barcode; pilih kategori; susun keranjang; lihat subtotal dan potongan grosir berdasarkan kuantitas; proses pembayaran tunai, QRIS, atau tempo. Nota tampil setelah transaksi dan dapat dicetak.
- **Grosir:** Atur satu aturan diskon per produk berdasarkan jumlah minimum, berupa potongan nominal, persentase, atau harga khusus. Perhitungan akhir tetap dilakukan di server saat checkout.
- **Pembayaran:** Tunai menghitung kembalian. QRIS membentuk kode dengan nominal dari total keranjang berdasarkan payload QRIS statis merchant yang diatur Owner. Tempo mencatat uang muka, sisa piutang, dan jatuh tempo bagi pembeli terdaftar dengan plafon kredit aktif.
- **Inventaris (`/inventory`):** Kelola kategori, data produk, harga, barcode, satuan, gambar, dan ambang stok minimum; catat barang masuk, penyesuaian, hasil stok opname fisik, serta lihat riwayat mutasi per produk.
- **Transaksi (`/transactions`):** Cari dan filter nota, lihat detail, cetak ulang, serta batalkan nota melalui tindakan *void* khusus Owner. Void mengembalikan stok dan memerlukan alasan; nota piutang yang sudah menerima pembayaran tidak dapat di-void.
- **Piutang (`/receivables`):** Pantau tagihan yang belum lunas, catat cicilan atau pelunasan tunai/QRIS, dan lihat riwayat pembayaran. Daftar tagihan lunas tersedia melalui riwayat transaksi dan portal pembeli, bukan daftar piutang aktif.
- **Laporan (`/reports`):** Pantau omzet, diskon, HPP, estimasi laba kotor, metode pembayaran, penerimaan cicilan, serta produk terlaris. Laporan transaksi dapat diekspor sebagai CSV.
- **Akun dan keamanan (`/roles`, `/password`):** Owner membuat akun dengan plafon kredit saat pendaftaran pembeli, mengatur status aktif akun, dan mereset password staf. Setiap pengguna yang sudah login dapat mengganti password sendiri melalui halaman **Ganti Password** atau ikon kunci di sidebar. Owner juga mengisi identitas toko, teks struk, dan payload QRIS merchant di **Pengaturan** (`/settings`).
- **Portal pembeli (`/portal`):** Pembeli melihat katalog, transaksi sendiri, saldo plafon, dan riwayat piutangnya. Owner dapat membuka portal untuk memantau pelanggan.

### Hak akses

| Peran | Akses utama |
| --- | --- |
| Owner | Semua modul; laporan, pengaturan, manajemen akun, dan void nota |
| Kasir | POS, riwayat transaksi, piutang, serta pendaftaran pembeli dari POS |
| Gudang | Produk, kategori, stok, dan riwayat mutasi |
| Pembeli | Portal pribadi dan riwayat pembayaran piutang sendiri |

Kasir hanya dapat mendaftarkan akun `pembeli` dari POS. Akun baru tersebut mendapat plafon kredit `0` dan tidak dapat berbelanja tempo. Owner dapat menentukan plafon saat membuat akun pembeli melalui `/roles`, tetapi **belum tersedia fungsi untuk mengubah plafon akun yang sudah dibuat**. Akses ke rute lain dibatasi berdasarkan peran di server.

### Password dan pemulihan akun

Aplikasi tidak memakai email, sehingga tidak ada tautan reset password melalui surel. Pemulihan akun dilakukan secara operasional di toko:

- **Ganti password sendiri:** semua peran dapat membuka `/password` (ikon kunci pada sidebar) dan memasukkan password lama. Password baru minimal 8 karakter, harus mengandung huruf dan angka, serta tidak boleh sama dengan password lama. Setelah tersimpan, sesi diperbarui dan password lama langsung tidak berlaku.
- **Reset oleh Owner:** pada `/roles`, tombol **Reset Password** di setiap baris akun membuka dialog untuk menetapkan password baru tanpa perlu password lama. Reset untuk akun sendiri tidak tersedia lewat jalur ini; gunakan halaman Ganti Password. Endpoint reset dibatasi untuk Owner dan dilindungi throttle.
- **Akun nonaktif:** status nonaktif langsung menghentikan akses akun pada permintaan berikutnya. Mengaktifkan kembali akun tidak mengubah password-nya.
- **Lupa password tanpa bisa login:** hubungi Owner untuk reset. Petunjuk ini juga tampil di halaman login.

Sesi yang sedang aktif di perangkat lain tidak diputus otomatis saat password direset; sesi tersebut berakhir ketika pengguna logout atau akun dinonaktifkan.

## Persyaratan instalasi

- PHP 8.3 atau lebih baru, beserta ekstensi Laravel dan driver database yang dipilih (`pdo_mysql` untuk MySQL). Untuk pengujian, sediakan `pdo_sqlite`. Pastikan versi PHP di CLI, Composer, dan web server sama-sama memenuhi syarat proyek.
- Composer 2, Node.js dan npm. Node.js 24 dipakai dalam konfigurasi CI proyek.
- Server MySQL dan sebuah basis data kosong khusus aplikasi. Contoh di bawah memakai MySQL 8.x.
- Web server yang mengarah ke direktori `public/`, atau server pengembangan Laravel (`php artisan serve`). Printer thermal dan payload QRIS merchant diperlukan hanya bila fitur terkait dipakai.

## Instalasi lokal dari awal

Langkah berikut memakai Windows PowerShell dan MySQL lokal, sesuai penggunaan proyek ini dengan XAMPP. Jalankan dari folder proyek. Jika PHP XAMPP belum ada di `PATH`, gunakan path executable PHP XAMPP (umumnya `C:\xampp\php\php.exe`) untuk mengganti perintah `php` di bawah. Pastikan Composer memakai instalasi PHP yang sama.

1. Dapatkan source dari repositori `https://github.com/manxx991/manxmarket` (branch `main`) dan catat commit yang dipasang, misalnya dengan `git log -1 --format=%H`. Pastikan PHP CLI yang dipakai Composer dan Artisan adalah 8.3 atau lebih baru sebelum memasang dependensi.

   ```powershell
   php -v
   composer --version
   node --version
   ```

   Hentikan proses jika `php -v` menunjukkan versi di bawah 8.3. Pilih PHP CLI yang memenuhi batas `composer.json` sebelum memasang dependensi atau menjalankan Artisan. Setelah itu, pasang paket sesuai lockfile:

   ```powershell
   composer install
   npm ci
   ```

2. Salin contoh konfigurasi dan buat basis data MySQL **kosong** yang dikhususkan untuk instalasi ini. Contoh perintah SQL untuk dijalankan di klien MySQL dengan akun yang berwenang:

   ```powershell
   Copy-Item .env.example .env
   ```

   ```sql
   CREATE DATABASE manxmarket_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   Jangan lanjut ke perintah Artisan bila `php -v` menunjukkan versi di bawah 8.3; pilih PHP CLI yang memenuhi kebutuhan Composer dan cocok dengan PHP pada web server.

3. Sesuaikan nilai berikut di `.env` dengan koneksi MySQL milik Anda. Nilai dalam tanda `<...>` adalah contoh tempat mengisi, bukan kredensial bawaan.

   ```dotenv
   APP_NAME=MANXMARKET
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=manxmarket_local
   DB_USERNAME=<USER_DB>
   DB_PASSWORD=<PASSWORD_DB>
   ```

   `.env.example` awalnya memakai SQLite. Pastikan `DB_CONNECTION` telah diubah ke `mysql` sebelum migrasi. Jika sebelumnya ada konfigurasi Laravel yang tercache, `php artisan config:clear` pada langkah berikut akan menghapusnya. Jangan masukkan `.env` ke Git. Untuk server yang dapat diakses publik, gunakan `APP_ENV=production`, `APP_DEBUG=false`, dan konfigurasi HTTPS/sesi yang sesuai.

4. Buat kunci aplikasi, jalankan migrasi, dan bangun aset frontend.

   ```powershell
   php artisan config:clear
   php artisan key:generate
   php artisan migrate
   npm run build
   ```

   Migrasi di atas ditujukan untuk basis data baru. Untuk basis data yang sudah berisi transaksi, buat cadangan terlebih dahulu dan periksa status migrasi; jangan jalankan `migrate:fresh` karena menghapus tabel.

5. Jika butuh akun awal untuk instalasi lokal, isi `SEED_DEFAULT_PASSWORD` di `.env` dengan kata sandi kuat pilihan Anda, lalu jalankan:

   ```powershell
   php artisan db:seed
   ```

   **Contoh login Owner untuk instalasi lokal:** username `owner`; password adalah nilai `SEED_DEFAULT_PASSWORD` yang Anda tetapkan sebelum menjalankan seeder. Proyek tidak menetapkan satu password bawaan. Seeder membuat akun `owner`, `kasir`, `gudang`, dan `pembeli` bila belum ada; keempat akun baru memakai kata sandi seed yang sama. Akun pembeli seed memiliki plafon kredit 10.000.000. Jangan gunakan password seed bersama ini di lingkungan nyata. Seeder tidak mengubah kata sandi akun yang sudah ada, dan mengganti `SEED_DEFAULT_PASSWORD` setelah seeding tidak mengganti password mereka.

6. Jalankan server pengembangan dan buka `http://127.0.0.1:8000/login`.

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

   Masuk dengan akun yang telah dibuat. Bila memakai Apache/Nginx atau Laragon, arahkan document root virtual host ke folder `public/` dan sesuaikan `APP_URL` dengan alamat situs. Jangan gunakan `php artisan serve` sebagai server produksi.

### Menggunakan ekspor database lokal (alternatif instalasi baru)

Folder kerja pengembang mungkin memuat `database/backups/db_manxmarket.sql`. Pemeriksaan struktur menemukan tabel aplikasi, data untuk pengguna, transaksi, produk, piutang, pengaturan toko, serta catatan migration. Pemeriksaan ini tidak membuktikan dump sesuai dengan source atau migration release lain. Dump dikecualikan oleh `.gitignore`, tidak tersedia otomatis setelah clone, dan dapat memuat data sensitif. Administrator harus memverifikasi asal serta isi dump sebelum menyetujui pemakaiannya. **Jangan impor ke database berisi data:** gunakan database MySQL kosong dan atur `DB_DATABASE` sesuai target.

Gunakan alur ini sebagai pengganti langkah 4 dan 5 instalasi database baru di atas. Setelah dependensi terpasang dan `.env` dikonfigurasi, pilih salah satu cara impor berikut.

#### Melalui phpMyAdmin

1. Jalankan MySQL. Buka phpMyAdmin dari menu Laragon jika tersedia, atau dari alamat phpMyAdmin pada instalasi Anda. Login dengan akun MySQL yang berhak membuat database dan mengimpor data.
2. Di tab **Basis data**, buat database kosong `manxmarket_local` jika belum dibuat pada langkah 2 instalasi. Jika sudah ada, pilih database tersebut dari panel kiri. Pastikan database tujuan kosong dan namanya sama dengan `DB_DATABASE` di `.env`.
3. Pada halaman database tujuan, buka tab **Impor**. Klik **Pilih File** dan pilih `database/backups/db_manxmarket.sql`, jika administrator menyediakannya.
4. Biarkan format **SQL**, lalu klik **Impor** atau **Kirim**. Tunggu pesan keberhasilan, lalu periksa tabel `users`, `products`, dan `migrations`. Jika impor berhenti di tengah proses, jangan mengulang pada database yang terisi sebagian. Selidiki kesalahan dan gunakan database tujuan kosong baru setelah administrator menyetujuinya.

#### Melalui Command Prompt (alternatif)

Jalankan dari root proyek di PowerShell. Ganti `NAMA_USER_DB` dengan username MySQL Anda; `-p` meminta kata sandi tanpa menaruhnya pada baris perintah:

```powershell
cmd.exe /c "mysql -h 127.0.0.1 -u NAMA_USER_DB -p manxmarket_local < database\backups\db_manxmarket.sql"
```

Setelah impor berhasil melalui salah satu cara di atas, jalankan:

```powershell
php artisan config:clear
npm run build
```

Ganti `manxmarket_local` dengan nama database tujuan jika berbeda. Jika klien `mysql` tidak tersedia di `PATH`, gunakan executable MySQL dari instalasi Anda sendiri. **Lewati `php artisan migrate` dan `php artisan db:seed` pada alur impor ini** karena dump tersebut menyertakan skema, data, dan baris migration. Login menggunakan kredensial dari database asal; `SEED_DEFAULT_PASSWORD` tidak mengganti kata sandi akun yang diimpor. Untuk instalasi baru dengan `.env` yang masih kosong `APP_KEY`-nya, jalankan `php artisan key:generate`; jika memulihkan instalasi lama dengan data terenkripsi, pertahankan `APP_KEY` aslinya secara aman, bukan membuat kunci baru. Salin juga gambar unggahan dari instalasi asal karena dump SQL tidak memuat berkas gambar. Jalankan `php artisan storage:link` hanya jika masih ada gambar lama di `storage/app/public/`.

File SQL ini diabaikan oleh `.gitignore`, sehingga tidak tersedia otomatis dari repository. Salin secara privat jika administrator menyediakan dump yang sesuai; jangan commit karena dapat memuat data pengguna.

Gambar produk baru disimpan di `public/assets/produk/`; pastikan direktori ini dapat ditulisi oleh proses PHP. Gambar dari versi lama di `storage/app/public/` memerlukan `php artisan storage:link`. Jika memindahkan instalasi, pindahkan berkas unggahan dan data MySQL secara terpisah; keduanya bukan bagian dari kode Git.

## Cara penggunaan

### Menyiapkan toko dan produk

1. Login sebagai Owner. Buka **Pengaturan** (`/settings`) dan isi identitas toko serta teks struk. Untuk transaksi QRIS nyata, masukkan payload QRIS statis yang benar-benar diterbitkan untuk merchant Anda; uji pemindaian dengan aplikasi pembayaran sebelum digunakan.
2. Buka **Akun & Hak Akses** (`/roles`) untuk menyiapkan akun staf/pembeli. Jika pembeli akan bertransaksi tempo, isi plafon saat membuat akunnya. Plafon akun yang sudah ada belum dapat diubah lewat antarmuka. Gunakan tombol **Reset Password** bila staf lupa password; akun sendiri diubah lewat halaman **Ganti Password**.
3. Login sebagai Owner atau Gudang, lalu buka **Inventaris** (`/inventory`). Tambah kategori dan produk dengan SKU, harga eceran, satuan, stok awal, serta aturan grosir bila perlu. Unggah gambar bila tersedia.
4. Gunakan mutasi stok untuk barang masuk/keluar, atau **Edit Sisa Stok** untuk mencatat hasil hitung fisik. Lihat **History Stok** untuk menelusuri perubahan tiap produk.

### Menjual di kasir

1. Login sebagai Kasir atau Owner dan buka **POS** (`/pos`). Cari produk, scan barcode ke kolom pencarian, atau pilih kategori lalu tambahkan barang ke keranjang. Sesuaikan jumlah; diskon grosir diperbarui sesuai aturan produk.
2. Pilih pembeli terdaftar jika diperlukan. Untuk tunai/QRIS, pembeli umum dapat dipakai. Untuk tempo, pembeli harus terdaftar dan memiliki plafon yang cukup. Tombol **+ Pelanggan** mendaftarkan pembeli baru tanpa meninggalkan POS, tetapi plafonnya `0` dan tidak bisa diubah melalui antarmuka saat ini.
3. Klik **Bayar & Selesaikan**. Pilih **Tunai** dan masukkan uang diterima, **QRIS Dinamis** dan tampilkan kode kepada pembeli, atau **Tempo / Kasbon** dan isi uang muka serta tanggal jatuh tempo.
4. Untuk QRIS, pastikan dana benar-benar diterima melalui kanal merchant Anda **sebelum** menekan konfirmasi transaksi. Aplikasi membentuk QR dan mencatat penjualan setelah konfirmasi kasir; kode ini tidak memverifikasi pembayaran otomatis ke penyedia QRIS. Jika payload merchant belum diisi, aplikasi dapat menampilkan QR contoh, bukan QR untuk menerima pembayaran toko.
5. Setelah transaksi berhasil, lihat nota dan cetak struk 58 mm/80 mm sesuai kertas printer. Nota lama dapat dibuka lagi di **Transaksi** (`/transactions`).

### Menagih dan memantau

- Kasir/Owner membuka **Piutang** (`/receivables`), memilih tagihan aktif, mencatat cicilan atau pelunasan dengan nominal yang benar, lalu melihat riwayat pembayaran.
- Owner membuka **Laporan** (`/reports`), memilih periode, dan mengunduh CSV bila perlu. Laporan penjualan dan penerimaan cicilan ditampilkan sebagai angka terpisah.
- Pembeli login ke **Portal** (`/portal`) untuk melihat pembelian, katalog, sisa plafon, serta tagihan miliknya. Untuk void nota, Owner memakai **Transaksi** dan menuliskan alasan pembatalan.

### Pintasan keyboard

| Tombol | Fungsi |
| --- | --- |
| `F2` | Fokus kolom pencarian POS |
| `Enter` | Tambahkan produk saat barcode yang cocok dipindai di kolom pencarian |
| `F4` | Buka dialog pembayaran POS |
| `F9` | Ganti tema terang/gelap |
| `Escape` | Tutup dialog aktif |

## Pengujian dan pengembangan

Jalankan pemeriksaan dari direktori proyek:

```powershell
.\vendor\bin\phpunit.bat
npm run build
```

Pada lingkungan dengan beberapa versi PHP, jalankan PHPUnit memakai PHP 8.3+ secara eksplisit; PHP 8.1 akan berhenti pada `platform_check.php` Composer.

`phpunit.xml` mengatur pengujian memakai SQLite `:memory:`, `APP_URL=http://localhost`, dan konfigurasi cache khusus tes. `APP_URL` dipaku di root agar rute tidak ikut ter-prefix subdirektori saat aplikasi dipasang di subfolder. Jangan mengganti target pengujian ke basis data operasional.

Untuk pengujian perilaku JavaScript (render Blade, isolasi struk, escaping XSS, dan alur hapus inventaris):

```powershell
node --test tests/js/xss.test.mjs tests/js/inventory-deletion.test.mjs
```

`node --test tests/js` tanpa nama berkas tidak dipakai karena Node memperlakukan argumen direktori sebagai berkas. Jika `php` di `PATH` masih 8.1, awali perintah dengan PATH PHP 8.3+, misalnya:

```powershell
$env:PATH = "D:\laragon\bin\php\php-8.4.27-Win32-vs17-x64;$env:PATH"
node --test tests/js/xss.test.mjs tests/js/inventory-deletion.test.mjs
```

Saat mengubah Blade, jalankan `php artisan view:clear`. Untuk pengembangan aset dengan pemantauan perubahan, jalankan `npm run dev` di terminal lain saat server Laravel berjalan. Skrip `start.bat` menjalankan server pengembangan PHP pada `http://127.0.0.1:8000` dengan router `server.php`; skrip ini memilih PHP dari XAMPP, Laragon, atau `PATH` dan mengaktifkan opcache bila tersedia.

### Status verifikasi, 4 Desember 2026

- `php artisan test --without-tty --compact`: **174 test, 811 assertion, lulus**, dijalankan dengan PHP 8.4.27.
- `node --test` pada kedua berkas `tests/js/`: **33 test lulus**.
- `npm run build` berhasil dan `public/assets/js/app.min.js` hasil build identik dengan berkas yang di-commit; CI memeriksa kesamaan ini.
- Alur reset password Owner dan ganti password mandiri diuji lewat feature test, bukan hanya pemeriksaan tampilan.
- CI GitHub Actions pada commit ini berstatus *success*.

Catatan: hasil ini membuktikan suite otomatis lulus pada konfigurasi tes, bukan jaminan bahwa setiap alur bisnis pada data nyata bebas bug. Checkout, void, dan perubahan stok tetap perlu diuji pada basis data terpisah sebelum dipakai di toko.

## Cadangan data dan catatan operasional

Ekspor manual `database/backups/db_manxmarket.sql` berbeda dari keluaran `backup.bat`. Skrip `backup.bat` di repositori bersifat portabel: `mysqldump.exe` diambil dari `PATH` kecuali diarahkan lain, `DB_USER` dapat diisi lewat environment (default `root`), folder lokal memakai `%USERPROFILE%\manxmarket_backups`, dan folder offsite mengikuti `%OneDrive%` bila ada. Skrip menulis ke berkas `.tmp` lalu mengganti nama setelah ukuran terverifikasi, menyimpan riwayat di `backup_history.log`, menyalin ke OneDrive dan drive eksternal (`E:`–`H:`), serta merotasi berkas lebih tua dari 7 hari.

Sesuaikan `DB_NAME` dan kredensial sebelum dipakai. **Skrip tidak meminta password secara interaktif**; bila akun MySQL Anda memakai password, atur konfigurasi kredensial MySQL yang sesuai lebih dulu. **Skrip tidak terjadwal otomatis.** Jadwalkan terpisah (misalnya Task Scheduler), simpan backup di luar web root dengan akses terbatas, dan uji pemulihan ke database kosong terisolasi. Cadangkan gambar produk secara terpisah.

Jangan unggah `.env`, dump SQL, atau berkas cadangan berisi data pelanggan ke repositori. Untuk penggunaan publik, periksa konfigurasi sesi, HTTPS, hak akses berkas, dan integrasi merchant sebelum membuka aplikasi ke jaringan. Fitur pergantian role tersedia bagi Owner dan dapat membuka sesi akun aktif lain; batasi akses akun Owner.

## Jika instalasi gagal

| Gejala | Pemeriksaan awal |
| --- | --- |
| Halaman menampilkan error kunci aplikasi | Pastikan `.env` sudah dibuat dan jalankan `php artisan key:generate`. |
| Migrasi gagal tersambung ke MySQL | Pastikan MySQL aktif, basis data sudah dibuat, `pdo_mysql` aktif, dan `DB_*` di `.env` benar; lalu jalankan `php artisan config:clear`. |
| Tampilan tanpa CSS atau muncul error Vite manifest | Jalankan `npm ci` dan `npm run build`; untuk mode pengembangan, jalankan `npm run dev`. |
| Tidak bisa login setelah migrasi | Instalasi baru belum memiliki akun. Isi `SEED_DEFAULT_PASSWORD` lalu jalankan `php artisan db:seed` **hanya pada basis data yang memang ingin diberi akun contoh**. |
| Lupa password akun staf | Minta Owner mereset dari `/roles` → **Reset Password**. Pengguna yang masih bisa login dapat memakai `/password`. Tidak ada reset melalui email. |
| `node --test tests/js` gagal "test failed" | Sebutkan berkas uji secara eksplisit: `node --test tests/js/xss.test.mjs tests/js/inventory-deletion.test.mjs`. |
| PHPUnit/Artisan berhenti di `platform_check.php` | PHP CLI yang dipakai masih di bawah 8.3. Panggil PHP 8.3+ secara eksplisit atau urutkan PATH-nya lebih dulu. |
| Gambar produk gagal disimpan/ditampilkan | Periksa izin tulis `public/assets/produk/` dan pastikan `APP_URL` sesuai alamat situs. Untuk gambar dari versi lama di `storage/app/public/`, jalankan `php artisan storage:link`. |

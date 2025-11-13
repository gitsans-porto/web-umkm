# Panduan Setup Website UMKM Lokal

## Persiapan Awal

Sebelum memulai, pastikan Anda memiliki:

1. **XAMPP/WAMP/MAMP** (untuk Windows/Mac) atau **LAMP** (untuk Linux)
2. **Web Server** (Apache/Nginx)
3. **PHP** versi 7.4 atau lebih tinggi
4. **MySQL** atau **MariaDB**
5. **Text Editor** (VS Code, Sublime Text, dll.)

## Langkah 1: Setup Database

1. Buka **phpMyAdmin** melalui browser:
   ```
   http://localhost/phpmyadmin
   ```

2. Buat database baru:
   - Klik tab "Databases"
   - Masukkan nama database: `umkm_db`
   - Klik "Create"

3. Import file SQL:
   - Pilih database `umkm_db` yang baru dibuat
   - Klik tab "Import"
   - Pilih file `database.sql` dari folder project
   - Klik "Go" untuk melakukan import

## Langkah 2: Konfigurasi Database

1. Buka file `config/database.php`
2. Sesuaikan konfigurasi database dengan setup Anda:

```php
$host = 'localhost';        // Biasanya tetap localhost
$dbname = 'umkm_db';        // Nama database yang dibuat
$username = 'root';         // Username MySQL Anda
$password = 'root';         // Password MySQL Anda
```

3. Simpan file tersebut

## Langkah 3: Setup Folder Project

### Opsi A: Menggunakan XAMPP (Windows)

1. Copy folder `umkm-web` ke:
   ```
   C:/xampp/htdocs/
   ```

2. Pastikan struktur folder seperti ini:
   ```
   C:/xampp/htdocs/umkm-web/
   ├── config/
   ├── includes/
   ├── admin/
   ├── umkm_dashboard/
   ├── assets/
   └── ... (file-file lainnya)
   ```

### Opsi B: Menggunakan LAMP (Linux)

1. Copy folder project ke:
   ```
   /var/www/html/
   ```

2. Atur permission folder:
   ```bash
   sudo chown -R www-data:www-data /var/www/html/umkm-web
   sudo chmod -R 755 /var/www/html/umkm-web
   ```

## Langkah 4: Aktifkan Web Server

1. Start Apache dan MySQL:
   - **XAMPP**: Buka XAMPP Control Panel, start Apache dan MySQL
   - **Linux**:
     ```bash
     sudo systemctl start apache2
     sudo systemctl start mysql
     ```

2. Pastikan kedua service berjalan dengan baik

## Langkah 5: Testing Website

1. Buka browser dan akses:
   ```
   http://localhost/umkm-web/
   ```

2. Anda seharusnya melihat halaman utama Website UMKM Lokal

## Langkah 6: Login sebagai Admin

1. Klik tombol "Login" di navigasi atas
2. Masukkan kredensial admin:
   - **Username**: `admin`
   - **Password**: `admin123`

3. Setelah login, Anda akan diarahkan ke dashboard admin

## Fitur yang Tersedia

### 🔐 **Admin Dashboard**
- Melihat statistik UMKM
- Menyetujui/menolak pendaftaran UMKM baru
- Mengelola kategori
- Memantau aktivitas UMKM

### 🏪 **UMKM Owner Dashboard**
- Mengelola profil UMKM
- Upload logo UMKM
- Menambah/mengedit/hapus produk
- Upload foto produk

### 🌐 **Halaman Publik**
- Melihat daftar UMKM yang disetujui
- Pencarian dan filter berdasarkan kategori
- Detail informasi UMKM dan produk

## Masalah Umum & Solusi

### 1. "Connection Failed" Error
- Pastikan MySQL/MariaDB sudah berjalan
- Periksa kembali konfigurasi di `config/database.php`
- Pastikan database `umkm_db` sudah dibuat

### 2. File Upload Tidak Berfungsi
- Pastikan folder `assets/images/` memiliki permission write:
  ```bash
  chmod 755 assets/images/
  ```
- Check php.ini untuk upload settings:
  ```ini
  upload_max_filesize = 2M
  post_max_size = 8M
  ```

### 3. Halaman Blank/White Screen
- Enable PHP error reporting:
  ```php
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
  ```
- Periksa Apache error logs

### 4. Session tidak berfungsi
- Pastikan session storage folder writable
- Restart web server

## Kustomisasi Lanjutan

### Mengubah Default Admin Password
1. Buka phpMyAdmin
2. Pilih database `umkm_db`
3. Buka tabel `users`
4. Edit record admin dengan password baru (gunakan password_hash)

### Menambah Kategori Baru
1. Login sebagai admin
2. Menuju halaman "Kategori"
3. Tambahkan kategori baru

### Custom CSS
- Edit file `assets/css/style.css` untuk penyesuaian tampilan

## Contact Support

Jika mengalami masalah yang tidak tercantum di atas:

1. Periksa error logs di:
   - **XAMPP**: `C:/xampp/apache/logs/error.log`
   - **Linux**: `/var/log/apache2/error.log`

2. Aktifkan debugging mode dengan menambahkan di awal file PHP:
   ```php
   error_reporting(E_ALL);
   ini_set('display_errors', 1);
   ```

3. Pastikan semua requirement server terpenuhi

---

**Selamat menggunakan Website UMKM Lokal!** 🎉

Website ini dirancang untuk membantu UMKM lokal agar lebih dikenal dan mudah diakses oleh masyarakat luas.
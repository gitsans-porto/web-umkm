PERAN: Anda adalah seorang pengembang Full-Stack senior yang ahli dalam PHP natif (tanpa framework) dan desain UI modern menggunakan Tailwind CSS.
TUJUAN: Buatkan kode lengkap untuk sebuah "Website Pengelolaan UMKM Lokal". Proyek ini adalah tugas kuliah, jadi prioritas utamanya adalah struktur file yang sederhana dan mudah dipahami, kode yang bersih, dan fungsionalitas yang lengkap sesuai spesifikasi.
TEKNOLOGI YANG DIGUNAKAN:
Backend: PHP Natif (Vanilla PHP, tanpa framework seperti Laravel/Symfony).
Database: MySQL. Gunakan ekstensi PDO (PHP Data Objects) untuk semua koneksi dan query database karena lebih aman dan fleksibel.
Frontend: Tailwind CSS. Gunakan Tailwind CSS CDN untuk kesederhanaan. Masukkan link CDN di file header. Jangan gunakan build process (npm, postcss).
Struktur: Jangan gunakan pola MVC yang kompleks. Gunakan pendekatan file-based sederhana (misalnya, index.php, login.php, admin/dashboard.php).

1. SKEMA DATABASE (MySQL)

Tolong buatkan file database.sql. Skema harus mencakup tabel-tabel berikut:
users (Untuk menyimpan data Admin dan Pemilik UMKM)
id (INT, Primary Key, Auto Increment)
username (VARCHAR, Unique, Not Null)
password (VARCHAR, Not Null) - (Gunakan password_hash() di PHP)
role (ENUM('admin', 'umkm'), Not Null)
created_at (TIMESTAMP, Default CURRENT_TIMESTAMP)
umkm (Profil UMKM, terhubung ke tabel 'users')
id (INT, Primary Key, Auto Increment)
user_id (INT, Foreign Key ke users.id)
name (VARCHAR, Not Null)
description (TEXT)
address (VARCHAR)
logo_image (VARCHAR, simpan nama file/path gambar)
category_id (INT, Foreign Key ke categories.id)
is_approved (BOOLEAN, Default 0) - (Admin harus menyetujui UMKM baru)
products (Produk yang dimiliki oleh UMKM)
id (INT, Primary Key, Auto Increment)
umkm_id (INT, Foreign Key ke umkm.id)
name (VARCHAR, Not Null)
description (TEXT)
price (DECIMAL(10, 2))
product_image (VARCHAR, simpan nama file/path gambar)
categories (Kategori untuk UMKM, misal: Kuliner, Fashion, Jasa)
id (INT, Primary Key, Auto Increment)
name (VARCHAR, Unique, Not Null)

2. STRUKTUR FILE YANG DIHARAPKAN

Buat struktur file yang sederhana dan logis seperti ini. Tolong buatkan kode untuk setiap file yang disebutkan.



/website-umkm/
|
|--- config/
|    |--- database.php         # (Konfigurasi koneksi PDO ke DB)
|
|--- includes/
|    |--- header.php           # (Tag <head>, link CDN Tailwind, dan Navbar)
|    |--- footer.php           # (Tag penutup </body></html> dan script JS jika ada)
|    |--- auth_check.php       # (Cek session PHP. Pisahkan cek untuk 'admin' dan 'umkm')
|
|--- assets/
|    |--- css/
|    |    |--- style.css      # (Kosong atau untuk sedikit custom CSS jika perlu)
|    |--- images/              # (Folder untuk menyimpan logo UMKM & foto produk)
|
|--- admin/                     # (FOLDER KHUSUS ADMIN)
|    |--- index.php            # (Dashboard Admin: Tampilkan statistik, daftar UMKM menunggu persetujuan)
|    |--- manage_umkm.php      # (CRUD semua UMKM, Setujui/Tolak UMKM)
|    |--- manage_categories.php# (CRUD Kategori)
|
|--- umkm_dashboard/            # (FOLDER KHUSUS PEMILIK UMKM)
|    |--- index.php            # (Dashboard UMKM: Tampilkan info UMKM mereka)
|    |--- profile.php          # (CRUD profil UMKM mereka sendiri)
|    |--- products.php         # (CRUD produk HANYA milik mereka)
|
|--- index.php                  # (Halaman utama/landing page. Tampilkan daftar UMKM yang SUDAH disetujui)
|--- umkm_detail.php            # (Tampilkan detail 1 UMKM + daftar produknya. Gunakan query string ?id=...)
|--- browse.php                 # (Halaman untuk mencari/filter UMKM berdasarkan kategori)
|--- login.php                  # (Form login. Proses di file ini sendiri)
|--- register.php               # (Form registrasi KHUSUS untuk pemilik UMKM baru)
|--- logout.php                 # (Hapus session dan redirect ke login.php)
|--- database.sql               # (File SQL untuk membuat tabel di atas)



3. DETAIL FUNGSIONALITAS & KODE

Harap perhatikan detail-detail penting ini saat membuat kode:
A. Tampilan (Tailwind CSS):
Wajib Modern & Interaktif: Gunakan komponen Tailwind seperti Cards (untuk daftar UMKM dan produk), Modals (untuk form tambah/edit), Forms yang stylish, dan Responsive Grid (mobile-first).
Navbar: Harus berbeda.
Publik: Home, Browse, Login, Register.
Admin: Dashboard, Manage UMKM, Manage Categories, Logout.
UMKM Owner: Dashboard, Profile, Products, Logout.
User Friendly: Pastikan semua form memiliki validasi sisi klien (HTML5 required) dan pesan feedback yang jelas (misal: "Login berhasil", "Produk ditambahkan").
B. Koneksi & Keamanan (PHP):
config/database.php: Gunakan PDO. Buat satu instansi PDO $pdo yang akan di-require di file lain.
Keamanan Wajib:
Prepared Statements (PDO): Gunakan prepare() dan execute() dengan placeholder (? atau :nama) untuk SEMUA query SQL untuk mencegah SQL Injection.
Password Hashing: Gunakan password_hash() saat registrasi dan password_verify() saat login.
Session Management: Gunakan session_start() di awal file yang membutuhkan autentikasi.
Proteksi Halaman: Gunakan require 'includes/auth_check.php'; di awal semua file dalam folder admin/ dan umkm_dashboard/. File auth_check.php harus mengecek $_SESSION['role']. Jika tidak sesuai (misal: 'umkm' mencoba masuk ke admin/), die() atau redirect ke halaman login.
Validasi Input: Selalu sanitasi input (misal: htmlspecialchars()) sebelum menampilkannya di HTML untuk mencegah XSS.
C. Alur Registrasi & Login:
register.php: Pengguna mendaftar sebagai 'umkm'. Data masuk ke tabel users (role='umkm'). Setelah itu, buat entri baru di tabel umkm (dengan is_approved = 0) yang terhubung ke user_id baru ini.
login.php: Cek data di tabel users. Jika berhasil, simpan $_SESSION['user_id'], $_SESSION['username'], dan $_SESSION['role']
Redirect:
Jika $_SESSION['role'] == 'admin', redirect ke admin/index.php.
Jika $_SESSION['role'] == 'umkm', redirect ke umkm_dashboard/index.php.
D. Fungsionalitas Admin (admin/):
index.php (Dashboard): Tampilkan daftar UMKM yang is_approved = 0 dengan tombol "Setujui" dan "Tolak".
Tombol "Setujui": Menjalankan query UPDATE umkm SET is_approved = 1 WHERE id = ?.
manage_categories.php: CRUD penuh untuk tabel categories.
E. Fungsionalitas Pemilik UMKM (umkm_dashboard/):
Cek Kepemilikan: SEMUA query (Update profil, tambah/edit/hapus produk) HARUS menyertakan WHERE user_id = $_SESSION['user_id'] (untuk tabel umkm) atau WHERE umkm_id = [ID_UMKM_MILIK_USER] (untuk tabel products). Ini KRUSIAL agar pemilik UMKM A tidak bisa mengedit data UMKM B.
profile.php: Form untuk UPDATE data di tabel umkm mereka (nama, deskripsi, alamat, upload logo).
products.php: CRUD penuh (Tambah, Edit, Hapus, Lihat) untuk data di tabel products yang umkm_id-nya milik mereka.
F. Halaman Publik:
index.php & browse.php: Hanya tampilkan UMKM yang is_approved = 1.
umkm_detail.php: Tampilkan info UMKM (dari tabel umkm) dan semua produknya (dari tabel products).
Tolong hasilkan kode lengkap untuk setiap file yang diminta, pastikan semua bagian terhubung dengan benar, bersih, dan aman.

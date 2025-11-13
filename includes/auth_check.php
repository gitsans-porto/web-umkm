<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = 'Silakan login terlebih dahulu!';
    header('Location: ../login.php');
    exit();
}

// Check role access
$current_page = $_SERVER['PHP_SELF'];

// For admin pages
if (strpos($current_page, '/admin/') !== false) {
    if ($_SESSION['role'] !== 'admin') {
        $_SESSION['error_message'] = 'Akses ditolak! Anda tidak memiliki izin untuk mengakses halaman admin.';
        header('Location: ../login.php');
        exit();
    }
}

// For UMKM dashboard pages
if (strpos($current_page, '/umkm_dashboard/') !== false) {
    if ($_SESSION['role'] !== 'umkm') {
        $_SESSION['error_message'] = 'Akses ditolak! Anda tidak memiliki izin untuk mengakses halaman UMKM.';
        header('Location: ../login.php');
        exit();
    }
}
?>
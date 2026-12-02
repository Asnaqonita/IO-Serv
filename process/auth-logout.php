<?php
/**
 * ============================================================================
 * PROSES LOGOUT / KELUAR DARI AKUN (process/auth-logout.php)
 * ============================================================================
 * Halo Tim! File ini bertugas menghapus seluruh sesi login ketika pengguna
 * atau admin menekan tombol "Logout".
 *
 * ALUR KERJA FILE INI:
 * 1. Mengecek apakah yang logout berasal dari halaman Admin (`?from=admin`)
 *    atau dari halaman User biasa.
 * 2. Menghapus semua data sesi (`session_unset()` dan `session_destroy()`).
 * 3. Membuka session baru hanya untuk menitipkan pesan sukses "Anda telah
 *    berhasil keluar dari sesi akun", lalu mengarahkan ke halaman login yang sesuai.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$berasalDariAdmin = (isset($_GET['from']) && $_GET['from'] === 'admin');

unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['role'], $_SESSION['admin_logged_in'], $_SESSION['admin_user']);
session_unset();
session_destroy();

session_start();
$_SESSION['success'] = 'Anda telah berhasil keluar dari sesi akun.';

if ($berasalDariAdmin) {
    header('Location: ../page-admin/login.php');
} else {
    header('Location: auth-login.php');
}
exit;

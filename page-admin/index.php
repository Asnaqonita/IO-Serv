<?php
/**
 * ============================================================================
 * PINTU MASUK UTAMA FOLDER ADMIN (page-admin/index.php)
 * ============================================================================
 * Halo Tim! File ini berfungsi sebagai pengarah otomatis ketika seseorang
 * mengakses URL `localhost/PBL-IO_SERVICE/page-admin/` tanpa menyebut nama file.
 * Pengguna langsung diarahkan (`header('Location: dashboard.php')`) menuju
 * halaman Dashboard Utama Administrator KUI PNJ.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Arahkan langsung ke dashboard.php agar halaman utama Panel Admin langsung terbuka
header('Location: dashboard.php');
exit;

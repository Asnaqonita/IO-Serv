<?php
/**
 * ============================================================================
 * PINTU MASUK UTAMA FOLDER ADMIN (page-admin/index.php)
 * ============================================================================
 * Mengarahkan pengunjung `page-admin/`:
 * - Jika sudah login admin -> `dashboard.php`
 * - Jika belum login admin -> `login.php`
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_user'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;

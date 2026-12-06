<?php
/**
 * ============================================================================
 * HEADER & BAR NAVIGASI PANEL ADMIN KUI (includes/admin-header.php)
 * ============================================================================
 * Halo Tim! File ini adalah kepala halaman khusus untuk semua halaman di dalam
 * folder `page-admin/` (Dashboard Admin, Outbound, Inbound, PDLN, Data Akun,
 * Ticket, Profil Admin, dan Notifikasi).
 *
 * ALUR KERJA FILE INI:
 * 1. Menyalakan session PHP dan mendeteksi halaman admin mana yang sedang dibuka
 *    (`$currentAdminPage`) supaya menu navbar yang aktif otomatis diberi garis bawah.
 * 2. Memuat stylesheet khusus admin (`assets/admin.css`) dan kumpulan simbol ikon SVG.
 * 3. Menampilkan bar navigasi atas (`.top`) untuk berpindah antar 6 menu utama admin,
 *    tombol ganti bahasa ID/EN, dan tombol burger untuk membuka drawer samping.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
<<<<<<< Updated upstream
$prefix = $prefix ?? '../';
$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
=======
// PENJAGA SESI ADMIN (SESSION GUARD):
// Setiap halaman di dalam folder page-admin/ memanggil file header ini di baris atas.
// Jika pengunjung membuka halaman admin mana pun (selain login.php) tanpa sesi login
// admin yang sah ($_SESSION['admin_logged_in'] dan $_SESSION['admin_user']), maka
// sistem langsung mengarahkan paksa kembali ke halaman login.php.
$halamanAdminSaatIni = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
if ($halamanAdminSaatIni !== 'login.php' && (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_user']))) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu untuk mengakses Panel Administrator.';
    header('Location: login.php');
    exit;
}
$awalanJalur         = $awalanJalur ?? '../';
// Cache-busting CSS: menempelkan waktu ubah terakhir file admin.css (?v=...)
// agar browser langsung memuat tampilan terbaru setelah CSS diperbarui.
$lokasiFileCss       = __DIR__ . '/../assets/admin.css';
$versiFileCss        = file_exists($lokasiFileCss) ? filemtime($lokasiFileCss) : time();
>>>>>>> Stashed changes
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>I/O Service — PNJ (Admin Dashboard)</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:ital,opsz,wght@0,8..60,500..700;1,8..60,500..700&family=Source+Sans+3:ital,wght@0,400..700;1,400..600&display=swap" rel="stylesheet">
<<<<<<< Updated upstream
<link rel="stylesheet" href="<?= $prefix ?>assets/admin.css">
=======
<link rel="stylesheet" href="<?= $awalanJalur ?>assets/admin.css?v=<?= $versiFileCss ?>">
>>>>>>> Stashed changes
</head>
<body>

<!-- SVG SYMBOLS -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>
<symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 12h17M12 3.5c3.2 3.2 3.2 13.8 0 17M12 3.5c-3.2 3.2-3.2 13.8 0 17" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-hourglass" viewBox="0 0 24 24"><path d="M7 4h10M7 20h10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 4v3.5L12 12l4-4.5V4M8 20v-3.5L12 12l4 4.5V20" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-bell" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M13.73 21a2 2 0 0 1-3.46 0" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M6 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
</defs></svg>

<!-- ============ TOP BAR ============ -->
<header class="top">
  <a class="brand" href="dashboard.php" onclick="switchTab('dashboard'); return false;">
    <b>I<i>/</i>O</b><span>Service</span>
  </a>
  <nav class="nav" aria-label="Menu navigasi admin">
    <ul>
<<<<<<< Updated upstream
      <li><a href="dashboard.php" onclick="switchTab('dashboard'); return false;" id="nav-dashboard" class="<?= $currentAdminPage === 'dashboard.php' ? 'active' : '' ?>">Beranda</a></li>
      <li><a href="outbound.php" onclick="switchTab('outbound'); return false;" id="nav-outbound" class="<?= $currentAdminPage === 'outbound.php' ? 'active' : '' ?>">Outbound</a></li>
      <li><a href="inbound.php" onclick="switchTab('inbound'); return false;" id="nav-inbound" class="<?= $currentAdminPage === 'inbound.php' ? 'active' : '' ?>">Inbound</a></li>
      <li><a href="pdln.php" onclick="switchTab('pdln'); return false;" id="nav-pdln" class="<?= $currentAdminPage === 'pdln.php' ? 'active' : '' ?>">PDLN</a></li>
      <li><a href="akun.php" onclick="switchTab('akun'); return false;" id="nav-akun" class="<?= $currentAdminPage === 'akun.php' ? 'active' : '' ?>">Data Akun</a></li>
      <li><a href="faq.php" onclick="switchTab('faq'); return false;" id="nav-faq" class="<?= $currentAdminPage === 'faq.php' ? 'active' : '' ?>">FAQ</a></li>
      <li><a href="ticketing.php" onclick="switchTab('loket'); return false;" id="nav-loket" class="<?= $currentAdminPage === 'ticketing.php' ? 'active' : '' ?>">Loket</a></li>
=======
      <li><a href="dashboard.php" onclick="switchTab('dashboard'); return false;" id="nav-dashboard" class="<?= $halamanAdminSaatIni === 'dashboard.php' ? 'active' : '' ?>">Beranda</a></li>
      <li><a href="outbound.php" onclick="switchTab('outbound'); return false;" id="nav-outbound" class="<?= ($halamanAdminSaatIni === 'outbound.php' || ($halamanAdminSaatIni === 'preview-surat.php' && ($tipePratinjauAdmin ?? 'outbound') !== 'inbound')) ? 'active' : '' ?>">Outbound</a></li>
      <li><a href="inbound.php" onclick="switchTab('inbound'); return false;" id="nav-inbound" class="<?= ($halamanAdminSaatIni === 'inbound.php' || ($halamanAdminSaatIni === 'preview-surat.php' && ($tipePratinjauAdmin ?? '') === 'inbound')) ? 'active' : '' ?>">Inbound</a></li>
      <li><a href="pdln.php" onclick="switchTab('pdln'); return false;" id="nav-pdln" class="<?= ($halamanAdminSaatIni === 'pdln.php' || $halamanAdminSaatIni === 'pdln-detail.php') ? 'active' : '' ?>">PDLN</a></li>
      <li><a href="akun.php" onclick="switchTab('akun'); return false;" id="nav-akun" class="<?= $halamanAdminSaatIni === 'akun.php' ? 'active' : '' ?>">Akun</a></li>
      <li><a href="ticketing.php" onclick="switchTab('ticketing'); return false;" id="nav-ticketing" class="<?= $halamanAdminSaatIni === 'ticketing.php' ? 'active' : '' ?>">Ticket</a></li>
>>>>>>> Stashed changes
    </ul>
  </nav>
  <div class="tools">
    <div class="lang" role="group" aria-label="Language">
      <button type="button" data-lang="id" class="on" onclick="setAdminLang('id')">ID</button>
      <button type="button" data-lang="en" onclick="setAdminLang('en')">EN</button>
    </div>
    <button type="button" class="burger dot" onclick="toggleDrawer(true)" aria-label="Menu Akun">
      <span></span><span></span>
    </button>
  </div>
</header>
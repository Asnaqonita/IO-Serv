<?php
/**
 * ============================================================================
 * DRAWER / MENU SAMPING KANAN PANEL ADMIN KUI (includes/admin-sidebar.php)
 * ============================================================================
 * Halo Tim! File ini menampilkan laci menu samping kanan (`#drawer`) khusus
 * petugas Administrator KUI PNJ ketika tombol burger di pojok kanan atas diklik.
 *
 * ALUR KERJA FILE INI:
 * 1. Menampilkan nama dan email admin yang sedang login dari `$_SESSION['admin_user']`
 *    (atau teks default "Admin I/O PNJ" jika belum diset).
 * 2. Menyediakan 9 tombol pintasan lengkap ke seluruh fitur pengelolaan Admin
 *    (01 Dashboard s/d 09 Notifikasi & Broadcast) beserta badge jumlah berkas baru.
 * 3. Menyediakan tombol LOGOUT di bagian bawah yang mengarah ke `process/auth-logout.php?from=admin`.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$awalanJalur         = $awalanJalur ?? '../';
$halamanAdminSaatIni = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');

$jumlahPdlnSidebar  = 2;
$jumlahTiketSidebar = 0;
if (isset($koneksiDatabase) && $koneksiDatabase instanceof PDO) {
    try {
        $jumlahPdlnSidebar = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM pdln")->fetchColumn();
    } catch (Throwable $abaikanKesalahan) {
    }
    try {
        $jumlahTiketSidebar = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM tiket_bantuan WHERE status_tiket = 'Belum Dibalas'")->fetchColumn();
    } catch (Throwable $abaikanKesalahan) {
    }
} elseif (file_exists(__DIR__ . '/../config/database.php')) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $jumlahPdlnSidebar  = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM pdln")->fetchColumn();
        $jumlahTiketSidebar = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM tiket_bantuan WHERE status_tiket = 'Belum Dibalas'")->fetchColumn();
    } catch (Throwable $abaikanKesalahan) {
    }
}
?>
<!-- ============ RIGHT DRAWER ============ -->
<div class="scrim" id="scrim" onclick="toggleDrawer(false)"></div>
<aside class="drawer" id="drawer" aria-hidden="true">
  <div class="d-head">
    <span>Akun Admin KUI</span>
    <button type="button" class="x" onclick="toggleDrawer(false)" aria-label="Tutup Menu">✕</button>
  </div>
  <div class="user">
    <div class="avatar">A</div>
    <div>
      <b><?php echo htmlspecialchars($_SESSION['admin_user']['nama_admin'] ?? 'Admin I/O PNJ'); ?></b>
      <small><?php echo htmlspecialchars($_SESSION['admin_user']['email_admin'] ?? 'admin.io@pnj.ac.id'); ?></small>
    </div>
  </div>
  <div class="d-menu">
    <button type="button" class="<?= $halamanAdminSaatIni === 'dashboard.php' ? 'active' : '' ?>" onclick="switchTab('dashboard'); toggleDrawer(false);">
      <i>01</i> Dashboard Utama
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'outbound.php' ? 'active' : '' ?>" onclick="switchTab('outbound'); toggleDrawer(false);">
      <i>02</i> Pengajuan Outbound <span class="badge">5</span>
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'inbound.php' ? 'active' : '' ?>" onclick="switchTab('inbound'); toggleDrawer(false);">
      <i>03</i> Pengajuan Inbound <span class="badge">3</span>
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'pdln.php' ? 'active' : '' ?>" onclick="switchTab('pdln'); toggleDrawer(false);">
      <i>04</i> Pengajuan PDLN <span class="badge"><?= (int)$jumlahPdlnSidebar ?></span>
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'akun.php' ? 'active' : '' ?>" onclick="switchTab('akun'); toggleDrawer(false);">
      <i>05</i> Data Akun Pengguna
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'faq.php' ? 'active' : '' ?>" onclick="switchTab('faq'); toggleDrawer(false);">
      <i>06</i> Kelola FAQ
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'ticketing.php' ? 'active' : '' ?>" onclick="switchTab('ticketing'); toggleDrawer(false);">
      <i>07</i> Tiket Pertanyaan <span class="badge" id="badgeTiketSidebar"><?= (int)$jumlahTiketSidebar ?></span>
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'profil.php' ? 'active' : '' ?>" onclick="switchTab('profil'); toggleDrawer(false);">
      <i>08</i> Profil Admin KUI
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'notifikasi.php' ? 'active' : '' ?>" onclick="switchTab('notifikasi'); toggleDrawer(false);">
      <i>09</i> Notifikasi &amp; Broadcast <span class="badge">3</span>
    </button>
  </div>
  <div class="d-foot">
    <a href="<?= $awalanJalur ?>process/auth-logout.php?from=admin" class="btn slate" style="width:100%;text-align:center;display:block">LOGOUT</a>
  </div>
</aside>
<main>
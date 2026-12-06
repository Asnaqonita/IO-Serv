<?php
/**
 * ============================================================================
 * DRAWER / MENU SAMPING KANAN PANEL ADMIN KUI (includes/admin-sidebar.php)
 * ============================================================================
 * Menampilkan laci menu samping kanan (`#drawer`) khusus petugas Administrator
 * KUI PNJ dengan seluruh angka badge ditarik secara riil dari PostgreSQL.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
<<<<<<< Updated upstream
$prefix = $prefix ?? '../';
$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
=======
$awalanJalur         = $awalanJalur ?? '../';
$halamanAdminSaatIni = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');

// ============================================================================
// BAGIAN 1: HITUNG JUMLAH BADGE RIIL DARI 5 TABEL POSTGRESQL
// ============================================================================
// Mengambil jumlah total Outbound, Inbound, PDLN, Tiket belum dibalas, dan
// Notifikasi belum dibaca langsung dari database agar angka badge selalu akurat.
$jumlahOutboundSidebar = 0;
$jumlahInboundSidebar  = 0;
$jumlahPdlnSidebar     = 0;
$jumlahTiketSidebar    = 0;
$jumlahNotifSidebar    = 0;

if (!isset($koneksiDatabase) || !($koneksiDatabase instanceof PDO)) {
    if (file_exists(__DIR__ . '/../config/database.php')) {
        require_once __DIR__ . '/../config/database.php';
    }
}

if (isset($koneksiDatabase) && $koneksiDatabase instanceof PDO) {
    try {
        $jumlahOutboundSidebar = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM outbound")->fetchColumn();
    } catch (Throwable $abaikanKesalahan) {
    }
    try {
        $jumlahInboundSidebar = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM inbound")->fetchColumn();
    } catch (Throwable $abaikanKesalahan) {
    }
    try {
        $jumlahPdlnSidebar = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM pdln")->fetchColumn();
    } catch (Throwable $abaikanKesalahan) {
    }
    try {
        $jumlahTiketSidebar = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM tiket_bantuan WHERE status_tiket = 'Belum Dibalas'")->fetchColumn();
    } catch (Throwable $abaikanKesalahan) {
    }
    try {
        $jumlahNotifSidebar = (int)$koneksiDatabase->query("SELECT COUNT(*) FROM notifikasi WHERE is_read = false")->fetchColumn();
    } catch (Throwable $abaikanKesalahan) {
    }
}

$namaAdminSidebar  = (string)($_SESSION['admin_user']['nama_admin'] ?? 'Admin I/O PNJ');
$emailAdminSidebar = (string)($_SESSION['admin_user']['email_admin'] ?? '-');
$inisialAdmin      = strtoupper(substr(trim($namaAdminSidebar) !== '' ? trim($namaAdminSidebar) : 'A', 0, 1));
>>>>>>> Stashed changes
?>
<!-- ============ RIGHT DRAWER ============ -->
<div class="scrim" id="scrim" onclick="toggleDrawer(false)"></div>
<aside class="drawer" id="drawer" aria-hidden="true">
  <div class="d-head">
    <span>Akun Admin KUI</span>
    <button type="button" class="x" onclick="toggleDrawer(false)" aria-label="Tutup Menu">&#10005;</button>
  </div>
  <div class="user">
    <div class="avatar"><?= htmlspecialchars($inisialAdmin, ENT_QUOTES, 'UTF-8') ?></div>
    <div>
      <b><?= htmlspecialchars($namaAdminSidebar, ENT_QUOTES, 'UTF-8') ?></b>
      <small><?= htmlspecialchars($emailAdminSidebar, ENT_QUOTES, 'UTF-8') ?></small>
    </div>
  </div>
  <div class="d-menu">
    <button type="button" class="<?= $currentAdminPage === 'dashboard.php' ? 'active' : '' ?>" onclick="switchTab('dashboard'); toggleDrawer(false);">
      <i>01</i> Dashboard Utama
    </button>
<<<<<<< Updated upstream
    <button type="button" class="<?= $currentAdminPage === 'outbound.php' ? 'active' : '' ?>" onclick="switchTab('outbound'); toggleDrawer(false);">
      <i>02</i> Pengajuan Outbound <span class="badge">5</span>
    </button>
    <button type="button" class="<?= $currentAdminPage === 'inbound.php' ? 'active' : '' ?>" onclick="switchTab('inbound'); toggleDrawer(false);">
      <i>03</i> Pengajuan Inbound <span class="badge">3</span>
    </button>
    <button type="button" class="<?= $currentAdminPage === 'pdln.php' ? 'active' : '' ?>" onclick="switchTab('pdln'); toggleDrawer(false);">
      <i>04</i> Pengajuan PDLN <span class="badge">2</span>
=======
    <button type="button" class="<?= ($halamanAdminSaatIni === 'outbound.php' || ($halamanAdminSaatIni === 'preview-surat.php' && ($tipePratinjauAdmin ?? 'outbound') !== 'inbound')) ? 'active' : '' ?>" onclick="switchTab('outbound'); toggleDrawer(false);">
      <i>02</i> Pengajuan Outbound <span class="badge"><?= (int)$jumlahOutboundSidebar ?></span>
    </button>
    <button type="button" class="<?= ($halamanAdminSaatIni === 'inbound.php' || ($halamanAdminSaatIni === 'preview-surat.php' && ($tipePratinjauAdmin ?? '') === 'inbound')) ? 'active' : '' ?>" onclick="switchTab('inbound'); toggleDrawer(false);">
      <i>03</i> Pengajuan Inbound <span class="badge"><?= (int)$jumlahInboundSidebar ?></span>
    </button>
    <button type="button" class="<?= ($halamanAdminSaatIni === 'pdln.php' || $halamanAdminSaatIni === 'pdln-detail.php') ? 'active' : '' ?>" onclick="switchTab('pdln'); toggleDrawer(false);">
      <i>04</i> Pengajuan PDLN <span class="badge"><?= (int)$jumlahPdlnSidebar ?></span>
>>>>>>> Stashed changes
    </button>
    <button type="button" class="<?= $currentAdminPage === 'akun.php' ? 'active' : '' ?>" onclick="switchTab('akun'); toggleDrawer(false);">
      <i>05</i> Data Akun Pengguna
    </button>
<<<<<<< Updated upstream
    <button type="button" class="<?= $currentAdminPage === 'faq.php' ? 'active' : '' ?>" onclick="switchTab('faq'); toggleDrawer(false);">
      <i>06</i> Kelola FAQ
    </button>
    <button type="button" class="<?= $currentAdminPage === 'ticketing.php' ? 'active' : '' ?>" onclick="switchTab('loket'); toggleDrawer(false);">
      <i>07</i> Loket Pengambilan <span class="badge">4</span>
    </button>
    <button type="button" class="<?= $currentAdminPage === 'profil.php' ? 'active' : '' ?>" onclick="switchTab('profil'); toggleDrawer(false);">
      <i>08</i> Profil Admin KUI
    </button>
    <button type="button" class="<?= $currentAdminPage === 'notifikasi.php' ? 'active' : '' ?>" onclick="switchTab('notifikasi'); toggleDrawer(false);">
      <i>09</i> Notifikasi &amp; Broadcast <span class="badge">3</span>
=======
    <button type="button" class="<?= $halamanAdminSaatIni === 'ticketing.php' ? 'active' : '' ?>" onclick="switchTab('ticketing'); toggleDrawer(false);">
      <i>06</i> Ticket <span class="badge" id="badgeTiketSidebar"><?= (int)$jumlahTiketSidebar ?></span>
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'profil.php' ? 'active' : '' ?>" onclick="switchTab('profil'); toggleDrawer(false);">
      <i>07</i> Profil Admin KUI
    </button>
    <button type="button" class="<?= $halamanAdminSaatIni === 'notifikasi.php' ? 'active' : '' ?>" onclick="switchTab('notifikasi'); toggleDrawer(false);">
      <i>08</i> Notifikasi &amp; Broadcast <span class="badge"><?= (int)$jumlahNotifSidebar ?></span>
>>>>>>> Stashed changes
    </button>
  </div>
  <div class="d-foot">
    <a href="<?= $prefix ?>process/auth-logout.php?from=admin" class="btn slate" style="width:100%;text-align:center;display:block">LOGOUT</a>
  </div>
</aside>
<main>

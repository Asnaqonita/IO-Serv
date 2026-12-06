<?php
/**
 * ============================================================================
 * HALAMAN PROFIL PETUGAS ADMINISTRATOR KUI (page-admin/profil.php)
 * ============================================================================
 * Menarik dan memperbarui identitas akun admin secara langsung ke tabel `admin`
 * di PostgreSQL (tanpa data dummy dan tanpa simulasi toast palsu).
 * ============================================================================
 */
<<<<<<< Updated upstream
$profilAdmin = $profilAdmin ?? ($_SESSION['admin_user'] ?? []);
$namaAdmin   = htmlspecialchars((string)($profilAdmin['nama_admin'] ?? 'Admin I/O PNJ'), ENT_QUOTES, 'UTF-8');
$nipAdmin    = htmlspecialchars((string)($profilAdmin['nip'] ?? '198506142010121003'), ENT_QUOTES, 'UTF-8');
$emailAdmin  = htmlspecialchars((string)($profilAdmin['email_admin'] ?? 'admin.io@pnj.ac.id'), ENT_QUOTES, 'UTF-8');
$hpAdmin     = htmlspecialchars((string)($profilAdmin['no_hp'] ?? '+62 812-3456-7890'), ENT_QUOTES, 'UTF-8');
=======
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_user'])) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu untuk mengakses Panel Administrator.';
    header('Location: login.php');
    exit;
}

$idAdminAktif = (int)($_SESSION['admin_user']['id_admin'] ?? 0);

// ============================================================================
// BAGIAN 1: PROSES UPDATE PROFIL & GANTI KATA SANDI ADMIN (POST)
// ============================================================================
// Memvalidasi nama & email (tidak boleh duplikat dengan admin lain). Jika kolom
// kata sandi baru diisi (minimal 6 karakter), langsung di-hash dengan Bcrypt
// sebelum disimpan ke tabel `admin` dan disinkronkan ke $_SESSION['admin_user'].
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $idAdminAktif > 0) {
    $namaBaru     = trim((string)($_POST['nama_admin'] ?? ''));
    $emailBaru    = trim((string)($_POST['email_admin'] ?? ''));
    $jabatanBaru  = trim((string)($_POST['jabatan_kui'] ?? 'Staf KUI PNJ'));
    $sandiBaru    = (string)($_POST['password_baru'] ?? '');

    if ($namaBaru === '' || $emailBaru === '' || !filter_var($emailBaru, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Nama lengkap dan alamat email yang valid wajib diisi.';
        header('Location: profil.php');
        exit;
    }

    try {
        // Pastikan email baru tidak dipakai oleh akun admin lain
        $stmtCek = $koneksiDatabase->prepare(
            "SELECT id_admin FROM admin WHERE LOWER(email_admin) = LOWER(:email) AND id_admin <> :id LIMIT 1"
        );
        $stmtCek->execute([':email' => $emailBaru, ':id' => $idAdminAktif]);
        if ($stmtCek->fetchColumn()) {
            $_SESSION['error'] = 'Email tersebut sudah digunakan oleh akun administrator lain.';
            header('Location: profil.php');
            exit;
        }

        if ($sandiBaru !== '') {
            if (strlen($sandiBaru) < 6) {
                $_SESSION['error'] = 'Kata sandi baru minimal 6 karakter.';
                header('Location: profil.php');
                exit;
            }
            $hashBaru = password_hash($sandiBaru, PASSWORD_BCRYPT);
            $stmtUpd  = $koneksiDatabase->prepare(
                "UPDATE admin
                 SET nama_admin = :nama,
                     email_admin = :email,
                     jabatan_kui = :jabatan,
                     password = :pw,
                     last_sync = CURRENT_TIMESTAMP
                 WHERE id_admin = :id"
            );
            $stmtUpd->execute([
                ':nama'    => $namaBaru,
                ':email'   => $emailBaru,
                ':jabatan' => $jabatanBaru !== '' ? $jabatanBaru : 'Staf KUI PNJ',
                ':pw'      => $hashBaru,
                ':id'      => $idAdminAktif,
            ]);
        } else {
            $stmtUpd = $koneksiDatabase->prepare(
                "UPDATE admin
                 SET nama_admin = :nama,
                     email_admin = :email,
                     jabatan_kui = :jabatan,
                     last_sync = CURRENT_TIMESTAMP
                 WHERE id_admin = :id"
            );
            $stmtUpd->execute([
                ':nama'    => $namaBaru,
                ':email'   => $emailBaru,
                ':jabatan' => $jabatanBaru !== '' ? $jabatanBaru : 'Staf KUI PNJ',
                ':id'      => $idAdminAktif,
            ]);
        }

        $_SESSION['admin_user']['nama_admin']  = $namaBaru;
        $_SESSION['admin_user']['email_admin'] = $emailBaru;
        $_SESSION['admin_user']['jabatan_kui'] = $jabatanBaru !== '' ? $jabatanBaru : 'Staf KUI PNJ';
        $_SESSION['success'] = 'Perubahan profil administrator berhasil disimpan ke database.';
    } catch (Throwable $kesalahanDb) {
        $_SESSION['error'] = 'Gagal memperbarui profil admin: ' . $kesalahanDb->getMessage();
    }

    header('Location: profil.php');
    exit;
}

// ============================================================================
// BAGIAN 2: TARIK DATA TERBARU AKUN ADMIN DARI DATABASE POSTGRESQL
// ============================================================================
// Memastikan nama, email, jabatan, dan waktu aktivitas terakhir (last_sync)
// pada kartu kiri dan formulir kanan selalu mengambil data terbaru dari DB.
$profilAdmin = $_SESSION['admin_user'];
if ($idAdminAktif > 0) {
    try {
        $stmtGet = $koneksiDatabase->prepare(
            "SELECT id_admin, email_admin, nama_admin, jabatan_kui, last_sync
             FROM admin
             WHERE id_admin = :id
             LIMIT 1"
        );
        $stmtGet->execute([':id' => $idAdminAktif]);
        $rowAdmin = $stmtGet->fetch(PDO::FETCH_ASSOC);
        if ($rowAdmin) {
            $profilAdmin = $rowAdmin;
            $_SESSION['admin_user']['nama_admin']  = (string)$rowAdmin['nama_admin'];
            $_SESSION['admin_user']['email_admin'] = (string)$rowAdmin['email_admin'];
            $_SESSION['admin_user']['jabatan_kui'] = (string)($rowAdmin['jabatan_kui'] ?? 'Staf KUI PNJ');
        }
    } catch (Throwable $abaikanKesalahan) {
    }
}

$namaAdmin    = (string)($profilAdmin['nama_admin'] ?? '-');
$emailAdmin   = (string)($profilAdmin['email_admin'] ?? '-');
$jabatanAdmin = (string)($profilAdmin['jabatan_kui'] ?? 'Staf KUI PNJ');
$lastSyncTeks = !empty($profilAdmin['last_sync']) ? date('d M Y, H:i', strtotime((string)$profilAdmin['last_sync'])) : '-';
$inisialAdmin = strtoupper(substr(trim($namaAdmin) !== '' ? trim($namaAdmin) : 'A', 0, 1));

$pesanSukses = $_SESSION['success'] ?? null;
$pesanError  = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
>>>>>>> Stashed changes

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<section class="page active" id="tab-profil">
  <div class="wrap">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>Profil Admin</b></div>
    <div class="fhead">
      <div>
        <h2 class="ftitle">Profil<em>Petugas KUI</em></h2>
        <p class="fsub">Informasi akun administrator yang sedang login, tersambung langsung dengan tabel admin PostgreSQL.</p>
      </div>
    </div>

    <?php if (!empty($pesanSukses)): ?>
      <div class="alert-box alert-success" style="margin-bottom:18px">
        <span><?= htmlspecialchars($pesanSukses, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    <?php endif; ?>
    <?php if (!empty($pesanError)): ?>
      <div class="alert-box alert-error" style="margin-bottom:18px">
        <span><?= htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    <?php endif; ?>

    <div class="profile-grid">
      <div>
        <div class="shell" style="text-align:center;padding:32px 24px">
          <div class="avatar" style="width:90px;height:90px;font-size:36px;margin:0 auto 16px"><?= htmlspecialchars($inisialAdmin, ENT_QUOTES, 'UTF-8') ?></div>
          <h3 style="font:700 24px/1.2 var(--serif);color:var(--t900)"><?= htmlspecialchars($namaAdmin, ENT_QUOTES, 'UTF-8') ?></h3>
          <p style="font-size:14px;color:var(--t600);font-weight:600;margin-bottom:6px"><?= htmlspecialchars($jabatanAdmin, ENT_QUOTES, 'UTF-8') ?></p>
          <span class="st g-disetujui" style="margin-bottom:18px">Status: Aktif</span>

          <div style="border-top:1px dashed var(--t300);padding-top:16px;text-align:left;font-size:13.5px">
            <div style="margin-bottom:10px">
              <span style="color:var(--muted);display:block;font-size:11.5px;text-transform:uppercase">ID Administrator</span>
              <b style="color:var(--t900)">#<?= (int)$idAdminAktif ?></b>
            </div>
            <div style="margin-bottom:10px">
              <span style="color:var(--muted);display:block;font-size:11.5px;text-transform:uppercase">Email Resmi</span>
              <b style="color:var(--t900)"><?= htmlspecialchars($emailAdmin, ENT_QUOTES, 'UTF-8') ?></b>
            </div>
            <div style="margin-bottom:10px">
              <span style="color:var(--muted);display:block;font-size:11.5px;text-transform:uppercase">Aktivitas Terakhir</span>
              <b style="color:var(--t900)"><?= htmlspecialchars($lastSyncTeks, ENT_QUOTES, 'UTF-8') ?></b>
            </div>
            <div>
              <span style="color:var(--muted);display:block;font-size:11.5px;text-transform:uppercase">Kantor Layanan</span>
              <b style="color:var(--t900)">Gedung Q Lt. 1, PNJ Depok</b>
            </div>
          </div>
        </div>
      </div>

      <div>
        <div class="shell" style="margin-bottom:24px">
          <div class="sec" style="margin-top:0">
            <h3>Perbarui Informasi Profil</h3>
            <span class="dash"></span>
          </div>
          <form action="profil.php" method="POST">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
              <div class="f">
                <label for="profNamaAdmin">Nama Lengkap Petugas</label>
                <input type="text" name="nama_admin" id="profNamaAdmin" value="<?= htmlspecialchars($namaAdmin, ENT_QUOTES, 'UTF-8') ?>" required>
              </div>
              <div class="f">
                <label for="profJabatanAdmin">Jabatan KUI</label>
                <input type="text" name="jabatan_kui" id="profJabatanAdmin" value="<?= htmlspecialchars($jabatanAdmin, ENT_QUOTES, 'UTF-8') ?>" required>
              </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
              <div class="f">
                <label for="profEmailAdmin">Email Login Administrator</label>
                <input type="email" name="email_admin" id="profEmailAdmin" value="<?= htmlspecialchars($emailAdmin, ENT_QUOTES, 'UTF-8') ?>" required>
              </div>
              <div class="f">
<<<<<<< Updated upstream
                <label>No. HP Layanan Loket</label>
                <input type="text" name="no_hp" value="<?= $hpAdmin ?>" required>
=======
                <label for="profPasswordBaru">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password_baru" id="profPasswordBaru" placeholder="Kosongkan jika tidak diubah" autocomplete="new-password">
>>>>>>> Stashed changes
              </div>
            </div>
            <button type="submit" class="btn main" style="margin-top:8px">Simpan Perubahan Profil</button>
          </form>
        </div>

        <div class="shell">
          <div class="sec" style="margin-top:0">
            <h3>Wewenang &amp; Hak Akses Administrator</h3>
            <span class="dash"></span>
          </div>
          <ul style="list-style:none;display:grid;gap:10px;font-size:14.5px;color:var(--ink)">
            <li style="display:flex;align-items:center;gap:10px">
              <svg width="18" height="18" style="color:var(--t600)"><use href="#i-check"/></svg>
              <span>Memantau pengajuan &amp; mengunggah surat resmi ber-TTD <b>Outbound</b>.</span>
            </li>
            <li style="display:flex;align-items:center;gap:10px">
              <svg width="18" height="18" style="color:var(--t600)"><use href="#i-check"/></svg>
              <span>Memantau pengajuan &amp; mengunggah surat resmi ber-TTD <b>Inbound</b>.</span>
            </li>
            <li style="display:flex;align-items:center;gap:10px">
              <svg width="18" height="18" style="color:var(--t600)"><use href="#i-check"/></svg>
              <span>Verifikasi 12 berkas persyaratan, SP Setneg, dan Paspor Dinas <b>PDLN</b>.</span>
            </li>
            <li style="display:flex;align-items:center;gap:10px">
              <svg width="18" height="18" style="color:var(--t600)"><use href="#i-check"/></svg>
              <span>Kelola tiket pertanyaan &amp; siarkan notifikasi pengumuman kepada pengguna.</span>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include '../includes/admin-footer.php'; ?>

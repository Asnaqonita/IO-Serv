<?php
/**
 * ============================================================================
 * HALAMAN PUSAT NOTIFIKASI & BROADCAST — ADMIN KUI (page-admin/notifikasi.php)
 * ============================================================================
 * Tersambung langsung ke PostgreSQL (tabel `notifikasi` dan `users`) tanpa
 * data dummy:
 * 1. Kolom Kiri  : Menampilkan riwayat notifikasi riil dari tabel `notifikasi`
 *                  serta tombol "Tandai Sudah Dibaca" yang meng-update DB.
 * 2. Kolom Kanan : Formulir "Kirim Pengumuman / Broadcast" yang menyimpan
 *                  notifikasi ke seluruh user target pada tabel `notifikasi`.
 * ============================================================================
 */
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
// BAGIAN 1: PEMROSESAN AKSI POST (TANDAI DIBACA & KIRIM BROADCAST KE DB)
// ============================================================================
// 1. action_type = 'mark_all_read': mengubah semua is_read menjadi true.
// 2. action_type = 'broadcast'    : mencari user sesuai target role (all/mhs/
//    sivitas/eksternal), lalu menyimpan pesan ke tabel `notifikasi` dalam satu transaksi.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = trim((string)($_POST['action_type'] ?? ''));

    if ($aksi === 'mark_all_read') {
        try {
            $koneksiDatabase->exec("UPDATE notifikasi SET is_read = true WHERE is_read = false");
            $_SESSION['success'] = 'Semua notifikasi telah ditandai sudah dibaca.';
        } catch (Throwable $kesalahanDb) {
            $_SESSION['error'] = 'Gagal memperbarui status notifikasi.';
        }
        header('Location: notifikasi.php');
        exit;
    }

    if ($aksi === 'broadcast') {
        $targetRole = strtolower(trim((string)($_POST['target_role'] ?? 'all')));
        $judul      = trim((string)($_POST['judul'] ?? ''));
        $pesan      = trim((string)($_POST['pesan'] ?? ''));

        if ($judul === '' || $pesan === '') {
            $_SESSION['error'] = 'Judul dan isi pesan pengumuman wajib diisi.';
            header('Location: notifikasi.php');
            exit;
        }

        try {
            if ($targetRole === 'mahasiswa') {
                $stmtUsers = $koneksiDatabase->query("SELECT id_user FROM users WHERE LOWER(role) = 'mahasiswa'");
            } elseif ($targetRole === 'sivitas') {
                $stmtUsers = $koneksiDatabase->query("SELECT id_user FROM users WHERE LOWER(role) IN ('sivitas', 'civitas', 'dosen', 'tendik')");
            } elseif ($targetRole === 'eksternal') {
                $stmtUsers = $koneksiDatabase->query("SELECT id_user FROM users WHERE LOWER(role) IN ('eksternal', 'mhl', 'mahasiswa_luar')");
            } else {
                $stmtUsers = $koneksiDatabase->query("SELECT id_user FROM users");
            }
            $daftarIdUser = $stmtUsers->fetchAll(PDO::FETCH_COLUMN);

            if (empty($daftarIdUser)) {
                $_SESSION['error'] = 'Tidak ada akun pengguna yang cocok dengan target sasaran tersebut.';
                header('Location: notifikasi.php');
                exit;
            }

            $koneksiDatabase->beginTransaction();
            $stmtIns = $koneksiDatabase->prepare(
                "INSERT INTO notifikasi (id_user, id_admin, judul, pesan, is_read)
                 VALUES (:id_user, :id_admin, :judul, :pesan, false)"
            );
            foreach ($daftarIdUser as $idUserTarget) {
                $stmtIns->execute([
                    ':id_user'  => (int)$idUserTarget,
                    ':id_admin' => $idAdminAktif > 0 ? $idAdminAktif : null,
                    ':judul'    => $judul,
                    ':pesan'    => $pesan,
                ]);
            }
            $koneksiDatabase->commit();

            $_SESSION['success'] = 'Pengumuman berhasil dikirim ke ' . count($daftarIdUser) . ' akun pengguna.';
        } catch (Throwable $kesalahanDb) {
            if ($koneksiDatabase->inTransaction()) {
                $koneksiDatabase->rollBack();
            }
            $_SESSION['error'] = 'Gagal menyiarkan pengumuman: ' . $kesalahanDb->getMessage();
        }
        header('Location: notifikasi.php');
        exit;
    }
}

// ============================================================================
// BAGIAN 2: QUERY RIWAYAT NOTIFIKASI RIIL & HITUNG JUMLAH BELUM DIBACA
// ============================================================================
// Mengambil 30 notifikasi terbaru dari tabel `notifikasi` beserta email & role
// penerima (LEFT JOIN users) untuk ditampilkan pada kolom kiri halaman ini.
$daftarNotifikasiAdmin = [];
$jumlahBelumDibaca     = 0;

try {
    $stmtNotif = $koneksiDatabase->query(
        "SELECT n.id_notif,
                n.judul,
                n.pesan,
                n.is_read,
                n.tgl_kirim,
                u.email AS email_penerima,
                u.role AS role_penerima
         FROM notifikasi n
         LEFT JOIN users u ON n.id_user = u.id_user
         ORDER BY n.tgl_kirim DESC, n.id_notif DESC
         LIMIT 30"
    );
    $daftarNotifikasiAdmin = $stmtNotif->fetchAll(PDO::FETCH_ASSOC);

    $jumlahBelumDibaca = (int)$koneksiDatabase->query(
        "SELECT COUNT(*) FROM notifikasi WHERE is_read = false"
    )->fetchColumn();
} catch (Throwable $abaikanKesalahan) {
}

$pesanSukses = $_SESSION['success'] ?? null;
$pesanError  = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<section class="page active" id="tab-notifikasi">
  <div class="wrap">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>Notifikasi</b></div>
    <div class="fhead">
      <div>
        <h2 class="ftitle">Pusat<em>Notifikasi</em></h2>
        <p class="fsub">Riwayat notifikasi dan pengiriman pengumuman (broadcast) ke akun pengguna dari database PostgreSQL.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <span class="btn main" style="padding:8px 16px;font-size:11.5px;cursor:default">Total (<?= count($daftarNotifikasiAdmin) ?>)</span>
        <form action="notifikasi.php" method="POST" style="display:inline">
          <input type="hidden" name="action_type" value="mark_all_read">
          <button type="submit" class="btn ghost" style="padding:8px 16px;font-size:11.5px">Tandai Sudah Dibaca</button>
        </form>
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

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:24px;align-items:start">
      <!-- Daftar Notifikasi Riil dari Database -->
      <div class="tbox">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px dashed var(--t300)">
          <div style="display:flex;align-items:center;gap:12px">
            <svg width="20" height="20" style="color:var(--t600)"><use href="#i-bell"/></svg>
            <h3 style="font:700 19px var(--serif);color:var(--t900)">Riwayat Notifikasi Terkirim</h3>
          </div>
          <span class="badge-count"><?= (int)$jumlahBelumDibaca ?> Belum Dibaca</span>
        </div>

        <div>
          <?php if (!empty($daftarNotifikasiAdmin)): ?>
<<<<<<< Updated upstream
            <?php foreach ($daftarNotifikasiAdmin as $n): ?>
              <div class="notif-item">
                <span class="notif-dot <?= !empty($n['is_read']) ? 'done' : '' ?>"></span>
                <div style="flex:1">
                  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                    <b style="color:var(--t900);font-size:15px"><?= htmlspecialchars($n['judul'] ?? '') ?></b>
                    <small style="color:var(--muted);font-size:12px"><?= htmlspecialchars($n['tgl_kirim'] ?? '') ?></small>
                  </div>
                  <p style="font-size:14px;color:var(--muted);margin-bottom:8px"><?= htmlspecialchars($n['pesan'] ?? '') ?></p>
=======
            <?php foreach ($daftarNotifikasiAdmin as $itemNotif):
              $sudahBaca = !empty($itemNotif['is_read']) && $itemNotif['is_read'] !== 'f';
              $tglKirim  = !empty($itemNotif['tgl_kirim']) ? date('d M Y, H:i', strtotime((string)$itemNotif['tgl_kirim'])) : '-';
            ?>
              <div class="notif-item">
                <span class="notif-dot <?= $sudahBaca ? 'done' : '' ?>"></span>
                <div style="flex:1">
                  <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:4px">
                    <b style="color:var(--t900);font-size:15px"><?= htmlspecialchars((string)($itemNotif['judul'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="color:var(--muted);font-size:12px;white-space:nowrap"><?= htmlspecialchars($tglKirim, ENT_QUOTES, 'UTF-8') ?></small>
                  </div>
                  <p style="font-size:14px;color:var(--muted);margin-bottom:6px"><?= htmlspecialchars((string)($itemNotif['pesan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                  <?php if (!empty($itemNotif['email_penerima'])): ?>
                    <small style="font-size:12px;color:var(--t700)">Penerima: <?= htmlspecialchars((string)$itemNotif['email_penerima'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)($itemNotif['role_penerima'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>)</small>
                  <?php endif; ?>
>>>>>>> Stashed changes
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div style="padding:36px 20px;text-align:center;color:var(--muted);font-size:14px">
              Belum ada notifikasi yang tercatat di database. Gunakan formulir di samping untuk menyiarkan pengumuman baru.
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Form Broadcast Pengumuman (Tersimpan ke Tabel `notifikasi`) -->
      <div class="shell">
        <h3 style="font:700 24px var(--serif);color:var(--t900);margin-bottom:4px">Kirim Pengumuman / Broadcast</h3>
        <p style="font-size:13.5px;color:var(--muted);margin-bottom:20px">Pengumuman akan langsung tersimpan ke tabel notifikasi bagi seluruh akun pengguna sesuai target.</p>
        <form action="notifikasi.php" method="POST">
          <input type="hidden" name="action_type" value="broadcast">
          <div class="f">
            <label for="bcTarget">Target Sasaran</label>
            <select name="target_role" id="bcTarget" required>
              <option value="all">Semua Pengguna Terdaftar</option>
              <option value="mahasiswa">Mahasiswa PNJ Saja</option>
              <option value="sivitas">Sivitas Dosen &amp; Tendik Saja</option>
              <option value="eksternal">Pihak Eksternal Saja</option>
            </select>
          </div>
          <div class="f">
            <label for="bcJudul">Judul Pengumuman</label>
            <input type="text" name="judul" id="bcJudul" placeholder="Contoh: Penyesuaian Jam Layanan Loket..." required>
          </div>
          <div class="f">
            <label for="bcPesan">Isi Pesan Pengumuman</label>
            <textarea name="pesan" id="bcPesan" placeholder="Tuliskan isi pengumuman atau instruksi untuk pemohon..." required></textarea>
          </div>
          <button type="submit" class="btn main" style="width:100%;margin-top:10px">Siarkan Pengumuman</button>
        </form>
      </div>
    </div>
  </div>
</section>
<?php include '../includes/admin-footer.php'; ?>

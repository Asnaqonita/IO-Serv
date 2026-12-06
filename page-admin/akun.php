<?php
/**
 * ============================================================================
 * HALAMAN DATA AKUN PENGGUNA TERDAFTAR — ADMIN KUI (page-admin/akun.php)
 * ============================================================================
 * Menampilkan seluruh akun pengguna riil dari database PostgreSQL (`users`
 * digabungkan dengan `mahasiswa`, `civitas`, dan `mahasiswa_luar`), tanpa dummy.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// ============================================================================
// BAGIAN 1: QUERY DATA PENGGUNA RIIL (users + mahasiswa + civitas + mahasiswa_luar)
// ============================================================================
// Mengambil seluruh akun terdaftar beserta biodatanya menggunakan LEFT JOIN,
// lalu mengelompokkan ke 3 kategori (mhs, sivitas, eksternal) sekaligus menghitung
// jumlah masing-masing kategori untuk tombol filter di bagian atas tabel.
$daftarAkun = [];
$jumlahMhs  = 0;
$jumlahCiv  = 0;
$jumlahEks  = 0;

try {
    $stmtAkun = $koneksiDatabase->query(
        "SELECT u.id_user,
                u.username,
                u.email,
                u.role,
                m.nim,
                m.nama_lengkap AS mhs_nama,
                m.jurusan AS mhs_jurusan,
                m.prodi AS mhs_prodi,
                c.nip,
                c.nama_lengkap AS civ_nama,
                c.gelar_depan,
                c.gelar_belakang,
                c.unit_kerja AS civ_unit_kerja,
                c.jabatan AS civ_jabatan,
                ml.no_paspor AS ext_paspor,
                ml.full_name AS ext_nama,
                ml.home_institution,
                ml.country_origin
         FROM users u
         LEFT JOIN mahasiswa m ON u.id_user = m.id_user
         LEFT JOIN civitas c ON u.id_user = c.id_user
         LEFT JOIN mahasiswa_luar ml ON u.id_user = ml.id_user
         ORDER BY u.id_user DESC"
    );
    $barisMentah = $stmtAkun->fetchAll(PDO::FETCH_ASSOC);

    foreach ($barisMentah as $row) {
        $roleRaw = strtolower(trim((string)($row['role'] ?? 'mahasiswa')));
        if ($roleRaw === 'mahasiswa') {
            $jumlahMhs++;
            $roleKey   = 'mhs';
            $roleLabel = 'Mahasiswa PNJ';
            $badgeCls  = 'g-disetujui';
            $nama      = trim((string)($row['mhs_nama'] ?? $row['username'] ?? '-'));
            $identitas = !empty($row['nim']) ? 'NIM: ' . $row['nim'] : '-';
            $unit      = trim((string)($row['mhs_jurusan'] ?? '-')) . (!empty($row['mhs_prodi']) ? ' / ' . $row['mhs_prodi'] : '');
        } elseif (in_array($roleRaw, ['sivitas', 'civitas', 'dosen', 'tendik'], true)) {
            $jumlahCiv++;
            $roleKey   = 'sivitas';
            $roleLabel = 'Sivitas PNJ';
            $badgeCls  = 'g-proses';
            $gd        = trim((string)($row['gelar_depan'] ?? ''));
            $gb        = trim((string)($row['gelar_belakang'] ?? ''));
            $nm        = trim((string)($row['civ_nama'] ?? $row['username'] ?? '-'));
            $nama      = trim(($gd !== '' ? $gd . ' ' : '') . $nm) . ($gb !== '' ? ', ' . $gb : '');
            $identitas = !empty($row['nip']) ? 'NIP: ' . $row['nip'] : '-';
            $unit      = trim((string)($row['civ_unit_kerja'] ?? $row['civ_jabatan'] ?? '-'));
        } else {
            $jumlahEks++;
            $roleKey   = 'eksternal';
            $roleLabel = 'Eksternal';
            $badgeCls  = 'g-ditolak';
            $nama      = trim((string)($row['ext_nama'] ?? $row['username'] ?? '-'));
            $negara    = trim((string)($row['country_origin'] ?? ''));
            $identitas = !empty($row['ext_paspor'])
                ? 'Paspor: ' . $row['ext_paspor'] . ($negara !== '' ? ' (' . $negara . ')' : '')
                : '-';
            $unit      = trim((string)($row['home_institution'] ?? '-'));
        }

        $daftarAkun[] = [
            'role_key'   => $roleKey,
            'role_label' => $roleLabel,
            'badge_cls'  => $badgeCls,
            'nama'       => $nama !== '' ? $nama : '-',
            'email'      => trim((string)($row['email'] ?? '-')),
            'identitas'  => $identitas,
            'unit'       => $unit !== '' ? $unit : '-',
        ];
    }
} catch (Throwable $abaikanKesalahan) {
}

$jumlahSemuaAkun = count($daftarAkun);

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<section class="page active" id="tab-akun">
  <div class="wrap">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>Data Akun</b></div>
    <div class="fhead">
      <div>
        <h2 class="ftitle">Data<em>Akun Pengguna</em></h2>
        <p class="fsub">Daftar pengguna terdaftar di database berdasarkan 3 jenis profil: Mahasiswa PNJ, Sivitas (Dosen/Tendik), dan Pihak Eksternal.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" onclick="filterUser('all')" class="btn main filter-user-btn" data-role="all" style="padding:8px 16px;font-size:11.5px">Semua (<?= $jumlahSemuaAkun ?>)</button>
        <button type="button" onclick="filterUser('mhs')" class="btn ghost filter-user-btn" data-role="mhs" style="padding:8px 16px;font-size:11.5px">Mahasiswa PNJ (<?= $jumlahMhs ?>)</button>
        <button type="button" onclick="filterUser('sivitas')" class="btn ghost filter-user-btn" data-role="sivitas" style="padding:8px 16px;font-size:11.5px">Sivitas (<?= $jumlahCiv ?>)</button>
        <button type="button" onclick="filterUser('eksternal')" class="btn ghost filter-user-btn" data-role="eksternal" style="padding:8px 16px;font-size:11.5px">Eksternal (<?= $jumlahEks ?>)</button>
      </div>
    </div>

    <div class="tbox">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px dashed var(--t300)">
        <div style="display:flex;align-items:center;gap:12px">
          <div class="sec" style="margin:0"><span class="num">04</span></div>
          <h3 style="font:700 19px var(--serif);color:var(--t900)">Tabel Pengguna Terdaftar</h3>
        </div>
        <span style="font-size:12.5px;color:var(--muted)"><?= $jumlahSemuaAkun ?> akun tercatat</span>
      </div>
      <div class="twrap">
        <table class="ptbl">
          <thead>
            <tr>
              <th>Nama Lengkap &amp; Email</th>
              <th>Kategori Profil</th>
              <th>Identitas Resmi (NIM / NIP / Paspor)</th>
              <th>Jurusan / Unit / Instansi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($daftarAkun)): ?>
<<<<<<< Updated upstream
              <?php foreach ($daftarAkun as $acc): ?>
                <tr class="u-row" data-role="<?= htmlspecialchars($acc['role'] ?? 'mhs') ?>">
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($acc['nama_lengkap'] ?? '-') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px"><?= htmlspecialchars($acc['email'] ?? '-') ?></small>
                  </td>
                  <td><span class="st g-disetujui"><?= htmlspecialchars($acc['role'] ?? 'Mahasiswa PNJ') ?></span></td>
                  <td><b><?= htmlspecialchars($acc['nim'] ?? $acc['nip'] ?? $acc['no_paspor'] ?? '-') ?></b></td>
                  <td><?= htmlspecialchars($acc['jurusan'] ?? $acc['unit_kerja'] ?? $acc['home_institution'] ?? '-') ?></td>
=======
              <?php foreach ($daftarAkun as $barisAkun): ?>
                <tr class="u-row" data-role="<?= htmlspecialchars($barisAkun['role_key'], ENT_QUOTES, 'UTF-8') ?>">
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($barisAkun['nama'], ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px"><?= htmlspecialchars($barisAkun['email'], ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td><span class="st <?= htmlspecialchars($barisAkun['badge_cls'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($barisAkun['role_label'], ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td><b><?= htmlspecialchars($barisAkun['identitas'], ENT_QUOTES, 'UTF-8') ?></b></td>
                  <td><?= htmlspecialchars($barisAkun['unit'], ENT_QUOTES, 'UTF-8') ?></td>
>>>>>>> Stashed changes
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" style="text-align:center;padding:34px 18px;color:var(--muted)">
                  Belum ada akun pengguna yang terdaftar di database.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php include '../includes/admin-footer.php'; ?>

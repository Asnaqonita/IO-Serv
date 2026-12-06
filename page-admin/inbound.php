<?php
/**
 * ============================================================================
 * HALAMAN KELOLA PENGAJUAN INBOUND — ADMIN KUI (page-admin/inbound.php)
 * ============================================================================
 * Menampilkan daftar pengajuan Inbound riil dari database PostgreSQL.
 * Tombol "Periksa" pada kolom Aksi mengarahkan Admin ke halaman Split Preview
 * read-only (`page-admin/preview-surat.php?type=inbound&id=...`) untuk
 * memantau data formulir, pratinjau PDF, serta mengunduh PDF / Word (.docx).
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$daftarKonfigurasiTemplate = require __DIR__ . '/../config/docx-templates.php';
$daftarInbound = [];
$pesanErrorDb  = null;

// PENJELASAN QUERY DATA RIIL INBOUND:
// Menggunakan LEFT JOIN ke tabel `mahasiswa_luar` dan `users` agar seluruh pengajuan
// tamu/mahasiswa asing tetap tampil di tabel admin meskipun sebagian kolom profil belum
// lengkap, dengan cadangan data otomatis dari kolom JSONB `data_form`.
try {
    $stmtInbound = $koneksiDatabase->query(
        "SELECT i.id_inbound,
                i.kode_pengajuan,
                i.no_paspor,
                i.jenis_kegiatan,
                i.jenis_layanan,
                i.judul_surat,
                i.nama_program,
                i.unit_host_pnj,
                i.negara_asal,
                i.tgl_kedatangan,
                i.tgl_kepulangan,
                i.status_inbound,
                i.file_pdf,
                i.file_docx,
                i.tgl_pengajuan,
                i.data_form,
                ml.full_name,
                ml.home_institution,
                ml.country_origin,
                ml.nationality,
                u.email AS user_email
         FROM inbound i
         LEFT JOIN mahasiswa_luar ml ON i.no_paspor = ml.no_paspor
         LEFT JOIN users u ON ml.id_user = u.id_user
         ORDER BY i.tgl_pengajuan DESC, i.id_inbound DESC"
    );
    $daftarInbound = $stmtInbound->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $kesalahanDb) {
    $pesanErrorDb = 'Gagal memuat data pengajuan Inbound dari database.';
}

$filterAktif  = strtolower(trim((string)($_GET['filter'] ?? 'semua')));
$jumlahSemua  = count($daftarInbound);
$jumlahStudi  = 0;
$jumlahLain   = 0;

$daftarInboundTampil = [];
foreach ($daftarInbound as $baris) {
    $dataForm = [];
    if (!empty($baris['data_form'])) {
        $decoded = is_string($baris['data_form']) ? json_decode($baris['data_form'], true) : $baris['data_form'];
        if (is_array($decoded)) {
            $dataForm = $decoded;
        }
    }

    $kunciLayanan = (string)($baris['jenis_layanan'] ?? '');
    $labelAgenda  = trim((string)($baris['judul_surat'] ?? ''));
    if ($labelAgenda === '' && isset($daftarKonfigurasiTemplate[$kunciLayanan]['judul'])) {
        $labelAgenda = (string)$daftarKonfigurasiTemplate[$kunciLayanan]['judul'];
    }
    if ($labelAgenda === '') {
        $labelAgenda = trim((string)($baris['jenis_kegiatan'] ?? $baris['nama_program'] ?? 'Pengajuan Inbound'));
    }

    $teksKategori = strtolower($kunciLayanan . ' ' . $labelAgenda . ' ' . (string)($baris['jenis_kegiatan'] ?? ''));
    if (strpos($teksKategori, 'belajar') !== false || strpos($teksKategori, 'study') !== false || strpos($teksKategori, 'student') !== false || strpos($teksKategori, 'exchange') !== false || strpos($teksKategori, 'akademik') !== false) {
        $kategoriBaris = 'akademik';
        $jumlahStudi++;
    } else {
        $kategoriBaris = 'mitra';
        $jumlahLain++;
    }

    $baris['_nama']       = trim((string)($baris['full_name'] ?? $dataForm['full_name'] ?? '-'));
    $baris['_paspor']     = trim((string)($baris['no_paspor'] ?? $dataForm['no_paspor'] ?? '-'));
    $baris['_institusi']  = trim((string)($baris['home_institution'] ?? $dataForm['home_institution'] ?? '-'));
    $baris['_negara']     = trim((string)($baris['country_origin'] ?? $baris['negara_asal'] ?? $dataForm['nationality'] ?? '-'));
    $baris['_agenda']     = $labelAgenda;
    $baris['_jadwal']     = !empty($baris['tgl_kedatangan']) ? date('d M Y', strtotime((string)$baris['tgl_kedatangan'])) : '-';
    $baris['_kategori']   = $kategoriBaris;

    if ($filterAktif === 'semua' || $filterAktif === $kategoriBaris) {
        $daftarInboundTampil[] = $baris;
    }
}

$kelasBadgeStatus = static function (string $statusMentah): string {
    $s = strtolower(trim($statusMentah));
    if (strpos($s, 'selesai') !== false || strpos($s, 'disetujui') !== false || strpos($s, 'terbit') !== false || strpos($s, 'siap diambil') !== false) {
        return 'g-disetujui';
    }
    if (strpos($s, 'tolak') !== false || strpos($s, 'revisi') !== false || strpos($s, 'perbaikan') !== false) {
        return 'g-ditolak';
    }
    return 'g-proses';
};

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<section class="page active" id="tab-inbound">
  <div class="wrap">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>Inbound</b></div>
    <div class="fhead">
      <div>
        <h2 class="ftitle">Data<em>Inbound</em></h2>
        <p class="fsub">Pengajuan pihak eksternal dan luar negeri untuk kunjungan, studi, atau kolaborasi di PNJ.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="inbound.php?filter=semua" class="btn <?= $filterAktif === 'semua' ? 'main' : 'ghost' ?>" style="padding:8px 16px;font-size:11.5px">Semua (<?= $jumlahSemua ?>)</a>
        <a href="inbound.php?filter=akademik" class="btn <?= $filterAktif === 'akademik' ? 'main' : 'ghost' ?>" style="padding:8px 16px;font-size:11.5px">Studi / Akademik (<?= $jumlahStudi ?>)</a>
        <a href="inbound.php?filter=mitra" class="btn <?= $filterAktif === 'mitra' ? 'main' : 'ghost' ?>" style="padding:8px 16px;font-size:11.5px">Mitra / Lainnya (<?= $jumlahLain ?>)</a>
      </div>
    </div>

    <?php if (!empty($pesanErrorDb)): ?>
      <div class="admin-alert err" style="margin-bottom:20px;padding:14px 18px;border:1.5px solid var(--red);background:#fff5f5;color:var(--red);font-weight:600">
        <?= htmlspecialchars($pesanErrorDb, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <div class="tbox">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px dashed var(--t300)">
        <div style="display:flex;align-items:center;gap:12px">
          <div class="sec" style="margin:0"><span class="num">02</span></div>
          <h3 style="font:700 19px var(--serif);color:var(--t900)">Daftar Tamu &amp; Mitra Inbound</h3>
        </div>
        <span style="font-size:12.5px;color:var(--muted)"><?= count($daftarInboundTampil) ?> data ditampilkan</span>
      </div>
      <div class="twrap">
        <table class="ptbl">
          <thead>
            <tr>
              <th>Nama Tamu &amp; Paspor</th>
              <th>Institusi &amp; Asal Negara</th>
              <th>Agenda di PNJ</th>
              <th>Jadwal Kunjungan</th>
              <th>Status</th>
              <th style="text-align:right">Aksi</th>
            </tr>
          </thead>
          <tbody>
<<<<<<< Updated upstream
            <?php if (!empty($daftarInbound)): ?>
              <?php foreach ($daftarInbound as $row): ?>
                <tr>
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($row['full_name'] ?? $row['nama_lengkap'] ?? '-') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px">Paspor: <?= htmlspecialchars($row['no_paspor'] ?? '-') ?></small>
                  </td>
                  <td><?= htmlspecialchars(($row['home_institution'] ?? '-') . ' (' . ($row['country_origin'] ?? $row['negara_asal'] ?? '-') . ')') ?></td>
                  <td><b><?= htmlspecialchars($row['jenis_kegiatan'] ?? $row['nama_program'] ?? '-') ?></b></td>
                  <td><?= htmlspecialchars($row['tgl_kedatangan'] ?? '-') ?></td>
                  <td><span class="st g-proses"><?= htmlspecialchars($row['status_inbound'] ?? 'Baru Masuk') ?></span></td>
                  <td style="text-align:right">
                    <button type="button" onclick="openCheckModal('<?= htmlspecialchars($row['full_name'] ?? $row['nama_lengkap'] ?? '', ENT_QUOTES) ?>', 'Eksternal (Paspor: <?= htmlspecialchars($row['no_paspor'] ?? '', ENT_QUOTES) ?>)', 'Inbound', '<?= htmlspecialchars($row['jenis_kegiatan'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($row['country_origin'] ?? $row['negara_asal'] ?? '', ENT_QUOTES) ?>')" class="btn main" style="padding:6px 14px;font-size:11.5px">Periksa</button>
=======
            <?php if (!empty($daftarInboundTampil)): ?>
              <?php foreach ($daftarInboundTampil as $barisInbound):
                $statusTeks = trim((string)($barisInbound['status_inbound'] ?? ''));
                if ($statusTeks === '' || stripos($statusTeks, 'Menunggu Konfirmasi User') !== false) {
                    $statusTeks = 'Tahap 1 - Baru Masuk';
                }
                $kelasSt    = $kelasBadgeStatus($statusTeks);
              ?>
                <tr>
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($barisInbound['_nama'], ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px">
                      Paspor: <?= htmlspecialchars($barisInbound['_paspor'], ENT_QUOTES, 'UTF-8') ?>
                      <?php if (!empty($barisInbound['kode_pengajuan'])): ?>
                        &middot; <?= htmlspecialchars((string)$barisInbound['kode_pengajuan'], ENT_QUOTES, 'UTF-8') ?>
                      <?php endif; ?>
                    </small>
                  </td>
                  <td><?= htmlspecialchars($barisInbound['_institusi'] . ' (' . $barisInbound['_negara'] . ')', ENT_QUOTES, 'UTF-8') ?></td>
                  <td><b><?= htmlspecialchars($barisInbound['_agenda'], ENT_QUOTES, 'UTF-8') ?></b></td>
                  <td><?= htmlspecialchars($barisInbound['_jadwal'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><span class="st <?= $kelasSt ?>"><?= htmlspecialchars($statusTeks, ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td style="text-align:right">
                    <a href="preview-surat.php?type=inbound&amp;id=<?= (int)$barisInbound['id_inbound'] ?>" class="btn main" style="padding:6px 14px;font-size:11.5px">Periksa</a>
>>>>>>> Stashed changes
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" style="text-align:center;padding:34px 18px;color:var(--muted)">
                  Belum ada data pengajuan Inbound yang masuk di database.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php
include '../includes/admin-footer.php';
?>

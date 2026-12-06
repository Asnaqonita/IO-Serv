<?php
/**
 * ============================================================================
 * HALAMAN KELOLA PENGAJUAN OUTBOUND — ADMIN KUI (page-admin/outbound.php)
 * ============================================================================
 * Menampilkan daftar pengajuan Outbound riil dari database PostgreSQL.
 * Tombol "Periksa" pada kolom Aksi mengarahkan Admin ke halaman Split Preview
 * read-only (`page-admin/preview-surat.php?type=outbound&id=...`) untuk
 * memantau data formulir, pratinjau PDF, serta mengunduh PDF / Word (.docx).
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$daftarKonfigurasiTemplate = require __DIR__ . '/../config/docx-templates.php';
$daftarOutbound = [];
$pesanErrorDb   = null;

// PENJELASAN QUERY DATA RIIL OUTBOUND:
// Menggunakan LEFT JOIN ke tabel `mahasiswa` dan `users` (bukan INNER JOIN) supaya
// apabila ada data pengajuan yang NIM-nya belum cocok/diubah di tabel mahasiswa,
// baris pengajuannya tetap muncul di tabel admin (tidak hilang) dan dapat mengambil
// nama/prodi cadangan dari kolom JSONB `data_form`.
try {
    $stmtOutbound = $koneksiDatabase->query(
        "SELECT o.id_outbound,
                o.kode_pengajuan,
                o.nim,
                o.jenis_layanan,
                o.judul_surat,
                o.nama_program,
                o.negara_tujuan,
                o.universitas_tujuan,
                o.tgl_mulai,
                o.tgl_selesai,
                o.status_outbound,
                o.file_pdf,
                o.file_docx,
                o.tgl_pengajuan,
                o.data_form,
                m.nama_lengkap,
                m.jurusan,
                m.prodi,
                u.email AS user_email
         FROM outbound o
         LEFT JOIN mahasiswa m ON o.nim = m.nim
         LEFT JOIN users u ON m.id_user = u.id_user
         ORDER BY o.tgl_pengajuan DESC, o.id_outbound DESC"
    );
    $daftarOutbound = $stmtOutbound->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $kesalahanDb) {
    $pesanErrorDb = 'Gagal memuat data pengajuan Outbound dari database.';
}

$filterAktif = strtolower(trim((string)($_GET['filter'] ?? 'semua')));
$jumlahSemua = count($daftarOutbound);
$jumlahVisa  = 0;
$jumlahPaspor = 0;
$jumlahLain  = 0;

$daftarOutboundTampil = [];
foreach ($daftarOutbound as $baris) {
    $dataForm = [];
    if (!empty($baris['data_form'])) {
        $decoded = is_string($baris['data_form']) ? json_decode($baris['data_form'], true) : $baris['data_form'];
        if (is_array($decoded)) {
            $dataForm = $decoded;
        }
    }

    $kunciLayanan = (string)($baris['jenis_layanan'] ?? '');
    $labelLayanan = (string)($baris['judul_surat'] ?? '');
    if ($labelLayanan === '' && isset($daftarKonfigurasiTemplate[$kunciLayanan]['judul'])) {
        $labelLayanan = (string)$daftarKonfigurasiTemplate[$kunciLayanan]['judul'];
    }
    if ($labelLayanan === '') {
        $labelLayanan = $kunciLayanan !== '' ? $kunciLayanan : 'Pengajuan Outbound';
    }

    $teksKategori = strtolower($kunciLayanan . ' ' . $labelLayanan);
    if (strpos($teksKategori, 'visa') !== false) {
        $kategoriBaris = 'visa';
        $jumlahVisa++;
    } elseif (strpos($teksKategori, 'paspor') !== false || strpos($teksKategori, 'passport') !== false) {
        $kategoriBaris = 'paspor';
        $jumlahPaspor++;
    } else {
        $kategoriBaris = 'lainnya';
        $jumlahLain++;
    }

    $baris['_nama']      = trim((string)($baris['nama_lengkap'] ?? $dataForm['nama_lengkap'] ?? '-'));
    $baris['_nim']       = trim((string)($baris['nim'] ?? $dataForm['nim'] ?? '-'));
    $baris['_jurusan']   = trim((string)($baris['jurusan'] ?? $dataForm['jurusan'] ?? '-'));
    $baris['_prodi']     = trim((string)($baris['prodi'] ?? $dataForm['program_studi'] ?? $dataForm['prodi'] ?? '-'));
    $baris['_layanan']   = $labelLayanan;
    $baris['_negara']    = trim((string)($baris['negara_tujuan'] ?? $dataForm['negara_tujuan'] ?? '-'));
    $baris['_kategori']  = $kategoriBaris;

    if ($filterAktif === 'semua' || $filterAktif === $kategoriBaris) {
        $daftarOutboundTampil[] = $baris;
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
<section class="page active" id="tab-outbound">
  <div class="wrap">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>Outbound</b></div>
    <div class="fhead">
      <div>
        <h2 class="ftitle">Data<em>Outbound</em></h2>
        <p class="fsub">Daftar civitas PNJ yang mengajukan layanan Outbound beserta hasil dokumen PDF &amp; Word (.docx).</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="outbound.php?filter=semua" class="btn <?= $filterAktif === 'semua' ? 'main' : 'ghost' ?>" style="padding:8px 16px;font-size:11.5px">Semua (<?= $jumlahSemua ?>)</a>
        <a href="outbound.php?filter=visa" class="btn <?= $filterAktif === 'visa' ? 'main' : 'ghost' ?>" style="padding:8px 16px;font-size:11.5px">Visa (<?= $jumlahVisa ?>)</a>
        <a href="outbound.php?filter=paspor" class="btn <?= $filterAktif === 'paspor' ? 'main' : 'ghost' ?>" style="padding:8px 16px;font-size:11.5px">Paspor (<?= $jumlahPaspor ?>)</a>
        <a href="outbound.php?filter=lainnya" class="btn <?= $filterAktif === 'lainnya' ? 'main' : 'ghost' ?>" style="padding:8px 16px;font-size:11.5px">Lainnya (<?= $jumlahLain ?>)</a>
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
          <div class="sec" style="margin:0"><span class="num">01</span></div>
          <h3 style="font:700 19px var(--serif);color:var(--t900)">Daftar Pengajuan Outbound Masuk</h3>
        </div>
        <span style="font-size:12.5px;color:var(--muted)"><?= count($daftarOutboundTampil) ?> data ditampilkan</span>
      </div>
      <div class="twrap">
        <table class="ptbl">
          <thead>
            <tr>
              <th>Nama &amp; NIM</th>
              <th>Jurusan / Prodi</th>
              <th>Keperluan Dokumen</th>
              <th>Negara Tujuan</th>
              <th>Status</th>
              <th style="text-align:right">Aksi</th>
            </tr>
          </thead>
          <tbody>
<<<<<<< Updated upstream
            <?php if (!empty($daftarOutbound)): ?>
              <?php foreach ($daftarOutbound as $row): ?>
                <tr>
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($row['nama_lengkap'] ?? '-') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px"><?= htmlspecialchars($row['nim'] ?? '-') ?></small>
                  </td>
                  <td><?= htmlspecialchars(($row['jurusan'] ?? '-') . ' / ' . ($row['prodi'] ?? '-')) ?></td>
                  <td><b><?= htmlspecialchars($row['jenis_layanan'] ?? '-') ?></b></td>
                  <td><?= htmlspecialchars($row['negara_tujuan'] ?? '-') ?></td>
                  <td><span class="st g-proses"><?= htmlspecialchars($row['status_outbound'] ?? 'Sedang Dicek') ?></span></td>
                  <td style="text-align:right">
                    <button type="button" onclick="openCheckModal('<?= htmlspecialchars($row['nama_lengkap'] ?? '', ENT_QUOTES) ?>', 'Mahasiswa PNJ (NIM: <?= htmlspecialchars($row['nim'] ?? '', ENT_QUOTES) ?>)', 'Outbound', '<?= htmlspecialchars($row['jenis_layanan'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($row['negara_tujuan'] ?? '', ENT_QUOTES) ?>')" class="btn main" style="padding:6px 14px;font-size:11.5px">Periksa</button>
=======
            <?php if (!empty($daftarOutboundTampil)): ?>
              <?php foreach ($daftarOutboundTampil as $barisOutbound):
                $statusTeks = trim((string)($barisOutbound['status_outbound'] ?? ''));
                if ($statusTeks === '' || stripos($statusTeks, 'Menunggu Konfirmasi User') !== false) {
                    $statusTeks = 'Tahap 1 - Baru Masuk';
                }
                $kelasSt    = $kelasBadgeStatus($statusTeks);
                $tglAjuan   = !empty($barisOutbound['tgl_pengajuan']) ? date('d M Y, H:i', strtotime((string)$barisOutbound['tgl_pengajuan'])) : '-';
              ?>
                <tr>
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($barisOutbound['_nama'], ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px">
                      <?= htmlspecialchars($barisOutbound['_nim'], ENT_QUOTES, 'UTF-8') ?>
                      <?php if (!empty($barisOutbound['kode_pengajuan'])): ?>
                        &middot; <?= htmlspecialchars((string)$barisOutbound['kode_pengajuan'], ENT_QUOTES, 'UTF-8') ?>
                      <?php endif; ?>
                    </small>
                  </td>
                  <td><?= htmlspecialchars($barisOutbound['_jurusan'] . ' / ' . $barisOutbound['_prodi'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <b><?= htmlspecialchars($barisOutbound['_layanan'], ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12px"><?= htmlspecialchars($tglAjuan, ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td><?= htmlspecialchars($barisOutbound['_negara'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><span class="st <?= $kelasSt ?>"><?= htmlspecialchars($statusTeks, ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td style="text-align:right">
                    <a href="preview-surat.php?type=outbound&amp;id=<?= (int)$barisOutbound['id_outbound'] ?>" class="btn main" style="padding:6px 14px;font-size:11.5px">Periksa</a>
>>>>>>> Stashed changes
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" style="text-align:center;padding:34px 18px;color:var(--muted)">
                  Belum ada data pengajuan Outbound yang masuk di database.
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

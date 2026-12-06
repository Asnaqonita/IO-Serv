<?php
/**
 * ============================================================================
 * HALAMAN DETAIL & VERIFIKASI PENGAJUAN PDLN — ADMIN KUI
 * (page-admin/pdln-detail.php)
 * ============================================================================
 * Menampilkan seluruh rincian 1 pengajuan PDLN dari PostgreSQL:
 * - Identitas pemohon & detail kegiatan luar negeri (read-only)
 * - Daftar peserta kegiatan (JSONB `data_peserta`) beserta berkas KTP/Paspor
 * - 12 dokumen persyaratan PDLN yang diunggah pemohon
 * - Data Paspor Dinas / Exit Permit (`paspor_exit_permit`) dan Laporan
 *   Kegiatan (`laporan_pdln`) apabila pemohon sudah mengirimkannya
 * - Panel Verifikasi & Unggah SP Setneg Final (PDF) di bagian bawah untuk
 *   memperbarui tahap progres (0%-100%), wajib paspor, catatan, dan status paspor.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../process/pdln-statistik.php';

// ============================================================================
// BAGIAN 1: VALIDASI PARAMETER ID & PENGAMBILAN DATA DARI 4 TABEL POSTGRESQL
// ============================================================================
// Mengambil data utama PDLN + biodata pemohon (pdln, users, mahasiswa, civitas),
// serta data pendukung dari tabel sp_setneg, paspor_exit_permit, dan laporan_pdln.
$idPdln = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($idPdln <= 0) {
    header('Location: pdln.php');
    exit;
}

$barisPdln = null;
$dataLaporan = null;
$dataPaspor  = null;
$dataSp      = null;

try {
    $stmt = $koneksiDatabase->prepare(
        "SELECT p.*,
                u.username, u.email AS user_email,
                m.nim AS mhs_nim, m.nama_lengkap AS mhs_nama, m.jurusan AS mhs_jurusan, m.prodi AS mhs_prodi, m.no_hp AS mhs_hp,
                c.nip AS civ_nip, c.nama_lengkap AS civ_nama, c.gelar_depan, c.gelar_belakang,
                c.jabatan AS civ_jabatan, c.unit_kerja AS civ_unit_kerja, c.no_hp AS civ_hp, c.email_pnj
         FROM pdln p
         LEFT JOIN users u ON p.id_user = u.id_user
         LEFT JOIN mahasiswa m ON p.nim = m.nim OR (p.nim IS NULL AND p.id_user = m.id_user)
         LEFT JOIN civitas c ON p.nip = c.nip OR (p.nip IS NULL AND p.id_user = c.id_user)
         WHERE p.id_pdln = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => $idPdln]);
    $barisPdln = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($barisPdln) {
        $stmtSp = $koneksiDatabase->prepare("SELECT * FROM sp_setneg WHERE id_pdln = :id ORDER BY id_sp_setneg DESC LIMIT 1");
        $stmtSp->execute([':id' => $idPdln]);
        $dataSp = $stmtSp->fetch(PDO::FETCH_ASSOC) ?: null;

        $stmtPx = $koneksiDatabase->prepare("SELECT * FROM paspor_exit_permit WHERE id_pdln = :id ORDER BY id_proses_paspor DESC LIMIT 1");
        $stmtPx->execute([':id' => $idPdln]);
        $dataPaspor = $stmtPx->fetch(PDO::FETCH_ASSOC) ?: null;

        $stmtLap = $koneksiDatabase->prepare("SELECT * FROM laporan_pdln WHERE id_pdln = :id ORDER BY id_laporan DESC LIMIT 1");
        $stmtLap->execute([':id' => $idPdln]);
        $dataLaporan = $stmtLap->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Throwable $kesalahanDb) {
    $barisPdln = null;
}

if (!$barisPdln) {
    header('Location: pdln.php');
    exit;
}

// ============================================================================
// BAGIAN 2: DEKODE JSONB (data_form & data_peserta) & PENYUSUNAN IDENTITAS
// ============================================================================
// Mengubah kolom JSONB menjadi array PHP dan memisahkan tampilan identitas
// untuk Mahasiswa (NIM/Jurusan) vs Sivitas Dosen/Tendik (Gelar/NIP/Unit Kerja).
$dataForm = [];
if (!empty($barisPdln['data_form'])) {
    $dec = is_string($barisPdln['data_form']) ? json_decode($barisPdln['data_form'], true) : $barisPdln['data_form'];
    if (is_array($dec)) {
        $dataForm = $dec;
    }
}

$daftarPeserta = [];
if (!empty($barisPdln['data_peserta'])) {
    $decP = is_string($barisPdln['data_peserta']) ? json_decode($barisPdln['data_peserta'], true) : $barisPdln['data_peserta'];
    if (is_array($decP)) {
        $daftarPeserta = $decP;
    }
}

// Susun identitas pemohon
$kategoriAsli = strtolower(trim((string)($barisPdln['kategori_pemohon'] ?? 'sivitas')));
$adalahMhs    = ($kategoriAsli === 'mahasiswa');
if ($adalahMhs) {
    $namaPemohon = trim((string)($barisPdln['mhs_nama'] ?? $dataForm['nama_lengkap'] ?? '-'));
    $noIdentitas = trim((string)($barisPdln['nim'] ?? $barisPdln['mhs_nim'] ?? $dataForm['nim'] ?? '-'));
    $unitKerja   = trim((string)($barisPdln['mhs_jurusan'] ?? $dataForm['jurusan'] ?? '-'));
    $emailPemohon = trim((string)($barisPdln['user_email'] ?? $dataForm['email_pemohon'] ?? '-'));
    $hpPemohon   = trim((string)($barisPdln['mhs_hp'] ?? $dataForm['no_hp'] ?? '-'));
} else {
    $gd = trim((string)($barisPdln['gelar_depan'] ?? ''));
    $gb = trim((string)($barisPdln['gelar_belakang'] ?? ''));
    $nm = trim((string)($barisPdln['civ_nama'] ?? ''));
    $namaPemohon = trim(($gd !== '' ? $gd . ' ' : '') . $nm) . ($gb !== '' ? ', ' . $gb : '');
    if ($namaPemohon === '') {
        $namaPemohon = trim((string)($dataForm['nama_lengkap'] ?? '-'));
    }
    $noIdentitas  = trim((string)($barisPdln['nip'] ?? $barisPdln['civ_nip'] ?? $dataForm['nip_pemohon'] ?? '-'));
    $unitKerja    = trim((string)($barisPdln['civ_unit_kerja'] ?? $dataForm['unit_kerja'] ?? '-'));
    $emailPemohon = trim((string)($barisPdln['email_pnj'] ?? $barisPdln['user_email'] ?? $dataForm['email_pnj'] ?? '-'));
    $hpPemohon    = trim((string)($barisPdln['civ_hp'] ?? $dataForm['no_hp'] ?? '-'));
}

// ============================================================================
// BAGIAN 3: PEMETAAN STATUS, CEK FILE SP SETNEG, & DAFTAR 12 DOKUMEN SYARAT
// ============================================================================
// Mengubah status mentah menjadi kode tahap + persentase progres, mengecek
// apakah file PDF SP Setneg sudah ada secara fisik, dan menyiapkan label 12 syarat.
$infoStatus    = mapPdlnStatusAndProgress($barisPdln['status_pdln'] ?? 'baru', $barisPdln['progres_persen'] ?? 0);
$kodeTahapAktif = $infoStatus['st'];
$labelStatus    = $infoStatus['label'];
$angkaProgres   = (int)$infoStatus['prog'];
$kelasStatus    = 'g-' . ($infoStatus['group'] ?? 'proses');

$wajibPasporSaatIni = (strcasecmp(trim((string)($barisPdln['wajib_paspor'] ?? 'Tidak')), 'Ya') === 0) ? 'Ya' : 'Tidak';
$catatanAdminSaatIni = trim((string)($barisPdln['catatan_admin'] ?? ''));
$nomorSpSaatIni      = trim((string)($dataSp['nomor_sp_setneg'] ?? ''));
$lokasiSpFinal       = ltrim(trim((string)($dataSp['file_sp_final'] ?? '')), '/');
$tersediaSpFinal     = $lokasiSpFinal !== '' && file_exists(__DIR__ . '/../' . $lokasiSpFinal);

// Daftar 12 berkas syarat PDLN
$daftarDokumenSyarat = [
    'file_tor'         => '01. TOR Kegiatan',
    'file_memo'        => '02. Memo Persetujuan',
    'file_surat_tugas' => '03. Surat Tugas',
    'file_undangan'    => '04. Surat Undangan',
    'file_jadwal'      => '05. Jadwal Kegiatan',
    'file_setneg'      => '06. Dokumen Pengantar Setneg',
    'file_relevansi'   => '07. Surat Keterangan Relevansi',
    'file_pembiayaan'  => '08. Surat Pernyataan Pembiayaan',
    'file_mou'         => '09. Draft MoU / MoA (Opsional)',
    'file_brosur'      => '10. Brosur Kegiatan (Opsional)',
    'file_bukti_reg'   => '11. Bukti Registrasi (Opsional)',
    'file_clearance'   => '12. Clearance Letter (Jika Ada)',
];

$pesanSuksesAdmin = $_SESSION['success'] ?? null;
$pesanErrorAdmin  = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>

<section class="page active" id="page-admin-pdln-detail">
  <div class="wrap admin-preview-wrap">

    <div class="crumb">
      <a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> /
      <a href="pdln.php">PDLN</a> /
      <b>Detail Verifikasi PDLN</b>
    </div>

    <div class="fhead">
      <div>
        <h2 class="ftitle">Verifikasi<em>PDLN</em></h2>
        <p class="fsub">
          <b><?= $h($barisPdln['nama_kegiatan'] ?? '-') ?></b>
          &middot; Kode: <b><?= $h($barisPdln['kode_pdln'] ?? ('PDLN-' . $idPdln)) ?></b>
          &middot; Masuk: <?= $h(!empty($barisPdln['tgl_pengajuan']) ? date('d M Y, H:i', strtotime((string)$barisPdln['tgl_pengajuan'])) : '-') ?>
        </p>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <span class="st <?= $h($kelasStatus) ?>"><?= $h($labelStatus . ' (' . $angkaProgres . '%)') ?></span>
        <a href="pdln.php" class="btn ghost" style="padding:8px 16px;font-size:11.5px">&larr; Kembali ke Daftar PDLN</a>
      </div>
    </div>

    <?php if (!empty($pesanSuksesAdmin)): ?>
      <div class="alert-box alert-success" style="margin-bottom:18px">
        <span><?= $h($pesanSuksesAdmin) ?></span>
      </div>
    <?php endif; ?>
    <?php if (!empty($pesanErrorAdmin)): ?>
      <div class="alert-box alert-error" style="margin-bottom:18px">
        <span><?= $h($pesanErrorAdmin) ?></span>
      </div>
    <?php endif; ?>

    <!-- AREA 2 KOLOM: KIRI DATA PEMOHON & PESERTA | KANAN 12 DOKUMEN, PASPOR & LAPORAN -->
    <div class="doc-split-grid">

      <!-- ================= KOLOM KIRI ================= -->
      <div class="shell doc-readonly-pane">
        <div class="sec" style="margin-top:0">
          <span class="num">01</span>
          <h3>Identitas Pemohon &amp; Kegiatan PDLN</h3>
          <span class="dash"></span>
        </div>

        <div class="grid">
          <div class="f full">
            <label>Nama Pemohon</label>
            <input type="text" value="<?= $h($namaPemohon) ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f">
            <label><?= $adalahMhs ? 'NIM' : 'NIP' ?></label>
            <input type="text" value="<?= $h($noIdentitas) ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f">
            <label>Kategori Pemohon</label>
            <input type="text" value="<?= $adalahMhs ? 'Mahasiswa PNJ' : 'Sivitas PNJ (Dosen/Tendik)' ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f full">
            <label>Unit Kerja / Jurusan</label>
            <input type="text" value="<?= $h($unitKerja) ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f">
            <label>Email</label>
            <input type="text" value="<?= $h($emailPemohon) ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f">
            <label>No. HP</label>
            <input type="text" value="<?= $h($hpPemohon) ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f full">
            <label>Nama Kegiatan</label>
            <input type="text" value="<?= $h($barisPdln['nama_kegiatan'] ?? '-') ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f">
            <label>Jenis Kegiatan</label>
            <input type="text" value="<?= $h($barisPdln['jenis_kegiatan'] ?? '-') ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f">
            <label>Negara Tujuan</label>
            <input type="text" value="<?= $h(normalizeNegaraTujuan((string)($barisPdln['negara_tujuan'] ?? '-'))) ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f full">
            <label>Institusi Tujuan</label>
            <input type="text" value="<?= $h($barisPdln['institusi_tujuan'] ?? '-') ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f">
            <label>Tanggal Berangkat</label>
            <input type="text" value="<?= $h(!empty($barisPdln['tgl_berangkat']) ? date('d M Y', strtotime((string)$barisPdln['tgl_berangkat'])) : '-') ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f">
            <label>Tanggal Pulang</label>
            <input type="text" value="<?= $h(!empty($barisPdln['tgl_pulang']) ? date('d M Y', strtotime((string)$barisPdln['tgl_pulang'])) : '-') ?>" readonly disabled class="readonly-field">
          </div>
          <div class="f full">
            <label>Sumber Dana / Pembiayaan</label>
            <input type="text" value="<?= $h($barisPdln['sumber_dana'] ?? '-') ?>" readonly disabled class="readonly-field">
          </div>
        </div>

        <!-- DAFTAR PESERTA KEGIATAN -->
        <div class="sec">
          <span class="num">02</span>
          <h3>Daftar Peserta Kegiatan (<?= count($daftarPeserta) ?>)</h3>
          <span class="dash"></span>
        </div>

        <?php if (!empty($daftarPeserta)): ?>
          <div class="doc-attachments-list">
            <?php foreach ($daftarPeserta as $idxP => $ps):
              $fileKtpP    = ltrim(trim((string)($ps['file_ktp'] ?? '')), '/');
              $filePasporP = ltrim(trim((string)($ps['file_paspor'] ?? '')), '/');
            ?>
              <div class="doc-attachment-item" style="align-items:flex-start;flex-direction:column;gap:6px">
                <div>
                  <b><?= ($idxP + 1) . '. ' . $h($ps['nama_peserta'] ?? '-') ?></b>
                  <small>
                    <?= $h($ps['nama_jabatan'] ?? $ps['kategori_jabatan'] ?? '-') ?>
                    <?php if (!empty($ps['nip'])): ?> &middot; NIP/NIM: <?= $h($ps['nip']) ?><?php endif; ?>
                    <?php if (!empty($ps['no_paspor'])): ?> &middot; Paspor: <?= $h($ps['no_paspor']) ?><?php endif; ?>
                  </small>
                </div>
                <?php if ($fileKtpP !== '' || $filePasporP !== ''): ?>
                  <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <?php if ($fileKtpP !== '' && file_exists(__DIR__ . '/../' . $fileKtpP)): ?>
                      <a href="../<?= $h($fileKtpP) ?>" target="_blank" rel="noopener" class="btn ghost" style="padding:5px 10px;font-size:11px">KTP &#8599;</a>
                    <?php endif; ?>
                    <?php if ($filePasporP !== '' && file_exists(__DIR__ . '/../' . $filePasporP)): ?>
                      <a href="../<?= $h($filePasporP) ?>" target="_blank" rel="noopener" class="btn ghost" style="padding:5px 10px;font-size:11px">Paspor &#8599;</a>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p style="font-size:13.5px;color:var(--muted)">Peserta kegiatan adalah pemohon utama.</p>
        <?php endif; ?>
      </div>

      <!-- ================= KOLOM KANAN: 12 DOKUMEN SYARAT, PASPOR & LAPORAN ================= -->
      <div class="shell doc-readonly-pane">
        <div class="sec" style="margin-top:0">
          <span class="num">03</span>
          <h3>12 Dokumen Persyaratan PDLN</h3>
          <span class="dash"></span>
        </div>

        <div class="doc-attachments-list">
          <?php foreach ($daftarDokumenSyarat as $kolDok => $labelDok):
            $pathDok = ltrim(trim((string)($barisPdln[$kolDok] ?? '')), '/');
            $adaFile = $pathDok !== '' && file_exists(__DIR__ . '/../' . $pathDok);
          ?>
            <div class="doc-attachment-item">
              <div>
                <b><?= $h($labelDok) ?></b>
                <small><?= $pathDok !== '' ? $h(basename($pathDok)) : 'Belum / tidak diunggah' ?></small>
              </div>
              <?php if ($adaFile): ?>
                <a href="../<?= $h($pathDok) ?>" target="_blank" rel="noopener" class="btn main" style="padding:6px 12px;font-size:11px">Lihat &#8599;</a>
              <?php else: ?>
                <span style="font-size:11.5px;color:var(--muted)">-</span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- BERKAS PASPOR DINAS / EXIT PERMIT -->
        <div class="sec">
          <span class="num">04</span>
          <h3>Pengajuan Paspor Dinas / Exit Permit</h3>
          <span class="dash"></span>
        </div>

        <?php if (!empty($dataPaspor)):
          $fileSyaratPx = trim((string)($dataPaspor['file_syarat_paspor'] ?? ''));
          $berkasPxDec  = json_decode($fileSyaratPx, true);
        ?>
          <div class="doc-attachment-item" style="flex-direction:column;align-items:flex-start;gap:8px">
            <div>
              <b><?= $h($dataPaspor['jenis_proses'] ?? 'Exit Permit') ?></b>
              <small>Status saat ini: <b><?= $h($dataPaspor['status_saat_ini'] ?? 'Menunggu Fisik di KUI') ?></b></small>
            </div>
            <?php if (is_array($berkasPxDec) && !empty($berkasPxDec)): ?>
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                <?php foreach ($berkasPxDec as $kPx => $pPx):
                  $pPxClean = is_string($pPx) ? ltrim(trim($pPx), '/') : '';
                  if ($pPxClean !== '' && file_exists(__DIR__ . '/../' . $pPxClean)):
                ?>
                  <a href="../<?= $h($pPxClean) ?>" target="_blank" rel="noopener" class="btn ghost" style="padding:6px 12px;font-size:11px"><?= $h(ucwords(str_replace('_', ' ', (string)$kPx))) ?> &#8599;</a>
                <?php endif; endforeach; ?>
              </div>
            <?php elseif ($fileSyaratPx !== ''): ?>
              <a href="../<?= $h(ltrim($fileSyaratPx, '/')) ?>" target="_blank" rel="noopener" class="btn ghost" style="padding:6px 12px;font-size:11px">Lihat Berkas Paspor &#8599;</a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <p style="font-size:13.5px;color:var(--muted)">Pemohon belum mengajukan berkas Paspor Dinas / Exit Permit (Wajib Paspor: <b><?= $h($wajibPasporSaatIni) ?></b>).</p>
        <?php endif; ?>

        <!-- LAPORAN KEGIATAN PDLN -->
        <div class="sec">
          <span class="num">05</span>
          <h3>Laporan Kegiatan PDLN</h3>
          <span class="dash"></span>
        </div>

        <?php if (!empty($dataLaporan)):
          $fileLapAkhir = ltrim(trim((string)($dataLaporan['file_laporan_akhir'] ?? '')), '/');
          $fileDokKeg   = ltrim(trim((string)($dataLaporan['dokumentasi_kegiatan'] ?? '')), '/');
        ?>
          <div class="doc-attachment-item" style="flex-direction:column;align-items:flex-start;gap:8px">
            <div>
              <b>Status Laporan: <?= $h($dataLaporan['status_laporan'] ?? 'Sudah Dikirim') ?></b>
              <small>Realisasi Biaya: Rp <?= number_format((float)($dataLaporan['total_realisasi_biaya'] ?? 0), 0, ',', '.') ?></small>
              <?php if (!empty($dataLaporan['ringkasan_hasil'])): ?>
                <small style="margin-top:4px;color:var(--ink)"><?= $h($dataLaporan['ringkasan_hasil']) ?></small>
              <?php endif; ?>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
              <?php if ($fileLapAkhir !== '' && file_exists(__DIR__ . '/../' . $fileLapAkhir)): ?>
                <a href="../<?= $h($fileLapAkhir) ?>" target="_blank" rel="noopener" class="btn main" style="padding:6px 12px;font-size:11px">Laporan Akhir &#8599;</a>
              <?php endif; ?>
              <?php if ($fileDokKeg !== '' && file_exists(__DIR__ . '/../' . $fileDokKeg)): ?>
                <a href="../<?= $h($fileDokKeg) ?>" target="_blank" rel="noopener" class="btn ghost" style="padding:6px 12px;font-size:11px">Dokumentasi &#8599;</a>
              <?php endif; ?>
            </div>
          </div>
        <?php else: ?>
          <p style="font-size:13.5px;color:var(--muted)">Belum ada laporan kegiatan yang diunggah oleh pemohon.</p>
        <?php endif; ?>
      </div>

    </div>

    <!-- PANEL BAWAH: VERIFIKASI STATUS & UNGGAH SP SETNEG FINAL (MENGALIR KE BAWAH) -->
    <div class="shell admin-sign-panel">
      <div class="admin-sign-head">
        <div>
          <h3>Verifikasi Tahap PDLN &amp; Unggah SP Setneg Final</h3>
          <p>Perbarui tahapan progres pengajuan, tentukan kewajiban paspor dinas, atau unggah PDF SP Setneg Final agar langsung tersedia di akun pemohon.</p>
        </div>
        <?php if ($tersediaSpFinal): ?>
          <div class="admin-sign-status-act">
            <span class="st g-disetujui">SP Setneg Terbit &#10003;</span>
            <a href="../<?= $h($lokasiSpFinal) ?>" download="<?= $h(basename($lokasiSpFinal)) ?>" class="btn main" style="padding:8px 16px;font-size:11.5px">Unduh SP Setneg</a>
            <a href="../<?= $h($lokasiSpFinal) ?>" target="_blank" rel="noopener" class="btn ghost" style="padding:8px 16px;font-size:11.5px">Lihat &#8599;</a>
          </div>
        <?php else: ?>
          <span class="st g-proses">SP Setneg Belum Diunggah</span>
        <?php endif; ?>
      </div>

      <form action="../process/admin-pdln-update.php" method="POST" enctype="multipart/form-data" class="admin-sign-form">
        <input type="hidden" name="id_pdln" value="<?= (int)$idPdln ?>">

        <label for="fileSpFinal" class="admin-upload-dropzone" id="adminSpZone">
          <span class="admin-upload-icon">&#128196;</span>
          <b class="admin-upload-title">Klik untuk Memilih File SP Setneg Final (PDF) — Opsional</b>
          <span class="admin-upload-sub" id="adminSpFileName">Format PDF (.pdf) &middot; Ukuran maksimal 10 MB &middot; Otomatis set Disetujui (100%)</span>
          <input type="file" name="file_sp_final" id="fileSpFinal" accept="application/pdf,.pdf" class="admin-upload-input" onchange="updateSpUploadLabel(this)">
        </label>

        <div class="admin-sign-stack">
          <div class="f">
            <label for="statusPdln">Tahap Status &amp; Progress PDLN</label>
            <select name="status_pdln" id="statusPdln">
              <?php
              $opsiTahapPdln = [
                  'baru'          => 'Tahap Awal — Baru Diajukan (0%)',
                  'verifikasi'    => 'Tahap 1 — Verifikasi Dokumen KUI (20%)',
                  'proses_kampus' => 'Tahap 2 — Proses Pimpinan PNJ (40%)',
                  'setneg'        => 'Tahap 3 — Menunggu Setneg (60%)',
                  'proses_akhir'  => 'Tahap 4 — Penerbitan Izin (80%)',
                  'disetujui'     => 'Selesai — SP Setneg Terbit / Disetujui (100%)',
                  'ditolak'       => 'Dikembalikan — Perlu Revisi / Ditolak',
              ];
              foreach ($opsiTahapPdln as $kSt => $lblSt):
              ?>
                <option value="<?= $h($kSt) ?>" <?= $kodeTahapAktif === $kSt ? 'selected' : '' ?>><?= $h($lblSt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="f">
            <label for="wajibPaspor">Wajib Pengurusan Paspor Dinas / Exit Permit?</label>
            <select name="wajib_paspor" id="wajibPaspor">
              <option value="Tidak" <?= $wajibPasporSaatIni === 'Tidak' ? 'selected' : '' ?>>Tidak</option>
              <option value="Ya" <?= $wajibPasporSaatIni === 'Ya' ? 'selected' : '' ?>>Ya (Aktifkan Menu Paspor Dinas untuk Pemohon)</option>
            </select>
          </div>

          <div class="f">
            <label for="nomorSpSetneg">Nomor SP Setneg (Opsional)</label>
            <input type="text" name="nomor_sp_setneg" id="nomorSpSetneg" value="<?= $h($nomorSpSaatIni) ?>" placeholder="Contoh: B-123/Setneg/2026">
          </div>

          <?php if (!empty($dataPaspor)):
            $stPxAktif = (string)($dataPaspor['status_saat_ini'] ?? 'Menunggu Fisik di KUI');
            $opsiStPx = [
                'Menunggu Fisik di KUI',
                'Sedang Diproses Kemenlu',
                'Selesai - Siap Diambil',
                'Perlu Perbaikan Berkas',
            ];
          ?>
            <div class="f">
              <label for="pasporStatus">Status Pengurusan Paspor Dinas / Exit Permit</label>
              <select name="paspor_status" id="pasporStatus">
                <?php foreach ($opsiStPx as $optPx): ?>
                  <option value="<?= $h($optPx) ?>" <?= strcasecmp($stPxAktif, $optPx) === 0 ? 'selected' : '' ?>><?= $h($optPx) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="f">
            <label for="catatanAdminPdln">Catatan Admin KUI (Opsional)</label>
            <textarea name="catatan_admin" id="catatanAdminPdln" rows="3" placeholder="Tuliskan catatan perkembangan atau alasan revisi untuk pemohon..."><?= $h($catatanAdminSaatIni) ?></textarea>
          </div>

          <div class="admin-sign-submit-wrap">
            <button type="submit" class="btn main admin-sign-submit-btn">Simpan Perubahan PDLN</button>
          </div>
        </div>
      </form>
    </div>

  </div>
</section>

<script>
function updateSpUploadLabel(input) {
  const lbl = document.getElementById('adminSpFileName');
  const zone = document.getElementById('adminSpZone');
  if (!lbl || !input) return;
  if (input.files && input.files.length > 0) {
    const file = input.files[0];
    const mb = (file.size / (1024 * 1024)).toFixed(2);
    lbl.textContent = 'File dipilih: ' + file.name + ' (' + mb + ' MB)';
    if (zone) zone.classList.add('has-file');
  } else {
    lbl.textContent = 'Format PDF (.pdf) · Ukuran maksimal 10 MB · Otomatis set Disetujui (100%)';
    if (zone) zone.classList.remove('has-file');
  }
}
</script>

<?php include '../includes/admin-footer.php'; ?>

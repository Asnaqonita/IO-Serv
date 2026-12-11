<?php
/**
 * ============================================================================
 * HALAMAN SPLIT-SCREEN PRATINJAU SURAT (READ-ONLY) — ADMIN KUI
 * (page-admin/preview-surat.php)
 * ============================================================================
 * Menampilkan antarmuka 2 kolom berdampingan (Split-Screen) khusus Admin KUI
 * untuk memantau data pengajuan Outbound / Inbound secara read-only:
 * - KOLOM KIRI  : Rincian data pengajuan dari database (`data_form` JSONB +
 *                 biodata pemohon) dan daftar berkas lampiran. Tidak ada tombol
 *                 edit atau submit.
 * - KOLOM KANAN : Pratinjau PDF hasil konversi di <iframe>, dilengkapi tombol
 *                 Download PDF, Download Word (.docx), dan Preview PDF Penuh.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../process/get-profil.php';

// 1. Validasi Parameter URL (?type=outbound|inbound&id=...)
// ctype_digit() memastikan parameter id murni berupa angka bulat positif agar aman
// sebelum dipakai dalam query database. Jika URL dimanipulasi, kembalikan ke daftar.
$jenisDokumen  = strtolower(trim((string)($_GET['type'] ?? 'outbound')));
$idPengajuan   = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$apakahInbound = ($jenisDokumen === 'inbound');
// Variabel $tipePratinjauAdmin dibaca oleh includes/admin-header.php agar menu
// "Outbound" atau "Inbound" di navbar admin tetap tersorot aktif.
$tipePratinjauAdmin = $apakahInbound ? 'inbound' : 'outbound';
$tautanKembali = $apakahInbound ? 'inbound.php' : 'outbound.php';

if (!in_array($jenisDokumen, ['outbound', 'inbound'], true) || $idPengajuan <= 0) {
    header('Location: ' . $tautanKembali);
    exit;
}
if ($apakahInbound) {
    ensureInboundOwnershipSchema($koneksiDatabase);
}

// 2. Tarik Data Riil Pengajuan + Biodata Pemohon + Berkas Lampiran
$barisDokumen = null;
$berkasLampiran = [];

try {
    if ($apakahInbound) {
        $stmtDok = $koneksiDatabase->prepare(
            "SELECT i.*,
                    ml.full_name AS ext_nama,
                    COALESCE(ml.no_paspor, i.no_paspor) AS ext_paspor,
                    ml.nationality AS ext_nationality,
                    ml.country_origin AS ext_country_origin,
                    ml.home_institution AS ext_home_institution,
                    ml.phone_number AS ext_phone,
                    u.email AS user_email
             FROM inbound i
             LEFT JOIN mahasiswa_luar ml ON i.id_user = ml.id_user
             LEFT JOIN users u ON ml.id_user = u.id_user
             WHERE i.id_inbound = :id_dok
             LIMIT 1"
        );
        $stmtDok->execute([':id_dok' => $idPengajuan]);
        $barisDokumen = $stmtDok->fetch(PDO::FETCH_ASSOC);

        if ($barisDokumen) {
            $stmtLamp = $koneksiDatabase->prepare(
                "SELECT file_scan_paspor, file_proposal_tor, file_surat_instansi, file_cv
                 FROM dokumen_inbound
                 WHERE id_inbound = :id_dok
                 ORDER BY id_dok_inbound DESC
                 LIMIT 1"
            );
            $stmtLamp->execute([':id_dok' => $idPengajuan]);
            $rowLamp = $stmtLamp->fetch(PDO::FETCH_ASSOC) ?: [];
            $petaLabelLampiran = [
                'file_scan_paspor'    => 'Scan Paspor',
                'file_proposal_tor'   => 'Proposal / ToR',
                'file_surat_instansi' => 'Surat Pengantar Instansi',
                'file_cv'             => 'Curriculum Vitae (CV)',
            ];
            foreach ($petaLabelLampiran as $kol => $label) {
                $pathRel = ltrim(trim((string)($rowLamp[$kol] ?? '')), '/');
                if ($pathRel !== '') {
                    $berkasLampiran[] = [
                        'label'  => $label,
                        'path'   => $pathRel,
                        'exists' => file_exists(__DIR__ . '/../' . $pathRel),
                    ];
                }
            }
        }
    } else {
        $stmtDok = $koneksiDatabase->prepare(
            "SELECT o.*,
                    m.nama_lengkap AS mhs_nama,
                    m.nim AS mhs_nim,
                    m.tempat_lahir AS mhs_tempat_lahir,
                    m.tanggal_lahir AS mhs_tanggal_lahir,
                    m.jurusan AS mhs_jurusan,
                    m.prodi AS mhs_prodi,
                    m.tahun_akademik AS mhs_tahun_akademik,
                    m.no_hp AS mhs_no_hp,
                    m.no_paspor AS mhs_no_paspor,
                    u.email AS user_email
             FROM outbound o
             LEFT JOIN mahasiswa m ON o.nim = m.nim
             LEFT JOIN users u ON m.id_user = u.id_user
             WHERE o.id_outbound = :id_dok
             LIMIT 1"
        );
        $stmtDok->execute([':id_dok' => $idPengajuan]);
        $barisDokumen = $stmtDok->fetch(PDO::FETCH_ASSOC);

        if ($barisDokumen) {
            $stmtLamp = $koneksiDatabase->prepare(
                "SELECT file_ktm_ktp, file_pengantar_jurusan, file_loa_undangan, file_transkrip
                 FROM dokumen_outbound
                 WHERE id_outbound = :id_dok
                 ORDER BY id_dok_outbound DESC
                 LIMIT 1"
            );
            $stmtLamp->execute([':id_dok' => $idPengajuan]);
            $rowLamp = $stmtLamp->fetch(PDO::FETCH_ASSOC) ?: [];
            $petaLabelLampiran = [
                'file_ktm_ktp'           => 'Scan KTM / KTP',
                'file_pengantar_jurusan' => 'Surat Pengantar Jurusan',
                'file_loa_undangan'      => 'LoA / Surat Undangan',
                'file_transkrip'         => 'Transkrip Nilai',
            ];
            foreach ($petaLabelLampiran as $kol => $label) {
                $pathRel = ltrim(trim((string)($rowLamp[$kol] ?? '')), '/');
                if ($pathRel !== '') {
                    $berkasLampiran[] = [
                        'label'  => $label,
                        'path'   => $pathRel,
                        'exists' => file_exists(__DIR__ . '/../' . $pathRel),
                    ];
                }
            }
        }
    }
} catch (Throwable $kesalahanDb) {
    $barisDokumen = null;
}

if (!$barisDokumen) {
    header('Location: ' . $tautanKembali);
    exit;
}

// 3. Muat Konfigurasi Template & Dekode data_form JSONB
// File config/docx-templates.php berisi peta seluruh field surat (label, bagian 01/02/03,
// alias nama kolom, dan opsi dropdown). Dengan membaca peta ini, kolom kiri otomatis
// menampilkan semua isian pemohon secara dinamis sesuai jenis layanannya.
$daftarKonfigurasiTemplate = require __DIR__ . '/../config/docx-templates.php';
$kunciDefaultLayanan = $apakahInbound ? 'surat_izin_belajar' : 'rekomendasi_visa';
$kunciJenisLayanan   = (string)($barisDokumen['jenis_layanan'] ?? $kunciDefaultLayanan);
if (!isset($daftarKonfigurasiTemplate[$kunciJenisLayanan])) {
    $kunciJenisLayanan = $kunciDefaultLayanan;
}
$konfigurasiTemplate = $daftarKonfigurasiTemplate[$kunciJenisLayanan];

// Kolom data_form di PostgreSQL bertipe JSONB (menyimpan semua isian form saat user submit).
// json_decode(..., true) mengubah teks JSON tersebut menjadi array asosiatif PHP.
$dataFormulir = [];
if (!empty($barisDokumen['data_form'])) {
    $hasilDekode = is_string($barisDokumen['data_form'])
        ? json_decode($barisDokumen['data_form'], true)
        : (is_array($barisDokumen['data_form']) ? $barisDokumen['data_form'] : []);
    if (is_array($hasilDekode)) {
        $dataFormulir = $hasilDekode;
    }
}

// Nilai cadangan dari kolom tabel jika data_form tidak memiliki key tertentu
$nilaiCadangan = [
    'nama_lengkap'     => (string)($dataFormulir['nama_lengkap'] ?? $barisDokumen['mhs_nama'] ?? ''),
    'nim'              => (string)($dataFormulir['nim'] ?? $barisDokumen['mhs_nim'] ?? $barisDokumen['nim'] ?? ''),
    'tempat_lahir'     => (string)($dataFormulir['tempat_lahir'] ?? $barisDokumen['mhs_tempat_lahir'] ?? ''),
    'tanggal_lahir'    => (string)($dataFormulir['tanggal_lahir'] ?? $barisDokumen['mhs_tanggal_lahir'] ?? ''),
    'jurusan'          => (string)($dataFormulir['jurusan'] ?? $barisDokumen['mhs_jurusan'] ?? ''),
    'program_studi'    => (string)($dataFormulir['program_studi'] ?? $dataFormulir['prodi'] ?? $barisDokumen['mhs_prodi'] ?? ''),
    'tahun_akademik'   => (string)($dataFormulir['tahun_akademik'] ?? $barisDokumen['mhs_tahun_akademik'] ?? ''),
    'no_hp'            => (string)($dataFormulir['no_hp'] ?? $barisDokumen['mhs_no_hp'] ?? ''),
    'email'            => (string)($dataFormulir['email'] ?? $barisDokumen['user_email'] ?? ''),
    'no_paspor'        => $apakahInbound
        ? (string)($barisDokumen['ext_paspor'] ?? $barisDokumen['no_paspor'] ?? '')
        : (string)($dataFormulir['no_paspor'] ?? $barisDokumen['mhs_no_paspor'] ?? ''),
    'kategori_program' => (string)($dataFormulir['kategori_program'] ?? $dataFormulir['nama_program'] ?? $barisDokumen['nama_program'] ?? ''),
    'institusi_tujuan' => (string)($dataFormulir['institusi_tujuan'] ?? $dataFormulir['universitas_tujuan'] ?? $barisDokumen['universitas_tujuan'] ?? ''),
    'negara_tujuan'    => (string)($dataFormulir['negara_tujuan'] ?? $barisDokumen['negara_tujuan'] ?? ''),
    'tanggal_mulai'    => (string)($dataFormulir['tanggal_mulai'] ?? $dataFormulir['tgl_mulai'] ?? $barisDokumen['tgl_mulai'] ?? $barisDokumen['tgl_kedatangan'] ?? ''),
    'tanggal_selesai'  => (string)($dataFormulir['tanggal_selesai'] ?? $dataFormulir['tgl_selesai'] ?? $barisDokumen['tgl_selesai'] ?? $barisDokumen['tgl_kepulangan'] ?? ''),
    'full_name'        => (string)($barisDokumen['ext_nama'] ?? ''),
    'nationality'      => (string)($barisDokumen['ext_nationality'] ?? $barisDokumen['negara_asal'] ?? ''),
    'home_institution' => (string)($barisDokumen['ext_home_institution'] ?? ''),
    'unit_host_pnj'    => (string)($barisDokumen['unit_host_pnj'] ?? ''),
    'nama_program'     => (string)($barisDokumen['nama_program'] ?? ''),
];

// Cek keberadaan file fisik .pdf & .docx + file surat resmi (sudah TTD)
$lokasiRelatifDocx  = ltrim(trim((string)($barisDokumen['file_docx'] ?? '')), '/');
$lokasiRelatifPdf   = ltrim(trim((string)($barisDokumen['file_pdf'] ?? $barisDokumen['hasil_convert_pdf'] ?? '')), '/');
$lokasiRelatifResmi = ltrim(trim((string)($apakahInbound ? ($barisDokumen['file_loa_resmi'] ?? '') : ($barisDokumen['file_surat_resmi'] ?? ''))), '/');
$catatanAdminSaatIni = trim((string)($barisDokumen['catatan_admin'] ?? ''));

$tersediaFileDocx  = $lokasiRelatifDocx !== '' && file_exists(__DIR__ . '/../' . $lokasiRelatifDocx);
$tersediaFilePdf   = $lokasiRelatifPdf !== '' && file_exists(__DIR__ . '/../' . $lokasiRelatifPdf);
$tersediaFileResmi = $lokasiRelatifResmi !== '' && file_exists(__DIR__ . '/../' . $lokasiRelatifResmi);

$pesanSuksesAdmin = $_SESSION['success'] ?? null;
$pesanErrorAdmin  = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

$judulDokumen = (string)($barisDokumen['judul_surat'] ?? $konfigurasiTemplate['judul'] ?? ($apakahInbound ? 'Dokumen Inbound' : 'Dokumen Outbound'));
$kodePengajuan = (string)($barisDokumen['kode_pengajuan'] ?? ('#' . $idPengajuan));
$statusPengajuan = trim((string)($apakahInbound
    ? ($barisDokumen['status_inbound'] ?? '')
    : ($barisDokumen['status_outbound'] ?? '')));
if ($statusPengajuan === '' || stripos($statusPengajuan, 'Menunggu Konfirmasi User') !== false) {
    $statusPengajuan = 'Tahap 1 - Baru Masuk';
}
$tglPengajuan = !empty($barisDokumen['tgl_pengajuan'])
    ? date('d M Y, H:i', strtotime((string)$barisDokumen['tgl_pengajuan']))
    : '-';

$sLower = strtolower($statusPengajuan);
$kelasStatus = 'g-proses';
if (strpos($sLower, 'selesai') !== false || strpos($sLower, 'disetujui') !== false || strpos($sLower, 'terbit') !== false || strpos($sLower, 'siap diambil') !== false) {
    $kelasStatus = 'g-disetujui';
} elseif (strpos($sLower, 'tolak') !== false || strpos($sLower, 'revisi') !== false || strpos($sLower, 'perbaikan') !== false) {
    $kelasStatus = 'g-ditolak';
}

$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>

<section class="page active" id="page-admin-preview-surat">
  <div class="wrap admin-preview-wrap">

    <!-- 1. BREADCRUMB -->
    <div class="crumb">
      <a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> /
      <a href="<?= $h($tautanKembali) ?>"><?= $apakahInbound ? 'Inbound' : 'Outbound' ?></a> /
      <b>Pratinjau Dokumen</b>
    </div>

    <!-- 2. HEADER HALAMAN -->
    <div class="fhead">
      <div>
        <h2 class="ftitle">Pratinjau<em><?= $apakahInbound ? 'Inbound' : 'Outbound' ?></em></h2>
        <p class="fsub">
          <b><?= $h($judulDokumen) ?></b>
          &middot; Kode: <b><?= $h($kodePengajuan) ?></b>
          &middot; Masuk: <?= $h($tglPengajuan) ?>
        </p>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <span class="st <?= $kelasStatus ?>"><?= $h($statusPengajuan) ?></span>
        <a href="<?= $h($tautanKembali) ?>" class="btn ghost" style="padding:8px 16px;font-size:11.5px">&larr; Kembali ke Daftar</a>
      </div>
    </div>

    <!-- 3. BARIS TOMBOL AKSI (KHUSUS PEMANTAUAN & UNDUH DRAF) -->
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

    <div class="doc-action-bar">
      <div class="doc-action-meta">
        <b>Pantau &amp; Unduh Draf Surat Pemohon</b>
        <small>Unduh draf PDF/Word untuk ditandatangani, lalu unggah hasil surat resmi ber-TTD pada panel pengesahan.</small>
      </div>

      <div class="doc-action-btns">
        <?php if ($tersediaFilePdf): ?>
          <a href="../<?= $h($lokasiRelatifPdf) ?>" download="<?= $h(basename($lokasiRelatifPdf)) ?>" class="btn main">
            <span>Download Draf PDF</span>
          </a>
          <a href="../<?= $h($lokasiRelatifPdf) ?>" target="_blank" rel="noopener" class="btn ghost">
            <span>Preview Draf &#8599;</span>
          </a>
        <?php else: ?>
          <button type="button" class="btn ghost" disabled style="opacity:.55;cursor:not-allowed">Draf PDF Belum Tersedia</button>
        <?php endif; ?>

        <?php if ($tersediaFileDocx): ?>
          <a href="../<?= $h($lokasiRelatifDocx) ?>" download="<?= $h(basename($lokasiRelatifDocx)) ?>" class="btn ghost">
            <span>Download Word (.docx)</span>
          </a>
        <?php else: ?>
          <button type="button" class="btn ghost" disabled style="opacity:.55;cursor:not-allowed">DOCX Belum Tersedia</button>
        <?php endif; ?>
      </div>
    </div>

    <!-- 4. AREA UTAMA SPLIT-SCREEN (42% DATA READ-ONLY KIRI / 58% PREVIEW PDF KANAN) -->
    <div class="doc-split-grid">

      <!-- ================= KOLOM KIRI: DATA PENGAJUAN (READ-ONLY) ================= -->
      <div class="shell doc-editor-pane doc-readonly-pane">
        <?php
        $judulBagianForm = $apakahInbound
            ? [
                '01' => 'Data Pemohon Inbound',
                '02' => 'Data Program di PNJ',
                '03' => 'Informasi Tambahan Surat',
            ]
            : [
                '01' => 'Data Pemohon Outbound',
                '02' => 'Data Program & Tujuan',
                '03' => 'Informasi Tambahan Surat',
            ];

        $daftarFieldPerBagian = [];
        foreach (($konfigurasiTemplate['fields'] ?? []) as $kunciField => $metaField) {
            if (empty($metaField['docx_var'])) {
                continue;
            }
            $kodeBagian = $metaField['section'] ?? '01';
            $daftarFieldPerBagian[$kodeBagian][$kunciField] = $metaField;
        }

        $nomorUrutBagian = 1;
        foreach ($daftarFieldPerBagian as $kodeBagian => $daftarField):
            $labelNomorBagian = str_pad((string)$nomorUrutBagian, 2, '0', STR_PAD_LEFT);
            $nomorUrutBagian++;
        ?>
          <div class="sec"<?= $nomorUrutBagian === 2 ? ' style="margin-top:0"' : '' ?>>
            <span class="num"><?= $h($labelNomorBagian) ?></span>
            <h3><?= $h($judulBagianForm[$kodeBagian] ?? ('Bagian ' . $labelNomorBagian)) ?></h3>
            <span class="dash"></span>
          </div>

          <div class="grid">
            <?php foreach ($daftarField as $kunciField => $metaField):
              $nilaiSaatIni = (string)($dataFormulir[$kunciField] ?? '');
              if ($nilaiSaatIni === '' && !empty($metaField['aliases']) && is_array($metaField['aliases'])) {
                  foreach ($metaField['aliases'] as $kunciAlias) {
                      if (!empty($dataFormulir[$kunciAlias])) {
                          $nilaiSaatIni = (string)$dataFormulir[$kunciAlias];
                          break;
                      }
                  }
              }
              if ($nilaiSaatIni === '' && isset($nilaiCadangan[$kunciField])) {
                  $nilaiSaatIni = (string)$nilaiCadangan[$kunciField];
              }
              $tipeInput  = $metaField['type'] ?? 'text';
              $kelasKolom = ($tipeInput === 'date') ? 'f' : 'f full';

              if ($tipeInput === 'select' && !empty($metaField['options']) && is_array($metaField['options'])) {
                  foreach ($metaField['options'] as $valOpsi => $lblOpsi) {
                      if (strcasecmp($nilaiSaatIni, (string)$valOpsi) === 0) {
                          $nilaiSaatIni = (string)$lblOpsi;
                          break;
                      }
                  }
              }
            ?>
              <div class="<?= $kelasKolom ?>">
                <label><?= $h($metaField['label'] ?? $kunciField) ?></label>
                <input type="text" value="<?= $h($nilaiSaatIni !== '' ? $nilaiSaatIni : '-') ?>" readonly disabled class="readonly-field">
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>

        <!-- BERKAS LAMPIRAN PEMOHON (JIKA ADA) -->
        <?php if (!empty($berkasLampiran)):
          $labelNomorLampiran = str_pad((string)$nomorUrutBagian, 2, '0', STR_PAD_LEFT);
        ?>
          <div class="sec">
            <span class="num"><?= $h($labelNomorLampiran) ?></span>
            <h3>Berkas Lampiran Pemohon</h3>
            <span class="dash"></span>
          </div>
          <div class="doc-attachments-list">
            <?php foreach ($berkasLampiran as $lamp): ?>
              <div class="doc-attachment-item">
                <div>
                  <b><?= $h($lamp['label']) ?></b>
                  <small><?= $h(basename($lamp['path'])) ?></small>
                </div>
                <?php if ($lamp['exists']): ?>
                  <a href="../<?= $h($lamp['path']) ?>" target="_blank" rel="noopener" class="btn ghost" style="padding:6px 12px;font-size:11px">Lihat &#8599;</a>
                <?php else: ?>
                  <span style="font-size:11.5px;color:var(--muted)">File tidak ditemukan</span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- ================= KOLOM KANAN: PRATINJAU PDF (STICKY) ================= -->
      <?php
      $pdfDefaultTampil = $tersediaFileResmi ? $lokasiRelatifResmi : ($tersediaFilePdf ? $lokasiRelatifPdf : '');
      $labelDefaultPdf  = $tersediaFileResmi ? 'Surat Resmi (Sudah TTD)' : 'Draf Surat Pemohon';
      ?>
      <div class="shell doc-preview-pane">
        <div class="doc-preview-head">
          <div class="doc-preview-title">
            <h3 id="adminPreviewHeading">Pratinjau: <?= $h($labelDefaultPdf) ?></h3>
            <small id="adminPreviewFilename"><?= $h(basename($pdfDefaultTampil !== '' ? $pdfDefaultTampil : ($lokasiRelatifDocx !== '' ? $lokasiRelatifDocx : 'Belum ada file'))) ?></small>
          </div>

          <div class="doc-preview-tabs">
            <?php if ($tersediaFileResmi && $tersediaFilePdf): ?>
              <button type="button" class="doc-mode-btn active" id="btnPrevResmi" onclick="switchAdminPdf('../<?= $h($lokasiRelatifResmi) ?>', 'Surat Resmi (Sudah TTD)', '<?= $h(basename($lokasiRelatifResmi)) ?>', this)">Surat Resmi</button>
              <button type="button" class="doc-mode-btn" id="btnPrevDraf" onclick="switchAdminPdf('../<?= $h($lokasiRelatifPdf) ?>', 'Draf Surat Pemohon', '<?= $h(basename($lokasiRelatifPdf)) ?>', this)">Draf Awal</button>
            <?php endif; ?>
            <?php if ($pdfDefaultTampil !== ''): ?>
              <a id="adminPreviewOpenLink" href="../<?= $h($pdfDefaultTampil) ?>" target="_blank" rel="noopener" class="doc-mode-btn" title="Buka PDF di Tab Baru">
                Buka PDF Penuh &#8599;
              </a>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($pdfDefaultTampil !== ''): ?>
          <div id="previewPdfBox" class="doc-iframe-wrap">
            <iframe id="adminPreviewIframe" src="../<?= $h($pdfDefaultTampil) ?>?v=<?= time() ?>#toolbar=1&amp;view=FitH" title="Pratinjau PDF <?= $h($judulDokumen) ?>"></iframe>
          </div>
        <?php elseif ($tersediaFileDocx): ?>
          <div class="doc-empty-notice">
            <b>File Word (.docx) Tersedia, Pratinjau PDF Belum Dibuat</b>
            <p>Dokumen Word (.docx) untuk pengajuan ini sudah tersimpan di server, tetapi hasil konversi PDF belum tersedia. Silakan klik tombol <b>Download Word (.docx)</b> di atas untuk memeriksa isi surat.</p>
          </div>
        <?php else: ?>
          <div class="doc-empty-notice">
            <b>File PDF &amp; Word (.docx) Belum Tersedia</b>
            <p>Belum ada file surat yang ter-generate pada pengajuan ini. Data isian formulir pemohon tetap dapat dipantau pada panel di sebelah kiri.</p>
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- 5. PANEL PENGESAHAN & UNGGAH SURAT RESMI (DI BAWAH, MENGALIR KE BAWAH) -->
    <div class="shell admin-sign-panel">
      <div class="admin-sign-head">
        <div>
          <h3>Unggah Surat Resmi (Sudah Ditandatangani)</h3>
        </div>
        <?php if ($tersediaFileResmi): ?>
          <div class="admin-sign-status-act">
            <span class="st g-disetujui">Surat Resmi Terbit &#10003;</span>
            <a href="../<?= $h($lokasiRelatifResmi) ?>" download="<?= $h(basename($lokasiRelatifResmi)) ?>" class="btn main" style="padding:8px 16px;font-size:11.5px">Unduh Surat Resmi</a>
            <a href="../<?= $h($lokasiRelatifResmi) ?>" target="_blank" rel="noopener" class="btn ghost" style="padding:8px 16px;font-size:11.5px">Lihat &#8599;</a>
          </div>
        <?php else: ?>
          <span class="st g-proses">Belum Ada Surat Resmi TTD</span>
        <?php endif; ?>
      </div>

      <form action="../process/admin-upload-surat.php" method="POST" enctype="multipart/form-data" class="admin-sign-form">
        <input type="hidden" name="type" value="<?= $apakahInbound ? 'inbound' : 'outbound' ?>">
        <input type="hidden" name="id" value="<?= (int)$idPengajuan ?>">

        <!-- Kotak Upload File Besar di Tengah -->
        <label for="fileSuratResmi" class="admin-upload-dropzone" id="adminUploadZone">
          <span class="admin-upload-icon">&#128196;</span>
          <b class="admin-upload-title">Klik untuk Memilih File Surat Resmi Ber-TTD (PDF)</b>
          <span class="admin-upload-sub" id="adminUploadFileName">Format PDF (.pdf) &middot; Ukuran maksimal 10 MB</span>
          <input type="file" name="file_surat_resmi" id="fileSuratResmi" accept="application/pdf,.pdf" class="admin-upload-input" onchange="updateAdminUploadLabel(this)">
        </label>

        <!-- Field Mengalir Vertikal ke Bawah -->
        <div class="admin-sign-stack">
          <div class="f">
            <label for="statusDokumen">Status Pengajuan</label>
            <select name="status_dokumen" id="statusDokumen">
              <?php
              $opsiStatus = [
                  'Disetujui - Surat Resmi Terbit',
                  'Menunggu TTD Pimpinan',
                  'Sedang Diverifikasi KUI',
                  'Perlu Revisi',
                  'Tahap 1 - Baru Masuk',
              ];
              $statusDefaultSelect = $tersediaFileResmi ? $statusPengajuan : 'Disetujui - Surat Resmi Terbit';
              foreach ($opsiStatus as $stItem):
              ?>
                <option value="<?= $h($stItem) ?>" <?= strcasecmp($statusDefaultSelect, $stItem) === 0 ? 'selected' : '' ?>><?= $h($stItem) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="f">
            <label for="catatanAdmin">Catatan Admin (Opsional)</label>
            <textarea name="catatan_admin" id="catatanAdmin" rows="3" placeholder="Contoh: Surat sudah ditandatangani &amp; siap digunakan oleh pemohon."><?= $h($catatanAdminSaatIni) ?></textarea>
          </div>

          <div class="admin-sign-submit-wrap">
            <button type="submit" class="btn main admin-sign-submit-btn">Simpan &amp; Kirim ke Pemohon</button>
          </div>
        </div>
      </form>
    </div>

  </div>
</section>

<script>
// Menampilkan nama file & ukuran (MB) secara langsung di kotak dropzone
// begitu admin memilih file PDF surat resmi dari komputernya.
function updateAdminUploadLabel(input) {
  const lbl = document.getElementById('adminUploadFileName');
  const zone = document.getElementById('adminUploadZone');
  if (!lbl || !input) return;
  if (input.files && input.files.length > 0) {
    const file = input.files[0];
    const mb = (file.size / (1024 * 1024)).toFixed(2);
    lbl.textContent = 'File dipilih: ' + file.name + ' (' + mb + ' MB)';
    if (zone) zone.classList.add('has-file');
  } else {
    lbl.textContent = 'Format PDF (.pdf) · Ukuran maksimal 10 MB';
    if (zone) zone.classList.remove('has-file');
  }
}

// Mengganti dokumen PDF di dalam <iframe> pratinjau kanan antara "Surat Resmi (Sudah TTD)"
// dan "Draf Awal" tanpa perlu memuat ulang halaman. Parameter ?v=Date.now() dipakai untuk
// mencegah browser menampilkan cache PDF lama.
function switchAdminPdf(url, label, filename, btn) {
  const iframe = document.getElementById('adminPreviewIframe');
  const heading = document.getElementById('adminPreviewHeading');
  const fname = document.getElementById('adminPreviewFilename');
  const openLink = document.getElementById('adminPreviewOpenLink');
  if (iframe) iframe.src = url + '?v=' + Date.now() + '#toolbar=1&view=FitH';
  if (heading) heading.textContent = 'Pratinjau: ' + label;
  if (fname) fname.textContent = filename;
  if (openLink) openLink.href = url;
  document.querySelectorAll('#btnPrevResmi, #btnPrevDraf').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
}
</script>

<?php include '../includes/admin-footer.php'; ?>

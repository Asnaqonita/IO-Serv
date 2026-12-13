<?php
/**
 * ============================================================================
 * HALAMAN SP
 * LIT-SCREEN PRATINJAU & EDIT DOKUMEN SURAT (preview-surat.php)
 * 
 * ============================================================================
 * Halo Tim! Halaman ini menampilkan antarmuka 2 kolom berdampingan (Split-Screen):
 * - KOLOM KIRI  : Formulir Edit Data Outbound yang sudah terisi otomatis (pre-filled)
 *                 dari `data_form` JSONB di database. Jika user menemukan typo saat
 *                 membaca surat di sebelah kanan, user cukup mengedit di kiri lalu
 *                 klik "Simpan & Perbarui Surat" tanpa membuat data ganda di DB.
 * - KOLOM KANAN : Pratinjau Dokumen Surat Terisi (menampilkan dokumen PDF di <iframe>
 *                 serta Pratinjau Lembar Surat A4 berformat resmi kop PNJ).
 *
 * Aksi Finalisasi (Hanya dijalankan saat user sudah yakin dengan isi suratnya):
 * - Download PDF
 * - Download Word (.docx)
 * - Lihat Riwayat di Profil (`profil-user/index.php?tab=pengajuan`)
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/process/get-profil.php';

// 1. Validasi Login
$idPengguna = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (empty($idPengguna) || !ctype_digit((string)$idPengguna)) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu untuk mengakses halaman pratinjau dokumen.';
    $tautanHalamanMasuk = file_exists(__DIR__ . '/login.php') ? 'login.php' : 'process/auth-login.php';
    header('Location: ' . $tautanHalamanMasuk);
    exit;
}

// 2. Validasi Parameter & Kepemilikan Dokumen
$jenisDokumen = strtolower(trim((string)($_GET['type'] ?? 'outbound')));
$idPengajuan  = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$apakahInbound = ($jenisDokumen === 'inbound');

if (!in_array($jenisDokumen, ['outbound', 'inbound'], true) || $idPengajuan <= 0) {
    $_SESSION['error'] = 'Parameter dokumen pengajuan tidak valid.';
    header('Location: profil-user/index.php?tab=pengajuan');
    exit;
}
if ($apakahInbound) {
    ensureInboundOwnershipSchema($koneksiDatabase);
}

if ($apakahInbound) {
    $pernyataanDokumen = $koneksiDatabase->prepare(
        "SELECT i.*,
                ml.id_user AS owner_user_id,
                ml.full_name AS ext_nama,
                COALESCE(ml.no_paspor, i.no_paspor) AS ext_paspor,
                ml.nationality AS ext_nationality,
                ml.country_origin AS ext_country_origin,
                ml.home_institution AS ext_home_institution,
                ml.phone_number AS ext_phone,
                u.email AS user_email
         FROM inbound i
         INNER JOIN mahasiswa_luar ml ON i.id_user = ml.id_user
         INNER JOIN users u ON ml.id_user = u.id_user
         WHERE i.id_inbound = :id_dok
         LIMIT 1"
    );
} else {
    $pernyataanDokumen = $koneksiDatabase->prepare(
        "SELECT o.*,
                m.id_user AS owner_user_id,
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
         INNER JOIN mahasiswa m ON o.nim = m.nim
         INNER JOIN users u ON m.id_user = u.id_user
         WHERE o.id_outbound = :id_dok
         LIMIT 1"
    );
}
$pernyataanDokumen->execute([':id_dok' => $idPengajuan]);
$barisDokumen = $pernyataanDokumen->fetch(PDO::FETCH_ASSOC);

// Tolak akses jika dokumen tidak ditemukan atau bukan milik user yang sedang login (Anti-IDOR)
if (!$barisDokumen || (int)$barisDokumen['owner_user_id'] !== (int)$idPengguna) {
    $_SESSION['error'] = 'Akses ditolak: Anda tidak memiliki izin untuk membuka dokumen tersebut.';
    header('Location: profil-user/index.php?tab=pengajuan');
    exit;
}

// 3. Muat Konfigurasi Template & Data Formulir JSONB
$daftarKonfigurasiTemplate = require __DIR__ . '/config/docx-templates.php';
$kunciDefaultLayanan = $apakahInbound ? 'surat_izin_belajar' : 'rekomendasi_visa';
$kunciJenisLayanan   = $barisDokumen['jenis_layanan'] ?? $kunciDefaultLayanan;
if (!isset($daftarKonfigurasiTemplate[$kunciJenisLayanan])) {
    $kunciJenisLayanan = $kunciDefaultLayanan;
}
$konfigurasiTemplate = $daftarKonfigurasiTemplate[$kunciJenisLayanan];

$dataFormulir = [];
if (!empty($barisDokumen['data_form'])) {
    $hasilDekodeJson = is_string($barisDokumen['data_form'])
        ? json_decode($barisDokumen['data_form'], true)
        : (is_array($barisDokumen['data_form']) ? $barisDokumen['data_form'] : []);
    if (is_array($hasilDekodeJson)) {
        $dataFormulir = $hasilDekodeJson;
    }
}

// Helper format tanggal Bahasa Inggris untuk lembar surat
function previewFormatEngDate(string $tanggalMentah): string
{
    $tanggalMentah = trim($tanggalMentah);
    if ($tanggalMentah === '') {
        return '-';
    }
    $waktuUnix = strtotime($tanggalMentah);
    return $waktuUnix !== false ? date('F jS, Y', $waktuUnix) : $tanggalMentah;
}

// Nilai pre-filled untuk setiap field di Kolom Kiri & Pratinjau di Kolom Kanan
$nilaiNamaLengkap   = (string)($dataFormulir['nama_lengkap'] ?? $barisDokumen['mhs_nama'] ?? '');
$nilaiNim           = (string)($dataFormulir['nim'] ?? $barisDokumen['mhs_nim'] ?? '');
$nilaiTempatLahir   = (string)($dataFormulir['tempat_lahir'] ?? $barisDokumen['mhs_tempat_lahir'] ?? '');
$nilaiTanggalLahir  = (string)($dataFormulir['tanggal_lahir'] ?? $barisDokumen['mhs_tanggal_lahir'] ?? '');
$nilaiJurusan       = (string)($dataFormulir['jurusan'] ?? $barisDokumen['mhs_jurusan'] ?? '');
$nilaiProgramStudi  = (string)($dataFormulir['program_studi'] ?? $dataFormulir['prodi'] ?? $barisDokumen['mhs_prodi'] ?? '');
$nilaiNomorPaspor   = (string)($dataFormulir['no_paspor'] ?? $barisDokumen['mhs_no_paspor'] ?? '');
$nilaiSemester      = (string)($dataFormulir['semester'] ?? '5');
$nilaiTahunAkademik = (string)($dataFormulir['tahun_akademik'] ?? $barisDokumen['mhs_tahun_akademik'] ?? '2026/2027');
$nilaiNomorTelepon  = (string)($dataFormulir['no_hp'] ?? $barisDokumen['mhs_no_hp'] ?? '');
$nilaiEmail         = (string)($dataFormulir['email'] ?? $barisDokumen['user_email'] ?? '');

$nilaiKategoriProgram = (string)($dataFormulir['kategori_program'] ?? $dataFormulir['nama_program'] ?? $barisDokumen['nama_program'] ?? '');
$nilaiInstitusiTujuan = (string)($dataFormulir['institusi_tujuan'] ?? $dataFormulir['universitas_tujuan'] ?? $barisDokumen['universitas_tujuan'] ?? '');
$nilaiNegaraTujuan    = (string)($dataFormulir['negara_tujuan'] ?? $barisDokumen['negara_tujuan'] ?? '');
$nilaiTanggalMulai    = (string)($dataFormulir['tanggal_mulai'] ?? $dataFormulir['tgl_mulai'] ?? $barisDokumen['tgl_mulai'] ?? '');
$nilaiTanggalSelesai  = (string)($dataFormulir['tanggal_selesai'] ?? $dataFormulir['tgl_selesai'] ?? $barisDokumen['tgl_selesai'] ?? '');

$tanggalMulaiInggris   = previewFormatEngDate($nilaiTanggalMulai);
$tanggalSelesaiInggris = previewFormatEngDate($nilaiTanggalSelesai);

// PENJELASAN DETEKSI SURAT RESMI BER-TTD PADA HALAMAN PREVIEW USER:
// Jika admin KUI sudah mengunggah hasil surat yang ditandatangani pimpinan (kolom
// `file_surat_resmi` untuk Outbound atau `file_loa_resmi` untuk Inbound) dan file
// fisiknya tersedia di server, variabel $tersediaFileResmi bernilai true sehingga
// banner hijau "Surat Resmi Telah Terbit" otomatis muncul di bagian atas halaman ini.
$lokasiRelatifDocx  = ltrim(trim((string)($barisDokumen['file_docx'] ?? '')), '/');
$lokasiRelatifPdf   = ltrim(trim((string)($barisDokumen['file_pdf'] ?? '')), '/');
$lokasiRelatifResmi = ltrim(trim((string)($apakahInbound ? ($barisDokumen['file_loa_resmi'] ?? '') : ($barisDokumen['file_surat_resmi'] ?? ''))), '/');
$catatanAdminSurat  = trim((string)($barisDokumen['catatan_admin'] ?? ''));

$tersediaFileDocx  = $lokasiRelatifDocx !== '' && file_exists(__DIR__ . '/' . $lokasiRelatifDocx);
$tersediaFilePdf   = $lokasiRelatifPdf !== '' && file_exists(__DIR__ . '/' . $lokasiRelatifPdf);
$tersediaFileResmi = $lokasiRelatifResmi !== '' && file_exists(__DIR__ . '/' . $lokasiRelatifResmi);

$teksStatus        = (string)($barisDokumen['status_outbound'] ?? 'Tahap 1 - Baru Masuk');
$angkaProgres      = (int)($barisDokumen['progress'] ?? 40);
$emailPengguna     = (string)($barisDokumen['user_email'] ?? $nilaiEmail);

// Tangkap flash error khusus halaman preview sebelum dikonsumsi footer
$pesanKesalahanPratinjau = $_SESSION['preview_error'] ?? null;
unset($_SESSION['preview_error'], $_SESSION['preview_mail_hint']);

$awalanJalur  = '';
$judulHalaman = 'Preview & Edit Dokumen — ' . ($konfigurasiTemplate['judul'] ?? 'Outbound') . ' | I/O Service PNJ';
include __DIR__ . '/includes/header.php';

$amankanTeksHtml = static function ($teksMentah): string {
    return htmlspecialchars((string)$teksMentah, ENT_QUOTES, 'UTF-8');
};
?>

<section class="page active" id="page-preview-surat">
  <div class="wrap">

    <!-- 1. BREADCRUMB -->
    <div class="crumb">
      <a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a>
      /
      <?php if ($apakahInbound): ?>
        <a href="<?= $awalanJalur ?>inbound-user.php" data-go="inbound">Inbound</a>
      <?php else: ?>
        <a href="<?= $awalanJalur ?>outbound-user.php" data-go="outbound">Outbound</a>
      <?php endif; ?>
      /
      <b>Preview &amp; Edit Dokumen</b>
    </div>

    <!-- 2. HEADER HALAMAN (.fhead) -->
    <div class="fhead">
      <h2 class="ftitle">Preview<em>&amp; Edit Surat</em></h2>
      <p class="fsub preview-doc-sub">
        <b><?= $amankanTeksHtml($konfigurasiTemplate['judul'] ?? 'Recommendation Letter for Visa Application') ?></b>
      </p>
    </div>

    <?php if (!empty($pesanKesalahanPratinjau)): ?>
      <div class="auth-notice ext-notice" role="alert">
        <div class="notice-icon">
          <svg class="ic"><use href="#i-shield"/></svg>
        </div>
        <div class="notice-content">
          <b><?= $amankanTeksHtml($pesanKesalahanPratinjau) ?></b>
          <p>Dokumen Anda tetap tersimpan dengan aman di sistem dan dapat langsung diunduh melalui tombol <b>Download PDF</b> atau <b>Download Word (.docx)</b> di bawah ini.</p>
        </div>
      </div>
    <?php endif; ?>

    <!-- 3B. BANNER SURAT RESMI BER-TTD (MUNCUL OTOMATIS JIKA ADMIN SUDAH MENGUNGGAH) -->
    <?php if ($tersediaFileResmi): ?>
      <div class="doc-action-bar" style="border-color:#0A7A4B;background:#E6F7EE">
        <div class="doc-action-meta">
          <b style="color:#0A7A4B">Surat Resmi (Sudah Ditandatangani KUI) Telah Terbit!</b>
          <small style="color:#14532D">
            Dokumen resmi Anda sudah disahkan oleh KUI PNJ dan siap digunakan.
            <?php if ($catatanAdminSurat !== ''): ?>
              <br><b>Catatan Admin:</b> <?= $amankanTeksHtml($catatanAdminSurat) ?>
            <?php endif; ?>
          </small>
        </div>
        <div class="doc-action-btns">
          <a href="<?= $awalanJalur . $amankanTeksHtml($lokasiRelatifResmi) ?>" download="<?= $amankanTeksHtml(basename($lokasiRelatifResmi)) ?>" class="btn main">
            <span>Unduh Surat Resmi (PDF)</span>
          </a>
          <a href="<?= $awalanJalur . $amankanTeksHtml($lokasiRelatifResmi) ?>" target="_blank" rel="noopener" class="btn ghost">
            <span>Lihat Surat Resmi &#8599;</span>
          </a>
        </div>
      </div>
    <?php elseif ($catatanAdminSurat !== ''): ?>
      <div class="auth-notice pnj-notice" style="margin-bottom:18px">
        <div class="notice-content">
          <b>Catatan Admin KUI</b>
          <p><?= $amankanTeksHtml($catatanAdminSurat) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <!-- 4. BARIS TOMBOL AKSI UTAMA -->
    <div class="doc-action-bar">
      <div class="doc-action-meta">
        <b>Finalisasi &amp; Unduh Dokumen Surat</b>
        <small>Sudah yakin seluruh data pada surat di bawah tidak ada typo? Silakan unduh dokumen PDF atau Word (.docx) Anda.</small>
      </div>

      <div class="doc-action-btns">
        <?php if ($tersediaFilePdf): ?>
          <a href="<?= $awalanJalur . $amankanTeksHtml($lokasiRelatifPdf) ?>" download="<?= $amankanTeksHtml(basename($lokasiRelatifPdf)) ?>" class="btn main">
            <svg class="ic" width="16" height="16"><use href="#i-docok"/></svg>
            <span>Download PDF</span>
          </a>
        <?php else: ?>
          <button type="button" class="btn main" onclick="window.print()">
            <svg class="ic" width="16" height="16"><use href="#i-docok"/></svg>
            <span>Download / Cetak PDF</span>
          </button>
        <?php endif; ?>

        <?php if ($tersediaFileDocx): ?>
          <a href="<?= $awalanJalur . $amankanTeksHtml($lokasiRelatifDocx) ?>" download="<?= $amankanTeksHtml(basename($lokasiRelatifDocx)) ?>" class="btn ghost">
            <svg class="ic" width="16" height="16"><use href="#i-doc"/></svg>
            <span>Download Word (.docx)</span>
          </a>
        <?php endif; ?>

        <a href="<?= $awalanJalur ?>profil-user/index.php?tab=pengajuan" class="btn ghost">
          <svg class="ic" width="16" height="16"><use href="#i-folder"/></svg>
          <span>Lihat Riwayat di Profil</span>
        </a>
      </div>
    </div>

    <!-- 5. AREA UTAMA 2 KOLOM BERDAMPINGAN (SPLIT-SCREEN: ~42% KIRI / ~58% KANAN) -->
    <div class="doc-split-grid">

      <!-- ==================================================================
           KOLOM KIRI: FORMULIR EDIT DATA OUTBOUND (.shell)
           ================================================================== -->
      <form class="shell doc-editor-pane" id="f-outbound-edit" action="<?= $awalanJalur ?>process/generate-surat.php" method="POST" data-mod="<?= $apakahInbound ? 'INBOUND' : 'OUTBOUND' ?>" novalidate>
        <?php if ($apakahInbound): ?>
          <input type="hidden" name="id_inbound" value="<?= (int)$idPengajuan ?>">
        <?php else: ?>
          <input type="hidden" name="id_outbound" value="<?= (int)$idPengajuan ?>">
        <?php endif; ?>
        <input type="hidden" name="jenis_layanan" value="<?= $amankanTeksHtml($kunciJenisLayanan) ?>">

        <?php
        $judulBagianForm = $apakahInbound
            ? [
                '01' => 'Periksa & Edit Data Pemohon',
                '02' => 'Data Program di PNJ',
                '03' => 'Informasi Tambahan Surat',
            ]
            : [
                '01' => 'Periksa & Edit Data Pemohon',
                '02' => 'Data Program & Tujuan',
                '03' => 'Informasi Tambahan Surat',
            ];

        $nilaiCadanganProfil = [
            'nama_lengkap'     => $nilaiNamaLengkap,
            'program_studi'    => $nilaiProgramStudi,
            'no_paspor'        => $apakahInbound ? (string)($barisDokumen['ext_paspor'] ?? '') : $nilaiNomorPaspor,
            'kategori_program' => $nilaiKategoriProgram,
            'institusi_tujuan' => $nilaiInstitusiTujuan,
            'negara_tujuan'    => $nilaiNegaraTujuan,
            'tanggal_mulai'    => $nilaiTanggalMulai,
            'tanggal_selesai'  => $nilaiTanggalSelesai,
            'full_name'        => (string)($barisDokumen['ext_nama'] ?? ''),
            'nationality'      => (string)($barisDokumen['ext_nationality'] ?? $barisDokumen['negara_asal'] ?? ''),
            'unit_host_pnj'    => (string)($barisDokumen['unit_host_pnj'] ?? ''),
            'nama_program'     => (string)($barisDokumen['nama_program'] ?? ''),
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
          <div class="sec">
            <span class="num"><?= $amankanTeksHtml($labelNomorBagian) ?></span>
            <h3><?= $amankanTeksHtml($judulBagianForm[$kodeBagian] ?? ('Bagian ' . $labelNomorBagian)) ?></h3>
            <i class="dash"></i>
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
              if ($nilaiSaatIni === '' && isset($nilaiCadanganProfil[$kunciField])) {
                  $nilaiSaatIni = (string)$nilaiCadanganProfil[$kunciField];
              }
              $tipeInput  = $metaField['type'] ?? 'text';
              $wajibIsi   = !empty($metaField['required']) ? 'required' : '';
              $peranInput = !empty($metaField['role']) ? ' data-role="' . $amankanTeksHtml($metaField['role']) . '"' : '';
              $kelasKolom = ($tipeInput === 'date') ? 'f' : 'f full';
            ?>
              <div class="<?= $kelasKolom ?>">
                <label<?= !empty($metaField['i18n']) ? ' data-i18n="' . $amankanTeksHtml($metaField['i18n']) . '"' : '' ?>><?= $amankanTeksHtml($metaField['label'] ?? $kunciField) ?></label>
                <?php if ($tipeInput === 'select'):
                  $opsiSudahCocok = false;
                ?>
                  <select name="<?= $amankanTeksHtml($kunciField) ?>" <?= $wajibIsi ?>>
                    <option value="" data-i18n="sel_pilih">Pilih…</option>
                    <?php foreach (($metaField['options'] ?? []) as $nilaiOpsi => $labelOpsi):
                      $apakahOpsiTerpilih = strcasecmp($nilaiSaatIni, (string)$nilaiOpsi) === 0;
                      if ($apakahOpsiTerpilih) {
                          $opsiSudahCocok = true;
                      }
                    ?>
                      <option value="<?= $amankanTeksHtml($nilaiOpsi) ?>" <?= $apakahOpsiTerpilih ? 'selected' : '' ?>><?= $amankanTeksHtml($labelOpsi) ?></option>
                    <?php endforeach; ?>
                    <?php if (!$opsiSudahCocok && $nilaiSaatIni !== ''): ?>
                      <option value="<?= $amankanTeksHtml($nilaiSaatIni) ?>" selected><?= $amankanTeksHtml($nilaiSaatIni) ?></option>
                    <?php endif; ?>
                  </select>
                <?php else: ?>
                  <input
                    type="<?= $amankanTeksHtml($tipeInput) ?>"
                    name="<?= $amankanTeksHtml($kunciField) ?>"
                    value="<?= $amankanTeksHtml($nilaiSaatIni) ?>"
                    placeholder="<?= $amankanTeksHtml($metaField['placeholder'] ?? '') ?>"
                    <?= $peranInput ?>
                    <?= $wajibIsi ?>
                  >
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>

        <div class="actions">
          <button type="submit" class="btn main" data-i18n="pv_save">Simpan Surat</button>
        </div>
      </form>

      <!-- ==================================================================
           KOLOM KANAN: PRATINJAU DOKUMEN SURAT TERISI (.shell, sticky)
           (MURNI DARI FILE .DOCX TEMPLATE KUI YANG DIKONVERSI KE PDF VIA WORD)
           ================================================================== -->
      <div class="shell doc-preview-pane">
        <div class="doc-preview-head">
          <div class="doc-preview-title">
            <h3>Pratinjau Dokumen Surat Terisi</h3>
          </div>

          <div class="doc-preview-tabs">
            <?php if ($tersediaFilePdf): ?>
              <a href="<?= $awalanJalur . $amankanTeksHtml($lokasiRelatifPdf) ?>" target="_blank" rel="noopener" class="doc-mode-btn" title="Buka PDF di Tab Baru">
                Buka PDF Penuh ↗
              </a>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($tersediaFilePdf): ?>
          <!-- TAMPILAN PRATINJAU PDF ASLI DARI FILE .DOCX TEMPLATEPROCESSOR -->
          <div id="previewPdfBox" class="doc-iframe-wrap">
            <iframe src="<?= $awalanJalur . $amankanTeksHtml($lokasiRelatifPdf) ?>?v=<?= time() ?>#toolbar=1&amp;view=FitH" title="Pratinjau PDF Recommendation Letter for Visa Application"></iframe>
          </div>
        <?php else: ?>
          <div class="auth-notice pnj-notice">
            <div class="notice-content">
              <b>File Dokumen Word (.docx) Berhasil Dibuat</b>
              <p>Silakan klik tombol <b>Download Word (.docx)</b> di atas untuk membuka dokumen asli, atau klik <b>Simpan &amp; Perbarui Surat</b> di sebelah kiri untuk memuat ulang pratinjau PDF.</p>
            </div>
          </div>
        <?php endif; ?>

      </div>

    </div>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
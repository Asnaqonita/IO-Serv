<?php
/**
 * ============================================================================
 * HALAMAN SPLIT-SCREEN PRATINJAU & EDIT DOKUMEN SURAT (preview-surat.php)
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

// 2. Validasi Parameter & Kepemilikan Dokumen (`mahasiswa.id_user === $idPengguna`)
$jenisDokumen       = strtolower(trim((string)($_GET['type'] ?? 'outbound')));
$idPengajuanOutbound = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;

if ($jenisDokumen !== 'outbound' || $idPengajuanOutbound <= 0) {
    $_SESSION['error'] = 'Parameter dokumen pengajuan tidak valid.';
    header('Location: profil-user/index.php?tab=pengajuan');
    exit;
}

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
     WHERE o.id_outbound = :id_outbound
     LIMIT 1"
);
$pernyataanDokumen->execute([':id_outbound' => $idPengajuanOutbound]);
$barisDokumen = $pernyataanDokumen->fetch(PDO::FETCH_ASSOC);

// Tolak akses jika dokumen tidak ditemukan atau bukan milik user yang sedang login (Anti-IDOR)
if (!$barisDokumen || (int)$barisDokumen['owner_user_id'] !== (int)$idPengguna) {
    $_SESSION['error'] = 'Akses ditolak: Anda tidak memiliki izin untuk membuka dokumen tersebut.';
    header('Location: profil-user/index.php?tab=pengajuan');
    exit;
}

// 3. Muat Konfigurasi Template & Data Formulir JSONB
$daftarKonfigurasiTemplate = require __DIR__ . '/config/docx-templates.php';
$kunciJenisLayanan = $barisDokumen['jenis_layanan'] ?? 'rekomendasi_visa';
if (!isset($daftarKonfigurasiTemplate[$kunciJenisLayanan])) {
    $kunciJenisLayanan = 'rekomendasi_visa';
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

// Cek keberadaan file fisik .pdf & .docx
$lokasiRelatifDocx = trim((string)($barisDokumen['file_docx'] ?? ''));
$lokasiRelatifPdf  = trim((string)($barisDokumen['file_pdf'] ?? ''));

$tersediaFileDocx  = $lokasiRelatifDocx !== '' && file_exists(__DIR__ . '/' . $lokasiRelatifDocx);
$tersediaFilePdf   = $lokasiRelatifPdf !== '' && file_exists(__DIR__ . '/' . $lokasiRelatifPdf);

$teksStatus        = (string)($barisDokumen['status_outbound'] ?? 'Draft - Menunggu Konfirmasi User');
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
      <a href="<?= $awalanJalur ?>outbound-user.php" data-go="outbound">Outbound</a>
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
      <form class="shell doc-editor-pane" id="f-outbound-edit" action="<?= $awalanJalur ?>process/generate-surat.php" method="POST" data-mod="OUTBOUND" novalidate>
        <input type="hidden" name="id_outbound" value="<?= (int)$idPengajuanOutbound ?>">
        <input type="hidden" name="jenis_layanan" value="<?= $amankanTeksHtml($kunciJenisLayanan) ?>">

        <div class="sec">
          <span class="num">01</span>
          <h3>Periksa &amp; Edit Data Formulir</h3>
          <i class="dash"></i>
        </div>

        <div class="grid">
          <div class="f full">
            <label data-i18n="o_nama">Nama Lengkap (Name)</label>
            <input type="text" name="nama_lengkap" required value="<?= $amankanTeksHtml($nilaiNamaLengkap) ?>" placeholder="Nama lengkap sesuai paspor">
          </div>

          <div class="f">
            <label data-i18n="o_nim">NIM</label>
            <input type="text" name="nim" required inputmode="numeric" value="<?= $amankanTeksHtml($nilaiNim) ?>">
          </div>

          <div class="f">
            <label data-i18n="p_paspor">Nomor Paspor (Passport No)</label>
            <input type="text" name="no_paspor" required value="<?= $amankanTeksHtml($nilaiNomorPaspor) ?>" placeholder="Contoh: C1234567">
          </div>

          <div class="f">
            <label data-i18n="o_tmp_lahir">Tempat Lahir</label>
            <input type="text" name="tempat_lahir" required value="<?= $amankanTeksHtml($nilaiTempatLahir) ?>" placeholder="Cth. Jakarta">
          </div>

          <div class="f">
            <label data-i18n="o_tgl_lahir">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" required value="<?= $amankanTeksHtml($nilaiTanggalLahir) ?>">
          </div>

          <div class="f full">
            <label data-i18n="o_jur">Jurusan</label>
            <select name="jurusan" required>
              <option value="">Pilih…</option>
              <option value="Teknik Sipil" <?= strcasecmp($nilaiJurusan, 'Teknik Sipil') === 0 ? 'selected' : '' ?>>Teknik Sipil</option>
              <option value="Teknik Mesin" <?= strcasecmp($nilaiJurusan, 'Teknik Mesin') === 0 ? 'selected' : '' ?>>Teknik Mesin</option>
              <option value="Teknik Elektro" <?= strcasecmp($nilaiJurusan, 'Teknik Elektro') === 0 ? 'selected' : '' ?>>Teknik Elektro</option>
              <option value="Teknik Informatika dan Komputer" <?= strcasecmp($nilaiJurusan, 'Teknik Informatika dan Komputer') === 0 ? 'selected' : '' ?>>Teknik Informatika dan Komputer</option>
              <option value="Akuntansi" <?= strcasecmp($nilaiJurusan, 'Akuntansi') === 0 ? 'selected' : '' ?>>Akuntansi</option>
              <option value="Administrasi Niaga" <?= strcasecmp($nilaiJurusan, 'Administrasi Niaga') === 0 ? 'selected' : '' ?>>Administrasi Niaga</option>
              <option value="Teknik Grafika dan Penerbitan" <?= strcasecmp($nilaiJurusan, 'Teknik Grafika dan Penerbitan') === 0 ? 'selected' : '' ?>>Teknik Grafika dan Penerbitan</option>
              <option value="Pascasarjana" <?= strcasecmp($nilaiJurusan, 'Pascasarjana') === 0 ? 'selected' : '' ?>>Pascasarjana</option>
            </select>
          </div>

          <div class="f full">
            <label data-i18n="o_prodi">Program Studi (Field of Study Origin)</label>
            <input type="text" name="program_studi" required value="<?= $amankanTeksHtml($nilaiProgramStudi) ?>" placeholder="Contoh: Teknik Informatika">
          </div>

          <div class="f">
            <label data-i18n="o_semester">Semester</label>
            <input type="text" name="semester" required inputmode="numeric" value="<?= $amankanTeksHtml($nilaiSemester) ?>">
          </div>

          <div class="f">
            <label data-i18n="o_thn_akademik">Tahun Akademik</label>
            <input type="text" name="tahun_akademik" required value="<?= $amankanTeksHtml($nilaiTahunAkademik) ?>">
          </div>

          <div class="f">
            <label data-i18n="o_wa">Nomor HP</label>
            <input type="tel" name="no_hp" required inputmode="tel" value="<?= $amankanTeksHtml($nilaiNomorTelepon) ?>">
          </div>

          <div class="f">
            <label data-i18n="o_email">Email PNJ</label>
            <input type="email" name="email" required value="<?= $amankanTeksHtml($nilaiEmail) ?>">
          </div>
        </div>

        <div class="sec">
          <span class="num">02</span>
          <h3>Data Program &amp; Tujuan</h3>
          <i class="dash"></i>
        </div>

        <div class="grid">
          <div class="f full">
            <label data-i18n="o_kat">Kategori Program</label>
            <select name="kategori_program" required>
              <option value="">Pilih kategori program</option>
              <?php
              $daftarPilihanProgram = $konfigurasiTemplate['fields']['kategori_program']['options'] ?? [];
              $programSudahCocok    = false;
              foreach ($daftarPilihanProgram as $nilaiPilihan => $labelPilihan):
                  $apakahTerpilih = strcasecmp($nilaiKategoriProgram, $nilaiPilihan) === 0;
                  if ($apakahTerpilih) {
                      $programSudahCocok = true;
                  }
              ?>
                <option value="<?= $amankanTeksHtml($nilaiPilihan) ?>" <?= $apakahTerpilih ? 'selected' : '' ?>><?= $amankanTeksHtml($labelPilihan) ?></option>
              <?php endforeach; ?>
              <?php if (!$programSudahCocok && $nilaiKategoriProgram !== ''): ?>
                <option value="<?= $amankanTeksHtml($nilaiKategoriProgram) ?>" selected><?= $amankanTeksHtml($nilaiKategoriProgram) ?></option>
              <?php endif; ?>
            </select>
          </div>

          <div class="f full">
            <label data-i18n="o_univ">Universitas / Perusahaan Tujuan</label>
            <input type="text" name="institusi_tujuan" required value="<?= $amankanTeksHtml($nilaiInstitusiTujuan) ?>" placeholder="Nama universitas atau institusi tujuan">
          </div>

          <div class="f full">
            <label data-i18n="l_negara">Negara Tujuan</label>
            <input type="text" name="negara_tujuan" required value="<?= $amankanTeksHtml($nilaiNegaraTujuan) ?>" placeholder="Contoh: Jepang / South Korea">
          </div>

          <div class="f">
            <label data-i18n="o_mulai">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" required data-role="start" value="<?= $amankanTeksHtml($nilaiTanggalMulai) ?>">
          </div>

          <div class="f">
            <label data-i18n="o_selesai">Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" required data-role="end" value="<?= $amankanTeksHtml($nilaiTanggalSelesai) ?>">
          </div>
        </div>

        <div class="actions">
          <button type="submit" class="btn main">Simpan Surat</button>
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
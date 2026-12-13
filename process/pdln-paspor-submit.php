<?php
/**
 * ============================================================================
 * HALAMAN & PROSES PENGAJUAN PASPOR DINAS & EXIT PERMIT (process/pdln-paspor-submit.php)
 * ============================================================================
 * File ini menggabungkan pemrosesan backend (POST) dan tampilan formulir HTML (GET)
 * dalam satu file (seperti `auth-login.php` dan `auth-register.php`) agar mudah
 * diuji langsung maupun dipanggil dari modal `#pasporModal` di `pdln-user.php`.
 *
 * ALUR KERJA:
 * 1. Validasi session login aktif dan RBAC internal PNJ (`mahasiswa` / `sivitas`).
 * 2. Jika request `POST`:
 *    - Validasi Anti-IDOR (`id_pdln` milik `id_user` sesi), `wajib_paspor = 'Ya'`,
 *      status PDLN Disetujui / `progres_persen = 100`, dan cegah submit ganda.
 *    - Validasi whitelist `jenis_proses` (`Exit Permit` atau `Paspor Baru`).
 *    - Validasi & unggah berkas persyaratan sesuai `jenis_proses` (PDF/JPG/PNG,
 *      MIME check, maks 5 MB per file) ke `uploads/paspor/`.
 *    - Simpan record baru ke tabel `paspor_exit_permit` secara transaksional
 *      tanpa mengubah `progres_persen` milik tabel `pdln`.
 * 3. Jika request `GET`:
 *    - Menampilkan halaman formulir HTML Paspor Dinas & Exit Permit lengkap
 *      dengan pilihan pengajuan PDLN yang memenuhi syarat, radio `Exit Permit` /
 *      `Paspor Baru`, dan kotak unggah berkas dinamis.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/get-profil.php';
require_once __DIR__ . '/pdln-statistik.php';

// 1. Validasi session login aktif
$idPenggunaMentah = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id_user'] ?? null;
if (empty($idPenggunaMentah) || !ctype_digit((string)$idPenggunaMentah) || (int)$idPenggunaMentah <= 0 || (int)$idPenggunaMentah > 2147483647) {
    $_SESSION['error'] = 'Silakan login menggunakan akun terdaftar terlebih dahulu untuk mengajukan Paspor Dinas / Exit Permit.';
    header('Location: auth-login.php');
    exit;
}
$idPengguna = (int)$idPenggunaMentah;

// 2. Tarik profil terbaru & validasi RBAC (hanya mahasiswa dan sivitas)
$profilPengguna = getFreshUserProfile($koneksiDatabase, $idPengguna);
if (empty($profilPengguna) || empty($profilPengguna['id_user'])) {
    $_SESSION['error'] = 'Data profil pengguna tidak ditemukan di database. Silakan login kembali.';
    header('Location: auth-login.php');
    exit;
}

$peranMentah = strtolower(trim((string)($profilPengguna['role'] ?? '')));
if (!in_array($peranMentah, ['mahasiswa', 'sivitas', 'civitas', 'dosen', 'tendik'], true)) {
    $_SESSION['error'] = 'Pengajuan Paspor Dinas / Exit Permit hanya tersedia untuk Mahasiswa dan Sivitas (Dosen & Tendik) PNJ.';
    header('Location: ../index.php');
    exit;
}

/**
 * Validasi & simpan 1 berkas persyaratan Paspor / Exit Permit ke `uploads/paspor/`.
 */
function uploadPasporRequirementFile(
    array $berkas,
    string $labelBerkas,
    string $slugBerkas,
    string $kodePdln,
    bool $wajibDiunggah,
    string $direktoriUnggahAbsolut,
    array &$daftarFileTerunggah
): ?string {
    $kodeErrorUnggah = $berkas['error'] ?? UPLOAD_ERR_NO_FILE;
    $namaFileAsli    = trim((string)($berkas['name'] ?? ''));

    if ($namaFileAsli === '' || $kodeErrorUnggah === UPLOAD_ERR_NO_FILE) {
        if ($wajibDiunggah) {
            throw new Exception("Berkas wajib ({$labelBerkas}) belum diunggah.");
        }
        return null;
    }

    if ($kodeErrorUnggah !== UPLOAD_ERR_OK) {
        throw new Exception("Terjadi kesalahan saat mengunggah berkas ({$labelBerkas}). Pastikan ukuran file tidak melebihi batas server.");
    }

    $batasUkuranMaksimal = 5 * 1024 * 1024; // 5 MB
    $ukuranBerkas        = (int)($berkas['size'] ?? 0);
    if ($ukuranBerkas <= 0 || $ukuranBerkas > $batasUkuranMaksimal) {
        throw new Exception("Ukuran berkas {$labelBerkas} tidak valid atau melebihi batas maksimal 5 MB.");
    }

    $ekstensiDiizinkan = ['pdf', 'jpg', 'jpeg', 'png'];
    $ekstensiBerkas    = strtolower(pathinfo($namaFileAsli, PATHINFO_EXTENSION));
    if (!in_array($ekstensiBerkas, $ekstensiDiizinkan, true)) {
        throw new Exception("Format berkas {$labelBerkas} tidak didukung. Gunakan PDF, JPG, JPEG, atau PNG.");
    }

    $lokasiSementara = (string)($berkas['tmp_name'] ?? '');
    if ($lokasiSementara === '' || !is_uploaded_file($lokasiSementara)) {
        throw new Exception("File unggahan sementara untuk {$labelBerkas} tidak valid.");
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $tipeMime = strtolower((string)finfo_file($finfo, $lokasiSementara));
            finfo_close($finfo);
            $mimeDiizinkan = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
            if ($tipeMime !== '' && !in_array($tipeMime, $mimeDiizinkan, true)) {
                throw new Exception("Tipe konten berkas {$labelBerkas} tidak sesuai format PDF, JPG, atau PNG.");
            }
        }
    }

    if (!is_dir($direktoriUnggahAbsolut)) {
        if (!mkdir($direktoriUnggahAbsolut, 0755, true) && !is_dir($direktoriUnggahAbsolut)) {
            throw new Exception('Gagal membuat direktori penyimpanan uploads/paspor/ di server.');
        }
    }

    $kodePdlnBersih  = preg_replace('/[^a-zA-Z0-9_-]/', '', $kodePdln);
    $slugBersih      = preg_replace('/[^a-zA-Z0-9_]/', '', $slugBerkas);
    $tokenUnik       = bin2hex(random_bytes(4));
    $namaFileAkhir   = $kodePdlnBersih . '_' . $slugBersih . '_' . time() . '_' . $tokenUnik . '.' . $ekstensiBerkas;
    $lokasiTujuanAbs = rtrim($direktoriUnggahAbsolut, '/\\') . DIRECTORY_SEPARATOR . $namaFileAkhir;

    if (!move_uploaded_file($lokasiSementara, $lokasiTujuanAbs)) {
        throw new Exception("Gagal menyimpan berkas {$labelBerkas} ke folder uploads/paspor/.");
    }

    $daftarFileTerunggah[] = $lokasiTujuanAbs;
    return 'uploads/paspor/' . $namaFileAkhir;
}

// ============================================================================
// BAGIAN A: PEMROSESAN SUBMIT FORM (POST)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $daftarFileTerunggah = [];
    $dariHalamanMandiri  = (($_POST['from_page'] ?? '') === 'standalone');
    $idPdlnRedirect      = isset($_POST['id_pdln']) && ctype_digit((string)$_POST['id_pdln']) ? (int)$_POST['id_pdln'] : 0;

    try {
        ensurePdlnSchema($koneksiDatabase);

        // Validasi input `id_pdln` dan whitelist `jenis_proses`
        $idPdlnMentah = isset($_POST['id_pdln']) && !is_array($_POST['id_pdln']) ? trim((string)$_POST['id_pdln']) : '';
        if ($idPdlnMentah === '' || !ctype_digit($idPdlnMentah) || (int)$idPdlnMentah <= 0 || (int)$idPdlnMentah > 2147483647) {
            throw new Exception('ID pengajuan PDLN tidak valid.');
        }
        $idPdln = (int)$idPdlnMentah;

        $jenisProses = isset($_POST['jenis_proses']) && !is_array($_POST['jenis_proses']) ? trim((string)$_POST['jenis_proses']) : '';
        if (!in_array($jenisProses, ['Exit Permit', 'Paspor Baru'], true)) {
            throw new Exception('Jenis pengurusan tidak valid. Pilih "Exit Permit" atau "Paspor Baru".');
        }

        // Validasi Anti-IDOR & syarat alur pada tabel `pdln`
        $stmtPdln = $koneksiDatabase->prepare(
            "SELECT id_pdln, kode_pdln, id_user, wajib_paspor, status_pdln, progres_persen
             FROM pdln
             WHERE id_pdln = :id_pdln
             LIMIT 1"
        );
        $stmtPdln->execute([':id_pdln' => $idPdln]);
        $dataPdln = $stmtPdln->fetch(PDO::FETCH_ASSOC);

        if (!$dataPdln) {
            throw new Exception('Data pengajuan PDLN tidak ditemukan.');
        }

        if ((int)$dataPdln['id_user'] !== $idPengguna) {
            throw new Exception('Akses ditolak: Anda tidak memiliki hak untuk mengajukan Paspor / Exit Permit pada pengajuan PDLN ini.');
        }

        if (strcasecmp(trim((string)($dataPdln['wajib_paspor'] ?? 'Tidak')), 'Ya') !== 0) {
            throw new Exception('Pengajuan PDLN ini tidak memerlukan pengurusan Paspor Dinas / Exit Permit.');
        }

        $pemetaanStatus = mapPdlnStatusAndProgress($dataPdln['status_pdln'] ?? 'baru', $dataPdln['progres_persen'] ?? 0);
        $sudahDisetujui = ($pemetaanStatus['st'] === 'disetujui' || (int)($dataPdln['progres_persen'] ?? 0) === 100);
        if (!$sudahDisetujui) {
            throw new Exception('Pengajuan Paspor Dinas / Exit Permit hanya dapat dilakukan setelah pengajuan PDLN disetujui (100%).');
        }

        // Cegah submit ganda untuk `id_pdln` yang sama
        $stmtCekDuplikat = $koneksiDatabase->prepare(
            "SELECT id_proses_paspor
             FROM paspor_exit_permit
             WHERE id_pdln = :id_pdln
             LIMIT 1"
        );
        $stmtCekDuplikat->execute([':id_pdln' => $idPdln]);
        if ($stmtCekDuplikat->fetchColumn()) {
            throw new Exception('Pengajuan Paspor Dinas / Exit Permit untuk PDLN ini sudah pernah dikirim sebelumnya.');
        }

        // Validasi & unggah berkas persyaratan sesuai `jenis_proses`
        $direktoriUnggahAbsolut = __DIR__ . '/../uploads/paspor';
        $kodePdln = (string)($dataPdln['kode_pdln'] ?? ('PDLN-' . $idPdln));

        if ($jenisProses === 'Exit Permit') {
            $aturanBerkas = [
                'scan_paspor_dinas' => ['input' => 'file_exit_paspor_dinas', 'label' => 'Scan Paspor Dinas Fisik',      'required' => true],
                'sp_setneg'         => ['input' => 'file_exit_sp_setneg',    'label' => 'Surat Persetujuan Setneg',     'required' => true],
                'dokumen_pendukung' => ['input' => 'file_exit_pendukung',    'label' => 'Surat Tugas / Undangan',       'required' => false],
            ];
        } else {
            $aturanBerkas = [
                'ktp'               => ['input' => 'file_baru_ktp',          'label' => 'Scan KTP',                     'required' => true],
                'sk_surat_tugas'    => ['input' => 'file_baru_sk_tugas',     'label' => 'SK Kepegawaian / Surat Tugas', 'required' => true],
                'pas_foto'          => ['input' => 'file_baru_foto',         'label' => 'Pas Foto Berwarna',            'required' => true],
                'sp_setneg'         => ['input' => 'file_baru_sp_setneg',    'label' => 'Surat Persetujuan Setneg',     'required' => true],
                'dokumen_pendukung' => ['input' => 'file_baru_pendukung',    'label' => 'Kartu Pegawai / KTM / Akta',   'required' => false],
            ];
        }

        $berkasTersimpan = [];
        foreach ($aturanBerkas as $kunciBerkas => $aturan) {
            $itemFile = isset($_FILES[$aturan['input']]) && is_array($_FILES[$aturan['input']]) ? $_FILES[$aturan['input']] : [];
            $jalurRelatif = uploadPasporRequirementFile(
                $itemFile,
                $aturan['label'],
                $kunciBerkas,
                $kodePdln,
                $aturan['required'],
                $direktoriUnggahAbsolut,
                $daftarFileTerunggah
            );
            if ($jalurRelatif !== null) {
                $berkasTersimpan[$kunciBerkas] = $jalurRelatif;
            }
        }

        $nilaiFileSyaratJson = json_encode($berkasTersimpan, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        // Simpan ke tabel `paspor_exit_permit` secara transaksional (tanpa mengubah progres_persen pdln)
        $koneksiDatabase->beginTransaction();

        $stmtSimpan = $koneksiDatabase->prepare(
            "INSERT INTO paspor_exit_permit (
                id_pdln, jenis_proses, file_syarat_paspor, status_saat_ini, tgl_kirim
             ) VALUES (
                :id_pdln, :jenis_proses, :file_syarat_paspor, 'Menunggu Fisik di KUI', CURRENT_TIMESTAMP
             ) RETURNING id_proses_paspor"
        );
        $stmtSimpan->execute([
            ':id_pdln'            => $idPdln,
            ':jenis_proses'       => $jenisProses,
            ':file_syarat_paspor' => $nilaiFileSyaratJson,
        ]);
        $stmtSimpan->fetchColumn();

        $koneksiDatabase->commit();

        $_SESSION['success'] = "Pengajuan {$jenisProses} untuk {$kodePdln} berhasil dikirim! Status saat ini: Menunggu Fisik di KUI.";
        header('Location: ../pdln-user.php#pdln/progress');
        exit;
    } catch (Throwable $kesalahanSistem) {
        if ($koneksiDatabase->inTransaction()) {
            $koneksiDatabase->rollBack();
        }
        foreach ($daftarFileTerunggah as $lokasiFileGagal) {
            if (is_file($lokasiFileGagal)) {
                @unlink($lokasiFileGagal);
            }
        }

        $_SESSION['error'] = 'Gagal mengirim pengajuan Paspor / Exit Permit: ' . $kesalahanSistem->getMessage();
        if ($dariHalamanMandiri) {
            $tujuanError = 'pdln-paspor-submit.php' . ($idPdlnRedirect > 0 ? '?id_pdln=' . $idPdlnRedirect : '');
            header('Location: ' . $tujuanError);
        } else {
            header('Location: ../pdln-user.php#pdln/progress');
        }
        exit;
    }
}

// ============================================================================
// BAGIAN B: TAMPILAN FORMULIR HTML MANDIRI (GET)
// ============================================================================
$daftarPdlnUser = getPdlnByUser($koneksiDatabase, $idPengguna);
$daftarPdlnSiapPaspor = [];
foreach ($daftarPdlnUser as $itemPdln) {
    $sudahDisetujui = (($itemPdln['st'] ?? '') === 'disetujui' || (int)($itemPdln['prog'] ?? 0) === 100);
    $wajibPaspor    = (strcasecmp(trim((string)($itemPdln['wajib_paspor'] ?? 'Tidak')), 'Ya') === 0);
    if ($sudahDisetujui && $wajibPaspor && empty($itemPdln['has_paspor_dinas'])) {
        $daftarPdlnSiapPaspor[] = $itemPdln;
    }
}

$idPdlnDipilih = isset($_GET['id_pdln']) && ctype_digit((string)$_GET['id_pdln']) ? (int)$_GET['id_pdln'] : 0;
if ($idPdlnDipilih === 0 && !empty($daftarPdlnSiapPaspor)) {
    $idPdlnDipilih = (int)$daftarPdlnSiapPaspor[0]['id_pdln'];
}

$awalanJalur       = '../';
$judulHalaman      = 'Ajukan Paspor Dinas & Exit Permit — I/O Service PNJ';
$pesanKesalahan    = $_SESSION['error'] ?? null;
$pesanBerhasil     = $_SESSION['success'] ?? null;
include __DIR__ . '/../includes/header.php';
?>
<section class="page active" id="page-paspor-pdln">
  <div class="wrap">
    <div class="crumb">
      <a href="../index.php" data-i18n="n_home">Beranda</a> /
      <a href="../pdln-user.php#pdln/progress">PDLN</a> /
      <b data-i18n="pm_title">Ajukan Paspor / Exit Permit</b>
    </div>

    <div class="fhead">
      <h2 class="ftitle">Paspor Dinas<em>&amp; Exit Permit</em></h2>
      <p class="fsub" data-i18n="pm_sub">Pilih jenis pengurusan dan unggah berkas persyaratan Paspor Dinas atau Exit Permit.</p>
    </div>

    <?php if (!empty($pesanKesalahan)): ?>
      <div class="flash-alert err">
        <?= htmlspecialchars((string)$pesanKesalahan, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($pesanBerhasil)): ?>
      <div class="flash-alert ok">
        <?= htmlspecialchars((string)$pesanBerhasil, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <div class="auth-notice pnj-notice" style="margin-bottom:20px">
      <div class="notice-content">
        <b data-i18n="pm_note_t">Catatan Ketentuan Pengisian</b>
        <p data-i18n="pm_note_d">Formulir ini khusus untuk pengurusan Paspor Dinas (sampul biru) dan Exit Permit Kemenlu — bukan paspor biasa/pribadi, dan utamanya diperuntukkan bagi Dosen &amp; Tendik (atau mahasiswa delegasi resmi Setneg). Formulir hanya dapat diisi apabila Anda memilih "Ya" pada kebutuhan Paspor Dinas di form awal PDLN dan SP Setneg telah diterbitkan oleh admin.</p>
      </div>
    </div>

    <?php if (empty($daftarPdlnSiapPaspor)): ?>
      <div class="shell" style="text-align:center;padding:36px 24px">
        <p style="margin:0 0 16px;color:var(--muted)">
          Belum ada pengajuan PDLN berstatus Disetujui (100%) dengan kebutuhan Paspor Dinas / Exit Permit yang siap diajukan.
        </p>
        <a href="../pdln-user.php#pdln/progress" class="btn main">Kembali ke Progress PDLN</a>
      </div>
    <?php else: ?>
      <form class="shell" id="f-paspor-pdln" action="pdln-paspor-submit.php" method="POST" enctype="multipart/form-data" data-mod="PDLN" novalidate>
        <input type="hidden" name="from_page" value="standalone">

        <div class="sec"><span class="num">01</span><h3>Pilih Pengajuan PDLN &amp; Jenis Pengurusan</h3><i class="dash"></i></div>
        <div class="grid">
          <div class="f full">
            <label for="pmIdPdln">Pengajuan PDLN Terkait (Disetujui 100%)</label>
            <select name="id_pdln" id="pmIdPdln" required>
              <?php foreach ($daftarPdlnSiapPaspor as $barisSiap): ?>
                <?php $idItem = (int)$barisSiap['id_pdln']; ?>
                <option value="<?= $idItem ?>" <?= $idItem === $idPdlnDipilih ? 'selected' : '' ?>>
                  <?= htmlspecialchars(($barisSiap['kode_pdln'] ?? ('PDLN-' . $idItem)) . ' — ' . ($barisSiap['kegiatan'] ?? '-') . ' (' . ($barisSiap['neg'] ?? '-') . ')', ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="f full">
            <label data-i18n="pm_jenis">Jenis Pengurusan</label>
            <div class="prog-radio-list paspor-radio-row" role="radiogroup" aria-label="Jenis Pengurusan Paspor / Exit Permit">
              <label class="prog-radio-card">
                <input type="radio" name="jenis_proses" value="Exit Permit" checked>
                <span class="prog-radio-mark" aria-hidden="true"></span>
                <span class="prog-radio-txt" data-i18n="pm_opt_exit">Exit Permit</span>
              </label>
              <label class="prog-radio-card">
                <input type="radio" name="jenis_proses" value="Paspor Baru">
                <span class="prog-radio-mark" aria-hidden="true"></span>
                <span class="prog-radio-txt" data-i18n="pm_opt_paspor">Paspor Dinas Baru</span>
              </label>
            </div>
            <small style="display:block;margin-top:8px;color:var(--muted);line-height:1.55" data-i18n="pm_jenis_h"><strong>Exit Permit:</strong> pilih jika sudah memiliki Paspor Dinas (biru) aktif dari dinas sebelumnya. <strong>Paspor Dinas Baru:</strong> pilih jika belum memiliki Paspor Dinas atau masa berlakunya habis (pembuatan Paspor Dinas baru di Kemenlu memang baru bisa diajukan setelah SP Setneg terbit).</small>
          </div>
        </div>

        <div class="sec"><span class="num">02</span><h3>Unggah Berkas Persyaratan</h3><i class="dash"></i></div>

        <!-- BLOK BERKAS KHUSUS: EXIT PERMIT -->
        <div id="pmFieldsExit" class="grid">
          <div class="f">
            <div class="lrow"><label for="pmExitPaspor" data-i18n="pm_exit_paspor">Scan Paspor Dinas Fisik (Halaman Biodata)</label></div>
            <div class="drop">
              <input type="file" name="file_exit_paspor_dinas" id="pmExitPaspor" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui">
                <span class="ico"></span>
                <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
                <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
              </div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label for="pmExitSetneg" data-i18n="pm_sp_setneg">Surat Persetujuan Setneg (SP Setneg)</label></div>
            <div class="drop">
              <input type="file" name="file_exit_sp_setneg" id="pmExitSetneg" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui">
                <span class="ico"></span>
                <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
                <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
              </div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f full">
            <div class="lrow"><label for="pmExitPendukung" data-i18n="pm_exit_pendukung">Surat Tugas / Undangan Kegiatan</label></div>
            <div class="drop">
              <input type="file" name="file_exit_pendukung" id="pmExitPendukung" accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui">
                <span class="ico"></span>
                <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
                <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
              </div>
              <ul class="files"></ul>
            </div>
          </div>
        </div>

        <!-- BLOK BERKAS KHUSUS: PASPOR BARU -->
        <div id="pmFieldsBaru" class="grid is-hidden">
          <div class="f">
            <div class="lrow"><label for="pmBaruKtp" data-i18n="pm_baru_ktp">Scan KTP</label></div>
            <div class="drop">
              <input type="file" name="file_baru_ktp" id="pmBaruKtp" required disabled accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui">
                <span class="ico"></span>
                <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
                <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
              </div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label for="pmBaruSk" data-i18n="pm_baru_sk">SK Kepegawaian / Surat Tugas</label></div>
            <div class="drop">
              <input type="file" name="file_baru_sk_tugas" id="pmBaruSk" required disabled accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui">
                <span class="ico"></span>
                <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
                <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
              </div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label for="pmBaruFoto" data-i18n="pm_baru_foto">Pas Foto Berwarna</label></div>
            <div class="drop">
              <input type="file" name="file_baru_foto" id="pmBaruFoto" required disabled accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui">
                <span class="ico"></span>
                <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
                <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
              </div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label for="pmBaruSetneg" data-i18n="pm_sp_setneg">Surat Persetujuan Setneg (SP Setneg)</label></div>
            <div class="drop">
              <input type="file" name="file_baru_sp_setneg" id="pmBaruSetneg" required disabled accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui">
                <span class="ico"></span>
                <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
                <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
              </div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f full">
            <div class="lrow"><label for="pmBaruPendukung" data-i18n="pm_baru_pendukung">Kartu Pegawai / Akta Lahir</label></div>
            <div class="drop">
              <input type="file" name="file_baru_pendukung" id="pmBaruPendukung" disabled accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui">
                <span class="ico"></span>
                <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
                <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
              </div>
              <ul class="files"></ul>
            </div>
          </div>
        </div>

        <div class="actions">
          <span class="hint" data-i18n="hint_req">* wajib diisi</span>
          <a href="../pdln-user.php#pdln/progress" class="btn ghost" data-i18n="batal">Batal</a>
          <button type="submit" class="btn main" data-i18n="pm_submit">Kirim Pengajuan</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>

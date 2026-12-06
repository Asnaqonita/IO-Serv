<?php
/**
 * ============================================================================
 * PROSES VERIFIKASI PDLN, UPLOAD SP SETNEG FINAL, & UPDATE PASPOR OLEH ADMIN
 * (process/admin-pdln-update.php)
 * ============================================================================
 * Menangani penyimpanan dari halaman detail PDLN admin (`page-admin/pdln-detail.php`):
 * 1. Memvalidasi sesi login Administrator KUI.
 * 2. Memperbarui status tahapan PDLN, persentase progres (0-100%), status
 *    wajib_paspor (Ya/Tidak), catatan_admin, dan verified_by_admin pada tabel `pdln`.
 * 3. Jika admin mengunggah PDF SP Setneg Final (validasi .pdf, maks 10 MB,
 *    header biner %PDF), menyimpan file ke `uploads/pdln/sp_setneg/` serta
 *    menyimpan/memperbarui baris di tabel `sp_setneg`.
 * 4. Jika pemohon sudah mengajukan Paspor Dinas / Exit Permit dan admin memilih
 *    status paspor baru, memperbarui kolom `status_saat_ini` di `paspor_exit_permit`.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// ============================================================================
// BAGIAN 1: VALIDASI SESI LOGIN ADMIN & PARAMETER FORMULIR (POST)
// ============================================================================
// Memastikan hanya administrator yang sudah login yang boleh mengubah status
// PDLN, dan memastikan ID pengajuan berupa angka bulat positif yang valid.
if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_user'])) {
    $_SESSION['error'] = 'Sesi administrator tidak valid. Silakan login kembali.';
    header('Location: ../page-admin/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../page-admin/pdln.php');
    exit;
}

$idPdln = isset($_POST['id_pdln']) && ctype_digit((string)$_POST['id_pdln']) ? (int)$_POST['id_pdln'] : 0;
if ($idPdln <= 0) {
    $_SESSION['error'] = 'Parameter pengajuan PDLN tidak valid.';
    header('Location: ../page-admin/pdln.php');
    exit;
}

$redirectUrl  = '../page-admin/pdln-detail.php?id=' . $idPdln;
$idAdminAktif = isset($_SESSION['admin_user']['id_admin']) ? (int)$_SESSION['admin_user']['id_admin'] : null;

// ============================================================================
// BAGIAN 2: PEMETAAN TAHAP STATUS PDLN KE PERSENTASE PROGRES (0% - 100%)
// ============================================================================
// Setiap kode tahap status otomatis dipasangkan dengan angka persentase kelipatan
// 20% agar tampilan progress bar di sisi user dan dashboard admin selalu sinkron.
$petaStatusProgres = [
    'baru'          => 0,
    'verifikasi'    => 20,
    'proses_kampus' => 40,
    'setneg'        => 60,
    'proses_akhir'  => 80,
    'disetujui'     => 100,
    'ditolak'       => 0,
];

$statusBaru = strtolower(trim((string)($_POST['status_pdln'] ?? 'baru')));
if (!array_key_exists($statusBaru, $petaStatusProgres)) {
    $statusBaru = 'baru';
}
$progresBaru = $petaStatusProgres[$statusBaru];

$wajibPaspor = (strcasecmp(trim((string)($_POST['wajib_paspor'] ?? 'Tidak')), 'Ya') === 0) ? 'Ya' : 'Tidak';
$catatanAdmin = trim((string)($_POST['catatan_admin'] ?? ''));
$nomorSpSetneg = trim((string)($_POST['nomor_sp_setneg'] ?? ''));
$statusPasporBaru = trim((string)($_POST['paspor_status'] ?? ''));

// ============================================================================
// BAGIAN 3: VALIDASI & PENYIMPANAN FILE PDF SP SETNEG FINAL (OPSIONAL)
// ============================================================================
// Hanya berjalan jika admin memilih file baru pada kotak upload SP Setneg.
// Memeriksa ukuran (maks 10 MB), ekstensi .pdf, dan 4 byte awal isi file (%PDF)
// agar aman dari file palsu, lalu menyimpannya ke uploads/pdln/sp_setneg/.
$lokasiSpFinalBaru = null;
if (isset($_FILES['file_sp_final']) && ($_FILES['file_sp_final']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $kodeError = (int)($_FILES['file_sp_final']['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($kodeError !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = 'Gagal mengunggah file SP Setneg Final (kode error: ' . $kodeError . ').';
        header('Location: ' . $redirectUrl);
        exit;
    }

    $ukuranFile = (int)($_FILES['file_sp_final']['size'] ?? 0);
    if ($ukuranFile <= 0 || $ukuranFile > 10 * 1024 * 1024) {
        $_SESSION['error'] = 'Ukuran file SP Setneg Final maksimal 10 MB.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    $namaAsli = (string)($_FILES['file_sp_final']['name'] ?? '');
    $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
    if ($ekstensi !== 'pdf') {
        $_SESSION['error'] = 'File SP Setneg Final wajib berformat PDF (.pdf).';
        header('Location: ' . $redirectUrl);
        exit;
    }

    // Validasi 4 byte awal isi file harus "%PDF"
    $tmpPath = (string)($_FILES['file_sp_final']['tmp_name'] ?? '');
    $handle  = @fopen($tmpPath, 'rb');
    $header  = $handle ? fread($handle, 4) : '';
    if ($handle) {
        fclose($handle);
    }
    if ($header !== '%PDF') {
        $_SESSION['error'] = 'File yang diunggah bukan dokumen PDF yang valid.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    $subFolder   = 'uploads/pdln/sp_setneg';
    $folderFisik = __DIR__ . '/../' . $subFolder;
    if (!is_dir($folderFisik) && !@mkdir($folderFisik, 0755, true)) {
        $_SESSION['error'] = 'Gagal membuat folder penyimpanan SP Setneg di server.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    $namaFileBaru = sprintf('sp_setneg_pdln_%d_%s.pdf', $idPdln, date('Ymd_His'));
    $tujuanFisik  = $folderFisik . '/' . $namaFileBaru;
    if (!move_uploaded_file($tmpPath, $tujuanFisik)) {
        $_SESSION['error'] = 'Gagal memindahkan file SP Setneg ke direktori server.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    $lokasiSpFinalBaru = $subFolder . '/' . $namaFileBaru;

    // Jika admin mengunggah SP Setneg Final, otomatis set status menjadi disetujui (100%)
    if ($statusBaru !== 'ditolak') {
        $statusBaru  = 'disetujui';
        $progresBaru = 100;
    }
}

// ============================================================================
// BAGIAN 4: TRANSAKSI UPDATE DATABASE (TABEL pdln, sp_setneg, paspor_exit_permit)
// ============================================================================
// Menggunakan beginTransaction() supaya perubahan di ketiga tabel tersimpan
// serempak. Jika salah satu gagal, rollBack() membatalkan semua agar data konsisten.
try {
    $koneksiDatabase->beginTransaction();

    // 1. Update data utama pada tabel `pdln`
    $stmtPdln = $koneksiDatabase->prepare(
        "UPDATE pdln
         SET status_pdln = :status_pdln,
             progres_persen = :progres_persen,
             wajib_paspor = :wajib_paspor,
             catatan_admin = :catatan_admin,
             verified_by_admin = :id_admin
         WHERE id_pdln = :id_pdln"
    );
    $stmtPdln->execute([
        ':status_pdln'    => $statusBaru,
        ':progres_persen' => $progresBaru,
        ':wajib_paspor'   => $wajibPaspor,
        ':catatan_admin'  => $catatanAdmin !== '' ? $catatanAdmin : null,
        ':id_admin'       => $idAdminAktif,
        ':id_pdln'        => $idPdln,
    ]);

    // 2. Simpan atau perbarui data pada tabel `sp_setneg` jika ada file SP baru atau nomor SP
    $stmtCekSp = $koneksiDatabase->prepare("SELECT id_sp_setneg FROM sp_setneg WHERE id_pdln = :id_pdln ORDER BY id_sp_setneg DESC LIMIT 1");
    $stmtCekSp->execute([':id_pdln' => $idPdln]);
    $idSpAda = $stmtCekSp->fetchColumn();

    if ($lokasiSpFinalBaru !== null) {
        if ($idSpAda) {
            $stmtUpdSp = $koneksiDatabase->prepare(
                "UPDATE sp_setneg
                 SET nomor_sp_setneg = :nomor_sp,
                     file_sp_final = :file_sp,
                     tgl_terbit_setneg = CURRENT_DATE,
                     uploaded_by_admin = :id_admin,
                     waktu_upload = CURRENT_TIMESTAMP
                 WHERE id_sp_setneg = :id_sp"
            );
            $stmtUpdSp->execute([
                ':nomor_sp' => $nomorSpSetneg !== '' ? $nomorSpSetneg : null,
                ':file_sp'  => $lokasiSpFinalBaru,
                ':id_admin' => $idAdminAktif,
                ':id_sp'    => (int)$idSpAda,
            ]);
        } else {
            $stmtInsSp = $koneksiDatabase->prepare(
                "INSERT INTO sp_setneg (id_pdln, nomor_sp_setneg, file_sp_final, tgl_terbit_setneg, uploaded_by_admin)
                 VALUES (:id_pdln, :nomor_sp, :file_sp, CURRENT_DATE, :id_admin)"
            );
            $stmtInsSp->execute([
                ':id_pdln'  => $idPdln,
                ':nomor_sp' => $nomorSpSetneg !== '' ? $nomorSpSetneg : null,
                ':file_sp'  => $lokasiSpFinalBaru,
                ':id_admin' => $idAdminAktif,
            ]);
        }
    } elseif ($idSpAda && $nomorSpSetneg !== '') {
        $stmtUpdNoSp = $koneksiDatabase->prepare(
            "UPDATE sp_setneg SET nomor_sp_setneg = :nomor_sp WHERE id_sp_setneg = :id_sp"
        );
        $stmtUpdNoSp->execute([
            ':nomor_sp' => $nomorSpSetneg,
            ':id_sp'    => (int)$idSpAda,
        ]);
    }

    // 3. Update status Paspor Dinas / Exit Permit (jika barisnya ada dan status dipilih)
    $daftarStatusPasporValid = [
        'Menunggu Fisik di KUI',
        'Sedang Diproses Kemenlu',
        'Selesai - Siap Diambil',
        'Perlu Perbaikan Berkas',
    ];
    if ($statusPasporBaru !== '' && in_array($statusPasporBaru, $daftarStatusPasporValid, true)) {
        $stmtUpdPaspor = $koneksiDatabase->prepare(
            "UPDATE paspor_exit_permit
             SET status_saat_ini = :st_paspor
             WHERE id_pdln = :id_pdln"
        );
        $stmtUpdPaspor->execute([
            ':st_paspor' => $statusPasporBaru,
            ':id_pdln'   => $idPdln,
        ]);
    }

    $koneksiDatabase->commit();

    $_SESSION['success'] = $lokasiSpFinalBaru !== null
        ? 'SP Setneg Final berhasil diunggah dan status PDLN diperbarui menjadi Disetujui (100%)!'
        : 'Perubahan status dan verifikasi PDLN berhasil disimpan.';
} catch (Throwable $kesalahanDb) {
    if ($koneksiDatabase->inTransaction()) {
        $koneksiDatabase->rollBack();
    }
    $_SESSION['error'] = 'Gagal menyimpan pembaruan PDLN: ' . $kesalahanDb->getMessage();
}

header('Location: ' . $redirectUrl);
exit;

<?php
/**
 * ============================================================================
 * PROSES UPLOAD SURAT RESMI BER-TTD & UPDATE STATUS OLEH ADMIN
 * (process/admin-upload-surat.php)
 * ============================================================================
 * Menangani pengiriman form pengesahan surat resmi dari `page-admin/preview-surat.php`:
 * - Memvalidasi sesi login Admin KUI.
 * - Mengunggah file PDF surat resmi yang sudah ditandatangani pimpinan KUI ke
 *   `uploads/outbound/resmi/` atau `uploads/inbound/resmi/`.
 * - Menyimpan path file ke kolom `file_surat_resmi` (tabel `outbound`) atau
 *   `file_loa_resmi` (tabel `inbound`), sekaligus memperbarui status, progress,
 *   `catatan_admin`, dan `verified_by_admin` di PostgreSQL.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_user'])) {
    $_SESSION['error'] = 'Sesi administrator tidak valid. Silakan login kembali.';
    header('Location: ../page-admin/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../page-admin/dashboard.php');
    exit;
}

$jenisDokumen  = strtolower(trim((string)($_POST['type'] ?? 'outbound')));
$idPengajuan   = isset($_POST['id']) && ctype_digit((string)$_POST['id']) ? (int)$_POST['id'] : 0;
$apakahInbound = ($jenisDokumen === 'inbound');
$redirectUrl   = '../page-admin/preview-surat.php?type=' . ($apakahInbound ? 'inbound' : 'outbound') . '&id=' . $idPengajuan;

if (!in_array($jenisDokumen, ['outbound', 'inbound'], true) || $idPengajuan <= 0) {
    $_SESSION['error'] = 'Parameter pengajuan tidak valid.';
    header('Location: ../page-admin/outbound.php');
    exit;
}

$statusBaru   = trim((string)($_POST['status_dokumen'] ?? ''));
$catatanAdmin = trim((string)($_POST['catatan_admin'] ?? ''));
$idAdminAktif = isset($_SESSION['admin_user']['id_admin']) ? (int)$_SESSION['admin_user']['id_admin'] : null;

$daftarStatusValid = [
    'Disetujui - Surat Resmi Terbit',
    'Tahap 1 - Baru Masuk',
    'Sedang Diverifikasi KUI',
    'Menunggu TTD Pimpinan',
    'Perlu Revisi',
];
if (!in_array($statusBaru, $daftarStatusValid, true)) {
    $statusBaru = 'Sedang Diverifikasi KUI';
}

// PENJELASAN PROSES VALIDASI & PENYIMPANAN FILE SURAT RESMI:
// Bagian ini hanya berjalan jika admin memilih file baru pada input file_surat_resmi.
// Jika admin hanya ingin memperbarui status atau catatan tanpa mengunggah ulang PDF,
// nilai $lokasiFileResmiBaru tetap null sehingga file surat resmi lama di DB tidak terhapus.
$lokasiFileResmiBaru = null;
if (isset($_FILES['file_surat_resmi']) && ($_FILES['file_surat_resmi']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $kodeError = (int)($_FILES['file_surat_resmi']['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($kodeError !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = 'Gagal mengunggah file surat resmi (kode error: ' . $kodeError . ').';
        header('Location: ' . $redirectUrl);
        exit;
    }

    // Batas ukuran file maksimal 10 MB (10 * 1024 * 1024 byte)
    $ukuranFile = (int)($_FILES['file_surat_resmi']['size'] ?? 0);
    if ($ukuranFile <= 0 || $ukuranFile > 10 * 1024 * 1024) {
        $_SESSION['error'] = 'Ukuran file surat resmi maksimal 10 MB.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    // Cek ekstensi nama file harus .pdf
    $namaAsli = (string)($_FILES['file_surat_resmi']['name'] ?? '');
    $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
    if ($ekstensi !== 'pdf') {
        $_SESSION['error'] = 'Surat resmi yang sudah ditandatangani wajib berformat PDF (.pdf).';
        header('Location: ' . $redirectUrl);
        exit;
    }

    // VALIDASI KEAMANAN ISI FILE (MAGIC BYTES):
    // Semua file PDF asli selalu diawali 4 karakter biner "%PDF" di awal isinya.
    // Pengecekan ini mencegah file berbahaya (misal skrip PHP) yang hanya diganti namanya jadi .pdf.
    $tmpPath = (string)($_FILES['file_surat_resmi']['tmp_name'] ?? '');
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

    // Tentukan folder penyimpanan sesuai modul (outbound/resmi atau inbound/resmi).
    // Jika foldernya belum ada di server, mkdir(..., 0755, true) akan membuatnya otomatis.
    $subFolder   = $apakahInbound ? 'uploads/inbound/resmi' : 'uploads/outbound/resmi';
    $folderFisik = __DIR__ . '/../' . $subFolder;
    if (!is_dir($folderFisik) && !@mkdir($folderFisik, 0755, true)) {
        $_SESSION['error'] = 'Gagal membuat folder penyimpanan surat resmi di server.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    // Susun nama file unik menggunakan ID pengajuan dan stempel waktu (YYYYMMDD_His)
    // agar file tidak pernah saling menimpa jika admin mengunggah revisi surat resmi.
    $namaFileBaru = sprintf(
        'surat_resmi_%s_%d_%s.pdf',
        $apakahInbound ? 'inbound' : 'outbound',
        $idPengajuan,
        date('Ymd_His')
    );
    $tujuanFisik = $folderFisik . '/' . $namaFileBaru;
    if (!move_uploaded_file($tmpPath, $tujuanFisik)) {
        $_SESSION['error'] = 'Gagal memindahkan file surat resmi ke direktori server.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    // Simpan jalur relatif (tanpa ../) agar bisa dipakai baik dari halaman user maupun halaman admin
    $lokasiFileResmiBaru = $subFolder . '/' . $namaFileBaru;

    // Jika admin mengunggah file PDF resmi sementara dropdown status masih tahap awal,
    // otomatis ubah status menjadi "Disetujui - Surat Resmi Terbit" agar langsung muncul di sisi pemohon.
    if ($statusBaru === 'Tahap 1 - Baru Masuk' || $statusBaru === 'Sedang Diverifikasi KUI' || $statusBaru === 'Menunggu TTD Pimpinan') {
        $statusBaru = 'Disetujui - Surat Resmi Terbit';
    }
}

// Pemetaan persentase progres pengajuan berdasarkan status yang dipilih admin
$nilaiProgress = 60;
if ($statusBaru === 'Disetujui - Surat Resmi Terbit') {
    $nilaiProgress = 100;
} elseif ($statusBaru === 'Menunggu TTD Pimpinan') {
    $nilaiProgress = 80;
} elseif ($statusBaru === 'Perlu Revisi') {
    $nilaiProgress = 30;
} elseif ($statusBaru === 'Tahap 1 - Baru Masuk') {
    $nilaiProgress = 40;
}

// PENJELASAN DUA SKENARIO UPDATE DATABASE:
// - Untuk Inbound, path surat resmi disimpan ke kolom `file_loa_resmi` pada tabel `inbound`.
// - Untuk Outbound, path surat resmi disimpan ke kolom `file_surat_resmi` pada tabel `outbound`.
// - Jika $lokasiFileResmiBaru !== null (ada file baru), kolom file ikut diperbarui.
// - Jika $lokasiFileResmiBaru === null (tidak ada file baru), hanya status, catatan, dan progress
//   yang diperbarui sehingga file surat resmi yang pernah diunggah sebelumnya tetap aman.
try {
    if ($apakahInbound) {
        if ($lokasiFileResmiBaru !== null) {
            $stmt = $koneksiDatabase->prepare(
                "UPDATE inbound
                 SET file_loa_resmi = :file_resmi,
                     status_inbound = :status_baru,
                     catatan_admin = :catatan,
                     verified_by_admin = :id_admin,
                     progress = :progress
                 WHERE id_inbound = :id"
            );
            $stmt->execute([
                ':file_resmi'  => $lokasiFileResmiBaru,
                ':status_baru' => $statusBaru,
                ':catatan'     => $catatanAdmin !== '' ? $catatanAdmin : null,
                ':id_admin'    => $idAdminAktif,
                ':progress'    => $nilaiProgress,
                ':id'          => $idPengajuan,
            ]);
        } else {
            $stmt = $koneksiDatabase->prepare(
                "UPDATE inbound
                 SET status_inbound = :status_baru,
                     catatan_admin = :catatan,
                     verified_by_admin = :id_admin,
                     progress = :progress
                 WHERE id_inbound = :id"
            );
            $stmt->execute([
                ':status_baru' => $statusBaru,
                ':catatan'     => $catatanAdmin !== '' ? $catatanAdmin : null,
                ':id_admin'    => $idAdminAktif,
                ':progress'    => $nilaiProgress,
                ':id'          => $idPengajuan,
            ]);
        }
    } else {
        if ($lokasiFileResmiBaru !== null) {
            $stmt = $koneksiDatabase->prepare(
                "UPDATE outbound
                 SET file_surat_resmi = :file_resmi,
                     status_outbound = :status_baru,
                     catatan_admin = :catatan,
                     verified_by_admin = :id_admin,
                     progress = :progress
                 WHERE id_outbound = :id"
            );
            $stmt->execute([
                ':file_resmi'  => $lokasiFileResmiBaru,
                ':status_baru' => $statusBaru,
                ':catatan'     => $catatanAdmin !== '' ? $catatanAdmin : null,
                ':id_admin'    => $idAdminAktif,
                ':progress'    => $nilaiProgress,
                ':id'          => $idPengajuan,
            ]);
        } else {
            $stmt = $koneksiDatabase->prepare(
                "UPDATE outbound
                 SET status_outbound = :status_baru,
                     catatan_admin = :catatan,
                     verified_by_admin = :id_admin,
                     progress = :progress
                 WHERE id_outbound = :id"
            );
            $stmt->execute([
                ':status_baru' => $statusBaru,
                ':catatan'     => $catatanAdmin !== '' ? $catatanAdmin : null,
                ':id_admin'    => $idAdminAktif,
                ':progress'    => $nilaiProgress,
                ':id'          => $idPengajuan,
            ]);
        }
    }

    $_SESSION['success'] = $lokasiFileResmiBaru !== null
        ? 'Surat resmi (sudah TTD) berhasil diunggah dan langsung tersedia di halaman Riwayat Pengajuan pemohon!'
        : 'Status dan catatan pengajuan berhasil diperbarui.';
} catch (Throwable $kesalahanDb) {
    $_SESSION['error'] = 'Gagal menyimpan pengesahan ke database: ' . $kesalahanDb->getMessage();
}

header('Location: ' . $redirectUrl);
exit;

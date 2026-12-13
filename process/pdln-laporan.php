<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN LAPORAN KEGIATAN PDLN (process/pdln-laporan.php)
 * ============================================================================
 * Target pengiriman (`action="process/pdln-laporan.php"`) dari formulir
 * `#f-laporan` pada halaman `pdln-user.php` (Sub-menu Laporan Kegiatan).
 *
 * ALUR KERJA:
 * 1. Memastikan sesi pengguna aktif (Mahasiswa / Sivitas PNJ) dan metode POST.
 * 2. Memverifikasi kepemilikan pengajuan PDLN (Anti-IDOR) dan memastikan
 *    pengajuan terkait sudah berstatus Disetujui (100%).
 * 3. Memvalidasi & menyimpan berkas unggahan (`file_laporan_akhir` wajib,
 *    `dokumentasi_kegiatan` wajib, `file_sp_setneg_user` opsional; PDF/JPG/PNG ≤ 5 MB)
 *    ke folder `uploads/pdln/`.
 * 4. Menyimpan data laporan ke tabel `laporan_pdln` di PostgreSQL lalu
 *    mengarahkan kembali ke `pdln-user.php#pdln/progress` dengan pesan sukses.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pdln-user.php#pdln/laporan');
    exit;
}

$idPenggunaSesi = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
$peranSesi      = strtolower(trim((string)($_SESSION['user']['role'] ?? $_SESSION['role'] ?? '')));

if (empty($idPenggunaSesi) || !ctype_digit((string)$idPenggunaSesi) || (int)$idPenggunaSesi <= 0) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu untuk mengirimkan Laporan Kegiatan PDLN.';
    header('Location: ../pdln-user.php#pdln/laporan');
    exit;
}

if (in_array($peranSesi, ['eksternal', 'mhl', 'mahasiswa_luar'], true)) {
    $_SESSION['error'] = 'Layanan Laporan Kegiatan PDLN hanya tersedia untuk Mahasiswa dan Sivitas PNJ.';
    header('Location: ../pdln-user.php#pdln/laporan');
    exit;
}

$idUser         = (int)$idPenggunaSesi;
$idPdln         = (int)($_POST['id_pdln'] ?? 0);
$ringkasanHasil = trim((string)($_POST['ringkasan_hasil'] ?? ''));
$tindakLanjut   = trim((string)($_POST['tindak_lanjut'] ?? ''));

if ($idPdln <= 0) {
    $_SESSION['error'] = 'Silakan pilih pengajuan PDLN terkait yang sudah disetujui.';
    header('Location: ../pdln-user.php#pdln/laporan');
    exit;
}

if ($ringkasanHasil === '' || $tindakLanjut === '') {
    $_SESSION['error'] = 'Ringkasan hasil kegiatan dan capaian/tindak lanjut wajib diisi.';
    header('Location: ../pdln-user.php#pdln/laporan');
    exit;
}

/**
 * Helper upload berkas laporan PDLN (PDF/JPG/JPEG/PNG, maks 5 MB).
 */
function simpanBerkasLaporanPdln(string $namaField, string $kodePdln, bool $wajib): ?string
{
    if (!isset($_FILES[$namaField]) || $_FILES[$namaField]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($wajib) {
            throw new RuntimeException('Berkas wajib (' . $namaField . ') belum diunggah.');
        }
        return null;
    }

    $berkas = $_FILES[$namaField];
    if ((int)$berkas['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah berkas ' . $namaField . ' (kode error: ' . (int)$berkas['error'] . ').');
    }

    $maksUkuran = 5 * 1024 * 1024; // 5 MB
    if ((int)$berkas['size'] > $maksUkuran) {
        throw new RuntimeException('Ukuran berkas ' . $namaField . ' melebihi batas maksimal 5 MB.');
    }

    $namaAsli = (string)($berkas['name'] ?? 'file');
    $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
    if (!in_array($ekstensi, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
        throw new RuntimeException('Format berkas ' . $namaField . ' harus PDF, JPG, JPEG, atau PNG.');
    }

    $folderTujuan = __DIR__ . '/../uploads/pdln';
    if (!is_dir($folderTujuan) && !mkdir($folderTujuan, 0755, true) && !is_dir($folderTujuan)) {
        throw new RuntimeException('Folder penyimpanan uploads/pdln tidak dapat dibuat.');
    }

    $kodeAman = preg_replace('/[^A-Za-z0-9\-_]/', '_', $kodePdln);
    $namaBaru = $kodeAman . '_' . $namaField . '_' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $ekstensi;
    $jalurAbsolut = $folderTujuan . '/' . $namaBaru;

    if (!move_uploaded_file($berkas['tmp_name'], $jalurAbsolut)) {
        throw new RuntimeException('Gagal memindahkan berkas ' . $namaField . ' ke server.');
    }

    return 'uploads/pdln/' . $namaBaru;
}

try {
    // 1. Verifikasi kepemilikan PDLN (Anti-IDOR) dan pastikan sudah disetujui
    $stmtCek = $koneksiDatabase->prepare(
        "SELECT id_pdln, kode_pdln, status_pdln, progres_persen
         FROM public.pdln
         WHERE id_pdln = :id_pdln AND id_user = :id_user
         LIMIT 1"
    );
    $stmtCek->execute([
        ':id_pdln' => $idPdln,
        ':id_user' => $idUser,
    ]);
    $dataPdln = $stmtCek->fetch(PDO::FETCH_ASSOC);

    if (!$dataPdln) {
        throw new RuntimeException('Data pengajuan PDLN tidak ditemukan atau bukan milik akun Anda.');
    }

    $statusLower = strtolower(trim((string)($dataPdln['status_pdln'] ?? '')));
    $progresVal  = (int)($dataPdln['progres_persen'] ?? 0);
    $sudahDisetujui = ($progresVal >= 100)
        || strpos($statusLower, 'disetujui') !== false
        || strpos($statusLower, 'selesai') !== false
        || strpos($statusLower, 'terbit') !== false;

    if (!$sudahDisetujui) {
        throw new RuntimeException('Laporan Kegiatan hanya dapat dikirim untuk pengajuan PDLN yang sudah Disetujui (100%).');
    }

    // 2. Cek apakah laporan sudah pernah dikirim sebelumnya
    $stmtSudah = $koneksiDatabase->prepare("SELECT id_laporan FROM public.laporan_pdln WHERE id_pdln = :id_pdln LIMIT 1");
    $stmtSudah->execute([':id_pdln' => $idPdln]);
    if ($stmtSudah->fetchColumn()) {
        throw new RuntimeException('Laporan Kegiatan untuk pengajuan PDLN ini sudah pernah dikirim sebelumnya.');
    }

    $kodePdln = (string)($dataPdln['kode_pdln'] ?? ('PDLN-' . $idPdln));

    // 3. Simpan berkas unggahan
    $pathLaporanAkhir = simpanBerkasLaporanPdln('file_laporan_akhir', $kodePdln, true);
    $pathDokumentasi  = simpanBerkasLaporanPdln('dokumentasi_kegiatan', $kodePdln, true);
    $pathSpSetnegUser = simpanBerkasLaporanPdln('file_sp_setneg_user', $kodePdln, false);

    // 4. Simpan ke tabel laporan_pdln
    $stmtIns = $koneksiDatabase->prepare(
        "INSERT INTO public.laporan_pdln (
            id_pdln,
            ringkasan_hasil,
            file_sp_setneg_user,
            file_laporan_akhir,
            dokumentasi_kegiatan,
            tindak_lanjut,
            status_laporan
        ) VALUES (
            :id_pdln,
            :ringkasan_hasil,
            :file_sp_setneg_user,
            :file_laporan_akhir,
            :dokumentasi_kegiatan,
            :tindak_lanjut,
            'Sudah Dikirim'
        )"
    );
    $stmtIns->execute([
        ':id_pdln'              => $idPdln,
        ':ringkasan_hasil'      => $ringkasanHasil,
        ':file_sp_setneg_user'  => $pathSpSetnegUser,
        ':file_laporan_akhir'   => $pathLaporanAkhir,
        ':dokumentasi_kegiatan' => $pathDokumentasi,
        ':tindak_lanjut'        => $tindakLanjut,
    ]);

    $_SESSION['success'] = 'Laporan Kegiatan PDLN (' . $kodePdln . ') berhasil dikirim dan tersimpan.';
    header('Location: ../pdln-user.php#pdln/progress');
    exit;
} catch (Throwable $kesalahan) {
    $_SESSION['error'] = 'Gagal mengirim laporan kegiatan: ' . $kesalahan->getMessage();
    header('Location: ../pdln-user.php#pdln/laporan');
    exit;
}

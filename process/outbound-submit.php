<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN FORMULIR PENGAJUAN OUTBOUND (process/outbound-submit.php)
 * ============================================================================
 * Halo Tim! File ini menangani pengiriman dari formulir `#f-outbound` pada
 * halaman `outbound-user.php`.
 *
 * - Jika `jenis_layanan` terdaftar di dalam `config/docx-templates.php`
 *   (seperti `rekomendasi_visa`), proses langsung diteruskan ke engine
 *   pembuatan surat otomatis `process/generate-surat.php`.
 * - Jika `jenis_layanan` belum memiliki template `.docx`, data pengajuan
 *   tetap disimpan dengan aman ke tabel `outbound` dan diarahkan ke
 *   halaman Riwayat Pengajuan di Portal Akun.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$daftarKonfigurasiTemplate = file_exists(__DIR__ . '/../config/docx-templates.php')
    ? (require __DIR__ . '/../config/docx-templates.php')
    : [];

$jenisLayananMentah = trim((string)($_POST['jenis_layanan'] ?? 'rekomendasi_visa'));
$petaNamaLayanan = [
    'rekomendasi_visa'                           => 'rekomendasi_visa',
    'Recommendation Letter for Visa Application' => 'rekomendasi_visa',
    'Surat Pengantar Visa'                       => 'rekomendasi_visa',
];
$jenisLayananStandar = $petaNamaLayanan[$jenisLayananMentah] ?? $jenisLayananMentah;

if (isset($daftarKonfigurasiTemplate[$jenisLayananStandar])) {
    $_POST['jenis_layanan'] = $jenisLayananStandar;
    require __DIR__ . '/generate-surat.php';
    exit;
}

// Fallback penyimpanan untuk layanan Outbound lain yang belum menggunakan template .docx
require_once __DIR__ . '/../config/database.php';

$idPengguna = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (empty($idPengguna)) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu untuk mengajukan dokumen Outbound.';
    header('Location: auth-login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../outbound-user.php');
    exit;
}

try {
    $pernyataanMahasiswa = $koneksiDatabase->prepare("SELECT nim FROM mahasiswa WHERE id_user = :id_user LIMIT 1");
    $pernyataanMahasiswa->execute([':id_user' => (int)$idPengguna]);
    $dataMahasiswa = $pernyataanMahasiswa->fetch(PDO::FETCH_ASSOC);

    if (!$dataMahasiswa || empty($dataMahasiswa['nim'])) {
        throw new Exception('Data profil Mahasiswa PNJ tidak ditemukan.');
    }

    $kodePengajuan    = 'OUT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    $kategoriProgram  = trim((string)($_POST['kategori_program'] ?? $_POST['nama_program'] ?? '-'));
    $institusiTujuan  = trim((string)($_POST['institusi_tujuan'] ?? $_POST['universitas_tujuan'] ?? '-'));
    $negaraTujuan     = trim((string)($_POST['negara_tujuan'] ?? '-'));
    $tanggalMulai     = trim((string)($_POST['tanggal_mulai'] ?? $_POST['tgl_mulai'] ?? date('Y-m-d')));
    $tanggalSelesai   = trim((string)($_POST['tanggal_selesai'] ?? $_POST['tgl_selesai'] ?? date('Y-m-d')));

    $pernyataanSimpan = $koneksiDatabase->prepare(
        "INSERT INTO outbound (
            kode_pengajuan, nim, jenis_layanan, judul_surat,
            nama_program, negara_tujuan, universitas_tujuan,
            tgl_mulai, tgl_selesai, status_outbound, data_form, progress
        ) VALUES (
            :kode_pengajuan, :nim, :jenis_layanan, :judul_surat,
            :nama_program, :negara_tujuan, :universitas_tujuan,
            :tgl_mulai, :tgl_selesai, :status_outbound, CAST(:data_form AS jsonb), :progress
        )"
    );
    $pernyataanSimpan->execute([
        ':kode_pengajuan'     => $kodePengajuan,
        ':nim'                => $dataMahasiswa['nim'],
        ':jenis_layanan'      => $jenisLayananMentah,
        ':judul_surat'        => $jenisLayananMentah,
        ':nama_program'       => $kategoriProgram,
        ':negara_tujuan'      => $negaraTujuan,
        ':universitas_tujuan' => $institusiTujuan,
        ':tgl_mulai'          => $tanggalMulai,
        ':tgl_selesai'        => $tanggalSelesai,
        ':status_outbound'    => 'Tahap 1 - Baru Masuk',
        ':data_form'          => json_encode($_POST, JSON_UNESCAPED_UNICODE),
        ':progress'           => 20,
    ]);

    $_SESSION['success'] = 'Pengajuan Outbound berhasil dikirim dan sedang diverifikasi oleh KUI PNJ.';
    header('Location: ../profil-user/index.php?tab=pengajuan');
    exit;
} catch (Throwable $kesalahanSistem) {
    $_SESSION['error'] = 'Gagal mengirim pengajuan Outbound: ' . $kesalahanSistem->getMessage();
    header('Location: ../outbound-user.php');
    exit;
}

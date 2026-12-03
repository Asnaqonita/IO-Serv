<?php
/**
 * ============================================================================
 * PROSES PEMBARUAN STATUS TIKET PERTANYAAN OLEH ADMIN (process/admin-ticket.php)
 * ============================================================================
 * Menangani pembaruan status tiket bantuan pada halaman `page-admin/ticketing.php`
 * ketika petugas Admin KUI mengklik tombol "Kirim Jawaban" untuk membalas
 * pertanyaan pengguna melalui email.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!function_exists('ensureTiketBantuanSchema')) {
    function ensureTiketBantuanSchema(PDO $koneksiDatabase): void
    {
        $koneksiDatabase->exec(
            "CREATE TABLE IF NOT EXISTS public.tiket_bantuan (
                id_tiket SERIAL PRIMARY KEY,
                kode_tiket VARCHAR(30) NOT NULL UNIQUE,
                id_user INTEGER REFERENCES public.users(id_user) ON DELETE SET NULL,
                nama_lengkap VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                subjek VARCHAR(80) NOT NULL,
                pesan TEXT NOT NULL,
                status_tiket VARCHAR(30) NOT NULL DEFAULT 'Belum Dibalas',
                tgl_kirim TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
                tgl_dibalas TIMESTAMP WITHOUT TIME ZONE
            )"
        );
    }
}

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'berhasil' => false,
        'pesan'    => 'Metode pengiriman tidak valid.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$idTiketMentah = $_POST['id_tiket'] ?? '';
$aksiStatus    = trim((string)($_POST['status_tiket'] ?? 'Sudah Dibalas'));

if (!ctype_digit((string)$idTiketMentah) || (int)$idTiketMentah <= 0) {
    http_response_code(422);
    echo json_encode([
        'berhasil' => false,
        'pesan'    => 'ID tiket pertanyaan tidak valid.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$idTiket    = (int)$idTiketMentah;
$statusBaru = ($aksiStatus === 'Belum Dibalas') ? 'Belum Dibalas' : 'Sudah Dibalas';

try {
    ensureTiketBantuanSchema($koneksiDatabase);

    if ($statusBaru === 'Sudah Dibalas') {
        $pernyataanPerbaruiStatus = $koneksiDatabase->prepare(
            "UPDATE tiket_bantuan
             SET status_tiket = 'Sudah Dibalas',
                 tgl_dibalas  = CURRENT_TIMESTAMP
             WHERE id_tiket = :id_tiket"
        );
    } else {
        $pernyataanPerbaruiStatus = $koneksiDatabase->prepare(
            "UPDATE tiket_bantuan
             SET status_tiket = 'Belum Dibalas',
                 tgl_dibalas  = NULL
             WHERE id_tiket = :id_tiket"
        );
    }

    $pernyataanPerbaruiStatus->execute([':id_tiket' => $idTiket]);

    $jumlahBelumDibalas = (int)$koneksiDatabase->query(
        "SELECT COUNT(*) FROM tiket_bantuan WHERE status_tiket = 'Belum Dibalas'"
    )->fetchColumn();

    $jumlahSudahDibalas = (int)$koneksiDatabase->query(
        "SELECT COUNT(*) FROM tiket_bantuan WHERE status_tiket = 'Sudah Dibalas'"
    )->fetchColumn();

    echo json_encode([
        'berhasil'             => true,
        'id_tiket'             => $idTiket,
        'status_tiket'         => $statusBaru,
        'jumlah_belum_dibalas' => $jumlahBelumDibalas,
        'jumlah_sudah_dibalas' => $jumlahSudahDibalas,
        'jumlah_semua'         => $jumlahBelumDibalas + $jumlahSudahDibalas,
    ], JSON_UNESCAPED_UNICODE);
    exit;
} catch (Throwable $kesalahanSistem) {
    http_response_code(500);
    echo json_encode([
        'berhasil' => false,
        'pesan'    => 'Gagal memperbarui status tiket.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

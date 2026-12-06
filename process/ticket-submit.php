<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN TIKET PERTANYAAN FAQ / HELPDESK (process/ticket-submit.php)
 * ============================================================================
<<<<<<< Updated upstream
 * Halo Tim! File ini adalah target pengiriman (`action="process/ticket-submit.php"`)
 * dari formulir Kirim Tiket Bantuan (`#tktForm`) yang ada di halaman Beranda
 * (`index.php`) dan halaman FAQ (`faq-user.php`).
 * Saat ini pembuatan nomor tiket (`TKT-2026-XXXX`) dan tampilan konfirmasi
 * `#tkDone` ditangani langsung secara interaktif oleh JavaScript di `assets/script.js`,
 * sedangkan file ini disiapkan apabila tim ingin menyimpan riwayat tiket ke database.
=======
 * Menangani pengiriman formulir Kirim Tiket Pertanyaan (`#tktForm`) di
 * section FAQ pada halaman Beranda (`index.php`):
 * 1. Memastikan tabel `tiket_bantuan` tersedia di PostgreSQL.
 * 2. Memvalidasi input `nama_lengkap`, `email`, `subjek`, dan `pesan`.
 * 3. Membuat nomor tiket unik (`TKT-YYYY-XXXX`) dan menyimpannya ke database.
 * 4. Mengembalikan respons JSON untuk panggilan `fetch()` JavaScript agar
 *    kartu konfirmasi `#tkDone` tampil mulus tanpa memuat ulang halaman.
>>>>>>> Stashed changes
 * ============================================================================
 */

<<<<<<< Updated upstream
=======
require_once __DIR__ . '/../config/database.php';

function ensureTiketBantuanSchema(PDO $koneksiDatabase): void
{
    static $sudahDiperiksa = false;
    if ($sudahDiperiksa) {
        return;
    }
    $sudahDiperiksa = true;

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

$headerTerima = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
$headerAjax   = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
$apakahPermintaanJson = (strpos($headerTerima, 'application/json') !== false) || ($headerAjax === 'xmlhttprequest');

$kirimResponsJson = static function (bool $berhasil, string $pesanRespons, array $dataTambahan = [], int $kodeHttp = 200): void {
    http_response_code($kodeHttp);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(array_merge([
        'berhasil' => $berhasil,
        'pesan'    => $pesanRespons,
    ], $dataTambahan), JSON_UNESCAPED_UNICODE);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($apakahPermintaanJson) {
        $kirimResponsJson(false, 'Metode pengiriman tidak valid.', [], 405);
    }
    header('Location: ../index.php#tkt');
    exit;
}

$namaLengkap     = trim((string)($_POST['nama_lengkap'] ?? ''));
$alamatEmail     = trim((string)($_POST['email'] ?? ''));
$topikPertanyaan = trim((string)($_POST['subjek'] ?? ''));
$isiPertanyaan   = trim((string)($_POST['pesan'] ?? ''));

if ($namaLengkap === '' || $alamatEmail === '' || $topikPertanyaan === '' || $isiPertanyaan === '') {
    if ($apakahPermintaanJson) {
        $kirimResponsJson(false, 'Harap lengkapi nama, email, topik, dan isi pertanyaan.', [], 422);
    }
    $_SESSION['error'] = 'Harap lengkapi nama, email, topik, dan isi pertanyaan.';
    header('Location: ../index.php#tkt');
    exit;
}

if (!filter_var($alamatEmail, FILTER_VALIDATE_EMAIL)) {
    if ($apakahPermintaanJson) {
        $kirimResponsJson(false, 'Format alamat email tidak valid.', [], 422);
    }
    $_SESSION['error'] = 'Format alamat email tidak valid.';
    header('Location: ../index.php#tkt');
    exit;
}

$namaLengkap     = mb_substr($namaLengkap, 0, 100);
$alamatEmail     = mb_substr($alamatEmail, 0, 100);
$topikPertanyaan = mb_substr($topikPertanyaan, 0, 80);

try {
    ensureTiketBantuanSchema($koneksiDatabase);

    $idPenggunaValid = null;
    $idPenggunaSesi  = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id_user'] ?? null;
    if (!empty($idPenggunaSesi) && ctype_digit((string)$idPenggunaSesi) && (int)$idPenggunaSesi > 0 && (int)$idPenggunaSesi <= 2147483647) {
        $pernyataanCekPengguna = $koneksiDatabase->prepare("SELECT id_user FROM users WHERE id_user = :id_user LIMIT 1");
        $pernyataanCekPengguna->execute([':id_user' => (int)$idPenggunaSesi]);
        $idDitemukan = $pernyataanCekPengguna->fetchColumn();
        if ($idDitemukan !== false) {
            $idPenggunaValid = (int)$idDitemukan;
        }
    }

    $kodeTiketBaru     = 'TKT-' . date('Y') . '-' . random_int(1000, 9999);
    $pernyataanCekKode = $koneksiDatabase->prepare("SELECT COUNT(*) FROM tiket_bantuan WHERE kode_tiket = :kode_tiket");
    for ($percobaanKode = 0; $percobaanKode < 10; $percobaanKode++) {
        $pernyataanCekKode->execute([':kode_tiket' => $kodeTiketBaru]);
        if ((int)$pernyataanCekKode->fetchColumn() === 0) {
            break;
        }
        $kodeTiketBaru = 'TKT-' . date('Y') . '-' . random_int(1000, 9999);
    }

    $pernyataanSimpanTiket = $koneksiDatabase->prepare(
        "INSERT INTO tiket_bantuan (
            kode_tiket,
            id_user,
            nama_lengkap,
            email,
            subjek,
            pesan,
            status_tiket
        ) VALUES (
            :kode_tiket,
            :id_user,
            :nama_lengkap,
            :email,
            :subjek,
            :pesan,
            'Belum Dibalas'
        ) RETURNING id_tiket"
    );

    $pernyataanSimpanTiket->execute([
        ':kode_tiket'   => $kodeTiketBaru,
        ':id_user'      => $idPenggunaValid,
        ':nama_lengkap' => $namaLengkap,
        ':email'        => $alamatEmail,
        ':subjek'       => $topikPertanyaan,
        ':pesan'        => $isiPertanyaan,
    ]);

    $idTiketBaru = (int)$pernyataanSimpanTiket->fetchColumn();

    if ($apakahPermintaanJson) {
        $kirimResponsJson(true, 'Tiket pertanyaan berhasil dikirim.', [
            'id_tiket'   => $idTiketBaru,
            'kode_tiket' => $kodeTiketBaru,
            'email'      => $alamatEmail,
        ]);
    }

    $_SESSION['success'] = "Tiket pertanyaan ({$kodeTiketBaru}) berhasil dikirim. Balasan akan dikirim ke {$alamatEmail}.";
    header('Location: ../index.php#tkt');
    exit;
} catch (Throwable $kesalahanSistem) {
    if ($apakahPermintaanJson) {
        $kirimResponsJson(false, 'Gagal menyimpan tiket pertanyaan. Silakan coba sesaat lagi.', [], 500);
    }
    $_SESSION['error'] = 'Gagal menyimpan tiket pertanyaan. Silakan coba sesaat lagi.';
    header('Location: ../index.php#tkt');
    exit;
}
>>>>>>> Stashed changes

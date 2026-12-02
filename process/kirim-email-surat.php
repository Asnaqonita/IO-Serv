<?php
/**
 * ============================================================================
 * HANDLER PENGIRIMAN DOKUMEN SURAT KE EMAIL PEMOHON — KHUSUS ADMIN KUI
 * (process/kirim-email-surat.php)
 * ============================================================================
 * Catatan: Proses kirim email dari halaman `preview-surat.php` (sisi User)
 * telah dinonaktifkan. File & fungsi SMTP di dalamnya disiapkan khusus untuk
 * proses pengiriman dokumen resmi oleh Admin KUI pada modul Admin.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

// ============================================================================
// FUNGSI PEMBANTU: MEMBANGUN MIME MULTIPART EMAIL DENGAN LAMPIRAN PDF & DOCX
// ============================================================================
function buildMimeMessageWithAttachments(
    string $emailPengirim,
    string $namaPengirim,
    string $emailTujuan,
    string $subjekEmail,
    string $isiHtmlEmail,
    array $daftarLampiran
): array {
    $pembatasMime = '==Multipart_Boundary_x' . md5((string)microtime(true)) . 'x';

    $daftarHeaderEmail = [];
    $daftarHeaderEmail[] = 'MIME-Version: 1.0';
    $daftarHeaderEmail[] = 'From: ' . sprintf('"%s" <%s>', addslashes($namaPengirim), $emailPengirim);
    $daftarHeaderEmail[] = 'Reply-To: ' . $emailPengirim;
    $daftarHeaderEmail[] = 'Content-Type: multipart/mixed; boundary="' . $pembatasMime . '"';
    $daftarHeaderEmail[] = 'X-Mailer: PHP/' . phpversion();

    $isiPesanMime  = "This is a multi-part message in MIME format.\r\n\r\n";
    $isiPesanMime .= "--{$pembatasMime}\r\n";
    $isiPesanMime .= "Content-Type: text/html; charset=\"UTF-8\"\r\n";
    $isiPesanMime .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $isiPesanMime .= chunk_split(base64_encode($isiHtmlEmail)) . "\r\n";

    foreach ($daftarLampiran as $itemLampiran) {
        $lokasiFileLampiran = $itemLampiran['path'] ?? '';
        $namaFileLampiran   = $itemLampiran['name'] ?? basename($lokasiFileLampiran);
        $tipeMimeLampiran   = $itemLampiran['mime'] ?? 'application/octet-stream';
        if ($lokasiFileLampiran === '' || !file_exists($lokasiFileLampiran)) {
            continue;
        }
        $isiBinerFile = @file_get_contents($lokasiFileLampiran);
        if ($isiBinerFile === false) {
            continue;
        }
        $isiPesanMime .= "--{$pembatasMime}\r\n";
        $isiPesanMime .= "Content-Type: {$tipeMimeLampiran}; name=\"{$namaFileLampiran}\"\r\n";
        $isiPesanMime .= "Content-Disposition: attachment; filename=\"{$namaFileLampiran}\"\r\n";
        $isiPesanMime .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $isiPesanMime .= chunk_split(base64_encode($isiBinerFile)) . "\r\n";
    }

    $isiPesanMime .= "--{$pembatasMime}--\r\n";

    return [
        'headers_str' => implode("\r\n", $daftarHeaderEmail),
        'body'        => $isiPesanMime,
    ];
}

// ============================================================================
// FUNGSI PEMBANTU: PENGIRIMAN SMTP SOCKET RINGAN (TLS/SSL) TANPA LIBRARY EKSTERNAL
// ============================================================================
function sendViaDirectSmtp(array $konfigurasiEmail, string $emailTujuan, string $subjekEmail, string $teksHeaderEmail, string $isiPesanMime): void
{
    $hostSmtp       = trim((string)($konfigurasiEmail['smtp_host'] ?? 'smtp.gmail.com'));
    $portSmtp       = (int)($konfigurasiEmail['smtp_port'] ?? 587);
    $keamananSmtp   = strtolower(trim((string)($konfigurasiEmail['smtp_secure'] ?? 'tls')));
    $penggunaSmtp   = trim((string)($konfigurasiEmail['smtp_user'] ?? ''));
    $kataSandiSmtp  = (string)($konfigurasiEmail['smtp_pass'] ?? '');
    $emailPengirim  = trim((string)($konfigurasiEmail['from_email'] ?? $penggunaSmtp));

    $alamatSoketSmtp = ($keamananSmtp === 'ssl' ? 'ssl://' : '') . $hostSmtp . ':' . $portSmtp;
    $kodeKesalahanSoket = 0;
    $pesanKesalahanSoket = '';
    $koneksiSoket = @stream_socket_client($alamatSoketSmtp, $kodeKesalahanSoket, $pesanKesalahanSoket, 12, STREAM_CLIENT_CONNECT);
    if (!$koneksiSoket) {
        throw new Exception("Gagal terhubung ke server SMTP {$hostSmtp}:{$portSmtp} ({$pesanKesalahanSoket}).");
    }
    stream_set_timeout($koneksiSoket, 12);

    $bacaResponsSmtp = static function () use ($koneksiSoket): string {
        $teksRespons = '';
        while (($barisRespons = fgets($koneksiSoket, 515)) !== false) {
            $teksRespons .= $barisRespons;
            if (isset($barisRespons[3]) && $barisRespons[3] === ' ') {
                break;
            }
        }
        return $teksRespons;
    };

    $kirimPerintahSmtp = static function (string $perintahSmtp, array $daftarKodeBerhasil) use ($koneksiSoket, $bacaResponsSmtp): string {
        fwrite($koneksiSoket, $perintahSmtp . "\r\n");
        $teksRespons = $bacaResponsSmtp();
        $kodeStatusSmtp = (int)substr($teksRespons, 0, 3);
        if (!in_array($kodeStatusSmtp, $daftarKodeBerhasil, true)) {
            throw new Exception("SMTP Error [{$kodeStatusSmtp}]: " . trim($teksRespons));
        }
        return $teksRespons;
    };

    $sambutanServer = $bacaResponsSmtp();
    if ((int)substr($sambutanServer, 0, 3) !== 220) {
        fclose($koneksiSoket);
        throw new Exception('Respons awal server SMTP tidak valid: ' . trim($sambutanServer));
    }

    $kirimPerintahSmtp('EHLO localhost', [250]);

    if ($keamananSmtp === 'tls') {
        $kirimPerintahSmtp('STARTTLS', [220]);
        if (!@stream_socket_enable_crypto($koneksiSoket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($koneksiSoket);
            throw new Exception('Gagal mengaktifkan enkripsi STARTTLS ke server SMTP.');
        }
        $kirimPerintahSmtp('EHLO localhost', [250]);
    }

    if ($penggunaSmtp !== '' && $kataSandiSmtp !== '') {
        $kirimPerintahSmtp('AUTH LOGIN', [334]);
        $kirimPerintahSmtp(base64_encode($penggunaSmtp), [334]);
        $kirimPerintahSmtp(base64_encode($kataSandiSmtp), [235]);
    }

    $kirimPerintahSmtp("MAIL FROM:<{$emailPengirim}>", [250]);
    $kirimPerintahSmtp("RCPT TO:<{$emailTujuan}>", [250, 251]);
    $kirimPerintahSmtp('DATA', [354]);

    $dataEmailLengkap  = "To: <{$emailTujuan}>\r\n";
    $dataEmailLengkap .= "Subject: =?UTF-8?B?" . base64_encode($subjekEmail) . "?=\r\n";
    $dataEmailLengkap .= $teksHeaderEmail . "\r\n\r\n";
    $dataEmailLengkap .= $isiPesanMime . "\r\n.";

    $kirimPerintahSmtp($dataEmailLengkap, [250]);
    @fwrite($koneksiSoket, "QUIT\r\n");
    @fclose($koneksiSoket);
}

// ============================================================================
// 1. VALIDASI LOGIN ADMIN & REQUEST POST (NONAKTIF UNTUK AKSES LANGSUNG USER)
// ============================================================================
$adalahAdmin = !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['admin_user']);
if (!$adalahAdmin) {
    $_SESSION['error'] = 'Pengiriman surat ke email dilakukan oleh Admin KUI setelah dokumen selesai diverifikasi.';
    header('Location: ../profil-user/index.php?tab=pengajuan');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../page-admin/outbound.php');
    exit;
}

$idPengajuanOutbound = isset($_POST['id_outbound']) && ctype_digit((string)$_POST['id_outbound'])
    ? (int)$_POST['id_outbound']
    : 0;

if ($idPengajuanOutbound <= 0) {
    $_SESSION['error'] = 'ID dokumen pengajuan tidak valid.';
    header('Location: ../profil-user/index.php?tab=pengajuan');
    exit;
}

// ============================================================================
// 2. VERIFIKASI KEPEMILIKAN DOKUMEN & AMBIL EMAIL DARI TABEL USERS
// ============================================================================
$pernyataanDokumen = $koneksiDatabase->prepare(
    "SELECT o.*,
            m.id_user AS owner_user_id,
            m.nama_lengkap AS mhs_nama,
            m.nim AS mhs_nim,
            u.email AS user_email
     FROM outbound o
     INNER JOIN mahasiswa m ON o.nim = m.nim
     INNER JOIN users u ON m.id_user = u.id_user
     WHERE o.id_outbound = :id_outbound
     LIMIT 1"
);
$pernyataanDokumen->execute([':id_outbound' => $idPengajuanOutbound]);
$barisDokumen = $pernyataanDokumen->fetch(PDO::FETCH_ASSOC);

if (!$barisDokumen) {
    $_SESSION['error'] = 'Dokumen pengajuan Outbound tidak ditemukan.';
    header('Location: ../page-admin/outbound.php');
    exit;
}

$emailTujuan    = trim((string)($barisDokumen['user_email'] ?? ''));
$namaMahasiswa  = trim((string)($barisDokumen['mhs_nama'] ?? 'Mahasiswa PNJ'));
$judulSurat     = trim((string)($barisDokumen['judul_surat'] ?? 'Recommendation Letter for Visa Application'));
$kodePengajuan  = trim((string)($barisDokumen['kode_pengajuan'] ?? ('OUT-' . $idPengajuanOutbound)));

if ($emailTujuan === '' || !filter_var($emailTujuan, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['preview_error'] = 'Alamat email pada akun Anda tidak valid (' . $emailTujuan . '). Silakan perbarui email di halaman Profil.';
    header('Location: ../preview-surat.php?type=outbound&id=' . $idPengajuanOutbound);
    exit;
}

// Siapkan daftar file lampiran (.pdf dan .docx)
$daftarLampiran = [];
if (!empty($barisDokumen['file_pdf'])) {
    $lokasiAbsolutPdf = realpath(__DIR__ . '/../' . ltrim((string)$barisDokumen['file_pdf'], '/\\'));
    if ($lokasiAbsolutPdf && file_exists($lokasiAbsolutPdf)) {
        $daftarLampiran[] = [
            'path' => $lokasiAbsolutPdf,
            'name' => basename($lokasiAbsolutPdf),
            'mime' => 'application/pdf',
        ];
    }
}
if (!empty($barisDokumen['file_docx'])) {
    $lokasiAbsolutDocx = realpath(__DIR__ . '/../' . ltrim((string)$barisDokumen['file_docx'], '/\\'));
    if ($lokasiAbsolutDocx && file_exists($lokasiAbsolutDocx)) {
        $daftarLampiran[] = [
            'path' => $lokasiAbsolutDocx,
            'name' => basename($lokasiAbsolutDocx),
            'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
    }
}

if (empty($daftarLampiran)) {
    $_SESSION['preview_error'] = 'File lampiran dokumen belum tersedia. Silakan klik "Simpan & Perbarui Surat" terlebih dahulu.';
    header('Location: ../preview-surat.php?type=outbound&id=' . $idPengajuanOutbound);
    exit;
}

// ============================================================================
// 3. PENGIRIMAN EMAIL (DENGAN PENANGANAN ERROR RAMAH LINGKUNGAN LOKAL XAMPP)
// ============================================================================
$konfigurasiEmail = file_exists(__DIR__ . '/../config/mail.php')
    ? (require __DIR__ . '/../config/mail.php')
    : [];

$subjekEmail        = '[I/O Service PNJ] Dokumen ' . $judulSurat . ' (' . $kodePengajuan . ')';
$teksAmanNama       = htmlspecialchars($namaMahasiswa, ENT_QUOTES, 'UTF-8');
$teksAmanJudul      = htmlspecialchars($judulSurat, ENT_QUOTES, 'UTF-8');
$teksAmanKode       = htmlspecialchars($kodePengajuan, ENT_QUOTES, 'UTF-8');
$teksAmanTujuan     = htmlspecialchars((string)($barisDokumen['universitas_tujuan'] ?? '-') . ', ' . (string)($barisDokumen['negara_tujuan'] ?? '-'), ENT_QUOTES, 'UTF-8');

$isiHtmlEmail = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"></head>
<body style="font-family:'Segoe UI',Arial,sans-serif;color:#0B2A2D;line-height:1.6;">
  <div style="max-width:600px;margin:0 auto;border:2px solid #0B7E82;padding:24px;background:#F8FDFD;">
    <h2 style="color:#07474B;margin-top:0;">I/O Service — Politeknik Negeri Jakarta</h2>
    <p>Halo <b>{$teksAmanNama}</b>,</p>
    <p>Berikut terlampir dokumen surat pengajuan Outbound Anda yang telah dikonfirmasi pada portal <b>I/O Service PNJ</b>:</p>
    <ul>
      <li><b>Kode Pengajuan:</b> {$teksAmanKode}</li>
      <li><b>Judul Dokumen:</b> {$teksAmanJudul}</li>
      <li><b>Institusi &amp; Negara Tujuan:</b> {$teksAmanTujuan}</li>
      <li><b>Status Saat Ini:</b> Terkirim ke Email · Menunggu Verifikasi KUI</li>
    </ul>
    <p>Bagian nomor naskah dan tanda tangan pejabat KUI akan dilengkapi setelah verifikasi akhir oleh KUI Office PNJ.</p>
    <hr style="border:0;border-top:1px dashed #85DADB;margin:20px 0;">
    <small style="color:#4F7477;">Pesan otomatis dari Sistem Layanan Internasional Terpadu Politeknik Negeri Jakarta.</small>
  </div>
</body>
</html>
HTML;

$emailPengirim = trim((string)($konfigurasiEmail['from_email'] ?? 'kui@pnj.ac.id'));
$namaPengirim  = trim((string)($konfigurasiEmail['from_name'] ?? 'KUI Politeknik Negeri Jakarta'));
$penggunaSmtp  = trim((string)($konfigurasiEmail['smtp_user'] ?? ''));
$kataSandiSmtp = (string)($konfigurasiEmail['smtp_pass'] ?? '');

try {
    // Cek 1: Jika PHPMailer tersedia di vendor dan kredensial SMTP sudah diisi
    if (class_exists('\PHPMailer\PHPMailer\PHPMailer') && $penggunaSmtp !== '' && $kataSandiSmtp !== '') {
        $pengirimEmail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $pengirimEmail->isSMTP();
        $pengirimEmail->Host       = (string)($konfigurasiEmail['smtp_host'] ?? 'smtp.gmail.com');
        $pengirimEmail->SMTPAuth   = true;
        $pengirimEmail->Username   = $penggunaSmtp;
        $pengirimEmail->Password   = $kataSandiSmtp;
        $pengirimEmail->SMTPSecure = (string)($konfigurasiEmail['smtp_secure'] ?? 'tls');
        $pengirimEmail->Port       = (int)($konfigurasiEmail['smtp_port'] ?? 587);
        $pengirimEmail->CharSet    = 'UTF-8';
        $pengirimEmail->setFrom($penggunaSmtp, $namaPengirim);
        $pengirimEmail->addAddress($emailTujuan, $namaMahasiswa);
        $pengirimEmail->isHTML(true);
        $pengirimEmail->Subject = $subjekEmail;
        $pengirimEmail->Body    = $isiHtmlEmail;
        foreach ($daftarLampiran as $itemLampiran) {
            $pengirimEmail->addAttachment($itemLampiran['path'], $itemLampiran['name']);
        }
        $pengirimEmail->send();
    } elseif ($penggunaSmtp !== '' && $kataSandiSmtp !== '') {
        // Cek 2: Kredensial SMTP di config/mail.php sudah diisi -> kirim via Direct SMTP Socket
        $pesanMime = buildMimeMessageWithAttachments($penggunaSmtp, $namaPengirim, $emailTujuan, $subjekEmail, $isiHtmlEmail, $daftarLampiran);
        sendViaDirectSmtp($konfigurasiEmail, $emailTujuan, $subjekEmail, $pesanMime['headers_str'], $pesanMime['body']);
    } else {
        // Cek 3: Kredensial SMTP di config/mail.php belum diisi -> coba fallback PHP mail() jika dikonfigurasi
        $pengaturanSmtpIni   = trim((string)ini_get('SMTP'));
        $jalurSendmailServer = trim((string)ini_get('sendmail_path'));
        if ($pengaturanSmtpIni === '' && $jalurSendmailServer === '') {
            throw new Exception('Kredensial SMTP belum dikonfigurasi pada file config/mail.php.');
        }
        $pesanMime = buildMimeMessageWithAttachments($emailPengirim, $namaPengirim, $emailTujuan, $subjekEmail, $isiHtmlEmail, $daftarLampiran);
        $berhasilTerkirim = @mail($emailTujuan, '=?UTF-8?B?' . base64_encode($subjekEmail) . '?=', $pesanMime['body'], $pesanMime['headers_str']);
        if (!$berhasilTerkirim) {
            throw new Exception('Server mail lokal (XAMPP) belum aktif atau kredensial SMTP di config/mail.php masih kosong.');
        }
    }

    // Jika pengiriman email berhasil: perbarui status_outbound & progress = 60
    $pernyataanPerbarui = $koneksiDatabase->prepare(
        "UPDATE outbound
         SET status_outbound = :status_outbound,
             progress        = :progress
         WHERE id_outbound = :id_outbound"
    );
    $pernyataanPerbarui->execute([
        ':status_outbound' => 'Terkirim ke Email · Menunggu Verifikasi KUI',
        ':progress'        => 60,
        ':id_outbound'     => $idPengajuanOutbound,
    ]);

    header('Location: ../preview-surat.php?type=outbound&id=' . $idPengajuanOutbound . '&emailed=1');
    exit;

} catch (Throwable $kesalahanEmail) {
    // Tangkap kegagalan SMTP lokal dengan ramah tanpa Fatal Error
    $_SESSION['preview_error'] = 'Pengiriman email ke ' . $emailTujuan . ' belum dapat dilakukan di lingkungan lokal saat ini.';
    $_SESSION['preview_mail_hint'] = 'Dokumen surat Anda tetap tersimpan dengan aman dan siap diunduh lewat tombol "Download PDF" atau "Download Word (.docx)". Untuk mengaktifkan pengiriman email langsung dari XAMPP lokal, silakan isi kredensial smtp_user & smtp_pass (Gmail App Password) pada file config/mail.php. (' . $kesalahanEmail->getMessage() . ')';

    header('Location: ../preview-surat.php?type=outbound&id=' . $idPengajuanOutbound);
    exit;
}
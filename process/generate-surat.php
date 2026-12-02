<?php
/**
 * ============================================================================
 * ENGINE GENERATE & UPDATE SURAT OTOMATIS (process/generate-surat.php)
 * ============================================================================
 * ALUR KERJA MURNI TEMPLATEPROCESSOR (.DOCX ASLI KUI -> .PDF ASLI):
 * 1. Membuka file master `.docx` dari `config/docx-templates.php` menggunakan
 *    `new \PhpOffice\PhpWord\TemplateProcessor($templateFile)`.
 * 2. Memasukkan data form user langsung ke `${placeholder}` yang diizinkan
 *    menggunakan `$templateProcessor->setValue($placeholder, $value)`.
 * 3. PROTEKSI MUTLAK PLACEHOLDER KUI OFFICE:
 *    `${nomor_naskah}`, `${tanggal_naskah}`, `${jabatan_pengirim}`,
 *    `${ttd_pengirim}`, `${nama_pengirim}`, `${nip_pengirim}`
 *    DILARANG dipanggil dengan `setValue()` sehingga tetap utuh 100% sesuai
 *    template asli KUI.
 * 4. Menyimpan hasil `.docx` ke `uploads/generated/`, lalu mengonversi file
 *    `.docx` tersebut secara langsung ke `.pdf` menggunakan Microsoft Word /
 *    LibreOffice (TANPA membuat ulang HTML surat manual), sehingga tampilan PDF
 *    di pratinjau 100% identik dengan file Word `.docx` asli dari KUI!
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/get-profil.php';

use PhpOffice\PhpWord\TemplateProcessor;

// ============================================================================
// FUNGSI PEMBANTU: FORMAT TANGGAL BAHASA INGGRIS (Contoh: September 1st, 2026)
// ============================================================================
function formatEnglishDate(string $tanggalMentah): string
{
    $tanggalMentah = trim($tanggalMentah);
    if ($tanggalMentah === '') {
        return '-';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMentah)) {
        $waktuPercobaan = strtotime($tanggalMentah);
        return $waktuPercobaan !== false ? date('F jS, Y', $waktuPercobaan) : $tanggalMentah;
    }
    $waktuUnix = strtotime($tanggalMentah);
    return $waktuUnix !== false ? date('F jS, Y', $waktuUnix) : $tanggalMentah;
}

// ============================================================================
// FUNGSI PEMBANTU: KONVERSI LANGSUNG FILE .DOCX HASIL PHPWORD KE .PDF
// (Murni dari file .docx yang sudah diisi TemplateProcessor, BUKAN buat HTML manual)
// ============================================================================
function convertDocxFileDirectlyToPdf(string $lokasiAbsolutDocx, string $lokasiAbsolutPdf): bool
{
    if (!file_exists($lokasiAbsolutDocx)) {
        return false;
    }

    // 1. Konversi langsung via Microsoft Word (Word.Application ExportAsFixedFormat wdExportFormatPDF = 17)
    // Menghasilkan PDF yang 100% identik dengan tampilan di Microsoft Word!
    $lokasiDocxPowershell = str_replace("'", "''", str_replace('/', '\\', $lokasiAbsolutDocx));
    $lokasiPdfPowershell  = str_replace("'", "''", str_replace('/', '\\', $lokasiAbsolutPdf));

    $skripPowershell = "\$ErrorActionPreference = 'Stop'; "
        . "\$word = New-Object -ComObject Word.Application; "
        . "\$word.Visible = \$false; "
        . "\$word.DisplayAlerts = 0; "
        . "try { "
        . "  \$doc = \$word.Documents.Open('$lokasiDocxPowershell', \$false, \$true); "
        . "  \$doc.ExportAsFixedFormat('$lokasiPdfPowershell', 17); "
        . "  \$doc.Close(0); "
        . "} finally { "
        . "  \$word.Quit(); "
        . "  [System.Runtime.Interopservices.Marshal]::ReleaseComObject(\$word) | Out-Null; "
        . "}";

    $perintahWord = 'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -Command "' . $skripPowershell . '" 2>&1';
    $keluaranPerintah = [];
    $kodeKeluar = 1;
    @exec($perintahWord, $keluaranPerintah, $kodeKeluar);

    if (file_exists($lokasiAbsolutPdf) && filesize($lokasiAbsolutPdf) > 0) {
        return true;
    }

    // 2. Fallback jika di server menggunakan LibreOffice (--headless --convert-to pdf dari file .docx)
    $direktoriTujuan = dirname($lokasiAbsolutPdf);
    $daftarJalurLibreOffice = [
        'C:\Program Files\LibreOffice\program\soffice.exe',
        'C:\Program Files (x86)\LibreOffice\program\soffice.exe',
    ];
    foreach ($daftarJalurLibreOffice as $lokasiSoffice) {
        if (file_exists($lokasiSoffice)) {
            $perintahLibreOffice = '"' . $lokasiSoffice . '" --headless --convert-to pdf --outdir "' . $direktoriTujuan . '" "' . $lokasiAbsolutDocx . '" 2>&1';
            @exec($perintahLibreOffice, $keluaranPerintah, $kodeKeluar);
            if (file_exists($lokasiAbsolutPdf) && filesize($lokasiAbsolutPdf) > 0) {
                return true;
            }
        }
    }

    return false;
}

// ============================================================================
// 1. VALIDASI AKSES LOGIN & METODE REQUEST
// ============================================================================
$idPengguna = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (empty($idPengguna)) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu untuk mengajukan dan membuat dokumen surat.';
    $tujuanHalamanMasuk = file_exists(__DIR__ . '/../login.php') ? '../login.php' : 'auth-login.php';
    header('Location: ' . $tujuanHalamanMasuk);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../outbound-user.php');
    exit;
}

$daftarKonfigurasiTemplate = require __DIR__ . '/../config/docx-templates.php';
$jenisLayananMentah = trim((string)($_POST['jenis_layanan'] ?? 'rekomendasi_visa'));

$petaNamaLayanan = [
    'rekomendasi_visa'                           => 'rekomendasi_visa',
    'Recommendation Letter for Visa Application' => 'rekomendasi_visa',
    'Surat Pengantar Visa'                       => 'rekomendasi_visa',
];
$kunciJenisLayanan = $petaNamaLayanan[$jenisLayananMentah] ?? $jenisLayananMentah;

if (!isset($daftarKonfigurasiTemplate[$kunciJenisLayanan])) {
    $_SESSION['error'] = 'Jenis layanan "' . htmlspecialchars($jenisLayananMentah, ENT_QUOTES, 'UTF-8') . '" belum memiliki konfigurasi template dokumen otomatis.';
    header('Location: ../outbound-user.php');
    exit;
}

$konfigurasiLayanan = $daftarKonfigurasiTemplate[$kunciJenisLayanan];
$lokasiFileTemplate = $konfigurasiLayanan['file'] ?? '';

if (empty($lokasiFileTemplate) || !file_exists($lokasiFileTemplate)) {
    $_SESSION['error'] = 'Master file template .docx tidak ditemukan di server.';
    header('Location: ../outbound-user.php');
    exit;
}

// ============================================================================
// 2. EKSTRAKSI DATA FORMULIR & PROTEKSI MUTLAK PLACEHOLDER KUI OFFICE
// ============================================================================
$placeholderDilindungiKui = [
    'nomor_naskah',
    'tanggal_naskah',
    'jabatan_pengirim',
    'ttd_pengirim',
    'nama_pengirim',
    'nip_pengirim',
];

$profilTerbaru = (ctype_digit((string)$idPengguna) && (int)$idPengguna > 0)
    ? (getFreshUserProfile($koneksiDatabase, (int)$idPengguna) ?? ($_SESSION['user'] ?? []))
    : ($_SESSION['user'] ?? []);

$dataFormulirBersih = [];
foreach ($konfigurasiLayanan['fields'] as $kunciKolom => $informasiKolom) {
    $nilaiInput = isset($_POST[$kunciKolom]) ? trim((string)$_POST[$kunciKolom]) : '';

    if ($nilaiInput === '' && !empty($informasiKolom['aliases']) && is_array($informasiKolom['aliases'])) {
        foreach ($informasiKolom['aliases'] as $kunciAlias) {
            if (isset($_POST[$kunciAlias]) && trim((string)$_POST[$kunciAlias]) !== '') {
                $nilaiInput = trim((string)$_POST[$kunciAlias]);
                break;
            }
        }
    }

    if ($nilaiInput === '') {
        if ($kunciKolom === 'nama_lengkap') {
            $nilaiInput = trim((string)($profilTerbaru['nama_lengkap'] ?? ''));
        } elseif ($kunciKolom === 'nim') {
            $nilaiInput = trim((string)($profilTerbaru['nim'] ?? ''));
        } elseif ($kunciKolom === 'program_studi') {
            $nilaiInput = trim((string)($profilTerbaru['prodi'] ?? ''));
        } elseif ($kunciKolom === 'jurusan') {
            $nilaiInput = trim((string)($profilTerbaru['jurusan'] ?? ''));
        } elseif ($kunciKolom === 'no_paspor') {
            $nilaiInput = trim((string)($profilTerbaru['no_paspor'] ?? ''));
        } elseif ($kunciKolom === 'no_hp') {
            $nilaiInput = trim((string)($profilTerbaru['no_hp'] ?? ''));
        } elseif ($kunciKolom === 'email') {
            $nilaiInput = trim((string)($profilTerbaru['email'] ?? ''));
        }
    }

    $dataFormulirBersih[$kunciKolom] = $nilaiInput;
}

$dataFormulirBersih['prodi']              = $dataFormulirBersih['program_studi'] ?? '';
$dataFormulirBersih['nama_program']       = $dataFormulirBersih['kategori_program'] ?? '';
$dataFormulirBersih['universitas_tujuan'] = $dataFormulirBersih['institusi_tujuan'] ?? '';
$dataFormulirBersih['tgl_mulai']          = $dataFormulirBersih['tanggal_mulai'] ?? '';
$dataFormulirBersih['tgl_selesai']        = $dataFormulirBersih['tanggal_selesai'] ?? '';
$dataFormulirBersih['jenis_layanan']      = $kunciJenisLayanan;

$daftarKolomWajib = ['nama_lengkap', 'program_studi', 'no_paspor', 'kategori_program', 'institusi_tujuan', 'negara_tujuan', 'tanggal_mulai', 'tanggal_selesai'];
foreach ($daftarKolomWajib as $kunciKolomWajib) {
    if (empty($dataFormulirBersih[$kunciKolomWajib])) {
        $_SESSION['error'] = 'Mohon lengkapi seluruh kolom wajib pada formulir sebelum membuat surat.';
        if (!empty($_POST['id_outbound']) && ctype_digit((string)$_POST['id_outbound'])) {
            header('Location: ../preview-surat.php?type=outbound&id=' . (int)$_POST['id_outbound']);
        } else {
            header('Location: ../outbound-user.php');
        }
        exit;
    }
}

// ============================================================================
// 3.TEMPELKAN DATA KE MASTER TEMPLATE .DOCX MENGGUNAKAN PHPWORD TEMPLATEPROCESSOR
// ============================================================================
$nilaiPlaceholderDocx = [
    'nama_lengkap'     => $dataFormulirBersih['nama_lengkap'],
    'program_studi'    => $dataFormulirBersih['program_studi'],
    'no_paspor'        => $dataFormulirBersih['no_paspor'],
    'kategori_program' => $dataFormulirBersih['kategori_program'],
    'institusi_tujuan' => $dataFormulirBersih['institusi_tujuan'],
    'negara_tujuan'    => $dataFormulirBersih['negara_tujuan'],
    'tanggal_mulai'    => formatEnglishDate($dataFormulirBersih['tanggal_mulai']),
    'tanggal_selesai'  => formatEnglishDate($dataFormulirBersih['tanggal_selesai']),
];

$dataFormulirBersih['tanggal_mulai_formatted']   = $nilaiPlaceholderDocx['tanggal_mulai'];
$dataFormulirBersih['tanggal_selesai_formatted'] = $nilaiPlaceholderDocx['tanggal_selesai'];

try {
    $pemrosesTemplate = new TemplateProcessor($lokasiFileTemplate);

    // Loop seluruh variabel yang ada di dalam file .docx
    foreach ($pemrosesTemplate->getVariables() as $namaPlaceholder) {
        // PROTEKSI MUTLAK KUI OFFICE: Jangan pernah sentuh placeholder milik KUI!
        if (in_array($namaPlaceholder, $placeholderDilindungiKui, true)) {
            continue;
        }

        if (array_key_exists($namaPlaceholder, $nilaiPlaceholderDocx)) {
            $nilaiXmlAman = htmlspecialchars((string)$nilaiPlaceholderDocx[$namaPlaceholder], ENT_XML1, 'UTF-8');
            $pemrosesTemplate->setValue($namaPlaceholder, $nilaiXmlAman);
        }
    }

    $direktoriHasilSurat = __DIR__ . '/../uploads/generated';
    if (!is_dir($direktoriHasilSurat)) {
        mkdir($direktoriHasilSurat, 0775, true);
    }

    $waktuPembuatan     = time();
    $idPenggunaAman     = preg_replace('/[^a-zA-Z0-9]/', '', (string)$idPengguna);
    $namaDasarFile      = $kunciJenisLayanan . '_u' . $idPenggunaAman . '_' . $waktuPembuatan;

    $namaFileDocx       = $namaDasarFile . '.docx';
    $namaFilePdf        = $namaDasarFile . '.pdf';

    $lokasiAbsolutDocx  = $direktoriHasilSurat . DIRECTORY_SEPARATOR . $namaFileDocx;
    $lokasiAbsolutPdf   = $direktoriHasilSurat . DIRECTORY_SEPARATOR . $namaFilePdf;

    $lokasiRelatifDocx  = 'uploads/generated/' . $namaFileDocx;
    $lokasiRelatifPdf   = 'uploads/generated/' . $namaFilePdf;

    // 1. Simpan file .docx hasil TemplateProcessor
    $pemrosesTemplate->saveAs($lokasiAbsolutDocx);

    // 2. Konversi file .docx tersebut secara langsung ke .pdf via Microsoft Word / LibreOffice
    $pdfBerhasilDibuat = convertDocxFileDirectlyToPdf($lokasiAbsolutDocx, $lokasiAbsolutPdf);
    if (!$pdfBerhasilDibuat || !file_exists($lokasiAbsolutPdf)) {
        $lokasiRelatifPdf = null;
    }

    // ========================================================================
    // 4. PENYIMPANAN DATABASE DUAL-MODE (CREATE BARU VS EDIT/UPDATE)
    // ========================================================================
    $pernyataanMahasiswa = $koneksiDatabase->prepare("SELECT nim, id_user, no_paspor FROM mahasiswa WHERE id_user = :id_user LIMIT 1");
    $pernyataanMahasiswa->execute([':id_user' => (int)$idPengguna]);
    $barisMahasiswa = $pernyataanMahasiswa->fetch(PDO::FETCH_ASSOC);

    if (!$barisMahasiswa || empty($barisMahasiswa['nim'])) {
        throw new Exception('Data profil Mahasiswa PNJ untuk akun Anda belum ditemukan di database.');
    }

    $nimPemilik = (string)$barisMahasiswa['nim'];

    if (!empty($dataFormulirBersih['no_paspor']) && $dataFormulirBersih['no_paspor'] !== ($barisMahasiswa['no_paspor'] ?? '')) {
        $pernyataanSinkronPaspor = $koneksiDatabase->prepare("UPDATE mahasiswa SET no_paspor = :no_paspor WHERE nim = :nim AND id_user = :id_user");
        $pernyataanSinkronPaspor->execute([
            ':no_paspor' => $dataFormulirBersih['no_paspor'],
            ':nim'       => $nimPemilik,
            ':id_user'   => (int)$idPengguna,
        ]);
        $_SESSION['user']['no_paspor'] = $dataFormulirBersih['no_paspor'];
    }

    $jsonDataFormulir = json_encode($dataFormulirBersih, JSON_UNESCAPED_UNICODE);
    $idEditOutbound = (!empty($_POST['id_outbound']) && ctype_digit((string)$_POST['id_outbound']))
        ? (int)$_POST['id_outbound']
        : null;

    if ($idEditOutbound !== null && $idEditOutbound > 0) {
        // MODE EDIT: Verifikasi kepemilikan (Anti-IDOR) & Update baris eksisting
        $pernyataanCekKepemilikan = $koneksiDatabase->prepare(
            "SELECT o.id_outbound, o.file_docx, o.file_pdf
             FROM outbound o
             INNER JOIN mahasiswa m ON o.nim = m.nim
             WHERE o.id_outbound = :id_outbound AND m.id_user = :id_user
             LIMIT 1"
        );
        $pernyataanCekKepemilikan->execute([
            ':id_outbound' => $idEditOutbound,
            ':id_user'     => (int)$idPengguna,
        ]);
        $dataOutboundLama = $pernyataanCekKepemilikan->fetch(PDO::FETCH_ASSOC);

        if (!$dataOutboundLama) {
            @unlink($lokasiAbsolutDocx);
            if ($lokasiRelatifPdf) {
                @unlink($lokasiAbsolutPdf);
            }
            $_SESSION['error'] = 'Akses ditolak: Dokumen pengajuan tidak ditemukan atau bukan milik akun Anda.';
            header('Location: ../profil-user/index.php?tab=pengajuan');
            exit;
        }

        $pernyataanPerbaruiOutbound = $koneksiDatabase->prepare(
            "UPDATE outbound
             SET jenis_layanan      = :jenis_layanan,
                 judul_surat        = :judul_surat,
                 nama_program       = :nama_program,
                 universitas_tujuan = :universitas_tujuan,
                 negara_tujuan      = :negara_tujuan,
                 tgl_mulai          = :tgl_mulai,
                 tgl_selesai        = :tgl_selesai,
                 data_form          = CAST(:data_form AS jsonb),
                 file_docx          = :file_docx,
                 file_pdf           = :file_pdf,
                 hasil_convert_pdf  = :hasil_convert_pdf
             WHERE id_outbound = :id_outbound AND nim = :nim"
        );
        $pernyataanPerbaruiOutbound->execute([
            ':jenis_layanan'      => $kunciJenisLayanan,
            ':judul_surat'        => $konfigurasiLayanan['judul'],
            ':nama_program'       => $dataFormulirBersih['kategori_program'],
            ':universitas_tujuan' => $dataFormulirBersih['institusi_tujuan'],
            ':negara_tujuan'      => $dataFormulirBersih['negara_tujuan'],
            ':tgl_mulai'          => $dataFormulirBersih['tanggal_mulai'],
            ':tgl_selesai'        => $dataFormulirBersih['tanggal_selesai'],
            ':data_form'          => $jsonDataFormulir,
            ':file_docx'          => $lokasiRelatifDocx,
            ':file_pdf'           => $lokasiRelatifPdf,
            ':hasil_convert_pdf'  => $lokasiRelatifPdf,
            ':id_outbound'        => $idEditOutbound,
            ':nim'                => $nimPemilik,
        ]);

        foreach (['file_docx', 'file_pdf'] as $namaKolomFileLama) {
            if (!empty($dataOutboundLama[$namaKolomFileLama])) {
                $lokasiAbsolutLama = realpath(__DIR__ . '/../' . ltrim($dataOutboundLama[$namaKolomFileLama], '/\\'));
                $direktoriDasarDiizinkan = realpath($direktoriHasilSurat);
                if ($lokasiAbsolutLama && $direktoriDasarDiizinkan && strpos($lokasiAbsolutLama, $direktoriDasarDiizinkan) === 0 && file_exists($lokasiAbsolutLama)) {
                    @unlink($lokasiAbsolutLama);
                }
            }
        }

        header('Location: ../preview-surat.php?type=outbound&id=' . $idEditOutbound . '&updated=1');
        exit;
    }

    // MODE CREATE BARU
    $kodePengajuan = 'OUT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

    $pernyataanSimpanBaru = $koneksiDatabase->prepare(
        "INSERT INTO outbound (
            kode_pengajuan,
            nim,
            jenis_layanan,
            judul_surat,
            nama_program,
            negara_tujuan,
            universitas_tujuan,
            tgl_mulai,
            tgl_selesai,
            status_outbound,
            data_form,
            file_docx,
            file_pdf,
            hasil_convert_pdf,
            progress
        ) VALUES (
            :kode_pengajuan,
            :nim,
            :jenis_layanan,
            :judul_surat,
            :nama_program,
            :negara_tujuan,
            :universitas_tujuan,
            :tgl_mulai,
            :tgl_selesai,
            :status_outbound,
            CAST(:data_form AS jsonb),
            :file_docx,
            :file_pdf,
            :hasil_convert_pdf,
            :progress
        ) RETURNING id_outbound"
    );

    $pernyataanSimpanBaru->execute([
        ':kode_pengajuan'     => $kodePengajuan,
        ':nim'                => $nimPemilik,
        ':jenis_layanan'      => $kunciJenisLayanan,
        ':judul_surat'        => $konfigurasiLayanan['judul'],
        ':nama_program'       => $dataFormulirBersih['kategori_program'],
        ':negara_tujuan'      => $dataFormulirBersih['negara_tujuan'],
        ':universitas_tujuan' => $dataFormulirBersih['institusi_tujuan'],
        ':tgl_mulai'          => $dataFormulirBersih['tanggal_mulai'],
        ':tgl_selesai'        => $dataFormulirBersih['tanggal_selesai'],
        ':status_outbound'    => 'Draft - Menunggu Konfirmasi User',
        ':data_form'          => $jsonDataFormulir,
        ':file_docx'          => $lokasiRelatifDocx,
        ':file_pdf'           => $lokasiRelatifPdf,
        ':hasil_convert_pdf'  => $lokasiRelatifPdf,
        ':progress'           => 40,
    ]);

    $idOutboundBaru = (int)$pernyataanSimpanBaru->fetchColumn();

    $direktoriLampiranOutbound = __DIR__ . '/../uploads/outbound';
    $daftarFileTerunggah = [
        'file_ktm_ktp'           => null,
        'file_pengantar_jurusan' => null,
        'file_loa_undangan'      => null,
        'file_transkrip'         => null,
    ];
    $adaLampiranTerunggah = false;
    foreach (array_keys($daftarFileTerunggah) as $namaInputFile) {
        if (!empty($_FILES[$namaInputFile]['tmp_name']) && $_FILES[$namaInputFile]['error'] === UPLOAD_ERR_OK) {
            if (!is_dir($direktoriLampiranOutbound)) {
                mkdir($direktoriLampiranOutbound, 0775, true);
            }
            $ekstensiFile = strtolower(pathinfo($_FILES[$namaInputFile]['name'], PATHINFO_EXTENSION));
            if (in_array($ekstensiFile, ['pdf', 'jpg', 'jpeg', 'png'], true) && $_FILES[$namaInputFile]['size'] <= 5 * 1048576) {
                $namaFileTujuan   = 'dok_' . $idOutboundBaru . '_' . $namaInputFile . '_' . $waktuPembuatan . '.' . $ekstensiFile;
                $lokasiFileTujuan = $direktoriLampiranOutbound . DIRECTORY_SEPARATOR . $namaFileTujuan;
                if (@move_uploaded_file($_FILES[$namaInputFile]['tmp_name'], $lokasiFileTujuan)) {
                    $daftarFileTerunggah[$namaInputFile] = 'uploads/outbound/' . $namaFileTujuan;
                    $adaLampiranTerunggah = true;
                }
            }
        }
    }

    if ($adaLampiranTerunggah) {
        $pernyataanDokumenOutbound = $koneksiDatabase->prepare(
            "INSERT INTO dokumen_outbound (id_outbound, file_ktm_ktp, file_pengantar_jurusan, file_loa_undangan, file_transkrip)
             VALUES (:id_outbound, :file_ktm_ktp, :file_pengantar_jurusan, :file_loa_undangan, :file_transkrip)"
        );
        $pernyataanDokumenOutbound->execute([
            ':id_outbound'            => $idOutboundBaru,
            ':file_ktm_ktp'           => $daftarFileTerunggah['file_ktm_ktp'],
            ':file_pengantar_jurusan' => $daftarFileTerunggah['file_pengantar_jurusan'],
            ':file_loa_undangan'      => $daftarFileTerunggah['file_loa_undangan'],
            ':file_transkrip'         => $daftarFileTerunggah['file_transkrip'],
        ]);
    }

    header('Location: ../preview-surat.php?type=outbound&id=' . $idOutboundBaru . '&created=1');
    exit;

} catch (Throwable $kesalahanSistem) {
    $_SESSION['error'] = 'Gagal memproses dokumen surat: ' . $kesalahanSistem->getMessage();
    if (!empty($_POST['id_outbound']) && ctype_digit((string)$_POST['id_outbound'])) {
        header('Location: ../preview-surat.php?type=outbound&id=' . (int)$_POST['id_outbound']);
    } else {
        header('Location: ../outbound-user.php');
    }
    exit;
}

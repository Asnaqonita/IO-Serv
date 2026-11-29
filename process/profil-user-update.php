<?php
/**
 * ============================================================================
 * PROSES PEMBARUAN DATA PROFIL PENGGUNA & ADMIN (process/profil-user-update.php)
 * ============================================================================
 * Halo Tim! File ini bertugas memproses pengiriman form update biodata profil,
 * baik dari halaman Profil Admin (`role === 'admin'`) maupun dari halaman
 * Profil Pengguna (`mahasiswa`, `sivitas`, dan `eksternal`).
 *
 * ALUR KERJA FILE INI:
 * 1. Mencegah akses langsung lewat URL (hanya menerima request `POST`).
 * 2. Jika `$_POST['role'] === 'admin'`, perbarui data sesi `$_SESSION['admin_user']`
 *    dan kembalikan ke halaman `page-admin/profil.php`.
 * 3. Jika yang mengirim adalah pengguna (`mahasiswa`, `sivitas`, `eksternal`):
 *    - Mở transaksi database (`beginTransaction()`), cek apakah email baru
 *      sudah dipakai akun lain, lalu update tabel `users` dan tabel detail
 *      (`mahasiswa` / `civitas` / `mahasiswa_luar`).
 *    - Simpan juga data Kontak Darurat ke session, segarkan `$_SESSION['user']`
 *      dengan `getFreshUserProfile()`, lalu arahkan kembali ke `profil-user/index.php`.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/get-profil.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../profil-user/index.php');
    exit;
}

if (isset($_POST['role']) && $_POST['role'] === 'admin') {
    $_SESSION['admin_user'] = array_merge($_SESSION['admin_user'] ?? [], [
        'nama_admin'  => trim((string)($_POST['nama_admin'] ?? $_POST['nama_lengkap'] ?? 'Admin I/O PNJ')),
        'nip'         => trim((string)($_POST['nip'] ?? '198506142010121003')),
        'email_admin' => trim((string)($_POST['email_admin'] ?? $_POST['email'] ?? 'admin.io@pnj.ac.id')),
        'no_hp'       => trim((string)($_POST['no_hp'] ?? '+62 812-3456-7890'))
    ]);
    header('Location: ../page-admin/profil.php');
    exit;
}

$idUser = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
$role   = $_SESSION['user']['role'] ?? ($_POST['role'] ?? 'mahasiswa');

$normRole = strtolower(trim((string)$role));
if (in_array($normRole, ['dosen', 'tendik', 'civitas', 'sivitas'], true)) {
    $normRole = 'sivitas';
} elseif ($normRole !== 'eksternal') {
    $normRole = 'mahasiswa';
}

if (!empty($idUser) && is_numeric($idUser)) {
    try {
        ensureProfilSchema($conn);

        $conn->beginTransaction();

        $current  = getFreshUserProfile($conn, $idUser) ?: [];
        $newEmail = trim((string)($_POST['email'] ?? $_POST['email_pnj'] ?? $current['email'] ?? ''));

        // Cek apakah email baru yang diketik user sudah dipakai oleh orang lain:
        // "WHERE LOWER(email) = LOWER(:email) AND id_user <> :id_user"
        // Tanda "<>" artinya "TIDAK SAMA DENGAN". Jadi kita mencari: "Ada nggak akun milik orang lain
        // (yang id_user-nya BUKAN id_user saya) yang sudah memakai email ini?".
        if ($newEmail !== '') {
            $stmtChk = $conn->prepare("SELECT id_user FROM users WHERE LOWER(email) = LOWER(:email) AND id_user <> :id_user LIMIT 1");
            $stmtChk->execute([':email' => $newEmail, ':id_user' => $idUser]);
            if ($stmtChk->fetchColumn()) {
                throw new Exception("Alamat email tersebut sudah digunakan oleh akun lain.");
            }

            $stmtUpdUser = $conn->prepare("UPDATE users SET email = :email WHERE id_user = :id_user");
            $stmtUpdUser->execute([':email' => $newEmail, ':id_user' => $idUser]);
        }

        if ($normRole === 'mahasiswa') {
            $namaLengkap   = trim((string)($_POST['nama_lengkap'] ?? $current['nama_lengkap'] ?? ''));
            $tempatLahir   = isset($_POST['tempat_lahir']) ? trim((string)$_POST['tempat_lahir']) : ($current['tempat_lahir'] ?? null);
            $tanggalLahir  = !empty($_POST['tanggal_lahir']) ? trim((string)$_POST['tanggal_lahir']) : ($current['tanggal_lahir'] ?? null);
            $jenisKelamin  = !empty($_POST['jenis_kelamin']) ? trim((string)$_POST['jenis_kelamin']) : ($current['jenis_kelamin'] ?? null);
            $jurusan       = trim((string)($_POST['jurusan'] ?? $current['jurusan'] ?? ''));
            $prodi         = trim((string)($_POST['prodi'] ?? $current['prodi'] ?? ''));
            $angkatanRaw   = isset($_POST['angkatan']) ? trim((string)$_POST['angkatan']) : '';
            $angkatan      = ($angkatanRaw !== '' && is_numeric($angkatanRaw)) ? (int)$angkatanRaw : ($current['angkatan'] ?? null);
            $tahunAkademik = trim((string)($_POST['tahun_akademik'] ?? $current['tahun_akademik'] ?? ''));
            $ipkRaw        = isset($_POST['ipk']) ? str_replace(',', '.', trim((string)$_POST['ipk'])) : '';
            $ipk           = ($ipkRaw !== '' && is_numeric($ipkRaw)) ? (float)$ipkRaw : ($current['ipk'] ?? null);
            $noPaspor      = isset($_POST['no_paspor']) ? (trim((string)$_POST['no_paspor']) !== '' ? trim((string)$_POST['no_paspor']) : null) : ($current['no_paspor'] ?? null);
            $noHp          = trim((string)($_POST['no_hp'] ?? $current['no_hp'] ?? ''));
            $alamat        = isset($_POST['alamat']) ? trim((string)$_POST['alamat']) : ($current['alamat'] ?? null);

            $sqlUpdMhs = "UPDATE mahasiswa
                          SET nama_lengkap   = :nama_lengkap,
                              tempat_lahir   = :tempat_lahir,
                              tanggal_lahir  = :tanggal_lahir,
                              jenis_kelamin  = :jenis_kelamin,
                              jurusan        = :jurusan,
                              prodi          = :prodi,
                              angkatan       = :angkatan,
                              tahun_akademik = :tahun_akademik,
                              ipk            = :ipk,
                              no_paspor      = :no_paspor,
                              no_hp          = :no_hp,
                              alamat         = :alamat
                          WHERE id_user = :id_user";
            $stmtMhs = $conn->prepare($sqlUpdMhs);
            $stmtMhs->execute([
                ':nama_lengkap'   => $namaLengkap,
                ':tempat_lahir'   => $tempatLahir !== '' ? $tempatLahir : null,
                ':tanggal_lahir'  => $tanggalLahir ?: null,
                ':jenis_kelamin'  => $jenisKelamin ?: null,
                ':jurusan'        => $jurusan,
                ':prodi'          => $prodi,
                ':angkatan'       => $angkatan,
                ':tahun_akademik' => $tahunAkademik !== '' ? $tahunAkademik : null,
                ':ipk'            => $ipk,
                ':no_paspor'      => $noPaspor,
                ':no_hp'          => $noHp,
                ':alamat'         => $alamat !== '' ? $alamat : null,
                ':id_user'        => $idUser
            ]);
        } elseif ($normRole === 'sivitas') {
            $namaLengkap     = trim((string)($_POST['nama_lengkap'] ?? $_POST['nama_asli'] ?? $current['nama_asli'] ?? $current['nama_lengkap'] ?? ''));
            $gelarDepan      = isset($_POST['gelar_depan']) ? (trim((string)$_POST['gelar_depan']) !== '' ? trim((string)$_POST['gelar_depan']) : null) : ($current['gelar_depan'] ?? null);
            $gelarBelakang   = isset($_POST['gelar_belakang']) ? (trim((string)$_POST['gelar_belakang']) !== '' ? trim((string)$_POST['gelar_belakang']) : null) : ($current['gelar_belakang'] ?? null);
            $nidn            = isset($_POST['nidn']) ? (trim((string)$_POST['nidn']) !== '' ? trim((string)$_POST['nidn']) : null) : ($current['nidn'] ?? null);
            $jabatan         = trim((string)($_POST['jabatan'] ?? $current['jabatan'] ?? ''));
            $pangkatGolongan = isset($_POST['pangkat_golongan']) ? (trim((string)$_POST['pangkat_golongan']) !== '' ? trim((string)$_POST['pangkat_golongan']) : null) : ($current['pangkat_golongan'] ?? null);
            $unitKerja       = trim((string)($_POST['unit_kerja'] ?? $current['unit_kerja'] ?? ''));
            $noPaspor        = isset($_POST['no_paspor']) ? (trim((string)$_POST['no_paspor']) !== '' ? trim((string)$_POST['no_paspor']) : null) : ($current['no_paspor'] ?? null);
            $noHp            = trim((string)($_POST['no_hp'] ?? $current['no_hp'] ?? ''));
            $emailPnj        = trim((string)($_POST['email_pnj'] ?? $_POST['email'] ?? $newEmail ?: ($current['email'] ?? '')));
            $alamat          = isset($_POST['alamat']) ? trim((string)$_POST['alamat']) : ($current['alamat'] ?? null);

            $sqlUpdCiv = "UPDATE civitas
                          SET nama_lengkap     = :nama_lengkap,
                              gelar_depan      = :gelar_depan,
                              gelar_belakang   = :gelar_belakang,
                              nidn             = :nidn,
                              jabatan          = :jabatan,
                              pangkat_golongan = :pangkat_golongan,
                              unit_kerja       = :unit_kerja,
                              no_paspor        = :no_paspor,
                              no_hp            = :no_hp,
                              email_pnj        = :email_pnj,
                              alamat           = :alamat
                          WHERE id_user = :id_user";
            $stmtCiv = $conn->prepare($sqlUpdCiv);
            $stmtCiv->execute([
                ':nama_lengkap'     => $namaLengkap,
                ':gelar_depan'      => $gelarDepan,
                ':gelar_belakang'   => $gelarBelakang,
                ':nidn'             => $nidn,
                ':jabatan'          => $jabatan,
                ':pangkat_golongan' => $pangkatGolongan,
                ':unit_kerja'       => $unitKerja,
                ':no_paspor'        => $noPaspor,
                ':no_hp'            => $noHp,
                ':email_pnj'        => $emailPnj,
                ':alamat'           => $alamat !== '' ? $alamat : null,
                ':id_user'          => $idUser
            ]);
        } else {
            $fullName        = trim((string)($_POST['full_name'] ?? $_POST['nama_lengkap'] ?? $current['nama_lengkap'] ?? ''));
            $countryOrigin   = trim((string)($_POST['country_origin'] ?? $_POST['nationality'] ?? $current['country_origin'] ?? 'International'));
            $nationality     = trim((string)($_POST['nationality'] ?? $countryOrigin));
            $homeInstitution = trim((string)($_POST['home_institution'] ?? $current['home_institution'] ?? '-'));
            $phoneNumber     = trim((string)($_POST['phone_number'] ?? $_POST['no_hp'] ?? $current['no_hp'] ?? '-'));

            $sqlUpdExt = "UPDATE mahasiswa_luar
                          SET full_name        = :full_name,
                              nationality      = :nationality,
                              home_institution = :home_institution,
                              country_origin   = :country_origin,
                              phone_number     = :phone_number
                          WHERE id_user = :id_user";
            $stmtExt = $conn->prepare($sqlUpdExt);
            $stmtExt->execute([
                ':full_name'        => $fullName,
                ':nationality'      => $nationality ?: 'International',
                ':home_institution' => $homeInstitution ?: '-',
                ':country_origin'   => $countryOrigin ?: 'International',
                ':phone_number'     => $phoneNumber ?: '-',
                ':id_user'          => $idUser
            ]);
        }

        $conn->commit();

        getFreshUserProfile($conn, $idUser);

        $_SESSION['user']['kontak_darurat_nama']     = trim((string)($_POST['kontak_darurat_nama'] ?? ''));
        $_SESSION['user']['kontak_darurat_hubungan'] = trim((string)($_POST['kontak_darurat_hubungan'] ?? ''));
        $_SESSION['user']['kontak_darurat_telepon']  = trim((string)($_POST['kontak_darurat_telepon'] ?? ''));

        $_SESSION['success'] = 'Perubahan data profil berhasil disimpan!';
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $_SESSION['error'] = 'Gagal menyimpan perubahan profil: ' . $e->getMessage();
    }
} else {
    $curr = $_SESSION['user'] ?? ['role' => $normRole];

    if ($normRole === 'mahasiswa') {
        $nama = trim((string)($_POST['nama_lengkap'] ?? $curr['nama_lengkap'] ?? ''));
        $thn  = trim((string)($_POST['tahun_akademik'] ?? $curr['tahun_akademik'] ?? ''));
        $hp   = trim((string)($_POST['no_hp'] ?? $curr['no_hp'] ?? ''));
        $curr = array_merge($curr, [
            'role'           => 'mahasiswa',
            'nama_lengkap'   => $nama,
            'email'          => trim((string)($_POST['email'] ?? $curr['email'] ?? '')),
            'no_hp'          => $hp,
            'tempat_lahir'   => trim((string)($_POST['tempat_lahir'] ?? $curr['tempat_lahir'] ?? '')),
            'tanggal_lahir'  => trim((string)($_POST['tanggal_lahir'] ?? $curr['tanggal_lahir'] ?? '')),
            'jenis_kelamin'  => trim((string)($_POST['jenis_kelamin'] ?? $curr['jenis_kelamin'] ?? '')),
            'jurusan'        => trim((string)($_POST['jurusan'] ?? $curr['jurusan'] ?? '')),
            'prodi'          => trim((string)($_POST['prodi'] ?? $curr['prodi'] ?? '')),
            'angkatan'       => $_POST['angkatan'] ?? ($curr['angkatan'] ?? null),
            'tahun_akademik' => $thn,
            'ipk'            => trim((string)($_POST['ipk'] ?? $curr['ipk'] ?? '')),
            'no_paspor'      => trim((string)($_POST['no_paspor'] ?? $curr['no_paspor'] ?? '')),
            'alamat'         => trim((string)($_POST['alamat'] ?? $curr['alamat'] ?? ''))
        ]);
    } elseif ($normRole === 'sivitas') {
        $namaAsli = trim((string)($_POST['nama_lengkap'] ?? $curr['nama_asli'] ?? ''));
        $gd       = trim((string)($_POST['gelar_depan'] ?? $curr['gelar_depan'] ?? ''));
        $gb       = trim((string)($_POST['gelar_belakang'] ?? $curr['gelar_belakang'] ?? ''));
        $fullName = trim(($gd ? $gd . ' ' : '') . $namaAsli) . ($gb ? ', ' . $gb : '');
        $hp       = trim((string)($_POST['no_hp'] ?? $curr['no_hp'] ?? ''));
        $em       = trim((string)($_POST['email_pnj'] ?? $_POST['email'] ?? $curr['email'] ?? ''));
        $curr = array_merge($curr, [
            'role'             => 'sivitas',
            'nama_lengkap'     => $fullName,
            'nama_asli'        => $namaAsli,
            'gelar_depan'      => $gd,
            'gelar_belakang'   => $gb,
            'nidn'             => trim((string)($_POST['nidn'] ?? $curr['nidn'] ?? '')),
            'jabatan'          => trim((string)($_POST['jabatan'] ?? $curr['jabatan'] ?? '')),
            'pangkat_golongan' => trim((string)($_POST['pangkat_golongan'] ?? $curr['pangkat_golongan'] ?? '')),
            'unit_kerja'       => trim((string)($_POST['unit_kerja'] ?? $curr['unit_kerja'] ?? '')),
            'no_paspor'        => trim((string)($_POST['no_paspor'] ?? $curr['no_paspor'] ?? '')),
            'no_hp'            => $hp,
            'email'            => $em,
            'email_pnj'        => $em,
            'alamat'           => trim((string)($_POST['alamat'] ?? $curr['alamat'] ?? ''))
        ]);
    } else {
        $fullName = trim((string)($_POST['full_name'] ?? $_POST['nama_lengkap'] ?? $curr['nama_lengkap'] ?? ''));
        $hp       = trim((string)($_POST['phone_number'] ?? $_POST['no_hp'] ?? $curr['no_hp'] ?? ''));
        $inst     = trim((string)($_POST['home_institution'] ?? $curr['home_institution'] ?? ''));
        $neg      = trim((string)($_POST['country_origin'] ?? $_POST['nationality'] ?? $curr['country_origin'] ?? ''));
        $curr = array_merge($curr, [
            'role'             => 'eksternal',
            'full_name'        => $fullName,
            'nama_lengkap'     => $fullName,
            'email'            => trim((string)($_POST['email'] ?? $curr['email'] ?? '')),
            'no_hp'            => $hp,
            'phone_number'     => $hp,
            'home_institution' => $inst,
            'country_origin'   => $neg,
            'nationality'      => trim((string)($_POST['nationality'] ?? $neg))
        ]);
    }

    $curr['kontak_darurat_nama']     = trim((string)($_POST['kontak_darurat_nama'] ?? ''));
    $curr['kontak_darurat_hubungan'] = trim((string)($_POST['kontak_darurat_hubungan'] ?? ''));
    $curr['kontak_darurat_telepon']  = trim((string)($_POST['kontak_darurat_telepon'] ?? ''));

    $_SESSION['user']    = $curr;
    $_SESSION['success'] = 'Perubahan data profil berhasil disimpan!';
}

header('Location: ../profil-user/index.php');
exit;

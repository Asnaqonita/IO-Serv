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

$idPengguna = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
$peranAkun  = $_SESSION['user']['role'] ?? ($_POST['role'] ?? 'mahasiswa');

$peranStandar = strtolower(trim((string)$peranAkun));
if (in_array($peranStandar, ['dosen', 'tendik', 'civitas', 'sivitas'], true)) {
    $peranStandar = 'sivitas';
} elseif ($peranStandar !== 'eksternal') {
    $peranStandar = 'mahasiswa';
}

if (!empty($idPengguna) && is_numeric($idPengguna)) {
    try {
        ensureProfilSchema($koneksiDatabase);

        $koneksiDatabase->beginTransaction();

        $profilSaatIni = getFreshUserProfile($koneksiDatabase, $idPengguna) ?: [];
        $emailBaru     = trim((string)($_POST['email'] ?? $_POST['email_pnj'] ?? $profilSaatIni['email'] ?? ''));

        // Cek apakah email baru yang diketik user sudah dipakai oleh orang lain:
        // "WHERE LOWER(email) = LOWER(:email) AND id_user <> :id_user"
        // Tanda "<>" artinya "TIDAK SAMA DENGAN". Jadi kita mencari: "Ada nggak akun milik orang lain
        // (yang id_user-nya BUKAN id_user saya) yang sudah memakai email ini?".
        if ($emailBaru !== '') {
            $pernyataanCekEmail = $koneksiDatabase->prepare("SELECT id_user FROM users WHERE LOWER(email) = LOWER(:email) AND id_user <> :id_user LIMIT 1");
            $pernyataanCekEmail->execute([':email' => $emailBaru, ':id_user' => $idPengguna]);
            if ($pernyataanCekEmail->fetchColumn()) {
                throw new Exception("Alamat email tersebut sudah digunakan oleh akun lain.");
            }

            $pernyataanPerbaruiPengguna = $koneksiDatabase->prepare("UPDATE users SET email = :email WHERE id_user = :id_user");
            $pernyataanPerbaruiPengguna->execute([':email' => $emailBaru, ':id_user' => $idPengguna]);
        }

        if ($peranStandar === 'mahasiswa') {
            $namaLengkap         = trim((string)($_POST['nama_lengkap'] ?? $profilSaatIni['nama_lengkap'] ?? ''));
            $tempatLahir         = isset($_POST['tempat_lahir']) ? trim((string)$_POST['tempat_lahir']) : ($profilSaatIni['tempat_lahir'] ?? null);
            $tanggalLahir        = !empty($_POST['tanggal_lahir']) ? trim((string)$_POST['tanggal_lahir']) : ($profilSaatIni['tanggal_lahir'] ?? null);
            $jenisKelamin        = !empty($_POST['jenis_kelamin']) ? trim((string)$_POST['jenis_kelamin']) : ($profilSaatIni['jenis_kelamin'] ?? null);
            $jurusan             = trim((string)($_POST['jurusan'] ?? $profilSaatIni['jurusan'] ?? ''));
            $programStudi        = trim((string)($_POST['prodi'] ?? $profilSaatIni['prodi'] ?? ''));
            $angkatanMentah      = isset($_POST['angkatan']) ? trim((string)$_POST['angkatan']) : '';
            $angkatan            = ($angkatanMentah !== '' && is_numeric($angkatanMentah)) ? (int)$angkatanMentah : ($profilSaatIni['angkatan'] ?? null);
            $tahunAkademik       = trim((string)($_POST['tahun_akademik'] ?? $profilSaatIni['tahun_akademik'] ?? ''));
            $indeksPrestasiMentah = isset($_POST['ipk']) ? str_replace(',', '.', trim((string)$_POST['ipk'])) : '';
            $indeksPrestasi      = ($indeksPrestasiMentah !== '' && is_numeric($indeksPrestasiMentah)) ? (float)$indeksPrestasiMentah : ($profilSaatIni['ipk'] ?? null);
            $nomorPaspor         = isset($_POST['no_paspor']) ? (trim((string)$_POST['no_paspor']) !== '' ? trim((string)$_POST['no_paspor']) : null) : ($profilSaatIni['no_paspor'] ?? null);
            $nomorTelepon        = trim((string)($_POST['no_hp'] ?? $profilSaatIni['no_hp'] ?? ''));
            $alamatDomisili      = isset($_POST['alamat']) ? trim((string)$_POST['alamat']) : ($profilSaatIni['alamat'] ?? null);

            $sqlPerbaruiMahasiswa = "UPDATE mahasiswa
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
            $pernyataanMahasiswa = $koneksiDatabase->prepare($sqlPerbaruiMahasiswa);
            $pernyataanMahasiswa->execute([
                ':nama_lengkap'   => $namaLengkap,
                ':tempat_lahir'   => $tempatLahir !== '' ? $tempatLahir : null,
                ':tanggal_lahir'  => $tanggalLahir ?: null,
                ':jenis_kelamin'  => $jenisKelamin ?: null,
                ':jurusan'        => $jurusan,
                ':prodi'          => $programStudi,
                ':angkatan'       => $angkatan,
                ':tahun_akademik' => $tahunAkademik !== '' ? $tahunAkademik : null,
                ':ipk'            => $indeksPrestasi,
                ':no_paspor'      => $nomorPaspor,
                ':no_hp'          => $nomorTelepon,
                ':alamat'         => $alamatDomisili !== '' ? $alamatDomisili : null,
                ':id_user'        => $idPengguna
            ]);
        } elseif ($peranStandar === 'sivitas') {
            $namaLengkap     = trim((string)($_POST['nama_lengkap'] ?? $_POST['nama_asli'] ?? $profilSaatIni['nama_asli'] ?? $profilSaatIni['nama_lengkap'] ?? ''));
            $gelarDepan      = isset($_POST['gelar_depan']) ? (trim((string)$_POST['gelar_depan']) !== '' ? trim((string)$_POST['gelar_depan']) : null) : ($profilSaatIni['gelar_depan'] ?? null);
            $gelarBelakang   = isset($_POST['gelar_belakang']) ? (trim((string)$_POST['gelar_belakang']) !== '' ? trim((string)$_POST['gelar_belakang']) : null) : ($profilSaatIni['gelar_belakang'] ?? null);
            $nomorNidn       = isset($_POST['nidn']) ? (trim((string)$_POST['nidn']) !== '' ? trim((string)$_POST['nidn']) : null) : ($profilSaatIni['nidn'] ?? null);
            $jabatanPegawai  = trim((string)($_POST['jabatan'] ?? $profilSaatIni['jabatan'] ?? ''));
            $pangkatGolongan = isset($_POST['pangkat_golongan']) ? (trim((string)$_POST['pangkat_golongan']) !== '' ? trim((string)$_POST['pangkat_golongan']) : null) : ($profilSaatIni['pangkat_golongan'] ?? null);
            $unitKerja       = trim((string)($_POST['unit_kerja'] ?? $profilSaatIni['unit_kerja'] ?? ''));
            $nomorPaspor     = isset($_POST['no_paspor']) ? (trim((string)$_POST['no_paspor']) !== '' ? trim((string)$_POST['no_paspor']) : null) : ($profilSaatIni['no_paspor'] ?? null);
            $nomorTelepon    = trim((string)($_POST['no_hp'] ?? $profilSaatIni['no_hp'] ?? ''));
            $emailPnj        = trim((string)($_POST['email_pnj'] ?? $_POST['email'] ?? $emailBaru ?: ($profilSaatIni['email'] ?? '')));
            $alamatDomisili  = isset($_POST['alamat']) ? trim((string)$_POST['alamat']) : ($profilSaatIni['alamat'] ?? null);

            $sqlPerbaruiSivitas = "UPDATE civitas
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
            $pernyataanSivitas = $koneksiDatabase->prepare($sqlPerbaruiSivitas);
            $pernyataanSivitas->execute([
                ':nama_lengkap'     => $namaLengkap,
                ':gelar_depan'      => $gelarDepan,
                ':gelar_belakang'   => $gelarBelakang,
                ':nidn'             => $nomorNidn,
                ':jabatan'          => $jabatanPegawai,
                ':pangkat_golongan' => $pangkatGolongan,
                ':unit_kerja'       => $unitKerja,
                ':no_paspor'        => $nomorPaspor,
                ':no_hp'            => $nomorTelepon,
                ':email_pnj'        => $emailPnj,
                ':alamat'           => $alamatDomisili !== '' ? $alamatDomisili : null,
                ':id_user'          => $idPengguna
            ]);
        } else {
            $namaLengkapTamu = trim((string)($_POST['full_name'] ?? $_POST['nama_lengkap'] ?? $profilSaatIni['nama_lengkap'] ?? ''));
            $kewarganegaraan = trim((string)($_POST['nationality'] ?? $profilSaatIni['nationality'] ?? ''));
            $negaraAsal      = trim((string)($_POST['country_origin'] ?? '')) ?: ($kewarganegaraan ?: ($profilSaatIni['country_origin'] ?? 'International'));
            $institusiAsal   = trim((string)($_POST['home_institution'] ?? $profilSaatIni['home_institution'] ?? '-'));
            $nomorTelepon    = trim((string)($_POST['phone_number'] ?? $_POST['no_hp'] ?? $profilSaatIni['no_hp'] ?? '-'));
            $jenisKelamin    = isset($_POST['gender']) ? (trim((string)$_POST['gender']) !== '' ? trim((string)$_POST['gender']) : null) : ($profilSaatIni['gender'] ?? null);
            $tempatLahir     = isset($_POST['birth_place']) ? (trim((string)$_POST['birth_place']) !== '' ? trim((string)$_POST['birth_place']) : null) : ($profilSaatIni['birth_place'] ?? null);
            $tanggalLahir    = isset($_POST['birth_date']) ? (trim((string)$_POST['birth_date']) !== '' ? trim((string)$_POST['birth_date']) : null) : ($profilSaatIni['birth_date'] ?? null);
            $kedaluwarsaPasp = isset($_POST['passport_expiry']) ? (trim((string)$_POST['passport_expiry']) !== '' ? trim((string)$_POST['passport_expiry']) : null) : ($profilSaatIni['passport_expiry'] ?? null);
            $alamatLuar      = isset($_POST['address']) ? (trim((string)$_POST['address']) !== '' ? trim((string)$_POST['address']) : null) : ($profilSaatIni['address'] ?? null);
            $programStudi    = isset($_POST['prodi']) ? (trim((string)$_POST['prodi']) !== '' ? trim((string)$_POST['prodi']) : null) : ($profilSaatIni['prodi'] ?? null);
            $jurusanAsal     = isset($_POST['department']) ? (trim((string)$_POST['department']) !== '' ? trim((string)$_POST['department']) : null) : ($profilSaatIni['department'] ?? null);

            $sqlPerbaruiEksternal = "UPDATE mahasiswa_luar
                          SET full_name        = :full_name,
                              nationality      = :nationality,
                              home_institution = :home_institution,
                              country_origin   = :country_origin,
                              phone_number     = :phone_number,
                              gender           = :gender,
                              birth_place      = :birth_place,
                              birth_date       = :birth_date,
                              passport_expiry  = :passport_expiry,
                              address          = :address,
                              prodi            = :prodi,
                              department       = :department
                          WHERE id_user = :id_user";
            $pernyataanEksternal = $koneksiDatabase->prepare($sqlPerbaruiEksternal);
            $pernyataanEksternal->execute([
                ':full_name'        => $namaLengkapTamu,
                ':nationality'      => $kewarganegaraan ?: $negaraAsal,
                ':home_institution' => $institusiAsal ?: '-',
                ':country_origin'   => $negaraAsal ?: 'International',
                ':phone_number'     => $nomorTelepon ?: '-',
                ':gender'           => $jenisKelamin,
                ':birth_place'      => $tempatLahir,
                ':birth_date'       => $tanggalLahir,
                ':passport_expiry'  => $kedaluwarsaPasp,
                ':address'          => $alamatLuar,
                ':prodi'            => $programStudi,
                ':department'       => $jurusanAsal,
                ':id_user'          => $idPengguna
            ]);
        }

        $koneksiDatabase->commit();

        getFreshUserProfile($koneksiDatabase, $idPengguna);

        $_SESSION['user']['kontak_darurat_nama']     = trim((string)($_POST['kontak_darurat_nama'] ?? ''));
        $_SESSION['user']['kontak_darurat_hubungan'] = trim((string)($_POST['kontak_darurat_hubungan'] ?? ''));
        $_SESSION['user']['kontak_darurat_telepon']  = trim((string)($_POST['kontak_darurat_telepon'] ?? ''));

        $_SESSION['success'] = 'Perubahan data profil berhasil disimpan!';
    } catch (Exception $kesalahanSistem) {
        if ($koneksiDatabase->inTransaction()) {
            $koneksiDatabase->rollBack();
        }
        $_SESSION['error'] = 'Gagal menyimpan perubahan profil: ' . $kesalahanSistem->getMessage();
    }
} else {
    $dataSesiSaatIni = $_SESSION['user'] ?? ['role' => $peranStandar];

    if ($peranStandar === 'mahasiswa') {
        $namaLengkap   = trim((string)($_POST['nama_lengkap'] ?? $dataSesiSaatIni['nama_lengkap'] ?? ''));
        $tahunAkademik = trim((string)($_POST['tahun_akademik'] ?? $dataSesiSaatIni['tahun_akademik'] ?? ''));
        $nomorTelepon  = trim((string)($_POST['no_hp'] ?? $dataSesiSaatIni['no_hp'] ?? ''));
        $dataSesiSaatIni = array_merge($dataSesiSaatIni, [
            'role'           => 'mahasiswa',
            'nama_lengkap'   => $namaLengkap,
            'email'          => trim((string)($_POST['email'] ?? $dataSesiSaatIni['email'] ?? '')),
            'no_hp'          => $nomorTelepon,
            'tempat_lahir'   => trim((string)($_POST['tempat_lahir'] ?? $dataSesiSaatIni['tempat_lahir'] ?? '')),
            'tanggal_lahir'  => trim((string)($_POST['tanggal_lahir'] ?? $dataSesiSaatIni['tanggal_lahir'] ?? '')),
            'jenis_kelamin'  => trim((string)($_POST['jenis_kelamin'] ?? $dataSesiSaatIni['jenis_kelamin'] ?? '')),
            'jurusan'        => trim((string)($_POST['jurusan'] ?? $dataSesiSaatIni['jurusan'] ?? '')),
            'prodi'          => trim((string)($_POST['prodi'] ?? $dataSesiSaatIni['prodi'] ?? '')),
            'angkatan'       => $_POST['angkatan'] ?? ($dataSesiSaatIni['angkatan'] ?? null),
            'tahun_akademik' => $tahunAkademik,
            'ipk'            => trim((string)($_POST['ipk'] ?? $dataSesiSaatIni['ipk'] ?? '')),
            'no_paspor'      => trim((string)($_POST['no_paspor'] ?? $dataSesiSaatIni['no_paspor'] ?? '')),
            'alamat'         => trim((string)($_POST['alamat'] ?? $dataSesiSaatIni['alamat'] ?? ''))
        ]);
    } elseif ($peranStandar === 'sivitas') {
        $namaAsli               = trim((string)($_POST['nama_lengkap'] ?? $dataSesiSaatIni['nama_asli'] ?? ''));
        $gelarDepan             = trim((string)($_POST['gelar_depan'] ?? $dataSesiSaatIni['gelar_depan'] ?? ''));
        $gelarBelakang          = trim((string)($_POST['gelar_belakang'] ?? $dataSesiSaatIni['gelar_belakang'] ?? ''));
        $namaLengkapDenganGelar = trim(($gelarDepan ? $gelarDepan . ' ' : '') . $namaAsli) . ($gelarBelakang ? ', ' . $gelarBelakang : '');
        $nomorTelepon           = trim((string)($_POST['no_hp'] ?? $dataSesiSaatIni['no_hp'] ?? ''));
        $alamatEmail            = trim((string)($_POST['email_pnj'] ?? $_POST['email'] ?? $dataSesiSaatIni['email'] ?? ''));
        $dataSesiSaatIni = array_merge($dataSesiSaatIni, [
            'role'             => 'sivitas',
            'nama_lengkap'     => $namaLengkapDenganGelar,
            'nama_asli'        => $namaAsli,
            'gelar_depan'      => $gelarDepan,
            'gelar_belakang'   => $gelarBelakang,
            'nidn'             => trim((string)($_POST['nidn'] ?? $dataSesiSaatIni['nidn'] ?? '')),
            'jabatan'          => trim((string)($_POST['jabatan'] ?? $dataSesiSaatIni['jabatan'] ?? '')),
            'pangkat_golongan' => trim((string)($_POST['pangkat_golongan'] ?? $dataSesiSaatIni['pangkat_golongan'] ?? '')),
            'unit_kerja'       => trim((string)($_POST['unit_kerja'] ?? $dataSesiSaatIni['unit_kerja'] ?? '')),
            'no_paspor'        => trim((string)($_POST['no_paspor'] ?? $dataSesiSaatIni['no_paspor'] ?? '')),
            'no_hp'            => $nomorTelepon,
            'email'            => $alamatEmail,
            'email_pnj'        => $alamatEmail,
            'alamat'           => trim((string)($_POST['alamat'] ?? $dataSesiSaatIni['alamat'] ?? ''))
        ]);
    } else {
        $namaLengkapTamu = trim((string)($_POST['full_name'] ?? $_POST['nama_lengkap'] ?? $dataSesiSaatIni['nama_lengkap'] ?? ''));
        $nomorTelepon    = trim((string)($_POST['phone_number'] ?? $_POST['no_hp'] ?? $dataSesiSaatIni['no_hp'] ?? ''));
        $institusiAsal   = trim((string)($_POST['home_institution'] ?? $dataSesiSaatIni['home_institution'] ?? ''));
        $negaraAsal      = trim((string)($_POST['country_origin'] ?? $_POST['nationality'] ?? $dataSesiSaatIni['country_origin'] ?? ''));
        $dataSesiSaatIni = array_merge($dataSesiSaatIni, [
            'role'             => 'eksternal',
            'full_name'        => $namaLengkapTamu,
            'nama_lengkap'     => $namaLengkapTamu,
            'email'            => trim((string)($_POST['email'] ?? $dataSesiSaatIni['email'] ?? '')),
            'no_hp'            => $nomorTelepon,
            'phone_number'     => $nomorTelepon,
            'home_institution' => $institusiAsal,
            'country_origin'   => $negaraAsal,
            'nationality'      => trim((string)($_POST['nationality'] ?? $negaraAsal)),
            'gender'           => trim((string)($_POST['gender'] ?? $dataSesiSaatIni['gender'] ?? '')),
            'jenis_kelamin'    => trim((string)($_POST['gender'] ?? $dataSesiSaatIni['jenis_kelamin'] ?? '')),
            'birth_place'      => trim((string)($_POST['birth_place'] ?? $dataSesiSaatIni['birth_place'] ?? '')),
            'birth_date'       => trim((string)($_POST['birth_date'] ?? $dataSesiSaatIni['birth_date'] ?? '')),
            'tanggal_lahir'    => trim((string)($_POST['birth_date'] ?? $dataSesiSaatIni['tanggal_lahir'] ?? '')),
            'passport_expiry'  => trim((string)($_POST['passport_expiry'] ?? $dataSesiSaatIni['passport_expiry'] ?? '')),
            'address'          => trim((string)($_POST['address'] ?? $dataSesiSaatIni['address'] ?? '')),
            'prodi'            => trim((string)($_POST['prodi'] ?? $dataSesiSaatIni['prodi'] ?? '')),
            'department'       => trim((string)($_POST['department'] ?? $dataSesiSaatIni['department'] ?? ''))
        ]);
    }

    $dataSesiSaatIni['kontak_darurat_nama']     = trim((string)($_POST['kontak_darurat_nama'] ?? ''));
    $dataSesiSaatIni['kontak_darurat_hubungan'] = trim((string)($_POST['kontak_darurat_hubungan'] ?? ''));
    $dataSesiSaatIni['kontak_darurat_telepon']  = trim((string)($_POST['kontak_darurat_telepon'] ?? ''));

    $_SESSION['user']    = $dataSesiSaatIni;
    $_SESSION['success'] = 'Perubahan data profil berhasil disimpan!';
}

header('Location: ../profil-user/index.php');
exit;

<?php
/**
 * ============================================================================
 * HALAMAN UTAMA PORTAL AKUN & PROFIL PENGGUNA (profil-user/index.php)
 * ============================================================================
 * Halo Tim! File ini adalah "kerangka induk" untuk halaman Portal Akun Pengguna.
 * Di sebelah kiri selalu tampil Kartu Ringkasan Profil & 3 Menu Tab:
 *   01 Profil Pengguna
 *   02 Riwayat Pengajuan
 *   03 Pusat Notifikasi
 * Sedangkan isi di sebelah kanan akan berganti-ganti memanggil `profil.php`,
 * `pengajuan.php`, atau `notifikasi.php` sesuai parameter URL `?tab=...`.
 *
 * ALUR KERJA FILE INI:
 * 1. Pengecekan Login:
 *    Kalau user belum login (`empty($userId)`), langsung kembalikan ke halaman
 *    `process/auth-login.php` sambil menitipkan pesan peringatan.
 * 2. Penyimpanan Perubahan Profil (`if ($_SERVER['REQUEST_METHOD'] === 'POST')`):
 *    - Ketika user menekan tombol "SIMPAN PERUBAHAN PROFIL", bagian ini menangkap
 *      input form menggunakan transaksi database (`$conn->beginTransaction()`).
 *    - Mengecek apakah email baru yang diketik bentrok/sama dengan akun orang lain.
 *    - Meng-update tabel `users` dan tabel detail yang sesuai dengan role user:
 *      * Role `mahasiswa` -> update tabel `mahasiswa`
 *      * Role `sivitas`   -> update tabel `civitas`
 *      * Role `eksternal` -> update tabel `mahasiswa_luar`
 *    - Setelah `commit()`, data terbaru diambil lagi dengan `fetchFreshProfile()`
 *      dan disimpan ke `$_SESSION['user']` supaya kartu profil & auto-fill form
 *      Outbound/Inbound/PDLN langsung ikut ter-update detik itu juga!
 * 3. Penyiapan Data Kartu Profil & Pemanggilan Tab (`profil`, `pengajuan`, `notifikasi`).
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../process/get-profil.php';
require_once __DIR__ . '/../process/pdln-statistik.php';

// 1. Cek apakah user sudah login; jika belum, arahkan ke halaman login
$idPengguna = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (empty($idPengguna)) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu untuk mengakses halaman profil.';
    header('Location: ../process/auth-login.php');
    exit;
}

// PENJELASAN $idDatabaseValid:
// Kenapa kita mengecek `ctype_digit((string)$idPengguna) && (int)$idPengguna <= 2147483647`?
// Karena kolom `id_user` di PostgreSQL bertipe INTEGER 32-bit (batas angka tertingginya 2.147.483.647).
// Kalau seseorang login pakai tombol Demo/Simulasi SSO, ID-nya berupa NIP 18 digit ('197804122005011002')
// yang melebihi batas INTEGER. Pengecekan ini memastikan kita hanya menjalankan query SQL ke database
// kalau akun tersebut memang akun asli dari database PostgreSQL!
$idDatabaseValid = ctype_digit((string)$idPengguna) && (int)$idPengguna > 0 && (int)$idPengguna <= 2147483647;

// Fungsi pembantu untuk mengambil ulang data profil paling segar dari database PostgreSQL
function fetchFreshProfile(PDO $koneksiDatabase, int $idPenggunaTarget): ?array
{
    $profilTerbaru = getFreshUserProfile($koneksiDatabase, $idPenggunaTarget);
    return !empty($profilTerbaru) ? $profilTerbaru : null;
}

// Normalisasi nama role user menjadi 3 kategori standar: 'mahasiswa', 'sivitas', atau 'eksternal'
$peranSesiMentah = strtolower(trim((string)($_SESSION['user']['role'] ?? $_SESSION['role'] ?? 'mahasiswa')));
if (in_array($peranSesiMentah, ['dosen', 'tendik', 'civitas', 'sivitas'], true)) {
    $peranAktif = 'sivitas';
} elseif (in_array($peranSesiMentah, ['eksternal', 'mhl', 'mahasiswa_luar'], true)) {
    $peranAktif = 'eksternal';
} else {
    $peranAktif = 'mahasiswa';
}

// 2. Proses penyimpanan saat form edit profil atau aksi notifikasi di-submit (method POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action_type'] ?? '') === 'mark_notif_read') {
        if ($idDatabaseValid) {
            try {
                $stmtBaca = $koneksiDatabase->prepare(
                    "UPDATE notifikasi SET is_read = true WHERE id_user = :id_user AND is_read = false"
                );
                $stmtBaca->execute([':id_user' => (int)$idPengguna]);
                $_SESSION['success'] = 'Semua notifikasi telah ditandai sudah dibaca.';
            } catch (Throwable $abaikanKesalahan) {
            }
        }
        header('Location: index.php?tab=notifikasi');
        exit;
    }

    try {
        if ($idDatabaseValid) {
            $koneksiDatabase->beginTransaction();

            $masukanEmail = ($peranAktif === 'sivitas')
                ? trim($_POST['email_pnj'] ?? $_POST['email'] ?? '')
                : trim($_POST['email'] ?? '');

            if (empty($masukanEmail)) {
                throw new Exception('Alamat email wajib diisi.');
            }

            // Pastikan email baru tidak dipakai oleh akun user lain
            $pernyataanCekDuplikat = $koneksiDatabase->prepare("SELECT id_user FROM users WHERE LOWER(email) = LOWER(:email) AND id_user <> :id_user LIMIT 1");
            $pernyataanCekDuplikat->execute([
                ':email'   => $masukanEmail,
                ':id_user' => (int)$idPengguna
            ]);
            if ($pernyataanCekDuplikat->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception('Alamat email tersebut sudah digunakan oleh akun lain.');
            }

            // Update email utama di tabel users
            $pernyataanPerbaruiPengguna = $koneksiDatabase->prepare("UPDATE users SET email = :email WHERE id_user = :id_user");
            $pernyataanPerbaruiPengguna->execute([
                ':email'   => $masukanEmail,
                ':id_user' => (int)$idPengguna
            ]);

            // Update biodata sesuai role masing-masing (mahasiswa / civitas / mahasiswa_luar)
            if ($peranAktif === 'mahasiswa') {
                $namaLengkap          = trim($_POST['nama_lengkap'] ?? '');
                $tempatLahir          = !empty($_POST['tempat_lahir']) ? trim($_POST['tempat_lahir']) : null;
                $tanggalLahir         = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null;
                $jenisKelamin         = !empty($_POST['jenis_kelamin']) ? trim($_POST['jenis_kelamin']) : null;
                $jurusan              = trim($_POST['jurusan'] ?? '');
                $programStudi         = trim($_POST['prodi'] ?? '');
                $tahunAngkatan        = (!empty($_POST['angkatan']) && is_numeric($_POST['angkatan'])) ? (int)$_POST['angkatan'] : null;
                $indeksPrestasiMentah = isset($_POST['ipk']) ? str_replace(',', '.', trim((string)$_POST['ipk'])) : '';
                $indeksPrestasi       = ($indeksPrestasiMentah !== '' && is_numeric($indeksPrestasiMentah)) ? (float)$indeksPrestasiMentah : null;
                $nomorPaspor          = !empty($_POST['no_paspor']) ? trim($_POST['no_paspor']) : null;
                $nomorTelepon         = trim($_POST['no_hp'] ?? '');
                $alamatDomisili       = !empty($_POST['alamat']) ? trim($_POST['alamat']) : null;
                $tahunAkademik        = !empty($_POST['tahun_akademik']) ? trim($_POST['tahun_akademik']) : null;

                if (empty($namaLengkap) || empty($jurusan) || empty($programStudi) || empty($nomorTelepon)) {
                    throw new Exception('Nama lengkap, jurusan, program studi, dan nomor HP wajib diisi.');
                }

                ensureProfilSchema($koneksiDatabase);

                $pernyataanMahasiswa = $koneksiDatabase->prepare(
                    "UPDATE mahasiswa
                     SET nama_lengkap = :nama_lengkap, tempat_lahir = :tempat_lahir,
                         tanggal_lahir = :tanggal_lahir, jenis_kelamin = :jenis_kelamin,
                         jurusan = :jurusan, prodi = :prodi, angkatan = :angkatan,
                         tahun_akademik = :tahun_akademik, ipk = :ipk,
                         no_paspor = :no_paspor, no_hp = :no_hp, alamat = :alamat
                     WHERE id_user = :id_user"
                );
                $pernyataanMahasiswa->execute([
                    ':nama_lengkap'   => $namaLengkap,
                    ':tempat_lahir'   => $tempatLahir,
                    ':tanggal_lahir'  => $tanggalLahir,
                    ':jenis_kelamin'  => $jenisKelamin,
                    ':jurusan'        => $jurusan,
                    ':prodi'          => $programStudi,
                    ':angkatan'       => $tahunAngkatan,
                    ':tahun_akademik' => $tahunAkademik,
                    ':ipk'            => $indeksPrestasi,
                    ':no_paspor'      => $nomorPaspor,
                    ':no_hp'          => $nomorTelepon,
                    ':alamat'         => $alamatDomisili,
                    ':id_user'        => (int)$idPengguna
                ]);

                $_SESSION['user']['tahun_akademik'] = (string)$tahunAkademik;

            } elseif ($peranAktif === 'sivitas') {
                $nomorNidn       = !empty($_POST['nidn']) ? trim($_POST['nidn']) : null;
                $namaLengkap     = trim($_POST['nama_lengkap'] ?? '');
                $gelarDepan      = !empty($_POST['gelar_depan']) ? trim($_POST['gelar_depan']) : null;
                $gelarBelakang   = !empty($_POST['gelar_belakang']) ? trim($_POST['gelar_belakang']) : null;
                $jabatanPegawai  = trim($_POST['jabatan'] ?? '');
                $pangkatGolongan = !empty($_POST['pangkat_golongan']) ? trim($_POST['pangkat_golongan']) : null;
                $unitKerja       = trim($_POST['unit_kerja'] ?? '');
                $nomorPaspor     = !empty($_POST['no_paspor']) ? trim($_POST['no_paspor']) : null;
                $nomorTelepon    = trim($_POST['no_hp'] ?? '');
                $alamatDomisili  = !empty($_POST['alamat']) ? trim($_POST['alamat']) : null;

                if (empty($namaLengkap) || empty($jabatanPegawai) || empty($unitKerja) || empty($nomorTelepon)) {
                    throw new Exception('Nama lengkap, jabatan, unit kerja, dan nomor HP wajib diisi.');
                }

                $pernyataanSivitas = $koneksiDatabase->prepare(
                    "UPDATE civitas
                     SET nidn = :nidn, nama_lengkap = :nama_lengkap, gelar_depan = :gelar_depan,
                         gelar_belakang = :gelar_belakang, jabatan = :jabatan,
                         pangkat_golongan = :pangkat_golongan, unit_kerja = :unit_kerja,
                         no_paspor = :no_paspor, no_hp = :no_hp, email_pnj = :email_pnj, alamat = :alamat
                     WHERE id_user = :id_user"
                );
                $pernyataanSivitas->execute([
                    ':nidn'             => $nomorNidn,
                    ':nama_lengkap'     => $namaLengkap,
                    ':gelar_depan'      => $gelarDepan,
                    ':gelar_belakang'   => $gelarBelakang,
                    ':jabatan'          => $jabatanPegawai,
                    ':pangkat_golongan' => $pangkatGolongan,
                    ':unit_kerja'       => $unitKerja,
                    ':no_paspor'        => $nomorPaspor,
                    ':no_hp'            => $nomorTelepon,
                    ':email_pnj'        => $masukanEmail,
                    ':alamat'           => $alamatDomisili,
                    ':id_user'          => (int)$idPengguna
                ]);

            } else {
                ensureProfilSchema($koneksiDatabase);

                $namaLengkapTamu = trim($_POST['full_name'] ?? '');
                $kewarganegaraan = trim($_POST['nationality'] ?? '');
                $negaraAsal      = trim($_POST['country_origin'] ?? '') ?: $kewarganegaraan;
                $institusiAsal   = trim($_POST['home_institution'] ?? '');
                $nomorTelepon    = trim($_POST['phone_number'] ?? '');
                $jenisKelamin    = !empty($_POST['gender']) ? trim($_POST['gender']) : null;
                $tempatLahir     = !empty($_POST['birth_place']) ? trim($_POST['birth_place']) : null;
                $tanggalLahir    = !empty($_POST['birth_date']) ? trim($_POST['birth_date']) : null;
                $kedaluwarsaPasp = !empty($_POST['passport_expiry']) ? trim($_POST['passport_expiry']) : null;
                $alamatLuar      = !empty($_POST['address']) ? trim($_POST['address']) : null;
                $programStudi    = !empty($_POST['prodi']) ? trim($_POST['prodi']) : null;
                $jurusanAsal     = !empty($_POST['department']) ? trim($_POST['department']) : null;

                if (empty($namaLengkapTamu) || empty($negaraAsal) || empty($institusiAsal) || empty($nomorTelepon)) {
                    throw new Exception('Please complete all required external profile fields.');
                }

                $pernyataanEksternal = $koneksiDatabase->prepare(
                    "UPDATE mahasiswa_luar
                     SET full_name = :full_name, nationality = :nationality,
                         home_institution = :home_institution, country_origin = :country_origin,
                         phone_number = :phone_number, gender = :gender,
                         birth_place = :birth_place, birth_date = :birth_date,
                         passport_expiry = :passport_expiry, address = :address,
                         prodi = :prodi, department = :department
                     WHERE id_user = :id_user"
                );
                $pernyataanEksternal->execute([
                    ':full_name'        => $namaLengkapTamu,
                    ':nationality'      => $kewarganegaraan ?: $negaraAsal,
                    ':home_institution' => $institusiAsal,
                    ':country_origin'   => $negaraAsal,
                    ':phone_number'     => $nomorTelepon,
                    ':gender'           => $jenisKelamin,
                    ':birth_place'      => $tempatLahir,
                    ':birth_date'       => $tanggalLahir,
                    ':passport_expiry'  => $kedaluwarsaPasp,
                    ':address'          => $alamatLuar,
                    ':prodi'            => $programStudi,
                    ':department'       => $jurusanAsal,
                    ':id_user'          => (int)$idPengguna
                ]);
            }

            $koneksiDatabase->commit();

            $profilTerbaru = fetchFreshProfile($koneksiDatabase, (int)$idPengguna);
            if ($profilTerbaru) {
                $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], $profilTerbaru);
            }
        }

        $_SESSION['success'] = 'Perubahan profil berhasil disimpan.';
        header('Location: index.php?tab=profil');
        exit;
    } catch (Exception $kesalahanSistem) {
        if ($koneksiDatabase->inTransaction()) {
            $koneksiDatabase->rollBack();
        }
        $_SESSION['error'] = 'Gagal menyimpan perubahan profil: ' . $kesalahanSistem->getMessage();
        header('Location: index.php?tab=profil');
        exit;
    }
}

if ($idDatabaseValid) {
    try {
        $profilTerbaru = fetchFreshProfile($koneksiDatabase, (int)$idPengguna);
        if ($profilTerbaru) {
            $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], $profilTerbaru);
            $_SESSION['role'] = $profilTerbaru['role'];
        }
    } catch (PDOException $abaikanKesalahan) {
    }
}

// Tarik daftar riwayat pengajuan Outbound & PDLN dari database PostgreSQL milik user yang sedang login
$riwayatPengajuan = [];
if ($idDatabaseValid) {
    try {
        $pernyataanCekKolomHapus = $koneksiDatabase->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'outbound' AND column_name = 'deleted_at'");
        $punyaKolomTerhapus      = (bool)$pernyataanCekKolomHapus->fetch();
        $syaratBelumDihapus      = $punyaKolomTerhapus ? " AND o.deleted_at IS NULL " : "";

        $pernyataanRiwayatOutbound = $koneksiDatabase->prepare(
            "SELECT o.id_outbound,
                    o.kode_pengajuan,
                    o.jenis_layanan,
                    o.judul_surat,
                    o.nama_program,
                    o.universitas_tujuan,
                    o.negara_tujuan,
                    o.tgl_mulai,
                    o.tgl_selesai,
                    o.status_outbound,
                    o.file_docx,
                    o.file_pdf,
                    o.file_surat_resmi,
                    o.catatan_admin,
                    o.progress,
                    o.tgl_pengajuan
             FROM outbound o
             INNER JOIN mahasiswa m ON o.nim = m.nim
             WHERE m.id_user = :id_user {$syaratBelumDihapus}
             ORDER BY o.tgl_pengajuan DESC, o.id_outbound DESC"
        );
        $pernyataanRiwayatOutbound->execute([':id_user' => (int)$idPengguna]);
        $daftarBarisOutbound = $pernyataanRiwayatOutbound->fetchAll(PDO::FETCH_ASSOC);

        foreach ($daftarBarisOutbound as $barisOutbound) {
            $waktuMentahOutbound = (string)($barisOutbound['tgl_pengajuan'] ?? '');
            $teksTanggalOutbound = $waktuMentahOutbound !== ''
                ? date('d M Y, H:i', strtotime($waktuMentahOutbound))
                : date('d M Y');
            $teksUniversitas     = trim((string)($barisOutbound['universitas_tujuan'] ?? '-'));
            $teksNegara          = trim((string)($barisOutbound['negara_tujuan'] ?? '-'));
            $teksKategori        = trim((string)($barisOutbound['nama_program'] ?? '-'));
            $judulDokumen        = trim((string)($barisOutbound['judul_surat'] ?? ''));
            if ($judulDokumen === '') {
                $judulDokumen = ($barisOutbound['jenis_layanan'] === 'rekomendasi_visa')
                    ? 'Recommendation Letter for Visa Application'
                    : (string)($barisOutbound['jenis_layanan'] ?? 'Pengajuan Outbound');
            }

            $riwayatPengajuan[] = [
                'id_outbound'    => (int)$barisOutbound['id_outbound'],
                'kode_pengajuan' => (string)($barisOutbound['kode_pengajuan'] ?? ('OUT-' . $barisOutbound['id_outbound'])),
                'kategori'       => 'OUTBOUND',
                'status'         => (string)($barisOutbound['status_outbound'] ?? 'Tahap 1 - Baru Masuk'),
                'judul'          => $judulDokumen,
                'deskripsi'      => 'Tujuan: ' . $teksUniversitas . ' (' . $teksNegara . ') · Kategori: ' . $teksKategori . ' · Tanggal Pengajuan: ' . $teksTanggalOutbound,
                'progress'         => (int)($barisOutbound['progress'] ?? 40),
                'file_pdf'         => (string)($barisOutbound['file_pdf'] ?? ''),
                'file_docx'        => (string)($barisOutbound['file_docx'] ?? ''),
                'file_surat_resmi' => (string)($barisOutbound['file_surat_resmi'] ?? ''),
                'catatan_admin'    => trim((string)($barisOutbound['catatan_admin'] ?? '')),
                'sort_ts'          => $waktuMentahOutbound !== '' ? (strtotime($waktuMentahOutbound) ?: 0) : 0,
            ];
        }
    } catch (PDOException $abaikanKesalahan) {
    }

    // Tarik juga seluruh riwayat pengajuan PDLN milik user dari tabel `pdln`
    try {
        $daftarBarisPdln = getPdlnByUser($koneksiDatabase, (int)$idPengguna);
        foreach ($daftarBarisPdln as $barisPdln) {
            $waktuMentahPdln   = (string)($barisPdln['tgl_pengajuan_full'] ?? $barisPdln['tgl_pengajuan'] ?? '');
            $teksTanggalPdln   = $waktuMentahPdln !== ''
                ? date('d M Y, H:i', strtotime($waktuMentahPdln))
                : date('d M Y');
            $institusiPdln     = trim((string)($barisPdln['institusi_tujuan'] ?? '-'));
            $negaraPdln        = trim((string)($barisPdln['negara_tujuan'] ?? '-'));
            $jenisKegiatanPdln = trim((string)($barisPdln['jenis_kegiatan'] ?? '-'));
            $sumberDanaPdln    = trim((string)($barisPdln['sumber_dana'] ?? '-'));

            $riwayatPengajuan[] = [
                'id_pdln'        => (int)$barisPdln['id_pdln'],
                'kode_pengajuan' => (string)($barisPdln['kode_pdln'] ?? ('PDLN-' . $barisPdln['id_pdln'])),
                'kategori'       => 'PDLN',
                'status'         => (string)($barisPdln['status_label'] ?? 'Baru Diajukan'),
                'status_group'   => (string)($barisPdln['status_group'] ?? 'proses'),
                'judul'          => (string)($barisPdln['nama_kegiatan'] ?? 'Pengajuan PDLN'),
                'deskripsi'      => 'Kode: ' . ($barisPdln['kode_pdln'] ?? '-') . ' · Tujuan: ' . $institusiPdln . ' (' . $negaraPdln . ') · Jenis: ' . ($jenisKegiatanPdln !== '' ? $jenisKegiatanPdln : '-') . ' · Sumber Biaya: ' . ($sumberDanaPdln !== '' ? $sumberDanaPdln : '-') . ' · Tanggal Pengajuan: ' . $teksTanggalPdln,
                'progress'       => (int)($barisPdln['prog'] ?? 0),
                'file_sp_final'  => (string)($barisPdln['file_sp_final'] ?? ''),
                'sort_ts'        => $waktuMentahPdln !== '' ? (strtotime($waktuMentahPdln) ?: 0) : 0,
            ];
        }
    } catch (Throwable $abaikanKesalahan) {
    }

    // Tarik seluruh riwayat pengajuan Inbound milik user dari tabel `inbound`
    try {
        $pernyataanRiwayatInbound = $koneksiDatabase->prepare(
            "SELECT i.id_inbound,
                    i.kode_pengajuan,
                    i.jenis_layanan,
                    i.judul_surat,
                    i.jenis_kegiatan,
                    i.nama_program,
                    i.unit_host_pnj,
                    i.status_inbound,
                    i.file_docx,
                    i.file_pdf,
                    i.file_loa_resmi,
                    i.catatan_admin,
                    i.progress,
                    i.tgl_pengajuan
             FROM inbound i
             INNER JOIN mahasiswa_luar ml ON i.no_paspor = ml.no_paspor
             WHERE ml.id_user = :id_user
             ORDER BY i.tgl_pengajuan DESC, i.id_inbound DESC"
        );
        $pernyataanRiwayatInbound->execute([':id_user' => (int)$idPengguna]);
        $daftarBarisInbound = $pernyataanRiwayatInbound->fetchAll(PDO::FETCH_ASSOC);

        foreach ($daftarBarisInbound as $barisInbound) {
            $waktuMentahInbound = (string)($barisInbound['tgl_pengajuan'] ?? '');
            $teksTanggalInbound = $waktuMentahInbound !== ''
                ? date('d M Y, H:i', strtotime($waktuMentahInbound))
                : date('d M Y');
            $teksHostPnj        = trim((string)($barisInbound['unit_host_pnj'] ?? '-'));
            $teksProgramInb     = trim((string)($barisInbound['nama_program'] ?? '-'));
            $judulInbound       = trim((string)($barisInbound['judul_surat'] ?? ''));
            if ($judulInbound === '') {
                $judulInbound = ($barisInbound['jenis_layanan'] === 'surat_izin_belajar')
                    ? 'Surat Izin Belajar Mahasiswa Asing'
                    : (string)($barisInbound['jenis_layanan'] ?? 'Pengajuan Inbound');
            }

            $riwayatPengajuan[] = [
                'id_inbound'     => (int)$barisInbound['id_inbound'],
                'kode_pengajuan' => (string)($barisInbound['kode_pengajuan'] ?? ('INB-' . $barisInbound['id_inbound'])),
                'kategori'       => 'INBOUND',
                'status'         => (string)($barisInbound['status_inbound'] ?? 'Tahap 1 - Baru Masuk'),
                'judul'          => $judulInbound,
                'deskripsi'      => 'Host PNJ: ' . $teksHostPnj . ' · Program: ' . $teksProgramInb . ' · Tanggal Pengajuan: ' . $teksTanggalInbound,
                'progress'         => (int)($barisInbound['progress'] ?? 40),
                'file_pdf'         => (string)($barisInbound['file_pdf'] ?? ''),
                'file_docx'        => (string)($barisInbound['file_docx'] ?? ''),
                'file_surat_resmi' => (string)($barisInbound['file_loa_resmi'] ?? ''),
                'catatan_admin'    => trim((string)($barisInbound['catatan_admin'] ?? '')),
                'sort_ts'          => $waktuMentahInbound !== '' ? (strtotime($waktuMentahInbound) ?: 0) : 0,
            ];
        }
    } catch (PDOException $abaikanKesalahan) {
    }

    if (count($riwayatPengajuan) > 1) {
        usort($riwayatPengajuan, static function (array $itemPertama, array $itemKedua): int {
            return ($itemKedua['sort_ts'] ?? 0) <=> ($itemPertama['sort_ts'] ?? 0);
        });
    }
}

// Tarik daftar notifikasi & pengumuman broadcast riil untuk user yang sedang login dari tabel `notifikasi`
$daftarNotifikasi       = [];
$jumlahNotifBelumDibaca = 0;
if ($idDatabaseValid) {
    try {
        $stmtNotifUser = $koneksiDatabase->prepare(
            "SELECT id_notif, judul, pesan, is_read, tgl_kirim
             FROM notifikasi
             WHERE id_user = :id_user
             ORDER BY tgl_kirim DESC, id_notif DESC
             LIMIT 30"
        );
        $stmtNotifUser->execute([':id_user' => (int)$idPengguna]);
        $barisNotifUser = $stmtNotifUser->fetchAll(PDO::FETCH_ASSOC);

        foreach ($barisNotifUser as $rowNotif) {
            $sudahDibaca = !empty($rowNotif['is_read']) && $rowNotif['is_read'] !== 'f';
            if (!$sudahDibaca) {
                $jumlahNotifBelumDibaca++;
            }
            $tglNotif = !empty($rowNotif['tgl_kirim'])
                ? date('d M Y, H:i', strtotime((string)$rowNotif['tgl_kirim'])) . ' WIB'
                : '-';
            $daftarNotifikasi[] = [
                'id_notif'  => (int)$rowNotif['id_notif'],
                'judul'     => (string)($rowNotif['judul'] ?? '-'),
                'pesan'     => (string)($rowNotif['pesan'] ?? ''),
                'unread'    => !$sudahDibaca,
                'tgl_kirim' => $tglNotif,
            ];
        }
    } catch (Throwable $abaikanKesalahan) {
    }
}
$jumlahTotalBerkas = count($riwayatPengajuan);

$profilPengguna = (!empty($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : [];

$peranKartuMentah = strtolower(trim((string)($profilPengguna['role'] ?? $_SESSION['role'] ?? 'mahasiswa')));

if (in_array($peranKartuMentah, ['dosen', 'tendik', 'civitas', 'sivitas'], true)) {
    $peranKartuProfil     = 'sivitas';
    $namaPadaKartu        = trim((string)($profilPengguna['nama_lengkap'] ?? ''));
    $emailPadaKartu       = trim((string)($profilPengguna['email_pnj'] ?? $profilPengguna['email'] ?? ''));
    $labelPeranKartu      = 'Sivitas (Dosen / Tendik)';
    $judulMenuPengajuan   = 'Riwayat Pengajuan';
    $labelIdentitasKartu  = 'Nomor Induk Pegawai (NIP/NIDN)';
    $nilaiIdentitasKartu  = (string)($profilPengguna['nip'] ?? $profilPengguna['id'] ?? '-');
    $tautanTombolAjukan   = '../pdln-user.php#pdln/input';
    $teksTombolAjukan     = '+ PENGAJUAN PDLN BARU';
} elseif (in_array($peranKartuMentah, ['eksternal', 'mhl', 'mahasiswa_luar'], true)) {
    $peranKartuProfil     = 'eksternal';
    $namaPadaKartu        = trim((string)($profilPengguna['full_name'] ?? $profilPengguna['nama_lengkap'] ?? ''));
    $emailPadaKartu       = trim((string)($profilPengguna['email'] ?? ''));
    $labelPeranKartu      = 'External / Inbound Guest';
    $judulMenuPengajuan   = 'Riwayat Pengajuan';
    $labelIdentitasKartu  = 'Nomor Paspor (Passport Number)';
    $nilaiIdentitasKartu  = (string)($profilPengguna['no_paspor'] ?? $profilPengguna['id'] ?? '-');
    $tautanTombolAjukan   = '../inbound-user.php';
    $teksTombolAjukan     = '+ APPLY INBOUND REQUEST';
} else {
    $peranKartuProfil     = 'mahasiswa';
    $namaPadaKartu        = trim((string)($profilPengguna['nama_lengkap'] ?? ''));
    $emailPadaKartu       = trim((string)($profilPengguna['email'] ?? ''));
    $labelPeranKartu      = 'Mahasiswa PNJ';
    $judulMenuPengajuan   = 'Riwayat Pengajuan';
    $labelIdentitasKartu  = 'Nomor Induk Mahasiswa (NIM)';
    $nilaiIdentitasKartu  = (string)($profilPengguna['nim'] ?? $profilPengguna['id'] ?? '-');
    $tautanTombolAjukan   = '../outbound-user.php';
    $teksTombolAjukan     = '+ BUAT PENGAJUAN OUTBOUND';
}

// Ambil huruf pertama dari nama user (substr($namaPadaKartu, 0, 1)) lalu ubah jadi huruf kapital (strtoupper)
// untuk ditampilkan di kotak Avatar segi-empat miring (contoh: "Asna Qonita" -> "A")
$inisialNamaKartu = $namaPadaKartu !== '' ? strtoupper(substr($namaPadaKartu, 0, 1)) : 'U';

// Deteksi tab mana yang sedang dibuka dari URL (?tab=profil, ?tab=pengajuan, atau ?tab=notifikasi)
$tabAktif = $_GET['tab'] ?? 'profil';
$daftarJudulTab = [
    'profil'     => 'Profil Pengguna',
    'pengajuan'  => $judulMenuPengajuan,
    'notifikasi' => 'Pusat Notifikasi',
];
// Kalau ada yang mengetik ?tab=aneh di URL, kembalikan ke tab default 'profil'
if (!isset($daftarJudulTab[$tabAktif])) {
    $tabAktif = 'profil';
}
$judulJejakHalaman = $daftarJudulTab[$tabAktif];

// Karena file ini berada di dalam subfolder `profil-user/`, maka untuk memanggil file di folder luar
// kita wajib naik 1 tingkat folder menggunakan `../` ($awalanJalur = '../')
$awalanJalur  = '../';
$judulHalaman = $judulJejakHalaman . ' — I/O Service PNJ';
include __DIR__ . '/../includes/header.php';
?>

<section class="page active" id="page-profile">
  <div class="wrap">
    
    <div class="crumb">
      <a href="<?= $awalanJalur ?>index.php" data-go="home">Beranda</a> / 
      <a href="index.php?tab=profil">Portal Akun</a> / 
      <b id="crumb-active-title"><?= htmlspecialchars($judulJejakHalaman, ENT_QUOTES, 'UTF-8') ?></b>
    </div>

    <div class="fhead">
      <h2 class="ftitle">Profil<em>Pengguna</em></h2>
    </div>

    <div class="profile-grid">
      
      <aside>
        <div class="shell profile-card">
          
          <div class="profile-avatar-wrap">
            <div class="profile-avatar" id="side-avatar"><?= htmlspecialchars($inisialNamaKartu, ENT_QUOTES, 'UTF-8') ?></div>
          </div>

          <h3 class="profile-user-name" id="side-name"><?= htmlspecialchars($namaPadaKartu ?: '-', ENT_QUOTES, 'UTF-8') ?></h3>
          <p class="profile-user-email" id="side-email"><?= htmlspecialchars($emailPadaKartu ?: '-', ENT_QUOTES, 'UTF-8') ?></p>
          
          <div class="profile-role-badge">
            <span id="side-badge"><?= htmlspecialchars($labelPeranKartu, ENT_QUOTES, 'UTF-8') ?></span>
          </div>

          <div class="profile-menu">
            <a href="index.php?tab=profil" id="tab-btn-profil" class="<?= $tabAktif === 'profil' ? 'active' : '' ?>">
              <i>01</i>
              <span id="menu-txt-profil">Profil Pengguna</span>
            </a>
            <a href="index.php?tab=pengajuan" id="tab-btn-pengajuan" class="<?= $tabAktif === 'pengajuan' ? 'active' : '' ?>">
              <i>02</i>
              <span id="menu-txt-pengajuan"><?= htmlspecialchars($judulMenuPengajuan, ENT_QUOTES, 'UTF-8') ?></span>
              <span class="badge" id="menu-badge-pengajuan"><?= (int)$jumlahTotalBerkas ?> Berkas</span>
            </a>
            <a href="index.php?tab=notifikasi" id="tab-btn-notifikasi" class="<?= $tabAktif === 'notifikasi' ? 'active' : '' ?>">
              <i>03</i>
              <span id="menu-txt-notifikasi">Pusat Notifikasi</span>
              <?php if ($jumlahNotifBelumDibaca > 0): ?>
                <span class="badge" id="menu-badge-notifikasi"><?= (int)$jumlahNotifBelumDibaca ?> Baru</span>
              <?php endif; ?>
            </a>
          </div>
        </div>
      </aside>

      <div>
        <?php
        $diDalamIndeksProfil = true;
        if ($tabAktif === 'pengajuan') {
            require __DIR__ . '/pengajuan.php';
        } elseif ($tabAktif === 'notifikasi') {
            require __DIR__ . '/notifikasi.php';
        } else {
            require __DIR__ . '/profil.php';
        }
        ?>
      </div>

    </div>

  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * ============================================================================
 * PROSES & HALAMAN REGISTRASI AKUN BARU (process/auth-register.php)
 * ============================================================================
 * Halo Tim! File ini menangani pendaftaran akun baru untuk 2 kategori besar:
 *   Opsi 01 (Internal)  : Sivitas PNJ (Mahasiswa, Dosen, dan Tenaga Kependidikan)
 *   Opsi 02 (Eksternal) : Mahasiswa Luar Negeri / Tamu Mitra Internasional
 *
 * ALUR KERJA FILE INI:
 * 1. Fungsi `checkDuplicate()`:
 *    Mengecek ke tabel `users`, `mahasiswa`, `civitas`, dan `mahasiswa_luar`
 *    apakah Username, Email, NIM, NIP, atau Nomor Paspor sudah pernah terdaftar.
 *    Kalau sudah ada, pendaftaran ditolak agar tidak ada data ganda.
 * 2. Fungsi `registerInternal()`:
 *    - Memakai transaksi database (`beginTransaction()`) supaya kalau ada error
 *      di tengah jalan, data dibatalkan (`rollBack()`) dan tidak setengah masuk.
 *    - Mengenkripsi kata sandi dengan `password_hash(..., PASSWORD_BCRYPT)`.
 *    - Menyimpan akun ke tabel `users` dan mengambil `id_user` baru (`RETURNING id_user`).
 *    - Jika statusnya `mahasiswa`, simpan biodata ke tabel `mahasiswa`.
 *    - Jika statusnya `dosen` atau `tendik`, simpan biodata ke tabel `civitas`.
 * 3. Fungsi `registerExternal()`:
 *    - Menyimpan akun tamu asing ke tabel `users` (role `'eksternal'`) dan
 *      biodata paspor/kampus asalnya ke tabel `mahasiswa_luar`.
 * 4. Setelah pendaftaran berhasil, akun langsung dibuatkan session login otomatis
 *    dan diarahkan ke `profil-user/index.php`.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/get-profil.php';

if (!empty($_SESSION['user_id']) || !empty($_SESSION['user']['id_user'])) {
    header('Location: ../profil-user/index.php');
    exit;
}

// FUNGSI CEK DATA KEMBAR / DUPLIKAT (checkDuplicate):
// Sebelum mendaftarkan akun baru, kita wajib mengecek apakah Username, Email, atau Nomor Identitas
// (NIM / NIP / Paspor) yang diketik sudah pernah dipakai oleh akun lain di database.
// Kalau query ini menemukan 1 baris saja (LIMIT 1), berarti datanya kembar dan pendaftaran harus ditolak.
function checkDuplicate(PDO $koneksiDatabase, string $namaPengguna, string $alamatEmail, string $nomorIdentitas)
{
    $perintahSql = "SELECT u.username, u.email, 
                   COALESCE(m.nim, c.nip, ml.no_paspor) AS identitas_resmi
            FROM users u
            LEFT JOIN mahasiswa m ON u.id_user = m.id_user
            LEFT JOIN civitas c ON u.id_user = c.id_user
            LEFT JOIN mahasiswa_luar ml ON u.id_user = ml.id_user
            WHERE LOWER(u.username) = LOWER(:username)
               OR LOWER(u.email) = LOWER(:email)
               OR LOWER(m.nim) = LOWER(:id1)
               OR LOWER(c.nip) = LOWER(:id2)
               OR LOWER(ml.no_paspor) = LOWER(:id3)
            LIMIT 1";
    $pernyataanQuery = $koneksiDatabase->prepare($perintahSql);
    $pernyataanQuery->execute([
        ':username' => trim($namaPengguna),
        ':email'    => trim($alamatEmail),
        ':id1'      => trim($nomorIdentitas),
        ':id2'      => trim($nomorIdentitas),
        ':id3'      => trim($nomorIdentitas)
    ]);
    return $pernyataanQuery->fetch(PDO::FETCH_ASSOC);
}

// FUNGSI PENDAFTARAN SIVITAS INTERNAL PNJ — MAHASISWA, DOSEN, & TENDIK (registerInternal):
function registerInternal(PDO $koneksiDatabase, array $dataMasukan): array
{
    try {
        // PENJELASAN $koneksiDatabase->beginTransaction():
        // Saat daftar akun baru, kita harus menyimpan data ke 2 tabel berurutan:
        //   Langkah 1: Simpan ke tabel induk `users`
        //   Langkah 2: Simpan ke tabel detail `mahasiswa` (atau `civitas`)
        // Fungsi beginTransaction() mengaktifkan "Mode Paket Aman": kalau Langkah 1 berhasil tapi
        // tiba-tiba Langkah 2 gagal/error, maka Langkah 1 otomatis dibatalkan ($koneksiDatabase->rollBack() di blok catch)
        // supaya tidak ada akun "setengah jadi" yang nyangkut di tabel users!
        $koneksiDatabase->beginTransaction();

        $subPeran = strtolower(trim($dataMasukan['sub_role'] ?? ''));
        if (!in_array($subPeran, ['mahasiswa', 'dosen', 'tendik'], true)) {
            throw new Exception("Silakan pilih Status Sivitas (Mahasiswa, Dosen, atau Tendik) terlebih dahulu.");
        }

        // Di database tabel users, dosen dan tendik sama-sama disimpan dengan nama role 'sivitas'
        $peranDatabase = ($subPeran === 'mahasiswa') ? 'mahasiswa' : 'sivitas';

        if ($peranDatabase === 'mahasiswa') {
            $nomorIdentitas = trim($dataMasukan['nim'] ?? $dataMasukan['id'] ?? '');
            $alamatEmail    = trim($dataMasukan['email'] ?? '');
        } else {
            $nomorIdentitas = trim($dataMasukan['nip'] ?? $dataMasukan['id'] ?? '');
            $alamatEmail    = trim($dataMasukan['email_pnj'] ?? $dataMasukan['email'] ?? '');
        }

        $namaLengkap  = trim($dataMasukan['nama_lengkap'] ?? '');
        $namaPengguna = !empty($dataMasukan['username']) ? trim($dataMasukan['username']) : $nomorIdentitas;
        $kataSandi    = $dataMasukan['password'] ?? '';

        if (empty($nomorIdentitas) || empty($alamatEmail) || empty($namaLengkap) || empty($namaPengguna) || empty($kataSandi)) {
            throw new Exception("Harap lengkapi seluruh kolom wajib pada formulir pendaftaran Sivitas PNJ.");
        }

        if (checkDuplicate($koneksiDatabase, $namaPengguna, $alamatEmail, $nomorIdentitas)) {
            throw new Exception("Akun dengan NIM/NIP, Username, atau Email tersebut sudah terdaftar!");
        }

        // Acak (hash) password asli menggunakan algoritma Bcrypt sebelum disimpan ke database
        $kataSandiTerenkripsi = password_hash($kataSandi, PASSWORD_BCRYPT);

        // PENJELASAN "RETURNING id_user" (Fitur keren PostgreSQL):
        // Saat kita INSERT baris baru ke tabel `users`, PostgreSQL otomatis membuatkan nomor urut `id_user` baru.
        // Kata kunci `RETURNING id_user` meminta PostgreSQL langsung mengembalikan nomor `id_user` yang baru
        // saja dibuat tersebut, lalu kita tangkap dengan `$pernyataanPengguna->fetchColumn()` untuk dipakai di tabel `mahasiswa`/`civitas`!
        $sqlSimpanPengguna = "INSERT INTO users (username, email, password, role) 
                    VALUES (:username, :email, :password, :role) 
                    RETURNING id_user";
        $pernyataanPengguna = $koneksiDatabase->prepare($sqlSimpanPengguna);
        $pernyataanPengguna->execute([
            ':username' => $namaPengguna,
            ':email'    => $alamatEmail,
            ':password' => $kataSandiTerenkripsi,
            ':role'     => $peranDatabase
        ]);
        $idPenggunaBaru = $pernyataanPengguna->fetchColumn();

        if ($peranDatabase === 'mahasiswa') {
            // Kalau kolom angkatan kosong, tebak tahun angkatan dari 2 angka pertama NIM (misal NIM "24074..." -> angkatan 2024)
            $tahunAngkatan        = (!empty($dataMasukan['angkatan']) && is_numeric($dataMasukan['angkatan']))
                             ? intval($dataMasukan['angkatan'])
                             : (is_numeric(substr($nomorIdentitas, 0, 2)) ? intval('20' . substr($nomorIdentitas, 0, 2)) : null);
            // Ubah koma menjadi titik pada input IPK (misal mahasiswa mengetik "3,85" otomatis diubah jadi "3.85" agar diterima database)
            $indeksPrestasiMentah = isset($dataMasukan['ipk']) ? str_replace(',', '.', trim((string)$dataMasukan['ipk'])) : '';
            $indeksPrestasi       = ($indeksPrestasiMentah !== '' && is_numeric($indeksPrestasiMentah)) ? floatval($indeksPrestasiMentah) : null;
            $tanggalLahir         = !empty($dataMasukan['tanggal_lahir']) ? $dataMasukan['tanggal_lahir'] : null;
            $tempatLahir          = !empty($dataMasukan['tempat_lahir']) ? trim($dataMasukan['tempat_lahir']) : null;
            $jenisKelamin         = !empty($dataMasukan['jenis_kelamin']) ? trim($dataMasukan['jenis_kelamin']) : null;
            $jurusan              = trim($dataMasukan['jurusan'] ?? '');
            $programStudi         = trim($dataMasukan['prodi'] ?? '');
            $nomorPaspor          = !empty($dataMasukan['no_paspor']) ? trim($dataMasukan['no_paspor']) : null;
            $nomorTelepon         = trim($dataMasukan['no_hp'] ?? '');
            $alamatDomisili       = !empty($dataMasukan['alamat']) ? trim($dataMasukan['alamat']) : null;
            $tahunAkademik        = !empty($dataMasukan['tahun_akademik']) ? trim((string)$dataMasukan['tahun_akademik']) : null;

            ensureProfilSchema($koneksiDatabase);

            $sqlSimpanMahasiswa = "INSERT INTO mahasiswa (
                            nim, id_user, nama_lengkap, tempat_lahir, tanggal_lahir, 
                            jenis_kelamin, jurusan, prodi, angkatan, tahun_akademik, ipk, no_paspor, no_hp, alamat
                       ) VALUES (
                            :nim, :id_user, :nama_lengkap, :tempat_lahir, :tanggal_lahir, 
                            :jenis_kelamin, :jurusan, :prodi, :angkatan, :tahun_akademik, :ipk, :no_paspor, :no_hp, :alamat
                       )";
            $pernyataanMahasiswa = $koneksiDatabase->prepare($sqlSimpanMahasiswa);
            $pernyataanMahasiswa->execute([
                ':nim'            => $nomorIdentitas,
                ':id_user'        => $idPenggunaBaru,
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
                ':alamat'         => $alamatDomisili
            ]);

            $koneksiDatabase->commit();

            return [
                'id_user'        => $idPenggunaBaru,
                'username'       => $namaPengguna,
                'role'           => 'mahasiswa',
                'sub_role'       => 'mahasiswa',
                'id'             => $nomorIdentitas,
                'nim'            => $nomorIdentitas,
                'nama_lengkap'   => $namaLengkap,
                'email'          => $alamatEmail,
                'no_hp'          => $nomorTelepon,
                'no_paspor'      => $nomorPaspor,
                'jurusan'        => $jurusan,
                'prodi'          => $programStudi,
                'tempat_lahir'   => $tempatLahir,
                'tanggal_lahir'  => $tanggalLahir,
                'jenis_kelamin'  => $jenisKelamin,
                'angkatan'       => $tahunAngkatan,
                'tahun_akademik' => (string)($tahunAkademik ?? ''),
                'ipk'            => $indeksPrestasi,
                'alamat'         => $alamatDomisili
            ];
        } else {
            $nomorNidn       = !empty($dataMasukan['nidn']) ? trim($dataMasukan['nidn']) : null;
            $gelarDepan      = !empty($dataMasukan['gelar_depan']) ? trim($dataMasukan['gelar_depan']) : null;
            $gelarBelakang   = !empty($dataMasukan['gelar_belakang']) ? trim($dataMasukan['gelar_belakang']) : null;
            $jabatanPegawai  = trim($dataMasukan['jabatan'] ?? ($subPeran === 'dosen' ? 'Dosen PNJ' : 'Tenaga Kependidikan'));
            $pangkatGolongan = !empty($dataMasukan['pangkat_golongan']) ? trim($dataMasukan['pangkat_golongan']) : null;
            $unitKerja       = trim($dataMasukan['unit_kerja'] ?? '');
            $nomorPaspor     = !empty($dataMasukan['no_paspor']) ? trim($dataMasukan['no_paspor']) : null;
            $nomorTelepon    = trim($dataMasukan['no_hp'] ?? '');
            $alamatDomisili  = !empty($dataMasukan['alamat']) ? trim($dataMasukan['alamat']) : null;

            $sqlSimpanSivitas = "INSERT INTO civitas (
                            nip, id_user, nidn, nama_lengkap, gelar_depan, gelar_belakang, 
                            jabatan, pangkat_golongan, unit_kerja, no_paspor, no_hp, email_pnj, alamat
                       ) VALUES (
                            :nip, :id_user, :nidn, :nama_lengkap, :gelar_depan, :gelar_belakang, 
                            :jabatan, :pangkat_golongan, :unit_kerja, :no_paspor, :no_hp, :email_pnj, :alamat
                       )";
            $pernyataanSivitas = $koneksiDatabase->prepare($sqlSimpanSivitas);
            $pernyataanSivitas->execute([
                ':nip'              => $nomorIdentitas,
                ':id_user'          => $idPenggunaBaru,
                ':nidn'             => $nomorNidn,
                ':nama_lengkap'     => $namaLengkap,
                ':gelar_depan'      => $gelarDepan,
                ':gelar_belakang'   => $gelarBelakang,
                ':jabatan'          => $jabatanPegawai,
                ':pangkat_golongan' => $pangkatGolongan,
                ':unit_kerja'       => $unitKerja,
                ':no_paspor'        => $nomorPaspor,
                ':no_hp'            => $nomorTelepon,
                ':email_pnj'        => $alamatEmail,
                ':alamat'           => $alamatDomisili
            ]);

            $koneksiDatabase->commit();

            $namaLengkapDenganGelar = trim(($gelarDepan ? $gelarDepan . ' ' : '') . $namaLengkap)
                        . ($gelarBelakang ? ', ' . $gelarBelakang : '');

            return [
                'id_user'          => $idPenggunaBaru,
                'username'         => $namaPengguna,
                'role'             => 'sivitas',
                'sub_role'         => $subPeran,
                'id'               => $nomorIdentitas,
                'nip'              => $nomorIdentitas,
                'nidn'             => $nomorNidn,
                'nama_asli'        => $namaLengkap,
                'nama_lengkap'     => $namaLengkapDenganGelar,
                'gelar_depan'      => $gelarDepan,
                'gelar_belakang'   => $gelarBelakang,
                'email'            => $alamatEmail,
                'email_pnj'        => $alamatEmail,
                'no_hp'            => $nomorTelepon,
                'no_paspor'        => $nomorPaspor,
                'jabatan'          => $jabatanPegawai,
                'pangkat_golongan' => $pangkatGolongan,
                'unit_kerja'       => $unitKerja,
                'alamat'           => $alamatDomisili
            ];
        }
    } catch (Exception $kesalahanPendaftaran) {
        if ($koneksiDatabase->inTransaction()) {
            $koneksiDatabase->rollBack();
        }
        throw new Exception($kesalahanPendaftaran->getMessage());
    }
}

function registerEksternal(PDO $koneksiDatabase, array $dataMasukan): array
{
    try {
        $koneksiDatabase->beginTransaction();

        $nomorPaspor      = trim($dataMasukan['no_paspor'] ?? '');
        $alamatEmail      = trim($dataMasukan['email'] ?? '');
        $namaLengkapTamu  = trim($dataMasukan['full_name'] ?? $dataMasukan['nama_lengkap'] ?? '');
        $institusiAsal    = trim($dataMasukan['home_institution'] ?? '-');
        $negaraAsal       = trim($dataMasukan['country_origin'] ?? $dataMasukan['nationality'] ?? 'International');
        $kewarganegaraan  = trim($dataMasukan['nationality'] ?? $negaraAsal);
        $nomorTelepon     = trim($dataMasukan['phone_number'] ?? $dataMasukan['no_hp'] ?? '-');
        $kataSandi        = $dataMasukan['password'] ?? '';

        // Jika user eksternal tidak mengisi username, buat username otomatis dari nomor paspor
        // dengan membuang semua karakter selain huruf, angka, dan garis bawah (preg_replace).
        // Kalau masih kosong juga, ambil bagian depan alamat email sebelum tanda '@' (explode('@', $alamatEmail)[0]).
        $namaPengguna = !empty($dataMasukan['username'])
                    ? trim($dataMasukan['username'])
                    : strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $nomorPaspor));
        if (empty($namaPengguna) && !empty($alamatEmail)) {
            $namaPengguna = strtolower(explode('@', $alamatEmail)[0]);
        }

        if (empty($nomorPaspor) || empty($alamatEmail) || empty($namaLengkapTamu) || empty($kataSandi)) {
            throw new Exception("Please complete all required fields for external registration.");
        }

        if (checkDuplicate($koneksiDatabase, $namaPengguna, $alamatEmail, $nomorPaspor)) {
            throw new Exception("Nomor Paspor, Username, atau Email tersebut sudah terdaftar!");
        }

        $kataSandiTerenkripsi = password_hash($kataSandi, PASSWORD_BCRYPT);

        $sqlSimpanPengguna = "INSERT INTO users (username, email, password, role) 
                    VALUES (:username, :email, :password, 'eksternal') 
                    RETURNING id_user";
        $pernyataanPengguna = $koneksiDatabase->prepare($sqlSimpanPengguna);
        $pernyataanPengguna->execute([
            ':username' => $namaPengguna,
            ':email'    => $alamatEmail,
            ':password' => $kataSandiTerenkripsi
        ]);
        $idPenggunaBaru = $pernyataanPengguna->fetchColumn();

        $sqlSimpanEksternal = "INSERT INTO mahasiswa_luar (
                        no_paspor, id_user, full_name, nationality, home_institution, 
                        country_origin, phone_number
                   ) VALUES (
                        :no_paspor, :id_user, :full_name, :nationality, :home_institution, 
                        :country_origin, :phone_number
                   )";
        $pernyataanEksternal = $koneksiDatabase->prepare($sqlSimpanEksternal);
        $pernyataanEksternal->execute([
            ':no_paspor'        => $nomorPaspor,
            ':id_user'          => $idPenggunaBaru,
            ':full_name'        => $namaLengkapTamu,
            ':nationality'      => $kewarganegaraan ?: 'International',
            ':home_institution' => $institusiAsal ?: '-',
            ':country_origin'   => $negaraAsal ?: 'International',
            ':phone_number'     => $nomorTelepon ?: '-'
        ]);

        $koneksiDatabase->commit();

        return [
            'id_user'          => $idPenggunaBaru,
            'username'         => $namaPengguna,
            'role'             => 'eksternal',
            'id'               => $nomorPaspor,
            'no_paspor'        => $nomorPaspor,
            'full_name'        => $namaLengkapTamu,
            'nama_lengkap'     => $namaLengkapTamu,
            'email'            => $alamatEmail,
            'no_hp'            => $nomorTelepon,
            'phone_number'     => $nomorTelepon,
            'home_institution' => $institusiAsal,
            'country_origin'   => $negaraAsal,
            'nationality'      => $kewarganegaraan
        ];
    } catch (Exception $kesalahanPendaftaran) {
        if ($koneksiDatabase->inTransaction()) {
            $koneksiDatabase->rollBack();
        }
        throw new Exception($kesalahanPendaftaran->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenisPendaftaran     = $_GET['type'] ?? '';
    $kataSandi            = $_POST['password'] ?? '';
    $konfirmasiKataSandi  = $_POST['password_confirmation'] ?? '';

    if ($jenisPendaftaran === 'pnj') {
        $subPeran = trim($_POST['sub_role'] ?? '');

        if (empty($subPeran)) {
            $_SESSION['error'] = 'Silakan pilih Status Sivitas (Mahasiswa, Dosen, atau Tendik) terlebih dahulu!';
            header('Location: auth-register.php');
            exit;
        }
        if (strlen($kataSandi) < 8) {
            $_SESSION['error'] = 'Kata sandi baru minimal harus 8 karakter!';
            header('Location: auth-register.php');
            exit;
        }
        if ($kataSandi !== $konfirmasiKataSandi) {
            $_SESSION['error'] = 'Konfirmasi kata sandi tidak cocok!';
            header('Location: auth-register.php');
            exit;
        }

        try {
            $dataPenggunaBaru    = registerInternal($koneksiDatabase, $_POST);
            $_SESSION['user_id'] = $dataPenggunaBaru['id_user'];
            $_SESSION['role']    = $dataPenggunaBaru['role'];
            $_SESSION['user']    = $dataPenggunaBaru;
            $_SESSION['success'] = 'Pendaftaran Sivitas PNJ berhasil! Selamat datang, ' . $dataPenggunaBaru['nama_lengkap'] . '.';
            header('Location: ../profil-user/index.php');
            exit;
        } catch (Exception $kesalahanPendaftaran) {
            $_SESSION['error'] = $kesalahanPendaftaran->getMessage();
            header('Location: auth-register.php');
            exit;
        }
    } elseif ($jenisPendaftaran === 'ext') {
        if (strlen($kataSandi) < 8) {
            $_SESSION['error'] = 'Password must be at least 8 characters!';
            header('Location: auth-register.php');
            exit;
        }
        if ($kataSandi !== $konfirmasiKataSandi) {
            $_SESSION['error'] = 'Password confirmation does not match!';
            header('Location: auth-register.php');
            exit;
        }

        try {
            $dataPenggunaBaru    = registerEksternal($koneksiDatabase, $_POST);
            $_SESSION['user_id'] = $dataPenggunaBaru['id_user'];
            $_SESSION['role']    = $dataPenggunaBaru['role'];
            $_SESSION['user']    = $dataPenggunaBaru;
            $_SESSION['success'] = 'Registration successful! Welcome to I/O Service PNJ, ' . $dataPenggunaBaru['nama_lengkap'] . '.';
            header('Location: ../profil-user/index.php');
            exit;
        } catch (Exception $kesalahanPendaftaran) {
            $_SESSION['error'] = $kesalahanPendaftaran->getMessage();
            header('Location: auth-register.php');
            exit;
        }
    } else {
        header('Location: auth-register.php');
        exit;
    }
}

$pesanKesalahanRegistrasi = $_SESSION['error'] ?? null;

$awalanJalur  = '../';
$judulHalaman = 'Daftar Akun Baru — I/O Service PNJ';
include __DIR__ . '/../includes/header.php';
?>

<!-- ============ HALAMAN REGISTRASI ============ -->
<section class="page active" id="page-register">
  <div class="wrap">
    
    <div class="crumb">
      <a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a> / 
      <span>Autentikasi</span> / 
      <b>Registrasi Akun</b>
    </div>

    <div class="fhead auth-fhead">
      <h2 class="ftitle">Daftar<em>Akun Baru</em></h2>
      <p class="fsub">Pilih kategori pendaftaran sesuai status Anda: Sivitas Politeknik Negeri Jakarta atau Mahasiswa Luar / Tamu Internasional.</p>
    </div>

    <div class="reg-container">

      <?php if (!empty($pesanKesalahanRegistrasi)): ?>
        <div class="flash-alert err">
          <?= htmlspecialchars($pesanKesalahanRegistrasi); ?>
        </div>
      <?php endif; ?>
      
      <div class="reg-category-tabs" role="tablist" aria-label="Pilihan Kategori Pendaftaran">
        
        <button type="button" class="reg-cat-card active" id="tab-btn-pnj" data-target="pane-pnj" role="tab" aria-selected="true">
          <div class="cat-pill">OPSI 01 · INTERNAL</div>
          <div class="cat-header">
            <div class="cat-icon pnj-color">
              <svg class="ic"><use href="#i-school"/></svg>
            </div>
            <div>
              <h3 class="cat-title">Sivitas PNJ</h3>
              <span class="cat-tagline">Dosen, Tendik, &amp; Mahasiswa PNJ</span>
            </div>
          </div>
          <p class="cat-desc">Untuk civitas aktif Politeknik Negeri Jakarta yang mengajukan program Outbound, PDLN, atau layanan internasional.</p>
          <div class="cat-indicator">
            <span class="dot"></span>
            <b>Formulir Aktif</b>
          </div>
        </button>

        <button type="button" class="reg-cat-card" id="tab-btn-ext" data-target="pane-ext" role="tab" aria-selected="false">
          <div class="cat-pill ext-pill">OPSI 02 · EKSTERNAL</div>
          <div class="cat-header">
            <div class="cat-icon ext-color">
              <svg class="ic"><use href="#i-globe"/></svg>
            </div>
            <div>
              <h3 class="cat-title">Mahasiswa Luar / Eksternal</h3>
              <span class="cat-tagline">Mahasiswa Asing &amp; Mitra Internasional</span>
            </div>
          </div>
          <p class="cat-desc">Untuk mahasiswa internasional, perwakilan universitas luar negeri, atau pihak luar yang mengajukan program Inbound.</p>
          <div class="cat-indicator">
            <span class="dot"></span>
            <b>Formulir Aktif</b>
          </div>
        </button>

      </div>

      <!-- ============ FORM 1: SIVITAS PNJ ============ -->
      <div class="reg-pane active" id="pane-pnj" role="tabpanel" aria-labelledby="tab-btn-pnj">
        <form class="shell reg-shell" id="f-register-pnj" action="auth-register.php?type=pnj" method="POST" novalidate>
          
          <div class="auth-notice pnj-notice">
            <div class="notice-icon">
              <svg class="ic"><use href="#i-shield"/></svg>
            </div>
            <div class="notice-content">
              <b>Sudah memiliki akun SSO PNJ?</b>
              <p>Sivitas akademika aktif tidak perlu mendaftar manual jika sudah memiliki akun SSO Politeknik Negeri Jakarta. Anda dapat langsung <a href="auth-login.php" data-go="login">Login dengan SSO PNJ</a>.</p>
            </div>
          </div>

          <div class="sec">
            <span class="num">01</span>
            <h3 id="reg-pnj-sec-title">Data Sivitas PNJ</h3>
            <i class="dash"></i>
          </div>

          <div class="grid reg-role-grid">
            <div class="f full">
              <label for="pnjRole">Status Sivitas</label>
              <select name="sub_role" id="pnjRole" required onchange="toggleRegisterPnjRole(this.value)">
                <option value="">-- Pilih Status Sivitas Anda Terlebih Dahulu --</option>
                <option value="mahasiswa">Mahasiswa Aktif PNJ</option>
                <option value="dosen">Dosen PNJ</option>
                <option value="tendik">Tenaga Kependidikan (Tendik) PNJ</option>
              </select>
              <span class="err">Silakan pilih status sivitas Anda.</span>
            </div>
          </div>

          <div id="reg-role-placeholder" class="reg-role-placeholder">
            Silakan pilih <b>Status Sivitas</b> di atas (Mahasiswa, Dosen, atau Tendik) untuk memunculkan formulir isian identitas yang sesuai.
          </div>

          <!-- 1A. Form Isian Khusus Mahasiswa PNJ -->
          <div id="reg-fields-mahasiswa" class="grid is-hidden">
            <div class="f">
              <label for="regMhsNim">NIM (Nomor Induk Mahasiswa)</label>
              <input type="text" name="nim" id="regMhsNim" maxlength="20" required placeholder="Contoh: 2107411001" inputmode="numeric" disabled>
              <span class="err">NIM wajib diisi sesuai Kartu Tanda Mahasiswa.</span>
            </div>

            <div class="f">
              <label for="regMhsNama">Nama Lengkap (Sesuai KTP / KTM)</label>
              <input type="text" name="nama_lengkap" id="regMhsNama" maxlength="100" required placeholder="Contoh: Muhammad Farhan" disabled>
              <span class="err">Nama lengkap wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regMhsTempatLahir">Tempat Lahir</label>
              <input type="text" name="tempat_lahir" id="regMhsTempatLahir" maxlength="50" placeholder="Contoh: Jakarta" disabled>
            </div>

            <div class="f">
              <label for="regMhsTanggalLahir">Tanggal Lahir</label>
              <input type="date" name="tanggal_lahir" id="regMhsTanggalLahir" disabled>
            </div>

            <div class="f">
              <label for="regMhsGender">Jenis Kelamin</label>
              <select name="jenis_kelamin" id="regMhsGender" disabled>
                <option value="">Pilih jenis kelamin…</option>
                <option value="Laki-Laki">Laki-Laki</option>
                <option value="Perempuan">Perempuan</option>
              </select>
            </div>

            <div class="f">
              <label for="regMhsAngkatan">Tahun Angkatan</label>
              <input type="number" name="angkatan" id="regMhsAngkatan" min="2015" max="2035" placeholder="Contoh: 2024" inputmode="numeric" disabled>
            </div>

            <div class="f">
              <label for="regMhsJurusan">Jurusan</label>
              <select name="jurusan" id="regMhsJurusan" required disabled>
                <option value="">Pilih jurusan…</option>
                <option value="Teknik Informatika dan Komputer">Teknik Informatika dan Komputer (TIK)</option>
                <option value="Teknik Mesin">Teknik Mesin</option>
                <option value="Teknik Sipil">Teknik Sipil</option>
                <option value="Teknik Elektro">Teknik Elektro</option>
                <option value="Akuntansi">Akuntansi</option>
                <option value="Administrasi Niaga">Administrasi Niaga</option>
                <option value="Teknik Grafika dan Penerbitan">Teknik Grafika dan Penerbitan</option>
                <option value="Pascasarjana">Pascasarjana</option>
              </select>
              <span class="err">Jurusan wajib dipilih.</span>
            </div>

            <div class="f">
              <label for="regMhsProdi">Program Studi</label>
              <input type="text" name="prodi" id="regMhsProdi" maxlength="100" required placeholder="Contoh: D4 Teknik Informatika" disabled>
              <span class="err">Program studi wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regMhsIpk">IPK Terakhir (Skala 4.00)</label>
              <input type="number" name="ipk" id="regMhsIpk" step="0.01" min="0" max="4.00" data-max="4.00" placeholder="Contoh: 3.85" disabled>
            </div>

            <div class="f">
              <label for="regMhsPaspor">Nomor Paspor (Jika Ada)</label>
              <input type="text" name="no_paspor" id="regMhsPaspor" maxlength="30" placeholder="Contoh: C1234567 (Opsional)" disabled>
            </div>

            <div class="f">
              <label for="regMhsHp">Nomor HP</label>
              <input type="tel" name="no_hp" id="regMhsHp" maxlength="20" required placeholder="08xx xxxx xxxx" inputmode="tel" disabled>
              <span class="err">Nomor HP wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regMhsEmail">Email Resmi PNJ (@mhsw.pnj.ac.id / @pnj.ac.id)</label>
              <input type="email" name="email" id="regMhsEmail" maxlength="100" required placeholder="nama@mhsw.pnj.ac.id" autocomplete="email" disabled>
              <span class="err">Gunakan alamat email resmi PNJ yang valid.</span>
            </div>

            <div class="f full">
              <label for="regMhsAlamat">Alamat Lengkap</label>
              <textarea name="alamat" id="regMhsAlamat" rows="2" placeholder="Masukkan alamat lengkap tempat tinggal / domisili saat ini..." disabled></textarea>
            </div>
          </div>

          <!-- 1B. Form Isian Khusus Dosen PNJ -->
          <div id="reg-fields-dosen" class="grid is-hidden">
            <div class="f">
              <label for="regDsnNip">NIP (Nomor Induk Pegawai)</label>
              <input type="text" name="nip" id="regDsnNip" maxlength="30" required placeholder="Contoh: 197804122005011002" inputmode="numeric" disabled>
              <span class="err">NIP dosen wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regDsnNidn">NIDN (Nomor Induk Dosen Nasional)</label>
              <input type="text" name="nidn" id="regDsnNidn" maxlength="30" placeholder="Contoh: 0012047802" inputmode="numeric" disabled>
            </div>

            <div class="f">
              <label for="regDsnNama">Nama Lengkap Dosen (Tanpa Gelar)</label>
              <input type="text" name="nama_lengkap" id="regDsnNama" maxlength="100" required placeholder="Contoh: Hendra Wijaya" disabled>
              <span class="err">Nama lengkap dosen wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regDsnJabatan">Jabatan Fungsional Dosen</label>
              <select name="jabatan" id="regDsnJabatan" required disabled>
                <option value="">Pilih jabatan fungsional…</option>
                <option value="Dosen PNJ - Asisten Ahli">Dosen PNJ — Asisten Ahli</option>
                <option value="Dosen PNJ - Lektor">Dosen PNJ — Lektor</option>
                <option value="Dosen PNJ - Lektor Kepala">Dosen PNJ — Lektor Kepala</option>
                <option value="Dosen PNJ - Guru Besar / Profesor">Dosen PNJ — Guru Besar / Profesor</option>
                <option value="Dosen PNJ - Tenaga Pengajar">Dosen PNJ — Tenaga Pengajar</option>
              </select>
              <span class="err">Jabatan fungsional dosen wajib dipilih.</span>
            </div>

            <div class="f">
              <label for="regDsnGelarDepan">Gelar Depan</label>
              <input type="text" name="gelar_depan" id="regDsnGelarDepan" maxlength="30" placeholder="Contoh: Dr. / Prof. / Ir. (Opsional)" disabled>
            </div>

            <div class="f">
              <label for="regDsnGelarBelakang">Gelar Belakang</label>
              <input type="text" name="gelar_belakang" id="regDsnGelarBelakang" maxlength="50" placeholder="Contoh: S.T., M.T., Ph.D. (Opsional)" disabled>
            </div>

            <div class="f">
              <label for="regDsnPangkat">Pangkat / Golongan</label>
              <input type="text" name="pangkat_golongan" id="regDsnPangkat" maxlength="50" placeholder="Contoh: Pembina / IV/a atau Penata Tk. I / III/d" disabled>
            </div>

            <div class="f">
              <label for="regDsnUnitKerja">Jurusan / Unit Kerja Homebase</label>
              <select name="unit_kerja" id="regDsnUnitKerja" required disabled>
                <option value="">Pilih jurusan homebase…</option>
                <option value="Jurusan Teknik Informatika dan Komputer">Jurusan Teknik Informatika dan Komputer (TIK)</option>
                <option value="Jurusan Teknik Mesin">Jurusan Teknik Mesin</option>
                <option value="Jurusan Teknik Sipil">Jurusan Teknik Sipil</option>
                <option value="Jurusan Teknik Elektro">Jurusan Teknik Elektro</option>
                <option value="Jurusan Akuntansi">Jurusan Akuntansi</option>
                <option value="Jurusan Administrasi Niaga">Jurusan Administrasi Niaga</option>
                <option value="Jurusan Teknik Grafika dan Penerbitan">Jurusan Teknik Grafika dan Penerbitan</option>
                <option value="Pascasarjana">Pascasarjana</option>
              </select>
              <span class="err">Jurusan homebase wajib dipilih.</span>
            </div>

            <div class="f">
              <label for="regDsnPaspor">Nomor Paspor (Jika Ada)</label>
              <input type="text" name="no_paspor" id="regDsnPaspor" maxlength="30" placeholder="Contoh: C1234567 (Opsional)" disabled>
            </div>

            <div class="f">
              <label for="regDsnHp">Nomor HP</label>
              <input type="tel" name="no_hp" id="regDsnHp" maxlength="20" required placeholder="08xx xxxx xxxx" inputmode="tel" disabled>
              <span class="err">Nomor HP wajib diisi.</span>
            </div>

            <div class="f full">
              <label for="regDsnEmail">Email Resmi Dosen (@pnj.ac.id)</label>
              <input type="email" name="email_pnj" id="regDsnEmail" maxlength="100" required placeholder="nama.dosen@pnj.ac.id" autocomplete="email" disabled>
              <span class="err">Gunakan alamat email resmi @pnj.ac.id yang valid.</span>
            </div>

            <div class="f full">
              <label for="regDsnAlamat">Alamat Lengkap</label>
              <textarea name="alamat" id="regDsnAlamat" rows="2" placeholder="Masukkan alamat lengkap tempat tinggal / domisili saat ini..." disabled></textarea>
            </div>
          </div>

          <!-- 1C. Form Isian Khusus Tendik PNJ -->
          <div id="reg-fields-tendik" class="grid is-hidden">
            <div class="f">
              <label for="regTdkNip">NIP / NRP Pegawai Tendik</label>
              <input type="text" name="nip" id="regTdkNip" maxlength="30" required placeholder="Contoh: 198806152014031001" inputmode="numeric" disabled>
              <span class="err">NIP / NRP pegawai wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regTdkNama">Nama Lengkap Pegawai (Tanpa Gelar)</label>
              <input type="text" name="nama_lengkap" id="regTdkNama" maxlength="100" required placeholder="Contoh: Siti Rahmawati" disabled>
              <span class="err">Nama lengkap pegawai wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regTdkGelarDepan">Gelar Depan</label>
              <input type="text" name="gelar_depan" id="regTdkGelarDepan" maxlength="30" placeholder="Contoh: Drs. / Ir. (Opsional)" disabled>
            </div>

            <div class="f">
              <label for="regTdkGelarBelakang">Gelar Belakang</label>
              <input type="text" name="gelar_belakang" id="regTdkGelarBelakang" maxlength="50" placeholder="Contoh: S.Kom., M.M. (Opsional)" disabled>
            </div>

            <div class="f">
              <label for="regTdkJabatan">Jabatan / Posisi Tendik</label>
              <input type="text" name="jabatan" id="regTdkJabatan" maxlength="100" required placeholder="Contoh: Tendik - Kepegawaian / Pranata Laboratorium" disabled>
              <span class="err">Jabatan atau posisi kerja wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regTdkPangkat">Pangkat / Golongan</label>
              <input type="text" name="pangkat_golongan" id="regTdkPangkat" maxlength="50" placeholder="Contoh: Penata Muda Tk. I / III/b (Opsional)" disabled>
            </div>

            <div class="f">
              <label for="regTdkUnitKerja">Unit Kerja / Bagian</label>
              <select name="unit_kerja" id="regTdkUnitKerja" required disabled>
                <option value="">Pilih unit kerja / bagian…</option>
                <option value="Unit Kerja Pusat - Kepegawaian & Umum">Bagian Kepegawaian, Keuangan &amp; Umum (Pusat)</option>
                <option value="Unit Kerja Pusat - Akademik & Kemahasiswaan">Bagian Akademik, Kemahasiswaan &amp; Perencanaan (Pusat)</option>
                <option value="Kantor Urusan Internasional (KUI)">Kantor Urusan Internasional (KUI)</option>
                <option value="UPT Perpustakaan / TIK / Bahasa">UPT (Perpustakaan / TIK / Bahasa / Perawatan)</option>
                <option value="Administrasi Jurusan Teknik Informatika dan Komputer">Administrasi Jurusan TIK</option>
                <option value="Administrasi Jurusan Teknik Mesin">Administrasi Jurusan Teknik Mesin</option>
                <option value="Administrasi Jurusan Teknik Sipil">Administrasi Jurusan Teknik Sipil</option>
                <option value="Administrasi Jurusan Teknik Elektro">Administrasi Jurusan Teknik Elektro</option>
                <option value="Administrasi Jurusan Akuntansi">Administrasi Jurusan Akuntansi</option>
                <option value="Administrasi Jurusan Administrasi Niaga">Administrasi Jurusan Administrasi Niaga</option>
                <option value="Administrasi Jurusan Teknik Grafika dan Penerbitan">Administrasi Jurusan Teknik Grafika &amp; Penerbitan</option>
                <option value="Administrasi Pascasarjana">Administrasi Pascasarjana</option>
              </select>
              <span class="err">Unit kerja atau bagian wajib dipilih.</span>
            </div>

            <div class="f">
              <label for="regTdkPaspor">Nomor Paspor (Jika Ada)</label>
              <input type="text" name="no_paspor" id="regTdkPaspor" maxlength="30" placeholder="Contoh: C1234567 (Opsional)" disabled>
            </div>

            <div class="f">
              <label for="regTdkHp">Nomor HP</label>
              <input type="tel" name="no_hp" id="regTdkHp" maxlength="20" required placeholder="08xx xxxx xxxx" inputmode="tel" disabled>
              <span class="err">Nomor HP wajib diisi.</span>
            </div>

            <div class="f">
              <label for="regTdkEmail">Email Resmi PNJ (@pnj.ac.id)</label>
              <input type="email" name="email_pnj" id="regTdkEmail" maxlength="100" required placeholder="nama.pegawai@pnj.ac.id" autocomplete="email" disabled>
              <span class="err">Gunakan alamat email resmi @pnj.ac.id yang valid.</span>
            </div>

            <div class="f full">
              <label for="regTdkAlamat">Alamat Lengkap</label>
              <textarea name="alamat" id="regTdkAlamat" rows="2" placeholder="Masukkan alamat lengkap tempat tinggal / domisili saat ini..." disabled></textarea>
            </div>
          </div>

          <div class="sec sec-spaced">
            <span class="num">02</span>
            <h3>Keamanan Akun</h3>
            <i class="dash"></i>
          </div>

          <div class="grid">
            <div class="f full">
              <label for="pnjUsername">Username Akun</label>
              <input type="text" name="username" id="pnjUsername" maxlength="50" required placeholder="Contoh: farhan_pnj24 atau hendra.wijaya" autocomplete="username">
              <span class="err">Username wajib diisi.</span>
            </div>

            <div class="f">
              <label for="pnjPass">Kata Sandi Baru</label>
              <div class="input-with-icon pass-field">
                <svg class="input-ico ic"><use href="#i-lock"/></svg>
                <input type="password" name="password" id="pnjPass" required placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password">
                <button type="button" class="btn-eye" data-toggle="pnjPass" aria-label="Lihat kata sandi">
                  <svg class="ic"><use href="#i-eye"/></svg>
                </button>
              </div>
              <span class="err">Kata sandi minimal 8 karakter.</span>
            </div>

            <div class="f">
              <label for="pnjPassConf">Konfirmasi Kata Sandi</label>
              <div class="input-with-icon pass-field">
                <svg class="input-ico ic"><use href="#i-lock"/></svg>
                <input type="password" name="password_confirmation" id="pnjPassConf" required placeholder="Ulangi kata sandi" autocomplete="new-password">
                <button type="button" class="btn-eye" data-toggle="pnjPassConf" aria-label="Lihat kata sandi">
                  <svg class="ic"><use href="#i-eye"/></svg>
                </button>
              </div>
              <span class="err">Konfirmasi kata sandi harus sama.</span>
            </div>
          </div>

          <div class="auth-terms">
            <label class="custom-chk">
              <input type="checkbox" name="terms_pnj" required>
              <span class="chk-box"></span>
              <span class="chk-text">Saya menyatakan bahwa saya adalah sivitas akademika aktif Politeknik Negeri Jakarta dan data yang saya isi adalah benar.</span>
            </label>
          </div>

          <div class="actions reg-actions">
            <span class="hint">* Kolom wajib diisi</span>
            <button type="submit" class="btn main">
              <span>DAFTAR SEBAGAI SIVITAS PNJ</span>
              <svg class="ic"><use href="#i-arrow-r"/></svg>
            </button>
          </div>

        </form>
      </div>

      <!-- ============ FORM 2: MAHASISWA LUAR / EKSTERNAL ============ -->
      <div class="reg-pane" id="pane-ext" role="tabpanel" aria-labelledby="tab-btn-ext">
        <form class="shell reg-shell" id="f-register-ext" action="auth-register.php?type=ext" method="POST" novalidate>
          
          <div class="auth-notice ext-notice">
            <div class="notice-icon">
              <svg class="ic"><use href="#i-globe"/></svg>
            </div>
            <div class="notice-content">
              <b>Pendaftaran Akun Eksternal / Internasional</b>
              <p>Khusus mahasiswa luar negeri, mahasiswa perguruan tinggi lain, tamu, atau perwakilan mitra kerja sama yang akan berkegiatan di Politeknik Negeri Jakarta (Layanan Inbound).</p>
            </div>
          </div>

          <div class="sec">
            <span class="num">01</span>
            <h3>Identitas Mahasiswa / Tamu Luar</h3>
            <i class="dash"></i>
          </div>

          <div class="grid">
            <div class="f">
              <label for="extCat">Kategori Pendaftar</label>
              <select name="kategori_eksternal" id="extCat" required>
                <option value="">Pilih kategori…</option>
                <option value="international_student">Mahasiswa Asing / Internasional</option>
                <option value="national_student">Mahasiswa Luar PNJ (Domestik)</option>
                <option value="guest_lecturer">Dosen Tamu / Visiting Professor</option>
                <option value="researcher">Peneliti Luar / Mitra Riset</option>
                <option value="partner_delegate">Perwakilan Institusi Mitra</option>
                <option value="other">Lainnya</option>
              </select>
              <span class="err">Kategori pendaftar wajib dipilih.</span>
            </div>

            <div class="f">
              <label for="extNama">Nama Lengkap (Full Name as in Passport / ID)</label>
              <input type="text" name="full_name" id="extNama" required placeholder="Contoh: Kenji Tanaka / John Doe">
              <span class="err">Nama lengkap wajib diisi.</span>
            </div>

            <div class="f">
              <label for="extInst">Asal Universitas / Institusi (Home University)</label>
              <input type="text" name="home_institution" id="extInst" required placeholder="Contoh: University of Tsukuba / ITB">
              <span class="err">Asal institusi wajib diisi.</span>
            </div>

            <div class="f">
              <label for="extCountry">Kewarganegaraan</label>
              <input type="text" name="country_origin" id="extCountry" required placeholder="Contoh: Japan / Malaysia / Indonesia">
              <span class="err">Kewarganegaraan wajib diisi.</span>
            </div>

            <div class="f">
              <label for="extIdNo">Nomor Paspor / Identitas Resmi (Passport / ID Number)</label>
              <input type="text" name="no_paspor" id="extIdNo" required placeholder="Contoh: TK1234567 atau NIK">
              <span class="err">Nomor paspor atau identitas wajib diisi.</span>
            </div>

            <div class="f">
              <label for="extPhone">Nomor Telepon / HP (Dengan Kode Negara)</label>
              <input type="tel" name="phone_number" id="extPhone" required placeholder="+81 90 xxxx xxxx / +62 8xx..." inputmode="tel">
              <span class="err">Nomor telepon wajib diisi.</span>
            </div>

            <div class="f full">
              <label for="extEmail">Alamat Email Aktif (Active Email Address)</label>
              <input type="email" name="email" id="extEmail" required placeholder="name@domain.com" autocomplete="email">
              <span class="err">Email aktif wajib diisi dengan format yang benar.</span>
            </div>
          </div>

          <div class="sec sec-spaced">
            <span class="num">02</span>
            <h3>Keamanan Akun (Account Security)</h3>
            <i class="dash"></i>
          </div>

          <div class="grid">
            <div class="f full">
              <label for="extUsername">Username Akun (Account Username)</label>
              <input type="text" name="username" id="extUsername" maxlength="50" required placeholder="Contoh: haruto_tanaka" autocomplete="username">
              <span class="err">Username wajib diisi.</span>
            </div>

            <div class="f">
              <label for="extPass">Kata Sandi (Password)</label>
              <div class="input-with-icon pass-field">
                <svg class="input-ico ic"><use href="#i-lock"/></svg>
                <input type="password" name="password" id="extPass" required placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password">
                <button type="button" class="btn-eye" data-toggle="extPass" aria-label="Lihat kata sandi">
                  <svg class="ic"><use href="#i-eye"/></svg>
                </button>
              </div>
              <span class="err">Kata sandi minimal 8 karakter.</span>
            </div>

            <div class="f">
              <label for="extPassConf">Konfirmasi Kata Sandi (Confirm Password)</label>
              <div class="input-with-icon pass-field">
                <svg class="input-ico ic"><use href="#i-lock"/></svg>
                <input type="password" name="password_confirmation" id="extPassConf" required placeholder="Ulangi kata sandi" autocomplete="new-password">
                <button type="button" class="btn-eye" data-toggle="extPassConf" aria-label="Lihat kata sandi">
                  <svg class="ic"><use href="#i-eye"/></svg>
                </button>
              </div>
              <span class="err">Konfirmasi kata sandi harus sama.</span>
            </div>
          </div>

          <div class="auth-terms">
            <label class="custom-chk">
              <input type="checkbox" name="terms_ext" required>
              <span class="chk-box"></span>
              <span class="chk-text">I hereby declare that all information supplied is complete and true for the purpose of international programs and visits at Politeknik Negeri Jakarta.</span>
            </label>
          </div>

          <div class="actions reg-actions">
            <span class="hint">* Kolom wajib diisi</span>
            <button type="submit" class="btn main">
              <span>DAFTAR SEBAGAI MAHASISWA LUAR</span>
              <svg class="ic"><use href="#i-arrow-r"/></svg>
            </button>
          </div>

        </form>
      </div>

      <div class="auth-footer-bar reg-footer-bar">
        <p>Sudah memiliki akun terdaftar? <a href="auth-login.php" data-go="login" class="auth-action-link">Masuk ke Akun Anda</a></p>
        <a href="<?= $awalanJalur ?>index.php" data-go="home" class="auth-back-link">
          <span>← Kembali ke Beranda</span>
        </a>
      </div>

    </div>

  </div>

  <script>
    function toggleRegisterPnjRole(roleVal) {
      var mhsBox = document.getElementById('reg-fields-mahasiswa');
      var dsnBox = document.getElementById('reg-fields-dosen');
      var tdkBox = document.getElementById('reg-fields-tendik');
      var placeholder = document.getElementById('reg-role-placeholder');
      var secTitle = document.getElementById('reg-pnj-sec-title');
      if (!mhsBox || !dsnBox || !tdkBox) return;

      var validRoles = ['mahasiswa', 'dosen', 'tendik'];
      var hasValidRole = validRoles.indexOf(roleVal) !== -1;

      if (placeholder) {
        placeholder.classList.toggle('is-hidden', hasValidRole);
        placeholder.style.display = '';
      }

      var sections = {
        mahasiswa: mhsBox,
        dosen: dsnBox,
        tendik: tdkBox
      };

      Object.keys(sections).forEach(function(key) {
        var box = sections[key];
        var isActive = (key === roleVal);
        box.classList.toggle('is-hidden', !isActive);
        box.style.display = '';
        var fields = box.querySelectorAll('input, select, textarea');
        fields.forEach(function(el) {
          el.disabled = !isActive;
          var fWrap = el.closest('.f');
          if (fWrap) fWrap.classList.remove('invalid');
        });
      });

      if (secTitle) {
        if (roleVal === 'mahasiswa') secTitle.textContent = 'Data Sivitas PNJ — Mahasiswa';
        else if (roleVal === 'dosen') secTitle.textContent = 'Data Sivitas PNJ — Dosen';
        else if (roleVal === 'tendik') secTitle.textContent = 'Data Sivitas PNJ — Tenaga Kependidikan';
        else secTitle.textContent = 'Data Sivitas PNJ';
      }
    }

    (function() {
      var sel = document.getElementById('pnjRole');
      if (sel) {
        sel.addEventListener('change', function() {
          toggleRegisterPnjRole(this.value);
        });
        toggleRegisterPnjRole(sel.value);
      }
    })();
  </script>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

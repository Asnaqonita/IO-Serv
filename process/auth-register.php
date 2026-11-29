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
function checkDuplicate(PDO $conn, string $username, string $email, string $identitas)
{
    $sql = "SELECT u.username, u.email, 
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
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':username' => trim($username),
        ':email'    => trim($email),
        ':id1'      => trim($identitas),
        ':id2'      => trim($identitas),
        ':id3'      => trim($identitas)
    ]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// FUNGSI PENDAFTARAN SIVITAS INTERNAL PNJ — MAHASISWA, DOSEN, & TENDIK (registerInternal):
function registerInternal(PDO $conn, array $data): array
{
    try {
        // PENJELASAN $conn->beginTransaction():
        // Saat daftar akun baru, kita harus menyimpan data ke 2 tabel berurutan:
        //   Langkah 1: Simpan ke tabel induk `users`
        //   Langkah 2: Simpan ke tabel detail `mahasiswa` (atau `civitas`)
        // Fungsi beginTransaction() mengaktifkan "Mode Paket Aman": kalau Langkah 1 berhasil tapi
        // tiba-tiba Langkah 2 gagal/error, maka Langkah 1 otomatis dibatalkan ($conn->rollBack() di blok catch)
        // supaya tidak ada akun "setengah jadi" yang nyangkut di tabel users!
        $conn->beginTransaction();

        $subRole = strtolower(trim($data['sub_role'] ?? ''));
        if (!in_array($subRole, ['mahasiswa', 'dosen', 'tendik'], true)) {
            throw new Exception("Silakan pilih Status Sivitas (Mahasiswa, Dosen, atau Tendik) terlebih dahulu.");
        }

        // Di database tabel users, dosen dan tendik sama-sama disimpan dengan nama role 'sivitas'
        $dbRole = ($subRole === 'mahasiswa') ? 'mahasiswa' : 'sivitas';

        if ($dbRole === 'mahasiswa') {
            $identitas = trim($data['nim'] ?? $data['id'] ?? '');
            $email     = trim($data['email'] ?? '');
        } else {
            $identitas = trim($data['nip'] ?? $data['id'] ?? '');
            $email     = trim($data['email_pnj'] ?? $data['email'] ?? '');
        }

        $namaLengkap = trim($data['nama_lengkap'] ?? '');
        $username    = !empty($data['username']) ? trim($data['username']) : $identitas;
        $password    = $data['password'] ?? '';

        if (empty($identitas) || empty($email) || empty($namaLengkap) || empty($username) || empty($password)) {
            throw new Exception("Harap lengkapi seluruh kolom wajib pada formulir pendaftaran Sivitas PNJ.");
        }

        if (checkDuplicate($conn, $username, $email, $identitas)) {
            throw new Exception("Akun dengan NIM/NIP, Username, atau Email tersebut sudah terdaftar!");
        }

        // Acak (hash) password asli menggunakan algoritma Bcrypt sebelum disimpan ke database
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // PENJELASAN "RETURNING id_user" (Fitur keren PostgreSQL):
        // Saat kita INSERT baris baru ke tabel `users`, PostgreSQL otomatis membuatkan nomor urut `id_user` baru.
        // Kata kunci `RETURNING id_user` meminta PostgreSQL langsung mengembalikan nomor `id_user` yang baru
        // saja dibuat tersebut, lalu kita tangkap dengan `$stmtUser->fetchColumn()` untuk dipakai di tabel `mahasiswa`/`civitas`!
        $sqlUser = "INSERT INTO users (username, email, password, role) 
                    VALUES (:username, :email, :password, :role) 
                    RETURNING id_user";
        $stmtUser = $conn->prepare($sqlUser);
        $stmtUser->execute([
            ':username' => $username,
            ':email'    => $email,
            ':password' => $hashedPassword,
            ':role'     => $dbRole
        ]);
        $id_user = $stmtUser->fetchColumn();

        if ($dbRole === 'mahasiswa') {
            // Kalau kolom angkatan kosong, tebak tahun angkatan dari 2 angka pertama NIM (misal NIM "24074..." -> angkatan 2024)
            $angkatan      = (!empty($data['angkatan']) && is_numeric($data['angkatan']))
                             ? intval($data['angkatan'])
                             : (is_numeric(substr($identitas, 0, 2)) ? intval('20' . substr($identitas, 0, 2)) : null);
            // Ubah koma menjadi titik pada input IPK (misal mahasiswa mengetik "3,85" otomatis diubah jadi "3.85" agar diterima database)
            $ipkRaw        = isset($data['ipk']) ? str_replace(',', '.', trim((string)$data['ipk'])) : '';
            $ipk           = ($ipkRaw !== '' && is_numeric($ipkRaw)) ? floatval($ipkRaw) : null;
            $tglLahir      = !empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null;
            $tempatLahir   = !empty($data['tempat_lahir']) ? trim($data['tempat_lahir']) : null;
            $jenisKelamin  = !empty($data['jenis_kelamin']) ? trim($data['jenis_kelamin']) : null;
            $jurusan       = trim($data['jurusan'] ?? '');
            $prodi         = trim($data['prodi'] ?? '');
            $noPaspor      = !empty($data['no_paspor']) ? trim($data['no_paspor']) : null;
            $noHp          = trim($data['no_hp'] ?? '');
            $alamat        = !empty($data['alamat']) ? trim($data['alamat']) : null;
            $tahunAkademik = !empty($data['tahun_akademik']) ? trim((string)$data['tahun_akademik']) : null;

            ensureProfilSchema($conn);

            $sqlMhs = "INSERT INTO mahasiswa (
                            nim, id_user, nama_lengkap, tempat_lahir, tanggal_lahir, 
                            jenis_kelamin, jurusan, prodi, angkatan, tahun_akademik, ipk, no_paspor, no_hp, alamat
                       ) VALUES (
                            :nim, :id_user, :nama_lengkap, :tempat_lahir, :tanggal_lahir, 
                            :jenis_kelamin, :jurusan, :prodi, :angkatan, :tahun_akademik, :ipk, :no_paspor, :no_hp, :alamat
                       )";
            $stmtMhs = $conn->prepare($sqlMhs);
            $stmtMhs->execute([
                ':nim'            => $identitas,
                ':id_user'        => $id_user,
                ':nama_lengkap'   => $namaLengkap,
                ':tempat_lahir'   => $tempatLahir,
                ':tanggal_lahir'  => $tglLahir,
                ':jenis_kelamin'  => $jenisKelamin,
                ':jurusan'        => $jurusan,
                ':prodi'          => $prodi,
                ':angkatan'       => $angkatan,
                ':tahun_akademik' => $tahunAkademik,
                ':ipk'            => $ipk,
                ':no_paspor'      => $noPaspor,
                ':no_hp'          => $noHp,
                ':alamat'         => $alamat
            ]);

            $conn->commit();

            return [
                'id_user'        => $id_user,
                'username'       => $username,
                'role'           => 'mahasiswa',
                'sub_role'       => 'mahasiswa',
                'id'             => $identitas,
                'nim'            => $identitas,
                'nama_lengkap'   => $namaLengkap,
                'email'          => $email,
                'no_hp'          => $noHp,
                'no_paspor'      => $noPaspor,
                'jurusan'        => $jurusan,
                'prodi'          => $prodi,
                'tempat_lahir'   => $tempatLahir,
                'tanggal_lahir'  => $tglLahir,
                'jenis_kelamin'  => $jenisKelamin,
                'angkatan'       => $angkatan,
                'tahun_akademik' => (string)($tahunAkademik ?? ''),
                'ipk'            => $ipk,
                'alamat'         => $alamat
            ];
        } else {
            $nidn            = !empty($data['nidn']) ? trim($data['nidn']) : null;
            $gelarDepan      = !empty($data['gelar_depan']) ? trim($data['gelar_depan']) : null;
            $gelarBelakang   = !empty($data['gelar_belakang']) ? trim($data['gelar_belakang']) : null;
            $jabatan         = trim($data['jabatan'] ?? ($subRole === 'dosen' ? 'Dosen PNJ' : 'Tenaga Kependidikan'));
            $pangkatGolongan = !empty($data['pangkat_golongan']) ? trim($data['pangkat_golongan']) : null;
            $unitKerja       = trim($data['unit_kerja'] ?? '');
            $noPaspor        = !empty($data['no_paspor']) ? trim($data['no_paspor']) : null;
            $noHp            = trim($data['no_hp'] ?? '');
            $alamat          = !empty($data['alamat']) ? trim($data['alamat']) : null;

            $sqlCiv = "INSERT INTO civitas (
                            nip, id_user, nidn, nama_lengkap, gelar_depan, gelar_belakang, 
                            jabatan, pangkat_golongan, unit_kerja, no_paspor, no_hp, email_pnj, alamat
                       ) VALUES (
                            :nip, :id_user, :nidn, :nama_lengkap, :gelar_depan, :gelar_belakang, 
                            :jabatan, :pangkat_golongan, :unit_kerja, :no_paspor, :no_hp, :email_pnj, :alamat
                       )";
            $stmtCiv = $conn->prepare($sqlCiv);
            $stmtCiv->execute([
                ':nip'              => $identitas,
                ':id_user'          => $id_user,
                ':nidn'             => $nidn,
                ':nama_lengkap'     => $namaLengkap,
                ':gelar_depan'      => $gelarDepan,
                ':gelar_belakang'   => $gelarBelakang,
                ':jabatan'          => $jabatan,
                ':pangkat_golongan' => $pangkatGolongan,
                ':unit_kerja'       => $unitKerja,
                ':no_paspor'        => $noPaspor,
                ':no_hp'            => $noHp,
                ':email_pnj'        => $email,
                ':alamat'           => $alamat
            ]);

            $conn->commit();

            $fullName = trim(($gelarDepan ? $gelarDepan . ' ' : '') . $namaLengkap)
                        . ($gelarBelakang ? ', ' . $gelarBelakang : '');

            return [
                'id_user'          => $id_user,
                'username'         => $username,
                'role'             => 'sivitas',
                'sub_role'         => $subRole,
                'id'               => $identitas,
                'nip'              => $identitas,
                'nidn'             => $nidn,
                'nama_asli'        => $namaLengkap,
                'nama_lengkap'     => $fullName,
                'gelar_depan'      => $gelarDepan,
                'gelar_belakang'   => $gelarBelakang,
                'email'            => $email,
                'email_pnj'        => $email,
                'no_hp'            => $noHp,
                'no_paspor'        => $noPaspor,
                'jabatan'          => $jabatan,
                'pangkat_golongan' => $pangkatGolongan,
                'unit_kerja'       => $unitKerja,
                'alamat'           => $alamat
            ];
        }
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw new Exception($e->getMessage());
    }
}

function registerEksternal(PDO $conn, array $data): array
{
    try {
        $conn->beginTransaction();

        $noPaspor        = trim($data['no_paspor'] ?? '');
        $email           = trim($data['email'] ?? '');
        $fullName        = trim($data['full_name'] ?? $data['nama_lengkap'] ?? '');
        $homeInstitution = trim($data['home_institution'] ?? '-');
        $countryOrigin   = trim($data['country_origin'] ?? $data['nationality'] ?? 'International');
        $nationality     = trim($data['nationality'] ?? $countryOrigin);
        $phoneNumber     = trim($data['phone_number'] ?? $data['no_hp'] ?? '-');
        $password        = $data['password'] ?? '';

        // Jika user eksternal tidak mengisi username, buat username otomatis dari nomor paspor
        // dengan membuang semua karakter selain huruf, angka, dan garis bawah (preg_replace).
        // Kalau masih kosong juga, ambil bagian depan alamat email sebelum tanda '@' (explode('@', $email)[0]).
        $username = !empty($data['username'])
                    ? trim($data['username'])
                    : strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $noPaspor));
        if (empty($username) && !empty($email)) {
            $username = strtolower(explode('@', $email)[0]);
        }

        if (empty($noPaspor) || empty($email) || empty($fullName) || empty($password)) {
            throw new Exception("Please complete all required fields for external registration.");
        }

        if (checkDuplicate($conn, $username, $email, $noPaspor)) {
            throw new Exception("Nomor Paspor, Username, atau Email tersebut sudah terdaftar!");
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $sqlUser = "INSERT INTO users (username, email, password, role) 
                    VALUES (:username, :email, :password, 'eksternal') 
                    RETURNING id_user";
        $stmtUser = $conn->prepare($sqlUser);
        $stmtUser->execute([
            ':username' => $username,
            ':email'    => $email,
            ':password' => $hashedPassword
        ]);
        $id_user = $stmtUser->fetchColumn();

        $sqlExt = "INSERT INTO mahasiswa_luar (
                        no_paspor, id_user, full_name, nationality, home_institution, 
                        country_origin, phone_number
                   ) VALUES (
                        :no_paspor, :id_user, :full_name, :nationality, :home_institution, 
                        :country_origin, :phone_number
                   )";
        $stmtExt = $conn->prepare($sqlExt);
        $stmtExt->execute([
            ':no_paspor'        => $noPaspor,
            ':id_user'          => $id_user,
            ':full_name'        => $fullName,
            ':nationality'      => $nationality ?: 'International',
            ':home_institution' => $homeInstitution ?: '-',
            ':country_origin'   => $countryOrigin ?: 'International',
            ':phone_number'     => $phoneNumber ?: '-'
        ]);

        $conn->commit();

        return [
            'id_user'          => $id_user,
            'username'         => $username,
            'role'             => 'eksternal',
            'id'               => $noPaspor,
            'no_paspor'        => $noPaspor,
            'full_name'        => $fullName,
            'nama_lengkap'     => $fullName,
            'email'            => $email,
            'no_hp'            => $phoneNumber,
            'phone_number'     => $phoneNumber,
            'home_institution' => $homeInstitution,
            'country_origin'   => $countryOrigin,
            'nationality'      => $nationality
        ];
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw new Exception($e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type     = $_GET['type'] ?? '';
    $password = $_POST['password'] ?? '';
    $passConf = $_POST['password_confirmation'] ?? '';

    if ($type === 'pnj') {
        $subRole = trim($_POST['sub_role'] ?? '');

        if (empty($subRole)) {
            $_SESSION['error'] = 'Silakan pilih Status Sivitas (Mahasiswa, Dosen, atau Tendik) terlebih dahulu!';
            header('Location: auth-register.php');
            exit;
        }
        if (strlen($password) < 8) {
            $_SESSION['error'] = 'Kata sandi baru minimal harus 8 karakter!';
            header('Location: auth-register.php');
            exit;
        }
        if ($password !== $passConf) {
            $_SESSION['error'] = 'Konfirmasi kata sandi tidak cocok!';
            header('Location: auth-register.php');
            exit;
        }

        try {
            $user                = registerInternal($conn, $_POST);
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['user']    = $user;
            $_SESSION['success'] = 'Pendaftaran Sivitas PNJ berhasil! Selamat datang, ' . $user['nama_lengkap'] . '.';
            header('Location: ../profil-user/index.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: auth-register.php');
            exit;
        }
    } elseif ($type === 'ext') {
        if (strlen($password) < 8) {
            $_SESSION['error'] = 'Password must be at least 8 characters!';
            header('Location: auth-register.php');
            exit;
        }
        if ($password !== $passConf) {
            $_SESSION['error'] = 'Password confirmation does not match!';
            header('Location: auth-register.php');
            exit;
        }

        try {
            $user                = registerEksternal($conn, $_POST);
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['user']    = $user;
            $_SESSION['success'] = 'Registration successful! Welcome to I/O Service PNJ, ' . $user['nama_lengkap'] . '.';
            header('Location: ../profil-user/index.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: auth-register.php');
            exit;
        }
    } else {
        header('Location: auth-register.php');
        exit;
    }
}

$regError = $_SESSION['error'] ?? null;

$prefix    = '../';
$pageTitle = 'Daftar Akun Baru — I/O Service PNJ';
include __DIR__ . '/../includes/header.php';
?>

<!-- ============ HALAMAN REGISTRASI ============ -->
<section class="page active" id="page-register">
  <div class="wrap">
    
    <div class="crumb">
      <a href="<?= $prefix ?>index.php" data-go="home" data-i18n="n_home">Beranda</a> / 
      <span>Autentikasi</span> / 
      <b>Registrasi Akun</b>
    </div>

    <div class="fhead auth-fhead">
      <h2 class="ftitle">Daftar<em>Akun Baru</em></h2>
      <p class="fsub">Pilih kategori pendaftaran sesuai status Anda: Sivitas Politeknik Negeri Jakarta atau Mahasiswa Luar / Tamu Internasional.</p>
    </div>

    <div class="reg-container">

      <?php if (!empty($regError)): ?>
        <div style="background:#FEE2E2;color:#991B1B;border:1px solid #FCA5A5;padding:12px 16px;border-radius:4px;font-size:13px;margin-bottom:20px;">
          <?= htmlspecialchars($regError); ?>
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

          <div class="grid" style="margin-bottom: 24px;">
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

          <div id="reg-role-placeholder" style="background:#F8FAFC;border:1px dashed #CBD5E1;padding:18px;border-radius:4px;text-align:center;color:#64748B;font-size:13px;margin-bottom:16px;">
            Silakan pilih <b>Status Sivitas</b> di atas (Mahasiswa, Dosen, atau Tendik) untuk memunculkan formulir isian identitas yang sesuai.
          </div>

          <!-- 1A. Form Isian Khusus Mahasiswa PNJ -->
          <div id="reg-fields-mahasiswa" class="grid" style="display: none;">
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
          <div id="reg-fields-dosen" class="grid" style="display: none;">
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
          <div id="reg-fields-tendik" class="grid" style="display: none;">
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

          <div class="sec" style="margin-top: 24px;">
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
              <label for="extCountry">Negara Asal (Country of Origin)</label>
              <input type="text" name="country_origin" id="extCountry" required placeholder="Contoh: Japan / Malaysia / Indonesia">
              <span class="err">Negara asal wajib diisi.</span>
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

          <div class="sec" style="margin-top: 24px;">
            <span class="num">02</span>
            <h3>Keamanan Akun (Account Security)</h3>
            <i class="dash"></i>
          </div>

          <div class="grid">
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

      <div class="auth-footer-bar" style="margin-top: 30px;">
        <p>Sudah memiliki akun terdaftar? <a href="auth-login.php" data-go="login" class="auth-action-link">Masuk ke Akun Anda</a></p>
        <a href="<?= $prefix ?>index.php" data-go="home" class="auth-back-link">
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
        placeholder.style.display = hasValidRole ? 'none' : 'block';
      }

      var sections = {
        mahasiswa: mhsBox,
        dosen: dsnBox,
        tendik: tdkBox
      };

      Object.keys(sections).forEach(function(key) {
        var box = sections[key];
        var isActive = (key === roleVal);
        box.style.display = isActive ? 'grid' : 'none';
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

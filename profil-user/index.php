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

// 1. Cek apakah user sudah login; jika belum, arahkan ke halaman login
$userId = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (empty($userId)) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu untuk mengakses halaman profil.';
    header('Location: ../process/auth-login.php');
    exit;
}

// PENJELASAN $isValidDbId:
// Kenapa kita mengecek `ctype_digit((string)$userId) && (int)$userId <= 2147483647`?
// Karena kolom `id_user` di PostgreSQL bertipe INTEGER 32-bit (batas angka tertingginya 2.147.483.647).
// Kalau seseorang login pakai tombol Demo/Simulasi SSO, ID-nya berupa NIP 18 digit ('197804122005011002')
// yang melebihi batas INTEGER. Pengecekan ini memastikan kita hanya menjalankan query SQL ke database
// kalau akun tersebut memang akun asli dari database PostgreSQL!
$isValidDbId = ctype_digit((string)$userId) && (int)$userId > 0 && (int)$userId <= 2147483647;

// Fungsi pembantu untuk mengambil ulang data profil paling segar dari database PostgreSQL
function fetchFreshProfile(PDO $conn, int $idUser): ?array
{
    $fresh = getFreshUserProfile($conn, $idUser);
    return !empty($fresh) ? $fresh : null;
}

// Normalisasi nama role user menjadi 3 kategori standar: 'mahasiswa', 'sivitas', atau 'eksternal'
$rawRoleSession = strtolower(trim((string)($_SESSION['user']['role'] ?? $_SESSION['role'] ?? 'mahasiswa')));
if (in_array($rawRoleSession, ['dosen', 'tendik', 'civitas', 'sivitas'], true)) {
    $activeRole = 'sivitas';
} elseif (in_array($rawRoleSession, ['eksternal', 'mhl', 'mahasiswa_luar'], true)) {
    $activeRole = 'eksternal';
} else {
    $activeRole = 'mahasiswa';
}

// 2. Proses penyimpanan saat form edit profil di-submit (method POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emgNama = trim($_POST['kontak_darurat_nama'] ?? '');
    $emgHub  = trim($_POST['kontak_darurat_hubungan'] ?? '');
    $emgTelp = trim($_POST['kontak_darurat_telepon'] ?? '');

    try {
        if ($isValidDbId) {
            $conn->beginTransaction();

            $emailInput = ($activeRole === 'sivitas')
                ? trim($_POST['email_pnj'] ?? $_POST['email'] ?? '')
                : trim($_POST['email'] ?? '');

            if (empty($emailInput)) {
                throw new Exception('Alamat email wajib diisi.');
            }

            // Pastikan email baru tidak dipakai oleh akun user lain
            $stmtDup = $conn->prepare("SELECT id_user FROM users WHERE LOWER(email) = LOWER(:email) AND id_user <> :id_user LIMIT 1");
            $stmtDup->execute([
                ':email'   => $emailInput,
                ':id_user' => (int)$userId
            ]);
            if ($stmtDup->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception('Alamat email tersebut sudah digunakan oleh akun lain.');
            }

            // Update email utama di tabel users
            $stmtUpdUser = $conn->prepare("UPDATE users SET email = :email WHERE id_user = :id_user");
            $stmtUpdUser->execute([
                ':email'   => $emailInput,
                ':id_user' => (int)$userId
            ]);

            // Update biodata sesuai role masing-masing (mahasiswa / civitas / mahasiswa_luar)
            if ($activeRole === 'mahasiswa') {
                $namaLengkap   = trim($_POST['nama_lengkap'] ?? '');
                $tempatLahir   = !empty($_POST['tempat_lahir']) ? trim($_POST['tempat_lahir']) : null;
                $tglLahir      = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null;
                $jenisKelamin  = !empty($_POST['jenis_kelamin']) ? trim($_POST['jenis_kelamin']) : null;
                $jurusan       = trim($_POST['jurusan'] ?? '');
                $prodi         = trim($_POST['prodi'] ?? '');
                $angkatan      = (!empty($_POST['angkatan']) && is_numeric($_POST['angkatan'])) ? (int)$_POST['angkatan'] : null;
                $ipkRaw        = isset($_POST['ipk']) ? str_replace(',', '.', trim((string)$_POST['ipk'])) : '';
                $ipk           = ($ipkRaw !== '' && is_numeric($ipkRaw)) ? (float)$ipkRaw : null;
                $noPaspor      = !empty($_POST['no_paspor']) ? trim($_POST['no_paspor']) : null;
                $noHp          = trim($_POST['no_hp'] ?? '');
                $alamat        = !empty($_POST['alamat']) ? trim($_POST['alamat']) : null;
                $tahunAkademik = !empty($_POST['tahun_akademik']) ? trim($_POST['tahun_akademik']) : null;

                if (empty($namaLengkap) || empty($jurusan) || empty($prodi) || empty($noHp)) {
                    throw new Exception('Nama lengkap, jurusan, program studi, dan nomor HP wajib diisi.');
                }

                ensureProfilSchema($conn);

                $stmtMhs = $conn->prepare(
                    "UPDATE mahasiswa
                     SET nama_lengkap = :nama_lengkap, tempat_lahir = :tempat_lahir,
                         tanggal_lahir = :tanggal_lahir, jenis_kelamin = :jenis_kelamin,
                         jurusan = :jurusan, prodi = :prodi, angkatan = :angkatan,
                         tahun_akademik = :tahun_akademik, ipk = :ipk,
                         no_paspor = :no_paspor, no_hp = :no_hp, alamat = :alamat
                     WHERE id_user = :id_user"
                );
                $stmtMhs->execute([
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
                    ':alamat'         => $alamat,
                    ':id_user'        => (int)$userId
                ]);

                $_SESSION['user']['tahun_akademik'] = (string)$tahunAkademik;

            } elseif ($activeRole === 'sivitas') {
                $nidn            = !empty($_POST['nidn']) ? trim($_POST['nidn']) : null;
                $namaLengkap     = trim($_POST['nama_lengkap'] ?? '');
                $gelarDepan      = !empty($_POST['gelar_depan']) ? trim($_POST['gelar_depan']) : null;
                $gelarBelakang   = !empty($_POST['gelar_belakang']) ? trim($_POST['gelar_belakang']) : null;
                $jabatan         = trim($_POST['jabatan'] ?? '');
                $pangkatGolongan = !empty($_POST['pangkat_golongan']) ? trim($_POST['pangkat_golongan']) : null;
                $unitKerja       = trim($_POST['unit_kerja'] ?? '');
                $noPaspor        = !empty($_POST['no_paspor']) ? trim($_POST['no_paspor']) : null;
                $noHp            = trim($_POST['no_hp'] ?? '');
                $alamat          = !empty($_POST['alamat']) ? trim($_POST['alamat']) : null;

                if (empty($namaLengkap) || empty($jabatan) || empty($unitKerja) || empty($noHp)) {
                    throw new Exception('Nama lengkap, jabatan, unit kerja, dan nomor HP wajib diisi.');
                }

                $stmtCiv = $conn->prepare(
                    "UPDATE civitas
                     SET nidn = :nidn, nama_lengkap = :nama_lengkap, gelar_depan = :gelar_depan,
                         gelar_belakang = :gelar_belakang, jabatan = :jabatan,
                         pangkat_golongan = :pangkat_golongan, unit_kerja = :unit_kerja,
                         no_paspor = :no_paspor, no_hp = :no_hp, email_pnj = :email_pnj, alamat = :alamat
                     WHERE id_user = :id_user"
                );
                $stmtCiv->execute([
                    ':nidn'             => $nidn,
                    ':nama_lengkap'     => $namaLengkap,
                    ':gelar_depan'      => $gelarDepan,
                    ':gelar_belakang'   => $gelarBelakang,
                    ':jabatan'          => $jabatan,
                    ':pangkat_golongan' => $pangkatGolongan,
                    ':unit_kerja'       => $unitKerja,
                    ':no_paspor'        => $noPaspor,
                    ':no_hp'            => $noHp,
                    ':email_pnj'        => $emailInput,
                    ':alamat'           => $alamat,
                    ':id_user'          => (int)$userId
                ]);

            } else {
                $fullName        = trim($_POST['full_name'] ?? '');
                $countryOrigin   = trim($_POST['country_origin'] ?? '');
                $nationality     = trim($_POST['nationality'] ?? '');
                $homeInstitution = trim($_POST['home_institution'] ?? '');
                $phoneNumber     = trim($_POST['phone_number'] ?? '');

                if (empty($fullName) || empty($countryOrigin) || empty($homeInstitution) || empty($phoneNumber)) {
                    throw new Exception('Please complete all required external profile fields.');
                }

                $stmtExt = $conn->prepare(
                    "UPDATE mahasiswa_luar
                     SET full_name = :full_name, nationality = :nationality,
                         home_institution = :home_institution, country_origin = :country_origin,
                         phone_number = :phone_number
                     WHERE id_user = :id_user"
                );
                $stmtExt->execute([
                    ':full_name'        => $fullName,
                    ':nationality'      => $nationality ?: $countryOrigin,
                    ':home_institution' => $homeInstitution,
                    ':country_origin'   => $countryOrigin,
                    ':phone_number'     => $phoneNumber,
                    ':id_user'          => (int)$userId
                ]);
            }

            $conn->commit();

            $fresh = fetchFreshProfile($conn, (int)$userId);
            if ($fresh) {
                $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], $fresh);
            }
        }

        $_SESSION['user']['kontak_darurat_nama']     = $emgNama;
        $_SESSION['user']['kontak_darurat_hubungan'] = $emgHub;
        $_SESSION['user']['kontak_darurat_telepon']  = $emgTelp;

        $_SESSION['success'] = 'Perubahan profil berhasil disimpan.';
        header('Location: index.php?tab=profil');
        exit;
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $_SESSION['error'] = 'Gagal menyimpan perubahan profil: ' . $e->getMessage();
        header('Location: index.php?tab=profil');
        exit;
    }
}

if ($isValidDbId) {
    try {
        $freshProfile = fetchFreshProfile($conn, (int)$userId);
        if ($freshProfile) {
            $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], $freshProfile);
            $_SESSION['role'] = $freshProfile['role'];
        }
    } catch (PDOException $e) {
    }
}

$profil = (!empty($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : [];

$rawRoleCard = strtolower(trim((string)($profil['role'] ?? $_SESSION['role'] ?? 'mahasiswa')));

if (in_array($rawRoleCard, ['dosen', 'tendik', 'civitas', 'sivitas'], true)) {
    $roleCard      = 'sivitas';
    $cardName      = trim((string)($profil['nama_lengkap'] ?? ''));
    $cardEmail     = trim((string)($profil['email_pnj'] ?? $profil['email'] ?? ''));
    $cardBadge     = 'Sivitas (Dosen / Tendik)';
    $menuPengTitle = 'Riwayat Pengajuan';
    $cardIdLabel   = 'Nomor Induk Pegawai (NIP/NIDN)';
    $cardIdVal     = (string)($profil['nip'] ?? $profil['id'] ?? '-');
    $btnApplyHref  = '../pdln-user.php#pdln/input';
    $btnApplyText  = '+ PENGAJUAN PDLN BARU';
} elseif (in_array($rawRoleCard, ['eksternal', 'mhl', 'mahasiswa_luar'], true)) {
    $roleCard      = 'eksternal';
    $cardName      = trim((string)($profil['full_name'] ?? $profil['nama_lengkap'] ?? ''));
    $cardEmail     = trim((string)($profil['email'] ?? ''));
    $cardBadge     = 'External / Inbound Guest';
    $menuPengTitle = 'Riwayat Pengajuan';
    $cardIdLabel   = 'Nomor Paspor (Passport Number)';
    $cardIdVal     = (string)($profil['no_paspor'] ?? $profil['id'] ?? '-');
    $btnApplyHref  = '../inbound-user.php';
    $btnApplyText  = '+ APPLY INBOUND REQUEST';
} else {
    $roleCard      = 'mahasiswa';
    $cardName      = trim((string)($profil['nama_lengkap'] ?? ''));
    $cardEmail     = trim((string)($profil['email'] ?? ''));
    $cardBadge     = 'Mahasiswa PNJ';
    $menuPengTitle = 'Riwayat Pengajuan';
    $cardIdLabel   = 'Nomor Induk Mahasiswa (NIM)';
    $cardIdVal     = (string)($profil['nim'] ?? $profil['id'] ?? '-');
    $btnApplyHref  = '../outbound-user.php';
    $btnApplyText  = '+ BUAT PENGAJUAN OUTBOUND';
}

// Ambil huruf pertama dari nama user (substr($cardName, 0, 1)) lalu ubah jadi huruf kapital (strtoupper)
// untuk ditampilkan di kotak Avatar segi-empat miring (contoh: "Asna Qonita" -> "A")
$cardInitial = $cardName !== '' ? strtoupper(substr($cardName, 0, 1)) : 'U';

// Deteksi tab mana yang sedang dibuka dari URL (?tab=profil, ?tab=pengajuan, atau ?tab=notifikasi)
$tab = $_GET['tab'] ?? 'profil';
$tabTitles = [
    'profil'     => 'Profil Pengguna',
    'pengajuan'  => $menuPengTitle,
    'notifikasi' => 'Pusat Notifikasi',
];
// Kalau ada yang mengetik ?tab=aneh di URL, kembalikan ke tab default 'profil'
if (!isset($tabTitles[$tab])) {
    $tab = 'profil';
}
$crumbTitle = $tabTitles[$tab];

// Karena file ini berada di dalam subfolder `profil-user/`, maka untuk memanggil file di folder luar
// kita wajib naik 1 tingkat folder menggunakan `../` ($prefix = '../')
$prefix    = '../';
$pageTitle = $crumbTitle . ' — I/O Service PNJ';
include __DIR__ . '/../includes/header.php';
?>

<section class="page active" id="page-profile">
  <div class="wrap" style="padding-top:28px;padding-bottom:60px;">
    
    <div class="crumb">
      <a href="<?= $prefix ?>index.php" data-go="home">Beranda</a> / 
      <a href="index.php?tab=profil">Portal Akun</a> / 
      <b id="crumb-active-title"><?= htmlspecialchars($crumbTitle, ENT_QUOTES, 'UTF-8') ?></b>
    </div>

    <div class="fhead">
      <h2 class="ftitle">Profil<em>Pengguna</em></h2>
    </div>

    <div class="profile-grid">
      
      <aside>
        <div class="shell profile-card">
          
          <div class="profile-avatar-wrap">
            <div class="profile-avatar" id="side-avatar"><?= htmlspecialchars($cardInitial, ENT_QUOTES, 'UTF-8') ?></div>
          </div>

          <h3 class="profile-user-name" id="side-name"><?= htmlspecialchars($cardName ?: '-', ENT_QUOTES, 'UTF-8') ?></h3>
          <p class="profile-user-email" id="side-email"><?= htmlspecialchars($cardEmail ?: '-', ENT_QUOTES, 'UTF-8') ?></p>
          
          <div class="profile-role-badge">
            <span id="side-badge"><?= htmlspecialchars($cardBadge, ENT_QUOTES, 'UTF-8') ?></span>
          </div>

          <div class="profile-menu">
            <a href="index.php?tab=profil" id="tab-btn-profil" class="<?= $tab === 'profil' ? 'active' : '' ?>">
              <i>01</i>
              <span id="menu-txt-profil">Profil Pengguna</span>
            </a>
            <a href="index.php?tab=pengajuan" id="tab-btn-pengajuan" class="<?= $tab === 'pengajuan' ? 'active' : '' ?>">
              <i>02</i>
              <span id="menu-txt-pengajuan"><?= htmlspecialchars($menuPengTitle, ENT_QUOTES, 'UTF-8') ?></span>
              <span class="badge" id="menu-badge-pengajuan">1 Berkas</span>
            </a>
            <a href="index.php?tab=notifikasi" id="tab-btn-notifikasi" class="<?= $tab === 'notifikasi' ? 'active' : '' ?>">
              <i>03</i>
              <span>Pusat Notifikasi</span>
              <span class="badge" id="menu-badge-notif">2 Baru</span>
            </a>
          </div>
        </div>
      </aside>

      <div>
        <?php
        $inProfilIndex = true;
        if ($tab === 'pengajuan') {
            require __DIR__ . '/pengajuan.php';
        } elseif ($tab === 'notifikasi') {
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

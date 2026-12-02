<?php
/**
 * ============================================================================
 * PROSES & HALAMAN LOGIN PENGGUNA (process/auth-login.php)
 * ============================================================================
 * Halo Tim! File ini menangani tampilan form Masuk Akun sekaligus logika
 * pengecekan username/NIM/NIP/email/paspor dan password ke database PostgreSQL.
 *
 * ALUR KERJA FILE INI:
 * 1. Kalau user ternyata sudah login (`!empty($_SESSION['user_id'])`), langsung
 *    arahkan ke halaman `profil-user/index.php` supaya tidak perlu login dua kali.
 * 2. Kalau user mengklik tombol "Login dengan SSO PNJ" (`?mode=sso`), sistem
 *    membuat sesi simulasi SSO Sivitas PNJ dan mengarahkan ke halaman Profil.
 * 3. Kalau user menekan tombol "MASUK KE SISTEM" (`REQUEST_METHOD === 'POST'`):
 *    - Menangkap input `identifier` (bisa berupa Email, Username, NIM, NIP, atau
 *      Nomor Paspor) dan `password`.
 *    - Mencari akun di tabel `users` yang di-LEFT JOIN dengan tabel `mahasiswa`,
 *      `civitas`, dan `mahasiswa_luar`.
 *    - Mencocokkan password yang diketik dengan hash Bcrypt di database menggunakan
 *      fungsi resmi PHP `password_verify()`.
 *    - Jika cocok: ambil biodata lengkapnya lewat `getFreshUserProfile()`, simpan
 *      ke `$_SESSION['user']`, dan arahkan ke `profil-user/index.php`.
 *    - Jika salah: simpan pesan error ke `$_SESSION['error']` dan tampilkan kembali form login.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/get-profil.php';

// 1. Jika sudah login, langsung lempar ke halaman profil
if (!empty($_SESSION['user_id']) || !empty($_SESSION['user']['id_user'])) {
    header('Location: ../profil-user/index.php');
    exit;
}

// 2. Mode Login cepat menggunakan tombol Single Sign-On (SSO) PNJ
if (isset($_GET['mode']) && $_GET['mode'] === 'sso') {
    $_SESSION['user_id'] = '197804122005011002';
    $_SESSION['role']    = 'sivitas';
    $_SESSION['user']    = [
        'id_user'      => '197804122005011002',
        'id'           => '197804122005011002',
        'nip'          => '197804122005011002',
        'nama_lengkap' => 'Sivitas PNJ',
        'email'        => 'sivitas@pnj.ac.id',
        'role'         => 'sivitas'
    ];
    $_SESSION['success'] = 'Berhasil masuk melalui Single Sign-On (SSO) PNJ.';
    header('Location: ../profil-user/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identitasMasuk = trim($_POST['identifier'] ?? '');
    $kataSandi      = $_POST['password'] ?? '';

    if (empty($identitasMasuk) || empty($kataSandi)) {
        $_SESSION['error'] = 'Silakan masukkan Identitas (NIM/NIP/Email/Username) dan Kata Sandi Anda!';
        header('Location: auth-login.php');
        exit;
    }

    try {
        // PENJELASAN QUERY SQL LOGIN YANG FLEKSIBEL:
        // Kenapa di bawah ini ada COALESCE(...) dan banyak baris "OR LOWER(...) = LOWER(:id...)"?
        // 1. COALESCE(m.nim, c.nip, ml.no_paspor) artinya: "Ambil nilai pertama yang tidak kosong dari
        //    ketiga kolom itu (kalau mahasiswa ambil NIM-nya, kalau dosen ambil NIP-nya, kalau tamu asing ambil No Paspor-nya)".
        // 2. LOWER(...) = LOWER(:id1) artinya: mengubah huruf menjadi kecil semua saat dicocokkan,
        //    supaya user yang mengetik email "Asna@PNJ.ac.id" tetap cocok dengan "asna@pnj.ac.id".
        // 3. Kita mengecek ke 7 kemungkinan kolom sekaligus (username, email, NIM, NIP, paspor tamu,
        //    paspor mahasiswa, dan paspor dosen) supaya user bebas login memakai identitas apa saja yang mereka ingat!
        $perintahSql = "SELECT u.id_user, u.username, u.email, u.password, u.role,
                       COALESCE(m.nim, c.nip, ml.no_paspor) AS identitas_resmi
                FROM users u
                LEFT JOIN mahasiswa m ON u.id_user = m.id_user
                LEFT JOIN civitas c ON u.id_user = c.id_user
                LEFT JOIN mahasiswa_luar ml ON u.id_user = ml.id_user
                WHERE LOWER(u.username) = LOWER(:id1)
                   OR LOWER(u.email) = LOWER(:id2)
                   OR LOWER(m.nim) = LOWER(:id3)
                   OR LOWER(c.nip) = LOWER(:id4)
                   OR LOWER(ml.no_paspor) = LOWER(:id5)
                   OR LOWER(COALESCE(m.no_paspor, '')) = LOWER(:id6)
                   OR LOWER(COALESCE(c.no_paspor, '')) = LOWER(:id7)
                LIMIT 1";

        $pernyataanQuery = $koneksiDatabase->prepare($perintahSql);
        $pernyataanQuery->execute([
            ':id1' => $identitasMasuk,
            ':id2' => $identitasMasuk,
            ':id3' => $identitasMasuk,
            ':id4' => $identitasMasuk,
            ':id5' => $identitasMasuk,
            ':id6' => $identitasMasuk,
            ':id7' => $identitasMasuk
        ]);
        $dataAkunPengguna = $pernyataanQuery->fetch(PDO::FETCH_ASSOC);

        // PENJELASAN password_verify($kataSandi, $dataAkunPengguna['password']):
        // Di database, password user TIDAK disimpan dalam bentuk tulisan biasa (misal "rahasia123"),
        // melainkan sudah diacak (hash Bcrypt, contoh: "$2y$10$abcdef...").
        // Fungsi password_verify() bertugas mencocokkan apakah ketikan password user cocok dengan kode acak tersebut.
        if ($dataAkunPengguna && !empty($dataAkunPengguna['password']) && password_verify($kataSandi, $dataAkunPengguna['password'])) {
            // Hapus kolom password dari variabel $dataAkunPengguna sebelum disimpan ke Session demi keamanan
            unset($dataAkunPengguna['password']);

            // Tarik biodata lengkapnya (jurusan, prodi, no hp, dll.) menggunakan getFreshUserProfile()
            $profilLengkapPengguna = getFreshUserProfile($koneksiDatabase, $dataAkunPengguna['id_user']);
            if (!empty($profilLengkapPengguna)) {
                $_SESSION['user']    = $profilLengkapPengguna;
                $_SESSION['user_id'] = $profilLengkapPengguna['id_user'];
                $_SESSION['role']    = $profilLengkapPengguna['role'];
            } else {
                $_SESSION['user_id'] = $dataAkunPengguna['id_user'];
                $_SESSION['role']    = $dataAkunPengguna['role'];
                $_SESSION['user']    = [
                    'id_user'      => $dataAkunPengguna['id_user'],
                    'id'           => $dataAkunPengguna['identitas_resmi'] ?: $dataAkunPengguna['id_user'],
                    'username'     => $dataAkunPengguna['username'],
                    'nama_lengkap' => $dataAkunPengguna['username'],
                    'email'        => $dataAkunPengguna['email'],
                    'role'         => $dataAkunPengguna['role']
                ];
            }

            $_SESSION['success'] = 'Selamat datang kembali, ' . $_SESSION['user']['nama_lengkap'] . '!';
            header('Location: ../profil-user/index.php');
            exit;
        } else {
            $_SESSION['error'] = 'Identitas atau Kata Sandi yang Anda masukkan salah!';
            header('Location: auth-login.php');
            exit;
        }
    } catch (PDOException $kesalahanDatabase) {
        $_SESSION['error'] = 'Gagal melakukan autentikasi: ' . $kesalahanDatabase->getMessage();
        header('Location: auth-login.php');
        exit;
    }
}

$pesanKesalahanMasuk = $_SESSION['error'] ?? null;
$pesanBerhasilMasuk  = $_SESSION['success'] ?? null;

$awalanJalur  = '../';
$judulHalaman = 'Masuk Akun — I/O Service PNJ';
include __DIR__ . '/../includes/header.php';
?>
<!-- ============ HALAMAN LOGIN ============ -->
<section class="page active" id="page-login">
  <div class="wrap">
    
    <div class="crumb">
      <a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a> / 
      <span>Autentikasi</span> / 
      <b>Masuk Akun</b>
    </div>

    <div class="fhead auth-fhead">
      <h2 class="ftitle">Masuk<em>Akun</em></h2>
    </div>

    <div class="auth-card-wrap">
      <div class="auth-shell shell">
        
        <div class="auth-card-top">
          <div class="auth-icon-badge">
            <svg class="ic"><use href="#i-user"/></svg>
          </div>
          <div>
            <h3 class="auth-card-title">Masuk ke Portal I/O</h3>
            <p class="auth-card-sub">Masukkan email / NIP / NIM / Paspor dan kata sandi Anda</p>
          </div>
        </div>

        <?php if (!empty($pesanKesalahanMasuk)): ?>
          <div class="flash-alert err">
            <?= htmlspecialchars($pesanKesalahanMasuk); ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($pesanBerhasilMasuk)): ?>
          <div class="flash-alert ok">
            <?= htmlspecialchars($pesanBerhasilMasuk); ?>
          </div>
        <?php endif; ?>

        <form class="auth-form" id="f-login" action="auth-login.php" method="POST" novalidate>
          
          <div class="f">
            <label for="loginUser">Email / NIP / NIM / No. Paspor</label>
            <div class="input-with-icon">
              <svg class="input-ico ic"><use href="#i-user"/></svg>
              <input type="text" name="identifier" id="loginUser" required placeholder="nama@pnj.ac.id atau NIM / NIP" autocomplete="username">
            </div>
            <span class="err">Silakan masukkan email, NIM, NIP, atau nomor paspor Anda.</span>
          </div>

          <div class="f">
            <div class="lrow">
              <label for="loginPassword">Kata Sandi</label>
              <a href="<?= $awalanJalur ?>faq-user.php" data-go="faq" class="auth-link-sm">Lupa kata sandi?</a>
            </div>
            <div class="input-with-icon pass-field">
              <svg class="input-ico ic"><use href="#i-lock"/></svg>
              <input type="password" name="password" id="loginPassword" required placeholder="••••••••" autocomplete="current-password">
              <button type="button" class="btn-eye" id="toggleLoginPass" aria-label="Lihat kata sandi">
                <svg class="ic"><use href="#i-eye"/></svg>
              </button>
            </div>
            <span class="err">Silakan masukkan kata sandi Anda.</span>
          </div>

          <div class="auth-options">
            <label class="custom-chk">
              <input type="checkbox" name="remember" id="rememberMe" value="1">
              <span class="chk-box"></span>
              <span class="chk-text">Ingat saya di perangkat ini</span>
            </label>
          </div>

          <button type="submit" class="btn main auth-submit-btn">
            <span>MASUK KE SISTEM</span>
            <svg class="ic"><use href="#i-arrow-r"/></svg>
          </button>
        </form>

        <div class="auth-divider">
          <span>ATAU MASUK DENGAN</span>
        </div>

        <div class="sso-wrapper">
          <div class="sso-box">
            <div class="sso-badge-row">
              <span class="pill-sso">KHUSUS SIVITAS AKADEMIKA PNJ</span>
            </div>
            
            <a href="auth-login.php?mode=sso" class="btn-sso-pnj" id="btnSsoLogin">
              <div class="sso-emblem">
                <span class="pnj-abbr">PNJ</span>
                <span class="sso-txt">SSO</span>
              </div>
              <div class="sso-desc">
                <b class="sso-title">Login dengan SSO PNJ</b>
                <span class="sso-sub">Single Sign-On resmi Politeknik Negeri Jakarta</span>
              </div>
              <div class="sso-arrow-box">
                <svg class="ic"><use href="#i-arrow-r"/></svg>
              </div>
            </a>

            <div class="sso-hint">
              <svg class="ic"><use href="#i-shield"/></svg>
              <span>Dosen, tendik, dan mahasiswa aktif dapat langsung masuk menggunakan akun <code>@pnj.ac.id</code> tanpa mendaftar manual.</span>
            </div>
          </div>
        </div>

        <div class="auth-footer-bar">
          <p>Belum memiliki akun? <a href="auth-register.php" data-go="register" class="auth-action-link">Daftar Akun Baru</a></p>
          <a href="<?= $awalanJalur ?>index.php" data-go="home" class="auth-back-link">
            <span>← Kembali ke Beranda</span>
          </a>
        </div>

      </div>
    </div>

  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>

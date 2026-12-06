<?php
/**
 * ============================================================================
 * HALAMAN & PROSES LOGIN ADMINISTRATOR KUI (page-admin/login.php)
 * ============================================================================
 * Autentikasi khusus Administrator KUI PNJ berbasis PostgreSQL (tabel `admin`):
 * - Hanya memiliki 2 kolom input: Email dan Kata Sandi.
 * - Jika sudah login (`$_SESSION['admin_logged_in']`), otomatis diarahkan ke
 *   `dashboard.php`.
 * - Password diverifikasi dengan `password_verify()` (Bcrypt). Jika admin baru
 *   dimasukkan manual secara plain-text di phpPgAdmin, sistem otomatis
 *   memverifikasi lalu meng-upgrade password tersebut ke hash Bcrypt.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
<<<<<<< Updated upstream
$errorMessage   = $errorMessage ?? ($_SESSION['error'] ?? null);
$successMessage = $successMessage ?? ($_SESSION['success'] ?? null);
=======

require_once __DIR__ . '/../config/database.php';

// 1. Jika admin sudah login, langsung arahkan ke dashboard
if (!empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_user'])) {
    header('Location: dashboard.php');
    exit;
}

// 2. Proses submit form login (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailAdmin = trim((string)($_POST['email'] ?? ''));
    $kataSandi  = (string)($_POST['password'] ?? '');

    if ($emailAdmin === '' || $kataSandi === '') {
        $_SESSION['error'] = 'Silakan masukkan Email dan Kata Sandi administrator.';
        header('Location: login.php');
        exit;
    }

    try {
        // PENJELASAN QUERY LOGIN ADMIN:
        // LOWER(email_admin) = LOWER(:email) dipakai supaya pengecekan email tidak
        // peduli huruf besar/kecil (misal "Admin@PNJ.ac.id" tetap cocok dengan "admin@pnj.ac.id").
        // Parameter :email menggunakan Prepared Statement agar aman dari serangan SQL Injection.
        $stmtAdmin = $koneksiDatabase->prepare(
            "SELECT id_admin, email_admin, password, nama_admin, jabatan_kui
             FROM admin
             WHERE LOWER(email_admin) = LOWER(:email)
             LIMIT 1"
        );
        $stmtAdmin->execute([':email' => $emailAdmin]);
        $dataAdmin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);

        // PENJELASAN VERIFIKASI PASSWORD & AUTO-UPGRADE BCRYPT:
        // 1. Secara standar, password di database disimpan dalam bentuk acak (hash Bcrypt, diawali $2y$).
        //    Fungsi password_verify() mencocokkan ketikan admin dengan hash tersebut secara aman.
        // 2. Jika akun admin baru saja dimasukkan manual lewat pgAdmin/phpPgAdmin dengan teks biasa
        //    (belum di-hash, tidak diawali $2y$/$2a$/$argon2), sistem tetap mencocokkan dengan
        //    hash_equals() lalu menandai $perluRehash = true agar otomatis dienkripsi ke Bcrypt.
        $sandiCocok = false;
        $perluRehash = false;
        if ($dataAdmin && !empty($dataAdmin['password'])) {
            $hashTersimpan = (string)$dataAdmin['password'];
            if (password_verify($kataSandi, $hashTersimpan)) {
                $sandiCocok = true;
            } elseif (strpos($hashTersimpan, '$2y$') !== 0 && strpos($hashTersimpan, '$2a$') !== 0 && strpos($hashTersimpan, '$argon2') !== 0) {
                if (hash_equals($hashTersimpan, $kataSandi)) {
                    $sandiCocok = true;
                    $perluRehash = true;
                }
            }
        }

        if ($sandiCocok) {
            // Simpan hash Bcrypt baru (jika sebelumnya masih teks biasa) dan perbarui waktu login terakhir (last_sync)
            try {
                if ($perluRehash) {
                    $hashBaru = password_hash($kataSandi, PASSWORD_BCRYPT);
                    $stmtUpd = $koneksiDatabase->prepare(
                        "UPDATE admin SET password = :pw, last_sync = CURRENT_TIMESTAMP WHERE id_admin = :id"
                    );
                    $stmtUpd->execute([':pw' => $hashBaru, ':id' => (int)$dataAdmin['id_admin']]);
                } else {
                    $stmtSync = $koneksiDatabase->prepare(
                        "UPDATE admin SET last_sync = CURRENT_TIMESTAMP WHERE id_admin = :id"
                    );
                    $stmtSync->execute([':id' => (int)$dataAdmin['id_admin']]);
                }
            } catch (Throwable $abaikanUpdate) {
            }

            // session_regenerate_id(true) membuat ID sesi baru setelah login berhasil
            // untuk mencegah celah keamanan pembajakan sesi (Session Fixation).
            // Kolom password dihapus dari array sebelum disimpan ke $_SESSION demi keamanan.
            session_regenerate_id(true);
            unset($dataAdmin['password']);

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = [
                'id_admin'    => (int)$dataAdmin['id_admin'],
                'email_admin' => (string)$dataAdmin['email_admin'],
                'nama_admin'  => (string)$dataAdmin['nama_admin'],
                'jabatan_kui' => (string)($dataAdmin['jabatan_kui'] ?? 'Staf KUI PNJ'),
            ];

            $_SESSION['success'] = 'Selamat datang, ' . $_SESSION['admin_user']['nama_admin'] . '!';
            header('Location: dashboard.php');
            exit;
        }

        $_SESSION['error'] = 'Email atau Kata Sandi administrator salah.';
        header('Location: login.php');
        exit;
    } catch (Throwable $kesalahanDb) {
        $_SESSION['error'] = 'Gagal memverifikasi akun administrator. Silakan coba lagi.';
        header('Location: login.php');
        exit;
    }
}

$pesanKesalahan = $_SESSION['error'] ?? null;
$pesanBerhasil  = $_SESSION['success'] ?? null;
>>>>>>> Stashed changes
unset($_SESSION['error'], $_SESSION['success']);

$lokasiFileCss = __DIR__ . '/../assets/admin.css';
$versiFileCss  = file_exists($lokasiFileCss) ? filemtime($lokasiFileCss) : time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk Admin — I/O Service PNJ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:ital,opsz,wght@0,8..60,500..700;1,8..60,500..700&family=Source+Sans+3:ital,wght@0,400..700;1,400..600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/admin.css?v=<?= $versiFileCss ?>">
</head>
<body>

<!-- SVG SYMBOLS -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>
<symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M6 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="16" r="1.5" fill="currentColor"/><path d="M8 11V7a4 4 0 0 1 8 0v4" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-arrow-r" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3s7 3 7 8c0 5-7 10-7 10S5 16 5 11c0-5 7-8 7-8z" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
<symbol id="i-alert" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 8v4M12 16h.01" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
</defs></svg>

<!-- ============ TOP BAR LOGIN ============ -->
<header class="top" style="justify-content:space-between;padding-right:28px">
  <a class="brand" href="../index.php" title="Menuju Beranda Utama">
    <b>I<i>/</i>O</b><span>Service</span>
  </a>
  <div style="display:flex;align-items:center;gap:14px">
    <div class="lang" role="group" aria-label="Language">
      <button type="button" data-lang="id" class="on" onclick="setAdminLoginLang('id')">ID</button>
      <button type="button" data-lang="en" onclick="setAdminLoginLang('en')">EN</button>
    </div>
    <a href="../index.php" class="btn ghost" style="padding:8px 18px;font-size:12px;text-decoration:none">
      &larr; Portal Pemohon
    </a>
  </div>
</header>

<!-- ============ WRAPPER UTAMA LOGIN ADMIN ============ -->
<main class="admin-auth-wrap">
  <div class="admin-login-card">

    <!-- Header Kartu Login (Simpel, selaras dengan login user) -->
    <div class="admin-login-head">
      <div class="admin-login-badge">
        <svg class="ic" width="24" height="24" style="stroke:currentColor"><use href="#i-shield"/></svg>
      </div>
      <div>
        <h2 class="admin-login-title">Masuk Admin</h2>
        <p class="admin-login-sub">Masukkan email dan kata sandi administrator KUI PNJ</p>
      </div>
    </div>

<<<<<<< Updated upstream
    <!-- Alert Notifikasi Error -->
    <?php if (!empty($errorMessage)): ?>
      <div class="alert-box alert-error">
        <svg width="20" height="20" style="stroke:currentColor;flex-shrink:0"><use href="#i-alert"/></svg>
        <span><?= htmlspecialchars($errorMessage) ?></span>
      </div>
    <?php endif; ?>

    <!-- Alert Notifikasi Berhasil -->
    <?php if (!empty($successMessage)): ?>
      <div class="alert-box alert-success">
        <svg width="20" height="20" style="stroke:currentColor;flex-shrink:0"><use href="#i-check"/></svg>
        <span><?= htmlspecialchars($successMessage) ?></span>
=======
    <?php if (!empty($pesanKesalahan)): ?>
      <div class="alert-box alert-error">
        <svg width="20" height="20" style="stroke:currentColor;flex-shrink:0"><use href="#i-alert"/></svg>
        <span><?= htmlspecialchars($pesanKesalahan, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    <?php endif; ?>

    <?php if (!empty($pesanBerhasil)): ?>
      <div class="alert-box alert-success">
        <svg width="20" height="20" style="stroke:currentColor;flex-shrink:0"><use href="#i-check"/></svg>
        <span><?= htmlspecialchars($pesanBerhasil, ENT_QUOTES, 'UTF-8') ?></span>
>>>>>>> Stashed changes
      </div>
    <?php endif; ?>

    <!-- Formulir Login Admin (2 Kolom: Email & Password) -->
    <form action="login.php" method="POST" id="adminLoginForm">
      <div class="f">
        <label for="adminEmail">Email</label>
        <div class="input-with-icon">
          <svg class="input-ico ic"><use href="#i-user"/></svg>
          <input type="email" name="email" id="adminEmail" required placeholder="admin@pnj.ac.id" autocomplete="email" autofocus>
        </div>
      </div>

      <div class="f">
        <label for="adminPassword">Kata Sandi</label>
        <div class="input-with-icon pass-field">
          <svg class="input-ico ic"><use href="#i-lock"/></svg>
          <input type="password" name="password" id="adminPassword" required placeholder="••••••••" autocomplete="current-password">
          <button type="button" class="btn-eye" id="toggleAdminPass" aria-label="Lihat kata sandi" onclick="togglePasswordVisibility()">
            <svg class="ic" width="18" height="18"><use href="#i-eye"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn main" style="width:100%;margin-top:10px">
        <span>MASUK KE SISTEM</span>
        <svg class="ic" width="16" height="16"><use href="#i-arrow-r"/></svg>
      </button>
    </form>

    <div style="margin-top:20px;padding-top:16px;border-top:1px dashed var(--t300);text-align:center">
      <a href="../index.php" style="font-size:13px;font-weight:600;color:var(--t700)">&larr; Kembali ke Beranda</a>
    </div>

  </div>
</main>

<!-- ============ FOOTER ============ -->
<footer>
  <b>I/O Service</b> — Kantor Urusan Internasional Politeknik Negeri Jakarta &copy; 2026.
</footer>

<script>
function togglePasswordVisibility() {
  const passInput = document.getElementById('adminPassword');
  if (!passInput) return;
  passInput.type = (passInput.type === 'password') ? 'text' : 'password';
}

const ADMIN_LOGIN_I18N = {
  '← Portal Pemohon': '← Applicant Portal',
  'Masuk Admin': 'Admin Sign In',
  'Masukkan email dan kata sandi administrator KUI PNJ': 'Enter your KUI PNJ administrator email and password',
  'Email': 'Email',
  'Kata Sandi': 'Password',
  'MASUK KE SISTEM': 'SIGN IN',
  '← Kembali ke Beranda': '← Back to Home',
};

function setAdminLoginLang(l) {
  try { localStorage.setItem('io_lang', l); } catch (e) {}
  document.documentElement.lang = l;
  document.querySelectorAll('.lang button[data-lang]').forEach(b => {
    b.classList.toggle('on', b.getAttribute('data-lang') === l);
  });
  document.querySelectorAll('h2, p, label, span, b, a, button').forEach(el => {
    if (el.dataset.autoId !== undefined) {
      el.innerHTML = (l === 'en' && ADMIN_LOGIN_I18N[el.dataset.autoKey]) ? ADMIN_LOGIN_I18N[el.dataset.autoKey] : el.dataset.autoId;
      return;
    }
    const raw = el.innerHTML.trim();
    if (raw && ADMIN_LOGIN_I18N[raw]) {
      el.dataset.autoId = el.innerHTML;
      el.dataset.autoKey = raw;
      if (l === 'en') el.innerHTML = ADMIN_LOGIN_I18N[raw];
    }
  });
  const ft = document.querySelector('footer');
  if (ft) {
    if (!ft.dataset.autoId) ft.dataset.autoId = ft.innerHTML;
    ft.innerHTML = l === 'en'
      ? '<b>I/O Service</b> — International Office of Politeknik Negeri Jakarta &copy; 2026.'
      : ft.dataset.autoId;
  }
}

try {
  setAdminLoginLang(localStorage.getItem('io_lang') || 'id');
} catch (e) {}
</script>

</body>
</html>

# Panduan Alur Pengerjaan Login

## Langkah 1. Menyiapkan Session, Koneksi Database, dan Pengecekan Status Login di `process/auth-login.php`

Halaman dan pemrosesan login pengguna disatukan di dalam file `process/auth-login.php`. Pada baris paling atas, file ini memeriksa apakah session PHP sudah berjalan menggunakan `session_status() === PHP_SESSION_NONE` sebelum memanggil `session_start()`, kemudian memuat `config/database.php` (untuk mendapatkan objek PDO `$koneksiDatabase`) dan `process/get-profil.php` (untuk memanggil fungsi penarik biodata lengkap `getFreshUserProfile()`).

Sebelum memproses input atau menampilkan halaman login, sistem menjalankan dua pengecekan awal:

1. Jika di dalam `$_SESSION['user_id']` atau `$_SESSION['user']['id_user']` sudah terdapat ID pengguna aktif, pengguna langsung diarahkan ke `../profil-user/index.php` agar tidak perlu login ulang.
2. Jika terdapat parameter URL `?mode=sso` (ketika pengguna menekan tombol Login dengan SSO PNJ), sistem mengisi data simulasi akun `sivitas` ke dalam `$_SESSION['user']`, `$_SESSION['user_id']`, dan `$_SESSION['role']`, menitipkan pesan keberhasilan ke `$_SESSION['success']`, lalu mengarahkan pengguna ke halaman profil.

```php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/get-profil.php';

if (!empty($_SESSION['user_id']) || !empty($_SESSION['user']['id_user'])) {
    header('Location: ../profil-user/index.php');
    exit;
}
```

## Langkah 2. Menyusun Formulir Login dan Pengaturan Awalan Jalur Folder

Karena `process/auth-login.php` berada satu tingkat di dalam subfolder `process/`, file ini menetapkan `$awalanJalur = '../'` dan `$judulHalaman = 'Masuk Akun — I/O Service PNJ'` sebelum memanggil `includes/header.php`. Variabel `$awalanJalur` memastikan seluruh pemanggilan file CSS, gambar, link navigasi, serta `assets/script.js` di `includes/footer.php` mengarah ke folder utama secara tepat.

Sebelum `includes/header.php` dipanggil, pesan notifikasi dari percobaan login sebelumnya ditampung terlebih dahulu ke `$pesanKesalahanMasuk` dan `$pesanBerhasilMasuk` dari `$_SESSION['error']` dan `$_SESSION['success']` untuk ditampilkan sebagai kotak peringatan di atas formulir.

Formulir login (`#f-login`) mengirim data ke `auth-login.php` menggunakan metode `POST` dan memiliki dua input utama:

1. `name="identifier"`: Satu kotak teks serbaguna agar semua kategori pengguna dapat masuk memakai Email, Username, NIM, NIP, atau Nomor Paspor.
2. `name="password"`: Kotak kata sandi yang dilengkapi tombol `#toggleLoginPass` untuk mengubah tipe input antara `password` dan `text` melalui `assets/script.js`.

```html
<form class="auth-form" id="f-login" action="auth-login.php" method="POST" novalidate>
  <div class="f">
    <label for="loginUser">Email / NIP / NIM / No. Paspor</label>
    <div class="input-with-icon">
      <svg class="input-ico ic"><use href="#i-user"/></svg>
      <input type="text" name="identifier" id="loginUser" required placeholder="nama@pnj.ac.id atau NIM / NIP" autocomplete="username">
    </div>
  </div>

  <div class="f">
    <div class="lrow">
      <label for="loginPassword">Kata Sandi</label>
    </div>
    <div class="input-with-icon pass-field">
      <svg class="input-ico ic"><use href="#i-lock"/></svg>
      <input type="password" name="password" id="loginPassword" required placeholder="••••••••" autocomplete="current-password">
      <button type="button" class="btn-eye" id="toggleLoginPass" aria-label="Lihat kata sandi">
        <svg class="ic"><use href="#i-eye"/></svg>
      </button>
    </div>
  </div>

  <button type="submit" class="btn main auth-submit-btn">
    <span>MASUK KE SISTEM</span>
  </button>
</form>
```

## Langkah 3. Mencari Akun dari Empat Tabel dengan Query `LEFT JOIN`

Ketika formulir dikirim (`$_SERVER['REQUEST_METHOD'] === 'POST'`), PHP mengambil nilai `$_POST['identifier']` ke `$identitasMasuk` dan `$_POST['password']` ke `$kataSandi`. Jika salah satu kosong, sistem menyimpan pesan peringatan ke `$_SESSION['error']` dan mengembalikan pengguna ke `auth-login.php`.

Karena identitas resmi pengguna tersebar di tiga tabel anak yang berbeda (`nim` di tabel `mahasiswa`, `nip` di tabel `civitas`, dan `no_paspor` di tabel `mahasiswa_luar`), pencarian akun dilakukan menggunakan `LEFT JOIN` dari tabel induk `users` ke ketiga tabel tersebut sekaligus. Fungsi `LOWER(...)` digunakan agar pencocokan email, username, maupun nomor paspor tidak membedakan huruf besar dan kecil, sedangkan `COALESCE(m.nim, c.nip, ml.no_paspor)` mengambil nomor identitas pertama yang tidak bernilai kosong sesuai peran akunnya.

```php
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
```

## Langkah 4. Memverifikasi Kata Sandi Bcrypt dan Mengisi Session Pengguna

Kata sandi di tabel `users` disimpan dalam bentuk hash Bcrypt, sehingga pemeriksaan kecocokannya dilakukan menggunakan fungsi bawaan PHP `password_verify($kataSandi, $dataAkunPengguna['password'])`.

Jika akun ditemukan dan kata sandinya cocok:

1. Kolom `password` dihapus dari array `$dataAkunPengguna` menggunakan `unset($dataAkunPengguna['password'])` agar hash kata sandi tidak ikut tersimpan di dalam session.
2. Fungsi `getFreshUserProfile($koneksiDatabase, $dataAkunPengguna['id_user'])` dipanggil untuk menarik biodata lengkap dari tabel anak yang sesuai dan menyimpannya ke `$profilLengkapPengguna`.
3. Nilai `$_SESSION['user']`, `$_SESSION['user_id']`, dan `$_SESSION['role']` diisi dari `$profilLengkapPengguna` (disertai cadangan data dasar dari `$dataAkunPengguna` apabila baris di tabel anak belum lengkap).
4. Pesan sambutan disimpan ke `$_SESSION['success']`, lalu pengguna diarahkan menuju `../profil-user/index.php`.

Jika akun tidak ditemukan atau kata sandi tidak cocok, sistem menyimpan pesan kesalahan ke `$_SESSION['error']` dan mengarahkan kembali ke `auth-login.php`.

```php
if ($dataAkunPengguna && !empty($dataAkunPengguna['password']) && password_verify($kataSandi, $dataAkunPengguna['password'])) {
    unset($dataAkunPengguna['password']);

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
}
```

## Langkah 5. Proteksi Akses Halaman Layanan dan Proses Logout di `process/auth-logout.php`

Status login yang sudah tersimpan di `$_SESSION` diteruskan oleh `includes/footer.php` ke objek JavaScript `window.AUTH_STATE` (`isLoggedIn` dan `role`) serta `window.PHP_SESSION_USER`. Di sisi browser, `assets/script.js` memeriksa `window.AUTH_STATE.isLoggedIn`: apabila bernilai `false`, klik menuju menu Outbound, Inbound, PDLN, atau Profil dicegat dan memunculkan modal `#loginModal`, serta seluruh input formulir layanan dikunci (`disabled`). Di sisi server, setiap file pemroses seperti `profil-user/index.php`, `process/generate-surat.php`, `process/outbound-submit.php`, dan `process/pdln-submit.php` juga memeriksa keberadaan `$idPengguna` dari `$_SESSION` sebelum mengeksekusi query database.

Ketika pengguna keluar dari akun, tombol Logout mengarah ke `process/auth-logout.php` (atau `process/auth-logout.php?from=admin` dari panel Admin). File tersebut memeriksa parameter `$_GET['from']` ke variabel `$berasalDariAdmin`, membersihkan seluruh isi session dengan `session_unset()` dan `session_destroy()`, membuka session baru untuk menitipkan pesan berhasil keluar di `$_SESSION['success']`, lalu mengarahkan kembali ke `../page-admin/login.php` atau `auth-login.php`.

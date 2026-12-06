<?php
/**
 * ============================================================================
 * FUNGSI PENGAMBIL BIODATA TERBARU DARI DATABASE (process/get-profil.php)
 * ============================================================================
 * Halo Tim! File ini adalah pusat pengambilan data profil pengguna yang dipakai
 * oleh hampir semua halaman (`header.php`, `index.php`, `outbound-user.php`,
 * `inbound-user.php`, `pdln-user.php`, dan `profil-user/`).
 *
 * ALUR KERJA FILE INI:
 * 1. Fungsi `ensureProfilSchema()`:
 *    Memastikan kolom `tahun_akademik` sudah ada di tabel `mahasiswa` supaya
 *    query tidak error meskipun database baru di-import.
 * 2. Fungsi `getFreshUserProfile($conn, $id_user)`:
 *    - Menggabungkan (`LEFT JOIN`) tabel `users` dengan tabel `mahasiswa`,
 *      `civitas`, dan `mahasiswa_luar` berdasarkan `id_user`.
 *    - Merapikan hasil query menjadi satu array `$profile` yang seragam sesuai
 *      role user (`mahasiswa`, `sivitas`, atau `eksternal`).
 *    - Khusus Dosen/Tendik (`sivitas`), otomatis merangkai Gelar Depan + Nama +
 *      Gelar Belakang menjadi `nama_lengkap` sekaligus menyimpan `nama_asli`.
 *    - Menyimpan hasilnya ke `$_SESSION['user']` agar seluruh halaman selalu sinkron.
 * 3. Endpoint JSON:
 *    Jika file ini dipanggil langsung lewat `fetch('process/get-profil.php')` dari JS,
 *    ia akan mengembalikan data profil dalam format JSON.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Fungsi penjaga struktur tabel (ensureProfilSchema):
// Perintah SQL "ALTER TABLE mahasiswa ADD COLUMN IF NOT EXISTS tahun_akademik VARCHAR(30)"
// artinya: "Cek tabel mahasiswa di database, kalau kolom tahun_akademik belum ada, buatkan otomatis!".
// Dibungkus try-catch supaya kalau terjadi apa-apa program tetap jalan terus tanpa macet.
function ensureProfilSchema(PDO $conn): void
{
    static $sudahDicek = false;
    if ($sudahDicek || $koneksiDatabase->inTransaction()) {
        return;
    }
    $sudahDicek = true;

    try {
        $conn->exec("ALTER TABLE mahasiswa ADD COLUMN IF NOT EXISTS tahun_akademik VARCHAR(30)");
    } catch (Exception $ignore) {}
}

// Fungsi utama penarik biodata lengkap user dari database (getFreshUserProfile):
// Tanda "?array" di ujung fungsi artinya: fungsi ini akan mengembalikan data berbentuk Array (jika ketemu) atau null (jika kosong).
function getFreshUserProfile(PDO $conn, $id_user): ?array
{
    // Kalau ID user kosong atau bukan angka (misal akun simulasi SSO), cukup kembalikan data yang sudah ada di session
    if (empty($id_user) || !is_numeric($id_user)) {
        return $_SESSION['user'] ?? null;
    }

    ensureProfilSchema($conn);

    // PENJELASAN QUERY SQL DI BAWAH INI (Kenapa pakai LEFT JOIN & AS?):
    // 1. Data akun dasar (username, email, role) disimpan di tabel induk `users` (diberi singkatan `u`).
    // 2. Detail biodata disimpan terpisah di 3 tabel anak:
    //    - `mahasiswa` (`m`)      untuk Mahasiswa PNJ
    //    - `civitas` (`c`)        untuk Dosen & Tendik PNJ
    //    - `mahasiswa_luar` (`ml`) untuk Tamu / Mahasiswa Asing
    // 3. `LEFT JOIN` berguna menggabungkan tabel `users` dengan ketiga tabel anak tersebut sekaligus.
    //    Kenapa pakai LEFT JOIN (bukan INNER JOIN)? Karena 1 user hanya ada di SALAH SATU tabel anak
    //    (misal mahasiswa tidak punya baris di tabel civitas). Dengan LEFT JOIN, datanya tetap muncul!
    // 4. `AS mhs_nama`, `AS civ_nama`, dst. adalah nama samaran (alias) supaya kolom `nama_lengkap`
    //    milik tabel mahasiswa dan tabel civitas tidak saling bertabrakan namanya.
    $sql = "SELECT u.id_user, u.username, u.email, u.role,
                   m.nim, m.nama_lengkap AS mhs_nama, m.jurusan, m.prodi, m.no_hp AS mhs_hp, m.no_paspor AS mhs_paspor,
                   m.tempat_lahir, m.tanggal_lahir, m.jenis_kelamin, m.angkatan, m.tahun_akademik, m.ipk, m.alamat AS mhs_alamat,
                   c.nip, c.nidn, c.nama_lengkap AS civ_nama, c.gelar_depan, c.gelar_belakang, c.jabatan,
                   c.pangkat_golongan, c.unit_kerja, c.no_hp AS civ_hp, c.no_paspor AS civ_paspor, c.email_pnj, c.alamat AS civ_alamat,
                   ml.no_paspor AS ext_paspor, ml.full_name AS ext_nama, ml.nationality, ml.home_institution, ml.country_origin, ml.phone_number AS ext_hp
            FROM users u
            LEFT JOIN mahasiswa m ON u.id_user = m.id_user
            LEFT JOIN civitas c ON u.id_user = c.id_user
            LEFT JOIN mahasiswa_luar ml ON u.id_user = ml.id_user
            WHERE u.id_user = :id_user
            LIMIT 1";

    // prepare() dan execute([':id_user' => $id_user]) adalah cara aman menjalankan SQL (Prepared Statement)
    // agar nilai $id_user tidak bisa disusupi perintah hacker (SQL Injection).
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id_user' => $id_user]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return $_SESSION['user'] ?? null;
    }

    // Setelah data mentah ($row) didapat, kita rapikan ke dalam array $profile sesuai role-nya
    if ($row['role'] === 'mahasiswa') {
        $tahunAkademik = trim((string)($row['tahun_akademik'] ?? ($_SESSION['user']['tahun_akademik'] ?? '')));
        $profile = [
            'id_user'        => $row['id_user'],
            'username'       => $row['username'],
            'role'           => 'mahasiswa',
            'id'             => $row['nim'],
            'nim'            => $row['nim'],
            'nama_lengkap'   => $row['mhs_nama'],
            'email'          => $row['email'],
            'no_hp'          => $row['mhs_hp'],
            'no_paspor'      => $row['mhs_paspor'],
            'jurusan'        => $row['jurusan'],
            'prodi'          => $row['prodi'],
            'tempat_lahir'   => $row['tempat_lahir'],
            'tanggal_lahir'  => $row['tanggal_lahir'],
            'jenis_kelamin'  => $row['jenis_kelamin'],
            'angkatan'       => $row['angkatan'],
            'tahun_akademik' => $tahunAkademik,
            'ipk'            => $row['ipk'],
            'alamat'         => $row['mhs_alamat']
        ];
    } elseif ($row['role'] === 'sivitas') {
        // Khusus Dosen/Tendik: Gabungkan Gelar Depan + Nama Asli + koma + Gelar Belakang
        // Contoh hasil: "Dr. Ir. " + "Hendra Wijaya" + ", M.T." -> "Dr. Ir. Hendra Wijaya, M.T."
        $fullName = trim(($row['gelar_depan'] ? $row['gelar_depan'] . ' ' : '') . $row['civ_nama'])
                    . ($row['gelar_belakang'] ? ', ' . $row['gelar_belakang'] : '');
        $profile = [
            'id_user'          => $row['id_user'],
            'username'         => $row['username'],
            'role'             => 'sivitas',
            'id'               => $row['nip'],
            'nip'              => $row['nip'],
            'nidn'             => $row['nidn'],
            'nama_lengkap'     => $fullName,
            'nama_asli'        => $row['civ_nama'],
            'gelar_depan'      => $row['gelar_depan'],
            'gelar_belakang'   => $row['gelar_belakang'],
            'email'            => $row['email_pnj'] ?: $row['email'],
            'email_pnj'        => $row['email_pnj'] ?: $row['email'],
            'no_hp'            => $row['civ_hp'],
            'no_paspor'        => $row['civ_paspor'],
            'jabatan'          => $row['jabatan'],
            'pangkat_golongan' => $row['pangkat_golongan'],
            'unit_kerja'       => $row['unit_kerja'],
            'alamat'           => $row['civ_alamat']
        ];
    } else {
        $profile = [
            'id_user'          => $row['id_user'],
            'username'         => $row['username'],
            'role'             => 'eksternal',
            'id'               => $row['ext_paspor'],
            'no_paspor'        => $row['ext_paspor'],
            'full_name'        => $row['ext_nama'],
            'nama_lengkap'     => $row['ext_nama'],
            'email'            => $row['email'],
            'phone_number'     => $row['ext_hp'],
            'no_hp'            => $row['ext_hp'],
            'home_institution' => $row['home_institution'],
            'country_origin'   => $row['country_origin'] ?: $row['nationality'],
            'nationality'      => $row['nationality']
        ];
    }

    $_SESSION['user'] = $profile;
    return $_SESSION['user'];
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'get-profil.php') {
    header('Content-Type: application/json; charset=utf-8');
    $uid = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
    $data = $uid ? getFreshUserProfile($conn, $uid) : null;
    echo json_encode(['status' => $data ? 'ok' : 'guest', 'user' => $data]);
    exit;
}

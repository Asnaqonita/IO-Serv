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
 * 1. Fungsi `ensureProfilSchema()` dan `ensureInboundOwnershipSchema()`:
 *    Memastikan kolom profil tersedia dan pengajuan inbound terhubung ke akun
 *    berdasarkan `id_user`, sehingga nomor paspor boleh kosong.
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
function ensureProfilSchema(PDO $koneksiDatabase): void
{
    static $sudahDicek = false;
    if ($sudahDicek || $koneksiDatabase->inTransaction()) {
        return;
    }
    $sudahDicek = true;

    try {
        $koneksiDatabase->exec("ALTER TABLE mahasiswa ADD COLUMN IF NOT EXISTS tahun_akademik VARCHAR(30)");
        $koneksiDatabase->exec("ALTER TABLE mahasiswa_luar ADD COLUMN IF NOT EXISTS gender VARCHAR(20)");
        $koneksiDatabase->exec("ALTER TABLE mahasiswa_luar ADD COLUMN IF NOT EXISTS birth_place VARCHAR(100)");
        $koneksiDatabase->exec("ALTER TABLE mahasiswa_luar ADD COLUMN IF NOT EXISTS birth_date DATE");
        $koneksiDatabase->exec("ALTER TABLE mahasiswa_luar ADD COLUMN IF NOT EXISTS passport_expiry DATE");
        $koneksiDatabase->exec("ALTER TABLE mahasiswa_luar ADD COLUMN IF NOT EXISTS address TEXT");
        $koneksiDatabase->exec("ALTER TABLE mahasiswa_luar ADD COLUMN IF NOT EXISTS prodi VARCHAR(100)");
        $koneksiDatabase->exec("ALTER TABLE mahasiswa_luar ADD COLUMN IF NOT EXISTS department VARCHAR(100)");
    } catch (Exception $abaikanKesalahan) {}

    ensureInboundOwnershipSchema($koneksiDatabase);
}

function ensureInboundOwnershipSchema(PDO $koneksiDatabase): void
{
    static $sudahDicek = false;
    if ($sudahDicek) {
        return;
    }

    $transaksiDimulaiDiSini = !$koneksiDatabase->inTransaction();
    if ($transaksiDimulaiDiSini) {
        $koneksiDatabase->beginTransaction();
    }

    try {
        $perintahMigrasi = [
            "ALTER TABLE inbound ADD COLUMN IF NOT EXISTS id_user INTEGER",
            "UPDATE inbound i
             SET id_user = ml.id_user
             FROM mahasiswa_luar ml
             WHERE i.id_user IS NULL AND i.no_paspor = ml.no_paspor",
            "ALTER TABLE inbound DROP CONSTRAINT IF EXISTS inbound_no_paspor_fkey",
            "ALTER TABLE mahasiswa_luar DROP CONSTRAINT IF EXISTS mahasiswa_luar_pkey",
            "ALTER TABLE mahasiswa_luar ALTER COLUMN no_paspor DROP NOT NULL",
            "ALTER TABLE inbound ALTER COLUMN no_paspor DROP NOT NULL",
            "ALTER TABLE inbound ALTER COLUMN id_user SET NOT NULL",
            "DO $$ BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conname = 'mahasiswa_luar_no_paspor_key'
                      AND conrelid = 'public.mahasiswa_luar'::regclass
                ) THEN
                    ALTER TABLE public.mahasiswa_luar
                    ADD CONSTRAINT mahasiswa_luar_no_paspor_key UNIQUE (no_paspor);
                END IF;
            END $$",
            "DO $$ BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conname = 'inbound_id_user_fkey'
                      AND conrelid = 'public.inbound'::regclass
                ) THEN
                    ALTER TABLE public.inbound
                    ADD CONSTRAINT inbound_id_user_fkey
                    FOREIGN KEY (id_user) REFERENCES public.users(id_user) ON DELETE CASCADE;
                END IF;
            END $$",
            "CREATE INDEX IF NOT EXISTS inbound_id_user_idx ON inbound (id_user)",
        ];

        foreach ($perintahMigrasi as $sqlMigrasi) {
            $koneksiDatabase->exec($sqlMigrasi);
        }

        if ($transaksiDimulaiDiSini) {
            $koneksiDatabase->commit();
        }
        $sudahDicek = true;
    } catch (Throwable $kesalahanMigrasi) {
        if ($transaksiDimulaiDiSini && $koneksiDatabase->inTransaction()) {
            $koneksiDatabase->rollBack();
        }
        // Jangan lempar ulang exception DDL (mis. jika user DB hosting bukan owner tabel)
        // agar halaman user yang sudah login tidak langsung HTTP Error 500.
        $sudahDicek = true;
    }
}

// Fungsi utama penarik biodata lengkap user dari database (getFreshUserProfile):
// Tanda "?array" di ujung fungsi artinya: fungsi ini akan mengembalikan data berbentuk Array (jika ketemu) atau null (jika kosong).
function getFreshUserProfile(PDO $koneksiDatabase, $idPengguna): ?array
{
    // Kalau ID user kosong, bukan angka bulat, atau melebihi batas INTEGER 32-bit PostgreSQL
    // (misal NIP 18 digit dari akun simulasi SSO '197804122005011002'), cukup kembalikan data dari session
    if (empty($idPengguna) || !ctype_digit((string)$idPengguna) || (int)$idPengguna <= 0 || (int)$idPengguna > 2147483647) {
        return $_SESSION['user'] ?? null;
    }

    ensureProfilSchema($koneksiDatabase);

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
    $perintahSql = "SELECT u.id_user, u.username, u.email, u.role,
                   m.nim, m.nama_lengkap AS mhs_nama, m.jurusan, m.prodi, m.no_hp AS mhs_hp, m.no_paspor AS mhs_paspor,
                   m.tempat_lahir, m.tanggal_lahir, m.jenis_kelamin, m.angkatan, m.tahun_akademik, m.ipk, m.alamat AS mhs_alamat,
                   c.nip, c.nidn, c.nama_lengkap AS civ_nama, c.gelar_depan, c.gelar_belakang, c.jabatan,
                   c.pangkat_golongan, c.unit_kerja, c.no_hp AS civ_hp, c.no_paspor AS civ_paspor, c.email_pnj, c.alamat AS civ_alamat,
                   ml.no_paspor AS ext_paspor, ml.full_name AS ext_nama, ml.nationality, ml.home_institution, ml.country_origin, ml.phone_number AS ext_hp,
                   ml.gender AS ext_gender, ml.birth_place AS ext_birth_place, ml.birth_date AS ext_birth_date,
                   ml.passport_expiry AS ext_passport_expiry, ml.address AS ext_address, ml.prodi AS ext_prodi, ml.department AS ext_department
            FROM users u
            LEFT JOIN mahasiswa m ON u.id_user = m.id_user
            LEFT JOIN civitas c ON u.id_user = c.id_user
            LEFT JOIN mahasiswa_luar ml ON u.id_user = ml.id_user
            WHERE u.id_user = :id_user
            LIMIT 1";

    // prepare() dan execute([':id_user' => $idPengguna]) adalah cara aman menjalankan SQL (Prepared Statement)
    // agar nilai $idPengguna tidak bisa disusupi perintah hacker (SQL Injection).
    $pernyataanQuery = $koneksiDatabase->prepare($perintahSql);
    $pernyataanQuery->execute([':id_user' => $idPengguna]);
    $barisData = $pernyataanQuery->fetch(PDO::FETCH_ASSOC);

    if (!$barisData) {
        return $_SESSION['user'] ?? null;
    }

    // Setelah data mentah ($barisData) didapat, kita rapikan ke dalam array $dataProfil sesuai role-nya
    if ($barisData['role'] === 'mahasiswa') {
        $tahunAkademik = trim((string)($barisData['tahun_akademik'] ?? ($_SESSION['user']['tahun_akademik'] ?? '')));
        $dataProfil = [
            'id_user'        => $barisData['id_user'],
            'username'       => $barisData['username'],
            'role'           => 'mahasiswa',
            'id'             => $barisData['nim'],
            'nim'            => $barisData['nim'],
            'nama_lengkap'   => $barisData['mhs_nama'],
            'email'          => $barisData['email'],
            'no_hp'          => $barisData['mhs_hp'],
            'no_paspor'      => $barisData['mhs_paspor'],
            'jurusan'        => $barisData['jurusan'],
            'prodi'          => $barisData['prodi'],
            'tempat_lahir'   => $barisData['tempat_lahir'],
            'tanggal_lahir'  => $barisData['tanggal_lahir'],
            'jenis_kelamin'  => $barisData['jenis_kelamin'],
            'angkatan'       => $barisData['angkatan'],
            'tahun_akademik' => $tahunAkademik,
            'ipk'            => $barisData['ipk'],
            'alamat'         => $barisData['mhs_alamat']
        ];
    } elseif ($barisData['role'] === 'sivitas') {
        // Khusus Dosen/Tendik: Gabungkan Gelar Depan + Nama Asli + koma + Gelar Belakang
        // Contoh hasil: "Dr. Ir. " + "Hendra Wijaya" + ", M.T." -> "Dr. Ir. Hendra Wijaya, M.T."
        $namaLengkapDenganGelar = trim(($barisData['gelar_depan'] ? $barisData['gelar_depan'] . ' ' : '') . $barisData['civ_nama'])
                    . ($barisData['gelar_belakang'] ? ', ' . $barisData['gelar_belakang'] : '');
        $dataProfil = [
            'id_user'          => $barisData['id_user'],
            'username'         => $barisData['username'],
            'role'             => 'sivitas',
            'id'               => $barisData['nip'],
            'nip'              => $barisData['nip'],
            'nidn'             => $barisData['nidn'],
            'nama_lengkap'     => $namaLengkapDenganGelar,
            'nama_asli'        => $barisData['civ_nama'],
            'gelar_depan'      => $barisData['gelar_depan'],
            'gelar_belakang'   => $barisData['gelar_belakang'],
            'email'            => $barisData['email_pnj'] ?: $barisData['email'],
            'email_pnj'        => $barisData['email_pnj'] ?: $barisData['email'],
            'no_hp'            => $barisData['civ_hp'],
            'no_paspor'        => $barisData['civ_paspor'],
            'jabatan'          => $barisData['jabatan'],
            'pangkat_golongan' => $barisData['pangkat_golongan'],
            'unit_kerja'       => $barisData['unit_kerja'],
            'alamat'           => $barisData['civ_alamat']
        ];
    } else {
        $dataProfil = [
            'id_user'          => $barisData['id_user'],
            'username'         => $barisData['username'],
            'role'             => 'eksternal',
            'id'               => $barisData['ext_paspor'],
            'no_paspor'        => $barisData['ext_paspor'],
            'full_name'        => $barisData['ext_nama'],
            'nama_lengkap'     => $barisData['ext_nama'],
            'email'            => $barisData['email'],
            'phone_number'     => $barisData['ext_hp'],
            'no_hp'            => $barisData['ext_hp'],
            'home_institution' => $barisData['home_institution'],
            'country_origin'   => $barisData['country_origin'] ?: $barisData['nationality'],
            'nationality'      => $barisData['nationality'],
            'gender'           => $barisData['ext_gender'],
            'jenis_kelamin'    => $barisData['ext_gender'],
            'birth_place'      => $barisData['ext_birth_place'],
            'birth_date'       => $barisData['ext_birth_date'],
            'tanggal_lahir'    => $barisData['ext_birth_date'],
            'passport_expiry'  => $barisData['ext_passport_expiry'],
            'address'          => $barisData['ext_address'],
            'prodi'            => $barisData['ext_prodi'],
            'department'       => $barisData['ext_department']
        ];
    }

    $_SESSION['user'] = $dataProfil;
    return $_SESSION['user'];
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'get-profil.php') {
    header('Content-Type: application/json; charset=utf-8');
    $idPenggunaSesi = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
    $dataProfilPengguna = $idPenggunaSesi ? getFreshUserProfile($koneksiDatabase, $idPenggunaSesi) : null;
    echo json_encode(['status' => $dataProfilPengguna ? 'ok' : 'guest', 'user' => $dataProfilPengguna]);
    exit;
}

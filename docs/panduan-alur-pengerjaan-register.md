# Panduan Alur Pengerjaan Register

## Langkah 1. Menyiapkan Relasi Tabel Akun dan Biodata di PostgreSQL

Pendaftaran pengguna baru ditangani oleh file `process/auth-register.php` yang membagi penyimpanan data ke satu tabel induk dan tiga tabel anak di PostgreSQL berdasarkan peran pengguna:

1. Tabel induk `users`: menyimpan `id_user` (kunci utama otomatis `SERIAL`), `username`, `email`, `password` (hash Bcrypt), dan `role` (`mahasiswa`, `sivitas`, atau `eksternal`).
2. Tabel anak `mahasiswa`: terhubung melalui `id_user` untuk peran `mahasiswa`, dengan kunci utama `nim`.
3. Tabel anak `civitas`: terhubung melalui `id_user` untuk peran `sivitas` (mencakup Dosen dan Tenaga Kependidikan PNJ), dengan kunci utama `nip`.
4. Tabel anak `mahasiswa_luar`: terhubung melalui `id_user` untuk peran `eksternal` (mahasiswa asing atau tamu mitra internasional), dengan kunci utama `no_paspor`.

Pada awal `process/auth-register.php`, sistem menyalakan session PHP, memuat `config/database.php` (`$koneksiDatabase`) serta `process/get-profil.php` (`ensureProfilSchema()`), lalu memeriksa apakah pengguna sudah login agar pengguna yang masih aktif langsung diarahkan ke `../profil-user/index.php`.

## Langkah 2. Menyusun Dua Kategori Formulir dan Pengaturan Sub-Peran Sivitas

Halaman registrasi menyediakan dua panel formulir terpisah yang dibedakan melalui parameter query `?type=...` pada atribut `action`:

1. Panel Internal Sivitas PNJ (`#pane-pnj`, mengirim ke `auth-register.php?type=pnj`): memiliki dropdown `<select name="sub_role" id="pnjRole">` dengan pilihan `mahasiswa`, `dosen`, dan `tendik`.
2. Panel Eksternal / Tamu Internasional (`#pane-ext`, mengirim ke `auth-register.php?type=ext`): menampung pendaftaran mahasiswa luar negeri atau mitra kerja sama Inbound.

Di dalam `#pane-pnj` terdapat tiga blok input identitas (`#reg-fields-mahasiswa`, `#reg-fields-dosen`, dan `#reg-fields-tendik`) yang memiliki beberapa atribut `name` serupa seperti `nama_lengkap`, `nip`, `jabatan`, `unit_kerja`, dan `no_hp`. Supaya input dari blok yang sedang tersembunyi tidak menimpa nilai `$_POST` milik blok yang aktif dan tidak menghalangi validasi kolom wajib, fungsi JavaScript `toggleRegisterPnjRole(roleVal)` di bagian bawah `process/auth-register.php` mengatur properti `el.disabled = !isActive` setiap kali dropdown Status Sivitas berubah:

```javascript
Object.keys(sections).forEach(function(key) {
  var box = sections[key];
  var isActive = (key === roleVal);
  box.classList.toggle('is-hidden', !isActive);
  box.style.display = '';
  var fields = box.querySelectorAll('input, select, textarea');
  fields.forEach(function(el) {
    el.disabled = !isActive;
  });
});
```

Dalam spesifikasi HTML, elemen input yang berstatus `disabled` tidak ikut dikirimkan ke server saat form di-submit, sehingga PHP hanya menerima kiriman data dari satu sub-peran yang benar-benar dipilih pengguna.

## Langkah 3. Memeriksa Duplikasi Data dengan Fungsi `checkDuplicate()`

Sebelum menyimpan akun baru, fungsi `checkDuplicate(PDO $koneksiDatabase, string $namaPengguna, string $alamatEmail, string $nomorIdentitas)` memeriksa apakah `username`, `email`, `nim`, `nip`, atau `no_paspor` sudah pernah terdaftar di database. Pemeriksaan dilakukan secara tidak peka huruf besar/kecil menggunakan `LOWER(...)` melalui `LEFT JOIN` ke keempat tabel pengguna:

```php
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
```

Jika query mengembalikan baris data, proses registrasi dihentikan menggunakan `throw new Exception(...)` agar pengguna mendapatkan pesan bahwa identitas, username, atau email tersebut sudah terdaftar.

## Langkah 4. Menyimpan Akun Sivitas Internal Secara Transaksional di `registerInternal()`

Fungsi `registerInternal(PDO $koneksiDatabase, array $dataMasukan)` menangani pendaftaran Mahasiswa, Dosen, dan Tendik PNJ dengan tahapan berikut:

1. Membuka transaksi database menggunakan `$koneksiDatabase->beginTransaction()`. Karena pendaftaran menulis ke dua tabel berurutan (`users` lalu `mahasiswa` atau `civitas`), transaksi memastikan apabila penyisipan ke tabel anak gagal, penyisipan pada tabel `users` ikut dibatalkan melalui `$koneksiDatabase->rollBack()` pada blok `catch`.
2. Memetakan nilai `$subPeran`: jika bernilai `mahasiswa` maka `$peranDatabase = 'mahasiswa'`, sedangkan jika `dosen` atau `tendik` maka disatukan menjadi `$peranDatabase = 'sivitas'`.
3. Memvalidasi kelengkapan kolom wajib, memeriksa duplikasi lewat `checkDuplicate()`, lalu mengenkripsi kata sandi menggunakan `password_hash($kataSandi, PASSWORD_BCRYPT)`.
4. Menyimpan baris baru ke tabel `users` menggunakan klausa PostgreSQL `RETURNING id_user` sehingga nilai `$idPenggunaBaru` langsung diperoleh dari `$pernyataanPengguna->fetchColumn()` tanpa query tambahan.
5. Menyimpan detail biodata ke tabel anak yang sesuai:
   - Untuk `mahasiswa`: menormalisasi penulisan koma menjadi titik pada nilai IPK (`str_replace(',', '.', ...)`), menebak tahun angkatan dari dua digit awal NIM bila kolom angkatan dikosongkan, memastikan kolom `tahun_akademik` tersedia lewat `ensureProfilSchema($koneksiDatabase)`, lalu menjalankan `INSERT INTO mahasiswa`.
   - Untuk `sivitas` (`dosen` / `tendik`): menyiapkan nilai `nidn`, `gelar_depan`, `gelar_belakang`, `jabatan`, `pangkat_golongan`, `unit_kerja`, serta merangkai gelar depan, nama lengkap, dan gelar belakang menjadi nama lengkap bergelar untuk tampilan antarmuka, lalu menjalankan `INSERT INTO civitas`.
6. Memanggil `$koneksiDatabase->commit()` dan mengembalikan array biodata lengkap pengguna baru.

```php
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
```

## Langkah 5. Menyimpan Akun Eksternal di `registerEksternal()` dan Mengaktifkan Login Otomatis

Fungsi `registerEksternal(PDO $koneksiDatabase, array $dataMasukan)` menjalankan pola transaksi yang sama untuk pendaftar luar negeri atau tamu Inbound:

1. Karena formulir eksternal tidak mewajibkan pengisian kolom `username`, sistem membuat `$namaPengguna` secara otomatis dari nomor paspor yang telah dibersihkan dari karakter selain huruf, angka, dan garis bawah (`preg_replace('/[^a-zA-Z0-9_]/', '', $nomorPaspor)`), atau mengambil bagian depan alamat email sebelum tanda `@` jika masih kosong.
2. Setelah lulus `checkDuplicate()` dan enkripsi `password_hash()`, akun disimpan ke tabel `users` dengan peran `'eksternal'` (`RETURNING id_user`), kemudian biodata `no_paspor`, `full_name`, `nationality`, `home_institution`, `country_origin`, dan `phone_number` disimpan ke tabel `mahasiswa_luar` sebelum memanggil `$koneksiDatabase->commit()`.

Pada blok penerima `if ($_SERVER['REQUEST_METHOD'] === 'POST')`, PHP memeriksa parameter `$_GET['type']` (`pnj` atau `ext`), memastikan panjang kata sandi minimal 8 karakter serta kecocokan `$kataSandi === $konfirmasiKataSandi`, lalu memanggil `registerInternal()` atau `registerEksternal()`. Begitu fungsi mengembalikan `$dataPenggunaBaru`, sistem langsung mengisi `$_SESSION['user_id']`, `$_SESSION['role']`, dan `$_SESSION['user']`, menyimpan pesan sambutan di `$_SESSION['success']`, dan mengarahkan pengguna baru langsung ke `../profil-user/index.php`.

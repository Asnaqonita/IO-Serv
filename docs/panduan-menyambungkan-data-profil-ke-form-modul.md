# Panduan Menyambungkan Kolom Data Profil ke Tiap Form Modul

## Langkah 1. Menarik dan Menyeragamkan Biodata Tiga Peran di `process/get-profil.php`

Pusat penghubung antara tabel database pengguna dengan seluruh formulir modul berada di dalam fungsi `getFreshUserProfile(PDO $koneksiDatabase, $idPengguna)` pada file `process/get-profil.php`.

Fungsi ini menjalankan satu query `LEFT JOIN` dari tabel `users` ke tabel `mahasiswa`, `civitas`, dan `mahasiswa_luar` berdasarkan `:id_user`. Kolom yang memiliki nama sama di beberapa tabel diberi alias berbeda di dalam SQL (seperti `m.nama_lengkap AS mhs_nama`, `c.nama_lengkap AS civ_nama`, `m.no_hp AS mhs_hp`, `c.no_hp AS civ_hp`, `ml.phone_number AS ext_hp`) agar nilainya tidak saling menimpa ketika diambil dengan `fetch(PDO::FETCH_ASSOC)`.

```php
$perintahSql = "SELECT u.id_user, u.username, u.email, u.role,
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
```

Hasil baris database (`$barisData`) kemudian disusun ke dalam array `$dataProfil` dengan kunci yang seragam sesuai `$barisData['role']`:

1. Peran `mahasiswa`: menghasilkan kunci `id_user`, `username`, `role`, `id`, `nim`, `nama_lengkap`, `email`, `no_hp`, `no_paspor`, `jurusan`, `prodi`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `angkatan`, `tahun_akademik`, `ipk`, dan `alamat`.
2. Peran `sivitas`: menggabungkan `gelar_depan`, `civ_nama`, dan `gelar_belakang` ke kunci `nama_lengkap` (untuk pengisian otomatis surat dan form kegiatan), tetap menyimpan nama tanpa gelar di kunci `nama_asli` (untuk form edit profil sivitas), serta menyediakan `nip`, `nidn`, `email`, `email_pnj`, `no_hp`, `no_paspor`, `jabatan`, `pangkat_golongan`, `unit_kerja`, dan `alamat`.
3. Peran `eksternal`: menghasilkan kunci `no_paspor`, `full_name`, `nama_lengkap`, `email`, `phone_number`, `no_hp`, `home_institution`, `country_origin`, dan `nationality`.

Di akhir fungsi, `$dataProfil` langsung disimpan ke `$_SESSION['user']` lalu dikembalikan ke pemanggilnya.

## Langkah 2. Menyinkronkan Perubahan Profil dan Memuat Ulang Data di Setiap Halaman

Agar perubahan biodata di halaman Profil langsung tercermin pada seluruh formulir modul tanpa perlu keluar dan masuk akun kembali, sinkronisasi dipasang di dua titik:

1. Saat pengguna menyimpan perubahan biodata pada `profil-user/index.php` (atau `process/profil-user-update.php`), setelah perintah `UPDATE` ke tabel `users` dan tabel peran terkait berhasil di-`commit()`, sistem langsung memanggil `getFreshUserProfile($koneksiDatabase, (int)$idPengguna)` dan menggabungkannya kembali ke `$_SESSION['user']`.
2. Pada bagian atas `includes/header.php` serta halaman formulir (`outbound-user.php`, `inbound-user.php`, `pdln-user.php`, `index.php`, dan `faq-user.php`), sistem memeriksa apakah `$idPenggunaSesi` berupa angka bulat positif yang valid (`ctype_digit`), lalu memanggil `getFreshUserProfile($koneksiDatabase, (int)$idPenggunaSesi)` ke dalam variabel `$profilPengguna`:

```php
$idPenggunaSesi = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (!empty($idPenggunaSesi) && ctype_digit((string)$idPenggunaSesi)) {
    $profilPengguna = getFreshUserProfile($koneksiDatabase, (int)$idPenggunaSesi);
}
$profilPengguna = !empty($profilPengguna) ? $profilPengguna : ($_SESSION['user'] ?? []);
```

## Langkah 3. Memasang Nilai Profil ke Input Formulir di Tiap Modul PHP

Setelah `$profilPengguna` tersedia di halaman modul, setiap kolom biodata dimasukkan ke atribut `value="..."` (untuk `<input>`) atau pencocokan `selected` (untuk `<select>`) dengan dibungkus `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` agar tanda kutip pada nama atau instansi tidak merusak atribut HTML.

Berikut pemetaan kolom profil ke masing-masing modul formulir:

1. Modul Outbound (`outbound-user.php`):
   Data mahasiswa yang sedang login ditampung ke `$dataMahasiswaAktif`, lalu disiapkan menjadi variabel siap cetak (`$nilaiNamaLengkap`, `$nilaiNim`, `$nilaiTempatLahir`, `$nilaiTanggalLahir`, `$nilaiJurusan`, `$nilaiProgramStudi`, `$nilaiTahunAkademik`, `$nilaiNomorTelepon`, `$nilaiEmail`, dan `$nilaiNomorPaspor`). Untuk input teks dipasang pada `value="<?= $nilaiNamaLengkap ?>"`, sedangkan untuk dropdown `jurusan` dicocokkan menggunakan `strcasecmp()` agar tidak terpengaruh perbedaan huruf besar/kecil:

```php
<input type="text" name="nama_lengkap" required data-auto="name" value="<?= $nilaiNamaLengkap ?>">

<select name="jurusan" required>
  <option value="">Pilih…</option>
  <option value="Teknik Informatika dan Komputer" <?= strcasecmp($nilaiJurusan, 'Teknik Informatika dan Komputer') === 0 ? 'selected' : '' ?>>
    Teknik Informatika dan Komputer
  </option>
</select>
```

2. Modul Inbound (`inbound-user.php`):
   Kolom pada Bagian A dan Bagian B membaca langsung dari `$profilPengguna`, yaitu `full_name` (dengan cadangan `nama_lengkap`), `country_origin`, `no_paspor`, `tanggal_lahir` (ke input `name="birth_date"`), `email`, `phone_number` (dengan cadangan `no_hp`), serta `home_institution`:

```php
<input type="text" name="full_name" required data-auto="name" value="<?= htmlspecialchars((string)($profilPengguna['full_name'] ?? $profilPengguna['nama_lengkap'] ?? '')) ?>">
<input type="text" name="home_institution" required value="<?= htmlspecialchars((string)($profilPengguna['home_institution'] ?? '')) ?>">
```

3. Modul PDLN (`pdln-user.php`):
   Karena PDLN dapat diajukan oleh Mahasiswa maupun Sivitas (Dosen dan Tendik), halaman ini memeriksa `$adalahMahasiswaPdln = ($peranPdlnMentah === 'mahasiswa')`.
   - Jika yang login Mahasiswa (`$adalahMahasiswaPdln === true`), blok `#pdln-fields-mahasiswa` ditampilkan dengan isian `$nilaiPdlnNama`, `$nilaiPdlnNim`, `$nilaiPdlnJurusan`, `$nilaiPdlnProgramStudi`, `$nilaiPdlnPaspor`, `$nilaiPdlnTelepon`, dan `$nilaiPdlnEmail`, sementara seluruh input pada blok `#pdln-fields-sivitas` diberi atribut `disabled`.
   - Jika yang login Sivitas (`$adalahMahasiswaPdln === false`), blok `#pdln-fields-sivitas` yang diaktifkan dengan isian `$nilaiPdlnNama` (sudah lengkap dengan gelar), `$nilaiPdlnNip`, `$nilaiPdlnNidn`, `$nilaiPdlnJabatan`, `$nilaiPdlnPangkat`, `$nilaiPdlnUnitKerja`, `$nilaiPdlnPaspor`, `$nilaiPdlnTelepon`, dan `$nilaiPdlnEmail` (diambil dari `email_pnj ?? email`), sementara blok mahasiswa diberi atribut `disabled`. Pada sub-panel Laporan Kegiatan (`#f-laporan`), kolom email pelapor juga langsung diisi dengan `$nilaiPdlnEmail`.

4. Modul Tiket Bantuan FAQ (`index.php` dan `faq-user.php`):
   Kotak `name="nama_lengkap"` dan `name="email"` pada formulir `#tktForm` mengambil `$profilPengguna['nama_lengkap']` dan `$profilPengguna['email']` sehingga pengguna yang sudah login tidak perlu mengetik ulang nama dan alamat emailnya.

## Langkah 4. Menghubungkan Data Profil ke JavaScript (`assets/script.js`) dan Menjaga Data Saat Reset Form

Selain pengisian dari sisi server PHP, `includes/footer.php` meneruskan isi session ke browser melalui variabel global `window.PHP_SESSION_USER` dan `window.AUTH_STATE`:

```php
<script>
  window.APP_PREFIX       = <?= json_encode($awalanJalur, $opsiFormatJson) ?>;
  window.PHP_SESSION_USER = <?= json_encode($dataPenggunaSesi, $opsiFormatJson) ?>;
  window.AUTH_STATE = {
    isLoggedIn: <?= !empty($dataPenggunaSesi['id_user'] ?? $_SESSION['id_user'] ?? null) ? 'true' : 'false' ?>,
    role: <?= json_encode($dataPenggunaSesi['role'] ?? $_SESSION['role'] ?? '') ?>
  };
</script>
```

Ketika halaman selesai dimuat, fungsi `initUserRole()` di `assets/script.js` memanggil `changeSystemRole(normRole, phpUser, false)` yang menjalankan tiga tugas penting pada formulir modul:

1. Menyalin nilai dari `window.PHP_SESSION_USER` ke kolom-kolom identitas di `#f-outbound`, `#f-pdln`, `#f-inbound`, `#tktForm`, serta laci menu akun kanan (`#drawer`).
2. Menyimpan nilai profil tersebut ke properti `el.defaultValue = val` (dan `option.defaultSelected` untuk elemen `<select>`). Dengan cara ini, ketika pengguna menekan tombol Batal (`data-reset`) yang memanggil fungsi `resetForm(form)`, hanya isian kegiatan dan berkas unggahan yang dikosongkan, sedangkan seluruh kolom biodata hasil auto-fill tetap terjaga dan tidak hilang.
3. Memanggil `updateProgress(form)` segera setelah auto-fill selesai supaya persentase batang progres di bagian atas formulir langsung menghitung kolom wajib biodata yang sudah terisi otomatis.

## Langkah 5. Cara Menambahkan Kolom Profil Baru agar Ikut Terhubung ke Form Modul

Apabila ke depannya terdapat penambahan kolom biodata baru pada profil pengguna (misalnya menambahkan kolom `semester` pada tabel `mahasiswa` agar otomatis terisi di Form Outbound), lakukan empat urutan penyesuaian berikut:

1. Tambahkan kolom baru tersebut pada tabel database di PostgreSQL (atau tambahkan perintah `ALTER TABLE mahasiswa ADD COLUMN IF NOT EXISTS ...` di fungsi `ensureProfilSchema()` pada `process/get-profil.php`).
2. Di dalam `process/get-profil.php`, cantumkan nama kolom baru pada query `SELECT` di `getFreshUserProfile()` dan masukkan ke dalam array `$dataProfil` pada cabang peran yang sesuai.
3. Tambahkan kotak input kolom tersebut pada `profil-user/profil.php` serta tambahkan penangkapan `$_POST` dan parameter query `UPDATE` pada `profil-user/index.php` (serta `process/profil-user-update.php` dan `process/auth-register.php` bila diisi sejak pendaftaran).
4. Pada file formulir modul tujuan (misalnya `outbound-user.php`), ambil nilainya dari `$dataMahasiswaAktif['semester'] ?? ''` dengan `htmlspecialchars()`, pasang pada atribut `value="..."` di tag `<input>`, lalu tambahkan pemetaan `setOutVal('input[name="semester"]', userObj.semester)` di dalam fungsi `changeSystemRole()` pada `assets/script.js` agar nilai `defaultValue` dan perhitungan progress bar ikut tersinkronisasi.

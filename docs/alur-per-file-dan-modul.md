================================================================================
DOKUMENTASI STRUKTUR FOLDER DAN ALUR PER FILE / MODUL — I/O SERVICE PNJ
================================================================================

Dokumen ini menjelaskan peta susunan folder beserta cara kerja setiap file
dan modul penting di dalam proyek C:\xampp\htdocs\PBL-IO_SERVICE secara rapi
dan detail.


================================================================================
BAGIAN 1 — PETA STRUKTUR FOLDER DAN PERAN TIAP FILE UTAMA
================================================================================

Berikut adalah susunan folder dan file di dalam proyek PBL-IO_SERVICE:

1. Folder Utama (C:\xampp\htdocs\PBL-IO_SERVICE\)
   - index.php
     Halaman Beranda utama yang memuat banner sambutan, slider galeri 5 foto
     kegiatan internasional, 3 kartu layanan utama (Outbound, Inbound, PDLN),
     4 langkah alur pengajuan, serta bagian Pertanyaan Umum (FAQ) dan form
     pengiriman tiket bantuan.

   - outbound-user.php
     Halaman formulir pengajuan dokumen Outbound khusus untuk Mahasiswa PNJ
     (terdiri atas Bagian 01 Data Mahasiswa, Bagian 02 Data Program, dan
     Bagian 03 Upload 4 Dokumen Syarat).

   - inbound-user.php
     Halaman formulir pengajuan program Inbound khusus untuk Mahasiswa Asing
     dan Tamu Luar Negeri (terdiri atas Bagian A Data Pribadi, Bagian B Latar
     Belakang Akademik, Bagian C Pilihan Program di PNJ, dan Bagian D Upload
     4 Dokumen).

   - pdln-user.php
     Halaman modul Perjalanan Dinas Luar Negeri (PDLN) terpadu untuk Dosen,
     Tendik, dan Mahasiswa PNJ yang memiliki 4 sub-panel: Dashboard PDLN,
     Form Input Pengajuan PDLN, Tabel Progress PDLN, dan Form Laporan Kegiatan.

   - faq-user.php
     Halaman khusus Pertanyaan Umum (FAQ) dan formulir Kirim Tiket Pertanyaan
     ke helpdesk KUI ketika diakses dari luar halaman Beranda.

   - composer.json
     File konfigurasi manajer paket Composer untuk pengelolaan library tambahan
     PHP seperti phpoffice/phpword (pembuatan dokumen Word .docx otomatis).

2. Folder config/
   - config/database.php
     Pusat konfigurasi koneksi PDO PostgreSQL ke database io_service_1_db
     pada port 5432 yang menghasilkan variabel koneksi $koneksiDatabase.

3. Folder includes/
   - includes/header.php
     Kerangka bagian atas untuk seluruh halaman pengguna. Bertugas menyalakan
     session PHP, menarik biodata terbaru dari database, memuat stylesheet
     assets/style.css, menyediakan simbol ikon SVG, menampilkan navbar atas,
     serta menampilkan laci menu akun (drawer) di sisi kanan.

   - includes/footer.php
     Kerangka bagian bawah untuk seluruh halaman pengguna. Bertugas menampilkan
     footer, menyediakan pop-up modal peringatan wajib login (id: loginModal),
     mengirimkan data session PHP ke variabel global JavaScript (window), serta
     memuat file assets/script.js.

   - includes/admin-header.php, admin-sidebar.php, dan admin-footer.php
     Kerangka bagian atas, laci navigasi 9 menu samping kanan, serta bagian
     bawah dan logika JavaScript khusus untuk seluruh halaman Panel Admin KUI.

4. Folder profil-user/
   - profil-user/index.php
     Halaman induk Portal Akun Pengguna yang memproses penyimpanan edit biodata
     ke PostgreSQL, menampilkan kartu ringkasan profil dan 3 tombol menu tab
     di kolom kiri, serta memanggil isi tab yang aktif di kolom kanan.

   - profil-user/profil.php
     Isi Tab 01 (Profil Pengguna): menampilkan form edit biodata diri dan
     kontak darurat yang otomatis menyesuaikan role pengguna (Mahasiswa,
     Sivitas Dosen/Tendik, atau Tamu Eksternal).

   - profil-user/pengajuan.php
     Isi Tab 02 (Riwayat Pengajuan): menampilkan kartu ringkasan Status
     Dokumen, tombol pintasan buat pengajuan baru, Kartu Identitas Virtual KUI
     (I/O PNJ Identity Card), serta daftar Riwayat Pengajuan pengguna.

   - profil-user/notifikasi.php
     Isi Tab 03 (Pusat Notifikasi): menampilkan daftar pesan pemberitahuan
     terbaru dari petugas KUI terkait perkembangan verifikasi berkas.

5. Folder process/
   - process/auth-login.php
     Halaman dan proses autentikasi Login pengguna (mendukung login dengan
     Email, Username, NIM, NIP, atau Nomor Paspor, serta simulasi SSO PNJ).

   - process/auth-register.php
     Halaman dan proses Registrasi akun baru untuk 2 kategori: Opsi 01 Internal
     Sivitas PNJ (Mahasiswa, Dosen, Tendik) dan Opsi 02 Eksternal Tamu Asing.

   - process/auth-logout.php
     File pemroses untuk menghapus seluruh session login (Logout) dan
     mengarahkan kembali pengguna ke halaman login.

   - process/get-profil.php
     Berisi fungsi getFreshUserProfile() yang menggabungkan tabel users dengan
     tabel mahasiswa, civitas, dan mahasiswa_luar untuk mengambil biodata
     lengkap pengguna yang sedang login.

   - process/profil-user-update.php
     File pemroses penyimpanan perubahan biodata profil pengguna maupun admin.

   - process/outbound-submit.php, inbound-submit.php, pdln-submit.php,
     pdln-laporan.php, pdln-statistik.php, dan ticket-submit.php
     File tujuan pengiriman (form action) dari masing-masing formulir layanan.

   - process/admin-update.php, admin-faq.php, admin-ticket.php, admin-akun.php
     File tujuan pemrosesan aksi verifikasi berkas, kelola FAQ, loket fisik,
     broadcast notifikasi, dan kelola akun dari halaman Panel Admin KUI.

6. Folder page-admin/
   Berisi seluruh halaman Panel Kendali Administrator KUI: index.php,
   login.php, dashboard.php, outbound.php, inbound.php, pdln.php, akun.php,
   faq.php, ticketing.php (Loket Pengambilan), profil.php, notifikasi.php,
   dan komponen pop-up verifikasi berkas modal-check.php.

7. Folder assets/
   - assets/style.css  : Stylesheet utama untuk seluruh halaman pengguna.
   - assets/admin.css  : Stylesheet khusus untuk seluruh halaman Panel Admin.
   - assets/script.js  : Pusat seluruh logika interaktif JavaScript pengguna.
   - assets/images/    : Folder penyimpanan foto-foto kegiatan untuk galeri.


================================================================================
BAGIAN 2 — ALUR HEADER, FOOTER, DAN JEMBATAN DATA PHP KE JAVASCRIPT
================================================================================

--------------------------------------------------------------------------------
2.1 Cara Kerja Variabel $awalanJalur pada includes/header.php
--------------------------------------------------------------------------------
Di dalam proyek ini, file halaman yang memanggil includes/header.php berada di
dua posisi folder yang berbeda:
- Halaman di folder utama (index.php, outbound-user.php, inbound-user.php,
  pdln-user.php, faq-user.php) menggunakan nilai $awalanJalur kosong.
- Halaman di dalam subfolder (profil-user/index.php, process/auth-login.php,
  process/auth-register.php) menggunakan nilai $awalanJalur = ../ (naik 1 folder).

Fungsi variabel $awalanJalur ini adalah supaya seluruh pemanggilan file CSS, file
JavaScript, gambar, dan link menu navbar di dalam header.php serta footer.php
otomatis menyesuaikan posisinya tanpa pernah mengalami salah alamat (error 404).

Selain itu, includes/header.php juga menjalankan 2 hal otomatis:
1. Menarik ulang biodata terbaru user dari database PostgreSQL menggunakan
   fungsi getFreshUserProfile() setiap kali halaman dibuka agar data auto-fill
   selalu akurat.
2. Menambahkan angka waktu modifikasi file (filemtime) pada ujung pemanggilan
   assets/style.css (?v=...) supaya browser selalu memuat tampilan CSS terbaru
   tanpa tertahan oleh cache lama.


--------------------------------------------------------------------------------
2.2 Jembatan 5 Variabel PHP ke JavaScript pada includes/footer.php
--------------------------------------------------------------------------------
Bagaimana caranya file JavaScript (assets/script.js) bisa mengetahui siapa
pengguna yang sedang login di PHP?
Jawabannya ada di bagian bawah includes/footer.php. Sebelum memuat script.js,
file footer.php menerjemahkan data session PHP menggunakan json_encode() ke
dalam 5 variabel global JavaScript berikut:

   [ Data Session di Server PHP ]       [ Variabel Global di Browser (JS) ]
   1. Variabel $awalanJalur       --->  window.APP_PREFIX
   2. Variabel $_SESSION user     --->  window.PHP_SESSION_USER
   3. Status Login & Role         --->  window.AUTH_STATE
   4. Pesan $_SESSION error       --->  window.PHP_FLASH_ERROR
   5. Pesan $_SESSION success     --->  window.PHP_FLASH_SUCCESS

Penjelasan kegunaan kelima variabel jembatan tersebut di assets/script.js:

1. window.APP_PREFIX
   Menyimpan awalan folder (kosong atau ../) agar saat JavaScript memindahkan
   halaman atau memanggil fetch(), alamat tujuannya selalu tepat.

2. window.PHP_SESSION_USER
   Menyimpan seluruh objek biodata pengguna yang sedang login (nama lengkap,
   NIM/NIP/Paspor, jurusan/unit kerja, email, nomor HP). Data ini dipakai oleh
   fungsi changeSystemRole() di script.js untuk mengisi otomatis (Auto-Fill)
   kolom identitas pada form Outbound, Inbound, PDLN, dan Tiket FAQ, sekaligus
   menampilkan nama dan inisial avatar pengguna di laci menu kanan (drawer).

3. window.AUTH_STATE
   Menyimpan status apakah pengguna sudah login (isLoggedIn: true atau false)
   beserta nama role-nya (mahasiswa, sivitas, atau eksternal). Jika isLoggedIn
   bernilai false, maka script.js akan mengunci seluruh input form (disabled)
   dan memunculkan pop-up peringatan loginModal setiap kali pengguna mencoba
   mengklik menu atau area form layanan.

4. window.PHP_FLASH_ERROR dan window.PHP_FLASH_SUCCESS
   Menyimpan pesan notifikasi sekali-tampil dari PHP (contoh: pesan berhasil
   simpan profil atau pesan gagal login). Setelah dikirim ke JavaScript, pesan
   tersebut langsung dihapus dari $_SESSION dengan perintah unset() supaya
   kotak notifikasi melayang (toast) hanya muncul 1 kali dan tidak muncul
   berulang saat halaman di-refresh.


================================================================================
BAGIAN 3 — ALUR HALAMAN PORTAL PROFIL (profil-user/) DAN PEMBAGIAN 3 ROLE
================================================================================

Halaman Portal Akun Pengguna dikelola secara terpusat oleh file
profil-user/index.php dengan alur sebagai berikut:

   [ Buka Halaman Portal Akun ]
        |
        +---> Apakah dibuka langsung dari URL profil-user/pengajuan.php
        |     atau profil-user/notifikasi.php?
        |     ---> Jika YA (variabel $diDalamIndeksProfil masih kosong):
        |          Otomatis arahkan lewat profil-user/index.php dengan
        |          tab = pengajuan / notifikasi agar CSS & Sidebar tetap utuh!
        |
        v
   [ Cek Session Login di profil-user/index.php ]
        +---> Jika Belum Login ---> Arahkan ke ../process/auth-login.php
        +---> Jika Sudah Login ---> Tampilkan Layout 2 Kolom (.profile-grid):
              |
              +---> KOLOM KIRI: Kartu Ringkasan Profil + 3 Menu Navigasi Tab
              |                 (01 Profil Pengguna, 02 Riwayat Pengajuan,
              |                  03 Pusat Notifikasi)
              |
              +---> KOLOM KANAN: Memanggil file isi sesuai parameter ?tab=...
                    - ?tab=profil     ---> memanggil profil-user/profil.php
                    - ?tab=pengajuan  ---> memanggil profil-user/pengajuan.php
                    - ?tab=notifikasi ---> memanggil profil-user/notifikasi.php

Pembagian tampilan dan penyimpanan data berdasarkan 3 role pengguna:

1. Jika yang Login Role: mahasiswa (Mahasiswa PNJ)
   - Di Tab 01 (profil.php)    : Menampilkan form Informasi Identitas Mahasiswa
                                 (NIM terkunci/readonly, Nama, Email, No HP,
                                 Tempat/Tgl Lahir, Gender, Jurusan, Prodi,
                                 Angkatan, Tahun Akademik, IPK, Paspor, Alamat,
                                 dan Kontak Darurat). Saat disimpan, meng-update
                                 tabel users dan tabel mahasiswa di PostgreSQL.
   - Di Tab 02 (pengajuan.php) : Tombol pintasan mengarah ke + BUAT PENGAJUAN
                                 OUTBOUND, Kartu Identitas Virtual KUI
                                 menampilkan badge MAHASISWA beserta NIM, dan
                                 bagian bawah menampilkan Riwayat Pengajuan.

2. Jika yang Login Role: sivitas (Dosen dan Tendik PNJ)
   - Di Tab 01 (profil.php)    : Menampilkan form Informasi Identitas Sivitas
                                 (NIP terkunci/readonly, NIDN, Nama Tanpa Gelar,
                                 Gelar Depan, Gelar Belakang, Email PNJ, No HP,
                                 Jabatan Fungsional/Struktural, Pangkat/Golongan,
                                 Unit Kerja, Paspor, Alamat, dan Kontak Darurat).
                                 Saat disimpan, meng-update tabel users dan
                                 tabel civitas di PostgreSQL.
   - Di Tab 02 (pengajuan.php) : Tombol pintasan mengarah ke + PENGAJUAN PDLN
                                 BARU, Kartu Identitas Virtual KUI menampilkan
                                 badge SIVITAS beserta NIP, dan bagian bawah
                                 menampilkan Riwayat Pengajuan PDLN.

3. Jika yang Login Role: eksternal (Mahasiswa Asing dan Tamu Luar Negeri)
   - Di Tab 01 (profil.php)    : Menampilkan form External Guest and Student
                                 Information (Passport Number terkunci/readonly,
                                 Full Name, Country of Origin, Nationality,
                                 Home Institution, Active Email, Phone Number,
                                 dan Emergency Contact). Saat disimpan,
                                 meng-update tabel users dan mahasiswa_luar.
   - Di Tab 02 (pengajuan.php) : Tombol pintasan mengarah ke + APPLY INBOUND
                                 REQUEST, Kartu Identitas Virtual KUI menampilkan
                                 nomor paspor, dan bagian bawah menampilkan
                                 Riwayat Pengajuan Inbound.


================================================================================
BAGIAN 4 — ALUR ASET FRONTEND (style.css & script.js) PADA FORM PDLN
================================================================================

--------------------------------------------------------------------------------
4.1 Peran Aturan CSS di assets/style.css pada Form PDLN
--------------------------------------------------------------------------------
1. Tanda Bintang Merah Otomatis pada Kolom Wajib
   Aturan CSS .f:has(input:required, select:required, textarea:required) secara
   otomatis mendeteksi setiap kotak input (.f) yang memiliki atribut required,
   lalu menambahkan tanda bintang merah di ujung labelnya. Itulah sebabnya
   dokumen wajib PDLN otomatis memiliki bintang merah, sedangkan dokumen yang
   bersifat opsional tampil bersih tanpa bintang merah.

2. Badge Miring (.bdg) dan Tombol Template (.tpl)
   Class .bdg memberikan label kuning miring bertuliskan OPSIONAL atau JIKA ADA
   di samping judul dokumen, sedangkan class .tpl menempatkan tombol unduh
   Template rata kanan pada baris judul dokumen (.lrow).

3. Kotak Area Upload Drag and Drop (.drop, .drop-ui, .files)
   Mengatur tampilan kotak garis putus-putus tempat memilih atau menyeret file.
   Aturan .grid>.f>.drop dan .pcard .grid>.f>.drop menggunakan margin-top: auto
   agar kotak upload di kolom kiri dan kanan selalu sejajar rata bawah.

4. Kartu Peserta Kegiatan Dinamis (.plist, .pcard, .p-head, .rm-p, .more)
   Class .plist menyusun kartu Peserta 1, Peserta 2, dst. secara berurutan.
   Setiap kartu .pcard memiliki garis pita vertikal di tepi kiri yang warnanya
   berselang-seling: hijau toska untuk peserta bernomor ganjil (Peserta 1, 3)
   dan kuning untuk peserta bernomor genap (Peserta 2, 4). Class .more mengatur
   baris pembatas di bawah kartu peserta untuk tombol + TAMBAH PESERTA.

5. Bar Tombol Aksi Bawah yang Menempel (.actions)
   Menggunakan position: sticky dan bottom: 0 sehingga baris keterangan wajib
   diisi, tombol BATAL, dan tombol KIRIM PENGAJUAN selalu mudah dijangkau saat
   mengisi form PDLN yang panjang.


--------------------------------------------------------------------------------
4.2 Peran Fungsi JavaScript di assets/script.js pada Form PDLN
--------------------------------------------------------------------------------
1. Fungsi updateDrop(inp) — Validasi File Upload Drag and Drop
   Setiap kali pengguna memilih file pada salah satu dari 12 dokumen PDLN
   maupun KTP dan Paspor peserta, fungsi ini mengecek ukuran file. Jika ukuran
   file melebihi 5 MB (5 x 1.048.576 Byte), file otomatis ditolak dan muncul
   notifikasi peringatan merah. Jika valid, kotak upload menampilkan nama file,
   ukuran dalam satuan KB, serta tombol silang untuk menghapus/mengganti file.

2. Fungsi pCardHTML(), addP(), dan renumber() — Mesin Peserta Dinamis PDLN
   - Di pdln-user.php, wadah daftar peserta (id: pl-pdln) sudah memuat kartu
     Peserta 1 dengan 10 field (Nama Lengkap & Gelar, NIP, NIK, Nomor Paspor,
     Jenis Jabatan, Nama Jabatan, Email Peserta, Nomor Telepon, KTP, dan Paspor).
   - Saat tombol + TAMBAH PESERTA (id: add-pdln) diklik:
     a. Sistem mengecek apakah user sudah login (jika belum, buka loginModal).
     b. Mengecek apakah jumlah peserta sudah mencapai batas maksimal 10 orang.
     c. Memanggil addP() untuk menyisipkan kartu peserta baru dari pCardHTML()
        lengkap dengan ke-10 field array ([]) dan tombol Hapus (.rm-p).
     d. Memanggil renumber() untuk menomori kartu menjadi Peserta 2, Peserta 3,
        dst., lalu memanggil updateProgress() dan menggulir layar ke kartu baru.
   - Saat tombol Hapus (.rm-p) pada kartu peserta tambahan diklik:
     Kartu peserta tersebut dihapus, fungsi renumber() otomatis mengurutkan
     ulang nomor peserta yang tersisa agar tidak loncat, dan fungsi
     updateProgress() langsung menghitung ulang persentase progress bar form.

3. Fungsi requiredCtl(), isFilled(), updateProgress(), dan validate()
   Mengumpulkan seluruh input wajib yang sedang aktif (mengabaikan input pada
   blok role yang sedang disembunyikan/disabled), menghitung persentase
   kelengkapan form dari 0% hingga 100% secara real-time, serta memvalidasi
   seluruh isian wajib dan batas tanggal sebelum form dikirimkan ke server.

4. Fungsi resetForm(form) — Tombol Batal yang Menjaga Data Auto-Fill
   Saat tombol BATAL diklik, fungsi ini menghapus kartu peserta tambahan hingga
   kembali menyisakan Peserta 1, membersihkan seluruh file di kotak dropzone,
   mengosongkan isian kegiatan, tetapi mengembalikan kolom biodata di Bagian 01
   ke nilai defaultValue agar data auto-fill profil user tidak ikut terhapus.

5. Fungsi applyLang() dan setLang() — Sistem Dua Bahasa Instan (ID / EN)
   Menerjemahkan seluruh label form PDLN, nama dokumen, badge Opsional/Jika Ada,
   placeholder, hingga kartu peserta tambahan yang dibuat secara dinamis antara
   Bahasa Indonesia dan Bahasa Inggris tanpa me-reload halaman.

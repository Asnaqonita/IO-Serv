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
     Tendik, dan Mahasiswa PNJ yang memiliki 4 sub-panel (Dashboard PDLN, Form
     Input Pengajuan PDLN, Tabel Progress PDLN, Form Laporan Kegiatan) serta
     menu pintasan Paspor dan Exit Permit di samping Laporan Kegiatan yang
     terkunci otomatis untuk user belum login atau bukan hak akses.

   - preview-surat.php
     Halaman pratinjau dan edit ulang draf surat otomatis (Outbound maupun
     Inbound) yang menampilkan formulir edit di sisi kiri, tampilan PDF hasil
     konversi di sisi kanan, serta spanduk hijau unduh Surat Resmi ber-TTD
     ketika admin telah mengesahkannya.

   - composer.json
     File konfigurasi manajer paket Composer untuk pengelolaan library tambahan
     PHP seperti phpoffice/phpword (pembuatan dokumen Word .docx otomatis).

2. Folder config/
   - config/database.php
     Pusat konfigurasi koneksi PDO PostgreSQL ke database io_service_1_db
     pada port 5432 yang menghasilkan variabel koneksi $conn.

   - config/docx-templates.php
     Pusat pendaftaran konfigurasi template surat Word (.docx) beserta daftar
     placeholder dan kolom formulir untuk layanan Outbound dan Inbound.

   - config/mail.php
     Konfigurasi SMTP pengiriman email otomatis untuk mengirim lampiran PDF
     dan Word surat hasil generate ke email pemohon.

3. Folder includes/
   - includes/header.php
     Kerangka bagian atas untuk seluruh halaman pengguna. Bertugas menyalakan
     session PHP, menarik biodata terbaru dari database, memuat stylesheet
     assets/style.css, menyediakan simbol ikon SVG, menampilkan navbar atas,
     serta menampilkan laci menu akun (drawer) di sisi kanan berisi 3 pintasan
     (01 Profil Saya, 02 Pengajuan Saya, 03 Notifikasi).

   - includes/footer.php
     Kerangka bagian bawah untuk seluruh halaman pengguna. Bertugas menampilkan
     footer, menyediakan pop-up modal peringatan wajib login (id: loginModal),
     mengirimkan data session PHP ke variabel global JavaScript (window), serta
     memuat file assets/script.js.

   - includes/admin-header.php, admin-sidebar.php, dan admin-footer.php
     Kerangka bagian atas beserta penjaga sesi login administrator (session
     guard), laci navigasi 8 menu samping kanan dengan angka badge riil dari
     PostgreSQL, serta bagian bawah, terjemahan penuh ID/EN, dan logika
     JavaScript khusus untuk seluruh halaman Panel Admin KUI.

   - includes/faq-items.php
     Sumber data terpusat daftar Pertanyaan Umum (FAQ) tetap yang dipakai
     bersama oleh halaman Beranda pengguna (index.php) dan Dashboard Admin
     (page-admin/dashboard.php).

4. Folder profil-user/
   - profil-user/index.php
     Halaman induk Portal Akun Pengguna yang memproses penyimpanan edit biodata
     dan aksi tandai notifikasi dibaca ke PostgreSQL, menarik riwayat pengajuan
     Outbound/Inbound/PDLN beserta status surat resmi ber-TTD, catatan admin,
     serta notifikasi riil dari tabel notifikasi. Menampilkan kartu ringkasan
     profil dan 3 tombol menu tab di kolom kiri (01 Profil Pengguna, 02 Riwayat
     Pengajuan, 03 Pusat Notifikasi).

   - profil-user/profil.php
     Isi Tab 01 (Profil Pengguna): menampilkan form edit biodata diri yang
     otomatis menyesuaikan role pengguna (Mahasiswa, Sivitas Dosen/Tendik, atau
     Tamu Eksternal).

   - profil-user/pengajuan.php
     Isi Tab 02 (Riwayat Pengajuan): menampilkan kartu ringkasan Status
     Dokumen, tombol pintasan buat pengajuan baru, Kartu Identitas Virtual KUI
     (I/O PNJ Identity Card), serta daftar Riwayat Pengajuan pengguna. Untuk
     Outbound dan Inbound, lencana status hijau, catatan admin, dan tombol
     Unduh Surat Resmi (TTD) otomatis tampil setelah admin mengunggah PDF sah.

   - profil-user/notifikasi.php
     Isi Tab 03 (Pusat Notifikasi): menampilkan daftar notifikasi dan broadcast
     pengumuman riil dari Admin KUI yang tersimpan pada tabel notifikasi di
     PostgreSQL (tanpa data dummy), lengkap dengan tombol Tandai Semua Dibaca.

5. Folder process/
   - process/auth-login.php
     Halaman dan proses autentikasi Login pengguna (mendukung login dengan
     Email, Username, NIM, NIP, atau Nomor Paspor berbasis Bcrypt). Kotak SSO
     PNJ disediakan sebagai visualisasi antarmuka menunggu integrasi UPT TIK
     (tanpa sesi dummy).

   - process/auth-register.php
     Halaman dan proses Registrasi akun baru untuk 2 kategori: Opsi 01 Internal
     Sivitas PNJ (Mahasiswa, Dosen, Tendik) dan Opsi 02 Eksternal Tamu Asing.

   - process/auth-logout.php
     File pemroses untuk menghapus seluruh session login (Logout) baik untuk
     pengguna maupun admin (?from=admin) dan mengarahkan ke halaman login.

   - process/get-profil.php
     Berisi fungsi getFreshUserProfile() yang menggabungkan tabel users dengan
     tabel mahasiswa, civitas, dan mahasiswa_luar untuk mengambil biodata
     lengkap pengguna yang sedang login.

   - process/profil-user-update.php
     File pemroses cadangan untuk penyimpanan perubahan biodata profil.

   - process/pdln-submit.php, pdln-laporan.php, dan ticket-submit.php
     File tujuan pengiriman (form action) dari formulir PDLN, Laporan Kegiatan
     PDLN, dan Tiket Bantuan FAQ. Khusus pdln-submit.php juga menormalisasi
     kapitalisasi nama negara tujuan dan menyimpan pilihan wajib_paspor.

   - process/pdln-statistik.php
     Pusat fungsi query dan perhitungan statistik PDLN (getPdlnByUser,
     getAllPdlnForAdmin, getPdlnDashboardStats, normalizeNegaraTujuan) yang
     menggabungkan tabel pdln, sp_setneg, paspor_exit_permit, dan laporan_pdln
     untuk dashboard pengguna, endpoint JSON, serta panel admin.

   - process/pdln-paspor-submit.php
     Halaman formulir HTML sekaligus pemroses backend (GET dan POST dalam satu
     file) untuk pengajuan Paspor Dinas (Paspor Baru) dan Exit Permit setelah
     memilih Ya pada pengajuan awal dan surat Setneg diterbitkan admin, lengkap
     dengan catatan ketentuan pengisian, pilihan berkas dinamis, proteksi
     Anti-IDOR, pencegahan submit ganda, dan penyimpanan ke paspor_exit_permit.

   - process/generate-surat.php dan process/kirim-email-surat.php
     Mesin pengisian template surat Word (.docx) dan konversi ke PDF secara
     otomatis untuk Outbound dan Inbound (status awal Tahap 1 - Baru Masuk)
     serta pengiriman lampiran surat ke email pemohon melalui SMTP.

   - process/admin-upload-surat.php
     Pemroses pengunggahan file PDF surat resmi yang sudah ditandatangani
     pimpinan KUI (maksimal 10 MB, validasi ekstensi .pdf dan header biner
     %PDF), menyimpan ke uploads/outbound/resmi/ atau uploads/inbound/resmi/,
     serta memperbarui kolom file_surat_resmi / file_loa_resmi, status,
     progress, catatan_admin, dan verified_by_admin di PostgreSQL.

   - process/admin-pdln-update.php
     Pemroses verifikasi PDLN dari page-admin/pdln-detail.php untuk memperbarui
     tahap status dan progres (0 sampai 100 persen / ditolak), wajib_paspor,
     catatan_admin, unggah PDF SP Setneg Final ke tabel sp_setneg, serta update
     status paspor_exit_permit secara transaksional.

   - process/admin-ticket.php dan process/admin-update.php
     Pemroses pembaruan status tiket pertanyaan (Belum Dibalas / Sudah Dibalas)
     dan file kerangka verifikasi modal lama.

6. Folder page-admin/
   Berisi seluruh halaman Panel Kendali Administrator KUI (100 persen data riil
   PostgreSQL tanpa dummy dan dilindungi penjaga sesi admin):
   - page-admin/index.php        : Pengarah otomatis ke dashboard.php (jika
     sudah login) atau login.php (jika belum login).
   - page-admin/login.php        : Halaman dan pemroses login admin dengan 2
     kolom (Email dan Kata Sandi) berbasis tabel admin PostgreSQL (Bcrypt).
   - page-admin/dashboard.php    : Ringkasan KPI, grafik, FAQ tetap, dan 2
     tiket pertanyaan terbaru.
   - page-admin/outbound.php dan page-admin/inbound.php : Tabel daftar
     pengajuan riil lebar seragam (1380px) tanpa scroll horizontal, filter
     dinamis, dan tombol Periksa menuju halaman Split Preview Admin.
   - page-admin/preview-surat.php : Halaman Split Preview Admin (read-only)
     berisi tombol unduh draf PDF/DOCX, data pemohon dan berkas lampiran di
     kolom kiri, pratinjau PDF (switcher Surat Resmi vs Draf Awal) di kolom
     kanan, serta panel Unggah Surat Resmi ber-TTD di bagian bawah.
   - page-admin/pdln.php dan page-admin/pdln-detail.php : Tabel PDLN riil
     lebar seragam (1380px) dan halaman detail verifikasi berisi identitas,
     daftar peserta, 12 berkas syarat, paspor dinas, laporan kegiatan, serta
     panel update progres dan upload SP Setneg Final.
   - page-admin/akun.php, ticketing.php, profil.php, notifikasi.php, dan
     modal-check.php : Pengelolaan data akun riil, tiket pertanyaan, edit
     profil admin langsung ke tabel admin, dan pengiriman broadcast nyata ke
     tabel notifikasi.

   Total file PHP aktif di seluruh proyek (di luar vendor/): 47 file.

7. Folder assets/
   - assets/style.css  : Stylesheet utama untuk seluruh halaman pengguna.
   - assets/admin.css  : Stylesheet khusus untuk seluruh halaman Panel Admin
     (termasuk tampilan split preview dan dropzone unggah surat resmi).
   - assets/script.js  : Pusat seluruh logika interaktif JavaScript pengguna.
   - assets/images/    : Folder penyimpanan foto-foto kegiatan untuk galeri.

8. File Pengamanan Hosting (.htaccess)
   - .htaccess (root)  : Mematikan directory listing serta memblokir akses URL
     langsung ke file tersembunyi, file SQL/MD/Composer, dan folder internal.
   - config/.htaccess, includes/.htaccess, template/.htaccess, vendor/.htaccess
     : Proteksi ganda menolak seluruh akses HTTP langsung ke folder internal.
   - uploads/.htaccess : Mematikan directory listing dan memblokir eksekusi
     skrip PHP/CGI di dalam folder uploads/.


================================================================================
BAGIAN 2 — ALUR HEADER, FOOTER, DAN JEMBATAN DATA PHP KE JAVASCRIPT
================================================================================

--------------------------------------------------------------------------------
2.1 Cara Kerja Variabel $prefix pada includes/header.php
--------------------------------------------------------------------------------
Di dalam proyek ini, file halaman yang memanggil includes/header.php berada di
dua posisi folder yang berbeda:
- Halaman di folder utama (index.php, outbound-user.php, inbound-user.php,
<<<<<<< Updated upstream
  pdln-user.php, faq-user.php) menggunakan nilai $prefix kosong.
=======
  pdln-user.php, preview-surat.php) menggunakan nilai $awalanJalur kosong.
>>>>>>> Stashed changes
- Halaman di dalam subfolder (profil-user/index.php, process/auth-login.php,
  process/auth-register.php) menggunakan nilai $prefix = ../ (naik 1 folder).

Fungsi variabel $prefix ini adalah supaya seluruh pemanggilan file CSS, file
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
   1. Variabel $prefix            --->  window.APP_PREFIX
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
        |     ---> Jika YA (variabel $inProfilIndex masih kosong):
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

2. Tampilan Kolom Opsional Polos dan Tombol Template (.tpl)
   Kolom yang tidak wajib diisi tidak diberi atribut required sehingga tampil
   polos tanpa bintang merah dan tanpa badge teks Opsional, sedangkan class
   .tpl menempatkan tombol unduh Template rata kanan pada baris judul dokumen
   (.lrow).

3. Kotak Area Upload Drag and Drop (.drop, .drop-ui, .files)
   Mengatur tampilan kotak garis putus-putus tempat memilih atau menyeret file.
   Aturan .grid>.f>.drop dan .pcard .grid>.f>.drop menggunakan margin-top: auto
   agar kotak upload di kolom kiri dan kanan selalu sejajar rata bawah.

4. Kartu Peserta Kegiatan Dinamis Opsional (.plist, .pcard, .p-head, .rm-p, .more)
   Wadah Bagian 04 (id: pdln-sec4-wrap) disembunyikan secara bawaan karena
   peserta tambahan bersifat opsional. Ketika tombol + TAMBAH PESERTA diklik,
   class .plist menyusun kartu Peserta 1, Peserta 2, dst. secara berurutan.
   Setiap kartu .pcard memiliki garis pita vertikal di tepi kiri yang warnanya
   berselang-seling: hijau toska untuk peserta bernomor ganjil (Peserta 1, 3)
   dan kuning untuk peserta bernomor genap (Peserta 2, 4). Class .more mengatur
   baris pembatas untuk tombol + TAMBAH PESERTA.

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
   - Di pdln-user.php, wadah Bagian 04 (id: pdln-sec4-wrap) dan daftar peserta
     (id: pl-pdln dengan data-optional="true") dimulai dalam keadaan kosong
     dan tersembunyi karena peserta tambahan bersifat opsional.
   - Saat tombol + TAMBAH PESERTA (id: add-pdln) diklik:
     a. Sistem mengecek apakah user sudah login (jika belum, buka loginModal).
     b. Mengecek apakah jumlah peserta sudah mencapai batas maksimal 10 orang.
     c. Memanggil addP() untuk menyisipkan kartu peserta baru dari pCardHTML()
        lengkap dengan ke-10 field array ([]) dan tombol Hapus (.rm-p), lalu
        menampilkan wadah pdln-sec4-wrap.
     d. Memanggil renumber() untuk menomori kartu secara berurutan (Peserta 1,
        Peserta 2, dst.), lalu memanggil updateProgress() dan menggulir layar
        ke kartu baru.
   - Saat tombol Hapus (.rm-p) diklik:
     Kartu peserta tersebut dihapus, fungsi renumber() otomatis mengurutkan
     ulang nomor peserta yang tersisa, wadah pdln-sec4-wrap kembali disembunyikan
     jika sudah tidak ada kartu tersisa, dan updateProgress() menghitung ulang
     persentase progress bar form.

3. Fungsi requiredCtl(), isFilled(), updateProgress(), dan validate()
   Mengumpulkan seluruh input wajib yang sedang aktif (mengabaikan input pada
   blok role yang sedang disembunyikan/disabled), menghitung persentase
   kelengkapan form dari 0% hingga 100% secara real-time, serta memvalidasi
   seluruh isian wajib dan batas tanggal sebelum form dikirimkan ke server.

4. Fungsi resetForm(form) — Tombol Batal yang Menjaga Data Auto-Fill
   Saat tombol BATAL diklik, fungsi ini menghapus seluruh kartu peserta
   tambahan dan menyembunyikan kembali Bagian 04, membersihkan seluruh file
   di kotak dropzone, mengosongkan isian kegiatan, tetapi mengembalikan kolom
   biodata di Bagian 01 ke nilai defaultValue agar data auto-fill profil user
   tidak ikut terhapus.

5. Fungsi syncPasporModalFields() — Pergantian Berkas Dinamis Paspor dan Exit Permit
   Pada halaman process/pdln-paspor-submit.php, fungsi ini mendeteksi pilihan
   radio jenis_proses (Exit Permit atau Paspor Baru), menampilkan blok unggah
   berkas yang sesuai (#pmFieldsExit atau #pmFieldsBaru), serta menonaktifkan
   (disabled) input file pada blok yang tersembunyi agar validasi berjalan tepat.

6. Fungsi applyLang() dan setLang() — Sistem Dua Bahasa Instan (ID / EN)
   Menerjemahkan seluruh label form PDLN, nama dokumen, placeholder, halaman
   pengajuan Paspor dan Exit Permit, hingga kartu peserta tambahan yang dibuat
   secara dinamis antara Bahasa Indonesia dan Bahasa Inggris tanpa me-reload
   halaman.

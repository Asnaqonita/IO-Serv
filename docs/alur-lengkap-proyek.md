================================================================================
DOKUMENTASI ALUR LENGKAP PROYEK I/O SERVICE — POLITEKNIK NEGERI JAKARTA
================================================================================

Dokumen ini menjelaskan keseluruhan alur kerja aplikasi I/O Service PNJ dari
awal sampai akhir dengan susunan yang rapi, jelas, dan mudah dipahami langsung
saat dibuka di teks editor VS Code.


================================================================================
BAGIAN 1 — GAMBARAN UMUM APLIKASI DAN TUJUAN FITUR UTAMA
================================================================================

Aplikasi I/O Service (International Office Service) adalah portal web layanan
satu pintu milik Kantor Urusan Internasional (KUI) Politeknik Negeri Jakarta
yang dibangun menggunakan PHP Native dan database PostgreSQL.

Tujuan utama aplikasi ini adalah mempermudah mahasiswa, dosen, tenaga
kependidikan (tendik), maupun tamu luar negeri dalam mengurus dokumen
perjalanan luar negeri dan kunjungan internasional secara online, mulai dari
pengisian formulir, upload berkas PDF/JPG, pemantauan progres verifikasi
(0% sampai 100%), hingga pengambilan surat fisik di loket KUI.

Aplikasi ini menyediakan 3 layanan utama sesuai kategori penggunanya:

1. Layanan 01: Outbound (File: outbound-user.php)
   - Ditujukan untuk : Mahasiswa Aktif PNJ (role: mahasiswa).
   - Kegunaan        : Mengurus dokumen keberangkatan mahasiswa PNJ ke luar
                       negeri untuk program pertukaran pelajar (Student
                       Mobility), IISMA, magang internasional (Internship),
                       Short Course, Joint Degree, maupun Beasiswa Liugong.
   - Output Dokumen  : Surat Rekomendasi Mobilitas, Surat Pengantar Visa,
                       dan Clearance Letter.

2. Layanan 02: Inbound (File: inbound-user.php)
   - Ditujukan untuk : Mahasiswa Asing, Dosen Tamu, dan Mitra Luar Negeri
                       (role: eksternal).
   - Kegunaan        : Mengajukan kunjungan resmi, pertukaran semester,
                       kursus budaya, Summer Program, atau magang riset
                       di berbagai jurusan yang ada di PNJ.
   - Output Dokumen  : Letter of Acceptance (LoA) dan dokumen izin kunjungan.

3. Layanan 03: PDLN / Perjalanan Dinas Luar Negeri (File: pdln-user.php)
   - Ditujukan untuk : Sivitas PNJ (Dosen dan Tendik) serta Mahasiswa PNJ.
   - Kegunaan        : Mengajukan izin perjalanan dinas luar negeri untuk
                       kegiatan seminar internasional, konferensi, studi
                       banding, pelatihan/workshop, dan riset kolaborasi.
   - Output Dokumen  : Surat Persetujuan Sekretariat Negara (SP Setneg),
                       Paspor Dinas, dan Exit Permit, dilengkapi Dashboard
                       Statistik, Tabel Progress, dan Form Laporan Kegiatan.


================================================================================
BAGIAN 2 — PERANGKAT PENDUKUNG, DATABASE, DAN LIBRARY PROYEK
================================================================================

Berikut adalah komponen teknis yang menjalankan proyek ini di komputer lokal:

1. XAMPP (Apache Web Server dan PHP Native)
   Berfungsi menjalankan kode PHP secara lokal melalui alamat browser
   http://localhost/PBL-IO_SERVICE/ tanpa menggunakan framework MVC. Setiap
   halaman utama cukup memanggil file includes/header.php di bagian atas dan
   includes/footer.php di bagian bawah.

2. PostgreSQL (Database: io_service_1_db) dan Koneksi PDO (config/database.php)
   Seluruh data akun dan profil disimpan di PostgreSQL pada port 5432.
   File config/database.php membuka koneksi menggunakan PDO (PHP Data Objects)
   yang disimpan di dalam variabel $koneksiDatabase.
   Kelebihan PDO di proyek ini adalah fitur Prepared Statement (:id_user,
   :email, :nim) yang memisahkan perintah SQL dari ketikan user, sehingga
   database aman dari serangan SQL Injection.

3. Pembagian 4 Tabel Pengguna di Database PostgreSQL
   Data pengguna tidak ditumpuk di satu tabel, melainkan dibagi menjadi
   1 tabel induk dan 3 tabel anak yang dihubungkan oleh nomor id_user:

   [ TABEL INDUK: users ]
   Menyimpan: id_user, username, email, password (Bcrypt), dan role
              |
              +---> Jika role = mahasiswa
              |     Masuk ke [ TABEL ANAK: mahasiswa ]
              |     Menyimpan: nim, id_user, nama_lengkap, tempat_lahir,
              |                tanggal_lahir, jenis_kelamin, jurusan, prodi,
              |                angkatan, tahun_akademik, ipk, no_paspor,
              |                no_hp, dan alamat.
              |
              +---> Jika role = sivitas (Dosen dan Tendik)
              |     Masuk ke [ TABEL ANAK: civitas ]
              |     Menyimpan: nip, id_user, nidn, nama_lengkap, gelar_depan,
              |                gelar_belakang, jabatan, pangkat_golongan,
              |                unit_kerja, no_paspor, no_hp, email_pnj, alamat.
              |
              +---> Jika role = eksternal (Tamu dan Mahasiswa Asing)
                    Masuk ke [ TABEL ANAK: mahasiswa_luar ]
                    Menyimpan: no_paspor, id_user, full_name, nationality,
                               home_institution, country_origin, phone_number.

4. Composer (composer.json) dan Library phpoffice/phpword
   File composer.json adalah pengelola library tambahan PHP. Library
   phpoffice/phpword digunakan ketika sistem membutuhkan pembuatan atau
   pengolahan dokumen Microsoft Word (.docx) secara otomatis dari template.
   Dengan library ini, data yang diisi pemohon pada form (seperti nama,
   NIM/NIP, negara tujuan, dan tanggal kegiatan) dapat langsung dimasukkan
   ke dalam template surat resmi KUI tanpa harus diketik manual dari awal.


================================================================================
BAGIAN 3 — ALUR KERJA PENGGUNA DARI AWAL SAMPAI AKHIR (END-TO-END FLOW)
================================================================================

Gambaran singkat perjalanan pengguna di dalam aplikasi:

   (1) Buka Beranda (index.php)
        |
        v
   (2) Klik Menu Form Layanan saat Belum Login?
        +---> Dicegat oleh script.js ---> Muncul Pop-up Peringatan Login
        |                                 (elemen modal id: loginModal)
        v
   (3) Daftar Akun (auth-register.php) atau Masuk Akun (auth-login.php)
        +---> Biodata ditarik lewat getFreshUserProfile()
        +---> Disimpan ke memori session PHP ($_SESSION)
        |
        v
   (4) Masuk ke Portal Akun (profil-user/index.php)
        +---> Bisa edit biodata diri (tersimpan langsung ke PostgreSQL)
        +---> Bisa cek Kartu Virtual KUI, Riwayat Pengajuan, & Pusat Notifikasi
        |
        v
   (5) Buka Form Layanan (Outbound / Inbound / PDLN)
        +---> Kolom identitas langsung TERISI OTOMATIS (Auto-Fill)
        +---> Isi detail kegiatan & upload dokumen Drag & Drop (maks 5 MB)
        +---> Khusus PDLN: Tambah/hapus Peserta 1 s/d Peserta 10 secara dinamis
        +---> Progress Bar (0% - 100%) naik otomatis setiap kolom wajib terisi
        |
        v
   (6) Klik Kirim Pengajuan ---> Pantau progres verifikasi (0% s/d 100%)


--------------------------------------------------------------------------------
3.1 Alur Saat Membuka Beranda Sebagai Pengunjung Tamu (Belum Login)
--------------------------------------------------------------------------------
1. Saat pengunjung membuka http://localhost/PBL-IO_SERVICE/, file index.php
   memanggil includes/header.php untuk mengecek apakah ada data login di dalam
   memori $_SESSION.
2. Karena pengunjung belum login, laci menu akun di kanan atas (drawer)
   menampilkan tanda tanya (?) dengan keterangan Belum masuk dan tombol Login.
3. Pengunjung yang belum login tetap bisa:
   - Melihat slider 5 foto kegiatan internasional di banner utama.
   - Membaca 4 tahapan alur pengajuan dokumen.
   - Membaca daftar Pertanyaan Umum (FAQ) dan mengirim tiket pertanyaan
     melalui form Helpdesk di bagian bawah beranda.
   - Mengganti bahasa seluruh tampilan antara Bahasa Indonesia (ID) dan
     Bahasa Inggris (EN) secara langsung tanpa reload halaman.


--------------------------------------------------------------------------------
3.2 Alur Proteksi Halaman Form dan Munculnya Pop-up Peringatan Login
--------------------------------------------------------------------------------
Seluruh halaman form layanan (Outbound, Inbound, PDLN) dan halaman Profil
dilindungi oleh 2 lapis pengaman agar tidak bisa diisi sebelum user login:

1. Lapis Pertama: Pencegatan Klik Menu Navigasi
   Di dalam includes/footer.php, PHP mengirimkan status login user ke variabel
   JavaScript bernama window.AUTH_STATE.
   Jika pengguna belum login (window.AUTH_STATE.isLoggedIn bernilai false),
   maka saat pengguna mengklik menu Outbound, Inbound, PDLN, atau Profil,
   file assets/script.js langsung menghentikan perpindahan halaman tersebut
   dan memunculkan pop-up Pemberitahuan: Login Diperlukan (id: loginModal)
   yang berisi tombol untuk langsung menuju halaman Login.

2. Lapis Kedua: Penguncian Input Jika URL Form Dibuka Langsung di Browser
   Jika pengunjung yang belum login mengetik langsung alamat URL seperti
   http://localhost/PBL-IO_SERVICE/pdln-user.php di browser, halaman form
   tetap bisa dilihat struktur tampilannya.
   Namun begitu halaman selesai dimuat, script.js otomatis mengosongkan dan
   mengunci (disabled) seluruh kotak ketikan, dropdown, area upload file,
   tombol tambah peserta, hingga tombol kirim. Jika bagian mana pun di dalam
   form yang terkunci itu diklik, pop-up loginModal akan langsung muncul.


--------------------------------------------------------------------------------
3.3 Alur Pendaftaran Akun Baru (process/auth-register.php)
--------------------------------------------------------------------------------
Pada halaman registrasi, calon pengguna memilih salah satu dari 2 kategori:

1. Opsi 01 - Internal (Sivitas PNJ: Mahasiswa, Dosen, dan Tendik)
   Calon pengguna memilih dropdown Status Sivitas terlebih dahulu:
   - Jika memilih Mahasiswa Aktif PNJ: muncul form khusus Mahasiswa (NIM,
     Nama, Tempat/Tgl Lahir, Gender, Jurusan, Prodi, Angkatan, Tahun Akademik,
     IPK, Paspor, No HP, Email mahasiswa, dan Alamat).
   - Jika memilih Dosen PNJ: muncul form khusus Dosen (NIP, NIDN, Nama Tanpa
     Gelar, Gelar Depan/Belakang, Jabatan Fungsional, Pangkat/Golongan,
     Jurusan Homebase, Paspor, No HP, Email PNJ, dan Alamat).
   - Jika memilih Tendik PNJ: muncul form khusus Tendik (NIP/NRP, Nama,
     Jabatan Tendik, Unit Kerja/Bagian, Paspor, No HP, Email PNJ, dan Alamat).
   Blok yang tidak dipilih otomatis disembunyikan dan dinonaktifkan (disabled)
   oleh fungsi toggleRegisterPnjRole() supaya tidak ikut ditagih saat submit.

2. Opsi 02 - Eksternal (Mahasiswa Luar Negeri dan Mitra Internasional)
   Menampilkan form pendaftaran tamu internasional (Kategori Pendaftar,
   Full Name, Home University, Country of Origin, Passport Number,
   Phone/WhatsApp, dan Active Email).

Saat tombol Daftar ditekan, PHP menjalankan langkah berikut:
- Mengecek lewat fungsi checkDuplicate() apakah NIM/NIP/Paspor, Username,
  atau Email sudah pernah dipakai akun lain.
- Membuka transaksi database ($koneksiDatabase->beginTransaction()) supaya penyimpanan
  ke 2 tabel berjalan aman.
- Mengenkripsi password dengan password_hash(..., PASSWORD_BCRYPT).
- Menyimpan akun ke tabel induk users dan mengambil id_user baru, lalu
  menyimpan detail biodatanya ke tabel mahasiswa, civitas, atau mahasiswa_luar.
- Menyimpan perubahan ($koneksiDatabase->commit()), langsung mengaktifkan session login
  pengguna, dan mengarahkan ke halaman Portal Profil (profil-user/index.php).


--------------------------------------------------------------------------------
3.4 Alur Login dan Pengelolaan Session (process/auth-login.php)
--------------------------------------------------------------------------------
1. Pengguna dapat login menggunakan salah satu dari 5 identitas yang mereka
   ingat: Email, Username, NIM, NIP, atau Nomor Paspor, ditambah Kata Sandi.
2. Query SQL di process/auth-login.php menggabungkan tabel users dengan tabel
   mahasiswa, civitas, dan mahasiswa_luar menggunakan LEFT JOIN, lalu
   mencocokkan kata sandi dengan fungsi password_verify().
3. Jika cocok, fungsi getFreshUserProfile() dari process/get-profil.php
   dipanggil untuk menarik seluruh biodata lengkap user dan menyimpannya
   ke dalam $_SESSION.
4. Tersedia juga kotak Login dengan SSO PNJ sebagai visualisasi antarmuka
   (tanpa sesi dummy) sambil menunggu penyambungan resmi ke server pusat
   UPT TIK PNJ.


--------------------------------------------------------------------------------
3.5 Alur Auto-Fill Biodata, Progress Bar (0% - 100%), dan Pembatasan Role
--------------------------------------------------------------------------------
Setelah login, sistem mengatur hak akses form layanan berdasarkan role:
- Role mahasiswa : Dapat membuka dan mengisi Form Outbound maupun Form PDLN.
- Role sivitas   : Khusus menggunakan Form PDLN (jika mengklik Outbound, akan
                   muncul pesan pemberitahuan bahwa Outbound khusus mahasiswa).
- Role eksternal : Khusus menggunakan Form Inbound.

Saat pengguna membuka form layanan yang sesuai:
1. Fitur Auto-Fill Biodata Otomatis:
   Seluruh kolom identitas di Bagian 01 langsung terisi otomatis dari biodata
   profil user yang sedang login. Nilai auto-fill ini juga disimpan ke memori
   defaultValue pada masing-masing kotak input. Tujuannya adalah supaya ketika
   user menekan tombol BATAL (Reset Form), hanya isian kegiatan dan file upload
   yang dikosongkan, sedangkan biodata diri user tetap utuh dan tidak hilang.

2. Fitur Progress Bar Otomatis (0% sampai 100%):
   Di bagian atas form terdapat indikator batang progres. Setiap kali user
   mengetik atau mengunggah file, fungsi updateProgress() menghitung:
   (Jumlah kolom wajib aktif yang sudah terisi valid / Total kolom wajib aktif)
   dikali 100%. Saat seluruh kolom dan dokumen wajib lengkap, batang progres
   mencapai 100% dan berubah warna menjadi kuning.


--------------------------------------------------------------------------------
3.6 Alur Lengkap Pengisian dan Pemantauan pada Modul PDLN (pdln-user.php)
--------------------------------------------------------------------------------
Halaman PDLN memiliki sub-navbar dengan 4 tampilan layar utama ditambah menu
pintasan Paspor dan Exit Permit (process/pdln-paspor-submit.php) di samping
Laporan Kegiatan:

1. Layar Dashboard PDLN (id: psub-dash)
   Menampilkan 3 kartu aksi cepat, 3 kotak statistik KPI (Total SP Setneg,
   Total Paspor Dinas, Total Laporan), Grafik Donut SVG Distribusi Status,
   Peringkat 5 Negara Tujuan Teratas, Highlight Bulan Ini, serta akordeon
   Panduan 4 Langkah dan daftar 10 Template Dokumen Resmi PDLN.

2. Layar Input Pengajuan PDLN (id: psub-input / form id: f-pdln)
   Terdiri atas 4 bagian berurutan:

   a. Bagian 01 - Identitas Pemohon:
      Menampilkan blok identitas Mahasiswa PNJ atau blok identitas Sivitas
      (Dosen dan Tendik) secara otomatis sesuai akun yang sedang login.

   b. Bagian 02 - Detail Kegiatan Luar Negeri:
      Mengisi Nama Kegiatan, Jenis Kegiatan, Negara Tujuan, Institusi Tujuan,
      Tanggal Berangkat, Tanggal Pulang (otomatis dikunci tidak boleh lebih
      awal dari Tanggal Berangkat), dan Sumber Dana/Pembiayaan.

   c. Bagian 03 - Upload Dokumen PDLN (12 Kotak Drag and Drop, Maks 5 MB):
      - Dokumen 01 : TOR Kegiatan (Wajib diisi + Tombol Template)
      - Dokumen 02 : Memo Persetujuan (Tombol Template)
      - Dokumen 03 : Surat Tugas (Wajib diisi + Tombol Template)
      - Dokumen 04 : Undangan (Wajib diisi + Tombol Template)
      - Dokumen 05 : Jadwal Kegiatan (Wajib diisi + Tombol Template)
      - Dokumen 06 : Surat Persetujuan Setneg (Wajib diisi + Tombol Template)
      - Dokumen 07 : Surat Keterangan Relevansi (Wajib diisi + Tombol Template)
      - Dokumen 08 : Surat Pernyataan Pembiayaan (Wajib diisi + Tombol Template)
      - Dokumen 09 : Draft MoU / MoA (Badge OPSIONAL + Tombol Template)
      - Dokumen 10 : Brosur (Badge OPSIONAL)
      - Dokumen 11 : Bukti Registrasi (Badge OPSIONAL)
      - Dokumen 12 : Clearance Letter (Badge JIKA ADA)

   d. Bagian 04 - Data Peserta Kegiatan Dinamis (id: pl-pdln):
      Secara bawaan menampilkan kartu Peserta 1 yang berisi 10 isian:
      - Nama Lengkap dan Gelar (Wajib)
      - NIP, diisi tanda strip (-) jika PPPK/Non PNS (Wajib)
      - NIK 16 digit (Wajib)
      - Nomor Paspor (Wajib)
      - Jenis Jabatan: Dosen, Tenaga Kependidikan, Pimpinan, Mahasiswa (Wajib)
      - Nama Jabatan sesuai yang tertera dalam surat (Wajib)
      - Email Peserta (Wajib)
      - Nomor Telepon (Wajib)
      - Kotak Upload KTP (PDF/JPG/PNG maks 5 MB)
      - Kotak Upload Paspor (PDF/JPG/PNG maks 5 MB)

      Di bawah kartu Peserta 1 terdapat baris APAKAH ADA PESERTA LAINNYA?
      beserta tombol + TAMBAH PESERTA (id: add-pdln). Saat tombol tersebut
      diklik, JavaScript akan menambahkan kartu Peserta 2, Peserta 3, dst.
      hingga maksimal 10 peserta lengkap dengan tombol Hapus di tiap kartu
      tambahan, mengurutkan nomor peserta secara otomatis, dan memperbarui
      persentase progress bar form.

3. Layar Tabel Progress PDLN (id: psub-progress)
   Menampilkan daftar pengajuan PDLN dengan tahapan progres kelipatan 20%:
   - Tahap Awal : Baru Diajukan (0%)
   - Tahap 1    : Verifikasi Dokumen oleh KUI (20%)
   - Tahap 2    : Proses Pimpinan PNJ (40%)
   - Tahap 3    : Menunggu Setneg (60%)
   - Tahap 4    : Penerbitan Izin (80%)
   - Selesai    : Disetujui / SP Terbit (100%) -> memunculkan tombol Isi Laporan
   - Dikembalikan: Ditolak (berwarna merah beserta catatan perbaikan dari admin)

4. Layar Form Laporan Kegiatan PDLN (id: psub-laporan)
   Digunakan untuk mengunggah laporan hasil kegiatan, foto dokumentasi, dan
   sertifikat setelah kegiatan PDLN yang disetujui selesai dilaksanakan.



================================================================================
BAGIAN 4 — ALUR PANEL ADMIN KUI, SPLIT PREVIEW, DAN SURAT RESMI BER-TTD
================================================================================

1. Autentikasi dan Proteksi Panel Admin
   - Petugas KUI masuk melalui page-admin/login.php yang hanya menampilkan dua
     kolom input, yaitu Email dan Kata Sandi.
   - Verifikasi dilakukan langsung ke tabel admin PostgreSQL menggunakan
     email_admin (kolom username telah dihapus) dan password_verify (Bcrypt),
     dengan dukungan auto-upgrade Bcrypt untuk akun yang ditambahkan manual
     melalui pgAdmin/phpPgAdmin.
   - Seluruh halaman admin lain terlindungi penjaga sesi pada file
     includes/admin-header.php sehingga tidak dapat dibuka tanpa login admin.

2. Pemantauan Pengajuan Outbound dan Inbound (Data Riil PostgreSQL)
   - Halaman page-admin/outbound.php dan page-admin/inbound.php menarik data
     pengajuan riil dari PostgreSQL tanpa data dummy, lengkap dengan filter
     kategori dinamis.
   - Tombol Periksa pada kolom Aksi mengarahkan petugas ke halaman pratinjau
     dua kolom di page-admin/preview-surat.php.

3. Split Preview Admin (Read-Only) dan Pengunggahan Surat Resmi Ber-TTD
   - Baris atas menyediakan tombol Download Draf PDF, Preview Draf, dan
     Download Word (.docx) agar petugas dapat mencetak draf untuk dimintakan
     tanda tangan pimpinan KUI/PNJ.
   - Kolom kiri menampilkan seluruh data formulir pemohon secara baca saja
     (read-only, tanpa tombol edit atau submit) beserta daftar berkas lampiran.
   - Kolom kanan menampilkan pratinjau PDF di dalam iframe, dengan tombol pindah
     tampilan antara Surat Resmi dan Draf Awal setelah surat resmi diunggah.
   - Panel Unggah Surat Resmi di bagian bawah memungkinkan admin mengunggah
     file PDF hasil tanda tangan pimpinan (maksimal 10 MB, validasi %PDF),
     memilih status pengajuan, dan menulis catatan opsional melalui file
     process/admin-upload-surat.php ke kolom file_surat_resmi (Outbound) atau
     file_loa_resmi (Inbound).

4. Penerimaan Surat Resmi di Sisi Pemohon
   - Pada profil-user/pengajuan.php (Tab Riwayat Pengajuan), lencana status
     hijau, catatan admin KUI, serta tombol Unduh Surat Resmi (TTD) dan Lihat
     Resmi muncul secara otomatis setelah admin mengunggah surat resmi.
   - Pada preview-surat.php milik pemohon, spanduk hijau Surat Resmi Telah
     Terbit beserta tombol unduh dan pratinjau PDF resmi tampil di bagian atas.


================================================================================
BAGIAN 5 — PENGAMANAN HOSTING (.HTACCESS) DAN KOMPATIBILITAS POSTGRESQL
================================================================================

1. Pengamanan Direktori di Hosting
   - Dipasang .htaccess pada root, config/, includes/, template/, vendor/, dan
     uploads/ untuk mematikan directory listing, memblokir akses HTTP langsung
     ke folder sensitif, dan mencegah eksekusi skrip PHP di folder uploads/.

2. Kompatibilitas Transaksi PostgreSQL Hosting
   - Fungsi ensureProfilSchema() pada process/get-profil.php dan
     ensurePdlnSchema() pada process/pdln-statistik.php dilindungi pengecekan
     inTransaction() agar perintah ALTER TABLE tidak pernah dijalankan di dalam
     transaksi aktif (mencegah pembatalan transaksi saat user database hosting
     bukan pemilik tabel).


================================================================================
BAGIAN 6 — PEMBARUAN TERKINI (ADMIN PDLN, NOTIFIKASI 2-ARAH, DAN BERSIH DUMMY)
================================================================================

1. Detail Verifikasi PDLN Admin (page-admin/pdln-detail.php & process/admin-pdln-update.php)
   - Tabel Outbound, Inbound, dan PDLN pada panel admin diseragamkan lebarnya
     (1380px) tanpa scroll horizontal.
   - Tombol Periksa pada page-admin/pdln.php mengarah ke page-admin/pdln-detail.php
     untuk memeriksa identitas, daftar peserta, 12 berkas syarat, paspor dinas,
     dan laporan kegiatan, serta panel pembaruan tahap progres (0%-100%),
     Wajib Paspor Dinas, dan unggah PDF SP Setneg Final.

2. Menu Paspor dan Exit Permit di Sub-Navbar PDLN (pdln-user.php)
   - Ditambahkan menu Paspor dan Exit Permit di samping Laporan Kegiatan yang
     terkunci otomatis untuk user belum login / role tidak berhak, serta
     catatan ketentuan pengisian di process/pdln-paspor-submit.php (dapat diisi
     setelah memilih Ya pada pengajuan awal dan surat Setneg diterbitkan admin).

3. Notifikasi dan Broadcast 2-Arah Riil (Admin ke User)
   - Admin mengirim pengumuman dari page-admin/notifikasi.php ke tabel
     notifikasi PostgreSQL, dan pengguna langsung menerimanya pada tab 03 Pusat
     Notifikasi (profil-user/notifikasi.php) serta pintasan 03 Notifikasi di
     sidebar kanan (includes/header.php).

4. Pembersihan Data Dummy, File Tidak Terpakai, dan Bahasa ID/EN Penuh
   - Seluruh halaman admin (akun, profil, notifikasi, sidebar) dan login SSO
     user sudah bebas dari data dummy.
   - 6 file PHP tidak terpakai telah dihapus sehingga total tersisa 47 file PHP
     aktif di luar vendor/, dengan dukungan penuh terjemahan bahasa ID dan EN.

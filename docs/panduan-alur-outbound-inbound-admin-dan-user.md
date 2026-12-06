================================================================================
PANDUAN ALUR PENGAJUAN OUTBOUND DAN INBOUND (USER KE ADMIN HINGGA SURAT RESMI)
================================================================================

Dokumen ini menjelaskan secara lengkap alur proses layanan Outbound dan Inbound
pada proyek PBL-IO_SERVICE, mulai dari saat pemohon mengirim formulir pengajuan,
masuknya data riil ke panel administrator KUI, pemeriksaan berkas pada halaman
pratinjau dua kolom (split preview) untuk pengesahan tanda tangan pimpinan,
pengunggahan surat resmi oleh admin, hingga penerimaan dan pengunduhan hasil
akhir di sisi pemohon.


================================================================================
BAGIAN 1 — GAMBARAN UMUM ALUR PROSES (HULU KE HILIR)
================================================================================

Layanan Outbound (untuk mahasiswa dan sivitas PNJ yang akan ke luar negeri)
serta Inbound (untuk mahasiswa asing dan tamu luar negeri yang datang ke PNJ)
berfungsi menghasilkan surat pengantar, surat rekomendasi, dan surat izin
belajar resmi dari Kantor Urusan Internasional (KUI) PNJ.

Secara ringkas, perjalanan satu pengajuan dari awal sampai selesai melewati
lima tahap berikut:

1. Pemohon mengisi formulir Outbound atau Inbound lalu mengirim pengajuan.
   Sistem menyimpan data ke PostgreSQL dan menghasilkan draf surat Word (.docx)
   serta draf PDF secara otomatis.

2. Pengajuan tersebut langsung muncul di tabel menu Outbound atau Inbound pada
   Panel Administrator KUI (menarik data riil dari PostgreSQL, bukan dummy).

3. Admin KUI mengklik tombol Periksa untuk membuka halaman Split Preview Admin
   yang bersifat baca saja (read-only), memantau data dan lampiran pemohon,
   lalu mengunduh draf PDF atau Word (.docx) untuk diproses dan dimintakan
   tanda tangan serta cap resmi pimpinan KUI / PNJ.

4. Setelah surat resmi selesai ditandatangani oleh pimpinan dan disimpan dalam
   format PDF, admin mengunggah berkas PDF surat resmi tersebut pada panel
   Unggah Surat Resmi di bagian bawah halaman Split Preview Admin.

5. Begitu admin menyimpan pengesahan, pemohon langsung menerima hasil surat
   resmi yang sudah ditandatangani pada halaman Profil (tab Riwayat Pengajuan)
   maupun halaman Preview Surat User, lengkap dengan status hijau, catatan
   admin, serta tombol unduh PDF resmi.


================================================================================
BAGIAN 2 — TAHAP 1: PENGAJUAN DAN PEMBUATAN DRAF OLEH PEMOHON (USER)
================================================================================

File yang terlibat:
- outbound-user.php (formulir pengajuan Outbound)
- inbound-user.php (formulir pengajuan Inbound)
- process/generate-surat.php (penyimpanan database dan pembuatan draf surat)
- preview-surat.php (halaman pratinjau dan perbaikan draf milik pemohon)

Alur kerja di tahap ini:

1. Pemohon masuk ke akunnya terlebih dahulu. Data biodata utama (nama lengkap,
   NIM atau nomor paspor, jurusan, program studi, email, nomor HP, dan lainnya)
   otomatis terisi ke dalam formulir dari tabel profil di PostgreSQL.

2. Pemohon melengkapi data kegiatan/program, memilih jenis layanan surat yang
   dibutuhkan, dan mengunggah berkas syarat pendukung (seperti KTM/KTP, surat
   pengantar jurusan, LoA, transkrip, scan paspor, proposal/ToR, atau CV).

3. Saat tombol kirim pengajuan ditekan, process/generate-surat.php menjalankan
   langkah berikut:
   - Menyimpan data utama ke tabel outbound atau inbound, termasuk seluruh
     isian formulir dalam format JSONB pada kolom data_form.
   - Menyimpan lokasi berkas lampiran syarat ke tabel dokumen_outbound atau
     dokumen_inbound.
   - Mengisi template surat Word (.docx) dari folder template/ menggunakan
     library PhpWord lalu mengonversinya menjadi berkas draf PDF.
   - Mencatat lokasi kedua berkas ke kolom file_docx dan file_pdf.

4. Pemohon langsung diarahkan ke preview-surat.php untuk mengecek draf surat.
   - Kolom kiri menampilkan formulir isian yang masih dapat diperbaiki apabila
     pemohon menemukan salah ketik (typo). Saat tombol Simpan Surat ditekan,
     sistem memperbarui baris data yang sama tanpa membuat pengajuan ganda.
   - Kolom kanan menampilkan pratinjau PDF draf surat.
   - Selama admin belum mengunggah surat resmi ber-TTD, pada Riwayat Pengajuan
     di profil user tidak ditampilkan lencana status menunggu agar tampilan
     tetap bersih.


================================================================================
BAGIAN 3 — TAHAP 2: DATA PENGAJUAN MASUK KE PANEL ADMIN KUI
================================================================================

File yang terlibat:
- page-admin/login.php (halaman masuk khusus administrator)
- page-admin/index.php (pengarah awal folder admin)
- includes/admin-header.php (penjaga sesi login admin di semua halaman admin)
- page-admin/outbound.php (daftar pengajuan Outbound riil)
- page-admin/inbound.php (daftar pengajuan Inbound riil)

Alur kerja di tahap ini:

1. Seluruh halaman di dalam folder page-admin/ dilindungi oleh penjaga sesi
   pada includes/admin-header.php. Petugas KUI wajib masuk terlebih dahulu
   melalui page-admin/login.php yang memiliki dua kolom input sederhana, yaitu
   Email dan Kata Sandi.

2. Proses verifikasi login admin membaca tabel admin di PostgreSQL berdasarkan
   kolom email_admin (kolom username sudah dihapus agar login murni memakai
   email dan kata sandi). Password diverifikasi menggunakan password_verify
   (Bcrypt), dan jika ada akun admin baru yang dimasukkan manual dengan teks
   biasa di pgAdmin/phpPgAdmin, sistem otomatis mengenkripsinya ke Bcrypt
   pada saat login pertama berhasil.

3. Setelah masuk ke panel admin, petugas membuka menu Outbound atau Inbound:
   - page-admin/outbound.php menarik data riil dari tabel outbound yang
     digabungkan (LEFT JOIN) dengan tabel mahasiswa dan users, diurutkan dari
     pengajuan terbaru.
   - page-admin/inbound.php menarik data riil dari tabel inbound yang
     digabungkan (LEFT JOIN) dengan tabel mahasiswa_luar dan users, diurutkan
     dari pengajuan terbaru.
   - Kedua halaman dilengkapi filter kategori dengan hitungan jumlah data
     dinamis, tanpa data contoh (dummy).
   - Pada kolom paling kanan (Aksi), setiap baris memiliki tombol Periksa yang
     mengarah ke page-admin/preview-surat.php dengan membawa parameter tipe
     (outbound atau inbound) dan ID pengajuan.


================================================================================
BAGIAN 4 — TAHAP 3: PEMERIKSAAN DI SPLIT PREVIEW ADMIN DAN UNDUH DRAF TTD
================================================================================

File yang terlibat:
- page-admin/preview-surat.php (halaman split preview read-only untuk admin)
- config/docx-templates.php (peta label dan susunan kolom formulir surat)
- assets/admin.css (pengaturan tampilan split preview dan panel pengesahan)

Alur kerja di tahap ini:

1. Saat admin mengklik tombol Periksa, halaman page-admin/preview-surat.php
   memvalidasi parameter URL (type dan id), lalu menarik rincian pengajuan,
   biodata pemohon, serta berkas lampiran dari PostgreSQL.

2. Susunan tampilan halaman dibagi agar admin dapat memantau secara nyaman
   tanpa risiko mengubah data asli milik pemohon:
   - Baris Aksi Bagian Atas: Menyediakan tombol Download Draf PDF, Preview
     Draf di tab baru, dan Download Word (.docx). Admin menggunakan tombol ini
     untuk mengambil draf surat yang siap dicetak dan diajukan tanda tangan
     serta cap resmi kepada pimpinan KUI atau PNJ.
   - Kolom Kiri (42 persen — Mode Baca Saja / Read-Only): Menampilkan seluruh
     isian formulir pemohon berdasarkan peta kolom config/docx-templates.php
     dan isi JSONB data_form. Semua kotak input bersifat terkunci (readonly
     dan disabled) serta tidak memiliki tombol ubah atau submit data pemohon.
     Di bagian bawah kolom kiri juga tampil daftar Berkas Lampiran Pemohon
     lengkap dengan tombol Lihat untuk memeriksa dokumen pendukung.
   - Kolom Kanan (58 persen — Pratinjau PDF Sticky): Menampilkan pratinjau
     dokumen PDF langsung di dalam bingkai iframe beserta tombol Buka PDF
     Penuh di tab baru.


================================================================================
BAGIAN 5 — TAHAP 4: ADMIN MENGUNGGAH SURAT RESMI YANG SUDAH DITANDATANGANI
================================================================================

File yang terlibat:
- page-admin/preview-surat.php (panel Unggah Surat Resmi di bagian bawah)
- process/admin-upload-surat.php (pemroses unggah PDF resmi dan update DB)

Alur kerja di tahap ini:

1. Setelah draf surat selesai ditandatangani dan disahkan oleh pimpinan, admin
   menyimpan hasil scan atau dokumen resminya dalam format PDF.

2. Pada bagian bawah halaman page-admin/preview-surat.php (tepat di bawah area
   Data Pemohon dan Pratinjau PDF), admin membuka panel Unggah Surat Resmi
   (Sudah Ditandatangani KUI) yang disusun mengalir ke bawah:
   - Kotak unggah file (dropzone) berukuran besar di tengah untuk memilih file
     PDF surat resmi (maksimal 10 MB). Nama dan ukuran file langsung muncul
     otomatis saat dipilih.
   - Pilihan Status Pengajuan (otomatis mengarah ke Disetujui - Surat Resmi
     Terbit saat mengunggah file resmi, atau bisa dipilih status lain seperti
     Menunggu TTD Pimpinan / Perlu Revisi).
   - Kolom Catatan Admin (opsional) berbentuk textarea untuk menuliskan pesan
     tambahan bagi pemohon.
   - Tombol Simpan dan Kirim ke Pemohon.

3. Saat tombol ditekan, process/admin-upload-surat.php memproses permintaan:
   - Memastikan sesi login admin masih aktif dan valid.
   - Memvalidasi berkas: ekstensi wajib .pdf, ukuran maksimal 10 MB, dan
     memeriksa empat karakter biner awal %PDF untuk memastikan file benar-benar
     dokumen PDF yang sah.
   - Membuat folder penyimpanan otomatis jika belum ada, lalu menyimpan berkas
     ke uploads/outbound/resmi/ atau uploads/inbound/resmi/ dengan penamaan
     unik berdasarkan tipe, ID pengajuan, dan waktu unggah.
   - Memperbarui database PostgreSQL tanpa perlu menambah kolom baru:
     a. Modul Outbound memperbarui kolom file_surat_resmi, status_outbound,
        catatan_admin, verified_by_admin, dan progress (100 persen jika terbit).
     b. Modul Inbound memperbarui kolom file_loa_resmi, status_inbound,
        catatan_admin, verified_by_admin, dan progress (100 persen jika terbit).
   - Jika admin hanya memperbarui status atau catatan tanpa memilih file baru,
     file surat resmi yang pernah diunggah sebelumnya tetap dipertahankan.

4. Admin dikembalikan ke halaman page-admin/preview-surat.php dengan pesan
   sukses. Pada pratinjau kanan langsung tampil tombol pindah tampilan antara
   Surat Resmi (sudah TTD) dan Draf Awal.


================================================================================
BAGIAN 6 — TAHAP 5: PEMOHON MENERIMA DAN MENGUNDUH SURAT RESMI BER-TTD
================================================================================

File yang terlibat:
- profil-user/index.php (penarik data riwayat beserta kolom surat resmi)
- profil-user/pengajuan.php (tampilan kartu Riwayat Pengajuan pemohon)
- preview-surat.php (halaman pratinjau surat milik pemohon)

Alur kerja di tahap ini:

1. Di Halaman Profil pada Tab Riwayat Pengajuan (profil-user/pengajuan.php):
   - profil-user/index.php mengambil kolom file_surat_resmi (Outbound),
     file_loa_resmi (Inbound), dan catatan_admin dari PostgreSQL.
   - profil-user/pengajuan.php memeriksa keberadaan fisik berkas surat resmi
     di server menggunakan file_exists.
   - Jika surat resmi sudah diunggah oleh admin, pada kartu pengajuan pemohon
     otomatis muncul:
     a. Lencana status berwarna hijau (Disetujui - Surat Resmi Terbit) di
        sebelah kotak kategori OUTBOUND atau INBOUND.
     b. Kotak Catatan Admin KUI (apabila admin menuliskan catatan).
     c. Tombol utama Unduh Surat Resmi (TTD) dan tombol Lihat Resmi di tab baru.

2. Di Halaman Pratinjau Surat User (preview-surat.php):
   - Saat pemohon membuka kembali halaman pratinjau pengajuannya, sistem
     mendeteksi keberadaan file_surat_resmi atau file_loa_resmi.
   - Di bagian paling atas halaman langsung muncul spanduk hijau bertuliskan
     Surat Resmi (Sudah Ditandatangani KUI) Telah Terbit beserta catatan admin
     serta tombol Unduh Surat Resmi (PDF) dan Lihat Surat Resmi.

3. Pemohon tinggal mengunduh berkas PDF resmi tersebut dan langsung dapat
   menggunakannya untuk keperluan resmi di kedutaan (visa), kantor imigrasi
   (paspor), universitas mitra luar negeri, atau pengurusan izin belajar.

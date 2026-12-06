================================================================================
PANDUAN PERSIAPAN PRESENTASI TEKNIS — I/O SERVICE PORTAL (KUI PNJ)
================================================================================

Dokumen ini disusun khusus untuk membantu seluruh anggota kelompok menyiapkan
slide presentasi teknis sesuai 4 poin wajib yang diminta dosen, lengkap dengan
penjelasan logika kode, query PostgreSQL, evaluasi kelemahan, serta daftar
pertanyaan yang sering ditanyakan saat sesi tanya jawab.


================================================================================
SLIDE 1 — PEMBUKAAN & GAMBARAN UMUM PROYEK
================================================================================

Poin yang disampaikan:
- Nama proyek: Portal I/O Service — Kantor Urusan Internasional (KUI) PNJ.
- Masalah yang diselesaikan: Pengurusan surat Outbound, Inbound, dan PDLN
  sebelumnya manual, rawan salah ketik berulang, dan sulit dipantau progresnya.
- Solusi: Web portal satu pintu berbasis role (Mahasiswa, Sivitas, Eksternal,
  dan Admin KUI) yang menyatukan pengajuan, pembuatan draf surat otomatis,
  verifikasi admin, pengunggahan surat resmi ber-TTD, dan notifikasi 2-arah.


================================================================================
SLIDE 2 & 3 — SYSTEM ARCHITECTURE (ARSITEKTUR SISTEM)
================================================================================

Poin yang wajib dijelaskan ke dosen:
1. Pola Arsitektur: Modular PHP Native (Monolith terstruktur per tanggung jawab):
   - Lapisan Tampilan (Presentation): File halaman utama (index.php,
     outbound-user.php, inbound-user.php, pdln-user.php, preview-surat.php,
     profil-user/, dan page-admin/) plus kerangka bersama di includes/.
   - Lapisan Pemrosesan (Business Logic): Seluruh logika validasi, query,
     upload file, dan generate dokumen dipusatkan di folder process/.
   - Lapisan Data (Database & Storage): PostgreSQL (18 tabel relasional +
     kolom JSONB) di config/database.php, template surat di template/, dan
     berkas unggahan di uploads/.

2. Cara Komponen Saling Berkomunikasi:
   - Browser mengirim request HTTP GET/POST atau Fetch API (JSON) ke PHP.
   - includes/header.php dan includes/footer.php menjadi jembatan antara PHP
     Session di server dan JavaScript di browser (window.AUTH_STATE,
     window.PHP_SESSION_USER) untuk fitur Auto-Fill dan penguncian akses role.
   - includes/admin-header.php menjadi Session Guard yang otomatis menolak
     akses ke seluruh halaman page-admin/ jika belum login sebagai admin.
   - Proteksi server diperkuat dengan file .htaccess di root, config/,
     includes/, template/, vendor/, dan uploads/ (Options -Indexes dan blokir
     eksekusi skrip PHP di folder uploads/).


================================================================================
SLIDE 4 — TECHNOLOGY STACK & ALASAN PEMILIHANNYA
================================================================================

Dosen pasti bertanya: "Kenapa pilih teknologi ini?" — siapkan jawaban ini:

1. PHP Native (PHP 8.x)
   - Alasan: Ringan, cepat dipelajari seluruh anggota tim, tidak butuh build
     pipeline rumit, dan langsung kompatibel di shared hosting Linux (Anymhost)
     maupun XAMPP lokal.

2. PostgreSQL + PDO (PHP Data Objects)
   - Alasan:
     a. Mendukung Prepared Statements (:id_user, :email) untuk mencegah SQL
        Injection secara total.
     b. Mendukung transaksi (beginTransaction / commit / rollBack) agar proses
        simpan ke banyak tabel (misal users + mahasiswa, atau pdln + sp_setneg)
        bersifat atomik (semua tersimpan atau batal semua jika ada error).
     c. Mendukung tipe data JSONB (kolom data_form dan data_peserta) sehingga
        form yang dinamis (seperti 1 sampai 10 peserta PDLN atau variasi field
        jenis surat) bisa disimpan rapi tanpa membuat puluhan tabel tambahan.

3. HTML5, CSS3, dan Vanilla JavaScript (assets/style.css, admin.css, script.js)
   - Alasan: Bebas ketergantungan framework berat, responsif, mendukung
     terjemahan instan 2 bahasa (ID dan EN), grafik Donut SVG dinamis, dan
     perhitungan progress bar form 0%-100% secara real-time.

4. Composer + Library phpoffice/phpword
   - Alasan: Memungkinkan sistem mengisi placeholder pada template Word (.docx)
     resmi milik KUI PNJ secara otomatis sesuai isian formulir pemohon.


================================================================================
SLIDE 5, 6, 7, 8 — SAMPLE SYSTEM FLOW (BEDAH 1 ALUR LENGKAP)
================================================================================

Rekomendasi alur terbaik untuk dibedah di depan dosen:
ALUR LENGKAP PENGAJUAN OUTBOUND / INBOUND (DARI USER SUBMIT HINGGA SURAT RESMI)

1. Langkah A — Input & Validasi Form (outbound-user.php -> process/generate-surat.php):
   - User login terlebih dahulu; biodata otomatis terisi dari fungsi
     getFreshUserProfile() (LEFT JOIN tabel users, mahasiswa, civitas,
     mahasiswa_luar).
   - Saat form disubmit (POST multipart/form-data), generate-surat.php
     memvalidasi sesi login, jenis layanan sesuai daftar config/docx-templates.php,
     serta ukuran & format file lampiran syarat (maks 5 MB, PDF/JPG/PNG).

2. Langkah B — Query Penyimpanan ke PostgreSQL & Generate Dokumen:
   - Data utama disimpan ke tabel outbound (atau inbound) dengan status awal
     Tahap 1 - Baru Masuk, seluruh isian form dienkode menjadi JSON ke kolom
     data_form (JSONB), dan file lampiran disimpan ke dokumen_outbound.
   - Menggunakan PhpWord TemplateProcessor, placeholder pada template .docx
     diisi otomatis, disimpan ke uploads/outbound/, lalu dikonversi ke PDF.
   - User diarahkan ke preview-surat.php?type=outbound&id=<id> untuk mengecek
     draf. Jika ada typo dan user klik Simpan Surat, sistem menjalankan UPDATE
     pada id_outbound yang sama (tidak membuat baris ganda).

3. Langkah C — Penarikan & Penampilan Data di Panel Admin:
   - Admin login di page-admin/login.php (verifikasi email_admin dan
     password_verify Bcrypt pada tabel admin).
   - page-admin/outbound.php menarik data riil dengan query LEFT JOIN antara
     outbound, mahasiswa, dan users, diurutkan dari tgl_pengajuan terbaru.
   - Admin klik Periksa -> membuka page-admin/preview-surat.php (Read-Only)
     untuk memantau data & berkas lampiran, lalu mengunduh draf PDF/DOCX guna
     dimintakan tanda tangan pimpinan KUI/PNJ.

4. Langkah D — Upload Surat Resmi Ber-TTD & Penerimaan di Sisi User:
   - Setelah ditandatangani pimpinan, admin mengunggah PDF resmi di panel bawah
     page-admin/preview-surat.php -> diproses oleh process/admin-upload-surat.php.
   - Server memvalidasi sesi admin, ekstensi .pdf, ukuran maks 10 MB, dan 4 byte
     awal biner %PDF (anti file palsu), menyimpan ke uploads/outbound/resmi/,
     lalu meng-UPDATE kolom file_surat_resmi, status_outbound, catatan_admin,
     verified_by_admin, dan progress = 100.
   - Di sisi user (profil-user/pengajuan.php dan preview-surat.php), sistem
     mengecek file_exists() pada kolom file_surat_resmi; begitu ada, otomatis
     muncul status hijau, catatan admin, dan tombol Unduh Surat Resmi (TTD).


================================================================================
SLIDE 9 & 10 — CODE EVALUATION & FUTURE DEVELOPMENT
================================================================================

Evaluasi Kelemahan Implementasi Saat Ini (Jujur & Teknis — Nilai Plus Besar):
1. Integrasi SSO PNJ Belum Aktif ke Server Pusat:
   - Saat ini kotak Login dengan SSO PNJ baru berupa visualisasi antarmuka
     karena membutuhkan pendaftaran Client ID, Client Secret, dan Redirect URL
     resmi ke UPT TIK PNJ.
2. Konversi .docx ke .pdf Bergantung pada Microsoft Word / LibreOffice:
   - Berjalan penuh di lokal Windows, tetapi pada shared hosting Linux
     (Anymhost) yang tidak memiliki Microsoft Word/LibreOffice, file .docx
     tetap terbuat sementara pratinjau PDF belum terkonversi otomatis.
3. Pengiriman Email Otomatis (SMTP):
   - Mesin SMTP (config/mail.php dan process/kirim-email-surat.php) sudah siap,
     tetapi belum diisi kredensial email resmi KUI PNJ.
4. Validasi CSRF Token Global:
   - Form sudah terlindungi oleh session guard dan Prepared Statement, tetapi
     penambahan CSRF token terpusat di setiap form POST akan meningkatkan
     keamanan lebih jauh.

Rencana Pengembangan ke Depan (Future Development):
1. Menyambungkan SSO PNJ resmi menggunakan protokol OAuth 2.0 / OpenID Connect
   atau CAS bersama UPT TIK PNJ.
2. Menyediakan server/VPS dengan LibreOffice Headless (atau integrasi Dompdf)
   agar konversi PDF draf berjalan 100 persen otomatis di server produksi.
3. Mengaktifkan notifikasi email otomatis SMTP setiap kali status pengajuan
   berubah atau surat resmi ber-TTD terbit.
4. Menambahkan fitur tanda tangan elektronik (TTE / QR Code verifikasi keaslian
   surat) serta audit log aktivitas admin.


================================================================================
BONUS — CONTOH PERTANYAAN DOSEN & JAWABAN SINGKAT UNTUK SEMUA ANGGOTA TIM
================================================================================

1. "Kenapa tabel pengguna dipisah jadi users, mahasiswa, civitas, dan mahasiswa_luar?"
   Jawab: Supaya normalisasi database rapi. Data login umum (email, password,
   role) cukup di tabel induk users, sedangkan atribut spesifik yang berbeda
   tiap role (NIM/IPK untuk mahasiswa, NIP/NIDN/gelar untuk dosen, paspor/negara
   asal untuk tamu asing) disimpan di tabel anak masing-masing tanpa banyak
   kolom NULL.

2. "Bagaimana cara kalian mencegah SQL Injection dan akses ilegal antar user?"
   Jawab: Semua query memakai PDO Prepared Statements (:param), password di-hash
   dengan Bcrypt (password_hash & password_verify), pengecekan Anti-IDOR pada
   preview-surat.php & pdln-paspor-submit.php (memastikan dokumen milik id_user
   yang sedang login), serta Session Guard di includes/admin-header.php.

3. "Bagaimana cara memastikan file PDF yang diunggah admin benar-benar PDF?"
   Jawab: Di process/admin-upload-surat.php dan process/admin-pdln-update.php,
   selain cek ekstensi .pdf dan batas 10 MB, PHP membaca 4 byte awal isi file
   menggunakan fread($handle, 4) dan memastikan nilainya persis "%PDF", ditambah
   uploads/.htaccess yang memblokir eksekusi file PHP di folder uploads/.

4. "Masalah apa yang sempat ditemui saat deploy ke hosting PostgreSQL Anymhost?"
   Jawab: Ada 2 hal nyata: (a) perbedaan owner tabel di PostgreSQL membuat user
   website sempat terkena permission denied sebelum diberi GRANT ALL PRIVILEGES,
   dan (b) perintah ALTER TABLE otomatis di dalam beginTransaction() membatalkan
   transaksi registrasi — kami selesaikan dengan mengecek inTransaction() agar
   DDL tidak pernah berjalan di dalam transaksi aktif.

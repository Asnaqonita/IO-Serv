<div align="center">

# Portal I/O Service

**Portal Layanan Satu Pintu Mobilitas Internasional & Administrasi Dokumen — Kantor Urusan Internasional (KUI) Politeknik Negeri Jakarta.**

<p>
  <img src="https://img.shields.io/badge/PHP-8.x_Native-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.x">
  <img src="https://img.shields.io/badge/PostgreSQL-10%2B_PDO-336791?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostgreSQL">
  <img src="https://img.shields.io/badge/PhpWord-DOCX_Engine-2B579A?style=for-the-badge&logo=microsoftword&logoColor=white" alt="PhpWord">
  <img src="https://img.shields.io/badge/Frontend-HTML5_%7C_CSS3_%7C_JS-0F5C5C?style=for-the-badge&logo=javascript&logoColor=white" alt="Frontend">
  <img src="https://img.shields.io/badge/Dwibahasa-ID_%2F_EN-D9A91F?style=for-the-badge" alt="ID / EN">
</p>

<p>
  <a href="https://io-service-1.tipnj25.web.id">
    <img src="https://img.shields.io/badge/LIVE_DEMO-PORTAL_USER-0F5C5C?style=for-the-badge&logo=googlechrome&logoColor=white" alt="Live Portal User">
  </a>
  <a href="https://io-service-1.tipnj25.web.id/page-admin/">
    <img src="https://img.shields.io/badge/LIVE_DEMO-PANEL_ADMIN-1B3A4B?style=for-the-badge&logo=shield&logoColor=white" alt="Live Panel Admin">
  </a>
  <a href="docs/alur-lengkap-proyek.md">
    <img src="https://img.shields.io/badge/DOKUMENTASI-ALUR_SISTEM-475569?style=for-the-badge&logo=readthedocs&logoColor=white" alt="Dokumentasi Sistem">
  </a>
</p>

<sub>Alamat Hosting Aktif: <code>https://io-service-1.tipnj25.web.id</code></sub>

</div>

---

> [!TIP]
> **Alur Layanan Hulu ke Hilir:** Daftar akun satu kali → Biodata profil otomatis mengisi seluruh formulir (*Auto-Fill*) → Kirim pengajuan Outbound/Inbound untuk menghasilkan draf `.docx`/`.pdf` otomatis → Admin KUI memantau lewat Split Preview (*read-only*) dan mengunggah PDF surat resmi yang telah ditandatangani pimpinan → Pemohon langsung mengunduh Surat Resmi ber-TTD dari **Profil → Riwayat Pengajuan**.

---

## Tentang Proyek

**Portal I/O Service** adalah platform web terpadu yang dirancang untuk **Kantor Urusan Internasional (KUI) Politeknik Negeri Jakarta (PNJ)**. Aplikasi ini mendigitalisasi seluruh siklus administrasi mobilitas internasional — menggantikan pengurusan manual dengan pembuatan draf Word/PDF otomatis, pemantauan progres langsung berbasis PostgreSQL, pembatasan hak akses sesuai peran (*role*), serta alur pengesahan dua arah antara pemohon dan petugas KUI.

Sistem ini melayani empat kelompok pengguna dalam satu portal:
- **Mahasiswa PNJ (`mahasiswa`)** — Layanan surat Outbound (Pengantar Visa, Rekomendasi Paspor, Clearance Letter) dan pengajuan PDLN.
- **Sivitas Dosen & Tendik (`sivitas`)** — Pengajuan Perjalanan Dinas Luar Negeri (PDLN), Paspor Dinas & Exit Permit, serta Laporan Kegiatan.
- **Tamu & Mahasiswa Asing (`eksternal`)** — Layanan Inbound (Surat Izin Belajar, Letter of Acceptance / LoA, dan kunjungan mitra internasional).
- **Administrator KUI (`admin`)** — Verifikasi pengajuan riil, unggah surat resmi ber-TTD, penerbitan SP Setneg PDLN, pengelolaan tiket bantuan, serta siaran pengumuman (*broadcast*).

---

## Tampilan Aplikasi (Visual Showcase)

> [!NOTE]
> Simpan screenshot tampilan aplikasi ke dalam folder `docs/screenshots/` sesuai nama file di bawah ini agar seluruh galeri tampilan otomatis muncul rapi di GitHub.

### Sisi Pemohon (User)

<table>
  <tr>
    <td align="center" width="50%">
      <img src="docs/screenshots/user-home.png" width="100%" alt="Beranda & FAQ"><br>
      <b>Beranda, Kartu Layanan &amp; FAQ Terpadu</b><br>
      <sub>Halaman utama berisi galeri kegiatan internasional, 4 langkah alur layanan, akordeon FAQ tetap, formulir tiket bantuan, serta tombol ganti bahasa ID/EN.</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/screenshots/user-preview.png" width="100%" alt="Split Preview User"><br>
      <b>Split Preview &amp; Edit Outbound / Inbound</b><br>
      <sub>Tampilan dua kolom untuk memperbaiki draf dan melihat pratinjau PDF, dilengkapi spanduk hijau unduh Surat Resmi ber-TTD setelah disahkan KUI.</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="docs/screenshots/user-pdln.png" width="100%" alt="Dashboard PDLN"><br>
      <b>Dashboard PDLN, Progress &amp; Paspor/Exit Permit</b><br>
      <sub>Statistik KPI real-time, grafik Donut SVG, formulir 12 dokumen syarat, kartu peserta dinamis (1–10 orang), dan menu Paspor Dinas &amp; Exit Permit.</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/screenshots/user-profil.png" width="100%" alt="Profil & Notifikasi User"><br>
      <b>Portal Akun, Riwayat &amp; Pusat Notifikasi</b><br>
      <sub>Kartu Identitas Virtual KUI, Riwayat Pengajuan dengan tombol unduh PDF resmi ber-TTD, serta notifikasi pengumuman langsung dari Admin KUI.</sub>
    </td>
  </tr>
</table>

### Panel Administrator KUI

<table>
  <tr>
    <td align="center" width="50%">
      <img src="docs/screenshots/admin-dashboard.png" width="100%" alt="Dashboard Admin"><br>
      <b>Dashboard Admin &amp; Statistik Real-Time</b><br>
      <sub>Dilindungi login admin PostgreSQL (Bcrypt) dengan ringkasan KPI Outbound, Inbound, PDLN, akun terdaftar, FAQ tetap, dan tiket terbaru.</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/screenshots/admin-preview.png" width="100%" alt="Split Preview Admin"><br>
      <b>Split Preview Admin &amp; Unggah Surat Resmi</b><br>
      <sub>Pemantauan data &amp; lampiran pemohon secara read-only, unduh draf PDF/Word untuk TTD pimpinan, dan kotak unggah PDF surat resmi ber-TTD.</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="docs/screenshots/admin-pdln.png" width="100%" alt="Verifikasi PDLN Admin"><br>
      <b>Detail Verifikasi PDLN &amp; Upload SP Setneg</b><br>
      <sub>Pemeriksaan 12 berkas syarat, daftar peserta beserta KTP/Paspor, laporan kegiatan, pembaruan tahap progres (0%–100%), dan unggah SP Setneg Final.</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/screenshots/admin-notif.png" width="100%" alt="Broadcast & Akun Admin"><br>
      <b>Broadcast 2-Arah, Data Akun &amp; Tiket</b><br>
      <sub>Pengiriman pengumuman ke target role tertentu di PostgreSQL, daftar akun terdaftar, serta balasan tiket pertanyaan langsung ke email pemohon.</sub>
    </td>
  </tr>
</table>

---

## Fitur Utama

- **Hak Akses Berbasis Role (RBAC) & Auto-Fill Profil** — Struktur tabel pengguna ternormalisasi (`users` + `mahasiswa`, `civitas`, `mahasiswa_luar`) otomatis mengisi formulir layanan dan mengunci modul yang bukan hak aksesnya dengan pop-up modal.
- **Pembuatan Draf Surat `.docx` / `.pdf` Otomatis** — Menggunakan `phpoffice/phpword` (`TemplateProcessor`) untuk mengisi template Word resmi KUI dari data formulir `JSONB` (`data_form`), dengan dukungan edit typo tanpa membuat data ganda.
- **Distribusi Surat Resmi Ber-TTD Hulu ke Hilir** — Admin memeriksa pengajuan Outbound/Inbound pada Split Preview *read-only*, mengunduh draf untuk ditandatangani pimpinan, lalu mengunggah PDF resmi (tervalidasi header `%PDF`, maks. 10 MB) yang langsung muncul di Profil dan halaman Preview pemohon.
- **Pengelolaan Siklus PDLN Lengkap** — Mencakup pengajuan 12 dokumen syarat + hingga 10 peserta dinamis (`JSONB`), tahapan verifikasi kelipatan 20% (`0%`–`100%`), unggah PDF SP Setneg Final, pengajuan Paspor Dinas & Exit Permit, serta Laporan Kegiatan pasca perjalanan.
- **Notifikasi & Broadcast 2-Arah Real-Time** — Pengumuman yang dikirim Admin KUI berdasarkan target peran (`all`, `mahasiswa`, `sivitas`, `eksternal`) langsung tersimpan ke tabel `notifikasi` dan tampil di **03 Pusat Notifikasi** pengguna lengkap dengan status baca/belum dibaca.
- **Dukungan Dwibahasa Penuh (ID ↔ EN)** — Perubahan bahasa Indonesia dan Inggris secara instan di seluruh halaman User maupun Admin, termasuk angka filter dinamis.
- **Pengamanan Hosting Produksi (`.htaccess`)** — Mematikan *directory listing* (`Options -Indexes`), memblokir akses URL langsung ke folder internal (`config/`, `includes/`, `template/`, `vendor/`, `.git`, `.sql`), dan menonaktifkan eksekusi skrip PHP di dalam `uploads/`.

---

## Teknologi yang Digunakan

| Lapisan | Teknologi | Alasan Pemilihan |
|---|---|---|
| **Backend** | PHP Native (PHP 8.x) | Ringan, bebas ketergantungan framework berat, mudah dipahami tim, dan langsung berjalan mulus di XAMPP lokal maupun shared hosting Linux (Anymhost) |
| **Database** | PostgreSQL (`pdo_pgsql`) | Integritas relasional kuat, PDO Prepared Statements (anti SQL Injection), transaksi ACID, serta tipe data `JSONB` untuk form dan daftar peserta dinamis |
| **Frontend** | HTML5, CSS3, Vanilla JavaScript | Performa ringan, desain responsif dengan tabel lebar seragam, progress bar langsung, grafik Donut SVG, dan terjemahan ID/EN instan |
| **Mesin Dokumen** | Composer + `phpoffice/phpword` | Mengisi placeholder pada template surat Word (`.docx`) resmi KUI secara otomatis dari database |
| **Keamanan & Server** | Apache + `.htaccess` + Bcrypt | Enkripsi kata sandi (`password_hash` / `password_verify`), proteksi Anti-IDOR, Session Guard Admin, dan validasi biner `%PDF` saat upload |

---

## Arsitektur Sistem

```mermaid
flowchart LR
    Client["Browser User & Admin (HTML, CSS, script.js)"] -->|HTTP GET / POST / Fetch JSON| Views["Halaman PHP Modular (root, profil-user/, page-admin/)"]
    Views -->|Include| Layouts["Kerangka & Penjaga Sesi (includes/header, footer, admin-header, admin-sidebar)"]
    Views -->|Submit Form / AJAX| Proc["Pemroses Backend (process/*.php)"]
    Proc -->|PDO Prepared Statements & Transaksi| PG[("Database PostgreSQL (18 Tabel + JSONB)")]
    Proc -->|TemplateProcessor| Tpl["Template Surat Resmi (template/*.docx)"]
    Proc -->|Simpan & Sajikan Berkas| Store["Penyimpanan Terlindungi (uploads/outbound, inbound, pdln, paspor)"]
```

### Struktur Direktori (47 File PHP Aktif)

```text
PBL-IO_SERVICE/
├── index.php, outbound-user.php, inbound-user.php, pdln-user.php, preview-surat.php
├── .htaccess                     # Aturan keamanan root (Options -Indexes & blokir file sensitif)
├── config/
│   ├── database.php              # Koneksi PDO PostgreSQL ($koneksiDatabase)
│   ├── docx-templates.php        # Pendaftaran kolom & placeholder template surat
│   └── mail.php                  # Pengaturan pengiriman email SMTP
├── includes/
│   ├── header.php, footer.php    # Kerangka user, drawer 3 pintasan, & jembatan data PHP ke JS
│   ├── faq-items.php             # Sumber data FAQ tetap (User & Admin)
│   └── admin-header.php, admin-sidebar.php, admin-footer.php  # Session Guard Admin, badge riil, ID/EN
├── profil-user/
│   ├── index.php, profil.php, pengajuan.php, notifikasi.php   # Portal Akun (3 Tab)
├── page-admin/
│   ├── index.php, login.php, dashboard.php
│   ├── outbound.php, inbound.php, preview-surat.php           # Tabel riil & Split Preview Read-Only
│   ├── pdln.php, pdln-detail.php                              # Tabel PDLN & detail verifikasi 12 berkas
│   └── akun.php, ticketing.php, profil.php, notifikasi.php    # Pengelolaan riil PostgreSQL
├── process/
│   ├── auth-login.php, auth-register.php, auth-logout.php, get-profil.php
│   ├── generate-surat.php, kirim-email-surat.php
│   ├── pdln-submit.php, pdln-statistik.php, pdln-paspor-submit.php, pdln-laporan.php
│   ├── ticket-submit.php, admin-ticket.php
│   └── admin-upload-surat.php, admin-pdln-update.php
├── template/                     # Template master surat Word (.docx) KUI
├── uploads/                      # Folder penyimpanan berkas (+ uploads/.htaccess)
└── docs/                         # Dokumentasi teknis & panduan presentasi tim
```

---

## Instalasi & Konfigurasi Lokal

### Prasyarat
- **XAMPP** (Apache + PHP 8.x dengan ekstensi `pdo_pgsql`, `pgsql`, `zip`, `gd`, `mbstring` aktif di `php.ini`)
- **PostgreSQL** (versi 10 atau lebih baru) & **pgAdmin 4**

### Langkah Pemasangan
1. **Clone repository** ke dalam folder `htdocs` XAMPP:
   ```bash
   git clone https://github.com/<username-anda>/PBL-IO_SERVICE.git C:\xampp\htdocs\PBL-IO_SERVICE
   ```
2. **Import database PostgreSQL:**
   - Buka **pgAdmin 4** dan buat database baru bernama `io_service_1_db`.
   - Restore/import file SQL dari `database-postgree/io_service_backup_2.sql`.
3. **Sesuaikan konfigurasi di `config/database.php`:**
   ```php
   $hostDatabase         = 'localhost';
   $portDatabase         = '5432';
   $namaDatabase         = 'io_service_1_db';
   $namaPenggunaDatabase = 'postgres';
   $kataSandiDatabase    = ''; // isi sesuai kata sandi PostgreSQL lokal Anda
   ```
4. **Buat akun Administrator pertama** melalui Query Tool di pgAdmin 4:
   ```sql
   ALTER TABLE admin DROP COLUMN IF EXISTS username;

   INSERT INTO admin (email_admin, password, nama_admin, jabatan_kui)
   VALUES ('admin@pnj.ac.id', 'admin123', 'Admin I/O PNJ', 'Administrator Utama KUI');
   ```
   *(Kata sandi teks biasa yang dimasukkan manual akan otomatis dienkripsi ke Bcrypt saat login pertama berhasil.)*
5. **Jalankan Apache** di XAMPP Control Panel lalu buka:
   - **Portal Pemohon:** `http://localhost/PBL-IO_SERVICE/`
   - **Panel Admin KUI:** `http://localhost/PBL-IO_SERVICE/page-admin/`

---

## Panduan Penggunaan

### Untuk Pemohon (Mahasiswa, Dosen/Tendik, Tamu Eksternal)
1. **Daftar & Masuk Akun:** Klik ikon menu kanan atas → **Login** → **Daftar Akun Baru** (pilih *Internal PNJ* atau *Eksternal*).
2. **Lengkapi Profil Satu Kali:** Perbarui biodata di tab **01 Profil Pengguna** agar seluruh formulir layanan otomatis terisi (*Auto-Fill*).
3. **Ajukan Layanan:**
   - **Outbound (`mahasiswa`)** / **Inbound (`eksternal`)**: Isi formulir, cek dan perbaiki draf di `preview-surat.php`, lalu unduh **Surat Resmi ber-TTD** begitu KUI mengunggahnya.
   - **PDLN (`mahasiswa` / `sivitas`)**: Kirim formulir 12 dokumen + data peserta, pantau progres (`0%`–`100%`), ajukan **Paspor & Exit Permit** (jika memilih *Ya* di pengajuan awal dan surat Setneg sudah terbit), lalu unggah **Laporan Kegiatan**.
4. **Pantau Notifikasi:** Buka **03 Pusat Notifikasi** pada halaman Profil atau menu **03 Notifikasi** di sidebar kanan.

### Untuk Administrator KUI
1. **Masuk Panel Admin:** Buka `/page-admin/` lalu login menggunakan **Email** dan **Kata Sandi** terdaftar.
2. **Proses Outbound & Inbound:** Klik **Periksa** → pantau data & lampiran secara *read-only* → unduh draf PDF/Word untuk ditandatangani pimpinan → unggah PDF surat resmi ber-TTD pada panel bawah (**Unggah Surat Resmi**).
3. **Verifikasi PDLN:** Klik **Periksa** → periksa 12 dokumen syarat, daftar peserta, dan laporan kegiatan → perbarui tahap progres (`0%`–`100%`), kewajiban Paspor Dinas, dan unggah PDF SP Setneg Final.
4. **Kelola Portal:** Pantau **Data Akun**, balas **Ticket** pertanyaan ke email pemohon, ubah **Profil Admin**, serta kirim pengumuman lewat **Notifikasi & Broadcast**.

---

## Dokumentasi Endpoint / API Internal

| Endpoint | Metode | Parameter / Payload | Respons / Aksi |
|---|---|---|---|
| `process/get-profil.php` | `GET` | Sesi login pengguna aktif | Mengembalikan objek JSON biodata terbaru user dari PostgreSQL |
| `process/pdln-statistik.php` | `GET` | `?scope=user` atau `?scope=all` (admin) | Mengembalikan JSON total KPI, distribusi tahap, negara teratas, dan daftar PDLN |
| `process/ticket-submit.php` | `POST` | `nama_lengkap`, `email`, `subjek`, `pesan` | Menyimpan ke `tiket_bantuan`, mengembalikan JSON `{ "success": true, "kode_tiket": "TKT-YYYY-XXXX" }` |
| `process/admin-ticket.php` | `POST` | `id_tiket`, `status_tiket` | Memperbarui status tiket dan mengembalikan JSON jumlah tiket terbaru |
| `process/generate-surat.php` | `POST` | `multipart/form-data` (data form + lampiran) | Menyimpan data Outbound/Inbound + `data_form` JSONB, membuat `.docx`/`.pdf`, redirect ke `preview-surat.php` |
| `process/admin-upload-surat.php` | `POST` | `type`, `id`, `status_dokumen`, `catatan_admin`, `file_surat_resmi` (PDF ≤ 10 MB) | Memvalidasi header `%PDF`, menyimpan PDF resmi ke `uploads/*/resmi/`, memperbarui DB |
| `process/admin-pdln-update.php` | `POST` | `id_pdln`, `status_pdln`, `wajib_paspor`, `nomor_sp_setneg`, `paspor_status`, `catatan_admin`, `file_sp_final` | Pembaruan transaksional pada tabel `pdln`, `sp_setneg`, dan `paspor_exit_permit` |

<details>
<summary><b>Contoh Respons JSON — <code>GET process/pdln-statistik.php</code></b></summary>

```json
{
  "status": "ok",
  "data": {
    "total_pengajuan": 2,
    "total_sp_setneg": 1,
    "total_paspor": 1,
    "total_laporan": 0,
    "per_group": {
      "proses": 1,
      "disetujui": 1,
      "ditolak": 0
    },
    "top_negara": [
      { "negara": "Japan", "jumlah": 1 },
      { "negara": "China", "jumlah": 1 }
    ]
  }
}
```

</details>

---

## Pengujian Sistem (Testing)

| No | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| 1 | Registrasi & Login User (3 Role) | Tersimpan ke `users` + tabel role dengan hash Bcrypt; Auto-Fill profil aktif | Berhasil |
| 2 | Pembatasan Akses Role (RBAC) | Tamu melihat modal wajib login; role tidak berhak diblokir dari form & halaman admin | Berhasil |
| 3 | Pengajuan Outbound/Inbound & Edit Draf | Tersimpan sebagai `Tahap 1 - Baru Masuk`, `.docx` terbuat, edit memperbarui baris yang sama | Berhasil |
| 4 | Login Admin & Session Guard | Akses langsung ke `/page-admin/dashboard.php` tanpa login diarahkan ke `login.php` | Berhasil |
| 5 | Split Preview Admin & Upload PDF Resmi | Admin memantau data *read-only* & unggah PDF (`%PDF`); user langsung mendapat status hijau & tombol unduh | Berhasil |
| 6 | Verifikasi PDLN, SP Setneg & Paspor/Exit Permit | Update progres (`0%`–`100%`) & unggah SP Setneg membuka akses form Paspor Dinas & Exit Permit | Berhasil |
| 7 | Broadcast Admin → Pusat Notifikasi User | Broadcast tersimpan ke `notifikasi`; user melihatnya di `03 Pusat Notifikasi` dan bisa menandai dibaca | Berhasil |
| 8 | Ganti Bahasa ID ↔ EN | Seluruh halaman User & Admin, angka filter dinamis, dan formulir berganti bahasa dengan rapi | Berhasil |

---

## Tim Pengembang

> *Silakan lengkapi nama asli, NIM, dan peran masing-masing anggota kelompok:*

| Nama | NIM | Peran |
|---|---|---|
| Asna Qonita | `25074110xx` | Fullstack Developer — Database, Panel Admin & Alur Dokumen |
| Chelsea Glorya | `2507411048` | Frontend Developer — UI/UX & Integrasi FAQ |
| Anggota 3 | `25074110xx` | Backend Developer — Autentikasi, Formulir & Pengujian |
| Gabriel Halomoan Reyvanka T | `2407411034` | UI/UX Designer, Dokumentasi & Quality Assurance |

---

## Lisensi

Proyek ini dikembangkan untuk keperluan akademik dalam mata kuliah *Project-Based Learning (PBL)* di **Politeknik Negeri Jakarta (PNJ)** dan dirilis di bawah [Lisensi MIT](https://opensource.org/licenses/MIT).

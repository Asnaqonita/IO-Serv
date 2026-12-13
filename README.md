<div align="center">

# Portal I/O Service PNJ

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

<sub>Alamat Hosting Uji Coba: <code>https://io-service-1.tipnj25.web.id</code></sub>

</div>

---

## Tentang Proyek

**Portal I/O Service PNJ** adalah sistem berbasis web untuk **Kantor Urusan Internasional (KUI) Politeknik Negeri Jakarta (PNJ)** yang memusatkan layanan pengajuan dokumen mobilitas internasional, pemantauan progres secara *real-time*, pusat informasi FAQ dwibahasa, dan pengelolaan administrasi dalam satu portal.

Sistem mendukung 4 peran pengguna (*Role-Based Access Control*):
- **Mahasiswa PNJ (`mahasiswa`)** — Layanan Outbound dan pengajuan PDLN.
- **Sivitas Akademika (`sivitas`)** — Pengajuan PDLN, Paspor Dinas & Exit Permit, serta Laporan Kegiatan.
- **Pihak Eksternal / Mahasiswa Asing (`eksternal`)** — Layanan pendaftaran dan surat Inbound.
- **Administrator KUI (`admin`)** — Verifikasi berkas, unggah surat resmi ber-TTD & SP Setneg, manajemen akun, tiket bantuan, dan *broadcast* notifikasi.

---

## Fitur Utama

- **Autentikasi, RBAC & Auto-Fill Profil** — Registrasi/login dengan enkripsi Bcrypt, pembatasan akses sesuai peran, Kartu Identitas Virtual KUI, serta pengisian otomatis biodata ke formulir layanan.
- **Layanan Outbound & Inbound + Split Preview** — Pembuatan draf surat `.docx`/`.pdf` otomatis via `PhpWord` (Pengantar Visa, Rekomendasi Paspor, *Director Recommendation Letter*, LoA, Izin Belajar), pratinjau dua kolom untuk revisi *typo*, hingga unduh Surat Resmi ber-TTD.
- **Manajemen Siklus PDLN** — Dashboard statistik KPI & grafik Donut SVG, 10 template dokumen resmi, pengajuan 12 berkas + hingga 10 peserta dinamis, pemantauan progres bertahap (`0%`–`100%`), penerbitan SP Setneg Final, Paspor Dinas & Exit Permit, serta Laporan Kegiatan.
- **FAQ Dwibahasa (ID/EN) & Helpdesk Ticketing** — Akordeon pertanyaan umum dengan pergantian bahasa instan tanpa *reload* dan formulir tiket bantuan (`TKT-YYYY-XXXX`) yang dibalas admin ke email pemohon.
- **Panel Admin KUI & Broadcast 2-Arah** — Dashboard statistik riil PostgreSQL, verifikasi berkas, unggah PDF resmi (tervalidasi header `%PDF`), manajemen akun, dan kirim pengumuman massal berdasarkan target peran.

---

## Teknologi yang Digunakan

| Lapisan | Teknologi |
|---|---|
| **Backend** | PHP 8.x Native Modular |
| **Database** | PostgreSQL (`pdo_pgsql`, 18 tabel + `JSONB`) |
| **Frontend** | HTML5, CSS3, Vanilla JavaScript (Dwibahasa ID/EN) |
| **Dokumen** | Composer + `phpoffice/phpword` |
| **Server & Keamanan** | Apache, `.htaccess`, Bcrypt, PDO Prepared Statements, Anti-IDOR |

---

## Struktur Direktori

```text
PBL-IO_SERVICE/
├── index.php, outbound-user.php, inbound-user.php, pdln-user.php, preview-surat.php
├── config/          # Koneksi database PostgreSQL, mapping template surat, & SMTP email
├── includes/        # Kerangka layout user/admin, Session Guard, & data FAQ
├── profil-user/     # Portal akun pengguna (Profil, Riwayat Pengajuan, Pusat Notifikasi)
├── page-admin/      # Panel Administrator KUI (Dashboard, Outbound, Inbound, PDLN, Akun, Tiket, Notifikasi)
├── process/         # Endpoint backend (autentikasi, generate surat, PDLN, tiket, & aksi admin)
├── template/        # Template master surat resmi (.docx) KUI PNJ
├── uploads/         # Penyimpanan berkas terproteksi (.htaccess)
└── docs/            # Dokumentasi teknis & panduan lengkap sistem
```

---

## Instalasi Lokal

### Prasyarat
- **XAMPP** (Apache + PHP 8.x dengan ekstensi `pdo_pgsql`, `pgsql`, `zip`, `gd`, `mbstring` aktif)
- **PostgreSQL 10+** & **pgAdmin 4**

### Langkah Singkat
1. **Clone repository** ke folder `htdocs` XAMPP:
   ```bash
   git clone https://github.com/<username-anda>/PBL-IO_SERVICE.git C:\xampp\htdocs\PBL-IO_SERVICE
   ```
2. **Import database PostgreSQL:** Buat database `io_service_1_db` di pgAdmin 4, lalu *restore* berkas SQL dari `database-postgree/io_service_backup_2.sql`.
3. **Sesuaikan konfigurasi** dengan menyalin `config/database.example.php` menjadi `config/database.php`, lalu isi `host`, `port`, `dbname`, `user`, dan `password`.
4. **Jalankan Apache** di XAMPP lalu akses:
   - **Portal Pemohon:** `http://localhost/PBL-IO_SERVICE/`
   - **Panel Admin KUI:** `http://localhost/PBL-IO_SERVICE/page-admin/`

> Untuk panduan alur sistem, daftar endpoint, dan rincian teknis lainnya, lihat [Dokumentasi Alur Lengkap Proyek](docs/alur-lengkap-proyek.md).

---

## Struktur & Jobdesk Tim (Kelompok PBL 1)

**Jurusan Teknik Informatika dan Komputer — Prodi Teknik Informatika (TI 2B)**  
**Dosen Pembimbing:** Dr. Anita Hidayati, S.Kom., M.Kom.

| Nama Anggota | NIM | Peran | Jobdesk Utama |
|---|---|---|---|
| **Asna Qonita** | `2507411013` | Backend & Database Developer | Perancangan Database PostgreSQL (18 tabel), Backend sistem & Panel Admin KUI, Modul PDLN, serta FAQ & Helpdesk Ticketing |
| **Chelsea Glorya Sijabat** | `2507411048` | Frontend Developer | Pengembangan antarmuka (Frontend) Panel Admin KUI & tampilan portal |
| **Reyfan Okta Firdaus** | `2507411080` | Web Developer | Pengembangan Modul Inbound |
| **Gabriel Halomoan Reyvanka Tampubolon** | `2407411034` | UI/UX & Web Developer | Pengembangan Modul Outbound, Halaman Beranda & desain antarmuka |

---

## Lisensi

Proyek ini dikembangkan untuk keperluan akademik mata kuliah *Project-Based Learning (PBL)* di **Politeknik Negeri Jakarta (PNJ)** dan dirilis di bawah [Lisensi MIT](https://opensource.org/licenses/MIT).

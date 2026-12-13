<?php
/**
- ============================================================================
- HALAMAN FORMULIR PENGAJUAN INBOUND TAMU / MAHASISWA ASING (inbound-user.php)
- ============================================================================
- Halo Tim! File ini adalah halaman formulir khusus untuk Mahasiswa Luar Negeri,
- Tamu Internasional, atau Mitra Eksternal yang ingin mengajukan program kunjungan,
- pertukaran pelajar, atau riset di Politeknik Negeri Jakarta (PNJ).
 *
- ALUR KERJA FILE INI:
- 1. Mengambil data profil akun eksternal yang sedang login dari database
-    supaya kolom Nama Lengkap, Negara Asal, Nomor Paspor, Tanggal Lahir, Email,
-    Nomor Telepon, dan Universitas Asal langsung terisi otomatis (Auto-Fill).
- 2. Menyajikan formulir `#f-inbound` dalam 4 bagian berurutan:
-    - Bagian A (Data Pribadi Pemohon)      : Identitas sesuai paspor & kontak.
-    - Bagian B (Latar Belakang Akademik)   : Kampus asal, jurusan, prodi, & jenjang.
-    - Bagian C (Pilihan Program di PNJ)    : Jenis program Inbound, jurusan tujuan di PNJ, & periode.
-    - Bagian D (Upload Dokumen PDF/JPG)    : 4 kotak upload untuk Scan Paspor,
-                                             Proposal/TOR/Transkrip, CV/Foto, dan Surat Instansi.
- 3. Saat di-submit, form dikirimkan ke `process/inbound-submit.php`.
- ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/process/get-profil.php';

// Tarik biodata terbaru tamu/mahasiswa asing dari database jika sedang login
$idPenggunaSesi = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (!empty($idPenggunaSesi) && ctype_digit((string)$idPenggunaSesi)) {
    $profilPengguna = getFreshUserProfile($koneksiDatabase, (int)$idPenggunaSesi);
}
$profilPengguna = !empty($profilPengguna) ? $profilPengguna : ($_SESSION['user'] ?? []);
// Auto-fill hanya untuk akun eksternal agar data mahasiswa/sivitas PNJ tidak ikut masuk ke form Inbound
$dataEksternalAktif = (strtolower((string)($profilPengguna['role'] ?? '')) === 'eksternal') ? $profilPengguna : [];

$valInNama            = htmlspecialchars((string)($dataEksternalAktif['full_name'] ?? $dataEksternalAktif['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInNationality     = htmlspecialchars((string)($dataEksternalAktif['nationality'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInGender          = trim((string)($dataEksternalAktif['gender'] ?? $dataEksternalAktif['jenis_kelamin'] ?? ''));
$valInBirthPlace      = htmlspecialchars((string)($dataEksternalAktif['birth_place'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInBirthDate       = htmlspecialchars((string)($dataEksternalAktif['birth_date'] ?? $dataEksternalAktif['tanggal_lahir'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInNoPaspor        = htmlspecialchars((string)($dataEksternalAktif['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInPassportExpiry  = htmlspecialchars((string)($dataEksternalAktif['passport_expiry'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInEmail           = htmlspecialchars((string)($dataEksternalAktif['email'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInPhone           = htmlspecialchars((string)($dataEksternalAktif['phone_number'] ?? $dataEksternalAktif['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInAddress         = htmlspecialchars((string)($dataEksternalAktif['address'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInHomeInstitution = htmlspecialchars((string)($dataEksternalAktif['home_institution'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInProdi           = htmlspecialchars((string)($dataEksternalAktif['prodi'] ?? ''), ENT_QUOTES, 'UTF-8');
$valInDepartment      = htmlspecialchars((string)($dataEksternalAktif['department'] ?? ''), ENT_QUOTES, 'UTF-8');
include 'includes/header.php';
?>
<!-- PENJELASAN KODE YANG MUNGKIN BIKIN BINGUNG DI BAWAH INI:
1. value="<?= htmlspecialchars((string)($profilPengguna['full_name'] ?? $profilPengguna['nama_lengkap'] ?? '')) ?>"
        Artinya: Coba ambil nama dari kolom 'full_name' (tabel mahasiswa_luar). Kalau kosong, coba ambil dari
        'nama_lengkap'. Kalau masih kosong juga (belum login), isi dengan teks kosong ''.
2. enctype="multipart/form-data"
        Wajib ada pada <form> agar ke-4 file dokumen (Scan Paspor, Proposal/TOR, CV, Surat Instansi) bisa di-upload.
3. accept=".pdf,.jpg,.jpeg,.png"
        Membatasi jendela pilih file di komputer user agar hanya menampilkan file PDF dan Gambar (JPG/PNG). -->
<section class="page active" id="page-inbound">
  <div class="wrap">
    <div class="crumb"><a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a> / <a href="<?= $awalanJalur ?>inbound-user.php" data-go="inbound">Inbound</a> / <b>Form</b></div>
    <div class="fhead">
      <h2 class="ftitle">Form<em>Inbound</em></h2>
      <div class="progress"><span><i></i></span><b>0%</b></div>
      <p class="fsub" data-i18n="in_sub">Pengurusan kunjungan dan dokumen pihak eksternal atau luar negeri yang datang ke PNJ.</p>
    </div>
    <form class="shell" id="f-inbound" action="process/generate-surat.php" method="POST" enctype="multipart/form-data" data-mod="INBOUND" novalidate>
      <div class="sec">
        <span class="num">01</span>
        <h3 data-i18n="i_sA">Data Pribadi Pemohon</h3>
        <i class="dash"></i>
      </div>

      <div class="grid">
        <div class="f">
          <label data-i18n="i_nama">Nama Lengkap (Sesuai Paspor)</label>
          <input type="text" name="full_name" required placeholder="e.g. Kenji Tanaka / John Michael Doe" data-auto="name" value="<?= $valInNama ?>">
        </div>

        <div class="f">
          <label data-i18n="i_nat">Kewarganegaraan</label>
          <input type="text" name="nationality" required placeholder="e.g. Japanese / Malaysian" data-i18n-ph="i_ph_nat" value="<?= $valInNationality ?>">
        </div>

        <div class="f">
          <label data-i18n="i_gender">Jenis Kelamin</label>
          <select name="gender" required>
            <option value="" data-i18n="sel_pilih">Pilih…</option>
            <option value="Laki-laki" data-i18n="i_male" <?= strcasecmp($valInGender, 'Laki-laki') === 0 ? 'selected' : '' ?>>Laki-laki</option>
            <option value="Perempuan" data-i18n="i_female" <?= strcasecmp($valInGender, 'Perempuan') === 0 ? 'selected' : '' ?>>Perempuan</option>
          </select>
        </div>

        <div class="f">
          <label data-i18n="i_birth_place">Tempat Lahir</label>
          <input type="text" name="birth_place" required placeholder="e.g. Tokyo, Japan" data-i18n-ph="i_ph_birth_place" value="<?= $valInBirthPlace ?>">
        </div>

        <div class="f">
          <label data-i18n="i_dob">Tanggal Lahir</label>
          <input type="date" name="birth_date" required value="<?= $valInBirthDate ?>">
        </div>

        <div class="f">
          <label data-i18n="p_paspor">Nomor Paspor</label>
          <input type="text" name="no_paspor" placeholder="e.g. TK1234567" value="<?= $valInNoPaspor ?>">
        </div>

        <div class="f">
          <label data-i18n="i_exp">Tanggal Kedaluwarsa Paspor</label>
          <input type="date" name="passport_expiry" required value="<?= $valInPassportExpiry ?>">
        </div>

        <div class="f">
          <label data-i18n="i_email">Email Pribadi</label>
          <input type="email" name="email" required placeholder="e.g. kenji.tanaka@university.ac.jp" data-auto="email" value="<?= $valInEmail ?>">
        </div>

        <div class="f">
          <label data-i18n="i_wa">Nomor Telepon / HP</label>
          <input type="tel" name="phone_number" required placeholder="e.g. +81 90-1234-5678" inputmode="tel" value="<?= $valInPhone ?>">
        </div>

        <div class="f">
          <label data-i18n="i_addr">Alamat di Luar Negeri</label>
          <input type="text" name="address" required placeholder="e.g. 1-1-1 Tennodai, Tsukuba, Ibaraki 305-8577, Japan" data-i18n-ph="i_ph_addr" value="<?= $valInAddress ?>">
        </div>

        <div class="f">
          <label data-i18n="i_addr_id">Alamat di Indonesia</label>
          <input type="text" name="address_in_indo" required placeholder="e.g. Jl. Margonda Raya No. 100, Depok, West Java 16424" data-i18n-ph="i_ph_addr_id">
        </div>
      </div>

      <div class="sec">
        <span class="num">02</span>
        <h3 data-i18n="i_sB">Latar Belakang Akademik (Institusi Asal)</h3>
        <i class="dash"></i>
      </div>

      <div class="grid">
        <div class="f full">
          <label data-i18n="i_jl">Jenis Layanan</label>
          <select name="jenis_layanan" id="inboundJenisLayanan" required>
            <option value="" data-i18n="i_jl_pilih">Pilih Jenis Layanan</option>
            <option value="izin_belajar" data-i18n="i_jl1">Izin Belajar</option>
            <option value="sp_penjamin" data-i18n="i_jl2">SP Penjamin</option>
          </select>
        </div>

        <div class="f">
          <label data-i18n="i_univ">Nama Universitas Asal</label>
          <input type="text" name="home_institution" required placeholder="e.g. University of Tsukuba / Gumi University" value="<?= $valInHomeInstitution ?>">
        </div>

        <div class="f">
          <label data-i18n="i_major">Program Studi (Major)</label>
          <input type="text" name="prodi" required placeholder="e.g. Computer Science / Mechanical Engineering" value="<?= $valInProdi ?>">
        </div>

        <div class="f">
          <label data-i18n="i_dept">Jurusan</label>
          <input type="text" name="department" required placeholder="e.g. Faculty of Engineering, Information and Systems" value="<?= $valInDepartment ?>">
        </div>

        <div class="f">
          <label data-i18n="i_deg">Jenjang Pendidikan Saat Ini</label>
          <select name="academic_level" required>
            <option value="" data-i18n="sel_pilih">Pilih…</option>
            <option value="Sarjana (Bachelor)" data-i18n="i_bach">Sarjana (Bachelor)</option>
            <option value="Magister (Master)" data-i18n="i_mast">Magister (Master)</option>
            <option value="Diploma" data-i18n="i_dip">Diploma</option>
          </select>
        </div>
      </div>

      <div class="sec">
        <span class="num">03</span>
        <h3 data-i18n="i_sC">Pilihan Program di PNJ</h3>
        <i class="dash"></i>
      </div>

      <div class="grid">
        <div class="f">
          <label data-i18n="i_type">Jenis Program Inbound</label>
          <select name="jenis_kegiatan" required>
            <option value="" data-i18n="sel_pilih">Pilih…</option>
            <option value="Semester Pertukaran (Exchange Semester)" data-i18n="i_t1">Semester Pertukaran (Exchange Semester)</option>
            <option value="Kursus Singkat / Imersi Budaya" data-i18n="i_t2">Kursus Singkat / Imersi Budaya</option>
            <option value="Program Musim Panas (Summer Program)" data-i18n="i_t3">Program Musim Panas (Summer Program)</option>
            <option value="Magang Riset (Research Internship)" data-i18n="i_t4">Magang Riset (Research Internship)</option>
          </select>
        </div>

        <div class="f">
          <label data-i18n="i_host">Jurusan Tujuan di PNJ</label>
          <select name="unit_host_pnj" required>
            <option value="" data-i18n="sel_pilih">Pilih…</option>
            <option value="Teknik Sipil" data-i18n="u_sipil">Teknik Sipil</option>
            <option value="Teknik Mesin" data-i18n="u_mesin">Teknik Mesin</option>
            <option value="Teknik Elektro" data-i18n="u_elek">Teknik Elektro</option>
            <option value="Teknik Informatika dan Komputer" data-i18n="u_tik">Teknik Informatika dan Komputer</option>
            <option value="Akuntansi" data-i18n="u_akun">Akuntansi</option>
            <option value="Administrasi Niaga" data-i18n="u_niaga">Administrasi Niaga</option>
            <option value="Teknik Grafika dan Penerbitan" data-i18n="u_grafika">Teknik Grafika dan Penerbitan</option>
            <option value="Pascasarjana" data-i18n="u_pasca">Pascasarjana</option>
          </select>
        </div>

        <div class="f full">
          <label data-i18n="i_period">Periode Studi yang Diinginkan</label>
          <input type="text" name="nama_program" required placeholder="e.g. Fall Semester 2026/2027 (Sep 2026 – Jan 2027)" data-i18n-ph="i_ph_period">
        </div>

        <div class="f">
          <label data-i18n="i_lama_izin">Lama Izin Belajar</label>
          <input type="text" name="lama_izin_belajar" required placeholder="e.g. 6 Months / 1 Year" data-i18n-ph="i_ph_lama_izin">
        </div>

        <div class="f">
          <label data-i18n="i_biaya">Pembiayaan</label>
          <input type="text" name="pembiayaan" required placeholder="e.g. Self-Funded / Home University Scholarship" data-i18n-ph="i_ph_biaya">
        </div>
      </div>

      <div class="sec">
        <span class="num">04</span>
        <h3 data-i18n="i_sD">Upload Dokumen (PDF/JPG)</h3>
        <i class="dash"></i>
      </div>

      <div class="grid">
        <div class="f">
          <div class="lrow">
            <label data-i18n="i_d_pass">Halaman Data Paspor (Scan)</label>
          </div>
          <small class="fh" data-i18n="i_h_pass">Masa berlaku minimal 6–12 bulan</small>
          <div class="drop">
            <input type="file" name="file_scan_paspor" required accept=".pdf,.jpg,.jpeg,.png">
            <div class="drop-ui">
              <span class="ico"></span>
              <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
              <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
            </div>
            <ul class="files"></ul>
          </div>
        </div>

        <div class="f">
          <div class="lrow">
            <label data-i18n="i_d_trans">Proposal / TOR / Transkrip Akademik</label>
          </div>
          <div class="drop">
            <input type="file" name="file_proposal_tor" required accept=".pdf,.jpg,.jpeg,.png">
            <div class="drop-ui">
              <span class="ico"></span>
              <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
              <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
            </div>
            <ul class="files"></ul>
          </div>
        </div>

        <div class="f">
          <div class="lrow">
            <label data-i18n="i_d_foto">Curriculum Vitae (CV) / Pas Foto</label>
          </div>
          <div class="drop">
            <input type="file" name="file_cv" required accept=".pdf,.jpg,.jpeg,.png">
            <div class="drop-ui">
              <span class="ico"></span>
              <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
              <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
            </div>
            <ul class="files"></ul>
          </div>
        </div>

        <div class="f">
          <div class="lrow">
            <label data-i18n="i_d_eng">Surat Pengantar / Rekomendasi Instansi Asal</label>
          </div>
          <div class="drop">
            <input type="file" name="file_surat_instansi" required accept=".pdf,.jpg,.jpeg,.png">
            <div class="drop-ui">
              <span class="ico"></span>
              <span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
              <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small>
            </div>
            <ul class="files"></ul>
          </div>
        </div>
      </div>
      <div class="actions">
        <span class="hint" data-i18n="hint_req">* wajib diisi</span>
        <button type="button" class="btn ghost" data-reset data-i18n="batal">Batal</button>
        <button type="submit" class="btn main" data-i18n="kirim">Kirim Pengajuan</button>
      </div>
    </form>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
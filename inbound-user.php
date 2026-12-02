<?php
/**
 * ============================================================================
 * HALAMAN FORMULIR PENGAJUAN INBOUND TAMU / MAHASISWA ASING (inbound-user.php)
 * ============================================================================
 * Halo Tim! File ini adalah halaman formulir khusus untuk Mahasiswa Luar Negeri,
 * Tamu Internasional, atau Mitra Eksternal yang ingin mengajukan program kunjungan,
 * pertukaran pelajar, atau riset di Politeknik Negeri Jakarta (PNJ).
 *
 * ALUR KERJA FILE INI:
 * 1. Mengambil data profil akun eksternal yang sedang login dari database
 *    supaya kolom Nama Lengkap, Negara Asal, Nomor Paspor, Tanggal Lahir, Email,
 *    Nomor Telepon, dan Universitas Asal langsung terisi otomatis (Auto-Fill).
 * 2. Menyajikan formulir `#f-inbound` dalam 4 bagian berurutan:
 *    - Bagian A (Data Pribadi Pemohon)      : Identitas sesuai paspor & kontak.
 *    - Bagian B (Latar Belakang Akademik)   : Kampus asal, jurusan, prodi, & jenjang.
 *    - Bagian C (Pilihan Program di PNJ)    : Jenis program Inbound, jurusan tujuan di PNJ, & periode.
 *    - Bagian D (Upload Dokumen PDF/JPG)    : 4 kotak upload untuk Scan Paspor,
 *                                             Proposal/TOR/Transkrip, CV/Foto, dan Surat Instansi.
 * 3. Saat di-submit, form dikirimkan ke `process/inbound-submit.php`.
 * ============================================================================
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
    <form class="shell" id="f-inbound" action="process/inbound-submit.php" method="POST" enctype="multipart/form-data" data-mod="INBOUND" novalidate>
      <div class="sec"><span class="num">A</span><h3 data-i18n="i_sA">Data Pribadi Pemohon</h3><i class="dash"></i></div>
      <div class="grid">
        <div class="f"><label data-i18n="i_nama">Nama Lengkap (Sesuai Paspor)</label><input type="text" name="full_name" required data-auto="name" value="<?= htmlspecialchars((string)($profilPengguna['full_name'] ?? $profilPengguna['nama_lengkap'] ?? '')) ?>"></div>
        <div class="f"><label data-i18n="i_warga">Kewarganegaraan / Negara Asal</label><input type="text" name="country_origin" required value="<?= htmlspecialchars((string)($profilPengguna['country_origin'] ?? '')) ?>"></div>
        <div class="f"><label data-i18n="p_paspor">Nomor Paspor</label><input type="text" name="no_paspor" required value="<?= htmlspecialchars((string)($profilPengguna['no_paspor'] ?? '')) ?>"></div>
        <div class="f"><label data-i18n="i_exp">Tanggal Kedaluwarsa Paspor</label><input type="date" name="passport_expiry" required></div>
        <div class="f"><label data-i18n="i_gender">Jenis Kelamin</label><select name="gender" required><option value="" data-i18n="sel_pilih">Pilih…</option><option value="Laki-laki" data-i18n="i_male">Laki-laki</option><option value="Perempuan" data-i18n="i_female">Perempuan</option></select></div>
        <div class="f"><label data-i18n="i_dob">Tanggal Lahir</label><input type="date" name="birth_date" required value="<?= htmlspecialchars((string)($profilPengguna['tanggal_lahir'] ?? '')) ?>"></div>
        <div class="f"><label data-i18n="i_email">Email Pribadi</label><input type="email" name="email" required placeholder="name@email.com" data-auto="email" value="<?= htmlspecialchars((string)($profilPengguna['email'] ?? '')) ?>"></div>
        <div class="f"><label data-i18n="i_wa">Nomor Telepon / HP</label><input type="tel" name="phone_number" required placeholder="+62 8xx xxxx xxxx" inputmode="tel" value="<?= htmlspecialchars((string)($profilPengguna['phone_number'] ?? $profilPengguna['no_hp'] ?? '')) ?>"></div>
      </div>
      <div class="sec"><span class="num">B</span><h3 data-i18n="i_sB">Latar Belakang Akademik (Institusi Asal)</h3><i class="dash"></i></div>
      <div class="grid">
        <div class="f full"><label data-i18n="i_univ">Nama Universitas Asal</label><input type="text" name="home_institution" required value="<?= htmlspecialchars((string)($profilPengguna['home_institution'] ?? '')) ?>"></div>
        <div class="f"><label data-i18n="i_major">Program Studi (Major)</label><input type="text" name="prodi" required></div>
        <div class="f"><label data-i18n="i_dept">Jurusan</label><input type="text" name="department" required></div>
        <div class="f"><label data-i18n="i_deg">Jenjang Pendidikan Saat Ini</label><select name="academic_level" required><option value="" data-i18n="sel_pilih">Pilih…</option><option value="Sarjana (Bachelor)" data-i18n="i_bach">Sarjana (Bachelor)</option><option value="Magister (Master)" data-i18n="i_mast">Magister (Master)</option><option value="Diploma" data-i18n="i_dip">Diploma</option></select></div>
      </div>
      <div class="sec"><span class="num">C</span><h3 data-i18n="i_sC">Pilihan Program di PNJ</h3><i class="dash"></i></div>
      <div class="grid">
        <div class="f"><label data-i18n="i_type">Jenis Program Inbound</label><select name="jenis_kegiatan" required><option value="" data-i18n="sel_pilih">Pilih…</option><option value="Semester Pertukaran (Exchange Semester)" data-i18n="i_t1">Semester Pertukaran (Exchange Semester)</option><option value="Kursus Singkat / Imersi Budaya" data-i18n="i_t2">Kursus Singkat / Imersi Budaya</option><option value="Program Musim Panas (Summer Program)" data-i18n="i_t3">Program Musim Panas (Summer Program)</option><option value="Magang Riset (Research Internship)" data-i18n="i_t4">Magang Riset (Research Internship)</option></select></div>
        <div class="f"><label data-i18n="i_host">Jurusan Tujuan di PNJ</label><select name="unit_host_pnj" required><option value="" data-i18n="sel_pilih">Pilih…</option><option value="Teknik Sipil" data-i18n="u_sipil">Teknik Sipil</option><option value="Teknik Mesin" data-i18n="u_mesin">Teknik Mesin</option><option value="Teknik Elektro" data-i18n="u_elek">Teknik Elektro</option><option value="Teknik Informatika dan Komputer" data-i18n="u_tik">Teknik Informatika dan Komputer</option><option value="Akuntansi" data-i18n="u_akun">Akuntansi</option><option value="Administrasi Niaga" data-i18n="u_niaga">Administrasi Niaga</option><option value="Teknik Grafika dan Penerbitan" data-i18n="u_grafika">Teknik Grafika dan Penerbitan</option><option value="Pascasarjana" data-i18n="u_pasca">Pascasarjana</option></select></div>
        <div class="f full"><label data-i18n="i_period">Periode Studi yang Diinginkan</label><input type="text" name="nama_program" required placeholder="Contoh: Semester Ganjil 2026/2027" data-i18n-ph="i_ph_period"></div>
      </div>
      <div class="sec"><span class="num">D</span><h3 data-i18n="i_sD">Upload Dokumen (PDF/JPG)</h3><i class="dash"></i></div>
      <div class="grid">
        <div class="f"><div class="lrow"><label data-i18n="i_d_pass">Halaman Data Paspor (Scan)</label></div><small class="fh" data-i18n="i_h_pass">Masa berlaku minimal 6–12 bulan</small><div class="drop"><input type="file" name="file_scan_paspor" required accept=".pdf,.jpg,.jpeg,.png"><div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div><ul class="files"></ul></div></div>
        <div class="f"><div class="lrow"><label data-i18n="i_d_trans">Proposal / TOR / Transkrip Akademik</label></div><div class="drop"><input type="file" name="file_proposal_tor" required accept=".pdf,.jpg,.jpeg,.png"><div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div><ul class="files"></ul></div></div>
        <div class="f"><div class="lrow"><label data-i18n="i_d_foto">Curriculum Vitae (CV) / Pas Foto</label></div><div class="drop"><input type="file" name="file_cv" required accept=".pdf,.jpg,.jpeg,.png"><div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div><ul class="files"></ul></div></div>
        <div class="f"><div class="lrow"><label data-i18n="i_d_eng">Surat Pengantar / Rekomendasi Instansi Asal</label></div><div class="drop"><input type="file" name="file_surat_instansi" required accept=".pdf,.jpg,.jpeg,.png"><div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div><ul class="files"></ul></div></div>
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

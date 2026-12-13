<?php
/**
 * ============================================================================
 * HALAMAN FORMULIR PENGAJUAN OUTBOUND MAHASISWA PNJ (outbound-user.php)
 * ============================================================================
 * Halo Tim! File ini adalah halaman formulir khusus untuk Mahasiswa PNJ yang
 * ingin mengurus dokumen keberangkatan ke luar negeri (seperti Surat Rekomendasi
 * Mobilitas, Surat Pengantar Visa, atau Clearance Letter).
 *
 * ALUR KERJA FILE INI:
 * 1. Mengambil data profil mahasiswa yang sedang login dari database lewat
 *    `getFreshUserProfile()` lalu menyimpannya ke variabel `$valNama`, `$valNim`,
 *    `$valTempatLahir`, `$valJurusan`, dst.
 * 2. Variabel-variabel tersebut langsung dimasukkan ke atribut `value="..."`
 *    pada Bagian 01 (Data Mahasiswa) supaya mahasiswa tidak perlu mengetik ulang
 *    biodatanya dari nol (fitur Auto-Fill).
 * 3. Formulir `#f-outbound` dibagi menjadi 3 bagian:
 *    - Bagian 01 (Data Mahasiswa) : Biodata lengkap pemohon mahasiswa PNJ.
 *    - Bagian 02 (Data Program)   : Jenis layanan surat, kategori program (IISMA,
 *                                   Exchange, Liugong, dll.), kampus tujuan, & durasi.
 *    - Bagian 03 (Upload Dokumen) : 4 kotak drag & drop untuk mengunggah Transkrip,
 *                                   Surat Rekomendasi Jurusan, LoA/Izin Ortu, dan Paspor/KTM.
 * 4. Saat tombol "Kirim Pengajuan" diklik, form dikirim ke `process/outbound-submit.php`.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/process/get-profil.php';

// Cek apakah mahasiswa sudah login; jika sudah dan ID-nya berupa angka valid (ctype_digit),
// ambil biodata terbarunya dari tabel `mahasiswa` di database.
$idPenggunaSesi = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (!empty($idPenggunaSesi) && ctype_digit((string)$idPenggunaSesi)) {
    $profilPengguna = getFreshUserProfile($koneksiDatabase, (int)$idPenggunaSesi);
}
$profilPengguna = !empty($profilPengguna) ? $profilPengguna : ($_SESSION['user'] ?? []);
// Auto-fill hanya untuk akun mahasiswa PNJ agar akun eksternal/sivitas tetap kosong (progress 0%)
$dataMahasiswaAktif = (strtolower(trim((string)($profilPengguna['role'] ?? ''))) === 'mahasiswa') ? $profilPengguna : [];

// Siapkan variabel auto-fill biodata mahasiswa untuk diisikan otomatis ke kotak input (value="..."):
// Kenapa dibungkus htmlspecialchars(..., ENT_QUOTES, 'UTF-8')?
// Supaya kalau di dalam nama atau alamat ada tanda kutip (') atau ("), tanda kutip tersebut tidak
// merusak struktur atribut HTML value="..." dan mencegah celah keamanan XSS.
$nilaiNamaLengkap   = htmlspecialchars((string)($dataMahasiswaAktif['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiNim           = htmlspecialchars((string)($dataMahasiswaAktif['nim'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiTempatLahir   = htmlspecialchars((string)($dataMahasiswaAktif['tempat_lahir'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiTanggalLahir  = htmlspecialchars((string)($dataMahasiswaAktif['tanggal_lahir'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiJurusan       = trim((string)($dataMahasiswaAktif['jurusan'] ?? ''));
$nilaiProgramStudi  = htmlspecialchars((string)($dataMahasiswaAktif['prodi'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiTahunAkademik = htmlspecialchars((string)($dataMahasiswaAktif['tahun_akademik'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiNomorTelepon  = htmlspecialchars((string)($dataMahasiswaAktif['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiEmail         = htmlspecialchars((string)($dataMahasiswaAktif['email'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiNomorPaspor   = htmlspecialchars((string)($dataMahasiswaAktif['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8');

include 'includes/header.php';
?>
<!-- PENJELASAN ATRIBUT PENTING DI FORM OUTBOUND INI:
     1. enctype="multipart/form-data" : WAJIB dipasang di tag <form> setiap kali form punya kotak upload file (<input type="file">).
                                        Kalau tidak pakai ini, file PDF/JPG yang diupload tidak akan terkirim ke server PHP!
     2. novalidate                    : Mematikan balon peringatan bawaan browser supaya digantikan oleh validasi bingkai merah
                                        dan pesan toast dari JavaScript kita sendiri yang lebih rapi.
     3. strcasecmp($teksPertama, $teksKedua) === 0 : Membandingkan 2 teks tanpa peduli huruf besar/kecil (misal "teknik sipil" dianggap sama
                                        dengan "Teknik Sipil"). Jika sama (hasilnya 0), cetak kata 'selected' agar pilihan
                                        dropdown Jurusan otomatis terpilih sesuai jurusan mahasiswa yang sedang login!
     4. data-role="start" & "end"     : Penanda untuk JavaScript agar Tanggal Selesai (end) otomatis dikunci tidak boleh
                                        dipilih lebih awal daripada Tanggal Mulai (start). -->
<section class="page active" id="page-outbound">
  <div class="wrap">
    <div class="crumb">
      <a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a>
      /
      <a href="<?= $awalanJalur ?>outbound-user.php" data-go="outbound">Outbound</a>
      /
      <b>Form</b>
    </div>

    <div class="fhead">
      <h2 class="ftitle">Form<em>Outbound</em></h2>
      <div class="progress">
        <span><i></i></span>
        <b>0%</b>
      </div>
      <p class="fsub" data-i18n="ob_sub">Pengurusan dokumen yang memerlukan izin negara untuk civitas PNJ: paspor, visa, dan surat izin keluar negeri.</p>
    </div>

    <form class="shell" id="f-outbound" action="process/generate-surat.php" method="POST" enctype="multipart/form-data" data-mod="OUTBOUND" novalidate>
      <div class="sec">
        <span class="num">01</span>
        <h3 data-i18n="o_s1">Data Mahasiswa</h3>
        <i class="dash"></i>
      </div>

      <div class="grid">
        <div class="f">
          <label data-i18n="o_nama">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" required placeholder="Contoh: Muhammad Farhan" data-auto="name" value="<?= $nilaiNamaLengkap ?>">
        </div>

        <div class="f">
          <label data-i18n="o_nim">NIM</label>
          <input type="text" name="nim" required placeholder="Contoh: 2107411001" inputmode="numeric" value="<?= $nilaiNim ?>">
        </div>

        <div class="f">
          <label data-i18n="o_tmp_lahir">Tempat Lahir</label>
          <input type="text" name="tempat_lahir" required placeholder="Contoh: Jakarta" value="<?= $nilaiTempatLahir ?>">
        </div>

        <div class="f">
          <label data-i18n="o_tgl_lahir">Tanggal Lahir</label>
          <input type="date" name="tanggal_lahir" required value="<?= $nilaiTanggalLahir ?>">
        </div>

        <div class="f">
          <label data-i18n="o_jur">Jurusan</label>
          <select name="jurusan" required>
            <option value="" data-i18n="sel_pilih">Pilih…</option>
            <option value="Teknik Sipil" data-i18n="u_sipil" <?= strcasecmp($nilaiJurusan, 'Teknik Sipil') === 0 ? 'selected' : '' ?>>Teknik Sipil</option>
            <option value="Teknik Mesin" data-i18n="u_mesin" <?= strcasecmp($nilaiJurusan, 'Teknik Mesin') === 0 ? 'selected' : '' ?>>Teknik Mesin</option>
            <option value="Teknik Elektro" data-i18n="u_elek" <?= strcasecmp($nilaiJurusan, 'Teknik Elektro') === 0 ? 'selected' : '' ?>>Teknik Elektro</option>
            <option value="Teknik Informatika dan Komputer" data-i18n="u_tik" <?= strcasecmp($nilaiJurusan, 'Teknik Informatika dan Komputer') === 0 ? 'selected' : '' ?>>Teknik Informatika dan Komputer</option>
            <option value="Akuntansi" data-i18n="u_akun" <?= strcasecmp($nilaiJurusan, 'Akuntansi') === 0 ? 'selected' : '' ?>>Akuntansi</option>
            <option value="Administrasi Niaga" data-i18n="u_niaga" <?= strcasecmp($nilaiJurusan, 'Administrasi Niaga') === 0 ? 'selected' : '' ?>>Administrasi Niaga</option>
            <option value="Teknik Grafika dan Penerbitan" data-i18n="u_grafika" <?= strcasecmp($nilaiJurusan, 'Teknik Grafika dan Penerbitan') === 0 ? 'selected' : '' ?>>Teknik Grafika dan Penerbitan</option>
            <option value="Pascasarjana" data-i18n="u_pasca" <?= strcasecmp($nilaiJurusan, 'Pascasarjana') === 0 ? 'selected' : '' ?>>Pascasarjana</option>
          </select>
        </div>

        <div class="f">
          <label data-i18n="o_prodi">Program Studi</label>
          <input type="text" name="program_studi" required placeholder="Contoh: D4 Teknik Informatika" data-i18n-ph="o_ph_prodi" value="<?= $nilaiProgramStudi ?>">
        </div>

        <div class="f">
          <label data-i18n="p_paspor">Nomor Paspor</label>
          <input type="text" name="no_paspor" placeholder="Contoh: C1234567" value="<?= $nilaiNomorPaspor ?>">
        </div>

        <div class="f">
          <label data-i18n="o_semester">Semester</label>
          <input type="text" name="semester" required placeholder="Contoh: 5" inputmode="numeric">
        </div>

        <div class="f">
          <label data-i18n="o_thn_akademik">Tahun Akademik</label>
          <input type="text" name="tahun_akademik" required placeholder="Contoh: 2025/2026" value="<?= $nilaiTahunAkademik ?>">
        </div>

        <div class="f">
          <label data-i18n="o_wa">Nomor HP</label>
          <input type="tel" name="no_hp" required placeholder="Contoh: 081234567890" inputmode="tel" value="<?= $nilaiNomorTelepon ?>">
        </div>

        <div class="f full">
          <label data-i18n="o_email">Email PNJ</label>
          <input type="email" name="email" required placeholder="Contoh: nama@mhsw.pnj.ac.id" data-auto="email" value="<?= $nilaiEmail ?>">
        </div>
      </div>

      <div class="sec">
        <span class="num">02</span>
        <h3 data-i18n="o_s2">Data Program</h3>
        <i class="dash"></i>
      </div>

      <div class="grid">
        <div class="f full">
          <label data-i18n="o_jl">Jenis Layanan</label>
          <select name="jenis_layanan" id="outboundJenisLayanan" required>
            <option value="" data-i18n="o_jl_pilih">Pilih Jenis Layanan</option>
            <option value="rekomendasi_visa">Recommendation Letter for Visa Application (Surat Pengantar Visa)</option>
            <option value="rekomendasi_pembuatan_paspor">Rekomendasi Pembuatan Paspor</option>
            <option value="director_recommendation_letter">Director Recommendation Letter</option>
            <option value="statement_of_enrollment">Statement of Enrollment</option>
          </select>
        </div>

        <div class="f">
          <label data-i18n="o_kat">Kategori Program</label>
          <select name="kategori_program" required>
            <option value="" data-i18n="o_kat_pilih">Pilih kategori program</option>
            <option value="IISMA">IISMA</option>
            <option value="Exchange/Student Mobility" data-i18n="o_k_ex">Exchange/Student Mobility</option>
            <option value="Short Course">Short Course</option>
            <option value="Joint Degree">Joint Degree</option>
            <option value="Internship/Magang Internasional" data-i18n="o_k_int">Internship/Magang Internasional</option>
            <option value="Program Liugong Scholarship to China.">Program Liugong Scholarship to China.</option>
            <option value="Program Exchange Student dengan Gumi University, Korea Selatan">Program Exchange Student dengan Gumi University, Korea Selatan</option>
            <option value="Program Intense 3+1 ST.John University, Taiwan">Program Intense 3+1 ST.John University, Taiwan</option>
            <option value="Program 2+1+1 Liuzhou Polytechnic University, China">Program 2+1+1 Liuzhou Polytechnic University, China</option>
            <option value="Program 1+1+1 Liugong - LZPU">Program 1+1+1 Liugong - LZPU</option>
            <option value="Program Intense - National United University">Program Intense - National United University</option>
          </select>
        </div>

        <div class="f">
          <label data-i18n="o_univ">Universitas / Perusahaan Tujuan</label>
          <input type="text" name="institusi_tujuan" required placeholder="Contoh: University of Tsukuba / Toyota Motor Corp." data-i18n-ph="o_ph_univ">
        </div>

        <div class="f">
          <label data-i18n="l_negara">Negara Tujuan</label>
          <input type="text" name="negara_tujuan" required placeholder="Contoh: Jepang" data-i18n-ph="ph_negara">
        </div>

        <div class="f">
          <label data-i18n="o_mulai">Durasi Program: Tanggal Mulai</label>
          <input type="date" name="tanggal_mulai" required data-role="start">
        </div>

        <div class="f">
          <label data-i18n="o_selesai">Durasi Program: Tanggal Selesai</label>
          <input type="date" name="tanggal_selesai" required data-role="end">
        </div>
      </div>

      <div class="sec">
        <span class="num">03</span>
        <h3 data-i18n="s_upload2">Upload Dokumen</h3>
        <i class="dash"></i>
      </div>

      <div class="grid">
        <div class="f">
          <div class="lrow">
            <label data-i18n="o_d_trans">Transkrip Nilai Akademik</label>
          </div>
          <div class="drop">
            <input type="file" name="file_transkrip" required accept=".pdf,.jpg,.jpeg,.png">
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
            <label data-i18n="o_d_rek">Surat Rekomendasi dari Jurusan / Kaprodi</label>
          </div>
          <div class="drop">
            <input type="file" name="file_pengantar_jurusan" required accept=".pdf,.jpg,.jpeg,.png">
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
            <label data-i18n="o_d_ortu">Surat Izin Orang Tua / Wali (LoA / Undangan)</label>
          </div>
          <div class="drop">
            <input type="file" name="file_loa_undangan" required accept=".pdf,.jpg,.jpeg,.png">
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
            <label data-i18n="o_d_pasp">Paspor Aktif / KTM / KTP</label>
          </div>
          <div class="drop">
            <input type="file" name="file_ktm_ktp" required accept=".pdf,.jpg,.jpeg,.png">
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

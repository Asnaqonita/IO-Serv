<?php
/**
 * ============================================================================
 * HALAMAN LAYANAN PDLN — PERJALANAN DINAS LUAR NEGERI (pdln-user.php)
 * ============================================================================
 * Halo Tim! File ini menangani seluruh fitur modul PDLN untuk Sivitas (Dosen/Tendik)
 * maupun Mahasiswa PNJ dalam satu halaman terpadu yang memiliki 4 sub-panel:
 *
 * 1. `#psub-dash` (Dashboard PDLN):
 *    Menampilkan 3 kartu pintasan aksi, 3 kotak statistik KPI (Total SP Setneg,
 *    Paspor Dinas, Laporan), grafik Donut Distribusi Status, peringkat Top Negara
 *    Tujuan, Highlight Bulan Ini, serta akordeon Panduan & Template dokumen.
 *
 * 2. `#psub-input` (Form Input Pengajuan PDLN):
 *    Formulir utama `#f-pdln` yang terdiri dari 4 bagian:
 *    - Bagian 01 : Identitas Pemohon (otomatis menampilkan blok Mahasiswa atau
 *                  blok Sivitas Dosen/Tendik sesuai role akun yang sedang login,
 *                  lengkap dengan fitur Auto-Fill dari profil database).
 *    - Bagian 02 : Detail Kegiatan Luar Negeri (Nama & Jenis Kegiatan, Negara &
 *                  Institusi Tujuan, Tanggal Berangkat & Pulang, Sumber Dana).
 *    - Bagian 03 : Upload Dokumen PDLN (12 kotak drag & drop dokumen persyaratan,
 *                  lengkap dengan tombol Template dan badge Opsional / Jika Ada).
 *    - Bagian 04 : Data Peserta Kegiatan (`Peserta 1` beserta upload KTP & Paspor,
 *                  ditambah tombol `+ TAMBAH PESERTA` untuk menambah hingga 10 peserta).
 *
 * 3. `#psub-progress` (Tabel Progress Pengajuan PDLN):
 *    Tabel pemantauan status & persentase progres pengajuan PDLN lengkap dengan
 *    fitur pencarian kata kunci, filter jabatan, filter status, urutan, dan pagination.
 *
 * 4. `#psub-laporan` (Form Laporan Kegiatan PDLN):
 *    Formulir untuk mengunggah laporan hasil kegiatan, foto dokumentasi, dan
 *    sertifikat setelah perjalanan dinas luar negeri selesai dilaksanakan.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/process/get-profil.php';
require_once __DIR__ . '/process/pdln-statistik.php';

$idPenggunaSesi    = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
$idDatabaseValid   = !empty($idPenggunaSesi) && ctype_digit((string)$idPenggunaSesi) && (int)$idPenggunaSesi > 0 && (int)$idPenggunaSesi <= 2147483647;
if ($idDatabaseValid) {
    $profilPengguna = getFreshUserProfile($koneksiDatabase, (int)$idPenggunaSesi);
}
$profilPengguna    = !empty($profilPengguna) ? $profilPengguna : ($_SESSION['user'] ?? []);
$dataPemohonAktif  = (!empty($profilPengguna['id_user'])) ? $profilPengguna : [];

// Akun tamu luar negeri (eksternal) atau pengunjung belum login tetap bisa masuk ke halaman
// Dashboard PDLN; seluruh sub-menu, akordeon, dan form PDLN dikunci lewat JS + pop-up modal.
$adalahEksternalPdln = !empty($dataPemohonAktif['role'])
    && in_array(strtolower(trim((string)$dataPemohonAktif['role'])), ['eksternal', 'mhl', 'mahasiswa_luar'], true);
if ($adalahEksternalPdln) {
    $dataPemohonAktif = [];
}

// Tarik daftar pengajuan & statistik PDLN dari PostgreSQL:
// - Pengunjung belum login, akun simulasi SSO, maupun akun eksternal menerima statistik global PDLN PNJ (read-only).
// - Akun Mahasiswa / Sivitas PNJ terdaftar menerima statistik miliknya sendiri.
$pakaiStatistikGlobalPdln = !$idDatabaseValid || $adalahEksternalPdln;
$statistikPdlnPengguna    = getPdlnDashboardStats(
    $koneksiDatabase,
    $pakaiStatistikGlobalPdln ? null : (int)$idPenggunaSesi
);
$daftarPengajuanPdln = $statistikPdlnPengguna['items'] ?? [];

// Simpan salinan flash message untuk alert banner (toast tetap diproses otomatis oleh includes/footer.php)
$pesanKesalahanPdln = $_SESSION['error'] ?? null;
$pesanBerhasilPdln  = $_SESSION['success'] ?? null;

/*
 * Deteksi apakah user yang login adalah Mahasiswa atau Sivitas (Dosen/Tendik) untuk menyesuaikan Bagian 01:
 * - strtolower(trim(...)) mengubah teks role menjadi huruf kecil semua dan membuang spasi berlebih.
 * - $adalahMahasiswaPdln akan bernilai TRUE jika yang login adalah Mahasiswa, dan FALSE jika Dosen/Tendik.
 * - Karena Bagian 01 punya 2 blok formulir: Blok 1A (khusus Mahasiswa) dan Blok 1B (khusus Dosen/Tendik).
 *   Kalau yang login Dosen ($adalahMahasiswaPdln = false), maka Blok 1A disembunyikan (display:none) DAN semua inputnya
 *   diberi atribut `disabled` (dimatikan) supaya browser tidak menagih input NIM mahasiswa saat Dosen klik Submit!
 *   Begitu juga sebaliknya kalau yang login adalah Mahasiswa.
 */
$peranPdlnMentah       = strtolower(trim((string)($dataPemohonAktif['role'] ?? 'sivitas')));
$adalahMahasiswaPdln   = ($peranPdlnMentah === 'mahasiswa');
$nilaiKategoriPemohon  = $adalahMahasiswaPdln ? 'mahasiswa' : 'sivitas';

// Siapkan variabel auto-fill untuk kolom identitas pemohon di Bagian 01 (diamankan dengan htmlspecialchars)
$nilaiPdlnNama         = htmlspecialchars((string)($dataPemohonAktif['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnNim          = htmlspecialchars((string)($dataPemohonAktif['nim'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnNip          = htmlspecialchars((string)($dataPemohonAktif['nip'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnNidn         = htmlspecialchars((string)($dataPemohonAktif['nidn'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnJurusan      = htmlspecialchars((string)($dataPemohonAktif['jurusan'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnProgramStudi = htmlspecialchars((string)($dataPemohonAktif['prodi'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnJabatan      = htmlspecialchars((string)($dataPemohonAktif['jabatan'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnPangkat      = htmlspecialchars((string)($dataPemohonAktif['pangkat_golongan'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnUnitKerja    = htmlspecialchars((string)($dataPemohonAktif['unit_kerja'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnPaspor       = htmlspecialchars((string)($dataPemohonAktif['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnTelepon      = htmlspecialchars((string)($dataPemohonAktif['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8');
$nilaiPdlnEmail        = htmlspecialchars((string)($dataPemohonAktif['email_pnj'] ?? $dataPemohonAktif['email'] ?? ''), ENT_QUOTES, 'UTF-8');

include 'includes/header.php';
?>
<!-- PENJELASAN KODE KHUSUS DI HALAMAN PDLN INI:
     1. Sub-menu PDLN (.psubbar) & 4 Panel (.psub):
        Halaman PDLN punya 4 layar di dalam 1 file: Dashboard (#psub-dash), Input Pengajuan (#psub-input),
        Progress (#psub-progress), dan Laporan Kegiatan (#psub-laporan). Hanya panel yang punya class
        "psub active" yang tampil di layar; perpindahannya diatur oleh fungsi showSub() di script.js.
     2. Tanda kurung siku `[]` pada nama input peserta (contoh: name="nama_peserta[]", name="nip[]"):
        Kenapa pakai `[]` di belakang namanya? Karena dalam 1 pengajuan PDLN bisa ada banyak peserta
        (Peserta 1, Peserta 2, dst. saat tombol "+ TAMBAH PESERTA" diklik). Tanda `[]` memberitahu PHP
        agar mengumpulkan semua nama peserta tersebut menjadi satu daftar (Array), bukan saling menimpa!
     3. window.PDLN_PROGRESS_DATA = json_encode(...):
        Mengubah daftar pengajuan PDLN dari array PHP menjadi format JSON JavaScript supaya bisa
        langsung digambar menjadi Grafik Donut SVG dan Tabel Progress oleh script.js. -->
<!-- ============ PDLN ============ -->
<section class="page active" id="page-pdln">

  <div class="psubbar" id="psubbar">
    <div class="psb-in">
      <div class="psb-aux" aria-label="Panduan dan template">
        <a href="#pdln/panduan" data-go="pdln/panduan"><svg class="ic"><use href="#i-book"/></svg><span data-i18n="s_panduan">Panduan</span></a>
        <a href="#pdln/template" data-go="pdln/template"><svg class="ic"><use href="#i-folder"/></svg><span data-i18n="s_template">Template</span></a>
      </div>
      <nav class="psb-main" aria-label="Menu PDLN">
        <a href="#pdln/input" data-go="pdln/input" data-sub="input" data-i18n="s_input">Input Pengajuan</a>
        <a href="#pdln/progress" data-go="pdln/progress" data-sub="progress" data-i18n="s_progress">Progress</a>
        <a href="#pdln/laporan" data-go="pdln/laporan" data-sub="laporan" data-i18n="s_laporan">Laporan Kegiatan</a>
      </nav>
    </div>
  </div>

  <!-- ===== 1. DASHBOARD PDLN ===== -->
  <div class="psub active" id="psub-dash">
    <div class="wrap">
      <div class="crumb"><a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a> / <b>PDLN</b></div>
      <div class="fhead">
        <h2 class="ftitle">Dashboard<em>PDLN</em></h2>
        <p class="fsub" data-i18n="d_sub">Ringkasan pengajuan Perjalanan Dinas Luar Negeri PNJ: status, negara tujuan, dan aktivitas terbaru.</p>
      </div>

      <div class="acts">
        <article class="acard first">
          <span class="ai"><svg class="ic"><use href="#i-send"/></svg></span>
          <h3 data-i18n="a1_t">Ajukan PDLN</h3>
          <p data-i18n="a1_d">Isi data kegiatan, peserta, dan unggah dokumen pendukung dalam satu form terpadu.</p>
          <button type="button" class="btn main" data-go="pdln/input" data-i18n="s_input">Input Pengajuan</button>
        </article>
        <article class="acard">
          <span class="ai"><svg class="ic"><use href="#i-pie"/></svg></span>
          <h3 data-i18n="a2_t">Cek Progress</h3>
          <p data-i18n="a2_d">Lihat status, persentase progres, dan catatan admin dari pengajuan yang sudah masuk.</p>
          <button type="button" class="btn ghost" data-go="pdln/progress" data-i18n="a2_b">Lihat Daftar</button>
        </article>
        <article class="acard">
          <span class="ai"><svg class="ic"><use href="#i-doc"/></svg></span>
          <h3 data-i18n="s_laporan">Laporan Kegiatan</h3>
          <p data-i18n="a3_d">Kegiatan sudah selesai? Unggah laporan dan dokumentasi agar pengajuan dinyatakan tuntas.</p>
          <button type="button" class="btn ghost" data-go="pdln/laporan" data-i18n="a3_b">Isi Laporan</button>
        </article>
      </div>

      <div class="kpis">
        <div class="kpi"><span class="k-l" data-i18n="kp1_l">Total SP Setneg</span><b class="k-v" id="kp-setneg"><?= (int)($statistikPdlnPengguna['total_sp_setneg'] ?? 0) ?></b><span class="k-s" data-i18n="kp1_s">SP Setneg terbit</span></div>
        <div class="kpi"><span class="k-l" data-i18n="kp2_l">Total Paspor Dinas</span><b class="k-v" id="kp-paspor"><?= (int)($statistikPdlnPengguna['total_paspor'] ?? 0) ?></b><span class="k-s" data-i18n="kp2_s">Diproses &amp; selesai</span></div>
        <div class="kpi"><span class="k-l" data-i18n="kp3_l">Total Laporan</span><b class="k-v" id="kp-laporan"><?= (int)($statistikPdlnPengguna['total_laporan'] ?? 0) ?></b><span class="k-s" data-i18n="kp3_s">Laporan diterima</span></div>
      </div>

      <div class="panels">
        <section class="panel"><h3 data-i18n="p_status">Distribusi Status</h3><div id="donutBox"></div></section>
        <section class="panel"><h3 data-i18n="p_neg">Top Negara Tujuan</h3><div id="rankBox"></div></section>
        <section class="panel"><h3 data-i18n="p_hl">Highlight Bulan Ini</h3><div id="hlBox"></div></section>
      </div>
    </div>

    <section class="pinfo" id="pinfo">
      <div class="pinfo-in">
        <details class="acc" id="acc-panduan">
          <summary><i class="chev"></i><span data-i18n="s_panduan">Panduan</span></summary>
          <div class="gsteps">
            <div class="gs"><span class="n">1</span><h4 data-i18n="gd1_t">Ambil Template Berkas</h4><p data-i18n="gd1_d">Buka bagian Template di bawah halaman ini untuk melihat daftar format resmi.</p></div>
            <div class="gs"><span class="n">2</span><h4 data-i18n="gd2_t">Isi Form Pengajuan</h4><p data-i18n="gd2_d">Lengkapi data kegiatan dan peserta dengan benar di menu Input Pengajuan.</p></div>
            <div class="gs"><span class="n">3</span><h4 data-i18n="gd3_t">Unggah Dokumen Wajib</h4><p data-i18n="gd3_d">Upload berkas bertanda bintang merah (*). Jika disetujui, Anda perlu memproses Paspor Dinas dan Exit Permit.</p></div>
            <div class="gs"><span class="n">4</span><h4 data-i18n="gd4_t">Pantau &amp; Laporkan</h4><p data-i18n="gd4_d">Pantau progres di menu Progress. Setelah kegiatan selesai, kirim laporan lewat menu Laporan Kegiatan.</p></div>
          </div>
        </details>

        <details class="acc" id="acc-template">
          <summary><i class="chev"></i><span data-i18n="s_template">Template</span></summary>
          <ul class="tpls">
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_mou">Draft MoU / MoA</span><button type="button" class="tpl" data-tpl="mou"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_jadwal">Jadwal Kegiatan</span><button type="button" class="tpl" data-tpl="jadwal"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_tor">TOR Kegiatan</span><button type="button" class="tpl" data-tpl="tor"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_biaya">Surat Pernyataan Pembiayaan</span><button type="button" class="tpl" data-tpl="pembiayaan"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_memo">Memo Persetujuan</span><button type="button" class="tpl" data-tpl="memo"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_relevansi">Surat Keterangan Relevansi</span><button type="button" class="tpl" data-tpl="relevansi"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_tugas">Surat Tugas</span><button type="button" class="tpl" data-tpl="tugas"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_undangan">Undangan</span><button type="button" class="tpl" data-tpl="undangan"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="d_setneg">Surat Persetujuan Setneg</span><button type="button" class="tpl" data-tpl="setneg"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
            <li><svg class="ic"><use href="#i-doc"/></svg><span data-i18n="s_laporan">Laporan Kegiatan</span><button type="button" class="tpl" data-tpl="laporan"><span data-i18n="b_buka">Buka</span><svg class="ic"><use href="#i-ext"/></svg></button></li>
          </ul>
        </details>
      </div>
    </section>
  </div>

  <!-- ===== 2. INPUT PENGAJUAN (form PDLN) ===== -->
  <div class="psub" id="psub-input">
    <div class="wrap">
      <div class="crumb"><a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a> / <a href="#pdln" data-go="pdln">PDLN</a> / <b data-i18n="s_input">Input Pengajuan</b></div>
      <div class="fhead">
        <h2 class="ftitle">Form<em>PDLN</em></h2>
        <div class="progress"><span><i></i></span><b>0%</b></div>
        <p class="fsub" data-i18n="pdln_sub">Pengajuan Perjalanan Dinas Luar Negeri (PDLN) Politeknik Negeri Jakarta. Isi identitas pemohon, detail kegiatan luar negeri, dan unggah 7 berkas syarat pengajuan Setneg.</p>
      </div>

      <?php if (!empty($pesanKesalahanPdln)): ?>
        <div class="flash-alert err">
          <?= htmlspecialchars((string)$pesanKesalahanPdln, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($pesanBerhasilPdln)): ?>
        <div class="flash-alert ok">
          <?= htmlspecialchars((string)$pesanBerhasilPdln, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form class="shell" id="f-pdln" action="process/pdln-submit.php" method="POST" enctype="multipart/form-data" data-mod="PDLN" data-ok-n="okN_pdln" data-ok-go="pdln/progress" data-ok-gok="goProg" novalidate>
        <input type="hidden" name="kategori_pemohon" id="pdlnKategoriPemohon" value="<?= htmlspecialchars($nilaiKategoriPemohon, ENT_QUOTES, 'UTF-8') ?>">

        <div class="sec">
          <span class="num">01</span>
          <h3 id="pdln-sec1-title"><?= $adalahMahasiswaPdln ? 'Identitas Pemohon (Mahasiswa PNJ)' : 'Identitas Pemohon (Sivitas PNJ — Dosen & Tendik)' ?></h3>
          <i class="dash"></i>
        </div>

        <!-- 1A. BLOK KHUSUS ROLE MAHASISWA -->
        <div id="pdln-fields-mahasiswa" class="grid<?= $adalahMahasiswaPdln ? '' : ' is-hidden' ?>">
          <div class="f">
            <label data-i18n="o_nama">Nama Lengkap Mahasiswa</label>
            <input type="text" name="nama_lengkap" id="pdlnMhsNama" required data-k="pnama" value="<?= $nilaiPdlnNama ?>" <?= !$adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="o_nim">NIM (Nomor Induk Mahasiswa)</label>
            <input type="text" name="nim" id="pdlnMhsNim" required inputmode="numeric" value="<?= $nilaiPdlnNim ?>" <?= !$adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="o_jur">Jurusan</label>
            <input type="text" name="jurusan" id="pdlnMhsJurusan" required placeholder="Contoh: Teknik Informatika dan Komputer" value="<?= $nilaiPdlnJurusan ?>" <?= !$adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="o_prodi">Program Studi</label>
            <input type="text" name="prodi" id="pdlnMhsProdi" required placeholder="Contoh: D4 Teknik Informatika" value="<?= $nilaiPdlnProgramStudi ?>" <?= !$adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="p_paspor">Nomor Paspor</label>
            <input type="text" name="no_paspor" id="pdlnMhsPaspor" required placeholder="Cth. C1234567 atau -" value="<?= $nilaiPdlnPaspor ?>" <?= !$adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="o_wa">Nomor HP</label>
            <input type="tel" name="no_hp" id="pdlnMhsHp" required inputmode="tel" placeholder="08xx xxxx xxxx" value="<?= $nilaiPdlnTelepon ?>" <?= !$adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f full">
            <label data-i18n="o_email">Email Resmi PNJ</label>
            <input type="email" name="email_pemohon" id="pdlnMhsEmail" required placeholder="nama@mhsw.pnj.ac.id" value="<?= $nilaiPdlnEmail ?>" <?= !$adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>
        </div>

        <!-- 1B. BLOK KHUSUS ROLE SIVITAS / DOSEN & TENDIK -->
        <div id="pdln-fields-sivitas" class="grid<?= !$adalahMahasiswaPdln ? '' : ' is-hidden' ?>">
          <div class="f">
            <label data-i18n="p_nama">Nama Lengkap &amp; Gelar</label>
            <input type="text" name="nama_lengkap" id="pdlnCivNama" required data-k="pnama" value="<?= $nilaiPdlnNama ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label>NIP (Nomor Induk Pegawai)</label>
            <input type="text" name="nip_pemohon" id="pdlnCivNip" required placeholder="Isi strip (-) jika PPPK/Non PNS" data-i18n-ph="ph_nip" value="<?= $nilaiPdlnNip ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label>NIDN (Khusus Dosen / Opsional)</label>
            <input type="text" name="nidn" id="pdlnCivNidn" placeholder="Kosongkan atau isi (-) jika Tendik" value="<?= $nilaiPdlnNidn ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="p_namajab">Jabatan (Dosen / Tendik)</label>
            <input type="text" name="jabatan" id="pdlnCivJabatan" required placeholder="Contoh: Dosen PNJ - Lektor Kepala / Tendik" data-k="pjab" value="<?= $nilaiPdlnJabatan ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label>Pangkat / Golongan</label>
            <input type="text" name="pangkat_golongan" id="pdlnCivPangkat" placeholder="Contoh: Pembina / IV/a (Opsional)" value="<?= $nilaiPdlnPangkat ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="l_unit">Unit Kerja / Jurusan Homebase</label>
            <input type="text" name="unit_kerja" id="pdlnCivUnit" required placeholder="Contoh: Jurusan Teknik Elektro / KUI" value="<?= $nilaiPdlnUnitKerja ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="p_paspor">Nomor Paspor</label>
            <input type="text" name="no_paspor" id="pdlnCivPaspor" required placeholder="Cth. C1234567 atau -" value="<?= $nilaiPdlnPaspor ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f">
            <label data-i18n="p_telp">Nomor HP</label>
            <input type="tel" name="no_hp" id="pdlnCivHp" required inputmode="tel" placeholder="08xx xxxx xxxx" value="<?= $nilaiPdlnTelepon ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>

          <div class="f full">
            <label data-i18n="l_email">Email Resmi PNJ (@pnj.ac.id)</label>
            <input type="email" name="email_pnj" id="pdlnCivEmail" required placeholder="nama@pnj.ac.id" value="<?= $nilaiPdlnEmail ?>" <?= $adalahMahasiswaPdln ? 'disabled' : '' ?>>
          </div>
        </div>

        <div class="sec"><span class="num">02</span><h3 data-i18n="s_data">Detail Kegiatan Luar Negeri</h3><i class="dash"></i></div>
        <div class="grid">
          <div class="f">
            <label data-i18n="l_nama_keg">Nama Kegiatan</label>
            <input type="text" name="nama_kegiatan" required maxlength="150" placeholder="Nama konferensi, seminar, studi banding, dsb." data-i18n-ph="ph_namakeg" data-k="kegiatan">
          </div>

          <div class="f">
            <label data-i18n="l_jenis">Jenis Kegiatan</label>
            <select name="jenis_kegiatan" required>
              <option value="" data-i18n="sel_jenis">Pilih jenis kegiatan</option>
              <option value="Studi Banding / Kunjungan" data-i18n="k_studi">Studi Banding / Kunjungan</option>
              <option value="Seminar / Konferensi" data-i18n="k_konf">Seminar / Konferensi</option>
              <option value="Pelatihan / Workshop" data-i18n="k_latih">Pelatihan / Workshop</option>
              <option value="Penelitian / Riset Kolaborasi" data-i18n="k_riset">Penelitian / Riset Kolaborasi</option>
              <option value="Pertukaran Dosen / Mahasiswa" data-i18n="k_tukar">Pertukaran Dosen / Mahasiswa</option>
              <option value="Lainnya" data-i18n="k_lain">Lainnya</option>
            </select>
          </div>

          <div class="f">
            <label data-i18n="l_negara">Negara Tujuan</label>
            <input type="text" name="negara_tujuan" required maxlength="50" placeholder="Contoh: Jepang" data-i18n-ph="ph_negara" data-k="tempat">
          </div>

          <div class="f">
            <label data-i18n="l_inst">Institusi Tujuan</label>
            <input type="text" name="institusi_tujuan" required maxlength="150" placeholder="Nama universitas / lembaga tujuan" data-i18n-ph="ph_inst">
          </div>

          <div class="f">
            <label data-i18n="l_berangkat">Tanggal Berangkat</label>
            <input type="date" name="tgl_berangkat" required data-role="start">
          </div>

          <div class="f">
            <label data-i18n="l_kembali">Tanggal Pulang</label>
            <input type="date" name="tgl_pulang" required data-role="end">
          </div>

          <div class="f full">
            <label data-i18n="l_biaya">Sumber Dana / Pembiayaan</label>
            <select name="sumber_dana" required>
              <option value="" data-i18n="sel_pilih">Pilih sumber dana…</option>
              <option value="DIPA PNJ / Anggaran Institusi" data-i18n="bi_inst">DIPA PNJ / Anggaran Institusi</option>
              <option value="Beasiswa / Hibah" data-i18n="bi_bea">Beasiswa / Hibah</option>
              <option value="Penyelenggara / Mitra Luar Negeri" data-i18n="bi_pen">Penyelenggara / Mitra Luar Negeri</option>
              <option value="Biaya Mandiri" data-i18n="bi_mandiri">Biaya Mandiri</option>
            </select>
          </div>
        </div>

        <div class="sec"><span class="num">03</span><h3 data-i18n="s_upload">Upload Dokumen PDLN</h3><i class="dash"></i></div>
        <div class="grid">
          <div class="f">
            <div class="lrow"><label data-i18n="d_tor">TOR Kegiatan</label><button type="button" class="tpl" data-tpl="tor" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_tor" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_memo">Memo Persetujuan</label><button type="button" class="tpl" data-tpl="memo" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_memo" accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_tugas">Surat Tugas</label><button type="button" class="tpl" data-tpl="tugas" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_surat_tugas" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_undangan">Undangan</label><button type="button" class="tpl" data-tpl="undangan" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_undangan" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_jadwal">Jadwal Kegiatan</label><button type="button" class="tpl" data-tpl="jadwal" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_jadwal" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_setneg">Surat Persetujuan Setneg</label><button type="button" class="tpl" data-tpl="setneg" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_setneg" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_relevansi">Surat Keterangan Relevansi</label><button type="button" class="tpl" data-tpl="relevansi" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_relevansi" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_biaya">Surat Pernyataan Pembiayaan</label><button type="button" class="tpl" data-tpl="pembiayaan" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_pembiayaan" required accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_mou">Draft MoU / MoA</label><span class="bdg" data-i18n="b_opt">Opsional</span><button type="button" class="tpl" data-tpl="mou" data-i18n="b_tpl">Template</button></div>
            <div class="drop">
              <input type="file" name="file_mou" accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_brosur">Brosur</label><span class="bdg" data-i18n="b_opt">Opsional</span></div>
            <div class="drop">
              <input type="file" name="file_brosur" accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_regis">Bukti Registrasi</label><span class="bdg" data-i18n="b_opt">Opsional</span></div>
            <div class="drop">
              <input type="file" name="file_bukti_reg" accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>

          <div class="f">
            <div class="lrow"><label data-i18n="d_clear">Clearance Letter</label><span class="bdg" data-i18n="b_ada">Jika ada</span></div>
            <div class="drop">
              <input type="file" name="file_clearance" accept=".pdf,.jpg,.jpeg,.png">
              <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
              <ul class="files"></ul>
            </div>
          </div>
        </div>

        <div class="sec"><span class="num">04</span><h3 data-i18n="s_peserta">Data Peserta Kegiatan</h3><i class="dash"></i></div>
        <div class="plist" id="pl-pdln" data-variant="pdln">
          <div class="pcard">
            <div class="p-head">
              <h4><span data-i18n="peserta">Peserta</span> <span class="pn">1</span></h4>
            </div>
            <div class="grid">
              <div class="f">
                <label data-i18n="p_nama">Nama Lengkap &amp; Gelar</label>
                <input type="text" name="nama_peserta[]" required data-k="pnama">
              </div>

              <div class="f">
                <label>NIP</label>
                <input type="text" name="nip[]" required placeholder="Isi strip (-) jika PPPK/Non PNS" data-i18n-ph="ph_nip">
              </div>

              <div class="f">
                <label data-i18n="p_nik">NIK</label>
                <input type="text" name="nik[]" required inputmode="numeric" maxlength="16">
              </div>

              <div class="f">
                <label data-i18n="p_paspor">Nomor Paspor</label>
                <input type="text" name="no_paspor_peserta[]" required>
              </div>

              <div class="f">
                <label data-i18n="p_jenjab">Jenis Jabatan</label>
                <select name="kategori_jabatan[]" required data-k="pjab">
                  <option value="" data-i18n="j_pilih">Pilih jabatan</option>
                  <option value="Dosen" data-i18n="j_dosen">Dosen</option>
                  <option value="Tenaga Kependidikan" data-i18n="j_tendik">Tenaga Kependidikan</option>
                  <option value="Pimpinan" data-i18n="j_pimp">Pimpinan</option>
                  <option value="Mahasiswa" data-i18n="j_mhs">Mahasiswa</option>
                </select>
              </div>

              <div class="f">
                <label data-i18n="p_namajab">Nama Jabatan</label>
                <input type="text" name="jabatan[]" required placeholder="Sesuai tertera dalam surat" data-i18n-ph="ph_namajab">
              </div>

              <div class="f">
                <label data-i18n="p_email">Email Peserta</label>
                <input type="email" name="email[]" required>
              </div>

              <div class="f">
                <label data-i18n="p_telp">Nomor Telepon</label>
                <input type="tel" name="no_telp[]" required inputmode="tel">
              </div>

              <div class="f">
                <div class="lrow"><label data-i18n="p_ktp">KTP</label></div>
                <div class="drop">
                  <input type="file" name="ktp[]" accept=".pdf,.jpg,.jpeg,.png">
                  <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
                  <ul class="files"></ul>
                </div>
              </div>

              <div class="f">
                <div class="lrow"><label data-i18n="p_pasf">Paspor</label></div>
                <div class="drop">
                  <input type="file" name="paspor[]" accept=".pdf,.jpg,.jpeg,.png">
                  <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div>
                  <ul class="files"></ul>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="more">
          <span class="ask" data-i18n="p_more">Apakah ada peserta lainnya?</span>
          <button type="button" class="btn ghost" id="add-pdln" data-i18n="p_add">+ Tambah Peserta</button>
        </div>

        <div class="actions">
          <span class="hint" data-i18n="hint_req">* wajib diisi</span>
          <button type="button" class="btn ghost" data-reset data-i18n="batal">Batal</button>
          <button type="submit" class="btn main" data-i18n="kirim">Kirim Pengajuan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===== 3. PROGRESS ===== -->
  <div class="psub" id="psub-progress">
    <div class="wrap">
      <div class="crumb"><a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a> / <a href="#pdln" data-go="pdln">PDLN</a> / <b data-i18n="s_progress">Progress</b></div>
      <div class="fhead">
        <h2 class="ftitle">Progress<em data-i18n="pr_em">Pengajuan</em></h2>
        <p class="fsub" data-i18n="pr_sub">Pantau status, persentase progres, dan catatan verifikasi dari Admin.</p>
      </div>

      <?php if (!empty($pesanBerhasilPdln)): ?>
        <div class="flash-alert ok">
          <?= htmlspecialchars((string)$pesanBerhasilPdln, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <div class="flt">
        <div class="f fs"><span class="si"><svg class="ic"><use href="#i-search"/></svg></span><input type="search" id="fq" autocomplete="off" placeholder="Cari nama, kegiatan, atau negara tujuan..." data-i18n-ph="f_ph" aria-label="Cari"></div>
        <div class="f"><select id="fjab" aria-label="Jabatan">
          <option value="" data-i18n="f_jab">Semua Jabatan</option>
          <option value="dosen" data-i18n="j_dosen">Dosen</option>
          <option value="tendik" data-i18n="j_tendik">Tenaga Kependidikan</option>
          <option value="pimpinan" data-i18n="j_pimp">Pimpinan</option>
          <option value="mahasiswa" data-i18n="j_mhs">Mahasiswa</option></select></div>
        <div class="f"><select id="fst" aria-label="Status">
          <option value="" data-i18n="f_st">Semua Status</option>
          <option value="proses" data-i18n="f_st_proses">Sedang Proses (semua tahap)</option>
          <option value="baru" data-i18n="st_baru">Baru Diajukan (0%)</option>
          <option value="verifikasi" data-i18n="st_verifikasi">Verifikasi Dokumen (20%)</option>
          <option value="proses_kampus" data-i18n="st_proses_kampus">Proses Pimpinan PNJ (40%)</option>
          <option value="setneg" data-i18n="st_setneg">Menunggu Setneg (60%)</option>
          <option value="proses_akhir" data-i18n="st_proses_akhir">Penerbitan Izin (80%)</option>
          <option value="disetujui" data-i18n="st_disetujui">Disetujui (100%)</option>
          <option value="ditolak" data-i18n="st_ditolak">Ditolak</option></select></div>
        <div class="f"><select id="fso" aria-label="Urutkan">
          <option value="new" data-i18n="so_new">Terbaru</option>
          <option value="old" data-i18n="so_old">Terlama</option>
          <option value="az" data-i18n="so_az">Nama kegiatan A–Z</option>
          <option value="prog" data-i18n="so_prog">Progres tertinggi</option></select></div>
        <button type="button" class="btn ghost" id="fre" data-i18n="f_reset">Reset</button>
      </div>

      <div class="tbox">
        <div class="twrap">
          <table class="ptbl">
            <thead><tr>
              <th data-i18n="th_no">No</th><th data-i18n="th_keg">Nama Kegiatan</th><th data-i18n="th_pes">Nama Peserta</th><th data-i18n="th_jab">Jabatan</th>
              <th data-i18n="th_tmp">Tempat Kegiatan</th><th data-i18n="th_aju">Diajukan</th><th data-i18n="th_st">Status</th><th data-i18n="th_prog">Progress</th><th data-i18n="th_cat">Catatan / Aksi</th>
            </tr></thead>
            <tbody id="ptb"></tbody>
          </table>
        </div>
        <div class="empty" id="pEmpty" hidden>
          <b data-i18n="emp_t">Tidak ada pengajuan yang cocok</b>
          <p data-i18n="emp_d">Ubah kata kunci atau filter, lalu coba lagi.</p>
          <button type="button" class="btn ghost" id="fre2" data-i18n="f_reset">Reset</button>
        </div>
        <div class="tfoot"><span id="pInfo"></span><div class="pager" id="pPager"></div></div>
      </div>
    </div>
  </div>
  <script>
    window.PDLN_PROGRESS_DATA = <?= json_encode(array_values($daftarPengajuanPdln), JSON_UNESCAPED_UNICODE) ?>;
  </script>

  <!-- ===== 4. LAPORAN KEGIATAN ===== -->
  <div class="psub" id="psub-laporan">
    <div class="wrap">
      <div class="crumb"><a href="<?= $awalanJalur ?>index.php" data-go="home" data-i18n="n_home">Beranda</a> / <a href="#pdln" data-go="pdln">PDLN</a> / <b data-i18n="s_laporan">Laporan Kegiatan</b></div>
      <div class="fhead">
        <h2 class="ftitle">Form<em data-i18n="lp_em">Laporan</em></h2>
        <div class="progress"><span><i></i></span><b>0%</b></div>
        <p class="fsub" data-i18n="lp_sub">Laporkan hasil kegiatan PDLN yang sudah disetujui dan telah dilaksanakan.</p>
      </div>

      <form class="shell" id="f-laporan" action="process/pdln-laporan.php" method="POST" enctype="multipart/form-data" data-mod="LAPORAN" data-ok-t="okT_lap" data-ok-n="okN_lap" data-ok-go="pdln" data-ok-gok="goDash" data-ok-ak="againRep" novalidate>
        <div class="sec"><span class="num">01</span><h3 data-i18n="lp_s1">Data Laporan</h3><i class="dash"></i></div>
        <div class="grid">
          <div class="f full"><label data-i18n="lp_rel">Pengajuan Terkait</label><select id="lpRel" name="id_pdln" required></select></div>
          <div class="f full"><label data-i18n="lp_email">Email Pelapor</label><input type="email" name="email" required placeholder="contoh@pnj.ac.id" data-auto="email" value="<?= $nilaiPdlnEmail ?>"></div>
          <div class="f"><label data-i18n="lp_mulai">Tanggal Pelaksanaan Mulai</label><input type="date" name="tgl_berangkat" required data-role="start"></div>
          <div class="f"><label data-i18n="lp_selesai">Tanggal Pelaksanaan Selesai</label><input type="date" name="tgl_pulang" required data-role="end"></div>
          <div class="f full"><label data-i18n="lp_hasil">Ringkasan Hasil Kegiatan</label><textarea name="ringkasan_hasil" required placeholder="Jelaskan kegiatan yang dilaksanakan dan hasil utamanya..." data-i18n-ph="lp_ph1"></textarea></div>
          <div class="f full"><label data-i18n="lp_capaian">Capaian &amp; Tindak Lanjut bagi PNJ</label><textarea name="tindak_lanjut" required placeholder="Tuliskan capaian, kerja sama, atau manfaat yang diperoleh..." data-i18n-ph="lp_ph2"></textarea></div>
        </div>

        <div class="sec"><span class="num">02</span><h3 data-i18n="s_upload2">Upload Dokumen</h3><i class="dash"></i></div>
        <div class="grid">
          <div class="f"><div class="lrow"><label data-i18n="lp_d_lap">Laporan Kegiatan</label><button type="button" class="tpl" data-tpl="laporan" data-i18n="b_tpl">Template</button></div><div class="drop"><input type="file" name="file_laporan_akhir" required accept=".pdf,.jpg,.jpeg,.png"><div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div><ul class="files"></ul></div></div>
          <div class="f"><div class="lrow"><label data-i18n="lp_d_doc">Dokumentasi Kegiatan (foto)</label></div><div class="drop"><input type="file" name="dokumentasi_kegiatan" required accept=".pdf,.jpg,.jpeg,.png"><div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div><ul class="files"></ul></div></div>
          <div class="f"><div class="lrow"><label data-i18n="lp_d_sert">Surat Persetujuan Setneg / Sertifikat</label><span class="bdg" data-i18n="b_opt">Opsional</span></div><div class="drop"><input type="file" name="file_sp_setneg_user" accept=".pdf,.jpg,.jpeg,.png"><div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span><small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div><ul class="files"></ul></div></div>
        </div>

        <div class="actions">
          <span class="hint" data-i18n="hint_req">* wajib diisi</span>
          <button type="button" class="btn ghost" data-reset data-i18n="batal">Batal</button>
          <button type="submit" class="btn main" data-i18n="kirim_lap">Kirim Laporan</button>
        </div>
      </form>
    </div>
  </div>

</section>
<?php include 'includes/footer.php'; ?>

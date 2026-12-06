<?php
/**
 * ============================================================================
 * SUB-PANEL 02: RIWAYAT PENGAJUAN & KARTU IDENTITAS KUI (profil-user/pengajuan.php)
 * ============================================================================
 * Halo Tim! File ini menampilkan halaman "02 Riwayat Pengajuan" di dalam Portal Akun.
 *
 * ALUR KERJA FILE INI:
 * 1. Penjaga Akses Langsung (`if (empty($inProfilIndex))`):
 *    Kalau ada yang membuka URL `localhost/PBL-IO_SERVICE/profil-user/pengajuan.php`
 *    secara langsung di browser, otomatis diarahkan lewat `profil-user/index.php`
 *    dengan `$_GET['tab'] = 'pengajuan'` supaya header, CSS, sidebar kiri, dan
 *    footer tetap terpasang rapi (tidak polos/pecah).
 * 2. Baris Atas (`.pengajuan-top-grid`):
 *    - Kartu Kiri  : Ringkasan Status Dokumen & tombol pintasan "+ BUAT PENGAJUAN BARU"
 *                    yang otomatis menyesuaikan role (Outbound / PDLN / Inbound).
 *    - Kartu Kanan : Kartu Identitas Virtual KUI (`I/O PNJ IDENTITY`) berwarna gelap
 *                    yang menampilkan nama pemegang akun, NIM/NIP/Paspor, dan status ACTIVE.
 * 3. Baris Bawah (`.shell` -> `02 Riwayat Pengajuan`):
 *    Menampilkan daftar berkas pengajuan pengguna lengkap dengan badge kategori,
 *    status verifikasi, persentase progress, dan tombol aksi ("Lihat Detail" / "Unduh SP PDF").
 * ============================================================================
 */
// PENJELASAN PENJAGA AKSES LANGSUNG (`if (empty($inProfilIndex))`):
// File `pengajuan.php` ini aslinya adalah "potongan isi" untuk kolom sebelah kanan di `profil-user/index.php`.
// Kalau teman kelompok atau user membuka `localhost/PBL-IO_SERVICE/profil-user/pengajuan.php` secara langsung,
// variabel `$inProfilIndex` pasti masih kosong. Maka kita titipkan `$_GET['tab'] = 'pengajuan'` lalu kita
// panggil `index.php` dan `return` (berhenti di sini), supaya halaman tampil lengkap dengan CSS, Header, dan Sidebar!
if (empty($diDalamIndeksProfil)) {
    $_GET['tab'] = 'pengajuan';
    require __DIR__ . '/index.php';
    return;
}

$profilPengguna     = $profilPengguna ?? ($_SESSION['user'] ?? []);
$riwayatPengajuan   = $riwayatPengajuan ?? [];
$peranKartuProfil   = $peranKartuProfil ?? 'mahasiswa';
$namaPadaKartu      = $namaPadaKartu ?? trim((string)($profilPengguna['nama_lengkap'] ?? ''));

if ($peranKartuProfil === 'sivitas') {
    $labelIdentitasKartu = $labelIdentitasKartu ?? 'Nomor Induk Pegawai (NIP/NIDN)';
    $nilaiIdentitasKartu = $nilaiIdentitasKartu ?? (string)($profilPengguna['nip'] ?? $profilPengguna['id'] ?? '-');
    $tautanTombolAjukan  = $tautanTombolAjukan ?? '../pdln-user.php#pdln/input';
    $teksTombolAjukan    = $teksTombolAjukan ?? '+ PENGAJUAN PDLN BARU';
} elseif ($peranKartuProfil === 'eksternal') {
    $labelIdentitasKartu = $labelIdentitasKartu ?? 'Nomor Paspor (Passport Number)';
    $nilaiIdentitasKartu = $nilaiIdentitasKartu ?? (string)($profilPengguna['no_paspor'] ?? $profilPengguna['id'] ?? '-');
    $tautanTombolAjukan  = $tautanTombolAjukan ?? '../inbound-user.php';
    $teksTombolAjukan    = $teksTombolAjukan ?? '+ APPLY INBOUND REQUEST';
} else {
    $labelIdentitasKartu = $labelIdentitasKartu ?? 'Nomor Induk Mahasiswa (NIM)';
    $nilaiIdentitasKartu = $nilaiIdentitasKartu ?? (string)($profilPengguna['nim'] ?? $profilPengguna['id'] ?? '-');
    $tautanTombolAjukan  = $tautanTombolAjukan ?? '../outbound-user.php';
    $teksTombolAjukan    = $teksTombolAjukan ?? '+ BUAT PENGAJUAN';
}
?>
<section id="pane-pengajuan" class="profile-pane">

  <div class="pengajuan-top-grid">

    <div class="shell pengajuan-summary-card">
      <div class="pengajuan-summary-top">
        <div>
          <span class="bdg" id="dash-badge-status">STATUS DOKUMEN</span>
          <h4 class="pengajuan-summary-count" id="dash-active-count" data-real-count="<?= count($riwayatPengajuan) ?>"><?= count($riwayatPengajuan) . ' Berkas Terdaftar' ?></h4>
          <p class="pengajuan-summary-desc" id="dash-active-desc"><?= !empty($riwayatPengajuan) ? 'Pantau progres verifikasi atau unduh dokumen layanan yang telah selesai.' : 'Belum ada berkas pengajuan aktif. Klik tombol di bawah untuk membuat pengajuan baru.' ?></p>
        </div>
        <div class="pengajuan-summary-ico">
          <svg width="24" height="24"><use href="#i-docok"/></svg>
        </div>
      </div>
      <div class="pengajuan-summary-cta">
        <a id="btn-buat-pengajuan" href="<?= htmlspecialchars($tautanTombolAjukan, ENT_QUOTES, 'UTF-8') ?>" class="btn main btn-block-link">
          <?= htmlspecialchars($teksTombolAjukan, ENT_QUOTES, 'UTF-8') ?>
        </a>
      </div>
    </div>

    <div class="kui-card">
      <div class="kui-card-top">
        <span class="kui-card-brand">I<b>/</b>O <span>PNJ IDENTITY</span></span>
        <span class="kui-card-badge" id="card-badge"><?= htmlspecialchars(strtoupper($peranKartuProfil), ENT_QUOTES, 'UTF-8') ?></span>
      </div>
      <div class="kui-card-mid">
        <p class="kui-card-label">Nama Pemegang / Cardholder</p>
        <p class="kui-card-name" id="card-name"><?= htmlspecialchars(strtoupper($namaPadaKartu ?: '-'), ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <div class="kui-card-bot">
        <div>
          <p class="kui-card-label" id="card-id-label"><?= htmlspecialchars($labelIdentitasKartu, ENT_QUOTES, 'UTF-8') ?></p>
          <p class="kui-card-id" id="card-id-val"><?= htmlspecialchars($nilaiIdentitasKartu ?: '-', ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="kui-card-status">
          <svg width="12" height="12"><circle cx="6" cy="6" r="5"/></svg>
          <span id="card-status-text">ACTIVE</span>
        </div>
      </div>
    </div>

  </div>

  <div class="shell">
    <div class="sec">
      <span class="num">02</span>
      <h3 id="pane-history-title">Riwayat Pengajuan</h3>
      <i class="dash"></i>
    </div>

    <?php if (!empty($riwayatPengajuan)): ?>
      <?php foreach ($riwayatPengajuan as $itemPengajuan): ?>
        <?php if (($itemPengajuan['kategori'] ?? '') === 'PDLN'): ?>
          <?php
          $lokasiRelatifSpFinal = trim((string)($itemPengajuan['file_sp_final'] ?? ''));
          $tersediaSpPdf        = $lokasiRelatifSpFinal !== '' && file_exists(__DIR__ . '/../' . $lokasiRelatifSpFinal);
          $kelompokStatus       = $itemPengajuan['status_group'] ?? 'proses';
          ?>
          <div class="profile-sub-item">
            <div class="profile-sub-info">
              <h4><?= htmlspecialchars($itemPengajuan['judul'] ?? '-', ENT_QUOTES, 'UTF-8') ?></h4>
              <p><?= htmlspecialchars($itemPengajuan['deskripsi'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="profile-sub-act wrap-act">
              <div class="profile-prog-box">
                <span class="profile-prog-lbl">Progress</span>
                <b class="profile-prog-val"><?= (int)($itemPengajuan['progress'] ?? 0) ?>%</b>
              </div>
              <a href="../pdln-user.php#pdln/progress" class="btn main btn-sm-act">
                Lihat Progress
              </a>
              <?php if ($tersediaSpPdf): ?>
                <a href="../<?= htmlspecialchars($lokasiRelatifSpFinal, ENT_QUOTES, 'UTF-8') ?>" download="<?= htmlspecialchars(basename($lokasiRelatifSpFinal), ENT_QUOTES, 'UTF-8') ?>" class="btn main btn-sm-act">
                  Unduh SP PDF
                </a>
              <?php endif; ?>
            </div>
          </div>
          <?php else: ?>
          <?php
          $apakahItemInbound = (($itemPengajuan['kategori'] ?? '') === 'INBOUND');
          $tipePreviewItem   = $apakahItemInbound ? 'inbound' : 'outbound';
          $idItemSurat       = $apakahItemInbound
              ? (int)($itemPengajuan['id_inbound'] ?? 0)
              : (int)($itemPengajuan['id_outbound'] ?? 0);
          // PENJELASAN PENGECEKAN SURAT RESMI BER-TTD DI SISI PEMOHON:
          // - $lokasiRelatifResmi diambil dari kolom file_surat_resmi (Outbound) atau file_loa_resmi (Inbound).
          // - file_exists() memastikan file PDF resminya benar-benar ada secara fisik di server
          //   sebelum menampilkan badge status hijau dan tombol "Unduh Surat Resmi (TTD)".
          // - Selama admin belum mengunggah surat resmi ($tersediaFileResmi === false), badge status
          //   tidak ditampilkan agar tampilan kartu riwayat tetap bersih.
          $lokasiRelatifPdf   = ltrim(trim((string)($itemPengajuan['file_pdf'] ?? '')), '/');
          $lokasiRelatifDocx  = ltrim(trim((string)($itemPengajuan['file_docx'] ?? '')), '/');
          $lokasiRelatifResmi = ltrim(trim((string)($itemPengajuan['file_surat_resmi'] ?? '')), '/');
          $catatanAdminItem   = trim((string)($itemPengajuan['catatan_admin'] ?? ''));
          $statusItemTeks     = trim((string)($itemPengajuan['status'] ?? 'Sedang Diproses'));
          $tersediaFilePdf    = $lokasiRelatifPdf !== '' && file_exists(__DIR__ . '/../' . $lokasiRelatifPdf);
          $tersediaFileDocx   = $lokasiRelatifDocx !== '' && file_exists(__DIR__ . '/../' . $lokasiRelatifDocx);
          $tersediaFileResmi  = $lokasiRelatifResmi !== '' && file_exists(__DIR__ . '/../' . $lokasiRelatifResmi);
          ?>
          <div class="profile-sub-item">
            <div class="profile-sub-info">
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
                <span class="bdg" style="font-size:10.5px;padding:3px 10px;transform:none;font-style:normal"><?= htmlspecialchars((string)($itemPengajuan['kategori'] ?? 'OUTBOUND'), ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($tersediaFileResmi): ?>
                  <span style="font-size:11.5px;font-weight:700;padding:2px 8px;border:1px solid #0A7A4B;background:#E6F7EE;color:#0A7A4B">
                    <?= htmlspecialchars($statusItemTeks, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                <?php endif; ?>
              </div>
              <h4><?= htmlspecialchars($itemPengajuan['judul'] ?? '-', ENT_QUOTES, 'UTF-8') ?></h4>
              <p><?= htmlspecialchars($itemPengajuan['deskripsi'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>
              <?php if ($catatanAdminItem !== ''): ?>
                <p style="margin-top:6px;padding:6px 10px;background:var(--t50);border-left:3px solid var(--t500);font-size:12.5px;color:var(--t900)">
                  <b>Catatan Admin KUI:</b> <?= htmlspecialchars($catatanAdminItem, ENT_QUOTES, 'UTF-8') ?>
                </p>
              <?php endif; ?>
            </div>
            <div class="profile-sub-act wrap-act">
              <?php if ($tersediaFileResmi): ?>
                <a href="../<?= htmlspecialchars($lokasiRelatifResmi, ENT_QUOTES, 'UTF-8') ?>" download="<?= htmlspecialchars(basename($lokasiRelatifResmi), ENT_QUOTES, 'UTF-8') ?>" class="btn main btn-sm-act">
                  Unduh Surat Resmi (TTD)
                </a>
                <a href="../<?= htmlspecialchars($lokasiRelatifResmi, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn ghost btn-sm-link">
                  Lihat Resmi &#8599;
                </a>
              <?php endif; ?>
              <?php if ($idItemSurat > 0): ?>
                <a href="../preview-surat.php?type=<?= $tipePreviewItem ?>&amp;id=<?= $idItemSurat ?>" class="btn <?= $tersediaFileResmi ? 'ghost btn-sm-link' : 'main btn-sm-act' ?>">
                  <?= $tersediaFileResmi ? 'Lihat Draf' : 'Preview &amp; Edit' ?>
                </a>
              <?php endif; ?>
              <?php if ($tersediaFilePdf && !$tersediaFileResmi): ?>
                <a href="../<?= htmlspecialchars($lokasiRelatifPdf, ENT_QUOTES, 'UTF-8') ?>" download="<?= htmlspecialchars(basename($lokasiRelatifPdf), ENT_QUOTES, 'UTF-8') ?>" class="btn ghost btn-sm-link">
                  Download PDF
                </a>
              <?php endif; ?>
              <?php if ($tersediaFileDocx): ?>
                <a href="../<?= htmlspecialchars($lokasiRelatifDocx, ENT_QUOTES, 'UTF-8') ?>" download="<?= htmlspecialchars(basename($lokasiRelatifDocx), ENT_QUOTES, 'UTF-8') ?>" class="btn ghost btn-sm-link">
                  Word (.docx)
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="profile-empty-state">
        <p>Belum ada riwayat pengajuan yang tercatat untuk akun Anda.</p>
      </div>
    <?php endif; ?>

  </div>
</section>

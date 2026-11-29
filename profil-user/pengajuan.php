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
if (empty($inProfilIndex)) {
    $_GET['tab'] = 'pengajuan';
    require __DIR__ . '/index.php';
    return;
}

$profil           = $profil ?? ($_SESSION['user'] ?? []);
$riwayatPengajuan = $riwayatPengajuan ?? [];
$roleCard         = $roleCard ?? 'mahasiswa';
$cardName         = $cardName ?? trim((string)($profil['nama_lengkap'] ?? ''));

if ($roleCard === 'sivitas') {
    $cardIdLabel  = $cardIdLabel ?? 'Nomor Induk Pegawai (NIP/NIDN)';
    $cardIdVal    = $cardIdVal ?? (string)($profil['nip'] ?? $profil['id'] ?? '-');
    $btnApplyHref = $btnApplyHref ?? '../pdln-user.php#pdln/input';
    $btnApplyText = $btnApplyText ?? '+ PENGAJUAN PDLN BARU';
} elseif ($roleCard === 'eksternal') {
    $cardIdLabel  = $cardIdLabel ?? 'Nomor Paspor (Passport Number)';
    $cardIdVal    = $cardIdVal ?? (string)($profil['no_paspor'] ?? $profil['id'] ?? '-');
    $btnApplyHref = $btnApplyHref ?? '../inbound-user.php';
    $btnApplyText = $btnApplyText ?? '+ APPLY INBOUND REQUEST';
} else {
    $cardIdLabel  = $cardIdLabel ?? 'Nomor Induk Mahasiswa (NIM)';
    $cardIdVal    = $cardIdVal ?? (string)($profil['nim'] ?? $profil['id'] ?? '-');
    $btnApplyHref = $btnApplyHref ?? '../outbound-user.php';
    $btnApplyText = $btnApplyText ?? '+ BUAT PENGAJUAN OUTBOUND';
}
?>
<section id="pane-pengajuan" class="profile-pane">

  <div class="pengajuan-top-grid">

    <div class="shell" style="padding:28px 24px;display:flex;flex-direction:column;justify-content:space-between;">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;">
        <div>
          <span class="bdg" id="dash-badge-status">STATUS DOKUMEN</span>
          <h4 style="font:700 28px/1.2 var(--serif);color:var(--t900);margin-top:8px;" id="dash-active-count">1 Berkas Aktif</h4>
          <p style="font-size:13px;color:var(--muted);margin-top:4px;" id="dash-active-desc">Dokumen permohonan sedang dalam proses verifikasi tim KUI PNJ.</p>
        </div>
        <div style="width:48px;height:48px;flex-shrink:0;background:var(--t100);display:grid;place-items:center;border:1.5px solid var(--t400);color:var(--t700);">
          <svg width="24" height="24" style="fill:none;stroke:currentColor;stroke-width:2"><use href="#i-docok"/></svg>
        </div>
      </div>
      <div style="margin-top:24px;">
        <a id="btn-buat-pengajuan" href="<?= htmlspecialchars($btnApplyHref, ENT_QUOTES, 'UTF-8') ?>" class="btn main" style="width:100%;text-align:center;text-decoration:none;">
          <?= htmlspecialchars($btnApplyText, ENT_QUOTES, 'UTF-8') ?>
        </a>
      </div>
    </div>

    <div class="kui-card">
      <div class="kui-card-top">
        <span class="kui-card-brand">I<b>/</b>O <span>PNJ IDENTITY</span></span>
        <span class="kui-card-badge" id="card-badge"><?= htmlspecialchars(strtoupper($roleCard), ENT_QUOTES, 'UTF-8') ?></span>
      </div>
      <div class="kui-card-mid">
        <p class="kui-card-label">Nama Pemegang / Cardholder</p>
        <p class="kui-card-name" id="card-name"><?= htmlspecialchars(strtoupper($cardName ?: '-'), ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <div class="kui-card-bot">
        <div>
          <p class="kui-card-label" id="card-id-label"><?= htmlspecialchars($cardIdLabel, ENT_QUOTES, 'UTF-8') ?></p>
          <p class="kui-card-id" id="card-id-val"><?= htmlspecialchars($cardIdVal ?: '-', ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="kui-card-status">
          <svg width="12" height="12" style="fill:currentColor"><circle cx="6" cy="6" r="5"/></svg>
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
      <?php foreach ($riwayatPengajuan as $item): ?>
        <div class="profile-sub-item">
          <div class="profile-sub-info">
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <span class="bdg" style="background:var(--y);color:var(--t900);"><?= htmlspecialchars($item['kategori'] ?? 'LAYANAN') ?></span>
              <span class="st g-proses" style="font-size:11.5px;"><?= htmlspecialchars($item['status'] ?? 'Sedang Proses') ?></span>
            </div>
            <h4><?= htmlspecialchars($item['judul'] ?? '-') ?></h4>
            <p><?= htmlspecialchars($item['deskripsi'] ?? '-') ?></p>
          </div>
          <div class="profile-sub-act">
            <div style="text-align:right;">
              <span style="font-size:12px;color:var(--muted);display:block;">Progress</span>
              <b style="color:var(--t700);font-size:15px;"><?= htmlspecialchars((string)($item['progress'] ?? '0')) ?>%</b>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <!-- 1. Riwayat Mahasiswa (Outbound) -->
      <div id="history-items-mahasiswa" class="role-history-group" style="<?= $roleCard === 'mahasiswa' ? 'display:block;' : 'display:none;' ?>">
        <div class="profile-sub-item">
          <div class="profile-sub-info">
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <span class="bdg" style="background:var(--y);color:var(--t900);">OUTBOUND</span>
              <span class="st g-proses" style="font-size:11.5px;">Sedang Dicek KUI</span>
            </div>
            <h4>Permohonan Rekomendasi Paspor &amp; Visa</h4>
            <p>Tujuan: Universiti Teknologi Malaysia (UTM) · Kategori: Student Mobility / IISMA · Tanggal Pengajuan: 10 Nov 2026</p>
          </div>
          <div class="profile-sub-act">
            <div style="text-align:right;">
              <span style="font-size:12px;color:var(--muted);display:block;">Progress</span>
              <b style="color:var(--t700);font-size:15px;">40%</b>
            </div>
            <button type="button" class="btn ghost" style="padding:8px 16px;font-size:11.5px;" onclick="toast('Membuka rincian pengajuan rekomendasi paspor...')">Lihat Detail</button>
          </div>
        </div>
      </div>

      <!-- 2. Riwayat Civitas (PDLN) -->
      <div id="history-items-civitas" class="role-history-group" style="<?= $roleCard === 'sivitas' ? 'display:block;' : 'display:none;' ?>">
        <div class="profile-sub-item">
          <div class="profile-sub-info">
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <span class="bdg" style="background:var(--t600);color:#fff;">PDLN</span>
              <span class="st g-disetujui" style="font-size:11.5px;">Surat SP Terbit</span>
            </div>
            <h4>Izin Setneg: Seminar Internasional IEEE ICEEE</h4>
            <p>Tujuan: Berlin, Jerman · Jenis: Konferensi Ilmiah · No. SP: 241/SP-PDLN/PNJ/2026 · Sumber Biaya: DIPA PNJ</p>
          </div>
          <div class="profile-sub-act">
            <div style="text-align:right;">
              <span style="font-size:12px;color:var(--muted);display:block;">Progress</span>
              <b style="color:var(--t700);font-size:15px;">100%</b>
            </div>
            <button type="button" class="btn main" style="padding:8px 16px;font-size:11.5px;" onclick="toast('Mengunduh Surat Persetujuan (SP) PDF...')">Unduh SP PDF</button>
          </div>
        </div>
      </div>

      <!-- 3. Riwayat Mahasiswa Luar (Inbound) -->
      <div id="history-items-eksternal" class="role-history-group" style="<?= $roleCard === 'eksternal' ? 'display:block;' : 'display:none;' ?>">
        <div class="profile-sub-item">
          <div class="profile-sub-info">
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <span class="bdg" style="background:var(--t400);color:var(--t900);">INBOUND</span>
              <span class="st g-proses" style="font-size:11.5px;">Awaiting LoA Signature</span>
            </div>
            <h4>Joint Research Collaboration Visit</h4>
            <p>Host Department: PNJ TIK · Home University: NIT Gunma College (Japan) · Ref: INB-2026-089</p>
          </div>
          <div class="profile-sub-act">
            <div style="text-align:right;">
              <span style="font-size:12px;color:var(--muted);display:block;">Progress</span>
              <b style="color:var(--t700);font-size:15px;">60%</b>
            </div>
            <button type="button" class="btn ghost" style="padding:8px 16px;font-size:11.5px;" onclick="toast('Opening Inbound application details...')">View Details</button>
          </div>
        </div>
      </div>
    <?php endif; ?>

  </div>
</section>

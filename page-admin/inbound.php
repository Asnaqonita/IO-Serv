<?php
/**
 * ============================================================================
 * HALAMAN KELOLA PENGAJUAN INBOUND — ADMIN KUI (page-admin/inbound.php)
 * ============================================================================
 * Halo Tim! File ini menampilkan tabel daftar pengajuan Inbound dari tamu luar negeri,
 * mahasiswa asing, atau mitra institusi internasional yang akan berkunjung ke PNJ.
 *
 * ALUR KERJA FILE INI:
 * 1. Menampilkan informasi Nama Tamu & Nomor Paspor, Institusi & Negara Asal,
 *    Agenda di PNJ, Jadwal Kunjungan, serta Status Verifikasi.
 * 2. Tombol "Periksa" pada kolom aksi akan membuka pop-up `modal-check.php`
 *    agar petugas KUI bisa memeriksa berkas paspor dan memperbarui statusnya.
 * ============================================================================
 */
$daftarInbound = $daftarInbound ?? [];
include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<section class="page active" id="tab-inbound">
  <div class="wrap">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>Inbound</b></div>
    <div class="fhead">
      <div>
        <h2 class="ftitle">Data<em>Inbound</em></h2>
        <p class="fsub">Pengajuan pihak eksternal dan luar negeri untuk kunjungan, kolaborasi, atau kegiatan di PNJ.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn main" style="padding:8px 16px;font-size:11.5px">Semua (3)</button>
        <button type="button" class="btn ghost" style="padding:8px 16px;font-size:11.5px">Tamu Akademik</button>
        <button type="button" class="btn ghost" style="padding:8px 16px;font-size:11.5px">Mitra Industri</button>
      </div>
    </div>

    <div class="tbox">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px dashed var(--t300)">
        <div style="display:flex;align-items:center;gap:12px">
          <div class="sec" style="margin:0"><span class="num">02</span></div>
          <h3 style="font:700 19px var(--serif);color:var(--t900)">Daftar Tamu &amp; Mitra Inbound</h3>
        </div>
      </div>
      <div class="twrap">
        <table class="ptbl">
          <thead>
            <tr>
              <th>Nama Tamu &amp; Paspor</th>
              <th>Institusi &amp; Asal Negara</th>
              <th>Agenda di PNJ</th>
              <th>Jadwal Kunjungan</th>
              <th>Status</th>
              <th style="text-align:right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($daftarInbound)): ?>
              <?php foreach ($daftarInbound as $barisInbound): ?>
                <tr>
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($barisInbound['full_name'] ?? $barisInbound['nama_lengkap'] ?? '-') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px">Paspor: <?= htmlspecialchars($barisInbound['no_paspor'] ?? '-') ?></small>
                  </td>
                  <td><?= htmlspecialchars(($barisInbound['home_institution'] ?? '-') . ' (' . ($barisInbound['country_origin'] ?? $barisInbound['negara_asal'] ?? '-') . ')') ?></td>
                  <td><b><?= htmlspecialchars($barisInbound['jenis_kegiatan'] ?? $barisInbound['nama_program'] ?? '-') ?></b></td>
                  <td><?= htmlspecialchars($barisInbound['tgl_kedatangan'] ?? '-') ?></td>
                  <td><span class="st g-proses"><?= htmlspecialchars($barisInbound['status_inbound'] ?? 'Baru Masuk') ?></span></td>
                  <td style="text-align:right">
                    <button type="button" onclick="openCheckModal('<?= htmlspecialchars($barisInbound['full_name'] ?? $barisInbound['nama_lengkap'] ?? '', ENT_QUOTES) ?>', 'Eksternal (Paspor: <?= htmlspecialchars($barisInbound['no_paspor'] ?? '', ENT_QUOTES) ?>)', 'Inbound', '<?= htmlspecialchars($barisInbound['jenis_kegiatan'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($barisInbound['country_origin'] ?? $barisInbound['negara_asal'] ?? '', ENT_QUOTES) ?>')" class="btn main" style="padding:6px 14px;font-size:11.5px">Periksa</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td>
                  <b style="color:var(--t900)">Kenji Takahashi</b>
                  <small style="display:block;color:var(--muted);font-size:12.5px">Paspor: TK8891201</small>
                </td>
                <td>NIT Gunma College (Jepang)</td>
                <td><b>Kunjungan Riset Lab TIK</b></td>
                <td>01 Des 2026</td>
                <td><span class="st g-proses">Baru Masuk</span></td>
                <td style="text-align:right">
                  <button type="button" onclick="openCheckModal('Kenji Takahashi', 'Eksternal (Paspor: TK8891201 - Jepang)', 'Inbound', 'Kunjungan Riset Lab TIK', 'Jepang')" class="btn main" style="padding:6px 14px;font-size:11.5px">Periksa</button>
                </td>
              </tr>
              <tr>
                <td>
                  <b style="color:var(--t900)">Sarah Jenkins, Ph.D.</b>
                  <small style="display:block;color:var(--muted);font-size:12.5px">Paspor: US4410982</small>
                </td>
                <td>University of Melbourne (Australia)</td>
                <td><b>Guest Lecture Energi Terbarukan</b></td>
                <td>15 Jan 2027</td>
                <td><span class="st g-disetujui">Disetujui ✓</span></td>
                <td style="text-align:right">
                  <button type="button" onclick="openCheckModal('Sarah Jenkins, Ph.D.', 'Eksternal (Australia)', 'Inbound', 'Guest Lecture Energi Terbarukan', 'Australia')" class="btn ghost" style="padding:6px 14px;font-size:11.5px">Detail</button>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php
include 'modal-check.php';
include '../includes/admin-footer.php';
?>

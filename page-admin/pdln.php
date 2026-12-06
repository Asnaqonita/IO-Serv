<?php
/**
 * ============================================================================
 * HALAMAN KELOLA PENGAJUAN PDLN — ADMIN KUI (page-admin/pdln.php)
 * ============================================================================
 * Menampilkan statistik ringkas dan tabel daftar pengajuan Perjalanan Dinas Luar
 * Negeri (PDLN) secara dinamis dari tabel `pdln` di PostgreSQL.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../process/pdln-statistik.php';

$statistikPdln = [
    'total_pengajuan' => 0,
    'total_sp_setneg' => 0,
    'total_laporan'   => 0,
    'per_group'       => ['proses' => 0, 'disetujui' => 0, 'ditolak' => 0],
    'items'           => [],
];

try {
    $statistikPdln = getPdlnDashboardStats($koneksiDatabase, null);
} catch (Throwable $abaikanKesalahan) {
}

$daftarPdln        = $statistikPdln['items'] ?? [];
$jumlahSeluruhPdln = count($daftarPdln);
$jumlahSeminar     = 0;
$jumlahRiset       = 0;

foreach ($daftarPdln as &$itemPdln) {
    $teksGabunganJenis = strtolower(trim(($itemPdln['jenis_kegiatan'] ?? '') . ' ' . ($itemPdln['nama_kegiatan'] ?? '')));
    if (strpos($teksGabunganJenis, 'seminar') !== false || strpos($teksGabunganJenis, 'konferensi') !== false) {
        $itemPdln['filter_kat'] = 'seminar';
        $jumlahSeminar++;
    } elseif (
        strpos($teksGabunganJenis, 'riset') !== false ||
        strpos($teksGabunganJenis, 'penelitian') !== false ||
        strpos($teksGabunganJenis, 'workshop') !== false ||
        strpos($teksGabunganJenis, 'pelatihan') !== false
    ) {
        $itemPdln['filter_kat'] = 'riset';
        $jumlahRiset++;
    } else {
        $itemPdln['filter_kat'] = 'lainnya';
    }
}
unset($itemPdln);

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<section class="page active" id="tab-pdln">
  <div class="wrap admin-pdln-wide">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>PDLN</b></div>
    <div class="fhead">
      <div>
        <h2 class="ftitle">Data<em>PDLN</em></h2>
        <p class="fsub">Pengajuan Perjalanan Dinas Luar Negeri dosen, tendik, &amp; mahasiswa untuk seminar, studi banding, dan riset.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn main pdln-flt-btn" data-kat="all" onclick="filterAdminPdln('all')" style="padding:8px 16px;font-size:11.5px">Semua (<?= (int)$jumlahSeluruhPdln ?>)</button>
        <button type="button" class="btn ghost pdln-flt-btn" data-kat="seminar" onclick="filterAdminPdln('seminar')" style="padding:8px 16px;font-size:11.5px">Seminar (<?= (int)$jumlahSeminar ?>)</button>
        <button type="button" class="btn ghost pdln-flt-btn" data-kat="riset" onclick="filterAdminPdln('riset')" style="padding:8px 16px;font-size:11.5px">Riset &amp; Workshop (<?= (int)$jumlahRiset ?>)</button>
      </div>
    </div>

    <!-- KARTU STATISTIK REAL-TIME PDLN -->
    <div class="kpis" style="margin-bottom:24px">
      <div class="kpi">
        <span class="k-l">Total Pengajuan PDLN</span>
        <b class="k-v"><?= (int)($statistikPdln['total_pengajuan'] ?? 0) ?></b>
        <span class="k-s">Tercatat di database PostgreSQL</span>
      </div>
      <div class="kpi">
        <span class="k-l">Sedang Diproses / Baru</span>
        <b class="k-v" style="color:#C48400"><?= (int)($statistikPdln['per_group']['proses'] ?? 0) ?></b>
        <span class="k-s" style="color:#92400E">Menunggu verifikasi KUI / Setneg</span>
      </div>
      <div class="kpi">
        <span class="k-l">SP Setneg Terbit / Disetujui</span>
        <b class="k-v" style="color:var(--t600)"><?= (int)($statistikPdln['total_sp_setneg'] ?? 0) ?></b>
        <span class="k-s" style="color:var(--t700)">Laporan masuk: <?= (int)($statistikPdln['total_laporan'] ?? 0) ?> berkas</span>
      </div>
    </div>

    <div class="tbox">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px dashed var(--t300)">
        <div style="display:flex;align-items:center;gap:12px">
          <div class="sec" style="margin:0"><span class="num">03</span></div>
          <h3 style="font:700 19px var(--serif);color:var(--t900)">Daftar Pengajuan &amp; Laporan PDLN</h3>
        </div>
        <span style="font-size:12.5px;color:var(--muted)"><?= (int)$jumlahSeluruhPdln ?> data ditampilkan</span>
      </div>
      <div class="twrap">
        <table class="ptbl">
          <thead>
            <tr>
              <th>Nama Pemohon &amp; NIP / NIM</th>
              <th>Unit Kerja / Jurusan</th>
              <th>Kegiatan PDLN</th>
              <th>Negara Tujuan</th>
              <th>Paspor / Exit Permit</th>
              <th>Status</th>
              <th style="text-align:right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($daftarPdln)): ?>
              <?php foreach ($daftarPdln as $barisPdln): ?>
                <?php
                $adalahBarisMahasiswa = ($barisPdln['kategori_asli'] ?? '') === 'mahasiswa';
                $labelIdentitas       = $adalahBarisMahasiswa ? 'NIM' : 'NIP';
                $nilaiIdentitas       = $barisPdln['nip_nim'] ?? ($barisPdln['nip'] ?? $barisPdln['nim'] ?? '-');
                $labelPeranPemohon    = $adalahBarisMahasiswa
                    ? 'Mahasiswa PNJ (NIM: ' . $nilaiIdentitas . ')'
                    : 'Sivitas PNJ (NIP: ' . $nilaiIdentitas . ')';
                $kelasWarnaStatus     = 'g-' . ($barisPdln['status_group'] ?? 'proses');
                $sudahSelesai         = ($barisPdln['status_group'] ?? '') === 'disetujui';
                $wajibPasporBaris     = (strcasecmp(trim((string)($barisPdln['wajib_paspor'] ?? 'Tidak')), 'Ya') === 0) ? 'Ya' : 'Tidak';
                $sudahAjukanPaspor    = !empty($barisPdln['has_paspor_dinas']);
                $jenisProsesPaspor    = (string)($barisPdln['paspor_jenis_proses'] ?? '');
                $statusProsesPaspor   = (string)($barisPdln['paspor_status'] ?? 'Menunggu Fisik di KUI');
                $fileSyaratPaspor     = (string)($barisPdln['paspor_file_syarat'] ?? '');
                ?>
                <tr class="pdln-adm-row" data-kat="<?= htmlspecialchars($barisPdln['filter_kat'] ?? 'lainnya', ENT_QUOTES, 'UTF-8') ?>">
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($barisPdln['nama_lengkap'] ?? '-', ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px"><?= $labelIdentitas ?>: <?= htmlspecialchars((string)$nilaiIdentitas, ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td><?= htmlspecialchars($barisPdln['unit_kerja'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <b><?= htmlspecialchars($barisPdln['nama_kegiatan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12px"><?= htmlspecialchars(($barisPdln['kode_pdln'] ?? '') . (!empty($barisPdln['jenis_kegiatan']) ? ' · ' . $barisPdln['jenis_kegiatan'] : ''), ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td><?= htmlspecialchars($barisPdln['negara_tujuan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <span style="display:inline-block;padding:2px 8px;font-size:11.5px;font-weight:700;border:1px solid <?= $wajibPasporBaris === 'Ya' ? '#C48400' : 'var(--t200)' ?>;background:<?= $wajibPasporBaris === 'Ya' ? '#FFFBEB' : 'var(--t50)' ?>;color:<?= $wajibPasporBaris === 'Ya' ? '#854D0E' : 'var(--muted)' ?>">
                      Wajib: <?= $wajibPasporBaris ?>
                    </span>
                    <?php if ($sudahAjukanPaspor): ?>
                      <div style="margin-top:6px">
                        <span class="st g-proses" style="font-size:11px;padding:3px 8px">
                          <?= htmlspecialchars(($jenisProsesPaspor !== '' ? $jenisProsesPaspor : 'Exit Permit') . ' — ' . $statusProsesPaspor, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?php if ($fileSyaratPaspor !== ''): ?>
                          <?php
                          $labelBerkasPaspor = [
                              'scan_paspor_dinas' => 'Scan Paspor Dinas',
                              'sp_setneg'         => 'SP Setneg',
                              'ktp'               => 'Scan KTP',
                              'sk_surat_tugas'    => 'SK / Surat Tugas',
                              'pas_foto'          => 'Pas Foto',
                              'dokumen_pendukung' => 'Dokumen Pendukung',
                          ];
                          $berkasDecoded = json_decode($fileSyaratPaspor, true);
                          ?>
                          <div style="margin-top:4px;display:flex;flex-direction:column;gap:2px">
                            <?php if (is_array($berkasDecoded) && !empty($berkasDecoded)): ?>
                              <?php foreach ($berkasDecoded as $kunciB => $jalurB): ?>
                                <?php if (is_string($jalurB) && $jalurB !== ''): ?>
                                  <a href="../<?= htmlspecialchars(ltrim($jalurB, '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="font-size:12px;font-weight:600;color:var(--t700);text-decoration:underline">
                                    <?= htmlspecialchars($labelBerkasPaspor[$kunciB] ?? ucwords(str_replace('_', ' ', (string)$kunciB)), ENT_QUOTES, 'UTF-8') ?>
                                  </a>
                                <?php endif; ?>
                              <?php endforeach; ?>
                            <?php else: ?>
                              <a href="../<?= htmlspecialchars(ltrim($fileSyaratPaspor, '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="font-size:12px;font-weight:600;color:var(--t700);text-decoration:underline">
                                Lihat / Unduh Berkas
                              </a>
                            <?php endif; ?>
                          </div>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="st <?= htmlspecialchars($kelasWarnaStatus, ENT_QUOTES, 'UTF-8') ?>">
                      <?= htmlspecialchars(($barisPdln['status_label'] ?? 'Baru Diajukan') . ($sudahSelesai ? ' ✓' : ' (' . (int)($barisPdln['prog'] ?? 0) . '%)'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td style="text-align:right;white-space:nowrap">
                    <a href="pdln-detail.php?id=<?= (int)$barisPdln['id_pdln'] ?>" class="btn <?= $sudahSelesai ? 'ghost' : 'main' ?>" style="padding:6px 14px;font-size:11.5px"><?= $sudahSelesai ? 'Detail' : 'Periksa' ?></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">Belum ada pengajuan PDLN yang tercatat di database.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<script>
function filterAdminPdln(kat) {
  document.querySelectorAll('.pdln-adm-row').forEach(function (row) {
    row.style.display = (kat === 'all' || row.getAttribute('data-kat') === kat) ? '' : 'none';
  });
  document.querySelectorAll('.pdln-flt-btn').forEach(function (btn) {
    btn.className = (btn.getAttribute('data-kat') === kat)
      ? 'btn main pdln-flt-btn'
      : 'btn ghost pdln-flt-btn';
  });
}
</script>
<?php
include '../includes/admin-footer.php';
?>

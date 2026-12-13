<?php
/**
 * ============================================================================
 * HALAMAN DASHBOARD UTAMA ADMIN KUI PNJ (page-admin/dashboard.php)
 * ============================================================================
 * Halo Tim! File ini adalah halaman ringkasan utama untuk petugas Administrator KUI.
 * Seluruh angka statistik KPI, badge layanan (Outbound, Inbound, PDLN), grafik
 * Donut SVG, rincian layanan & akun terdaftar, serta highlight pengajuan terbaru
 * dihitung secara dinamis dari database PostgreSQL (`io_service_1_db`).
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../process/get-profil.php';
require_once __DIR__ . '/../process/pdln-statistik.php';

// Klasifikasi status Outbound & Inbound secara konsisten (case-insensitive)
function classifyServiceStatus(string $statusMentah): string
{
    $teksStatus = strtolower(trim($statusMentah));
    if ($teksStatus === '' || strpos($teksStatus, 'baru') !== false || strpos($teksStatus, 'draft') !== false || strpos($teksStatus, 'verifikasi') !== false || strpos($teksStatus, 'dicek') !== false || strpos($teksStatus, 'tahap 1') !== false || strpos($teksStatus, 'tahap 2') !== false) {
        return 'dicek';
    }
    if (strpos($teksStatus, 'selesai') !== false || strpos($teksStatus, 'disetujui') !== false || strpos($teksStatus, 'terbit') !== false || strpos($teksStatus, 'siap diambil') !== false) {
        return 'selesai';
    }
    if (strpos($teksStatus, 'tolak') !== false || strpos($teksStatus, 'revisi') !== false || strpos($teksStatus, 'perbaikan') !== false) {
        return 'revisi';
    }
    return 'ttd';
}

$jumlahOutbound = 0;
$jumlahInbound  = 0;
$jumlahPdln     = 0;

$jumlahBaruOutbound = 0;
$jumlahBaruInbound  = 0;
$jumlahBaruPdln     = 0;

$jumlahStatusSelesai     = 0;
$jumlahStatusDicek       = 0;
$jumlahStatusTandaTangan = 0;
$jumlahStatusRevisi      = 0;

$jumlahAkunMahasiswa = 0;
$jumlahAkunSivitas   = 0;
$jumlahAkunEksternal = 0;
$jumlahTiketMasuk    = 0;
$daftarTiketTerbaru  = [];
$daftarTanyaJawab    = require __DIR__ . '/../includes/faq-items.php';

$pengajuanTerbaru = null;

try {
    ensureInboundOwnershipSchema($koneksiDatabase);

    // 1. Statistik PDLN (menggunakan mesin pemetaan konsisten dari process/pdln-statistik.php)
    $statistikPdln  = getPdlnDashboardStats($koneksiDatabase, null);
    $daftarItemPdln = $statistikPdln['items'] ?? [];
    $jumlahPdln     = count($daftarItemPdln);

    foreach ($daftarItemPdln as $itemPdln) {
        $kunciStatus = $itemPdln['st'] ?? 'baru';
        if (in_array($kunciStatus, ['baru', 'verifikasi'], true)) {
            $jumlahStatusDicek++;
            $jumlahBaruPdln++;
        } elseif (in_array($kunciStatus, ['proses_kampus', 'setneg', 'proses_akhir'], true)) {
            $jumlahStatusTandaTangan++;
        } elseif ($kunciStatus === 'disetujui') {
            $jumlahStatusSelesai++;
        } elseif ($kunciStatus === 'ditolak') {
            $jumlahStatusRevisi++;
        } else {
            $jumlahStatusDicek++;
            $jumlahBaruPdln++;
        }

        $waktuPengajuan = strtotime((string)($itemPdln['tgl_pengajuan_full'] ?? $itemPdln['tgl_pengajuan'] ?? '')) ?: 0;
        if ($pengajuanTerbaru === null || $waktuPengajuan > $pengajuanTerbaru['ts']) {
            $adalahMahasiswaPdln = ($itemPdln['kategori_asli'] ?? '') === 'mahasiswa';
            $pengajuanTerbaru = [
                'ts'      => $waktuPengajuan,
                'nama'    => $itemPdln['nama_lengkap'] ?? 'Pemohon PDLN',
                'layanan' => 'PDLN',
                'role'    => $adalahMahasiswaPdln
                    ? 'Mahasiswa PNJ (NIM: ' . ($itemPdln['nip_nim'] ?? '-') . ')'
                    : 'Sivitas PNJ (NIP: ' . ($itemPdln['nip_nim'] ?? '-') . ')',
                'judul'   => $itemPdln['nama_kegiatan'] ?? 'Pengajuan PDLN',
                'negara'  => $itemPdln['negara_tujuan'] ?? '-',
                'status'  => strtoupper($itemPdln['status_label'] ?? 'BARU MASUK'),
            ];
        }
    }

    // 2. Statistik Outbound
    $pernyataanCekKolomHapus = $koneksiDatabase->query("SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'outbound' AND column_name = 'deleted_at'");
    $syaratOutboundAktif     = $pernyataanCekKolomHapus->fetch() ? " WHERE o.deleted_at IS NULL " : "";
    $daftarBarisOutbound     = $koneksiDatabase->query(
        "SELECT o.id_outbound, o.jenis_layanan, o.judul_surat, o.nama_program, o.negara_tujuan,
                o.status_outbound, o.tgl_pengajuan, m.nama_lengkap, m.nim
         FROM outbound o
         LEFT JOIN mahasiswa m ON o.nim = m.nim
         {$syaratOutboundAktif}
         ORDER BY o.tgl_pengajuan DESC, o.id_outbound DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $jumlahOutbound = count($daftarBarisOutbound);
    foreach ($daftarBarisOutbound as $barisOutbound) {
        $kelompokStatus = classifyServiceStatus((string)($barisOutbound['status_outbound'] ?? ''));
        if ($kelompokStatus === 'dicek') {
            $jumlahStatusDicek++;
            $jumlahBaruOutbound++;
        } elseif ($kelompokStatus === 'selesai') {
            $jumlahStatusSelesai++;
        } elseif ($kelompokStatus === 'revisi') {
            $jumlahStatusRevisi++;
        } else {
            $jumlahStatusTandaTangan++;
        }

        $waktuPengajuan = strtotime((string)($barisOutbound['tgl_pengajuan'] ?? '')) ?: 0;
        if ($pengajuanTerbaru === null || $waktuPengajuan > $pengajuanTerbaru['ts']) {
            $judulOutbound = trim((string)($barisOutbound['judul_surat'] ?? $barisOutbound['jenis_layanan'] ?? 'Pengajuan Outbound'));
            $pengajuanTerbaru = [
                'ts'      => $waktuPengajuan,
                'nama'    => $barisOutbound['nama_lengkap'] ?? 'Mahasiswa PNJ',
                'layanan' => 'Outbound',
                'role'    => 'Mahasiswa PNJ (NIM: ' . ($barisOutbound['nim'] ?? '-') . ')',
                'judul'   => $judulOutbound,
                'negara'  => $barisOutbound['negara_tujuan'] ?? '-',
                'status'  => 'BARU MASUK',
            ];
        }
    }

    // 3. Statistik Inbound
    $daftarBarisInbound = $koneksiDatabase->query(
        "SELECT i.id_inbound, i.jenis_kegiatan, i.nama_program, i.negara_asal,
                i.status_inbound, i.tgl_pengajuan, ml.full_name,
                COALESCE(ml.no_paspor, i.no_paspor) AS no_paspor
         FROM inbound i
         LEFT JOIN mahasiswa_luar ml ON i.id_user = ml.id_user
         ORDER BY i.tgl_pengajuan DESC, i.id_inbound DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $jumlahInbound = count($daftarBarisInbound);
    foreach ($daftarBarisInbound as $barisInbound) {
        $kelompokStatus = classifyServiceStatus((string)($barisInbound['status_inbound'] ?? ''));
        if ($kelompokStatus === 'dicek') {
            $jumlahStatusDicek++;
            $jumlahBaruInbound++;
        } elseif ($kelompokStatus === 'selesai') {
            $jumlahStatusSelesai++;
        } elseif ($kelompokStatus === 'revisi') {
            $jumlahStatusRevisi++;
        } else {
            $jumlahStatusTandaTangan++;
        }

        $waktuPengajuan = strtotime((string)($barisInbound['tgl_pengajuan'] ?? '')) ?: 0;
        if ($pengajuanTerbaru === null || $waktuPengajuan > $pengajuanTerbaru['ts']) {
            $pengajuanTerbaru = [
                'ts'      => $waktuPengajuan,
                'nama'    => $barisInbound['full_name'] ?? 'Tamu Inbound',
                'layanan' => 'Inbound',
                'role'    => !empty($barisInbound['no_paspor'])
                    ? 'Eksternal (Paspor: ' . $barisInbound['no_paspor'] . ')'
                    : 'Eksternal',
                'judul'   => $barisInbound['nama_program'] ?? $barisInbound['jenis_kegiatan'] ?? 'Program Inbound',
                'negara'  => $barisInbound['negara_asal'] ?? '-',
                'status'  => 'BARU MASUK',
            ];
        }
    }

    // 4. Jumlah akun terdaftar per role di tabel `users`
    $daftarBarisPeran = $koneksiDatabase->query(
        "SELECT LOWER(TRIM(role)) AS role_key, COUNT(*) AS total
         FROM users
         GROUP BY LOWER(TRIM(role))"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($daftarBarisPeran as $barisPeran) {
        $kunciPeran     = (string)($barisPeran['role_key'] ?? '');
        $jumlahPerPeran = (int)($barisPeran['total'] ?? 0);
        if ($kunciPeran === 'mahasiswa') {
            $jumlahAkunMahasiswa += $jumlahPerPeran;
        } elseif (in_array($kunciPeran, ['sivitas', 'civitas', 'dosen', 'tendik'], true)) {
            $jumlahAkunSivitas += $jumlahPerPeran;
        } elseif (in_array($kunciPeran, ['eksternal', 'mhl', 'mahasiswa_luar'], true)) {
            $jumlahAkunEksternal += $jumlahPerPeran;
        }
    }

    // 5. Jumlah tiket pertanyaan FAQ pengguna yang belum dibalas
    try {
        $jumlahTiketMasuk = (int)$koneksiDatabase->query(
            "SELECT COUNT(*) FROM tiket_bantuan WHERE status_tiket = 'Belum Dibalas'"
        )->fetchColumn();
        $daftarTiketTerbaru = $koneksiDatabase->query(
            "SELECT kode_tiket, nama_lengkap, subjek, pesan, status_tiket, tgl_kirim
             FROM tiket_bantuan
             ORDER BY tgl_kirim DESC, id_tiket DESC
             LIMIT 2"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $abaikanKesalahanTiket) {
    }
} catch (Throwable $abaikanKesalahan) {
}

$totalPengajuanMasuk = $jumlahOutbound + $jumlahInbound + $jumlahPdln;
$statistikKpi = [
    'total_masuk'  => $totalPengajuanMasuk,
    'perlu_dicek'  => $jumlahStatusDicek,
    'siap_diambil' => $jumlahStatusSelesai,
];

// Perhitungan geometri Donut SVG (r = 70 -> keliling C = 2 * pi * 70 ≈ 439.82)
$kelilingLingkaran = 2 * M_PI * 70;
$pembagiAman       = $totalPengajuanMasuk > 0 ? $totalPengajuanMasuk : 1;

$panjangBusurSelesai     = $totalPengajuanMasuk > 0 ? round(($jumlahStatusSelesai / $pembagiAman) * $kelilingLingkaran, 2) : 0;
$panjangBusurDicek       = $totalPengajuanMasuk > 0 ? round(($jumlahStatusDicek / $pembagiAman) * $kelilingLingkaran, 2) : 0;
$panjangBusurTandaTangan = $totalPengajuanMasuk > 0 ? round(($jumlahStatusTandaTangan / $pembagiAman) * $kelilingLingkaran, 2) : 0;
$panjangBusurRevisi      = $totalPengajuanMasuk > 0 ? round(($jumlahStatusRevisi / $pembagiAman) * $kelilingLingkaran, 2) : 0;

$geserBusurDicek       = -$panjangBusurSelesai;
$geserBusurTandaTangan = -($panjangBusurSelesai + $panjangBusurDicek);
$geserBusurRevisi      = -($panjangBusurSelesai + $panjangBusurDicek + $panjangBusurTandaTangan);

$persentaseSelesai     = $totalPengajuanMasuk > 0 ? (int)round(($jumlahStatusSelesai / $pembagiAman) * 100) : 0;
$persentaseDicek       = $totalPengajuanMasuk > 0 ? (int)round(($jumlahStatusDicek / $pembagiAman) * 100) : 0;
$persentaseTandaTangan = $totalPengajuanMasuk > 0 ? (int)round(($jumlahStatusTandaTangan / $pembagiAman) * 100) : 0;
$persentaseRevisi      = $totalPengajuanMasuk > 0 ? (int)round(($jumlahStatusRevisi / $pembagiAman) * 100) : 0;

// Lebar bar proporsional Rincian per Layanan
$jumlahLayananTertinggi = max($jumlahOutbound, $jumlahInbound, $jumlahPdln, 1);
$lebarBarOutbound       = (int)round(($jumlahOutbound / $jumlahLayananTertinggi) * 100);
$lebarBarInbound        = (int)round(($jumlahInbound / $jumlahLayananTertinggi) * 100);
$lebarBarPdln           = (int)round(($jumlahPdln / $jumlahLayananTertinggi) * 100);

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<!-- ===================================================================== -->
<!-- 1. DASHBOARD / BERANDA ADMIN                                          -->
<!-- ===================================================================== -->
<section class="page active" id="tab-dashboard">
  <!-- HERO WELCOME -->
  <div class="hero">
    <div class="hero-l">
      <h1>Welcome</h1>
      <p class="lead">Satu pintu untuk urusan perjalanan dan kunjungan lintas negara civitas Politeknik Negeri Jakarta. Ajukan, pantau, dan ambil dokumen tanpa antre.</p>
      <button type="button" class="btn slate" id="heroLogin" onclick="toggleDrawer(true)">MENU ADMIN</button>
    </div>
    <div class="hero-r">
      <div class="band">
        <!-- GALERI GESER -->
        <div class="track" id="galTrack">
          <figure class="slide" tabindex="0">
            <div class="pic p1" data-slot="1" style="--img:url('../assets/images/1.jpg')"></div>
            <figcaption><b>Program Magang ke Jepang</b><span>PNJ dan Prefektur Mie membuka peluang magang bagi mahasiswa.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p2" data-slot="2" style="--img:url('../assets/images/2.jpg')"></div>
            <figcaption><b>Kerja Sama Vokasi China–Indonesia</b><span>Seminar dan penandatanganan kerja sama di kantor pusat Houpu International, Wuhan.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p3" data-slot="3" style="--img:url('../assets/images/3.jpeg')"></div>
            <figcaption><b>Empat Penghargaan Diktisaintek 2026</b><span>PNJ berkomitmen pada kinerja yang berdampak bagi masyarakat.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p4" data-slot="4" style="--img:url('../assets/images/4.jpg')"></div>
            <figcaption><b>Kolaborasi PNJ–NUU Taiwan</b><span>Kerja sama dengan National United University membuka peluang belajar dan magang di luar negeri.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p5" data-slot="5" style="--img:url('../assets/images/5.jpg')"></div>
            <figcaption><b>Kolaborasi PNJ, LiuGong, dan LVTC</b><span>MoA dengan mitra China untuk mendirikan Customer Experience Center (CEC).</span></figcaption>
          </figure>
        </div>
      </div>
      <div class="gctl">
        <button type="button" id="galPrev" aria-label="Previous"><svg width="14" height="14" viewBox="0 0 14 14"><path d="M9 2L4 7l5 5" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>
        <button type="button" id="galNext" aria-label="Next"><svg width="14" height="14" viewBox="0 0 14 14"><path d="M5 2l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>
        <span class="cnt" id="galCnt">01 / 05</span>
        <i class="bar"></i>
      </div>
    </div>
  </div>

  <!-- TICKER -->
  <div class="ticker" aria-hidden="true">
    <div class="tk" id="tk"></div>
  </div>

  <!-- LAYANAN SECTION -->
  <div class="svc">
    <h2 class="sec-title">Layanan</h2>
    <div class="cards">
      <button type="button" class="card" onclick="switchTab('outbound')">
        <div style="display:flex;justify-content:space-between;align-items:flex-start">
          <span class="big">01</span>
          <span class="bdg"><?= (int)$jumlahBaruOutbound ?> Baru</span>
        </div>
        <h3>Outbound</h3>
        <p>Civitas PNJ mengurus dokumen yang butuh izin negara: paspor, visa, dan surat izin keluar negeri.</p>
        <span class="go">CEK OUTBOUND</span>
      </button>
      <button type="button" class="card y" onclick="switchTab('inbound')">
        <div style="display:flex;justify-content:space-between;align-items:flex-start">
          <span class="big">02</span>
          <span class="bdg" style="background:var(--t300)"><?= (int)$jumlahBaruInbound ?> Baru</span>
        </div>
        <h3>Inbound</h3>
        <p>Pihak eksternal dan luar negeri mengajukan kunjungan, kolaborasi, atau kegiatan di PNJ.</p>
        <span class="go">CEK INBOUND</span>
      </button>
      <button type="button" class="card" onclick="switchTab('pdln')">
        <div style="display:flex;justify-content:space-between;align-items:flex-start">
          <span class="big">03</span>
          <span class="bdg"><?= (int)$jumlahBaruPdln ?> Baru</span>
        </div>
        <h3>PDLN</h3>
        <p>Pengajuan Perjalanan Dinas Luar Negeri untuk seminar, studi banding, pelatihan, dan riset.</p>
        <span class="go">CEK PDLN</span>
      </button>
    </div>

    <!-- KPI STATS -->
    <div class="kpis">
      <div class="kpi">
        <span class="k-l">Total Pengajuan Masuk</span>
        <b class="k-v"><?= htmlspecialchars((string)($statistikKpi['total_masuk'] ?? 0)) ?></b>
        <span class="k-s">Semester berjalan</span>
      </div>
      <div class="kpi">
        <span class="k-l">Perlu Dicek Admin</span>
        <b class="k-v" style="color:#C48400"><?= htmlspecialchars((string)($statistikKpi['perlu_dicek'] ?? 0)) ?></b>
        <span class="k-s" style="color:#92400E">Menunggu verifikasi berkas</span>
      </div>
      <div class="kpi">
        <span class="k-l">Surat Selesai &amp; Siap Diambil</span>
        <b class="k-v" style="color:var(--t600)"><?= htmlspecialchars((string)($statistikKpi['siap_diambil'] ?? 0)) ?></b>
        <span class="k-s" style="color:var(--t700)">Tersedia PDF &amp; fisik di loket</span>
      </div>
    </div>

    <!-- 3 VISUAL PANELS -->
    <div class="panels">
      <!-- Status Donut Dinamis dari PostgreSQL -->
      <section class="panel">
        <h3>Status Pengajuan</h3>
        <div class="donut">
          <svg viewBox="0 0 200 200" role="group">
            <circle class="ring" cx="100" cy="100" r="70" />
            <?php if ($panjangBusurSelesai > 0): ?>
              <circle class="arc" cx="100" cy="100" r="70" stroke="var(--t600)" stroke-dasharray="<?= $panjangBusurSelesai . ' ' . round($kelilingLingkaran - $panjangBusurSelesai, 2) ?>" stroke-dashoffset="0" />
            <?php endif; ?>
            <?php if ($panjangBusurDicek > 0): ?>
              <circle class="arc" cx="100" cy="100" r="70" stroke="var(--y)" stroke-dasharray="<?= $panjangBusurDicek . ' ' . round($kelilingLingkaran - $panjangBusurDicek, 2) ?>" stroke-dashoffset="<?= $geserBusurDicek ?>" />
            <?php endif; ?>
            <?php if ($panjangBusurTandaTangan > 0): ?>
              <circle class="arc" cx="100" cy="100" r="70" stroke="var(--t300)" stroke-dasharray="<?= $panjangBusurTandaTangan . ' ' . round($kelilingLingkaran - $panjangBusurTandaTangan, 2) ?>" stroke-dashoffset="<?= $geserBusurTandaTangan ?>" />
            <?php endif; ?>
            <?php if ($panjangBusurRevisi > 0): ?>
              <circle class="arc" cx="100" cy="100" r="70" stroke="var(--red)" stroke-dasharray="<?= $panjangBusurRevisi . ' ' . round($kelilingLingkaran - $panjangBusurRevisi, 2) ?>" stroke-dashoffset="<?= $geserBusurRevisi ?>" />
            <?php endif; ?>
            <text class="dn" x="100" y="106"><?= (int)$totalPengajuanMasuk ?></text>
            <text class="dl" x="100" y="126">BERKAS</text>
          </svg>
        </div>
        <ul class="lg">
          <li class="lgr"><i style="background:var(--t600)"></i><span>Selesai / Terbit</span><b><?= (int)$jumlahStatusSelesai ?></b><em><?= $persentaseSelesai ?>%</em></li>
          <li class="lgr"><i style="background:var(--y)"></i><span>Sedang Dicek</span><b><?= (int)$jumlahStatusDicek ?></b><em><?= $persentaseDicek ?>%</em></li>
          <li class="lgr"><i style="background:var(--t300)"></i><span>Proses TTD</span><b><?= (int)$jumlahStatusTandaTangan ?></b><em><?= $persentaseTandaTangan ?>%</em></li>
          <li class="lgr"><i style="background:var(--red)"></i><span>Perlu Revisi</span><b><?= (int)$jumlahStatusRevisi ?></b><em><?= $persentaseRevisi ?>%</em></li>
        </ul>
      </section>

      <!-- Rincian Layanan & Akun Database -->
      <section class="panel">
        <h3>Rincian per Layanan &amp; Akun</h3>
        <ul class="rank">
          <li class="rk">
            <span class="rk-n">01</span>
            <div style="flex:1">
              <span class="rk-name">Outbound (Paspor/Visa/Izin)</span>
              <div class="rk-bar">
                <i style="width:<?= $lebarBarOutbound ?>%;background:var(--t600)"></i>
                <b><?= (int)$jumlahOutbound ?></b>
              </div>
            </div>
          </li>
          <li class="rk">
            <span class="rk-n">02</span>
            <div style="flex:1">
              <span class="rk-name">Inbound (Tamu &amp; Delegasi)</span>
              <div class="rk-bar">
                <i style="width:<?= $lebarBarInbound ?>%;background:var(--t400)"></i>
                <b><?= (int)$jumlahInbound ?></b>
              </div>
            </div>
          </li>
          <li class="rk">
            <span class="rk-n">03</span>
            <div style="flex:1">
              <span class="rk-name">PDLN (Dosen &amp; Tendik)</span>
              <div class="rk-bar">
                <i style="width:<?= $lebarBarPdln ?>%;background:var(--y)"></i>
                <b><?= (int)$jumlahPdln ?></b>
              </div>
            </div>
          </li>
        </ul>
        <div style="margin-top:18px;padding-top:14px;border-top:1px dashed var(--t300);font-size:13.5px;color:var(--muted)">
          <b style="display:block;margin-bottom:6px;color:var(--t800);text-transform:uppercase;font-size:11px;letter-spacing:.08em">Terdaftar di Database:</b>
          <div style="display:flex;justify-content:space-between;padding:3px 0"><span>Mahasiswa PNJ:</span><b style="color:var(--t900)"><?= (int)$jumlahAkunMahasiswa ?> Akun</b></div>
          <div style="display:flex;justify-content:space-between;padding:3px 0"><span>Sivitas Dosen/Tendik:</span><b style="color:var(--t900)"><?= (int)$jumlahAkunSivitas ?> Akun</b></div>
          <div style="display:flex;justify-content:space-between;padding:3px 0"><span>Pihak Eksternal/Luar:</span><b style="color:var(--t900)"><?= (int)$jumlahAkunEksternal ?> Akun</b></div>
        </div>
      </section>

      <!-- Pengajuan Terbaru Highlight -->
      <section class="panel">
        <h3>Pengajuan Terbaru</h3>
        <div class="hl">
          <span class="hl-m"><svg width="15" height="15"><use href="#i-hourglass"/></svg> Menunggu Dicek</span>
          <b class="hl-n"><?= (int)$jumlahStatusDicek ?> Berkas</b>
          <span class="hl-c">Segera periksa kelengkapan lampiran pemohon</span>
        </div>
        <?php if ($pengajuanTerbaru !== null): ?>
          <div class="nw">
            <span class="st g-proses" style="font-size:11px;padding:2px 7px">● <?= htmlspecialchars($pengajuanTerbaru['status'], ENT_QUOTES, 'UTF-8') ?></span>
            <b><?= htmlspecialchars($pengajuanTerbaru['nama'] . ' (' . $pengajuanTerbaru['layanan'] . ')', ENT_QUOTES, 'UTF-8') ?></b>
            <p><svg width="15" height="15"><use href="#i-globe"/></svg> <?= htmlspecialchars($pengajuanTerbaru['judul'] . ' • ' . $pengajuanTerbaru['negara'], ENT_QUOTES, 'UTF-8') ?></p>
            <button type="button" onclick="openCheckModal('<?= htmlspecialchars($pengajuanTerbaru['nama'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($pengajuanTerbaru['role'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($pengajuanTerbaru['layanan'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($pengajuanTerbaru['judul'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($pengajuanTerbaru['negara'], ENT_QUOTES, 'UTF-8') ?>')" class="btn main" style="margin-top:12px;width:100%;font-size:11.5px;padding:9px 16px">
              Periksa Sekarang &rarr;
            </button>
          </div>
        <?php else: ?>
          <div class="nw">
            <p style="color:var(--muted)">Belum ada berkas pengajuan yang masuk.</p>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>

  <section class="admin-faq-ticket" id="faq">
    <div class="admin-faq-ticket-grid">
      <div class="admin-faq-list">
        <h2 class="sec-title">Pertanyaan Umum</h2>
        <?php foreach ($daftarTanyaJawab as $indeksUrutan => $itemTanyaJawab): ?>
          <details class="qa" <?= $indeksUrutan === 0 ? 'open' : '' ?>>
            <summary><?= htmlspecialchars($itemTanyaJawab['question'], ENT_QUOTES, 'UTF-8') ?></summary>
            <p><?= htmlspecialchars($itemTanyaJawab['answer'], ENT_QUOTES, 'UTF-8') ?></p>
          </details>
        <?php endforeach; ?>
      </div>

      <div class="panel admin-ticket-latest">
        <h3>Tiket Pertanyaan Terbaru</h3>
        <p class="admin-ticket-count"><b><?= (int)$jumlahTiketMasuk ?></b> <span>tiket belum dibalas</span></p>
        <?php if (!empty($daftarTiketTerbaru)): ?>
          <div class="admin-ticket-list">
            <?php foreach ($daftarTiketTerbaru as $itemTiket):
              $statusTiket = (string)($itemTiket['status_tiket'] ?? 'Belum Dibalas');
              $waktuTiket = strtotime((string)($itemTiket['tgl_kirim'] ?? ''));
              $pesanTiket = mb_strimwidth((string)($itemTiket['pesan'] ?? ''), 0, 100, '...', 'UTF-8');
            ?>
              <article class="admin-ticket-preview">
                <div class="admin-ticket-preview-meta">
                  <strong><?= htmlspecialchars((string)($itemTiket['kode_tiket'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong>
                  <time><?= $waktuTiket ? date('d M Y, H:i', $waktuTiket) : '-' ?></time>
                </div>
                <b><?= htmlspecialchars((string)($itemTiket['nama_lengkap'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></b>
                <span><?= htmlspecialchars((string)($itemTiket['subjek'] ?? 'Umum'), ENT_QUOTES, 'UTF-8') ?></span>
                <p><?= htmlspecialchars($pesanTiket, ENT_QUOTES, 'UTF-8') ?></p>
                <small class="st <?= $statusTiket === 'Sudah Dibalas' ? 'g-disetujui' : 'g-proses' ?>">
                  <?= htmlspecialchars($statusTiket, ENT_QUOTES, 'UTF-8') ?>
                </small>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="admin-ticket-empty">Belum ada tiket pertanyaan yang masuk.</p>
        <?php endif; ?>
        <a href="ticketing.php" onclick="switchTab('ticketing'); return false;" class="btn main admin-ticket-manage">Kelola Tiket Pertanyaan</a>
      </div>
    </div>
  </section>
</section>
<?php
include 'modal-check.php';
include '../includes/admin-footer.php';
?>

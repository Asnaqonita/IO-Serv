<?php
/**
 * ============================================================================
 * HALAMAN DASHBOARD UTAMA ADMIN KUI PNJ (page-admin/dashboard.php)
 * ============================================================================
 * Halo Tim! File ini adalah halaman ringkasan utama untuk petugas Administrator KUI.
 *
 * ALUR KERJA FILE INI:
 * 1. Memuat `admin-header.php` (navbar atas) dan `admin-sidebar.php` (drawer kanan).
 * 2. Menampilkan Hero Banner & Galeri Foto Kegiatan Internasional (`#galTrack`).
 * 3. Menampilkan 3 Kartu Pintasan Layanan (01 Outbound, 02 Inbound, 03 PDLN)
 *    lengkap dengan badge jumlah berkas baru yang masuk.
 * 4. Menampilkan 3 Kotak Statistik KPI (Total Pengajuan Masuk, Perlu Dicek Admin,
 *    dan Surat Selesai & Siap Diambil).
 * 5. Menampilkan 3 Panel Visual: Grafik Donut Status Pengajuan, Grafik Batang
 *    Rincian per Layanan & Jumlah Akun Database, serta Kartu Highlight Pengajuan
 *    Terbaru yang bisa langsung diklik tombol "Periksa Sekarang"-nya.
 * 6. Menyertakan `modal-check.php` dan `admin-footer.php` di bagian bawah.
 * ============================================================================
 */
<<<<<<< Updated upstream
$statistikKpi = $statistikKpi ?? [];
=======
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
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
                i.status_inbound, i.tgl_pengajuan, ml.full_name, i.no_paspor
         FROM inbound i
         LEFT JOIN mahasiswa_luar ml ON i.no_paspor = ml.no_paspor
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
                'role'    => 'Eksternal (Paspor: ' . ($barisInbound['no_paspor'] ?? '-') . ')',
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

>>>>>>> Stashed changes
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
            <div class="pic p1" data-slot="1" style="--img:url('../assets/images/opening_confe.jpeg')"></div>
            <figcaption><b>Grand Opening</b><span>Pembukaan program kerja sama dengan mitra internasional.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p2" data-slot="2" style="--img:url('../assets/images/green_camp.jpeg')"></div>
            <figcaption><b>Summer Camp</b><span>Pertukaran pelajar dalam program Green Summer Camp 2026.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p3" data-slot="3" style="--img:url('../assets/images/tech_pro.jpeg')"></div>
            <figcaption><b>Future Tech Seminar</b><span>Seminar teknologi masa depan dengan berbagai tamu luar dan dalam negeri.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p4" data-slot="4" style="--img:url('../assets/images/international_cs.jpeg')"></div>
            <figcaption><b>International Students</b><span>Kerja sama dengan perguruan tinggi global rumpun TIK.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p5" data-slot="5" style="--img:url('../assets/images/gse.jpeg')"></div>
            <figcaption><b>Space Exhibition</b><span>Pameran dan klub penelitian luar angkasa global.</span></figcaption>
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
          <span class="bdg">5 Baru</span>
        </div>
        <h3>Outbound</h3>
        <p>Civitas PNJ mengurus dokumen yang butuh izin negara: paspor, visa, dan surat izin keluar negeri.</p>
        <span class="go">CEK OUTBOUND</span>
      </button>
      <button type="button" class="card y" onclick="switchTab('inbound')">
        <div style="display:flex;justify-content:space-between;align-items:flex-start">
          <span class="big">02</span>
          <span class="bdg" style="background:var(--t300)">3 Baru</span>
        </div>
        <h3>Inbound</h3>
        <p>Pihak eksternal dan luar negeri mengajukan kunjungan, kolaborasi, atau kegiatan di PNJ.</p>
        <span class="go">CEK INBOUND</span>
      </button>
      <button type="button" class="card" onclick="switchTab('pdln')">
        <div style="display:flex;justify-content:space-between;align-items:flex-start">
          <span class="big">03</span>
          <span class="bdg">2 Baru</span>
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
        <b class="k-v"><?= htmlspecialchars((string)($statistikKpi['total_masuk'] ?? '12')) ?></b>
        <span class="k-s">Semester berjalan</span>
      </div>
      <div class="kpi">
        <span class="k-l">Perlu Dicek Admin</span>
        <b class="k-v" style="color:#C48400"><?= htmlspecialchars((string)($statistikKpi['perlu_dicek'] ?? '5')) ?></b>
        <span class="k-s" style="color:#92400E">Menunggu verifikasi berkas</span>
      </div>
      <div class="kpi">
        <span class="k-l">Surat Selesai &amp; Siap Diambil</span>
        <b class="k-v" style="color:var(--t600)"><?= htmlspecialchars((string)($statistikKpi['siap_diambil'] ?? '4')) ?></b>
        <span class="k-s" style="color:var(--t700)">Tersedia PDF &amp; fisik di loket</span>
      </div>
    </div>

    <!-- 3 VISUAL PANELS -->
    <div class="panels">
      <!-- Status Donut:
           PENJELASAN GRAFIK DONUT SVG (stroke-dasharray & stroke-dashoffset):
           - Lingkaran SVG ini punya jari-jari r="70". Rumus keliling lingkaran = 2 x 3.14 x 70 ≈ 440 piksel.
           - stroke-dasharray="146 294" artinya: gambar busur warna sepanjang 146 piksel (33% dari 440), lalu sisakan 294 piksel kosong.
           - stroke-dashoffset="-146" pada lingkaran kedua artinya: mulai menggambar busur warna kedua tepat setelah titik ke-146,
             sehingga ke-4 warna busur menyambung rapi membentuk satu lingkaran donat utuh! -->
      <section class="panel">
        <h3>Status Pengajuan</h3>
        <div class="donut">
          <svg viewBox="0 0 200 200" role="group">
            <circle class="ring" cx="100" cy="100" r="70" />
            <circle class="arc" cx="100" cy="100" r="70" stroke="var(--t600)" stroke-dasharray="146 294" stroke-dashoffset="0" />
            <circle class="arc" cx="100" cy="100" r="70" stroke="var(--y)" stroke-dasharray="183 257" stroke-dashoffset="-146" />
            <circle class="arc" cx="100" cy="100" r="70" stroke="var(--t300)" stroke-dasharray="73 367" stroke-dashoffset="-329" />
            <circle class="arc" cx="100" cy="100" r="70" stroke="var(--red)" stroke-dasharray="38 402" stroke-dashoffset="-402" />
            <text class="dn" x="100" y="106">12</text>
            <text class="dl" x="100" y="126">BERKAS</text>
          </svg>
        </div>
        <ul class="lg">
          <li class="lgr"><i style="background:var(--t600)"></i><span>Selesai / Terbit</span><b>4</b><em>33%</em></li>
          <li class="lgr"><i style="background:var(--y)"></i><span>Sedang Dicek</span><b>5</b><em>42%</em></li>
          <li class="lgr"><i style="background:var(--t300)"></i><span>Proses TTD</span><b>2</b><em>17%</em></li>
          <li class="lgr"><i style="background:var(--red)"></i><span>Perlu Revisi</span><b>1</b><em>8%</em></li>
        </ul>
      </section>

      <!-- Rincian Layanan -->
      <section class="panel">
        <h3>Rincian per Layanan &amp; Akun</h3>
        <ul class="rank">
          <li class="rk">
            <span class="rk-n">01</span>
            <div style="flex:1">
              <span class="rk-name">Outbound (Paspor/Visa/Izin)</span>
              <div class="rk-bar">
                <i style="width:75%;background:var(--t600)"></i>
                <b>5</b>
              </div>
            </div>
          </li>
          <li class="rk">
            <span class="rk-n">02</span>
            <div style="flex:1">
              <span class="rk-name">Inbound (Tamu &amp; Delegasi)</span>
              <div class="rk-bar">
                <i style="width:45%;background:var(--t400)"></i>
                <b>3</b>
              </div>
            </div>
          </li>
          <li class="rk">
            <span class="rk-n">03</span>
            <div style="flex:1">
              <span class="rk-name">PDLN (Dosen &amp; Tendik)</span>
              <div class="rk-bar">
                <i style="width:60%;background:var(--y)"></i>
                <b>4</b>
              </div>
            </div>
          </li>
        </ul>
        <div style="margin-top:18px;padding-top:14px;border-top:1px dashed var(--t300);font-size:13.5px;color:var(--muted)">
          <b style="display:block;margin-bottom:6px;color:var(--t800);text-transform:uppercase;font-size:11px;letter-spacing:.08em">Terdaftar di Database:</b>
          <div style="display:flex;justify-content:space-between;padding:3px 0"><span>Mahasiswa PNJ:</span><b style="color:var(--t900)">180 Akun</b></div>
          <div style="display:flex;justify-content:space-between;padding:3px 0"><span>Sivitas Dosen/Tendik:</span><b style="color:var(--t900)">42 Akun</b></div>
          <div style="display:flex;justify-content:space-between;padding:3px 0"><span>Pihak Eksternal/Luar:</span><b style="color:var(--t900)">26 Akun</b></div>
        </div>
      </section>

      <!-- Pengajuan Terbaru Highlight -->
      <section class="panel">
        <h3>Pengajuan Terbaru</h3>
        <div class="hl">
          <span class="hl-m"><svg width="15" height="15"><use href="#i-hourglass"/></svg> Menunggu Dicek</span>
          <b class="hl-n">5 Berkas</b>
          <span class="hl-c">Segera periksa kelengkapan lampiran pemohon</span>
        </div>
        <div class="nw">
          <span class="st g-proses" style="font-size:11px;padding:2px 7px">● BARU MASUK</span>
          <b>Asna Qonita (Outbound)</b>
          <p><svg width="15" height="15"><use href="#i-globe"/></svg> Rekomendasi Paspor &amp; Visa • Malaysia</p>
          <button type="button" onclick="openCheckModal('Asna Qonita', 'Mahasiswa PNJ (NIM: 2507411018)', 'Outbound', 'Surat Rekomendasi Paspor &amp; Visa', 'Malaysia')" class="btn main" style="margin-top:12px;width:100%;font-size:11.5px;padding:9px 16px">
            Periksa Sekarang &rarr;
          </button>
        </div>
      </section>
    </div>
  </div>

<<<<<<< Updated upstream
    <!-- SHORTCUTS -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:60px">
      <div onclick="switchTab('loket')" style="background:#fff;border:1.5px solid var(--t200);padding:18px 22px;display:flex;align-items:center;justify-content:space-between;cursor:pointer;transition:.25s" onmouseover="this.style.borderColor='var(--t600)';this.style.boxShadow='4px 4px 0 var(--t200)'" onmouseout="this.style.borderColor='var(--t200)';this.style.boxShadow='none'">
        <div style="display:flex;align-items:center;gap:14px">
          <span style="width:32px;height:32px;background:var(--t600);color:#fff;display:grid;place-items:center;font-weight:700">&gt;</span>
          <div>
            <h4 style="font:700 17px var(--serif);color:var(--t800)">Loket Pengambilan Surat Fisik</h4>
            <span style="font-size:13px;color:var(--muted)">4 Surat selesai siap diambil pemohon</span>
          </div>
        </div>
        <span class="btn ghost" style="padding:6px 14px;font-size:11px">Buka &rarr;</span>
=======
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
>>>>>>> Stashed changes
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

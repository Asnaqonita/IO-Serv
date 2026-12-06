<?php
/**
 * ============================================================================
 * HELPER QUERY & ENDPOINT STATISTIK DASHBOARD PDLN (process/pdln-statistik.php)
 * ============================================================================
 * File ini menyediakan fungsi-fungsi PHP Native berbasis PDO PostgreSQL untuk:
 * 1. Memastikan skema kolom tambahan pada tabel `pdln` tersedia (`ensurePdlnSchema`).
 * 2. Memetakan nilai `status_pdln` secara konsisten (case-insensitive) ke kode
 *    tahapan standar dan persentase progres kelipatan 20% (`mapPdlnStatusAndProgress`).
 * 3. Mengambil daftar pengajuan PDLN milik pengguna yang sedang login (`getPdlnByUser`)
 *    untuk menyuplai grafik Dashboard PDLN, Tabel Progress, & Riwayat Profil.
 * 4. Mengambil seluruh daftar pengajuan PDLN beserta statistik dinamis untuk
 *    Dashboard Admin (`getAllPdlnForAdmin`, `getPdlnDashboardStats`).
 * 5. Melayani request JSON langsung dari `fetchPdlnStatistik()` di `assets/script.js`.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!function_exists('ensurePdlnSchema')) {
    /**
     * Memastikan tabel `pdln` beserta kolom-kolom tambahan dari form `pdln-user.php`
     * (12 dokumen syarat & JSONB daftar peserta) tersedia di PostgreSQL.
     */
    function ensurePdlnSchema(PDO $koneksiDatabase): void
    {
        static $sudahDicek = false;
        if ($sudahDicek || $koneksiDatabase->inTransaction()) {
            return;
        }
        $sudahDicek = true;

        try {
            $koneksiDatabase->exec(
                "CREATE TABLE IF NOT EXISTS pdln (
                    id_pdln SERIAL PRIMARY KEY,
                    kode_pdln VARCHAR(30) UNIQUE NOT NULL,
                    id_user INTEGER NOT NULL REFERENCES users(id_user) ON DELETE CASCADE,
                    kategori_pemohon VARCHAR(20) CHECK (kategori_pemohon IN ('mahasiswa', 'sivitas')) NOT NULL,
                    nim VARCHAR(20) NULL REFERENCES mahasiswa(nim) ON DELETE SET NULL,
                    nip VARCHAR(30) NULL REFERENCES civitas(nip) ON DELETE SET NULL,
                    nama_kegiatan VARCHAR(150) NOT NULL,
                    jenis_kegiatan VARCHAR(100),
                    negara_tujuan VARCHAR(50) NOT NULL,
                    institusi_tujuan VARCHAR(150) NOT NULL,
                    tgl_berangkat DATE NOT NULL,
                    tgl_pulang DATE NOT NULL,
                    sumber_dana VARCHAR(100),
                    file_memo TEXT,
                    file_tor TEXT,
                    file_bukti_reg TEXT,
                    file_pembiayaan TEXT,
                    file_jadwal TEXT,
                    file_clearance TEXT,
                    file_mou TEXT,
                    status_pdln VARCHAR(50) DEFAULT 'baru',
                    progres_persen INTEGER DEFAULT 0,
                    catatan_admin TEXT,
                    wajib_laporan VARCHAR(10) DEFAULT 'Ya',
                    wajib_paspor VARCHAR(10) DEFAULT 'Tidak',
                    verified_by_admin INTEGER NULL,
                    tgl_pengajuan TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )"
            );

            $daftarPerintahTambahKolom = [
                "ALTER TABLE pdln ADD COLUMN IF NOT EXISTS file_surat_tugas TEXT",
                "ALTER TABLE pdln ADD COLUMN IF NOT EXISTS file_undangan TEXT",
                "ALTER TABLE pdln ADD COLUMN IF NOT EXISTS file_setneg TEXT",
                "ALTER TABLE pdln ADD COLUMN IF NOT EXISTS file_relevansi TEXT",
                "ALTER TABLE pdln ADD COLUMN IF NOT EXISTS file_brosur TEXT",
                "ALTER TABLE pdln ADD COLUMN IF NOT EXISTS data_peserta JSONB",
                "ALTER TABLE pdln ADD COLUMN IF NOT EXISTS data_form JSONB",
            ];
            foreach ($daftarPerintahTambahKolom as $perintahTambahKolom) {
                $koneksiDatabase->exec($perintahTambahKolom);
            }
        } catch (Throwable $abaikanKesalahan) {
            // Abaikan jika user DB tidak memiliki hak DDL; query SELECT/INSERT tetap berjalan
        }
    }
}

if (!function_exists('mapPdlnStatusAndProgress')) {
    /**
     * Memetakan teks `status_pdln` dari PostgreSQL secara case-insensitive menjadi:
     * - `st`    : kode tahapan standar (`baru`, `verifikasi`, `proses_kampus`, `setneg`, `proses_akhir`, `disetujui`, `ditolak`)
     * - `prog`  : angka persentase (0, 20, 40, 60, 80, 100)
     * - `group` : grup badge/grafik (`proses`, `disetujui`, `ditolak`)
     * - `label` : label Bahasa Indonesia yang rapi untuk tampilan UI
     */
    function mapPdlnStatusAndProgress($statusMentah, $progresMentah = null): array
    {
        $teksStatus    = strtolower(trim((string)$statusMentah));
        $angkaProgres  = ($progresMentah !== null && is_numeric($progresMentah)) ? (int)$progresMentah : null;

        if ($teksStatus === '' || $teksStatus === 'baru' || strpos($teksStatus, 'baru') !== false) {
            return ['st' => 'baru', 'prog' => 0, 'group' => 'proses', 'label' => 'Baru Diajukan'];
        }
        if ($teksStatus === 'verifikasi' || strpos($teksStatus, 'verifikasi') !== false || strpos($teksStatus, 'tahap 1') !== false || strpos($teksStatus, 'tahap awal') !== false || strpos($teksStatus, 'dicek') !== false) {
            return ['st' => 'verifikasi', 'prog' => 20, 'group' => 'proses', 'label' => 'Verifikasi Dokumen'];
        }
        if ($teksStatus === 'proses_kampus' || strpos($teksStatus, 'pimpinan') !== false || strpos($teksStatus, 'kampus') !== false || strpos($teksStatus, 'tahap 2') !== false || strpos($teksStatus, 'ttd') !== false) {
            return ['st' => 'proses_kampus', 'prog' => 40, 'group' => 'proses', 'label' => 'Proses Pimpinan PNJ'];
        }
        if ($teksStatus === 'setneg' || (strpos($teksStatus, 'setneg') !== false && strpos($teksStatus, 'terbit') === false) || strpos($teksStatus, 'tahap 3') !== false) {
            return ['st' => 'setneg', 'prog' => 60, 'group' => 'proses', 'label' => 'Menunggu Setneg'];
        }
        if ($teksStatus === 'proses_akhir' || strpos($teksStatus, 'penerbitan') !== false || strpos($teksStatus, 'izin') !== false || strpos($teksStatus, 'tahap 4') !== false) {
            return ['st' => 'proses_akhir', 'prog' => 80, 'group' => 'proses', 'label' => 'Penerbitan Izin'];
        }
        if ($teksStatus === 'disetujui' || strpos($teksStatus, 'disetujui') !== false || strpos($teksStatus, 'selesai') !== false || strpos($teksStatus, 'sp terbit') !== false || strpos($teksStatus, 'setneg terbit') !== false) {
            return ['st' => 'disetujui', 'prog' => 100, 'group' => 'disetujui', 'label' => 'SP Setneg Terbit'];
        }
        if ($teksStatus === 'ditolak' || strpos($teksStatus, 'tolak') !== false || strpos($teksStatus, 'revisi') !== false || strpos($teksStatus, 'perbaikan') !== false) {
            return [
                'st'    => 'ditolak',
                'prog'  => ($angkaProgres !== null ? $angkaProgres : 0),
                'group' => 'ditolak',
                'label' => 'Perlu Revisi / Ditolak',
            ];
        }

        if ($angkaProgres !== null) {
            if ($angkaProgres <= 0) {
                return ['st' => 'baru', 'prog' => 0, 'group' => 'proses', 'label' => 'Baru Diajukan'];
            }
            if ($angkaProgres <= 20) {
                return ['st' => 'verifikasi', 'prog' => 20, 'group' => 'proses', 'label' => 'Verifikasi Dokumen'];
            }
            if ($angkaProgres <= 40) {
                return ['st' => 'proses_kampus', 'prog' => 40, 'group' => 'proses', 'label' => 'Proses Pimpinan PNJ'];
            }
            if ($angkaProgres <= 60) {
                return ['st' => 'setneg', 'prog' => 60, 'group' => 'proses', 'label' => 'Menunggu Setneg'];
            }
            if ($angkaProgres <= 80) {
                return ['st' => 'proses_akhir', 'prog' => 80, 'group' => 'proses', 'label' => 'Penerbitan Izin'];
            }
            return ['st' => 'disetujui', 'prog' => 100, 'group' => 'disetujui', 'label' => 'SP Setneg Terbit'];
        }

        return ['st' => 'baru', 'prog' => 0, 'group' => 'proses', 'label' => 'Baru Diajukan'];
    }
}

if (!function_exists('classifyPdlnJabatanKey')) {
    /**
     * Menentukan kode jabatan untuk filter `#fjab` pada Tabel Progress PDLN:
     * `'mahasiswa'`, `'dosen'`, `'tendik'`, atau `'pimpinan'`.
     */
    function classifyPdlnJabatanKey(string $kategoriPemohon, string $jabatanMentah = ''): string
    {
        if (strtolower(trim($kategoriPemohon)) === 'mahasiswa') {
            return 'mahasiswa';
        }
        $teksJabatan = strtolower(trim($jabatanMentah));
        if (strpos($teksJabatan, 'mahasiswa') !== false) {
            return 'mahasiswa';
        }
        if (strpos($teksJabatan, 'tendik') !== false || strpos($teksJabatan, 'tenaga kependidikan') !== false) {
            return 'tendik';
        }
        if (strpos($teksJabatan, 'pimpinan') !== false || strpos($teksJabatan, 'direktur') !== false || strpos($teksJabatan, 'ketua') !== false || strpos($teksJabatan, 'wadir') !== false) {
            return 'pimpinan';
        }
        return 'dosen';
    }
}

if (!function_exists('normalizeNegaraTujuan')) {
    /**
     * Menyeragamkan penulisan nama negara tujuan (trim spasi ganda + Title Case,
     * dengan pengecualian akronim negara seperti USA, UK, UAE, UEA) agar input
     * 'china', 'CHINA', maupun 'China' tersimpan & terhitung sebagai 1 negara sama.
     */
    function normalizeNegaraTujuan(string $negaraMentah): string
    {
        $bersih = trim((string)preg_replace('/\s+/', ' ', $negaraMentah));
        if ($bersih === '' || $bersih === '-') {
            return $bersih;
        }
        $akronim = ['usa' => 'USA', 'uk' => 'UK', 'uae' => 'UAE', 'uea' => 'UEA', 'us' => 'US'];
        $kunciKecil = function_exists('mb_strtolower') ? mb_strtolower($bersih, 'UTF-8') : strtolower($bersih);
        if (isset($akronim[$kunciKecil])) {
            return $akronim[$kunciKecil];
        }
        $kataList = explode(' ', $kunciKecil);
        foreach ($kataList as &$kata) {
            if (isset($akronim[$kata])) {
                $kata = $akronim[$kata];
            } elseif (function_exists('mb_convert_case')) {
                $kata = mb_convert_case($kata, MB_CASE_TITLE, 'UTF-8');
            } else {
                $kata = ucfirst($kata);
            }
        }
        unset($kata);
        return implode(' ', $kataList);
    }
}

if (!function_exists('formatPdlnRowForFrontend')) {
    /**
     * Mengubah 1 baris hasil query tabel `pdln` menjadi struktur array standar
     * yang langsung dikenali oleh `normalizePdlnRecord()` di `assets/script.js`,
     * halaman Admin, maupun halaman Riwayat Pengajuan Profil.
     */
    function formatPdlnRowForFrontend(array $barisData): array
    {
        $kategoriPemohon = strtolower(trim((string)($barisData['kategori_pemohon'] ?? 'sivitas')));
        if ($kategoriPemohon === 'mahasiswa') {
            $namaPemohon   = trim((string)($barisData['mhs_nama'] ?? ''));
            $identitasNomor = trim((string)($barisData['nim'] ?? $barisData['mhs_nim'] ?? ''));
            $unitKerja     = trim((string)($barisData['mhs_jurusan'] ?? ''));
            $jabatanMentah = 'Mahasiswa';
        } else {
            $namaSivitas   = trim((string)($barisData['civ_nama'] ?? ''));
            $gelarDepan    = trim((string)($barisData['gelar_depan'] ?? ''));
            $gelarBelakang = trim((string)($barisData['gelar_belakang'] ?? ''));
            $namaPemohon   = trim(($gelarDepan !== '' ? $gelarDepan . ' ' : '') . $namaSivitas) . ($gelarBelakang !== '' ? ', ' . $gelarBelakang : '');
            $identitasNomor = trim((string)($barisData['nip'] ?? $barisData['civ_nip'] ?? ''));
            $unitKerja     = trim((string)($barisData['civ_unit_kerja'] ?? ''));
            $jabatanMentah = trim((string)($barisData['civ_jabatan'] ?? ''));
        }

        // Fallback ke JSONB data_form jika ada kolom profil yang kosong
        $dataFormulir = [];
        if (!empty($barisData['data_form'])) {
            $hasilDekodeFormulir = is_string($barisData['data_form']) ? json_decode($barisData['data_form'], true) : $barisData['data_form'];
            if (is_array($hasilDekodeFormulir)) {
                $dataFormulir = $hasilDekodeFormulir;
            }
        }
        if ($namaPemohon === '') {
            $namaPemohon = trim((string)($dataFormulir['nama_lengkap'] ?? $barisData['username'] ?? ($kategoriPemohon === 'mahasiswa' ? 'Mahasiswa PNJ' : 'Sivitas PNJ')));
        }
        if ($identitasNomor === '') {
            $identitasNomor = trim((string)($dataFormulir['nim'] ?? $dataFormulir['nip'] ?? '-'));
        }
        if ($unitKerja === '') {
            $unitKerja = trim((string)($dataFormulir['unit_kerja'] ?? $dataFormulir['jurusan'] ?? '-'));
        }
        if ($jabatanMentah === '') {
            $jabatanMentah = trim((string)($dataFormulir['jabatan'] ?? ''));
        }

        // Susun daftar peserta dari JSONB data_peserta (jika tersedia), fallback ke nama pemohon
        $daftarNamaPeserta = [];
        $jabatanPesertaPertama = '';
        if (!empty($barisData['data_peserta'])) {
            $hasilDekodePeserta = is_string($barisData['data_peserta']) ? json_decode($barisData['data_peserta'], true) : $barisData['data_peserta'];
            if (is_array($hasilDekodePeserta)) {
                foreach ($hasilDekodePeserta as $indeksPeserta => $dataPeserta) {
                    if (!is_array($dataPeserta)) {
                        continue;
                    }
                    $namaSatuPeserta = trim((string)($dataPeserta['nama_peserta'] ?? ''));
                    if ($namaSatuPeserta !== '') {
                        $daftarNamaPeserta[] = $namaSatuPeserta;
                    }
                    if ($indeksPeserta === 0 && !empty($dataPeserta['kategori_jabatan'])) {
                        $jabatanPesertaPertama = (string)$dataPeserta['kategori_jabatan'];
                    }
                }
            }
        }
        if (empty($daftarNamaPeserta)) {
            $daftarNamaPeserta = [$namaPemohon !== '' ? $namaPemohon : '-'];
        }

        $kunciJabatan = classifyPdlnJabatanKey($kategoriPemohon, $jabatanMentah !== '' ? $jabatanMentah : $jabatanPesertaPertama);
        $hasilPemetaanStatus = mapPdlnStatusAndProgress($barisData['status_pdln'] ?? 'baru', $barisData['progres_persen'] ?? 0);

        $tanggalPengajuanMentah = (string)($barisData['tgl_pengajuan'] ?? date('Y-m-d'));
        $tanggalPengajuanRingkas = substr($tanggalPengajuanMentah, 0, 10);

        $catatanAdmin = trim((string)($barisData['catatan_admin'] ?? ''));
        $objekCatatan = $catatanAdmin !== '' ? ['id' => $catatanAdmin, 'en' => $catatanAdmin] : null;

        return [
            'id_pdln'            => (int)$barisData['id_pdln'],
            'kode_pdln'          => (string)($barisData['kode_pdln'] ?? ('PDLN-' . $barisData['id_pdln'])),
            'id_user'            => (int)($barisData['id_user'] ?? 0),
            'kategori_asli'      => $kategoriPemohon,
            // Diset ke $kunciJabatan ('mahasiswa' | 'dosen' | 'tendik' | 'pimpinan') agar
            // normalizePdlnRecord() di assets/script.js memetakan kolom Jabatan & filter #fjab dengan tepat
            'kategori_pemohon'   => $kunciJabatan,
            'jab'                => $kunciJabatan,
            'nama_lengkap'       => $namaPemohon,
            'nama_peserta'       => $daftarNamaPeserta[0],
            'peserta'            => $daftarNamaPeserta,
            'nim'                => $barisData['nim'] ?? null,
            'nip'                => $barisData['nip'] ?? null,
            'nip_nim'            => $identitasNomor,
            'unit_kerja'         => $unitKerja,
            'jurusan'            => $unitKerja,
            'nama_kegiatan'      => (string)($barisData['nama_kegiatan'] ?? '-'),
            'kegiatan'           => (string)($barisData['nama_kegiatan'] ?? '-'),
            'jenis_kegiatan'     => (string)($barisData['jenis_kegiatan'] ?? ''),
            'negara_tujuan'      => normalizeNegaraTujuan((string)($barisData['negara_tujuan'] ?? '-')),
            'neg'                => normalizeNegaraTujuan((string)($barisData['negara_tujuan'] ?? '-')),
            'institusi_tujuan'   => (string)($barisData['institusi_tujuan'] ?? ''),
            'kota'               => (string)($barisData['institusi_tujuan'] ?? ''),
            'tgl_berangkat'      => (string)($barisData['tgl_berangkat'] ?? ''),
            'tgl_pulang'         => (string)($barisData['tgl_pulang'] ?? ''),
            'sumber_dana'        => (string)($barisData['sumber_dana'] ?? ''),
            'tgl_pengajuan'      => $tanggalPengajuanRingkas,
            'tgl_pengajuan_full' => $tanggalPengajuanMentah,
            'd'                  => $tanggalPengajuanRingkas,
            'status_pdln'        => (string)($barisData['status_pdln'] ?? 'baru'),
            'status_label'       => $hasilPemetaanStatus['label'],
            'status_group'       => $hasilPemetaanStatus['group'],
            'st'                 => $hasilPemetaanStatus['st'],
            'progres_persen'     => $hasilPemetaanStatus['prog'],
            'prog'               => $hasilPemetaanStatus['prog'],
            'lap'                => !empty($barisData['id_laporan']),
            'wajib_paspor'       => (string)($barisData['wajib_paspor'] ?? 'Tidak'),
            'nomor_sp_setneg'    => (string)($barisData['nomor_sp_setneg'] ?? ''),
            'file_sp_final'      => (string)($barisData['file_sp_final'] ?? ''),
            'has_paspor_dinas'   => !empty($barisData['id_proses_paspor']),
            'id_proses_paspor'   => !empty($barisData['id_proses_paspor']) ? (int)$barisData['id_proses_paspor'] : null,
            'paspor_jenis_proses'=> (string)($barisData['paspor_jenis_proses'] ?? ''),
            'paspor_status'      => (string)($barisData['paspor_status'] ?? ''),
            'paspor_file_syarat' => (string)($barisData['paspor_file_syarat'] ?? ''),
            'paspor_tgl_kirim'   => (string)($barisData['paspor_tgl_kirim'] ?? ''),
            'catatan_admin'      => $catatanAdmin,
            'note'               => $objekCatatan,
        ];
    }
}

if (!function_exists('getPdlnByUser')) {
    /**
     * Mengambil daftar pengajuan PDLN milik 1 user dari PostgreSQL (diurutkan terbaru).
     */
    function getPdlnByUser(PDO $koneksiDatabase, int $idPengguna): array
    {
        if ($idPengguna <= 0) {
            return [];
        }

        ensurePdlnSchema($koneksiDatabase);

        $perintahSql = "SELECT p.*,
                       u.username,
                       m.nim AS mhs_nim, m.nama_lengkap AS mhs_nama, m.jurusan AS mhs_jurusan,
                       c.nip AS civ_nip, c.nama_lengkap AS civ_nama, c.gelar_depan, c.gelar_belakang,
                       c.jabatan AS civ_jabatan, c.unit_kerja AS civ_unit_kerja,
                       lp.id_laporan,
                       sp.nomor_sp_setneg, sp.file_sp_final,
                       px.id_proses_paspor,
                       px.jenis_proses AS paspor_jenis_proses,
                       px.file_syarat_paspor AS paspor_file_syarat,
                       px.status_saat_ini AS paspor_status,
                       px.tgl_kirim AS paspor_tgl_kirim
                FROM pdln p
                LEFT JOIN users u ON p.id_user = u.id_user
                LEFT JOIN mahasiswa m ON p.nim = m.nim OR (p.nim IS NULL AND p.id_user = m.id_user)
                LEFT JOIN civitas c ON p.nip = c.nip OR (p.nip IS NULL AND p.id_user = c.id_user)
                LEFT JOIN laporan_pdln lp ON p.id_pdln = lp.id_pdln
                LEFT JOIN sp_setneg sp ON p.id_pdln = sp.id_pdln
                LEFT JOIN paspor_exit_permit px ON p.id_pdln = px.id_pdln
                WHERE p.id_user = :id_user
                ORDER BY p.tgl_pengajuan DESC, p.id_pdln DESC";

        $pernyataanQuery = $koneksiDatabase->prepare($perintahSql);
        $pernyataanQuery->execute([':id_user' => $idPengguna]);
        $daftarBaris = $pernyataanQuery->fetchAll(PDO::FETCH_ASSOC);

        $daftarHasil = [];
        foreach ($daftarBaris as $barisData) {
            $daftarHasil[] = formatPdlnRowForFrontend($barisData);
        }
        return $daftarHasil;
    }
}

if (!function_exists('getAllPdlnForAdmin')) {
    /**
     * Mengambil seluruh daftar pengajuan PDLN dari PostgreSQL untuk halaman Admin.
     */
    function getAllPdlnForAdmin(PDO $koneksiDatabase): array
    {
        ensurePdlnSchema($koneksiDatabase);

        $perintahSql = "SELECT p.*,
                       u.username,
                       m.nim AS mhs_nim, m.nama_lengkap AS mhs_nama, m.jurusan AS mhs_jurusan,
                       c.nip AS civ_nip, c.nama_lengkap AS civ_nama, c.gelar_depan, c.gelar_belakang,
                       c.jabatan AS civ_jabatan, c.unit_kerja AS civ_unit_kerja,
                       lp.id_laporan,
                       sp.nomor_sp_setneg, sp.file_sp_final,
                       px.id_proses_paspor,
                       px.jenis_proses AS paspor_jenis_proses,
                       px.file_syarat_paspor AS paspor_file_syarat,
                       px.status_saat_ini AS paspor_status,
                       px.tgl_kirim AS paspor_tgl_kirim
                FROM pdln p
                LEFT JOIN users u ON p.id_user = u.id_user
                LEFT JOIN mahasiswa m ON p.nim = m.nim OR (p.nim IS NULL AND p.id_user = m.id_user)
                LEFT JOIN civitas c ON p.nip = c.nip OR (p.nip IS NULL AND p.id_user = c.id_user)
                LEFT JOIN laporan_pdln lp ON p.id_pdln = lp.id_pdln
                LEFT JOIN sp_setneg sp ON p.id_pdln = sp.id_pdln
                LEFT JOIN paspor_exit_permit px ON p.id_pdln = px.id_pdln
                ORDER BY p.tgl_pengajuan DESC, p.id_pdln DESC";

        $pernyataanQuery = $koneksiDatabase->query($perintahSql);
        $daftarBaris = $pernyataanQuery->fetchAll(PDO::FETCH_ASSOC);

        $daftarHasil = [];
        foreach ($daftarBaris as $barisData) {
            $daftarHasil[] = formatPdlnRowForFrontend($barisData);
        }
        return $daftarHasil;
    }
}

if (!function_exists('getPdlnDashboardStats')) {
    /**
     * Menghitung statistik real-time PDLN dari PostgreSQL (konsisten huruf besar/kecil).
     * Jika `$idPengguna` diberikan, menghitung khusus untuk user tersebut; jika `null`, menghitung seluruh PDLN.
     */
    function getPdlnDashboardStats(PDO $koneksiDatabase, ?int $idPengguna = null): array
    {
        ensurePdlnSchema($koneksiDatabase);

        $daftarBaris = ($idPengguna !== null && $idPengguna > 0)
            ? getPdlnByUser($koneksiDatabase, $idPengguna)
            : getAllPdlnForAdmin($koneksiDatabase);

        $totalPengajuan = count($daftarBaris);
        $jumlahPerTahap = [
            'baru'          => 0,
            'verifikasi'    => 0,
            'proses_kampus' => 0,
            'setneg'        => 0,
            'proses_akhir'  => 0,
            'disetujui'     => 0,
            'ditolak'       => 0,
        ];
        $jumlahPerKelompok = [
            'proses'    => 0,
            'disetujui' => 0,
            'ditolak'   => 0,
        ];
        $jumlahPerKategori = [
            'mahasiswa' => 0,
            'sivitas'   => 0,
        ];
        $petaNegaraTujuan  = [];
        $jumlahBulanIni    = 0;
        $totalSpSetneg     = 0;
        $totalPaspor       = 0;
        $totalLaporan      = 0;
        $tahunBulanSaatIni = date('Y-m');

        foreach ($daftarBaris as $barisPdln) {
            $kodeTahap        = $barisPdln['st'] ?? 'baru';
            $kelompokStatus   = $barisPdln['status_group'] ?? 'proses';
            $kategoriPemohon  = ($barisPdln['kategori_asli'] ?? 'sivitas') === 'mahasiswa' ? 'mahasiswa' : 'sivitas';

            if (isset($jumlahPerTahap[$kodeTahap])) {
                $jumlahPerTahap[$kodeTahap]++;
            }
            if (isset($jumlahPerKelompok[$kelompokStatus])) {
                $jumlahPerKelompok[$kelompokStatus]++;
            }
            $jumlahPerKategori[$kategoriPemohon]++;

            $negaraTujuan = normalizeNegaraTujuan((string)($barisPdln['negara_tujuan'] ?? ''));
            if ($negaraTujuan !== '' && $negaraTujuan !== '-') {
                $kunciNegara = function_exists('mb_strtolower') ? mb_strtolower($negaraTujuan, 'UTF-8') : strtolower($negaraTujuan);
                if (!isset($petaNegaraTujuan[$kunciNegara])) {
                    $petaNegaraTujuan[$kunciNegara] = ['label' => $negaraTujuan, 'jumlah' => 0];
                }
                $petaNegaraTujuan[$kunciNegara]['jumlah']++;
            }

            if (strpos((string)($barisPdln['d'] ?? ''), $tahunBulanSaatIni) === 0) {
                $jumlahBulanIni++;
            }

            if ($kodeTahap === 'disetujui' || !empty($barisPdln['file_sp_final'])) {
                $totalSpSetneg++;
            }
            if ($kodeTahap === 'disetujui' || !empty($barisPdln['has_paspor_dinas']) || strcasecmp((string)($barisPdln['wajib_paspor'] ?? ''), 'Ya') === 0) {
                if ($kodeTahap === 'disetujui' || !empty($barisPdln['has_paspor_dinas'])) {
                    $totalPaspor++;
                }
            }
            if (!empty($barisPdln['lap'])) {
                $totalLaporan++;
            }
        }

        uasort($petaNegaraTujuan, static function (array $a, array $b): int {
            return ($b['jumlah'] <=> $a['jumlah']) ?: strcasecmp($a['label'], $b['label']);
        });
        $daftarNegaraTeratas = [];
        foreach (array_slice($petaNegaraTujuan, 0, 5) as $itemNegara) {
            $daftarNegaraTeratas[] = [
                'negara' => $itemNegara['label'],
                'jumlah' => $itemNegara['jumlah'],
            ];
        }

        return [
            'total_pengajuan' => $totalPengajuan,
            'total_sp_setneg' => $totalSpSetneg,
            'total_paspor'    => $totalPaspor,
            'total_laporan'   => $totalLaporan,
            'bulan_ini'       => $jumlahBulanIni,
            'per_stage'       => $jumlahPerTahap,
            'per_group'       => $jumlahPerKelompok,
            'per_kategori'    => $jumlahPerKategori,
            'top_negara'      => $daftarNegaraTeratas,
            'terbaru'         => $daftarBaris[0] ?? null,
            'items'           => $daftarBaris,
        ];
    }
}

// Jika file ini dipanggil langsung sebagai endpoint HTTP (misal fetch('process/pdln-statistik.php'))
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'pdln-statistik.php') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $cakupanData     = strtolower(trim((string)($_GET['scope'] ?? 'user')));
        $idPenggunaSesi  = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
        $peranSesi       = strtolower(trim((string)($_SESSION['user']['role'] ?? $_SESSION['role'] ?? '')));
        $adalahEksternal = in_array($peranSesi, ['eksternal', 'mhl', 'mahasiswa_luar'], true);
        $adalahAdmin     = !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['admin_user']);
        $idValidDb       = !empty($idPenggunaSesi) && ctype_digit((string)$idPenggunaSesi) && (int)$idPenggunaSesi > 0 && (int)$idPenggunaSesi <= 2147483647;

        if (($cakupanData === 'all' && $adalahAdmin) || !$idValidDb || $adalahEksternal) {
            $dataStatistik = getPdlnDashboardStats($koneksiDatabase, null);
        } else {
            $dataStatistik = getPdlnDashboardStats($koneksiDatabase, (int)$idPenggunaSesi);
        }

        echo json_encode([
            'status' => 'ok',
            'data'   => $dataStatistik,
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $kesalahanSistem) {
        http_response_code(500);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Gagal memuat statistik PDLN: ' . $kesalahanSistem->getMessage(),
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

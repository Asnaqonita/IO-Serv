<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN FORMULIR PENGAJUAN PDLN (process/pdln-submit.php)
 * ============================================================================
 * Halo Tim! File ini adalah target pengiriman (`action="process/pdln-submit.php"`)
 * dari formulir `#f-pdln` pada halaman `pdln-user.php` (Sub-menu Input Pengajuan).
 *
 * DATA YANG DITERIMA FILE INI DARI FORM PDLN:
 * 1. Bagian 01 (Identitas Pemohon):
 *    `kategori_pemohon` ('mahasiswa' atau 'sivitas'), beserta biodata pemohon
 *    (`nama_lengkap`, `nim`/`nip`, `nidn`, `jurusan`/`unit_kerja`, `prodi`/`jabatan`,
 *    `pangkat_golongan`, `no_paspor`, `no_hp`, `email`/`email_pnj`).
 * 2. Bagian 02 (Detail Kegiatan Luar Negeri):
 *    `nama_kegiatan`, `jenis_kegiatan`, `negara_tujuan`, `institusi_tujuan`,
 *    `tgl_berangkat`, `tgl_pulang`, `sumber_dana`.
 * 3. Bagian 03 (Upload 12 Dokumen PDLN - `$_FILES`):
 *    `file_tor`, `file_memo`, `file_surat_tugas`, `file_undangan`, `file_jadwal`,
 *    `file_setneg`, `file_relevansi`, `file_pembiayaan`, `file_mou`, `file_brosur`,
 *    `file_bukti_reg`, `file_clearance`.
 * 4. Bagian 04 (Array Data Peserta Kegiatan - bisa 1 s/d 10 peserta):
 *    `nama_peserta[]`, `nip[]`, `nik[]`, `no_paspor_peserta[]`, `kategori_jabatan[]`,
 *    `jabatan[]`, `email[]`, `no_telp[]`, serta file `ktp[]` dan `paspor[]`.
 * ============================================================================
 */
<<<<<<< Updated upstream
=======
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/get-profil.php';
require_once __DIR__ . '/pdln-statistik.php';

// 1. Pastikan request dikirim dengan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pdln-user.php#pdln/input');
    exit;
}

// 2. Validasi session login pengguna aktif
$idPenggunaMentah = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id_user'] ?? null;
if (empty($idPenggunaMentah) || !ctype_digit((string)$idPenggunaMentah) || (int)$idPenggunaMentah <= 0 || (int)$idPenggunaMentah > 2147483647) {
    $_SESSION['error'] = 'Silakan login menggunakan akun terdaftar terlebih dahulu untuk mengajukan layanan PDLN.';
    header('Location: auth-login.php');
    exit;
}
$idPengguna = (int)$idPenggunaMentah;

// 3. Tarik profil terbaru dari PostgreSQL & verifikasi hak akses role internal PNJ
$profilPengguna = getFreshUserProfile($koneksiDatabase, $idPengguna);
if (empty($profilPengguna) || empty($profilPengguna['id_user'])) {
    $_SESSION['error'] = 'Data profil pengguna tidak ditemukan di database. Silakan login kembali.';
    header('Location: auth-login.php');
    exit;
}

$peranPenggunaMentah = strtolower(trim((string)($profilPengguna['role'] ?? '')));
if (in_array($peranPenggunaMentah, ['dosen', 'tendik', 'civitas', 'sivitas'], true)) {
    $peranStandar = 'sivitas';
} elseif ($peranPenggunaMentah === 'mahasiswa') {
    $peranStandar = 'mahasiswa';
} else {
    $_SESSION['error'] = 'Layanan PDLN hanya tersedia untuk Mahasiswa dan Sivitas (Dosen & Tendik) PNJ.';
    header('Location: ../index.php');
    exit;
}

/**
 * Fungsi bantu validasi & simpan 1 berkas upload ke `uploads/pdln/`.
 * Menyimpan daftar file yang baru dipindahkan ke `$daftarLokasiFileTerunggah` agar bisa
 * dibersihkan otomatis apabila transaksi database mengalami rollback.
 */
function uploadSinglePdlnFile(
    array $informasiFile,
    string $labelBerkas,
    string $kunciAman,
    string $kodePdln,
    bool $wajibDiunggah,
    string $direktoriUnggahAbsolut,
    array &$daftarLokasiFileTerunggah
): ?string {
    $kodeKesalahanUnggah = $informasiFile['error'] ?? UPLOAD_ERR_NO_FILE;
    $namaFileAsli        = trim((string)($informasiFile['name'] ?? ''));

    if ($namaFileAsli === '' || $kodeKesalahanUnggah === UPLOAD_ERR_NO_FILE) {
        if ($wajibDiunggah) {
            throw new Exception("Berkas wajib ({$labelBerkas}) belum diunggah.");
        }
        return null;
    }

    if ($kodeKesalahanUnggah !== UPLOAD_ERR_OK) {
        throw new Exception("Terjadi kesalahan saat mengunggah berkas ({$labelBerkas}). Pastikan ukuran file tidak melebihi batas server.");
    }

    $batasUkuranMaksimal = 5 * 1024 * 1024; // 5 MB
    $ukuranBerkas        = (int)($informasiFile['size'] ?? 0);
    if ($ukuranBerkas <= 0 || $ukuranBerkas > $batasUkuranMaksimal) {
        throw new Exception("Ukuran berkas {$labelBerkas} ({$namaFileAsli}) tidak valid atau melebihi batas maksimal 5 MB.");
    }

    $daftarEkstensiDiizinkan = ['pdf', 'jpg', 'jpeg', 'png'];
    $ekstensiBerkas = strtolower(pathinfo($namaFileAsli, PATHINFO_EXTENSION));
    if (!in_array($ekstensiBerkas, $daftarEkstensiDiizinkan, true)) {
        throw new Exception("Format berkas {$labelBerkas} ({$namaFileAsli}) tidak didukung. Gunakan PDF, JPG, atau PNG.");
    }

    $lokasiSementara = (string)($informasiFile['tmp_name'] ?? '');
    if ($lokasiSementara === '' || !is_uploaded_file($lokasiSementara)) {
        throw new Exception("File sementara untuk berkas ({$labelBerkas}) tidak ditemukan di server.");
    }

    if (function_exists('finfo_open')) {
        $pemeriksaTipeFile = finfo_open(FILEINFO_MIME_TYPE);
        if ($pemeriksaTipeFile !== false) {
            $tipeMimeBerkas = (string)finfo_file($pemeriksaTipeFile, $lokasiSementara);
            finfo_close($pemeriksaTipeFile);
            $daftarMimeDiizinkan = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
            if ($tipeMimeBerkas !== '' && !in_array(strtolower($tipeMimeBerkas), $daftarMimeDiizinkan, true)) {
                throw new Exception("Tipe konten berkas {$labelBerkas} ({$namaFileAsli}) tidak sesuai standar PDF/JPG/PNG.");
            }
        }
    }

    if (!is_dir($direktoriUnggahAbsolut)) {
        if (!mkdir($direktoriUnggahAbsolut, 0755, true) && !is_dir($direktoriUnggahAbsolut)) {
            throw new Exception('Gagal membuat direktori penyimpanan uploads/pdln/ di server.');
        }
    }

    // Sanitasi nama file dari karakter spesial dan tambahkan token unik anti-duplikat
    $kodePdlnBersih   = preg_replace('/[^a-zA-Z0-9_-]/', '', $kodePdln);
    $kunciBerkasBersih = preg_replace('/[^a-zA-Z0-9_]/', '', $kunciAman);
    $namaDasarAsli    = pathinfo($namaFileAsli, PATHINFO_FILENAME);
    $namaAsliBersih   = preg_replace('/[^a-zA-Z0-9_-]/', '_', $namaDasarAsli);
    $namaAsliBersih   = trim(preg_replace('/_+/', '_', (string)$namaAsliBersih), '_');
    $namaAsliBersih   = substr($namaAsliBersih !== '' ? $namaAsliBersih : 'dokumen', 0, 40);

    $tokenUnik          = bin2hex(random_bytes(4));
    $namaFileAkhir      = $kodePdlnBersih . '_' . $kunciBerkasBersih . '_' . $namaAsliBersih . '_' . $tokenUnik . '.' . $ekstensiBerkas;
    $lokasiTujuanAbsolut = rtrim($direktoriUnggahAbsolut, '/\\') . DIRECTORY_SEPARATOR . $namaFileAkhir;

    if (!move_uploaded_file($lokasiSementara, $lokasiTujuanAbsolut)) {
        throw new Exception("Gagal menyimpan berkas unggahan ({$labelBerkas}) ke folder uploads/pdln/.");
    }

    $daftarLokasiFileTerunggah[] = $lokasiTujuanAbsolut;
    return 'uploads/pdln/' . $namaFileAkhir;
}

/**
 * Mengambil nilai string skalar secara aman dari `$_POST` (mencegah error
 * "Array to string conversion" apabila ada input array dengan nama serupa).
 */
function postScalar(string $namaKunci, string $nilaiCadangan = ''): string
{
    if (!isset($_POST[$namaKunci]) || is_array($_POST[$namaKunci])) {
        return $nilaiCadangan;
    }
    return trim((string)$_POST[$namaKunci]);
}

$daftarLokasiFileTerunggah = [];

try {
    ensurePdlnSchema($koneksiDatabase);
    $koneksiDatabase->beginTransaction();

    // 4. Tentukan kategori_pemohon sesuai role akun ('mahasiswa' atau 'sivitas')
    $kategoriPemohon = ($peranStandar === 'mahasiswa') ? 'mahasiswa' : 'sivitas';

    // 5. Resolusi NIM / NIP yang valid terhadap Foreign Key tabel `mahasiswa` / `civitas`
    $nomorNim = null;
    $nomorNip = null;

    if ($kategoriPemohon === 'mahasiswa') {
        $pernyataanMahasiswa = $koneksiDatabase->prepare("SELECT nim, no_paspor FROM mahasiswa WHERE id_user = :id_user LIMIT 1");
        $pernyataanMahasiswa->execute([':id_user' => $idPengguna]);
        $barisMahasiswa = $pernyataanMahasiswa->fetch(PDO::FETCH_ASSOC);

        if ($barisMahasiswa && !empty($barisMahasiswa['nim'])) {
            $nomorNim = (string)$barisMahasiswa['nim'];
        } else {
            $masukanNim = postScalar('nim', (string)($profilPengguna['nim'] ?? ''));
            if ($masukanNim !== '') {
                $pernyataanCekNim = $koneksiDatabase->prepare("SELECT nim FROM mahasiswa WHERE nim = :nim LIMIT 1");
                $pernyataanCekNim->execute([':nim' => $masukanNim]);
                $nomorNim = $pernyataanCekNim->fetchColumn() ?: null;
            }
        }

        $masukanPaspor = postScalar('no_paspor');
        if ($nomorNim !== null && $masukanPaspor !== '' && $masukanPaspor !== '-' && $masukanPaspor !== ($barisMahasiswa['no_paspor'] ?? '')) {
            $pernyataanPerbaruiPaspor = $koneksiDatabase->prepare("UPDATE mahasiswa SET no_paspor = :no_paspor WHERE nim = :nim AND id_user = :id_user");
            $pernyataanPerbaruiPaspor->execute([
                ':no_paspor' => $masukanPaspor,
                ':nim'       => $nomorNim,
                ':id_user'   => $idPengguna,
            ]);
            $_SESSION['user']['no_paspor'] = $masukanPaspor;
        }
    } else {
        $pernyataanSivitas = $koneksiDatabase->prepare("SELECT nip, no_paspor FROM civitas WHERE id_user = :id_user LIMIT 1");
        $pernyataanSivitas->execute([':id_user' => $idPengguna]);
        $barisSivitas = $pernyataanSivitas->fetch(PDO::FETCH_ASSOC);

        if ($barisSivitas && !empty($barisSivitas['nip'])) {
            $nomorNip = (string)$barisSivitas['nip'];
        } else {
            $masukanNip = postScalar('nip_pemohon', postScalar('nip', (string)($profilPengguna['nip'] ?? '')));
            if ($masukanNip !== '' && $masukanNip !== '-') {
                $pernyataanCekNip = $koneksiDatabase->prepare("SELECT nip FROM civitas WHERE nip = :nip LIMIT 1");
                $pernyataanCekNip->execute([':nip' => $masukanNip]);
                $nomorNip = $pernyataanCekNip->fetchColumn() ?: null;
            }
        }

        $masukanPaspor = postScalar('no_paspor');
        if ($nomorNip !== null && $masukanPaspor !== '' && $masukanPaspor !== '-' && $masukanPaspor !== ($barisSivitas['no_paspor'] ?? '')) {
            $pernyataanPerbaruiPaspor = $koneksiDatabase->prepare("UPDATE civitas SET no_paspor = :no_paspor WHERE nip = :nip AND id_user = :id_user");
            $pernyataanPerbaruiPaspor->execute([
                ':no_paspor' => $masukanPaspor,
                ':nip'       => $nomorNip,
                ':id_user'   => $idPengguna,
            ]);
            $_SESSION['user']['no_paspor'] = $masukanPaspor;
        }
    }

    // 6. Validasi detail kegiatan luar negeri (Bagian 02)
    $namaKegiatan     = postScalar('nama_kegiatan');
    $jenisKegiatan    = postScalar('jenis_kegiatan');
    $negaraTujuan     = normalizeNegaraTujuan(postScalar('negara_tujuan', postScalar('tempat_kegiatan')));
    $institusiTujuan  = postScalar('institusi_tujuan');
    $tanggalBerangkat = postScalar('tgl_berangkat', postScalar('tgl_mulai'));
    $tanggalPulang    = postScalar('tgl_pulang', postScalar('tgl_selesai'));
    $sumberDana       = postScalar('sumber_dana');
    $wajibPasporMentah = postScalar('wajib_paspor', 'Tidak');
    $wajibPaspor       = in_array($wajibPasporMentah, ['Ya', 'Tidak'], true) ? $wajibPasporMentah : 'Tidak';

    if (
        $namaKegiatan === '' ||
        $jenisKegiatan === '' ||
        $negaraTujuan === '' ||
        $institusiTujuan === '' ||
        $tanggalBerangkat === '' ||
        $tanggalPulang === '' ||
        $sumberDana === ''
    ) {
        throw new Exception('Harap lengkapi seluruh kolom wajib pada Detail Kegiatan Luar Negeri.');
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalBerangkat) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalPulang)) {
        throw new Exception('Format Tanggal Berangkat atau Tanggal Pulang tidak valid.');
    }

    if ($tanggalPulang < $tanggalBerangkat) {
        throw new Exception('Tanggal pulang tidak boleh lebih awal daripada tanggal berangkat.');
    }

    // 7. Buat kode tiket pengajuan unik (PDLN-YYYY-XXXX)
    $kodePdln = 'PDLN-' . date('Y') . '-' . random_int(1000, 9999);
    $pernyataanCekKode = $koneksiDatabase->prepare("SELECT COUNT(*) FROM pdln WHERE kode_pdln = :kode");
    for ($percobaanKode = 0; $percobaanKode < 8; $percobaanKode++) {
        $pernyataanCekKode->execute([':kode' => $kodePdln]);
        if ((int)$pernyataanCekKode->fetchColumn() === 0) {
            break;
        }
        $kodePdln = 'PDLN-' . date('Y') . '-' . random_int(1000, 9999);
    }

    // 8. Pastikan folder `uploads/pdln/` tersedia dengan permission 0755
    $direktoriUnggahAbsolut = __DIR__ . '/../uploads/pdln';
    if (!is_dir($direktoriUnggahAbsolut)) {
        mkdir($direktoriUnggahAbsolut, 0755, true);
    }

    // 9. Validasi & unggah 12 dokumen PDLN sesuai atribut `required` pada `pdln-user.php`
    $daftarDefinisiDokumen = [
        'file_tor'         => ['label' => 'TOR Kegiatan',                  'required' => true],
        'file_memo'        => ['label' => 'Memo Persetujuan',              'required' => false],
        'file_surat_tugas' => ['label' => 'Surat Tugas',                   'required' => true],
        'file_undangan'    => ['label' => 'Undangan',                      'required' => true],
        'file_jadwal'      => ['label' => 'Jadwal Kegiatan',               'required' => true],
        'file_setneg'      => ['label' => 'Surat Persetujuan Setneg',      'required' => true],
        'file_relevansi'   => ['label' => 'Surat Keterangan Relevansi',    'required' => true],
        'file_pembiayaan'  => ['label' => 'Surat Pernyataan Pembiayaan',   'required' => true],
        'file_mou'         => ['label' => 'Draft MoU / MoA',               'required' => false],
        'file_brosur'      => ['label' => 'Brosur',                        'required' => false],
        'file_bukti_reg'   => ['label' => 'Bukti Registrasi',              'required' => false],
        'file_clearance'   => ['label' => 'Clearance Letter',              'required' => false],
    ];

    $daftarDokumenTerunggah = [];
    foreach ($daftarDefinisiDokumen as $kunciDokumen => $aturanDokumen) {
        $itemBerkas = isset($_FILES[$kunciDokumen]) && is_array($_FILES[$kunciDokumen]) ? $_FILES[$kunciDokumen] : [];
        $daftarDokumenTerunggah[$kunciDokumen] = uploadSinglePdlnFile(
            $itemBerkas,
            $aturanDokumen['label'],
            $kunciDokumen,
            $kodePdln,
            $aturanDokumen['required'],
            $direktoriUnggahAbsolut,
            $daftarLokasiFileTerunggah
        );
    }

    // 10. Proses Bagian 04: Array Data Peserta Kegiatan (1 s/d 10 peserta) beserta file KTP & Paspor
    $masukanNamaPeserta            = isset($_POST['nama_peserta']) && is_array($_POST['nama_peserta']) ? $_POST['nama_peserta'] : [];
    $masukanNipPeserta             = isset($_POST['nip']) && is_array($_POST['nip']) ? $_POST['nip'] : [];
    $masukanNikPeserta             = isset($_POST['nik']) && is_array($_POST['nik']) ? $_POST['nik'] : [];
    $masukanPasporPeserta          = isset($_POST['no_paspor_peserta']) && is_array($_POST['no_paspor_peserta']) ? $_POST['no_paspor_peserta'] : [];
    $masukanKategoriJabatanPeserta = isset($_POST['kategori_jabatan']) && is_array($_POST['kategori_jabatan']) ? $_POST['kategori_jabatan'] : [];
    $masukanJabatanPeserta         = isset($_POST['jabatan']) && is_array($_POST['jabatan']) ? $_POST['jabatan'] : [];
    $masukanEmailPeserta           = isset($_POST['email']) && is_array($_POST['email']) ? $_POST['email'] : [];
    $masukanTeleponPeserta         = isset($_POST['no_telp']) && is_array($_POST['no_telp']) ? $_POST['no_telp'] : [];

    $daftarPeserta = [];
    $jumlahMaksimalPeserta = min(count($masukanNamaPeserta), 10);

    for ($indeksPeserta = 0; $indeksPeserta < $jumlahMaksimalPeserta; $indeksPeserta++) {
        $namaSatuPeserta            = trim((string)($masukanNamaPeserta[$indeksPeserta] ?? ''));
        $nipSatuPeserta             = trim((string)($masukanNipPeserta[$indeksPeserta] ?? ''));
        $nikSatuPeserta             = trim((string)($masukanNikPeserta[$indeksPeserta] ?? ''));
        $pasporSatuPeserta          = trim((string)($masukanPasporPeserta[$indeksPeserta] ?? ''));
        $kategoriJabatanSatuPeserta = trim((string)($masukanKategoriJabatanPeserta[$indeksPeserta] ?? ''));
        $jabatanSatuPeserta         = trim((string)($masukanJabatanPeserta[$indeksPeserta] ?? ''));
        $emailSatuPeserta           = trim((string)($masukanEmailPeserta[$indeksPeserta] ?? ''));
        $teleponSatuPeserta         = trim((string)($masukanTeleponPeserta[$indeksPeserta] ?? ''));

        if ($namaSatuPeserta === '') {
            throw new Exception('Nama lengkap pada Peserta ' . ($indeksPeserta + 1) . ' wajib diisi.');
        }

        $lokasiBerkasKtp = null;
        if (isset($_FILES['ktp']['name'][$indeksPeserta]) && $_FILES['ktp']['name'][$indeksPeserta] !== '') {
            $dataBerkasKtp = [
                'name'     => $_FILES['ktp']['name'][$indeksPeserta],
                'type'     => $_FILES['ktp']['type'][$indeksPeserta] ?? '',
                'tmp_name' => $_FILES['ktp']['tmp_name'][$indeksPeserta] ?? '',
                'error'    => $_FILES['ktp']['error'][$indeksPeserta] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $_FILES['ktp']['size'][$indeksPeserta] ?? 0,
            ];
            $lokasiBerkasKtp = uploadSinglePdlnFile(
                $dataBerkasKtp,
                'KTP Peserta ' . ($indeksPeserta + 1),
                'peserta' . ($indeksPeserta + 1) . '_ktp',
                $kodePdln,
                false,
                $direktoriUnggahAbsolut,
                $daftarLokasiFileTerunggah
            );
        }

        $lokasiBerkasPaspor = null;
        if (isset($_FILES['paspor']['name'][$indeksPeserta]) && $_FILES['paspor']['name'][$indeksPeserta] !== '') {
            $dataBerkasPaspor = [
                'name'     => $_FILES['paspor']['name'][$indeksPeserta],
                'type'     => $_FILES['paspor']['type'][$indeksPeserta] ?? '',
                'tmp_name' => $_FILES['paspor']['tmp_name'][$indeksPeserta] ?? '',
                'error'    => $_FILES['paspor']['error'][$indeksPeserta] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $_FILES['paspor']['size'][$indeksPeserta] ?? 0,
            ];
            $lokasiBerkasPaspor = uploadSinglePdlnFile(
                $dataBerkasPaspor,
                'Paspor Peserta ' . ($indeksPeserta + 1),
                'peserta' . ($indeksPeserta + 1) . '_paspor',
                $kodePdln,
                false,
                $direktoriUnggahAbsolut,
                $daftarLokasiFileTerunggah
            );
        }

        $daftarPeserta[] = [
            'urutan'            => $indeksPeserta + 1,
            'nama_peserta'      => $namaSatuPeserta,
            'nip'               => $nipSatuPeserta,
            'nik'               => $nikSatuPeserta,
            'no_paspor_peserta' => $pasporSatuPeserta,
            'kategori_jabatan'  => $kategoriJabatanSatuPeserta,
            'jabatan'           => $jabatanSatuPeserta,
            'email'             => $emailSatuPeserta,
            'no_telp'           => $teleponSatuPeserta,
            'file_ktp'          => $lokasiBerkasKtp,
            'file_paspor'       => $lokasiBerkasPaspor,
        ];
    }

    // Snapshot metadata pemohon & kegiatan untuk kolom JSONB `data_form`
    $ringkasanDataPemohon = [
        'nama_lengkap'     => postScalar('nama_lengkap', (string)($profilPengguna['nama_lengkap'] ?? '')),
        'kategori_pemohon' => $kategoriPemohon,
        'nim'              => $nomorNim ?? postScalar('nim'),
        'nip'              => $nomorNip ?? postScalar('nip_pemohon', (string)($profilPengguna['nip'] ?? '')),
        'nidn'             => postScalar('nidn', (string)($profilPengguna['nidn'] ?? '')),
        'jurusan'          => postScalar('jurusan', (string)($profilPengguna['jurusan'] ?? '')),
        'prodi'            => postScalar('prodi', (string)($profilPengguna['prodi'] ?? '')),
        'jabatan'          => postScalar('jabatan', (string)($profilPengguna['jabatan'] ?? '')),
        'pangkat_golongan' => postScalar('pangkat_golongan', (string)($profilPengguna['pangkat_golongan'] ?? '')),
        'unit_kerja'       => postScalar('unit_kerja', (string)($profilPengguna['unit_kerja'] ?? '')),
        'no_paspor'        => postScalar('no_paspor', (string)($profilPengguna['no_paspor'] ?? '')),
        'no_hp'            => postScalar('no_hp', (string)($profilPengguna['no_hp'] ?? '')),
        'email_pemohon'    => postScalar('email_pemohon', postScalar('email_pnj', (string)($profilPengguna['email_pnj'] ?? $profilPengguna['email'] ?? ''))),
        'wajib_paspor'     => $wajibPaspor,
    ];

    // 11. INSERT ke tabel `pdln` di PostgreSQL menggunakan Prepared Statement + RETURNING id_pdln
    $perintahSqlSimpan = "INSERT INTO pdln (
                    kode_pdln, id_user, kategori_pemohon, nim, nip,
                    nama_kegiatan, jenis_kegiatan, negara_tujuan, institusi_tujuan,
                    tgl_berangkat, tgl_pulang, sumber_dana, wajib_paspor,
                    file_memo, file_tor, file_bukti_reg, file_pembiayaan,
                    file_jadwal, file_clearance, file_mou,
                    file_surat_tugas, file_undangan, file_setneg, file_relevansi, file_brosur,
                    data_peserta, data_form,
                    status_pdln, progres_persen, catatan_admin
                  ) VALUES (
                    :kode_pdln, :id_user, :kategori_pemohon, :nim, :nip,
                    :nama_kegiatan, :jenis_kegiatan, :negara_tujuan, :institusi_tujuan,
                    :tgl_berangkat, :tgl_pulang, :sumber_dana, :wajib_paspor,
                    :file_memo, :file_tor, :file_bukti_reg, :file_pembiayaan,
                    :file_jadwal, :file_clearance, :file_mou,
                    :file_surat_tugas, :file_undangan, :file_setneg, :file_relevansi, :file_brosur,
                    CAST(:data_peserta AS jsonb), CAST(:data_form AS jsonb),
                    'baru', 0, NULL
                  ) RETURNING id_pdln";

    $pernyataanSimpan = $koneksiDatabase->prepare($perintahSqlSimpan);
    $pernyataanSimpan->execute([
        ':kode_pdln'        => $kodePdln,
        ':id_user'          => $idPengguna,
        ':kategori_pemohon' => $kategoriPemohon,
        ':nim'              => $nomorNim,
        ':nip'              => $nomorNip,
        ':nama_kegiatan'    => $namaKegiatan,
        ':jenis_kegiatan'   => $jenisKegiatan,
        ':negara_tujuan'    => $negaraTujuan,
        ':institusi_tujuan' => $institusiTujuan,
        ':tgl_berangkat'    => $tanggalBerangkat,
        ':tgl_pulang'       => $tanggalPulang,
        ':sumber_dana'      => $sumberDana,
        ':wajib_paspor'     => $wajibPaspor,
        ':file_memo'        => $daftarDokumenTerunggah['file_memo'],
        ':file_tor'         => $daftarDokumenTerunggah['file_tor'],
        ':file_bukti_reg'   => $daftarDokumenTerunggah['file_bukti_reg'],
        ':file_pembiayaan'  => $daftarDokumenTerunggah['file_pembiayaan'],
        ':file_jadwal'      => $daftarDokumenTerunggah['file_jadwal'],
        ':file_clearance'   => $daftarDokumenTerunggah['file_clearance'],
        ':file_mou'         => $daftarDokumenTerunggah['file_mou'],
        ':file_surat_tugas' => $daftarDokumenTerunggah['file_surat_tugas'],
        ':file_undangan'    => $daftarDokumenTerunggah['file_undangan'],
        ':file_setneg'      => $daftarDokumenTerunggah['file_setneg'],
        ':file_relevansi'   => $daftarDokumenTerunggah['file_relevansi'],
        ':file_brosur'      => $daftarDokumenTerunggah['file_brosur'],
        ':data_peserta'     => json_encode($daftarPeserta, JSON_UNESCAPED_UNICODE),
        ':data_form'        => json_encode($ringkasanDataPemohon, JSON_UNESCAPED_UNICODE),
    ]);
    $idPdlnBaru = (int)$pernyataanSimpan->fetchColumn();

    $koneksiDatabase->commit();

    $_SESSION['success'] = "Pengajuan PDLN ({$kodePdln}) berhasil dikirim! Status saat ini: Baru Diajukan (0%).";
    header('Location: ../pdln-user.php#pdln/progress');
    exit;
} catch (Throwable $kesalahanSistem) {
    if ($koneksiDatabase->inTransaction()) {
        $koneksiDatabase->rollBack();
    }
    foreach ($daftarLokasiFileTerunggah as $lokasiBerkasGagal) {
        if (is_file($lokasiBerkasGagal)) {
            @unlink($lokasiBerkasGagal);
        }
    }

    $_SESSION['error'] = 'Gagal mengirim pengajuan PDLN: ' . $kesalahanSistem->getMessage();
    header('Location: ../pdln-user.php#pdln/input');
    exit;
}
>>>>>>> Stashed changes

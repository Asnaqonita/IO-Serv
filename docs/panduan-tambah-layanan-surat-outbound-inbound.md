# Panduan Penambahan Layanan Surat Outbound dan Inbound

## Bagian 1. Penambahan Layanan Surat Outbound

### Langkah 1. Menyiapkan File Template Word di Folder `template/`

Sistem pembuatan surat menggunakan file `.docx` asli dari KUI tanpa membuat ulang tampilan surat dalam bentuk HTML. Library `PhpOffice\PhpWord\TemplateProcessor` akan membuka file `.docx` dari folder `template/`, mengisi bagian `${placeholder}` dengan data pemohon, menyimpan hasilnya ke `uploads/generated/`, lalu mengonversinya menjadi file `.pdf` menggunakan Microsoft Word atau LibreOffice.

Saat menyiapkan file `.docx` baru (misalnya `Surat Rekomendasi Pembuatan Paspor - outbound.docx`), perhatikan tiga ketentuan berikut:

1. Enam placeholder berikut digunakan oleh sistem penomoran dan tanda tangan elektronik pejabat KUI sehingga harus dibiarkan tetap tertulis apa adanya di dalam dokumen Word dan tidak boleh diisi dari input pengguna:
   - `${nomor_naskah}`
   - `${tanggal_naskah}`
   - `${jabatan_pengirim}`
   - `${ttd_pengirim}`
   - `${nama_pengirim}`
   - `${nip_pengirim}`

2. Ketika menuliskan placeholder data pemohon seperti `${nama_lengkap}` atau `${nim}` di Microsoft Word, ketik teks tersebut terlebih dahulu di Notepad, salin, lalu tempel menggunakan opsi Keep Text Only di Word. Cara ini mencegah Word memecah satu placeholder menjadi beberapa tag XML terpisah di balik layar yang menyebabkan placeholder gagal terbaca oleh PHPWord. Jika ingin menebalkan huruf, blok seluruh teks mulai dari karakter `$` hingga `}` sekaligus.

3. Simpan file `.docx` ke dalam folder `C:\xampp\htdocs\PBL-IO_SERVICE\template\`, kemudian jalankan perintah berikut di terminal pada folder proyek untuk memeriksa apakah seluruh placeholder sudah terbaca utuh:

```powershell
php -r 'require "vendor/autoload.php"; $pemrosesTemplate = new \PhpOffice\PhpWord\TemplateProcessor("template/Surat Rekomendasi Pembuatan Paspor - outbound.docx"); print_r($pemrosesTemplate->getVariables());'
```

Jika ada placeholder yang sudah ditulis di Word tetapi belum muncul pada daftar hasil perintah di atas, hapus placeholder tersebut di Word lalu tempel ulang sebagai teks polos dari Notepad.

### Langkah 2. Mendaftarkan Layanan Baru di `config/docx-templates.php`

Buka file `config/docx-templates.php` dan tambahkan konfigurasi layanan baru menggunakan kunci unik huruf kecil, misalnya `rekomendasi_paspor`. Bagian `file` mengarah ke lokasi template `.docx` di folder `template/`, bagian `docx_placeholders` berisi daftar placeholder milik pemohon (tanpa mencantumkan enam placeholder pejabat KUI), dan bagian `fields` mendefinisikan daftar kolom formulir yang digunakan oleh layanan tersebut.

```php
'rekomendasi_paspor' => [
    'kategori' => 'OUTBOUND',
    'judul'    => 'Surat Rekomendasi Pembuatan Paspor',
    'file'     => __DIR__ . '/../template/Surat Rekomendasi Pembuatan Paspor - outbound.docx',
    'docx_placeholders' => [
        'nama_lengkap',
        'nim',
        'tempat_lahir',
        'tanggal_lahir',
        'jurusan',
        'program_studi',
        'semester',
        'tahun_akademik',
        'kategori_program',
        'institusi_tujuan',
        'negara_tujuan',
        'tanggal_mulai',
        'tanggal_selesai',
    ],
    'fields' => [
        // Salin daftar definisi kolom dari konfigurasi rekomendasi_visa
        // lalu sesuaikan jika ada kolom tambahan khusus layanan ini
    ],
],
```

### Langkah 3. Menambahkan Pilihan Layanan dan Kolom Input di `outbound-user.php`

Buka file `outbound-user.php` dan cari elemen `<select name="jenis_layanan" id="outboundJenisLayanan" required>`. Tambahkan opsi baru dengan nilai atribut `value` yang sama persis dengan nama kunci pada `config/docx-templates.php`.

```html
<div class="f full">
  <label data-i18n="o_jl">Jenis Layanan</label>
  <select name="jenis_layanan" id="outboundJenisLayanan" required>
    <option value="" data-i18n="o_jl_pilih">Pilih Jenis Layanan</option>
    <option value="rekomendasi_visa">Recommendation Letter for Visa Application (Surat Pengantar Visa)</option>
    <option value="rekomendasi_paspor">Surat Rekomendasi Pembuatan Paspor</option>
    <option value="statement_enrollment">Statement of Enrollment (Surat Keterangan Mahasiswa Aktif)</option>
    <option value="director_recommendation">Director Recommendation Letter (Surat Rekomendasi Mobilitas)</option>
  </select>
</div>
```

Selanjutnya periksa apakah seluruh placeholder pada template baru sudah memiliki input di `outbound-user.php`. Secara bawaan, halaman ini sudah menyediakan 16 input (`nama_lengkap`, `nim`, `tempat_lahir`, `tanggal_lahir`, `jurusan`, `program_studi`, `no_paspor`, `semester`, `tahun_akademik`, `no_hp`, `email`, `jenis_layanan`, `kategori_program`, `institusi_tujuan`, `negara_tujuan`, `tanggal_mulai`, dan `tanggal_selesai`) yang sebagian besar terisi otomatis dari profil mahasiswa.

Apabila template surat baru membutuhkan data tambahan yang belum tersedia di formulir (misalnya `alamat_rumah`), tambahkan elemen input baru di dalam `<div class="grid">` pada `outbound-user.php` dengan atribut `name` yang sama persis dengan nama placeholder di Word:

```html
<div class="f">
  <label>Alamat Rumah</label>
  <input type="text" name="alamat_rumah" required placeholder="Alamat lengkap sesuai KTP">
</div>
```

### Langkah 4. Menghubungkan Data Form ke Placeholder di `process/outbound-submit.php` dan `process/generate-surat.php`

Ada tiga penyesuaian pada proses backend agar data kiriman form masuk ke dalam file `.docx`:

1. Daftarkan kunci layanan baru ke dalam array `$petaNamaLayanan` pada file `process/outbound-submit.php` dan `process/generate-surat.php` supaya sistem meneruskan pengajuan layanan tersebut ke pemroses dokumen otomatis:

```php
$petaNamaLayanan = [
    'rekomendasi_visa'                           => 'rekomendasi_visa',
    'Recommendation Letter for Visa Application' => 'rekomendasi_visa',
    'Surat Pengantar Visa'                       => 'rekomendasi_visa',
    'rekomendasi_paspor'                         => 'rekomendasi_paspor',
    'statement_enrollment'                       => 'statement_enrollment',
    'director_recommendation'                    => 'director_recommendation',
];
```

2. Periksa array `$daftarKolomWajib` di `process/generate-surat.php`. Pastikan hanya kolom yang memang wajib diisi pada layanan tersebut yang diperiksa agar penyimpanan tidak tertolak ketika ada kolom opsional.

3. Pada bagian `$nilaiPlaceholderDocx` di `process/generate-surat.php`, pastikan seluruh placeholder yang dibutuhkan oleh template baru sudah dipetakan dari `$dataFormulirBersih`:

```php
$nilaiPlaceholderDocx = [
    'nama_lengkap'     => $dataFormulirBersih['nama_lengkap'] ?? '',
    'nim'              => $dataFormulirBersih['nim'] ?? '',
    'tempat_lahir'     => $dataFormulirBersih['tempat_lahir'] ?? '',
    'tanggal_lahir'    => !empty($dataFormulirBersih['tanggal_lahir']) ? formatEnglishDate($dataFormulirBersih['tanggal_lahir']) : '',
    'jurusan'          => $dataFormulirBersih['jurusan'] ?? '',
    'program_studi'    => $dataFormulirBersih['program_studi'] ?? '',
    'no_paspor'        => $dataFormulirBersih['no_paspor'] ?? '',
    'semester'         => $dataFormulirBersih['semester'] ?? '',
    'tahun_akademik'   => $dataFormulirBersih['tahun_akademik'] ?? '',
    'no_hp'            => $dataFormulirBersih['no_hp'] ?? '',
    'email'            => $dataFormulirBersih['email'] ?? '',
    'kategori_program' => $dataFormulirBersih['kategori_program'] ?? '',
    'institusi_tujuan' => $dataFormulirBersih['institusi_tujuan'] ?? '',
    'negara_tujuan'    => $dataFormulirBersih['negara_tujuan'] ?? '',
    'tanggal_mulai'    => formatEnglishDate($dataFormulirBersih['tanggal_mulai'] ?? ''),
    'tanggal_selesai'  => formatEnglishDate($dataFormulirBersih['tanggal_selesai'] ?? ''),
];
```

Saat nilai dimasukkan ke `TemplateProcessor`, `process/generate-surat.php` otomatis mengamankan karakter khusus XML seperti `&` menggunakan `htmlspecialchars($nilaiXmlAman, ENT_XML1, 'UTF-8')` sebelum memanggil `$pemrosesTemplate->setValue()` supaya file `.docx` tidak rusak ketika dibuka di Word. Jika surat baru menggunakan Bahasa Indonesia dan memerlukan format tanggal Indonesia (seperti `1 September 2026`), buat fungsi pemformat tanggal Indonesia dan pilih berdasarkan nilai `$kunciJenisLayanan`.

### Langkah 5. Menyesuaikan Halaman Pratinjau dan Edit di `preview-surat.php`

Halaman `preview-surat.php` secara otomatis menyesuaikan judul dokumen berdasarkan nilai `judul` di `config/docx-templates.php`, mempertahankan jenis layanan aktif melalui `<input type="hidden" name="jenis_layanan" value="<?= $amankanTeksHtml($kunciJenisLayanan) ?>">`, serta menampilkan file `.pdf` hasil konversi pada panel sebelah kanan.

Jika pada Langkah 3 tidak ada penambahan kolom baru di luar 16 kolom bawaan Outbound, tidak ada kode yang perlu diubah di `preview-surat.php`. Namun jika ada penambahan kolom input baru seperti `alamat_rumah`, tambahkan juga input yang sama pada formulir edit di kolom kiri `preview-surat.php` dengan nilai awal diambil dari `$dataFormulir['alamat_rumah'] ?? ''` supaya pemohon tetap bisa mengedit kolom tersebut dari halaman pratinjau.



## Bagian 2. Penambahan Layanan Surat Inbound

Pembuatan dokumen otomatis untuk modul Inbound memiliki alur kerja pemrosesan `.docx` dan `.pdf` yang sama dengan Outbound. Perbedaannya terletak pada tabel database dan nama kolom formulir yang digunakan: data profil pemohon Inbound diambil dari tabel `mahasiswa_luar` dengan kunci utama `no_paspor`, sedangkan data pengajuan disimpan ke tabel `inbound` dengan kunci utama `id_inbound` dan kolom status `status_inbound`.

### Langkah 1. Menyiapkan Template Inbound dan Mendaftarkannya di `config/docx-templates.php`

Simpan file `.docx` Inbound (misalnya `Surat Pernyataan dan Jaminan - inbound.docx`) ke dalam folder `template/` dan periksa daftar placeholder-nya melalui perintah `getVariables()` seperti pada Langkah 1 Outbound.

Setelah itu, tambahkan konfigurasi layanan Inbound di `config/docx-templates.php` dengan nilai `'kategori' => 'INBOUND'`:

```php
'sp_penjamin' => [
    'kategori' => 'INBOUND',
    'judul'    => 'Surat Pernyataan dan Jaminan (SP Penjamin Visa Inbound)',
    'file'     => __DIR__ . '/../template/Surat Pernyataan dan Jaminan - inbound.docx',
    'docx_placeholders' => [
        'full_name',
        'country_origin',
        'no_paspor',
        'passport_expiry',
        'gender',
        'birth_date',
        'home_institution',
        'prodi',
        'department',
        'academic_level',
        'jenis_kegiatan',
        'unit_host_pnj',
        'nama_program',
        'tgl_kedatangan',
        'tgl_kepulangan',
    ],
    'fields' => [
        'full_name'        => ['section' => 'A', 'label' => 'Nama Lengkap (Sesuai Paspor)', 'type' => 'text', 'required' => true],
        'country_origin'   => ['section' => 'A', 'label' => 'Kewarganegaraan / Negara Asal', 'type' => 'text', 'required' => true],
        'no_paspor'        => ['section' => 'A', 'label' => 'Nomor Paspor', 'type' => 'text', 'required' => true],
        'passport_expiry'  => ['section' => 'A', 'label' => 'Tanggal Kedaluwarsa Paspor', 'type' => 'date', 'required' => true],
        'gender'           => ['section' => 'A', 'label' => 'Jenis Kelamin', 'type' => 'select', 'required' => true],
        'birth_date'       => ['section' => 'A', 'label' => 'Tanggal Lahir', 'type' => 'date', 'required' => true],
        'email'            => ['section' => 'A', 'label' => 'Email Pribadi', 'type' => 'email', 'required' => true],
        'phone_number'     => ['section' => 'A', 'label' => 'Nomor Telepon / HP', 'type' => 'tel', 'required' => true],
        'home_institution' => ['section' => 'B', 'label' => 'Nama Universitas Asal', 'type' => 'text', 'required' => true],
        'prodi'            => ['section' => 'B', 'label' => 'Program Studi (Major)', 'type' => 'text', 'required' => true],
        'department'       => ['section' => 'B', 'label' => 'Jurusan', 'type' => 'text', 'required' => true],
        'academic_level'   => ['section' => 'B', 'label' => 'Jenjang Pendidikan Saat Ini', 'type' => 'select', 'required' => true],
        'jenis_kegiatan'   => ['section' => 'C', 'label' => 'Jenis Program Inbound', 'type' => 'select', 'required' => true],
        'unit_host_pnj'    => ['section' => 'C', 'label' => 'Jurusan Tujuan di PNJ', 'type' => 'select', 'required' => true],
        'nama_program'     => ['section' => 'C', 'label' => 'Periode Studi yang Diinginkan', 'type' => 'text', 'required' => true],
        'tgl_kedatangan'   => ['section' => 'C', 'label' => 'Tanggal Kedatangan (Mulai)', 'type' => 'date', 'required' => true],
        'tgl_kepulangan'   => ['section' => 'C', 'label' => 'Tanggal Kepulangan (Selesai)', 'type' => 'date', 'required' => true],
    ],
],
```

### Langkah 2. Menambahkan Pilihan Jenis Layanan di `inbound-user.php`

Buka `inbound-user.php` pada Bagian C (`Pilihan Program di PNJ`), lalu tambahkan pilihan dropdown `jenis_layanan` beserta input tanggal kedatangan dan kepulangan apabila belum tersedia. Arahkan atribut `action` pada tag `<form id="f-inbound">` ke `process/generate-surat.php` (atau teruskan dari `process/inbound-submit.php` ke `process/generate-surat.php`).

```html
<div class="f full">
  <label>Jenis Layanan Dokumen Inbound</label>
  <select name="jenis_layanan" required>
    <option value="">Pilih Jenis Layanan</option>
    <option value="sp_penjamin" selected>Surat Pernyataan dan Jaminan (SP Penjamin Visa)</option>
    <option value="izin_belajar">Surat Pengantar Permohonan Izin Belajar</option>
  </select>
</div>
<div class="f">
  <label>Tanggal Kedatangan (Mulai Program)</label>
  <input type="date" name="tgl_kedatangan" required data-role="start">
</div>
<div class="f">
  <label>Tanggal Kepulangan (Selesai Program)</label>
  <input type="date" name="tgl_kepulangan" required data-role="end">
</div>
```

### Langkah 3. Menambahkan Penyimpanan ke Tabel `inbound` di `process/generate-surat.php`

Bagian pengisian template `.docx` dan konversi `.pdf` di `process/generate-surat.php` dapat langsung dipakai untuk Inbound setelah placeholder Inbound ditambahkan ke `$nilaiPlaceholderDocx`. Selanjutnya pada tahap penyimpanan ke database, tambahkan percabangan ketika `$konfigurasiLayanan['kategori']` bernilai `INBOUND` untuk menyimpan atau memperbarui baris di tabel `inbound`:

```php
if (($konfigurasiLayanan['kategori'] ?? 'OUTBOUND') === 'INBOUND') {
    $pernyataanEksternal = $koneksiDatabase->prepare("SELECT no_paspor, id_user FROM mahasiswa_luar WHERE id_user = :id_user LIMIT 1");
    $pernyataanEksternal->execute([':id_user' => (int)$idPengguna]);
    $barisEksternal = $pernyataanEksternal->fetch(PDO::FETCH_ASSOC);

    if (!$barisEksternal || empty($barisEksternal['no_paspor'])) {
        throw new Exception('Data profil Mahasiswa Luar / Inbound untuk akun Anda belum ditemukan.');
    }
    $nomorPasporPemilik = (string)$barisEksternal['no_paspor'];

    $idEditInbound = (!empty($_POST['id_inbound']) && ctype_digit((string)$_POST['id_inbound']))
        ? (int)$_POST['id_inbound']
        : null;

    if ($idEditInbound !== null && $idEditInbound > 0) {
        $pernyataanPerbaruiInbound = $koneksiDatabase->prepare(
            "UPDATE inbound
             SET jenis_layanan     = :jenis_layanan,
                 judul_surat       = :judul_surat,
                 jenis_kegiatan    = :jenis_kegiatan,
                 nama_program      = :nama_program,
                 unit_host_pnj     = :unit_host_pnj,
                 negara_asal       = :negara_asal,
                 tgl_kedatangan    = :tgl_kedatangan,
                 tgl_kepulangan    = :tgl_kepulangan,
                 data_form         = CAST(:data_form AS jsonb),
                 file_docx         = :file_docx,
                 file_pdf          = :file_pdf,
                 hasil_convert_pdf = :hasil_convert_pdf
             WHERE id_inbound = :id_inbound AND no_paspor = :no_paspor"
        );
        $pernyataanPerbaruiInbound->execute([
            ':jenis_layanan'     => $kunciJenisLayanan,
            ':judul_surat'       => $konfigurasiLayanan['judul'],
            ':jenis_kegiatan'    => $dataFormulirBersih['jenis_kegiatan'] ?? '-',
            ':nama_program'      => $dataFormulirBersih['nama_program'] ?? '-',
            ':unit_host_pnj'     => $dataFormulirBersih['unit_host_pnj'] ?? '-',
            ':negara_asal'       => $dataFormulirBersih['country_origin'] ?? '-',
            ':tgl_kedatangan'    => $dataFormulirBersih['tgl_kedatangan'] ?: date('Y-m-d'),
            ':tgl_kepulangan'    => $dataFormulirBersih['tgl_kepulangan'] ?: date('Y-m-d'),
            ':data_form'         => $jsonDataFormulir,
            ':file_docx'         => $lokasiRelatifDocx,
            ':file_pdf'          => $lokasiRelatifPdf,
            ':hasil_convert_pdf' => $lokasiRelatifPdf,
            ':id_inbound'        => $idEditInbound,
            ':no_paspor'         => $nomorPasporPemilik,
        ]);

        header('Location: ../preview-surat.php?type=inbound&id=' . $idEditInbound . '&updated=1');
        exit;
    }

    $kodePengajuan = 'INB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    $pernyataanSimpanBaru = $koneksiDatabase->prepare(
        "INSERT INTO inbound (
            kode_pengajuan, no_paspor, jenis_layanan, judul_surat,
            jenis_kegiatan, nama_program, unit_host_pnj, negara_asal,
            tgl_kedatangan, tgl_kepulangan, status_inbound,
            data_form, file_docx, file_pdf, hasil_convert_pdf, progress
        ) VALUES (
            :kode_pengajuan, :no_paspor, :jenis_layanan, :judul_surat,
            :jenis_kegiatan, :nama_program, :unit_host_pnj, :negara_asal,
            :tgl_kedatangan, :tgl_kepulangan, :status_inbound,
            CAST(:data_form AS jsonb), :file_docx, :file_pdf, :hasil_convert_pdf, :progress
        ) RETURNING id_inbound"
    );
    $pernyataanSimpanBaru->execute([
        ':kode_pengajuan'    => $kodePengajuan,
        ':no_paspor'         => $nomorPasporPemilik,
        ':jenis_layanan'     => $kunciJenisLayanan,
        ':judul_surat'       => $konfigurasiLayanan['judul'],
        ':jenis_kegiatan'    => $dataFormulirBersih['jenis_kegiatan'] ?? '-',
        ':nama_program'      => $dataFormulirBersih['nama_program'] ?? '-',
        ':unit_host_pnj'     => $dataFormulirBersih['unit_host_pnj'] ?? '-',
        ':negara_asal'       => $dataFormulirBersih['country_origin'] ?? '-',
        ':tgl_kedatangan'    => $dataFormulirBersih['tgl_kedatangan'] ?: date('Y-m-d'),
        ':tgl_kepulangan'    => $dataFormulirBersih['tgl_kepulangan'] ?: date('Y-m-d'),
        ':status_inbound'    => 'Draft - Menunggu Konfirmasi User',
        ':data_form'         => $jsonDataFormulir,
        ':file_docx'         => $lokasiRelatifDocx,
        ':file_pdf'          => $lokasiRelatifPdf,
        ':hasil_convert_pdf' => $lokasiRelatifPdf,
        ':progress'          => 40,
    ]);
    $idInboundBaru = (int)$pernyataanSimpanBaru->fetchColumn();

    header('Location: ../preview-surat.php?type=inbound&id=' . $idInboundBaru . '&created=1');
    exit;
}
```

### Langkah 4. Menyesuaikan Halaman Pratinjau, Pengiriman Email, dan Riwayat Pengajuan

Agar dokumen Inbound yang sudah dibuat dapat dibuka pada halaman pratinjau, dikirim melalui email oleh Admin, dan dilihat pada halaman profil pengguna, sesuaikan tiga bagian berikut:

1. Pada `preview-surat.php`, izinkan nilai parameter `$jenisDokumen === 'inbound'` dan tambahkan query ke tabel `inbound` yang digabungkan dengan `mahasiswa_luar` serta `users`:

```php
if ($jenisDokumen === 'inbound') {
    $pernyataanDokumen = $koneksiDatabase->prepare(
        "SELECT i.*,
                ml.id_user AS owner_user_id,
                ml.full_name AS ext_nama,
                u.email AS user_email
         FROM inbound i
         INNER JOIN mahasiswa_luar ml ON i.no_paspor = ml.no_paspor
         INNER JOIN users u ON ml.id_user = u.id_user
         WHERE i.id_inbound = :id_inbound
         LIMIT 1"
    );
    $pernyataanDokumen->execute([':id_inbound' => $idDokumenPengajuan]);
    $barisDokumen = $pernyataanDokumen->fetch(PDO::FETCH_ASSOC);
}
```

Pada kolom kiri `preview-surat.php`, tampilkan input form Inbound beserta `<input type="hidden" name="id_inbound" value="<?= (int)$idDokumenPengajuan ?>">` ketika `$jenisDokumen === 'inbound'`. Kolom kanan tidak memerlukan perubahan karena langsung memuat `$barisDokumen['file_pdf']`.

2. Pada `process/kirim-email-surat.php`, tambahkan pengecekan jika dokumen bertipe `inbound` untuk mengambil email pemohon dari penggabungan tabel `inbound`, `mahasiswa_luar`, dan `users`, lalu perbarui kolom `status_inbound` dan `progress` pada tabel `inbound` setelah email berhasil dikirim (pastikan `smtp_user` dan `smtp_pass` pada `config/mail.php` sudah diisi App Password jika mengirim dari XAMPP lokal).

3. Pada `profil-user/index.php`, tambahkan pengambilan data dari tabel `inbound` untuk akun dengan peran `eksternal` dan masukkan hasilnya ke dalam array `$riwayatPengajuan` dengan kategori `INBOUND`:

```php
$pernyataanRiwayatInbound = $koneksiDatabase->prepare(
    "SELECT i.id_inbound, i.kode_pengajuan, i.jenis_layanan, i.judul_surat,
            i.jenis_kegiatan, i.unit_host_pnj, i.negara_asal,
            i.status_inbound, i.file_docx, i.file_pdf, i.progress, i.tgl_pengajuan
     FROM inbound i
     INNER JOIN mahasiswa_luar ml ON i.no_paspor = ml.no_paspor
     WHERE ml.id_user = :id_user
     ORDER BY i.tgl_pengajuan DESC, i.id_inbound DESC"
);
```

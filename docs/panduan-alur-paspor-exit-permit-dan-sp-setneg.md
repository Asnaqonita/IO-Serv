# Panduan Alur Pengerjaan Paspor Dinas, Exit Permit, dan SP Setneg pada Modul PDLN

## Langkah 1. Pemeriksaan dan Relasi Skema Database PostgreSQL

Sebelum menambahkan alur Paspor Dinas dan Exit Permit, struktur tiga tabel utama pada database PostgreSQL io_service_1_db dipastikan sudah sesuai dengan kebutuhan proses bisnis modul PDLN:

1. Tabel pdln memiliki kolom wajib_paspor dengan tipe VARCHAR(10) dan nilai bawaan Tidak. Kolom ini menyimpan pilihan pemohon pada formulir awal apakah pengajuan perjalanan dinas tersebut memerlukan pengurusan Paspor Dinas atau Exit Permit setelah disetujui.
2. Tabel sp_setneg berelasi satu ke satu dengan tabel pdln melalui kolom id_pdln dan menyimpan nomor_sp_setneg, file_sp_final, tgl_terbit_setneg, serta uploaded_by_admin.
3. Tabel paspor_exit_permit berelasi satu ke satu dengan tabel pdln melalui kolom id_pdln yang bersifat UNIQUE sehingga satu pengajuan PDLN hanya dapat memiliki satu berkas pengurusan paspor atau exit permit. Tabel ini menyimpan kolom id_proses_paspor, id_pdln, tgl_kirim, jenis_proses (dengan batasan nilai Exit Permit atau Paspor Baru), file_syarat_paspor, dan status_saat_ini dengan nilai bawaan Menunggu Fisik di KUI.

Proses pengurusan Paspor Dinas dan Exit Permit berjalan terpisah pada kolom status_saat_ini di tabel paspor_exit_permit dan tidak mengubah nilai progres_persen (0 sampai 100) milik pengajuan awal pada tabel pdln.

## Langkah 2. Penambahan Pilihan Wajib Paspor, Bagian Peserta Opsional, dan Perapihan Tampilan Form

Pada halaman pdln-user.php di Bagian 02 Detail Kegiatan Luar Negeri, ditambahkan pilihan radio button dengan nama wajib_paspor dan label Apakah memerlukan pengurusan Paspor Dinas / Exit Permit?. Opsi Tidak dipasang sebagai pilihan bawaan agar tidak mengganggu perhitungan progress bar formulir. Formulir awal tidak memuat kotak unggah berkas exit permit karena berkas tersebut baru diunggah setelah pengajuan PDLN disetujui.

```html
<div class="f full">
  <label data-i18n="l_wajib_paspor">Apakah memerlukan pengurusan Paspor Dinas / Exit Permit?</label>
  <div class="prog-radio-list paspor-radio-row" role="radiogroup" aria-label="Pengurusan Paspor Dinas / Exit Permit">
    <label class="prog-radio-card">
      <input type="radio" name="wajib_paspor" value="Tidak" checked>
      <span class="prog-radio-mark" aria-hidden="true"></span>
      <span class="prog-radio-txt" data-i18n="opt_tidak">Tidak</span>
    </label>
    <label class="prog-radio-card">
      <input type="radio" name="wajib_paspor" value="Ya">
      <span class="prog-radio-mark" aria-hidden="true"></span>
      <span class="prog-radio-txt" data-i18n="opt_ya">Ya</span>
    </label>
  </div>
</div>
```

Pada halaman yang sama, dilakukan dua penyesuaian antarmuka tambahan:

1. Bagian 04 Data Peserta Kegiatan dibuat opsional dengan membungkusnya di dalam wadah pdln-sec4-wrap yang disembunyikan secara bawaan. Kartu peserta baru ditampilkan ketika pengguna menekan tombol Tambah Peserta, dan apabila seluruh kartu peserta dihapus atau tombol Batal ditekan, wadah Bagian 04 kembali disembunyikan secara otomatis.
2. Seluruh kolom opsional pada formulir dibuat polos tanpa badge teks Opsional atau Jika ada dan tanpa tanda bintang merah, serta kotak badge angka kuning pada laci menu akun (includes/header.php) dihapus agar tampilan bersih baik sebelum maupun sesudah login.

Di sisi server pada file process/pdln-submit.php, nilai wajib_paspor divalidasi dengan daftar nilai yang diizinkan (hanya Ya atau Tidak dengan cadangan Tidak), lalu disimpan bersama kolom pengajuan PDLN lainnya menggunakan PDO Prepared Statement.

```php
$wajibPasporMentah = postScalar('wajib_paspor', 'Tidak');
$wajibPaspor       = in_array($wajibPasporMentah, ['Ya', 'Tidak'], true) ? $wajibPasporMentah : 'Tidak';
```

## Langkah 3. Penggabungan Data SP Setneg dan Paspor Exit Permit pada Query Progress

Agar tabel progress pemohon maupun panel admin dapat mengetahui ketersediaan file SP Setneg dan status pengurusan Paspor atau Exit Permit dalam satu kali pengambilan data, query pada fungsi getPdlnByUser dan getAllPdlnForAdmin di file process/pdln-statistik.php melakukan LEFT JOIN ke tabel sp_setneg dan paspor_exit_permit.

```sql
SELECT p.*,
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
ORDER BY p.tgl_pengajuan DESC, p.id_pdln DESC
```

Hasil query tersebut diformat oleh fungsi formatPdlnRowForFrontend dan dikirim ke browser melalui variabel window.PDLN_PROGRESS_DATA pada pdln-user.php.

## Langkah 4. Tombol Aksi pada Tabel Progress PDLN

Pada file assets/script.js di dalam fungsi renderProgress, setiap baris pengajuan yang sudah berstatus disetujui atau mencapai progres 100 persen menampilkan tombol aksi sesuai kondisi datanya:

1. Jika kolom file_sp_final pada tabel sp_setneg tersedia, sistem menampilkan tombol Unduh SP Setneg yang mengarah langsung ke berkas PDF surat persetujuan tersebut.
2. Jika kolom wajib_paspor bernilai Ya dan belum terdapat baris pada tabel paspor_exit_permit, sistem menampilkan tautan tombol Ajukan Paspor / Exit Permit yang langsung mengarah ke halaman process/pdln-paspor-submit.php dengan parameter id_pdln.
3. Jika pemohon sudah pernah mengirimkan berkas ke tabel paspor_exit_permit, tombol pengajuan diganti menjadi label status yang menampilkan jenis_proses dan status_saat_ini, misalnya Exit Permit - Menunggu Fisik di KUI, untuk mencegah pengiriman ganda.
4. Jika kolom wajib_paspor bernilai Tidak, tombol maupun label Paspor atau Exit Permit tidak ditampilkan sama sekali.

## Langkah 5. Halaman Formulir dan Pemrosesan Backend Terpadu di process/pdln-paspor-submit.php

Seluruh tampilan HTML formulir dan pemrosesan PHP untuk pengajuan Paspor Dinas serta Exit Permit disatukan dalam satu file process/pdln-paspor-submit.php (mengikuti pola yang sama dengan process/auth-login.php dan process/auth-register.php) agar tidak ada duplikasi HTML dan mudah diuji langsung.

Saat dibuka melalui permintaan GET, halaman ini menampilkan daftar pengajuan PDLN milik pengguna yang sudah berstatus Disetujui (100 persen) serta memiliki wajib_paspor bernilai Ya, pilihan radio jenis_proses (Exit Permit atau Paspor Baru), dan blok unggah berkas persyaratan yang berubah secara dinamis melalui fungsi syncPasporModalFields di assets/script.js:

1. Jika pengguna memilih Exit Permit (untuk pemohon yang sudah memiliki Paspor Dinas aktif):
   - Scan Paspor Dinas Fisik halaman biodata (wajib)
   - Surat Persetujuan Setneg atau SP Setneg (wajib)
   - Surat Tugas atau Undangan Kegiatan (tidak wajib)

2. Jika pengguna memilih Paspor Baru (untuk pemohon yang belum memiliki Paspor Dinas aktif):
   - Scan KTP (wajib)
   - SK Kepegawaian atau Surat Tugas (wajib)
   - Pas Foto Berwarna latar putih (wajib)
   - Surat Persetujuan Setneg atau SP Setneg (wajib)
   - Kartu Pegawai, KTM, atau Akta Lahir (tidak wajib)

Saat formulir dikirim melalui permintaan POST, file process/pdln-paspor-submit.php menjalankan tahapan validasi berurutan sebelum menyimpan data ke database:

1. Memastikan session login masih aktif dan peran akun termasuk kategori internal PNJ yaitu mahasiswa atau sivitas.
2. Memeriksa keabsahan angka id_pdln serta memvalidasi jenis_proses agar hanya menerima nilai Exit Permit atau Paspor Baru.
3. Menjalankan query ke tabel pdln berdasarkan id_pdln untuk verifikasi Anti-IDOR dan syarat alur: memastikan baris tersebut benar milik id_user yang sedang login, memiliki nilai wajib_paspor sama dengan Ya, dan status pengajuannya sudah disetujui atau progres_persen sama dengan 100.
4. Memeriksa tabel paspor_exit_permit berdasarkan id_pdln untuk menolak pengiriman ganda.
5. Memvalidasi seluruh berkas sesuai jenis_proses meliputi ukuran maksimal 5 MB per file, ekstensi yang diizinkan (pdf, jpg, jpeg, png), serta tipe MIME melalui finfo_open, lalu memindahkan file ke folder uploads/paspor/ dengan nama file unik.
6. Menyimpan daftar jalur berkas dalam format JSON ke kolom file_syarat_paspor di tabel paspor_exit_permit di dalam transaksi PDO (beginTransaction dan commit) dengan status awal Menunggu Fisik di KUI. Apabila terjadi kesalahan di tengah proses, transaksi dibatalkan dengan rollBack dan seluruh berkas yang baru terunggah dihapus kembali agar tidak meninggalkan file sampah.

```php
$stmtSimpan = $koneksiDatabase->prepare(
    "INSERT INTO paspor_exit_permit (
        id_pdln, jenis_proses, file_syarat_paspor, status_saat_ini, tgl_kirim
     ) VALUES (
        :id_pdln, :jenis_proses, :file_syarat_paspor, 'Menunggu Fisik di KUI', CURRENT_TIMESTAMP
     ) RETURNING id_proses_paspor"
);
$stmtSimpan->execute([
    ':id_pdln'            => $idPdln,
    ':jenis_proses'       => $jenisProses,
    ':file_syarat_paspor' => $nilaiFileSyaratJson,
]);
```

## Langkah 6. Sinkronisasi Tampilan pada Panel Admin KUI dan Pengaturan Bahasa

Pada halaman page-admin/pdln.php, ditambahkan kolom Paspor / Exit Permit di dalam tabel daftar pengajuan PDLN. Kolom ini menampilkan penanda Wajib Ya atau Wajib Tidak dari tabel pdln. Apabila pemohon sudah mengajukan berkas ke tabel paspor_exit_permit, panel admin otomatis menampilkan status proses beserta tautan masing-masing berkas yang diunggah (Scan Paspor Dinas, SP Setneg, Scan KTP, SK / Surat Tugas, Pas Foto, atau Dokumen Pendukung) dengan membaca data JSON pada kolom file_syarat_paspor.

Seluruh label antarmuka baru pada formulir awal PDLN, tombol Tabel Progress, serta halaman process/pdln-paspor-submit.php sudah didaftarkan pada kamus Bahasa Indonesia dan Bahasa Inggris di file assets/script.js sehingga tampilan tetap konsisten saat pengguna mengganti bahasa halaman.

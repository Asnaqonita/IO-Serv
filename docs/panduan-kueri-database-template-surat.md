# Panduan Kueri Database untuk Fitur Template Surat PDF dan Word

## Langkah 1. Kueri Penambahan Kolom Tabel di PostgreSQL (`ALTER TABLE`)

Agar sistem dapat menyimpan hasil pembuatan surat otomatis dari file `.docx` ke `.pdf`, mendukung pengeditan ulang isi surat pada halaman `preview-surat.php` tanpa membuat baris ganda, serta mengisi biodata ke surat secara lengkap, ditambahkan sejumlah kolom baru pada tabel `outbound`, `inbound`, `mahasiswa`, dan `pdln` di database PostgreSQL (`io_service_1_db`).

1. Penambahan 5 kolom baru pada tabel `outbound`:
   - `judul_surat`: menyimpan nama resmi dokumen surat sesuai konfigurasi di `config/docx-templates.php`, misalnya `Recommendation Letter for Visa Application`.
   - `data_form`: bertipe `JSONB` untuk menyimpan seluruh pasangan kunci dan nilai input formulir pemohon. Kolom ini dipakai oleh halaman `preview-surat.php` untuk mengisi ulang (pre-fill) formulir edit di kolom sebelah kiri tanpa harus menambah kolom baru di tabel setiap kali ada jenis surat dengan field berbeda.
   - `file_docx`: menyimpan jalur relatif file Word hasil pengisian `TemplateProcessor`, misalnya `uploads/generated/rekomendasi_visa_u12_1733000000.docx`.
   - `file_pdf`: menyimpan jalur relatif file PDF hasil konversi langsung dari file Word, misalnya `uploads/generated/rekomendasi_visa_u12_1733000000.pdf`, yang ditampilkan pada `<iframe>` pratinjau serta tombol unduh PDF (nilai yang sama juga disimpan ke kolom `hasil_convert_pdf`).
   - `progress`: menyimpan persentase tahapan pengajuan dalam bentuk angka bulat dengan nilai awal `40` saat draf surat berhasil dibuat.

```sql
ALTER TABLE public.outbound
    ADD COLUMN IF NOT EXISTS judul_surat VARCHAR(150),
    ADD COLUMN IF NOT EXISTS data_form JSONB,
    ADD COLUMN IF NOT EXISTS file_docx VARCHAR(255),
    ADD COLUMN IF NOT EXISTS file_pdf VARCHAR(255),
    ADD COLUMN IF NOT EXISTS progress INTEGER DEFAULT 40;
```

2. Penambahan 6 kolom baru pada tabel `inbound`:
   Struktur yang seragam ditambahkan ke tabel `inbound` ditambah kolom `jenis_layanan` (karena tabel `inbound` awal hanya memiliki `jenis_kegiatan`) supaya pembuatan surat otomatis Inbound dapat memakai alur penyimpanan yang sama dengan Outbound.

```sql
ALTER TABLE public.inbound
    ADD COLUMN IF NOT EXISTS jenis_layanan VARCHAR(60),
    ADD COLUMN IF NOT EXISTS judul_surat VARCHAR(150),
    ADD COLUMN IF NOT EXISTS data_form JSONB,
    ADD COLUMN IF NOT EXISTS file_docx VARCHAR(255),
    ADD COLUMN IF NOT EXISTS file_pdf VARCHAR(255),
    ADD COLUMN IF NOT EXISTS progress INTEGER DEFAULT 40;
```

3. Penambahan kolom `tahun_akademik` pada tabel `mahasiswa` dan kolom dokumen/JSONB pada tabel `pdln`:
   Kolom `tahun_akademik` diperlukan untuk fitur auto-fill formulir Outbound. Kueri ini juga dijalankan secara otomatis di `ensureProfilSchema()` pada `process/get-profil.php`, sedangkan penambahan kolom dokumen tambahan dan `data_form JSONB` pada tabel `pdln` dijaga otomatis di `ensurePdlnSchema()` pada `process/pdln-statistik.php` sehingga tidak menimbulkan error apabila database baru di-import ulang.

```sql
ALTER TABLE public.mahasiswa
    ADD COLUMN IF NOT EXISTS tahun_akademik VARCHAR(30);

ALTER TABLE public.pdln
    ADD COLUMN IF NOT EXISTS file_surat_tugas TEXT,
    ADD COLUMN IF NOT EXISTS file_undangan TEXT,
    ADD COLUMN IF NOT EXISTS file_setneg TEXT,
    ADD COLUMN IF NOT EXISTS file_relevansi TEXT,
    ADD COLUMN IF NOT EXISTS file_brosur TEXT,
    ADD COLUMN IF NOT EXISTS data_peserta JSONB,
    ADD COLUMN IF NOT EXISTS data_form JSONB;
```

## Langkah 2. Kueri Pengecekan Pemilik NIM dan Sinkronisasi Nomor Paspor di `process/generate-surat.php`

Tabel `outbound` menggunakan kolom `nim` sebagai kunci tamu (`FOREIGN KEY (nim) REFERENCES public.mahasiswa(nim) ON DELETE CASCADE`), bukan `id_user`. Oleh sebab itu, sebelum menyimpan dokumen surat yang baru dibuat, `process/generate-surat.php` menjalankan kueri `SELECT` ke tabel `mahasiswa` berdasarkan `:id_user` dari session pengguna yang sedang login untuk mendapatkan `nim` resmi pemilik akun.

Apabila mahasiswa mengisi atau memperbarui nomor paspor pada formulir surat dan nilainya berbeda dari `no_paspor` yang tercatat di tabel `mahasiswa`, dijalankan kueri `UPDATE` agar nomor paspor pada profil mahasiswa ikut tersinkronisasi secara otomatis.

```sql
SELECT nim, id_user, no_paspor
FROM mahasiswa
WHERE id_user = :id_user
LIMIT 1;

UPDATE mahasiswa
SET no_paspor = :no_paspor
WHERE nim = :nim AND id_user = :id_user;
```

## Langkah 3. Kueri Penyimpanan Pengajuan Surat Baru (`INSERT ... RETURNING`) dan Lampiran Syarat

Saat pengguna mengirim formulir dari `outbound-user.php` untuk pertama kalinya (belum memiliki `id_outbound`), `process/generate-surat.php` menjalankan kueri `INSERT INTO outbound` setelah file `.docx` dan `.pdf` selesai dibuat di folder `uploads/generated/`.

Terdapat dua bagian khusus PostgreSQL pada kueri ini:

1. `CAST(:data_form AS jsonb)`: mengubah string JSON dari `json_encode($dataFormulirBersih)` menjadi tipe data `JSONB` PostgreSQL secara aman di dalam Prepared Statement PDO tanpa bentrok dengan tanda titik dua (`::jsonb`) milik parameter binding PDO.
2. `RETURNING id_outbound`: langsung mengembalikan nomor `id_outbound` yang baru saja dibuat oleh sequence `outbound_id_outbound_seq` dalam satu kali eksekusi kueri, sehingga PHP dapat menangkapnya melalui `$pernyataanSimpanBaru->fetchColumn()` untuk penamaan lampiran syarat dan pengalihan ke URL `preview-surat.php?type=outbound&id=...`.

```sql
INSERT INTO outbound (
    kode_pengajuan,
    nim,
    jenis_layanan,
    judul_surat,
    nama_program,
    negara_tujuan,
    universitas_tujuan,
    tgl_mulai,
    tgl_selesai,
    status_outbound,
    data_form,
    file_docx,
    file_pdf,
    hasil_convert_pdf,
    progress
) VALUES (
    :kode_pengajuan,
    :nim,
    :jenis_layanan,
    :judul_surat,
    :nama_program,
    :negara_tujuan,
    :universitas_tujuan,
    :tgl_mulai,
    :tgl_selesai,
    :status_outbound,
    CAST(:data_form AS jsonb),
    :file_docx,
    :file_pdf,
    :hasil_convert_pdf,
    :progress
) RETURNING id_outbound;
```

Jika pada saat pengajuan awal pengguna juga mengunggah berkas lampiran persyaratan (Transkrip, Surat Pengantar Jurusan, LoA/Undangan, atau KTM/KTP/Paspor), jalur keempat file tersebut disimpan ke tabel anak `dokumen_outbound` menggunakan nilai `:id_outbound` hasil klausa `RETURNING` tadi:

```sql
INSERT INTO dokumen_outbound (
    id_outbound,
    file_ktm_ktp,
    file_pengantar_jurusan,
    file_loa_undangan,
    file_transkrip
) VALUES (
    :id_outbound,
    :file_ktm_ktp,
    :file_pengantar_jurusan,
    :file_loa_undangan,
    :file_transkrip
);
```

Untuk layanan Outbound lain yang belum memiliki template `.docx` di `config/docx-templates.php`, file `process/outbound-submit.php` menjalankan kueri `INSERT INTO outbound` cadangan tanpa mengisi `file_docx` dan `file_pdf`, dengan nilai `status_outbound = 'Tahap 1 - Baru Masuk'` dan `progress = 20`.

## Langkah 4. Kueri Pembacaan Pratinjau Surat, Proteksi Kepemilikan, dan Pembaruan Isi Surat (`UPDATE`)

Ketika pengguna diarahkan ke halaman `preview-surat.php?type=outbound&id=...`, sistem mengambil data surat sekaligus memverifikasi bahwa surat tersebut benar-benar milik akun yang sedang login (mencegah pengguna lain menebak angka ID di URL). Kueri menggabungkan tabel `outbound`, `mahasiswa`, dan `users` menggunakan `INNER JOIN` untuk menarik seluruh kolom surat beserta biodata pemiliknya:

```sql
SELECT o.*,
       m.id_user AS owner_user_id,
       m.nama_lengkap AS mhs_nama,
       m.nim AS mhs_nim,
       m.tempat_lahir AS mhs_tempat_lahir,
       m.tanggal_lahir AS mhs_tanggal_lahir,
       m.jurusan AS mhs_jurusan,
       m.prodi AS mhs_prodi,
       m.tahun_akademik AS mhs_tahun_akademik,
       m.no_hp AS mhs_no_hp,
       m.no_paspor AS mhs_no_paspor,
       u.email AS user_email
FROM outbound o
INNER JOIN mahasiswa m ON o.nim = m.nim
INNER JOIN users u ON m.id_user = u.id_user
WHERE o.id_outbound = :id_outbound
LIMIT 1;
```

Apabila pengguna memperbaiki ketikan di kolom kiri `preview-surat.php` lalu menekan tombol Simpan Surat, form mengirimkan `id_outbound` ke `process/generate-surat.php`. Sistem menjalankan dua kueri berurutan:

1. Kueri `SELECT` untuk memastikan baris `id_outbound` tersebut milik `:id_user` yang sedang login sekaligus mengambil jalur `file_docx` dan `file_pdf` lama agar file fisik lama di folder `uploads/generated/` dapat dihapus setelah file baru selesai dibuat.
2. Kueri `UPDATE` pada tabel `outbound` untuk menimpa isi `data_form`, `file_docx`, `file_pdf`, dan `hasil_convert_pdf` pada baris yang sama tanpa membuat pengajuan baru di database:

```sql
SELECT o.id_outbound, o.file_docx, o.file_pdf
FROM outbound o
INNER JOIN mahasiswa m ON o.nim = m.nim
WHERE o.id_outbound = :id_outbound AND m.id_user = :id_user
LIMIT 1;

UPDATE outbound
SET jenis_layanan      = :jenis_layanan,
    judul_surat        = :judul_surat,
    nama_program       = :nama_program,
    universitas_tujuan = :universitas_tujuan,
    negara_tujuan      = :negara_tujuan,
    tgl_mulai          = :tgl_mulai,
    tgl_selesai        = :tgl_selesai,
    data_form          = CAST(:data_form AS jsonb),
    file_docx          = :file_docx,
    file_pdf           = :file_pdf,
    hasil_convert_pdf  = :hasil_convert_pdf
WHERE id_outbound = :id_outbound AND nim = :nim;
```

## Langkah 5. Kueri Riwayat Dokumen di Profil Pengguna, Pengiriman Email Surat, dan Dashboard Admin

Setelah dokumen tersimpan, tiga bagian lain di aplikasi membaca atau memperbarui kolom-kolom baru pada tabel `outbound`:

1. Halaman Riwayat Pengajuan Pengguna (`profil-user/index.php`):
   Sebelum menarik daftar riwayat, sistem memeriksa ke `information_schema.columns` apakah tabel `outbound` memiliki kolom `deleted_at` (penghapusan lunak opsional), lalu mengambil daftar pengajuan milik `:id_user` beserta kolom `judul_surat`, `file_docx`, `file_pdf`, dan `progress` yang diurutkan dari pengajuan terbaru untuk menampilkan tombol Preview & Edit, Download PDF, dan Word (.docx):

```sql
SELECT column_name
FROM information_schema.columns
WHERE table_name = 'outbound' AND column_name = 'deleted_at';

SELECT o.id_outbound,
       o.kode_pengajuan,
       o.jenis_layanan,
       o.judul_surat,
       o.nama_program,
       o.universitas_tujuan,
       o.negara_tujuan,
       o.tgl_mulai,
       o.tgl_selesai,
       o.status_outbound,
       o.file_docx,
       o.file_pdf,
       o.progress,
       o.tgl_pengajuan
FROM outbound o
INNER JOIN mahasiswa m ON o.nim = m.nim
WHERE m.id_user = :id_user
ORDER BY o.tgl_pengajuan DESC, o.id_outbound DESC;
```

2. Pengiriman Lampiran PDF dan Word ke Email Pemohon (`process/kirim-email-surat.php`):
   Saat Admin mengirimkan file `.pdf` dan `.docx` hasil generate ke email pemohon melalui SMTP, sistem mengambil `user_email`, `file_pdf`, dan `file_docx` lewat penggabungan tabel `outbound`, `mahasiswa`, dan `users`. Begitu email berhasil terkirim, status dokumen dan persentase progres diperbarui menjadi `60`:

```sql
UPDATE outbound
SET status_outbound = :status_outbound,
    progress        = :progress
WHERE id_outbound = :id_outbound;
```

3. Rekapitulasi Berkas di Dashboard Admin (`page-admin/dashboard.php`):
   Dashboard Admin mengambil seluruh baris `outbound` yang digabungkan (`LEFT JOIN`) dengan `mahasiswa` termasuk kolom baru `judul_surat` supaya kartu pengajuan terbaru menampilkan judul resmi dokumen template yang diajukan mahasiswa:

```sql
SELECT o.id_outbound, o.jenis_layanan, o.judul_surat, o.nama_program, o.negara_tujuan,
       o.status_outbound, o.tgl_pengajuan, m.nama_lengkap, m.nim
FROM outbound o
LEFT JOIN mahasiswa m ON o.nim = m.nim
ORDER BY o.tgl_pengajuan DESC, o.id_outbound DESC;
```

## Langkah 6. Kueri Operasional Modul Inbound dan PDLN untuk Kolom Tambahan

Selain modul Outbound, kolom tambahan yang dibuat pada Langkah 1 juga dipakai oleh kueri operasional pada modul Inbound (`process/generate-surat.php` dan `preview-surat.php`) serta modul PDLN (`process/pdln-submit.php`).

1. Pengambilan `no_paspor` Pemohon Eksternal serta Penyimpanan Surat Baru Inbound (`INSERT ... RETURNING id_inbound`):
   Berbeda dengan tabel `outbound` yang berelasi ke `nim`, tabel `inbound` menggunakan `no_paspor` yang merujuk ke tabel `mahasiswa_luar` (`FOREIGN KEY (no_paspor) REFERENCES public.mahasiswa_luar(no_paspor) ON DELETE CASCADE`). Saat `process/generate-surat.php` memproses layanan berkategori `INBOUND`, sistem mengambil `no_paspor` berdasarkan `:id_user` pemohon, menyimpan hasil konversi `.docx` dan `.pdf` ke tabel `inbound`, lalu menyimpan berkas persyaratan ke `dokumen_inbound`:

```sql
SELECT no_paspor, id_user, country_origin, nationality
FROM mahasiswa_luar
WHERE id_user = :id_user
LIMIT 1;

INSERT INTO inbound (
    kode_pengajuan,
    no_paspor,
    jenis_kegiatan,
    nama_program,
    unit_host_pnj,
    negara_asal,
    tgl_kedatangan,
    tgl_kepulangan,
    status_inbound,
    jenis_layanan,
    judul_surat,
    data_form,
    file_docx,
    file_pdf,
    hasil_convert_pdf,
    progress
) VALUES (
    :kode_pengajuan,
    :no_paspor,
    :jenis_kegiatan,
    :nama_program,
    :unit_host_pnj,
    :negara_asal,
    :tgl_kedatangan,
    :tgl_kepulangan,
    :status_inbound,
    :jenis_layanan,
    :judul_surat,
    CAST(:data_form AS jsonb),
    :file_docx,
    :file_pdf,
    :hasil_convert_pdf,
    :progress
) RETURNING id_inbound;

INSERT INTO dokumen_inbound (
    id_inbound,
    file_scan_paspor,
    file_proposal_tor,
    file_surat_instansi,
    file_cv
) VALUES (
    :id_inbound,
    :file_scan_paspor,
    :file_proposal_tor,
    :file_surat_instansi,
    :file_cv
);
```

2. Pembacaan Pratinjau (`preview-surat.php?type=inbound&id=...`) dan Pembaruan Isi Surat Inbound (`UPDATE`):
   Halaman `preview-surat.php` menggabungkan tabel `inbound`, `mahasiswa_luar`, dan `users` menggunakan `INNER JOIN` untuk memeriksa kepemilikan dokumen (`owner_user_id`). Saat pengguna memperbarui isi surat Inbound dari kolom kiri pratinjau, `process/generate-surat.php` memverifikasi kepemilikan baris lalu menjalankan `UPDATE` pada `id_inbound` yang sama:

```sql
SELECT i.*,
       ml.id_user AS owner_user_id,
       ml.full_name AS ext_nama,
       ml.no_paspor AS ext_paspor,
       ml.nationality AS ext_nationality,
       ml.country_origin AS ext_country_origin,
       ml.home_institution AS ext_home_institution,
       ml.phone_number AS ext_phone,
       u.email AS user_email
FROM inbound i
INNER JOIN mahasiswa_luar ml ON i.no_paspor = ml.no_paspor
INNER JOIN users u ON ml.id_user = u.id_user
WHERE i.id_inbound = :id_dok
LIMIT 1;

SELECT i.id_inbound, i.file_docx, i.file_pdf
FROM inbound i
INNER JOIN mahasiswa_luar ml ON i.no_paspor = ml.no_paspor
WHERE i.id_inbound = :id_inbound AND ml.id_user = :id_user
LIMIT 1;

UPDATE inbound
SET jenis_layanan     = :jenis_layanan,
    judul_surat       = :judul_surat,
    jenis_kegiatan    = :jenis_kegiatan,
    nama_program      = :nama_program,
    unit_host_pnj     = :unit_host_pnj,
    negara_asal       = :negara_asal,
    data_form         = CAST(:data_form AS jsonb),
    file_docx         = :file_docx,
    file_pdf          = :file_pdf,
    hasil_convert_pdf = :hasil_convert_pdf
WHERE id_inbound = :id_inbound AND no_paspor = :no_paspor;
```

3. Penyimpanan Kolom Dokumen Tambahan dan JSONB pada Modul PDLN (`process/pdln-submit.php`):
   Pada modul PDLN, kolom tambahan `file_surat_tugas`, `file_undangan`, `file_setneg`, `file_relevansi`, `file_brosur`, serta dua kolom `JSONB` (`data_peserta` untuk daftar hingga 10 peserta perjalanan dan `data_form` untuk ringkasan biodata pemohon saat pengajuan dibuat) disimpan melalui satu kueri transaksional dengan klausa `RETURNING id_pdln`:

```sql
INSERT INTO pdln (
    kode_pdln, id_user, kategori_pemohon, nim, nip,
    nama_kegiatan, jenis_kegiatan, negara_tujuan, institusi_tujuan,
    tgl_berangkat, tgl_pulang, sumber_dana,
    file_memo, file_tor, file_bukti_reg, file_pembiayaan,
    file_jadwal, file_clearance, file_mou,
    file_surat_tugas, file_undangan, file_setneg, file_relevansi, file_brosur,
    data_peserta, data_form,
    status_pdln, progres_persen, catatan_admin
) VALUES (
    :kode_pdln, :id_user, :kategori_pemohon, :nim, :nip,
    :nama_kegiatan, :jenis_kegiatan, :negara_tujuan, :institusi_tujuan,
    :tgl_berangkat, :tgl_pulang, :sumber_dana,
    :file_memo, :file_tor, :file_bukti_reg, :file_pembiayaan,
    :file_jadwal, :file_clearance, :file_mou,
    :file_surat_tugas, :file_undangan, :file_setneg, :file_relevansi, :file_brosur,
    CAST(:data_peserta AS jsonb), CAST(:data_form AS jsonb),
    'baru', 0, NULL
) RETURNING id_pdln;
```

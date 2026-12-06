# Panduan Alur Pengerjaan Statistik PDLN

## Langkah 1. Penyiapan Skema dan Pemetaan Status Progres PDLN di process/pdln-statistik.php

Seluruh perhitungan statistik dashboard PDLN dipusatkan pada file process/pdln-statistik.php agar halaman pengguna pdln-user.php, endpoint JSON, dan halaman admin page-admin/pdln.php selalu membaca sumber data serta aturan pemetaan status yang sama.

Pada bagian awal, fungsi ensurePdlnSchema memastikan tabel pdln beserta kolom dokumen tambahan dan kolom JSONB (data_peserta dan data_form) tersedia di PostgreSQL sebelum query dijalankan.

Selanjutnya fungsi mapPdlnStatusAndProgress memetakan teks status_pdln dari database secara tidak peka huruf besar maupun kecil menjadi tujuh kode tahapan standar berkelipatan 20 persen:

1. baru bernilai 0 persen, masuk ke kelompok proses.
2. verifikasi bernilai 20 persen, masuk ke kelompok proses.
3. proses_kampus bernilai 40 persen, masuk ke kelompok proses.
4. setneg bernilai 60 persen, masuk ke kelompok proses.
5. proses_akhir bernilai 80 persen, masuk ke kelompok proses.
6. disetujui bernilai 100 persen, masuk ke kelompok disetujui.
7. ditolak mempertahankan angka progres terakhir dan masuk ke kelompok ditolak.

Pengelompokan ke tiga kategori utama (proses, disetujui, dan ditolak) digunakan sebagai dasar pewarnaan badge status serta pembagian segmen grafik Donut SVG pada dashboard.

## Langkah 2. Normalisasi Nama Negara Tujuan Sebelum Simpan dan Saat Rekap Statistik

Untuk mencegah duplikasi pada peringkat Top Negara Tujuan akibat perbedaan penulisan huruf besar dan kecil maupun spasi ganda (misalnya china, CHINA, dan China yang sebelumnya terhitung sebagai negara berbeda), ditambahkan fungsi normalizeNegaraTujuan pada process/pdln-statistik.php.

Fungsi ini menghapus spasi berlebih di awal, tengah, dan akhir teks, lalu menyeragamkan huruf menjadi Title Case sambil tetap mempertahankan akronim negara tertentu seperti USA, UK, UAE, dan UEA dalam huruf besar.

```php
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
```

Normalisasi ini diterapkan pada tiga titik sekaligus:

1. Di process/pdln-submit.php sebelum kolom negara_tujuan disimpan ke tabel pdln, sehingga seluruh data pengajuan baru langsung tersimpan seragam di database.
2. Di fungsi formatPdlnRowForFrontend dan getPdlnDashboardStats pada process/pdln-statistik.php, sehingga data lama di database yang sempat berbeda kapitalisasi tetap digabungkan secara otomatis menggunakan kunci huruf kecil.
3. Di fungsi renderDash pada assets/script.js sebagai lapis pengaman tambahan di sisi browser saat menghitung frekuensi kemunculan tiap negara.

## Langkah 3. Pengambilan Data Berdasarkan Hak Akses dan Penghitungan KPI di Server

File process/pdln-statistik.php menyediakan dua fungsi penarik data dari PostgreSQL:

1. getPdlnByUser mengambil seluruh baris pengajuan PDLN milik satu akun tertentu berdasarkan id_user, digabungkan melalui LEFT JOIN dengan tabel users, mahasiswa, civitas, laporan_pdln, sp_setneg, dan paspor_exit_permit.
2. getAllPdlnForAdmin mengambil seluruh baris pengajuan PDLN tanpa filter id_user untuk kebutuhan rekap global dashboard admin dan tampilan baca saja.

Fungsi getPdlnDashboardStats memanggil salah satu fungsi di atas lalu menghitung seluruh metrik statistik dalam satu kali perulangan:

1. total_pengajuan menghitung seluruh baris pengajuan yang tercatat.
2. total_sp_setneg menghitung pengajuan yang sudah berstatus disetujui atau sudah memiliki file_sp_final pada tabel sp_setneg.
3. total_paspor menghitung pengajuan yang sudah berstatus disetujui atau sudah tercatat pada tabel paspor_exit_permit.
4. total_laporan menghitung pengajuan yang sudah memiliki baris pada tabel laporan_pdln.
5. per_stage dan per_group menghitung jumlah pengajuan per tahapan dan per kelompok warna status.
6. bulan_ini menghitung jumlah pengajuan yang tanggal pengajuannya cocok dengan tahun dan bulan berjalan.
7. top_negara menyusun daftar 5 negara tujuan dengan jumlah pengajuan terbanyak secara berurutan dari yang terbesar.

## Langkah 4. Pengiriman Data ke Halaman dan Endpoint JSON

Data statistik dari server disalurkan melalui dua jalur:

1. Render awal halaman pdln-user.php: PHP memanggil getPdlnDashboardStats untuk menampilkan angka awal pada tiga kotak KPI (Total SP Setneg, Total Paspor Dinas, dan Total Laporan), lalu menyuntikkan daftar baris pengajuan ke variabel JavaScript window.PDLN_PROGRESS_DATA dalam format JSON. Apabila pengunjung belum login atau masuk dengan akun eksternal, sistem menampilkan statistik global PNJ dalam mode baca saja; sedangkan untuk akun mahasiswa dan sivitas PNJ terdaftar, sistem menampilkan statistik miliknya sendiri.
2. Endpoint HTTP langsung process/pdln-statistik.php: apabila dipanggil melalui request fetch dari browser, file ini menentukan cakupan data berdasarkan session aktif lalu mengembalikan respons JSON berisi status dan seluruh objek statistik.

## Langkah 5. Perenderan Grafik Donut SVG, Top Negara Tujuan, dan Highlight Bulan Ini di Browser

Di sisi browser, file assets/script.js menormalisasi seluruh elemen window.PDLN_PROGRESS_DATA melalui fungsi normalizePdlnRecord lalu menjalankan renderDash untuk menggambar empat komponen visual dashboard:

1. Animasi angka KPI pada elemen kp-setneg, kp-paspor, dan kp-laporan menggunakan requestAnimationFrame selama 600 milidetik.
2. Grafik Donut SVG pada elemen donutBox dengan jari-jari 86 piksel dan keliling lingkaran 2 kali pi kali jari-jari. Setiap kelompok status (proses, disetujui, ditolak) digambar sebagai segmen busur lingkaran menggunakan stroke-dasharray dan stroke-dashoffset, lengkap dengan tooltip interaktif serta tautan klik yang langsung menyaring Tabel Progress berdasarkan kelompok status yang dipilih.
3. Peringkat 5 Negara Tujuan Teratas pada elemen rankBox yang menampilkan batang perbandingan proporsional terhadap negara peringkat pertama. Saat salah satu negara diklik, sistem langsung membuka tab Progress dengan kata kunci pencarian negara tersebut.
4. Kotak Highlight Bulan Ini pada elemen hlBox yang menampilkan total pengajuan pada bulan berjalan beserta ringkasan satu pengajuan terbaru.

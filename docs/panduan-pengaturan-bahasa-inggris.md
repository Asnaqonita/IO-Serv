# Panduan Pengaturan Multibahasa (Bahasa Indonesia dan Bahasa Inggris)

Dokumen ini menjelaskan cara kerja sistem pergantian bahasa Indonesia (ID) dan bahasa Inggris (EN) pada sisi pengguna I/O Service PNJ serta langkah menambahkan terjemahan baru ketika ada halaman, kolom formulir, atau tombol tambahan.

## Bagian 1. Cara Kerja Sistem Multibahasa

Seluruh mekanisme pergantian bahasa dikendalikan dari satu file utama, yaitu assets/script.js. Teks bawaan di file PHP dan HTML selalu ditulis dalam bahasa Indonesia.

Ketika pengguna menekan tombol EN pada bilah navigasi atau menu akun, fungsi setLang akan menyimpan pilihan bahasa ke localStorage lalu menjalankan applyLang. Fungsi applyLang bekerja menggunakan lima kamus yang berada di bagian atas assets/script.js:

1. EN untuk elemen yang memiliki atribut data-i18n dan data-i18n-ph. Saat bahasa diubah ke EN, teks asli bahasa Indonesia disimpan ke memori elemen (el.dataset.id) lalu diganti dengan nilai dari kamus EN. Ketika pengguna kembali memilih ID, teks asli tersebut dikembalikan.
2. AUTO_I18N untuk elemen teks yang belum memiliki atribut data-i18n. Fungsi applyLang memindai elemen h1, h2, h3, h4, p, label, span, b, small, option, summary, th, td, a, dan div lalu mencocokkan isi teksnya secara persis dengan kunci di AUTO_I18N.
3. AUTO_I18N_PH untuk teks placeholder pada input dan textarea yang tidak menggunakan atribut data-i18n-ph.
4. AUTO_I18N_ARIA untuk atribut aksesibilitas aria-label, seperti tombol tutup modal atau tombol tampilkan kata sandi.
5. AUTO_I18N_ONCLICK untuk pesan notifikasi yang diproses melalui fungsi translateMsg.

## Bagian 2. Menambahkan Terjemahan Menggunakan data-i18n

Cara ini paling disarankan untuk label formulir, pilihan dropdown, placeholder, dan tombol button karena tetap stabil meskipun teks bahasa Indonesianya sedikit diubah.

Langkah pertama, pasang atribut data-i18n pada elemen teks dan data-i18n-ph pada input yang memiliki placeholder di file PHP atau HTML:

```html
<div class="f">
  <label data-i18n="i_lama_izin">Lama Izin Belajar</label>
  <input
    type="text"
    name="lama_izin_belajar"
    required
    placeholder="Contoh: 6 Bulan / 1 Tahun"
    data-i18n-ph="i_ph_lama_izin"
  >
</div>
```

Khusus untuk elemen button, atribut data-i18n wajib dipasang karena tag button tidak ikut dipindai secara otomatis oleh AUTO_I18N:

```html
<button type="submit" class="btn main" data-i18n="pv_save">Simpan Surat</button>
```

Langkah kedua, daftarkan kunci tersebut beserta terjemahan bahasa Inggrisnya di dalam objek EN pada file assets/script.js:

```js
const EN = {
  pv_save: 'Save Letter',
  btn_mengerti: 'UNDERSTOOD',
  i_lama_izin: 'Duration of Study Permit',
  i_ph_lama_izin: 'e.g. 6 Months / 1 Year',
};
```

Gunakan awalan kunci yang konsisten agar mudah dirapikan: awalan o_ untuk formulir Outbound, awalan i_ untuk formulir Inbound, awalan p_ atau lp_ untuk modul PDLN dan Laporan Kegiatan, serta pv_ untuk halaman Preview Surat.

## Bagian 3. Menambahkan Terjemahan Otomatis di AUTO_I18N

Untuk teks statis seperti judul halaman, paragraf keterangan, judul bagian, atau tautan yang tidak ingin dipasangi data-i18n satu per satu, cukup tambahkan pasangan teks Indonesia dan Inggrisnya di objek AUTO_I18N pada assets/script.js.

```js
const AUTO_I18N = {
  'Surat Izin Belajar Mahasiswa Asing': 'Study Permit Letter for International Students',
  'Lihat Riwayat di Profil': 'View History in Profile',
  'Pratinjau Dokumen Surat Terisi': 'Filled Letter Document Preview',
  'Buka PDF Penuh ↗': 'Open Full PDF ↗',
};
```

Jika teks mengandung karakter ampersand (&), daftarkan versi karakter biasa sekaligus versi entitas HTML (&amp;) karena properti innerHTML di browser mengubah & menjadi &amp;:

```js
  'Preview & Edit Dokumen': 'Preview & Edit Document',
  'Preview &amp; Edit Dokumen': 'Preview &amp; Edit Document',
  'Preview<em>&amp; Edit Surat</em>': 'Preview<em>&amp; Edit Letter</em>',
```

Apabila ada placeholder input yang tidak menggunakan data-i18n-ph, tambahkan pasangannya di objek AUTO_I18N_PH pada assets/script.js.

## Bagian 4. Menyelaraskan Field Dinamis di config/docx-templates.php dan preview-surat.php

Halaman preview-surat.php membangun kolom edit formulir Inbound secara dinamis dari konfigurasi di config/docx-templates.php. Agar seluruh label kolom di halaman pratinjau otomatis berubah ke bahasa Inggris saat mode EN aktif, pastikan setiap field di config/docx-templates.php mencantumkan properti i18n yang sesuai dengan kunci di objek EN:

```php
'lama_izin_belajar' => [
    'section'     => '03',
    'label'       => 'Lama Izin Belajar',
    'i18n'        => 'i_lama_izin',
    'type'        => 'text',
    'placeholder' => 'Contoh: 6 Bulan / 1 Tahun',
    'required'    => true,
    'docx_var'    => 'lama_izin_belajar',
],
```

Pada perulangan elemen label di preview-surat.php, nilai i18n tersebut langsung dicetak sebagai atribut data-i18n:

```php
<label<?= !empty($metaField['i18n']) ? ' data-i18n="' . $amankanTeksHtml($metaField['i18n']) . '"' : '' ?>>
  <?= $amankanTeksHtml($metaField['label'] ?? $kunciField) ?>
</label>
```

Dengan pola tersebut, setiap layanan surat baru atau kolom baru yang didaftarkan di config/docx-templates.php akan otomatis mendukung mode bahasa Inggris pada halaman pratinjau.

## Bagian 5. Teks yang Dihasilkan Langsung oleh JavaScript

Untuk pesan notifikasi, peringatan validasi, atau isi modal yang ditulis lewat JavaScript, gunakan pengecekan variabel global lang:

```js
const judul = lang === 'en' ? 'Notice: Access Restricted' : 'Pemberitahuan: Akses Dibatasi';
```

Cara ini juga digunakan pada ROLE_FORM_RULES di assets/script.js untuk mengatur judul dan isi pesan modal pembatasan akses secara dinamis mengikuti bahasa yang sedang aktif.

## Bagian 6. Pemeriksaan Saat Terjemahan Belum Berubah

Jika setelah ditambahkan masih ada teks yang tetap berbahasa Indonesia saat tombol EN diklik, periksa empat hal berikut:

1. Elemen berupa tag button belum diberi atribut data-i18n, karena AUTO_I18N tidak memindai tag button.
2. Teks yang memiliki tanda & belum didaftarkan versi &amp; di AUTO_I18N.
3. Nama kunci pada atribut data-i18n di HTML berbeda huruf besar atau kecilnya dengan kunci di objek EN.
4. Browser masih memakai cache assets/script.js versi lama. Lakukan muat ulang paksa (Ctrl + F5) dan periksa sintaks file dengan perintah berikut di terminal:

```powershell
node --check assets/script.js
```

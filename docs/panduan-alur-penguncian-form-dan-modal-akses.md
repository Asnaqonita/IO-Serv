# Panduan Alur Penguncian Form dan Pop-up Notifikasi Akses

Dokumen ini menjelaskan alur pengerjaan fitur pembatasan akses formulir dan kontrol layanan pada sistem I/O Service PNJ, baik untuk pengunjung yang belum login maupun pengguna yang sudah login tetapi membuka layanan yang bukan hak akses perannya.

## Bagian 1. Konsep Pembatasan Akses per Peran

Setiap pengguna yang belum login maupun yang sudah login tetap diperbolehkan masuk ke halaman Outbound, Inbound, dan Dashboard PDLN agar dapat melihat gambaran layanan terlebih dahulu. Pembatasan diterapkan di dalam halaman melalui penguncian elemen formulir dan tombol tertentu, sehingga ketika pengguna mencoba mengisi atau menekan kontrol yang tidak diizinkan, sistem langsung memunculkan pop-up modal pemberitahuan.

Aturan hak akses tiap layanan adalah sebagai berikut:

1. Pengunjung belum login (guest):
   - Boleh membuka halaman Beranda, FAQ, Outbound, Inbound, serta Dashboard dan Progress PDLN (statistik global bersifat baca saja).
   - Seluruh input dan tombol pada formulir Outbound, Inbound, Input Pengajuan PDLN, dan Laporan Kegiatan PDLN dikunci. Menu Panduan dan Template PDLN juga dikunci.
   - Ketika area yang terkunci diklik, sistem memunculkan modal login (#loginModal) yang mengarahkan pengguna ke halaman masuk akun.
   - Khusus menu Profil, klik langsung dicegat sebelum berpindah halaman karena halaman profil membutuhkan sesi login aktif.

2. Mahasiswa PNJ (role mahasiswa):
   - Berhak mengisi formulir Outbound dan seluruh fitur PDLN.
   - Tidak berhak mengisi formulir Inbound. Ketika membuka halaman Inbound, seluruh kolom formulir dikosongkan dan dikunci, lalu memunculkan modal akses dibatasi (#roleAccessModal) saat diklik.

3. Sivitas PNJ / Dosen dan Tendik (role sivitas):
   - Berhak mengakses seluruh fitur PDLN.
   - Tidak berhak mengisi formulir Outbound maupun Inbound. Keduanya dikunci dan memunculkan modal akses dibatasi saat diklik.

4. Mahasiswa Asing / Tamu Internasional (role eksternal):
   - Berhak mengisi formulir Inbound.
   - Tidak berhak mengisi formulir Outbound, maupun mengakses Input Pengajuan, Laporan Kegiatan, Panduan, dan Template pada menu PDLN.
   - Pada halaman PDLN, akun eksternal tetap dapat melihat ringkasan statistik global pada Dashboard PDLN dan tabel Progress secara baca saja.

## Bagian 2. Menyiapkan Struktur HTML Pop-up Modal di includes/footer.php

Kedua pop-up modal diletakkan di bagian bawah includes/footer.php agar tersedia di seluruh halaman pengguna. Modal #roleAccessModal dibuat menggunakan struktur dan kelas CSS yang sama persis dengan #loginModal (login-notice-box, login-notice-head, login-notice-ico, login-notice-title, login-notice-msg, dan login-notice-act) supaya tampilannya seragam.

```html
<div class="modal" id="roleAccessModal" role="dialog" aria-modal="true" aria-labelledby="roleModalTitle">
  <div class="mbox login-notice-box">
    <button type="button" class="x" data-close aria-label="Tutup">✕</button>

    <div class="login-notice-head">
      <span class="login-notice-ico" aria-hidden="true">!</span>
      <h2 id="roleModalTitle" class="login-notice-title">Pemberitahuan: Akses Dibatasi</h2>
    </div>

    <h1 id="roleModalMsg" class="login-notice-msg">
      Maaf, akun Anda tidak memiliki akses untuk mengisi formulir ini.
    </h1>

    <div class="login-notice-act">
      <button type="button" class="btn main login-notice-btn" data-close data-i18n="btn_mengerti">
        MENGERTI
      </button>
    </div>
  </div>
</div>
```

Atribut data-close pada tombol silang dan tombol MENGERTI otomatis dihubungkan dengan fungsi penutup modal di assets/script.js.

## Bagian 3. Menambahkan Aturan CSS Penguncian di assets/style.css

Secara bawaan browser tidak meneruskan event klik dari elemen input atau tombol yang berstatus disabled ke elemen form induknya. Oleh karena itu, ditambahkan kelas form.form-locked di assets/style.css yang mematikan pointer-events pada elemen disabled agar klik langsung di atas kotak input tetap menembus ke tag form dan memicu munculnya modal.

Khusus input tipe file di dalam kotak drag and drop (.drop), nilai opacity tetap dijaga 0 agar tombol bawaan browser (Pilih File / Tidak ada file yang dipilih) tidak ikut muncul ke permukaan.

```css
form.form-locked {
  cursor: not-allowed;
}

form.form-locked input:not([type="file"]):disabled,
form.form-locked select:disabled,
form.form-locked textarea:disabled,
form.form-locked button:disabled {
  pointer-events: none;
  opacity: .72;
}

form.form-locked .drop input[type="file"] {
  opacity: 0;
  pointer-events: none;
}

.pdln-locked-ctrl {
  opacity: .62;
  cursor: not-allowed !important;
}
```

## Bagian 4. Logika Penguncian dan Pemanggilan Modal di assets/script.js

Seluruh pengaturan pembatasan di sisi antarmuka dipusatkan pada empat bagian di assets/script.js:

1. Daftar aturan peran (ROLE_FORM_RULES)
   Berisi pemetaan selector form, daftar role yang diizinkan, serta teks judul dan pesan modal dalam bahasa Indonesia dan bahasa Inggris untuk masing-masing modul (outbound, inbound, dan pdln).

```js
const ROLE_FORM_RULES = {
  outbound: {
    selector: '#page-outbound form',
    allowed: ['mahasiswa'],
    titleId: 'Pemberitahuan: Akses Dibatasi',
    titleEn: 'Notice: Access Restricted',
    msgId: 'Maaf, formulir Outbound hanya dapat diisi oleh akun Mahasiswa PNJ. Akun Anda saat ini tidak memiliki akses untuk mengisi formulir ini.',
    msgEn: 'Sorry, the Outbound form can only be filled out by PNJ Student accounts. Your current account does not have access to fill out this form.',
  },
  inbound: {
    selector: '#page-inbound form',
    allowed: ['eksternal'],
    titleId: 'Pemberitahuan: Akses Dibatasi',
    titleEn: 'Notice: Access Restricted',
    msgId: 'Maaf, formulir Inbound hanya dapat diisi oleh akun Mahasiswa Asing / Tamu Internasional (Eksternal). Akun Mahasiswa / Sivitas PNJ tidak dapat mengisi formulir ini.',
    msgEn: 'Sorry, the Inbound form can only be filled out by International Student / External Guest accounts. PNJ Student / Community accounts cannot fill out this form.',
  },
  pdln: {
    selector: '#page-pdln form',
    allowed: ['mahasiswa', 'sivitas'],
    titleId: 'Pemberitahuan: Akses Dibatasi',
    titleEn: 'Notice: Access Restricted',
    msgId: 'Maaf, formulir PDLN hanya dapat diisi oleh akun Mahasiswa dan Sivitas (Dosen / Tendik) PNJ. Akun Eksternal tidak dapat mengisi formulir ini.',
    msgEn: 'Sorry, the PDLN form can only be filled out by PNJ Student and Community (Lecturer / Staff) accounts. External accounts cannot fill out this form.',
  },
};
```

2. Fungsi pengunci formulir (lockFormElements)
   Fungsi ini menambahkan kelas form-locked, mengosongkan nilai seluruh input dan dropdown agar data profil role lain tidak tampil di form yang salah, mengatur atribut disabled menjadi true, mereset progress bar ke 0 persen, serta memasang listener klik dan submit pada fase capturing (parameter true) untuk mencegah aksi apa pun di dalam form dan langsung membuka modal.

3. Fungsi pengunci kontrol PDLN (lockPdlnControls)
   Mengunci sub-menu dan tombol Input Pengajuan, Laporan Kegiatan, Panduan, dan Template serta dua akordeon (#acc-panduan dan #acc-template) pada halaman pdln-user.php. Tab Dashboard dan Progress dibiarkan terbuka secara baca saja.

4. Fungsi penegak pembatasan (enforceRoleFormRestrictions)
   Dijalankan saat halaman selesai dimuat, setelah inisialisasi profil pengguna (initUserRole), dan saat perpindahan sub-panel PDLN (showSub). Jika pengguna belum login, seluruh form terproteksi dan kontrol PDLN dikunci dengan pop-up #loginModal. Jika pengguna sudah login, sistem mencocokkan role aktif terhadap ROLE_FORM_RULES dan mengunci form yang tidak diizinkan dengan pop-up #roleAccessModal.

Selain itu, fungsi auto-fill profil pada changeSystemRole juga dibatasi agar pengisian otomatis #f-outbound hanya berjalan untuk role mahasiswa dan #f-inbound hanya berjalan untuk role eksternal.

## Bagian 5. Penyesuaian di Sisi PHP (pdln-user.php, inbound-user.php, dan process/pdln-statistik.php)

Agar tampilan di browser selaras dengan data dari server, tiga penyesuaian berikut diterapkan pada file PHP:

1. Pada inbound-user.php, variabel auto-fill hanya diisi apabila role pengguna yang login adalah eksternal. Dengan demikian, data milik mahasiswa atau sivitas PNJ tidak ikut tercetak ke dalam kotak input Inbound.
2. Pada pdln-user.php, pengalihan paksa (redirect) untuk akun eksternal dilepas agar akun eksternal dan pengunjung belum login tetap dapat melihat Dashboard PDLN. Data statistik yang dimuat untuk keduanya menggunakan mode global melalui getPdlnDashboardStats($koneksiDatabase, null).
3. Pada process/pdln-statistik.php, endpoint JSON juga mengembalikan statistik global PDLN ketika diakses oleh pengunjung belum login, akun simulasi SSO, maupun akun eksternal agar grafik di Dashboard tetap terisi. Sementara itu, proteksi pengiriman data di process/pdln-submit.php tetap dipertahankan agar permintaan POST dari role yang tidak berhak tetap ditolak di sisi server.

## Bagian 6. Alur Pengujian

1. Dalam kondisi belum login, buka menu Outbound, Inbound, dan PDLN. Pastikan halaman terbuka, seluruh input form dan sub-menu Panduan, Template, Input Pengajuan, serta Laporan PDLN terkunci, statistik PDLN tetap tampil, dan klik pada area terkunci memunculkan modal Login Diperlukan.
2. Login sebagai Mahasiswa PNJ, lalu buka menu Inbound. Pastikan kolom form kosong dan terkunci, serta klik pada form memunculkan modal Akses Dibatasi.
3. Login sebagai akun Eksternal, lalu buka menu Outbound dan PDLN. Pastikan form Outbound terkunci dengan modal Akses Dibatasi, sedangkan pada PDLN hanya Dashboard dan Progress yang dapat dilihat sementara menu lainnya terkunci dengan modal yang sama.
4. Uji toggle bahasa ID dan EN untuk memastikan judul, pesan modal, serta tombol MENGERTI / UNDERSTOOD ikut berubah sesuai bahasa aktif.

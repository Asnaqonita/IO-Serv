<?php
/**
 * ============================================================================
 * SUB-PANEL 01: FORMULIR EDIT PROFIL PENGGUNA (profil-user/profil.php)
 * ============================================================================
 * Halo Tim! File ini menampilkan formulir edit biodata di sebelah kanan halaman
 * Portal Akun ketika tab "01 Profil Pengguna" sedang aktif.
 *
 * ALUR KERJA FILE INI:
 * 1. Mengecek variabel `$roleCard` dari `profil-user/index.php` untuk menentukan
 *    formulir mana yang harus ditampilkan:
 *    - Bagian 1 (`$roleCard === 'mahasiswa'`) : Form identitas Mahasiswa PNJ
 *      (NIM readonly, Nama, Email, No HP, Tempat/Tgl Lahir, Gender, Jurusan,
 *      Prodi, Angkatan, Tahun Akademik, IPK, No Paspor, Alamat, & Kontak Darurat).
 *    - Bagian 2 (`$roleCard === 'sivitas'`)   : Form identitas Dosen & Tendik PNJ
 *      (NIP readonly, NIDN, Nama, Gelar Depan/Belakang, Email PNJ, No HP, Jabatan,
 *      Pangkat/Golongan, Unit Kerja, No Paspor, Alamat, & Kontak Darurat).
 *    - Bagian 3 (`$roleCard === 'eksternal'`) : Form identitas Mahasiswa Luar / Tamu
 *      (No Paspor readonly, Full Name, Country of Origin, Nationality, Home
 *      Institution, Email, Phone Number, & Emergency Contact).
 * 2. Ketika tombol "SIMPAN PERUBAHAN PROFIL" ditekan, data dikirim via POST ke
 *    `profil-user/index.php` untuk langsung disimpan ke database PostgreSQL.
 * ============================================================================
 */
$profilPengguna   = $profilPengguna ?? ($_SESSION['user'] ?? []);
$peranKartuProfil = $peranKartuProfil ?? 'mahasiswa';

$jenisKelaminProfil = trim((string)($profilPengguna['jenis_kelamin'] ?? ''));

// Daftar pilihan jabatan standar untuk dropdown Jabatan Dosen / Tendik:
// Kenapa di bawah nanti ada pengecekan `!in_array($nilaiJabatanSivitas, $daftarPilihanJabatanStandar, true)`?
// Karena saat registrasi, Tendik mengetik jabatannya secara bebas (misal "Staf Administrasi KUI")
// yang tidak ada di dalam daftar 10 jabatan dosen di bawah. Dengan pengecekan `in_array`, kalau jabatan
// pegawai tersebut belum ada di daftar standar, kita tambahkan `<option selected>` khusus secara otomatis
// supaya jabatan aslinya tetap muncul dan tidak hilang!
$nilaiJabatanSivitas = (string)($profilPengguna['jabatan'] ?? '');
$daftarPilihanJabatanStandar = [
    'Lektor Kepala',
    'Lektor',
    'Asisten Ahli',
    'Guru Besar / Profesor',
    'Tenaga Kependidikan',
    'Dosen PNJ - Asisten Ahli',
    'Dosen PNJ - Lektor',
    'Dosen PNJ - Lektor Kepala',
    'Dosen PNJ - Guru Besar / Profesor',
    'Dosen PNJ - Tenaga Pengajar'
];
?>

<section id="pane-profil" class="profile-pane">
  <div class="shell">

    <?php if ($peranKartuProfil === 'mahasiswa'): ?>
      <!-- ================= BAGIAN 1: PROFIL MAHASISWA PNJ ================= -->
      <div class="sec">
        <span class="num">01</span>
        <h3 id="pane-profil-sec-title">Informasi Identitas Mahasiswa</h3>
        <i class="dash"></i>
      </div>

      <form id="form-profile-main" action="index.php" method="POST">
        <input type="hidden" name="role" id="profActiveRoleInput" value="mahasiswa">

        <div id="form-fields-mahasiswa" class="grid role-form-section">
          <div class="f">
            <div class="lrow">
              <label for="profMhsNim">NIM (Nomor Induk Mahasiswa)</label>
            </div>
            <input type="text" name="nim" id="profMhsNim" class="input-readonly" value="<?= htmlspecialchars((string)($profilPengguna['nim'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly>
          </div>

          <div class="f">
            <label for="profMhsNama">Nama Lengkap Mahasiswa</label>
            <input type="text" name="nama_lengkap" id="profMhsNama" value="<?= htmlspecialchars((string)($profilPengguna['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsEmail">Email Mahasiswa Aktif</label>
            <input type="email" name="email" id="profMhsEmail" value="<?= htmlspecialchars((string)($profilPengguna['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsWA">Nomor HP</label>
            <input type="tel" name="no_hp" id="profMhsWA" value="<?= htmlspecialchars((string)($profilPengguna['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsTmpLahir">Tempat Lahir</label>
            <input type="text" name="tempat_lahir" id="profMhsTmpLahir" value="<?= htmlspecialchars((string)($profilPengguna['tempat_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsTglLahir">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" id="profMhsTglLahir" value="<?= htmlspecialchars((string)($profilPengguna['tanggal_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsGender">Jenis Kelamin</label>
            <select name="jenis_kelamin" id="profMhsGender" required>
              <option value="" <?= ($jenisKelaminProfil === '') ? 'selected' : '' ?>>-- Pilih Jenis Kelamin --</option>
              <option value="Perempuan" <?= (strcasecmp($jenisKelaminProfil, 'Perempuan') === 0) ? 'selected' : '' ?>>Perempuan</option>
              <option value="Laki-Laki" <?= (strcasecmp($jenisKelaminProfil, 'Laki-Laki') === 0) ? 'selected' : '' ?>>Laki-Laki</option>
            </select>
          </div>

          <div class="f">
            <label for="profMhsJurusan">Jurusan di PNJ</label>
            <input type="text" name="jurusan" id="profMhsJurusan" value="<?= htmlspecialchars((string)($profilPengguna['jurusan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsProdi">Program Studi</label>
            <input type="text" name="prodi" id="profMhsProdi" value="<?= htmlspecialchars((string)($profilPengguna['prodi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsAngkatan">Tahun Angkatan</label>
            <input type="number" name="angkatan" id="profMhsAngkatan" min="2015" max="2035" placeholder="Cth. 2024" value="<?= htmlspecialchars((string)($profilPengguna['angkatan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsSemester">Tahun Akademik</label>
            <input type="text" name="tahun_akademik" id="profMhsSemester" placeholder="Cth. 2026/2027" value="<?= htmlspecialchars((string)($profilPengguna['tahun_akademik'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsIpk">IPK Terakhir (Skala 4.00)</label>
            <input type="text" name="ipk" id="profMhsIpk" placeholder="Cth. 3.85" value="<?= htmlspecialchars((string)($profilPengguna['ipk'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsPaspor">Nomor Paspor</label>
            <input type="text" name="no_paspor" id="profMhsPaspor" placeholder="Cth. C1234567 atau -" value="<?= htmlspecialchars((string)($profilPengguna['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f full">
            <label for="profMhsAlamat">Alamat Domisili Lengkap</label>
            <textarea name="alamat" id="profMhsAlamat" rows="2" required><?= htmlspecialchars((string)($profilPengguna['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>
        </div>

        <div class="sec profile-sec-spaced">
          <span class="num">02</span>
          <h3 id="pane-profil-sec2-title">Kontak Darurat / Penanggung Jawab</h3>
          <i class="dash"></i>
        </div>

        <div class="grid">
          <div class="f">
            <label id="lbl-emg-name" for="profEmergencyName">Nama Kontak Darurat</label>
            <input type="text" name="kontak_darurat_nama" id="profEmergencyName" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="f">
            <label id="lbl-emg-rel" for="profEmergencyRel">Hubungan</label>
            <input type="text" name="kontak_darurat_hubungan" id="profEmergencyRel" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_hubungan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="f full">
            <label id="lbl-emg-phone" for="profEmergencyPhone">Nomor Telepon Darurat</label>
            <input type="tel" name="kontak_darurat_telepon" id="profEmergencyPhone" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_telepon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
        </div>

        <div class="profile-form-foot">
          <button type="submit" class="btn main">
            <span>SIMPAN PERUBAHAN PROFIL</span>
            <svg class="ic"><use href="#i-arrow-r"/></svg>
          </button>
        </div>
      </form>

    <?php elseif ($peranKartuProfil === 'sivitas'): ?>
      <!-- ================= BAGIAN 2: PROFIL SIVITAS (DOSEN / TENDIK) ================= -->
      <div class="sec">
        <span class="num">01</span>
        <h3 id="pane-profil-sec-title">Informasi Identitas Sivitas (Dosen/Tendik)</h3>
        <i class="dash"></i>
      </div>

      <form id="form-profile-main" action="index.php" method="POST">
        <input type="hidden" name="role" id="profActiveRoleInput" value="sivitas">

        <div id="form-fields-civitas" class="grid role-form-section">
          <div class="f">
            <div class="lrow">
              <label for="profCivNip">NIP Pegawai</label>
            </div>
            <input type="text" name="nip" id="profCivNip" class="input-readonly" value="<?= htmlspecialchars((string)($profilPengguna['nip'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly>
          </div>

          <div class="f">
            <label for="profCivNidn">NIDN (Opsional / Khusus Dosen)</label>
            <input type="text" name="nidn" id="profCivNidn" placeholder="Cth. 0012047802" value="<?= htmlspecialchars((string)($profilPengguna['nidn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profCivNama">Nama Lengkap (Tanpa Gelar)</label>
            <input type="text" name="nama_lengkap" id="profCivNama" value="<?= htmlspecialchars((string)($profilPengguna['nama_asli'] ?? $profilPengguna['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profCivGelarDepan">Gelar Depan</label>
            <input type="text" name="gelar_depan" id="profCivGelarDepan" value="<?= htmlspecialchars((string)($profilPengguna['gelar_depan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profCivGelarBelakang">Gelar Belakang</label>
            <input type="text" name="gelar_belakang" id="profCivGelarBelakang" value="<?= htmlspecialchars((string)($profilPengguna['gelar_belakang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profCivEmail">Email Resmi PNJ (@pnj.ac.id)</label>
            <input type="email" name="email_pnj" id="profCivEmail" value="<?= htmlspecialchars((string)($profilPengguna['email_pnj'] ?? $profilPengguna['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profCivWA">Nomor HP</label>
            <input type="tel" name="no_hp" id="profCivWA" value="<?= htmlspecialchars((string)($profilPengguna['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profCivJabatan">Jabatan Fungsional / Struktural</label>
            <select name="jabatan" id="profCivJabatan" required>
              <option value="" <?= ($nilaiJabatanSivitas === '') ? 'selected' : '' ?>>-- Pilih Jabatan --</option>
              <?php if ($nilaiJabatanSivitas !== '' && !in_array($nilaiJabatanSivitas, $daftarPilihanJabatanStandar, true)): ?>
                <option value="<?= htmlspecialchars($nilaiJabatanSivitas, ENT_QUOTES, 'UTF-8') ?>" selected><?= htmlspecialchars($nilaiJabatanSivitas, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endif; ?>
              <?php foreach ($daftarPilihanJabatanStandar as $pilihanJabatan): ?>
                <option value="<?= htmlspecialchars($pilihanJabatan, ENT_QUOTES, 'UTF-8') ?>" <?= strcasecmp($nilaiJabatanSivitas, $pilihanJabatan) === 0 ? 'selected' : '' ?>><?= htmlspecialchars($pilihanJabatan, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="f">
            <label for="profCivPangkat">Pangkat / Golongan</label>
            <input type="text" name="pangkat_golongan" id="profCivPangkat" placeholder="Cth. Pembina / IV/a" value="<?= htmlspecialchars((string)($profilPengguna['pangkat_golongan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profCivUnit">Unit Kerja / Jurusan Asal</label>
            <input type="text" name="unit_kerja" id="profCivUnit" value="<?= htmlspecialchars((string)($profilPengguna['unit_kerja'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profCivPaspor">Nomor Paspor</label>
            <input type="text" name="no_paspor" id="profCivPaspor" placeholder="Cth. C1234567" value="<?= htmlspecialchars((string)($profilPengguna['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f full">
            <label for="profCivAlamat">Alamat Domisili / Rumah</label>
            <textarea name="alamat" id="profCivAlamat" rows="2" required><?= htmlspecialchars((string)($profilPengguna['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>
        </div>

        <div class="sec profile-sec-spaced">
          <span class="num">02</span>
          <h3 id="pane-profil-sec2-title">Kontak Darurat / Penanggung Jawab</h3>
          <i class="dash"></i>
        </div>

        <div class="grid">
          <div class="f">
            <label id="lbl-emg-name" for="profEmergencyName">Nama Kontak Darurat</label>
            <input type="text" name="kontak_darurat_nama" id="profEmergencyName" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="f">
            <label id="lbl-emg-rel" for="profEmergencyRel">Hubungan</label>
            <input type="text" name="kontak_darurat_hubungan" id="profEmergencyRel" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_hubungan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="f full">
            <label id="lbl-emg-phone" for="profEmergencyPhone">Nomor Telepon Darurat</label>
            <input type="tel" name="kontak_darurat_telepon" id="profEmergencyPhone" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_telepon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
        </div>

        <div class="profile-form-foot">
          <button type="submit" class="btn main">
            <span>SIMPAN PERUBAHAN PROFIL</span>
            <svg class="ic"><use href="#i-arrow-r"/></svg>
          </button>
        </div>
      </form>

    <?php else: ?>
      <!-- ================= BAGIAN 3: PROFIL MAHASISWA LUAR / EKSTERNAL ================= -->
      <div class="sec">
        <span class="num">01</span>
        <h3 id="pane-profil-sec-title">External Guest &amp; Student Information</h3>
        <i class="dash"></i>
      </div>

      <form id="form-profile-main" action="index.php" method="POST">
        <input type="hidden" name="role" id="profActiveRoleInput" value="eksternal">

        <div id="form-fields-eksternal" class="grid role-form-section">
          <?php $extGenderVal = trim((string)($profilPengguna['gender'] ?? $profilPengguna['jenis_kelamin'] ?? '')); ?>
          <div class="f">
            <div class="lrow">
              <label for="profExtPaspor">Passport Number / ID Resmi</label>
            </div>
            <input type="text" name="no_paspor" id="profExtPaspor" class="input-readonly" value="<?= htmlspecialchars((string)($profilPengguna['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly>
          </div>

          <div class="f">
            <label for="profExtNama">Nama Lengkap</label>
            <input type="text" name="full_name" id="profExtNama" value="<?= htmlspecialchars((string)($profilPengguna['full_name'] ?? $profilPengguna['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profExtCountry">Negara Asal</label>
            <input type="text" name="country_origin" id="profExtCountry" value="<?= htmlspecialchars((string)($profilPengguna['country_origin'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profExtNationality">Kewarganegaraan</label>
            <input type="text" name="nationality" id="profExtNationality" value="<?= htmlspecialchars((string)($profilPengguna['nationality'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profExtGender" data-i18n="i_gender">Jenis Kelamin</label>
            <select name="gender" id="profExtGender">
              <option value="" data-i18n="sel_pilih">Pilih…</option>
              <option value="Laki-laki" data-i18n="i_male" <?= strcasecmp($extGenderVal, 'Laki-laki') === 0 ? 'selected' : '' ?>>Laki-laki</option>
              <option value="Perempuan" data-i18n="i_female" <?= strcasecmp($extGenderVal, 'Perempuan') === 0 ? 'selected' : '' ?>>Perempuan</option>
            </select>
          </div>

          <div class="f">
            <label for="profExtBirthPlace" data-i18n="i_birth_place">Tempat Lahir</label>
            <input type="text" name="birth_place" id="profExtBirthPlace" placeholder="Contoh: Tokyo" data-i18n-ph="i_ph_birth_place" value="<?= htmlspecialchars((string)($profilPengguna['birth_place'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profExtBirthDate" data-i18n="i_dob">Tanggal Lahir</label>
            <input type="date" name="birth_date" id="profExtBirthDate" value="<?= htmlspecialchars((string)($profilPengguna['birth_date'] ?? $profilPengguna['tanggal_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profExtPassportExp" data-i18n="i_exp">Tanggal Kedaluwarsa Paspor</label>
            <input type="date" name="passport_expiry" id="profExtPassportExp" value="<?= htmlspecialchars((string)($profilPengguna['passport_expiry'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profExtEmail" data-i18n="i_email">Email Pribadi</label>
            <input type="email" name="email" id="profExtEmail" required placeholder="name@email.com" data-auto="email" value="<?= htmlspecialchars((string)($profilPengguna['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profExtPhone" data-i18n="i_wa">Nomor Telepon / HP</label>
            <input type="tel" name="phone_number" id="profExtPhone" required placeholder="+62 8xx xxxx xxxx" inputmode="tel" value="<?= htmlspecialchars((string)($profilPengguna['phone_number'] ?? $profilPengguna['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f full">
            <label for="profExtAddress" data-i18n="i_addr">Alamat di Luar Negeri</label>
            <input type="text" name="address" id="profExtAddress" placeholder="Alamat lengkap di negara asal" data-i18n-ph="i_ph_addr" value="<?= htmlspecialchars((string)($profilPengguna['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profExtInstansi" data-i18n="i_univ">Nama Universitas Asal</label>
            <input type="text" name="home_institution" id="profExtInstansi" value="<?= htmlspecialchars((string)($profilPengguna['home_institution'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profExtProdi" data-i18n="i_major">Program Studi (Major)</label>
            <input type="text" name="prodi" id="profExtProdi" value="<?= htmlspecialchars((string)($profilPengguna['prodi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f full">
            <label for="profExtDept" data-i18n="i_dept">Jurusan</label>
            <input type="text" name="department" id="profExtDept" value="<?= htmlspecialchars((string)($profilPengguna['department'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
        </div>

        <div class="sec profile-sec-spaced">
          <span class="num">02</span>
          <h3 id="pane-profil-sec2-title">Emergency Contact / Home Coordinator</h3>
          <i class="dash"></i>
        </div>

        <div class="grid">
          <div class="f">
            <label id="lbl-emg-name" for="profEmergencyName">Emergency Contact Name</label>
            <input type="text" name="kontak_darurat_nama" id="profEmergencyName" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="f">
            <label id="lbl-emg-rel" for="profEmergencyRel">Relationship / Position</label>
            <input type="text" name="kontak_darurat_hubungan" id="profEmergencyRel" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_hubungan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="f full">
            <label id="lbl-emg-phone" for="profEmergencyPhone">Emergency Phone Number</label>
            <input type="tel" name="kontak_darurat_telepon" id="profEmergencyPhone" value="<?= htmlspecialchars((string)($profilPengguna['kontak_darurat_telepon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>
        </div>

        <div class="profile-form-foot">
          <button type="submit" class="btn main">
            <span>SIMPAN PERUBAHAN PROFIL</span>
            <svg class="ic"><use href="#i-arrow-r"/></svg>
          </button>
        </div>
      </form>
    <?php endif; ?>

  </div>
</section>

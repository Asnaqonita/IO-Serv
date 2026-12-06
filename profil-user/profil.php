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
 *    - Bagian 1 (`$roleCard === 'mahasiswa'`) : Form identitas Mahasiswa PNJ.
 *    - Bagian 2 (`$roleCard === 'sivitas'`)   : Form identitas Dosen & Tendik PNJ.
 *    - Bagian 3 (`$roleCard === 'eksternal'`) : Form identitas Mahasiswa Luar / Tamu.
 * 2. Ketika tombol "SIMPAN PERUBAHAN PROFIL" ditekan, data dikirim via POST ke
 *    `profil-user/index.php` untuk langsung disimpan ke database PostgreSQL.
 * ============================================================================
 */
$profil   = $profil ?? ($_SESSION['user'] ?? []);
$roleCard = $roleCard ?? 'mahasiswa';

$genderProf = trim((string)($profil['jenis_kelamin'] ?? ''));

// Daftar pilihan jabatan standar untuk dropdown Jabatan Dosen / Tendik:
// Kenapa di bawah nanti ada pengecekan `!in_array($valCivJabatan, $defaultJabatanOpts, true)`?
// Karena saat registrasi, Tendik mengetik jabatannya secara bebas (misal "Staf Administrasi KUI")
// yang tidak ada di dalam daftar 10 jabatan dosen di bawah. Dengan pengecekan `in_array`, kalau jabatan
// pegawai tersebut belum ada di daftar standar, kita tambahkan `<option selected>` khusus secara otomatis
// supaya jabatan aslinya tetap muncul dan tidak hilang!
$valCivJabatan = (string)($profil['jabatan'] ?? '');
$defaultJabatanOpts = [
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

    <?php if ($roleCard === 'mahasiswa'): ?>
      <!-- ================= BAGIAN 1: PROFIL MAHASISWA PNJ ================= -->
      <div class="sec">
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
            <input type="text" name="nim" id="profMhsNim" value="<?= htmlspecialchars((string)($profil['nim'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly style="background:#F2FBFB;font-weight:700;">
          </div>

          <div class="f">
            <label for="profMhsNama">Nama Lengkap Mahasiswa</label>
            <input type="text" name="nama_lengkap" id="profMhsNama" value="<?= htmlspecialchars((string)($profil['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsEmail">Email Mahasiswa Aktif</label>
            <input type="email" name="email" id="profMhsEmail" value="<?= htmlspecialchars((string)($profil['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsWA">Nomor HP</label>
            <input type="tel" name="no_hp" id="profMhsWA" value="<?= htmlspecialchars((string)($profil['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsTmpLahir">Tempat Lahir</label>
            <input type="text" name="tempat_lahir" id="profMhsTmpLahir" value="<?= htmlspecialchars((string)($profil['tempat_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsTglLahir">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" id="profMhsTglLahir" value="<?= htmlspecialchars((string)($profil['tanggal_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsGender">Jenis Kelamin</label>
            <select name="jenis_kelamin" id="profMhsGender" required>
              <option value="" <?= ($genderProf === '') ? 'selected' : '' ?>>-- Pilih Jenis Kelamin --</option>
              <option value="Perempuan" <?= (strcasecmp($genderProf, 'Perempuan') === 0) ? 'selected' : '' ?>>Perempuan</option>
              <option value="Laki-Laki" <?= (strcasecmp($genderProf, 'Laki-Laki') === 0) ? 'selected' : '' ?>>Laki-Laki</option>
            </select>
          </div>

          <div class="f">
            <label for="profMhsJurusan">Jurusan di PNJ</label>
            <input type="text" name="jurusan" id="profMhsJurusan" value="<?= htmlspecialchars((string)($profil['jurusan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsProdi">Program Studi</label>
            <input type="text" name="prodi" id="profMhsProdi" value="<?= htmlspecialchars((string)($profil['prodi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsAngkatan">Tahun Angkatan</label>
            <input type="number" name="angkatan" id="profMhsAngkatan" min="2015" max="2035" placeholder="Cth. 2024" value="<?= htmlspecialchars((string)($profil['angkatan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsSemester">Tahun Akademik</label>
            <input type="text" name="tahun_akademik" id="profMhsSemester" placeholder="Cth. 2026/2027" value="<?= htmlspecialchars((string)($profil['tahun_akademik'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsIpk">IPK Terakhir (Skala 4.00)</label>
            <input type="text" name="ipk" id="profMhsIpk" placeholder="Cth. 3.85" value="<?= htmlspecialchars((string)($profil['ipk'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profMhsPaspor">Nomor Paspor</label>
            <input type="text" name="no_paspor" id="profMhsPaspor" placeholder="Cth. C1234567 atau -" value="<?= htmlspecialchars((string)($profil['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f full">
            <label for="profMhsAlamat">Alamat Domisili Lengkap</label>
            <textarea name="alamat" id="profMhsAlamat" rows="2" required><?= htmlspecialchars((string)($profil['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>
        </div>

<<<<<<< Updated upstream
        <div class="sec" style="margin-top:32px;">
          <span class="num">02</span>
          <h3 id="pane-profil-sec2-title">Kontak Darurat / Penanggung Jawab</h3>
          <i class="dash"></i>
        </div>

        <div class="grid">
          <div class="f">
            <label id="lbl-emg-name" for="profEmergencyName">Nama Kontak Darurat</label>
            <input type="text" name="kontak_darurat_nama" id="profEmergencyName" value="<?= htmlspecialchars((string)($profil['kontak_darurat_nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="f">
            <label id="lbl-emg-rel" for="profEmergencyRel">Hubungan</label>
            <input type="text" name="kontak_darurat_hubungan" id="profEmergencyRel" value="<?= htmlspecialchars((string)($profil['kontak_darurat_hubungan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="f full">
            <label id="lbl-emg-phone" for="profEmergencyPhone">Nomor Telepon Darurat</label>
            <input type="tel" name="kontak_darurat_telepon" id="profEmergencyPhone" value="<?= htmlspecialchars((string)($profil['kontak_darurat_telepon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
        </div>

        <div style="margin-top:32px;padding-top:20px;border-top:1px dashed var(--t300);display:flex;justify-content:flex-end;">
=======
        <div class="profile-form-foot">
>>>>>>> Stashed changes
          <button type="submit" class="btn main">
            <span>SIMPAN PERUBAHAN PROFIL</span>
            <svg class="ic"><use href="#i-arrow-r"/></svg>
          </button>
        </div>
      </form>

    <?php elseif ($roleCard === 'sivitas'): ?>
      <!-- ================= BAGIAN 2: PROFIL SIVITAS (DOSEN / TENDIK) ================= -->
      <div class="sec">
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
            <input type="text" name="nip" id="profCivNip" value="<?= htmlspecialchars((string)($profil['nip'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly style="background:#F2FBFB;font-weight:700;">
          </div>

          <div class="f">
<<<<<<< Updated upstream
            <label for="profCivNidn">NIDN (Opsional / Khusus Dosen)</label>
            <input type="text" name="nidn" id="profCivNidn" placeholder="Cth. 0012047802" value="<?= htmlspecialchars((string)($profil['nidn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
=======
            <label for="profCivNidn">NIDN (Khusus Dosen)</label>
            <input type="text" name="nidn" id="profCivNidn" placeholder="Cth. 0012047802" value="<?= htmlspecialchars((string)($profilPengguna['nidn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
>>>>>>> Stashed changes
          </div>

          <div class="f">
            <label for="profCivNama">Nama Lengkap (Tanpa Gelar)</label>
            <input type="text" name="nama_lengkap" id="profCivNama" value="<?= htmlspecialchars((string)($profil['nama_asli'] ?? $profil['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profCivGelarDepan">Gelar Depan</label>
            <input type="text" name="gelar_depan" id="profCivGelarDepan" value="<?= htmlspecialchars((string)($profil['gelar_depan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profCivGelarBelakang">Gelar Belakang</label>
            <input type="text" name="gelar_belakang" id="profCivGelarBelakang" value="<?= htmlspecialchars((string)($profil['gelar_belakang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profCivEmail">Email Resmi PNJ (@pnj.ac.id)</label>
            <input type="email" name="email_pnj" id="profCivEmail" value="<?= htmlspecialchars((string)($profil['email_pnj'] ?? $profil['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profCivWA">Nomor HP</label>
            <input type="tel" name="no_hp" id="profCivWA" value="<?= htmlspecialchars((string)($profil['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profCivJabatan">Jabatan Fungsional / Struktural</label>
            <select name="jabatan" id="profCivJabatan" required>
              <option value="" <?= ($valCivJabatan === '') ? 'selected' : '' ?>>-- Pilih Jabatan --</option>
              <?php if ($valCivJabatan !== '' && !in_array($valCivJabatan, $defaultJabatanOpts, true)): ?>
                <option value="<?= htmlspecialchars($valCivJabatan, ENT_QUOTES, 'UTF-8') ?>" selected><?= htmlspecialchars($valCivJabatan, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endif; ?>
              <?php foreach ($defaultJabatanOpts as $optJab): ?>
                <option value="<?= htmlspecialchars($optJab, ENT_QUOTES, 'UTF-8') ?>" <?= strcasecmp($valCivJabatan, $optJab) === 0 ? 'selected' : '' ?>><?= htmlspecialchars($optJab, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="f">
            <label for="profCivPangkat">Pangkat / Golongan</label>
            <input type="text" name="pangkat_golongan" id="profCivPangkat" placeholder="Cth. Pembina / IV/a" value="<?= htmlspecialchars((string)($profil['pangkat_golongan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f">
            <label for="profCivUnit">Unit Kerja / Jurusan Asal</label>
            <input type="text" name="unit_kerja" id="profCivUnit" value="<?= htmlspecialchars((string)($profil['unit_kerja'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profCivPaspor">Nomor Paspor</label>
            <input type="text" name="no_paspor" id="profCivPaspor" placeholder="Cth. C1234567" value="<?= htmlspecialchars((string)($profil['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="f full">
            <label for="profCivAlamat">Alamat Domisili / Rumah</label>
            <textarea name="alamat" id="profCivAlamat" rows="2" required><?= htmlspecialchars((string)($profil['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>
        </div>

<<<<<<< Updated upstream
        <div class="sec" style="margin-top:32px;">
          <span class="num">02</span>
          <h3 id="pane-profil-sec2-title">Kontak Darurat / Penanggung Jawab</h3>
          <i class="dash"></i>
        </div>

        <div class="grid">
          <div class="f">
            <label id="lbl-emg-name" for="profEmergencyName">Nama Kontak Darurat</label>
            <input type="text" name="kontak_darurat_nama" id="profEmergencyName" value="<?= htmlspecialchars((string)($profil['kontak_darurat_nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="f">
            <label id="lbl-emg-rel" for="profEmergencyRel">Hubungan</label>
            <input type="text" name="kontak_darurat_hubungan" id="profEmergencyRel" value="<?= htmlspecialchars((string)($profil['kontak_darurat_hubungan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="f full">
            <label id="lbl-emg-phone" for="profEmergencyPhone">Nomor Telepon Darurat</label>
            <input type="tel" name="kontak_darurat_telepon" id="profEmergencyPhone" value="<?= htmlspecialchars((string)($profil['kontak_darurat_telepon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
        </div>

        <div style="margin-top:32px;padding-top:20px;border-top:1px dashed var(--t300);display:flex;justify-content:flex-end;">
=======
        <div class="profile-form-foot">
>>>>>>> Stashed changes
          <button type="submit" class="btn main">
            <span>SIMPAN PERUBAHAN PROFIL</span>
            <svg class="ic"><use href="#i-arrow-r"/></svg>
          </button>
        </div>
      </form>

    <?php else: ?>
      <!-- ================= BAGIAN 3: PROFIL MAHASISWA LUAR / EKSTERNAL ================= -->
      <div class="sec">
        <h3 id="pane-profil-sec-title">External Guest &amp; Student Information</h3>
        <i class="dash"></i>
      </div>

      <form id="form-profile-main" action="index.php" method="POST">
        <input type="hidden" name="role" id="profActiveRoleInput" value="eksternal">

        <div id="form-fields-eksternal" class="grid role-form-section">
          <div class="f">
            <div class="lrow">
              <label for="profExtPaspor">Passport Number / ID Resmi</label>
            </div>
            <input type="text" name="no_paspor" id="profExtPaspor" value="<?= htmlspecialchars((string)($profil['no_paspor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly style="background:#F2FBFB;font-weight:700;">
          </div>

          <div class="f">
            <label for="profExtNama">Full Name (as in Passport)</label>
            <input type="text" name="full_name" id="profExtNama" value="<?= htmlspecialchars((string)($profil['full_name'] ?? $profil['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profExtNegara">Country of Origin (Negara Asal)</label>
            <input type="text" name="country_origin" id="profExtNegara" value="<?= htmlspecialchars((string)($profil['country_origin'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profExtNationality">Nationality (Kewarganegaraan)</label>
            <input type="text" name="nationality" id="profExtNationality" value="<?= htmlspecialchars((string)($profil['nationality'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profExtInstansi">Home Institution / University (Asal Instansi)</label>
            <input type="text" name="home_institution" id="profExtInstansi" value="<?= htmlspecialchars((string)($profil['home_institution'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f">
            <label for="profExtEmail">Active Email Address</label>
            <input type="email" name="email" id="profExtEmail" value="<?= htmlspecialchars((string)($profil['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="f full">
            <label for="profExtPhone">Contact Number (Phone with Country Code)</label>
            <input type="tel" name="phone_number" id="profExtPhone" value="<?= htmlspecialchars((string)($profil['phone_number'] ?? $profil['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
        </div>

<<<<<<< Updated upstream
        <div class="sec" style="margin-top:32px;">
          <span class="num">02</span>
          <h3 id="pane-profil-sec2-title">Emergency Contact / Home Coordinator</h3>
          <i class="dash"></i>
        </div>

        <div class="grid">
          <div class="f">
            <label id="lbl-emg-name" for="profEmergencyName">Emergency Contact Name</label>
            <input type="text" name="kontak_darurat_nama" id="profEmergencyName" value="<?= htmlspecialchars((string)($profil['kontak_darurat_nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="f">
            <label id="lbl-emg-rel" for="profEmergencyRel">Relationship / Position</label>
            <input type="text" name="kontak_darurat_hubungan" id="profEmergencyRel" value="<?= htmlspecialchars((string)($profil['kontak_darurat_hubungan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="f full">
            <label id="lbl-emg-phone" for="profEmergencyPhone">Emergency Phone Number</label>
            <input type="tel" name="kontak_darurat_telepon" id="profEmergencyPhone" value="<?= htmlspecialchars((string)($profil['kontak_darurat_telepon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
        </div>

        <div style="margin-top:32px;padding-top:20px;border-top:1px dashed var(--t300);display:flex;justify-content:flex-end;">
=======
        <div class="profile-form-foot">
>>>>>>> Stashed changes
          <button type="submit" class="btn main">
            <span>SIMPAN PERUBAHAN PROFIL</span>
            <svg class="ic"><use href="#i-arrow-r"/></svg>
          </button>
        </div>
      </form>
    <?php endif; ?>

  </div>
</section>

<?php
/**
 * ============================================================================
 * LAYOUT FOOTER & LOGIKA JAVASCRIPT PANEL ADMIN (includes/admin-footer.php)
 * ============================================================================
 * File ini menutup halaman dashboard administrator dan menyediakan seluruh
 * fungsi interaktif JavaScript khusus untuk petugas KUI PNJ:
 * 1. `switchTab(key)`          : Berpindah antar menu admin.
 * 2. `toggleDrawer(open)`      : Membuka/menutup panel menu akun admin di sisi kanan.
 * 3. `openCheckModal(...)`     : Memunculkan pop-up pemeriksaan berkas pemohon beserta datanya.
 * 4. `initGallery()`           : Menggerakkan slider foto kegiatan di beranda admin.
<<<<<<< Updated upstream
 * 5. `filterUser(role)`        : Menyaring baris tabel Data Akun berdasarkan role (Mahasiswa/Sivitas/Eksternal).
 * 6. `handleFaqSubmit(e)`      : Menambahkan item pertanyaan & jawaban baru ke daftar FAQ secara dinamis.
 * 7. `toggleAmbil(btn)`        : Mengubah status pengambilan surat fisik di menu Loket.
=======
 * 5. `filterUser(role)`        : Menyaring baris tabel Data Akun berdasarkan role (page-admin/akun.php).
 * 6. `filterTiket` & `balasTiketEmail` : Menyaring tiket bantuan & membuka balasan email langsung sambil
 *                                memperbarui status ke process/admin-ticket.php (page-admin/ticketing.php).
>>>>>>> Stashed changes
 * 8. `setAdminLang(l)`         : Mengubah bahasa antarmuka panel admin secara penuh (ID <-> EN).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$prefix = $prefix ?? '../';
?>
</main>
<!-- ============ TOAST CONTAINER ============ -->
<div class="toasts" id="toasts"></div>

<!-- ============ FOOTER ============ -->
<footer>
  <span id="admin-footer-text"><b>I/O Service</b> — Kantor Urusan Internasional Politeknik Negeri Jakarta &copy; 2026.</span>
</footer>

<!-- ============ JAVASCRIPT LOGIC ============ -->
<script>
window.APP_PREFIX = <?= json_encode($prefix) ?>;

let adminLang = 'id';
try {
  adminLang = localStorage.getItem('io_lang') || 'id';
} catch (e) {}

const ADMIN_I18N = {
  // === NAVBAR & DRAWER ===
  'Beranda': 'Home',
  'Outbound': 'Outbound',
  'Inbound': 'Inbound',
  'PDLN': 'PDLN',
  'Data Akun': 'User Accounts',
<<<<<<< Updated upstream
  'FAQ': 'FAQ',
=======
  'Ticket': 'Ticket',
>>>>>>> Stashed changes
  'Loket': 'Counter',
  'Akun Admin KUI': 'KUI Admin Account',
  '<i>01</i> Dashboard Utama': '<i>01</i> Main Dashboard',
  '<i>02</i> Pengajuan Outbound <span class="badge">5</span>': '<i>02</i> Outbound Requests <span class="badge">5</span>',
  '<i>03</i> Pengajuan Inbound <span class="badge">3</span>': '<i>03</i> Inbound Requests <span class="badge">3</span>',
  '<i>04</i> Pengajuan PDLN <span class="badge">2</span>': '<i>04</i> PDLN Requests <span class="badge">2</span>',
  '<i>05</i> Data Akun Pengguna': '<i>05</i> User Account Data',
<<<<<<< Updated upstream
  '<i>06</i> Kelola FAQ': '<i>06</i> Manage FAQ',
  '<i>07</i> Loket Pengambilan <span class="badge">4</span>': '<i>07</i> Document Pickup Counter <span class="badge">4</span>',
  '<i>08</i> Profil Admin KUI': '<i>08</i> KUI Admin Profile',
  '<i>09</i> Notifikasi & Broadcast <span class="badge">3</span>': '<i>09</i> Notifications & Broadcast <span class="badge">3</span>',
  '<i>09</i> Notifikasi &amp; Broadcast <span class="badge">3</span>': '<i>09</i> Notifications &amp; Broadcast <span class="badge">3</span>',
=======
  '<i>06</i> Ticket': '<i>06</i> Ticket',
  '<i>07</i> Profil Admin KUI': '<i>07</i> KUI Admin Profile',
  '<i>08</i> Notifikasi & Broadcast <span class="badge">3</span>': '<i>08</i> Notifications & Broadcast <span class="badge">3</span>',
  '<i>08</i> Notifikasi &amp; Broadcast <span class="badge">3</span>': '<i>08</i> Notifications &amp; Broadcast <span class="badge">3</span>',
>>>>>>> Stashed changes
  'LOGOUT': 'LOGOUT',
  '<b>I/O Service</b> — Kantor Urusan Internasional Politeknik Negeri Jakarta © 2026.': '<b>I/O Service</b> — International Office of Politeknik Negeri Jakarta © 2026.',
  '<b>I/O Service</b> — Kantor Urusan Internasional Politeknik Negeri Jakarta &copy; 2026.': '<b>I/O Service</b> — International Office of Politeknik Negeri Jakarta &copy; 2026.',
  'Paspor:': 'Passport:',
  'NIM: 2507411004 (TIK)': 'NIM: 2507411004 (ICT)',

  // === 1. DASHBOARD ADMIN ===
  'Satu pintu untuk urusan perjalanan dan kunjungan lintas negara civitas Politeknik Negeri Jakarta. Ajukan, pantau, dan ambil dokumen tanpa antre.': 'One door for international travel and visits of the Politeknik Negeri Jakarta community. Apply, track, and collect documents without queuing.',
  'MENU ADMIN': 'ADMIN MENU',
  'Grand Opening': 'Grand Opening',
  'Pembukaan program kerja sama dengan mitra internasional.': 'Opening of a cooperation program with international partners.',
  'Summer Camp': 'Summer Camp',
  'Pertukaran pelajar dalam program Green Summer Camp 2026.': 'Student exchange in the Green Summer Camp 2026 program.',
  'Future Tech Seminar': 'Future Tech Seminar',
  'Seminar teknologi masa depan dengan berbagai tamu luar dan dalam negeri.': 'A future technology seminar with guests from Indonesia and abroad.',
  'International Students': 'International Students',
  'Kerja sama dengan perguruan tinggi global rumpun TIK.': 'Cooperation with global universities in the computing (ICT) cluster.',
  'Space Exhibition': 'Space Exhibition',
  'Pameran dan klub penelitian luar angkasa global.': 'Exhibition and club for global space research.',
  'Layanan': 'Services',
  '5 Baru': '5 New',
  '3 Baru': '3 New',
  '2 Baru': '2 New',
  'Civitas PNJ mengurus dokumen yang butuh izin negara: paspor, visa, dan surat izin keluar negeri.': 'PNJ community members process documents that need state permission: passports, visas, and exit permits.',
  'CEK OUTBOUND': 'CHECK OUTBOUND',
  'Pihak eksternal dan luar negeri mengajukan kunjungan, kolaborasi, atau kegiatan di PNJ.': 'External and international parties apply for visits, collaboration, or activities at PNJ.',
  'CEK INBOUND': 'CHECK INBOUND',
  'Pengajuan Perjalanan Dinas Luar Negeri untuk seminar, studi banding, pelatihan, dan riset.': 'Overseas official travel requests for seminars, benchmarking, training, and research.',
  'CEK PDLN': 'CHECK PDLN',
  'Total Pengajuan Masuk': 'Total Incoming Requests',
  'Semester berjalan': 'Current semester',
  'Perlu Dicek Admin': 'Needs Admin Review',
  'Menunggu verifikasi berkas': 'Awaiting document verification',
  'Surat Selesai & Siap Diambil': 'Completed & Ready for Pickup',
  'Surat Selesai &amp; Siap Diambil': 'Completed &amp; Ready for Pickup',
  'Tersedia PDF & fisik di loket': 'PDF & physical copy available at counter',
  'Tersedia PDF &amp; fisik di loket': 'PDF &amp; physical copy available at counter',
  'Status Pengajuan': 'Application Status',
  'BERKAS': 'FILES',
  'Selesai / Terbit': 'Completed / Issued',
  'Sedang Dicek': 'Under Review',
  'Proses TTD': 'Signing Process',
  'Perlu Revisi': 'Needs Revision',
  'Rincian per Layanan & Akun': 'Breakdown by Service & Account',
  'Rincian per Layanan &amp; Akun': 'Breakdown by Service &amp; Account',
  'Outbound (Paspor/Visa/Izin)': 'Outbound (Passport/Visa/Permit)',
  'Inbound (Tamu & Delegasi)': 'Inbound (Guests & Delegations)',
  'Inbound (Tamu &amp; Delegasi)': 'Inbound (Guests &amp; Delegations)',
  'PDLN (Dosen & Tendik)': 'PDLN (Lecturers & Staff)',
  'PDLN (Dosen &amp; Tendik)': 'PDLN (Lecturers &amp; Staff)',
  'Terdaftar di Database:': 'Registered in Database:',
  'Mahasiswa PNJ:': 'PNJ Students:',
  '180 Akun': '180 Accounts',
  'Sivitas Dosen/Tendik:': 'Lecturers/Staff:',
  '42 Akun': '42 Accounts',
  'Pihak Eksternal/Luar:': 'External Parties:',
  '26 Akun': '26 Accounts',
  'Pengajuan Terbaru': 'Latest Submissions',
  '<svg width="15" height="15"><use href="#i-hourglass"></use></svg> Menunggu Dicek': '<svg width="15" height="15"><use href="#i-hourglass"></use></svg> Awaiting Review',
  '<svg width="15" height="15"><use href="#i-hourglass"/></svg> Menunggu Dicek': '<svg width="15" height="15"><use href="#i-hourglass"/></svg> Awaiting Review',
  '5 Berkas': '5 Files',
  'Segera periksa kelengkapan lampiran pemohon': 'Immediately check the completeness of applicant attachments',
  '● BARU MASUK': '● NEWLY SUBMITTED',
  '<svg width="15" height="15"><use href="#i-globe"></use></svg> Rekomendasi Paspor & Visa • Malaysia': '<svg width="15" height="15"><use href="#i-globe"></use></svg> Passport & Visa Recommendation • Malaysia',
  '<svg width="15" height="15"><use href="#i-globe"></use></svg> Rekomendasi Paspor &amp; Visa • Malaysia': '<svg width="15" height="15"><use href="#i-globe"></use></svg> Passport &amp; Visa Recommendation • Malaysia',
  '<svg width="15" height="15"><use href="#i-globe"/></svg> Rekomendasi Paspor &amp; Visa • Malaysia': '<svg width="15" height="15"><use href="#i-globe"/></svg> Passport &amp; Visa Recommendation • Malaysia',
  'Periksa Sekarang →': 'Review Now →',
  'Periksa Sekarang &rarr;': 'Review Now &rarr;',
  'Loket Pengambilan Surat Fisik': 'Physical Document Pickup Counter',
  '4 Surat selesai siap diambil pemohon': '4 completed letters ready for applicant pickup',
  'Buka →': 'Open →',
  'Buka &rarr;': 'Open &rarr;',
  'Pertanyaan Umum': 'Frequently Asked Questions',
  'Siapa saja yang dapat mengajukan?': 'Who can submit an application?',
  'Civitas PNJ (dosen, tenaga kependidikan, mahasiswa) untuk Outbound dan PDLN. Pihak eksternal atau luar negeri mengajukan lewat Inbound.': 'PNJ lecturers, staff, and students can apply for Outbound and PDLN. External or international applicants can apply through Inbound.',
  'Berapa lama proses verifikasi?': 'How long does verification take?',
  'Verifikasi awal umumnya 3–5 hari kerja setelah seluruh dokumen dinyatakan lengkap.': 'Initial verification usually takes 3–5 business days after all documents are complete.',
  'Format dokumen apa yang diterima?': 'What document formats are accepted?',
  'PDF, JPG, atau PNG dengan ukuran maksimal 5 MB per berkas.': 'PDF, JPG, or PNG files up to 5 MB each.',
  'Apakah pengajuan bisa diubah setelah dikirim?': 'Can an application be changed after submission?',
  'Tidak. Pengajuan yang sudah dikirim tidak dapat diubah. Jika ada kesalahan setelah submit, hubungi admin atau helpdesk lewat form tiket di halaman ini untuk meminta pembatalan, lalu buat pengajuan baru dengan data yang benar.': 'No. Submitted applications cannot be changed. If you find an error, contact the admin or helpdesk through the ticket form to request cancellation, then submit a new application with the correct details.',
  'Bagaimana jika pesertanya lebih dari satu?': 'What if there is more than one participant?',
  'Pilih Ya pada pertanyaan peserta lainnya, lalu tambahkan data setiap peserta. Maksimal 10 orang per pengajuan.': 'Select Yes when asked about additional participants, then add each participant. A maximum of 10 people can be included per application.',
  'Tiket Pertanyaan Terbaru': 'Recent Question Tickets',
  'tiket belum dibalas': 'unanswered tickets',
  'Belum ada tiket pertanyaan yang masuk.': 'No question tickets have arrived.',
  'Kelola Tiket Pertanyaan': 'Manage Question Tickets',

  // === 2. TAB OUTBOUND ===
  'Data<em>Outbound</em>': 'Outbound<em>Data</em>',
  'Daftar civitas PNJ yang mengurus paspor, visa, dan surat izin keluar negeri.': 'List of PNJ community members processing passports, visas, and overseas exit permits.',
  'Semua (5)': 'All (5)',
  'Paspor': 'Passport',
  'Visa': 'Visa',
  'Surat Izin LN': 'Overseas Exit Permit',
  'Daftar Pengajuan Outbound Masuk': 'Incoming Outbound Requests List',
  'Nama & NIM': 'Name & Student ID (NIM)',
  'Nama &amp; NIM': 'Name &amp; Student ID (NIM)',
  'Jurusan / Prodi': 'Department / Study Program',
  'Keperluan Dokumen': 'Document Purpose',
  'Negara Tujuan': 'Destination Country',
  'Status': 'Status',
  'Aksi': 'Action',
  'TIK / D4 Teknik Informatika': 'ICT / D4 Informatics Engineering',
  'Rekomendasi Paspor & Visa Exchange': 'Exchange Passport & Visa Recommendation',
  'Rekomendasi Paspor &amp; Visa Exchange': 'Exchange Passport &amp; Visa Recommendation',
  'Malaysia': 'Malaysia',
  'Periksa': 'Review',
  'Surat Izin Keluar Negeri (Lomba)': 'Overseas Exit Permit (Competition)',
  'Singapura': 'Singapore',
  'Perlu Perbaikan': 'Needs Revision',
  'Pengantar Visa Studi': 'Study Visa Cover Letter',
  'Korea Selatan': 'South Korea',
  'Siap Diambil ✓': 'Ready for Pickup ✓',
  'Detail': 'Details',

  // === 3. TAB INBOUND ===
  'Data<em>Inbound</em>': 'Inbound<em>Data</em>',
  'Pengajuan pihak eksternal dan luar negeri untuk kunjungan, kolaborasi, atau kegiatan di PNJ.': 'Applications from external and international parties for visits, collaboration, or activities at PNJ.',
  'Semua (3)': 'All (3)',
  'Tamu Akademik': 'Academic Guests',
  'Mitra Industri': 'Industry Partners',
  'Daftar Tamu & Mitra Inbound': 'Inbound Guests & Partners List',
  'Daftar Tamu &amp; Mitra Inbound': 'Inbound Guests &amp; Partners List',
  'Nama Tamu & Paspor': 'Guest Name & Passport',
  'Nama Tamu &amp; Paspor': 'Guest Name &amp; Passport',
  'Institusi & Asal Negara': 'Institution & Country of Origin',
  'Institusi &amp; Asal Negara': 'Institution &amp; Country of Origin',
  'Agenda di PNJ': 'Agenda at PNJ',
  'Jadwal Kunjungan': 'Visit Schedule',
  'Paspor: TK8891201': 'Passport: TK8891201',
  'NIT Gunma College (Jepang)': 'NIT Gunma College (Japan)',
  'Kunjungan Riset Lab TIK': 'ICT Lab Research Visit',
  '01 Des 2026': '01 Dec 2026',
  'Baru Masuk': 'Newly Submitted',
  'Paspor: US4410982': 'Passport: US4410982',
  'University of Melbourne (Australia)': 'University of Melbourne (Australia)',
  'Guest Lecture Energi Terbarukan': 'Renewable Energy Guest Lecture',
  '15 Jan 2027': '15 Jan 2027',
  'Disetujui ✓': 'Approved ✓',

  // === 4. TAB PDLN ===
  'Data<em>PDLN</em>': 'PDLN<em>Data</em>',
  'Pengajuan Perjalanan Dinas Luar Negeri dosen & tendik untuk seminar, studi banding, dan riset.': 'Overseas Official Travel requests by lecturers & staff for seminars, benchmarking, and research.',
  'Pengajuan Perjalanan Dinas Luar Negeri dosen &amp; tendik untuk seminar, studi banding, dan riset.': 'Overseas Official Travel requests by lecturers &amp; staff for seminars, benchmarking, and research.',
  'Semua (2)': 'All (2)',
  'Seminar': 'Seminar',
  'Riset & Workshop': 'Research & Workshop',
  'Riset &amp; Workshop': 'Research &amp; Workshop',
  'Daftar Pengajuan & Laporan PDLN': 'PDLN Requests & Reports List',
  'Daftar Pengajuan &amp; Laporan PDLN': 'PDLN Requests &amp; Reports List',
  'Nama Dosen / Tendik & NIP': 'Lecturer / Staff Name & Employee ID (NIP)',
  'Nama Dosen / Tendik &amp; NIP': 'Lecturer / Staff Name &amp; Employee ID (NIP)',
  'Unit Kerja': 'Work Unit',
  'Kegiatan PDLN': 'PDLN Activity',
  'Jurusan Teknik Elektro': 'Department of Electrical Engineering',
  'Seminar Internasional IEEE': 'IEEE International Seminar',
  'Jerman': 'Germany',
  'Jurusan Teknik Mesin': 'Department of Mechanical Engineering',
  'Workshop Green Hydrogen Technology': 'Green Hydrogen Technology Workshop',
  'Jepang': 'Japan',
  'SP Setneg Terbit ✓': 'Setneg Approval Issued ✓',

  // === 5. TAB DATA AKUN ===
  'Data<em>Akun Pengguna</em>': 'User<em>Accounts Data</em>',
  'Daftar pengguna berdasarkan 3 jenis profil: Mahasiswa PNJ, Sivitas (Dosen/Tendik), dan Pihak Eksternal.': 'List of users across 3 profile categories: PNJ Students, Community (Lecturers/Staff), and External Parties.',
  'Semua': 'All',
  'Mahasiswa PNJ': 'PNJ Student',
  'Sivitas (NIP)': 'Community (NIP)',
  'Eksternal': 'External',
  'Tabel Pengguna Terdaftar': 'Registered Users Table',
  'Nama Lengkap & Email': 'Full Name & Email',
  'Nama Lengkap &amp; Email': 'Full Name &amp; Email',
  'Kategori Profil': 'Profile Category',
  'Identitas Resmi (NIM / NIP / Paspor)': 'Official ID (NIM / NIP / Passport)',
  'Jurusan / Unit / Instansi': 'Department / Unit / Institution',
  'Sivitas PNJ': 'PNJ Community',
  'Teknik Informatika & Komputer': 'Informatics & Computer Engineering',
  'Teknik Informatika &amp; Komputer': 'Informatics &amp; Computer Engineering',
  'Paspor: TK8891201 (Jepang)': 'Passport: TK8891201 (Japan)',

<<<<<<< Updated upstream
  // === 6. TAB FAQ ===
  'Kelola<em>FAQ & Template</em>': 'Manage<em>FAQ & Templates</em>',
  'Kelola<em>FAQ &amp; Template</em>': 'Manage<em>FAQ &amp; Templates</em>',
  'Kelola daftar tanya jawab yang tampil pada halaman landing page user.': 'Manage the list of questions and answers displayed on the user landing page.',
  'Daftar FAQ Tampil di Beranda': 'FAQs Displayed on Home Page',
  '<b style="color:var(--t500);margin-right:8px">01</b> Bagaimana cara mengajukan dokumen Outbound?': '<b style="color:var(--t500);margin-right:8px">01</b> How do I apply for Outbound documents?',
  'Hapus': 'Delete',
  'Masuk ke akun Anda, lengkapi profil, lalu pilih menu Outbound dan unggah dokumen syarat dalam format PDF.': 'Sign in to your account, complete your profile, then select the Outbound menu and upload the required documents in PDF format.',
  '<b style="color:var(--t500);margin-right:8px">02</b> Berapa lama proses verifikasi berkas di KUI?': '<b style="color:var(--t500);margin-right:8px">02</b> How long does document verification take at KUI?',
  'Verifikasi memakan waktu 3–5 hari kerja. Anda akan mendapat notifikasi saat surat siap diambil di loket.': 'Verification takes 3–5 working days. You will receive a notification when your letter is ready for pickup at the counter.',
  'Tambah FAQ Baru': 'Add New FAQ',
  'Pertanyaan yang ditambahkan akan langsung tersimpan dan aktif.': 'Added questions will be saved and activated immediately.',
  'Kategori Layanan': 'Service Category',
  'Umum & Akun': 'General & Account',
  'Umum &amp; Akun': 'General &amp; Account',
  'Pertanyaan': 'Question',
  'Jawaban Lengkap': 'Full Answer',
  'Simpan FAQ Baru': 'Save New FAQ',

  // === 7. TAB LOKET ===
  'Loket<em>Pengambilan Dokumen</em>': 'Document<em>Pickup Counter</em>',
  'Manajemen pengambilan dokumen fisik yang telah dicetak, ditandatangani, dan siap diambil di loket KUI.': 'Management of physical documents that have been printed, signed, and are ready for pickup at the KUI counter.',
  'Siap Diambil': 'Ready for Pickup',
  'Sudah Diambil': 'Picked Up',
  'Daftar Dokumen Fisik di Meja Loket': 'Physical Documents at the Counter Desk',
  'Nama Pemohon': 'Applicant Name',
  'Surat yang Selesai': 'Completed Document',
  'Status Ambil Fisik': 'Physical Pickup Status',
  'Aksi Petugas Loket': 'Counter Staff Action',
  'Surat Pengantar Visa Studi (Korea Selatan)': 'Study Visa Cover Letter (South Korea)',
  'Belum Diambil': 'Not Picked Up',
  'Tandai Sudah Diambil': 'Mark as Picked Up',
  'Surat Tugas & Izin Setneg PDLN Jerman': 'Assignment Letter & Setneg Permit for Germany PDLN',
  'Surat Tugas &amp; Izin Setneg PDLN Jerman': 'Assignment Letter &amp; Setneg Permit for Germany PDLN',
  'Sudah Diambil ✓': 'Picked Up ✓',
  'Batal Ambil': 'Undo Pickup',
=======
  // === 6. TAB TICKET ===
  'Tiket<em>Pertanyaan</em>': 'Question<em>Tickets</em>',
  'Daftar pertanyaan dari halaman FAQ pengguna untuk dijawab langsung melalui email.': 'List of questions from the user FAQ page to be answered directly via email.',
  'Daftar Pertanyaan Masuk': 'Incoming Questions List',
  'Tiket': 'Ticket',
  'Pengirim': 'Sender',
  'Topik & Pertanyaan': 'Topic & Question',
  'Topik &amp; Pertanyaan': 'Topic &amp; Question',
  'Belum Dibalas': 'Unanswered',
  'Sudah Dibalas': 'Answered',
  'Kirim Jawaban': 'Send Reply',
>>>>>>> Stashed changes

  // === 8. TAB PROFIL ADMIN ===
  'Profil Admin': 'Admin Profile',
  'Profil<em>Petugas KUI</em>': 'KUI<em>Staff Profile</em>',
  'Informasi akun pengelola, identitas resmi petugas, jam layanan loket, serta hak akses sistem.': 'Administrator account information, official staff identity, counter service hours, and system access rights.',
  'Administrator Utama KUI': 'KUI Lead Administrator',
  'Status: Aktif': 'Status: Active',
  'NIP Petugas': 'Staff Employee ID (NIP)',
  'Email Resmi': 'Official Email',
  'Kantor Layanan': 'Service Office',
  'Gedung Q Lt. 1, PNJ Depok': 'Building Q 1st Floor, PNJ Depok',
  'Jam Operasional Loket': 'Counter Operating Hours',
  'Senin – Jumat (08.00 – 15.30 WIB)': 'Monday – Friday (08:00 – 15:30 WIB)',
  'Perbarui Informasi Profil': 'Update Profile Information',
  'Nama Lengkap Petugas': 'Staff Full Name',
  'NIP / Nomor Pegawai': 'Employee ID (NIP)',
  'Email Kontak Petugas': 'Staff Contact Email',
  'No. WhatsApp Layanan Loket': 'Counter Service WhatsApp No.',
  'Simpan Perubahan Profil': 'Save Profile Changes',
  'Wewenang & Hak Akses Administrator': 'Administrator Authority & Access Rights',
  'Wewenang &amp; Hak Akses Administrator': 'Administrator Authority &amp; Access Rights',
  'Verifikasi berkas persyaratan <b>Outbound</b> mahasiswa & civitas.': 'Verify <b>Outbound</b> requirement documents for students & community.',
  'Verifikasi berkas persyaratan <b>Outbound</b> mahasiswa &amp; civitas.': 'Verify <b>Outbound</b> requirement documents for students &amp; community.',
  'Validasi data paspor tamu & mitra kerjasama <b>Inbound</b>.': 'Validate passport data for <b>Inbound</b> guests & cooperation partners.',
  'Validasi data paspor tamu &amp; mitra kerjasama <b>Inbound</b>.': 'Validate passport data for <b>Inbound</b> guests &amp; cooperation partners.',
  'Pemeriksaan berkas izin Setneg & rekomendasi <b>PDLN</b> dosen/tendik.': 'Inspect Setneg permit files & <b>PDLN</b> recommendations for lecturers/staff.',
  'Pemeriksaan berkas izin Setneg &amp; rekomendasi <b>PDLN</b> dosen/tendik.': 'Inspect Setneg permit files &amp; <b>PDLN</b> recommendations for lecturers/staff.',
  'Pengesahan status pengambilan dokumen fisik di meja <b>Loket KUI</b>.': 'Confirm physical document pickup status at the <b>KUI Counter</b> desk.',
  'Kelola daftar tanya-jawab umum (<b>FAQ</b>) pada landing page publik.': 'Manage frequently asked questions (<b>FAQ</b>) on the public landing page.',

  // === 9. TAB NOTIFIKASI ADMIN ===
  'Notifikasi': 'Notifications',
  'Pusat<em>Notifikasi</em>': 'Notification<em>Center</em>',
  'Pemberitahuan aktivitas pengajuan terbaru dari pemohon dan pengiriman broadcast informasi loket.': 'Notifications of the latest application activities from applicants and counter information broadcast delivery.',
  'Tandai Sudah Dibaca': 'Mark as Read',
  'Aktivitas Pengajuan Masuk': 'Incoming Application Activity',
  'Pengajuan Outbound Baru': 'New Outbound Request',
  '10 menit lalu': '10 minutes ago',
  '<b>Asna Qonita</b> mengunggah permohonan Rekomendasi Paspor & Visa ke Malaysia.': '<b>Asna Qonita</b> uploaded a Passport & Visa Recommendation request to Malaysia.',
  '<b>Asna Qonita</b> mengunggah permohonan Rekomendasi Paspor &amp; Visa ke Malaysia.': '<b>Asna Qonita</b> uploaded a Passport &amp; Visa Recommendation request to Malaysia.',
  'Lihat Berkas →': 'View Files →',
  'Lihat Berkas &rarr;': 'View Files &rarr;',
  'Tamu Inbound Terdaftar': 'Inbound Guest Registered',
  '1 jam lalu': '1 hour ago',
  '<b>Kenji Takahashi</b> (NIT Gunma College) mengajukan agenda Kunjungan Riset Lab TIK.': '<b>Kenji Takahashi</b> (NIT Gunma College) submitted an ICT Lab Research Visit agenda.',
  'Cek Agenda →': 'Check Agenda →',
  'Cek Agenda &rarr;': 'Check Agenda &rarr;',
  'Dokumen Fisik Diambil di Loket': 'Physical Document Picked Up at Counter',
  'Hari ini, 09.30': 'Today, 09:30',
  'Surat Tugas & Izin Setneg milik <b>Dr. Ir. Hendra Wijaya</b> telah diserahkan di loket.': 'Assignment Letter & Setneg Permit belonging to <b>Dr. Ir. Hendra Wijaya</b> has been handed over at the counter.',
  'Surat Tugas &amp; Izin Setneg milik <b>Dr. Ir. Hendra Wijaya</b> telah diserahkan di loket.': 'Assignment Letter &amp; Setneg Permit belonging to <b>Dr. Ir. Hendra Wijaya</b> has been handed over at the counter.',
  'Kirim Pengumuman / Broadcast': 'Send Announcement / Broadcast',
  'Pengumuman akan tampil di banner dashboard akun mahasiswa dan sivitas.': 'Announcements will appear on the dashboard banner of student and community accounts.',
  'Target Sasaran': 'Target Audience',
  'Semua Pengguna Terdaftar': 'All Registered Users',
  'Mahasiswa PNJ Saja': 'PNJ Students Only',
  'Sivitas Dosen & Tendik Saja': 'Lecturers & Staff Only',
  'Sivitas Dosen &amp; Tendik Saja': 'Lecturers &amp; Staff Only',
  'Pihak Eksternal Saja': 'External Parties Only',
  'Judul Pengumuman': 'Announcement Title',
  'Isi Pesan Pengumuman': 'Announcement Message Content',
  'Siarkan Pengumuman': 'Broadcast Announcement',

  // === MODAL CHECK BERKAS ===
  'Periksa Pengajuan': 'Review Application',
  'Verifikasi dokumen lampiran dan perbarui tahap proses pemohon.': 'Verify attached documents and update the applicant processing stage.',
  'Nama Pemohon:': 'Applicant Name:',
  'Kategori / Profil:': 'Category / Profile:',
  'Negara Tujuan:': 'Destination Country:',
  'Dokumen yang Diunggah Pemohon:': 'Documents Uploaded by Applicant:',
  'Lihat': 'View',
  'Ubah Status / Alur Pengajuan': 'Update Application Status / Workflow',
  '01. Isi Form (Baru Masuk)': '01. Form Submitted (Newly Received)',
  '02. Verifikasi Berkas (Sedang Dicek)': '02. Document Verification (Under Review)',
  '! Minta Perbaikan Dokumen Pemohon': '! Request Applicant Document Revision',
  '03. Proses Dokumen & Penandatanganan': '03. Document Processing & Signing',
  '03. Proses Dokumen &amp; Penandatanganan': '03. Document Processing &amp; Signing',
  '04. Dokumen Selesai & Siap Diambil di Loket': '04. Document Completed & Ready for Counter Pickup',
  '04. Dokumen Selesai &amp; Siap Diambil di Loket': '04. Document Completed &amp; Ready for Counter Pickup',
  'Unggah Surat Selesai (Format PDF jika ada)': 'Upload Completed Letter (PDF format if available)',
  'Catatan Petugas (Tampil di Notifikasi Akun User)': 'Staff Notes (Displayed in User Account Notifications)',
  'Batal': 'Cancel',
  'Simpan Perubahan': 'Save Changes',

  // === 10. OUTBOUND, INBOUND, PDLN DETAIL & UPLOAD SURAT RESMI ===
  'Daftar civitas PNJ yang mengajukan layanan Outbound beserta hasil dokumen PDF & Word (.docx).': 'List of PNJ community members applying for Outbound services with generated PDF & Word (.docx) documents.',
  'Daftar civitas PNJ yang mengajukan layanan Outbound beserta hasil dokumen PDF &amp; Word (.docx).': 'List of PNJ community members applying for Outbound services with generated PDF &amp; Word (.docx) documents.',
  'Pengajuan pihak eksternal dan luar negeri untuk kunjungan, studi, atau kolaborasi di PNJ.': 'External and international applications for visits, study, or collaboration at PNJ.',
  'Pengajuan Perjalanan Dinas Luar Negeri dosen, tendik, & mahasiswa untuk seminar, studi banding, dan riset.': 'Overseas Official Travel requests by lecturers, staff, & students for seminars, benchmarking, and research.',
  'Pengajuan Perjalanan Dinas Luar Negeri dosen, tendik, &amp; mahasiswa untuk seminar, studi banding, dan riset.': 'Overseas Official Travel requests by lecturers, staff, &amp; students for seminars, benchmarking, and research.',
  'Belum ada data pengajuan Outbound yang masuk di database.': 'No Outbound applications found in the database.',
  'Belum ada data pengajuan Inbound yang masuk di database.': 'No Inbound applications found in the database.',
  'Belum ada pengajuan PDLN yang tercatat di database.': 'No PDLN applications recorded in the database.',
  'Belum ada akun pengguna yang terdaftar di database.': 'No user accounts registered in the database.',
  'Tahap 1 - Baru Masuk': 'Stage 1 - Newly Received',
  'Sedang Diverifikasi KUI': 'Under KUI Verification',
  'Menunggu TTD Pimpinan': 'Awaiting Leadership Signature',
  'Disetujui - Surat Resmi Terbit': 'Approved - Official Letter Issued',
  'Perlu Revisi': 'Revision Required',
  'Pratinjau Dokumen': 'Document Preview',
  'Pratinjau<em>Outbound</em>': 'Outbound<em>Preview</em>',
  'Pratinjau<em>Inbound</em>': 'Inbound<em>Preview</em>',
  '← Kembali ke Daftar': '← Back to List',
  '&larr; Kembali ke Daftar': '&larr; Back to List',
  'Pantau & Unduh Draf Surat Pemohon': 'Monitor & Download Applicant Draft Letter',
  'Pantau &amp; Unduh Draf Surat Pemohon': 'Monitor &amp; Download Applicant Draft Letter',
  'Data formulir pemohon di bawah bersifat baca saja (read-only). Unduh draf PDF/Word untuk ditandatangani, lalu unggah hasil surat resmi ber-TTD pada panel pengesahan.': 'Applicant form data below is read-only. Download the PDF/Word draft for signing, then upload the signed official letter in the approval panel.',
  'Download Draf PDF': 'Download Draft PDF',
  'Preview Draf ↗': 'Preview Draft ↗',
  'Download Word (.docx)': 'Download Word (.docx)',
  'Draf PDF Belum Tersedia': 'Draft PDF Not Available',
  'DOCX Belum Tersedia': 'DOCX Not Available',
  'Data Pemohon Outbound': 'Outbound Applicant Data',
  'Data Pemohon Inbound': 'Inbound Applicant Data',
  'Data Program & Tujuan': 'Program & Destination Data',
  'Data Program &amp; Tujuan': 'Program &amp; Destination Data',
  'Data Program di PNJ': 'Program Data at PNJ',
  'Informasi Tambahan Surat': 'Additional Letter Information',
  'Berkas Lampiran Pemohon': 'Applicant Supporting Attachments',
  'Lihat ↗': 'View ↗',
  'Surat Resmi': 'Official Letter',
  'Draf Awal': 'Initial Draft',
  'Buka PDF Penuh ↗': 'Open Full PDF ↗',
  'Unggah Surat Resmi (Sudah Ditandatangani KUI)': 'Upload Official Letter (Signed by KUI)',
  'File PDF resmi yang diunggah di sini akan langsung muncul dan bisa diunduh oleh pemohon di halaman Riwayat Pengajuan.': 'The official PDF uploaded here will immediately appear and be downloadable on the applicant Application History page.',
  'Surat Resmi Terbit ✓': 'Official Letter Issued ✓',
  'Belum Ada Surat Resmi TTD': 'No Signed Official Letter Yet',
  'Unduh Surat Resmi': 'Download Official Letter',
  'Klik untuk Memilih File Surat Resmi Ber-TTD (PDF)': 'Click to Select Signed Official Letter (PDF)',
  'Format PDF (.pdf) · Ukuran maksimal 10 MB': 'PDF format (.pdf) · Maximum size 10 MB',
  'Status Pengajuan': 'Application Status',
  'Catatan Admin (Opsional)': 'Admin Notes (Optional)',
  'Simpan & Kirim ke Pemohon': 'Save & Send to Applicant',
  'Simpan &amp; Kirim ke Pemohon': 'Save &amp; Send to Applicant',

  // === 11. PDLN ADMIN & DETAIL VERIFIKASI PDLN ===
  'Total Pengajuan PDLN': 'Total PDLN Applications',
  'Tercatat di database PostgreSQL': 'Recorded in PostgreSQL database',
  'Sedang Diproses / Baru': 'In Progress / New',
  'Menunggu verifikasi KUI / Setneg': 'Awaiting KUI / Setneg verification',
  'SP Setneg Terbit / Disetujui': 'Setneg Permit Issued / Approved',
  'Nama Pemohon & NIP / NIM': 'Applicant Name & Employee/Student ID',
  'Nama Pemohon &amp; NIP / NIM': 'Applicant Name &amp; Employee/Student ID',
  'Unit Kerja / Jurusan': 'Work Unit / Department',
  'Paspor / Exit Permit': 'Passport / Exit Permit',
  'Detail Verifikasi PDLN': 'PDLN Verification Details',
  'Verifikasi<em>PDLN</em>': 'PDLN<em>Verification</em>',
  '← Kembali ke Daftar PDLN': '← Back to PDLN List',
  '&larr; Kembali ke Daftar PDLN': '&larr; Back to PDLN List',
  'Identitas Pemohon & Kegiatan PDLN': 'Applicant Identity & PDLN Activity',
  'Identitas Pemohon &amp; Kegiatan PDLN': 'Applicant Identity &amp; PDLN Activity',
  'Nama Pemohon': 'Applicant Name',
  'Kategori Pemohon': 'Applicant Category',
  'Sivitas PNJ (Dosen/Tendik)': 'PNJ Community (Lecturer/Staff)',
  'Nama Kegiatan': 'Activity Name',
  'Jenis Kegiatan': 'Activity Type',
  'Institusi Tujuan': 'Destination Institution',
  'Tanggal Berangkat': 'Departure Date',
  'Tanggal Pulang': 'Return Date',
  'Sumber Dana / Pembiayaan': 'Funding Source',
  'Peserta kegiatan adalah pemohon utama.': 'The activity participant is the primary applicant.',
  '12 Dokumen Persyaratan PDLN': '12 PDLN Requirement Documents',
  'Belum / tidak diunggah': 'Not uploaded',
  'Pengajuan Paspor Dinas / Exit Permit': 'Service Passport / Exit Permit Request',
  'Laporan Kegiatan PDLN': 'PDLN Activity Report',
  'Belum ada laporan kegiatan yang diunggah oleh pemohon.': 'No activity report has been uploaded by the applicant yet.',
  'Verifikasi Tahap PDLN & Unggah SP Setneg Final': 'PDLN Stage Verification & Final SP Setneg Upload',
  'Verifikasi Tahap PDLN &amp; Unggah SP Setneg Final': 'PDLN Stage Verification &amp; Final SP Setneg Upload',
  'Perbarui tahapan progres pengajuan, tentukan kewajiban paspor dinas, atau unggah PDF SP Setneg Final agar langsung tersedia di akun pemohon.': 'Update the application progress stage, set service passport requirement, or upload the Final SP Setneg PDF for the applicant.',
  'SP Setneg Belum Diunggah': 'SP Setneg Not Uploaded Yet',
  'Unduh SP Setneg': 'Download SP Setneg',
  'Klik untuk Memilih File SP Setneg Final (PDF) — Opsional': 'Click to Select Final SP Setneg File (PDF) — Optional',
  'Format PDF (.pdf) · Ukuran maksimal 10 MB · Otomatis set Disetujui (100%)': 'PDF format (.pdf) · Max 10 MB · Automatically sets Approved (100%)',
  'Tahap Status & Progress PDLN': 'PDLN Status Stage & Progress',
  'Tahap Status &amp; Progress PDLN': 'PDLN Status Stage &amp; Progress',
  'Tahap Awal — Baru Diajukan (0%)': 'Initial Stage — Newly Submitted (0%)',
  'Tahap 1 — Verifikasi Dokumen KUI (20%)': 'Stage 1 — KUI Document Verification (20%)',
  'Tahap 2 — Proses Pimpinan PNJ (40%)': 'Stage 2 — PNJ Leadership Processing (40%)',
  'Tahap 3 — Menunggu Setneg (60%)': 'Stage 3 — Awaiting Setneg (60%)',
  'Tahap 4 — Penerbitan Izin (80%)': 'Stage 4 — Permit Issuance (80%)',
  'Selesai — SP Setneg Terbit / Disetujui (100%)': 'Completed — SP Setneg Issued / Approved (100%)',
  'Dikembalikan — Perlu Revisi / Ditolak': 'Returned — Revision Required / Rejected',
  'Wajib Pengurusan Paspor Dinas / Exit Permit?': 'Require Service Passport / Exit Permit?',
  'Tidak': 'No',
  'Ya (Aktifkan Menu Paspor Dinas untuk Pemohon)': 'Yes (Enable Service Passport Menu for Applicant)',
  'Nomor SP Setneg (Opsional)': 'SP Setneg Number (Optional)',
  'Status Pengurusan Paspor Dinas / Exit Permit': 'Service Passport / Exit Permit Status',
  'Catatan Admin KUI (Opsional)': 'KUI Admin Notes (Optional)',
  'Simpan Perubahan PDLN': 'Save PDLN Changes',

  // === 12. PROFIL & NOTIFIKASI ADMIN (DATABASE RIIL) ===
  'Informasi akun administrator yang sedang login, tersambung langsung dengan tabel admin PostgreSQL.': 'Currently logged-in administrator account details, connected directly to the PostgreSQL admin table.',
  'ID Administrator': 'Administrator ID',
  'Aktivitas Terakhir': 'Last Activity',
  'Jabatan KUI': 'KUI Position',
  'Email Login Administrator': 'Administrator Login Email',
  'Kata Sandi Baru (Opsional)': 'New Password (Optional)',
  'Memantau pengajuan & mengunggah surat resmi ber-TTD <b>Outbound</b>.': 'Monitor applications & upload signed <b>Outbound</b> official letters.',
  'Memantau pengajuan &amp; mengunggah surat resmi ber-TTD <b>Outbound</b>.': 'Monitor applications &amp; upload signed <b>Outbound</b> official letters.',
  'Memantau pengajuan & mengunggah surat resmi ber-TTD <b>Inbound</b>.': 'Monitor applications & upload signed <b>Inbound</b> official letters.',
  'Memantau pengajuan &amp; mengunggah surat resmi ber-TTD <b>Inbound</b>.': 'Monitor applications &amp; upload signed <b>Inbound</b> official letters.',
  'Verifikasi 12 berkas persyaratan, SP Setneg, dan Paspor Dinas <b>PDLN</b>.': 'Verify 12 requirement files, SP Setneg, and <b>PDLN</b> Service Passports.',
  'Kelola tiket pertanyaan & siarkan notifikasi pengumuman kepada pengguna.': 'Manage question tickets & broadcast announcement notifications to users.',
  'Kelola tiket pertanyaan &amp; siarkan notifikasi pengumuman kepada pengguna.': 'Manage question tickets &amp; broadcast announcement notifications to users.',
  'Riwayat notifikasi dan pengiriman pengumuman (broadcast) ke akun pengguna dari database PostgreSQL.': 'Notification history and announcement broadcasts sent to user accounts from PostgreSQL.',
  'Riwayat Notifikasi Terkirim': 'Sent Notifications History',
  'Belum ada notifikasi yang tercatat di database. Gunakan formulir di samping untuk menyiarkan pengumuman baru.': 'No notifications recorded in the database yet. Use the form beside to broadcast a new announcement.',
  'Pengumuman akan langsung tersimpan ke tabel notifikasi bagi seluruh akun pengguna sesuai target.': 'Announcements will be saved directly to the notifications table for all targeted user accounts.',
  'Daftar pengguna terdaftar di database berdasarkan 3 jenis profil: Mahasiswa PNJ, Sivitas (Dosen/Tendik), dan Pihak Eksternal.': 'Registered users in the database across 3 profile types: PNJ Students, Community (Lecturers/Staff), and External Parties.',
};

const ADMIN_I18N_PH = {
  'Tuliskan pertanyaan baru...': 'Write a new question...',
  'Tuliskan jawaban penjelasan...': 'Write the detailed answer...',
  'Contoh: Penyesuaian Jam Layanan Loket...': 'e.g. Counter Service Hours Adjustment...',
  'Tuliskan isi pengumuman atau instruksi untuk pemohon...': 'Write the announcement content or instructions for applicants...',
  'Contoh: Berkas telah lengkap. Silakan pantau status pengambilan fisik.': 'e.g. Documents are complete. Please monitor physical pickup status.',
  'Contoh: Surat sudah ditandatangani & siap digunakan oleh pemohon.': 'e.g. Official letter has been signed & is ready for the applicant.',
  'Tuliskan catatan perkembangan atau alasan revisi untuk pemohon...': 'Write progress notes or revision reasons for the applicant...',
  'Kosongkan jika tidak diubah': 'Leave blank to keep current password',
  'Contoh: B-123/Setneg/2026': 'e.g. B-123/Setneg/2026',
};

const ADMIN_I18N_MSG = {
  'Status berkas berhasil diperbarui & notifikasi terkirim!': 'Document status updated & notification sent!',
  'FAQ dihapus': 'FAQ deleted',
  'FAQ baru berhasil ditambahkan!': 'New FAQ added!',
  'Status diubah: Belum Diambil': 'Status changed: Not Picked Up',
  'Dokumen ditandai telah diambil ✓': 'Document marked as picked up ✓',
  'Data profil admin berhasil diperbarui!': 'Admin profile data updated!',
  'Semua notifikasi telah ditandai dibaca': 'All notifications marked as read',
  'Pengumuman berhasil disiarkan ke seluruh akun!': 'Announcement broadcasted to all accounts!',
};

// Normalisasi kamus bahasa admin (ADMIN_I18N_NORM):
// Kenapa kita pakai `.replace(/\s+/g, ' ').trim()`?
// Karena di file HTML kadang ada teks yang terpotong spasi ganda atau baris baru (enter).
// Kode regex `/\s+/g` menyatukan semua spasi ganda/enter menjadi 1 spasi tunggal supaya pencocokan
// kata Bahasa Indonesia ke Bahasa Inggris tetap berhasil 100% walaupun di HTML-nya ada spasi/enter!
const ADMIN_I18N_NORM = {};
Object.keys(ADMIN_I18N).forEach(k => {
  ADMIN_I18N_NORM[k.replace(/\s+/g, ' ').trim()] = ADMIN_I18N[k];
});

// Fungsi penerap bahasa di seluruh halaman Admin (applyAdminLang):
// Saat pertama kali dijalankan, teks asli Bahasa Indonesia disimpan ke `el.dataset.autoId` sebagai cadangan.
// Kalau admin pilih tombol "EN", isi elemen diganti ke Bahasa Inggris; kalau pilih "ID", dikembalikan ke `el.dataset.autoId`.
function translateAdminDynamic(raw) {
  if (!raw) return null;
  let m;
  if ((m = raw.match(/^Semua \((\d+)\)$/))) return `All (${m[1]})`;
  if ((m = raw.match(/^Paspor \((\d+)\)$/))) return `Passport (${m[1]})`;
  if ((m = raw.match(/^Lainnya \((\d+)\)$/))) return `Others (${m[1]})`;
  if ((m = raw.match(/^Studi \/ Akademik \((\d+)\)$/))) return `Study / Academic (${m[1]})`;
  if ((m = raw.match(/^Mitra \/ Lainnya \((\d+)\)$/))) return `Partners / Others (${m[1]})`;
  if ((m = raw.match(/^Riset (?:&|&amp;) Workshop \((\d+)\)$/))) return `Research & Workshop (${m[1]})`;
  if ((m = raw.match(/^Mahasiswa PNJ \((\d+)\)$/))) return `PNJ Students (${m[1]})`;
  if ((m = raw.match(/^Sivitas \((\d+)\)$/))) return `Community (${m[1]})`;
  if ((m = raw.match(/^Eksternal \((\d+)\)$/))) return `External (${m[1]})`;
  if ((m = raw.match(/^(\d+) data ditampilkan$/))) return `${m[1]} records shown`;
  if ((m = raw.match(/^(\d+) akun tercatat$/))) return `${m[1]} accounts registered`;
  if ((m = raw.match(/^(\d+) Belum Dibaca$/))) return `${m[1]} Unread`;
  if ((m = raw.match(/^Wajib: (Ya|Tidak)$/))) return `Required: ${m[1] === 'Ya' ? 'Yes' : 'No'}`;
  if ((m = raw.match(/^Daftar Peserta Kegiatan \((\d+)\)$/))) return `Activity Participants List (${m[1]})`;
  if ((m = raw.match(/^Laporan masuk: (\d+) berkas$/))) return `Reports received: ${m[1]} files`;
  if ((m = raw.match(/^<i>02<\/i> Pengajuan Outbound (<span class="badge">.*<\/span>)$/))) return `<i>02</i> Outbound Requests ${m[1]}`;
  if ((m = raw.match(/^<i>03<\/i> Pengajuan Inbound (<span class="badge">.*<\/span>)$/))) return `<i>03</i> Inbound Requests ${m[1]}`;
  if ((m = raw.match(/^<i>04<\/i> Pengajuan PDLN (<span class="badge">.*<\/span>)$/))) return `<i>04</i> PDLN Requests ${m[1]}`;
  if ((m = raw.match(/^<i>08<\/i> Notifikasi (?:&|&amp;) Broadcast (<span class="badge">.*<\/span>)$/))) return `<i>08</i> Notifications &amp; Broadcast ${m[1]}`;
  return null;
}

function applyAdminLang(root = document) {
  const selectors = 'h1, h2, h3, h4, p, label, span, b, small, option, summary, th, td, a, button, li';
  root.querySelectorAll(selectors).forEach(el => {
    if (el.dataset.autoId !== undefined) {
      if (adminLang === 'en') {
        const mapped = ADMIN_I18N_NORM[el.dataset.autoKey] || translateAdminDynamic(el.dataset.autoKey);
        el.innerHTML = mapped || el.dataset.autoId;
      } else {
        el.innerHTML = el.dataset.autoId;
      }
      return;
    }
    const raw = el.innerHTML.replace(/\s+/g, ' ').trim();
    const mapped = raw ? (ADMIN_I18N_NORM[raw] || translateAdminDynamic(raw)) : null;
    if (mapped) {
      el.dataset.autoId = el.innerHTML;
      el.dataset.autoKey = raw;
      if (adminLang === 'en') el.innerHTML = mapped;
    }
  });

  root.querySelectorAll('input[placeholder], textarea[placeholder]').forEach(el => {
    if (el.dataset.autoPhId === undefined) {
      const ph = (el.getAttribute('placeholder') || '').trim();
      if (ph && ADMIN_I18N_PH[ph]) el.dataset.autoPhId = ph;
    }
    if (el.dataset.autoPhId) {
      el.placeholder = adminLang === 'en' ? ADMIN_I18N_PH[el.dataset.autoPhId] : el.dataset.autoPhId;
    }
  });
}

function setAdminLang(l) {
  adminLang = l;
  try {
    localStorage.setItem('io_lang', l);
  } catch (e) {}
  document.documentElement.lang = l;
  document.querySelectorAll('.lang button[data-lang]').forEach(b => {
    b.classList.toggle('on', b.getAttribute('data-lang') === l);
  });
  applyAdminLang();
}

/**
 * FUNGSI NAVIGASI TAB PANEL ADMIN (switchTab)
 * ----------------------------------------------------------------------------
 * Mendukung perpindahan tab instan maupun navigasi antar file PHP Native di page-admin/.
 */
function switchTab(key) {
  const pageMap = {
    dashboard: 'dashboard.php',
    outbound: 'outbound.php',
    inbound: 'inbound.php',
    pdln: 'pdln.php',
    akun: 'akun.php',
    faq: 'dashboard.php#faq',
    loket: 'ticketing.php',
    ticketing: 'ticketing.php',
    profil: 'profil.php',
    notifikasi: 'notifikasi.php'
  };
  const target = document.getElementById('tab-' + key);
  if (target) {
    document.querySelectorAll('.page').forEach(el => el.classList.remove('active'));
    target.classList.add('active');

<<<<<<< Updated upstream
    ['dashboard', 'outbound', 'inbound', 'pdln', 'akun', 'faq', 'loket', 'profil', 'notifikasi'].forEach(k => {
=======
    ['dashboard', 'outbound', 'inbound', 'pdln', 'akun', 'ticketing', 'loket', 'profil', 'notifikasi'].forEach(k => {
>>>>>>> Stashed changes
      const btn = document.getElementById('nav-' + k);
      if (!btn) return;
      if (k === key) {
        btn.classList.add('active');
      } else {
        btn.classList.remove('active');
      }
    });

    window.scrollTo({ top: 0, behavior: 'smooth' });
    return;
  }
  if (pageMap[key]) {
    window.location.href = pageMap[key];
  }
}

/**
 * FUNGSI BUKA / TUTUP DRAWER MENU SAMPING ADMIN (toggleDrawer)
 */
function toggleDrawer(open) {
  const drawer = document.getElementById('drawer');
  const scrim = document.getElementById('scrim');
  if (!drawer || !scrim) return;
  const isOpen = open !== undefined ? open : !drawer.classList.contains('open');
  drawer.classList.toggle('open', isOpen);
  scrim.classList.toggle('on', isOpen);
  drawer.setAttribute('aria-hidden', !isOpen);
}

/**
 * FUNGSI PEMBUKA MODAL VERIFIKASI BERKAS PEMOHON (openCheckModal)
 */
function openCheckModal(name, role, cat, title, country) {
  const mdlName = document.getElementById('mdl-name');
  const mdlRole = document.getElementById('mdl-role');
  const mdlTitle = document.getElementById('mdl-title');
  const mdlCountry = document.getElementById('mdl-country');
  const modal = document.getElementById('checkModal');
  
  if (mdlName) mdlName.innerText = name;
  if (mdlRole) mdlRole.innerText = adminLang === 'en' ? role.replace('Mahasiswa PNJ', 'PNJ Student').replace('Sivitas Dosen', 'Lecturer').replace('Eksternal', 'External').replace('Jepang', 'Japan') : role;
  if (mdlTitle) mdlTitle.innerText = cat + ' — ' + title;
  if (mdlCountry) mdlCountry.innerText = (adminLang === 'en' && ADMIN_I18N[country]) ? ADMIN_I18N[country] : country;
  if (modal) modal.classList.add('open');
}

// Menutup modal pemeriksaan berkas
function closeCheckModal() {
  const modal = document.getElementById('checkModal');
  if (modal) modal.classList.remove('open');
}

// Menangani penyimpanan hasil verifikasi berkas dari modal dan menampilkan notifikasi toast
function handleCheckModalSubmit(e) {
  e.preventDefault();
  closeCheckModal();
  toast('Status berkas berhasil diperbarui & notifikasi terkirim!');
}

/**
 * SLIDER GALERI OTOMATIS BERANDA ADMIN (initGallery)
 */
(function initGallery() {
  const tr = document.getElementById('galTrack');
  if (!tr) return;
  const slides = tr.querySelectorAll('.slide');
  const n = slides.length;
  const cnt = document.getElementById('galCnt');
  if (!n) return;

  const step = () => slides.length > 1 ? slides[1].offsetLeft - slides[0].offsetLeft : tr.clientWidth;
  const atEnd = () => tr.scrollLeft + tr.clientWidth >= tr.scrollWidth - 6;
  const pad = v => String(v).padStart(2, '0');
  let paused = false;

  function idx() { return Math.min(n - 1, Math.round(tr.scrollLeft / step())); }
  function show() { if (cnt) cnt.textContent = pad(atEnd() ? n : idx() + 1) + ' / ' + pad(n); }
  function to(i) { i = Math.max(0, Math.min(n - 1, i)); tr.scrollTo({ left: i * step(), behavior: 'smooth' }); }
  function next() { if (atEnd()) tr.scrollTo({ left: 0, behavior: 'smooth' }); else to(idx() + 1); }
  function prev() { if (tr.scrollLeft < 6) tr.scrollTo({ left: tr.scrollWidth, behavior: 'smooth' }); else to(idx() - 1); }

  const nextBtn = document.getElementById('galNext');
  const prevBtn = document.getElementById('galPrev');
  if (nextBtn) nextBtn.onclick = next;
  if (prevBtn) prevBtn.onclick = prev;

  tr.addEventListener('scroll', show, { passive: true });
  window.addEventListener('resize', show);
  show();

  slides.forEach(s => s.addEventListener('click', e => {
    const was = s.classList.contains('open');
    slides.forEach(x => x.classList.remove('open'));
    if (!was) s.classList.add('open');
    e.stopPropagation();
  }));

  slides.forEach(s => s.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); s.click(); }
  }));
  document.addEventListener('click', () => slides.forEach(x => x.classList.remove('open')));

  ['mouseenter', 'focusin', 'touchstart'].forEach(ev => tr.addEventListener(ev, () => paused = true, { passive: true }));
  ['mouseleave', 'focusout'].forEach(ev => tr.addEventListener(ev, () => paused = false));
  setInterval(() => {
    const dashTab = document.getElementById('tab-dashboard');
    if (!paused && !document.hidden && dashTab && dashTab.classList.contains('active') && !tr.querySelector('.slide.open')) {
      next();
    }
  }, 4500);
})();

// Membuat pita teks berjalan (ticker) di bawah hero banner beranda admin
(function buildTicker() {
  const words = ['INTERNATIONAL PNJ', 'EXCHANGE', 'COLLABORATION', 'VISITS', 'RESEARCH'];
  const row = words.map(x => `<span>${x}</span>`).join('');
  const tk = document.getElementById('tk');
  if (tk) tk.innerHTML = row.repeat(6);
})();

/**
 * FILTER TABEL DATA AKUN PENGGUNA BERDASARKAN ROLE (filterUser)
 */
function filterUser(role) {
  document.querySelectorAll('.u-row').forEach(row => {
    row.style.display = (role === 'all' || row.dataset.role === role) ? '' : 'none';
  });
  document.querySelectorAll('.filter-user-btn').forEach(btn => {
    if (btn.getAttribute('data-role') === role) {
      btn.className = 'btn main filter-user-btn';
    } else {
      btn.className = 'btn ghost filter-user-btn';
    }
  });
}

/**
<<<<<<< Updated upstream
 * TAMBAH ITEM PERTANYAAN & JAWABAN BARU DI MENU KELOLA FAQ (handleFaqSubmit)
 */
function handleFaqSubmit(e) {
  e.preventDefault();
  const katEl = document.getElementById('faqKat');
  const kat = katEl ? katEl.value : 'Umum';
  const q = document.getElementById('faqQ').value.trim();
  const a = document.getElementById('faqA').value.trim();
  if (!q || !a) return;

  const list = document.getElementById('faqList');
  if (!list) return;
  const count = list.querySelectorAll('.qa').length + 1;
  const pad = String(count).padStart(2, '0');
  const delTxt = adminLang === 'en' ? 'Delete' : 'Hapus';

  const details = document.createElement('details');
  details.className = 'qa';
  details.open = true;
  details.innerHTML = `
    <summary>
      <span><b style="color:var(--t500);margin-right:8px">${pad}</b> [${kat}] ${escapeHtml(q)}</span>
      <button type="button" onclick="this.closest('.qa').remove(); toast('FAQ dihapus', true);" style="background:none;border:none;color:var(--red);font-size:11px;font-weight:700;cursor:pointer;text-transform:uppercase">${delTxt}</button>
    </summary>
    <p>${escapeHtml(a)}</p>
  `;
  list.prepend(details);
  e.target.reset();
  toast('FAQ baru berhasil ditambahkan!');
}

function escapeHtml(str) {
  return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/**
 * TOGGLE STATUS PENGAMBILAN SURAT FISIK DI MENU LOKET (toggleAmbil)
=======
 * FILTER DAFTAR TIKET PERTANYAAN BERDASARKAN STATUS (filterTiket)
>>>>>>> Stashed changes
 */
function toggleAmbil(btn) {
  const row = btn.closest('tr');
  const badge = row.querySelector('.status-ambil');
  if (badge.dataset.status === 'done') {
    badge.className = 'st g-proses status-ambil';
    badge.dataset.autoId = 'Belum Diambil';
    badge.dataset.autoKey = 'Belum Diambil';
    badge.textContent = adminLang === 'en' ? 'Not Picked Up' : 'Belum Diambil';
    badge.dataset.status = 'pending';
    btn.className = 'btn main';
    btn.dataset.autoId = 'Tandai Sudah Diambil';
    btn.dataset.autoKey = 'Tandai Sudah Diambil';
    btn.textContent = adminLang === 'en' ? 'Mark as Picked Up' : 'Tandai Sudah Diambil';
    toast('Status diubah: Belum Diambil', true);
  } else {
    badge.className = 'st g-disetujui status-ambil';
    badge.dataset.autoId = 'Sudah Diambil ✓';
    badge.dataset.autoKey = 'Sudah Diambil ✓';
    badge.textContent = adminLang === 'en' ? 'Picked Up ✓' : 'Sudah Diambil ✓';
    badge.dataset.status = 'done';
    btn.className = 'btn ghost';
    btn.dataset.autoId = 'Batal Ambil';
    btn.dataset.autoKey = 'Batal Ambil';
    btn.textContent = adminLang === 'en' ? 'Undo Pickup' : 'Batal Ambil';
    toast('Dokumen ditandai telah diambil ✓');
  }
}

function toast(msg, warn = false) {
  const wrap = document.getElementById('toasts');
  if (!wrap) return;
  const t = document.createElement('div');
  t.className = 'toast' + (warn ? ' warn' : '');
  const trimMsg = typeof msg === 'string' ? msg.trim() : msg;
  t.textContent = (adminLang === 'en' && ADMIN_I18N_MSG[trimMsg]) ? ADMIN_I18N_MSG[trimMsg] : msg;
  wrap.appendChild(t);
  setTimeout(() => t.remove(), 3200);
}

setAdminLang(adminLang);
</script>
</body>
</html>
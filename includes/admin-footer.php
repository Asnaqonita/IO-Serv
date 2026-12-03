<?php
/**
 * ============================================================================
 * LAYOUT FOOTER & LOGIKA JAVASCRIPT PANEL ADMIN (includes/admin-footer.php)
 * ============================================================================
 * File ini menutup halaman dashboard administrator dan menyediakan seluruh
 * fungsi interaktif JavaScript khusus untuk petugas KUI PNJ:
 * 1. `switchTab(key)`          : Berpindah antar 9 menu tab admin.
 * 2. `toggleDrawer(open)`      : Membuka/menutup panel menu akun admin di sisi kanan.
 * 3. `openCheckModal(...)`     : Memunculkan pop-up pemeriksaan berkas pemohon beserta datanya.
 * 4. `initGallery()`           : Menggerakkan slider foto kegiatan di beranda admin.
 * 5. `filterUser(role)`        : Menyaring baris tabel Data Akun berdasarkan role (page-admin/akun.php).
 * 6. `handleFaqSubmit(e)`      : Menambahkan item pertanyaan & jawaban baru ke daftar FAQ (page-admin/faq.php).
 * 7. `filterTiket` & `balasTiketEmail` : Menyaring tiket bantuan & membuka balasan email langsung sambil
 *                                memperbarui status ke process/admin-ticket.php (page-admin/ticketing.php).
 * 8. `setAdminLang(l)`         : Mengubah bahasa antarmuka panel admin secara penuh (ID <-> EN).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$awalanJalur = $awalanJalur ?? '../';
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
window.APP_PREFIX = <?= json_encode($awalanJalur) ?>;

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
  'FAQ': 'FAQ',
  'Ticketing': 'Ticketing',
  'Loket': 'Counter',
  'Akun Admin KUI': 'KUI Admin Account',
  '<i>01</i> Dashboard Utama': '<i>01</i> Main Dashboard',
  '<i>02</i> Pengajuan Outbound <span class="badge">5</span>': '<i>02</i> Outbound Requests <span class="badge">5</span>',
  '<i>03</i> Pengajuan Inbound <span class="badge">3</span>': '<i>03</i> Inbound Requests <span class="badge">3</span>',
  '<i>04</i> Pengajuan PDLN <span class="badge">2</span>': '<i>04</i> PDLN Requests <span class="badge">2</span>',
  '<i>05</i> Data Akun Pengguna': '<i>05</i> User Account Data',
  '<i>06</i> Kelola FAQ': '<i>06</i> Manage FAQ',
  '<i>07</i> Tiket Pertanyaan': '<i>07</i> Question Tickets',
  '<i>08</i> Profil Admin KUI': '<i>08</i> KUI Admin Profile',
  '<i>09</i> Notifikasi & Broadcast <span class="badge">3</span>': '<i>09</i> Notifications & Broadcast <span class="badge">3</span>',
  '<i>09</i> Notifikasi &amp; Broadcast <span class="badge">3</span>': '<i>09</i> Notifications &amp; Broadcast <span class="badge">3</span>',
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
  'Kelola Pertanyaan Umum (FAQ)': 'Manage Frequently Asked Questions (FAQ)',
  'Atur FAQ dan pertanyaan di landing page user': 'Manage FAQs and questions on the user landing page',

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

  // === 7. TAB TICKETING ===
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
  'Belum ada tiket pertanyaan yang masuk dari halaman FAQ.': 'No question tickets have arrived from the FAQ page yet.',
  'Tiket Pertanyaan Pengguna': 'User Question Tickets',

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
};

const ADMIN_I18N_PH = {
  'Tuliskan pertanyaan baru...': 'Write a new question...',
  'Tuliskan jawaban penjelasan...': 'Write the detailed answer...',
  'Contoh: Penyesuaian Jam Layanan Loket...': 'e.g. Counter Service Hours Adjustment...',
  'Tuliskan isi pengumuman atau instruksi untuk pemohon...': 'Write the announcement content or instructions for applicants...',
  'Contoh: Berkas telah lengkap. Silakan pantau status pengambilan fisik.': 'e.g. Documents are complete. Please monitor physical pickup status.',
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
function applyAdminLang(root = document) {
  const selectors = 'h1, h2, h3, h4, p, label, span, b, small, option, summary, th, td, a, button, li';
  root.querySelectorAll(selectors).forEach(el => {
    if (el.dataset.autoId !== undefined) {
      el.innerHTML = (adminLang === 'en' && ADMIN_I18N_NORM[el.dataset.autoKey]) ? ADMIN_I18N_NORM[el.dataset.autoKey] : el.dataset.autoId;
      return;
    }
    const raw = el.innerHTML.replace(/\s+/g, ' ').trim();
    if (raw && ADMIN_I18N_NORM[raw]) {
      el.dataset.autoId = el.innerHTML;
      el.dataset.autoKey = raw;
      if (adminLang === 'en') el.innerHTML = ADMIN_I18N_NORM[raw];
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
    faq: 'faq.php',
    loket: 'ticketing.php',
    ticketing: 'ticketing.php',
    profil: 'profil.php',
    notifikasi: 'notifikasi.php'
  };
  const target = document.getElementById('tab-' + key);
  if (target) {
    document.querySelectorAll('.page').forEach(el => el.classList.remove('active'));
    target.classList.add('active');

    ['dashboard', 'outbound', 'inbound', 'pdln', 'akun', 'faq', 'ticketing', 'loket', 'profil', 'notifikasi'].forEach(k => {
      const btn = document.getElementById('nav-' + k);
      if (!btn) return;
      if (k === key || (key === 'loket' && k === 'ticketing')) {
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
 * FILTER DAFTAR TIKET PERTANYAAN BERDASARKAN STATUS (filterTiket)
 */
function filterTiket(filterKey) {
  document.querySelectorAll('.tkt-row').forEach(row => {
    row.style.display = (filterKey === 'semua' || row.dataset.status === filterKey) ? '' : 'none';
  });
  document.querySelectorAll('.filter-tiket-btn').forEach(btn => {
    btn.className = (btn.getAttribute('data-filter') === filterKey)
      ? 'btn main filter-tiket-btn'
      : 'btn ghost filter-tiket-btn';
  });
}

/**
 * BALAS TIKET LANGSUNG KE EMAIL & TANDAI STATUS SUDAH DIBALAS (balasTiketEmail)
 * Tidak memanggil preventDefault() sehingga link mailto: tetap langsung membuka email.
 */
function balasTiketEmail(idTiket, btnEl) {
  if (!idTiket || !btnEl) return;

  const dataForm = new FormData();
  dataForm.append('id_tiket', String(idTiket));
  dataForm.append('status_tiket', 'Sudah Dibalas');

  fetch((window.APP_PREFIX || '../') + 'process/admin-ticket.php', {
    method: 'POST',
    body: dataForm,
    keepalive: true
  })
    .then(res => res.json().catch(() => null))
    .then(hasil => {
      const row = btnEl.closest('tr');
      if (row) {
        row.dataset.status = 'sudah';
        const statusEl = row.querySelector('.status-tiket');
        if (statusEl) {
          statusEl.className = 'st g-disetujui status-tiket';
          statusEl.textContent = adminLang === 'en' ? 'Answered' : 'Sudah Dibalas';
        }
      }
      btnEl.className = 'btn ghost tkt-reply-btn';

      if (hasil && hasil.berhasil) {
        const elSemua = document.getElementById('cntTiketSemua');
        const elBelum = document.getElementById('cntTiketBelum');
        const elSudah = document.getElementById('cntTiketSudah');
        const elBadgeSidebar = document.getElementById('badgeTiketSidebar');

        if (elSemua) elSemua.textContent = String(hasil.jumlah_semua);
        if (elBelum) elBelum.textContent = String(hasil.jumlah_belum_dibalas);
        if (elSudah) elSudah.textContent = String(hasil.jumlah_sudah_dibalas);
        if (elBadgeSidebar) elBadgeSidebar.textContent = String(hasil.jumlah_belum_dibalas);
      }
    })
    .catch(() => {});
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
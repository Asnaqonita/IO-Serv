/**
 * ============================================================================
 * PUSAT LOGIKA INTERAKTIF FRONTEND — I/O SERVICE PNJ (assets/script.js)
 * ============================================================================
 * Halo Tim! File JavaScript ini adalah "otak interaktif" untuk seluruh halaman
 * sisi pengguna. Semua fitur ganti bahasa, validasi form, upload file drag & drop,
 * perhitungan progress bar, tambah/hapus peserta PDLN, grafik Donut SVG,
 * hingga auto-fill biodata dari session PHP dikendalikan dari file ini.
 *
 * PETA 9 BAGIAN UTAMA DI FILE INI (Bisa dicari dengan Ctrl+F):
 * - BAGIAN 1 : KAMUS BAHASA INGGRIS & INDONESIA (SISTEM MULTIBAHASA / i18n)
 * - BAGIAN 2 : FUNGSI BANTUAN UMUM (UTILITIES) & MESIN PENGGANTI BAHASA (`applyLang`, `setLang`)
 * - BAGIAN 3 : SISTEM NAVIGASI HALAMAN (ROUTER `go()`) & PEMBATASAN AKSES ROLE
 * - BAGIAN 4 : PANEL SAMPING (DRAWER AKUN), MODAL POP-UP, & VALIDASI LOGIN/REGISTER
 * - BAGIAN 5 : PENANGANAN FORMULIR, UPLOAD FILE DRAG & DROP, DAN PROGRESS BAR (`updateProgress`)
 * - BAGIAN 6 : PENGELOLAAN DAFTAR PESERTA TAMBAHAN DINAMIS PDLN (`pCardHTML`, `addP`, `renumber`)
 * - BAGIAN 7 : MODUL PDLN — GRAFIK DONUT SVG, FILTER TABEL PROGRESS, & LAPORAN (`renderPdln`)
 * - BAGIAN 8 : PROTEKSI WAJIB LOGIN (`#loginModal`) & SINKRONISASI AUTO-FILL PROFIL (`changeSystemRole`)
 * - BAGIAN 9 : INISIALISASI AWAL SAAT HALAMAN PERTAMA KALI DIMUAT (BOOTSTRAP)
 *
 * ============================================================================
 * 1. KAMUS BAHASA INGGRIS & INDONESIA (SISTEM MULTIBAHASA / i18n)
 * ============================================================================
 * Objek `EN` di bawah ini menyimpan seluruh terjemahan teks antarmuka dalam
 * Bahasa Inggris.
 *
 * Bagaimana cara kerja ganti bahasa (ID <-> EN) tanpa me-reload halaman?
 * - Di file HTML/PHP, teks asli ditulis dalam Bahasa Indonesia dan diberi
 *   atribut penanda `data-i18n="nama_kunci"` (contoh: `<span data-i18n="s_input">Input Pengajuan</span>`).
 * - Saat pengguna menekan tombol "EN" di pojok kanan atas, fungsi `applyLang()`
 *   akan menyimpan teks Bahasa Indonesia aslinya ke memori elemen (`el.dataset.id`),
 *   lalu mengganti isi teksnya dengan nilai dari `EN['s_input']` yaitu `'Submit Request'`.
 * - Saat pengguna menekan kembali tombol "ID", teks asli Bahasa Indonesia di
 *   `el.dataset.id` dikembalikan seperti semula.
 */
const EN = {
  s_input: 'Submit Request',
  s_progress: 'Progress',
  s_laporan: 'Activity Report',
  s_paspor: 'Passport & Exit Permit',
  pm_note_t: 'Submission Eligibility Note',
  pm_note_d: 'This form is specifically for Official Passport (blue cover) and Exit Permit processing via the Ministry of Foreign Affairs — not a regular/personal passport, and is primarily intended for Lecturers & Staff (or official student delegates with SP Setneg). It can only be filled out if you selected "Yes" for Official Passport needs in the initial PDLN request form and SP Setneg has been issued by the admin.',
  s_panduan: 'Guide',
  s_template: 'Templates',
  d_sub:
    'Summary of PNJ overseas official travel (PDLN) requests: status, destination countries and latest activity.',
  a1_t: 'Submit a PDLN',
  a1_d: 'Fill in the activity and participant data and upload supporting documents in one integrated form.',
  a2_t: 'Check Progress',
  a2_d: 'See the status, progress percentage and admin notes of requests already submitted.',
  a2_b: 'View List',
  a3_d: 'Activity finished? Upload the report and documentation so the request can be closed.',
  a3_b: 'Submit Report',
  kp1_l: 'Total Setneg Letters',
  kp1_s: 'Setneg letters issued',
  kp2_l: 'Total Official Passports',
  kp2_s: 'Processed & completed',
  kp3_l: 'Total Reports',
  kp3_s: 'Reports received',
  p_status: 'Status Distribution',
  p_neg: 'Top Destination Countries',
  p_hl: "This Month's Highlights",
  pr_em: 'Requests',
  pr_sub: 'Track status, progress percentage and verification notes from the Admin.',
  f_ph: 'Search name, activity or destination country...',
  f_jab: 'All Positions',
  f_st: 'All Statuses',
  f_st_proses: 'In Progress (all stages)',
  f_reset: 'Reset',
  st_baru: 'Newly Submitted',
  st_verifikasi: 'Document Verification',
  st_proses_kampus: 'PNJ Leadership Process',
  st_setneg: 'Awaiting Setneg',
  st_proses_akhir: 'Permit Issuance',
  st_disetujui: 'Approved',
  st_ditolak: 'Rejected',
  so_new: 'Newest',
  so_old: 'Oldest',
  so_az: 'Activity name A–Z',
  so_prog: 'Highest progress',
  th_no: 'No',
  th_keg: 'Activity Name',
  th_pes: 'Participant',
  th_jab: 'Position',
  th_tmp: 'Location',
  th_aju: 'Submitted',
  th_st: 'Status',
  th_prog: 'Progress',
  th_cat: 'Notes / Action',
  emp_t: 'No matching requests',
  emp_d: 'Change the keyword or filters, then try again.',
  lp_em: 'Report',
  lp_sub: 'Report the results of an approved PDLN activity that has taken place.',
  lp_s1: 'Report Details',
  lp_rel: 'Related Request',
  lp_email: 'Reporter Email',
  lp_mulai: 'Activity Start Date',
  lp_selesai: 'Activity End Date',
  lp_hasil: 'Summary of Activity Results',
  lp_ph1: 'e.g. Paper presentation, laboratory visit, and research collaboration discussion...',
  lp_capaian: 'Outcomes & Benefits for PNJ',
  lp_ph2: 'e.g. Drafting MoA for student exchange and joint research in 2027...',
  lp_d_lap: 'Activity Report',
  lp_d_doc: 'Activity Documentation (photos)',
  lp_d_sert: 'Certificate / Proof of Attendance',
  lp_d_biaya: 'Expense Accountability Proof',
  kirim_lap: 'Submit Report',
  b_buka: 'Open',
  gd1_t: 'Get the File Templates',
  gd1_d: 'Open the Templates section below this page to see the list of official formats.',
  gd2_t: 'Fill in the Request Form',
  gd2_d: 'Complete the activity and participant data correctly in the Submit Request menu.',
  gd3_t: 'Upload Mandatory Documents',
  gd3_d:
    'Upload files marked with a red asterisk (*). If approved, you will need to process the Official Passport and Exit Permit.',
  gd4_t: 'Monitor & Report',
  gd4_d:
    'Follow the progress in the Progress menu. Once the activity is done, send the report via Activity Report.',
  okN_pdln: 'Track its status in the PDLN Progress menu.',
  okT_lap: 'Report Submitted',
  okN_lap: 'Thank you. The report will be verified by the Admin.',
  goProg: 'View Progress',
  goDash: 'PDLN Dashboard',
  againRep: 'Another Report',
  acc: 'Account',
  belum: 'Not signed in',
  silakan: 'Please log in to continue',
  m_profil: 'My Profile',
  m_ajuan: 'My Requests',
  m_notif: 'Notifications',
  m_bantuan: 'Help Center',
  m_lang: 'Language',
  m_login: 'Login',
  m_logout: 'Logout',
  h_lead:
    'One door for international travel and visits of the Politeknik Negeri Jakarta community. Apply, track, and collect documents without queuing.',
  c_out:
    'PNJ community members process documents that need state permission: passports, visas, and exit permits.',
  c_in: 'External and international parties apply for visits, collaboration, or activities at PNJ.',
  c_pdln: 'Overseas official travel requests for seminars, benchmarking, training, and research.',
  c_go: 'OPEN FORM',
  s_flow: 'How it works',
  st1: 'Fill in the form',
  st1d: 'Choose a service, complete the data, and upload documents.',
  st2: 'Verification',
  st2d: 'Staff check that your files are complete and consistent.',
  st3: 'Approval',
  st3d: 'Leadership approves, or asks for corrections if needed.',
  st4: 'Documents issued',
  st4d: 'Download the letters and documents from your account.',
  pdln_sub:
    'Overseas Official Travel request. Fill in the activity details, upload documents, then add every participant.',
  ob_sub:
    'Processing of documents that need state permission for PNJ community members: passports, visas, and exit permits.',
  in_sub: 'Processing of visits and documents for external or international parties coming to PNJ.',
  s_data: 'Activity Details',
  s_upload: 'PDLN Document Upload',
  s_upload2: 'Document Upload',
  s_peserta: 'Participants',
  l_email: 'Applicant Email',
  l_email2: 'Applicant Email',
  l_email3: 'Contact Person Email',
  l_jenis: 'Activity Type',
  l_nama_keg: 'Activity Name',
  l_nama_keg2: 'Activity / Agenda Name',
  l_tgl_mulai: 'Activity Start Date',
  l_tgl_selesai: 'Activity End Date',
  l_inst: 'Destination Institution',
  l_tempat: 'Venue (City, Country)',
  l_rtl: 'Follow-up Plan',
  ph_inst: 'e.g. Tokyo Institute of Technology / Liuzhou Polytechnic University',
  ph_tempat: 'e.g. Tokyo, Japan',
  ph_rtl: 'Describe the follow-up plan after the activity...',
  ph_negara: 'e.g. Japan',
  ph_asal: 'University / organisation',
  ph_keperluan: 'Describe the purpose of travel and the documents you need...',
  ph_agenda: 'Summary of the agenda while at PNJ...',
  sel_pilih: 'Select…',
  k_studi: 'Benchmarking / Visit',
  k_konf: 'Seminar / Conference',
  k_latih: 'Training / Workshop',
  k_riset: 'Research / Collaboration',
  k_tukar: 'Lecturer / Student Exchange',
  k_lain: 'Other',
  d_undangan: 'Invitation',
  d_tor: 'Activity ToR',
  d_tugas: 'Assignment Letter',
  d_rab: 'Budget Plan (RAB)',
  d_lain: 'Other Supporting Documents (optional)',
  drop_t: 'Choose a file or drag it here',
  drop_h: 'PDF / JPG / PNG · max 5 MB',
  peserta: 'Participant',
  p_nama: 'Full Name & Title',
  p_paspor: 'Passport Number',
  p_jenjab: 'Position Type',
  p_namajab: 'Position Title',
  p_email: 'Participant Email',
  p_telp: 'Phone Number',
  p_nik: 'National ID (NIK)',
  p_ktp: 'ID Card (KTP)',
  p_pasf: 'Passport',
  j_pilih: 'Select position',
  j_dosen: 'Lecturer',
  j_tendik: 'Education Staff',
  j_pimp: 'Leadership',
  j_mhs: 'Student',
  p_more: 'Are there other participants?',
  no: 'No',
  yes: 'Yes',
  p_add: '+ Add Participant',
  rm: 'Remove',
  batal: 'Cancel',
  kirim: 'Submit Request',
  pv_save: 'Save Letter',
  btn_mengerti: 'UNDERSTOOD',
  hint_req: '* required',
  err_req: 'Required, or the format is not valid',
  ob_s1: 'Applicant Details',
  ob_s2: 'Requested Service',
  l_status: 'Civitas Status',
  l_nipnim: 'Employee ID / Student ID',
  l_unit: 'Unit / Department',
  l_layanan: 'Service Type',
  lay_baru: 'New Passport',
  lay_perp: 'Passport Renewal / Replacement',
  lay_izin: 'Exit Permit / Recommendation Letter',
  lay_imi: 'Immigration Cover Letter',
  l_negara: 'Destination Country',
  l_berangkat: 'Planned Departure',
  l_kembali: 'Planned Return',
  l_biaya: 'Funding Source',
  bi_mandiri: 'Self-funded',
  bi_bea: 'Scholarship',
  bi_inst: 'Institutional Budget',
  bi_pen: 'Event Organizer',
  l_keperluan: 'Purpose of Travel',
  d_ktp: 'ID Card (KTP)',
  d_kk: 'Family Card (KK)',
  d_foto: 'Recent Photo (white background)',
  d_pasl: 'Old Passport (if any)',
  d_pengantar: 'Cover / Invitation Letter',
  d_tiket: 'Ticket / Itinerary (optional)',
  in_s1: 'Applicant (External Party)',
  in_s2: 'Activity Details at PNJ',
  in_s4: 'Guests / Participants',
  l_pic: 'Applicant / Contact Person',
  l_asal: 'Home Institution',
  l_negara_asal: 'Country of Origin',
  ki_kunj: 'Institutional Visit',
  ki_kuliah: 'Guest Lecture',
  ki_riset: 'Research Collaboration',
  ki_mou: 'MoU / MoA Signing',
  ki_konf: 'Conference / Workshop',
  l_unit_tuju: 'Destination Unit / Department',
  in_umum: 'Head Office / General',
  l_pic_pnj: 'PNJ Contact Person',
  l_agenda: 'Agenda / Activity Plan',
  l_butuh: 'Service Needs',
  n_visa: 'Visa Invitation Letter',
  n_akom: 'Accommodation',
  n_trans: 'Transportation',
  n_pener: 'Interpreter',
  n_pend: 'Campus Escort',
  d_mohon: 'Official Request Letter',
  d_agenda: 'Proposal / Activity Agenda',
  d_profil: 'Institution Profile (optional)',
  g_nama: 'Full Name (as in passport)',
  g_warga: 'Nationality',
  g_jab: 'Position / Affiliation',
  g_pasf: 'Passport Scan (data page)',
  g_more: 'Are there other guests?',
  g_add: '+ Add Guest',
  tamu: 'Guest',
  faq_t: 'Frequently Asked Questions',
  q1: 'Who can submit a request?',
  a1: 'PNJ community members (lecturers, staff, students) for Outbound and PDLN. External or international parties apply through Inbound.',
  q2: 'How long does verification take?',
  a2: 'Initial verification usually takes 3–5 working days once all documents are complete.',
  q3: 'Which document formats are accepted?',
  a3: 'PDF, JPG, or PNG, up to 5 MB per file.',
  q4: 'Can I edit a request after sending it?',
  a4: 'No. A submitted request cannot be edited. If you spot a mistake after submitting, contact the admin or helpdesk through the ticket form on this page to have it cancelled, then submit a new request with the correct details.',
  q5: 'What if there is more than one participant?',
  a5: 'Choose Yes on the other-participants question, then add each person. Up to 10 per request.',
  ft: 'Integrated international services of Politeknik Negeri Jakarta',
  lg_t: 'Sign in',
  lg_demo: 'Demo: enter anything to sign in.',
  lg_user: 'Email / Employee ID',
  lg_pass: 'Password',
  lg_btn: 'Sign In',
  ok_t: 'Request Submitted',
  ok_note: 'Track the status from My Requests.',
  ok_again: 'New Request',
  ok_home: 'Back to Home',
  u_sipil: 'Civil Engineering',
  u_mesin: 'Mechanical Engineering',
  u_elek: 'Electrical Engineering',
  u_tik: 'Informatics & Computer Engineering',
  u_akun: 'Accounting',
  u_niaga: 'Business Administration',
  u_grafika: 'Graphic Engineering & Publishing',
  u_pasca: 'Graduate School',
  sel_jenis: 'Select activity type',
  o_kat_pilih: 'Select program category',
  ph_namakeg: 'e.g. IEEE International Conference on Robotics 2026',
  d_memo: 'Approval Memo',
  d_jadwal: 'Activity Schedule',
  d_setneg: 'State Secretariat Approval Letter',
  d_relevansi: 'Relevance Statement Letter',
  d_biaya: 'Funding Statement Letter',
  d_mou: 'Draft MoU / MoA',
  b_opt: 'Optional',
  d_brosur: 'Brochure',
  d_regis: 'Registration Proof',
  d_clear: 'Clearance Letter',
  b_ada: 'If any',
  l_wajib_paspor: 'Do you require Official Passport / Exit Permit processing?',
  l_wajib_paspor_h: 'Specifically for Official Passport (blue cover) or Exit Permit processing via the Ministry of Foreign Affairs — not a regular/personal passport. Generally required for Lecturers & Staff (or official student delegates with SP Setneg). If traveling with a regular passport, select "No".',
  opt_tidak: 'No',
  opt_ya: 'Yes',
  pm_title: 'Apply Official Passport / Exit Permit',
  pm_sub: 'Select the processing type and upload the Official Passport or Exit Permit requirement document.',
  pm_jenis: 'Processing Type',
  pm_jenis_h: 'Exit Permit: select if you already have an active Official Passport (blue cover) from a previous official trip. New Official Passport: select if you do not have an Official Passport yet or it has expired (a new Official Passport can only be requested after SP Setneg is issued).',
  pm_opt_exit: 'Exit Permit',
  pm_opt_paspor: 'New Official Passport',
  pm_file: 'Passport / Exit Permit Requirement Document',
  pm_exit_paspor: 'Physical Official Passport Scan (Bio Page)',
  pm_sp_setneg: 'State Secretariat Approval Letter (SP Setneg)',
  pm_exit_pendukung: 'Assignment / Invitation Letter',
  pm_baru_ktp: 'National ID (KTP) Scan',
  pm_baru_sk: 'Employment Decree / Assignment Letter',
  pm_baru_foto: 'Color Passport Photo (White Background)',
  pm_baru_pendukung: 'Employee ID / Student ID / Birth Certificate',
  pm_submit: 'Submit Application',
  o_s1: 'Student Details',
  o_nama: 'Full Name',
  o_nim: 'Student ID (NIM)',
  o_tmp_lahir: 'Place of Birth',
  o_tgl_lahir: 'Date of Birth',
  o_semester: 'Semester',
  o_thn_akademik: 'Academic Year',
  o_doa: 'Date of Admission',
  o_prog_int: 'International Program Participated In',
  o_durasi: 'Program Duration',
  o_jur: 'Department',
  o_ph_prodi: 'e.g. D4 Informatics Engineering',
  o_prodi: 'Study Program',
  o_ph_kelas: 'e.g. 5A',
  o_kelas: 'Class',
  o_ipk: 'Latest GPA',
  o_ipkup: 'Upload Transcript Proof',
  o_wa: 'WhatsApp Number',
  o_email: 'PNJ Email',
  o_s2: 'Program Details',
  o_k_ex: 'Exchange / Student Mobility',
  o_k_int: 'International Internship',
  o_kat: 'Program Category',
  o_jl: 'Service Type',
  o_jl_pilih: 'Select Service Type',
  o_jl1: 'Passport Application Cover Letter',
  o_jl2: 'Active Student Certificate / Statement of Enrollment',
  o_jl3: 'Visa Recommendation Letter',
  o_ph_univ: 'e.g. University of Tsukuba / Toyota Motor Corp.',
  o_univ: 'Destination University / Company',
  o_mulai: 'Program Duration: Start Date',
  o_selesai: 'Program Duration: End Date',
  o_d_trans: 'Academic Transcript',
  o_d_rek: 'Recommendation Letter from Department / Head of Study Program',
  o_d_ortu: 'Parent / Guardian Permission Letter',
  o_d_pasp: 'Valid Passport',
  o_d_toefl: 'TOEFL/IELTS Certificate',
  i_sA: 'Applicant Personal Information',
  i_nama: 'Full Name (as in passport)',
  i_warga: 'Nationality / Country of Origin',
  i_nat: 'Nationality',
  i_ph_nat: 'e.g. Japanese / Malaysian',
  i_birth_place: 'Place of Birth',
  i_ph_birth_place: 'e.g. Tokyo, Japan',
  i_exp: 'Passport Expiry Date',
  i_male: 'Male',
  i_female: 'Female',
  i_gender: 'Gender',
  i_dob: 'Date of Birth',
  i_email: 'Personal Email',
  i_wa: 'WhatsApp / Phone Number',
  i_addr: 'Overseas Address',
  i_ph_addr: 'e.g. 1-1-1 Tennodai, Tsukuba, Ibaraki 305-8577, Japan',
  i_addr_id: 'Address in Indonesia',
  i_ph_addr_id: 'e.g. Jl. Margonda Raya No. 100, Depok, West Java 16424',
  i_sB: 'Academic Background (Home Institution)',
  i_jl: 'Service Type',
  i_jl_pilih: 'Select Service Type',
  i_jl1: 'Study Permit (Izin Belajar)',
  i_jl2: 'Guarantor Statement Letter (SP Penjamin)',
  i_jl3: 'Other',
  i_univ: 'Home University Name',
  i_major: 'Major',
  i_dept: 'Department',
  i_bach: 'Bachelor',
  i_mast: 'Master',
  i_dip: 'Diploma',
  i_deg: 'Current Degree Level',
  i_sC: 'Program Selection at PNJ',
  i_t1: 'Exchange Semester',
  i_t2: 'Short Course / Cultural Immersion',
  i_t3: 'Summer Program',
  i_t4: 'Research Internship',
  i_type: 'Inbound Program Type',
  i_host: 'Host Department at PNJ',
  i_ph_period: 'e.g. Fall Semester 2026/2027 (Sep 2026 – Jan 2027)',
  i_period: 'Intended Study Period',
  i_lama_izin: 'Duration of Study Permit',
  i_ph_lama_izin: 'e.g. 6 Months / 1 Year',
  i_biaya: 'Funding Source',
  i_ph_biaya: 'e.g. Self-Funded / Home University Scholarship',
  i_sD: 'Document Uploads (PDF/JPG)',
  i_h_pass: 'Valid for at least 6–12 months',
  i_d_pass: 'Passport Scan Page',
  i_d_trans: 'Proposal / ToR / Academic Transcript',
  i_d_foto: 'Curriculum Vitae (CV) / Passport Photo',
  i_d_eng: 'Cover / Recommendation Letter from Home Institution',
  i_h_health: 'Required for residence permit / visa processing',
  i_d_health: 'Health Statement / Medical Clearance',
  ph_nip: 'e.g. 197804122005011002 (enter - if Non-PNS)',
  ph_namajab: 'e.g. Associate Professor / Head of Department',
  b_tpl: 'Template',
  n_home: 'Home',
  s_svc: 'Services',
  g1t: 'Internship Program in Japan',
  g1d: 'PNJ and Mie Prefecture open internship opportunities for students.',
  g2t: 'China–Indonesia Vocational Partnership',
  g2d: 'A seminar and partnership signing at Houpu International headquarters in Wuhan.',
  g3t: 'Four Diktisaintek Awards 2026',
  g3d: 'PNJ is committed to impactful performance that benefits society.',
  g4t: 'PNJ–NUU Taiwan Collaboration',
  g4d: 'The National United University partnership offers study and internship opportunities abroad.',
  g5t: 'PNJ, LiuGong, and LVTC Collaboration',
  g5d: 'An MoA with Chinese partners to establish a Customer Experience Center (CEC).',
  tk_t: "Can't find your answer?",
  tk_d: 'Send a question ticket. We will reply by email.',
  tk_nama: 'Name',
  tk_email: 'Email',
  tk_topik: 'Topic',
  tk_isi: 'Your Question',
  tk_ph: 'Write your question in as much detail as you can...',
  tk_akun: 'Account & Login',
  tk_dok: 'Documents & Upload',
  tk_kirim: 'Send Ticket',
  tk_ok: 'Ticket sent',
  tk_ok_d: 'Our reply will be sent to this email:',
  tk_again: 'Send Another Ticket',
  okT: 'Request submitted',
  okN: 'Our team will verify the documents and contact you by email.',
  again: 'Submit Again',
  goHome: 'Back to Home',
  st_baru_0: 'Newly Submitted (0%)',
  st_verifikasi_20: 'Document Verification (20%)',
  st_proses_kampus_40: 'PNJ Leadership Process (40%)',
  st_setneg_60: 'Awaiting Setneg (60%)',
  st_proses_akhir_80: 'Permit Issuance (80%)',
  st_disetujui_100: 'Approved (100%)',
};

const AUTO_I18N = {
  // === HEADER, FOOTER, & LOGIN NOTICE MODAL ===
  'Pemberitahuan: Login Diperlukan': 'Notice: Login Required',
  'Maaf, Anda tidak dapat mengisi formulir sebelum login. Silahkan masuk untuk melanjutkan pengurusan dokumen Anda': 'Sorry, you cannot fill out the form before logging in. Please sign in to continue processing your documents.',
  'LOGIN': 'LOGIN',
  'Pemberitahuan: Akses Dibatasi': 'Notice: Access Restricted',
  'Maaf, akun Anda tidak memiliki akses untuk mengisi formulir ini.': 'Sorry, your account does not have access to fill out this form.',
  'MENGERTI': 'UNDERSTOOD',
  'Tutup': 'Close',

  // === LOGIN PAGE ===
  'Autentikasi': 'Authentication',
  'Masuk Akun': 'Sign In',
  'Masuk<em>Akun</em>': 'Sign<em>In</em>',
  'Masuk ke Portal I/O': 'Sign in to I/O Portal',
  'Masukkan email / NIP / NIM / Paspor dan kata sandi Anda': 'Enter your email / NIP / NIM / Passport and password',
  'Email / NIP / NIM / No. Paspor': 'Email / NIP / NIM / Passport No.',
  'Silakan masukkan email, NIM, NIP, atau nomor paspor Anda.': 'Please enter your email, NIM, NIP, or passport number.',
  'Kata Sandi': 'Password',
  'Lupa kata sandi?': 'Forgot password?',
  'Silakan masukkan kata sandi Anda.': 'Please enter your password.',
  'Ingat saya di perangkat ini': 'Remember me on this device',
  'MASUK KE SISTEM': 'SIGN IN TO SYSTEM',
  'ATAU MASUK DENGAN': 'OR SIGN IN WITH',
  'KHUSUS SIVITAS AKADEMIKA PNJ': 'FOR PNJ ACADEMIC COMMUNITY ONLY',
  'Login dengan SSO PNJ': 'Sign in with PNJ SSO',
  'Single Sign-On resmi Politeknik Negeri Jakarta': 'Official Single Sign-On of Politeknik Negeri Jakarta',
  'Dosen, tendik, dan mahasiswa aktif dapat langsung masuk menggunakan akun <code>@pnj.ac.id</code> tanpa mendaftar manual.': 'Active lecturers, staff, and students can sign in directly using their <code>@pnj.ac.id</code> account without manual registration.',
  'Belum memiliki akun? <a href="register.php" data-go="register" class="auth-action-link">Daftar Akun Baru</a>': 'Don\'t have an account yet? <a href="register.php" data-go="register" class="auth-action-link">Register New Account</a>',
  'Belum memiliki akun? <a href="auth-register.php" data-go="register" class="auth-action-link">Daftar Akun Baru</a>': 'Don\'t have an account yet? <a href="auth-register.php" data-go="register" class="auth-action-link">Register New Account</a>',
  'Daftar Akun Baru': 'Register New Account',
  '← Kembali ke Beranda': '← Back to Home',

  // === REGISTER PAGE ===
  'Registrasi Akun': 'Account Registration',
  'Daftar<em>Akun Baru</em>': 'Register<em>New Account</em>',
  'Pilih kategori pendaftaran sesuai status Anda: Sivitas Politeknik Negeri Jakarta atau Mahasiswa Luar / Tamu Internasional.': 'Choose the registration category that matches your status: Politeknik Negeri Jakarta Community or External Student / International Guest.',
  'OPSI 01 · INTERNAL': 'OPTION 01 · INTERNAL',
  'Sivitas PNJ': 'PNJ Community',
  'Dosen, Tendik, & Mahasiswa PNJ': 'Lecturers, Staff, & Students of PNJ',
  'Dosen, Tendik, &amp; Mahasiswa PNJ': 'Lecturers, Staff, &amp; Students of PNJ',
  'Untuk civitas aktif Politeknik Negeri Jakarta yang mengajukan program Outbound, PDLN, atau layanan internasional.': 'For active Politeknik Negeri Jakarta community members applying for Outbound, PDLN, or international services.',
  'Formulir Aktif': 'Active Form',
  'OPSI 02 · EKSTERNAL': 'OPTION 02 · EXTERNAL',
  'Mahasiswa Luar / Eksternal': 'External / International Student',
  'Mahasiswa Asing & Mitra Internasional': 'International Students & Partners',
  'Mahasiswa Asing &amp; Mitra Internasional': 'International Students &amp; Partners',
  'Untuk mahasiswa internasional, perwakilan universitas luar negeri, atau pihak luar yang mengajukan program Inbound.': 'For international students, foreign university representatives, or external parties applying for Inbound programs.',
  'Sudah memiliki akun SSO PNJ?': 'Already have a PNJ SSO account?',
  'Sivitas akademika aktif tidak perlu mendaftar manual jika sudah memiliki akun SSO Politeknik Negeri Jakarta. Anda dapat langsung <a href="login.php" data-go="login">Login dengan SSO PNJ</a>.': 'Active academic community members do not need to register manually if they already have a Politeknik Negeri Jakarta SSO account. You can directly <a href="login.php" data-go="login">Sign in with PNJ SSO</a>.',
  'Sivitas akademika aktif tidak perlu mendaftar manual jika sudah memiliki akun SSO Politeknik Negeri Jakarta. Anda dapat langsung <a href="auth-login.php" data-go="login">Login dengan SSO PNJ</a>.': 'Active academic community members do not need to register manually if they already have a Politeknik Negeri Jakarta SSO account. You can directly <a href="auth-login.php" data-go="login">Sign in with PNJ SSO</a>.',
  'Login dengan SSO PNJ': 'Sign in with PNJ SSO',
  'Data Sivitas PNJ': 'PNJ Community Details',
  'Data Sivitas PNJ — Mahasiswa': 'PNJ Community Details — Student',
  'Data Sivitas PNJ — Dosen': 'PNJ Community Details — Lecturer',
  'Data Sivitas PNJ — Tenaga Kependidikan': 'PNJ Community Details — Education Staff',
  'Status Sivitas': 'Community Status',
  '-- Pilih Status Sivitas Anda Terlebih Dahulu --': '-- Select Your Community Status First --',
  'Mahasiswa Aktif PNJ': 'Active PNJ Student',
  'Dosen PNJ': 'PNJ Lecturer',
  'Tenaga Kependidikan (Tendik) PNJ': 'PNJ Education Staff (Tendik)',
  'Silakan pilih status sivitas Anda.': 'Please select your community status.',
  'Silakan pilih <b>Status Sivitas</b> di atas (Mahasiswa, Dosen, atau Tendik) untuk memunculkan formulir isian identitas yang sesuai.': 'Please select your <b>Community Status</b> above (Student, Lecturer, or Education Staff) to display the corresponding identity form.',
  'NIM (Nomor Induk Mahasiswa)': 'NIM (Student ID Number)',
  'NIM wajib diisi sesuai Kartu Tanda Mahasiswa.': 'Student ID (NIM) is required as shown on your Student ID Card.',
  'Nama Lengkap (Sesuai KTP / KTM)': 'Full Name (as in ID / Student Card)',
  'Nama lengkap wajib diisi.': 'Full name is required.',
  'Tempat Lahir': 'Place of Birth',
  'Tanggal Lahir': 'Date of Birth',
  'Jenis Kelamin': 'Gender',
  'Pilih jenis kelamin…': 'Select gender…',
  '-- Pilih Jenis Kelamin --': '-- Select Gender --',
  'Laki-Laki': 'Male',
  'Laki-laki': 'Male',
  'Perempuan': 'Female',
  'Tahun Angkatan': 'Cohort / Entry Year',
  'Jurusan': 'Department',
  'Pilih jurusan…': 'Select department…',
  'Teknik Informatika dan Komputer (TIK)': 'Informatics & Computer Engineering (TIK)',
  'Teknik Informatika dan Komputer': 'Informatics & Computer Engineering',
  'Teknik Informatika & Komputer': 'Informatics & Computer Engineering',
  'Teknik Informatika &amp; Komputer': 'Informatics &amp; Computer Engineering',
  'Teknik Mesin': 'Mechanical Engineering',
  'Teknik Sipil': 'Civil Engineering',
  'Teknik Elektro': 'Electrical Engineering',
  'Akuntansi': 'Accounting',
  'Administrasi Niaga': 'Business Administration',
  'Teknik Grafika dan Penerbitan': 'Graphic Engineering & Publishing',
  'Pascasarjana': 'Graduate School',
  'Jurusan wajib dipilih.': 'Department is required.',
  'Program Studi': 'Study Program',
  'Program studi wajib diisi.': 'Study program is required.',
  'IPK Terakhir (Skala 4.00)': 'Latest GPA (4.00 Scale)',
  'Nomor Paspor (Jika Ada)': 'Passport Number (If Any)',
  'Nomor Paspor': 'Passport Number',
  'Nomor WhatsApp / HP': 'WhatsApp / Mobile Number',
  'Nomor WhatsApp / HP wajib diisi.': 'WhatsApp / Mobile number is required.',
  'Email Resmi PNJ (@mhsw.pnj.ac.id / @pnj.ac.id)': 'Official PNJ Email (@mhsw.pnj.ac.id / @pnj.ac.id)',
  'Gunakan alamat email resmi PNJ yang valid.': 'Use a valid official PNJ email address.',
  'Alamat Lengkap': 'Full Address',
  'NIP (Nomor Induk Pegawai)': 'NIP (Employee ID Number)',
  'NIP dosen wajib diisi.': 'Lecturer NIP is required.',
  'NIDN (Nomor Induk Dosen Nasional)': 'NIDN (National Lecturer ID Number)',
  'Nama Lengkap Dosen (Tanpa Gelar)': 'Lecturer Full Name (Without Academic Titles)',
  'Nama lengkap dosen wajib diisi.': 'Lecturer full name is required.',
  'Jabatan Fungsional Dosen': 'Lecturer Functional Position',
  'Pilih jabatan fungsional…': 'Select functional position…',
  'Dosen PNJ — Asisten Ahli': 'PNJ Lecturer — Expert Assistant',
  'Dosen PNJ — Lektor': 'PNJ Lecturer — Assistant Professor (Lektor)',
  'Dosen PNJ — Lektor Kepala': 'PNJ Lecturer — Associate Professor (Lektor Kepala)',
  'Dosen PNJ — Guru Besar / Profesor': 'PNJ Lecturer — Full Professor',
  'Dosen PNJ — Tenaga Pengajar': 'PNJ Lecturer — Teaching Staff',
  'Dosen PNJ - Asisten Ahli': 'PNJ Lecturer - Expert Assistant',
  'Dosen PNJ - Lektor': 'PNJ Lecturer - Assistant Professor (Lektor)',
  'Dosen PNJ - Lektor Kepala': 'PNJ Lecturer - Associate Professor (Lektor Kepala)',
  'Dosen PNJ - Guru Besar / Profesor': 'PNJ Lecturer - Full Professor',
  'Dosen PNJ - Tenaga Pengajar': 'PNJ Lecturer - Teaching Staff',
  'Lektor Kepala': 'Associate Professor (Lektor Kepala)',
  'Lektor': 'Assistant Professor (Lektor)',
  'Asisten Ahli': 'Expert Assistant',
  'Guru Besar / Profesor': 'Full Professor',
  'Tenaga Kependidikan': 'Education Staff',
  'Jabatan fungsional dosen wajib dipilih.': 'Lecturer functional position is required.',
  'Gelar Depan': 'Front Academic Title',
  'Gelar Belakang': 'Back Academic Title',
  'Pangkat / Golongan': 'Rank / Group',
  'Jurusan / Unit Kerja Homebase': 'Homebase Department / Work Unit',
  'Pilih jurusan homebase…': 'Select homebase department…',
  'Jurusan Teknik Informatika dan Komputer (TIK)': 'Department of Informatics & Computer Engineering (TIK)',
  'Jurusan Teknik Informatika dan Komputer': 'Department of Informatics & Computer Engineering',
  'Jurusan Teknik Mesin': 'Department of Mechanical Engineering',
  'Jurusan Teknik Sipil': 'Department of Civil Engineering',
  'Jurusan Teknik Elektro': 'Department of Electrical Engineering',
  'Jurusan Akuntansi': 'Department of Accounting',
  'Jurusan Administrasi Niaga': 'Department of Business Administration',
  'Jurusan Teknik Grafika dan Penerbitan': 'Department of Graphic Engineering & Publishing',
  'Jurusan homebase wajib dipilih.': 'Homebase department is required.',
  'Email Resmi Dosen (@pnj.ac.id)': 'Official Lecturer Email (@pnj.ac.id)',
  'Gunakan alamat email resmi @pnj.ac.id yang valid.': 'Use a valid official @pnj.ac.id email address.',
  'NIP / NRP Pegawai Tendik': 'Education Staff Employee ID (NIP / NRP)',
  'NIP / NRP pegawai wajib diisi.': 'Employee NIP / NRP is required.',
  'Nama Lengkap Pegawai (Tanpa Gelar)': 'Employee Full Name (Without Academic Titles)',
  'Nama lengkap pegawai wajib diisi.': 'Employee full name is required.',
  'Jabatan / Posisi Tendik': 'Education Staff Position / Role',
  'Jabatan atau posisi kerja wajib diisi.': 'Position or work role is required.',
  'Unit Kerja / Bagian': 'Work Unit / Division',
  'Pilih unit kerja / bagian…': 'Select work unit / division…',
  'Bagian Kepegawaian, Keuangan & Umum (Pusat)': 'HR, Finance & General Affairs Division (Central)',
  'Bagian Kepegawaian, Keuangan &amp; Umum (Pusat)': 'HR, Finance &amp; General Affairs Division (Central)',
  'Bagian Akademik, Kemahasiswaan & Perencanaan (Pusat)': 'Academic, Student Affairs & Planning Division (Central)',
  'Bagian Akademik, Kemahasiswaan &amp; Perencanaan (Pusat)': 'Academic, Student Affairs &amp; Planning Division (Central)',
  'Kantor Urusan Internasional (KUI)': 'International Office (KUI)',
  'UPT (Perpustakaan / TIK / Bahasa / Perawatan)': 'Technical Unit (Library / ICT / Language / Maintenance)',
  'Administrasi Jurusan TIK': 'Informatics & Computer Engineering Dept. Administration',
  'Administrasi Jurusan Teknik Mesin': 'Mechanical Engineering Dept. Administration',
  'Administrasi Jurusan Teknik Sipil': 'Civil Engineering Dept. Administration',
  'Administrasi Jurusan Teknik Elektro': 'Electrical Engineering Dept. Administration',
  'Administrasi Jurusan Akuntansi': 'Accounting Dept. Administration',
  'Administrasi Jurusan Administrasi Niaga': 'Business Administration Dept. Administration',
  'Administrasi Jurusan Teknik Grafika & Penerbitan': 'Graphic Engineering & Publishing Dept. Administration',
  'Administrasi Jurusan Teknik Grafika &amp; Penerbitan': 'Graphic Engineering &amp; Publishing Dept. Administration',
  'Administrasi Pascasarjana': 'Graduate School Administration',
  'Unit kerja atau bagian wajib dipilih.': 'Work unit or division is required.',
  'Email Resmi PNJ (@pnj.ac.id)': 'Official PNJ Email (@pnj.ac.id)',
  'Keamanan Akun': 'Account Security',
  'Username Akun': 'Account Username',
  'Username wajib diisi.': 'Username is required.',
  'Kata Sandi Baru': 'New Password',
  'Kata sandi minimal 8 karakter.': 'Password must be at least 8 characters.',
  'Konfirmasi Kata Sandi': 'Confirm Password',
  'Konfirmasi kata sandi harus sama.': 'Password confirmation must match.',
  'Saya menyatakan bahwa saya adalah sivitas akademika aktif Politeknik Negeri Jakarta dan data yang saya isi adalah benar.': 'I hereby declare that I am an active member of the Politeknik Negeri Jakarta academic community and that all information provided is true.',
  '* Kolom wajib diisi': '* Required fields',
  'DAFTAR SEBAGAI SIVITAS PNJ': 'REGISTER AS PNJ COMMUNITY',
  'Pendaftaran Akun Eksternal / Internasional': 'External / International Account Registration',
  'Khusus mahasiswa luar negeri, mahasiswa perguruan tinggi lain, tamu, atau perwakilan mitra kerja sama yang akan berkegiatan di Politeknik Negeri Jakarta (Layanan Inbound).': 'Exclusively for international students, students from other universities, guests, or partner representatives participating in activities at Politeknik Negeri Jakarta (Inbound Services).',
  'Identitas Mahasiswa / Tamu Luar': 'External Student / Guest Identity',
  'Kategori Pendaftar': 'Applicant Category',
  'Pilih kategori…': 'Select category…',
  'Mahasiswa Asing / Internasional': 'Foreign / International Student',
  'Mahasiswa Luar PNJ (Domestik)': 'External Student (Domestic)',
  'Dosen Tamu / Visiting Professor': 'Guest Lecturer / Visiting Professor',
  'Peneliti Luar / Mitra Riset': 'External Researcher / Research Partner',
  'Perwakilan Institusi Mitra': 'Partner Institution Representative',
  'Lainnya': 'Other',
  'Kategori pendaftar wajib dipilih.': 'Applicant category is required.',
  'Nama Lengkap (Full Name as in Passport / ID)': 'Full Name (as in Passport / ID)',
  'Asal Universitas / Institusi (Home University)': 'Home University / Institution',
  'Asal institusi wajib diisi.': 'Home institution is required.',
  'Negara Asal (Country of Origin)': 'Country of Origin',
  'Negara asal wajib diisi.': 'Country of origin is required.',
  'Nomor Paspor / Identitas Resmi (Passport / ID Number)': 'Passport / Official ID Number',
  'Nomor Telepon / WhatsApp (Dengan Kode Negara)': 'Phone / WhatsApp Number (with Country Code)',
  'Nomor telepon wajib diisi.': 'Phone number is required.',
  'Alamat Email Aktif (Active Email Address)': 'Active Email Address',
  'Email aktif wajib diisi dengan format yang benar.': 'Active email is required in a valid format.',
  'Keamanan Akun (Account Security)': 'Account Security',
  'Username Akun (Account Username)': 'Account Username',
  'Kata Sandi (Password)': 'Password',
  'Konfirmasi Kata Sandi (Confirm Password)': 'Confirm Password',
  'DAFTAR SEBAGAI MAHASISWA LUAR': 'REGISTER AS EXTERNAL STUDENT',
  'Sudah memiliki akun terdaftar? <a href="login.php" data-go="login" class="auth-action-link">Masuk ke Akun Anda</a>': 'Already have a registered account? <a href="login.php" data-go="login" class="auth-action-link">Sign in to Your Account</a>',
  'Sudah memiliki akun terdaftar? <a href="auth-login.php" data-go="login" class="auth-action-link">Masuk ke Akun Anda</a>': 'Already have a registered account? <a href="auth-login.php" data-go="login" class="auth-action-link">Sign in to Your Account</a>',
  'Masuk ke Akun Anda': 'Sign in to Your Account',

  // === PREVIEW & EDIT SURAT ===
  'Preview & Edit Dokumen': 'Preview & Edit Document',
  'Preview &amp; Edit Dokumen': 'Preview &amp; Edit Document',
  'Preview<em>&amp; Edit Surat</em>': 'Preview<em>&amp; Edit Letter</em>',
  'Surat Izin Belajar Mahasiswa Asing': 'Study Permit Letter for International Students',
  'Finalisasi & Unduh Dokumen Surat': 'Finalize & Download Letter Document',
  'Finalisasi &amp; Unduh Dokumen Surat': 'Finalize &amp; Download Letter Document',
  'Sudah yakin seluruh data pada surat di bawah tidak ada typo? Silakan unduh dokumen PDF atau Word (.docx) Anda.': 'Are you sure all details in the letter below have no typos? Please download your PDF or Word (.docx) document.',
  'Lihat Riwayat di Profil': 'View History in Profile',
  'Periksa & Edit Data Pemohon': 'Review & Edit Applicant Details',
  'Periksa &amp; Edit Data Pemohon': 'Review &amp; Edit Applicant Details',
  'Periksa & Edit Data Formulir': 'Review & Edit Form Details',
  'Periksa &amp; Edit Data Formulir': 'Review &amp; Edit Form Details',
  'Latar Belakang Akademik': 'Academic Background',
  'Pilihan Program di PNJ': 'Program Selection at PNJ',
  'Data Program & Tujuan': 'Program & Destination Details',
  'Data Program &amp; Tujuan': 'Program &amp; Destination Details',
  'Simpan Surat': 'Save Letter',
  'Pratinjau Dokumen Surat Terisi': 'Filled Letter Document Preview',
  'Buka PDF Penuh ↗': 'Open Full PDF ↗',
  'File Dokumen Word (.docx) Berhasil Dibuat': 'Word Document (.docx) Successfully Created',
  'Silakan klik tombol <b>Download Word (.docx)</b> di atas untuk membuka dokumen asli, atau klik <b>Simpan &amp; Perbarui Surat</b> di sebelah kiri untuk memuat ulang pratinjau PDF.': 'Please click the <b>Download Word (.docx)</b> button above to open the original document, or click <b>Save Letter</b> on the left to reload the PDF preview.',

  // === OUTBOUND, INBOUND & PDLN FORM OPTIONS ===
  'Izin Belajar': 'Study Permit (Izin Belajar)',
  'SP Penjamin': 'Guarantor Statement Letter (SP Penjamin)',
  'Recommendation Letter for Visa Application (Surat Pengantar Visa)': 'Recommendation Letter for Visa Application',
  'Rekomendasi Pembuatan Paspor': 'Passport Application Recommendation Letter',
  'Director Recommendation Letter': 'Director Recommendation Letter',
  'Lainnya': 'Other',
  'Surat Rekomendasi Mobilitas': 'Mobility Recommendation Letter',
  'Surat Pengantar Visa': 'Visa Cover Letter',
  'Clearance Letter': 'Clearance Letter',
  'Short Course': 'Short Course',
  'Joint Degree': 'Joint Degree',
  'Program Liugong Scholarship to China.': 'Liugong Scholarship Program to China.',
  'Program Exchange Student dengan Gumi University, Korea Selatan': 'Student Exchange Program with Gumi University, South Korea',
  'Program Intense 3+1 ST.John University, Taiwan': 'Intense 3+1 Program ST. John\'s University, Taiwan',
  'Program 2+1+1 Liuzhou Polytechnic University, China': '2+1+1 Program Liuzhou Polytechnic University, China',
  'Program 1+1+1 Liugong - LZPU': '1+1+1 Program Liugong - LZPU',
  'Program Intense - National United University': 'Intense Program - National United University',
  'Identitas Pemohon (Mahasiswa PNJ)': 'Applicant Identity (PNJ Student)',
  'Identitas Pemohon (Sivitas PNJ — Dosen & Tendik)': 'Applicant Identity (PNJ Community — Lecturer & Staff)',
  'Identitas Pemohon (Sivitas PNJ — Dosen &amp; Tendik)': 'Applicant Identity (PNJ Community — Lecturer &amp; Staff)',
  'NIDN (Khusus Dosen)': 'NIDN (For Lecturers)',
  'NIDN (Jika Dosen)': 'NIDN (If Lecturer)',
  'Unit Kerja / Jurusan / Program Studi': 'Work Unit / Department / Study Program',
  'NIP / NIM': 'Employee ID (NIP) / Student ID (NIM)',
  'Detail Kegiatan Luar Negeri': 'Overseas Activity Details',
  'Berkas Syarat Pengajuan Setneg (7 Dokumen)': 'State Secretariat Application Requirements (7 Documents)',

  // === PROFILE PAGES ===
  'Beranda': 'Home',
  'Portal Akun': 'Account Portal',
  'Profil Pengguna': 'User Profile',
  'Profil<em>Pengguna</em>': 'User<em>Profile</em>',
  'Riwayat<em>Pengajuan</em>': 'Application<em>History</em>',
  'Pusat<em>Notifikasi</em>': 'Notification<em>Center</em>',
  'Mahasiswa PNJ': 'PNJ Student',
  'Sivitas (Dosen / Tendik)': 'PNJ Community (Lecturer / Staff)',
  'External / Inbound Guest': 'External / Inbound Guest',
  'Nomor Induk Mahasiswa (NIM)': 'Student ID Number (NIM)',
  'Nomor Induk Pegawai (NIP)': 'Employee ID Number (NIP)',
  'Nomor Induk Pegawai (NIP/NIDN)': 'Employee ID Number (NIP/NIDN)',
  'Nomor Paspor (Passport Number)': 'Passport Number',
  'Jurusan & Program Studi': 'Department & Study Program',
  'Jurusan &amp; Program Studi': 'Department &amp; Study Program',
  'Tahun Akademik': 'Academic Year',
  'Jabatan': 'Position',
  'Unit Kerja': 'Work Unit',
  'Asal Institusi': 'Home Institution',
  'Negara Asal': 'Country of Origin',
  'No. Handphone / WhatsApp': 'Mobile / WhatsApp Number',
  'Riwayat Outbound': 'Outbound History',
  'Riwayat PDLN': 'PDLN History',
  'Riwayat Pengajuan': 'Application History',
  'My Inbound Records': 'My Inbound Records',
  '1 Berkas': '1 File',
  'Pusat Notifikasi': 'Notification Center',
  '2 Baru': '2 New',
  'Informasi Identitas Mahasiswa (ERD)': 'Student Identity Information (ERD)',
  'Informasi Identitas Mahasiswa': 'Student Identity Information',
  'Informasi Identitas Sivitas (Dosen/Tendik)': 'Community Identity Information (Lecturer/Staff)',
  'External Guest & Student Information': 'External Guest & Student Information',
  'External Guest &amp; Student Information': 'External Guest &amp; Student Information',
  'Nama Lengkap Mahasiswa': 'Student Full Name',
  'Email Mahasiswa Aktif': 'Active Student Email',
  'Nomor Handphone / WhatsApp': 'Mobile / WhatsApp Number',
  'Jurusan di PNJ': 'Department at PNJ',
  'Alamat Domisili Lengkap': 'Full Residential Address',
  'NIP Pegawai': 'Employee ID (NIP)',
  'NIDN (Opsional / Khusus Dosen)': 'NIDN (Optional / Lecturers Only)',
  'Nama Lengkap (Tanpa Gelar)': 'Full Name (Without Academic Titles)',
  'Jabatan Fungsional / Struktural': 'Functional / Structural Position',
  'Unit Kerja / Jurusan Asal': 'Work Unit / Home Department',
  'Alamat Domisili / Rumah': 'Home / Residential Address',
  'Passport Number / ID Resmi': 'Passport Number / Official ID',
  'Full Name (as in Passport)': 'Full Name (as in Passport)',
  'Country of Origin (Negara Asal)': 'Country of Origin',
  'Nationality (Kewarganegaraan)': 'Nationality',
  'Home Institution / University (Asal Instansi)': 'Home Institution / University',
  'Active Email Address': 'Active Email Address',
  'Contact Number (WhatsApp with Country Code)': 'Contact Number (WhatsApp with Country Code)',
  'Kontak Darurat / Penanggung Jawab': 'Emergency Contact / Person in Charge',
  'Emergency Contact / Home Coordinator': 'Emergency Contact / Home Coordinator',
  'Nama Kontak Darurat': 'Emergency Contact Name',
  'Emergency Contact Name': 'Emergency Contact Name',
  'Hubungan': 'Relationship',
  'Relationship / Position': 'Relationship / Position',
  'Nomor Telepon Darurat (WhatsApp)': 'Emergency Phone Number (WhatsApp)',
  'Emergency Phone Number': 'Emergency Phone Number',
  'SIMPAN PERUBAHAN PROFIL': 'SAVE PROFILE CHANGES',
  'STATUS DOKUMEN': 'DOCUMENT STATUS',
  '1 Berkas Aktif': '1 Active File',
  '1 Berkas Selesai': '1 Completed File',
  '1 Active Request': '1 Active Request',
  'Dokumen permohonan sedang dalam proses verifikasi tim KUI PNJ.': 'Your application documents are currently being verified by the PNJ KUI team.',
  '+ BUAT PENGAJUAN': '+ CREATE APPLICATION',
  '+ BUAT PENGAJUAN OUTBOUND': '+ CREATE OUTBOUND REQUEST',
  '+ PENGAJUAN PDLN BARU': '+ NEW PDLN REQUEST',
  '+ APPLY INBOUND REQUEST': '+ APPLY INBOUND REQUEST',
  'IPK Terakhir (Skala 4.00)': 'Latest GPA (4.00 Scale)',
  'Tahun Angkatan': 'Enrollment Year',
  'Nomor Paspor': 'Passport Number',
  'Email Resmi PNJ (@pnj.ac.id)': 'Official PNJ Email (@pnj.ac.id)',
  'Pangkat / Golongan': 'Rank / Grade',
  'Gelar Depan': 'Front Academic Title',
  'Gelar Belakang': 'Back Academic Title',
  'Kewarganegaraan': 'Nationality',
  'Laki-Laki': 'Male',
  '-- Pilih Jenis Kelamin --': '-- Select Gender --',
  '-- Pilih Jabatan --': '-- Select Position --',
  'Tahap 1 - Baru Masuk': 'Stage 1 - Newly Submitted',
  'Tahap 2 - Verifikasi Berkas': 'Stage 2 - Document Verification',
  'Tahap 3 - Menunggu TTD Pimpinan': 'Stage 3 - Awaiting Leadership Signature',
  'Tahap 4 - Selesai / Surat Terbit': 'Stage 4 - Completed / Letter Issued',
  'Sedang Diproses': 'In Progress',
  'Ditolak / Perlu Revisi': 'Rejected / Needs Revision',
  'Catatan Admin KUI:': 'KUI Admin Note:',
  'MAHASISWA': 'STUDENT',
  'SIVITAS': 'COMMUNITY',
  'DOSEN / SIVITAS': 'LECTURER / STAFF',
  'EKSTERNAL': 'EXTERNAL GUEST',
  'Nama Pemegang / Cardholder': 'Cardholder Name',
  'Daftar Pengajuan Aktif': 'Active Applications List',
  'Daftar Pengajuan Outbound Aktif': 'Active Outbound Applications List',
  'Sedang Dicek KUI': 'Under KUI Review',
  'Permohonan Rekomendasi Paspor & Visa': 'Passport & Visa Recommendation Request',
  'Permohonan Rekomendasi Paspor &amp; Visa': 'Passport &amp; Visa Recommendation Request',
  'Tujuan: Universiti Teknologi Malaysia (UTM) · Kategori: Student Mobility / IISMA · Tanggal Pengajuan: 10 Nov 2026': 'Destination: Universiti Teknologi Malaysia (UTM) · Category: Student Mobility / IISMA · Submitted: 10 Nov 2026',
  'Lihat Detail': 'View Details',
  'Surat SP Terbit': 'Approval Letter (SP) Issued',
  'Izin Setneg: Seminar Internasional IEEE ICEEE': 'State Secretariat Permit: IEEE ICEEE International Seminar',
  'Tujuan: Berlin, Jerman · Jenis: Konferensi Ilmiah · No. SP: 241/SP-PDLN/PNJ/2026 · Sumber Biaya: DIPA PNJ': 'Destination: Berlin, Germany · Type: Scientific Conference · SP No.: 241/SP-PDLN/PNJ/2026 · Funding: PNJ DIPA',
  'Unduh SP PDF': 'Download SP PDF',
  'Pemberitahuan Sistem & Progres Berkas': 'System Notifications & File Progress',
  'Pemberitahuan Sistem &amp; Progres Berkas': 'System Notifications &amp; File Progress',
  'Pusat Notifikasi & Pengumuman KUI': 'KUI Notification & Announcement Center',
  'Pusat Notifikasi &amp; Pengumuman KUI': 'KUI Notification &amp; Announcement Center',
  'Notifikasi & pengumuman resmi dari Admin KUI akan tampil di sini.': 'Official notifications & announcements from KUI Admin will appear here.',
  'Notifikasi &amp; pengumuman resmi dari Admin KUI akan tampil di sini.': 'Official notifications &amp; announcements from KUI Admin will appear here.',
  'Belum ada notifikasi atau pengumuman dari Admin KUI untuk akun Anda.': 'No notifications or announcements from KUI Admin for your account yet.',
  'Unduh Surat Resmi (TTD)': 'Download Official Letter (Signed)',
  'Lihat Resmi ↗': 'View Official ↗',
  'Lihat Draf': 'View Draft',
  'Surat Resmi (Sudah Ditandatangani KUI) Telah Terbit!': 'Official Letter (Signed by KUI) Has Been Issued!',
  'Unduh Surat Resmi (PDF)': 'Download Official Letter (PDF)',
  'Lihat Surat Resmi ↗': 'View Official Letter ↗',
  'Disetujui - Surat Resmi Terbit': 'Approved - Official Letter Issued',
  'Paspor Dinas<em>& Exit Permit</em>': 'Official Passport<em>& Exit Permit</em>',
  'Paspor Dinas<em>&amp; Exit Permit</em>': 'Official Passport<em>&amp; Exit Permit</em>',
  'Pilih Pengajuan PDLN & Jenis Pengurusan': 'Select PDLN Application & Processing Type',
  'Pilih Pengajuan PDLN &amp; Jenis Pengurusan': 'Select PDLN Application &amp; Processing Type',
  'Pengajuan PDLN Terkait (Disetujui 100%)': 'Related PDLN Application (Approved 100%)',
  'Unggah Berkas Persyaratan': 'Upload Requirement Documents',
  'Belum ada pengajuan PDLN berstatus Disetujui (100%) dengan kebutuhan Paspor Dinas / Exit Permit yang siap diajukan.': 'No Approved (100%) PDLN application requiring an Official Passport / Exit Permit is ready for submission yet.',
  'Kembali ke Progress PDLN': 'Back to PDLN Progress',
  'Preview & Edit Dokumen': 'Preview & Edit Document',
  'Preview &amp; Edit Dokumen': 'Preview &amp; Edit Document',
  'Preview<em>& Edit Surat</em>': 'Preview<em>& Edit Letter</em>',
  'Preview<em>&amp; Edit Surat</em>': 'Preview<em>&amp; Edit Letter</em>',
  'Finalisasi & Unduh Dokumen Surat': 'Finalize & Download Letter Document',
  'Finalisasi &amp; Unduh Dokumen Surat': 'Finalize &amp; Download Letter Document',
  'Sudah yakin seluruh data pada surat di bawah tidak ada typo? Silakan unduh dokumen PDF atau Word (.docx) Anda.': 'Sure there are no typos in the letter below? Please download your PDF or Word (.docx) document.',
  'Download / Cetak PDF': 'Download / Print PDF',
  'Lihat Riwayat di Profil': 'View History in Profile',
  'Pratinjau Dokumen Surat Terisi': 'Filled Letter Document Preview',
  'Buka PDF Penuh ↗': 'Open Full PDF ↗',
  'Periksa & Edit Data Pemohon': 'Review & Edit Applicant Data',
  'Periksa &amp; Edit Data Pemohon': 'Review &amp; Edit Applicant Data',
  'Data Program & Tujuan': 'Program & Destination Data',
  'Data Program &amp; Tujuan': 'Program &amp; Destination Data',
  'Data Program di PNJ': 'Program Data at PNJ',
  'Informasi Tambahan Surat': 'Additional Letter Information',
  'Dokumen resmi Anda sudah disahkan oleh KUI PNJ dan siap digunakan.': 'Your official document has been approved by KUI PNJ and is ready to use.',
  'Catatan Admin KUI': 'KUI Admin Note',
  'Preview & Edit': 'Preview & Edit',
  'Preview &amp; Edit': 'Preview &amp; Edit',
  'Lihat Progress': 'View Progress',
  'Belum ada riwayat pengajuan yang tercatat untuk akun Anda.': 'No application history recorded for your account yet.',
  'Pantau progres verifikasi atau unduh dokumen layanan yang telah selesai.': 'Track verification progress or download your completed service documents.',
  'Belum ada berkas pengajuan aktif. Klik tombol di bawah untuk membuat pengajuan baru.': 'No active application files yet. Click the button below to create a new application.',
  'Menampilkan notifikasi terbaru terkait verifikasi berkas:': 'Showing latest notifications regarding document verification:',
  'Tandai Semua Dibaca': 'Mark All as Read',
  'Verifikasi Berkas Outbound Sedang Berjalan': 'Outbound Document Verification in Progress',
  'Hari ini, 10:45 WIB': 'Today, 10:45 WIB',
  'Dokumen permohonan rekomendasi paspor & visa Anda telah diterima dan saat ini sedang dalam proses review oleh validator KUI.': 'Your passport & visa recommendation application documents have been received and are currently under review by the KUI validator.',
  'Dokumen permohonan rekomendasi paspor &amp; visa Anda telah diterima dan saat ini sedang dalam proses review oleh validator KUI.': 'Your passport &amp; visa recommendation application documents have been received and are currently under review by the KUI validator.',
  'Surat Rekomendasi Jurusan Divalidasi': 'Department Recommendation Letter Validated',
  'Kemarin, 14:20 WIB': 'Yesterday, 14:20 WIB',
  'Surat persetujuan jurusan dan tanda tangan kaprodi telah diverifikasi keabsahannya untuk program mobilitas mahasiswa.': 'The department approval letter and study program head signature have been verified for the student mobility program.',
  'Pengingat Kelengkapan Berkas Outbound': 'Outbound Document Completeness Reminder',
  '3 Hari yang lalu': '3 days ago',
  'Pastikan seluruh file persyaratan (transkrip, paspor, surat izin ortu) diunggah dalam format PDF yang jelas dan berukuran maksimal 5 MB.': 'Please ensure all required files (transcript, passport, parental permission letter) are uploaded in clear PDF format up to 5 MB.',
  'Surat Persetujuan (SP) Setneg Telah Terbit': 'State Secretariat Approval Letter (SP) Issued',
  'Hari ini, 09:15 WIB': 'Today, 09:15 WIB',
  'Surat persetujuan izin perjalanan dinas luar negeri dari Kemensetneg telah selesai diproses. Silakan unduh dokumen PDF pada menu Riwayat PDLN.': 'The overseas official travel approval letter from the Ministry of State Secretariat has been processed. Please download the PDF in the PDLN History menu.',
  'Validasi Dokumen TOR & Undangan Resmi Selesai': 'ToR & Official Invitation Document Validation Completed',
  'Validasi Dokumen TOR &amp; Undangan Resmi Selesai': 'ToR &amp; Official Invitation Document Validation Completed',
  '2 Hari yang lalu': '2 days ago',
  'Berkas TOR dan surat undangan seminar IEEE telah disetujui pimpinan dan diteruskan ke Biro Kerja Sama Kemendikbudristek.': 'The ToR and IEEE seminar invitation letter have been approved by leadership and forwarded to the Ministry of Education Cooperation Bureau.',
};

const AUTO_I18N_PH = {
  'nama@pnj.ac.id atau NIM / NIP': 'name@pnj.ac.id or NIM / NIP',
  'Contoh: 2107411001': 'e.g. 2107411001',
  'Contoh: Muhammad Farhan': 'e.g. Muhammad Farhan',
  'Contoh: Jakarta': 'e.g. Jakarta',
  'Cth. Jakarta': 'e.g. Jakarta',
  'Contoh: 2024': 'e.g. 2024',
  'Cth. 2024': 'e.g. 2024',
  'Contoh: D4 Teknik Informatika': 'e.g. D4 Informatics Engineering',
  'Contoh: 3.85': 'e.g. 3.85',
  'Contoh: C1234567': 'e.g. C1234567',
  'Cth. C1234567 atau -': 'e.g. C1234567 or -',
  'Cth. C1234567 atau .': 'e.g. C1234567 or -',
  'Cth. C1234567': 'e.g. C1234567',
  '08xx xxxx xxxx': '08xx xxxx xxxx',
  'Cth. 08123456789': 'e.g. 08123456789',
  'nama@mhsw.pnj.ac.id': 'name@mhsw.pnj.ac.id',
  'Masukkan alamat lengkap tempat tinggal / domisili saat ini...': 'Enter your current full residential address...',
  'Contoh: 197804122005011002': 'e.g. 197804122005011002',
  'Contoh: 0012047802': 'e.g. 0012047802',
  'Cth. 0012047802': 'e.g. 0012047802',
  'Contoh: Hendra Wijaya': 'e.g. Hendra Wijaya',
  'Contoh: Dr. / Prof. / Ir.': 'e.g. Dr. / Prof. / Ir.',
  'Contoh: S.T., M.T., Ph.D.': 'e.g. S.T., M.T., Ph.D.',
  'Contoh: Pembina / IV/a atau Penata Tk. I / III/d': 'e.g. Pembina / IV/a or Penata Tk. I / III/d',
  'Contoh: Pembina / IV/a': 'e.g. Pembina / IV/a',
  'Cth. Pembina / IV/a (Opsional)': 'e.g. Pembina / IV/a (Optional)',
  'Cth. Pembina / IV/a': 'e.g. Pembina / IV/a',
  'nama.dosen@pnj.ac.id': 'lecturer.name@pnj.ac.id',
  'Contoh: 198806152014031001': 'e.g. 198806152014031001',
  'Contoh: Siti Rahmawati': 'e.g. Siti Rahmawati',
  'Contoh: Drs. / Ir.': 'e.g. Drs. / Ir.',
  'Contoh: S.Kom., M.M.': 'e.g. S.Kom., M.M.',
  'Contoh: Tendik - Kepegawaian / Pranata Laboratorium': 'e.g. Education Staff - HR / Laboratory Technician',
  'Contoh: Penata Muda Tk. I / III/b': 'e.g. Penata Muda Tk. I / III/b',
  'nama.pegawai@pnj.ac.id': 'staff.name@pnj.ac.id',
  'Contoh: farhan_pnj24 atau hendra.wijaya': 'e.g. farhan_pnj24 or hendra.wijaya',
  'Minimal 8 karakter': 'Minimum 8 characters',
  'Ulangi kata sandi': 'Repeat password',
  'Contoh: Kenji Tanaka / John Doe': 'e.g. Kenji Tanaka / John Doe',
  'Contoh: University of Tsukuba / ITB': 'e.g. University of Tsukuba / ITB',
  'Contoh: Japan / Malaysia / Indonesia': 'e.g. Japan / Malaysia / Indonesia',
  'Contoh: TK1234567 atau NIK': 'e.g. TK1234567 or National ID',
  '+81 90 xxxx xxxx / +62 8xx...': '+81 90 xxxx xxxx / +62 8xx...',
  'name@domain.com': 'name@domain.com',
  'Cth. 5': 'e.g. 5',
  'Cth. 2026/2027': 'e.g. 2026/2027',
  'Contoh: Teknik Informatika dan Komputer': 'e.g. Informatics & Computer Engineering',
  'Contoh: Jurusan Teknik Informatika dan Komputer': 'e.g. Department of Informatics & Computer Engineering',
  'Kosongkan atau isi (-) jika Tendik': 'Leave blank or enter (-) if Education Staff',
  'Isi strip (-) jika Mahasiswa / Tendik': 'Enter a dash (-) if Student / Education Staff',
  'Contoh: Dosen PNJ - Lektor Kepala / Tendik': 'e.g. PNJ Lecturer - Associate Professor / Staff',
  'Contoh: Jurusan Teknik Elektro / KUI': 'e.g. Department of Electrical Engineering / KUI',
  'contoh@pnj.ac.id': 'example@pnj.ac.id',
  'nama@pnj.ac.id': 'name@pnj.ac.id',
  'nama@email.com': 'name@email.com',
  'name@email.com': 'name@email.com',
  'Contoh: 5': 'e.g. 5',
  'Contoh: 2025/2026': 'e.g. 2025/2026',
  'Contoh: 081234567890': 'e.g. 081234567890',
  'Contoh: nama@mhsw.pnj.ac.id': 'e.g. name@mhsw.pnj.ac.id',
  'Contoh: nama@pnj.ac.id': 'e.g. name@pnj.ac.id',
  'Contoh: nama.dosen@pnj.ac.id': 'e.g. lecturer.name@pnj.ac.id',
  'Contoh: C1234567 atau -': 'e.g. C1234567 or -',
  'Contoh: Dr. Hendra Wijaya, S.T., M.T.': 'e.g. Dr. Hendra Wijaya, S.T., M.T.',
  'Contoh: 0012047802 (kosongkan atau isi - jika Tendik)': 'e.g. 0012047802 (leave blank or enter - if Education Staff)',
  'Contoh: 3276011204780001 (16 digit)': 'e.g. 3276011204780001 (16 digits)',
};

const AUTO_I18N_ARIA = {
  'Menu utama': 'Main menu',
  'Menu akun': 'Account menu',
  'Tutup': 'Close',
  'Lihat kata sandi': 'Show password',
  'Pilihan Kategori Pendaftaran': 'Registration Category Options',
  'Panduan dan template': 'Guide and templates',
  'Menu PDLN': 'PDLN Menu',
  'Cari': 'Search',
  'Jabatan': 'Position',
  'Status': 'Status',
  'Urutkan': 'Sort by',
};

const AUTO_I18N_ONCLICK = {
  'Membuka rincian pengajuan rekomendasi paspor...': 'Opening passport recommendation application details...',
  'Mengunduh Surat Persetujuan (SP) PDF...': 'Downloading Approval Letter (SP) PDF...',
};

// Kamus teks dinamis dua bahasa (Indonesia & Inggris) untuk label status, tombol tabel, dan pesan pop-up notifikasi
const J = {
  id: {
    st_baru: 'Baru Diajukan',
    st_verifikasi: 'Verifikasi Dokumen',
    st_proses_kampus: 'Proses Pimpinan PNJ',
    st_setneg: 'Menunggu Setneg',
    st_proses_akhir: 'Penerbitan Izin',
    st_disetujui: 'Disetujui',
    st_ditolak: 'Ditolak',
    g_proses: 'Sedang Proses',
    g_disetujui: 'Disetujui',
    g_ditolak: 'Ditolak',
    total: 'TOTAL',
    unit: 'pengajuan',
    ppl: 'orang',
    j_dosen: 'Dosen',
    j_tendik: 'Tenaga Kependidikan',
    j_pimp: 'Pimpinan',
    j_mhs: 'Mahasiswa',
    more: 'Selengkapnya',
    less: 'Sembunyikan',
    fill: 'Isi Laporan',
    btn_sp_setneg: 'Unduh SP Setneg',
    btn_paspor: 'Ajukan Paspor / Exit Permit',
    pm_need_file: 'Harap unggah berkas persyaratan (PDF/JPG/PNG, maks 5 MB).',
    pm_bad_ext: 'Format berkas harus PDF, JPG, JPEG, atau PNG.',
    pm_for_prefix: 'Pengajuan untuk',
    show: 'Menampilkan',
    of: 'dari',
    prev: 'Sebelumnya',
    next: 'Berikutnya',
    page: 'Halaman',
    hlNone: 'Belum ada pengajuan',
    hlCap: 'Pengajuan bulan ini',
    hlNew: 'Pengajuan Terbaru',
    lpPick: 'Pilih pengajuan yang sudah disetujui',
    lpNone: 'Belum ada pengajuan yang disetujui',
    th_no: 'No',
    th_keg: 'Nama Kegiatan',
    th_pes: 'Nama Peserta',
    th_jab: 'Jabatan',
    th_tmp: 'Tempat Kegiatan',
    th_aju: 'Diajukan',
    th_st: 'Status',
    th_prog: 'Progress',
    th_cat: 'Catatan / Aksi',
    newReq: 'Kegiatan baru',
    repDone: 'Laporan terkirim',
    invalid: 'Masih ada isian wajib yang belum lengkap',
    big: 'Ukuran file melebihi 5 MB',
    soon: 'Fitur ini segera hadir',
    max: 'Maksimal 10 orang per pengajuan',
    tplSoon: 'Template belum tersedia',
    in: 'Berhasil masuk',
    out: 'Anda telah keluar',
    reset: 'Kosongkan seluruh isian form?',
    cut: 'Data peserta tambahan akan dihapus. Lanjutkan?',
    accBtn: 'AKUN SAYA',
    tNo: 'Nomor tiket',
    tMod: 'Layanan',
    tAt: 'Dikirim',
    tDoc: 'Dokumen terunggah',
    tPe: 'Jumlah peserta',
    tSt: 'Status',
    wait: 'Menunggu Verifikasi',
    date: 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai',
  },
  en: {
    st_baru: 'Newly Submitted',
    st_verifikasi: 'Document Verification',
    st_proses_kampus: 'PNJ Leadership Process',
    st_setneg: 'Awaiting Setneg',
    st_proses_akhir: 'Permit Issuance',
    st_disetujui: 'Approved',
    st_ditolak: 'Rejected',
    g_proses: 'In Progress',
    g_disetujui: 'Approved',
    g_ditolak: 'Rejected',
    total: 'TOTAL',
    unit: 'requests',
    ppl: 'people',
    j_dosen: 'Lecturer',
    j_tendik: 'Education Staff',
    j_pimp: 'Leadership',
    j_mhs: 'Student',
    more: 'Read more',
    less: 'Show less',
    fill: 'Submit Report',
    btn_sp_setneg: 'Download SP Setneg',
    btn_paspor: 'Apply Passport / Exit Permit',
    pm_need_file: 'Please upload the requirement document (PDF/JPG/PNG, max 5 MB).',
    pm_bad_ext: 'File format must be PDF, JPG, JPEG, or PNG.',
    pm_for_prefix: 'Application for',
    show: 'Showing',
    of: 'of',
    prev: 'Previous',
    next: 'Next',
    page: 'Page',
    hlNone: 'No requests yet',
    hlCap: 'Requests this month',
    hlNew: 'Latest Request',
    lpPick: 'Choose an approved request',
    lpNone: 'No approved requests yet',
    th_no: 'No',
    th_keg: 'Activity Name',
    th_pes: 'Participant',
    th_jab: 'Position',
    th_tmp: 'Location',
    th_aju: 'Submitted',
    th_st: 'Status',
    th_prog: 'Progress',
    th_cat: 'Notes / Action',
    newReq: 'New activity',
    repDone: 'Report submitted',
    invalid: 'Some required fields are incomplete',
    big: 'File exceeds 5 MB',
    soon: 'Coming soon',
    max: 'Maximum 10 people per request',
    tplSoon: 'Template not available yet',
    in: 'Signed in',
    out: 'You have been signed out',
    reset: 'Clear all form fields?',
    cut: 'Additional participant data will be removed. Continue?',
    accBtn: 'MY ACCOUNT',
    tNo: 'Ticket number',
    tMod: 'Service',
    tAt: 'Sent',
    tDoc: 'Documents uploaded',
    tPe: 'Participants',
    tSt: 'Status',
    wait: 'Awaiting Verification',
    date: "End date can't be earlier than the start date",
  },
};

/**
 * ============================================================================
 * 2. FUNGSI BANTUAN UMUM (UTILITIES) & MESIN PENGGANTI BAHASA
 * ============================================================================
 * Penjelasan kode singkat (shorthand) di bawah yang sering membingungkan:
 *
 * - `const $ = (s, r = document) => r.querySelector(s);`
 *   Adalah fungsi pintasan untuk mengambil SATU elemen HTML pertama yang cocok
 *   dengan selector CSS `s` di dalam elemen induk `r` (default-nya seluruh halaman `document`).
 *   Contoh: `$('#loginModal')` sama artinya dengan `document.querySelector('#loginModal')`.
 *
 * - `const $$ = (s, r = document) => [...r.querySelectorAll(s)];`
 *   Adalah fungsi pintasan untuk mengambil SEMUA elemen HTML yang cocok dengan
 *   selector `s`, lalu mengubahnya menjadi Array JavaScript asli menggunakan
 *   operator spread `[...]` supaya bisa langsung di-looping dengan `.forEach()`,
 *   `.map()`, atau `.filter()`.
 *
 * - `const T = (k) => J[lang][k];`
 *   Mengambil teks terjemahan dinamis dari kamus `J` sesuai bahasa yang sedang
 *   aktif (`lang` bernilai `'id'` atau `'en'`).
 *
 * - `const esc = (s) => ...`
 *   Fungsi pengaman XSS (Cross-Site Scripting): mengubah karakter HTML berbahaya
 *   (`&`, `<`, `>`, `"`, `'`) menjadi kode entitas HTML (`&amp;`, `&lt;`, dst.)
 *   sebelum teks dari database/input pengguna dimasukkan ke dalam `.innerHTML`.
 */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
let lang = 'id';
try {
  // Cek apakah pengguna sebelumnya pernah memilih bahasa (disimpan di memori browser localStorage)
  lang = localStorage.getItem('io_lang') || 'id';
} catch (e) {}
let user = null;
const T = (k) => J[lang][k];
const esc = (s) =>
  String(s).replace(
    /[&<>"']/g,
    (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
  );

/**
 * FUNGSI PENERAP TERJEMAHAN KE ELEMEN HTML (applyLang)
 * ----------------------------------------------------------------------------
 * 1. Mencari semua elemen yang memiliki atribut `[data-i18n]`:
 *    - Jika `el.dataset.id` belum pernah disimpan (`undefined`), simpan dulu teks
 *      Bahasa Indonesia aslinya (`el.innerHTML`) ke `el.dataset.id` sebagai cadangan.
 *    - Jika bahasa yang aktif adalah `'en'` dan kuncinya tersedia di kamus `EN`,
 *      tampilkan teks Inggrisnya; jika `'id'`, kembalikan teks dari `el.dataset.id`.
 * 2. Mencari semua kotak input yang memiliki atribut placeholder `[data-i18n-ph]`
 *    dan melakukan mekanisme penggantian teks petunjuk (placeholder) yang sama.
 */
const AUTO_I18N_NORM = {};
Object.keys(AUTO_I18N).forEach((k) => {
  AUTO_I18N_NORM[k.replace(/\s+/g, ' ').trim()] = AUTO_I18N[k];
});

function translateAutoText(raw) {
  if (!raw) return null;
  if (AUTO_I18N_NORM[raw]) return AUTO_I18N_NORM[raw];

  let m;
  if ((m = raw.match(/^(\d+)\s+Berkas$/i))) {
    const n = parseInt(m[1], 10);
    return `${n} ${n === 1 ? 'File' : 'Files'}`;
  }
  if ((m = raw.match(/^(\d+)\s+Berkas\s+Terdaftar$/i))) {
    const n = parseInt(m[1], 10);
    return `${n} Registered ${n === 1 ? 'File' : 'Files'}`;
  }
  if ((m = raw.match(/^(\d+)\s+Berkas\s+Aktif$/i))) {
    const n = parseInt(m[1], 10);
    return `${n} Active ${n === 1 ? 'File' : 'Files'}`;
  }
  if ((m = raw.match(/^(\d+)\s+Berkas\s+Selesai$/i))) {
    const n = parseInt(m[1], 10);
    return `${n} Completed ${n === 1 ? 'File' : 'Files'}`;
  }
  if ((m = raw.match(/^(\d+)\s+Baru$/i))) {
    return `${m[1]} New`;
  }
  if ((m = raw.match(/^Menampilkan\s+(\d+)\s+notifikasi\s+\((\d+)\s+belum\s+dibaca\):$/i))) {
    const total = parseInt(m[1], 10);
    return `Showing ${total} ${total === 1 ? 'notification' : 'notifications'} (${m[2]} unread):`;
  }
  if ((m = raw.match(/^<b>Catatan Admin KUI:<\/b>\s*(.*)$/i))) {
    return `<b>KUI Admin Note:</b> ${m[1]}`;
  }
  return null;
}

function applyLang(root = document) {
  $$('[data-i18n]', root).forEach((el) => {
    if (el.dataset.id === undefined) el.dataset.id = el.innerHTML;
    const key = el.dataset.i18n;
    const rawTrim = el.dataset.id.replace(/\s+/g, ' ').trim();
    if (lang === 'en') {
      const autoHit = translateAutoText(rawTrim);
      if (rawTrim.includes('(0%)') && EN.st_baru_0) el.innerHTML = EN.st_baru_0;
      else if (rawTrim.includes('(20%)') && EN.st_verifikasi_20) el.innerHTML = EN.st_verifikasi_20;
      else if (rawTrim.includes('(40%)') && EN.st_proses_kampus_40) el.innerHTML = EN.st_proses_kampus_40;
      else if (rawTrim.includes('(60%)') && EN.st_setneg_60) el.innerHTML = EN.st_setneg_60;
      else if (rawTrim.includes('(80%)') && EN.st_proses_akhir_80) el.innerHTML = EN.st_proses_akhir_80;
      else if (rawTrim.includes('(100%)') && EN.st_disetujui_100) el.innerHTML = EN.st_disetujui_100;
      else if (EN[key]) el.innerHTML = EN[key];
      else if (autoHit) el.innerHTML = autoHit;
    } else {
      el.innerHTML = el.dataset.id;
    }
  });

  // Terjemahkan seluruh elemen teks antarmuka yang belum memiliki atribut data-i18n
  const autoSelectors = 'h1, h2, h3, h4, p, label, span, b, small, option, summary, th, td, a, div';
  $$(autoSelectors, root).forEach((el) => {
    if (el.hasAttribute('data-i18n')) return;
    if (el.dataset.autoId !== undefined) {
      const translated = lang === 'en' ? translateAutoText(el.dataset.autoKey) : null;
      el.innerHTML = translated || el.dataset.autoId;
      return;
    }
    const raw = el.innerHTML.replace(/\s+/g, ' ').trim();
    const translated = translateAutoText(raw);
    if (raw && translated) {
      el.dataset.autoId = el.innerHTML;
      el.dataset.autoKey = raw;
      if (lang === 'en') el.innerHTML = translated;
    }
  });

  $$('[data-i18n-ph]', root).forEach((el) => {
    if (el.dataset.phid === undefined) el.dataset.phid = el.getAttribute('placeholder') || '';
    const k = el.dataset.i18nPh;
    el.placeholder = lang === 'en' && EN[k] ? EN[k] : el.dataset.phid;
  });

  $$('input[placeholder], textarea[placeholder]', root).forEach((el) => {
    if (el.hasAttribute('data-i18n-ph')) return;
    if (el.dataset.autoPhId === undefined) {
      const ph = (el.getAttribute('placeholder') || '').trim();
      if (ph && AUTO_I18N_PH[ph]) {
        el.dataset.autoPhId = ph;
      }
    }
    if (el.dataset.autoPhId) {
      el.placeholder = lang === 'en' ? AUTO_I18N_PH[el.dataset.autoPhId] : el.dataset.autoPhId;
    }
  });

  $$('[aria-label]', root).forEach((el) => {
    if (el.dataset.autoAriaId === undefined) {
      const ar = (el.getAttribute('aria-label') || '').trim();
      if (ar && AUTO_I18N_ARIA[ar]) {
        el.dataset.autoAriaId = ar;
      }
    }
    if (el.dataset.autoAriaId) {
      el.setAttribute('aria-label', lang === 'en' ? AUTO_I18N_ARIA[el.dataset.autoAriaId] : el.dataset.autoAriaId);
    }
  });
}

function translateMsg(msg) {
  if (!msg || typeof msg !== 'string') return msg;
  const trimMsg = msg.trim();
  if (lang === 'en' && AUTO_I18N_ONCLICK[trimMsg]) return AUTO_I18N_ONCLICK[trimMsg];
  if (lang === 'en' && AUTO_I18N[trimMsg]) return AUTO_I18N[trimMsg];
  return msg;
}

/**
 * FUNGSI PENGUBAH BAHASA AKTIF (setLang)
 * ----------------------------------------------------------------------------
 * Dipanggil ketika tombol "ID" atau "EN" di navbar/drawer diklik:
 * 1. Menyimpan pilihan bahasa (`'id'` atau `'en'`) ke `localStorage` browser.
 * 2. Mengaktifkan highlight (class `'on'`) pada tombol bahasa yang dipilih.
 * 3. Menjalankan `applyLang()`, menyegarkan tampilan drawer akun (`syncAuthUI()`),
 *    menyusun ulang pita teks berjalan (`buildTicker()`), dan merender ulang
 *    grafik serta tabel PDLN (`renderPdln()`) dalam bahasa yang baru dipilih.
 */
function setLang(l) {
  lang = l;
  try {
    localStorage.setItem('io_lang', l);
  } catch (e) {}
  document.documentElement.lang = l;
  $$('[data-lang]').forEach((b) => b.classList.toggle('on', b.dataset.lang === l));
  const pnjRoleSel = document.getElementById('pnjRole');
  if (pnjRoleSel && typeof toggleRegisterPnjRole === 'function') {
    toggleRegisterPnjRole(pnjRoleSel.value);
  }
  if (window.AUTH_STATE?.isLoggedIn && currentRole && typeof changeSystemRole === 'function') {
    changeSystemRole(currentRole, window.PHP_SESSION_USER, false);
  }
  applyLang();
  syncAuthUI();
  buildTicker();
  if (typeof renderPdln === 'function') renderPdln();
}

// Menyusun pita teks berjalan (marquee ticker) di bawah banner beranda dengan mengulang kata sebanyak 6 kali
const TK_WORDS = ['INTERNATIONAL PNJ', 'EXCHANGE', 'COLLABORATION', 'VISITS', 'RESEARCH'];
const TK = { id: TK_WORDS, en: TK_WORDS };
function buildTicker() {
  const tk = $('#tk');
  if (!tk) return;
  const row = TK[lang].map((x) => `<span>${x}</span>`).join('');
  tk.innerHTML = row.repeat(6);
}

/**
 * FUNGSI PEMUNCUL NOTIFIKASI MELAYANG / TOAST (toast)
 * ----------------------------------------------------------------------------
 * Membuat elemen `<div class="toast">` baru berisi pesan `msg` (ditambah class
 * `'warn'` berwarna merah jika `warn === true`), memasukkannya ke wadah `#toasts`
 * di pojok layar, lalu menghapusnya otomatis setelah 3.200 milidetik (3,2 detik).
 */
function toast(msg, warn) {
  const wrap = $('#toasts');
  if (!wrap) return;
  const t = document.createElement('div');
  t.className = 'toast' + (warn ? ' warn' : '');
  t.textContent = translateMsg(msg);
  wrap.appendChild(t);
  setTimeout(() => t.remove(), 3200);
}

/**
 * ============================================================================
 * 3. SISTEM NAVIGASI HALAMAN (ROUTER SPA) & PEMBATASAN AKSES ROLE
 * ============================================================================
 * Aplikasi ini menggunakan sistem navigasi Single Page Application (SPA) berbasis
 * URL Hash (contoh: `#home`, `#outbound`, `#pdln/input`, `#pdln/progress`, `#profile`).
 * Artinya: perpindahan halaman dilakukan dengan menyembunyikan `<section class="page">`
 * yang lama dan memunculkan `<section class="page active">` yang baru tanpa
 * perlu memuat ulang (reload) browser.
 */
const PAGES = ['home', 'outbound', 'inbound', 'pdln', 'login', 'register', 'profile', 'preview-surat'];
const SUBS = ['dash', 'input', 'progress', 'laporan'];
let curPage = 'home',
  curSub = 'dash';

/**
 * FUNGSI PENANDA MENU NAVBAR AKTIF (setNav)
 * ----------------------------------------------------------------------------
 * Mengatur garis bawah aktif pada menu di bar navigasi atas.
 * Mengapa ada perhitungan `faq.getBoundingClientRect().top < window.innerHeight * 0.5`?
 * Karena seksi FAQ berada di bagian bawah halaman Beranda (`#page-home`).
 * Ketika pengguna sedang berada di Beranda lalu menggulir (scroll) layar ke bawah
 * hingga kotak `#faq` melewati setengah tinggi layar (`window.innerHeight * 0.5`),
 * maka highlight di navbar otomatis berpindah dari "Beranda" ke "FAQ"!
 */
function setNav() {
  const faq = $('#faq');
  const homePage = $('#page-home');
  if (homePage && faq) {
    const atFaq = curPage === 'home' && faq.getBoundingClientRect().top < window.innerHeight * 0.5;
    $$('.nav a').forEach((a) =>
      a.classList.toggle('active', atFaq ? a.dataset.page === 'faq' : a.dataset.page === curPage),
    );
  }
}

/**
 * FUNGSI PEMINDAH SUB-PANEL DI DALAM MODUL PDLN (showSub)
 * ----------------------------------------------------------------------------
 * Modul PDLN memiliki 4 sub-panel di dalamnya:
 * - `'dash'`     (`#psub-dash`)     : Dashboard ringkasan & grafik PDLN
 * - `'input'`    (`#psub-input`)    : Formulir Input Pengajuan PDLN
 * - `'progress'` (`#psub-progress`) : Tabel Progress Pengajuan PDLN
 * - `'laporan'`  (`#psub-laporan`)  : Formulir Laporan Kegiatan PDLN
 * Fungsi ini mengaktifkan sub-panel yang dipilih dan langsung menghitung ulang
 * grafik/tabel (`renderPdln()`) atau progress bar pengisian form (`updateProgress()`).
 */
function showSub(sub) {
  curSub = sub;
  $$('.psub').forEach((x) => x.classList.toggle('active', x.id === 'psub-' + sub));
  $$('.psb-main a').forEach((a) => a.classList.toggle('active', a.dataset.sub === sub));
  if (sub === 'dash' || sub === 'progress') renderPdln();
  if (sub === 'input') {
    const fPdln = $('#f-pdln');
    if (fPdln) updateProgress(fPdln);
    enforceRoleFormRestrictions();
  } else if (sub === 'laporan') {
    const fLap = $('#f-laporan');
    if (fLap) updateProgress(fLap);
    enforceRoleFormRestrictions();
  }
}

/**
 * FUNGSI PENGGULIR LAYAR KE AKORDEON PANDUAN / TEMPLATE PDLN (scrollToAcc)
 * ----------------------------------------------------------------------------
 * Ketika pengguna mengklik tombol "Panduan" atau "Template" di sub-bar PDLN:
 * 1. Membuka elemen akordeon `<details id="acc-panduan">` atau `<details id="acc-template">`
 *    dengan mengatur `d.open = true`.
 * 2. Menghitung jarak kompensasi tinggi header (`off`) yang merupakan jumlah
 *    tinggi navbar atas (`.top`) + tinggi sub-bar PDLN (`#psubbar`) + jarak 14px,
 *    supaya judul akordeon tidak tertutup oleh header yang menempel (sticky) di atas layar.
 */
function scrollToAcc(id) {
  const d = $('#acc-' + id);
  if (!d) return;
  d.open = true;
  const off = ($('.top').offsetHeight || 0) + ($('#psubbar').offsetHeight || 0) + 14;
  setTimeout(
    () =>
      window.scrollTo({
        top: d.getBoundingClientRect().top + window.scrollY - off,
        behavior: 'smooth',
      }),
    60,
  );
}

/**
 * FUNGSI ROUTER UTAMA PERPINDAHAN HALAMAN (go)
 * ----------------------------------------------------------------------------
 * Fungsi ini dipanggil setiap kali pengguna mengklik tombol/link beratribut
 * `data-go="..."` atau ketika hash URL di browser berubah.
 *
 * Tahapan logika di dalamnya:
 * 1. Memecah alamat tujuan berdasarkan garis miring `/` menjadi `[base, sub]`.
 *    Contoh: `go('pdln/progress')` -> `base = 'pdln'`, `sub = 'progress'`.
 * 2. Pengecekan Hak Akses Role (`if (user && user.role)`):
 *    - Jika menuju `'outbound'` tetapi role user bukan `'mahasiswa'` (misal Dosen/Tendik),
 *      munculkan pesan toast peringatan dan batalkan perpindahan halaman.
 *    - Jika menuju `'pdln'` tetapi role user adalah `'eksternal'` (Tamu Luar),
 *      munculkan pesan toast peringatan dan batalkan perpindahan halaman.
 * 3. Mengaktifkan `<section class="page" id="page-{base}">` yang sesuai.
 * 4. Jika `base === 'pdln'`, atur sub-panel (`dash`, `input`, `progress`, `laporan`)
 *    atau gulir layar ke akordeon (`panduan`, `template`).
 * 5. Jika `base === 'profile'`, panggil `switchProfileTab(sub || 'profil')` untuk
 *    membuka tab Profil Pengguna, Riwayat Pengajuan, atau Pusat Notifikasi.
 * 6. Memperbarui URL di address bar browser dengan `history.replaceState(null, '', '#' + hash)`.
 */
function go(p) {
  closeDrawer();
  const appPrefix = window.APP_PREFIX || '';
  let [base, sub] = String(p || '').split('/');

  if (base === 'login') {
    const loginSection = $('#page-login');
    if (loginSection) {
      curPage = 'login';
      $$('.page').forEach((x) => x.classList.toggle('active', x.id === 'page-login'));
      setNav();
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }
    window.location.href = appPrefix + 'process/auth-login.php';
    return;
  }
  if (base === 'register') {
    const regSection = $('#page-register');
    if (regSection) {
      curPage = 'register';
      $$('.page').forEach((x) => x.classList.toggle('active', x.id === 'page-register'));
      setNav();
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }
    window.location.href = appPrefix + 'process/auth-register.php';
    return;
  }

  const pageMap = {
    home: appPrefix + 'index.php',
    outbound: appPrefix + 'outbound-user.php',
    inbound: appPrefix + 'inbound-user.php',
    pdln: appPrefix + 'pdln-user.php',
    faq: appPrefix + 'index.php#faq',
    login: appPrefix + 'process/auth-login.php',
    register: appPrefix + 'process/auth-register.php',
    profile: appPrefix + 'profil-user/index.php',
  };

  if (base === 'faq') {
    const faqEl = $('#page-home #faq');
    if (faqEl && curPage === 'home') {
      faqEl.scrollIntoView({ behavior: 'smooth' });
      setNav();
      return;
    }
    window.location.href = pageMap.faq;
    return;
  }

  if (base === 'profile') {
    if (sub === 'pengajuan') {
      if (!$('#pane-pengajuan')) {
        window.location.href = appPrefix + 'profil-user/index.php?tab=pengajuan';
        return;
      }
    } else if (sub === 'notifikasi') {
      if (!$('#pane-notifikasi')) {
        window.location.href = appPrefix + 'profil-user/index.php?tab=notifikasi';
        return;
      }
    } else {
      if (!$('#pane-profil')) {
        window.location.href = appPrefix + 'profil-user/index.php?tab=profil';
        return;
      }
    }
    const profPage = $('#page-profile');
    if (!profPage) {
      window.location.href = appPrefix + 'profil-user/index.php';
      return;
    }
    if (typeof switchProfileTab === 'function') {
      switchProfileTab(sub || 'profil');
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
    return;
  }

  if (!PAGES.includes(base)) base = 'home';
  const targetSection = $('#page-' + base);
  if (!targetSection && pageMap[base]) {
    const hashSuffix = sub ? '#' + base + '/' + sub : '';
    window.location.href = pageMap[base] + hashSuffix;
    return;
  }

  const changed = curPage !== base;
  curPage = base;
  if (targetSection) {
    $$('.page').forEach((x) => x.classList.toggle('active', x.id === 'page-' + base));
  }
  setNav();
  let hash = base;
  if (base === 'pdln') {
    const isGuest = !window.AUTH_STATE?.isLoggedIn;
    const activeRole = String(window.AUTH_STATE?.role || user?.role || '').toLowerCase();
    const pdlnRestricted =
      !isGuest &&
      activeRole &&
      !ROLE_FORM_RULES.pdln.allowed.includes(activeRole);

    const pdlnSubTerkunci = ['input', 'laporan', 'panduan', 'template'];
    if ((isGuest || pdlnRestricted) && sub && pdlnSubTerkunci.includes(sub)) {
      showSub('dash');
      if (isGuest) {
        const loginModal = document.getElementById('loginModal');
        if (loginModal) loginModal.classList.add('open');
      } else {
        openRoleAccessModal('pdln');
      }
      hash = 'pdln';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
      const aux = sub === 'panduan' || sub === 'template';
      if (aux) {
        const sw = curSub !== 'dash';
        if (sw) showSub('dash');
        hash = 'pdln/' + sub;
        setTimeout(() => scrollToAcc(sub), changed || sw ? 150 : 0);
      } else {
        showSub(SUBS.includes(sub) ? sub : 'dash');
        hash = curSub === 'dash' ? 'pdln' : 'pdln/' + curSub;
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    }
  } else {
    if (base === 'outbound') {
      const fOut = $('#f-outbound');
      if (fOut) updateProgress(fOut);
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
  if (sub && location.hash !== '#' + hash) history.replaceState(null, '', '#' + hash);
}
window.addEventListener('scroll', setNav, { passive: true });
document.addEventListener('click', (e) => {
  const g = e.target.closest('[data-go]');
  if (g) {
    e.preventDefault();
    go(g.dataset.go);
  }
});

/**
 * ============================================================================
 * 4. PANEL SAMPING (DRAWER AKUN), MODAL POP-UP, & TAMPILAN STATUS LOGIN
 * ============================================================================
 * Mengatur pembukaan/penutupan panel menu akun di sisi kanan (`#drawer`)
 * beserta latar belakang redup (`#scrim`), penutupan dengan tombol `Escape`
 * di keyboard, dan penyelarasan identitas pengguna di header/drawer (`syncAuthUI`).
 */
const drawer = $('#drawer'),
  scrim = $('#scrim');
function openDrawer() {
  if (drawer) {
    drawer.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
  }
  if (scrim) {
    scrim.classList.add('on');
  }
}
function closeDrawer() {
  if (drawer) {
    drawer.classList.remove('open');
    drawer.setAttribute('aria-hidden', 'true');
  }
  if (scrim) {
    scrim.classList.remove('on');
  }
}
const burgerBtn = $('#burger'),
  drawerCloseBtn = $('#drawerClose');
if (burgerBtn) burgerBtn.onclick = openDrawer;
if (drawerCloseBtn) drawerCloseBtn.onclick = closeDrawer;
if (scrim) scrim.onclick = closeDrawer;

// Tutup drawer maupun pop-up modal yang sedang terbuka jika pengguna menekan tombol Escape (Esc)
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    closeDrawer();
    $$('.modal.open').forEach((m) => m.classList.remove('open'));
  }
});
$$('[data-soon]').forEach((b) => (b.onclick = () => toast(T('soon'))));
$$('[data-lang]').forEach((b) => (b.onclick = () => setLang(b.dataset.lang)));

function openModal(id) {
  const m = $('#' + id);
  if (m) m.classList.add('open');
}
$$('.modal').forEach((m) =>
  m.addEventListener('mousedown', (e) => {
    if (e.target === m) m.classList.remove('open');
  }),
);
$$('[data-close]').forEach((b) => (b.onclick = () => b.closest('.modal').classList.remove('open')));

/**
 * FUNGSI PENYELARAS TAMPILAN STATUS LOGIN DI DRAWER & BERANDA (syncAuthUI)
 * ----------------------------------------------------------------------------
 * Memeriksa apakah objek `user` sudah terisi (artinya pengguna sedang login):
 * - Jika SUDAH LOGIN (`if (user)`):
 *   1. Mengambil huruf pertama nama user (`user.name[0].toUpperCase()`) untuk avatar.
 *   2. Menampilkan nama lengkap dan nomor induk (NIM/NIP/Paspor) di drawer.
 *   3. Mengubah tombol di bawah drawer menjadi tombol merah "Logout".
 *   4. Mengubah tombol "LOGIN" di banner Beranda menjadi "AKUN SAYA" (`accBtn`).
 *   5. Menambahkan titik indikator aktif (`.dot`) pada tombol burger di kanan atas.
 * - Jika BELUM LOGIN (`else`):
 *   Mengembalikan avatar menjadi `'?'`, teks menjadi "Belum masuk", dan tombol menjadi "Login".
 */
function syncAuthUI() {
  const av = $('#avatar'),
    nm = $('#uName'),
    mt = $('#uMeta'),
    ab = $('#authBtn'),
    hb = $('#heroLogin');
  if (user) {
    if (av) {
      av.textContent = user.name[0].toUpperCase();
      av.classList.remove('guest');
    }
    if (nm) {
      nm.removeAttribute('data-i18n');
      nm.textContent = user.name;
    }
    if (mt) {
      mt.removeAttribute('data-i18n');
      mt.textContent = user.id;
    }
    if (ab) {
      ab.className = 'btn danger';
      ab.removeAttribute('data-i18n');
      ab.textContent = 'Logout';
    }
    if (hb) hb.textContent = T('accBtn');
    const bg = $('#burger');
    if (bg) bg.classList.add('dot');
  } else {
    if (av) {
      av.textContent = '?';
      av.classList.add('guest');
    }
    if (nm) {
      nm.setAttribute('data-i18n', 'belum');
      nm.innerHTML = lang === 'en' ? EN.belum : 'Belum masuk';
    }
    if (mt) {
      mt.setAttribute('data-i18n', 'silakan');
      mt.innerHTML = lang === 'en' ? EN.silakan : 'Silakan login untuk melanjutkan';
    }
    if (ab) {
      ab.className = 'btn slate';
      ab.setAttribute('data-i18n', 'm_login');
      ab.textContent = lang === 'en' ? EN.m_login : 'Login';
    }
    if (hb) hb.textContent = 'LOGIN';
    const bg = $('#burger');
    if (bg) bg.classList.remove('dot');
  }
}

const abBtn = $('#authBtn'),
  hlBtn = $('#heroLogin');
if (abBtn && abBtn.tagName !== 'A')
  abBtn.onclick = () => {
    if (user) {
      alertLogout();
    } else {
      closeDrawer();
      go('login');
    }
  };
if (hlBtn)
  hlBtn.onclick = () => {
    if (user) openDrawer();
    else go('login');
  };

/**
 * VALIDASI & INTERAKSI HALAMAN AUTENTIKASI (LOGIN, IKON MATA PASSWORD, & REGISTRASI)
 * ----------------------------------------------------------------------------
 * 1. Validasi Form Login (`#f-login`):
 *    Mencegah pengiriman form ke server jika kolom identitas atau kata sandi
 *    masih kosong, serta memberi bingkai merah (`.invalid`) pada kotak yang kosong.
 * 2. Tombol MataLihat Password (`.btn-eye`):
 *    Mengubah atribut `type="password"` menjadi `type="text"` saat diklik agar
 *    pengguna dapat memeriksa ketikan kata sandinya.
 * 3. Perpindahan Tab Kategori Registrasi (`.reg-cat-card`):
 *    Berpindah antara formulir pendaftaran "Sivitas PNJ" (`#pane-pnj`) dan
 *    "Mahasiswa Luar / Eksternal" (`#pane-ext`).
 */
const fLogin = $('#f-login');
if (fLogin) {
  fLogin.addEventListener('submit', (e) => {
    const idInput = $('#loginUser'),
      passInput = $('#loginPassword');
    const id = idInput ? idInput.value.trim() : '';
    const pass = passInput ? passInput.value.trim() : '';
    let valid = true;

    if (!id) {
      if (idInput) idInput.closest('.f').classList.add('invalid');
      valid = false;
    } else if (idInput) {
      idInput.closest('.f').classList.remove('invalid');
    }
    if (!pass) {
      if (passInput) passInput.closest('.f').classList.add('invalid');
      valid = false;
    } else if (passInput) {
      passInput.closest('.f').classList.remove('invalid');
    }
    if (!valid) {
      e.preventDefault();
      toast(T('invalid') || 'Silakan lengkapi kolom yang wajib diisi', true);
    }
  });
}

// Fitur tombol ikon mata untuk menampilkan atau menyembunyikan teks kata sandi
document.addEventListener('click', (e) => {
  const eyeBtn = e.target.closest('.btn-eye');
  if (!eyeBtn) return;
  const targetId = eyeBtn.dataset.toggle;
  const input = targetId ? $('#' + targetId) : eyeBtn.previousElementSibling;
  if (!input) return;
  if (input.type === 'password') {
    input.type = 'text';
    eyeBtn.classList.add('show');
  } else {
    input.type = 'password';
    eyeBtn.classList.remove('show');
  }
});

// Fitur berpindah kartu pilihan kategori registrasi (Sivitas PNJ vs Mahasiswa Luar)
document.addEventListener('click', (e) => {
  const tabBtn = e.target.closest('.reg-cat-card');
  if (!tabBtn) return;
  const targetPaneId = tabBtn.dataset.target;
  if (!targetPaneId) return;

  $$('.reg-cat-card').forEach((b) => {
    const isCur = b === tabBtn;
    b.classList.toggle('active', isCur);
    b.setAttribute('aria-selected', isCur ? 'true' : 'false');
  });

  $$('.reg-pane').forEach((p) => {
    p.classList.toggle('active', p.id === targetPaneId);
  });
});

/**
 * FUNGSI PENGATUR SUB-FORM REGISTRASI SIVITAS PNJ (toggleRegisterPnjRole)
 * ----------------------------------------------------------------------------
 * Menampilkan blok input yang sesuai dengan pilihan dropdown Status Sivitas
 * (`mahasiswa`, `dosen`, atau `tendik`), serta me-nonaktifkan (`el.disabled = true`)
 * semua input pada 2 blok lainnya supaya tidak ikut divalidasi dan tidak ikut
 * terkirim saat form pendaftaran di-submit.
 */
function toggleRegisterPnjRole(roleVal) {
  const mhsBox = document.getElementById('reg-fields-mahasiswa');
  const dsnBox = document.getElementById('reg-fields-dosen');
  const tdkBox = document.getElementById('reg-fields-tendik');
  const placeholder = document.getElementById('reg-role-placeholder');
  const secTitle = document.getElementById('reg-pnj-sec-title');
  if (!mhsBox || !dsnBox || !tdkBox) return;

  const validRoles = ['mahasiswa', 'dosen', 'tendik'];
  const hasValidRole = validRoles.includes(roleVal);

  if (placeholder) {
    placeholder.classList.toggle('is-hidden', hasValidRole);
    placeholder.style.display = '';
  }

  const sections = {
    mahasiswa: mhsBox,
    dosen: dsnBox,
    tendik: tdkBox,
  };

  Object.keys(sections).forEach((key) => {
    const box = sections[key];
    const isActive = key === roleVal;
    box.classList.toggle('is-hidden', !isActive);
    box.style.display = '';
    $$('input, select, textarea', box).forEach((el) => {
      el.disabled = !isActive;
      const f = el.closest('.f');
      if (f) f.classList.remove('invalid');
    });
  });

  if (secTitle) {
    let titleId = 'Data Sivitas PNJ';
    if (roleVal === 'mahasiswa') titleId = 'Data Sivitas PNJ — Mahasiswa';
    else if (roleVal === 'dosen') titleId = 'Data Sivitas PNJ — Dosen';
    else if (roleVal === 'tendik') titleId = 'Data Sivitas PNJ — Tenaga Kependidikan';
    secTitle.dataset.autoId = titleId;
    secTitle.dataset.autoKey = titleId;
    secTitle.textContent = lang === 'en' && AUTO_I18N[titleId] ? AUTO_I18N[titleId] : titleId;
  }
}

/**
 * VALIDASI FORM PENDAFTARAN SEBELUM DIKIRIM KE SERVER (f-register-pnj & f-register-ext)
 * ----------------------------------------------------------------------------
 * Memeriksa seluruh input aktif yang wajib diisi (`!c.disabled && c.required`):
 * 1. Memastikan format email valid (`c.checkValidity()`).
 * 2. Memastikan panjang kata sandi minimal 8 karakter (`c.value.length >= 8`).
 * 3. Memastikan `password_confirmation` sama persis dengan `password`.
 * 4. Memastikan kotak centang pernyataan persetujuan (`terms_pnj` / `terms_ext`) sudah dicentang.
 */
['f-register-pnj', 'f-register-ext'].forEach((fid) => {
  const form = $('#' + fid);
  if (!form) return;
  form.addEventListener('submit', (e) => {
    if (fid === 'f-register-pnj') {
      const roleSel = $('#pnjRole', form);
      if (roleSel && !roleSel.value) {
        e.preventDefault();
        const fWrap = roleSel.closest('.f');
        if (fWrap) fWrap.classList.add('invalid');
        toast(
          lang === 'en'
            ? 'Please select your Community Status (Student, Lecturer, or Education Staff) first!'
            : 'Silakan pilih Status Sivitas (Mahasiswa, Dosen, atau Tendik) terlebih dahulu!',
          true,
        );
        roleSel.focus();
        return;
      }
    }

    let first = null;
    let passMismatch = false;
    $$('.f', form).forEach((f) => {
      const c = $('input:not([type=checkbox]),select,textarea', f);
      if (!c || c.disabled || !c.required) {
        f.classList.remove('invalid');
        return;
      }
      let ok = c.value.trim() !== '';
      if (ok && c.type === 'email') ok = c.checkValidity();
      if (ok && c.name === 'password' && c.value.length < 8) ok = false;
      if (c.name === 'password_confirmation') {
        const orig = $('input[name=password]', form);
        if (orig && orig.value !== c.value) {
          ok = false;
          passMismatch = true;
        }
      }
      f.classList.toggle('invalid', !ok);
      if (!ok && !first) first = f;
    });

    if (first) {
      e.preventDefault();
      if (passMismatch) {
        toast(lang === 'en' ? 'Password confirmation does not match!' : 'Konfirmasi kata sandi tidak cocok!', true);
      } else {
        toast(T('invalid') || 'Silakan lengkapi formulir pendaftaran dengan benar', true);
      }
      const targetInput = $('input,select,textarea', first);
      if (targetInput) targetInput.focus();
      return;
    }

    const terms = $('input[type=checkbox][required]', form);
    if (terms && !terms.checked) {
      e.preventDefault();
      toast(
        lang === 'en'
          ? 'Please check the declaration agreement box first'
          : 'Silakan centang pernyataan persetujuan terlebih dahulu',
        true,
      );
    }
  });
});

/**
 * KOMPONEN SLIDER GALERI FOTO BERANDA (#galTrack)
 * ----------------------------------------------------------------------------
 * Penjelasan rumus perhitungan posisi geser (scroll) pada galeri:
 * - `step()`: Menghitung jarak piksel dari tepi kiri kartu ke-1 (`slides[0].offsetLeft`)
 *   ke tepi kiri kartu ke-2 (`slides[1].offsetLeft`). Nilai inilah yang dipakai
 *   sebagai jarak 1 kali geser saat tombol Next/Prev ditekan.
 * - `atEnd()`: Mengecek apakah posisi scroll saat ini ditambah lebar layar galeri
 *   (`tr.scrollLeft + tr.clientWidth`) sudah mencapai lebar total seluruh foto
 *   (`tr.scrollWidth - 6`). Jika sudah mentok di kanan dan tombol Next ditekan,
 *   galeri akan memutar kembali ke foto pertama (`left: 0`).
 * - `idx()`: Membagi posisi scroll saat ini (`tr.scrollLeft`) dengan lebar 1 langkah
 *   (`step()`) lalu membulatkannya (`Math.round`) untuk mengetahui foto keberapa
 *   yang sedang tampil, lalu menuliskannya ke indikator `01 / 05` (`#galCnt`).
 */
(function () {
  const tr = $('#galTrack');
  if (!tr) return;
  const slides = $$('.slide', tr),
    n = slides.length,
    cnt = $('#galCnt');
  if (!cnt || n === 0) return;
  const step = () =>
    slides.length > 1
      ? slides[1].offsetLeft - slides[0].offsetLeft || slides[0].offsetWidth + 16
      : tr.clientWidth;
  const atEnd = () => tr.scrollLeft + tr.clientWidth >= tr.scrollWidth - 6;
  const pad = (v) => String(v).padStart(2, '0');
  let paused = false;
  function idx() {
    return Math.min(n - 1, Math.max(0, Math.round(tr.scrollLeft / step())));
  }
  function show() {
    if (cnt) cnt.textContent = pad(atEnd() ? n : idx() + 1) + ' / ' + pad(n);
  }
  function to(i) {
    i = Math.max(0, Math.min(n - 1, i));
    tr.scrollTo({ left: i * step(), behavior: 'smooth' });
  }
  function next() {
    if (atEnd()) tr.scrollTo({ left: 0, behavior: 'smooth' });
    else to(idx() + 1);
  }
  function prev() {
    if (tr.scrollLeft < 6) tr.scrollTo({ left: tr.scrollWidth, behavior: 'smooth' });
    else to(idx() - 1);
  }
  const gNext = $('#galNext'),
    gPrev = $('#galPrev');
  if (gNext) gNext.onclick = next;
  if (gPrev) gPrev.onclick = prev;
  tr.addEventListener('scroll', show, { passive: true });
  window.addEventListener('resize', show);
  show();

  slides.forEach((s) =>
    s.addEventListener('click', (e) => {
      const was = s.classList.contains('open');
      slides.forEach((x) => x.classList.remove('open'));
      if (!was) s.classList.add('open');
      e.stopPropagation();
    }),
  );
  slides.forEach((s) =>
    s.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        s.click();
      }
    }),
  );
  document.addEventListener('click', () => slides.forEach((x) => x.classList.remove('open')));

  const rm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  ['mouseenter', 'focusin', 'touchstart'].forEach((ev) =>
    tr.addEventListener(ev, () => (paused = true), { passive: true }),
  );
  ['mouseleave', 'focusout'].forEach((ev) => tr.addEventListener(ev, () => (paused = false)));
  if (!rm)
    setInterval(() => {
      const homePage = $('#page-home');
      if (
        !paused &&
        !document.hidden &&
        homePage &&
        homePage.classList.contains('active') &&
        !$('.slide.open')
      )
        next();
    }, 4500);
})();

/**
 * PROSES PENGIRIMAN TIKET PERTANYAAN FAQ (index.php -> process/ticket-submit.php)
 * ----------------------------------------------------------------------------
 * 1. Memvalidasi isian wajib Nama, Email, Topik, dan Isi Pertanyaan pada #tktForm.
 * 2. Mengirim data ke process/ticket-submit.php via fetch() agar tersimpan ke tabel
 *    tiket_bantuan di PostgreSQL dan muncul di halaman Admin (page-admin/ticketing.php).
 * 3. Menampilkan nomor tiket resmi (TKT-YYYY-XXXX) pada kartu konfirmasi #tkDone.
 */
(function () {
  const form = $('#tktForm');
  if (!form) return;
  const wrap = $('#tkWrap'),
    done = $('#tkDone');
  const clear = (e) => {
    const f = e.target.closest('.f');
    if (f) f.classList.remove('invalid');
  };
  form.addEventListener('input', clear);
  form.addEventListener('change', clear);
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    let first = null;
    $$('.f', form).forEach((f) => {
      const c = $('input,select,textarea', f);
      if (!c || !c.required) return;
      let ok = c.value.trim() !== '';
      if (ok && c.type === 'email') ok = c.checkValidity();
      f.classList.toggle('invalid', !ok);
      if (!ok && !first) first = f;
    });
    if (first) {
      toast(T('invalid'), true);
      $('input,select,textarea', first).focus();
      return;
    }

    const submitBtn = $('button[type="submit"]', form);
    if (submitBtn) submitBtn.disabled = true;

    try {
      const targetUrl = form.getAttribute('action') || ((window.APP_PREFIX || '') + 'process/ticket-submit.php');
      const res = await fetch(targetUrl, {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: new FormData(form)
      });
      const hasil = await res.json().catch(() => null);
      if (!res.ok || !hasil || !hasil.berhasil) {
        toast((hasil && hasil.pesan) ? hasil.pesan : T('invalid'), true);
        return;
      }

      const tkNo = $('#tkNo'),
        tkMail = $('#tkMail');
      if (tkNo) tkNo.textContent = hasil.kode_tiket || ('TKT-2026-' + String(Math.floor(1000 + Math.random() * 9000)));
      if (tkMail) tkMail.textContent = hasil.email || $('input[type=email]', form).value.trim();
      if (wrap) wrap.hidden = true;
      if (done) done.hidden = false;
    } catch (err) {
      toast('Gagal mengirim tiket pertanyaan. Periksa koneksi Anda.', true);
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });
  const tkAgain = $('#tkAgain');
  if (tkAgain) {
    tkAgain.onclick = () => {
      form.reset();
      $$('.f.invalid', form).forEach((f) => f.classList.remove('invalid'));
      if (done) done.hidden = true;
      if (wrap) wrap.hidden = false;
      const loggedUser = window.PHP_SESSION_USER || user;
      $$('[data-auto=email]', form).forEach((i) => {
        if (loggedUser && (loggedUser.email_pnj || loggedUser.email)) {
          i.value = loggedUser.email_pnj || loggedUser.email;
        } else if (user && user.id && user.id.includes('@')) {
          i.value = user.id;
        }
      });
      $$('[data-auto=name]', form).forEach((i) => {
        if (loggedUser && (loggedUser.nama_lengkap || loggedUser.full_name || loggedUser.name)) {
          i.value = loggedUser.nama_lengkap || loggedUser.full_name || loggedUser.name;
        }
      });
    };
  }
})();

/**
 * ============================================================================
 * 5. PENANGANAN FORMULIR, UPLOAD FILE DRAG & DROP, DAN PERHITUNGAN PROGRESS BAR
 * ============================================================================
 * Bagian ini mengatur perilaku cerdas pada seluruh formulir layanan (Outbound,
 * Inbound, PDLN, dan Laporan Kegiatan):
 *
 * 1. `enhance(root)`:
 *    - Menyisipkan pesan peringatan `<small class="err">` secara otomatis ke
 *      setiap pembungkus input `.f` yang belum memilikinya.
 *    - Mengatur batas tanggal paling awal (`i.min`) untuk input tanggal mulai
 *      (`data-role="start"`) menjadi tanggal hari ini (`new Date().toISOString().slice(0, 10)`).
 *
 * 2. `updateDrop(inp)`:
 *    - Mengelola kotak unggah dokumen Drag & Drop (`.drop`).
 *    - Memeriksa ukuran file yang dipilih: `5 * 1048576` Byte = 5 MB (karena 1 MB = 1.048.576 Byte).
 *      Jika melebihi 5 MB, munculkan peringatan toast merah dan kosongkan kembali input file-nya.
 *    - Jika valid, tampilkan nama file beserta ukurannya dalam satuan KB dan tombol hapus (`✕`).
 */
function enhance(root) {
  $$('.f', root).forEach((f) => {
    if (!f.querySelector('.err'))
      f.insertAdjacentHTML(
        'beforeend',
        '<small class="err" data-i18n="err_req">Wajib diisi atau format belum sesuai</small>',
      );
  });
  $$('input[type=date]', root).forEach((i) => {
    if (i.dataset.role === 'start') i.min = new Date().toISOString().slice(0, 10);
  });
  applyLang(root);
}

function dropHTML(k, label, req, nameAttr = '') {
  const nm = nameAttr ? `name="${nameAttr}"` : '';
  return `<div class="f"><div class="lrow"><label data-i18n="${k}">${label}
  </label></div><div class="drop"><input type="file" ${nm} ${req ? 'required' : ''} accept=".pdf,.jpg,.jpeg,.png">
  <div class="drop-ui"><span class="ico"></span><span class="dz-t" data-i18n="drop_t">Pilih file atau seret ke sini</span>
  <small class="mono" data-i18n="drop_h">PDF / JPG / PNG · maks 5 MB</small></div><ul class="files"></ul></div></div>`;
}

function updateDrop(inp) {
  const d = inp.closest('.drop'),
    ul = $('.files', d),
    f = inp.files[0];
  // Tolak file jika ukurannya melebihi 5 MB (5 * 1.048.576 Byte)
  if (f && f.size > 5 * 1048576) {
    toast(T('big'), true);
    inp.value = '';
    return updateDrop(inp);
  }
  if (f) {
    d.classList.add('has');
    ul.innerHTML = `<li><span>${esc(f.name)}</span><em>${Math.max(1, Math.round(f.size / 1024))} KB</em><button type="button" class="rm" aria-label="Remove">✕</button></li>`;
  } else {
    d.classList.remove('has');
    ul.innerHTML = '';
  }
}

// Ketika tanggal mulai (data-role="start") diubah, otomatis kunci batas minimal tanggal selesai (data-role="end")
document.addEventListener('change', (e) => {
  const t = e.target;
  if (t.matches('.drop input[type=file]')) updateDrop(t);
  if (t.matches('input[data-role=start]')) {
    const form = t.closest('form');
    const end = $('input[data-role=end]', form);
    if (end) {
      end.min = t.value || '';
      if (end.value && t.value && end.value < t.value) end.value = '';
    }
  }
});

// Ketika tombol hapus (✕) pada daftar file unggahan diklik, kosongkan input file dan hitung ulang progress bar form
document.addEventListener('click', (e) => {
  const rm = e.target.closest('.files .rm');
  if (rm) {
    e.preventDefault();
    const inp = $('input[type=file]', rm.closest('.drop'));
    inp.value = '';
    updateDrop(inp);
    inp.dispatchEvent(new Event('input', { bubbles: true }));
  }
});

['dragenter', 'dragover'].forEach((ev) =>
  document.addEventListener(ev, (e) => {
    const d = e.target.closest && e.target.closest('.drop');
    if (d) d.classList.add('over');
  }),
);
['dragleave', 'drop'].forEach((ev) =>
  document.addEventListener(ev, (e) => {
    const d = e.target.closest && e.target.closest('.drop');
    if (d) d.classList.remove('over');
  }),
);

// Mengaktifkan kotak teks "Program Lainnya" hanya ketika radio button bernilai 'Other' dipilih
function syncProgramOther(form) {
  if (!form) return;
  const radios = $$('input[type=radio][name="program_internasional"]', form);
  const otherInp = $('input[name="program_lainnya"]', form);
  if (!radios.length || !otherInp) return;
  const checked = radios.find((r) => r.checked);
  const isOther = checked && checked.value === 'Other';
  otherInp.disabled = !isOther;
  otherInp.required = Boolean(isOther);
  if (!isOther) {
    otherInp.value = '';
  }
}

/**
 * MENGUMPULKAN DAFTAR INPUT WAJIB AKTIF UNTUK PERHITUNGAN PROGRESS BAR (requiredCtl)
 * ----------------------------------------------------------------------------
 * Mengapa fungsi ini menggunakan `new Set()` (`seenRadioGroups`)?
 * Karena satu kelompok tombol pilihan radio (`input[type="radio"]`) bisa terdiri
 * dari beberapa elemen HTML dengan atribut `name` yang sama, padahal dihitungnya
 * hanya sebagai 1 pertanyaan wajib.
 * Selector `:not(:disabled)` juga sangat krusial di sini: ia memastikan input
 * milik role yang sedang disembunyikan (misal blok Dosen saat yang login Mahasiswa)
 * tidak ikut dihitung sebagai pembagi persentase progress bar!
 */
function requiredCtl(form) {
  syncProgramOther(form);
  const raw = $$('input[required]:not(:disabled),select[required]:not(:disabled),textarea[required]:not(:disabled)', form);
  const list = [];
  const seenRadioGroups = new Set();
  raw.forEach((el) => {
    if (el.type === 'radio') {
      const grpName = el.name || el.id;
      if (grpName) {
        if (seenRadioGroups.has(grpName)) return;
        seenRadioGroups.add(grpName);
      }
      list.push(el);
    } else {
      list.push(el);
    }
  });
  return list;
}

/**
 * MEMERIKSA APAKAH SUATU KOTAK INPUT SUDAH TERISI DENGAN BENAR (isFilled)
 * ----------------------------------------------------------------------------
 * Memeriksa kelengkapan 1 elemen input berdasarkan tipenya:
 * - Jika `type="file"`     : harus sudah ada minimal 1 file yang dipilih (`c.files.length > 0`).
 * - Jika `type="radio"`    : salah satu radio dalam grup `c.name` yang sama harus sudah terpilih.
 * - Jika `type="email"`    : tidak boleh kosong dan format emailnya harus valid (`c.checkValidity()`).
 * - Jika memiliki `data-max` (misal IPK maks 4.00): angkanya harus berada di antara 0 sampai batas maksimal.
 * - Jika `data-role="end"` (tanggal pulang/selesai): tidak boleh lebih awal dari tanggal berangkat/mulai.
 */
function isFilled(c) {
  if (c.type === 'file') return c.files.length > 0;
  if (c.type === 'radio') {
    const form = c.closest('form') || document;
    if (c.name) {
      return $$('input[type=radio]', form).some((r) => r.name === c.name && r.checked);
    }
    return c.checked;
  }
  if (c.type === 'checkbox') return c.checked;
  let ok = c.value.trim() !== '';
  if (ok && c.type === 'email') ok = c.checkValidity();
  if (ok && c.dataset.max) {
    const v = parseFloat(c.value.replace(',', '.'));
    ok = !isNaN(v) && v >= 0 && v <= parseFloat(c.dataset.max);
  }
  if (ok && c.dataset.role === 'end') {
    const form = c.closest('form');
    const s = form ? $('input[data-role=start]', form) : null;
    if (s && s.value && c.value < s.value) ok = false;
  }
  return ok;
}

/**
 * PROSES PERHITUNGAN PROGRESS BAR FORMULIR (outbound-user.php, inbound-user.php, pdln-user.php)
 * ----------------------------------------------------------------------------
 * - Menghitung persentase (input wajib terisi valid / total input wajib aktif) * 100
 *   lalu memperbarui lebar bar dan teks persen pada elemen .progress.
 * - Jika form sedang dikunci karena pembatasan role (.form-locked, misal user eksternal
 *   membuka form Outbound), progress bar otomatis direset ke 0%.
 */
function updateProgress(form) {
  if (!form || form.id === 'f-outbound-edit') return;
  const wrap = form.closest('.wrap');
  if (!wrap) return;
  const pg = wrap.querySelector('.progress');
  if (!pg) return;
  const iEl = $('i', pg),
    bEl = $('b', pg);

  if (form.classList.contains('form-locked')) {
    if (iEl) iEl.style.width = '0%';
    if (bEl) bEl.textContent = '0%';
    pg.classList.remove('full');
    return;
  }

  const list = requiredCtl(form);
  const pct = list.length ? Math.round((list.filter(isFilled).length / list.length) * 100) : 0;
  if (iEl) iEl.style.width = pct + '%';
  if (bEl) bEl.textContent = pct + '%';
  pg.classList.toggle('full', pct === 100);
}

['input', 'change'].forEach((ev) =>
  document.addEventListener(ev, (e) => {
    const t = e.target;
    const form = t && t.closest ? t.closest('form.shell') : null;
    if (!form) return;
    if (t.matches && t.matches('input[type=radio][name="program_internasional"]')) {
      syncProgramOther(form);
      if (t.checked && t.value === 'Other') {
        const otherInp = $('input[name="program_lainnya"]', form);
        if (otherInp) setTimeout(() => otherInp.focus(), 20);
      }
    }
    const f = t.closest('.f');
    if (f) f.classList.remove('invalid');
    updateProgress(form);
  }),
);

// Memvalidasi seluruh input wajib pada form dan mengembalikan elemen pertama yang belum valid (atau null jika semua valid)
function validate(form) {
  syncProgramOther(form);
  let first = null;
  $$('.f', form).forEach((f) => {
    const reqs = $$('input[required]:not([type=checkbox]):not(:disabled),select[required]:not(:disabled),textarea[required]:not(:disabled)', f);
    if (!reqs.length) {
      f.classList.remove('invalid');
      return;
    }
    const seenRadios = new Set();
    let ok = true;
    reqs.forEach((c) => {
      if (c.type === 'radio') {
        const g = c.name || c.id;
        if (g && seenRadios.has(g)) return;
        if (g) seenRadios.add(g);
      }
      if (!isFilled(c)) ok = false;
    });
    f.classList.toggle('invalid', !ok);
    if (!ok && !first) first = f;
  });
  return first;
}

/**
 * MENGOSONGKAN ISIAN FORM TANPA MENGHILANGKAN DATA AUTO-FILL PROFIL (resetForm)
 * ----------------------------------------------------------------------------
 * Mengapa setelah `form.reset()` masih ada perulangan `el.value = el.defaultValue`?
 * Karena kolom-kolom identitas (seperti Nama, NIM/NIP, Jurusan, Email, No. HP)
 * sudah memiliki nilai bawaan (`defaultValue`) dari profil pengguna yang sedang login.
 * Dengan mengembalikan `el.value = el.defaultValue`, tombol "Batal" hanya akan
 * menghapus isian kegiatan dan file unggahan yang baru diketik, sementara biodata
 * auto-fill milik pengguna tetap terjaga!
 */
function resetForm(form) {
  const pl = $('.plist', form);
  if (pl) {
    const isOptional = pl.dataset.optional === 'true';
    $$('.pcard', pl).forEach((card, idx) => {
      if (isOptional || idx > 0) card.remove();
    });
    if (!isOptional && !$$('.pcard', pl).length) {
      addP(pl, false);
    }
    renumber(pl);
    if (isOptional) {
      const secWrap = pl.closest('#pdln-sec4-wrap');
      if (secWrap) secWrap.classList.toggle('is-hidden', $$('.pcard', pl).length === 0);
    }
  }
  form.reset();
  $$('input:not([type=file]):not([type=checkbox]):not([type=radio]),textarea', form).forEach((el) => {
    el.value = el.defaultValue;
  });
  $$('input[type=radio],input[type=checkbox]', form).forEach((el) => {
    el.checked = el.defaultChecked;
  });
  $$('select', form).forEach((sel) => {
    const defOpt = [...sel.options].find((o) => o.defaultSelected);
    if (defOpt) sel.value = defOpt.value;
    else sel.selectedIndex = 0;
  });
  syncProgramOther(form);
  $$('.drop', form).forEach((d) => {
    d.classList.remove('has');
    $('.files', d).innerHTML = '';
  });
  $$('.f.invalid', form).forEach((f) => f.classList.remove('invalid'));
  updateProgress(form);
}

/**
 * PENANGANAN PENGIRIMAN FORMULIR LAYANAN (submit form.shell)
 * ----------------------------------------------------------------------------
 * Saat tombol "Kirim Pengajuan" ditekan:
 * 1. Menjalankan `validate(form)`. Jika masih ada kolom wajib yang kosong/salah
 *    (`if (bad)`), batalkan pengiriman (`e.preventDefault()`), tampilkan pesan
 *    peringatan, dan gulir layar tepat ke kotak yang belum lengkap tersebut.
 * 2. Untuk Form Layanan yang memiliki atribut `action` ke folder `process/`,
 *    biarkan browser melakukan pengiriman POST asli (native form submission).
 */
$$('form.shell').forEach((form) => {
  if (form.classList.contains('reg-shell')) return;
  form.addEventListener('submit', (e) => {
    const bad = validate(form);
    if (bad) {
      e.preventDefault();
      toast(T('invalid'), true);
      bad.scrollIntoView({ behavior: 'smooth', block: 'center' });
      const c = $('input,select,textarea', bad);
      if (c && c.type !== 'file') setTimeout(() => c.focus({ preventScroll: true }), 350);
      return;
    }
    const mod = form.dataset.mod;
    if (['PDLN', 'OUTBOUND', 'INBOUND', 'LAPORAN'].includes(mod) && form.getAttribute('action')) {
      return; // Biarkan form dikirim secara native POST ke target action di folder process/
    }
    e.preventDefault();
    const no = mod + '-2026-' + String(Math.floor(1000 + Math.random() * 9000));
    const docs = $$('input[type=file]', form).filter((i) => i.files.length).length;
    const pe = $$('.pcard', form).length || 1;
    const now = new Date().toLocaleString(lang === 'en' ? 'en-GB' : 'id-ID', {
      dateStyle: 'medium',
      timeStyle: 'short',
    });
    $('#okSum').innerHTML =
      `<div><span>${T('tNo')}</span><b>${no}</b></div><div><span>${T('tMod')}</span><b>${mod}</b></div>` +
      `<div><span>${T('tAt')}</span><b>${now}</b></div><div><span>${T('tDoc')}</span><b>${docs}</b></div>` +
      (mod === 'LAPORAN' ? '' : `<div><span>${T('tPe')}</span><b>${pe}</b></div>`) +
      `<div><span>${T('tSt')}</span><b class="tag">${T('wait')}</b></div>`;
    if (mod === 'LAPORAN') pdlnReport(form);
    okSetup(form);
    $('#okAgain').dataset.form = form.id;
    $('#okHome').dataset.go = form.dataset.okGo || 'home';
    openModal('okModal');
  });
  const resetBtn = $('[data-reset]', form);
  if (resetBtn) {
    resetBtn.onclick = () => {
      if (confirm(T('reset'))) resetForm(form);
    };
  }
});

const okHome = $('#okHome'),
  okAgain = $('#okAgain');
if (okHome)
  okHome.onclick = () => {
    const againBtn = $('#okAgain');
    const fid = againBtn ? againBtn.dataset.form : '';
    const f = fid ? $('#' + fid) : null;
    if (f) resetForm(f);
    const om = $('#okModal');
    if (om) om.classList.remove('open');
    go(okHome.dataset.go || 'home');
  };
if (okAgain)
  okAgain.onclick = () => {
    const fid = okAgain ? okAgain.dataset.form : '';
    const f = fid ? $('#' + fid) : null;
    if (f) resetForm(f);
    const om = $('#okModal');
    if (om) om.classList.remove('open');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

/**
 * ============================================================================
 * 6. PENGELOLAAN DAFTAR PESERTA TAMBAHAN DINAMIS
 * ============================================================================
 * Menyediakan fungsi pembuat kartu peserta tambahan (`pCardHTML`), penomoran
 * ulang otomatis saat ada peserta yang dihapus (`renumber`), dan penambahan
 * peserta hingga batas maksimal 10 orang per pengajuan (`addP`).
 *
 * PENJELASAN ALUR TAMBAH/HAPUS PESERTA UNTUK ORANG AWAM:
 * 1. `pCardHTML(variant, rm)`:
 *    Merakit kode HTML untuk 1 kartu peserta (`.pcard`). Parameter `rm` bernilai
 *    `false` untuk Peserta 1 (tidak boleh ada tombol Hapus karena minimal harus ada 1 peserta),
 *    dan bernilai `true` untuk Peserta 2 dst. (memunculkan tombol `<button class="rm-p">Hapus</button>`).
 * 2. `renumber(pl)`:
 *    Misalnya user sudah tambah Peserta 1, Peserta 2, Peserta 3, lalu user menghapus Peserta 2.
 *    Fungsi `renumber()` akan menghitung ulang urutan kartu yang tersisa supaya Peserta 3
 *    otomatis berubah nomornya menjadi Peserta 2 (tidak loncat dari 1 langsung ke 3).
 * 3. `addP(pl, rm)`:
 *    Membuat elemen kartu baru dari `pCardHTML`, menempelkannya ke daftar `#pl-pdln`,
 *    mengurutkan nomornya (`renumber`), lalu memasang validasi & bahasa (`enhance`).
 */
function pCardHTML(variant, rm) {
  const name = variant === 'inbound' ? 'Tamu' : 'Peserta';
  const key = variant === 'inbound' ? 'tamu' : 'peserta';
  let body;
  if (variant === 'inbound') {
    body = `
      <div class="f"><label data-i18n="g_nama">Nama Sesuai Paspor</label><input type="text" name="nama_paspor[]" required placeholder="e.g. Kenji Tanaka"></div>
      <div class="f"><label data-i18n="g_warga">Kewarganegaraan</label><input type="text" name="kewarganegaraan[]" required placeholder="e.g. Japanese"></div>
      <div class="f"><label data-i18n="p_paspor">Nomor Paspor</label><input type="text" name="no_paspor[]" required placeholder="e.g. TK1234567"></div>
      <div class="f"><label data-i18n="p_email">Email</label><input type="email" name="email[]" required placeholder="e.g. kenji.tanaka@university.ac.jp"></div>
      <div class="full">${dropHTML('g_pasf', 'Paspor', true, 'paspor[]')}</div>`;
  } else {
    body = `
      <div class="f"><label data-i18n="p_nama">Nama Lengkap &amp; Gelar</label><input type="text" name="nama_peserta[]" required placeholder="Contoh: Dr. Hendra Wijaya, S.T., M.T." data-k="pnama"></div>
      <div class="f"><label>NIP</label><input type="text" name="nip[]" required placeholder="Contoh: 197804122005011002 (isi - jika Non-PNS)" data-i18n-ph="ph_nip"></div>
      <div class="f"><label data-i18n="p_nik">NIK</label><input type="text" name="nik[]" required placeholder="Contoh: 3276011204780001 (16 digit)" inputmode="numeric" maxlength="16"></div>
      <div class="f"><label data-i18n="p_paspor">Nomor Paspor</label><input type="text" name="no_paspor_peserta[]" required placeholder="Contoh: C1234567"></div>
      <div class="f"><label data-i18n="p_jenjab">Jenis Jabatan</label>
        <select name="kategori_jabatan[]" required data-k="pjab"><option value="" data-i18n="j_pilih">Pilih jabatan</option><option value="Dosen" data-i18n="j_dosen">Dosen</option><option value="Tenaga Kependidikan" data-i18n="j_tendik">Tenaga Kependidikan</option><option value="Pimpinan" data-i18n="j_pimp">Pimpinan</option><option value="Mahasiswa" data-i18n="j_mhs">Mahasiswa</option></select></div>
      <div class="f"><label data-i18n="p_namajab">Nama Jabatan</label><input type="text" name="jabatan[]" required placeholder="Contoh: Lektor Kepala / Ketua Jurusan" data-i18n-ph="ph_namajab"></div>
      <div class="f"><label data-i18n="p_email">Email Peserta</label><input type="email" name="email[]" required placeholder="Contoh: nama@pnj.ac.id"></div>
      <div class="f"><label data-i18n="p_telp">Nomor Telepon</label><input type="tel" name="no_telp[]" required placeholder="Contoh: 081234567890" inputmode="tel"></div>
      ${dropHTML('p_ktp', 'KTP', false, 'ktp[]')}
      ${dropHTML('p_pasf', 'Paspor', false, 'paspor[]')}`;
  }
  return `<div class="pcard"><div class="p-head"><h4><span data-i18n="${key}">${name}</span> <span class="pn">1</span></h4>${rm ? '<button type="button" class="rm-p" data-i18n="rm">Hapus</button>' : ''}</div><div class="grid">${body}</div></div>`;
}

function renumber(pl) {
  $$('.pcard', pl).forEach((c, i) => {
    $('.pn', c).textContent = i + 1;
  });
}

function addP(pl, rm) {
  const wrap = document.createElement('div');
  wrap.innerHTML = pCardHTML(pl.dataset.variant, rm);
  const card = wrap.firstElementChild;
  pl.appendChild(card);
  renumber(pl);
  enhance(card);
  return card;
}

['pdln'].forEach((mod) => {
  const pl = $('#pl-' + mod),
    add = $('#add-' + mod);
  if (!pl || !add) return;
  const form = pl.closest('form');
  const isOptional = pl.dataset.optional === 'true';
  const secWrap = pl.closest('#pdln-sec4-wrap');
  const syncOptionalWrap = () => {
    if (isOptional && secWrap) {
      secWrap.classList.toggle('is-hidden', $$('.pcard', pl).length === 0);
    }
  };
  if (!isOptional && !$$('.pcard', pl).length) {
    addP(pl, false);
  } else {
    $$('.pcard', pl).forEach((c) => enhance(c));
    renumber(pl);
  }
  syncOptionalWrap();
  if (form) updateProgress(form);
  add.onclick = () => {
    if (!window.AUTH_STATE?.isLoggedIn) {
      const loginModal = document.getElementById('loginModal');
      if (loginModal) loginModal.classList.add('open');
      return;
    }
    if ($$('.pcard', pl).length >= 10) return toast(T('max'), true);
    const c = addP(pl, true);
    syncOptionalWrap();
    if (form) updateProgress(form);
    c.scrollIntoView({ behavior: 'smooth', block: 'center' });
  };
  pl.addEventListener('click', (e) => {
    const r = e.target.closest('.rm-p');
    if (!r) return;
    r.closest('.pcard').remove();
    renumber(pl);
    syncOptionalWrap();
    if (form) updateProgress(form);
  });
});

/**
 * ============================================================================
 * 7. MODUL PDLN: DATA REAL DARI POSTGRESQL, GRAFIK DONUT SVG, & TABEL PROGRESS
 * ============================================================================
 * Seluruh data pada modul PDLN di bawah ini bersumber dari database PostgreSQL
 * yang disuntikkan melalui `window.PDLN_PROGRESS_DATA` (di file `views/pdln/progress.php`).
 * Tidak ada lagi data dummy statis.
 */
const NEG = {
  jp: { id: 'Jepang', en: 'Japan' },
  us: { id: 'Amerika Serikat', en: 'United States' },
  cn: { id: 'Tiongkok', en: 'China' },
  my: { id: 'Malaysia', en: 'Malaysia' },
  au: { id: 'Australia', en: 'Australia' },
  de: { id: 'Jerman', en: 'Germany' },
  kr: { id: 'Korea Selatan', en: 'South Korea' },
  nl: { id: 'Belanda', en: 'Netherlands' },
};
const dAgo = (n) => {
  const t = new Date();
  t.setDate(t.getDate() - n);
  return (
    t.getFullYear() +
    '-' +
    String(t.getMonth() + 1).padStart(2, '0') +
    '-' +
    String(t.getDate()).padStart(2, '0')
  );
};

/**
 * TABEL PEMETAAN TAHAPAN STATUS PDLN KE PERSENTASE KELIPATAN 20%
 * ----------------------------------------------------------------------------
 * - `baru`          : Baru Diajukan (0%)
 * - `verifikasi`    : Tahap 1 — Verifikasi Dokumen oleh KUI (20%)
 * - `proses_kampus` : Tahap 2 — Proses Persetujuan Pimpinan PNJ (40%)
 * - `setneg`        : Tahap 3 — Menunggu Persetujuan Setneg (60%)
 * - `proses_akhir`  : Tahap 4 — Penerbitan Izin & Dokumen Akhir (80%)
 * - `disetujui`     : Tahap Selesai — Disetujui Penuh / SP Terbit (100%)
 */
const PDLN_STAGE_PROGRESS = {
  baru: 0,
  verifikasi: 20,
  proses_kampus: 40,
  setneg: 60,
  proses_akhir: 80,
  disetujui: 100,
};

/**
 * FUNGSI NORMALISASI BARIS DATA PDLN DARI DATABASE (normalizePdlnRecord)
 * ----------------------------------------------------------------------------
 * Memastikan setiap objek pengajuan PDLN yang datang dari PHP (`window.PDLN_PROGRESS_DATA`)
 * memiliki struktur properti yang seragam dan persentase progres yang selalu
 * mengikuti aturan kelipatan 20% (0%, 20%, 40%, 60%, 80%, 100%).
 */
function normalizePdlnRecord(item) {
  const stRaw = String(item.st || item.status_pdln || 'baru').toLowerCase().trim();
  let st = 'baru';
  if (stRaw === 'baru' || stRaw.includes('baru')) st = 'baru';
  else if (stRaw === 'verifikasi' || stRaw.includes('verifikasi') || stRaw.includes('tahap 1') || stRaw.includes('tahap awal')) st = 'verifikasi';
  else if (stRaw === 'proses_kampus' || stRaw.includes('pimpinan') || stRaw.includes('kampus') || stRaw.includes('tahap 2')) st = 'proses_kampus';
  else if (stRaw === 'setneg' || stRaw.includes('setneg') || stRaw.includes('tahap 3')) st = 'setneg';
  else if (stRaw === 'proses_akhir' || stRaw.includes('penerbitan') || stRaw.includes('izin') || stRaw.includes('tahap 4')) st = 'proses_akhir';
  else if (stRaw === 'disetujui' || stRaw.includes('disetujui') || stRaw.includes('selesai') || stRaw.includes('sp terbit')) st = 'disetujui';
  else if (stRaw === 'ditolak' || stRaw.includes('tolak')) st = 'ditolak';

  const prog =
    st === 'ditolak'
      ? (typeof item.prog === 'number' ? item.prog : 0)
      : (PDLN_STAGE_PROGRESS[st] !== undefined ? PDLN_STAGE_PROGRESS[st] : 0);

  return Object.assign({}, item, {
    kegiatan: item.nama_kegiatan || '-',
    peserta: Array.isArray(item.peserta) && item.peserta.length
      ? item.peserta
      : [item.nama_lengkap || '-'],
    jab: item.kategori_pemohon || 'dosen',
    kota: item.institusi_tujuan || '',
    neg: item.negara_tujuan || '-',
    d: String(item.tgl_pengajuan || dAgo(0)).slice(0, 10),
    st,
    prog,
    lap: Boolean(item.lap),
    note: item.catatan_admin ? { id: item.catatan_admin, en: item.catatan_admin } : null,
  });
}

// Array utama pengajuan PDLN yang diisi dari seluruh data database PostgreSQL (semua user)
const PDLN_DATA = Array.isArray(window.PDLN_PROGRESS_DATA)
  ? window.PDLN_PROGRESS_DATA.map(normalizePdlnRecord)
  : [];

// Mengecek apakah satu baris pengajuan PDLN adalah milik user yang sedang login
function isOwnPdln(item) {
  const uid = Number(
    (window.PHP_SESSION_USER && (window.PHP_SESSION_USER.id_user || window.PHP_SESSION_USER.user_id)) || 0,
  );
  return uid > 0 && Number(item && item.id_user) === uid;
}

/**
 * PENGELOMPOKAN STATUS KE 3 KATEGORI WARNA UTAMA (GRP)
 * ----------------------------------------------------------------------------
 * Untuk keperluan warna badge dan grafik lingkaran (Donut Chart), ke-7 status
 * dikelompokkan menjadi 3 grup visual:
 * - `'proses'`    (Kuning/Amber): mencakup `baru`, `verifikasi`, `proses_kampus`, `setneg`, dan `proses_akhir`.
 * - `'disetujui'` (Hijau)       : mencakup `disetujui` (100%).
 * - `'ditolak'`   (Merah)       : mencakup `ditolak`.
 */
const GRP = {
  baru: 'proses',
  verifikasi: 'proses',
  proses_kampus: 'proses',
  setneg: 'proses',
  proses_akhir: 'proses',
  disetujui: 'disetujui',
  ditolak: 'ditolak',
};
const GCOL = { proses: 'var(--c-wait)', disetujui: 'var(--c-ok)', ditolak: 'var(--c-no)' };
const STIC = { proses: 'i-hourglass', disetujui: 'i-check', ditolak: 'i-x' };
const ICON = (n) => `<svg class="ic" aria-hidden="true"><use href="#i-${n}"/></svg>`;
const locale = () => (lang === 'en' ? 'en-GB' : 'id-ID');
// Mengubah format tanggal database "YYYY-MM-DD" menjadi format Indonesia "DD/MM/YYYY"
const fmtD = (d) => {
  const [y, m, dd] = d.split('-');
  return `${dd}/${m}/${y}`;
};
const negName = (x) => (NEG[x] ? NEG[x][lang] : x);
const place = (x) => (x.kota ? `${x.kota}, ${negName(x.neg)}` : negName(x.neg));
const pct = (n, t) => (t ? Math.round((n / t) * 100) : 0);
// State aktif untuk pencarian (q), filter jabatan (jab), filter status (st), urutan (so), dan nomor halaman (page)
let PG = { q: '', jab: '', st: '', so: 'new', page: 1 };
// Jumlah baris maksimal per halaman pada tabel Progress PDLN
const PSZ = 6;

// Menampilkan kotak info kecil (tooltip) yang mengikuti posisi kursor mouse saat diarahkan ke grafik
function tipShow(x, y, title, sub) {
  const tip = $('#tip');
  if (!tip) return;
  tip.innerHTML = '';
  const b = document.createElement('b');
  b.textContent = title;
  tip.appendChild(b);
  if (sub) {
    const sp = document.createElement('span');
    sp.textContent = sub;
    tip.appendChild(sp);
  }
  tip.hidden = false;
  const w = tip.offsetWidth,
    h = tip.offsetHeight;
  tip.style.left = Math.max(8, Math.min(x + 14, window.innerWidth - w - 8)) + 'px';
  tip.style.top = Math.max(8, Math.min(y - h - 10, window.innerHeight - h - 8)) + 'px';
}
const tipHide = () => {
  const tip = $('#tip');
  if (tip) tip.hidden = true;
};
function bindTip(el, title, sub) {
  if (!el) return;
  el.addEventListener('mousemove', (e) => tipShow(e.clientX, e.clientY, title, sub));
  el.addEventListener('mouseleave', tipHide);
  el.addEventListener('focus', () => {
    const r = el.getBoundingClientRect();
    tipShow(r.left + r.width / 2, r.top, title, sub);
  });
  el.addEventListener('blur', tipHide);
}

/**
 * MERENDER GRAFIK & STATISTIK DASHBOARD PDLN (renderDash)
 * ----------------------------------------------------------------------------
 * Fungsi ini memiliki 3 bagian perhitungan matematika yang perlu dipahami:
 *
 * 1. Animasi Angka Statistik KPI (`requestAnimationFrame` dengan Cubic Ease-Out):
 *    - Menghitung jumlah SP Setneg (`kp-setneg`), Paspor Dinas (`kp-paspor`),
 *      dan Laporan (`kp-laporan`).
 *    - Rumus `1 - Math.pow(1 - r, 3)` adalah kurva perlambatan kubik (Cubic Ease-Out)
 *      selama 600 milidetik, sehingga angka berhitung cepat di awal lalu melambat
 *      halus mendekati angka akhir.
 *
 * 2. Rumus Geometri Lingkaran Grafik Donut SVG (`#donutBox`):
 *    - Sebuah lingkaran SVG dibuat dengan jari-jari `R = 86` piksel.
 *    - Keliling penuh lingkaran dihitung dengan rumus geometri `C = 2 * Math.PI * R`
 *      (2 x π x r ≈ 540,35 piksel).
 *    - Untuk setiap grup status (`proses`, `disetujui`, `ditolak`), panjang busur
 *      lingkarannya adalah `len = (C * jumlah_data_grup) / total_seluruh_data`.
 *    - Atribut SVG `stroke-dasharray="${vis} ${C - vis}"` menggambar garis busur
 *      sepanjang `vis` piksel, diikuti ruang kosong sepanjang sisa keliling lingkaran.
 *    - Atribut `stroke-dashoffset="${-off}"` menggeser titik awal busur berikutnya
 *      agar menyambung tepat setelah busur sebelumnya, membentuk grafik donat utuh!
 *
 * 3. Peringkat 5 Negara Tujuan Teratas (`#rankBox`) & Highlight Bulan Ini (`#hlBox`):
 *    - Menghitung frekuensi kemunculan tiap negara tujuan, mengurutkannya dari
 *      yang terbanyak, dan mengambil 5 teratas (`.slice(0, 5)`).
 */
function renderDash() {
  if (!$('#donutBox')) return;
  const D = PDLN_DATA,
    tot = D.length;
  const k = {
    'kp-setneg': D.filter((x) => x.st === 'disetujui').length,
    'kp-paspor': D.filter((x) => x.st === 'disetujui').length,
    'kp-laporan': D.filter((x) => x.lap).length,
  };
  const rm = matchMedia('(prefers-reduced-motion:reduce)').matches;
  Object.keys(k).forEach((id) => {
    const el = $('#' + id),
      to = k[id],
      from = +el.dataset.v || 0;
    el.dataset.v = to;
    if (rm || from === to) {
      el.textContent = to;
      return;
    }
    const t0 = performance.now();
    (function f(t) {
      const r = Math.min(1, (t - t0) / 600);
      el.textContent = Math.round(from + (to - from) * (1 - Math.pow(1 - r, 3)));
      if (r < 1) requestAnimationFrame(f);
    })(t0);
  });

  const groups = ['proses', 'disetujui', 'ditolak'].map((g) => ({
    g,
    n: D.filter((x) => GRP[x.st] === g).length,
  }));
  const R = 86,
    C = 2 * Math.PI * R,
    GAP = 3,
    nz = groups.filter((x) => x.n > 0).length;
  let off = 0,
    arcs = '';
  groups.forEach((x) => {
    if (!x.n) return;
    const len = (C * x.n) / tot,
      vis = nz > 1 ? Math.max(len - GAP, 1) : len;
    arcs += `<circle class="arc" data-g="${x.g}" cx="100" cy="100" r="${R}" stroke="${GCOL[x.g]}" stroke-dasharray="${vis.toFixed(2)} ${(C - vis).toFixed(2)}" stroke-dashoffset="${(-off).toFixed(2)}" transform="rotate(-90 100 100)" tabindex="0" role="img" aria-label="${esc(T('g_' + x.g))}: ${x.n} (${pct(x.n, tot)}%)"/>`;
    off += len;
  });
  const box = $('#donutBox');
  box.innerHTML =
    `<div class="donut"><svg viewBox="0 0 200 200" role="group" aria-label="${esc(T('g_proses'))}, ${esc(T('g_disetujui'))}, ${esc(T('g_ditolak'))}"><circle class="ring" cx="100" cy="100" r="${R}"/>${arcs}<text class="dn" x="100" y="108">${tot}</text><text class="dl" x="100" y="130">${T('total')}</text></svg></div>` +
    `<ul class="lg">${groups.map((x) => `<li><button type="button" class="lgr" data-g="${x.g}"><i style="background:${GCOL[x.g]}"></i><span>${esc(T('g_' + x.g))}</span><b>${x.n}</b><em>${pct(x.n, tot)}%</em></button></li>`).join('')}</ul>`;
  const dn = $('.donut', box);
  const hl = (g) => {
    if (g) dn.dataset.hl = g;
    else delete dn.dataset.hl;
    $$('.lgr', box).forEach((b) => b.classList.toggle('on', b.dataset.g === g));
  };
  $$('.arc', box).forEach((a) => {
    const x = groups.find((q) => q.g === a.dataset.g);
    bindTip(a, T('g_' + x.g), `${x.n} ${T('unit')} · ${pct(x.n, tot)}%`);
    a.addEventListener('mouseenter', () => hl(x.g));
    a.addEventListener('mouseleave', () => hl(null));
    a.addEventListener('focus', () => hl(x.g));
    a.addEventListener('blur', () => hl(null));
  });
  $$('.lgr', box).forEach((b) => {
    b.addEventListener('mouseenter', () => hl(b.dataset.g));
    b.addEventListener('mouseleave', () => hl(null));
    b.addEventListener('focus', () => hl(b.dataset.g));
    b.addEventListener('blur', () => hl(null));
    b.addEventListener('click', () => {
      PG = { q: '', jab: '', st: b.dataset.g, so: 'new', page: 1 };
      go('pdln/progress');
    });
  });

  const normCountry = (raw) => {
    const clean = String(raw || '').trim().replace(/\s+/g, ' ');
    if (!clean || clean === '-') return '';
    const acr = { usa: 'USA', uk: 'UK', uae: 'UAE', uea: 'UEA', us: 'US' };
    const low = clean.toLowerCase();
    if (acr[low]) return acr[low];
    return low
      .split(' ')
      .map((w) => acr[w] || (w ? w[0].toUpperCase() + w.slice(1) : ''))
      .join(' ');
  };
  const cnt = {};
  D.forEach((x) => {
    const label = normCountry(x.neg);
    if (!label) return;
    cnt[label] = (cnt[label] || 0) + 1;
  });
  const top = Object.entries(cnt)
      .sort((a, b) => b[1] - a[1] || negName(a[0]).localeCompare(negName(b[0])))
      .slice(0, 5),
    mx = top.length ? top[0][1] : 1;
  $('#rankBox').innerHTML =
    `<ul class="rank">${top.map(([n, c], i) => `<li><button type="button" class="rk" data-n="${esc(n)}"><span class="rk-n">${i + 1}</span><span><span class="rk-name">${esc(negName(n))}</span><span class="rk-bar"><i style="--w:${((c / mx) * 100).toFixed(1)}"></i><b>${c}</b></span></span></button></li>`).join('')}</ul>`;
  $$('.rk', $('#rankBox')).forEach((b) => {
    const c = cnt[b.dataset.n];
    bindTip(b, negName(b.dataset.n), `${c} ${T('unit')}`);
    b.addEventListener('click', () => {
      PG = { q: negName(b.dataset.n), jab: '', st: '', so: 'new', page: 1 };
      go('pdln/progress');
    });
  });

  const now = new Date(),
    ym = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
  const month = D.filter((x) => x.d.startsWith(ym)).length;
  const newest = D.slice().sort((a, b) => b.d.localeCompare(a.d))[0];
  const mlabel = now
    .toLocaleDateString(locale(), { month: 'short', year: 'numeric' })
    .toUpperCase();
  $('#hlBox').innerHTML =
    `<div class="hl"><div class="hl-m">${ICON('cal')}<span>${esc(mlabel)}</span></div><b class="hl-n">${month}</b><span class="hl-c">${T('hlCap')}</span></div>` +
    `<div class="nw-h">${ICON('pin')}<span>${T('hlNew')}</span></div>` +
    (newest
      ? `<div class="nw"><b>${esc(newest.kegiatan)}</b><p>${ICON('user')}<span>${esc(newest.peserta[0])}${newest.peserta.length > 1 ? ' +' + (newest.peserta.length - 1) : ''}</span></p><p>${ICON('globe')}<span>${esc(place(newest))}</span></p><p>${ICON('cal')}<span>${fmtD(newest.d)}</span></p>${stChip(newest)}</div>`
      : `<p class="none">${T('hlNone')}</p>`);
}

// Membuat elemen badge status berwarna (kuning/hijau/merah) beserta ikonnya
function stChip(x) {
  const g = GRP[x.st];
  return `<span class="st g-${g}">${ICON(STIC[g])}${esc(T('st_' + x.st))}</span>`;
}

/**
 * FUNGSI PENYARING & PENGURUT DATA TABEL PROGRESS PDLN (filtered)
 * ----------------------------------------------------------------------------
 * Menyaring array `PDLN_DATA` berdasarkan 3 filter sekaligus:
 * 1. Filter Jabatan (`PG.jab`): mencocokkan `'mahasiswa'`, `'dosen'`, `'tendik'`, atau `'pimpinan'`.
 * 2. Filter Status (`PG.st`)  : mencocokkan tahap spesifik (`baru`, `verifikasi`, dst.)
 *    ATAU grup keseluruhan (`PG.st === GRP[x.st]`, misalnya saat user memilih
 *    "Sedang Proses (semua tahap)" yang bernilai `'proses'`).
 * 3. Kata Kunci Pencarian (`PG.q`): menggabungkan nama kegiatan, daftar peserta,
 *    institusi/kota, dan nama negara menjadi satu kalimat panjang (`hay`), lalu
 *    mengecek apakah mengandung kata yang diketik user (`hay.includes(q)`).
 * Setelah tersaring, hasilnya diurutkan berdasarkan pilihan `PG.so` (Terbaru,
 * Terlama, Abjad A-Z, atau Progres Tertinggi).
 */
function filtered() {
  const q = PG.q.trim().toLowerCase();
  let L = PDLN_DATA.filter((x) => {
    if (PG.jab && x.jab !== PG.jab) return false;
    if (PG.st && PG.st !== x.st && PG.st !== GRP[x.st]) return false;
    if (q) {
      const hay = [
        x.kegiatan,
        x.peserta.join(' '),
        x.kota,
        NEG[x.neg] ? NEG[x.neg].id + ' ' + NEG[x.neg].en : x.neg,
      ]
        .join(' ')
        .toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
  const so = PG.so;
  L.sort((a, b) =>
    so === 'old'
      ? a.d.localeCompare(b.d)
      : so === 'az'
        ? a.kegiatan.localeCompare(b.kegiatan)
        : so === 'prog'
          ? b.prog - a.prog || b.d.localeCompare(a.d)
          : b.d.localeCompare(a.d),
  );
  return L;
}

/**
 * MERENDER BARIS TABEL PROGRESS PDLN & TOMBOL HALAMAN / PAGINATION (renderProgress)
 * ----------------------------------------------------------------------------
 * 1. Mengambil hasil saringan dari `filtered()`.
 * 2. Menghitung jumlah halaman (`pages = Math.ceil(L.length / PSZ)` di mana `PSZ = 6` baris per halaman).
 * 3. Memotong array data hanya untuk halaman yang sedang aktif (`L.slice(from, from + PSZ)`).
 * 4. Mencetak baris `<tr>` ke dalam `<tbody id="ptb">`, termasuk progress bar
 *    `<i style="width:${x.prog}%"></i>` dan tombol pintasan "Isi Laporan" jika
 *    statusnya sudah `'disetujui'` (100%) tetapi belum melapor (`!x.lap`).
 */
function renderProgress() {
  if (!$('#ptb')) return;
  const L = filtered(),
    pages = Math.max(1, Math.ceil(L.length / PSZ));
  PG.page = Math.min(Math.max(1, PG.page), pages);
  const from = (PG.page - 1) * PSZ,
    rows = L.slice(from, from + PSZ);
  $('#fq').value = PG.q;
  $('#fjab').value = PG.jab;
  $('#fst').value = PG.st;
  $('#fso').value = PG.so;
  const L10 = (k) => esc(T(k));
  $('#ptb').innerHTML = rows
    .map((x, i) => {
      const g = GRP[x.st],
        n = x.note ? x.note[lang] : '';
      const act = n
        ? `<div class="nt">${esc(n)}</div>${n.length > 70 ? `<button type="button" class="lnk" data-more>${L10('more')}</button>` : ''}`
        : '';
      const isApproved = x.st === 'disetujui' || Number(x.prog) === 100;
      const isOwner = isOwnPdln(x);
      const actionItems = [];
      if (isApproved && isOwner && x.file_sp_final) {
        actionItems.push(
          `<a href="${esc(x.file_sp_final)}" target="_blank" rel="noopener" class="mini mini-sp">${L10('btn_sp_setneg')}</a>`,
        );
      }
      if (isApproved && String(x.wajib_paspor || '').toLowerCase() === 'ya') {
        if (!x.has_paspor_dinas) {
          if (isOwner) {
            actionItems.push(
              `<a href="process/pdln-paspor-submit.php?id_pdln=${encodeURIComponent(String(x.id_pdln || ''))}" class="mini mini-paspor">${L10('btn_paspor')}</a>`,
            );
          }
        } else {
          const jenisLabel = x.paspor_jenis_proses || 'Exit Permit';
          const statusLabel = x.paspor_status || 'Menunggu Fisik di KUI';
          actionItems.push(
            `<span class="paspor-badge">${esc(jenisLabel)} — ${esc(statusLabel)}</span>`,
          );
        }
      }
      if (isOwner && x.st === 'disetujui' && !x.lap) {
        actionItems.push(
          `<button type="button" class="mini" data-rep="${x.id_pdln || PDLN_DATA.indexOf(x)}">${L10('fill')}</button>`,
        );
      }
      const actionsHtml = actionItems.length ? `<div class="ptbl-acts">${actionItems.join('')}</div>` : '';
      return (
        `<tr><td data-l="${L10('th_no')}">${from + i + 1}</td>` +
        `<td class="cv" data-l="${L10('th_keg')}"><span class="t-keg">${esc(x.kegiatan)}</span></td>` +
        `<td data-l="${L10('th_pes')}"><span class="pill">${esc(x.peserta[0])}</span>${x.peserta.length > 1 ? `<span class="pn2">+${x.peserta.length - 1}</span>` : ''}</td>` +
        `<td data-l="${L10('th_jab')}">${L10('j_' + ({ pimpinan: 'pimp', mahasiswa: 'mhs' }[x.jab] || x.jab))}</td>` +
        `<td data-l="${L10('th_tmp')}">${esc(place(x))}</td>` +
        `<td data-l="${L10('th_aju')}">${fmtD(x.d)}</td>` +
        `<td data-l="${L10('th_st')}">${stChip(x)}</td>` +
        `<td data-l="${L10('th_prog')}"><div class="pb g-${g}"><span class="pbt"><i style="width:${x.prog}%"></i></span><em>${x.prog}%</em></div></td>` +
        `<td class="cv" data-l="${L10('th_cat')}">${act || (actionsHtml ? '' : '<span class="dsh">–</span>')}${actionsHtml}</td></tr>`
      );
    })
    .join('');
  $('#pEmpty').hidden = L.length > 0;
  $('.twrap', $('#psub-progress')).hidden = L.length === 0;
  $('#pInfo').textContent = L.length
    ? `${T('show')} ${from + 1}–${from + rows.length} ${T('of')} ${L.length}`
    : '';
  const pg = $('#pPager');
  pg.innerHTML = '';
  if (pages > 1) {
    const mk = (label, p, cls, dis, aria) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.textContent = label;
      if (cls) b.className = cls;
      b.disabled = dis;
      if (aria) b.setAttribute('aria-label', aria);
      b.onclick = () => {
        PG.page = p;
        renderProgress();
      };
      pg.appendChild(b);
    };
    mk('‹', PG.page - 1, '', PG.page === 1, T('prev'));
    for (let p = 1; p <= pages; p++)
      mk(String(p), p, p === PG.page ? 'on' : '', false, T('page') + ' ' + p);
    mk('›', PG.page + 1, '', PG.page === pages, T('next'));
  }
}

// Mengisi dropdown "Pengajuan Terkait" (#lpRel) di Form Laporan Kegiatan hanya dengan pengajuan yang sudah Disetujui (100%)
function renderLapSelect() {
  if (!$('#lpRel')) return;
  const sel = $('#lpRel'),
    prev = sel.value;
  const opts = PDLN_DATA.map((x, i) => ({ x, i })).filter(
    (o) => isOwnPdln(o.x) && o.x.st === 'disetujui' && !o.x.lap,
  );
  sel.innerHTML =
    `<option value="">${esc(opts.length ? T('lpPick') : T('lpNone'))}</option>` +
    opts
      .map((o) => {
        const val = o.x.id_pdln || o.i;
        return `<option value="${val}">${esc(o.x.kegiatan)} — ${esc(place(o.x))}</option>`;
      })
      .join('');
  if (opts.some((o) => String(o.x.id_pdln || o.i) === prev)) sel.value = prev;
}

function renderPdln() {
  renderDash();
  renderProgress();
  renderLapSelect();
}

// Memasang pendengar event ketikan pencarian (dengan jeda debounce 120ms agar tidak berat) dan perubahan dropdown filter
(function () {
  const fq = $('#fq');
  if (!fq) return;
  const upd = () => {
    PG.page = 1;
    renderProgress();
  };
  let tm;
  fq.addEventListener('input', (e) => {
    PG.q = e.target.value;
    clearTimeout(tm);
    tm = setTimeout(upd, 120);
  });
  [
    ['fjab', 'jab'],
    ['fst', 'st'],
    ['fso', 'so'],
  ].forEach(([id, k]) => {
    const el = $('#' + id);
    if (el)
      el.addEventListener('change', (e) => {
        PG[k] = e.target.value;
        upd();
      });
  });
  const reset = () => {
    PG = { q: '', jab: '', st: '', so: 'new', page: 1 };
    renderProgress();
  };
  const fre = $('#fre'),
    fre2 = $('#fre2');
  if (fre) fre.onclick = reset;
  if (fre2) fre2.onclick = reset;
  const ptb = $('#ptb');
  if (ptb) {
    ptb.addEventListener('click', (e) => {
      const m = e.target.closest('[data-more]');
      if (m) {
        const nt = m.previousElementSibling;
        const o = nt.classList.toggle('open');
        m.textContent = T(o ? 'less' : 'more');
        return;
      }
      const r = e.target.closest('[data-rep]');
      if (r) {
        go('pdln/laporan');
        setTimeout(() => {
          const lp = $('#lpRel');
          if (lp) lp.value = r.dataset.rep;
          const fl = $('#f-laporan');
          if (fl) updateProgress(fl);
        }, 80);
      }
    });
  }
})();

(function () {
  const formPaspor = $('#f-paspor-pdln');
  function syncPasporModalFields() {
    if (!formPaspor) return;
    const jenisChecked = $('input[name="jenis_proses"]:checked', formPaspor);
    const isBaru = jenisChecked && jenisChecked.value === 'Paspor Baru';
    const blkExit = $('#pmFieldsExit', formPaspor);
    const blkBaru = $('#pmFieldsBaru', formPaspor);
    if (blkExit) {
      blkExit.classList.toggle('is-hidden', isBaru);
      $$('input[type="file"]', blkExit).forEach((inp) => {
        inp.disabled = isBaru;
      });
    }
    if (blkBaru) {
      blkBaru.classList.toggle('is-hidden', !isBaru);
      $$('input[type="file"]', blkBaru).forEach((inp) => {
        inp.disabled = !isBaru;
      });
    }
    $$('.f.invalid', formPaspor).forEach((f) => f.classList.remove('invalid'));
  }

  if (formPaspor) {
    enhance(formPaspor);
    $$('input[name="jenis_proses"]', formPaspor).forEach((rad) => {
      rad.addEventListener('change', syncPasporModalFields);
    });
    syncPasporModalFields();

    formPaspor.addEventListener('submit', (e) => {
      const idInp = $('#pmIdPdln');
      const jenisChecked = $('input[name="jenis_proses"]:checked', formPaspor);
      if (!idInp || !idInp.value || !jenisChecked) {
        e.preventDefault();
        toast(T('invalid'), true);
        return;
      }
      const activeFiles = $$('input[type="file"]:not(:disabled)', formPaspor);
      for (const fileInp of activeFiles) {
        const wrapF = fileInp.closest('.f');
        if (fileInp.required && (!fileInp.files || fileInp.files.length === 0)) {
          e.preventDefault();
          if (wrapF) wrapF.classList.add('invalid');
          toast(T('pm_need_file'), true);
          return;
        }
        if (fileInp.files && fileInp.files.length > 0) {
          const f = fileInp.files[0];
          const ext = (f.name.split('.').pop() || '').toLowerCase();
          if (!['pdf', 'jpg', 'jpeg', 'png'].includes(ext)) {
            e.preventDefault();
            if (wrapF) wrapF.classList.add('invalid');
            toast(T('pm_bad_ext'), true);
            return;
          }
          if (f.size > 5 * 1024 * 1024) {
            e.preventDefault();
            if (wrapF) wrapF.classList.add('invalid');
            toast(T('big'), true);
            return;
          }
        }
      }
    });
  }
})();

function pdlnReport(form) {
  const i = +$('#lpRel', form).value;
  if (PDLN_DATA[i]) {
    PDLN_DATA[i].lap = true;
  }
  renderPdln();
}

const OK_ID = {
  ok_t: 'Pengajuan Terkirim',
  ok_note: 'Pantau statusnya lewat menu Pengajuan Saya.',
  ok_home: 'Ke Beranda',
  ok_again: 'Ajukan Lagi',
  okN_pdln: 'Pantau statusnya di menu Progress PDLN.',
  okT_lap: 'Laporan Terkirim',
  okN_lap: 'Terima kasih. Laporan akan diverifikasi oleh Admin.',
  goProg: 'Lihat Progress',
  goDash: 'Dashboard PDLN',
  againRep: 'Laporan Lain',
};

function okSetup(form) {
  const d = form.dataset,
    set = (sel, key) => {
      const el = $(sel);
      el.dataset.i18n = key;
      el.dataset.id = OK_ID[key];
    };
  set('#okModal h3', d.okT || 'ok_t');
  set('#okModal p', d.okN || 'ok_note');
  set('#okHome', d.okGok || 'ok_home');
  set('#okAgain', d.okAk || 'ok_again');
  applyLang($('#okModal'));
}

const TPL_LINK = {
  tor: '',
  memo: '',
  tugas: '',
  undangan: '',
  jadwal: '',
  setneg: '',
  relevansi: '',
  pembiayaan: '',
  mou: '',
  laporan: '',
};
document.addEventListener('click', (e) => {
  const b = e.target.closest('.tpl');
  if (!b) return;
  e.preventDefault();
  const u = TPL_LINK[b.dataset.tpl];
  if (u) window.open(u, '_blank', 'noopener');
  else toast(T('tplSoon'));
});

/**
 * ============================================================================
 * 8. PROTEKSI HALAMAN WAJIB LOGIN, ROLE META, & MESIN SINKRONISASI PROFIL USER
 * ============================================================================
 * Bagian ini menghubungkan status login dari PHP (`window.AUTH_STATE` dan
 * `window.PHP_SESSION_USER`) dengan seluruh antarmuka di sisi browser.
 */
let currentRole = (window.AUTH_STATE?.role || window.PHP_SESSION_USER?.role || '').toLowerCase();

// Konfigurasi label antarmuka untuk masing-masing kategori role pengguna
const roleMeta = {
  mahasiswa: {
    badge: 'Mahasiswa PNJ',
    idLabel: 'Nomor Induk Mahasiswa (NIM)',
    navPengajuanTitle: 'Riwayat Pengajuan',
    activeCount: '1 Berkas Aktif',
    btnApplyText: '+ BUAT PENGAJUAN OUTBOUND',
    btnApplyGo: 'outbound',
    cardBadge: 'MAHASISWA',
    secTitle: 'Informasi Identitas Mahasiswa',
  },
  sivitas: {
    badge: 'Sivitas (Dosen / Tendik)',
    idLabel: 'Nomor Induk Pegawai (NIP/NIDN)',
    navPengajuanTitle: 'Riwayat Pengajuan',
    activeCount: '1 Berkas Selesai',
    btnApplyText: '+ PENGAJUAN PDLN BARU',
    btnApplyGo: 'pdln/input',
    cardBadge: 'DOSEN / SIVITAS',
    secTitle: 'Informasi Identitas Sivitas (Dosen/Tendik)',
  },
  eksternal: {
    badge: 'External / Inbound Guest',
    idLabel: 'Passport Number',
    navPengajuanTitle: 'Riwayat Pengajuan',
    activeCount: '1 Active Request',
    btnApplyText: '+ APPLY INBOUND REQUEST',
    btnApplyGo: 'inbound',
    cardBadge: 'INBOUND GUEST',
    secTitle: 'External Guest & Student Information',
  },
};

/**
 * CEK LOGIN SEBELUM PINDAH KE HALAMAN FORM / PROFIL (Event Capturing `true`)
 * ----------------------------------------------------------------------------
 * Mengapa parameter ketiga `addEventListener` di bawah ini bernilai `true`?
 * `true` mengaktifkan mode **Capturing Phase**, artinya pencegat klik ini
 * dijalankan LEBIH DULU sebelum fungsi navigasi `go()` sempat berjalan!
 * Jika pengunjung belum login (`!window.AUTH_STATE?.isLoggedIn`) dan mengklik
 * menu `outbound`, `pdln`, `inbound`, atau `profile`, maka `e.stopPropagation()`
 * langsung menghentikan perpindahan halaman dan memunculkan pop-up `#loginModal`.
 */
document.addEventListener(
  'click',
  function (e) {
    const trigger = e.target.closest('[data-go]');
    if (!trigger) return;

    const tujuan = trigger.getAttribute('data-go');
    // Pengunjung belum login tetap boleh masuk ke menu Outbound, Inbound, dan PDLN
    // (form & kontrolnya dikunci di dalam halaman dan pop-up muncul saat diklik).
    // Hanya halaman Profil yang tetap dicegat sebelum pindah karena butuh sesi login.
    const halamanWajibLoginLangsung = ['profile/profil', 'profile/pengajuan', 'profile'];

    if (halamanWajibLoginLangsung.includes(tujuan) && !window.AUTH_STATE?.isLoggedIn) {
      e.preventDefault();
      e.stopPropagation();

      const loginModal = document.getElementById('loginModal');
      if (loginModal) {
        loginModal.classList.add('open');
      }
    }
  },
  true,
);

/**
 * ATURAN HAK AKSES ROLE UNTUK SETIAP FORM LAYANAN
 * ----------------------------------------------------------------------------
 * Menentukan role mana saja yang berhak mengisi form Outbound, Inbound, dan PDLN.
 * Jika user yang sudah login membuka form di luar hak aksesnya, seluruh input
 * dikunci dan pop-up `#roleAccessModal` akan muncul saat user mencoba mengisi.
 */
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

// Proses pembuka pop-up pemberitahuan pembatasan akses role (#roleAccessModal)
function openRoleAccessModal(formKey) {
  const rule = ROLE_FORM_RULES[formKey];
  const modal = document.getElementById('roleAccessModal');
  if (!modal || !rule) return;

  const titleEl = document.getElementById('roleModalTitle');
  const msgEl = document.getElementById('roleModalMsg');
  if (titleEl) titleEl.textContent = lang === 'en' ? rule.titleEn : rule.titleId;
  if (msgEl) msgEl.textContent = lang === 'en' ? rule.msgEn : rule.msgId;
  modal.classList.add('open');
}

// Proses penguncian seluruh input, pengosongan nilai, dan reset progress bar 0%
// pada form yang tidak sesuai hak akses role atau saat pengguna belum login
function lockFormElements(form, onBlocked) {
  if (!form) return;
  form.classList.add('form-locked');
  const elemenInput = form.querySelectorAll('input, select, textarea, button');
  elemenInput.forEach(function (el) {
    if (el.tagName !== 'BUTTON' && el.type !== 'hidden' && el.type !== 'submit') {
      el.value = '';
      el.defaultValue = '';
      if (el.tagName === 'SELECT') el.selectedIndex = 0;
    }
    el.disabled = true;
  });
  updateProgress(form);

  if (form.dataset.lockBound !== '1') {
    form.dataset.lockBound = '1';
    form.addEventListener(
      'click',
      function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        onBlocked();
      },
      true,
    );
    form.addEventListener(
      'submit',
      function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        onBlocked();
      },
      true,
    );
  }
}

function lockPdlnControls(onBlocked) {
  const pdlnPage = document.getElementById('page-pdln');
  if (!pdlnPage) return;

  pdlnPage
    .querySelectorAll('[data-go="pdln/input"], [data-go="pdln/laporan"], [data-go="pdln/panduan"], [data-go="pdln/template"], [data-pdln-paspor-link="1"]')
    .forEach(function (ctrl) {
    ctrl.classList.add('pdln-locked-ctrl');
    if (ctrl.dataset.pdlnLockBound !== '1') {
      ctrl.dataset.pdlnLockBound = '1';
      ctrl.addEventListener(
        'click',
        function (ev) {
          ev.preventDefault();
          ev.stopPropagation();
          onBlocked();
        },
        true,
      );
    }
  });

  pdlnPage.querySelectorAll('#acc-panduan, #acc-template').forEach(function (acc) {
    acc.open = false;
    acc.classList.add('pdln-locked-ctrl');
    if (acc.dataset.pdlnLockBound !== '1') {
      acc.dataset.pdlnLockBound = '1';
      acc.addEventListener(
        'click',
        function (ev) {
          ev.preventDefault();
          ev.stopPropagation();
          acc.open = false;
          onBlocked();
        },
        true,
      );
    }
  });
}

function enforceRoleFormRestrictions() {
  if (!window.AUTH_STATE?.isLoggedIn) {
    const openLoginModal = function () {
      const loginModal = document.getElementById('loginModal');
      if (loginModal) loginModal.classList.add('open');
    };
    const semuaFormTerproteksi = document.querySelectorAll(
      '#page-outbound form, #page-pdln form, #page-inbound form, #page-profile form',
    );
    semuaFormTerproteksi.forEach(function (form) {
      lockFormElements(form, openLoginModal);
    });
    lockPdlnControls(openLoginModal);
    return;
  }

  const activeRole = String(window.AUTH_STATE.role || user?.role || '').toLowerCase();
  if (!activeRole) return;

  Object.keys(ROLE_FORM_RULES).forEach(function (formKey) {
    const rule = ROLE_FORM_RULES[formKey];
    if (rule.allowed.includes(activeRole)) return;

    const forms = document.querySelectorAll(rule.selector);
    forms.forEach(function (form) {
      lockFormElements(form, function () {
        openRoleAccessModal(formKey);
      });
    });

    if (formKey === 'pdln') {
      lockPdlnControls(function () {
        openRoleAccessModal('pdln');
      });
    }
  });
}

/**
 * PENGUNCIAN SELURUH INPUT FORM JIKA PENGGUNA BELUM LOGIN / BUKAN HAK ROLE
 * ----------------------------------------------------------------------------
 * Pengguna tetap dapat masuk ke halaman Outbound, Inbound, dan PDLN terlebih
 * dahulu, namun seluruh input/tombol form dan kontrol PDLN dikunci (`disabled`)
 * dan pop-up modal notifikasi muncul ketika pengguna mengkliknya.
 */
document.addEventListener('DOMContentLoaded', function () {
  enforceRoleFormRestrictions();
});

/**
 * MESIN UTAMA PENYINKRON DATA PROFIL & AUTO-FILL LINTAS HALAMAN (changeSystemRole)
 * ----------------------------------------------------------------------------
 * Fungsi ini adalah jantung sinkronisasi data pengguna di sisi frontend.
 * Saat pengguna berhasil login atau baru saja menyimpan perubahan profil,
 * fungsi ini mengerjakan 5 sinkronisasi sekaligus dari data `window.PHP_SESSION_USER`:
 *
 * 1. Menampilkan blok form edit profil yang sesuai dengan role user (`#form-fields-mahasiswa`,
 *    `#form-fields-civitas`, atau `#form-fields-eksternal`), me-nonaktifkan (`disabled`)
 *    input pada 2 blok lainnya, dan mengisi seluruh kotak input profil dengan data terbaru.
 * 2. Memperbarui Kartu Identitas Pengguna di kolom kiri halaman Profil (`#side-name`,
 *    `#side-email`, `#side-id-val`, Jurusan/Prodi atau Jabatan/Unit Kerja, Tahun Akademik, dan No. HP).
 * 3. Mengisi otomatis (Auto-Fill) kolom-kolom Data Mahasiswa pada **Form Outbound** (`#f-outbound`),
 *    sekaligus mengatur `el.defaultValue = val` (agar saat tombol Reset ditekan, data auto-fill
 *    tidak terhapus) dan memperbarui progress bar form Outbound.
 * 4. Menyesuaikan tampilan blok Mahasiswa vs Sivitas pada **Form PDLN** (`#f-pdln`),
 *    mengisi otomatis (Auto-Fill) seluruh kolom identitas pemohon PDLN, serta
 *    memperbarui progress bar form PDLN.
 * 5. Memperbarui nama, inisial avatar, dan nomor induk pada Drawer Akun serta
 *    Kartu Identitas Virtual KUI (`#card-name`, `#card-id-val`).
 */
function changeSystemRole(roleKey, customData, showToast = true) {
  if (!customData && !window.AUTH_STATE?.isLoggedIn) return;

  if (roleKey === 'dosen' || roleKey === 'tendik' || roleKey === 'civitas' || roleKey === 'sivitas') {
    roleKey = 'sivitas';
  }
  if (!roleMeta[roleKey]) roleKey = 'mahasiswa';
  currentRole = roleKey;
  const isSivitas = roleKey === 'sivitas';

  const data = roleMeta[roleKey];
  const userObj = Object.assign({}, customData || window.PHP_SESSION_USER || {});
  userObj.role = roleKey;
  const fullName = userObj.nama_lengkap || userObj.full_name || '';
  const initial = fullName ? fullName[0].toUpperCase() : 'U';

  const formMhs = document.getElementById('form-fields-mahasiswa');
  const formCiv = document.getElementById('form-fields-civitas');
  const formExt = document.getElementById('form-fields-eksternal');
  const roleInp = document.getElementById('profActiveRoleInput');
  if (roleInp) roleInp.value = roleKey;

  const setSectionActive = (secEl, active) => {
    if (!secEl) return;
    secEl.style.display = active ? 'grid' : 'none';
    $$('input, select, textarea', secEl).forEach((el) => {
      el.disabled = !active;
    });
  };
  setSectionActive(formMhs, roleKey === 'mahasiswa');
  setSectionActive(formCiv, isSivitas);
  setSectionActive(formExt, roleKey === 'eksternal');

  const setDynText = (el, idStr) => {
    if (!el || !idStr) return;
    el.dataset.autoId = idStr;
    el.dataset.autoKey = idStr;
    el.textContent = lang === 'en' && AUTO_I18N[idStr] ? AUTO_I18N[idStr] : idStr;
  };

  const secT = document.getElementById('pane-profil-sec-title');
  if (secT) setDynText(secT, data.secTitle);

  if (roleKey === 'mahasiswa') {
    const fNim = document.getElementById('profMhsNim'); if (fNim) fNim.value = userObj.nim || userObj.id || '';
    const fNama = document.getElementById('profMhsNama'); if (fNama) fNama.value = userObj.nama_lengkap || '';
    const fEmail = document.getElementById('profMhsEmail'); if (fEmail) fEmail.value = userObj.email || '';
    const fWa = document.getElementById('profMhsWA'); if (fWa) fWa.value = userObj.no_hp || '';
    const fTmp = document.getElementById('profMhsTmpLahir'); if (fTmp && userObj.tempat_lahir !== undefined && userObj.tempat_lahir !== null) fTmp.value = userObj.tempat_lahir;
    const fTgl = document.getElementById('profMhsTglLahir'); if (fTgl && userObj.tanggal_lahir) fTgl.value = userObj.tanggal_lahir;
    const fGen = document.getElementById('profMhsGender'); if (fGen && userObj.jenis_kelamin) fGen.value = userObj.jenis_kelamin;
    const fJur = document.getElementById('profMhsJurusan'); if (fJur && userObj.jurusan) fJur.value = userObj.jurusan;
    const fPro = document.getElementById('profMhsProdi'); if (fPro && userObj.prodi) fPro.value = userObj.prodi;
    const fAng = document.getElementById('profMhsAngkatan'); if (fAng && userObj.angkatan) fAng.value = userObj.angkatan;
    const fSem = document.getElementById('profMhsSemester'); if (fSem && userObj.tahun_akademik) fSem.value = userObj.tahun_akademik;
    const fIpk = document.getElementById('profMhsIpk'); if (fIpk && userObj.ipk !== undefined && userObj.ipk !== null) fIpk.value = userObj.ipk;
    const fPasp = document.getElementById('profMhsPaspor'); if (fPasp && userObj.no_paspor !== undefined && userObj.no_paspor !== null) fPasp.value = userObj.no_paspor;
    const fAlm = document.getElementById('profMhsAlamat'); if (fAlm && userObj.alamat) fAlm.value = userObj.alamat;
  } else if (isSivitas) {
    const fNip = document.getElementById('profCivNip'); if (fNip) fNip.value = userObj.nip || userObj.id || '';
    const fNidn = document.getElementById('profCivNidn'); if (fNidn && userObj.nidn !== undefined) fNidn.value = userObj.nidn || '';
    const fNama = document.getElementById('profCivNama'); if (fNama) fNama.value = userObj.nama_asli || userObj.nama_lengkap || '';
    const fGd = document.getElementById('profCivGelarDepan'); if (fGd && userObj.gelar_depan !== undefined) fGd.value = userObj.gelar_depan || '';
    const fGb = document.getElementById('profCivGelarBelakang'); if (fGb && userObj.gelar_belakang !== undefined) fGb.value = userObj.gelar_belakang || '';
    const fEmail = document.getElementById('profCivEmail'); if (fEmail) fEmail.value = userObj.email_pnj || userObj.email || '';
    const fWa = document.getElementById('profCivWA'); if (fWa) fWa.value = userObj.no_hp || '';
    const fJab = document.getElementById('profCivJabatan');
    if (fJab && userObj.jabatan) {
      let optExists = [...fJab.options].some((o) => o.value === userObj.jabatan);
      if (!optExists) {
        const opt = document.createElement('option');
        opt.value = userObj.jabatan;
        opt.textContent = userObj.jabatan;
        fJab.appendChild(opt);
      }
      fJab.value = userObj.jabatan;
    }
    const fPgk = document.getElementById('profCivPangkat'); if (fPgk && userObj.pangkat_golongan !== undefined) fPgk.value = userObj.pangkat_golongan || '';
    const fUnit = document.getElementById('profCivUnit'); if (fUnit && userObj.unit_kerja) fUnit.value = userObj.unit_kerja;
    const fPasp = document.getElementById('profCivPaspor'); if (fPasp && userObj.no_paspor !== undefined) fPasp.value = userObj.no_paspor || '';
    const fAlm = document.getElementById('profCivAlamat'); if (fAlm && userObj.alamat) fAlm.value = userObj.alamat;
  } else if (roleKey === 'eksternal') {
    const fPas = document.getElementById('profExtPaspor'); if (fPas) fPas.value = userObj.no_paspor || userObj.id || '';
    const fNama = document.getElementById('profExtNama'); if (fNama) fNama.value = userObj.full_name || userObj.nama_lengkap || '';
    const fEmail = document.getElementById('profExtEmail'); if (fEmail) fEmail.value = userObj.email || '';
    const fWa = document.getElementById('profExtPhone'); if (fWa) fWa.value = userObj.phone_number || userObj.no_hp || '';
    const fInst = document.getElementById('profExtInstansi'); if (fInst && userObj.home_institution) fInst.value = userObj.home_institution;
    const fNeg = document.getElementById('profExtNegara'); if (fNeg && userObj.country_origin) fNeg.value = userObj.country_origin;
    const fNat = document.getElementById('profExtNationality'); if (fNat && userObj.nationality) fNat.value = userObj.nationality;
  }

  const sideAv = document.getElementById('side-avatar'); if (sideAv) sideAv.textContent = initial;
  const sideNm = document.getElementById('side-name'); if (sideNm) sideNm.textContent = fullName || '-';
  const sideEm = document.getElementById('side-email'); if (sideEm) sideEm.textContent = userObj.email_pnj || userObj.email || '-';
  const sideBdg = document.getElementById('side-badge'); if (sideBdg) setDynText(sideBdg, data.badge);
  const sideLbl = document.getElementById('side-id-label'); if (sideLbl) setDynText(sideLbl, data.idLabel);
  const sideVal = document.getElementById('side-id-val'); if (sideVal) sideVal.textContent = userObj.nim || userObj.nip || userObj.no_paspor || userObj.id || '-';
  const sideM1L = document.getElementById('side-meta1-label');
  const sideM1V = document.getElementById('side-meta1-val');
  const sideM2L = document.getElementById('side-meta2-label');
  const sideM2V = document.getElementById('side-meta2-val');
  const sideHpV = document.getElementById('side-hp-val');

  if (roleKey === 'mahasiswa') {
    const jur = userObj.jurusan || '';
    const prd = userObj.prodi || '';
    if (sideM1L) setDynText(sideM1L, 'Jurusan & Program Studi');
    if (sideM1V) sideM1V.textContent = (jur && prd) ? `${jur} · ${prd}` : (jur || prd || '-');
    if (sideM2L) setDynText(sideM2L, 'Tahun Akademik');
    if (sideM2V) sideM2V.textContent = userObj.tahun_akademik || '-';
    if (sideHpV) sideHpV.textContent = userObj.no_hp || '-';
  } else if (isSivitas) {
    if (sideM1L) setDynText(sideM1L, 'Jabatan');
    if (sideM1V) sideM1V.textContent = userObj.jabatan || '-';
    if (sideM2L) setDynText(sideM2L, 'Unit Kerja');
    if (sideM2V) sideM2V.textContent = userObj.unit_kerja || '-';
    if (sideHpV) sideHpV.textContent = userObj.no_hp || '-';
  } else {
    if (sideM1L) setDynText(sideM1L, 'Asal Institusi');
    if (sideM1V) sideM1V.textContent = userObj.home_institution || '-';
    if (sideM2L) setDynText(sideM2L, 'Negara Asal');
    if (sideM2V) sideM2V.textContent = userObj.country_origin || userObj.nationality || '-';
    if (sideHpV) sideHpV.textContent = userObj.no_hp || userObj.phone_number || '-';
  }

  const menuPeng = document.getElementById('menu-txt-pengajuan'); if (menuPeng) setDynText(menuPeng, data.navPengajuanTitle);

  // Proses Auto-Fill Form Outbound (outbound-user.php) — khusus role mahasiswa PNJ
  const fOut = document.getElementById('f-outbound');
  if (fOut && roleKey === 'mahasiswa') {
    const setOutVal = (selector, val) => {
      const el = fOut.querySelector(selector);
      if (!el || val === undefined || val === null || val === '') return;
      if (el.tagName === 'SELECT') {
        const match = [...el.options].find((o) => o.value.toLowerCase() === String(val).trim().toLowerCase());
        if (match) {
          el.value = match.value;
          [...el.options].forEach((o) => (o.defaultSelected = o === match));
        }
      } else {
        el.value = val;
        el.defaultValue = val;
      }
    };
    setOutVal('input[name="nama_lengkap"]', userObj.nama_lengkap);
    setOutVal('input[name="nim"]', userObj.nim || userObj.id);
    setOutVal('input[name="tempat_lahir"]', userObj.tempat_lahir);
    setOutVal('input[name="tanggal_lahir"]', userObj.tanggal_lahir);
    setOutVal('select[name="jurusan"]', userObj.jurusan);
    setOutVal('input[name="prodi"]', userObj.prodi);
    setOutVal('input[name="program_studi"]', userObj.prodi);
    setOutVal('input[name="tahun_akademik"]', userObj.tahun_akademik);
    setOutVal('input[name="no_hp"]', userObj.no_hp);
    setOutVal('input[name="email"]', userObj.email);
    setOutVal('input[name="no_paspor"]', userObj.no_paspor);
    updateProgress(fOut);
  }

  // Proses Auto-Fill Form PDLN (pdln-user.php) — khusus role mahasiswa & sivitas PNJ
  const fPdln = document.getElementById('f-pdln');
  if (fPdln && (roleKey === 'mahasiswa' || isSivitas)) {
    const isMhs = roleKey === 'mahasiswa';
    const katInp = document.getElementById('pdlnKategoriPemohon');
    if (katInp) {
      katInp.value = isMhs ? 'mahasiswa' : 'sivitas';
      katInp.defaultValue = katInp.value;
    }
    const sec1Title = document.getElementById('pdln-sec1-title');
    if (sec1Title) {
      setDynText(
        sec1Title,
        isMhs ? 'Identitas Pemohon (Mahasiswa PNJ)' : 'Identitas Pemohon (Sivitas PNJ — Dosen & Tendik)',
      );
    }

    const boxMhs = document.getElementById('pdln-fields-mahasiswa');
    const boxCiv = document.getElementById('pdln-fields-sivitas');
    const togglePdlnRoleBox = (box, active) => {
      if (!box) return;
      box.classList.toggle('is-hidden', !active);
      box.style.display = '';
      $$('input, select, textarea', box).forEach((el) => {
        el.disabled = !active;
        const f = el.closest('.f');
        if (f) f.classList.remove('invalid');
      });
    };
    togglePdlnRoleBox(boxMhs, isMhs);
    togglePdlnRoleBox(boxCiv, !isMhs);

    const setPdlnVal = (id, val) => {
      const el = document.getElementById(id);
      if (!el || val === undefined || val === null) return;
      el.value = val;
      el.defaultValue = val;
    };

    const pdlnEmail = userObj.email_pnj || userObj.email || '';
    const pdlnHp = userObj.no_hp || '';
    const pdlnPaspor = userObj.no_paspor || '';

    if (isMhs) {
      setPdlnVal('pdlnMhsNama', userObj.nama_lengkap || '');
      setPdlnVal('pdlnMhsNim', userObj.nim || userObj.id || '');
      setPdlnVal('pdlnMhsJurusan', userObj.jurusan || '');
      setPdlnVal('pdlnMhsProdi', userObj.prodi || '');
      if (pdlnPaspor) setPdlnVal('pdlnMhsPaspor', pdlnPaspor);
      if (pdlnHp) setPdlnVal('pdlnMhsHp', pdlnHp);
      if (pdlnEmail) setPdlnVal('pdlnMhsEmail', pdlnEmail);
    } else {
      setPdlnVal('pdlnCivNama', userObj.nama_lengkap || '');
      setPdlnVal('pdlnCivNip', userObj.nip || userObj.id || '');
      setPdlnVal('pdlnCivNidn', userObj.nidn || '');
      setPdlnVal('pdlnCivJabatan', userObj.jabatan || '');
      setPdlnVal('pdlnCivPangkat', userObj.pangkat_golongan || '');
      setPdlnVal('pdlnCivUnit', userObj.unit_kerja || '');
      if (pdlnPaspor) setPdlnVal('pdlnCivPaspor', pdlnPaspor);
      if (pdlnHp) setPdlnVal('pdlnCivHp', pdlnHp);
      if (pdlnEmail) setPdlnVal('pdlnCivEmail', pdlnEmail);
    }

    updateProgress(fPdln);
  }

  // Proses Auto-Fill Form Inbound (inbound-user.php) — khusus role mahasiswa luar / eksternal
  const fIn = document.getElementById('f-inbound');
  if (fIn && roleKey === 'eksternal') {
    const setInVal = (selector, val) => {
      const el = fIn.querySelector(selector);
      if (!el || val === undefined || val === null || val === '') return;
      if (el.tagName === 'SELECT') {
        const match = [...el.options].find((o) => o.value.toLowerCase() === String(val).trim().toLowerCase());
        if (match) {
          el.value = match.value;
          [...el.options].forEach((o) => (o.defaultSelected = o === match));
        }
      } else {
        el.value = val;
        el.defaultValue = val;
      }
    };
    setInVal('input[name="full_name"]', userObj.full_name || userObj.nama_lengkap);
    setInVal('input[name="country_origin"]', userObj.country_origin || userObj.nationality);
    setInVal('input[name="nationality"]', userObj.nationality);
    setInVal('select[name="gender"]', userObj.gender || userObj.jenis_kelamin);
    setInVal('input[name="birth_place"]', userObj.birth_place);
    setInVal('input[name="birth_date"]', userObj.birth_date || userObj.tanggal_lahir);
    setInVal('input[name="no_paspor"]', userObj.no_paspor);
    setInVal('input[name="passport_expiry"]', userObj.passport_expiry);
    setInVal('input[name="email"]', userObj.email);
    setInVal('input[name="phone_number"]', userObj.phone_number || userObj.no_hp);
    setInVal('input[name="address"]', userObj.address);
    setInVal('input[name="home_institution"]', userObj.home_institution);
    setInVal('input[name="prodi"]', userObj.prodi);
    setInVal('input[name="department"]', userObj.department);
    updateProgress(fIn);
  }

  // Proses Auto-Fill Nama & Email pada Form Tiket Bantuan FAQ di halaman Beranda
  const fTkt = document.getElementById('tktForm');
  if (fTkt) {
    const tktNama = fTkt.querySelector('input[name="nama_lengkap"]');
    const tktEmail = fTkt.querySelector('input[name="email"]');
    if (tktNama && fullName) {
      tktNama.value = fullName;
      tktNama.defaultValue = tktNama.value;
    }
    if (tktEmail && (userObj.email_pnj || userObj.email)) {
      tktEmail.value = userObj.email_pnj || userObj.email;
      tktEmail.defaultValue = tktEmail.value;
    }
  }

  const badgeTransl = lang === 'en' && AUTO_I18N[data.badge] ? AUTO_I18N[data.badge] : data.badge;
  const drwAv = document.getElementById('drawer-avatar') || document.getElementById('avatar'); if (drwAv) { drwAv.textContent = initial; drwAv.classList.remove('guest'); }
  const drwNm = document.getElementById('drawer-user-name') || document.getElementById('uName'); if (drwNm) drwNm.textContent = fullName;
  const drwMt = document.getElementById('drawer-user-meta') || document.getElementById('uMeta'); if (drwMt) drwMt.textContent = `${userObj.id || '-'} · ${badgeTransl}`;
  const drwLblPeng = document.getElementById('drawer-label-pengajuan'); if (drwLblPeng) setDynText(drwLblPeng, data.navPengajuanTitle);

  const actCnt = document.getElementById('dash-active-count');
  if (actCnt && actCnt.dataset.realCount === undefined) setDynText(actCnt, data.activeCount);
  const btnApply = document.getElementById('btn-buat-pengajuan');
  if (btnApply) {
    setDynText(btnApply, data.btnApplyText);
    btnApply.setAttribute('data-go', data.btnApplyGo);
    if (btnApply.tagName === 'A') {
      const appPrefix = window.APP_PREFIX || '';
      if (data.btnApplyGo === 'outbound') btnApply.href = appPrefix + 'outbound-user.php';
      else if (data.btnApplyGo === 'inbound') btnApply.href = appPrefix + 'inbound-user.php';
      else if (data.btnApplyGo.startsWith('pdln')) btnApply.href = appPrefix + 'pdln-user.php#' + data.btnApplyGo;
      else btnApply.href = '#' + data.btnApplyGo;
    }
  }

  const hMhs = document.getElementById('history-items-mahasiswa'); if (hMhs) hMhs.style.display = (roleKey === 'mahasiswa') ? 'block' : 'none';
  const hCiv = document.getElementById('history-items-civitas'); if (hCiv) hCiv.style.display = isSivitas ? 'block' : 'none';
  const hExt = document.getElementById('history-items-eksternal'); if (hExt) hExt.style.display = (roleKey === 'eksternal') ? 'block' : 'none';

  const cardB = document.getElementById('card-badge'); if (cardB) setDynText(cardB, data.cardBadge);
  const cardN = document.getElementById('card-name'); if (cardN) cardN.textContent = fullName.toUpperCase();
  const cardL = document.getElementById('card-id-label'); if (cardL) setDynText(cardL, data.idLabel);
  const cardV = document.getElementById('card-id-val'); if (cardV) cardV.textContent = userObj.id || userObj.nim || userObj.nip || userObj.no_paspor || '-';

  if (showToast) {
    toast(
      lang === 'en'
        ? `Account view adapted to role: ${badgeTransl}`
        : `Tampilan akun disesuaikan dengan role: ${data.badge}`,
    );
  }
}

function initUserRole() {
  const phpUser = window.PHP_SESSION_USER || null;
  if (window.AUTH_STATE?.isLoggedIn && phpUser && phpUser.role) {
    const normRole =
      phpUser.role === 'civitas' || phpUser.role === 'dosen' || phpUser.role === 'tendik'
        ? 'sivitas'
        : phpUser.role;
    changeSystemRole(normRole, phpUser, false);
    user = {
      name: phpUser.nama_lengkap || phpUser.full_name || 'Pengguna',
      id: phpUser.id || phpUser.nim || phpUser.nip || phpUser.no_paspor || phpUser.email || '',
      role: normRole,
    };
  } else {
    user = null;
  }
  syncAuthUI();

  if (window.PHP_FLASH_ERROR) {
    toast(window.PHP_FLASH_ERROR, true);
  }
  if (window.PHP_FLASH_SUCCESS) {
    toast(window.PHP_FLASH_SUCCESS, false);
  }
}

// Berpindah antar 2 tab di halaman Akun Pengguna (01 Profil Pengguna, 02 Riwayat Pengajuan)
function switchProfileTab(tabId) {
  const panes = ['profil', 'pengajuan', 'notifikasi'];
  if (!panes.includes(tabId)) tabId = 'profil';
  panes.forEach((p) => {
    const el = document.getElementById('pane-' + p);
    if (el) el.style.display = 'none';
    const btn = document.getElementById('tab-btn-' + p);
    if (btn) btn.classList.remove('active');
  });

  const activePane = document.getElementById('pane-' + tabId);
  if (activePane) activePane.style.display = 'block';

  const activeBtn = document.getElementById('tab-btn-' + tabId);
  if (activeBtn) activeBtn.classList.add('active');

  const titles = {
    profil: 'Profil Pengguna',
    pengajuan: (roleMeta[currentRole] && roleMeta[currentRole].navPengajuanTitle) || 'Riwayat Pengajuan',
    notifikasi: 'Pusat Notifikasi',
  };
  const cr = document.getElementById('crumb-active-title');
  if (cr) {
    const rawT = titles[tabId] || 'Profil Pengguna';
    cr.dataset.autoId = rawT;
    cr.dataset.autoKey = rawT;
    cr.textContent = lang === 'en' && AUTO_I18N[rawT] ? AUTO_I18N[rawT] : rawT;
  }
}

// Mengarahkan browser ke process/auth-logout.php untuk menghapus session PHP saat tombol Logout ditekan
function alertLogout() {
  closeDrawer();
  const appPrefix = window.APP_PREFIX || '';
  window.location.href = appPrefix + 'process/auth-logout.php';
}

// Helper fetch untuk profil pengguna dan statistik PDLN dengan memanfaatkan window.APP_PREFIX
async function fetchUserProfile() {
  const appPrefix = window.APP_PREFIX || '';
  try {
    const res = await fetch(appPrefix + 'process/get-profil.php', { headers: { Accept: 'application/json' } });
    if (!res.ok) return null;
    return await res.json();
  } catch (e) {
    return null;
  }
}

async function fetchPdlnStatistik() {
  const appPrefix = window.APP_PREFIX || '';
  try {
    const res = await fetch(appPrefix + 'process/pdln-statistik.php', { headers: { Accept: 'application/json' } });
    if (!res.ok) return null;
    return await res.json();
  } catch (e) {
    return null;
  }
}

/**
 * ============================================================================
 * 9. INISIALISASI AWAL SAAT HALAMAN PERTAMA KALI DIMUAT (BOOTSTRAP)
 * ============================================================================
 * Menjalankan seluruh fungsi persiapan awal secara berurutan:
 * 1. `enhance(document)` : Menambahkan pesan error `.err` dan batas tanggal pada semua form.
 * 2. `setLang(lang)`     : Menerapkan bahasa pilihan user (ID/EN) dan merender grafik/tabel PDLN.
 * 3. `updateProgress`    : Menghitung persentase awal progress bar di semua form.
 * 4. `initUserRole()`    : Menyinkronkan data login PHP (`$_SESSION['user']`) ke seluruh halaman.
 * 5. Membaca URL Hash (`location.hash`, misal `#pdln/progress` atau `#profile`) dan
 *    langsung membuka halaman yang diminta lewat fungsi `go(h)`.
 */
enhance(document);
setLang(lang);
$$('form.shell').forEach(updateProgress);
document.addEventListener('DOMContentLoaded', () => {
  $$('form.shell').forEach(updateProgress);
});

initUserRole();
enforceRoleFormRestrictions();

// Jika diarahkan balik dari halaman PDLN karena akses role dibatasi (?blocked=pdln), tampilkan pop-up modal
{
  const urlParams = new URLSearchParams(location.search);
  const blockedKey = (urlParams.get('blocked') || '').toLowerCase();
  if (blockedKey && ROLE_FORM_RULES[blockedKey]) {
    openRoleAccessModal(blockedKey);
    urlParams.delete('blocked');
    const cleanQuery = urlParams.toString();
    history.replaceState(null, '', location.pathname + (cleanQuery ? '?' + cleanQuery : '') + location.hash);
  }
}

const pnjRoleSelect = document.getElementById('pnjRole');
if (pnjRoleSelect) {
  toggleRegisterPnjRole(pnjRoleSelect.value);
  pnjRoleSelect.addEventListener('change', (e) => toggleRegisterPnjRole(e.target.value));
}

{
  const pages = $$('.page');
  let h = (location.hash || '').slice(1);
  if (!h && pages.length === 1 && pages[0].id) {
    const rawId = pages[0].id.replace('page-', '');
    if (rawId === 'preview-surat') {
      const urlType = new URLSearchParams(location.search).get('type');
      curPage = urlType && urlType.toLowerCase() === 'inbound' ? 'inbound' : 'outbound';
      setNav();
      h = '';
    } else if (rawId === 'paspor-pdln') {
      curPage = 'pdln';
      setNav();
      h = '';
    } else if (rawId === 'profile') {
      if ($('#pane-pengajuan')) h = 'profile/pengajuan';
      else if ($('#pane-notifikasi')) h = 'profile/notifikasi';
      else h = 'profile';
    } else {
      h = rawId;
    }
  }
  if (h && pages.length) {
    go(h);
    if (h !== 'faq' && !/^pdln\/(panduan|template)$/.test(h)) window.scrollTo(0, 0);
  }
}
window.addEventListener('hashchange', () => {
  if (location.hash) go(location.hash.slice(1));
});
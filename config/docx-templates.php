<?php
/**
 * ============================================================================
 * KONFIGURASI MAPPING TEMPLATE DOKUMEN .DOCX (config/docx-templates.php)
 * ============================================================================
 * File konfigurasi terpusat untuk pendaftaran seluruh master template .docx
 * Outbound & Inbound pada sistem pembuatan surat otomatis KUI PNJ.
 *
 * CATATAN PROTEKSI MUTLAK KUI OFFICE:
 * Placeholder berikut adalah milik sistem penomoran & tanda tangan elektronik KUI:
 *   - ${nomor_naskah}
 *   - ${tanggal_naskah}
 *   - ${jabatan_pengirim}
 *   - ${ttd_pengirim}
 *   - ${nama_pengirim}
 *   - ${nip_pengirim}
 * Keenam placeholder tersebut DILARANG dipetakan ke input user dan WAJIB
 * dibiarkan utuh di dalam file .docx hasil generate.
 * ============================================================================
 */

return [
    // ========================================================================
    // 1. RECOMMENDATION LETTER FOR VISA APPLICATION (OUTBOUND) — AKTIF
    // ========================================================================
    'rekomendasi_visa' => [
        'kategori' => 'OUTBOUND',
        'judul'    => 'Recommendation Letter for Visa Application',
        'file'     => __DIR__ . '/../template/Recommendation Letter for Visa Application - outbound.docx',
        // Daftar 8 placeholder eksak di dalam file .docx yang diisi dari data user:
        'docx_placeholders' => [
            'nama_lengkap',
            'program_studi',
            'no_paspor',
            'kategori_program',
            'institusi_tujuan',
            'negara_tujuan',
            'tanggal_mulai',
            'tanggal_selesai',
        ],
        // Metadata lengkap field formulir Outbound untuk sinkronisasi form & halaman Split-Screen Preview:
        'fields' => [
            'nama_lengkap' => [
                'section'     => '01',
                'label'       => 'Nama Lengkap',
                'i18n'        => 'o_nama',
                'type'        => 'text',
                'placeholder' => 'Nama lengkap sesuai paspor / KTM',
                'required'    => true,
                'docx_var'    => 'nama_lengkap',
            ],
            'nim' => [
                'section'     => '01',
                'label'       => 'NIM',
                'i18n'        => 'o_nim',
                'type'        => 'text',
                'inputmode'   => 'numeric',
                'placeholder' => 'Nomor Induk Mahasiswa',
                'required'    => true,
                'docx_var'    => null,
            ],
            'tempat_lahir' => [
                'section'     => '01',
                'label'       => 'Tempat Lahir',
                'i18n'        => 'o_tmp_lahir',
                'type'        => 'text',
                'placeholder' => 'Cth. Jakarta',
                'required'    => true,
                'docx_var'    => null,
            ],
            'tanggal_lahir' => [
                'section'     => '01',
                'label'       => 'Tanggal Lahir',
                'i18n'        => 'o_tgl_lahir',
                'type'        => 'date',
                'placeholder' => '',
                'required'    => true,
                'docx_var'    => null,
            ],
            'jurusan' => [
                'section'     => '01',
                'label'       => 'Jurusan',
                'i18n'        => 'o_jur',
                'type'        => 'select',
                'options'     => [
                    'Teknik Sipil'                    => 'Teknik Sipil',
                    'Teknik Mesin'                    => 'Teknik Mesin',
                    'Teknik Elektro'                  => 'Teknik Elektro',
                    'Teknik Informatika dan Komputer' => 'Teknik Informatika dan Komputer',
                    'Akuntansi'                       => 'Akuntansi',
                    'Administrasi Niaga'              => 'Administrasi Niaga',
                    'Teknik Grafika dan Penerbitan'   => 'Teknik Grafika dan Penerbitan',
                    'Pascasarjana'                    => 'Pascasarjana',
                ],
                'required'    => true,
                'docx_var'    => null,
            ],
            'program_studi' => [
                'section'     => '01',
                'label'       => 'Program Studi (Field of Study Origin)',
                'i18n'        => 'o_prodi',
                'type'        => 'text',
                'placeholder' => 'Contoh: Informatics Engineering / Teknik Informatika',
                'required'    => true,
                'aliases'     => ['prodi'],
                'docx_var'    => 'program_studi',
            ],
            'no_paspor' => [
                'section'     => '01',
                'label'       => 'Nomor Paspor (Passport No)',
                'i18n'        => 'p_paspor',
                'type'        => 'text',
                'placeholder' => 'Contoh: C1234567',
                'required'    => true,
                'docx_var'    => 'no_paspor',
            ],
            'semester' => [
                'section'     => '01',
                'label'       => 'Semester',
                'i18n'        => 'o_semester',
                'type'        => 'text',
                'inputmode'   => 'numeric',
                'placeholder' => 'Cth. 5',
                'required'    => true,
                'docx_var'    => null,
            ],
            'tahun_akademik' => [
                'section'     => '01',
                'label'       => 'Tahun Akademik',
                'i18n'        => 'o_thn_akademik',
                'type'        => 'text',
                'placeholder' => 'Cth. 2026/2027',
                'required'    => true,
                'docx_var'    => null,
            ],
            'no_hp' => [
                'section'     => '01',
                'label'       => 'Nomor HP',
                'i18n'        => 'o_wa',
                'type'        => 'tel',
                'inputmode'   => 'tel',
                'placeholder' => 'Cth. 08123456789',
                'required'    => true,
                'docx_var'    => null,
            ],
            'email' => [
                'section'     => '01',
                'label'       => 'Email PNJ',
                'i18n'        => 'o_email',
                'type'        => 'email',
                'placeholder' => 'nama@pnj.ac.id',
                'required'    => true,
                'docx_var'    => null,
            ],
            'kategori_program' => [
                'section'     => '02',
                'label'       => 'Kategori Program',
                'i18n'        => 'o_kat',
                'type'        => 'select',
                'options'     => [
                    'IISMA'                                                          => 'IISMA',
                    'Exchange/Student Mobility'                                      => 'Exchange/Student Mobility',
                    'Short Course'                                                   => 'Short Course',
                    'Joint Degree'                                                   => 'Joint Degree',
                    'Internship/Magang Internasional'                                => 'Internship/Magang Internasional',
                    'Program Liugong Scholarship to China.'                          => 'Program Liugong Scholarship to China.',
                    'Program Exchange Student dengan Gumi University, Korea Selatan' => 'Program Exchange Student dengan Gumi University, Korea Selatan',
                    'Program Intense 3+1 ST.John University, Taiwan'                 => 'Program Intense 3+1 ST.John University, Taiwan',
                    'Program 2+1+1 Liuzhou Polytechnic University, China'            => 'Program 2+1+1 Liuzhou Polytechnic University, China',
                    'Program 1+1+1 Liugong - LZPU'                                   => 'Program 1+1+1 Liugong - LZPU',
                    'Program Intense - National United University'                   => 'Program Intense - National United University',
                ],
                'required'    => true,
                'aliases'     => ['nama_program'],
                'docx_var'    => 'kategori_program',
            ],
            'institusi_tujuan' => [
                'section'     => '02',
                'label'       => 'Universitas / Perusahaan Tujuan',
                'i18n'        => 'o_univ',
                'type'        => 'text',
                'placeholder' => 'Nama universitas atau perusahaan tujuan',
                'required'    => true,
                'aliases'     => ['universitas_tujuan'],
                'docx_var'    => 'institusi_tujuan',
            ],
            'negara_tujuan' => [
                'section'     => '02',
                'label'       => 'Negara Tujuan',
                'i18n'        => 'l_negara',
                'type'        => 'text',
                'placeholder' => 'Contoh: Jepang / South Korea',
                'required'    => true,
                'docx_var'    => 'negara_tujuan',
            ],
            'tanggal_mulai' => [
                'section'     => '02',
                'label'       => 'Durasi Program: Tanggal Mulai',
                'i18n'        => 'o_mulai',
                'type'        => 'date',
                'role'        => 'start',
                'required'    => true,
                'aliases'     => ['tgl_mulai'],
                'docx_var'    => 'tanggal_mulai',
                'format_docx' => 'date_en',
            ],
            'tanggal_selesai' => [
                'section'     => '02',
                'label'       => 'Durasi Program: Tanggal Selesai',
                'i18n'        => 'o_selesai',
                'type'        => 'date',
                'role'        => 'end',
                'required'    => true,
                'aliases'     => ['tgl_selesai'],
                'docx_var'    => 'tanggal_selesai',
                'format_docx' => 'date_en',
            ],
        ],
    ],

    // ========================================================================
    // 2. TEMPLATE STRUKTUR 5 LAYANAN LAINNYA (UNTUK TAHAP BERIKUTNYA)
    // ========================================================================
    /*
    'rekomendasi_paspor' => [
        'kategori' => 'OUTBOUND',
        'judul'    => 'Surat Rekomendasi Pembuatan Paspor',
        'file'     => __DIR__ . '/../template/Surat Rekomendasi Pembuatan Paspor - outbound.docx',
        'docx_placeholders' => [
            // Daftarkan hasil TemplateProcessor::getVariables() di sini
        ],
        'fields' => [
            // Daftarkan mapping field form di sini
        ],
    ],

    'statement_enrollment' => [
        'kategori' => 'OUTBOUND',
        'judul'    => 'Statement of Enrollment (Active Student Certificate)',
        'file'     => __DIR__ . '/../template/Statement of Enrollment - outbound.docx',
        'docx_placeholders' => [],
        'fields' => [],
    ],

    'director_recommendation' => [
        'kategori' => 'OUTBOUND',
        'judul'    => 'Director Recommendation Letter for Student Mobility',
        'file'     => __DIR__ . '/../template/Director Recommendation Letter - outbound.docx',
        'docx_placeholders' => [],
        'fields' => [],
    ],

    'sp_penjamin' => [
        'kategori' => 'INBOUND',
        'judul'    => 'Surat Pernyataan dan Jaminan (SP Penjamin Visa Inbound)',
        'file'     => __DIR__ . '/../template/Surat Pernyataan dan Jaminan - inbound.docx',
        'docx_placeholders' => [],
        'fields' => [],
    ],

    'izin_belajar' => [
        'kategori' => 'INBOUND',
        'judul'    => 'Surat Pengantar Permohonan Izin Belajar Mahasiswa Asing',
        'file'     => __DIR__ . '/../template/Surat Pengantar Izin Belajar - inbound.docx',
        'docx_placeholders' => [],
        'fields' => [],
    ],
    */
];

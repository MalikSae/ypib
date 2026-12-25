<?php

/*
|--------------------------------------------------------------------------
| Changelog per deploy
|--------------------------------------------------------------------------
|
| Ditampilkan di /admin/changelog. Tambahkan entri baru PALING ATAS setiap kali deploy
| produksi. Tulis dari sudut pandang pengguna (admin, affiliator, pendaftar), bukan teknis.
|
*/

return [
    [
        'date'    => '2026-12-25',
        'title'   => 'Pendaftar dipisah per periode',
        'commit'  => 'ab40c0c',
        'sections' => [
            'Data Pendaftar' => [
                'Pendaftar bernomor PMB-2026 kini berada di periode 2026/2027. Yang bernomor PMB-2027 dan yang belum bernomor tetap di 2027/2028.',
                'Untuk berpindah periode, pakai pilihan Periode di kanan atas. Pilihan ini juga berlaku untuk dashboard, rekap, dan ekspor.',
            ],
            'Penerimaan' => [
                'Pengelola sistem kini bisa menerima banyak pendaftar dalam satu periode sekaligus, lengkap dengan nomor surat kelulusan dan riwayatnya. Penerimaan ini tidak membuat komisi.',
            ],
        ],
    ],
    [
        'date'    => '2026-12-25',
        'title'   => 'Tampilan baru Biaya & Kuota',
        'commit'  => 'bbc1c4e',
        'sections' => [
            'Daftar prodi' => [
                'Kuota, biaya, komisi, dan jumlah pendaftar semua prodi tampil dalam satu tabel ringkas. Di HP tampil sebagai kartu.',
                'Prodi yang tidak ditawarkan dipisah ke tab sendiri.',
                'Salin dari periode lain kini dibuka lewat tombol di kanan atas.',
            ],
            'Ubah biaya' => [
                'Tiap prodi punya halaman ubah sendiri dan disimpan satu per satu, jadi isian yang salah tidak lagi menahan prodi lain.',
                'Minimal DP tampil di bawah total beserta persentasenya, dengan peringatan bila melebihi total.',
                'Rincian biaya bisa disalin dari prodi lain, dan rincian yang terhapus bisa diurungkan sebelum disimpan.',
            ],
        ],
    ],
    [
        'date'    => '2026-12-25',
        'title'   => 'Peringatan sebelum mengubah atau menyalin biaya',
        'commit'  => 'cfcb077',
        'sections' => [
            'Biaya & Kuota' => [
                'Salin Nilai kini hanya untuk kampus yang sedang dibuka, kecuali admin memilih Semua kampus. Sebelumnya semua kampus ikut tertimpa.',
                'Sebelum biaya yang berubah disimpan, muncul daftar prodi dan jumlah pendaftar yang tagihannya ikut berubah.',
                'Jumlah pendaftar tampil di bawah nama tiap prodi.',
                'Di HP, nama rincian biaya tampil penuh dan tombol hapusnya lebih besar.',
            ],
        ],
    ],
    [
        'date'    => '2026-12-25',
        'title'   => 'Perbaikan simpan rincian biaya daftar ulang',
        'commit'  => '1a71cc6',
        'sections' => [
            'Biaya & Kuota' => [
                'Rincian biaya daftar ulang bisa diubah dan disimpan lagi. Sebelumnya semua perubahan di halaman ini gagal tersimpan tanpa pesan.',
                'Bila simpanan ditolak, muncul pesan yang menyebut prodi dan isian yang perlu diperbaiki.',
                'Rincian yang hanya berisi nama atau hanya nominal harus dilengkapi dulu. Isi 0 untuk komponen gratis.',
                'Rincian yang sudah dihapus tidak muncul lagi saat simpanan ditolak karena isian lain.',
            ],
        ],
    ],
    [
        'date'    => '2026-12-17',
        'title'   => 'Perbaikan data Dikti dan posisi stempel',
        'commit'  => 'b130e21',
        'sections' => [
            'Data Dikti' => [
                'Kewarganegaraan menjadi pilihan Indonesia atau Negara lain. Untuk negara lain, admin mengisi kode negaranya.',
                'No HP di Excel Neo Feeder ditulis angka saja, tanpa spasi, tanda hubung, atau +62.',
            ],
            'Surat kelulusan' => [
                'Stempel dan tanda tangan tampil lebih besar dan menimpa nama Ketua PMB seperti cap basah.',
            ],
        ],
    ],
    [
        'date'    => '2026-12-17',
        'title'   => 'Stempel dan tanda tangan Ketua PMB per periode',
        'commit'  => 'e3c40b1',
        'sections' => [
            'Periode' => [
                'Form periode punya isian nama Ketua PMB serta unggah gambar stempel dan tanda tangan (satu PNG transparan).',
                'Surat kelulusan memakai nama dan gambar dari periode pendaftarannya. Saat periode disalin, keduanya ikut tersalin.',
            ],
        ],
    ],
    [
        'date'    => '2026-12-17',
        'title'   => 'Lengkapi Data untuk pelaporan ke Dikti',
        'commit'  => '65bcc0f',
        'sections' => [
            'Mahasiswa' => [
                'Tahap baru "Lengkapi Data" muncul setelah daftar ulang selesai: alamat rinci, KPS, serta data ayah, ibu, dan wali.',
                'Isian boleh dicicil dan disimpan per bagian. Jumlah isian wajib yang sudah terisi selalu terlihat.',
            ],
            'Pendaftar' => [
                'Menu Ekspor punya pilihan Excel Neo Feeder dengan susunan kolom sesuai format Dikti, ditambah kolom Kekurangan.',
                'Filter baru untuk melihat mahasiswa yang data Dikti-nya lengkap atau belum lengkap.',
                'Admin bisa mengisi data Dikti atas nama mahasiswa dan mengunduh PDF semua isiannya dari halaman detail.',
            ],
            'Periode' => [
                'Isian baru Tanggal Masuk Kuliah dan Mulai Semester, dipakai di Excel Neo Feeder.',
            ],
        ],
    ],
    [
        'date'    => '2026-12-17',
        'title'   => 'NIM diisi manual oleh admin',
        'commit'  => '1bb2b3c',
        'sections' => [
            'Pendaftar' => [
                'NIM tidak lagi dibuat otomatis saat daftar ulang selesai. Admin mengisinya di Edit Data pendaftar, dan boleh dikosongkan.',
                'Daftar ulang bisa diselesaikan tanpa NIM dan tanpa Kode Prodi.',
                'e-KTM baru bisa diunduh setelah NIM diisi.',
            ],
            'Periode' => [
                'Isian Nomor Urut NIM Pertama dihapus dari form periode.',
            ],
        ],
    ],
    [
        'date'    => '2026-12-17',
        'title'   => 'Persiapan memulai tahun ajaran baru dari nol',
        'commit'  => '11b856e',
        'sections' => [
            'Data' => [
                'Data mahasiswa, prospek, serta komisi, klik, dan konversi afiliator dapat dikosongkan untuk memulai dari nol.',
                'Akun afiliator, kode referral, rekening, akun staf, prodi, dan biaya tetap tersimpan.',
            ],
        ],
    ],
    [
        'date'    => '2026-11-18',
        'title'   => 'Hasil event, filter langsung, dan tampilan admin yang lebih seragam',
        'commit'  => '5dd920f',
        'sections' => [
            'Event dan Kampanye' => [
                'Setiap event menampilkan jumlah prospek, pendaftar yang sudah bayar, dan yang sudah daftar ulang.',
                'Satu pendaftar dihitung untuk satu event saja: event dari link daftar yang dipakai, atau event pertama yang dihadiri bila daftar tanpa link.',
                'Prospek yang ditandai curang tidak ikut dihitung.',
                'Filter jenis (event kampus atau kampanye online) dan periode, serta pilihan urutan.',
            ],
            'Kelola Prospek' => [
                'Tab status lengkap dengan jumlah, untuk tindak lanjut harian.',
                'Prospek yang paling lama menunggu dihubungi tampil paling atas.',
                'Di Data Afiliasi, kolom Prospek membuka daftar prospek milik affiliator tersebut.',
            ],
            'Filter langsung tanpa tombol Terapkan' => [
                'Daftar langsung tersaring saat mengetik atau memilih filter, tanpa memuat ulang halaman.',
                'Berlaku di Data Pendaftar, Arsip Pendaftar, Kelola Prospek, Event dan Kampanye, Data Afiliasi, Komisi, Program Studi, Bank Soal, Akun Staf, dan riwayat interview Panitia.',
                'Filter tetap tersimpan di alamat halaman, jadi link yang dibagikan menampilkan hasil yang sama.',
                'Filter yang sedang dipakai diberi warna biru muda, dan tombol "Hapus filter" mengosongkan semuanya.',
                'Data Pendaftar: status dipilih dari satu dropdown berisi jumlah per status.',
                'Ekspor Excel tetap mengikuti filter yang sedang aktif.',
            ],
            'Tampilan admin' => [
                'Dropdown baru yang bisa dipakai dengan keyboard dan tidak terpotong di dalam card atau jendela pop-up.',
                'Tabel maksimal dua baris per sel; teks panjang dipotong, teks lengkap muncul saat kursor diarahkan.',
                'Tombol, kotak isian, card, kotak centang, dan pilihan file diseragamkan di semua halaman admin.',
                'Status aktif/tampil di form kampus, soal, fasilitas, partner, prodi, event, dan harga kini berupa saklar on/off.',
                'Tab di halaman Komisi bisa dipindah dengan tombol panah keyboard.',
                'Pesan saat daftar kosong dibuat seragam dan menjelaskan langkah berikutnya.',
            ],
            'Perbaikan' => [
                'Nama affiliator dari kampus lain tidak lagi terlihat di filter Kelola Prospek.',
                'Pencarian Data Afiliasi tidak lagi mengabaikan filter lain, dan ekspornya ikut memakai kata kunci pencarian.',
                'Jumlah di tab Detail Transaksi Komisi kini menampilkan total, bukan jumlah baris di halaman itu saja.',
                'Data Pendaftar tidak lagi bergeser ke samping di layar laptop 1366px.',
            ],
        ],
    ],
    [
        'date'    => '2026-11-08',
        'title'   => 'Halaman changelog',
        'commit'  => null,
        'sections' => [
            'Fitur baru' => [
                'Menu Changelog di dashboard admin (bagian Pengaturan) berisi catatan update dan perbaikan di setiap deploy.',
            ],
        ],
    ],
    [
        'date'    => '2026-11-08',
        'title'   => 'Form minat, kelola prospek, dan penyeragaman tampilan admin',
        'commit'  => '121e1be',
        'sections' => [
            'Fitur baru: Form Minat & Kelola Prospek' => [
                'Form minat publik untuk calon yang belum siap daftar: nama, pendidikan terakhir, sekolah/kampus, WhatsApp, dan prodi (boleh "Belum menentukan").',
                'Setelah kirim, siswa langsung terhubung ke WhatsApp admin kampus dengan pesan berisi kode minat dan link daftar.',
                'Link daftar pribadi: nama dan WhatsApp terkunci, sekali pakai, berlaku sampai periode PMB ditutup.',
                'Potongan daftar ulang per event/kampanye, dipotong otomatis dari tagihan daftar ulang setelah siswa diterima.',
                'Dua jenis form: Event kampus (sosialisasi, tanpa affiliator) dan Kampanye online (dibagikan affiliator).',
                'Menu Kelola Prospek: filter, detail prospek, catatan, riwayat kontak, Chat WA, dan kirim ulang link daftar.',
                'Menu Event dan Kampanye: buat dan edit, salin link, unduh QR.',
            ],
            'Affiliator' => [
                'Prospek dari link kampanye otomatis milik affiliator tersebut dan tidak berpindah ke affiliator lain.',
                'Komisi mengikuti aturan yang sudah ada: komisi pendaftaran saat bayar dikonfirmasi, komisi daftar ulang saat daftar ulang dikonfirmasi.',
                'Dashboard: semua link (Link Umum, per kampus, kampanye) digabung dalam satu accordion; Link Umum terbuka otomatis.',
                'Daftar prospek hanya bisa dilihat, WhatsApp disamarkan sampai prospek mendaftar.',
            ],
            'Pendaftaran' => [
                'Buat akun lewat link form minat: nama dan WhatsApp mengikuti data form minat, dengan opsi "Bukan kamu? Daftar tanpa data ini".',
                'Validasi tahun lulus: 4 digit angka, antara 1950 sampai tahun depan.',
            ],
            'Tampilan admin' => [
                'Tombol dan input diseragamkan (sudut, fokus keyboard, teks 16px di HP).',
                'Form admin di HP hanya satu lapis card; header form (tombol kembali dan judul) satu baris.',
                'Ikon diseragamkan ke Heroicons.',
                'Detail pendaftar: tombol Upload dan Ganti dokumen tidak lagi keluar layar di HP.',
            ],
            'Perbaikan' => [
                'Field nama dan WhatsApp terkunci di form daftar sempat tampil kosong.',
                'Tombol Salin tetap berfungsi walau browser tidak mendukung Clipboard API.',
            ],
        ],
    ],
];

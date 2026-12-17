<?php

namespace App\Support;

use App\Models\Prospect;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Data mahasiswa baru untuk Neo Feeder (PDDikti): daftar isian, kode referensinya, pemeriksaan
 * kelengkapan, dan susunan baris ekspor (format "Format Mahasiswa Baru Neo Feeder", Sheet1).
 * Kode pilihan disalin dari catatan kolom pada berkas format tersebut.
 */
class Dikti
{
    /** Lengkapi Data dibuka setelah daftar ulang selesai; hanya status ini yang diekspor. */
    public const OPEN_STATUS = 'daftar_ulang_selesai';

    /** Agama sebagaimana disimpan pada `registrations.religion` => kode Neo Feeder. */
    public const RELIGION_CODES = [
        'Islam' => '1', 'Kristen' => '2', 'Katolik' => '3', 'Hindu' => '4',
        'Buddha' => '5', 'Konghucu' => '6', 'Lainnya' => '99',
    ];

    public const RESIDENCE = [
        '1' => 'Bersama orang tua', '2' => 'Wali', '3' => 'Kost', '4' => 'Asrama',
        '5' => 'Panti asuhan', '10' => 'Rumah sendiri', '99' => 'Lainnya',
    ];

    public const TRANSPORT = [
        '1' => 'Jalan kaki', '3' => 'Angkutan umum/bus/pete-pete', '4' => 'Mobil/bus antar jemput',
        '5' => 'Kereta api', '6' => 'Ojek', '7' => 'Andong/bendi/sado/dokar/delman/becak',
        '8' => 'Perahu penyeberangan/rakit/getek', '11' => 'Kuda', '12' => 'Sepeda',
        '13' => 'Sepeda motor', '14' => 'Mobil pribadi', '99' => 'Lainnya',
    ];

    public const EDUCATION = [
        '0' => 'Tidak sekolah', '1' => 'PAUD', '2' => 'TK / sederajat', '3' => 'Putus SD',
        '4' => 'SD / sederajat', '5' => 'SMP / sederajat', '6' => 'SMA / sederajat', '7' => 'Paket A',
        '8' => 'Paket B', '9' => 'Paket C', '20' => 'D1', '21' => 'D2', '22' => 'D3', '23' => 'D4',
        '30' => 'S1', '31' => 'Profesi', '32' => 'Sp-1', '35' => 'S2', '36' => 'S2 Terapan',
        '37' => 'Sp-2', '40' => 'S3', '41' => 'S3 Terapan', '90' => 'Non formal', '91' => 'Informal',
        '99' => 'Lainnya',
    ];

    public const OCCUPATION = [
        '1' => 'Tidak bekerja', '2' => 'Nelayan', '3' => 'Petani', '4' => 'Peternak',
        '5' => 'PNS/TNI/Polri', '6' => 'Karyawan swasta', '7' => 'Pedagang kecil', '8' => 'Pedagang besar',
        '9' => 'Wiraswasta', '10' => 'Wirausaha', '11' => 'Buruh', '12' => 'Pensiunan', '13' => 'Peneliti',
        '14' => 'Tim ahli / konsultan', '15' => 'Magang', '16' => 'Tenaga pengajar / instruktur / fasilitator',
        '17' => 'Pimpinan / manajerial', '98' => 'Sudah meninggal', '99' => 'Lainnya',
    ];

    public const INCOME = [
        '11' => 'Kurang dari Rp 500.000', '12' => 'Rp 500.000 - Rp 999.999',
        '13' => 'Rp 1.000.000 - Rp 1.999.999', '14' => 'Rp 2.000.000 - Rp 4.999.999',
        '15' => 'Rp 5.000.000 - Rp 20.000.000', '16' => 'Lebih dari Rp 20.000.000',
    ];

    /** Negara lain: kodenya belum diketahui sampai admin mengisinya dari data referensi Neo Feeder. */
    public const FOREIGN = 'WNA';

    /** Kewarganegaraan yang bisa dipilih mahasiswa. Admin boleh mengisi kode negara dua huruf lainnya. */
    public const NATIONALITY = ['ID' => 'Indonesia', self::FOREIGN => 'Negara lain'];

    /** Jalur masuk Neo Feeder untuk jalur pendaftaran di sistem ini. */
    public const ADMISSION_PATH_CODES = ['umum' => '12', 'prestasi' => '4', 'tahfidz' => '12'];

    /** Kolom Excel Neo Feeder (Sheet1) menurut urutan di berkas format, ditambah "Kekurangan". */
    public const HEADINGS = [
        'NIM', 'Nama', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'NIK', 'Agama', 'NISN',
        'Jalur Pendaftaran', 'NPWP', 'Kewarganegaraan', 'Jenis Pendaftaran', 'Tanggal Masuk Kuliah',
        'Mulai Semester', 'Jalan', 'RT', 'RW', 'Nama Dusun', 'Kelurahan', 'Kecamatan', 'Kode Pos',
        'Jenis Tinggal', 'Alat Transportasi', 'Telp Rumah', 'No HP', 'Email', 'Terima KPS', 'No KPS',
        'NIK Ayah', 'Nama Ayah', 'Tanggal Lahir Ayah', 'Pendidikan Ayah', 'Pekerjaan Ayah', 'Penghasilan Ayah',
        'NIK Ibu', 'Nama Ibu', 'Tanggal Lahir Ibu', 'Pendidikan Ibu', 'Pekerjaan Ibu', 'Penghasilan Ibu',
        'Nama Wali', 'Tanggal Lahir Wali', 'Pendidikan Wali', 'Pekerjaan Wali', 'Penghasilan Wali',
        'Kode Prodi', 'Nama Prodi', 'SKS Diakui', 'Kode PT Asal', 'Nama PT Asal', 'Kode Prodi Asal',
        'Nama Prodi Asal', 'Jenis Pembiayaan', 'Jumlah Biaya Masuk', 'Kekurangan',
    ];

    /**
     * Isian yang dilengkapi pendaftar, per bagian. `required` = wajib menurut template Neo Feeder
     * dan dihitung pada kemajuan "isian wajib". `admin` = hanya diisi admin.
     *
     * @return array<string, array{title: string, fields: array<string, array<string, mixed>>}>
     */
    public static function sections(): array
    {
        $parent = function (string $who, string $label, bool $nameRequired, bool $nik = true): array {
            $fields = [];
            $fields["{$who}_name"] = ['label' => "Nama {$label}", 'type' => 'text', 'max' => 191, 'required' => $nameRequired];
            if ($nik) {
                $fields["{$who}_nik"] = ['label' => "NIK {$label} (16 digit)", 'type' => 'digits', 'max' => 16, 'exact' => true];
            }
            $fields["{$who}_birth_date"] = ['label' => "Tanggal lahir {$label}", 'type' => 'date'];
            $fields["{$who}_education"] = ['label' => "Pendidikan {$label}", 'type' => 'select', 'options' => self::EDUCATION];
            $fields["{$who}_occupation_code"] = ['label' => "Pekerjaan {$label}", 'type' => 'select', 'options' => self::OCCUPATION];
            $fields["{$who}_income"] = ['label' => "Penghasilan {$label}", 'type' => 'select', 'options' => self::INCOME];

            return $fields;
        };

        return [
            'pribadi' => ['title' => 'Data pribadi', 'fields' => [
                'religion'    => ['label' => 'Agama', 'type' => 'select', 'options' => array_combine(array_keys(self::RELIGION_CODES), array_keys(self::RELIGION_CODES)), 'required' => true],
                'nisn'        => ['label' => 'NISN (10 digit)', 'type' => 'digits', 'max' => 10, 'exact' => true, 'required' => true],
                'npwp'        => ['label' => 'NPWP (16 digit, bila ada)', 'type' => 'digits', 'max' => 16, 'exact' => true],
                'nationality' => ['label' => 'Kewarganegaraan', 'type' => 'select', 'options' => self::NATIONALITY, 'required' => true],
            ]],
            'alamat' => ['title' => 'Alamat tempat tinggal', 'fields' => [
                'street'         => ['label' => 'Jalan', 'type' => 'text', 'max' => 191],
                'rt'             => ['label' => 'RT', 'type' => 'digits', 'max' => 3],
                'rw'             => ['label' => 'RW', 'type' => 'digits', 'max' => 3],
                'hamlet'         => ['label' => 'Nama dusun', 'type' => 'text', 'max' => 191],
                'village'        => ['label' => 'Kelurahan / desa (isi - bila tidak ada)', 'type' => 'text', 'max' => 191, 'required' => true],
                'district'       => ['label' => 'Kecamatan', 'type' => 'text', 'max' => 191, 'required' => true],
                'district_code'  => ['label' => 'Kode kecamatan (6 digit, diisi admin)', 'type' => 'digits', 'max' => 6, 'exact' => true, 'admin' => true],
                'postal_code'    => ['label' => 'Kode pos', 'type' => 'digits', 'max' => 5, 'exact' => true],
                'residence_type' => ['label' => 'Jenis tinggal', 'type' => 'select', 'options' => self::RESIDENCE],
                'transportation' => ['label' => 'Alat transportasi', 'type' => 'select', 'options' => self::TRANSPORT],
                'home_phone'     => ['label' => 'Telepon rumah', 'type' => 'digits', 'max' => 20],
            ]],
            'kps' => ['title' => 'Kartu Perlindungan Sosial (KPS)', 'fields' => [
                'kps_recipient' => ['label' => 'Penerima KPS', 'type' => 'select', 'options' => ['1' => 'Ya', '0' => 'Tidak'], 'required' => true],
                'kps_number'    => ['label' => 'Nomor KPS (bila ada)', 'type' => 'text', 'max' => 30],
            ]],
            'ayah'  => ['title' => 'Data ayah', 'fields' => $parent('father', 'ayah', false)],
            'ibu'   => ['title' => 'Data ibu', 'fields' => $parent('mother', 'ibu', true)],
            'wali'  => ['title' => 'Data wali (bila ada)', 'fields' => $parent('guardian', 'wali', false, false)],
        ];
    }

    /** Daftar semua isian: kunci => definisi. */
    public static function fields(bool $withAdmin = true): array
    {
        $all = [];
        foreach (self::sections() as $section) {
            foreach ($section['fields'] as $key => $field) {
                if ($withAdmin || empty($field['admin'])) {
                    $all[$key] = $field;
                }
            }
        }

        return $all;
    }

    /**
     * Aturan validasi untuk satu bagian. Isian boleh kosong karena pengisian boleh dicicil, tetapi
     * isian wajib dan nama ayah yang sudah terisi tidak boleh dikosongkan lagi.
     */
    public static function rules(Registration $registration, string $sectionKey, bool $admin = false): array
    {
        $rules = [];
        foreach ((self::sections()[$sectionKey]['fields'] ?? []) as $key => $field) {
            if (!empty($field['admin']) && !$admin) {
                continue;
            }

            $rules[$key] = match ($field['type']) {
                'date'   => ['nullable', 'date', 'before:today'],
                'digits' => ['nullable', 'regex:/^[0-9]+$/', (empty($field['exact']) ? 'max:' : 'size:') . $field['max']],
                'select' => ['nullable', Rule::in(array_map('strval', array_keys($field['options'])))],
                default  => ['nullable', 'string', 'max:' . ($field['max'] ?? 191)],
            };

            if ($key === 'nationality' && $admin) {
                $rules[$key] = ['nullable', 'regex:/^([A-Za-z]{2}|' . self::FOREIGN . ')$/'];
            }

            if ((!empty($field['required']) || $key === 'father_name') && self::filled($registration, $key)) {
                $rules[$key][0] = 'required';
            }
        }

        return $rules;
    }

    /** Label isian untuk pesan validasi. @return array<string, string> */
    public static function attributes(): array
    {
        return array_map(fn (array $field) => \Illuminate\Support\Str::before($field['label'], ' ('), self::fields());
    }

    /**
     * Simpan satu bagian. Dipakai halaman pendaftar dan halaman admin.
     *
     * @return array<int, string> Label isian yang berubah.
     */
    public static function save(Registration $registration, array $validated): array
    {
        $changed = [];

        foreach (array_intersect_key(self::fields(), $validated) as $key => $field) {
            $value = $validated[$key];
            if ($key === 'nationality' && $value !== null) {
                $value = strtoupper($value);

                // Mahasiswa menyimpan ulang "Negara lain": kode negara dari admin tidak ditimpa.
                if ($value === self::FOREIGN && self::studentValue($registration, $key) === self::FOREIGN) {
                    continue;
                }
            }

            if ((string) self::value($registration, $key) !== (string) $value) {
                $registration->forceFill([$key => $value]);
                $changed[] = $field['label'];
            }
        }

        if ($changed) {
            $registration->save();
        }

        return $changed;
    }

    /** Nilai isian dalam bentuk terbaca (label pilihan, tanggal Indonesia) untuk detail dan PDF. */
    public static function display(Registration $registration, string $key): ?string
    {
        $field = self::fields()[$key];
        $value = self::value($registration, $key);

        if ($value === null || $value === '') {
            return null;
        }

        return match ($field['type']) {
            'select' => $field['options'][$value] ?? (string) $value,
            'date'   => \Illuminate\Support\Carbon::parse($value)->translatedFormat('d F Y'),
            default  => (string) $value,
        };
    }

    /** Nilai isian untuk ditampilkan di formulir. */
    public static function value(Registration $registration, string $key): mixed
    {
        $value = $registration->{$key};

        if ($key === 'kps_recipient') {
            return $value === null ? null : ($value ? '1' : '0');
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return $value;
    }

    /** Seperti value(), tetapi kode negara asing dari admin tampil sebagai pilihan "Negara lain". */
    public static function studentValue(Registration $registration, string $key): mixed
    {
        $value = self::value($registration, $key);

        return $key === 'nationality' && $value !== 'ID' && self::filled($registration, $key) ? self::FOREIGN : $value;
    }

    /** Isian wajib yang masih kosong dan menjadi tugas pendaftar. @return array<string, string> kunci => label */
    public static function studentMissing(Registration $registration): array
    {
        $missing = [];
        foreach (self::fields(false) as $key => $field) {
            if (!empty($field['required']) && !self::filled($registration, $key)) {
                $missing[$key] = \Illuminate\Support\Str::before($field['label'], ' (');
            }
        }

        return $missing;
    }

    /** Jumlah isian wajib pendaftar: [terisi, total]. */
    public static function progress(Registration $registration): array
    {
        $total = count(array_filter(self::fields(false), fn ($f) => !empty($f['required'])));

        return [$total - count(self::studentMissing($registration)), $total];
    }

    /**
     * Semua kekurangan untuk Neo Feeder: isian pendaftar ditambah data sisi kampus
     * (NIM, kode prodi, tanggal masuk, semester mulai). @return array<int, string>
     */
    public static function missing(Registration $registration): array
    {
        $missing = array_values(self::studentMissing($registration));

        foreach ([
            'NIM'                 => $registration->nim,
            'Kode prodi'          => $registration->firstChoiceProgram?->kode_prodi,
            'Tanggal masuk kuliah' => $registration->period?->study_start_date,
            'Mulai semester'      => $registration->period?->start_semester,
            'Email'               => $registration->user?->email,
            'No HP'               => $registration->phone,
            'Jumlah biaya masuk'  => self::entryFee($registration) ?: null,
        ] as $label => $value) {
            if (blank($value)) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /** Biaya masuk: pembayaran pendaftaran ditambah pembayaran daftar ulang yang terverifikasi. */
    public static function entryFee(Registration $registration): int
    {
        // Ekspor memuat totalnya sekaligus (withSum) supaya tidak ada kueri per baris.
        $rePaid = array_key_exists('re_registration_paid_sum', $registration->getAttributes())
            ? (int) $registration->re_registration_paid_sum
            : $registration->reRegistrationPaid();

        return (int) $registration->registration_fee_paid + $rePaid;
    }

    /**
     * Saring pendaftaran lengkap atau belum lengkap; syaratnya sama dengan missing(). Hanya
     * mahasiswa yang daftar ulangnya selesai yang dinilai.
     */
    public static function whereComplete(Builder $query, bool $complete): Builder
    {
        $blank = function (Builder $q): void {
            foreach (self::fields(false) as $key => $field) {
                if (empty($field['required'])) {
                    continue;
                }
                $q->orWhereNull($key);
                if ($key === 'religion') {
                    $q->orWhereNotIn($key, array_keys(self::RELIGION_CODES));
                } elseif ($key === 'nationality') {
                    $q->orWhereRaw("nationality NOT REGEXP '^[A-Za-z]{2}$'");
                } elseif ($key !== 'kps_recipient') {
                    $q->orWhere($key, '');
                }
            }

            $q->orWhereNull('nim')->orWhere('nim', '')
                ->orWhereNull('phone')->orWhere('phone', '')
                ->orWhereDoesntHave('firstChoiceProgram', fn ($p) => $p->where('kode_prodi', '!=', ''))
                ->orWhereDoesntHave('period', fn ($p) => $p->whereNotNull('study_start_date')->where('start_semester', '!=', ''))
                ->orWhereDoesntHave('user', fn ($u) => $u->where('email', '!=', ''))
                ->orWhere(fn ($f) => $f
                    ->where(fn ($r) => $r->whereNull('registration_fee_paid')->orWhere('registration_fee_paid', 0))
                    ->whereDoesntHave('payments', fn ($p) => $p->reRegistration()->verified()->where('amount', '>', 0)));
        };

        $query->where('status', self::OPEN_STATUS);

        return $complete ? $query->whereNot($blank) : $query->where($blank);
    }

    /**
     * Baris ekspor Neo Feeder (urutan = HEADINGS). `$sharedCodes` berisi kode prodi yang dipakai
     * lebih dari satu program: hanya untuk itu "Nama Prodi" diisi (sesuai catatan template).
     *
     * @param  array<int, string>  $sharedCodes
     */
    public static function row(Registration $r, array $sharedCodes = []): array
    {
        $period = $r->period;
        $program = $r->firstChoiceProgram;
        $date = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : '';
        $kode = (string) ($program?->kode_prodi ?? '');
        $parent = fn (string $who) => [
            $date($r->{"{$who}_birth_date"}),
            (string) $r->{"{$who}_education"},
            (string) $r->{"{$who}_occupation_code"},
            (string) $r->{"{$who}_income"},
        ];

        $entryFee = self::entryFee($r);

        return array_merge(
            [
                (string) $r->nim,
                (string) $r->full_name,
                (string) $r->birth_place,
                $date($r->birth_date),
                $r->gender === 'female' ? 'P' : 'L',
                (string) $r->nik,
                self::RELIGION_CODES[$r->religion] ?? '',
                (string) $r->nisn,
                self::ADMISSION_PATH_CODES[$r->admission_path] ?? '12',
                (string) $r->npwp,
                self::filled($r, 'nationality') ? strtoupper($r->nationality) : '',
                '1',
                $date($period?->study_start_date),
                (string) $period?->start_semester,
                (string) ($r->street ?: ''),
                (string) $r->rt,
                (string) $r->rw,
                (string) $r->hamlet,
                (string) $r->village,
                (string) ($r->district_code ?: '000000'),
                (string) $r->postal_code,
                (string) $r->residence_type,
                (string) $r->transportation,
                (string) $r->home_phone,
                // Angka saja. Nomor di luar pola seluler Indonesia cukup dibuang tanda bacanya.
                Prospect::normalizePhone($r->phone) ?? preg_replace('/\D+/', '', (string) $r->phone),
                (string) $r->user?->email,
                $r->kps_recipient === null ? '' : ($r->kps_recipient ? '1' : '0'),
                (string) $r->kps_number,
                (string) $r->father_nik,
                (string) $r->father_name,
            ],
            $parent('father'),
            [(string) $r->mother_nik, (string) $r->mother_name],
            $parent('mother'),
            [(string) $r->guardian_name],
            $parent('guardian'),
            [
                $kode,
                $kode !== '' && in_array($kode, $sharedCodes, true) ? (string) $program?->name : '',
                '', '', '', '', '',
                '1',
                $entryFee > 0 ? $entryFee : '',
                implode(', ', self::missing($r)),
            ]
        );
    }

    /** Kode prodi yang dipakai lebih dari satu program (prodi reguler dan non-reguler). */
    public static function sharedProgramCodes(): array
    {
        return \App\Models\Program::whereNotNull('kode_prodi')->where('kode_prodi', '!=', '')
            ->select('kode_prodi')->groupBy('kode_prodi')->havingRaw('COUNT(*) > 1')
            ->pluck('kode_prodi')->all();
    }

    private static function filled(Registration $registration, string $key): bool
    {
        $value = $registration->{$key};

        return match ($key) {
            'kps_recipient' => $value !== null,
            'religion'      => isset(self::RELIGION_CODES[$value]),
            'nationality'   => preg_match('/^[A-Za-z]{2}$/', (string) $value) === 1,
            default         => filled($value),
        };
    }
}

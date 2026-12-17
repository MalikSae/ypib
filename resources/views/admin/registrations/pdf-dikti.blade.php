@php
    use App\Support\Dikti;

    $groups = [
        'Data mahasiswa' => [
            'NIM'                 => $registration->nim,
            'Nomor pendaftaran'   => $registration->registration_number,
            'Nama'                => $registration->full_name,
            'NIK'                 => $registration->nik,
            'Tempat lahir'        => $registration->birth_place,
            'Tanggal lahir'       => $registration->birth_date?->translatedFormat('d F Y'),
            'Jenis kelamin'       => $registration->gender === 'female' ? 'Perempuan' : 'Laki-laki',
            'No HP'               => $registration->phone,
            'Email'               => $registration->user?->email,
            'Alamat lengkap'      => $registration->address,
        ],
        'Pendidikan terakhir' => [
            'Jenjang'             => $registration->educationConfigForRegistration()['label'],
            'Asal sekolah'        => $registration->school_name,
            'Jurusan'             => $registration->school_major,
            'Tahun lulus'         => $registration->graduation_year,
            'Nilai'               => $registration->school_grade,
            'Nomor ijazah'        => $registration->certificate_number,
        ],
        'Data kampus' => [
            'Program studi'       => $registration->firstChoiceProgram?->name,
            'Kode prodi'          => $registration->firstChoiceProgram?->kode_prodi,
            'Jalur pendaftaran'   => $registration->admissionPathLabel(),
            'Jenis pendaftaran'   => 'Peserta didik baru',
            'Tanggal masuk kuliah' => $registration->period?->study_start_date?->translatedFormat('d F Y'),
            'Mulai semester'      => $registration->period?->start_semester,
            'Jenis pembiayaan'    => 'Mandiri',
            'Jumlah biaya masuk'  => 'Rp ' . number_format(Dikti::entryFee($registration), 0, ',', '.'),
        ],
    ];

    $short = fn (string $label) => \Illuminate\Support\Str::before($label, ' (');
    foreach (Dikti::sections() as $section) {
        foreach ($section['fields'] as $key => $field) {
            $groups[$short($section['title'])][$short($field['label'])] = Dikti::display($registration, $key);
        }
    }
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 36px 48px; }
    body { font-family: Arial, sans-serif; font-size: 11px; color: #222; }
    h1 { font-size: 16px; margin: 0 0 2px; }
    h2 { font-size: 12px; margin: 16px 0 4px; padding-bottom: 3px; border-bottom: 1px solid #999; page-break-after: avoid; }
    table { width: 100%; border-collapse: collapse; }
    tr { page-break-inside: avoid; }
    td { padding: 3px 0; vertical-align: top; }
    .label { width: 230px; color: #555; }
</style>
</head>
<body>
    <h1>Data Mahasiswa</h1>
    <div>Universitas YPIB Majalengka, {{ $registration->period?->name }}</div>

    @foreach($groups as $title => $rows)
        <h2>{{ $title }}</h2>
        <table>
            @foreach($rows as $label => $value)
                <tr><td class="label">{{ $label }}</td><td>{{ filled($value) ? $value : '-' }}</td></tr>
            @endforeach
        </table>
    @endforeach
</body>
</html>

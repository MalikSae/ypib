<?php

namespace App\Exports;

use App\Models\Registration;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RegistrationExport extends SafeValueBinder implements FromCollection, WithHeadings, WithMapping, WithCustomValueBinder
{
    /**
     * XLSX menyimpan seluruh sel di memori (PhpSpreadsheet): ±25 MB per 1.000 baris.
     * Di atas batas ini ekspor harus memakai CSV streaming.
     */
    public const XLSX_MAX_ROWS = 5000;

    protected $prodiId;
    protected $status;
    protected $periodId;
    protected $search;
    protected $completeness;

    public function __construct($prodiId = null, $status = null, $periodId = null, $search = null, $completeness = null)
    {
        $this->prodiId = $prodiId;
        $this->status = $status;
        $this->periodId = $periodId;
        $this->search = $search;
        $this->completeness = $completeness;
    }

    /** Query terfilter tanpa urutan; dipakai collection() dan ekspor CSV streaming. */
    public function query()
    {
        $query = Registration::with(['user', 'referrer.user', 'firstChoiceProgram', 'secondChoiceProgram']);

        if ($this->periodId) {
            $query->where('period_id', $this->periodId);
        }
        if ($this->prodiId) {
            $query->where('first_choice_program_id', $this->prodiId);
        }
        if ($this->status) {
            $query->where('status', $this->status);
        }
        if ($this->completeness) {
            \App\Support\Dikti::whereComplete($query, $this->completeness === 'lengkap');
        }
        if ($this->search) {
            // Sama dengan pencarian di daftar pendaftar: nama atau nomor pendaftaran.
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('registration_number', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function collection()
    {
        return $this->query()->latest()->get();
    }

    /**
     * Baris CSV: nilai teks dinetralkan dari injeksi formula, dan deretan digit yang
     * akan rusak di Excel (angka nol di depan hilang, >= 15 digit dibulatkan) dibungkus
     * ="..." agar tampil sebagai teks. Digit murni, jadi aman dari injeksi.
     */
    public function csvRow($registration): array
    {
        return array_map(function ($value) {
            $value = \App\Support\CsvSanitizer::cell($value);

            if (is_string($value) && $value !== '' && ctype_digit($value)
                && (($value[0] === '0' && strlen($value) > 1) || strlen($value) >= 15)) {
                return '="' . $value . '"';
            }

            return $value;
        }, $this->map($registration));
    }

    public function headings(): array
    {
        return [
            'No. Registrasi',
            'Nama Lengkap',
            'Email',
            'NIK',
            'No. HP',
            'Asal Sekolah',
            'Tahun Lulus',
            'Jalur Masuk',
            'Pilihan 1',
            'Pilihan 2',
            'Kode Referral',
            'Nama Referrer',
            'Status',
            'Tanggal Daftar',
            'Pendidikan Terakhir',
        ];
    }

    public function map($registration): array
    {
        return [
            $registration->registration_number,
            $registration->full_name,
            $registration->user?->email,
            $registration->nik,
            $registration->phone,
            $registration->school_name,
            $registration->graduation_year,
            $registration->admission_path,
            $registration->firstChoiceProgram?->name,
            $registration->secondChoiceProgram?->name,
            $registration->referrer?->code,
            $registration->referrer?->user?->name,
            $registration->status,
            $registration->created_at->format('d/m/Y H:i'),
            \App\Models\Registration::educationConfig($registration->education_level)['label'],
        ];
    }
}

<?php

namespace App\Exports;

use App\Models\Registration;
use App\Support\Dikti;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Data mahasiswa dalam susunan Sheet1 berkas format Neo Feeder, ditambah kolom "Kekurangan" di
 * ujung kanan. Hanya pendaftar yang daftar ulangnya selesai.
 */
class NeoFeederExport extends DefaultValueBinder implements FromCollection, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping, WithTitle
{
    /** 55 kolom per baris, jadi batasnya lebih rendah dari RegistrationExport::XLSX_MAX_ROWS. */
    public const MAX_ROWS = 1500;

    /** @var array<int, string> */
    private array $sharedCodes;

    public function __construct(
        private readonly ?int $periodId = null,
        private readonly ?int $programId = null,
        private readonly ?string $search = null,
        private readonly ?string $completeness = null,
    ) {
        $this->sharedCodes = Dikti::sharedProgramCodes();
    }

    public function query(): Builder
    {
        return Registration::forPeriod($this->periodId)
            ->where('status', Dikti::OPEN_STATUS)
            ->when($this->programId, fn ($q) => $q->where('first_choice_program_id', $this->programId))
            ->when($this->search, fn ($q) => $q->where(fn ($s) => $s
                ->where('registration_number', 'like', "%{$this->search}%")
                ->orWhere('full_name', 'like', "%{$this->search}%")))
            ->when($this->completeness, fn ($q) => Dikti::whereComplete($q, $this->completeness === 'lengkap'));
    }

    public function collection()
    {
        return $this->query()
            ->with(['user', 'period', 'firstChoiceProgram'])
            ->withSum(['payments as re_registration_paid_sum' => fn ($q) => $q->reRegistration()->verified()], 'amount')
            ->orderBy('first_choice_program_id')->orderBy('full_name')
            ->get();
    }

    public function title(): string
    {
        return 'Sheet1';
    }

    public function headings(): array
    {
        return Dikti::HEADINGS;
    }

    public function map($registration): array
    {
        return Dikti::row($registration, $this->sharedCodes);
    }

    /** Format teks di semua kolom, sama dengan berkas format aslinya. */
    public function columnFormats(): array
    {
        return ['A:' . Coordinate::stringFromColumnIndex(count(Dikti::HEADINGS)) => NumberFormat::FORMAT_TEXT];
    }

    /**
     * Semua teks ditulis apa adanya: angka nol di depan (000000, No HP) dan NIK 16 digit tetap
     * utuh, dan isian yang diawali "=" tidak menjadi formula.
     */
    public function bindValue(Cell $cell, $value = null): bool
    {
        if (is_string($value) && $value !== '') {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value === '' ? null : $value);
    }
}

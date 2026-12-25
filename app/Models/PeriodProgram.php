<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Biaya, kuota, dan komisi sebuah prodi pada satu periode (PLAN_MULTI_PERIODE.md 5.1, K6).
 * Pendaftaran selalu membaca baris milik periode pendaftarannya, sehingga mengubah harga
 * tahun berikutnya tidak mengubah SKL atau halaman bayar pendaftar lama.
 */
class PeriodProgram extends Model
{
    protected $fillable = [
        'period_id',
        'program_id',
        'campus_id',
        'is_offered',
        'quota',
        'registration_fee',
        're_registration_fee',
        're_registration_fee_details',
        're_registration_minimum_payment',
        'referral_reward_amount',
        're_registration_reward_amount',
    ];

    protected $casts = [
        'is_offered'                  => 'boolean',
        're_registration_fee_details' => 'array',
    ];

    /** Kolom nilai (selain kunci) yang disalin antar sumber. */
    public const TERM_COLUMNS = [
        'quota',
        'registration_fee',
        're_registration_fee',
        're_registration_fee_details',
        're_registration_minimum_payment',
        'referral_reward_amount',
        're_registration_reward_amount',
    ];

    public function period()
    {
        return $this->belongsTo(PmbPeriod::class, 'period_id');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function campus()
    {
        return $this->belongsTo(Campus::class, 'campus_id');
    }

    /** Kampus selain bawaan: prodi baru ditawarkan setelah admin mengaturnya (punya baris tersimpan). */
    public function offeredAt(Campus $campus): bool
    {
        return ($this->exists || $campus->is_default) && $this->is_offered;
    }

    /** Baris tanpa kampus eksplisit (kode lama) menjadi milik kampus bawaan. */
    protected static function booted(): void
    {
        static::creating(function (self $row) {
            $row->campus_id ??= Campus::defaultId();
        });
    }

    /**
     * Pastikan setiap prodi punya baris pada periode ini di kampus bawaan. Nilai awal diambil
     * dari `programs` (cadangan). Prodi yang ditambah belakangan (`offered = false`) tidak
     * ditawarkan sampai admin mengaturnya. Kampus lain diatur manual oleh admin.
     */
    public static function seedFromPrograms(PmbPeriod $period, ?bool $offered = null, ?int $onlyProgramId = null): void
    {
        $campusId = Campus::defaultId();

        $existing = static::where('period_id', $period->id)
            ->where('campus_id', $campusId)
            ->pluck('program_id')->all();

        Program::query()
            ->whereNotIn('id', $existing)
            ->when($onlyProgramId, fn ($q) => $q->whereKey($onlyProgramId))
            ->get()->each(function (Program $program) use ($period, $offered, $campusId) {
            $row = new static(['period_id' => $period->id, 'program_id' => $program->id, 'campus_id' => $campusId]);
            $row->is_offered = $offered ?? (bool) $program->is_active;

            foreach (static::TERM_COLUMNS as $column) {
                $row->{$column} = $program->{$column};
            }

            $row->save();
        });
    }

    /**
     * Salin matriks dari satu periode ke periode lain. Baris yang sudah ada di tujuan ditimpa
     * hanya bila $overwrite; prodi yang belum punya baris di sumber diisi dari `programs`.
     * $campusId membatasi salinan ke satu kampus (null = semua kampus).
     */
    public static function copyBetween(PmbPeriod $from, PmbPeriod $to, bool $overwrite = false, ?int $campusId = null): int
    {
        $copied = 0;

        $sources = static::where('period_id', $from->id)
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->get();

        foreach ($sources as $source) {
            $target = static::where('period_id', $to->id)
                ->where('program_id', $source->program_id)
                ->where('campus_id', $source->campus_id)
                ->first();

            if ($target && !$overwrite) {
                continue;
            }

            $target ??= new static([
                'period_id'  => $to->id,
                'program_id' => $source->program_id,
                'campus_id'  => $source->campus_id,
            ]);
            $target->is_offered = $source->is_offered;
            foreach (static::TERM_COLUMNS as $column) {
                $target->{$column} = $source->{$column};
            }
            $target->save();
            $copied++;
        }

        static::seedFromPrograms($to);

        return $copied;
    }
}

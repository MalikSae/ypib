<?php

namespace App\Support;

use App\Models\Campus;
use App\Models\PmbPeriod;
use App\Models\Registration;
use App\Models\Scopes\CampusScope;

/** Pendaftar yang tagihannya ikut berubah bila biaya sebuah periode diubah. */
class FeeImpact
{
    public const NONE = ['billed' => 0, 'unpaid' => 0];

    /**
     * Jumlah per kampus lalu per prodi.
     * `billed`: semua selain yang ditolak (daftar ulang selesai pun bisa masih punya sisa tagihan).
     * `unpaid`: yang belum membayar biaya pendaftaran.
     *
     * @return array<int, array<int, array{billed: int, unpaid: int}>>
     */
    public static function counts(PmbPeriod $period): array
    {
        $counts = [];

        Registration::withoutGlobalScope(CampusScope::class)
            ->where('period_id', $period->id)
            ->whereNotNull('first_choice_program_id')
            ->where('status', '!=', 'ditolak')
            ->selectRaw('campus_id, first_choice_program_id, status, count(*) as total')
            ->groupBy('campus_id', 'first_choice_program_id', 'status')
            ->toBase()->get()
            ->each(function ($row) use (&$counts) {
                $entry = &$counts[Campus::idOf($row->campus_id)][$row->first_choice_program_id];
                $entry ??= self::NONE;
                $entry['billed'] += (int) $row->total;
                $entry['unpaid'] += $row->status === 'menunggu_pembayaran' ? (int) $row->total : 0;
            });

        return $counts;
    }
}

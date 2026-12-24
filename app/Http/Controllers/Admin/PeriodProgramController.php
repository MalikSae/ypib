<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\PeriodProgram;
use App\Models\PmbPeriod;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Biaya, kuota, dan komisi per prodi pada satu periode (PLAN_MULTI_PERIODE.md T3b, K6).
 * Periode arsip hanya baca supaya SKL dan halaman bayar pendaftar lama tidak berubah.
 */
class PeriodProgramController extends Controller
{
    private const MAX_FEE_DETAILS = 20;

    public function edit(Request $request, int $id)
    {
        $period = PmbPeriod::findOrFail($id);

        $campuses = Campus::orderByDesc('is_default')->orderBy('name')->get();
        $campus = $campuses->firstWhere('id', (int) $request->query('campus')) ?? $campuses->firstWhere('is_default', true);

        $programs = Program::with('faculty')->orderBy('name')->get();
        Program::preloadTerms($programs, $period, $campus);

        $otherPeriods = PmbPeriod::where('id', '!=', $period->id)
            ->orderByDesc('open_date')->orderByDesc('id')->get();

        return view('admin.periods.pricing', [
            'period'       => $period,
            'campus'       => $campus,
            'campuses'     => $campuses,
            'programs'     => $programs,
            'otherPeriods' => $otherPeriods,
            'readOnly'     => $period->isArchived(),
            'maxDetails'   => self::MAX_FEE_DETAILS,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $period = PmbPeriod::findOrFail($id);

        if ($period->isArchived()) {
            return redirect()->route('admin.periods.pricing', $period->id)
                ->with('error', 'Periode yang diarsipkan hanya baca. Buka kembali periode ini sebelum mengubah biaya.');
        }

        $validator = Validator::make($request->all(), [
            'campus_id'                                  => 'nullable|integer|exists:campuses,id',
            'programs'                                   => 'required|array|min:1',
            'programs.*.quota'                           => 'required|integer|min:0|max:100000',
            'programs.*.registration_fee'                => 'required|integer|min:0|max:2000000000',
            'programs.*.re_registration_minimum_payment' => 'required|integer|min:0|max:2000000000',
            'programs.*.referral_reward_amount'          => 'required|integer|min:0|max:2000000000',
            'programs.*.re_registration_reward_amount'   => 'required|integer|min:0|max:2000000000',
            'programs.*.fee_names'                       => 'nullable|array|max:' . self::MAX_FEE_DETAILS,
            // Nama dan nominal berpasangan; baris yang kosong keduanya diabaikan.
            'programs.*.fee_names.*'                     => 'nullable|required_with:programs.*.fee_amounts.*|string|max:255',
            'programs.*.fee_amounts'                     => 'nullable|array|max:' . self::MAX_FEE_DETAILS,
            'programs.*.fee_amounts.*'                   => 'nullable|required_with:programs.*.fee_names.*|string|max:20',
        ], [
            'programs.*.fee_names.max'               => 'Rincian biaya maksimal :max komponen.',
            'programs.*.fee_names.*.required_with'   => 'Baris :second-position: nama rincian belum diisi.',
            'programs.*.fee_names.*.max'             => 'Baris :second-position: nama rincian maksimal :max karakter.',
            'programs.*.fee_amounts.max'             => 'Rincian biaya maksimal :max komponen.',
            'programs.*.fee_amounts.*.required_with' => 'Baris :second-position: nominal belum diisi. Isi 0 bila gratis.',
            'programs.*.fee_amounts.*.max'           => 'Baris :second-position: nominal terlalu panjang.',
        ], [
            'programs.*.quota'                           => 'Kuota',
            'programs.*.registration_fee'                => 'Biaya pendaftaran',
            'programs.*.re_registration_minimum_payment' => 'Minimal DP daftar ulang',
            'programs.*.referral_reward_amount'          => 'Komisi pendaftaran',
            'programs.*.re_registration_reward_amount'   => 'Komisi daftar ulang',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()
                ->with('error', $this->rejectedMessage($validator->errors()->keys()));
        }

        $input = $request->input('programs');
        $knownIds = Program::whereIn('id', array_map('intval', array_keys($input)))->pluck('id')->all();

        // Tanpa campus_id: kampus bawaan (kompatibel dengan klien lama).
        $campus = Campus::findOrFail(Campus::idOf($request->input('campus_id')));

        DB::transaction(function () use ($period, $input, $knownIds, $campus) {
            foreach ($knownIds as $programId) {
                $row = $input[$programId];

                [$details, $total] = $this->feeDetails($row['fee_names'] ?? [], $row['fee_amounts'] ?? []);

                PeriodProgram::updateOrCreate(
                    ['period_id' => $period->id, 'program_id' => $programId, 'campus_id' => $campus->id],
                    [
                        'is_offered'                      => !empty($row['is_offered']),
                        'quota'                           => (int) $row['quota'],
                        'registration_fee'                => (int) $row['registration_fee'],
                        're_registration_fee'             => $total,
                        're_registration_fee_details'     => $details,
                        're_registration_minimum_payment' => (int) $row['re_registration_minimum_payment'],
                        'referral_reward_amount'          => (int) $row['referral_reward_amount'],
                        're_registration_reward_amount'   => (int) $row['re_registration_reward_amount'],
                    ]
                );
            }
        });

        Log::info('PMB period pricing updated', [
            'period_id' => $period->id,
            'campus_id' => $campus->id,
            'programs'  => count($knownIds),
            'by_user'   => Auth::id(),
        ]);

        return redirect()->route('admin.periods.pricing', ['id' => $period->id, 'campus' => $campus->id])
            ->with('success', 'Biaya, kuota, dan komisi periode "' . $period->name . '" (' . $campus->name . ') disimpan.');
    }

    public function copy(Request $request, int $id)
    {
        $period = PmbPeriod::findOrFail($id);

        if ($period->isArchived()) {
            return redirect()->route('admin.periods.pricing', $period->id)
                ->with('error', 'Periode yang diarsipkan hanya baca.');
        }

        $data = $request->validate([
            'source_period_id' => 'required|integer|exists:pmb_periods,id|different:' . $period->id,
        ]);

        $source = PmbPeriod::findOrFail($data['source_period_id']);
        $copied = PeriodProgram::copyBetween($source, $period, true);

        Log::info('PMB period pricing copied', [
            'period_id' => $period->id,
            'source_id' => $source->id,
            'programs'  => $copied,
            'by_user'   => Auth::id(),
        ]);

        return redirect()->route('admin.periods.pricing', $period->id)
            ->with('success', "Nilai {$copied} prodi disalin dari \"{$source->name}\". Periksa lalu simpan bila ada penyesuaian.");
    }

    /**
     * Pesan di atas halaman saat simpanan ditolak: menyebut prodinya, karena form ini panjang.
     *
     * @param array<int, string> $errorKeys
     */
    private function rejectedMessage(array $errorKeys): string
    {
        $ids = collect($errorKeys)->map(fn ($key) => (int) (explode('.', $key)[1] ?? 0))->unique();
        $names = Program::whereIn('id', $ids)->orderBy('name')->pluck('name');

        return 'Belum ada perubahan yang disimpan. '
            . ($names->isEmpty() ? 'Muat ulang halaman lalu coba lagi.' : 'Periksa isian pada: ' . $names->implode(', ') . '.');
    }

    /**
     * Rincian biaya daftar ulang dari baris form (nama + nominal). Baris kosong dibuang;
     * total biaya daftar ulang selalu dihitung dari rincian.
     *
     * @return array{0: array<int, array{name: string, amount: int}>, 1: int}
     */
    private function feeDetails(array $names, array $amounts): array
    {
        $details = [];
        $total = 0;

        foreach ($names as $index => $name) {
            $name = trim((string) $name);
            if ($name === '' || !isset($amounts[$index])) {
                continue;
            }

            $amount = (int) preg_replace('/\D/', '', (string) $amounts[$index]);
            $details[] = ['name' => $name, 'amount' => $amount];
            $total += $amount;
        }

        return [$details, $total];
    }
}

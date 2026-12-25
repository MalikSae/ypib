<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Livewire\Admin\PeriodPricingList;
use App\Models\Campus;
use App\Models\PeriodProgram;
use App\Models\PmbPeriod;
use App\Models\Program;
use App\Support\FeeImpact;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Biaya, kuota, dan komisi per prodi pada satu periode (PLAN_MULTI_PERIODE.md T3b, K6).
 * Periode arsip hanya baca supaya SKL dan halaman bayar pendaftar lama tidak berubah.
 */
class PeriodProgramController extends Controller
{
    private const MAX_FEE_DETAILS = 20;

    /** Ringkasan semua prodi pada satu kampus. */
    public function index(Request $request, int $id)
    {
        $period = PmbPeriod::findOrFail($id);
        $campuses = $this->campuses();

        return view('admin.periods.pricing', [
            'period'       => $period,
            'campus'       => $this->selectedCampus($request, $campuses),
            'campuses'     => $campuses,
            'registrants'  => FeeImpact::counts($period),
            'otherPeriods' => PmbPeriod::where('id', '!=', $period->id)->orderByDesc('open_date')->orderByDesc('id')->get(),
            'readOnly'     => $period->isArchived(),
        ]);
    }

    /** Form satu prodi di satu kampus. */
    public function edit(Request $request, int $id, int $programId)
    {
        $period = PmbPeriod::findOrFail($id);
        $campus = $this->selectedCampus($request, $this->campuses());

        $programs = Program::with('faculty')->orderBy('name')->get();
        Program::preloadTerms($programs, $period, $campus);
        $program = $programs->find($programId) ?? abort(404);

        // Rincian prodi lain pada periode dan kampus yang sama, untuk "Salin rincian dari prodi lain".
        $sources = $programs->except($program->id)
            ->map(fn (Program $other) => ['id' => $other->id, 'name' => $other->name, 'items' => $other->termsFor($period, $campus)->re_registration_fee_details ?? []])
            ->filter(fn (array $source) => $source['items'] !== [])
            ->values();

        return view('admin.periods.pricing-form', [
            'period'     => $period,
            'campus'     => $campus,
            'program'    => $program,
            'terms'      => $program->termsFor($period, $campus),
            'sources'    => $sources,
            'impact'     => FeeImpact::counts($period)[$campus->id][$program->id] ?? FeeImpact::NONE,
            'readOnly'   => $period->isArchived(),
            'maxDetails' => self::MAX_FEE_DETAILS,
        ]);
    }

    public function update(Request $request, int $id, int $programId)
    {
        $period = PmbPeriod::findOrFail($id);
        $program = Program::findOrFail($programId);

        if ($period->isArchived()) {
            return redirect()->route('admin.periods.pricing', $period->id)
                ->with('error', 'Periode yang diarsipkan hanya baca. Buka kembali periode ini sebelum mengubah biaya.');
        }

        $validator = Validator::make($request->all(), [
            'campus_id'                       => 'required|integer|exists:campuses,id',
            'is_offered'                      => 'nullable|boolean',
            'quota'                           => 'required|integer|min:0|max:100000',
            'registration_fee'                => 'required|integer|min:0|max:2000000000',
            're_registration_minimum_payment' => 'required|integer|min:0|max:2000000000',
            'referral_reward_amount'          => 'required|integer|min:0|max:2000000000',
            're_registration_reward_amount'   => 'required|integer|min:0|max:2000000000',
            // Nama dan nominal berpasangan; baris yang kosong keduanya diabaikan.
            'fee_names'                       => 'nullable|array|max:' . self::MAX_FEE_DETAILS,
            'fee_names.*'                     => 'nullable|required_with:fee_amounts.*|string|max:255',
            'fee_amounts'                     => 'nullable|array|max:' . self::MAX_FEE_DETAILS,
            'fee_amounts.*'                   => 'nullable|required_with:fee_names.*|string|max:20',
        ], [
            'fee_names.max'               => 'Rincian biaya maksimal :max komponen.',
            'fee_names.*.required_with'   => 'Baris :position: nama rincian belum diisi.',
            'fee_names.*.max'             => 'Baris :position: nama rincian maksimal :max karakter.',
            'fee_amounts.max'             => 'Rincian biaya maksimal :max komponen.',
            'fee_amounts.*.required_with' => 'Baris :position: nominal belum diisi. Isi 0 bila gratis.',
            'fee_amounts.*.max'           => 'Baris :position: nominal terlalu panjang.',
        ], [
            'quota'                           => 'Kuota',
            'registration_fee'                => 'Biaya pendaftaran',
            're_registration_minimum_payment' => 'Minimal DP',
            'referral_reward_amount'          => 'Komisi pendaftaran',
            're_registration_reward_amount'   => 'Komisi daftar ulang',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()
                ->with('error', 'Belum ada perubahan yang disimpan. Periksa isian yang ditandai merah.');
        }

        $data = $validator->validated();
        $campus = Campus::findOrFail($data['campus_id']);
        [$details, $total] = $this->feeDetails($data['fee_names'] ?? [], $data['fee_amounts'] ?? []);
        $offered = !empty($data['is_offered']);

        PeriodProgram::updateOrCreate(
            ['period_id' => $period->id, 'program_id' => $program->id, 'campus_id' => $campus->id],
            [
                'is_offered'                      => $offered,
                'quota'                           => (int) $data['quota'],
                'registration_fee'                => (int) $data['registration_fee'],
                're_registration_fee'             => $total,
                're_registration_fee_details'     => $details,
                're_registration_minimum_payment' => (int) $data['re_registration_minimum_payment'],
                'referral_reward_amount'          => (int) $data['referral_reward_amount'],
                're_registration_reward_amount'   => (int) $data['re_registration_reward_amount'],
            ]
        );

        Log::info('PMB period pricing updated', [
            'period_id'  => $period->id,
            'campus_id'  => $campus->id,
            'program_id' => $program->id,
            'by_user'    => Auth::id(),
        ]);

        // Kembali ke tab tempat prodi ini berada.
        return redirect()->route('admin.periods.pricing', array_filter([
            'id' => $period->id, 'campus' => $campus->id, 'tab' => $offered ? null : PeriodPricingList::TAB_NOT_OFFERED,
        ]))->with('success', "Biaya {$program->name} ({$campus->name}) disimpan.");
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
            'campus_id'        => 'nullable|integer|exists:campuses,id', // kosong = semua kampus
        ]);

        $source = PmbPeriod::findOrFail($data['source_period_id']);
        $campus = isset($data['campus_id']) ? Campus::findOrFail($data['campus_id']) : null;
        $scope = $campus?->name ?? 'semua kampus';
        $back = redirect()->route('admin.periods.pricing', ['id' => $period->id, 'campus' => $request->query('campus', $campus?->id)]);

        $copied = PeriodProgram::copyBetween($source, $period, true, $campus?->id);

        if ($copied === 0) {
            return $back->with('error', "Tidak ada yang disalin. Periode \"{$source->name}\" belum punya biaya untuk {$scope}.");
        }

        Log::info('PMB period pricing copied', [
            'period_id' => $period->id,
            'source_id' => $source->id,
            'campus_id' => $campus?->id,
            'programs'  => $copied,
            'by_user'   => Auth::id(),
        ]);

        return $back->with('success', "Nilai {$copied} prodi ({$scope}) disalin dari \"{$source->name}\". Periksa kembali nilainya.");
    }

    /** Kampus bawaan lebih dulu. */
    private function campuses(): Collection
    {
        return Campus::orderByDesc('is_default')->orderBy('name')->get();
    }

    private function selectedCampus(Request $request, Collection $campuses): Campus
    {
        return $campuses->find((int) $request->query('campus')) ?? $campuses->firstWhere('is_default', true);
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

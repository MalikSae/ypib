<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAccess;
use App\Models\Campus;
use App\Models\PmbPeriod;
use App\Models\Program;
use App\Support\FeeImpact;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Ringkasan kuota, biaya, dan komisi semua prodi pada satu periode dan kampus. Diubah per prodi di form tersendiri. */
class PeriodPricingList extends Component
{
    use AuthorizesAccess;

    public const TAB_NOT_OFFERED = 'tidak';

    #[Locked]
    public int $periodId;

    #[Locked]
    public int $campusId;

    /** '' = ditawarkan, 'tidak' = tidak ditawarkan. */
    #[Url(except: '')]
    public string $tab = '';

    public function boot(): void
    {
        $this->authorizeGlobalStaff();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === self::TAB_NOT_OFFERED ? $tab : '';
    }

    public function render()
    {
        $period = PmbPeriod::findOrFail($this->periodId);
        $campus = Campus::findOrFail($this->campusId);

        $programs = Program::with('faculty')->orderBy('name')->get();
        Program::preloadTerms($programs, $period, $campus);

        [$offered, $notOffered] = $programs->partition(fn (Program $program) => $program->termsFor($period, $campus)->offeredAt($campus));

        return view('livewire.admin.period-pricing-list', [
            'period'      => $period,
            'campus'      => $campus,
            'programs'    => $this->tab === self::TAB_NOT_OFFERED ? $notOffered : $offered,
            'tabs'        => [
                ''                    => ['label' => 'Ditawarkan', 'count' => $offered->count()],
                self::TAB_NOT_OFFERED => ['label' => 'Tidak ditawarkan', 'count' => $notOffered->count()],
            ],
            'registrants' => FeeImpact::counts($period)[$campus->id] ?? [],
            'readOnly'    => $period->isArchived(),
        ]);
    }
}

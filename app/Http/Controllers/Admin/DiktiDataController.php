<?php

namespace App\Http\Controllers\Admin;

use App\Exports\NeoFeederExport;
use App\Http\Controllers\Controller;
use App\Models\PaymentLog;
use App\Models\Registration;
use App\Support\AdminPeriod;
use App\Support\Dikti;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/** Data Dikti (Neo Feeder): admin mengisi atas nama mahasiswa, mengunduh PDF dan Excel. */
class DiktiDataController extends Controller
{
    public function edit(int $id)
    {
        return view('admin.registrations.dikti', ['registration' => $this->registration($id)]);
    }

    public function update(Request $request, int $id, string $section)
    {
        $registration = $this->registration($id);
        abort_unless(isset(Dikti::sections()[$section]), 404);

        $validated = $request->validate(Dikti::rules($registration, $section, true), [], Dikti::attributes());

        $changed = DB::transaction(function () use ($registration, $validated) {
            $changed = Dikti::save($registration, $validated);

            if ($changed) {
                PaymentLog::create([
                    'registration_id' => $registration->id,
                    'acted_by'        => Auth::id(),
                    'action'          => 'data_edited',
                    'note'            => 'Admin mengedit data Dikti: ' . implode(', ', $changed),
                ]);
            }

            return $changed;
        });

        return $changed
            ? redirect()->back()->with('success', Dikti::sections()[$section]['title'] . ' berhasil disimpan.')
            : redirect()->back()->with('info', 'Tidak ada data yang diubah.');
    }

    public function pdf(int $id)
    {
        $registration = $this->registration($id);

        return Pdf::loadView('admin.registrations.pdf-dikti', compact('registration'))
            ->download('Data-Mahasiswa-' . Str::slug($registration->full_name) . '.pdf');
    }

    public function export(Request $request)
    {
        $filters = $request->validate([
            'prodi'       => 'nullable|integer',
            'search'      => 'nullable|string|max:255',
            'kelengkapan' => 'nullable|in:lengkap,belum',
        ]);

        $export = new NeoFeederExport(
            AdminPeriod::id(),
            isset($filters['prodi']) ? (int) $filters['prodi'] : null,
            $filters['search'] ?? null,
            $filters['kelengkapan'] ?? null,
        );

        $total = $export->query()->count();

        if ($total === 0) {
            return redirect()->back()->with('error', 'Belum ada mahasiswa dengan status Daftar Ulang Selesai yang cocok dengan filter.');
        }

        if ($total > NeoFeederExport::MAX_ROWS) {
            return redirect()->back()->with('error', "Data terlalu banyak ({$total} baris; batas " . NeoFeederExport::MAX_ROWS . '). Persempit dengan filter program studi.');
        }

        return Excel::download($export, 'Neo_Feeder_' . date('Ymd_His') . '.xlsx');
    }

    private function registration(int $id): Registration
    {
        return Registration::with(['user', 'period', 'firstChoiceProgram'])->findOrFail($id);
    }
}

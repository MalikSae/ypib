<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Support\CurrentRegistration;
use App\Support\Dikti;
use App\Support\RegistrationWindow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Lengkapi Data: isian Neo Feeder yang dicicil mahasiswa setelah daftar ulang selesai. */
class CompleteDataController extends Controller
{
    public function edit(Request $request)
    {
        $registration = $this->registration($request);

        if ($registration->status !== Dikti::OPEN_STATUS) {
            return $this->notOpen();
        }

        return view('registration.complete-data', [
            'registration' => $registration,
            'denied'       => RegistrationWindow::denyMutation($registration->loadMissing('period')),
        ]);
    }

    public function update(Request $request, string $section)
    {
        $registration = $this->registration($request);
        abort_unless(isset(Dikti::sections()[$section]), 404);

        if ($registration->status !== Dikti::OPEN_STATUS) {
            return $this->notOpen();
        }

        if ($denied = RegistrationWindow::denyMutation($registration->loadMissing('period'))) {
            return redirect()->back()->with('error', $denied);
        }

        $validated = $request->validate(Dikti::rules($registration, $section), [], Dikti::attributes());
        Dikti::save($registration, $validated);

        return redirect()->back()
            ->with('success', Dikti::sections()[$section]['title'] . ' berhasil disimpan.');
    }

    private function registration(Request $request): Registration
    {
        return CurrentRegistration::forRequest(Auth::user(), $request) ?? abort(404);
    }

    private function notOpen()
    {
        return redirect()->route('registration.status')
            ->with('error', 'Lengkapi Data dibuka setelah daftar ulang Anda selesai.');
    }
}

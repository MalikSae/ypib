<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProspectController as AdminProspectController;
use App\Http\Controllers\Admin\ProspectEventController as AdminProspectEventController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Admin\ReferrerController as AdminReferrerController;
use App\Http\Controllers\Admin\RewardController as AdminRewardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProspectController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ReferrerController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// ── Public Landing ─────────────────────────────────────────────────────────
Route::get('/', [LandingController::class, 'preview'])->name('landing');

Route::get('/prodi/{slug}', [LandingController::class, 'prodi'])->name('prodi.show');

// ── Referral Tracking (public, tanpa auth) ──────────────────────────────────
Route::get('/ref/{code}', [ReferralController::class, 'track'])
    ->middleware('throttle:60,1')
    ->name('referral.track');

// ── Form Minat Prospek (publik, tanpa auth) ────────────────────────────────
// Rute tetap ('selesai', 'wa', 'daftar') didaftarkan sebelum {eventSlug}.
Route::get('/minat/selesai', [ProspectController::class, 'thanks'])->name('prospect.thanks');
Route::post('/minat/wa', [ProspectController::class, 'whatsapp'])
    ->middleware('throttle:30,1')
    ->name('prospect.whatsapp');
Route::post('/minat/lepas', [ProspectController::class, 'release'])->name('prospect.release');
Route::get('/minat/daftar/{token}', [ProspectController::class, 'openLink'])
    ->middleware('throttle:60,1')
    ->name('prospect.link');
Route::get('/minat/{eventSlug}', [ProspectController::class, 'show'])->name('prospect.show');
Route::post('/minat/{eventSlug}', [ProspectController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('prospect.store');

// ── Breeze Dashboard (keep for compatibility) ───────────────────────────────
Route::get('/dashboard', function () {
    $user = auth()->user();
    if (in_array($user->role, ['admin', 'operator'])) {
        return redirect()->route('admin.dashboard');
    }
    if ($user->role === 'panitia') {
        return redirect()->route('panitia.dashboard');
    }
    if ($user->is_referrer) {
        return redirect()->route('referrer.dashboard');
    }
    return redirect()->route('registration.status');
})->middleware(['auth', 'verified'])->name('dashboard');

// ── Auth Profile ────────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ── Mahasiswa ───────────────────────────────────────────────────────────────
Route::get('/daftar', [RegistrationController::class, 'create'])->name('registration.create');

Route::middleware('auth')->group(function () {
    Route::get('/pendaftaran', [RegistrationController::class, 'index'])->name('registration.index');
    Route::get('/pendaftaran/status', [RegistrationController::class, 'status'])->name('registration.status');
    Route::post('/pendaftaran/upload-bukti', [RegistrationController::class, 'uploadProof'])->name('registration.upload-proof');
    Route::post('/pendaftaran/upload-daftar-ulang-bukti', [RegistrationController::class, 'uploadReRegistrationProof'])->name('registration.upload-re-registration-proof');
    Route::get('/pendaftaran/dokumen', [RegistrationController::class, 'documents'])->name('registration.documents');
    Route::get('/pendaftaran/daftar-ulang', [RegistrationController::class, 'reRegistration'])->name('registration.re-registration');
    Route::post('/pendaftaran/dokumen/upload', [RegistrationController::class, 'uploadDocumentFile'])->name('registration.upload-document-file');
    Route::get('/pendaftaran/detail', [RegistrationController::class, 'detail'])->name('registration.detail');
    Route::post('/pendaftaran/detail/update', [RegistrationController::class, 'updateDetail'])->name('registration.detail.update');
    Route::get('/pendaftaran/lengkapi-data', [\App\Http\Controllers\CompleteDataController::class, 'edit'])->name('registration.complete-data');
    Route::post('/pendaftaran/lengkapi-data/{section}', [\App\Http\Controllers\CompleteDataController::class, 'update'])->name('registration.complete-data.update');
    Route::get('/pendaftaran/cetak', [RegistrationController::class, 'downloadPdf'])->name('registration.pdf');
    Route::get('/pendaftaran/surat-kelulusan', [RegistrationController::class, 'downloadSkl'])->name('registration.skl');
    Route::get('/pendaftaran/e-ktm/download', [RegistrationController::class, 'downloadEktm'])->name('registration.ektm');
    Route::get('/pendaftaran/tes-tulis', [RegistrationController::class, 'exam'])->name('registration.exam');
    Route::get('/pendaftaran/interview', [RegistrationController::class, 'interview'])->name('registration.interview');
    Route::post('/pendaftaran/tes-tulis/jawab', [RegistrationController::class, 'saveExamAnswer'])->name('registration.exam.save-answer');
    Route::post('/pendaftaran/tes-tulis/selesai', [RegistrationController::class, 'submitExam'])->name('registration.exam.submit');
});

// ── Berkas Pendaftar (terotorisasi) ────────────────────────────────────────
Route::middleware('auth')->prefix('berkas')->name('files.')->group(function () {
    Route::get('/registrasi/{id}/{field}', [\App\Http\Controllers\FileController::class, 'registration'])
        ->whereNumber('id')->name('registration');
    Route::get('/dokumen/{id}', [\App\Http\Controllers\FileController::class, 'document'])
        ->whereNumber('id')->name('document');
    Route::get('/pembayaran/{id}', [\App\Http\Controllers\FileController::class, 'payment'])
        ->whereNumber('id')->name('payment');
});

// ── Referrer Area (Afiliasi) ────────────────────────────────────────────────
Route::prefix('afiliasi')->name('referrer.')->group(function () {
    Route::get('/', [ReferrerController::class, 'index'])->name('index');
    Route::post('/', [ReferrerController::class, 'register'])
        ->middleware('throttle:public-signup')
        ->name('register');

    Route::middleware('auth')->group(function () {
        Route::post('/aktifkan', [ReferrerController::class, 'store'])->name('store');
        Route::get('/dashboard', [ReferrerController::class, 'dashboard'])->name('dashboard');
        Route::post('/bank', [ReferrerController::class, 'updateBank'])->name('bank.update');
    });
});

// ── Admin & Operator ────────────────────────────────────────────────────────
Route::prefix('admin')
    ->middleware(['auth', 'role:admin,operator'])
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/changelog', [\App\Http\Controllers\Admin\ChangelogController::class, 'index'])->name('changelog');

        // Pilih periode tampilan (period picker di header, semua admin)
        Route::post('/periode/pilih', [\App\Http\Controllers\Admin\PmbPeriodController::class, 'select'])->name('periods.select');

        // Periode PMB (lintas kampus: hanya admin semua kampus)
        Route::redirect('/pengaturan', '/admin/periode');
        Route::prefix('periode')->name('periods.')->middleware('global.admin')->group(function () {
            $c = \App\Http\Controllers\Admin\PmbPeriodController::class;

            Route::get('/', [$c, 'index'])->name('index');
            Route::get('/buat', [$c, 'create'])->name('create');
            Route::post('/', [$c, 'store'])->name('store');
            Route::get('/{id}/edit', [$c, 'edit'])->whereNumber('id')->name('edit');
            Route::put('/{id}', [$c, 'update'])->whereNumber('id')->name('update');
            Route::post('/{id}/tayangkan', [$c, 'publish'])->whereNumber('id')->name('publish');
            Route::post('/{id}/batalkan-tayang', [$c, 'unpublish'])->whereNumber('id')->name('unpublish');
            Route::get('/{id}/arsip', [$c, 'archiveConfirm'])->whereNumber('id')->name('archive.confirm');
            Route::post('/{id}/arsip', [$c, 'archive'])->whereNumber('id')->name('archive');
            Route::post('/{id}/buka-kembali', [$c, 'reopen'])->whereNumber('id')->name('reopen');
            Route::post('/{id}/salin', [$c, 'duplicate'])->whereNumber('id')->name('duplicate');

            // Biaya, kuota, dan komisi per prodi pada periode ini (K6).
            $p = \App\Http\Controllers\Admin\PeriodProgramController::class;
            Route::get('/{id}/biaya', [$p, 'index'])->whereNumber('id')->name('pricing');
            Route::get('/{id}/biaya/{programId}', [$p, 'edit'])->whereNumber(['id', 'programId'])->name('pricing.edit');
            Route::put('/{id}/biaya/{programId}', [$p, 'update'])->whereNumber(['id', 'programId'])->name('pricing.update');
            Route::post('/{id}/biaya/salin', [$p, 'copy'])->whereNumber('id')->name('pricing.copy');
        });

        // Pengaturan Email
        Route::get('/pengaturan-email', [\App\Http\Controllers\Admin\SettingController::class, 'mail'])->middleware('global.admin')->name('settings.mail');
        Route::put('/pengaturan-email', [\App\Http\Controllers\Admin\SettingController::class, 'updateMail'])->middleware('global.admin')->name('settings.mail.update');

        // Master data, seleksi, dan kampus: lintas kampus, hanya admin semua kampus
        Route::middleware('global.admin')->group(function () {
            Route::resource('faculties', \App\Http\Controllers\Admin\FacultyController::class)->except(['show']);
            Route::resource('campuses', \App\Http\Controllers\Admin\CampusController::class)->except(['show']);
            Route::resource('programs', \App\Http\Controllers\Admin\ProgramController::class)->except(['show']);
            Route::resource('partners', \App\Http\Controllers\Admin\PartnerController::class)->except(['show']);
            Route::patch('partners/{partner}/toggle', [\App\Http\Controllers\Admin\PartnerController::class, 'toggleActive'])->name('partners.toggle');
            Route::delete('programs/gallery/{id}', [\App\Http\Controllers\Admin\ProgramController::class, 'destroyGallery'])->name('programs.gallery.destroy');
            Route::resource('facilities', \App\Http\Controllers\Admin\FacilityController::class)->except(['show']);
            Route::patch('facilities/{facility}/toggle', [\App\Http\Controllers\Admin\FacilityController::class, 'toggleActive'])->name('facilities.toggle');
            Route::resource('bank-soal', \App\Http\Controllers\Admin\ExamQuestionController::class)->except(['show']);
        });

        // Akun staf (admin, operator, panitia): hanya admin semua kampus
        Route::prefix('akun-staf')->name('staff.')->middleware('super.admin')->group(function () {
            $c = \App\Http\Controllers\Admin\StaffController::class;

            Route::get('/', [$c, 'index'])->name('index');
            Route::get('/tambah', [$c, 'create'])->name('create');
            Route::post('/', [$c, 'store'])->name('store');
            Route::get('/{user}/edit', [$c, 'edit'])->whereNumber('user')->name('edit');
            Route::put('/{user}', [$c, 'update'])->whereNumber('user')->name('update');
            Route::patch('/{user}/toggle', [$c, 'toggle'])->whereNumber('user')->name('toggle');
            Route::post('/{user}/reset-password', [$c, 'resetPassword'])->whereNumber('user')->name('reset-password');
        });

        Route::prefix('pendaftar')->name('registrations.')->group(function () {
            Route::get('/', [AdminRegistrationController::class, 'index'])->name('index');
            Route::get('/export', [AdminRegistrationController::class, 'export'])->name('export');
            Route::get('/export-neo-feeder', [\App\Http\Controllers\Admin\DiktiDataController::class, 'export'])->name('dikti.export');
            Route::get('/{id}/data-dikti', [\App\Http\Controllers\Admin\DiktiDataController::class, 'edit'])->whereNumber('id')->name('dikti.edit');
            Route::post('/{id}/data-dikti/{section}', [\App\Http\Controllers\Admin\DiktiDataController::class, 'update'])->whereNumber('id')->name('dikti.update');
            Route::get('/{id}/data-dikti/pdf', [\App\Http\Controllers\Admin\DiktiDataController::class, 'pdf'])->whereNumber('id')->name('dikti.pdf');
            Route::get('/rekap', [AdminRegistrationController::class, 'recap'])->name('recap');
            Route::get('/rekap/export', [AdminRegistrationController::class, 'exportRecap'])->name('recap.export');
            Route::get('/sampah', [AdminRegistrationController::class, 'trash'])->name('trash');
            Route::get('/{registration}', [AdminRegistrationController::class, 'show'])->whereNumber('registration')->name('show');
            Route::post('/{id}/update-data', [AdminRegistrationController::class, 'updateData'])->name('update-data');
            Route::post('/{id}/reset-tes-tulis', [AdminRegistrationController::class, 'resetExam'])->name('reset-exam');
            Route::post('/{id}/izin-daftar-lagi', [AdminRegistrationController::class, 'setReapply'])->name('reapply');
            Route::delete('/{id}', [AdminRegistrationController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/restore', [AdminRegistrationController::class, 'restore'])->name('restore');
            Route::post('/{id}/konfirmasi-bayar', [AdminRegistrationController::class, 'confirmPayment'])->name('confirm-payment');
            Route::post('/{id}/konfirmasi-daftar-ulang', [AdminRegistrationController::class, 'confirmReRegistration'])->name('confirm-re-registration');
            Route::post('/{id}/pembayaran/{payment}/tolak', [AdminRegistrationController::class, 'rejectRePayment'])->name('reject-re-payment');
            Route::post('/{id}/override-status', [AdminRegistrationController::class, 'overrideStatus'])->name('override-status');
            Route::post('/{id}/upload-bukti', [AdminRegistrationController::class, 'uploadBukti'])->name('upload-bukti');
            Route::post('/{id}/catatan', [AdminRegistrationController::class, 'addNote'])->name('add-note');
            Route::post('/{id}/referral', [AdminRegistrationController::class, 'updateReferral'])->name('update-referral');
            Route::post('/document/{documentId}/review', [AdminRegistrationController::class, 'reviewDocument'])->name('review-document');
            Route::post('/{id}/documents/bulk-review', [AdminRegistrationController::class, 'bulkReviewDocuments'])->name('bulk-review-documents');
            Route::post('/{id}/document/upload', [AdminRegistrationController::class, 'uploadDocument'])->name('upload-document');
        });

        // Form minat prospek: daftar prospek, status, kirim ulang link, dan event (potongan daftar ulang)
        Route::prefix('prospek')->name('prospects.')->group(function () {
            Route::get('/', [AdminProspectController::class, 'index'])->name('index');
            Route::get('/{prospect}', [AdminProspectController::class, 'show'])->whereNumber('prospect')->name('show');
            Route::post('/{prospect}/status', [AdminProspectController::class, 'updateStatus'])->whereNumber('prospect')->name('update-status');
            Route::post('/{prospect}/catatan', [AdminProspectController::class, 'contact'])->whereNumber('prospect')->name('contact');
            Route::post('/{prospect}/kirim-link', [AdminProspectController::class, 'resendLink'])->whereNumber('prospect')->name('resend-link');
            Route::get('event/{event}/qr', [AdminProspectEventController::class, 'qr'])->whereNumber('event')->name('events.qr');
            // Event dinonaktifkan, tidak dihapus (prospek merujuk ke event lewat riwayat sumber).
            Route::resource('event', AdminProspectEventController::class)->except(['show', 'destroy'])->names('events');
        });

        // Referrer management
        Route::prefix('afiliasi')->name('referrers.')->middleware('global.admin')->group(function () {
            Route::get('/', [AdminReferrerController::class, 'index'])->name('index');
            Route::get('/export', [AdminReferrerController::class, 'export'])->name('export');
            Route::get('/{id}', [AdminReferrerController::class, 'show'])->name('show');
            Route::post('/{id}/toggle', [AdminReferrerController::class, 'toggle'])->name('toggle');
            Route::post('/{id}/rekening', [AdminReferrerController::class, 'updateBankAccount'])->name('update-bank');
        });

        // Reward management
        Route::prefix('reward')->name('rewards.')->middleware('global.admin')->group(function () {
            Route::get('/', [AdminRewardController::class, 'index'])->name('index');
            Route::post('/mass-disburse', [AdminRewardController::class, 'massDisburse'])->name('mass-disburse');
            Route::post('/export', [AdminRewardController::class, 'exportCsv'])->name('export');
            Route::post('/{id}/approve', [AdminRewardController::class, 'approve'])->name('approve');
            Route::post('/{id}/disburse', [AdminRewardController::class, 'disburse'])->name('disburse');
            Route::post('/referrer/{referrer_id}/disburse', [AdminRewardController::class, 'disburseByReferrer'])->name('disburse.referrer');
            Route::post('/referrers/mass-disburse', [AdminRewardController::class, 'massDisburseReferrers'])->name('referrers.mass-disburse');
            Route::post('/referrers/export', [AdminRewardController::class, 'exportCsvReferrers'])->name('referrers.export');
            Route::get('/referrer/{referrer_id}/approved-rewards', [AdminRewardController::class, 'approvedRewardsByReferrer'])->name('approved-rewards');
            Route::post('/disburse-selected', [AdminRewardController::class, 'disburseSelected'])->name('disburse-selected');
        });

        // User management
        Route::post('/users/{user}/reset-password', [\App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->middleware('global.admin')->name('users.reset-password');    });

// ── Panitia PMB ─────────────────────────────────────────────────────────────
Route::prefix('panitia')
    ->middleware(['auth', 'role:panitia'])
    ->name('panitia.')
    ->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Panitia\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/scan/{registrationNumber}', [\App\Http\Controllers\Panitia\DashboardController::class, 'show'])->name('scan.show');
        Route::post('/scan/{registrationNumber}/selesai', [\App\Http\Controllers\Panitia\DashboardController::class, 'complete'])->name('scan.complete');
    });

require __DIR__.'/auth.php';

// ── Landing per kampus (/cirebon) ───────────────────────────────────────────
// Wajib paling akhir: rute lain lebih dulu. Slug yang sama dengan rute sistem ditolak di form Kampus.
Route::get('/{campusSlug}', [LandingController::class, 'campus'])
    ->where('campusSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware('throttle:120,1')
    ->name('campus.landing');

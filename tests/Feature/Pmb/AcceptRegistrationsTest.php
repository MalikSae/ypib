<?php

namespace Tests\Feature\Pmb;

use App\Models\PaymentLog;
use App\Models\PmbPeriod;
use App\Models\Reward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPmbData;
use Tests\TestCase;

/** registrations:accept: menerima sekaligus pendaftar satu periode yang masih berproses. */
class AcceptRegistrationsTest extends TestCase
{
    use BuildsPmbData;
    use RefreshDatabase;

    private function draftPeriod(string $status = 'draft'): PmbPeriod
    {
        $this->period(); // periode berjalan tetap yang pertama

        return PmbPeriod::forceCreate([
            'name' => 'PMB Lama', 'year' => 2026, 'status' => $status,
            'open_date' => '2026-06-01', 'close_date' => '2026-09-30',
        ]);
    }

    public function test_dry_run_is_the_default_and_writes_nothing(): void
    {
        $period = $this->draftPeriod();
        [, $registration] = $this->student('terdaftar', ['period_id' => $period->id]);

        $this->artisan('registrations:accept', ['--period' => $period->id])
            ->assertSuccessful()->expectsOutputToContain('DRY-RUN: 1 akan diterima, 0 dilewati');

        $registration->refresh();
        $this->assertSame('terdaftar', $registration->status);
        $this->assertNull($registration->letter_number);
        $this->assertNull($registration->internal_notes);
        $this->assertSame(0, PaymentLog::count());
    }

    public function test_apply_accepts_only_paid_undecided_registrations_of_that_period(): void
    {
        $admin = $this->makeUser('admin');
        $period = $this->draftPeriod();
        $open = [];
        foreach (['terdaftar', 'menunggu_tes_tulis', 'menunggu_interview'] as $status) {
            $open[] = $this->student($status, ['period_id' => $period->id])[1];
        }
        $untouched = [];
        foreach (['menunggu_pembayaran', 'menunggu_konfirmasi', 'ditolak', 'diterima', 'menunggu_konfirmasi_daftar_ulang', 'daftar_ulang_selesai'] as $status) {
            $untouched[$status] = $this->student($status, ['period_id' => $period->id])[1];
        }
        [, $otherPeriod] = $this->student('terdaftar');

        $this->artisan('registrations:accept', ['--period' => $period->id, '--apply' => true, '--acted-by' => $admin->id])
            ->assertSuccessful()->expectsOutputToContain('Selesai: 3 diterima, 0 dilewati');

        $letters = [];
        foreach ($open as $registration) {
            $registration->refresh();
            $this->assertSame('diterima', $registration->status);
            $this->assertStringContainsString('[Penerimaan Massal]', $registration->internal_notes);
            $letters[] = $registration->letter_number;

            $log = PaymentLog::where('registration_id', $registration->id)->where('action', 'bulk_accepted')->firstOrFail();
            $this->assertSame($admin->id, (int) $log->acted_by);
        }
        $this->assertCount(3, array_unique(array_filter($letters)), 'nomor surat terisi dan tidak ganda');

        foreach ($untouched as $status => $registration) {
            $this->assertSame($status, $registration->fresh()->status);
        }
        $this->assertSame('terdaftar', $otherPeriod->fresh()->status);
        $this->assertSame(3, PaymentLog::where('action', 'bulk_accepted')->count());
    }

    public function test_apply_creates_no_commission_and_keeps_referrer_counters(): void
    {
        $admin = $this->makeUser('admin');
        $period = $this->draftPeriod();
        $referrer = $this->referrer();
        [, $registration] = $this->student('terdaftar', ['period_id' => $period->id, 'referrer_id' => $referrer->id]);
        $existing = $this->reward($referrer, $registration);
        $conversions = (int) $referrer->fresh()->total_conversions;

        $this->artisan('registrations:accept', ['--period' => $period->id, '--apply' => true, '--acted-by' => $admin->id])->assertSuccessful();

        $this->assertSame('diterima', $registration->fresh()->status);
        $this->assertSame([$existing->id], Reward::pluck('id')->all());
        $this->assertSame('approved', $existing->fresh()->status);
        $this->assertSame($conversions, (int) $referrer->fresh()->total_conversions);
    }

    public function test_a_second_registration_of_an_accepted_person_is_skipped(): void
    {
        $admin = $this->makeUser('admin');
        $period = $this->draftPeriod();
        $nik = '3210999999999999';
        [, $done] = $this->student('daftar_ulang_selesai', ['period_id' => $period->id, 'nik' => $nik]);
        [, $duplicate] = $this->student('terdaftar', ['period_id' => $period->id, 'nik' => $nik]);
        // Dua pendaftaran berproses milik orang yang sama: hanya yang pertama diterima.
        [, $first] = $this->student('terdaftar', ['period_id' => $period->id, 'nik' => '3210888888888888']);
        [, $second] = $this->student('terdaftar', ['period_id' => $period->id, 'nik' => '3210888888888888']);

        $this->artisan('registrations:accept', ['--period' => $period->id, '--apply' => true, '--acted-by' => $admin->id])
            ->assertSuccessful()
            ->expectsOutputToContain("DILEWATI: NIK sama dengan ID {$done->id}")
            ->expectsOutputToContain('Selesai: 1 diterima, 2 dilewati');

        $this->assertSame('terdaftar', $duplicate->fresh()->status);
        $this->assertSame('diterima', $first->fresh()->status);
        $this->assertSame('terdaftar', $second->fresh()->status);
    }

    public function test_existing_letter_number_is_kept_and_letter_date_is_used(): void
    {
        $admin = $this->makeUser('admin');
        $period = $this->draftPeriod();
        [, $kept] = $this->student('menunggu_interview', ['period_id' => $period->id, 'letter_number' => '007/UNIV-YPIB/SKL/IX/2026']);
        [, $fresh] = $this->student('menunggu_interview', ['period_id' => $period->id]);

        $this->artisan('registrations:accept', [
            '--period' => $period->id, '--letter-date' => '2026-09-30', '--apply' => true, '--acted-by' => $admin->id,
        ])->assertSuccessful();

        $this->assertSame('007/UNIV-YPIB/SKL/IX/2026', $kept->fresh()->letter_number);
        $this->assertSame('008/UNIV-YPIB/SKL/IX/2026', $fresh->fresh()->letter_number);
    }

    public function test_ids_limit_the_selection_within_the_period(): void
    {
        $admin = $this->makeUser('admin');
        $period = $this->draftPeriod();
        [, $chosen] = $this->student('terdaftar', ['period_id' => $period->id]);
        [, $other] = $this->student('terdaftar', ['period_id' => $period->id]);
        [, $elsewhere] = $this->student('terdaftar');

        $this->artisan('registrations:accept', [
            '--period' => $period->id, '--ids' => "{$chosen->id},{$elsewhere->id}", '--apply' => true, '--acted-by' => $admin->id,
        ])->assertSuccessful()->expectsOutputToContain('Selesai: 1 diterima');

        $this->assertSame('diterima', $chosen->fresh()->status);
        $this->assertSame('terdaftar', $other->fresh()->status);
        $this->assertSame('terdaftar', $elsewhere->fresh()->status);
    }

    public function test_invalid_input_is_rejected_without_changes(): void
    {
        $admin = $this->makeUser('admin');
        $period = $this->draftPeriod();
        $archived = $this->draftPeriod('archived');
        [$student, $registration] = $this->student('terdaftar', ['period_id' => $period->id]);
        $valid = ['--period' => $period->id, '--apply' => true, '--acted-by' => $admin->id];

        $this->artisan('registrations:accept')->assertFailed();
        $this->artisan('registrations:accept', ['--period' => $archived->id])->assertFailed();
        $this->artisan('registrations:accept', ['--period' => $period->id, '--apply' => true])->assertFailed();
        $this->artisan('registrations:accept', ['--acted-by' => $student->id] + $valid)->assertFailed();
        $this->artisan('registrations:accept', ['--ids' => 'abc'] + $valid)->assertFailed();
        $this->artisan('registrations:accept', ['--ids' => ''] + $valid)->assertFailed();
        $this->artisan('registrations:accept', ['--letter-date' => '2026-02-31'] + $valid)->assertFailed();

        $this->assertSame('terdaftar', $registration->fresh()->status);
    }
}

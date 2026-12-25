<?php

namespace Tests\Feature\Pmb;

use App\Livewire\Admin\PeriodPricingList;
use App\Livewire\RegistrationForm;
use App\Models\Campus;
use App\Models\PeriodProgram;
use App\Models\PmbPeriod;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Reward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\BuildsPmbData;
use Tests\TestCase;

/**
 * Multi-periode T3b (PLAN_MULTI_PERIODE.md, K6): biaya, kuota, dan komisi per periode.
 */
class PeriodProgramPricingTest extends TestCase
{
    use BuildsPmbData;
    use RefreshDatabase;

    private function periodNamed(string $name, int $year, string $status = 'published'): PmbPeriod
    {
        return PmbPeriod::forceCreate([
            'name'                         => $name,
            'year'                         => $year,
            'open_date'                    => "{$year}-01-01",
            'close_date'                   => "{$year}-12-31",
            're_registration_deadline'     => ($year + 1) . '-06-30',
            'university_bank_name'         => 'BRI',
            'university_bank_account'      => '1234567890',
            'university_bank_account_name' => 'YPIB',
            'admin_whatsapp'               => '081234567890',
            'status'                       => $status,
        ]);
    }

    private function terms(PmbPeriod $period, Program $program, array $values = []): PeriodProgram
    {
        return PeriodProgram::updateOrCreate(
            ['period_id' => $period->id, 'program_id' => $program->id],
            array_merge([
                'is_offered'                      => true,
                'quota'                           => 0,
                'registration_fee'                => 250000,
                're_registration_fee'             => 0,
                're_registration_minimum_payment' => 0,
                'referral_reward_amount'          => 50000,
                're_registration_reward_amount'   => 0,
            ], $values)
        );
    }

    private function payload(array $values = []): array
    {
        return array_merge([
            'campus_id'                       => Campus::defaultId(),
            'is_offered'                      => '1',
            'quota'                           => '10',
            'registration_fee'                => '300000',
            're_registration_minimum_payment' => '1000000',
            'referral_reward_amount'          => '75000',
            're_registration_reward_amount'   => '500000',
        ], $values);
    }

    // ── Pembacaan per periode ────────────────────────────────────────────

    public function test_a_registration_reads_the_fees_of_its_own_period(): void
    {
        $program = $this->program(['registration_fee' => 111000, 're_registration_fee' => 1]);
        $periodA = $this->periodNamed('PMB A', 2025);
        $periodB = $this->periodNamed('PMB B', 2026);
        $this->terms($periodA, $program, ['registration_fee' => 300000, 're_registration_fee' => 9000000]);
        $this->terms($periodB, $program, ['registration_fee' => 400000, 're_registration_fee' => 12000000]);

        $a = $this->registration(null, 'menunggu_pembayaran', ['first_choice_program_id' => $program->id, 'period_id' => $periodA->id]);
        $b = $this->registration(null, 'menunggu_pembayaran', ['first_choice_program_id' => $program->id, 'period_id' => $periodB->id]);

        $this->assertSame(300000, (int) $a->programTerms()->registration_fee);
        $this->assertSame(9000000, (int) $a->programTerms()->re_registration_fee);
        $this->assertSame(400000, (int) $b->programTerms()->registration_fee);

        $this->actingAs($a->user)->get('/pendaftaran/status')->assertOk()->assertSee('300.000')->assertDontSee('400.000');
        $this->actingAs($b->user)->get('/pendaftaran/status')->assertOk()->assertSee('400.000')->assertDontSee('300.000');
    }

    public function test_changing_next_years_price_does_not_change_an_older_registration(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $old = $this->periodNamed('PMB Lama', 2025);
        $new = $this->periodNamed('PMB Baru', 2026, 'draft');
        $this->terms($old, $program, ['registration_fee' => 250000, 're_registration_fee' => 10000000]);
        $this->terms($new, $program);

        $registration = $this->registration(null, 'menunggu_pembayaran', ['first_choice_program_id' => $program->id, 'period_id' => $old->id]);

        $this->actingAs($admin)
            ->put("/admin/periode/{$new->id}/biaya/{$program->id}", $this->payload(['registration_fee' => '999000']))
            ->assertSessionHasNoErrors();

        $this->assertSame(999000, (int) PeriodProgram::where('period_id', $new->id)->first()->registration_fee);
        $this->assertSame(250000, (int) $registration->fresh()->programTerms()->registration_fee);
        $this->actingAs($registration->user)->get('/pendaftaran/status')->assertSee('250.000')->assertDontSee('999.000');
    }

    public function test_programs_columns_are_the_fallback_when_a_period_has_no_row(): void
    {
        $program = $this->program(['quota' => 7, 'registration_fee' => 123000, 'referral_reward_amount' => 11000]);
        $period = $this->periodNamed('PMB Tanpa Matriks', 2026);

        $terms = $program->termsFor($period);

        $this->assertFalse($terms->exists);
        $this->assertTrue($terms->is_offered);
        $this->assertSame(7, (int) $terms->quota);
        $this->assertSame(123000, (int) $terms->registration_fee);
        $this->assertSame(11000, (int) $terms->referral_reward_amount);
    }

    // ── Kuota ────────────────────────────────────────────────────────────

    public function test_quota_is_per_period(): void
    {
        $program = $this->program(['quota' => 0]);
        $periodA = $this->periodNamed('PMB A', 2025);
        $periodB = $this->periodNamed('PMB B', 2026);
        $this->terms($periodA, $program, ['quota' => 1]);
        $this->terms($periodB, $program, ['quota' => 0]);

        $this->registration(null, 'terdaftar', ['first_choice_program_id' => $program->id, 'period_id' => $periodA->id]);

        $fresh = Program::find($program->id);
        $this->assertTrue($fresh->isFull($periodA->id));
        $this->assertFalse(Program::find($program->id)->isFull($periodB->id));
    }

    public function test_period_quota_is_enforced_by_the_public_form(): void
    {
        $program = $this->program(['quota' => 0]);
        $period = $this->periodNamed('PMB Kuota', (int) now()->year);
        $this->terms($period, $program, ['quota' => 1]);
        $this->registration(null, 'terdaftar', ['first_choice_program_id' => $program->id, 'period_id' => $period->id]);

        Livewire::actingAs($this->makeUser())->test(RegistrationForm::class)
            ->set('first_choice_program_id', (string) $program->id)
            ->set('admission_path', 'umum')
            ->set('step', 2)
            ->call('nextStep')
            ->assertHasErrors(['first_choice_program_id']);
    }

    // ── Prodi tidak ditawarkan ───────────────────────────────────────────

    public function test_a_program_not_offered_is_hidden_and_cannot_be_chosen(): void
    {
        $offered = $this->program(['name' => 'Prodi Ditawarkan']);
        $hidden = $this->program(['name' => 'Prodi Disembunyikan', 'slug' => 'prodi-disembunyikan']);
        $period = $this->periodNamed('PMB Ofer', (int) now()->year);
        $this->terms($period, $offered);
        $this->terms($period, $hidden, ['is_offered' => false]);

        $this->get('/')->assertOk()->assertSee('Prodi Ditawarkan')->assertDontSee('Prodi Disembunyikan');
        $this->get('/prodi/prodi-disembunyikan')->assertNotFound();

        Livewire::actingAs($this->makeUser())->test(RegistrationForm::class)
            ->set('first_choice_program_id', (string) $hidden->id)
            ->set('admission_path', 'umum')
            ->set('step', 2)
            ->call('nextStep')
            ->assertHasErrors(['first_choice_program_id']);
    }

    public function test_a_registrant_cannot_switch_to_a_program_not_offered_in_their_period(): void
    {
        $current = $this->program();
        $hidden = $this->program(['slug' => 'prodi-tidak-ditawarkan']);
        $period = $this->periodNamed('PMB Pindah', (int) now()->year);
        $this->terms($period, $current);
        $this->terms($period, $hidden, ['is_offered' => false]);

        $registration = $this->registration(null, 'terdaftar', ['first_choice_program_id' => $current->id, 'period_id' => $period->id]);

        $this->actingAs($registration->user)->post('/pendaftaran/detail/update', [
            'section' => 'program_jalur', 'first_choice_program_id' => $hidden->id, 'admission_path' => 'umum',
        ])->assertSessionHasErrors('first_choice_program_id');

        $this->assertSame($current->id, (int) $registration->fresh()->first_choice_program_id);
    }

    // ── Komisi ───────────────────────────────────────────────────────────

    public function test_registration_reward_uses_the_period_amount(): void
    {
        $admin = $this->makeUser('admin');
        $referrer = $this->referrer();
        $program = $this->program(['referral_reward_amount' => 50000]);
        $period = $this->periodNamed('PMB Komisi', (int) now()->year);
        $this->terms($period, $program, ['referral_reward_amount' => 75000]);

        $registration = $this->registration(null, 'menunggu_konfirmasi', [
            'first_choice_program_id' => $program->id, 'period_id' => $period->id,
            'referrer_id' => $referrer->id, 'payment_proof' => 'bukti-bayar/uji.jpg',
        ]);

        $this->actingAs($admin)->post("/admin/pendaftar/{$registration->id}/konfirmasi-bayar", ['note' => 'uji'])
            ->assertSessionHas('success');

        $this->assertSame(75000, (int) Reward::where('registration_id', $registration->id)->value('amount'));
    }

    // ── Matriks admin ────────────────────────────────────────────────────

    public function test_only_staff_can_open_or_save_period_pricing(): void
    {
        $program = $this->program();
        $period = $this->periodNamed('PMB Akses', 2026);

        $student = $this->makeUser('mahasiswa');
        $this->actingAs($student)->get("/admin/periode/{$period->id}/biaya")->assertForbidden();
        $this->actingAs($student)->get("/admin/periode/{$period->id}/biaya/{$program->id}")->assertForbidden();
        $this->actingAs($student)->put("/admin/periode/{$period->id}/biaya/{$program->id}", $this->payload())->assertForbidden();

        $this->actingAs($this->makeUser('operator'))->get("/admin/periode/{$period->id}/biaya")
            ->assertOk()->assertSee('Biaya &amp; Kuota', false)->assertSee($program->name);
    }

    public function test_saving_a_program_stores_values_and_computes_total_from_details(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $period = $this->periodNamed('PMB Simpan', 2026, 'draft');

        $payload = $this->payload([
            'fee_names'   => ['Dana Pengembangan', 'SPP Semester 1', ''],
            'fee_amounts' => ['5.000.000', '2500000', ''],
        ]);

        $this->actingAs($admin)->put("/admin/periode/{$period->id}/biaya/{$program->id}", $payload)
            ->assertRedirect("/admin/periode/{$period->id}/biaya?campus=" . Campus::defaultId())
            ->assertSessionHas('success');

        $row = PeriodProgram::where('period_id', $period->id)->where('program_id', $program->id)->firstOrFail();
        $this->assertTrue($row->is_offered);
        $this->assertSame(10, (int) $row->quota);
        $this->assertSame(300000, (int) $row->registration_fee);
        $this->assertSame(1000000, (int) $row->re_registration_minimum_payment);
        $this->assertSame(75000, (int) $row->referral_reward_amount);
        $this->assertSame(500000, (int) $row->re_registration_reward_amount);
        $this->assertSame(7500000, (int) $row->re_registration_fee);
        $this->assertSame([
            ['name' => 'Dana Pengembangan', 'amount' => 5000000],
            ['name' => 'SPP Semester 1', 'amount' => 2500000],
        ], $row->re_registration_fee_details);
    }

    public function test_form_submits_every_fee_detail_field(): void
    {
        $program = $this->program();
        $period = $this->periodNamed('PMB Form Rincian', 2026, 'draft');
        $this->terms($period, $program, ['re_registration_fee_details' => [['name' => 'SPP', 'amount' => 4000000]]]);

        $this->actingAs($this->makeUser('admin'))->get("/admin/periode/{$period->id}/biaya/{$program->id}")
            ->assertOk()
            ->assertSee('name="fee_names[]"', false)
            ->assertSee('name="fee_amounts[]"', false);
    }

    public function test_saving_one_program_leaves_other_programs_and_campuses_alone(): void
    {
        $program = $this->program();
        $neighbour = $this->program();
        $period = $this->periodNamed('PMB Satu Prodi', 2026, 'draft');
        $campus = Campus::create(['name' => 'Kampus Kedua Uji', 'code' => 'KDU', 'slug' => 'kampus-kedua-uji', 'is_active' => true]);
        $this->terms($period, $program);
        $this->terms($period, $neighbour);

        $this->actingAs($this->makeUser('admin'))
            ->put("/admin/periode/{$period->id}/biaya/{$program->id}", $this->payload(['campus_id' => $campus->id, 'registration_fee' => '999000']))
            ->assertSessionHasNoErrors();

        $fee = fn (Program $p, int $campusId) => (int) PeriodProgram::where('period_id', $period->id)
            ->where('program_id', $p->id)->where('campus_id', $campusId)->value('registration_fee');
        $this->assertSame(999000, $fee($program, $campus->id));
        $this->assertSame(250000, $fee($program, Campus::defaultId()));
        $this->assertSame(250000, $fee($neighbour, Campus::defaultId()));
    }

    public function test_form_offers_fee_details_of_other_programs_to_copy(): void
    {
        $program = $this->program();
        $source = $this->program(['name' => 'Prodi Sumber Rincian']);
        $this->program(['name' => 'Prodi Tanpa Rincian']);
        $period = $this->periodNamed('PMB Salin Rincian', 2026, 'draft');
        $this->terms($period, $source, ['re_registration_fee_details' => [['name' => 'Almamater', 'amount' => 350000]]]);

        $this->actingAs($this->makeUser('admin'))->get("/admin/periode/{$period->id}/biaya/{$program->id}")
            ->assertOk()
            ->assertViewHas('sources', fn ($sources) => $sources->all() === [
                ['id' => $source->id, 'name' => 'Prodi Sumber Rincian', 'items' => [['name' => 'Almamater', 'amount' => 350000]]],
            ]);
    }

    public function test_list_separates_programs_that_are_not_offered(): void
    {
        $offered = $this->program(['name' => 'Prodi Dibuka Uji']);
        $closed = $this->program(['name' => 'Prodi Ditutup Uji']);
        $period = $this->periodNamed('PMB Tab', 2026, 'draft');
        $campus = Campus::create(['name' => 'Kampus Kedua Uji', 'code' => 'KDU', 'slug' => 'kampus-kedua-uji', 'is_active' => true]);
        $this->terms($period, $offered);
        $this->terms($period, $closed, ['is_offered' => false]);
        $admin = $this->makeUser('admin');

        Livewire::actingAs($admin)->test(PeriodPricingList::class, ['periodId' => $period->id, 'campusId' => Campus::defaultId()])
            ->assertSee('Prodi Dibuka Uji')->assertDontSee('Prodi Ditutup Uji')
            ->call('setTab', 'tidak')
            ->assertSee('Prodi Ditutup Uji')->assertDontSee('Prodi Dibuka Uji');

        // Kampus lain: prodi yang belum pernah diatur dianggap tidak ditawarkan.
        Livewire::actingAs($admin)->test(PeriodPricingList::class, ['periodId' => $period->id, 'campusId' => $campus->id])
            ->assertDontSee('Prodi Dibuka Uji')
            ->call('setTab', 'tidak')->assertSee('Prodi Dibuka Uji');
    }

    public function test_list_component_is_for_global_staff_only(): void
    {
        $period = $this->periodNamed('PMB Akses Daftar', 2026);
        $params = ['periodId' => $period->id, 'campusId' => Campus::defaultId()];

        Livewire::actingAs($this->makeUser('mahasiswa'))->test(PeriodPricingList::class, $params)->assertForbidden();
        Livewire::actingAs($this->makeUser('admin', ['campus_id' => Campus::defaultId()]))->test(PeriodPricingList::class, $params)->assertForbidden();
    }

    public function test_an_incomplete_fee_detail_row_is_rejected_with_a_visible_message(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $period = $this->periodNamed('PMB Baris', 2026, 'draft');
        $this->terms($period, $program, ['re_registration_fee' => 4000000, 're_registration_fee_details' => [['name' => 'SPP', 'amount' => 4000000]]]);
        $url = "/admin/periode/{$period->id}/biaya/{$program->id}";

        $this->actingAs($admin)->from($url)->followingRedirects()->put($url, $this->payload([
            'fee_names'   => ['SPP', 'Seragam', ''],
            'fee_amounts' => ['4000000', '', '750000'],
        ]))
            ->assertOk()
            ->assertSee('Belum ada perubahan yang disimpan. Periksa isian yang ditandai merah.')
            ->assertSee('Baris 2: nominal belum diisi. Isi 0 bila gratis.')
            ->assertSee('Baris 3: nama rincian belum diisi.');

        $this->assertSame(4000000, (int) PeriodProgram::where('period_id', $period->id)->value('re_registration_fee'));
    }

    public function test_too_many_or_too_long_fee_details_are_rejected_with_a_visible_message(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $period = $this->periodNamed('PMB Batas', 2026, 'draft');
        $url = "/admin/periode/{$period->id}/biaya/{$program->id}";

        $this->actingAs($admin)->from($url)->followingRedirects()->put($url, $this->payload([
            'fee_names' => array_fill(0, 21, 'SPP'), 'fee_amounts' => array_fill(0, 21, '1000'),
        ]))->assertOk()->assertSee('Rincian biaya maksimal 20 komponen.');

        $this->actingAs($admin)->from($url)->followingRedirects()->put($url, $this->payload([
            'fee_names' => [str_repeat('a', 256)], 'fee_amounts' => ['1000'],
        ]))->assertOk()->assertSee('Baris 1: nama rincian maksimal 255 karakter.');
    }

    public function test_a_free_fee_detail_is_kept(): void
    {
        $program = $this->program();
        $period = $this->periodNamed('PMB Gratis', 2026, 'draft');

        $this->actingAs($this->makeUser('admin'))->put("/admin/periode/{$period->id}/biaya/{$program->id}", $this->payload([
            'fee_names' => ['Jaket'], 'fee_amounts' => ['0'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame([['name' => 'Jaket', 'amount' => 0]], PeriodProgram::where('period_id', $period->id)->first()->re_registration_fee_details);
    }

    public function test_removed_fee_details_stay_removed_after_another_field_is_rejected(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $period = $this->periodNamed('PMB Hapus Rincian', 2026, 'draft');
        $this->terms($period, $program, ['re_registration_fee_details' => [['name' => 'Rincian Lama', 'amount' => 4000000]]]);
        $url = "/admin/periode/{$period->id}/biaya/{$program->id}";

        $this->actingAs($admin)->get($url)->assertSee('Rincian Lama');

        $this->actingAs($admin)->from($url)->followingRedirects()
            ->put($url, $this->payload(['quota' => '100001']))
            ->assertOk()
            ->assertSee('Belum ada perubahan yang disimpan.')
            ->assertSee('Kuota tidak boleh lebih besar dari 100000.')
            ->assertDontSee('Rincian Lama');
    }

    public function test_unchecked_offer_flag_is_saved_as_not_offered(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $period = $this->periodNamed('PMB Ofer Off', 2026, 'draft');

        $this->actingAs($admin)
            ->put("/admin/periode/{$period->id}/biaya/{$program->id}", $this->payload(['is_offered' => '0']))
            ->assertSessionHasNoErrors();

        $this->assertFalse((bool) PeriodProgram::where('period_id', $period->id)->first()->is_offered);
        $this->actingAs($admin)->get("/admin/periode/{$period->id}/biaya/{$program->id}")
            ->assertSee('tab=tidak', false);
    }

    public function test_numbers_are_validated_and_unknown_programs_are_not_found(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $period = $this->periodNamed('PMB Validasi', 2026, 'draft');

        $this->actingAs($admin)->put("/admin/periode/{$period->id}/biaya/{$program->id}", $this->payload(['quota' => '-1']))
            ->assertSessionHasErrors('quota');
        $this->actingAs($admin)->get("/admin/periode/{$period->id}/biaya/999999")->assertNotFound();
        $this->actingAs($admin)->put("/admin/periode/{$period->id}/biaya/999999", $this->payload())->assertNotFound();

        $this->assertSame(0, PeriodProgram::where('period_id', $period->id)->count());
    }

    public function test_archived_period_pricing_is_read_only(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $period = $this->periodNamed('PMB Arsip', 2025, 'archived');
        $this->terms($period, $program, ['registration_fee' => 250000]);

        $this->actingAs($admin)->get("/admin/periode/{$period->id}/biaya")->assertOk()->assertSee('hanya baca')->assertDontSee('Salin dari periode lain');
        $this->actingAs($admin)->get("/admin/periode/{$period->id}/biaya/{$program->id}")->assertOk()->assertSee('hanya baca')->assertDontSee('Simpan perubahan');

        $this->actingAs($admin)->put("/admin/periode/{$period->id}/biaya/{$program->id}", $this->payload())
            ->assertSessionHas('error');
        $this->assertSame(250000, (int) PeriodProgram::where('period_id', $period->id)->value('registration_fee'));

        $other = $this->periodNamed('PMB Sumber', 2026);
        $this->terms($other, $program, ['registration_fee' => 700000]);
        $this->actingAs($admin)->post("/admin/periode/{$period->id}/biaya/salin", ['source_period_id' => $other->id])
            ->assertSessionHas('error');
        $this->assertSame(250000, (int) PeriodProgram::where('period_id', $period->id)->value('registration_fee'));
    }

    public function test_copy_overwrites_values_from_another_period(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $source = $this->periodNamed('PMB Sumber', 2025);
        $target = $this->periodNamed('PMB Tujuan', 2026, 'draft');
        $this->terms($source, $program, [
            'registration_fee' => 700000, 'quota' => 33, 'is_offered' => false,
            're_registration_fee' => 4000000, 're_registration_fee_details' => [['name' => 'SPP', 'amount' => 4000000]],
        ]);
        $this->terms($target, $program, ['registration_fee' => 1, 'quota' => 1]);

        $this->actingAs($admin)->post("/admin/periode/{$target->id}/biaya/salin", ['source_period_id' => $source->id])
            ->assertSessionHas('success');

        $row = PeriodProgram::where('period_id', $target->id)->where('program_id', $program->id)->firstOrFail();
        $this->assertSame(700000, (int) $row->registration_fee);
        $this->assertSame(33, (int) $row->quota);
        $this->assertFalse($row->is_offered);
        $this->assertSame([['name' => 'SPP', 'amount' => 4000000]], $row->re_registration_fee_details);
    }

    public function test_copy_can_be_limited_to_one_campus(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program();
        $main = Campus::defaultId();
        $other = Campus::create(['name' => 'Kampus Kedua Uji', 'code' => 'KDU', 'slug' => 'kampus-kedua-uji', 'is_active' => true])->id;
        $source = $this->periodNamed('PMB Sumber', 2025);
        $target = $this->periodNamed('PMB Tujuan', 2026, 'draft');

        foreach ([[$source, 700000], [$target, 100000]] as [$period, $fee]) {
            foreach ([$main, $other] as $campusId) {
                PeriodProgram::updateOrCreate(
                    ['period_id' => $period->id, 'program_id' => $program->id, 'campus_id' => $campusId],
                    ['is_offered' => true, 'registration_fee' => $fee]
                );
            }
        }
        $fee = fn (int $campusId) => (int) PeriodProgram::where('period_id', $target->id)->where('campus_id', $campusId)->value('registration_fee');

        $this->actingAs($admin)->post("/admin/periode/{$target->id}/biaya/salin", ['source_period_id' => $source->id, 'campus_id' => $other])
            ->assertRedirect("/admin/periode/{$target->id}/biaya?campus={$other}")
            ->assertSessionHas('success');
        $this->assertSame(700000, $fee($other));
        $this->assertSame(100000, $fee($main));

        // Tanpa kampus berarti semua kampus.
        $this->actingAs($admin)->post("/admin/periode/{$target->id}/biaya/salin", ['source_period_id' => $source->id, 'campus_id' => ''])
            ->assertSessionHas('success');
        $this->assertSame(700000, $fee($main));
    }

    public function test_copy_reports_when_the_source_has_nothing_for_that_campus(): void
    {
        $campus = Campus::create(['name' => 'Kampus Kosong Uji', 'code' => 'KSU', 'slug' => 'kampus-kosong-uji', 'is_active' => true]);
        $source = $this->periodNamed('PMB Sumber', 2025);
        $target = $this->periodNamed('PMB Tujuan', 2026, 'draft');
        $this->terms($source, $this->program());

        $this->actingAs($this->makeUser('admin'))
            ->post("/admin/periode/{$target->id}/biaya/salin", ['source_period_id' => $source->id, 'campus_id' => $campus->id])
            ->assertSessionHas('error', 'Tidak ada yang disalin. Periode "PMB Sumber" belum punya biaya untuk Kampus Kosong Uji.')
            ->assertSessionMissing('success');
    }

    public function test_pages_count_registrants_whose_bill_would_change(): void
    {
        $program = $this->program();
        $period = $this->periodNamed('PMB Terdampak', 2026);
        $other = $this->periodNamed('PMB Lain', 2025);
        $this->terms($period, $program);

        foreach (['menunggu_pembayaran', 'diterima', 'daftar_ulang_selesai', 'ditolak'] as $status) {
            $this->registration(null, $status, ['first_choice_program_id' => $program->id, 'period_id' => $period->id]);
        }
        $this->registration(null, 'diterima', ['first_choice_program_id' => $program->id, 'period_id' => $other->id]);

        $this->actingAs($this->makeUser('admin'))->get("/admin/periode/{$period->id}/biaya")
            ->assertOk()
            ->assertViewHas('registrants', [Campus::defaultId() => [$program->id => ['billed' => 3, 'unpaid' => 1]]])
            ->assertSee('3 pendaftar')
            ->assertSee('Tagihan 3 pendaftar yang sudah ada');

        $this->get("/admin/periode/{$period->id}/biaya/{$program->id}")
            ->assertOk()
            ->assertViewHas('impact', ['billed' => 3, 'unpaid' => 1])
            ->assertSee('juga dipakai 3 pendaftar');
    }

    // ── Penyiapan matriks ────────────────────────────────────────────────

    public function test_new_period_and_duplicate_prepare_the_matrix(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program(['registration_fee' => 321000, 'quota' => 5]);

        $this->actingAs($admin)->post('/admin/periode', [
            'name' => 'PMB Baru', 'year' => 2027, 'open_date' => '2027-01-01', 'close_date' => '2027-03-31',
            'payment_grace_days' => 3, 'nim_sequence_start' => 1,
        ])->assertRedirect('/admin/periode');

        $created = PmbPeriod::where('name', 'PMB Baru')->firstOrFail();
        $row = PeriodProgram::where('period_id', $created->id)->where('program_id', $program->id)->firstOrFail();
        $this->assertSame(321000, (int) $row->registration_fee);
        $this->assertSame(5, (int) $row->quota);

        $this->terms($created, $program, ['registration_fee' => 555000, 'is_offered' => false]);

        $this->actingAs($admin)->post("/admin/periode/{$created->id}/salin")->assertSessionHas('success');
        $copy = PmbPeriod::where('id', '!=', $created->id)->latest('id')->firstOrFail();
        $copied = PeriodProgram::where('period_id', $copy->id)->where('program_id', $program->id)->firstOrFail();
        $this->assertSame(555000, (int) $copied->registration_fee);
        $this->assertFalse($copied->is_offered);
    }

    public function test_a_new_program_is_not_offered_until_its_terms_are_set(): void
    {
        $admin = $this->makeUser('admin');
        $draft = $this->periodNamed('PMB Draft', 2027, 'draft');
        $archived = $this->periodNamed('PMB Arsip', 2024, 'archived');
        $faculty = $this->faculty();

        $this->actingAs($admin)->post('/admin/programs', [
            'name' => 'Prodi Baru Uji', 'kode_prodi' => '44444', 'registration_track' => 'reguler',
            'faculty_id' => $faculty->id, 'accreditation' => 'Baik', 'is_active' => 1, 'description' => '<p>x</p>',
        ])->assertSessionHasNoErrors();

        $program = Program::where('name', 'Prodi Baru Uji')->firstOrFail();

        $row = PeriodProgram::where('period_id', $draft->id)->where('program_id', $program->id)->firstOrFail();
        $this->assertFalse($row->is_offered);
        $this->assertNull(PeriodProgram::where('period_id', $archived->id)->where('program_id', $program->id)->first());
    }

    public function test_editing_a_program_no_longer_changes_its_money_columns(): void
    {
        $admin = $this->makeUser('admin');
        $program = $this->program(['quota' => 5, 'registration_fee' => 250000, 'referral_reward_amount' => 50000]);

        $this->actingAs($admin)->put("/admin/programs/{$program->id}", [
            'name' => 'Nama Baru', 'kode_prodi' => $program->kode_prodi, 'registration_track' => 'reguler',
            'faculty_id' => $program->faculty_id, 'is_active' => 1, 'description' => '<p>x</p>',
            'quota' => 999, 'registration_fee' => 1, 'referral_reward_amount' => 1,
        ])->assertSessionHasNoErrors();

        $program->refresh();
        $this->assertSame('Nama Baru', $program->name);
        $this->assertSame(5, (int) $program->quota);
        $this->assertSame(250000, (int) $program->registration_fee);
        $this->assertSame(50000, (int) $program->referral_reward_amount);
    }

    // ── Performa ─────────────────────────────────────────────────────────

    public function test_landing_loads_period_terms_in_one_query_regardless_of_program_count(): void
    {
        $period = $this->periodNamed('PMB Landing', (int) now()->year);
        foreach (range(1, 6) as $i) {
            $this->terms($period, $this->program(), ['registration_fee' => 100000 + $i]);
        }

        $termQueries = 0;
        DB::listen(function ($query) use (&$termQueries) {
            if (str_starts_with($query->sql, 'select * from `period_programs`')) {
                $termQueries++;
            }
        });

        $this->get('/')->assertOk();

        $this->assertSame(1, $termQueries);
    }

    public function test_landing_hero_shows_the_lowest_registration_fee_of_the_period(): void
    {
        $period = $this->periodNamed('PMB Hero', (int) now()->year);
        $this->terms($period, $this->program(), ['registration_fee' => 350000]);
        $this->terms($period, $this->program(), ['registration_fee' => 275000]);
        $this->terms($period, $this->program(), ['registration_fee' => 0]);
        // Prodi yang tidak ditawarkan tidak ikut menentukan "mulai dari".
        $this->terms($period, $this->program(), ['registration_fee' => 100000, 'is_offered' => false]);

        $this->get('/')->assertOk()
            ->assertSee('Mulai Rp 275.000')
            ->assertSee('Biaya Pendaftaran')
            ->assertDontSee('400.000');
    }

    public function test_landing_hero_hides_the_fee_when_nothing_is_priced(): void
    {
        $period = $this->periodNamed('PMB Tanpa Harga', (int) now()->year);
        $this->terms($period, $this->program(), ['registration_fee' => 0]);

        $this->get('/')->assertOk()->assertDontSee('Mulai Rp');
    }
}

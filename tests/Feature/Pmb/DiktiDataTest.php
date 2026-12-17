<?php

namespace Tests\Feature\Pmb;

use App\Exports\NeoFeederExport;
use App\Livewire\Admin\RegistrationList;
use App\Models\PaymentLog;
use App\Models\PmbPeriod;
use App\Models\Registration;
use App\Support\Dikti;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\BuildsPmbData;
use Tests\TestCase;

/** Lengkapi Data (Neo Feeder): halaman mahasiswa, halaman admin, kelengkapan, dan ekspor. */
class DiktiDataTest extends TestCase
{
    use BuildsPmbData, RefreshDatabase;

    private const COMPLETE = [
        'nim' => '0012345678', 'village' => 'Cicenang', 'district' => 'Cigasong', 'kps_recipient' => false,
        'registration_fee_paid' => 250_000,
    ];

    private function readyPeriod(): void
    {
        $this->period(['study_start_date' => '2027-09-01', 'start_semester' => '20271']);
    }

    public function test_student_page_opens_only_after_re_registration_is_done(): void
    {
        [$user, $registration] = $this->student('diterima');

        $this->actingAs($user)->get(route('registration.complete-data'))->assertRedirect(route('registration.status'));
        $this->actingAs($user)->post(route('registration.complete-data.update', 'alamat'), ['village' => 'X'])->assertRedirect(route('registration.status'));
        $this->assertNull($registration->fresh()->village);

        $registration->forceFill(['status' => 'daftar_ulang_selesai'])->save();

        $this->get(route('registration.complete-data'))->assertOk()->assertSee('4 dari 7 isian wajib terisi')
            ->assertDontSee('Kode kecamatan');
        $this->get(route('registration.status'))->assertOk()->assertSee('Lengkapi Data');
    }

    public function test_student_saves_one_section_at_a_time(): void
    {
        [$user, $registration] = $this->student('daftar_ulang_selesai');
        $this->actingAs($user);

        $this->post(route('registration.complete-data.update', 'alamat'), [
            'village' => 'Cicenang', 'rt' => '003', 'district_code' => '020101', 'mother_name' => 'Diselundupkan',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame('Cicenang', $registration->village);
        $this->assertSame('003', $registration->rt);
        $this->assertNull($registration->district_code, 'Kode kecamatan hanya diisi admin.');
        $this->assertSame('Ibu Uji', $registration->mother_name);

        $this->post(route('registration.complete-data.update', 'ibu'), ['mother_name' => ''])->assertSessionHasErrors('mother_name');
        $this->post(route('registration.complete-data.update', 'ibu'), ['mother_name' => 'Ibu Uji', 'mother_nik' => '123', 'mother_income' => '77'])
            ->assertSessionHasErrors(['mother_nik', 'mother_income']);
        $this->post(route('registration.complete-data.update', 'kps'), ['kps_recipient' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($registration->fresh()->kps_recipient);
        $this->post(route('registration.complete-data.update', 'tidak-ada'))->assertNotFound();
    }

    public function test_nationality_is_a_choice_and_admin_fills_foreign_codes(): void
    {
        [$student, $registration] = $this->student('daftar_ulang_selesai');
        $asStudent = fn (string $value) => $this->actingAs($student)
            ->post(route('registration.complete-data.update', 'pribadi'), ['religion' => 'Islam', 'nisn' => '1234567890', 'nationality' => $value]);
        $asAdmin = fn (string $value) => $this->actingAs($this->makeUser('admin'))
            ->post(route('admin.registrations.dikti.update', [$registration->id, 'pribadi']), ['religion' => 'Islam', 'nisn' => '1234567890', 'nationality' => $value]);
        $exported = fn () => array_combine(Dikti::HEADINGS, Dikti::row($registration->fresh()))['Kewarganegaraan'];

        foreach (['WNI', 'MY', '-'] as $invalid) {
            $asStudent($invalid)->assertSessionHasErrors('nationality');
        }
        $this->assertSame('ID', $exported());

        $asStudent('WNA')->assertSessionHasNoErrors();
        $this->assertSame('', $exported());
        $this->assertContains('Kewarganegaraan', Dikti::missing($registration->fresh()));

        $asAdmin('1')->assertSessionHasErrors('nationality');
        $asAdmin('my')->assertSessionHasNoErrors();
        $this->assertSame('MY', $exported());

        // Mahasiswa menyimpan ulang bagian yang sama: kode dari admin tetap.
        $asStudent('WNA')->assertSessionHasNoErrors();
        $this->assertSame('MY', $exported());
        $asStudent('ID');
        $this->assertSame('ID', $exported());
    }

    public function test_export_writes_phone_as_digits(): void
    {
        $phone = fn (string $raw) => array_combine(Dikti::HEADINGS, Dikti::row($this->registration(null, 'daftar_ulang_selesai', ['phone' => $raw])))['No HP'];

        $this->assertSame('08123456789', $phone('+62 812-3456-789'));
        $this->assertSame('0233284098', $phone('(0233) 284098'));
    }

    public function test_admin_edits_for_the_student_and_downloads_pdf(): void
    {
        [$student, $registration] = $this->student('daftar_ulang_selesai');
        $this->actingAs($this->makeUser('admin'));

        $this->get(route('admin.registrations.show', $registration->id))->assertOk()->assertSee('Edit data Dikti');
        $this->get(route('admin.registrations.dikti.edit', $registration->id))->assertOk()->assertSee('Kode kecamatan');
        $this->post(route('admin.registrations.dikti.update', [$registration->id, 'alamat']), ['district' => 'Cigasong', 'district_code' => '020101'])
            ->assertSessionHasNoErrors();

        $this->assertSame('020101', $registration->fresh()->district_code);
        $this->assertTrue(PaymentLog::where('registration_id', $registration->id)->where('action', 'data_edited')->exists());

        $this->get(route('admin.registrations.dikti.pdf', $registration->id))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs($student)->get(route('admin.registrations.dikti.pdf', $registration->id))->assertForbidden();
        $this->get(route('admin.registrations.dikti.export'))->assertForbidden();
    }

    /** Filter memakai SQL, kolom Kekurangan memakai missing(): keduanya harus selalu sepakat. */
    public function test_completeness_filter_agrees_with_missing_list(): void
    {
        $this->readyPeriod();
        $variants = [[], ['nim' => null], ['village' => ''], ['kps_recipient' => null], ['religion' => 'Katholik'],
            ['nisn' => null], ['mother_name' => ''], ['registration_fee_paid' => 0], ['nationality' => null],
            ['nationality' => 'WNI'], ['nationality' => 'WNA'],
            ['first_choice_program_id' => $this->program(['kode_prodi' => null])->id]];

        foreach ($variants as $i => $extra) {
            $nim = ['nim' => '00123456' . str_pad((string) $i, 2, '0', STR_PAD_LEFT)];
            $this->registration(null, 'daftar_ulang_selesai', $extra + $nim + self::COMPLETE);
        }
        $this->registration(null, 'diterima', ['nim' => null] + self::COMPLETE);

        $done = Registration::where('status', 'daftar_ulang_selesai')->get();
        $expected = $done->filter(fn ($r) => Dikti::missing($r) === [])->pluck('id')->all();

        $this->assertCount(1, $expected);
        $this->assertSame($expected, Dikti::whereComplete(Registration::query(), true)->pluck('id')->all());
        $this->assertEqualsCanonicalizing($done->pluck('id')->diff($expected)->all(), Dikti::whereComplete(Registration::query(), false)->pluck('id')->all());

        PmbPeriod::query()->update(['start_semester' => null]);
        $this->assertSame(0, Dikti::whereComplete(Registration::query(), true)->count());

        $this->actingAs($this->makeUser('admin'));
        Livewire::test(RegistrationList::class)->set('kelengkapan', 'belum')
            ->assertViewHas('registrations', fn ($page) => $page->total() === count($variants));
    }

    public function test_neo_feeder_excel_matches_the_template_layout(): void
    {
        $this->readyPeriod();
        $registration = $this->registration(null, 'daftar_ulang_selesai', [
            'admission_path' => 'prestasi', 'gender' => 'female', 'full_name' => '=1+1', 'father_income' => '13',
        ] + self::COMPLETE);
        $registration->payments()->create(['type' => 're_registration', 'amount' => 1_000_000, 'status' => 'terverifikasi']);
        $registration->payments()->create(['type' => 're_registration', 'amount' => 900_000, 'status' => 'menunggu_verifikasi']);
        $this->registration(null, 'daftar_ulang_selesai');
        $this->registration(null, 'terdaftar');

        $path = tempnam(sys_get_temp_dir(), 'neo');
        file_put_contents($path, Excel::raw(new NeoFeederExport($this->period()->id), \Maatwebsite\Excel\Excel::XLSX));
        $sheet = IOFactory::createReader('Xlsx')->load($path)->getSheetByName('Sheet1');
        unlink($path);

        $rows = $sheet->toArray(null, false, false);
        $this->assertSame(Dikti::HEADINGS, $rows[0]);
        $this->assertCount(55, $rows[0]);
        $this->assertCount(3, $rows);

        $row = array_combine($rows[0], $rows[1]);
        foreach ([
            'NIM' => '0012345678', 'Nama' => '=1+1', 'Tanggal Lahir' => '2005-01-01', 'Jenis Kelamin' => 'P', 'Agama' => '1',
            'NIK' => $registration->nik, 'Jalur Pendaftaran' => '4', 'Kewarganegaraan' => 'ID', 'Jenis Pendaftaran' => '1',
            'Tanggal Masuk Kuliah' => '2027-09-01', 'Mulai Semester' => '20271', 'Kecamatan' => '000000', 'No HP' => '081234567890',
            'Terima KPS' => '0', 'Penghasilan Ayah' => '13', 'Nama Ibu' => 'Ibu Uji', 'Jenis Pembiayaan' => '1', 'Jumlah Biaya Masuk' => '1250000',
            'Nama Prodi' => null, 'Kekurangan' => null,
        ] as $heading => $value) {
            $this->assertSame($value, $row[$heading], $heading);
        }
        $this->assertStringContainsString('NIM', array_combine($rows[0], $rows[2])['Kekurangan']);

        $this->actingAs($this->makeUser('operator'))->get(route('admin.registrations.dikti.export'))
            ->assertOk()->assertDownload();
    }

    public function test_period_form_saves_neo_feeder_fields(): void
    {
        $period = $this->period();
        $this->actingAs($this->makeUser('admin'));
        $data = ['name' => 'PMB', 'year' => $period->year, 'open_date' => $period->open_date->toDateString(),
            'close_date' => $period->close_date->toDateString(), 're_registration_deadline' => $period->close_date->toDateString(),
            'payment_grace_days' => 3, 'study_start_date' => '2027-09-01'];

        $this->put(route('admin.periods.update', $period->id), $data + ['start_semester' => '2027'])->assertSessionHasErrors('start_semester');
        $this->put(route('admin.periods.update', $period->id), $data + ['start_semester' => '20271'])->assertSessionHasNoErrors();
        $this->assertSame('20271', $period->fresh()->start_semester);

        $this->post(route('admin.periods.duplicate', $period->id));
        $copy = PmbPeriod::latest('id')->first();
        $this->assertSame(['20281', '2028-09-01'], [$copy->start_semester, $copy->study_start_date->toDateString()]);
    }
}

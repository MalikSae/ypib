<?php

namespace Tests\Feature\Pmb;

use App\Models\PmbPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsPmbData;
use Tests\TestCase;

/** Nama, stempel, dan tanda tangan Ketua PMB per periode untuk surat kelulusan. */
class PeriodSignatureTest extends TestCase
{
    use BuildsPmbData, RefreshDatabase;

    private function payload(PmbPeriod $period, array $extra = []): array
    {
        return $extra + [
            'name' => $period->name, 'year' => $period->year, 'payment_grace_days' => 3,
            'open_date' => $period->open_date->toDateString(), 'close_date' => $period->close_date->toDateString(),
            're_registration_deadline' => $period->close_date->toDateString(),
        ];
    }

    public function test_upload_replace_copy_and_remove(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $period = $this->period();
        $this->actingAs($this->makeUser('admin'));
        $save = fn (array $extra) => $this->put(route('admin.periods.update', $period->id), $this->payload($period, $extra));

        $save(['chair_signature' => UploadedFile::fake()->image('ttd.jpg')])->assertSessionHasErrors('chair_signature');
        $save(['chair_name' => 'Dr. Ketua Uji', 'chair_signature' => UploadedFile::fake()->image('ttd.png', 1200, 600)])->assertSessionHasNoErrors();

        $first = $period->refresh()->chair_signature_path;
        Storage::disk('local')->assertExists($first);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get(route('admin.periods.edit', $period->id))->assertOk()->assertSee('Hapus gambar tersimpan');

        // Menyimpan form tanpa memilih berkas tidak menghapus gambar.
        $save(['chair_name' => 'Dr. Ketua Uji']);
        $this->assertSame($first, $period->refresh()->chair_signature_path);

        $this->post(route('admin.periods.duplicate', $period->id));
        $copy = PmbPeriod::latest('id')->first();
        $this->assertSame('Dr. Ketua Uji', $copy->chair_name);
        $this->assertNotSame($first, $copy->chair_signature_path);

        $save(['chair_signature' => UploadedFile::fake()->image('baru.png')]);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($copy->chair_signature_path);

        $second = $period->refresh()->chair_signature_path;
        $save(['remove_chair_signature' => '1']);
        $this->assertNull($period->refresh()->chair_signature_path);
        Storage::disk('local')->assertMissing($second);
    }

    public function test_letter_uses_the_period_signature_and_never_mixes_names(): void
    {
        Storage::fake('local');
        $default = public_path('images/stempel_ketua_pmb.png');
        [$user, $registration] = $this->student('diterima');
        $period = $registration->period;
        $html = fn () => view('registration.pdf-skl', ['registration' => $registration->fresh()])->render();

        $this->assertStringContainsString($default, $html());

        $period->update(['chair_name' => 'Dr. Ketua Uji']);
        $this->assertStringNotContainsString('stempel_ketua_pmb', $html());
        $this->assertStringContainsString('Dr. Ketua Uji', $html());

        Storage::disk('local')->put('period-signatures/a.png', file_get_contents($default));
        $period->update(['chair_signature_path' => 'period-signatures/a.png']);
        $this->assertStringContainsString('a.png', $html());

        $this->actingAs($user)->get(route('registration.skl'))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}

<?php

namespace Tests\Feature\Pmb;

use App\Models\Referrer;
use App\Models\Reward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsPmbData;
use Tests\TestCase;

class ResetStudentDataTest extends TestCase
{
    use BuildsPmbData, RefreshDatabase;

    private function seedData(): array
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('local')->put('bukti-bayar/a.jpg', 'x');

        $admin = $this->makeUser('admin');
        $agent = $this->makeUser('mahasiswa', ['is_referrer' => true]);
        $referrer = Referrer::forceCreate([
            'user_id' => $agent->id, 'code' => 'AGEN01', 'status' => 'active',
            'total_clicks' => 5, 'total_conversions' => 1,
        ]);
        $student = $this->makeUser();
        $registration = $this->registration($student, 'terdaftar', [
            'referrer_id' => $referrer->id, 'payment_proof' => 'bukti-bayar/a.jpg',
        ]);
        // Afiliator yang juga mendaftar: pendaftarannya dihapus, akunnya tetap.
        $own = $this->registration($agent, 'terdaftar');
        $own->delete();

        Reward::forceCreate([
            'referrer_id' => $referrer->id, 'registration_id' => $registration->id,
            'amount' => 50000, 'status' => 'disbursed',
        ]);
        DB::table('payment_logs')->insert([
            'registration_id' => $registration->id, 'acted_by' => $admin->id, 'action' => 'payment_confirmed',
        ]);

        return [$admin, $agent, $student, $referrer];
    }

    public function test_simulasi_tidak_mengubah_apa_pun(): void
    {
        $this->seedData();

        $this->artisan('data:reset-students')->assertSuccessful();

        $this->assertDatabaseCount('registrations', 2);
        $this->assertDatabaseCount('rewards', 1);
        $this->assertDatabaseCount('users', 3);
        Storage::disk('local')->assertExists('bukti-bayar/a.jpg');
    }

    public function test_apply_tanpa_nama_database_ditolak(): void
    {
        $this->seedData();

        $this->artisan('data:reset-students', ['--apply' => true, '--confirm' => 'salah'])->assertFailed();

        $this->assertDatabaseCount('registrations', 2);
    }

    public function test_apply_mengosongkan_mahasiswa_dan_komisi_tetapi_mempertahankan_afiliator_dan_staf(): void
    {
        [$admin, $agent, $student, $referrer] = $this->seedData();

        $this->artisan('data:reset-students', [
            '--apply' => true, '--confirm' => DB::connection()->getDatabaseName(),
        ])->assertSuccessful();

        foreach (['registrations', 'rewards', 'payment_logs'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseMissing('users', ['id' => $student->id]);
        $this->assertDatabaseHas('users', ['id' => $agent->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('referrers', [
            'id' => $referrer->id, 'code' => 'AGEN01', 'total_clicks' => 0, 'total_conversions' => 0,
        ]);
        $this->assertDatabaseCount('programs', 2);
        Storage::disk('local')->assertMissing('bukti-bayar/a.jpg');
    }
}

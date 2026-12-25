<?php

namespace App\Console\Commands;

use App\Models\PaymentLog;
use App\Models\PmbPeriod;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menerima sekaligus pendaftar satu periode yang sudah membayar tetapi belum diputuskan.
 *
 * Hanya status yang boleh diinterview (Registration::INTERVIEW_OPEN_STATUSES) yang diubah:
 * yang belum membayar, ditolak, atau sudah diterima tidak disentuh. Komisi tidak dibuat di sini;
 * komisi hanya terbit saat admin mengonfirmasi pembayaran pendaftaran atau daftar ulang.
 *
 * Default: SIMULASI (transaksi di-rollback). Tulis dengan --apply --acted-by=<ID>.
 */
class AcceptRegistrations extends Command
{
    protected $signature = 'registrations:accept
        {--period= : ID periode (wajib)}
        {--ids= : Batasi ke ID pendaftaran ini, dipisah koma}
        {--letter-date= : Tanggal acuan bulan/tahun nomor surat kelulusan, format YYYY-MM-DD (default: hari ini)}
        {--note= : Catatan yang disimpan di riwayat tiap pendaftar}
        {--apply : Tulis perubahan ke database (tanpa opsi ini hanya simulasi)}
        {--acted-by= : ID user admin/operator sebagai pencatat audit (wajib bersama --apply)}';

    protected $description = 'Terima sekaligus pendaftar satu periode yang masih berproses (dry-run bawaan); tidak membuat komisi';

    private const ACCEPTED_STATUSES = ['diterima', 'menunggu_konfirmasi_daftar_ulang', 'daftar_ulang_selesai'];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $period = PmbPeriod::find((int) $this->option('period'));
        if (!$period) {
            $this->error('--period=<ID periode> wajib dan harus valid.');

            return self::FAILURE;
        }

        if ($period->isArchived()) {
            $this->error('Periode ini sudah diarsipkan. Buka kembali periode itu terlebih dahulu.');

            return self::FAILURE;
        }

        // --ids yang diisi tetapi tidak memuat angka tidak boleh berarti "semua pendaftar".
        $ids = null;
        if ($this->option('ids') !== null) {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string) $this->option('ids')))));
            if ($ids === []) {
                $this->error('--ids harus berisi ID pendaftaran dipisah koma.');

                return self::FAILURE;
            }
        }

        $letterDate = null;
        if ($this->option('letter-date') !== null) {
            $value = (string) $this->option('letter-date');
            $parsed = \DateTime::createFromFormat('!Y-m-d', $value);
            // Dibandingkan balik supaya tanggal yang tidak ada (misal 31 Februari) ikut ditolak.
            if (!$parsed || $parsed->format('Y-m-d') !== $value) {
                $this->error('--letter-date harus tanggal yang valid berformat YYYY-MM-DD.');

                return self::FAILURE;
            }
            $letterDate = Carbon::instance($parsed);
        }

        $actor = null;
        if ($apply) {
            $actor = User::whereIn('role', ['admin', 'operator'])->find((int) $this->option('acted-by'));
            if (!$actor) {
                $this->error('--apply memerlukan --acted-by=<ID user admin/operator yang valid> untuk catatan audit.');

                return self::FAILURE;
            }
        }

        $note = trim((string) $this->option('note')) ?: 'Penerimaan massal periode ' . $period->name;
        $rows = [];
        $accepted = $skipped = 0;

        DB::beginTransaction();

        try {
            // Urut id agar nomor surat terbit berurutan sesuai kronologi pendaftaran.
            $candidates = Registration::where('period_id', $period->id)
                ->whereIn('status', Registration::INTERVIEW_OPEN_STATUSES)
                ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($candidates as $registration) {
                $oldLabel = $registration->getStatusLabel();

                // Satu orang cukup diterima sekali per periode; pendaftaran gandanya ditinjau admin.
                $duplicateId = Registration::where('period_id', $period->id)
                    ->where('nik', $registration->nik)
                    ->where('id', '!=', $registration->id)
                    ->whereIn('status', self::ACCEPTED_STATUSES)
                    ->value('id');

                if ($duplicateId) {
                    $skipped++;
                    $rows[] = [$registration->id, $registration->registration_number ?? '-', $registration->full_name, $oldLabel, "DILEWATI: NIK sama dengan ID {$duplicateId} yang sudah diterima"];

                    continue;
                }

                $registration->status = 'diterima';
                if (empty($registration->letter_number)) {
                    $registration->letter_number = $registration->generateLetterNumber($letterDate);
                }
                $registration->internal_notes = ($registration->internal_notes ? $registration->internal_notes . "\n\n" : '')
                    . '[Penerimaan Massal] Diproses oleh ' . ($actor?->name ?? 'simulasi') . ' pada ' . now()->format('d M Y H:i:s')
                    . "\nCatatan: " . $note;
                $registration->save();

                PaymentLog::create([
                    'registration_id' => $registration->id,
                    'acted_by'        => $actor?->id ?? $registration->user_id,
                    'action'          => 'bulk_accepted',
                    'note'            => "Status diubah dari \"{$oldLabel}\" menjadi DITERIMA (command registrations:accept). Catatan: {$note}",
                ]);

                $accepted++;
                $rows[] = [$registration->id, $registration->registration_number ?? '-', $registration->full_name, $oldLabel, 'Diterima, surat ' . $registration->letter_number];
            }

            $apply ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Dibatalkan, tidak ada perubahan: ' . $e->getMessage());

            return self::FAILURE;
        }

        if ($rows === []) {
            $this->info('Tidak ada pendaftar yang perlu diterima di periode "' . $period->name . '".');

            return self::SUCCESS;
        }

        $this->table(['ID', 'No. daftar', 'Nama', 'Status lama', 'Hasil'], $rows);

        if ($apply) {
            $this->info("Selesai: {$accepted} diterima, {$skipped} dilewati. Dicatat di payment_logs (bulk_accepted).");
        } else {
            $this->warn("DRY-RUN: {$accepted} akan diterima, {$skipped} dilewati. Tidak ada yang ditulis. Ulangi dengan --apply --acted-by=<ID>.");
        }
        $this->line('Catatan: tidak ada komisi yang dibuat.');

        return self::SUCCESS;
    }
}

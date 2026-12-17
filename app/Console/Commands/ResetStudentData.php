<?php

namespace App\Console\Commands;

use App\Support\PrivateFile;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Mengosongkan data mahasiswa dan penghasilan afiliator untuk memulai dari nol.
 *
 * Dihapus: pendaftaran (termasuk soft delete) beserta dokumen, tes, pembayaran, log dan berkasnya,
 * prospek, komisi, riwayat klik, dan akun pendaftar. Counter klik/konversi afiliator dinolkan.
 * Dipertahankan: akun afiliator, staf, dan data master.
 *
 * Default: SIMULASI. Menulis hanya dengan --apply --confirm=<nama database>. Backup dulu.
 */
class ResetStudentData extends Command
{
    protected $signature = 'data:reset-students
        {--apply : Hapus data (tanpa opsi ini hanya simulasi)}
        {--confirm= : Nama database yang sedang dipakai (wajib bersama --apply)}
        {--keep-prospects : Pertahankan data prospek form minat}';

    protected $description = 'Kosongkan data mahasiswa dan komisi afiliator (default simulasi)';

    /** Urutan hapus: tabel anak dulu (payment_logs dan rewards menahan penghapusan registrations). */
    private const TABLES = [
        'payment_logs', 'rewards', 'registration_payments', 'registration_documents',
        'exam_answers', 'exam_sessions', 'registrations', 'referral_clicks',
    ];

    private const PROSPECT_TABLES = ['prospect_activities', 'prospect_links', 'prospect_sources', 'prospects'];

    public function handle(): int
    {
        $database = DB::connection()->getDatabaseName();
        $apply = (bool) $this->option('apply');

        if ($apply && $this->option('confirm') !== $database) {
            $this->error("--apply memerlukan --confirm={$database} (nama database yang sedang dipakai).");

            return self::FAILURE;
        }

        $tables = $this->option('keep-prospects')
            ? self::TABLES
            : array_merge(self::PROSPECT_TABLES, self::TABLES);

        $rows = array_map(fn ($table) => [$table, DB::table($table)->count()], $tables);
        $rows[] = ['users (akun pendaftar)', $this->studentAccounts()->count()];

        $this->line("Database: {$database}");
        $this->table(['Akan dihapus', 'Baris'], $rows);
        $this->line('Afiliator dipertahankan: ' . DB::table('referrers')->count()
            . ' (klik dan konversi dinolkan).');
        $this->line('Akun staf dipertahankan: '
            . DB::table('users')->whereIn('role', ['admin', 'operator', 'panitia'])->count());

        $files = $this->filePaths();
        $this->line('Berkas unggahan tercatat: ' . count($files));

        if (!$apply) {
            $this->warn('DRY-RUN: tidak ada data yang berubah.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($tables) {
            foreach ($tables as $table) {
                DB::table($table)->delete();
            }

            DB::table('referrers')->update(['total_clicks' => 0, 'total_conversions' => 0]);

            $emails = $this->studentAccounts()->pluck('email');
            $ids = $this->studentAccounts()->pluck('id');
            DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();
            DB::table('sessions')->whereIn('user_id', $ids)->delete();
            DB::table('users')->whereIn('id', $ids)->delete();
        });

        // Berkas dihapus hanya setelah transaksi berhasil.
        foreach ($files as $path) {
            PrivateFile::delete($path);
        }

        $this->info('Selesai: data mahasiswa dan komisi afiliator sudah dikosongkan.');

        return self::SUCCESS;
    }

    /** Akun mahasiswa yang bukan afiliator dan tidak tercatat sebagai pelaku di log afiliator. */
    private function studentAccounts(): Builder
    {
        return DB::table('users')
            ->where('role', 'mahasiswa')
            ->where('is_referrer', false)
            ->whereNotIn('id', DB::table('referrers')->select('user_id'))
            ->whereNotIn('id', DB::table('referrer_logs')->select('acted_by'));
    }

    /** @return array<int, string> */
    private function filePaths(): array
    {
        $columns = [
            ['registrations', 'payment_proof'],
            ['registrations', 'alumni_card_proof'],
            ['registrations', 'document_proof'],
            ['registrations', 're_registration_payment_proof'],
            ['registration_documents', 'file_path'],
            ['registration_payments', 'proof_path'],
        ];

        $paths = collect();
        foreach ($columns as [$table, $column]) {
            $paths = $paths->merge(DB::table($table)->whereNotNull($column)->where($column, '!=', '')->pluck($column));
        }

        return $paths->unique()->values()->all();
    }
}

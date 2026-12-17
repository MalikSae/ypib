<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data tambahan untuk impor mahasiswa baru ke Neo Feeder (PDDikti). Semua kolom boleh kosong:
 * pendaftar mengisinya bertahap setelah daftar ulang selesai. Isian berkode menyimpan kode
 * Neo Feeder-nya (lihat App\Support\Dikti).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('npwp', 16)->nullable();
            $table->string('nationality', 3)->nullable()->default('ID');

            // Alamat terpecah. Kolom `address` (alamat lengkap) tetap sebagai catatan bebas.
            $table->string('street')->nullable();
            $table->string('rt', 3)->nullable();
            $table->string('rw', 3)->nullable();
            $table->string('hamlet')->nullable();
            $table->string('village')->nullable();
            $table->string('district')->nullable();
            $table->string('district_code', 6)->nullable();
            $table->string('postal_code', 5)->nullable();
            $table->string('residence_type', 3)->nullable();
            $table->string('transportation', 3)->nullable();
            $table->string('home_phone', 20)->nullable();

            $table->boolean('kps_recipient')->nullable();
            $table->string('kps_number', 30)->nullable();

            foreach (['father', 'mother', 'guardian'] as $parent) {
                if ($parent !== 'guardian') {
                    $table->string("{$parent}_nik", 16)->nullable();
                }
                $table->date("{$parent}_birth_date")->nullable();
                $table->string("{$parent}_education", 3)->nullable();
                $table->string("{$parent}_occupation_code", 3)->nullable();
                $table->string("{$parent}_income", 3)->nullable();
            }
            $table->string('guardian_name')->nullable();
        });

        Schema::table('pmb_periods', function (Blueprint $table) {
            $table->date('study_start_date')->nullable();
            $table->string('start_semester', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn([
                'npwp', 'nationality', 'street', 'rt', 'rw', 'hamlet', 'village', 'district', 'district_code',
                'postal_code', 'residence_type', 'transportation', 'home_phone', 'kps_recipient', 'kps_number',
                'father_nik', 'father_birth_date', 'father_education', 'father_occupation_code', 'father_income',
                'mother_nik', 'mother_birth_date', 'mother_education', 'mother_occupation_code', 'mother_income',
                'guardian_name', 'guardian_birth_date', 'guardian_education', 'guardian_occupation_code', 'guardian_income',
            ]);
        });

        Schema::table('pmb_periods', function (Blueprint $table) {
            $table->dropColumn(['study_start_date', 'start_semester']);
        });
    }
};

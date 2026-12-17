<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nama Ketua PMB dan gambar stempel beserta tanda tangannya, dipakai di surat kelulusan periode ini. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pmb_periods', function (Blueprint $table) {
            $table->string('chair_name')->nullable();
            $table->string('chair_signature_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pmb_periods', function (Blueprint $table) {
            $table->dropColumn(['chair_name', 'chair_signature_path']);
        });
    }
};

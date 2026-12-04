<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perizinan', fn (Blueprint $t) => $t->char('wali_kelas_id', 26)->nullable()->after('wali_kelas_tujuan'));
        Schema::table('perizinan_siswa', fn (Blueprint $t) => $t->char('siswa_id', 26)->nullable()->index()->after('perizinan_id'));
    }

    public function down(): void
    {
        Schema::table('perizinan', fn (Blueprint $t) => $t->dropColumn('wali_kelas_id'));
        Schema::table('perizinan_siswa', function (Blueprint $t) {
            $t->dropIndex(['siswa_id']);
            $t->dropColumn('siswa_id');
        });
    }
};

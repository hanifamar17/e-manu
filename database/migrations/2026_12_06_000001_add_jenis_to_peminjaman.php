<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // default 'eksternal' => data lama otomatis eksternal
        Schema::table('peminjaman', function (Blueprint $t) {
            $t->string('jenis', 10)->default('eksternal')->after('record_id');
            $t->string('jenis_kelamin', 10)->nullable()->change();
            $t->string('alamat', 255)->nullable()->change();
            $t->string('no_identitas', 50)->nullable()->change();
            $t->string('kota', 80)->nullable()->default('Yogyakarta')->change();
            $t->date('tgl_surat')->nullable()->change();
        });
    }

    public function down(): void
    {
        // kolom dibiarkan nullable: data internal berisi NULL
        Schema::table('peminjaman', fn (Blueprint $t) => $t->dropColumn('jenis'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $t) {
            $t->string('peminjam_ref', 40)->nullable()->after('jenis');
            $t->string('petugas_ref', 40)->nullable()->after('peminjam_ref');
            $t->string('nama_petugas', 150)->nullable()->change();   // eksternal: diisi admin
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', fn (Blueprint $t) => $t->dropColumn(['peminjam_ref', 'petugas_ref']));
    }
};

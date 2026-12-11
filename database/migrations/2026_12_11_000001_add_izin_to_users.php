<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // users.izin: null = ikut izin bawaan peran; array = izin khusus akun ini
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->json('izin')->nullable()->after('role'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('izin'));
    }
};

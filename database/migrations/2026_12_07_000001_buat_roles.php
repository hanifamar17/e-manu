<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 50)->unique();
            $t->string('nama', 100);
            $t->json('izin')->nullable();
            $t->boolean('terkunci')->default(false);
            $t->timestamps();
        });

        $now = now();
        $seed = [
            'admin' => ['Admin', [], true],
            'guru' => ['Guru', ['perizinan.lihat', 'perizinan.buat', 'perizinan.batal', 'aset.internal'], false],
            'wali_kelas' => ['Wali kelas', ['perizinan.lihat', 'perizinan.buat', 'perizinan.batal', 'perizinan.acc', 'aset.internal'], false],
            'peminjam' => ['Peminjam internal', ['aset.internal'], false],
        ];
        foreach ($seed as $slug => [$nama, $izin, $kunci]) {
            DB::table('roles')->insert(['slug' => $slug, 'nama' => $nama, 'izin' => json_encode($izin),
                'terkunci' => $kunci, 'created_at' => $now, 'updated_at' => $now]);
        }
        // role lain yang sudah dipakai akun: dibuat tanpa izin
        foreach (DB::table('users')->whereNotIn('role', array_keys($seed))->distinct()->pluck('role') as $slug) {
            if ($slug === null || $slug === '') continue;
            DB::table('roles')->insert(['slug' => $slug, 'nama' => ucwords(str_replace('_', ' ', $slug)), 'izin' => json_encode([]),
                'terkunci' => false, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};

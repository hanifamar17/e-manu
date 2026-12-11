<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['username', 'nama', 'role', 'izin', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'izin' => 'array'];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array(strtolower(trim((string) $this->role)), array_map('strtolower', $roles), true);
    }

    /** Cek izin per aksi. Admin selalu lolos. */
    public function bisa(string $izin): bool
    {
        $role = strtolower(trim((string) $this->role));
        if ($role === 'admin') {
            return true;
        }
        // izin khusus akun (kalau diisi) menggantikan izin bawaan peran
        $daftar = $this->izin ?? (Role::petaIzin()[$role] ?? []);
        return in_array($izin, $daftar, true);
    }

    public function bisaSalah(string ...$izin): bool
    {
        foreach ($izin as $i) {
            if ($this->bisa($i)) return true;
        }
        return false;
    }

    /** Halaman admin pertama yang boleh dibuka akun ini (null = tidak ada). */
    public function rutaAdmin(): ?string
    {
        foreach ([
            'admin.akses' => 'admin.home', 'booking.lihat' => 'admin.booking.index',
            'pengumuman.lihat' => 'admin.pengumuman.index', 'piket.lihat' => 'admin.piket.index', 'kalender.lihat' => 'admin.kalender.index',
            'impor.gunakan' => 'admin.impor.form', 'ekspor.unduh' => 'admin.ekspor.index',
            'akun.lihat' => 'admin.akun.index', 'peran.lihat' => 'admin.peran.index',
        ] as $izin => $route) {
            if ($this->bisa($izin)) return $route;
        }
        return null;
    }

    public function namaRole(): string
    {
        return Role::where('slug', $this->role)->value('nama') ?? (string) $this->role;
    }
}

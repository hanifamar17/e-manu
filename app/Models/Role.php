<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Role extends Model
{
    protected $fillable = ['slug', 'nama', 'izin', 'terkunci'];

    protected function casts(): array
    {
        return ['izin' => 'array', 'terkunci' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('roles.izin'));
        static::deleted(fn () => Cache::forget('roles.izin'));
    }

    /** [slug => [izin,...]] (cache, dihapus saat role berubah) */
    public static function petaIzin(): array
    {
        return Cache::remember('roles.izin', 300, fn () => static::query()->pluck('izin', 'slug')->map(fn ($v) => $v ?: [])->all());
    }

    /** Semua kunci izin yang valid, dari config/izin.php */
    public static function semuaIzin(): array
    {
        return collect(config('izin'))->flatMap(fn ($g) => array_keys($g))->values()->all();
    }

    public static function slugDari(string $nama): string
    {
        $base = Str::slug($nama, '_') ?: 'role';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'_'.$i++;
        }
        return $slug;
    }

    public function jumlahAkun(): int
    {
        return User::where('role', $this->slug)->count();
    }
}

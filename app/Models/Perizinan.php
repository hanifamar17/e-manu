<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Perizinan extends Model
{
    protected $table = 'perizinan';

    public const MENUNGGU = 'menunggu_acc';
    public const AKTIF = 'aktif';          // tanpa ACC
    public const DISETUJUI = 'disetujui';  // setelah ACC wali kelas
    public const DITOLAK = 'ditolak';
    public const DIBATALKAN = 'dibatalkan';

    public const DURASI = [
        '2_jpl' => '2 JPL',
        '4_jpl' => '4 JPL',
        '6_jpl' => '6 JPL',
        '8_jpl' => '8 JPL',
        '10_jpl' => '10 JPL',
        '1_hari' => '1 Hari',
        'lebih_1_hari' => 'Lebih dari 1 Hari',
    ];

    public const STATUS_PETUGAS = ['guru', 'wali_kelas', 'pembimbing'];

    protected $fillable = [
        'id_perizinan', 'uuid', 'wali_kelas_tujuan', 'wali_kelas_id',
        'tanggal_mulai', 'jam_mulai', 'tanggal_selesai', 'jam_selesai', 'durasi', 'alasan',
        'petugas', 'status_petugas', 'need_acc', 'status',
        'diproses_oleh', 'tanggal_acc', 'catatan_wali_kelas',
        'dibatalkan_oleh', 'alasan_batal', 'dibatalkan_at',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date:Y-m-d',
        'tanggal_selesai' => 'date:Y-m-d',
        'need_acc' => 'boolean',
        'tanggal_acc' => 'datetime',
        'dibatalkan_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            $m->uuid ??= (string) Str::uuid();
            $m->id_perizinan ??= self::buatId($m->tanggal_mulai);
        });

        static::saved(fn () => Cache::forget('layar.izin'));
        static::deleted(fn () => Cache::forget('layar.izin'));
    }

    /** PZ-YYYYMMDD-XXXX, unik. */
    public static function buatId($tanggal): string
    {
        $tgl = \Illuminate\Support\Carbon::parse($tanggal)->format('Ymd');
        do {
            $id = 'PZ-' . $tgl . '-' . strtoupper(Str::random(4));
        } while (static::where('id_perizinan', $id)->exists());
        return $id;
    }

    public function getRouteKeyName(): string
    {
        return 'id_perizinan';
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(PerizinanSiswa::class);
    }

    /** Siswa urut kelas lalu nama. */
    public function siswaUrut(): Collection
    {
        return $this->siswa->sortBy([['kelas_umum', 'asc'], ['nama_siswa', 'asc']])->values();
    }

    /** "Ahmad" (1 siswa) atau "Ahmad +11 siswa". */
    public function ringkas(): string
    {
        $n = $this->siswa->count();
        $first = $this->siswaUrut()->first()?->nama_siswa ?? '—';

        return $n > 1 ? $first.' +'.($n - 1).' siswa' : $first;
    }

    /** "XI IPA 1, XI IPA 2" */
    public function daftarKelas(): string
    {
        return $this->siswa->pluck('kelas_umum')->unique()->sort()->implode(', ');
    }

    /** Izin yang berlaku hari ini (rentang mulai..selesai). */
    public function scopeBerlakuHariIni(Builder $q): Builder
    {
        $hari = now()->toDateString();
        return $q->whereIn('status', [self::AKTIF, self::DISETUJUI])
            ->whereDate('tanggal_mulai', '<=', $hari)
            ->whereDate('tanggal_selesai', '>=', $hari);
    }

    /**
     * Siswa (dari daftar nisn) yang sudah punya izin berjalan bentrok dengan rentang waktu.
     * Return: [nisn => nama_siswa], kosong = aman.
     */
    public static function bentrok(array $nisn, string $mulai, string $selesai): Collection
    {
        return PerizinanSiswa::whereIn('nisn', $nisn)
            ->whereHas('perizinan', fn (Builder $q) => $q
                ->whereIn('status', [self::MENUNGGU, self::AKTIF, self::DISETUJUI])
                ->whereRaw('TIMESTAMP(tanggal_mulai, jam_mulai) < ?', [$selesai])
                ->whereRaw('TIMESTAMP(tanggal_selesai, jam_selesai) > ?', [$mulai]))
            ->pluck('nama_siswa', 'nisn');
    }

    public function bisaDibatalkanOleh(?\App\Models\User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($this->status === self::MENUNGGU) {
            return $user->bisa('perizinan.batal') || $user->bisa('perizinan.batal_aktif');
        }
        return in_array($this->status, [self::AKTIF, self::DISETUJUI], true) && $user->bisa('perizinan.batal_aktif');
    }
}

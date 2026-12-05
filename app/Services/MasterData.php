<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Pembaca REST API v1 master data. Tidak menyimpan tabel master; hanya cache.
 * Cache segar MASTER_API_TTL detik. Jika API mati, salinan terakhir (maks. 7 hari) dipakai.
 */
class MasterData
{
    /** Siswa aktif: [id, nisn, nama, kelas, kelas_id] */
    public function siswa(): Collection
    {
        return collect($this->ingat('siswa', fn () => array_map(fn ($s) => [
            'id' => $s['id'],
            'nisn' => $s['nisn'],
            'nama' => $s['nama'],
            'kelas' => $s['kelas_umum']['nama'] ?? null,
            'kelas_id' => $s['kelas_umum']['id'] ?? null,
        ], $this->semua('siswa', ['status' => 'aktif']))));
    }

    /** Guru + tendik aktif: [id, nama, peran]. Orang rangkap digabung. */
    public function pegawai(): Collection
    {
        return collect($this->ingat('pegawai', function () {
            $out = [];
            foreach (['guru' => 'Guru', 'tendik' => 'Tenaga Kependidikan'] as $tipe => $label) {
                foreach ($this->semua($tipe, ['status' => 'aktif']) as $o) {
                    $out[$o['id']] ??= ['id' => $o['id'], 'nama' => $o['nama'], 'peran' => $label];
                }
            }

            return array_values($out);
        }));
    }

    /** Calon peminjam internal: pegawai + siswa, id berawalan tipe. */
    public function peminjam(): Collection
    {
        $pegawai = $this->pegawai()->map(fn ($p) => ['ref' => 'p:' . $p['id'], 'nama' => $p['nama'], 'peran' => $p['peran']]);
        $siswa = $this->siswa()->map(fn ($s) => ['ref' => 's:' . $s['id'], 'nama' => $s['nama'], 'peran' => trim('Siswa ' . $s['kelas'])]);

        return $pegawai->concat($siswa)->values();
    }

    /** Kelas umum periode aktif: id => [id, nama, wali_id, wali] */
    public function kelas(): Collection
    {
        return collect($this->ingat('kelas', fn () => array_map(fn ($k) => [
            'id' => $k['id'],
            'nama' => $k['nama'],
            'wali_id' => $k['wali']['id'] ?? null,
            'wali' => $k['wali']['nama'] ?? null,
        ], $this->semua('kelas', ['jenis' => 'umum']))))->keyBy('id');
    }

    /** No HP guru: id => 628xx. Butuh token berkemampuan "pribadi". Hanya HP yang disimpan. */
    public function hpGuru(): array
    {
        return $this->ingat('hp_guru', function () {
            $out = [];
            foreach ($this->semua('guru', ['status' => 'aktif']) as $g) {
                if ($hp = KelasMatcher::hp((string) ($g['no_hp'] ?? ''))) {
                    $out[$g['id']] = $hp;
                }
            }

            return $out;
        });
    }

    public function segarkan(): void
    {
        foreach (['siswa', 'kelas', 'hp_guru', 'pegawai'] as $k) {
            Cache::forget("master.{$k}.segar");
        }
    }

    private function ingat(string $key, callable $ambil): array
    {
        $segar = "master.{$key}.segar";
        $cadangan = "master.{$key}.cadangan";

        if (($v = Cache::get($segar)) !== null) {
            return $v;
        }

        try {
            $v = $ambil();
        } catch (Throwable $e) {
            report($e);
            $lama = Cache::get($cadangan);
            if ($lama === null) {
                throw new RuntimeException('Master data tidak bisa dihubungi dan belum ada salinan cache.', 0, $e);
            }
            Cache::put($segar, $lama, 60); // jeda 60 detik sebelum coba lagi

            return $lama;
        }

        Cache::put($segar, $v, (int) config('services.master.ttl'));
        Cache::put($cadangan, $v, now()->addDays(7));

        return $v;
    }

    /** Ambil semua halaman. */
    private function semua(string $path, array $query): array
    {
        $url = rtrim((string) config('services.master.url'), '/');
        $token = (string) config('services.master.token');
        if ($url === '' || $token === '') {
            throw new RuntimeException('MASTER_API_URL / MASTER_API_TOKEN belum diisi di .env');
        }

        $rows = [];
        $page = 1;
        do {
            $r = Http::withToken($token)->acceptJson()->connectTimeout(3)->timeout(10)
                ->get("{$url}/{$path}", $query + ['per_page' => 200, 'page' => $page])
                ->throw();
            $data = $r->json('data');
            $last = $r->json('meta.last_page');
            if (! is_array($data) || ! $last) {
                throw new RuntimeException("Respons master data tidak dikenal: {$path}");
            }
            array_push($rows, ...$data);
        } while ($page++ < $last);

        return $rows;
    }
}

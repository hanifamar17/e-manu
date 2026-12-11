<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuruPiket;
use App\Services\MasterData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class PiketController extends Controller
{
    public const HARI = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'];

    public function index(): View
    {
        return view('admin.piket.index', [
            'hari' => self::HARI,
            'piket' => GuruPiket::orderBy('id')->get()->groupBy('hari'),
        ]);
    }

    /** Autocomplete guru + tendik dari master data (min. 3 karakter). */
    public function cari(Request $request, MasterData $master): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json(['items' => []]);
        }
        try {
            $items = $master->pegawai()
                ->filter(fn ($p) => mb_stripos($p['nama'], $q) !== false)
                ->sortBy('nama')->take(10)->values();
        } catch (RuntimeException $e) {
            report($e);

            return response()->json(['items' => [], 'message' => 'Master data tidak bisa dihubungi.'], 503);
        }

        return response()->json(['items' => $items->map(fn ($p) => ['nama' => $p['nama'], 'peran' => $p['peran']])]);
    }

    public function store(Request $request, MasterData $master): RedirectResponse
    {
        $d = $request->validate([
            'hari' => ['required', Rule::in(self::HARI)],
            'nama' => ['required', 'string', 'max:150'],
        ]);
        $nama = trim($d['nama']);

        try {
            $resmi = $master->pegawai()->first(fn ($p) => mb_strtolower($p['nama']) === mb_strtolower($nama))['nama'] ?? null;
        } catch (RuntimeException $e) {
            report($e);

            return back()->with('warning', 'Master data tidak bisa dihubungi. Coba lagi nanti.');
        }
        if (! $resmi) {
            return back()->with('warning', 'Pilih nama dari daftar yang muncul (guru / tendik master data).');
        }
        if (GuruPiket::where('hari', $d['hari'])->where('nama', $resmi)->exists()) {
            return back()->with('warning', "{$resmi} sudah terdaftar di hari {$d['hari']}.");
        }

        GuruPiket::create(['hari' => $d['hari'], 'nama' => $resmi]);

        return redirect()->route('admin.piket.index')->with('status', "{$resmi} ditambahkan ke piket {$d['hari']}.");
    }

    public function destroy(GuruPiket $piket): RedirectResponse
    {
        $piket->delete();

        return redirect()->route('admin.piket.index')->with('status', "{$piket->nama} dihapus dari piket {$piket->hari}.");
    }
}

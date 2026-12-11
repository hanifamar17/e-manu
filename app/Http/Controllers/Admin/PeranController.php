<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeranController extends Controller
{
    public function index(): View
    {
        return view('admin.peran.index', [
            'items' => Role::orderByDesc('terkunci')->orderBy('nama')->get(),
            'jumlah' => \App\Models\User::selectRaw('role, count(*) n')->groupBy('role')->pluck('n', 'role'),
        ]);
    }

    public function create(): View
    {
        return view('admin.peran.form', ['item' => new Role(['izin' => []])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validasi($request);
        $role = Role::create([
            'slug' => Role::slugDari($d['nama']),
            'nama' => $d['nama'],
            'izin' => $this->izinBoleh($request, $d['izin'] ?? []),
        ]);

        return redirect()->route('admin.peran.index')->with('status', "Peran {$role->nama} dibuat.");
    }

    public function edit(Role $peran): View
    {
        return view('admin.peran.form', ['item' => $peran]);
    }

    public function update(Request $request, Role $peran): RedirectResponse
    {
        $d = $this->validasi($request);
        // admin: izin tidak dipakai (selalu penuh), hanya nama yang boleh diganti
        $izin = $peran->terkunci ? ($peran->izin ?? []) : $this->izinBoleh($request, $d['izin'] ?? [], $peran->izin ?? []);
        $peran->update(['nama' => $d['nama'], 'izin' => $izin]);

        return redirect()->route('admin.peran.index')->with('status', "Peran {$peran->nama} diperbarui.");
    }

    public function konfirmasiHapus(Role $peran): View
    {
        return view('admin.peran.hapus', ['item' => $peran, 'jumlah' => $peran->jumlahAkun()]);
    }

    public function destroy(Role $peran): RedirectResponse
    {
        if ($peran->terkunci) {
            return redirect()->route('admin.peran.index')->with('warning', 'Peran admin tidak bisa dihapus.');
        }
        if ($peran->jumlahAkun() > 0) {
            return redirect()->route('admin.peran.index')
                ->with('warning', "Peran {$peran->nama} masih dipakai {$peran->jumlahAkun()} akun. Pindahkan akunnya dulu.");
        }
        $nama = $peran->nama;
        $peran->delete();

        return redirect()->route('admin.peran.index')->with('status', "Peran {$nama} dihapus.");
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'izin' => ['nullable', 'array'],
            'izin.*' => ['string', Rule::in(Role::semuaIzin())],
        ]);
    }

    /**
     * Cegah eskalasi: non-admin hanya boleh memberi izin yang ia miliki sendiri
     * (izin yang sudah ada di peran dan tidak ia miliki tetap dipertahankan).
     */
    private function izinBoleh(Request $request, array $diminta, array $lama = []): array
    {
        $u = $request->user();
        if ($u->hasRole('admin')) {
            return array_values(array_unique($diminta));
        }
        $milik = fn ($i) => $u->bisa($i);
        $baru = array_filter($diminta, $milik);
        $dipertahankan = array_filter($lama, fn ($i) => ! $milik($i));

        return array_values(array_unique(array_merge($baru, $dipertahankan)));
    }
}

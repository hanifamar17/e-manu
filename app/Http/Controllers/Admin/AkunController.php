<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class AkunController extends Controller
{
    /** [slug => nama] dari tabel roles. Non-admin tidak boleh memberi / mengubah peran admin. */
    private function roles(): array
    {
        return Role::orderBy('nama')->pluck('nama', 'slug')->all();
    }

    /** Peran yang boleh dipilih oleh pengguna saat ini */
    private function pilihan(): array
    {
        $r = $this->roles();
        if (! auth()->user()->hasRole('admin')) {
            unset($r['admin']);
        }
        return $r;
    }

    private function tolakJikaAdmin(User $akun): void
    {
        abort_if($akun->role === 'admin' && ! auth()->user()->hasRole('admin'), 403, 'Hanya admin yang boleh mengelola akun admin.');
    }

    public function index(): View
    {
        return view('admin.akun.index', [
            'items' => User::orderBy('role')->orderBy('username')->get(),
            'roles' => $this->roles(),
        ]);
    }

    public function create(): View
    {
        return view('admin.akun.form', ['item' => new User, 'roles' => $this->pilihan(), 'petaIzin' => Role::petaIzin()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'nama' => ['required', 'string', 'max:100'],
            'role' => ['required', Rule::in(array_keys($this->pilihan()))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'izin_mode' => ['nullable', 'in:default,custom'],
            'izin' => ['nullable', 'array'],
            'izin.*' => ['string', Rule::in(Role::semuaIzin())],
        ], ['username.regex' => 'Username hanya huruf, angka, titik, strip, garis bawah (tanpa spasi).']);

        $data['username'] = strtolower($data['username']);
        $data['izin'] = $this->izinAkun($request, $data, []);
        unset($data['izin_mode']);
        User::create($data);

        return redirect()->route('admin.akun.index')
            ->with('status', "Akun {$data['username']} ({$data['role']}) berhasil dibuat..");
    }

    public function edit(User $akun): View
    {
        $this->tolakJikaAdmin($akun);
        return view('admin.akun.form', ['item' => $akun, 'roles' => $this->pilihan(), 'petaIzin' => Role::petaIzin()]);
    }

    public function update(Request $request, User $akun): RedirectResponse
    {
        $this->tolakJikaAdmin($akun);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'role' => ['required', Rule::in(array_keys($this->pilihan()))],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'izin_mode' => ['nullable', 'in:default,custom'],
            'izin' => ['nullable', 'array'],
            'izin.*' => ['string', Rule::in(Role::semuaIzin())],
        ]);

        if ($data['role'] !== $akun->role && $akun->role === 'admin' && ($akun->is($request->user()) || User::where('role', 'admin')->count() <= 1)) {
            return back()->withInput()->withErrors(['role' => 'Role admin tidak boleh diubah untuk akun sendiri / admin terakhir.']);
        }

        $data['izin'] = $this->izinAkun($request, $data, $akun->izin ?? []);
        unset($data['izin_mode']);

        if (($data['password'] ?? '') === '') {
            unset($data['password']); // kosong = password tetap
        }
        $akun->update($data);
        if (isset($data['password'])) {
            DB::table('sessions')->where('user_id', $akun->id)
                ->where('id', '!=', session()->getId())->delete();
        }

        return redirect()->route('admin.akun.index')
            ->with('status', "Akun {$akun->username} berhasil diperbarui".(isset($data['password']) ? ', password diganti.' : '.'));
    }

    public function konfirmasiHapus(User $akun): View
    {
        $this->tolakJikaAdmin($akun);
        return view('admin.akun.hapus', [
            'item' => $akun,
            'roles' => $this->roles(),
        ]);
    }

    public function destroy(Request $request, User $akun): RedirectResponse
    {
        $this->tolakJikaAdmin($akun);
        if ($akun->is($request->user())) {
            return redirect()->route('admin.akun.index')->with('warning', 'Akun yang sedang dipakai login tidak bisa dihapus.');
        }
        if ($akun->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return redirect()->route('admin.akun.index')->with('warning', 'Admin terakhir tidak bisa dihapus.');
        }

        $nama = $akun->username;
        $akun->delete();

        return redirect()->route('admin.akun.index')->with('status', "Akun {$nama} berhasil dihapus.");
    }

    /**
     * null = ikut izin bawaan peran. custom = daftar izin khusus.
     * Admin selalu penuh (tidak perlu daftar). Non-admin hanya boleh memberi izin yang ia punya;
     * izin lama yang tidak ia miliki dipertahankan.
     */
    private function izinAkun(Request $request, array $data, array $lama): ?array
    {
        if (($data['izin_mode'] ?? 'default') !== 'custom' || $data['role'] === 'admin') {
            return null;
        }
        $minta = $data['izin'] ?? [];
        $u = $request->user();
        if (! $u->hasRole('admin')) {
            $minta = array_merge(
                array_filter($minta, fn ($i) => $u->bisa($i)),
                array_filter($lama, fn ($i) => ! $u->bisa($i)),
            );
        }
        return array_values(array_unique($minta));
    }
}

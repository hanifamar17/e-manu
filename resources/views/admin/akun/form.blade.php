@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Akun' : 'Tambah Akun')

@section('content')
@php
    $inp = 'block w-full py-2.5 px-0 text-base sm:text-sm bg-transparent border-0 border-b border-[var(--line)] focus:outline-none focus:ring-0 focus:border-[var(--accent)] rounded-none text-[var(--ink)]';
    $lbl = 'eyebrow mono text-[11px] font-bold uppercase tracking-widest text-[var(--ink-soft)] mb-1 block';
@endphp
<div class="max-w-xl mx-auto px-5 py-9 sm:py-14 text-[var(--ink)]">
  <a data-lock href="{{ route('admin.akun.index') }}" class="back-form inline-flex items-center gap-2 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--ink)] cursor-pointer touch-manipulation select-none transition active:scale-95">
    <i class="ph ph-arrow-left"></i> Kembali
  </a>
  <h1 class="page-title text-2xl font-bold mt-8 mb-6">{{ $item->exists ? 'Ubah' : 'Tambah' }} Akun</h1>

  @include('partials.flash')

  <form data-lock method="POST" action="{{ $item->exists ? route('admin.akun.update', $item) : route('admin.akun.store') }}" class="space-y-6" autocomplete="off">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <div>
      <label class="{{ $lbl }}" for="username">Username</label>
      @if ($item->exists)
        <p class="mono text-sm py-2.5 m-0">{{ $item->username }}</p>
      @else
        <input class="{{ $inp }}" id="username" name="username" maxlength="50" required autocapitalize="none" value="{{ old('username') }}">
      @endif
      @error('username')<p class="text-xs text-red-600 mt-1 m-0">{{ $message }}</p>@enderror
    </div>
    <div>
      <label class="{{ $lbl }}" for="nama">Nama lengkap</label>
      <input class="{{ $inp }}" id="nama" name="nama" maxlength="100" required value="{{ old('nama', $item->nama) }}">
      @error('nama')<p class="text-xs text-red-600 mt-1 m-0">{{ $message }}</p>@enderror
    </div>
    <div>
      <label class="{{ $lbl }}" for="role">Role</label>
      <select class="{{ $inp }} cursor-pointer" id="role" name="role" required>
        @foreach ($roles as $val => $label)
          <option value="{{ $val }}" @selected(old('role', $item->role) === $val)>{{ $label }}</option>
        @endforeach
      </select>
      @error('role')<p class="text-xs text-red-600 mt-1 m-0">{{ $message }}</p>@enderror
    </div>
    @php
        $me = auth()->user();
        $mode = old('izin_mode', $item->izin === null ? 'default' : 'custom');
        $awal = old('izin', $item->izin ?? ($petaIzin[old('role', $item->role)] ?? []));
    @endphp
    <div id="blokIzin" class="space-y-4">
      <p class="{{ $lbl }}">Hak akses</p>
      <div class="flex flex-wrap gap-6 text-sm">
        <label class="flex items-center gap-2 cursor-pointer"><input type="radio" name="izin_mode" value="default" @checked($mode === 'default')> Ikuti default peran</label>
        <label class="flex items-center gap-2 cursor-pointer"><input type="radio" name="izin_mode" value="custom" @checked($mode === 'custom')> Atur sendiri</label>
      </div>
      <div id="daftarIzin" class="space-y-5">
        @foreach (config('izin') as $grup => $daftar)
          <fieldset class="border border-[var(--line)] p-4">
            <legend class="px-1 mono text-[11px] font-bold uppercase tracking-widest text-[var(--ink-soft)]">{{ $grup }}</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1">
              @foreach ($daftar as $kunci => $label)
                <label class="flex items-center gap-2 py-1.5 text-sm">
                  <input type="checkbox" name="izin[]" value="{{ $kunci }}" class="h-4 w-4" data-izin data-boleh="{{ $me->bisa($kunci) ? 1 : 0 }}" @checked(in_array($kunci, $awal, true))>
                  <span>{{ $label }} <span class="mono text-[10px] text-[var(--ink-faint)]">{{ $kunci }}</span></span>
                </label>
              @endforeach
            </div>
          </fieldset>
        @endforeach
      </div>
      <p id="infoAdmin" class="text-sm border-l-2 border-[var(--accent)] pl-3 m-0" hidden>Admin selalu punya semua hak akses.</p>
      @unless ($me->hasRole('admin'))
        <p class="text-xs text-[var(--ink-soft)] m-0">Izin yang redup tidak bisa Anda berikan karena Anda sendiri tidak memilikinya.</p>
      @endunless
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
      <div>
        <label class="{{ $lbl }}" for="password">{{ $item->exists ? 'Password baru (kosong = tetap)' : 'Password' }}</label>
        <input class="{{ $inp }}" type="password" id="password" name="password" minlength="8" autocomplete="new-password" {{ $item->exists ? '' : 'required' }}>
        @error('password')<p class="text-xs text-red-600 mt-1 m-0">{{ $message }}</p>@enderror
      </div>
      <div>
        <label class="{{ $lbl }}" for="password_confirmation">Ulangi password</label>
        <input class="{{ $inp }}" type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" {{ $item->exists ? '' : 'required' }}>
      </div>
    </div>
    <button type="submit" class="inline-block px-6 py-2.5 text-sm font-semibold bg-[var(--ink)] text-[var(--paper)] cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.97] active:bg-[var(--accent)]">Simpan</button>
  </form>
</div>
<script>
(() => {
  const peta = @json($petaIzin);
  const role = document.getElementById('role');
  const radios = document.querySelectorAll('[name=izin_mode]');
  const cbs = [...document.querySelectorAll('[data-izin]')];
  const blok = document.getElementById('daftarIzin');
  const info = document.getElementById('infoAdmin');
  const modeCustom = () => document.querySelector('[name=izin_mode]:checked')?.value === 'custom';
  const isiBawaan = () => { const d = peta[role.value] || []; cbs.forEach(c => c.checked = d.includes(c.value)); };
  const tampil = () => {
    const admin = role.value === 'admin', cust = modeCustom();
    blok.hidden = admin; info.hidden = !admin;
    radios.forEach(r => r.disabled = admin);
    cbs.forEach(c => {
      c.disabled = admin || !cust || c.dataset.boleh !== '1';
      c.closest('label').style.opacity = (cust && c.dataset.boleh !== '1') ? .5 : 1;
    });
  };
  role.addEventListener('change', () => { if (!modeCustom()) isiBawaan(); tampil(); });
  radios.forEach(r => r.addEventListener('change', () => { if (!modeCustom()) isiBawaan(); tampil(); }));
  tampil();
  // checkbox nonaktif tidak terkirim: aktifkan hanya yang boleh saat submit custom (sudah begitu)
})();
</script>
@include('partials.lock')
@endsection

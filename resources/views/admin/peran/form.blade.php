@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Peran' : 'Tambah Peran')

@section('content')
@php
    $inp = 'block w-full py-2.5 px-0 text-base sm:text-sm bg-transparent border-0 border-b border-[var(--line)] focus:outline-none focus:ring-0 focus:border-[var(--accent)] rounded-none text-[var(--ink)]';
    $lbl = 'eyebrow mono text-[11px] font-bold uppercase tracking-widest text-[var(--ink-soft)] mb-1 block';
    $dipilih = old('izin', $item->izin ?? []);
    $me = auth()->user();
@endphp
<div class="max-w-3xl mx-auto px-5 py-9 sm:py-14 text-[var(--ink)]">
  <a data-lock href="{{ route('admin.peran.index') }}" class="back-form inline-flex items-center gap-2 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--ink)] cursor-pointer touch-manipulation select-none transition active:scale-95">
    <i class="ph ph-arrow-left"></i> Kembali
  </a>
  <h1 class="page-title text-2xl font-bold mt-6 mb-6">{{ $item->exists ? 'Ubah' : 'Tambah' }} Peran</h1>

  @include('partials.flash')

  <form data-lock method="POST" action="{{ $item->exists ? route('admin.peran.update', $item) : route('admin.peran.store') }}" class="space-y-8" autocomplete="off">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    <div>
      <label class="{{ $lbl }}" for="nama">Nama peran</label>
      <input class="{{ $inp }}" id="nama" name="nama" maxlength="100" required value="{{ old('nama', $item->nama) }}">
      @error('nama')<p class="text-xs text-red-600 mt-1 m-0">{{ $message }}</p>@enderror
      @if ($item->exists)<p class="mono text-[11px] text-[var(--ink-faint)] mt-1 m-0">Kode: {{ $item->slug }} (tetap, tidak ikut berubah)</p>@endif
    </div>

    @if ($item->terkunci)
      <p class="text-sm border-l-2 border-[var(--accent)] pl-3 m-0">Peran admin selalu punya semua hak akses. Hanya namanya yang bisa diganti.</p>
    @else
      <div>
        <p class="{{ $lbl }}">Hak akses</p>
        <div class="flex gap-4 mb-3 text-xs">
          <button type="button" class="underline cursor-pointer" data-semua="1">Pilih semua</button>
          <button type="button" class="underline cursor-pointer" data-semua="0">Kosongkan</button>
        </div>
        <div class="space-y-5">
          @foreach (config('izin') as $grup => $daftar)
            <fieldset class="border border-[var(--line)] p-4">
              <legend class="px-1 mono text-[11px] font-bold uppercase tracking-widest text-[var(--ink-soft)]">{{ $grup }}</legend>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1">
                @foreach ($daftar as $kunci => $label)
                  @php $boleh = $me->bisa($kunci); @endphp
                  <label class="flex items-center gap-2 py-1.5 text-sm {{ $boleh ? 'cursor-pointer' : 'opacity-50' }}">
                    <input type="checkbox" name="izin[]" value="{{ $kunci }}" class="h-4 w-4" data-izin
                      @checked(in_array($kunci, $dipilih, true)) @disabled(! $boleh)>
                    <span>{{ $label }} <span class="mono text-[10px] text-[var(--ink-faint)]">{{ $kunci }}</span></span>
                  </label>
                @endforeach
              </div>
            </fieldset>
          @endforeach
        </div>
        @error('izin.*')<p class="text-xs text-red-600 mt-1 m-0">{{ $message }}</p>@enderror
        @unless ($me->hasRole('admin'))
          <p class="text-xs text-[var(--ink-soft)] mt-3 m-0">Izin yang redup tidak bisa Anda berikan karena Anda sendiri tidak memilikinya.</p>
        @endunless
      </div>
    @endif

    <div class="flex items-center gap-4">
      <button type="submit" class="inline-block px-6 py-2.5 text-sm font-semibold bg-[var(--ink)] text-[var(--paper)] cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.97]">Simpan</button>
      <a data-lock href="{{ route('admin.peran.index') }}" class="text-sm underline">Batal</a>
    </div>
  </form>
</div>
<script>
document.querySelectorAll('[data-semua]').forEach(b => b.addEventListener('click', () => {
  document.querySelectorAll('[data-izin]:not(:disabled)').forEach(c => c.checked = b.dataset.semua === '1');
}));
</script>
@include('partials.lock')
@endsection

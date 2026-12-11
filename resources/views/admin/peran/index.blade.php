@extends('layouts.app')
@section('title', 'Admin: Peran & Hak Akses')

@section('content')
<div class="max-w-5xl mx-auto px-5 py-9 sm:py-14 text-[var(--ink)]">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <h1 class="page-title text-2xl font-bold m-0">Peran &amp; Hak Akses</h1>
    @can('peran.tambah')
      <a data-lock href="{{ route('admin.peran.create') }}"
         class="px-4 py-2.5 text-sm font-semibold bg-[var(--ink)] text-[var(--paper)] cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.97] no-underline">
        + Tambah Peran
      </a>
    @endcan
  </div>

  @include('partials.flash')

  <div class="overflow-x-auto">
    <table class="w-full text-sm whitespace-nowrap">
      <thead>
        <tr>
          <th class="text-left py-2 eyebrow pr-6">Peran</th>
          <th class="text-left py-2 eyebrow pr-6">Izin</th>
          <th class="text-left py-2 eyebrow pr-6">Akun</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($items as $r)
          <tr style="border-top:1px solid var(--line)">
            <td class="py-3 pr-6">
              <div class="font-semibold">{{ $r->nama }}</div>
              <div class="mono text-[11px] text-[var(--ink-soft)]">{{ $r->slug }}</div>
            </td>
            <td class="py-3 pr-6 font-semibold">{{ $r->terkunci ? 'Semua' : count($r->izin ?? []) }}</td>
            <td class="py-3 pr-6 font-semibold">{{ $jumlah[$r->slug] ?? 0 }}</td>
            <td class="py-3 text-right">
              @can('peran.ubah')
                <a data-lock class="inline-block py-2 px-1 underline text-xs mr-2 cursor-pointer touch-manipulation select-none transition hover:opacity-70 active:scale-95" href="{{ route('admin.peran.edit', $r) }}">{{ $r->terkunci ? 'Ganti nama' : 'Ubah' }}</a>
              @endcan
              @if (! $r->terkunci)
                @can('peran.hapus')
                  <a data-lock class="inline-block py-2 px-1 text-xs text-red-600 cursor-pointer touch-manipulation select-none transition hover:underline active:scale-95" href="{{ route('admin.peran.hapus', $r) }}">Hapus</a>
                @endcan
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@include('partials.lock')
@endsection

@extends('layouts.app')
@section('title', 'Admin: Akun Pengguna')

@section('content')
<div class="max-w-5xl mx-auto px-5 py-9 sm:py-14 text-[var(--ink)]">
  <a data-lock href="{{ route('admin.home') }}" class="back-link inline-flex items-center gap-2 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--ink)] cursor-pointer touch-manipulation select-none transition active:scale-95">
    <i class="ph ph-arrow-left"></i> Dashboard Admin
  </a>
  <div class="flex flex-wrap items-center justify-between gap-3 mt-8 mb-6">
    <h1 class="page-title text-2xl font-bold m-0">Akun Pengguna</h1>
    @can('akun.tambah')
    <a data-lock href="{{ route('admin.akun.create') }}"
       class="px-4 py-2.5 text-sm font-semibold bg-[var(--ink)] text-[var(--paper)] cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.97] no-underline">
      + Tambah Akun
    </a>
    @endcan
  </div>

  @include('partials.flash')

  <div class="overflow-x-auto">
    <table class="w-full text-sm whitespace-nowrap">
      <thead>
        <tr>
          <th class="text-left py-2 eyebrow pr-6">Akun</th>
          <th class="text-left py-2 eyebrow pr-6 hidden sm:table-cell">Peran</th>
          <th class="text-left py-2 eyebrow pr-6">Hak akses</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($items as $u)
          <tr style="border-top:1px solid var(--line)">
            <td class="py-3 pr-6">
              <div class="font-semibold">{{ $u->nama }}</div>
              <div class="mono text-[11px] text-[var(--ink-soft)]">{{ $u->username }}</div>
              <div class="text-[12px] text-[var(--ink-soft)] sm:hidden">{{ $roles[$u->role] ?? $u->role }}</div>
            </td>
            <td class="py-3 pr-6 hidden sm:table-cell">{{ $roles[$u->role] ?? $u->role }}</td>
            <td class="py-3 pr-6">
              @if ($u->role === 'admin')
                <div class="font-semibold">Penuh</div>
              @elseif ($u->izin === null)
                <div class="font-semibold">Default</div>
                <div class="mono text-[10px] font-bold uppercase tracking-wider text-[var(--ink-soft)]">{{ count(\App\Models\Role::petaIzin()[$u->role] ?? []) }} izin</div>
              @else
                <div class="font-semibold">Khusus</div>
                <div class="mono text-[10px] font-bold uppercase tracking-wider text-[var(--accent)]">{{ count($u->izin) }} izin</div>
              @endif
            </td>
            <td class="py-3 text-right">
              @if ($u->role !== 'admin' || auth()->user()->hasRole('admin'))
                @can('akun.ubah')
                  <a data-lock class="inline-block py-2 px-1 underline text-xs mr-2 cursor-pointer touch-manipulation select-none transition hover:opacity-70 active:scale-95" href="{{ route('admin.akun.edit', $u) }}">Ubah</a>
                @endcan
                @unless ($u->is(auth()->user()))
                  @can('akun.hapus')
                    <a data-lock class="inline-block py-2 px-1 text-xs text-red-600 cursor-pointer touch-manipulation select-none transition hover:underline active:scale-95" href="{{ route('admin.akun.hapus', $u) }}">Hapus</a>
                  @endcan
                @endunless
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="py-10 text-center text-[var(--ink-faint)]">Belum ada akun.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

</div>
@include('partials.lock')
@endsection

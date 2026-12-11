@extends('layouts.app')
@section('title', 'Admin: Dashboard')

@section('content')
<div class="max-w-5xl mx-auto px-5 py-9 sm:py-14 text-[var(--ink)]">
  <h1 class="page-title text-2xl font-bold mt-2 mb-6">Dashboard Admin</h1>

  @include('partials.flash')

  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-10">
    @foreach ($stat as $label => $n)
      <div class="card-outline p-4 border border-[var(--line)]">
        <p class="eyebrow mono text-[11px] font-bold uppercase tracking-widest text-[var(--ink-soft)] m-0">{{ $label }}</p>
        <p class="text-3xl font-bold m-0 mt-1">{{ $n }}</p>
      </div>
    @endforeach
  </div>

  @can('booking.lihat')
  <div class="flex items-baseline justify-between mb-3">
    <p class="eyebrow mono text-[11px] font-bold uppercase tracking-widest text-[var(--ink-soft)] m-0">Pengajuan menunggu</p>
    <a data-lock href="{{ route('admin.booking.index') }}"
       class="underline text-xs cursor-pointer touch-manipulation select-none transition hover:text-[var(--ink)] active:scale-95">
      Lihat semua
    </a>
  </div>
  <div class="space-y-2">
    @forelse ($pending as $b)
      <div class="card-outline p-3 border border-[var(--line)] flex flex-wrap justify-between gap-2 text-sm">
        <span class="font-semibold">{{ $b->nama_kegiatan }} <span class="mono text-[11px] text-[var(--ink-soft)] font-normal">&middot; {{ $b->nama_pemesan }}</span></span>
        <span class="mono text-[11px]">{{ $b->tanggal->translatedFormat('D, j M Y') }} &middot; {{ $b->jam }}</span>
      </div>
    @empty
      <div class="card-outline py-8 text-center mono text-[11px] font-bold uppercase tracking-widest text-[var(--ink-faint)]">— KOSONG —</div>
    @endforelse
  </div>
  @endcan
</div>

@include('partials.lock')
@endsection
@extends('layouts.app')
@section('title', 'Hapus Peran')

@section('content')
<div class="max-w-xl mx-auto px-5 py-9 sm:py-14 text-[var(--ink)]">
  <a data-lock href="{{ route('admin.peran.index') }}" class="back-form inline-flex items-center gap-2 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--ink)] cursor-pointer touch-manipulation select-none transition active:scale-95">
    <i class="ph ph-arrow-left"></i> Kembali
  </a>
  <h1 class="page-title text-2xl font-bold mt-6 mb-6">Hapus peran?</h1>

  <div class="card-outline p-4 border border-[var(--line)] mb-6">
    <p class="font-bold text-[15px] m-0">{{ $item->nama }}</p>
    <p class="mono text-[11px] text-[var(--ink-soft)] m-0 mt-1">{{ $item->slug }} &middot; {{ count($item->izin ?? []) }} izin</p>
    @if ($jumlah > 0)
      <p class="text-sm m-0 mt-3 text-red-600">Masih dipakai {{ $jumlah }} akun. Pindahkan akun tersebut ke peran lain dulu, baru peran ini bisa dihapus.</p>
    @else
      <p class="text-sm m-0 mt-3">Tindakan ini tidak bisa dibatalkan.</p>
    @endif
  </div>

  <div class="flex items-center gap-4">
    @if ($jumlah === 0)
      <form data-lock method="POST" action="{{ route('admin.peran.destroy', $item) }}">
        @csrf @method('DELETE')
        <button type="submit" class="inline-block px-6 py-2.5 text-sm font-semibold bg-red-600 text-white cursor-pointer touch-manipulation select-none transition hover:bg-red-700 active:scale-[0.97]">Ya, hapus peran</button>
      </form>
    @endif
    <a data-lock href="{{ route('admin.peran.index') }}" class="text-sm underline">{{ $jumlah === 0 ? 'Batal' : 'Kembali' }}</a>
  </div>
</div>
@include('partials.lock')
@endsection

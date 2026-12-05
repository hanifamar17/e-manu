@extends('layouts.app')
@section('title', 'Riwayat Peminjaman Aset')

@section('content')
<div class="max-w-5xl mx-auto px-5 pt-12 pb-20 bg-[#faf8f5] text-[#1f1c19]">
  <a href="{{ route('peminjaman.landing') }}" class="text-sm font-semibold text-[#6b6459] hover:text-[#1f1c19]">&larr; Kembali</a>
  <h1 class="text-2xl font-bold tracking-tight mt-8">Riwayat Peminjaman Aset</h1>
  <p class="text-sm text-[#6b6459] mt-2 mb-10">Daftar log aktivitas dan dokumen peminjaman aset.</p>

  <form id="formCari" method="GET" autocomplete="off" class="w-full max-w-sm mb-2">
    <input id="q" type="text" name="q" value="{{ $q }}" maxlength="100" enterkeyhint="search"
           placeholder="Cari nama atau nomor surat..."
           class="block py-2.5 w-full text-sm bg-transparent border-0 border-b border-[#e6e0d6] focus:outline-none focus:border-[#a8501f]">
  </form>

  <div id="hasil" class="transition-opacity">
    <p class="text-xs text-[var(--ink-faint)] m-0 mb-6 min-h-[1rem]">{{ $q !== '' ? 'Ditemukan '.$rows->total().' data' : '' }}</p>

    @if ($rows->isEmpty())
      <div class="py-10 text-center text-[var(--ink-faint)]">Tidak ada data ditemukan.</div>
    @else
  <div class="overflow-x-auto border-t border-[#e6e0d6]">
    <table class="w-full text-left text-sm whitespace-nowrap">
      <thead>
        <tr class="border-b border-[#e6e0d6] text-[11px] font-semibold text-[#a49b8c] uppercase tracking-wider">
          <th class="py-2 pr-6">Peminjam & Surat</th>
          <th class="py-2 pr-6 hidden sm:table-cell">Periode Pinjam</th>
          <th class="py-2 pr-6">Pengembalian</th>
          <th class="py-2 pr-6">Status Surat</th>
          <th class="py-2 text-right">Dokumen</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $r)
          <tr class="border-b border-[#e6e0d6] hover:bg-[#f3f0ea]">
            <td class="py-2 pr-6">
              <div class="text-[14px] font-semibold">{{ $r->nama }}</div>
              <div class="text-[12px] text-[#a49b8c] mt-0.5">Ref: {{ $r->nomor_surat }}</div>
            </td>
            <td class="py-2 pr-6 text-[13px] text-[#6b6459] hidden sm:table-cell">
              <div>{{ $r->tgl_pinjam->format('d-m-Y') }}</div>
              <div class="text-[12px] text-[#a49b8c]">s/d {{ $r->tgl_kembali->format('d-m-Y') }}</div>
            </td>
            <td class="py-2 pr-6">
              @if ($r->sudah_kembali)
                <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Kembali</span>
              @else
                <span class="px-2 py-0.5 bg-amber-100 text-amber-700 text-[10px] font-bold uppercase tracking-wider">Dipinjam</span>
              @endif
            </td>
            <td class="py-2 pr-6">
              @if ($r->internal)
                <span class="px-2 py-0.5 bg-sky-100 text-sky-700 text-[10px] font-bold uppercase tracking-wider">Internal</span>
              @elseif ($r->pdf_path)
                <span class="px-2 py-0.5 bg-[#e6e0d6] text-[10px] font-bold uppercase tracking-wider">Sudah Generate</span>
              @else
                <span class="px-2 py-0.5 bg-[#f3f0ea] text-[#a49b8c] border border-[#e6e0d6] text-[10px] font-bold uppercase tracking-wider">Belum Generate</span>
              @endif
            </td>
            <td class="py-2 text-right">
              <div class="flex items-center justify-end gap-4 text-[11px] font-bold uppercase tracking-wide">
                <a href="{{ route('peminjaman.ringkasan', $r) }}" class="text-[#a8501f] hover:underline">{{ $r->internal ? 'Bukti' : 'Ringkasan' }}</a>
                @if ($r->internal)
                @elseif ($r->pdf_path)
                  <a href="{{ route('peminjaman.preview', $r) }}" target="_blank" class="text-[#a8501f] hover:underline">PDF</a>
                @else
                  <span class="text-[#a49b8c] cursor-not-allowed">PDF</span>
                @endif
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
    <div class="flex items-center justify-between gap-3 mt-6">
      <span class="mono text-[11px] text-[var(--ink-soft)]">Hal {{ $rows->currentPage() }}/{{ $rows->lastPage() }}</span>
      <div class="flex gap-4 text-[11px] font-bold uppercase tracking-widest">
        @if ($rows->onFirstPage())
          <span class="py-2 text-[var(--ink-faint)]">&larr; Prev</span>
        @else
          <a href="{{ $rows->previousPageUrl() }}" class="py-2 cursor-pointer touch-manipulation active:scale-95 hover:text-[var(--accent)]">&larr; Prev</a>
        @endif
        @if ($rows->hasMorePages())
          <a href="{{ $rows->nextPageUrl() }}" class="py-2 cursor-pointer touch-manipulation active:scale-95 hover:text-[var(--accent)]">Next &rarr;</a>
        @else
          <span class="py-2 text-[var(--ink-faint)]">Next &rarr;</span>
        @endif
      </div>
    </div>
    @endif
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('formCari'), q = document.getElementById('q');
  let timer, ctrl;

  const muat = async () => {
    ctrl?.abort(); ctrl = new AbortController();
    const p = new URLSearchParams(new FormData(form));
    for (const [k, v] of [...p]) if (!v) p.delete(k);
    const url = new URL(location.pathname + (p.toString() ? '?' + p : ''), location.origin);
    document.getElementById('hasil').classList.add('opacity-60');
    try {
      const r = await fetch(url, { signal: ctrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!r.ok) throw new Error(r.status);
      const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
      document.getElementById('hasil').replaceWith(doc.getElementById('hasil'));
      history.replaceState(null, '', url);
    } catch (e) {
      if (e.name !== 'AbortError') form.submit();
    }
  };

  q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(muat, 300); });
  form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); muat(); });
});
</script>
@endsection

@extends('layouts.app')
@section('title', $p->internal ? 'Bukti Peminjaman Aset' : 'Ringkasan Peminjaman Aset')

@section('content')
<style>@media print { nav, footer, .print\:hidden { display: none !important; } }</style>
@php
  $lbl = 'block text-[11px] font-bold text-[#a49b8c] uppercase tracking-wider mb-1';
@endphp
<div class="max-w-2xl mx-auto px-5 py-9 sm:py-14 text-[#1f1c19]">
  @auth
    <a href="{{ route('peminjaman.riwayat') }}" class="text-sm font-semibold text-[#6b6459] hover:text-[#1f1c19]">&larr; Kembali</a>
  @endauth

  <div class="mb-10 mt-8">
    <h1 class="text-2xl font-bold tracking-tight mb-2">{{ $p->internal ? 'Bukti Peminjaman' : 'Ringkasan Peminjaman' }}</h1>
    <p class="text-sm text-[#6b6459]">{{ $p->internal ? 'Kode' : 'No. Surat' }}: <span class="font-mono font-bold bg-[#e6e0d6]/50 px-1.5 py-0.5">{{ $p->nomor_surat }}</span></p>
  </div>

  <div class="space-y-8">
    <div class="grid grid-cols-2 gap-x-6 gap-y-6">
      <div><span class="{{ $lbl }}">Nama Peminjam</span><p class="text-[14px] font-semibold">{{ $p->nama }}</p></div>
      <div><span class="{{ $lbl }}">{{ $p->internal ? 'Unit / Jabatan' : 'Pekerjaan' }}</span><p class="text-[14px]">{{ $p->pekerjaan }}</p></div>
      <div><span class="{{ $lbl }}">No. Telepon</span><p class="text-[14px] font-mono">{{ $p->telepon }}</p></div>
      @unless ($p->internal)
      <div><span class="{{ $lbl }}">No. Identitas</span><p class="text-[14px] font-mono">{{ $noIdentitas }}</p></div>
      <div><span class="{{ $lbl }}">Jaminan</span>
        <p class="text-[14px]">
          {{ collect([$p->jaminan_identitas ? 'Identitas asli (' . $p->jenis_identitas_jaminan . ')' : null, $p->jaminan_surat ? 'Surat jaminan' : null])->filter()->implode(' + ') }}
        </p></div>
      @else
      <div><span class="{{ $lbl }}">Petugas</span><p class="text-[14px]">{{ $p->nama_petugas }}</p></div>
      @endunless
      <div><span class="{{ $lbl }}">Periode</span><p class="text-[14px] font-semibold">{{ $p->tgl_pinjam->format('d-m-Y') }} s/d {{ $p->tgl_kembali->format('d-m-Y') }}</p></div>
    </div>

    <div class="border-t border-[#e6e0d6] pt-6 space-y-6">
      <div><span class="{{ $lbl }}">Lokasi Penggunaan</span><p class="text-[14px]">{{ $p->lokasi_penggunaan }}</p></div>
      @unless ($p->internal)
      <div><span class="{{ $lbl }}">Alamat Lengkap</span><p class="text-[14px] leading-relaxed">{{ $p->alamat }}</p></div>
      @endunless
      <div><span class="{{ $lbl }}">Tujuan</span><p class="text-[14px] italic text-[#6b6459]">"{{ $p->tujuan }}"</p></div>
    </div>

    <div class="pt-6 border-t border-[#e6e0d6]">
      <h3 class="{{ $lbl }} mb-4">Daftar Barang</h3>
      <table class="w-full text-left text-[14px]">
        <tbody class="divide-y divide-[#e6e0d6]">
          @foreach ($p->items as $i)
            <tr>
              <td class="py-2.5 pr-3 text-[#a49b8c] font-mono">{{ $i->no }}</td>
              <td class="py-2.5 pr-3 font-semibold">{{ $i->nama_barang }}</td>
              <td class="py-2.5 pr-3 text-[#6b6459]">{{ $i->merk ?: '-' }}</td>
              <td class="py-2.5 pr-3 font-medium">{{ $i->jumlah }}</td>
              <td class="py-2.5"><span class="text-xs px-2 py-0.5 bg-[#f3f0ea] border border-[#e6e0d6]">{{ $i->kondisi }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-12 pt-8 border-t border-[#e6e0d6] print:hidden">
    @if ($p->internal)
      <p class="text-sm text-[#6b6459] mb-4">Simpan bukti ini. Tunjukkan kode saat pengembalian.</p>
      <button type="button" onclick="window.print()" class="w-full py-3.5 bg-[var(--ink)] text-[var(--paper)] text-[13px] font-semibold cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.98]">Cetak / Simpan Bukti</button>
    @elseif ($p->pdf_path)
      <div class="bg-[#f3f0ea] p-5 border border-[#e6e0d6]">
        <p class="text-sm font-medium mb-4">Dokumen peminjaman sudah tersedia.</p>
        <a href="{{ route('peminjaman.preview', $p) }}" target="_blank" rel="noopener"
           onclick="if (this.dataset.busy) return false; this.dataset.busy = 1; setTimeout(() => delete this.dataset.busy, 1500);"
           class="block w-full text-center bg-[var(--ink)] text-[var(--paper)] text-[13px] font-semibold py-3.5 cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.98] active:bg-[var(--accent)]">Lihat PDF</a>
      </div>
    @elseif (! $p->nama_petugas && ! auth()->user()?->can('aset.petugas'))
      <p class="text-sm border border-[#e6e0d6] p-4">Menunggu admin mengisi petugas. Setelah diisi, buka lagi halaman ini untuk membuat PDF. Simpan tautannya.</p>
    @elseif (! $p->nama_petugas)
      <p class="text-sm text-[#6b6459] mb-2">Isi petugas yang menyerahkan barang.</p>
    @else
      <form id="generateForm" class="space-y-4">
        @csrf
        <label class="flex items-start gap-3 cursor-pointer touch-manipulation">
          <input type="checkbox" id="setuju" name="setuju" value="1" class="mt-1 w-4 h-4 cursor-pointer accent-[var(--ink)]">
          <span class="text-sm text-[#6b6459]">Saya memastikan seluruh data di atas valid dan benar.</span>
        </label>
        <button type="submit" id="btnGenerate" disabled
                class="w-full px-5 py-3.5 bg-[var(--ink)] text-[var(--paper)] text-[13px] font-semibold cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.98] active:bg-[var(--accent)] disabled:bg-[var(--line)] disabled:text-[var(--ink-faint)] disabled:cursor-not-allowed disabled:active:scale-100">
          Generate Dokumen PDF
        </button>
        <div id="status" class="hidden text-xs font-medium p-3 border"></div>
      </form>
    @endif

    @if (! $p->internal && ! $p->pdf_path && auth()->user()?->can('aset.petugas'))
      @include('partials.flash')
      <form method="POST" action="{{ route('peminjaman.petugas', $p) }}" class="space-y-4 mt-6">
        @csrf
        @if ($p->nama_petugas)<p class="text-sm">Petugas: <b>{{ $p->nama_petugas }}</b></p>@endif
        @include('peminjaman_aset.orang', ['name' => 'petugas_ref', 'label' => $p->nama_petugas ? 'Ganti petugas' : 'Nama petugas', 'tipe' => 'petugas'])
        <button type="submit" class="px-5 py-2.5 text-sm font-semibold bg-[var(--ink)] text-[var(--paper)] cursor-pointer touch-manipulation active:scale-[0.98]">Simpan Petugas</button>
      </form>
    @endif
  </div>
</div>

@unless ($p->internal || $p->pdf_path || ! $p->nama_petugas)

<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('generateForm'), cb = document.getElementById('setuju'),
        btn = document.getElementById('btnGenerate');
  
  const show = (m, ok) => emanuNotify(m, ok);
  
  let busy = false;   // blokir tap kedua walau DOM belum sempat ter-disable
  cb.addEventListener('change', () => { if (!busy) btn.disabled = !cb.checked; });
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (busy || !cb.checked) return;
    const fd = new FormData(form);   // ambil SEBELUM checkbox di-disable (kontrol disabled tidak ikut terkirim)
    busy = true; cb.disabled = true; btn.disabled = true; btn.setAttribute('aria-busy', 'true');
    btn.innerHTML = '<i class="ph ph-spinner animate-spin"></i> Memproses berkas PDF...';
    try {
      const res = await fetch(@json(route('peminjaman.generate', $p)), { method: 'POST', headers: { Accept: 'application/json' }, body: fd });
      const out = await res.json();
      if (res.ok && out.success) { show(out.message, true); setTimeout(() => location.reload(), 800); return; }
      show(out.message || 'Gagal membuat PDF.', false);
    } catch (err) { show('Gangguan jaringan, coba lagi.', false); }
    busy = false; cb.disabled = false; btn.disabled = !cb.checked; btn.removeAttribute('aria-busy'); btn.textContent = 'Generate Dokumen PDF';
  });
});
</script>
@endunless
@endsection
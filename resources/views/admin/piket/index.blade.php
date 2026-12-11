@extends('layouts.app')
@section('title', 'Admin: Guru Piket')

@section('content')
<div class="max-w-5xl mx-auto px-5 py-9 sm:py-14 text-[var(--ink)]">
  <div class="mb-6">
    <h1 class="page-title text-2xl font-bold m-0">Guru Piket</h1>
    <p class="text-sm text-[var(--ink-soft)] mt-1 mb-0">Nama guru &amp; tendik diambil dari master data (ketik minimal 3 huruf, lalu pilih dari daftar). Tampil di halaman Jadwal Pelajaran.</p>
  </div>

  @include('partials.flash')

  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead>
        <tr>
          <th class="text-left py-2 eyebrow pr-6">Hari</th>
          <th class="text-left py-2 eyebrow pr-6">Guru piket</th>
          @can('piket.ubah')<th></th>@endcan
        </tr>
      </thead>
      <tbody>
        @foreach ($hari as $h)
          <tr style="border-top:1px solid var(--line)">
            <td class="py-3 pr-6 align-top font-semibold">{{ ucfirst(strtolower($h)) }}</td>
            <td class="py-3 pr-6 align-top">
              @forelse ($piket->get($h, collect()) as $g)
                <div class="flex items-center justify-between gap-3 py-1">
                  <span>{{ $g->nama }}</span>
                  @can('piket.ubah')
                    <form data-lock method="POST" action="{{ route('admin.piket.destroy', $g) }}">
                      @csrf @method('DELETE')
                      <button type="submit" class="inline-block py-1 px-1 text-xs text-red-600 cursor-pointer touch-manipulation select-none transition hover:underline active:scale-95">Hapus</button>
                    </form>
                  @endcan
                </div>
              @empty
                <span class="text-[var(--ink-faint)]">&mdash;</span>
              @endforelse
            </td>
            @can('piket.ubah')
              <td class="py-3 align-top" style="min-width:16rem">
                <form data-lock method="POST" action="{{ route('admin.piket.store') }}" class="flex items-end gap-2" autocomplete="off" data-piket>
                  @csrf
                  <input type="hidden" name="hari" value="{{ $h }}">
                  <div class="relative w-full">
                    <input type="text" name="nama" required maxlength="150" placeholder="Ketik min. 3 huruf" aria-label="Guru piket {{ $h }}" data-cari
                      class="block w-full py-2 px-0 text-base sm:text-sm bg-transparent border-0 border-b border-[var(--line)] focus:outline-none focus:ring-0 focus:border-[var(--accent)] rounded-none text-[var(--ink)]">
                    <ul data-hasil hidden class="absolute left-0 right-0 z-20 m-0 p-0 list-none bg-white border border-[var(--line)] max-h-60 overflow-y-auto" style="top:100%"></ul>
                  </div>
                  <button type="submit" class="px-3 py-2 text-xs font-semibold bg-white border border-[var(--line)] cursor-pointer touch-manipulation select-none transition hover:bg-[var(--ink)] hover:text-[var(--paper)] hover:border-[var(--ink)] active:scale-[0.97]">Tambah</button>
                </form>
              </td>
            @endcan
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
<script>
(() => {
  const url = @json(route('admin.piket.cari'));
  document.querySelectorAll('[data-piket]').forEach(form => {
    const inp = form.querySelector('[data-cari]'), list = form.querySelector('[data-hasil]');
    let t, n = 0, dipilih = false;
    const tutup = () => { list.hidden = true; list.innerHTML = ''; };
    const pilih = nama => { inp.value = nama; dipilih = true; tutup(); };
    inp.addEventListener('input', () => {
      dipilih = false; clearTimeout(t);
      const q = inp.value.trim();
      if (q.length < 3) return tutup();
      t = setTimeout(async () => {
        const id = ++n;
        try {
          const r = await fetch(url + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } });
          const j = await r.json();
          if (id !== n) return;
          list.innerHTML = '';
          if (!j.items.length) {
            const li = document.createElement('li');
            li.className = 'px-3 py-2 text-xs text-[var(--ink-soft)]';
            li.textContent = j.message || 'Tidak ditemukan';
            list.append(li);
          }
          j.items.forEach(o => {
            const li = document.createElement('li');
            li.tabIndex = 0;
            li.className = 'px-3 py-2 text-sm cursor-pointer hover:bg-[var(--accent-soft)] flex justify-between gap-3';
            const a = document.createElement('span'); a.textContent = o.nama;
            const b = document.createElement('span'); b.className = 'mono text-[10px] uppercase text-[var(--ink-soft)]'; b.textContent = o.peran;
            li.append(a, b);
            li.addEventListener('mousedown', e => { e.preventDefault(); pilih(o.nama); });
            li.addEventListener('keydown', e => { if (e.key === 'Enter') pilih(o.nama); });
            list.append(li);
          });
          // position:fixed supaya tidak terpotong wadah overflow tabel (baris terbawah)
          const r2 = inp.getBoundingClientRect();
          Object.assign(list.style, { position: 'fixed', left: r2.left + 'px', top: r2.bottom + 'px', width: r2.width + 'px', right: 'auto' });
          list.hidden = false;
        } catch (e) { tutup(); }
      }, 300);
    });
    addEventListener('scroll', tutup, true); addEventListener('resize', tutup);
    inp.addEventListener('blur', () => setTimeout(tutup, 150));
    form.addEventListener('submit', e => { if (!dipilih) { e.preventDefault(); e.stopImmediatePropagation(); inp.focus(); inp.setCustomValidity('Pilih nama dari daftar'); inp.reportValidity(); inp.setCustomValidity(''); } }, true);
  });
})();
</script>
@include('partials.lock')
@endsection

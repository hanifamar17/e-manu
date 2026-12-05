{{-- Autocomplete orang dari master data. Param: name, label, tipe (peminjam|petugas) --}}
<div class="relative" data-orang="{{ $tipe }}">
  <label class="eyebrow mono text-[11px] font-bold uppercase tracking-widest text-[var(--ink-soft)] mb-1 block">{{ $label }}</label>
  <input type="text" data-cari autocomplete="off" placeholder="Ketik minimal 3 huruf, lalu pilih"
         class="block w-full py-2.5 px-0 text-base sm:text-sm bg-transparent border-0 border-b border-[var(--line)] focus:outline-none focus:border-[var(--accent)] rounded-none text-[var(--ink)]">
  <input type="hidden" name="{{ $name }}" data-ref>
  <div data-list hidden style="position:absolute;z-index:30;left:0;right:0;max-height:16rem;overflow-y:auto;background:var(--paper);border:1px solid var(--line)"></div>
</div>
@once
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-orang]').forEach(box => {
    const q = box.querySelector('[data-cari]'), ref = box.querySelector('[data-ref]'), list = box.querySelector('[data-list]');
    let timer, ctrl;
    const info = t => { list.textContent = ''; const d = document.createElement('div'); d.textContent = t; d.style.padding = '.75rem'; d.style.fontSize = '.8rem'; list.append(d); list.hidden = false; };
    q.addEventListener('input', () => {
      ref.value = '';   // teks berubah = pilihan batal
      clearTimeout(timer); ctrl?.abort(); list.hidden = true;
      if (q.value.trim().length < 3) return;
      timer = setTimeout(async () => {
        ctrl = new AbortController();
        try {
          const r = await fetch(@json(route('peminjaman.orang')) + '?' + new URLSearchParams({ q: q.value.trim(), tipe: box.dataset.orang }), { signal: ctrl.signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
          const out = await r.json();
          if (!r.ok) return info(out.message || 'Gagal mencari.');
          if (!out.items.length) return info('Nama tidak ada di master data.');
          list.textContent = '';
          out.items.forEach(o => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'block w-full text-left p-3 text-sm cursor-pointer touch-manipulation';
            b.style.borderBottom = '1px solid var(--line)';
            b.textContent = o.nama + ' · ' + o.peran;
            b.onclick = () => { q.value = o.nama + ' · ' + o.peran; ref.value = o.ref; list.hidden = true; };
            list.append(b);
          });
          list.hidden = false;
        } catch (e) { if (e.name !== 'AbortError') info('Gagal terhubung.'); }
      }, 300);
    });
    document.addEventListener('click', e => { if (!box.contains(e.target)) list.hidden = true; });
  });
});
</script>
@endonce

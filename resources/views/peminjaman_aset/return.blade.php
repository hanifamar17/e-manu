@extends('layouts.app')
@section('title', 'Pengembalian Aset')

@section('content')
@php $lbl = 'block text-[11px] font-bold text-zinc-400 uppercase'; @endphp
<div class="max-w-2xl mx-auto px-5 py-9 sm:py-14 text-[#1f1c19]">
  @csrf
  <a href="{{ route('peminjaman.landing') }}" class="text-sm font-semibold text-[#6b6459] hover:text-[#1f1c19]">&larr; Kembali</a>
  <h1 class="text-2xl font-bold tracking-tight mt-8">Pengembalian Barang</h1>
  <p class="text-sm text-[#6b6459] mt-2 mb-10">Masukkan no. surat / kode peminjaman pada form di bawah.</p>

  <div class="mb-8">
    <label class="{{ $lbl }} mb-1">No. Surat / Kode Peminjaman</label>
    <input id="loanCode" type="text" placeholder="001/PA/MANU/IX/2026" autocomplete="off"
           class="block py-2.5 w-full text-[15px] font-semibold border-b border-zinc-200 focus:outline-none focus:border-zinc-900 uppercase font-mono bg-transparent">
    <p id="notFound" class="hidden text-xs text-rose-600 mt-2">Peminjaman tidak ditemukan.</p>
  </div>

  <div id="loanSummary" class="hidden space-y-6 mb-8 border-t border-zinc-200 pt-6">
    <div class="grid grid-cols-2 gap-4">
      <div><span class="{{ $lbl }}">No. Surat</span><span id="sCode" class="text-sm font-mono font-semibold"></span></div>
      <div><span class="{{ $lbl }}">Status</span><span id="sStatus" class="text-xs font-bold uppercase"></span></div>
    </div>
    <div><span class="{{ $lbl }}">Peminjam</span><p id="sBorrower" class="text-base font-semibold"></p></div>
    <div class="grid grid-cols-2 gap-4">
      <div><span class="{{ $lbl }}">Tgl Pinjam</span><p id="sLoan" class="text-sm font-semibold"></p></div>
      <div><span class="{{ $lbl }}">Tgl Kembali</span><p id="sReturn" class="text-sm font-semibold"></p></div>
    </div>
    <div><span class="{{ $lbl }}">Tujuan</span><p id="sNote" class="text-sm text-zinc-500"></p></div>
    <div>
      <h3 class="text-[13px] font-bold uppercase tracking-widest">Daftar Barang</h3>
      <table class="w-full text-left text-sm mt-4"><tbody id="sItems" class="divide-y divide-zinc-100"></tbody></table>
    </div>
  </div>

  <div class="space-y-4">
    <div>
      <span class="{{ $lbl }}">Catatan Pengembalian</span>
      <textarea id="catatan" rows="2" maxlength="255" placeholder="Catatan kondisi barang (opsional)..."
                class="w-full text-sm border-b border-zinc-200 focus:outline-none focus:border-zinc-900 py-2 resize-none bg-transparent"></textarea>
    </div>
    <div id="status" class="hidden text-xs font-medium p-3 border"></div>
    <button id="btnReturn" disabled class="w-full bg-[var(--ink)] text-[var(--paper)] text-[13px] font-semibold py-4 cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.98] active:bg-[var(--accent)] disabled:bg-[var(--line)] disabled:text-[var(--ink-faint)] disabled:cursor-not-allowed disabled:active:scale-100">Konfirmasi Pengembalian</button>
  </div>
</div>

<dialog id="confirmDlg" class="m-auto w-[calc(100%-2.5rem)] max-w-sm p-0 bg-[#faf8f5] text-[#1f1c19] border border-[#e6e0d6] shadow-xl">
  <form method="dialog" class="p-6">
    <p class="text-[11px] font-bold uppercase tracking-widest text-[#a8501f] mb-2">Konfirmasi</p>
    <h2 class="text-lg font-bold tracking-tight m-0">Proses pengembalian?</h2>
    <p id="cmText" class="text-sm text-[#6b6459] mt-2 mb-6">Pastikan fisik barang sesuai.</p>
    <div class="flex gap-3">
      <button value="cancel" class="flex-1 py-3 text-[13px] font-semibold border border-[var(--line)] cursor-pointer touch-manipulation select-none transition hover:bg-[var(--line)]/40 active:scale-[0.98] active:bg-[var(--line)]/70">Batal</button>
      <button value="ok" class="flex-1 py-3 text-[13px] font-semibold bg-[var(--ink)] text-[var(--paper)] cursor-pointer touch-manipulation select-none transition hover:bg-[var(--accent)] active:scale-[0.98] active:bg-[var(--accent)]">Ya, Selesaikan</button>
    </div>
  </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const token = document.querySelector('input[name=_token]').value;
  let loan = null, timer, busy = false;   // busy: blokir tap kedua dari klik tombol sampai selesai

  const show = (m, ok = true) => emanuNotify(m, ok);

  const dlg = $('confirmDlg');
  dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close('cancel'); });   // klik luar = batal
  const confirmReturn = () => new Promise(resolve => {
    const done = () => { dlg.removeEventListener('close', done); resolve(dlg.returnValue === 'ok'); };
    dlg.addEventListener('close', done);
    dlg.returnValue = '';
    dlg.showModal();
  });

  $('loanCode').addEventListener('input', e => {
    e.target.value = e.target.value.toUpperCase();
    clearTimeout(timer);
    timer = setTimeout(fetchLoan, 500);
  });

  async function fetchLoan() {
    const code = $('loanCode').value.trim();
    loan = null; $('btnReturn').disabled = true;
    $('loanSummary').classList.add('hidden'); $('notFound').classList.add('hidden');
    if (!code) return;
    try {
      const res = await fetch(@json(route('peminjaman.api.loan')) + '?code=' + encodeURIComponent(code), { headers: { Accept: 'application/json' } });
      const out = await res.json();
      if (!out.ok) { $('notFound').classList.remove('hidden'); return; }
      loan = out.loan;
      $('sCode').textContent = loan.code;
      $('sStatus').textContent = loan.status;
      $('sBorrower').textContent = loan.borrower_name;
      $('sLoan').textContent = loan.loan_date;
      $('sReturn').textContent = loan.return_date;
      $('sNote').textContent = loan.note || '-';
      $('sItems').innerHTML = loan.items.map(i => `
        <tr><td class="py-1.5">${esc(i.item_name)}</td><td class="py-1.5">${esc(i.merk)}</td>
        <td class="text-right">${i.qty} unit</td>
        <td class="text-right"><span class="text-[10px] font-bold uppercase ${i.dikembalikan ? 'text-emerald-600' : 'text-amber-600'}">${i.dikembalikan ? 'Kembali' : 'Dipinjam'}</span></td></tr>`).join('');
      const done = loan.status === 'dikembalikan';
      $('btnReturn').disabled = done;
      $('btnReturn').textContent = done ? 'Sudah Dikembalikan' : 'Konfirmasi Pengembalian';
      $('loanSummary').classList.remove('hidden');
    } catch (e) { console.error(e); show('Gagal terhubung ke server.', false); }
  }

  $('btnReturn').addEventListener('click', async () => {
    if (busy || !loan) return;
    busy = true;
    $('cmText').textContent = `${loan.borrower_name} · ${loan.items.filter(i => !i.dikembalikan).length} barang. Pastikan fisik barang sesuai.`;
    if (!(await confirmReturn())) { busy = false; return; }

    const btn = $('btnReturn');
    btn.disabled = true; btn.setAttribute('aria-busy', 'true');
    btn.innerHTML = '<i class="ph ph-spinner animate-spin"></i> Memproses...';
    const fd = new FormData();
    fd.append('code', loan.code);
    fd.append('catatan', $('catatan').value);
    try {
      const res = await fetch(@json(route('peminjaman.return.submit')), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: fd });
      const out = await res.json();
      if (out.ok) { show('Berhasil dikembalikan.', true); $('catatan').value = ''; busy = false; btn.removeAttribute('aria-busy'); await fetchLoan(); return; }
      show(out.error || out.message || 'Gagal.', false);
    } catch (e) { show('Server error.', false); }
    busy = false; btn.removeAttribute('aria-busy');
    btn.disabled = false; btn.textContent = 'Konfirmasi Pengembalian';
  });
});
</script>
@endsection
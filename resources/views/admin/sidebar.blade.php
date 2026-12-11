@php
    $menu = [
        'Ringkasan' => [['Dashboard', 'ph-squares-four', 'admin.home', 'admin.home', 'admin.akses']],
        'Layanan' => [['Booking Ruangan', 'ph-calendar-check', 'admin.booking.index', 'admin.booking.*', 'booking.lihat'],
            ['Guru Piket', 'ph-user-list', 'admin.piket.index', 'admin.piket.*', 'piket.lihat'],
        ],
        'Konten' => [
            ['Pengumuman', 'ph-megaphone', 'admin.pengumuman.index', 'admin.pengumuman.*', 'pengumuman.lihat'],
            ['Kalender Akademik', 'ph-calendar-dots', 'admin.kalender.index', 'admin.kalender.*', 'kalender.lihat'],
        ],
        'Data' => [
            ['Impor Data', 'ph-upload-simple', 'admin.impor.form', 'admin.impor.*', 'impor.gunakan'],
            ['Ekspor Data', 'ph-download-simple', 'admin.ekspor.index', 'admin.ekspor.*', 'ekspor.unduh'],
        ],
        'Pengaturan' => [
            ['Akun Pengguna', 'ph-users', 'admin.akun.index', 'admin.akun.*', 'akun.lihat'],
            ['Peran & Hak Akses', 'ph-shield-check', 'admin.peran.index', 'admin.peran.*', 'peran.lihat'],
        ],
    ];
    $u = auth()->user();
    // sembunyikan menu tanpa izin; grup kosong ikut hilang
    $menu = collect($menu)->map(fn ($its) => array_values(array_filter($its, fn ($i) => $u->can($i[4]))))->filter()->all();
@endphp
{{-- CSS inline: tidak butuh rebuild Tailwind --}}
<style>
  .adm-side{position:fixed;top:0;bottom:0;left:0;z-index:40;width:16rem;display:flex;flex-direction:column;background:var(--paper);border-right:1px solid var(--line)}
  .adm-brand{height:4rem;flex-shrink:0;display:flex;align-items:center;gap:.625rem;padding:0 1.25rem;border-bottom:1px solid var(--line)}
  .adm-nav{flex:1;overflow-y:auto;padding:.5rem .75rem}
  .adm-group{font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-faint);margin:1.25rem .5rem .5rem}
  .adm-link{display:flex;align-items:center;gap:.75rem;min-height:35px;padding:0 .75rem 0 .625rem;font-size:12px;font-weight:600;letter-spacing:.02em;text-transform:uppercase;color:var(--ink-soft);border-left:2px solid transparent;border-bottom:1px solid var(--line);text-decoration:none;touch-action:manipulation;user-select:none}
  .adm-link:hover{background:var(--accent-soft);color:var(--ink)}
  .adm-link:active{transform:scale(.98)}
  .adm-link.is-active{background:var(--accent-soft);color:var(--accent);border-left-color:var(--accent)}
  .adm-foot{flex-shrink:0;border-top:1px solid var(--line);padding:1rem}
  .adm-btn{display:flex;width:100%;justify-content:center;align-items:center;gap:.5rem;height:2rem;font-size:13px;font-weight:600;border:1px solid var(--line);background:transparent;cursor:pointer;touch-action:manipulation}
  .adm-btn:hover{background:var(--ink);color:var(--paper);border-color:var(--ink)}
  .adm-top,.adm-veil{display:none}
  .adm-main{padding-left:16rem;min-width:0}
  /* lebar konten seragam di semua halaman admin (menimpa max-w-* per view) */
  .adm-main > div{box-sizing:border-box;width:100%;max-width:72rem !important;margin-left:auto;margin-right:auto;padding:2rem 2rem 4rem !important}
  .adm-main .page-title{font-size:1.5rem;line-height:2rem}
  .adm-main .page-title::before{content:"ADMIN";display:block;font-size:12px;line-height:1rem;font-weight:700;letter-spacing:.06em;color:var(--accent);margin-bottom:.25rem}
  /* navigasi lewat sidebar: tombol Kembali disembunyikan, jarak atas judul dirapatkan */
  .adm-main .back-link{display:none !important}
  /* form tambah/ubah: tombol kembali tetap tampil (class back-form) */
  .adm-main .back-form + *{margin-top:1.5rem !important}
  .adm-main .back-link + *, .adm-main .back-link + * .page-title{margin-top:0 !important}
  @media (max-width:1023px){
    .adm-side{transform:translateX(-100%);visibility:hidden;transition:transform .2s,visibility .2s}
    .adm-side.is-open{transform:none;visibility:visible}
    .adm-top{display:flex;position:sticky;top:0;z-index:30;height:3.5rem;align-items:center;gap:.75rem;padding:0 1rem;background:var(--paper);border-bottom:1px solid var(--line)}
    .adm-veil.is-open{display:block;position:fixed;inset:0;z-index:30;background:rgba(0,0,0,.4)}
    .adm-main{padding-left:0}
    .adm-main > div{padding:1.5rem 1.25rem 3rem !important}
  }
  @media print{.adm-side,.adm-top{display:none}.adm-main{padding-left:0}}
</style>
<header class="adm-top">
  <button type="button" id="admBuka" aria-label="Buka menu" aria-controls="admSide" aria-expanded="false" style="padding:.5rem;margin-left:-.5rem;cursor:pointer;touch-action:manipulation"><i class="ph ph-list text-xl"></i></button>
  <span class="font-bold text-[15px]">e-manu</span>
  <span class="mono text-[11px] uppercase tracking-widest text-[var(--ink-soft)]">Admin</span>
</header>
<div id="admTirai" class="adm-veil"></div>
<aside id="admSide" class="adm-side">
  <a href="{{ route($u->rutaAdmin() ?? 'repository') }}" class="adm-brand">
    <span class="font-bold tracking-tight text-[15px]">e-manu</span>
    <span class="text-[var(--ink-faint)]">/</span>
    <span class="mono text-[11px] uppercase tracking-widest text-[var(--ink-soft)]">Admin</span>
  </a>
  <nav class="adm-nav">
    @foreach ($menu as $grup => $items)
      <p class="adm-group">{{ $grup }}</p>
      @foreach ($items as [$label, $icon, $route, $pola, $izin])
        <a href="{{ route($route) }}" @class(['adm-link', 'is-active' => request()->routeIs($pola)]) @if (request()->routeIs($pola)) aria-current="page" @endif>
          <i class="ph {{ $icon }} text-base"></i> {{ $label }}
        </a>
      @endforeach
    @endforeach
    <p class="adm-group">Lainnya</p>
    <a href="{{ route('repository') }}" class="adm-link"><i class="ph ph-arrow-square-out text-base"></i> Repositori</a>
  </nav>
  <div class="adm-foot">
    <p class="text-sm font-semibold truncate m-0">{{ auth()->user()->nama ?: auth()->user()->username }}</p>
    <p class="mono text-[11px] text-[var(--ink-soft)] truncate mt-0 mb-1">{{ auth()->user()->username }}</p>
    <p class="mono text-[10px] uppercase tracking-widest text-[var(--ink-faint)] mt-0 mb-3">{{ $u->namaRole() }}</p>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="adm-btn"><i class="ph ph-sign-out"></i> Keluar</button>
    </form>
  </div>
</aside>
<script>
(() => {
  const nav = document.getElementById('admSide'), buka = document.getElementById('admBuka'), tirai = document.getElementById('admTirai');
  const set = open => { nav.classList.toggle('is-open', open); tirai.classList.toggle('is-open', open); buka.setAttribute('aria-expanded', open); };
  buka.addEventListener('click', () => set(true));
  tirai.addEventListener('click', () => set(false));
  addEventListener('keydown', e => { if (e.key === 'Escape') set(false); });
  addEventListener('pageshow', () => set(false));
})();
</script>

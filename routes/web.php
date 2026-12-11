<?php

use App\Http\Controllers\Admin\BookingAdminController;
use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\EksporController;
use App\Http\Controllers\Admin\ImporController;
use App\Http\Controllers\Admin\KalenderAkademikController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PengumumanAdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BookingRuanganController;
use App\Http\Controllers\JadwalPelajaranController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PerizinanController as PZ;
use App\Http\Controllers\RepositoryController;
use App\Http\Controllers\InventarisController;
use App\Http\Controllers\BarangPinjamanController;
use App\Http\Controllers\PeminjamanAsetController as PA;

use App\Http\Controllers\Admin\PeranController;
use App\Http\Controllers\Admin\PiketController;
use Illuminate\Support\Facades\Route;

// Nama route sengaja sama dengan endpoint Flask (blueprint.fungsi)
// supaya konversi url_for('x.y') -> route('x.y') 1:1.

Route::redirect('/', '/repository');
Route::get('/repository', [RepositoryController::class, 'index'])->name('repository');

Route::view('/rdm', 'rdm')->name('rdm');

Route::get('/pengumuman/{id}/detail', [PengumumanController::class, 'detail'])
    ->whereNumber('id')->name('pengumuman.pengumuman_detail');

// --- Langkah 4: booking ruangan (publik) ---
Route::prefix('booking-ruangan')->name('booking_ruangan.')->group(function () {
    Route::get('/', [BookingRuanganController::class, 'landing'])->name('booking_landing');
    Route::get('/prosedur', [BookingRuanganController::class, 'prosedur'])->name('booking_prosedur');
    Route::get('/jadwal', [BookingRuanganController::class, 'jadwal'])->name('jadwal_penggunaan');
    Route::get('/form', [BookingRuanganController::class, 'form'])->name('booking_form_page');
    Route::post('/form', [BookingRuanganController::class, 'store'])->middleware('throttle:5,1')->name('booking_store');
    Route::get('/ringkasan/{uuid}', [BookingRuanganController::class, 'ringkasan'])->whereUuid('uuid')->name('ringkasan');
});

// --- Langkah 5: jadwal pelajaran (publik). /kelas/<nama> & /hari/<hari> dihapus: landing sudah memuat semua. ---
Route::get('/jadwal-pelajaran', [JadwalPelajaranController::class, 'index'])->name('jadwal_pelajaran.jadwal_pelajaran_landing');


// Resource CRUD dengan izin per aksi: {izin}.lihat / .tambah / .ubah / .hapus
$crud = function (string $uri, string $ctrl, string $izin, string $name, string $param, bool $konfirmasi = false) {
    $aksi = ['lihat' => ['index'], 'tambah' => ['create', 'store'], 'ubah' => ['edit', 'update'], 'hapus' => ['destroy']];
    if ($konfirmasi) {
        Route::get($uri.'/{'.$param.'}/hapus', [$ctrl, 'konfirmasiHapus'])->name($name.'.hapus')->middleware('can:'.$izin.'.hapus');
    }
    foreach ($aksi as $a => $only) {
        Route::resource($uri, $ctrl)->parameters([$uri => $param])->names($name)->only($only)->middleware('can:'.$izin.'.'.$a);
    }
};

// Sarpras
Route::middleware('auth')->group(function () use ($crud) {
    $crud('inventaris', InventarisController::class, 'inventaris', 'inventaris', 'inventaris', true);
    $crud('barang-pinjaman', BarangPinjamanController::class, 'barang_pinjaman', 'barang_pinjaman', 'barang_pinjaman', true);
});

Route::prefix('peminjaman-aset')->name('peminjaman.')->group(function () {
    // publik (peminjam)
    Route::get('/', [PA::class, 'landing'])->name('landing');
    Route::get('/form', [PA::class, 'form'])->name('form');
    Route::get('/search-barang', [PA::class, 'searchBarang'])->middleware('throttle:60,1')->name('search');
    Route::post('/submit', [PA::class, 'submit'])->middleware('throttle:10,1')->name('submit');
    // peminjaman internal: semua akun login (data orang dari master data)
    Route::middleware('auth')->group(function () {
        Route::get('/internal', [PA::class, 'formInternal'])->middleware('can:aset.internal')->name('internal');
        Route::post('/internal/submit', [PA::class, 'submitInternal'])->middleware(['can:aset.internal', 'throttle:30,1'])->name('internal.submit');
        // izin dicek di controller: aset.internal ATAU aset.petugas
        Route::get('/api/orang', [PA::class, 'searchOrang'])->middleware('throttle:60,1')->name('orang');
    });

    Route::get('/ringkasan/{peminjaman}', [PA::class, 'ringkasan'])->whereUuid('peminjaman')->name('ringkasan');
    Route::post('/ringkasan/{peminjaman}/generate', [PA::class, 'generate'])->whereUuid('peminjaman')->middleware('throttle:10,1')->name('generate');
    Route::get('/ringkasan/{peminjaman}/preview', [PA::class, 'preview'])->whereUuid('peminjaman')->name('preview');

    // login-only (petugas)
    Route::middleware('auth')->group(function () {
        Route::get('/riwayat', [PA::class, 'riwayat'])->middleware('can:aset.riwayat')->name('riwayat');
        Route::post('/ringkasan/{peminjaman}/petugas', [PA::class, 'setPetugas'])->whereUuid('peminjaman')->middleware('can:aset.petugas')->name('petugas');
        Route::get('/return', [PA::class, 'returnPage'])->middleware('can:aset.kembali')->name('return');
        Route::get('/api/loan', [PA::class, 'apiLoan'])->middleware('can:aset.kembali')->name('api.loan');
        Route::post('/return/submit', [PA::class, 'returnSubmit'])->middleware('can:aset.kembali')->name('return.submit');
    });
});

// --- Perizinan siswa: login (guru / wali_kelas / admin); surat publik via uuid ---
Route::prefix('perizinan')->name('perizinan.')->group(function () {
    Route::get('/surat/{uuid}', [PZ::class, 'surat'])->whereUuid('uuid')->name('surat');

    // ACC wali kelas lewat tautan (dikirim guru via WhatsApp), tanpa login; dijaga uuid + PIN 4 digit
    Route::get('/acc-link/{uuid}', [PZ::class, 'accLink'])->whereUuid('uuid')->name('acc_link');
    Route::post('/acc-link/{uuid}/setujui', [PZ::class, 'accLinkSetujui'])->whereUuid('uuid')->middleware('throttle:10,1')->name('acc_link.setujui');
    Route::post('/acc-link/{uuid}/tolak', [PZ::class, 'accLinkTolak'])->whereUuid('uuid')->middleware('throttle:10,1')->name('acc_link.tolak');

    // layar TV: tanpa login, dikunci token rahasia (config emanu.layar_token)
    Route::get('/layar/{token}', [PZ::class, 'layar'])->where('token', '[A-Za-z0-9_-]+')->middleware('throttle:30,1')->name('layar');
    Route::get('/layar/{token}/data', [PZ::class, 'layarData'])->where('token', '[A-Za-z0-9_-]+')->middleware('throttle:30,1')->name('layar.data');

    Route::middleware('auth')->group(function () {
        Route::get('/', [PZ::class, 'index'])->middleware('can:perizinan.lihat')->name('index');
        Route::get('/form', [PZ::class, 'form'])->middleware('can:perizinan.buat')->name('form');
        Route::post('/form', [PZ::class, 'store'])->middleware(['can:perizinan.buat', 'throttle:20,1'])->name('store');
        Route::get('/api/siswa', [PZ::class, 'siswa'])->middleware(['can:perizinan.buat', 'throttle:60,1'])->name('siswa');
        Route::get('/api/kelas', [PZ::class, 'siswaKelas'])->middleware(['can:perizinan.buat', 'throttle:60,1'])->name('kelas');
        Route::get('/riwayat', [PZ::class, 'riwayat'])->middleware('can:perizinan.lihat')->name('riwayat');
        Route::get('/riwayat/{perizinan}', [PZ::class, 'show'])->middleware('can:perizinan.lihat')->name('show');
        // batal: izin dicek di controller (perizinan.batal / perizinan.batal_aktif)
        Route::post('/riwayat/{perizinan}/batal', [PZ::class, 'batal'])->middleware('can:perizinan.lihat')->name('batal');

        Route::middleware('can:perizinan.acc')->group(function () {
            Route::get('/acc', [PZ::class, 'acc'])->name('acc');
            Route::post('/riwayat/{perizinan}/setujui', [PZ::class, 'setujui'])->name('setujui');
            Route::post('/riwayat/{perizinan}/tolak', [PZ::class, 'tolak'])->name('tolak');
        });
    });
});

// --- Admin: tiap rute dijaga izin per aksi (config/izin.php) ---
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () use ($crud) {
    Route::get('/', [DashboardController::class, 'index'])->name('home'); // izin dicek di controller (alihkan ke halaman yang boleh)

    Route::get('/booking', [BookingAdminController::class, 'index'])->middleware('can:booking.lihat')->name('booking.index');
    Route::post('/booking/{booking}/setujui', [BookingAdminController::class, 'setujui'])->middleware('can:booking.setujui')->name('booking.setujui');
    Route::post('/booking/{booking}/tolak', [BookingAdminController::class, 'tolak'])->middleware('can:booking.tolak')->name('booking.tolak');
    Route::delete('/booking/{booking}', [BookingAdminController::class, 'destroy'])->middleware('can:booking.hapus')->name('booking.destroy');

    Route::get('/piket', [PiketController::class, 'index'])->middleware('can:piket.lihat')->name('piket.index');
    Route::get('/piket/cari', [PiketController::class, 'cari'])->middleware(['can:piket.ubah', 'throttle:60,1'])->name('piket.cari');
    Route::post('/piket', [PiketController::class, 'store'])->middleware('can:piket.ubah')->name('piket.store');
    Route::delete('/piket/{piket}', [PiketController::class, 'destroy'])->middleware('can:piket.ubah')->name('piket.destroy');

    $crud('kalender', KalenderAkademikController::class, 'kalender', 'kalender', 'kalender');
    $crud('pengumuman', PengumumanAdminController::class, 'pengumuman', 'pengumuman', 'pengumuman');

    Route::get('/impor', [ImporController::class, 'form'])->middleware('can:impor.gunakan')->name('impor.form');
    Route::post('/impor', [ImporController::class, 'store'])->middleware('can:impor.gunakan')->name('impor.store');
    Route::get('/impor/template/{type}', [ImporController::class, 'template'])->middleware('can:impor.gunakan')->name('impor.template');

    $crud('akun', AkunController::class, 'akun', 'akun', 'akun', true);
    $crud('peran', PeranController::class, 'peran', 'peran', 'peran', true);

    Route::get('/ekspor', [EksporController::class, 'index'])->middleware('can:ekspor.unduh')->name('ekspor.index');
    Route::get('/ekspor/{type}', [EksporController::class, 'download'])->middleware('can:ekspor.unduh')->name('ekspor.download');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:60,1')->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

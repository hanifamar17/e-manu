<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('master:cek', function (\App\Services\MasterData $m) {
    $m->segarkan();
    \Illuminate\Support\Facades\Cache::forget('master.siswa.cadangan');
    \Illuminate\Support\Facades\Cache::forget('master.kelas.cadangan');
    \Illuminate\Support\Facades\Cache::forget('master.hp_guru.cadangan');
    $s = $m->siswa();
    $k = $m->kelas();
    $this->info('Siswa aktif: '.$s->count().' (tanpa NISN: '.$s->whereNull('nisn')->count().', tanpa kelas: '.$s->whereNull('kelas')->count().')');
    $this->info('Kelas umum: '.$k->count().' (tanpa wali: '.$k->whereNull('wali')->count().')');
    $hp = $m->hpGuru();
    $this->info('Wali kelas tanpa no HP: '.$k->whereNotNull('wali_id')->reject(fn ($x) => isset($hp[$x['wali_id']]))->count());
})->purpose('Tes koneksi API master data');

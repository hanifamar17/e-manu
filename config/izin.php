<?php

// Daftar hak akses (per aksi). Kunci = nama izin dipakai di route `can:...` dan @can().
// Role `admin` selalu lolos semua izin (lihat AppServiceProvider).
return [
    'Admin' => [
        'admin.akses' => 'Masuk panel admin (dashboard)',
    ],
    'Booking Ruangan' => [
        'booking.lihat' => 'Lihat pengajuan',
        'booking.setujui' => 'Setujui pengajuan',
        'booking.tolak' => 'Tolak pengajuan',
        'booking.hapus' => 'Hapus pengajuan',
    ],
    'Pengumuman' => [
        'pengumuman.lihat' => 'Lihat daftar',
        'pengumuman.tambah' => 'Tambah',
        'pengumuman.ubah' => 'Ubah',
        'pengumuman.hapus' => 'Hapus',
    ],
    'Guru Piket' => [
        'piket.lihat' => 'Lihat jadwal piket',
        'piket.ubah' => 'Tambah / hapus guru piket',
    ],
    'Kalender Akademik' => [
        'kalender.lihat' => 'Lihat daftar',
        'kalender.tambah' => 'Tambah',
        'kalender.ubah' => 'Ubah',
        'kalender.hapus' => 'Hapus',
    ],
    'Data' => [
        'impor.gunakan' => 'Impor data',
        'ekspor.unduh' => 'Ekspor data',
    ],
    'Akun Pengguna' => [
        'akun.lihat' => 'Lihat daftar',
        'akun.tambah' => 'Tambah',
        'akun.ubah' => 'Ubah',
        'akun.hapus' => 'Hapus',
    ],
    'Peran & Hak Akses' => [
        'peran.lihat' => 'Lihat daftar',
        'peran.tambah' => 'Tambah',
        'peran.ubah' => 'Ubah (termasuk hak akses)',
        'peran.hapus' => 'Hapus',
    ],
    'Inventaris' => [
        'inventaris.lihat' => 'Lihat',
        'inventaris.tambah' => 'Tambah',
        'inventaris.ubah' => 'Ubah',
        'inventaris.hapus' => 'Hapus',
    ],
    'Barang Pinjaman' => [
        'barang_pinjaman.lihat' => 'Lihat',
        'barang_pinjaman.tambah' => 'Tambah',
        'barang_pinjaman.ubah' => 'Ubah',
        'barang_pinjaman.hapus' => 'Hapus',
    ],
    'Peminjaman Aset' => [
        'aset.internal' => 'Ajukan peminjaman internal',
        'aset.riwayat' => 'Lihat riwayat peminjaman',
        'aset.kembali' => 'Proses pengembalian',
        'aset.petugas' => 'Isi petugas & lihat identitas peminjam',
    ],
    'Perizinan Siswa' => [
        'perizinan.lihat' => 'Lihat daftar & riwayat',
        'perizinan.buat' => 'Buat izin',
        'perizinan.batal' => 'Batalkan izin (status menunggu)',
        'perizinan.batal_aktif' => 'Batalkan izin aktif/disetujui',
        'perizinan.acc' => 'Setujui / tolak izin (ACC)',
    ],
];

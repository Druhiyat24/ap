<?php
// ?next= diisi saat sesi habis: halaman yang dibuka terakhir (lihat login_next.php)
include 'login_next.php';
$next = login_next_aman(isset($_GET['next']) ? $_GET['next'] : '');

// saklar tampilan: lama -> pakai halaman login lama
include_once __DIR__ . '/tampilan.php';
if (!TAMPILAN_BARU) {
    include __DIR__ . '/login_lama.php';
    exit;
}

// Tampilan baru punya TIGA wajah. Yang dipakai ditentukan login_event() di
// tampilan.php: 'natal' 1-30 Desember, 'tahunbaru' 31 Desember s/d 31 Januari,
// 'original' di bulan lain. Berkas ini sengaja tinggal jadi penunjuk jalan
// saja - halamannya ada di login_original.php, login_natal.php dan
// login_tahunbaru.php.
if (login_event() === 'natal') {
    include __DIR__ . '/login_natal.php';
    exit;
}
if (login_event() === 'tahunbaru') {
    include __DIR__ . '/login_tahunbaru.php';
    exit;
}
include __DIR__ . '/login_original.php';

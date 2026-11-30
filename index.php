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

// Tampilan baru punya DUA wajah. Yang dipakai ditentukan login_event() di
// tampilan.php: 'natal' sepanjang Desember, 'original' di bulan lain.
// Berkas ini sengaja tinggal jadi penunjuk jalan saja - halamannya sendiri
// ada di login_original.php dan login_natal.php.
if (login_event() === 'natal') {
    include __DIR__ . '/login_natal.php';
    exit;
}
include __DIR__ . '/login_original.php';

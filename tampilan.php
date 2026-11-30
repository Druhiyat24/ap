<?php
/* SAKLAR TAMPILAN
   TAMPILAN_BARU  true  = tampilan baru NDS (login, navbar, dashboard, tema semua halaman)
                  false = tampilan lama sebelum restyle Nov 2026 ("balikan ke semua")
   TEMA_SELECT2   true  = semua <select> memakai select2 (hanya berlaku kalau TAMPILAN_BARU true)
                  false = select dibiarkan seperti aslinya, tema warna tetap jalan
   TEMA_INTERAKSI true  = alert() jadi kotak SweetAlert, loading + kunci tombol saat proses,
                          warna tombol lama diseragamkan, ikon di judul halaman lama
                          (hanya kalau TAMPILAN_BARU true)
                  false = matikan ketiganya saja
   LOGIN_EVENT    'auto'     = ikut tanggal - sepanjang DESEMBER memakai edisi
                               Natal (login + hiasan navbar), bulan lain biasa
                  'natal'    = paksa edisi Natal (buat melihatnya di luar Desember)
                  'original' = paksa login biasa, tanggal diabaikan
   Menu, hak akses & fitur TIDAK ikut berubah. */
if (!defined('TAMPILAN_BARU')) {
    define('TAMPILAN_BARU', true);
}
if (!defined('TEMA_SELECT2')) {
    define('TEMA_SELECT2', true);
}
if (!defined('TEMA_INTERAKSI')) {
    define('TEMA_INTERAKSI', true);
}

/* Edisi Desember/Natal halaman login - diminta pemakai 25 Nov 2026
   ("ini hanya desember saja, jadi yang sekarang ada simpan sebagai
   login_original, ini buat untuk event desember atau natal saja").
   Biarkan 'auto': tiap 1 Desember menyala sendiri, tiap 1 Januari mati
   sendiri, tidak perlu diingat-ingat. */
if (!defined('LOGIN_EVENT')) {
    define('LOGIN_EVENT', 'auto');
}

/* Wajah yang dipakai sekarang: 'natal' atau 'original'.
   Dipakai index.php (halaman login) dan module/header.php + module/index.php
   (hiasan navbar, css/app-navbar-natal.css). Boleh dicoba sementara lewat
   alamat ?tampilan=natal atau ?tampilan=original di halaman mana pun - itu
   HANYA mengganti tampilan, tidak menyentuh menu, hak akses, maupun data.

   Bulannya dihitung memakai waktu Jakarta, bukan waktu bawaan server, supaya
   pergantian bulannya tepat di tengah malam WIB. */
if (!function_exists('login_event')) {
    function login_event() {
        $minta = isset($_GET['tampilan']) ? strtolower(trim($_GET['tampilan'])) : '';
        if ($minta === 'natal' || $minta === 'original') {
            return $minta;
        }
        if (LOGIN_EVENT === 'natal' || LOGIN_EVENT === 'original') {
            return LOGIN_EVENT;
        }
        $bulan = (int) (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('n');
        return ($bulan === 12) ? 'natal' : 'original';
    }
}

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
   LOGIN_EVENT    'auto'      = ikut tanggal - 1-27 DESEMBER edisi Natal, 28 DESEMBER
                                s/d 31 JANUARI edisi Tahun Baru (login + hiasan navbar),
                                tanggal lain biasa
                  'natal'     = paksa edisi Natal (buat melihatnya di luar Desember)
                  'tahunbaru' = paksa edisi Tahun Baru (di luar Januari)
                  'original'  = paksa login biasa, tanggal diabaikan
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
   Biarkan 'auto': tiap 1 Desember menyala sendiri, tiap 28 Desember mati
   sendiri, tidak perlu diingat-ingat.
   Edisi Januari/Tahun Baru menyusul 21 Des 2026 (rancangan pemakai di
   D:\File Project\login): 28 Desember berganti sendiri dari Natal ke Tahun
   Baru (pemakai 24 Des 2026: mulai 31 Des; 28 Des 2026: "langsung saja hari ini"),
   1 Februari kembali biasa. */
if (!defined('LOGIN_EVENT')) {
    define('LOGIN_EVENT', 'auto');
}

/* Wajah yang dipakai sekarang: 'natal', 'tahunbaru' atau 'original'.
   Dipakai index.php (halaman login) dan module/header.php + module/index.php
   (hiasan navbar, css/app-navbar-natal.css / app-navbar-tahunbaru.css).
   Boleh dicoba sementara lewat alamat ?tampilan=natal, ?tampilan=tahunbaru
   atau ?tampilan=original di halaman mana pun - itu
   HANYA mengganti tampilan, tidak menyentuh menu, hak akses, maupun data.

   Bulannya dihitung memakai waktu Jakarta, bukan waktu bawaan server, supaya
   pergantian bulannya tepat di tengah malam WIB. */
if (!function_exists('login_event')) {
    function login_event() {
        $minta = isset($_GET['tampilan']) ? strtolower(trim($_GET['tampilan'])) : '';
        $wajah = array('natal', 'tahunbaru', 'original');
        if (in_array($minta, $wajah, true)) {
            return $minta;
        }
        if (in_array(LOGIN_EVENT, $wajah, true)) {
            return LOGIN_EVENT;
        }
        $kini  = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $bulan = (int) $kini->format('n');
        $tgl   = (int) $kini->format('j');
        if ($bulan === 12 && $tgl >= 28) { return 'tahunbaru'; } // mulai 28 Des
        if ($bulan === 12) { return 'natal'; }
        if ($bulan === 1)  { return 'tahunbaru'; }
        return 'original';
    }
}

/* Angka tahun di hiasan Tahun Baru ("HAPPY NEW YEAR 2027"). Di bulan
   Desember (pratinjau ?tampilan=tahunbaru) yang tampil tahun depan. */
if (!function_exists('tahun_baru_angka')) {
    function tahun_baru_angka() {
        $kini = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $tahun = (int) $kini->format('Y');
        return ((int) $kini->format('n') === 12) ? $tahun + 1 : $tahun;
    }
}

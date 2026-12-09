<?php
// Nomor & tanggal berpasangan - aturan tampilan bersama.
//
// Namanya "pabean" karena bermula dari kolom Aju / Daftar, tapi
// aturannya umum dan dipakai juga untuk pasangan nomor+tanggal lain:
// No Invoice / Tgl Invoice dan No Faktur / Tgl Faktur di laporan pembelian.
//
// Aturan diminta pemakai 9 Des 2026: kalau NOMORNYA kosong atau strip,
// TANGGALNYA ikut distrip. Dua sebab yang sama-sama bikin laporan aneh:
//
//   - tanggal aju sering NULL. date("Y-m-d", strtotime(NULL)) menghasilkan
//     01-01-1970, jadi di laporan muncul tahun 1970.
//   - tanggal daftar justru hampir selalu terisi - nilainya tanggal dokumen -
//     walaupun nomor daftarnya kosong. Tanggalnya jadi menyesatkan, seolah
//     dokumen itu punya nomor daftar.
//
// Dipakai 10 berkas:
//   Cost Accounting - Fabric : ca_fabric_trx_in_new.php,
//       ca_fabric_trx_out_item.php + 4 berkas ekspor Trx In/Out.
//       Dua halaman barcode memuat datanya lewat API, jadi aturan yang
//       sama dipasang di render kolom DataTables-nya.
//   AP - laporan pembelian   : laporan_pembelian.php,
//       laporan_retur_pembelian.php + 2 berkas ekspornya.
//
// Berkasnya dulu bernama ca_fabric_tgl_pabean.php; diganti netral 9 Des 2026
// begitu laporan pembelian ikut memakainya.

if (!function_exists('caTglPabean')) {

    function caTglPabean($nomor, $tanggal, $format) {
        $n = trim((string) $nomor);
        if ($n === '' || $n === '-') { return '-'; }

        $t = trim((string) $tanggal);
        if ($t === '' || substr($t, 0, 10) === '0000-00-00') { return '-'; }

        $waktu = strtotime($t);
        if ($waktu === false) { return '-'; }

        return date($format, $waktu);
    }

    // Nomor pabean (Aju / Daftar). Dua hal sekaligus, dua-duanya diminta
    // pemakai 9 Des 2026:
    //
    //   a. kosong -> '-'. Dua laporan In sudah begitu lewat IFNULL di
    //      query-nya, dua laporan Out tidak - nilainya NULL, jadi selnya
    //      kosong melompong sementara tanggalnya sudah distrip.
    //   b. nomornya SELALU 6 digit. Sebagian dokumen impor menyimpannya
    //      dengan awalan panjang - mis. 000040NIW34520261102007340, 26
    //      huruf - dan yang dipakai 6 digit PALING BELAKANG (007340).
    //
    // Dikerjakan di sini, bukan di query, supaya satu aturan saja yang
    // berlaku untuk keempat laporan beserta ekspornya.
    function caNoPabean($nomor) {
        $n = trim((string) $nomor);
        if ($n === '') { return '-'; }
        return (strlen($n) > 6) ? substr($n, -6) : $n;
    }
}

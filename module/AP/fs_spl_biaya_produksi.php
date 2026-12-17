<?php
// Baris SPL "Biaya produksi" (Beban Pokok Penjualan) diisi COA 5.x lewat kategori LEVEL 3,
// bukan lewat nama kategori level 4 seperti baris lain.
// id_ctg3: 52 = BIAYA BAHAN BAKU & PEMBANTU, 53 = BIAYA KONVERSI, 54 = BIAYA PRODUKSI.
// Dipakai di semua versi SPL (FS1/FS2 x YTD/Monthly + Export Excel FS1 YTD).
if (!function_exists('fsSplKolomKat4')) {
    // Pengganti kolom "ind_categori4, id_ctg4" di subquery mastercoa_v2.
    // $alias = alias tabel mastercoa_v2 di query itu (kosong kalau tanpa alias).
    function fsSplKolomKat4($alias = '')
    {
        $a = $alias === '' ? '' : $alias . '.';
        $ids = "'52','53','54'";
        return "IF({$a}id_ctg3 IN ($ids), 'Biaya produksi', {$a}ind_categori4) ind_categori4, "
             . "IF({$a}id_ctg3 IN ($ids), 'BIAYA_PRODUKSI', {$a}id_ctg4) id_ctg4";
    }
}

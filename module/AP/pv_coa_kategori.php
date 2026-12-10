<?php
// Penjaga pencarian COA berdasarkan kategori barang (GR/IR & Utang Usaha).
//
// COA dicari ke mastercoa_v2 dengan LIKE '%nilai%'. Kalau nilainya kosong,
// polanya jadi '%%' yang cocok dengan SEMUA baris, lalu Limit 1 mengambil
// baris pertama tabel: 2.10.01 KAIN / 2.11.01 UTANG KAIN. Dokumennya tetap
// tersimpan, hanya COA-nya diam-diam salah.
// Kejadian nyata: PV-AP/REG/NAG/2026/11/02809-REV_01 (13 Nov 2026).
// Rinciannya di menu-docs, entri 'pv-regular-edit-new'.

// Kembalikan '' kalau aman, atau pesan kesalahan kalau pencariannya tidak
// punya patokan sama sekali. Pemanggil WAJIB berhenti kalau ada pesan.
function pv_coa_kategori_rusak($cus_ctg, $mattype, $matclass, $n_code_category, $dok = '') {
    $c  = trim((string) $cus_ctg);
    $mt = trim((string) $mattype);
    $mc = trim((string) $matclass);
    $nc = trim((string) $n_code_category);

    // Aman kalau cus_ctg terisi DAN minimal satu kategori barang terisi.
    // Dua keadaan di bawah mustahil pada data yang sehat (dicek ke master
    // produksi 10 Des 2026): tiap baris mastercoa_v2 punya cus_ctg, dan baris
    // yang mattype/matclass/n_code-nya kosong bertiga tidak pernah dipakai PV.
    if ($c !== '' && ($mt !== '' || $mc !== '' || $nc !== '')) { return ''; }

    $di = ($dok !== '') ? ' (' . $dok . ')' : '';
    return 'Kategori barang tidak terbaca' . $di . ', jadi COA-nya tidak bisa dicari. '
         . 'Customer Category / Mattype / Matclass / N-Code terkirim kosong '
         . '[' . $c . ' | ' . $mt . ' | ' . $mc . ' | ' . $nc . ']. '
         . 'TIDAK ADA yang tersimpan - kalau diteruskan, jurnalnya masuk ke COA KAIN. '
         . 'Tutup halaman ini, buka ulang dokumennya; kalau masih sama, hubungi IT.';
}

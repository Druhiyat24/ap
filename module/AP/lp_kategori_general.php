<?php
/* ============================================================================
   lp_kategori_general.php - kategori barang untuk kolom Tipe Item di
   Purchase Report.

   Dipakai bersama oleh EMPAT berkas supaya isinya tidak bisa berbeda:
     - laporan_pembelian.php           (layar Report Detail)
     - laporan_pembelian_global.php    (layar Report Global)
     - ekspor_lap_pembelian.php        (Excel Report Detail)
     - ekspor_lap_pembelian_global.php (Excel Report Global)

   MASALAHNYA. Kolom Tipe Item cuma menulis "ITEM GENERAL" untuk semua BPB
   berawalan GEN, padahal di dalamnya bercampur ATK, barang umum, sparepart,
   sampai aset tetap. Pemakai minta diperjelas isinya apa saja (28 Des 2026).

   CARANYA. Kategori tiap barang diambil dari mapping_category lewat
   masteritem.n_code_category, dibaca SEKALI per halaman menjadi peta
   id_item -> nama kategori, lalu dipakai di gelung tampilan tempat $asal
   ditentukan.

   SARINGAN TIPE DI ATAS LAYAR SENGAJA TIDAK DIUBAH (diminta pemakai
   28 Des 2026): memilih "Item General" tetap menampilkan SEMUA kategori
   sekaligus, cuma tulisannya di kolom Tipe Item yang kini rinci.

   KENAPA TIDAK DITEMPEL KE QUERY LAPORANNYA. Alasannya sama dengan
   lp_tahap_bpb.php: query Purchase Report ada TUJUH bentuk di tiap berkas
   dan cabang UNION-nya harus sama jumlah kolom, jadi menambah satu kolom
   berarti menyunting tujuh query raksasa sekaligus.
   ============================================================================ */

/* Peta id_item -> nama kategori. Hanya barang yang punya kategori yang masuk
   peta; sisanya biar tetap tertulis ITEM GENERAL di laporannya. */
function lp_kategori_item($conn)
{
    $peta = array();
    $q = mysqli_query($conn, "select s.id_item, m.description
         from masteritem s
        inner join mapping_category m on s.n_code_category = m.n_id
        where m.description is not null and trim(m.description) != ''");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $peta[$r['id_item']] = $r['description'];
    }
    return $peta;
}

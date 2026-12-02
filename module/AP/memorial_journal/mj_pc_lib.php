<?php
/* ============================================================================
   mj_pc_lib.php - SATU tempat untuk urusan Profit Center di jurnal HRIS.

   Dibuat 2 Des 2026, saat HRIS menambah profit center FKG & TJ. Sebelumnya
   kode hanya mengenal dua PC dan menuliskannya mati di dua tempat berbeda -
   keduanya salah untuk PC ketiga:

     1. KETERANGAN jurnal memakai IF(id_pc='NAG','GARMENT','KNITTING'), jadi
        apa pun yang bukan NAG dianggap KNITTING. Jurnal FKG berketerangan
        "... (KNITTING)".
     2. save_mj_hris.php menerjemahkan NAMA PC ke kodenya lewat dua
        perbandingan; PC lain jatuh ke else dan NAMA PANJANGNYA yang
        tersimpan di kolom profit_center. Seluruh laporan menyambung PC lewat
        master_pc.kode_pc, jadi baris itu kolom PC-nya kosong dan tidak pernah
        kena saringan.

   Keduanya sekarang lewat berkas ini.
   ============================================================================ */

/* Sebutan PC di keterangan jurnal, dalam bentuk ekspresi SQL.

   Dikembalikan sebagai teks SQL karena querynya jalan di HRIS ($conn3) yang
   tidak punya master_pc - jadi pemetaannya harus ikut menempel di query.

   GARMENT/KNITTING dipertahankan: dua sebutan itu sudah lama dipakai di
   keterangan jurnal dan dicari orang. PC lain memakai kodenya sendiri
   (FKG, TJ), bukan ditebak. */
function mj_pc_label_sql($kolom = 'id_pc')
{
    return "CASE " . $kolom
         . " WHEN 'NAG' THEN 'GARMENT'"
         . " WHEN 'NAK' THEN 'KNITTING'"
         . " ELSE " . $kolom . " END";
}

/* Ubah nilai PC apa pun (kode ATAU nama) menjadi kode_pc yang sah.

   Menerima dua bentuk karena sumbernya memang berbeda-beda: query HRIS
   mengembalikan id_pc ('NAG') sekaligus profit_center ('NIRWANA ALABARE
   GARMENT'), dan di HRIS masih ada satu baris bernama 'PT NIRWANA ALABARE
   GARMENT'. Ketiganya harus bermuara ke 'NAG'.

   Mengembalikan '' kalau tidak dikenal - pemanggilnya yang memutuskan.
   Jangan pernah menyimpan nilai mentah: itu justru cacat yang diperbaiki. */
function mj_pc_kode($conn, $nilai)
{
    static $peta = null;

    if ($peta === null) {
        $peta = array();
        $q = mysqli_query($conn, "select kode_pc, id_pc, nama_pc, keterangan from master_pc");
        while ($q && ($r = mysqli_fetch_assoc($q))) {
            $kode = strtoupper(trim((string) $r['kode_pc']));
            if ($kode === '') { continue; }
            $peta[$kode] = $kode;
            foreach (array('id_pc', 'nama_pc', 'keterangan') as $k) {
                $v = strtoupper(trim((string) $r[$k]));
                if ($v !== '' && !isset($peta[$v])) { $peta[$v] = $kode; }
            }
        }
    }

    $v = strtoupper(trim((string) $nilai));
    return ($v !== '' && isset($peta[$v])) ? $peta[$v] : '';
}

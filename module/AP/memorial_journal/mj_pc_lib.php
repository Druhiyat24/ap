<?php
/* ============================================================================
   mj_pc_lib.php - SATU tempat untuk urusan Profit Center di jurnal HRIS.

   Dibuat 2 Des 2026, saat HRIS menambah dua profit center:
   FKG (PT. FU KWOK KNITTING & GARMENT) dan TJ (PT. TEEJAY MAURITIUS).

   ATURANNYA - ditetapkan user 2 Des 2026, setelah percobaan pertama salah:

       PEMBUKUAN ERP TETAP HANYA MENGENAL DUA PROFIT CENTER.

   Yang berubah dari FKG & TJ cuma COA-nya: seluruh COA cost center FKG/TJ di
   HRIS diisi 1.34.99 PIUTANG LAIN-LAIN, karena upah orangnya dibayar lebih
   dulu lalu ditagihkan - bukan beban. Profit center-nya ikut buku yang
   menanggung:

       TJ        ->  NAK
       selain TJ ->  NAG      (termasuk FKG)

   Jadi FKG & TJ TIDAK ditambahkan ke master_pc ERP. Kalau ditambahkan,
   seluruh menu yang hanya mengenal dua keranjang akan diam-diam membuang
   angkanya - Bank Out/In, Cash, Petty Cash, Financial Statement
   (total_all = total_nag + total_nak), dan bahkan kotak total di layar
   Memorial Journal ini sendiri (if pc === 'NAG' / if pc === 'NAK').

   HRIS hanya boleh DIBACA, jadi pemetaannya dikerjakan di sisi ERP: di query
   (mj_pc_erp_sql) dan di penyimpanan (mj_pc_kode). Dua-duanya di berkas ini
   supaya tidak bisa berbeda.
   ============================================================================ */

/* Kode profit center untuk pembukuan, dalam bentuk EKSPRESI SQL.

   Dikembalikan sebagai teks SQL karena querynya jalan di HRIS ($conn3) yang
   tidak punya master_pc - pemetaannya harus ikut menempel di query.

   Dipasang di SELECT sekaligus di GROUP BY. Kalau hanya di SELECT, baris FKG
   tidak MENYATU dengan baris NAG: yang muncul dua baris berbeda yang
   dua-duanya berisi 'NAG'.

   Idempoten (NAG->NAG, NAK->NAK), jadi aman kalau kebetulan terpasang
   berlapis atas nilai yang sudah dipetakan. */
function mj_pc_erp_sql($kolom = 'id_pc')
{
    $k = "UPPER(TRIM(" . $kolom . "))";
    return "IF(" . $k . " = 'TJ' OR " . $k . " = 'NAK', 'NAK', 'NAG')";
}

/* Sebutan PC di keterangan jurnal, dalam bentuk ekspresi SQL.

   GARMENT/KNITTING dipertahankan: dua sebutan itu sudah lama dipakai di
   keterangan jurnal dan dicari orang. Karena jalan di atas mj_pc_erp_sql(),
   baris FKG berketerangan "(GARMENT)" dan TJ "(KNITTING)" - bukan "(FKG)". */
function mj_pc_label_sql($kolom = 'id_pc')
{
    return "IF(" . mj_pc_erp_sql($kolom) . " = 'NAK', 'KNITTING', 'GARMENT')";
}

/* Nama panjang PC untuk kolom "Profit Center" di layar, sebagai ekspresi SQL.

   Namanya tidak ditulis mati: dibaca dari b_master_cc HRIS sendiri, dipilih
   nama yang PALING BANYAK dipakai per id_pc - di sana masih ada satu baris
   lama bernama 'PT NIRWANA ALABARE GARMENT' yang bukan sebutan resminya.

   Perlu dipetakan juga, bukan dibiarkan apa adanya: baris FKG yang menyatu ke
   NAG tidak boleh menampilkan 'PT. FU KWOK KNITTING & GARMENT' sementara kode
   PC-nya NAG, dan pada baris gabungan nama mana yang terpakai jadi
   untung-untungan. */
function mj_pc_nama_sql($conn, $kolom = 'id_pc')
{
    static $nama = null;

    if ($nama === null) {
        $nama = array();
        $q = mysqli_query($conn, "select id_pc, profit_center, count(*) n
                                    from b_master_cc
                                   where id_pc in ('NAG','NAK')
                                     and profit_center is not null and profit_center <> ''
                                   group by id_pc, profit_center
                                   order by n desc");
        while ($q && ($r = mysqli_fetch_assoc($q))) {
            $k = strtoupper(trim((string) $r['id_pc']));
            if (!isset($nama[$k])) { $nama[$k] = trim((string) $r['profit_center']); }
        }
    }

    // Kalau masternya tak terbaca, kodenya saja yang dipakai - lebih baik
    // "NAG" di kolom itu daripada kolom kosong.
    $nag = isset($nama['NAG']) ? $nama['NAG'] : 'NAG';
    $nak = isset($nama['NAK']) ? $nama['NAK'] : 'NAK';

    return "IF(" . mj_pc_erp_sql($kolom) . " = 'NAK', '"
         . mysqli_real_escape_string($conn, $nak) . "', '"
         . mysqli_real_escape_string($conn, $nag) . "')";
}

/* Ubah nilai PC apa pun (kode ATAU nama) menjadi kode yang dipakai pembukuan.
   Ini sisi PHP dari aturan yang sama dengan mj_pc_erp_sql().

   Menerima dua bentuk karena sumbernya memang berbeda-beda: baris dari layar
   membawa id_pc ('NAG') sekaligus profit_center ('NIRWANA ALABARE GARMENT').

   Mengembalikan '' kalau benar-benar tidak dikenal - pemanggilnya yang
   memutuskan. Jangan pernah menyimpan nilai mentah: seluruh laporan
   menyambung PC lewat master_pc.kode_pc, jadi nilai lain berarti kolom PC
   yang tidak pernah kena saringan. */
function mj_pc_kode($conn, $nilai)
{
    static $peta = null;

    $v = strtoupper(trim((string) $nilai));
    if ($v === '') { return ''; }

    // Kode yang dikenal HRIS - langsung, tanpa perlu master apa pun. FKG & TJ
    // memang TIDAK ada di master_pc ERP, dan itu disengaja.
    if ($v === 'NAK' || $v === 'TJ')  { return 'NAK'; }
    if ($v === 'NAG' || $v === 'FKG') { return 'NAG'; }

    // Sisanya berupa nama. Cari kodenya di master_pc, lalu jalankan aturan
    // yang sama atas kode itu.
    if ($peta === null) {
        $peta = array();
        $q = mysqli_query($conn, "select kode_pc, id_pc, nama_pc, keterangan from master_pc");
        while ($q && ($r = mysqli_fetch_assoc($q))) {
            $kode = strtoupper(trim((string) $r['kode_pc']));
            if ($kode === '') { continue; }
            $peta[$kode] = $kode;
            foreach (array('id_pc', 'nama_pc', 'keterangan') as $k) {
                $x = strtoupper(trim((string) $r[$k]));
                if ($x !== '' && !isset($peta[$x])) { $peta[$x] = $kode; }
            }
        }
    }

    if (!isset($peta[$v])) { return ''; }

    return ($peta[$v] === 'NAK' || $peta[$v] === 'TJ') ? 'NAK' : 'NAG';
}

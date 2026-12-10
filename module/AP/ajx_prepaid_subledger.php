<?php
/* ============================================================================
   Isi tabel SUB LEDGER - PREPAID EXPENSE (DataTables).

   Balikannya { "data": [ [ ...23 kolom... ], ... ] } - satu baris = satu array
   23 elemen, URUTANNYA HARUS SAMA dgn kepala tabel di prepaid_subledger.php:

      0 Bank Out No | 1 Bank Out Date | 2 Prepaid COA | 3 Profit Center
      4 Start Amortization | 5 End Amortization
      Beginning    :  6 Currency |  7 Amount OCY |  8 Eqv IDR
      Addition     :  9 Currency | 10 Amount OCY | 11 Eqv IDR
      Amortization : 12 Currency | 13 Amount OCY | 14 Eqv IDR
      Adjustment   : 15 Doc No | 16 Date | 17 Currency | 18 Amount OCY | 19 Eqv IDR
      Ending       : 20 Currency | 21 Amount OCY | 22 Eqv IDR

TIGA KOLOM MILIK REGISTRASI SENGAJA TIDAK IKUT - nomor registrasi, tanggal
   registrasi dan keterangan (diminta pemakai 2 Des 2026, satu per satu:
   "di sub ledger ngga perlu nomor regis", "tidak perlu ada keterangan saja",
   "reg date juga tidak perlu"). Yang dikenali orang waktu mencocokkan ke buku
   besar memang nomor Bank Out-nya; ketiganya tetap bisa dibaca di menu Asset
   Registration lewat nomor Bank Out yang sama.

START & END AMORTIZATION DIKEMBALIKAN 10 Des 2026. Dua kolom itu sempat
   dibuang 2 Des ("start date end date dimenu subledger tidak perlu"), lalu
   diminta lagi - dan sekarang memang dibutuhkan: sejak baris yang
   amortisasinya mulai sebelum Bank Out ikut ditampilkan, dua tanggal inilah
   yang menjelaskan kenapa sebuah baris bisa ber-Ending minus.

KEEMPAT KOLOM PERTAMA ITU DIBEKUKAN di layar - urutannya jangan ditukar
   tanpa ikut membetulkan lebar bekunya di prepaid_subledger.php, karena
   geseran tiap kolom beku dihitung dari lebar kolom di sebelah kirinya.

   Angkanya dikirim MENTAH (float), bukan sudah diformat: yang memformat
   layarnya, dan baris GRAND TOTAL menjumlah dari angka yang sama. Kalau yang
   dikirim teks ber-koma, penjumlahannya harus menebak-nebak lagi.

   Hitungannya TIDAK ditulis di sini - ada di prepaid_subledger_lib.php,
   berkas yang sama dipakai Excel.
   ============================================================================ */
include '../../conn/conn.php';
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/prepaid_subledger_lib.php';

if (!ppd_tabel_ada($conn1)) {
    echo json_encode(array('data' => array(), 'pesan' => 'Table ap_prepaid_reg_h does not exist yet. Run the migration first.'));
    exit;
}

$f_coa   = isset($_POST['coa']) ? trim($_POST['coa']) : '';
$f_dari  = ppd_tgl_in(isset($_POST['start_date']) ? $_POST['start_date'] : '');
$f_samp  = ppd_tgl_in(isset($_POST['end_date'])   ? $_POST['end_date']   : '');
if (!$f_dari)  { $f_dari = date('Y-m-01'); }
if (!$f_samp)  { $f_samp = date('Y-m-t'); }

/* Lantai 1 Des 2026 (PPD_CUT_OFF) diulang DI SERVER, tidak percaya layar:
   kunci di datepicker gampang dilewati dgn mengirim POST/GET langsung. */
$lantai = ppd_dari_efektif($f_dari);
/* $f_samp hanya ikut didorong kalau IA SENDIRI di bawah CUT-OFF -
   itu tandanya seluruh rentangnya sebelum cut-off. Rentang yang memang
   TERBALIK (dua-duanya sudah di atas cut-off) sengaja dibiarkan salah
   supaya tetap ditolak, bukan dibetulkan diam-diam. */
if ($f_samp && $f_samp < PPD_CUT_OFF) { $f_samp = PPD_CUT_OFF; }
$f_dari = $lantai;

$baris = psl_baris($conn1, $f_dari, $f_samp, array('coa' => $f_coa));

/* Satu penyaring untuk SEMUA kolom tanggal. Tanggal kosong bisa datang sbg
   NULL, '' atau '0000-00-00' - yang terakhir lolos kalau cuma diperiksa
   truthy, dan date() akan mencetaknya jadi 01 Jan 1970. */
$tgl = function ($v) {
    return (!empty($v) && $v != '0000-00-00') ? date('d M Y', strtotime($v)) : '-';
};

$data = array();
foreach ($baris as $b) {
    $data[] = array(
        $b['no_bankout'],
        $tgl($b['bankout_date']),
        $b['no_coa'] . ($b['coa_nama'] !== '' ? ' - ' . $b['coa_nama'] : ''),
        $b['profit_center'] !== '' ? $b['profit_center'] : '-',
        $tgl($b['start_date']),
        $tgl($b['end_date']),

        $b['curr'], (float) $b['beg_ocy'], (float) $b['beg_idr'],
        $b['curr'], (float) $b['add_ocy'], (float) $b['add_idr'],
        $b['curr'], (float) $b['amo_ocy'], (float) $b['amo_idr'],
        $b['adj_doc']  !== '' ? $b['adj_doc'] : '-',
        $tgl($b['adj_date']),
        $b['curr'], (float) $b['adj_ocy'], (float) $b['adj_idr'],
        $b['curr'], (float) $b['end_ocy'], (float) $b['end_idr'],

    );
}

echo json_encode(array('data' => $data));

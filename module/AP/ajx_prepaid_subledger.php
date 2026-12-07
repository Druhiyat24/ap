<?php
/* ============================================================================
   Isi tabel SUB LEDGER - PREPAID EXPENSE (DataTables).

   Balikannya { "data": [ [ ...21 kolom... ], ... ] } - satu baris = satu array
   21 elemen, URUTANNYA HARUS SAMA dgn kepala tabel di prepaid_subledger.php:

      0 Bank Out No | 1 Bank Out Date | 2 Prepaid COA | 3 Profit Center
      Beginning    :  4 Currency |  5 Amount OCY |  6 Eqv IDR
      Addition     :  7 Currency |  8 Amount OCY |  9 Eqv IDR
      Amortization : 10 Currency | 11 Amount OCY | 12 Eqv IDR
      Adjustment   : 13 Doc No | 14 Date | 15 Currency | 16 Amount OCY | 17 Eqv IDR
      Ending       : 18 Currency | 19 Amount OCY | 20 Eqv IDR

TIGA KOLOM MILIK REGISTRASI SENGAJA TIDAK IKUT - nomor registrasi, tanggal
   registrasi dan keterangan (diminta pemakai 2 Des 2026, satu per satu:
   "di sub ledger ngga perlu nomor regis", "tidak perlu ada keterangan saja",
   "reg date juga tidak perlu"). Yang dikenali orang waktu mencocokkan ke buku
   besar memang nomor Bank Out-nya; ketiganya tetap bisa dibaca di menu Asset
   Registration lewat nomor Bank Out yang sama. Begitu juga Start & End
   amortisasinya ("start date end date dimenu subledger tidak perlu").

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

$data = array();
foreach ($baris as $b) {
    $data[] = array(
        $b['no_bankout'],
        $b['bankout_date'] ? date('d M Y', strtotime($b['bankout_date'])) : '-',
        $b['no_coa'] . ($b['coa_nama'] !== '' ? ' - ' . $b['coa_nama'] : ''),
        $b['profit_center'] !== '' ? $b['profit_center'] : '-',

        $b['curr'], (float) $b['beg_ocy'], (float) $b['beg_idr'],
        $b['curr'], (float) $b['add_ocy'], (float) $b['add_idr'],
        $b['curr'], (float) $b['amo_ocy'], (float) $b['amo_idr'],
        $b['adj_doc']  !== '' ? $b['adj_doc'] : '-',
        $b['adj_date'] !== '' ? date('d M Y', strtotime($b['adj_date'])) : '-',
        $b['curr'], (float) $b['adj_ocy'], (float) $b['adj_idr'],
        $b['curr'], (float) $b['end_ocy'], (float) $b['end_idr'],

    );
}

echo json_encode(array('data' => $data));

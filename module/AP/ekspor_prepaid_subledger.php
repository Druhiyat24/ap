<?php
/* ============================================================================
   EKSPOR EXCEL - SUB LEDGER : PREPAID EXPENSE

   Isinya PERSIS apa yang sedang tampil di layar: saringan Prepaid COA, From
   dan To dibawa apa adanya, dan barisnya dibaca lewat psl_baris() - fungsi
   yang SAMA dipakai layarnya. Jadi hasil ekspor tidak mungkin memuat angka
   yang berbeda dari tabelnya.

   BENTUKNYA MENIRU ekspor_ppn_masukan.php (diminta pemakai 2 Des 2026:
   "export excel juga sama ya seperti vat in ... styling di excel nya untuk
   border"), termasuk tiga keputusan yang ada alasannya di sana:

     1. KEPALA DUA BARIS TANPA MERGE CELL. Nama grup ditulis di sel PERTAMA
        tiap grup, sel grup lainnya dibiarkan kosong, dan wrapText dimatikan
        supaya tulisannya meluber - kelihatannya seperti sel gabungan padahal
        bukan. Sel gabungan membuat berkasnya susah di-filter/di-pivot dan
        sering kacau di aplikasi selain Excel.
     2. GARIS DI SELURUH AREA TABEL, lalu garis tegak DI DALAM tiap grup
        kepala dihapus - itu yang membuat judul grup terbaca menyatu.
     3. ANGKA DITULIS SEBAGAI ANGKA, bukan teks berformat, supaya bisa
        langsung dijumlah dan di-pivot. Nomor dokumen sebaliknya dipaksa teks
        supaya tidak diubah Excel jadi notasi ilmiah.

   Writer-nya Xls, BUKAN Xlsx - lingkungan ini tidak selalu memuat ekstensi
   zip.

   Peta kolom:
     A Bank Out No | B Bank Out Date | C Prepaid COA | D Profit Center
     E Start Amortization | F End Amortization
     G-I Beginning | J-L Addition | M-O Amortization
     P-T Adjustment | U-W Ending
   ============================================================================ */
session_start();
if (!isset($_SESSION['username']) || trim((string) $_SESSION['username']) === '') {
    http_response_code(403);
    echo 'Please log in first.';
    exit;
}

require '../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

include '../../conn/conn.php';
require __DIR__ . '/prepaid_subledger_lib.php';
ini_set('memory_limit', '1024M');

if (!ppd_tabel_ada($conn1)) {
    http_response_code(409);
    echo 'Table ap_prepaid_reg_h does not exist yet. Run the migration first.';
    exit;
}

/* Tombol Export mengirim POST (lihat fetch() di prepaid_subledger.php); GET
   tetap dilayani supaya tautan lama & uji manual lewat alamat tetap jalan. */
$ambil  = function ($k) { return isset($_POST[$k]) ? $_POST[$k] : (isset($_GET[$k]) ? $_GET[$k] : ''); };
$f_coa  = trim((string) $ambil('coa'));
$f_dari = ppd_tgl_in($ambil('from'));
$f_samp = ppd_tgl_in($ambil('to'));
if (!$f_dari) { $f_dari = date('Y-m-01'); }
if (!$f_samp) { $f_samp = date('Y-m-t'); }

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
$COA   = ppd_coa_prepaid($conn1);

$ss = new Spreadsheet();
$sh = $ss->getActiveSheet();
$sh->setTitle('PREPAID EXPENSE');

/* ---- Judul & periode (teks polos, tanpa merge) ---- */
$sh->setCellValue('A1', 'SUB LEDGER - PREPAID EXPENSE');
$sh->setCellValue('A2', 'Period : ' . date('d M Y', strtotime($f_dari)) . ' s/d ' . date('d M Y', strtotime($f_samp))
    . '   |   ' . ($f_coa !== '' ? ($f_coa . (isset($COA[$f_coa]) ? ' - ' . $COA[$f_coa] : '')) : 'All prepaid COA'));
$sh->getStyle('A1')->getFont()->setBold(true)->setSize(12);

$H  = 4;   // baris nama grup
$H2 = 5;   // baris sub-kolom
$R0 = 6;   // data mulai di sini

$barisGrup = array(
    'A' => 'Bank Out No', 'B' => 'Bank Out Date', 'C' => 'Prepaid COA', 'D' => 'Profit Center',
    'E' => 'Start Amortization', 'F' => 'End Amortization',
    'G' => 'Beginning Balance', 'J' => 'Addition', 'M' => 'Amortization',
    'P' => 'Adjustment', 'U' => 'Ending Balance',
);
foreach ($barisGrup as $c => $t) { $sh->setCellValue($c . $H, $t); }

$barisSub = array(
    'G' => 'Currency', 'H' => 'Amount OCY', 'I' => 'Eqv IDR',
    'J' => 'Currency', 'K' => 'Amount OCY', 'L' => 'Eqv IDR',
    'M' => 'Currency', 'N' => 'Amount OCY', 'O' => 'Eqv IDR',
    'P' => 'Doc No', 'Q' => 'Date', 'R' => 'Currency', 'S' => 'Amount OCY', 'T' => 'Eqv IDR',
    'U' => 'Currency', 'V' => 'Amount OCY', 'W' => 'Eqv IDR',
);
foreach ($barisSub as $c => $t) { $sh->setCellValue($c . $H2, $t); }

$sh->getStyle("A$H:W$H2")->getFont()->setBold(true);
$sh->getStyle("A$H:W$H2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)
   ->setVertical(Alignment::VERTICAL_TOP)->setWrapText(false);

/* ---- Isi data ---- */
$STR = DataType::TYPE_STRING;
$tgl = function ($v) { return (!empty($v) && $v != '0000-00-00') ? date('d-M-Y', strtotime($v)) : ''; };

$r = $R0;
foreach ($baris as $b) {
    $sh->setCellValueExplicit('A' . $r, (string) $b['no_bankout'], $STR);
    $sh->setCellValue('B' . $r, $tgl($b['bankout_date']));
    $sh->setCellValueExplicit('C' . $r, $b['no_coa'] . ($b['coa_nama'] !== '' ? ' - ' . $b['coa_nama'] : ''), $STR);
    $sh->setCellValue('D' . $r, $b['profit_center'] !== '' ? $b['profit_center'] : '-');
    $t_st = $tgl($b['start_date']);
    $t_en = $tgl($b['end_date']);
    $sh->setCellValue('E' . $r, $t_st !== '' ? $t_st : '-');
    $sh->setCellValue('F' . $r, $t_en !== '' ? $t_en : '-');

    $sh->setCellValue('G' . $r, $b['curr']);
    $sh->setCellValue('H' . $r, (float) $b['beg_ocy']);
    $sh->setCellValue('I' . $r, (float) $b['beg_idr']);

    $sh->setCellValue('J' . $r, $b['curr']);
    $sh->setCellValue('K' . $r, (float) $b['add_ocy']);
    $sh->setCellValue('L' . $r, (float) $b['add_idr']);

    $sh->setCellValue('M' . $r, $b['curr']);
    $sh->setCellValue('N' . $r, (float) $b['amo_ocy']);
    $sh->setCellValue('O' . $r, (float) $b['amo_idr']);

    $sh->setCellValueExplicit('P' . $r, $b['adj_doc'] !== '' ? $b['adj_doc'] : '-', $STR);
    $sh->setCellValue('Q' . $r, $b['adj_date'] !== '' ? $tgl($b['adj_date']) : '-');
    $sh->setCellValue('R' . $r, $b['curr']);
    $sh->setCellValue('S' . $r, (float) $b['adj_ocy']);
    $sh->setCellValue('T' . $r, (float) $b['adj_idr']);

    $sh->setCellValue('U' . $r, $b['curr']);
    $sh->setCellValue('V' . $r, (float) $b['end_ocy']);
    $sh->setCellValue('W' . $r, (float) $b['end_idr']);

    $r++;
}
$akhir = $r - 1;
if ($akhir < $R0) { $akhir = $R0; }   // tetap ada satu baris kosong utk digaris

/* ---- GRAND TOTAL: dari baris yang SAMA, lewat psl_total() ---- */
$T = psl_total($baris);
$BT = $r;
$sh->setCellValue('A' . $BT, 'GRAND TOTAL');
$sh->setCellValue('B' . $BT, count($baris) . ' row(s)');
$peta = array('H' => 'beg_ocy', 'I' => 'beg_idr', 'K' => 'add_ocy', 'L' => 'add_idr',
              'N' => 'amo_ocy', 'O' => 'amo_idr', 'S' => 'adj_ocy', 'T' => 'adj_idr',
              'V' => 'end_ocy', 'W' => 'end_idr');
foreach ($peta as $c => $k) { $sh->setCellValue($c . $BT, $T[$k]); }
$sh->getStyle("A$BT:W$BT")->getFont()->setBold(true);

/* ---- Format angka & perataan ---- */
$FMT = '#,##0.00_);(#,##0.00)';
foreach (array_keys($peta) as $c) {
    $sh->getStyle($c . $R0 . ':' . $c . $BT)->getNumberFormat()->setFormatCode($FMT);
}
foreach (array('A', 'C', 'P') as $c) {
    $sh->getStyle($c . $R0 . ':' . $c . $akhir)->getNumberFormat()->setFormatCode('@');
}
foreach (array('B', 'D', 'E', 'F', 'G', 'J', 'M', 'Q', 'R', 'U') as $c) {
    $sh->getStyle($c . $R0 . ':' . $c . $akhir)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

/* ---- GARIS ----
   Seluruh area tabel digaris tipis dulu (kepala + data + grand total), BARU
   garis yang tidak diinginkan dihapus: garis tegak di dalam tiap grup kepala,
   dan garis datar di blok kolom tunggal - dua-duanya supaya judulnya terbaca
   menyatu walaupun selnya tidak di-merge. */
$sh->getStyle("A$H:W$BT")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

$tanpaGarisTegak = array('borders' => array('vertical' => array('borderStyle' => Border::BORDER_NONE)));
foreach (array(array('G','I'), array('J','L'), array('M','O'), array('P','T'), array('U','W')) as $g) {
    $sh->getStyle($g[0] . $H . ':' . $g[1] . $H)->applyFromArray($tanpaGarisTegak);
}
$sh->getStyle('A' . $H . ':F' . $H2)
   ->applyFromArray(array('borders' => array('horizontal' => array('borderStyle' => Border::BORDER_NONE))));

/* Garis TEBAL di atas GRAND TOTAL dipasang PALING AKHIR. Kalau ditulis sebelum
   blok garis di atas, ia ikut tertimpa garis tipis - dan itulah yang terjadi
   di ekspor VAT In, di sana garisnya tidak pernah benar-benar tebal. */
$sh->getStyle("A$BT:W$BT")->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);

/* ---- Lebar kolom & kunci panel ---- */
foreach (range('A', 'W') as $c) { $sh->getColumnDimension($c)->setWidth(15); }
$sh->getColumnDimension('A')->setWidth(27);   // nomor Bank Out
$sh->getColumnDimension('C')->setWidth(34);   // COA + namanya
$sh->getColumnDimension('P')->setWidth(22);   // nomor jurnal adjustment

/* 6 kolom kiri + KEDUA baris kepala ikut terkunci, jadi waktu digulir ke kanan
   identitas barisnya tetap terbaca. Di Excel Start & End amortisasi IKUT beku
   (di layar tidak), karena di sini tidak ada ongkosnya - yang di layar dibatasi
   4 kolom supaya area yang bisa digeser tidak makin sempit. */
$sh->freezePane('G' . $R0);


$sebut = $f_dari . '_' . $f_samp . ($f_coa !== '' ? '_' . str_replace('.', '', $f_coa) : '');
$fname = 'SubLedger_Prepaid_Expense_' . $sebut . '.xls';

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: max-age=0');

(new Xls($ss))->save('php://output');

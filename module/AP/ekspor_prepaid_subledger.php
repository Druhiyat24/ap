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
     E Original Start   <- ditambah 7 Des 2026, SELURUH huruf sesudahnya bergeser
     F-H Beginning | I-K Addition | L-N Amortization
     O-S Adjustment | T-V Ending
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
    'E' => 'Original Start',
    'F' => 'Beginning Balance', 'I' => 'Addition', 'L' => 'Amortization',
    'O' => 'Adjustment', 'T' => 'Ending Balance',
);
foreach ($barisGrup as $c => $t) { $sh->setCellValue($c . $H, $t); }

$barisSub = array(
    'F' => 'Currency', 'G' => 'Amount OCY', 'H' => 'Eqv IDR',
    'I' => 'Currency', 'J' => 'Amount OCY', 'K' => 'Eqv IDR',
    'L' => 'Currency', 'M' => 'Amount OCY', 'N' => 'Eqv IDR',
    'O' => 'Doc No', 'P' => 'Date', 'Q' => 'Currency', 'R' => 'Amount OCY', 'S' => 'Eqv IDR',
    'T' => 'Currency', 'U' => 'Amount OCY', 'V' => 'Eqv IDR',
);
foreach ($barisSub as $c => $t) { $sh->setCellValue($c . $H2, $t); }

$sh->getStyle("A$H:V$H2")->getFont()->setBold(true);
$sh->getStyle("A$H:V$H2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)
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
    /* Ditulis EXPLICIT sbg teks: "Jun 2026" kalau dibiarkan bisa diubah Excel
       jadi tanggal 1 Jun 2026 waktu berkasnya dibuka. */
    $sh->setCellValueExplicit('E' . $r, (string) $b['mulai_asli'], $STR);

    $sh->setCellValue('F' . $r, $b['curr']);
    $sh->setCellValue('G' . $r, (float) $b['beg_ocy']);
    $sh->setCellValue('H' . $r, (float) $b['beg_idr']);

    $sh->setCellValue('I' . $r, $b['curr']);
    $sh->setCellValue('J' . $r, (float) $b['add_ocy']);
    $sh->setCellValue('K' . $r, (float) $b['add_idr']);

    $sh->setCellValue('L' . $r, $b['curr']);
    $sh->setCellValue('M' . $r, (float) $b['amo_ocy']);
    $sh->setCellValue('N' . $r, (float) $b['amo_idr']);

    $sh->setCellValueExplicit('O' . $r, $b['adj_doc'] !== '' ? $b['adj_doc'] : '-', $STR);
    $sh->setCellValue('P' . $r, $b['adj_date'] !== '' ? $tgl($b['adj_date']) : '-');
    $sh->setCellValue('Q' . $r, $b['curr']);
    $sh->setCellValue('R' . $r, (float) $b['adj_ocy']);
    $sh->setCellValue('S' . $r, (float) $b['adj_idr']);

    $sh->setCellValue('T' . $r, $b['curr']);
    $sh->setCellValue('U' . $r, (float) $b['end_ocy']);
    $sh->setCellValue('V' . $r, (float) $b['end_idr']);

    $r++;
}
$akhir = $r - 1;
if ($akhir < $R0) { $akhir = $R0; }   // tetap ada satu baris kosong utk digaris

/* ---- GRAND TOTAL: dari baris yang SAMA, lewat psl_total() ---- */
$T = psl_total($baris);
$BT = $r;
$sh->setCellValue('A' . $BT, 'GRAND TOTAL');
$sh->setCellValue('B' . $BT, count($baris) . ' row(s)');
$peta = array('G' => 'beg_ocy', 'H' => 'beg_idr', 'J' => 'add_ocy', 'K' => 'add_idr',
              'M' => 'amo_ocy', 'N' => 'amo_idr', 'R' => 'adj_ocy', 'S' => 'adj_idr',
              'U' => 'end_ocy', 'V' => 'end_idr');
foreach ($peta as $c => $k) { $sh->setCellValue($c . $BT, $T[$k]); }
$sh->getStyle("A$BT:V$BT")->getFont()->setBold(true);

/* ---- Format angka & perataan ---- */
$FMT = '#,##0.00_);(#,##0.00)';
foreach (array_keys($peta) as $c) {
    $sh->getStyle($c . $R0 . ':' . $c . $BT)->getNumberFormat()->setFormatCode($FMT);
}
foreach (array('A', 'C', 'E', 'O') as $c) {
    $sh->getStyle($c . $R0 . ':' . $c . $akhir)->getNumberFormat()->setFormatCode('@');
}
foreach (array('B', 'D', 'E', 'F', 'I', 'L', 'P', 'Q', 'T') as $c) {
    $sh->getStyle($c . $R0 . ':' . $c . $akhir)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

/* ---- GARIS ----
   Seluruh area tabel digaris tipis dulu (kepala + data + grand total), BARU
   garis yang tidak diinginkan dihapus: garis tegak di dalam tiap grup kepala,
   dan garis datar di blok kolom tunggal - dua-duanya supaya judulnya terbaca
   menyatu walaupun selnya tidak di-merge. */
$sh->getStyle("A$H:V$BT")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

$tanpaGarisTegak = array('borders' => array('vertical' => array('borderStyle' => Border::BORDER_NONE)));
foreach (array(array('F','H'), array('I','K'), array('L','N'), array('O','S'), array('T','V')) as $g) {
    $sh->getStyle($g[0] . $H . ':' . $g[1] . $H)->applyFromArray($tanpaGarisTegak);
}
$sh->getStyle('A' . $H . ':E' . $H2)
   ->applyFromArray(array('borders' => array('horizontal' => array('borderStyle' => Border::BORDER_NONE))));

/* Garis TEBAL di atas GRAND TOTAL dipasang PALING AKHIR. Kalau ditulis sebelum
   blok garis di atas, ia ikut tertimpa garis tipis - dan itulah yang terjadi
   di ekspor VAT In, di sana garisnya tidak pernah benar-benar tebal. */
$sh->getStyle("A$BT:V$BT")->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);

/* ---- Lebar kolom & kunci panel ---- */
foreach (range('A', 'V') as $c) { $sh->getColumnDimension($c)->setWidth(15); }
$sh->getColumnDimension('A')->setWidth(27);   // nomor Bank Out
$sh->getColumnDimension('C')->setWidth(34);   // COA + namanya
$sh->getColumnDimension('O')->setWidth(22);   // nomor jurnal adjustment

/* 5 kolom kiri + KEDUA baris kepala ikut terkunci, jadi waktu digulir ke kanan
   identitas barisnya tetap terbaca. Di LAYAR yang beku tetap 4 (berhenti di
   Profit Center, diminta pemakai) - di Excel kolom Original Start ikut, karena
   di sana tidak ada biaya tata letak untuk itu. */
$sh->freezePane('F' . $R0);


$sebut = $f_dari . '_' . $f_samp . ($f_coa !== '' ? '_' . str_replace('.', '', $f_coa) : '');
$fname = 'SubLedger_Prepaid_Expense_' . $sebut . '.xls';

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: max-age=0');

(new Xls($ss))->save('php://output');

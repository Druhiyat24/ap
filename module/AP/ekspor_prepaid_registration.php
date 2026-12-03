<?php
/* ============================================================================
   EKSPOR EXCEL - PREPAID EXPENSE > ASSET REGISTRATION

   Tombol "Excel" di prepaid_registration.php. Isinya PERSIS apa yang sedang
   tampil di layar: saringan Bank Account, Status, Date From dan Date To
   dibawa apa adanya lewat URL, dan daftarnya dibaca lewat ppd_daftar() -
   fungsi yang SAMA dipakai halamannya. Jadi hasil ekspor tidak mungkin
   memuat dokumen yang berbeda dari tabelnya.

   DUA LEMBAR, bukan satu:
     REGISTRATION  satu baris per registrasi, termasuk kolom yang di layar
                   disembunyikan ke baris rincian (Description, COA, Days,
                   Currency/Rate) - di Excel tidak ada alasan menyembunyikan.
     ALLOCATION    satu baris per alokasi cost center, bertaut ke lembar
                   pertama lewat Registration No.
   Dipisah karena satu registrasi bisa punya banyak alokasi; kalau dipaksa
   satu lembar, kolom uang registrasinya akan terhitung berkali-kali waktu
   dijumlah orang.

   Writer-nya Xls, BUKAN Xlsx - alasan yang sama dgn ekspor_bpjs_detail.php:
   lingkungan ini tidak selalu memuat ekstensi zip.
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
use PhpOffice\PhpSpreadsheet\Cell\DataType;

include '../../conn/conn.php';
require __DIR__ . '/prepaid_lib.php';
ini_set('memory_limit', '1024M');

if (!ppd_tabel_ada($conn1)) {
    http_response_code(409);
    echo 'Table ap_prepaid_reg_h does not exist yet. Run the migration first.';
    exit;
}

/* ---- Saringan: sama persis dgn prepaid_registration.php ----
   Tanggalnya lewat ppd_tgl_in() karena kotak tanggal di layar memakai skin
   datepicker aplikasi ("01 Nov 2026"), bukan <input type="date">. Fungsi itu
   menerima kedua bentuk, jadi tautan lama tetap jalan. */
$f_bank   = isset($_GET['bank']) ? trim($_GET['bank']) : '';
$f_st     = (isset($_GET['st']) && in_array($_GET['st'], array('Post', 'Cancel'), true)) ? $_GET['st'] : '';
$f_coa    = isset($_GET['coa']) ? trim($_GET['coa']) : '';
$f_dari   = ppd_tgl_in(isset($_GET['from']) ? $_GET['from'] : '');
$f_sampai = ppd_tgl_in(isset($_GET['to']) ? $_GET['to'] : '');

$baris = ppd_daftar($conn1, array(
    'coa' => $f_coa, 'status' => $f_st, 'bank' => $f_bank,
    'dari' => $f_dari, 'sampai' => $f_sampai,
));

if (!count($baris)) {
    http_response_code(404);
    echo 'No registration matches the current filter.';
    exit;
}

/* Nama COA prepaid - dibaca sekali, bukan per baris. */
$COA = ppd_coa_prepaid($conn1);

$ss = new Spreadsheet();

/* ===================================================== LEMBAR 1: REGISTRASI */
$sh = $ss->getActiveSheet();
$sh->setTitle('REGISTRATION');

$judul1 = array('Registration No.', 'Registration Date', 'BK No.', 'Bank Out Date', 'PV Ref.',
    'Profit Center', 'Prepaid COA', 'Prepaid COA Name', 'Currency', 'Rate',
    'Amount (Doc)', 'Total Amount (IDR)', 'Start Amortization', 'End Amortization', 'Days',
    'Status', 'Description', 'Created By', 'Created Date');
/* Kolom yang isinya ANGKA - sisanya ditulis sebagai teks supaya nomor
   dokumen panjang tidak diubah Excel jadi notasi ilmiah. */
$angka1 = array(10, 11, 12, 15);   // Rate, Amount, Total, Days (0-based)

$c = 'A';
foreach ($judul1 as $h) { $sh->setCellValue($c . '1', $h); $c++; }

$r = 2;
foreach ($baris as $b) {
    $nilai = array(
        $b['no_reg'], $b['reg_date'], $b['no_bankout'], (string)$b['bankout_date'], (string)$b['reff_doc'],
        (string)$b['profit_center'], $b['no_coa'],
        isset($COA[$b['no_coa']]) ? $COA[$b['no_coa']] : '',
        $b['curr'], (float)$b['rate'],
        (float)$b['amount'], (float)$b['amount_idr'],
        (string)$b['start_date'], (string)$b['end_date'], (int)$b['days'],
        ppd_status($b), (string)$b['keterangan'], (string)$b['create_by'], (string)$b['create_date'],
    );
    $c = 'A';
    foreach ($nilai as $i => $v) {
        if (in_array($i, $angka1, true)) { $sh->setCellValue($c . $r, $v); }
        else { $sh->setCellValueExplicit($c . $r, (string)$v, DataType::TYPE_STRING); }
        $c++;
    }
    $r++;
}
$akhir1 = $r - 1;
$kol1   = chr(ord('A') + count($judul1) - 1);

$sh->getStyle('A1:' . $kol1 . '1')->getFont()->setBold(true);
$sh->getStyle('A1:' . $kol1 . '1')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
if ($akhir1 >= 2) {
    $sh->getStyle('K2:L' . $akhir1)->getNumberFormat()->setFormatCode('#,##0.00_);(#,##0.00)');
    $sh->getStyle('J2:J' . $akhir1)->getNumberFormat()->setFormatCode('#,##0.0000');
}
foreach (range('A', $kol1) as $x) { $sh->getColumnDimension($x)->setWidth(18); }
$sh->getColumnDimension('H')->setWidth(32);   // nama COA
$sh->getColumnDimension('Q')->setWidth(40);   // description
$sh->freezePane('A2');

/* ====================================================== LEMBAR 2: ALOKASI */
$sh2 = $ss->createSheet();
$sh2->setTitle('ALLOCATION');

$judul2 = array('Registration No.', 'No.', 'Expense COA', 'Expense COA Name',
    'Cost Center', 'Cost Center Name', 'Allocation Method', 'Input Value',
    'Amount (IDR)', 'Percentage', 'Description');
$angka2 = array(7, 8, 9);

$c = 'A';
foreach ($judul2 as $h) { $sh2->setCellValue($c . '1', $h); $c++; }

$r = 2;
foreach ($baris as $b) {
    $total = (float)$b['amount_idr'];
    $urut = 0;
    foreach ($b['rincian'] as $d) {
        $urut++;
        $amt = (float)$d['amount_idr'];
        $nilai = array(
            $b['no_reg'], $urut, $d['coa_exp'], (string)$d['coa_nama'],
            $d['no_cc'], (string)$d['cc_nama'], $d['alloc_mode'],
            (float)$d['input_val'], $amt,
            ($total > 0) ? round($amt / $total * 100, 2) : 0,
            (string)$d['keterangan'],
        );
        $c = 'A';
        foreach ($nilai as $i => $v) {
            if (in_array($i, $angka2, true) || $i === 1) { $sh2->setCellValue($c . $r, $v); }
            else { $sh2->setCellValueExplicit($c . $r, (string)$v, DataType::TYPE_STRING); }
            $c++;
        }
        $r++;
    }
}
$akhir2 = $r - 1;
$kol2   = chr(ord('A') + count($judul2) - 1);

$sh2->getStyle('A1:' . $kol2 . '1')->getFont()->setBold(true);
$sh2->getStyle('A1:' . $kol2 . '1')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
if ($akhir2 >= 2) {
    $sh2->getStyle('I2:I' . $akhir2)->getNumberFormat()->setFormatCode('#,##0.00_);(#,##0.00)');
    $sh2->getStyle('H2:H' . $akhir2)->getNumberFormat()->setFormatCode('#,##0.0000');
    $sh2->getStyle('J2:J' . $akhir2)->getNumberFormat()->setFormatCode('#,##0.00');
}
foreach (range('A', $kol2) as $x) { $sh2->getColumnDimension($x)->setWidth(18); }
$sh2->getColumnDimension('D')->setWidth(32);
$sh2->getColumnDimension('F')->setWidth(26);
$sh2->getColumnDimension('K')->setWidth(40);
$sh2->freezePane('A2');

$ss->setActiveSheetIndex(0);

/* Nama berkas menyebut rentangnya, supaya dua unduhan beda periode tidak
   saling menimpa di folder Downloads. */
$sebut = ($f_dari ? $f_dari : 'all') . '_' . ($f_sampai ? $f_sampai : 'all');
$fname = 'prepaid_registration_' . $sebut . '.xls';

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: max-age=0');

(new Xls($ss))->save('php://output');

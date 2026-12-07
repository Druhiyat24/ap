<?php
/* ============================================================================
   EKSPOR EXCEL - PREPAID EXPENSE > AMORTIZATION SCHEDULE

   Tombol "Excel" di prepaid_amortization.php. Rentang tanggalnya dibawa apa
   adanya lewat URL dan barisnya dibaca lewat ppd_jadwal() - fungsi yang SAMA
   dipakai halamannya, jadi hasil ekspor tidak mungkin berbeda dari layar.

   SATU lembar saja: satuan barisnya memang sudah satu alokasi cost center,
   tidak ada hubungan induk-anak yang perlu dipisah (lain dgn ekspor Asset
   Registration yang dua lembar).

   Kolom yang di layar dikolaps ke baris rincian (BK No., PV Ref., COA, Days,
   per hari) IKUT di sini - di Excel tidak ada alasan menyembunyikannya.

   Writer-nya Xls, BUKAN Xlsx: lingkungan ini tidak selalu memuat ekstensi zip.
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

/* Tautan ekspor dibentuk dari isi form halamannya, dan kotak tanggalnya
   memakai skin "dd M yyyy" - jadi yang datang "08 Nov 2026", bukan
   "2026-11-08". ppd_tgl_in() menerima kedua bentuk; fungsi yang sama dipakai
   halamannya supaya tidak mungkin ada yang mengurai dengan cara berbeda. */
$f_dari   = ppd_tgl_in(isset($_GET['from']) ? $_GET['from'] : '');
$f_sampai = ppd_tgl_in(isset($_GET['to']) ? $_GET['to'] : '');

/* Lantai 1 Des 2026 (PPD_CUT_OFF) diulang DI SERVER, tidak percaya layar:
   kunci di datepicker gampang dilewati dgn mengirim GET langsung. */
if ($f_dari) {
    $lantai = ppd_dari_efektif($f_dari);
    /* $f_sampai hanya ikut didorong kalau IA SENDIRI di bawah CUT-OFF -
       itu tandanya seluruh rentangnya sebelum cut-off. Rentang yang memang
       TERBALIK (dua-duanya sudah di atas cut-off) sengaja dibiarkan salah
       supaya tetap ditolak, bukan dibetulkan diam-diam. */
    if ($f_sampai && $f_sampai < PPD_CUT_OFF) { $f_sampai = PPD_CUT_OFF; }
    $f_dari = $lantai;
}

if (!$f_dari || !$f_sampai || $f_dari > $f_sampai) {
    http_response_code(400);
    echo 'Invalid period. Please fill in both dates, with Date From on or before Date To.';
    exit;
}

$baris = ppd_jadwal($conn1, $f_dari, $f_sampai);

if (!count($baris)) {
    http_response_code(404);
    echo 'No amortization falls within ' . date('d M Y', strtotime($f_dari))
       . ' to ' . date('d M Y', strtotime($f_sampai)) . '.';
    exit;
}

$ss = new Spreadsheet();
$sh = $ss->getActiveSheet();
$sh->setTitle('AMORTIZATION');

/* Dua baris kepala: baris 1 menyebut rentangnya, supaya berkas yang sudah
   terlepas dari layar tetap bisa dibaca orang lain tanpa menebak periodenya. */
$sh->setCellValue('A1', 'Amortization Schedule  ' . date('d M Y', strtotime($f_dari))
                      . '  to  ' . date('d M Y', strtotime($f_sampai))
                      . '   (straight line over calendar days)');
$sh->getStyle('A1')->getFont()->setBold(true);

/* Urutannya disamakan dgn layar: nomor registrasi di kolom pertama, lalu
   Reference yang isinya NOMOR BANK OUT. Kolom yang di layar tidak
   ditampilkan tetap ikut di sini. */
$judul = array('Registration No.', 'Reference (Bank Out)',
    'Cost Center Name', 'Cost Center', 'Description',
    'Start', 'End', 'Original Start', 'Allocated', 'Opening Scheduled Balance',
    'Period Amortization', 'Ending Scheduled Balance',
    'PV Ref.', 'Profit Center', 'Prepaid COA', 'Prepaid COA Name',
    'Expense COA', 'Expense COA Name', 'Days', 'Amount / Day');
/* 0-based, dan SUDAH bergeser satu sejak Original Start diselipkan di indeks 7
   (7 Des 2026). Kalau kolom disisipkan lagi, tiga hal ini harus ikut digeser
   bersama: $angka, kunci $t, dan rentang huruf kolom uang di bawah. */
$angka = array(8, 9, 10, 11, 18, 19);

$c = 'A';
foreach ($judul as $h) { $sh->setCellValue($c . '2', $h); $c++; }

$r = 3;
$t = array(8 => 0, 9 => 0, 10 => 0, 11 => 0);

foreach ($baris as $b) {
    $ket = trim((string)$b['alloc_ket']);
    if ($ket === '') { $ket = trim((string)$b['keterangan']); }

    $nilai = array(
        $b['no_reg'], $b['no_bankout'],
        (string)$b['cc_nama'], $b['no_cc'], $ket,
        $b['start_date'], $b['end_date'], $b['mulai_asli'],
        $b['alokasi'], $b['opening'], $b['periode'], $b['ending'],
        (string)$b['reff_doc'], (string)$b['profit_center'],
        $b['no_coa'], (string)$b['coa_prepaid_nama'],
        $b['coa_exp'], (string)$b['coa_exp_nama'],
        (int)$b['days'], $b['per_hari'],
    );

    $c = 'A';
    foreach ($nilai as $i => $v) {
        if (in_array($i, $angka, true)) {
            $sh->setCellValue($c . $r, $v);
            if (isset($t[$i])) { $t[$i] += (float)$v; }
        } else {
            $sh->setCellValueExplicit($c . $r, (string)$v, DataType::TYPE_STRING);
        }
        $c++;
    }
    $r++;
}
$akhir = $r - 1;
$kol   = chr(ord('A') + count($judul) - 1);

/* Baris jumlah - jumlah SELURUH rentang, sama dgn kaki tabel di layar. */
$sh->setCellValue('A' . $r, 'Total');
foreach ($t as $i => $v) { $sh->setCellValue(chr(ord('A') + $i) . $r, round($v, 2)); }
$sh->getStyle('A' . $r . ':' . $kol . $r)->getFont()->setBold(true);
$sh->getStyle('A' . $r . ':' . $kol . $r)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);

$sh->getStyle('A2:' . $kol . '2')->getFont()->setBold(true);
$sh->getStyle('A2:' . $kol . '2')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
/* Kolom uang I s/d L (Allocated, Opening, Period, Ending) + T (Amount/Day). */
$sh->getStyle('I3:L' . $r)->getNumberFormat()->setFormatCode('#,##0.00_);(#,##0.00)');
$sh->getStyle('T3:T' . $akhir)->getNumberFormat()->setFormatCode('#,##0.00_);(#,##0.00)');

foreach (range('A', $kol) as $x) { $sh->getColumnDimension($x)->setWidth(18); }
$sh->getColumnDimension('B')->setWidth(28);   // nomor Bank Out panjang
$sh->getColumnDimension('C')->setWidth(26);   // nama cost center
$sh->getColumnDimension('E')->setWidth(40);   // description
$sh->getColumnDimension('P')->setWidth(32);   // nama COA prepaid
$sh->getColumnDimension('R')->setWidth(32);   // nama COA beban
$sh->freezePane('A3');

$fname = 'prepaid_amortization_' . $f_dari . '_' . $f_sampai . '.xls';
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: max-age=0');

(new Xls($ss))->save('php://output');

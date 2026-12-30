<?php
/* ============================================================================
   ekspor_thr_detail.php - tombol "Export Excel" di tab THR Detail.
   Isinya sama dengan tab itu: satu baris per karyawan. Querynya dipakai
   bersama jurnalnya - lihat thr_detail_lib.php.
   Writer Xls (bukan Xlsx) karena ekstensi zip tidak selalu ada - sama
   dengan ekspor_bpjs_detail.php.
   ============================================================================ */
session_start();
if (!isset($_SESSION['username']) || trim((string) $_SESSION['username']) === '') {
    http_response_code(403);
    echo 'Please log in first.';
    exit;
}

require '../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;

include '../../../conn/conn.php';
require_once __DIR__ . '/thr_detail_lib.php';
ini_set('memory_limit', '1024M');

$tgl = thr_detail_tgl(isset($_GET['hris_date']) ? $_GET['hris_date'] : '');
if ($tgl === '') {
    http_response_code(400);
    echo 'Period is required. Please choose a Period Filter first.';
    exit;
}

$no_thr = thr_sudah_dijurnal($conn2, $tgl);
if ($no_thr !== '') {
    http_response_code(404);
    echo 'Period ' . date('F Y', strtotime($tgl)) . ' has already been journalised as ' . $no_thr . '.';
    exit;
}

$q = mysqli_query($conn3, thr_detail_sql($conn3, $tgl) . " ORDER BY t.enroll_id");
if ($q === false) {
    http_response_code(500);
    echo 'Failed to read HRIS data: ' . mysqli_error($conn3);
    exit;
}
if (mysqli_num_rows($q) === 0) {
    http_response_code(404);
    echo 'No THR data for ' . date('F Y', strtotime($tgl)) . '.';
    exit;
}

$kolom = thr_detail_kolom();
$uang  = thr_detail_kolom_uang();
$tglK  = thr_detail_kolom_tgl();

$ss = new Spreadsheet();
$sh = $ss->getActiveSheet();
$sh->setTitle('THR Detail');

// ---- judul kolom (baris 1, supaya gampang di-VLOOKUP / pivot) ----
$c = 'A';
foreach ($kolom as $judul) {
    $sh->setCellValue($c . '1', $judul);
    $c++;
}
$kolomTerakhir = chr(ord('A') + count($kolom) - 1);

// ---- isi: uang & Est Work Period sebagai angka, tanggal sebagai tanggal,
//      sisanya teks (supaya NIK tidak berubah bentuk) ----
$r = 2;
while ($row = mysqli_fetch_assoc($q)) {
    $c = 'A';
    foreach ($kolom as $nama => $judul) {
        $isi = isset($row[$nama]) ? $row[$nama] : '';
        if (in_array($nama, $uang, true) || $nama === 'est_bulan_thr' || $nama === 'enroll_id') {
            $sh->setCellValue($c . $r, (float) $isi);
        } elseif (in_array($nama, $tglK, true)) {
            $x = $isi ? XlsDate::stringToExcel(substr($isi, 0, 10)) : false;
            if ($x !== false) {
                $sh->setCellValue($c . $r, $x);
            }
        } else {
            $sh->setCellValueExplicit($c . $r, (string) $isi, DataType::TYPE_STRING);
        }
        $c++;
    }
    $r++;
}
$barisTerakhir = $r - 1;

// ---- rupa ----
$sh->getStyle('A1:' . $kolomTerakhir . '1')->getFont()->setBold(true);
$sh->getStyle('A1:' . $kolomTerakhir . $barisTerakhir)
   ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

$c = 'A';
foreach ($kolom as $nama => $judul) {
    if ($barisTerakhir >= 2) {
        $rentang = $c . '2:' . $c . $barisTerakhir;
        if (in_array($nama, $uang, true)) {
            $sh->getStyle($rentang)->getNumberFormat()->setFormatCode('#,##0.00_);(#,##0.00)');
        } elseif (in_array($nama, $tglK, true)) {
            $sh->getStyle($rentang)->getNumberFormat()->setFormatCode('dd-mm-yyyy');
        }
    }
    $lebar = 16;
    if ($nama === 'nama' || $nama === 'profit_center') { $lebar = 30; }
    if ($nama === 'cc_name') { $lebar = 24; }
    $sh->getColumnDimension($c)->setWidth($lebar);
    $c++;
}
$sh->freezePane('A2');

$fname = 'thr_detail_' . date('Y-m', strtotime($tgl)) . '.xls';
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: max-age=0');

(new Xls($ss))->save('php://output');

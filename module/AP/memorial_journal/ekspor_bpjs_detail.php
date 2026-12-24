<?php
/* ============================================================================
   ekspor_bpjs_detail.php - tombol "Export Excel" pada tab BPJS Detail di
   Create Memorial Journal.

   Isinya PERSIS yang tampil di tab yang sedang terbuka: satu baris per
   karyawan. Parameter sisi menentukan sisi mana yang diekspor -
   sisi=perusahaan (bawaan) untuk iuran yang ditanggung perusahaan, dan
   sisi=karyawan untuk yang dipotong dari gaji. Dipakai bagian Accounting
   sebagai lampiran pendukung jurnal BPJS.

   Nama kolom angkanya sama untuk kedua sisi (total_jkk..total_ks) - yang
   membedakan judul sheet dan nama berkasnya, supaya keduanya bisa ditumpuk
   di satu buku kerja tanpa mengubah rumus.

   Querynya dipakai bersama layar & pembuat jurnalnya - lihat bpjs_detail_lib.php.

   Writer-nya Xls, BUKAN Xlsx. Alasannya sama dengan ekspor_ppn_masukan_by_gm.php:
   lingkungan ini tidak selalu memuat ekstensi zip, sedangkan Xlsx memerlukannya.

   Judul kolomnya sengaja dibiarkan apa adanya (enroll_id, total_jkk, ...),
   mengikuti contoh berkas yang diminta pemakai - supaya hasilnya bisa langsung
   dipakai/di-VLOOKUP dengan berkas lama mereka tanpa menyesuaikan nama kolom.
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

include '../../../conn/conn.php';
require_once __DIR__ . '/bpjs_detail_lib.php';
ini_set('memory_limit', '1024M');

$tgl = bpjs_detail_tgl(isset($_GET['hris_date']) ? $_GET['hris_date'] : '');
if ($tgl === '') {
    http_response_code(400);
    echo 'Period is required. Please choose a Period Filter first.';
    exit;
}

$sisi  = bpjs_detail_sisi(isset($_GET['sisi']) ? $_GET['sisi'] : '');
$label = bpjs_detail_label($sisi);

$q = mysqli_query($conn3, bpjs_detail_sql($tgl, bpjs_detail_pilih($sisi)));

if ($q === false) {
    http_response_code(500);
    echo 'Failed to read HRIS data: ' . mysqli_error($conn3);
    exit;
}
if (mysqli_num_rows($q) === 0) {
    http_response_code(404);
    echo 'No BPJS data for ' . date('F Y', strtotime($tgl)) . '.';
    exit;
}

$kolom = bpjs_detail_kolom();
$uang  = bpjs_detail_kolom_uang();

$ss = new Spreadsheet();
$sh = $ss->getActiveSheet();
$sh->setTitle('BPJS ' . $label);

/* ---- judul kolom ---- */
$c = 'A';
foreach ($kolom as $judul) {
    $sh->setCellValue($c . '1', $judul);
    $c++;
}
$kolomTerakhir = chr(ord('A') + count($kolom) - 1);

/* ---- isi ----
   Kolom uang ditulis sebagai ANGKA supaya bisa langsung dijumlah di Excel;
   sisanya sebagai TEKS. Kalau enroll_id/nik dibiarkan ditebak Excel, nomor
   berawalan 0 kehilangan nolnya dan NIK panjang berubah jadi notasi ilmiah. */
$r = 2;
while ($row = mysqli_fetch_assoc($q)) {
    $c = 'A';
    foreach ($kolom as $nama => $judul) {
        $isi = isset($row[$nama]) ? $row[$nama] : '';
        if (in_array($nama, $uang, true)) {
            $sh->setCellValue($c . $r, (float) $isi);
        } else {
            $sh->setCellValueExplicit($c . $r, (string) $isi, DataType::TYPE_STRING);
        }
        $c++;
    }
    $r++;
}
$barisTerakhir = $r - 1;

/* ---- rupa ---- */
$sh->getStyle('A1:' . $kolomTerakhir . '1')->getFont()->setBold(true);
$sh->getStyle('A1:' . $kolomTerakhir . '1')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

if ($barisTerakhir >= 2) {
    $awalUang = chr(ord($kolomTerakhir) - count($uang) + 1);   // kolom uang selalu di ujung kanan
    $sh->getStyle($awalUang . '2:' . $kolomTerakhir . $barisTerakhir)
       ->getNumberFormat()->setFormatCode('#,##0.00_);(#,##0.00)');
}

$c = 'A';
foreach ($kolom as $nama => $judul) {
    $sh->getColumnDimension($c)->setWidth($nama === 'employee_name' ? 30 : 18);
    $c++;
}
$sh->freezePane('A2');

$fname = 'bpjs_detail_' . strtolower($label) . '_' . date('Y-m', strtotime($tgl)) . '.xls';
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: max-age=0');

(new Xls($ss))->save('php://output');

<?php
/* ============================================================================
   ajx_get_detail_thr.php - isi tab "THR Detail" di Create Memorial Journal.
   Satu baris = satu karyawan, data di balik baris jurnal THR (CMJ004).
   Querynya dipakai bersama jurnalnya - lihat thr_detail_lib.php.
   HRIS hanya dibaca.
   ============================================================================ */
include "../../../conn/conn.php";
require_once __DIR__ . '/thr_detail_lib.php';

$tgl = thr_detail_tgl(isset($_POST['hris_date']) ? $_POST['hris_date'] : '');

// Periode belum dipilih, atau sudah dijurnal (tabel jurnalnya juga kosong).
if ($tgl === '' || thr_sudah_dijurnal($conn2, $tgl) !== '') {
    echo json_encode(array('data' => array()));
    exit;
}

$q = mysqli_query($conn3, thr_detail_sql($conn3, $tgl) . " ORDER BY t.enroll_id");
if (!$q) {
    echo json_encode(array('data' => array(), 'error' => mysqli_error($conn3)));
    exit;
}

// Hanya kolom yang ditampilkan yang dikirim.
$kolom = array_keys(thr_detail_kolom());
$data  = array();
while ($r = mysqli_fetch_assoc($q)) {
    $baris = array();
    foreach ($kolom as $k) {
        $baris[$k] = isset($r[$k]) ? $r[$k] : '';
    }
    $data[] = $baris;
}

echo json_encode(array('data' => $data));

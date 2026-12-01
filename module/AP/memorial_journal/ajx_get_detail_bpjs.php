<?php
/* ============================================================================
   ajx_get_detail_bpjs.php - isi tab "BPJS Detail" di Create Memorial Journal.

   Satu baris = satu karyawan, berisi iuran BPJS yang DITANGGUNG PERUSAHAAN.
   Inilah data pendukung di balik baris jurnal BPJS: baris jurnalnya adalah
   penjumlahan data ini per cost center, status staff, dan profit center.

   Querynya TIDAK ditulis di sini. Ia dipakai bersama dengan pembuat jurnalnya
   (ajx_get_data_hris.php) dan tombol Export Excel (ekspor_bpjs_detail.php) -
   lihat bpjs_detail_lib.php. Dengan begitu Excel pendukung tidak mungkin
   berisi karyawan yang berbeda dari jurnal yang dibuat.

   HRIS HANYA DIBACA di sini - tidak ada satu pun perintah yang mengubahnya.
   ============================================================================ */
include "../../../conn/conn.php";
require_once __DIR__ . '/bpjs_detail_lib.php';

/* Periode datang dari kotak "Period Filter" di layar, sudah berbentuk
   YYYY-MM-01. Kalau bentuknya lain, bpjs_detail_sql() mengembalikan string
   kosong dan tabelnya dibiarkan kosong - bukan error, karena halaman memang
   dibuka dalam keadaan periode belum dipilih. */
$sql = bpjs_detail_sql(isset($_POST['hris_date']) ? $_POST['hris_date'] : '', bpjs_detail_pilih());

if ($sql === '') {
    echo json_encode(array('data' => array()));
    exit;
}

$q = mysqli_query($conn3, $sql);

if (!$q) {
    echo json_encode(array(
        'data'  => array(),
        'error' => mysqli_error($conn3),
    ));
    exit;
}

/* Hanya kolom yang memang ditampilkan yang ikut dikirim. Hasil querynya
   memuat tanggal_resign juga - itu cuma dipakai penyaring di dalam SQL,
   tidak ada gunanya di layar. */
$kolom = array_keys(bpjs_detail_kolom());
$data  = array();

while ($r = mysqli_fetch_assoc($q)) {
    $baris = array();
    foreach ($kolom as $k) {
        $baris[$k] = isset($r[$k]) ? $r[$k] : '';
    }
    $data[] = $baris;
}

echo json_encode(array('data' => $data));

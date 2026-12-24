<?php
/* ============================================================================
   ajx_get_detail_bpjs.php - isi DUA tab "BPJS Detail" di Create Memorial
   Journal: sisi perusahaan dan sisi karyawan.

   Satu baris = satu karyawan.
     - data      -> iuran yang DITANGGUNG PERUSAHAAN. Inilah data pendukung di
                    balik baris jurnal BPJS: baris jurnalnya adalah penjumlahan
                    data ini per cost center, status staff, dan profit center.
     - data_kry  -> iuran yang DIPOTONG DARI KARYAWAN. Tidak ada hubungannya
                    dengan jurnal BPJS; potongannya sudah ikut di jurnal upah.

   SATU QUERY UNTUK DUA TAB. Keduanya memakai baris karyawan yang sama persis -
   yang berbeda cuma kolom angkanya. Kalau ditarik dua kali, HRIS membaca query
   berat itu dua kali untuk hasil yang sama, dan kedua tab bisa berselisih
   kalau datanya berubah di antara dua tarikan.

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
$sql = bpjs_detail_sql(isset($_POST['hris_date']) ? $_POST['hris_date'] : '', bpjs_detail_pilih_dua());

if ($sql === '') {
    echo json_encode(array('data' => array(), 'data_kry' => array()));
    exit;
}

$q = mysqli_query($conn3, $sql);

if (!$q) {
    echo json_encode(array(
        'data'     => array(),
        'data_kry' => array(),
        'error'    => mysqli_error($conn3),
    ));
    exit;
}

/* Hanya kolom yang memang ditampilkan yang ikut dikirim. Hasil querynya
   memuat tanggal_resign juga - itu cuma dipakai penyaring di dalam SQL,
   tidak ada gunanya di layar. */
$kolom    = array_keys(bpjs_detail_kolom());
$uang     = bpjs_detail_kolom_uang();
$data     = array();
$data_kry = array();

while ($r = mysqli_fetch_assoc($q)) {
    $baris = array();
    $kry   = array();

    foreach ($kolom as $k) {
        $isi = isset($r[$k]) ? $r[$k] : '';
        $baris[$k] = $isi;

        /* Kolom keterangan (nama, NIK, departemen) sama untuk kedua sisi;
           yang ditukar cuma kolom uangnya - kry_jkk..kry_ks dikembalikan ke
           nama total_* supaya kedua tabel di layar memakai kolom yang sama. */
        if (in_array($k, $uang, true)) {
            $alias = 'kry_' . substr($k, 6);              // total_jkk -> kry_jkk
            $kry[$k] = isset($r[$alias]) ? $r[$alias] : '';
        } else {
            $kry[$k] = $isi;
        }
    }

    $data[]     = $baris;
    $data_kry[] = $kry;
}

echo json_encode(array('data' => $data, 'data_kry' => $data_kry));

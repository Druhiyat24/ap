<?php
/* ============================================================================
   thr_detail_lib.php - SATU sumber data THR per karyawan (jurnal CMJ004).

   Dipakai bersama oleh:
     - ajx_get_data_hris.php  -> jurnal THR (data ini dijumlah per sub dept)
     - ajx_get_detail_thr.php -> tab "THR Detail" di layar
     - ekspor_thr_detail.php  -> tombol Export Excel di tab itu
   Satu sumber supaya isi tab & Excel tidak mungkin beda dengan jurnalnya.
   Kalau rumus atau saringan THR diubah, ubah DI SINI.

   HRIS ($conn3) hanya dibaca.
   ============================================================================ */
require_once __DIR__ . '/mj_pc_lib.php';

// Periode dari layar selalu YYYY-MM-01. Bentuk lain = query tidak dibuat.
function thr_detail_tgl($raw)
{
    $raw = trim((string) $raw);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : '';
}

// Nomor jurnal THR yang sudah POST untuk periode itu, atau '' kalau belum.
// Catatannya di ERP (log_jurnal_thr) karena thr_jurnals milik HRIS tak boleh ditulisi.
function thr_sudah_dijurnal($conn2, $tgl)
{
    $per = date('Y-m-01', strtotime($tgl));
    $q = mysqli_query($conn2, "select no_journal from log_jurnal_thr
                                where periode = '$per' and status = 'POST' limit 1");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    return $r ? $r['no_journal'] : '';
}

// Kolom tab & Excel: kunci = kolom hasil query, isi = judul.
// Urutannya mengikuti lembar "THR HRIS" di template Accounting.
function thr_detail_kolom()
{
    return array(
        'enroll_id'      => 'ID',
        'nik'            => 'NIK',
        'nama'           => 'Name',
        'no_cc'          => 'Sub Dept',
        'cc_name'        => 'Sub Dept Name',
        'profit_center'  => 'Profit Center',
        'join_date'      => 'Join Date',
        'tanggal_resign' => 'Resign Date',
        'est_bulan_thr'  => 'Est Work Period',
        'tmk'            => 'TMK',
        'est_thr'        => 'Est THR',
        'beg_thr'        => 'Beg Balance THR',
        'thr'            => 'Accrual THR',
        'adj_level'      => 'Adj Level',
        'adj_resign'     => 'Adj Resign',
        'end_beg_thr'    => 'End Balance THR',
        'net'            => 'Journal Amount',
    );
}

// Kolom uang (rata kanan, format angka).
function thr_detail_kolom_uang()
{
    return array('tmk', 'est_thr', 'beg_thr', 'thr', 'adj_level', 'adj_resign', 'end_beg_thr', 'net');
}

// Kolom tanggal.
function thr_detail_kolom_tgl()
{
    return array('join_date', 'tanggal_resign');
}

/* Query per karyawan. Kolom net = nilai yang masuk jurnal.
   coa_beban = COA beban jurnalnya, dipilih dari group2 sub dept. */
function thr_detail_sql($conn3, $tgl_hris)
{
    $tgl = thr_detail_tgl($tgl_hris);
    if ($tgl === '') {
        return '';
    }

    $pc_erp  = mj_pc_erp_sql('b.id_pc');
    $pc_nama = mj_pc_nama_sql($conn3, 'b.id_pc');

    /* Catatan saringan (alasan lengkap di ajx_get_data_hris.php & menu-docs):
       - ROUND per kolom per baris: kolomnya float, menjumlah nilai mentah
         membuat selisih hampiran menumpuk.
       - Karyawan yang masuk setelah tanggal 25 belum ikut.
       - Departemen FKG & TJ tidak ikut, dicek DUA cara:
         (1) nomornya DEPFKG... / DEPTJ...
         (2) COA upahnya akun neraca (tanpa flag beban). COA yang tak ada
             di master tetap ikut.
       - group2 di luar empat ini tidak ikut (INNER JOIN c), supaya tidak
         ada beban yang masuk ke COA tebakan. */
    return "SELECT $pc_erp id_pc, $pc_nama profit_center, b.id_pc id_pc_hris,
       b.no_cc, b.cc_name, c.no_coa coa_beban, c.nama_coa nama_coa_beban,
       t.enroll_id, ea.nik, t.nama, ea.join_date, ea.tanggal_resign,
       t.est_bulan_thr, t.tmk, t.est_thr, t.beg_thr, t.thr, t.adj_level, t.adj_resign, t.end_beg_thr,
       ROUND(COALESCE(t.thr,0),2)
         + ROUND(COALESCE(t.adj_level,0),2)
         + ROUND(COALESCE(t.adj_resign,0),2) net
FROM thr_jurnals t
LEFT  JOIN employee_atribut ea ON ea.enroll_id = t.enroll_id
INNER JOIN b_master_cc      b  ON b.no_cc      = t.sub_dept_id
LEFT  JOIN mastercoa_v2     cu ON cu.no_coa    = TRIM(b.coa_gaji)
INNER JOIN mastercoa_v2     c  ON c.no_coa =
    CASE b.group2
        WHEN 'PRODUCTION'                          THEN '5.54.01'
        WHEN 'SUPPORTING PRODUCTION'               THEN '5.64.01'
        WHEN 'SUPPORTING SELLING'                  THEN '6.05.01'
        WHEN 'SUPPORTING GENERAL & ADMINISTRATION' THEN '7.34.01' END
WHERE CONCAT(t.periode_tahun,'-',LPAD(t.periode_bulan,2,'0')) = DATE_FORMAT('$tgl','%Y-%m')
  AND (ea.join_date IS NULL OR ea.join_date <= DATE_FORMAT('$tgl','%Y-%m-25'))
  AND UPPER(TRIM(b.no_cc)) NOT LIKE 'DEPFKG%'
  AND UPPER(TRIM(b.no_cc)) NOT LIKE 'DEPTJ%'
  AND (cu.no_coa IS NULL
       OR cu.support_gen_adm = 'Y' OR cu.support_prod = 'Y'
       OR cu.prod = 'Y' OR cu.support_sell = 'Y')";
}

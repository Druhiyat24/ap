<?php
/* ============================================================================
   bpjs_detail_lib.php - SATU sumber query data rinci BPJS per karyawan.

   Dipakai bersama oleh tiga berkas, supaya angkanya tidak bisa berbeda:
     - ajx_get_data_hris.php   -> membuat tabel sementara tmp_data_jurnal_bpjs,
                                  sumber baris jurnal BPJS (kolom lengkap).
     - ajx_get_detail_bpjs.php -> isi tab "BPJS Detail" di layar.
     - ekspor_bpjs_detail.php  -> tombol Export Excel di tab itu.

   DUA SISI. Iuran BPJS dibayar berdua: sebagian DITANGGUNG PERUSAHAAN (kolom
   HRIS berakhiran _perusahaan_rupiah, asalnya _bruto_), sebagian DIPOTONG DARI
   KARYAWAN (_karyawan_rupiah, asalnya _neto_). Yang masuk jurnal BPJS hanya
   sisi perusahaan; sisi karyawan sudah ikut terpotong di jurnal upah sebagai
   potongan, jadi tab karyawan murni lampiran pendukung - tidak pernah
   menambah satu baris jurnal pun.

   KENAPA SATU BERKAS. Query ini panjang (hampir 5.000 huruf) dan menyaring
   tiga hal sekaligus: periode BPJS, periode kehadiran payroll, dan karyawan
   yang sudah resign. Kalau disalin dua kali, cukup satu perbaikan terlewat
   untuk membuat Excel pendukung tidak lagi cocok dengan jurnalnya - dan
   ketidakcocokan seperti itu baru ketahuan saat sudah diposting.

   SUMBERNYA HRIS ($conn3) DAN HANYA DIBACA. Tidak ada INSERT/UPDATE/DELETE
   di sini; satu-satunya yang "menulis" adalah CREATE TEMPORARY TABLE milik
   jurnal, dan tabel sementara itu hidup sebatas satu koneksi lalu hilang
   sendiri - tidak menyentuh data HRIS.
   ============================================================================ */

/* Periode dari layar selalu berbentuk YYYY-MM-01 (dibentuk di
   create_memorial_journal.php dari kotak "Period Filter"). Nilainya menempel
   langsung ke dalam SQL, jadi bentuknya dipastikan dulu di sini - kalau tidak
   cocok, querynya tidak dibuat sama sekali. */
function bpjs_detail_tgl($raw)
{
    $raw = trim((string) $raw);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : '';
}

/* Sisi mana yang diminta: 'perusahaan' (ditanggung perusahaan, inilah yang
   masuk jurnal) atau 'karyawan' (dipotong dari gaji). Apa pun kiriman dari
   layar, hasilnya cuma dua kemungkinan itu - nilainya dipakai menyusun nama
   kolom di dalam SQL, jadi tidak boleh ada bentuk lain yang lolos. */
function bpjs_detail_sisi($raw)
{
    return strtolower(trim((string) $raw)) === 'karyawan' ? 'karyawan' : 'perusahaan';
}

/* Nama sisi untuk judul sheet & nama berkas Excel (UI berbahasa Inggris). */
function bpjs_detail_label($sisi)
{
    return bpjs_detail_sisi($sisi) === 'karyawan' ? 'EMPLOYEE' : 'COMPANY';
}

/* Kolom hasil untuk layar & Excel. Kunci = nama kolom di hasil query,
   isi = judul kolomnya. Bentuk & urutannya mengikuti contoh Excel dari user. */
function bpjs_detail_kolom()
{
    return array(
        'enroll_id'       => 'enroll_id',
        'nik'             => 'nik',
        'employee_name'   => 'employee_name',
        'department_id'   => 'department_id',
        'department_name' => 'department_name',
        'sub_dept_id'     => 'sub_dept_id',
        'sub_dept_name'   => 'sub_dept_name',
        'total_jkk'       => 'total_jkk',
        'total_jkm'       => 'total_jkm',
        'total_jht'       => 'total_jht',
        'total_jpn'       => 'total_jpn',
        'total_ks'        => 'total_ks',
    );
}

/* Kolom uang - diratakan kanan di layar, diberi format angka di Excel. */
function bpjs_detail_kolom_uang()
{
    return array('total_jkk', 'total_jkm', 'total_jht', 'total_jpn', 'total_ks');
}

/* Daftar kolom yang diminta ke SQL untuk SATU sisi - dipakai tombol Export
   Excel. Alias angkanya selalu total_jkk..total_ks, jadi bentuk hasilnya sama
   untuk kedua sisi dan kode di hilirnya tidak perlu tahu sisi mana ini.

   tanggal_resign IKUT DIPILIH walau tidak ditampilkan: saringan paling luar
   ("masih bekerja, atau resign setelah tanggal 26 bulan sebelumnya") memakai
   kolom itu, jadi ia harus ada di hasil bagian dalam. */
function bpjs_detail_pilih($sisi = 'perusahaan')
{
    $s = bpjs_detail_sisi($sisi);

    return "tanggal_resign, enroll_id, nik, employee_name, department_id, department_name,
       sub_dept_id, sub_dept_name,
       bpjs_tk_jkk_{$s}_rupiah total_jkk,
       bpjs_tk_jkm_{$s}_rupiah total_jkm,
       bpjs_tk_jht_{$s}_rupiah total_jht,
       bpjs_tk_jpn_{$s}_rupiah total_jpn,
       bpjs_ks_jkn_{$s}_rupiah total_ks";
}

/* Kedua sisi sekaligus - dipakai LAYAR. Sengaja satu query untuk dua tab:
   querynya berat (menyaring periode BPJS, periode kehadiran, dan resign), dan
   dua tarikan terpisah berarti HRIS dibaca dua kali untuk baris karyawan yang
   persis sama. Sisi karyawan diberi awalan kry_ lalu dipisah di PHP. */
function bpjs_detail_pilih_dua()
{
    return bpjs_detail_pilih('perusahaan') . ",
       bpjs_tk_jkk_karyawan_rupiah kry_jkk,
       bpjs_tk_jkm_karyawan_rupiah kry_jkm,
       bpjs_tk_jht_karyawan_rupiah kry_jht,
       bpjs_tk_jpn_karyawan_rupiah kry_jpn,
       bpjs_ks_jkn_karyawan_rupiah kry_ks";
}

/* Query intinya. $kolom = daftar kolom pada SELECT paling dalam:
   '*' untuk jurnal (butuh seluruh kolom), bpjs_detail_pilih() untuk layar. */
function bpjs_detail_sql($tgl_hris, $kolom = '*')
{
    $tgl = bpjs_detail_tgl($tgl_hris);
    if ($tgl === '') {
        return '';
    }

    return <<<SQL
SELECT * FROM (
WITH
log_jurnal as (select DATE_FORMAT(tgl_journal, '%Y-%m') tgl_journal, no_journal from log_jurnal_bpjs where DATE_FORMAT(tgl_journal, '%Y-%m') = DATE_FORMAT('$tgl', '%Y-%m') and status = 'POST' limit 1),

bpjs as (
SELECT 
    eb.uuid,
    eb.kode_bpjs,
    CONCAT(SUBSTR(eb.kode_bpjs,1,4),'-',SUBSTR(eb.kode_bpjs,5,2)) AS bpjs_kehadiran,
    ea.enroll_id,
    ea.nik,
    ea.employee_name,
    da.site_nirwana_id,
    da.site_nirwana_name,
    da.department_id,
    da.department_name,
    da.sub_dept_id,
    da.sub_dept_name,
    ea.join_date,
    ea.tanggal_resign,
    ea.status_aktif,
    ea.status_staff,

    -- ===============================
    -- STATUS BPJS
    -- ===============================
    ea.status_aktif_bpjs_tk,
    ea.tanggal_bpjs_ketenagakerjaan,
    ea.nomor_bpjs_ketenagakerjaan,
    ea.status_aktif_bpjs_ks,
    ea.tanggal_bpjs_kesehatan,
    ea.nomor_bpjs_kesehatan,

    -- ===============================
    -- DASAR PERHITUNGAN
    -- ===============================
    eb.dasar_pot_bpjs_rupiah,

    -- ===============================
    -- TOTAL IURAN
    -- ===============================
    (eb.bpjs_tk_jht_bruto_rupiah + eb.bpjs_tk_jht_neto_rupiah) AS bpjs_tk_jht_rupiah,
    (eb.bpjs_tk_jpn_bruto_rupiah + eb.bpjs_tk_jpn_neto_rupiah) AS bpjs_tk_jpn_rupiah,
    (eb.bpjs_ks_jkn_bruto_rupiah + eb.bpjs_ks_jkn_neto_rupiah) AS bpjs_ks_jkn_rupiah,

    (
        eb.bpjs_tk_jkk_bruto_rupiah +
        eb.bpjs_tk_jkm_bruto_rupiah +
        eb.bpjs_tk_jht_bruto_rupiah +
        eb.bpjs_tk_jht_neto_rupiah +
        eb.bpjs_tk_jpn_bruto_rupiah +
        eb.bpjs_tk_jpn_neto_rupiah +
        eb.bpjs_ks_jkn_bruto_rupiah +
        eb.bpjs_ks_jkn_neto_rupiah
    ) AS total_iuran,

    -- ===============================
    -- JKM
    -- ===============================
    eb.bpjs_tk_jkm_persen,
    eb.bpjs_tk_jkm_bruto_persen AS bpjs_tk_jkm_perusahaan_persen,
    eb.bpjs_tk_jkm_neto_persen AS bpjs_tk_jkm_karyawan_persen,
    (eb.bpjs_tk_jkm_bruto_rupiah + eb.bpjs_tk_jkm_neto_rupiah) AS bpjs_tk_jkm_rupiah,
    eb.bpjs_tk_jkm_bruto_rupiah AS bpjs_tk_jkm_perusahaan_rupiah,
    eb.bpjs_tk_jkm_neto_rupiah AS bpjs_tk_jkm_karyawan_rupiah,

    -- ===============================
    -- JKK
    -- ===============================
    eb.bpjs_tk_jkk_persen,
    eb.bpjs_tk_jkk_bruto_persen AS bpjs_tk_jkk_perusahaan_persen,
    eb.bpjs_tk_jkk_neto_persen AS bpjs_tk_jkk_karyawan_persen,
    (eb.bpjs_tk_jkk_bruto_rupiah + eb.bpjs_tk_jkk_neto_rupiah) AS bpjs_tk_jkk_rupiah,
    eb.bpjs_tk_jkk_bruto_rupiah AS bpjs_tk_jkk_perusahaan_rupiah,
    eb.bpjs_tk_jkk_neto_rupiah AS bpjs_tk_jkk_karyawan_rupiah,

    -- ===============================
    -- JHT
    -- ===============================
    eb.bpjs_tk_jht_persen,
    eb.bpjs_tk_jht_bruto_persen AS bpjs_tk_jht_perusahaan_persen,
    eb.bpjs_tk_jht_neto_persen AS bpjs_tk_jht_karyawan_persen,
    eb.bpjs_tk_jht_bruto_rupiah AS bpjs_tk_jht_perusahaan_rupiah,
    eb.bpjs_tk_jht_neto_rupiah AS bpjs_tk_jht_karyawan_rupiah,

    -- ===============================
    -- JPN
    -- ===============================
    eb.bpjs_tk_jpn_persen,
    eb.bpjs_tk_jpn_bruto_persen AS bpjs_tk_jpn_perusahaan_persen,
    eb.bpjs_tk_jpn_neto_persen AS bpjs_tk_jpn_karyawan_persen,
    eb.bpjs_tk_jpn_bruto_rupiah AS bpjs_tk_jpn_perusahaan_rupiah,
    eb.bpjs_tk_jpn_neto_rupiah AS bpjs_tk_jpn_karyawan_rupiah,

    -- ===============================
    -- JKN
    -- ===============================
    eb.bpjs_ks_jkn_persen,
    eb.bpjs_ks_jkn_bruto_persen AS bpjs_ks_jkn_perusahaan_persen,
    eb.bpjs_ks_jkn_neto_persen AS bpjs_ks_jkn_karyawan_persen,
    eb.bpjs_ks_jkn_bruto_rupiah AS bpjs_ks_jkn_perusahaan_rupiah,
    eb.bpjs_ks_jkn_neto_rupiah AS bpjs_ks_jkn_karyawan_rupiah,

    eb.operator,
    SUBSTR(eb.created_at,1,19) AS created_at,
    SUBSTR(eb.updated_at,1,19) AS updated_at,
    SUBSTR(eb.deleted_at,1,19) AS deleted_at

FROM employee_bpjs eb
INNER JOIN employee_atribut ea
    ON eb.enroll_id = ea.enroll_id

INNER JOIN rekap_perhitungan_payroll rp
    ON eb.enroll_id = rp.enroll_id
    AND eb.periode_kehadiran = rp.periode_kehadiran

LEFT JOIN department_all da
    ON rp.sub_dept_id = da.sub_dept_id

WHERE
    CONCAT(SUBSTR(eb.kode_bpjs,1,4),'-',SUBSTR(eb.kode_bpjs,5,2)) = DATE_FORMAT('$tgl','%Y-%m') AND
        DATE_FORMAT(SUBSTRING_INDEX(rp.periode_kehadiran,' s/d ',-1),'%Y-%m') = DATE_FORMAT('$tgl','%Y-%m') and LEFT(ea.nik,3) IN ('NAG','NAK')

ORDER BY
    ea.employee_name ASC
),

data_bpjs as (select * from bpjs a LEFT JOIN log_jurnal b on b.tgl_journal = a.bpjs_kehadiran where no_journal is null)

SELECT $kolom FROM data_bpjs
) x where ( tanggal_resign IS NULL OR tanggal_resign >= CONCAT(DATE_FORMAT(DATE_SUB('$tgl', INTERVAL 1 MONTH),'%Y-%m'),'-26'))
SQL;
}

/* Bentuk tabel sementara untuk jurnal BPJS - isinya query yang sama persis,
   hanya dibungkus CREATE TEMPORARY TABLE. */
function bpjs_detail_sql_temp($tgl_hris)
{
    $sql = bpjs_detail_sql($tgl_hris, '*');
    return $sql === '' ? '' : "CREATE TEMPORARY TABLE tmp_data_jurnal_bpjs\n" . $sql;
}

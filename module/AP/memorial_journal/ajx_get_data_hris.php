<?php
include "../../../conn/conn.php";
require_once __DIR__ . '/bpjs_detail_lib.php';
require_once __DIR__ . '/mj_pc_lib.php';

/* ================= INPUT ================= */

$tgl_hris      = $_POST['hris_date'];
$mj_type2       = $_POST['mj_type2'];
$search         = $_POST['search']['value'] ?? '';

// SUMBER DATA HRIS. Sejak Sep 2026 HRIS memisahkan payroll jadi DUA tabel
// dengan struktur kolom yang identik:
//   jurnal       -> periode berjalan, mis. 26 Agu s/d 25 Sep (perilaku lama)
//   jurnal_akhir -> potongan akhir bulan, mis. 26 Agu s/d 31 Agu
// Nilai dari luar TIDAK pernah ikut ke dalam SQL apa adanya - dipetakan lewat
// daftar putih di bawah, sehingga nama tabel selalu salah satu dari dua itu.
$hris_source = ($_POST['hris_source'] ?? 'jurnal') === 'jurnal_akhir' ? 'jurnal_akhir' : 'jurnal';

// Hanya WAGES & SALARY (CMJ001) yang membaca tabel ini. Kategori lain (mis.
// BPJS) punya sumbernya sendiri dan tidak mengenal pemisahan akhir bulan.
$tbl_jurnal = ($mj_type2 === 'CMJ001') ? $hris_source : 'jurnal';

// TEKS PERIODE di keterangan jurnal. Untuk jurnal biasa cukup "SEPTEMBER 2026",
// tetapi jurnal akhir bulan hanya memuat tanggal 26 s/d akhir bulan - kalau
// ditulis "SEPTEMBER 2026" saja, keterangannya menyaru sebagai upah sebulan
// penuh. Jadi dijadikan "26 - 30 SEPTEMBER 2026", mengikuti bentuk yang selama
// ini dipakai pada jurnal akhir bulan yang dibuat manual. DAY(LAST_DAY(...))
// menyesuaikan sendiri untuk bulan 28/29/30/31 hari.
$teks_periode = ($tbl_jurnal === 'jurnal_akhir')
    ? "'26 - ',DAY(LAST_DAY('$tgl_hris')),' ',UPPER(DATE_FORMAT('$tgl_hris','%M')),' ',DATE_FORMAT('$tgl_hris','%Y')"
    : "UPPER(DATE_FORMAT('$tgl_hris','%M')),' ',DATE_FORMAT('$tgl_hris','%Y')";

// ============================================================================
// KENAPA SEMUA KOLOM UANG DI BAWAH DIBUNGKUS COALESCE(...,0)
//
// Di SQL, apa pun yang DITAMBAH NULL hasilnya NULL. Rumus baris UPAH
// menjumlahkan sebelas kolom sekaligus, jadi SATU kolom NULL saja membuat
// seluruh nilai debitnya NULL - barisnya tetap muncul di layar, tapi
// angkanya 0,00, dan jurnalnya jadi timpang tanpa pesan kesalahan apa pun.
//
// Itu yang terjadi pada periode 2026-09: HRIS berhenti mengisi
// potongan_insentif dan potongan_lembur (NULL di SELURUH 299 baris; di
// 2026-08 tidak ada satu pun yang NULL). Akibatnya kaki UPAH hilang
// Rp 12.283.830.061,15 - persis sebesar ketimpangan yang terlihat:
//   debit  1.246.090.106,15  (tinggal Tunjangan + Lembur)
//   credit 13.529.920.167,30
// Sisi kredit tidak ikut rusak karena tidak memakai kedua kolom itu.
//
// Untuk kolom akumulator seperti ini NULL dan 0 memang berarti sama, jadi
// COALESCE aman dipasang apa pun keadaan datanya. Kaki kredit memakai
// COALESCE(SUM(...),0) karena SUM atas kolom yang SEMUA barisnya NULL juga
// mengembalikan NULL.
//
// CATATAN: IF(potongan_insentif > 0, ...) tidak ikut diubah - kondisi NULL
// dianggap tidak terpenuhi, jadi hasilnya sudah 0 dan memang benar.
// ============================================================================
// PROFIT CENTER - seluruh aturannya di mj_pc_lib.php: pembukuan ERP hanya
// mengenal NAG & NAK, jadi TJ ikut NAK dan sisanya (termasuk FKG) ikut NAG.
// $pc_erp dipasang di SELECT *dan* GROUP BY, supaya baris FKG benar-benar
// menyatu dengan baris NAG - bukan dua baris yang dua-duanya berisi 'NAG'.
$lbl_pc   = mj_pc_label_sql('id_pc');
$lbl_pc_a = mj_pc_label_sql('a.id_pc');
$pc_erp   = mj_pc_erp_sql('b.id_pc');
$pc_nama  = mj_pc_nama_sql($conn3, 'b.id_pc');

$where = "WHERE 1=1 ";


if ($mj_type2 == 'CMJ001') {
    $sql = "select no_journal,id_pc, profit_center, no_coa, nama_coa, no_cc, cc_name, reff_number, reff_date, buyer,ws,curr,debit, credit, deskripsi from (select a.no_journal,c.no_coa,c.nama_coa,a.kode_bagian no_cc,a.nama_bagian cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,(COALESCE(a.gaji,0) - COALESCE(a.potongan,0) + (COALESCE(a.gaji_neto,0) - (COALESCE(a.gaji,0) + COALESCE(a.tunjangan_karyawan_rupiah,0) + COALESCE(a.total_lembur_rupiah,0) + COALESCE(a.bonus,0) - COALESCE(a.piutang_karyawan,0) - COALESCE(a.piutang_bazzar,0) - COALESCE(a.bpjs_tk,0) - COALESCE(a.bpjs_ks,0) - COALESCE(a.potongan,0) - COALESCE(a.potongan_insentif,0) - COALESCE(a.potongan_lembur,0)))) debit, '0' credit, CONCAT('UPAH DEPT ',UPPER(a.nama_bagian),' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_gaji where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m') 
                                        UNION
                                        select a.no_journal,c.no_coa,c.nama_coa,a.kode_bagian no_cc,a.nama_bagian cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,COALESCE(a.tunjangan_karyawan_rupiah,0) debit, '0' credit, CONCAT('TUNJANGAN DEPT ',UPPER(a.nama_bagian),' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_tunj where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m')
                                        UNION
                                        select a.no_journal,c.no_coa,c.nama_coa,a.kode_bagian no_cc,a.nama_bagian cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,IF(potongan_insentif < 0,potongan_insentif,0) debit, IF(potongan_insentif > 0,potongan_insentif,0) credit, CONCAT(IF(potongan_insentif > 0,'POTONGAN TUNJANGAN DEPT ','TUNJANGAN DEPT '),UPPER(a.nama_bagian),' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_tunj where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m')
                                        UNION
                                        select a.no_journal,c.no_coa,c.nama_coa,a.kode_bagian no_cc,a.nama_bagian cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,COALESCE(a.total_lembur_rupiah,0) debit, '0' credit, CONCAT('LEMBUR DEPT ',UPPER(a.nama_bagian),' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_lembur where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m')
                                        UNION
                                        select a.no_journal,c.no_coa,c.nama_coa,a.kode_bagian no_cc,a.nama_bagian cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,IF(potongan_lembur < 0,potongan_lembur,0) debit, IF(potongan_lembur > 0,potongan_lembur,0) credit, CONCAT(IF(potongan_lembur > 0,'POTONGAN LEMBUR DEPT ','LEMBUR DEPT '),UPPER(a.nama_bagian),' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_lembur where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m')
                                        UNION
                                        select a.no_journal,c.no_coa,c.nama_coa,a.kode_bagian no_cc,a.nama_bagian cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,COALESCE(a.bonus,0) debit, '0' credit, CONCAT('BONUS DEPT ',UPPER(a.nama_bagian),' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_bonus where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m')
                                        UNION
                                        select a.no_journal, '1.34.51' no_coa, 'PIUTANG LAIN-LAIN PIHAK KETIGA - KARYAWAN' nama_coa,'-' no_cc,'-' cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,'0' debit, COALESCE(SUM(a.piutang_karyawan),0) credit, CONCAT('PINJAMAN KARYAWAN',' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m') and a.no_journal is null GROUP BY $pc_erp
                                        UNION
                                        select a.no_journal, '1.34.51' no_coa, 'PIUTANG LAIN-LAIN PIHAK KETIGA - KARYAWAN' nama_coa,'-' no_cc,'-' cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,'0' debit, COALESCE(SUM(a.piutang_bazzar),0) credit, CONCAT('POTONGAN BAZZAR',' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m') and a.no_journal is null GROUP BY $pc_erp
                                        UNION
                                        select a.no_journal, '2.51.31' no_coa, 'BIAYA YANG MASIH HARUS DIBAYAR - BPJS' nama_coa,'-' no_cc,'-' cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,'0' debit, COALESCE(SUM(a.bpjs_tk),0) credit, CONCAT('AKRUAL BPJS TK',' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m') and a.no_journal is null GROUP BY $pc_erp
                                        UNION
                                        select a.no_journal, '2.51.31' no_coa, 'BIAYA YANG MASIH HARUS DIBAYAR - BPJS' nama_coa,'-' no_cc,'-' cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,'0' debit, COALESCE(SUM(a.bpjs_ks),0) credit, CONCAT('AKRUAL BPJS KS',' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m') and a.no_journal is null GROUP BY $pc_erp
                                        UNION
                                        select a.no_journal, '2.51.21' no_coa, 'BIAYA YANG MASIH HARUS DIBAYAR - GAJI' nama_coa,'-' no_cc,'-' cc_name,'-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr,'0' debit, COALESCE(SUM(a.gaji_neto),0) credit, CONCAT('AKRUAL BEBAN UPAH',' ',$teks_periode) deskripsi, $pc_erp id_pc, $pc_nama profit_center from $tbl_jurnal a inner join b_master_cc b on b.no_cc = a.kode_bagian where periode_payroll = DATE_FORMAT('$tgl_hris','%Y-%m') and a.no_journal is null GROUP BY $pc_erp) a where a.no_journal is null";
} elseif ($mj_type2 == 'CMJ003') {
    // Query datanya dipakai bersama tab "BPJS Detail" & tombol Export Excel-nya,
    // jadi disimpan di satu tempat - lihat bpjs_detail_lib.php.
    mysqli_query($conn3, "DROP TEMPORARY TABLE IF EXISTS tmp_data_jurnal_bpjs");
    mysqli_query($conn3, bpjs_detail_sql_temp($tgl_hris));
    $sql = "WITH

bpjs_jkk as (select LAST_DAY(STR_TO_DATE(bpjs_kehadiran, '%Y-%m')) tgl_jurnal, status_staff, no_cc, cc_name, no_coa, nama_coa, $pc_erp id_pc, $pc_nama profit_center, ROUND(sum(bpjs_tk_jkk_perusahaan_rupiah),2) debit, 0 credit, CONCAT('BPJS TK - JKK (', status_staff, ') DEPT ', cc_name, ' ', UPPER(DATE_FORMAT('$tgl_hris', '%M %Y')), ' (', $lbl_pc, ')') keterangan from tmp_data_jurnal_bpjs  a INNER JOIN b_master_cc b on b.no_cc = a.sub_dept_id INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_bpjs_jkk GROUP BY status_staff, no_cc, id_pc),

bpjs_jkm as (select LAST_DAY(STR_TO_DATE(bpjs_kehadiran, '%Y-%m')) tgl_jurnal, status_staff, no_cc, cc_name, no_coa, nama_coa, $pc_erp id_pc, $pc_nama profit_center, ROUND(sum(bpjs_tk_jkm_perusahaan_rupiah),2) debit, 0 credit, CONCAT('BPJS TK - JKM (', status_staff, ') DEPT ', cc_name, ' ', UPPER(DATE_FORMAT('$tgl_hris', '%M %Y')), ' (', $lbl_pc, ')') keterangan from tmp_data_jurnal_bpjs  a INNER JOIN b_master_cc b on b.no_cc = a.sub_dept_id INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_bpjs_jkm GROUP BY status_staff, no_cc, id_pc),

bpjs_jht as (select LAST_DAY(STR_TO_DATE(bpjs_kehadiran, '%Y-%m')) tgl_jurnal, status_staff, no_cc, cc_name, no_coa, nama_coa, $pc_erp id_pc, $pc_nama profit_center, ROUND(sum(bpjs_tk_jht_perusahaan_rupiah),2) debit, 0 credit, CONCAT('BPJS TK - JHT (', status_staff, ') DEPT ', cc_name, ' ', UPPER(DATE_FORMAT('$tgl_hris', '%M %Y')), ' (', $lbl_pc, ')') keterangan from tmp_data_jurnal_bpjs  a INNER JOIN b_master_cc b on b.no_cc = a.sub_dept_id INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_bpjs_jht GROUP BY status_staff, no_cc, id_pc),

bpjs_jpn as (select LAST_DAY(STR_TO_DATE(bpjs_kehadiran, '%Y-%m')) tgl_jurnal, status_staff, no_cc, cc_name, no_coa, nama_coa, $pc_erp id_pc, $pc_nama profit_center, ROUND(sum(bpjs_tk_jpn_perusahaan_rupiah),2) debit, 0 credit, CONCAT('BPJS TK - JPN (', status_staff, ') DEPT ', cc_name, ' ', UPPER(DATE_FORMAT('$tgl_hris', '%M %Y')), ' (', $lbl_pc, ')') keterangan from tmp_data_jurnal_bpjs  a INNER JOIN b_master_cc b on b.no_cc = a.sub_dept_id INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_bpjs_jpn GROUP BY status_staff, no_cc, id_pc),

bpjs_ks as (select LAST_DAY(STR_TO_DATE(bpjs_kehadiran, '%Y-%m')) tgl_jurnal, status_staff, no_cc, cc_name, no_coa, nama_coa, $pc_erp id_pc, $pc_nama profit_center, ROUND(sum(bpjs_ks_jkn_perusahaan_rupiah),2) debit, 0 credit, CONCAT('BPJS KS (', status_staff, ') DEPT ', cc_name, ' ', UPPER(DATE_FORMAT('$tgl_hris', '%M %Y')), ' (', $lbl_pc, ')') keterangan from tmp_data_jurnal_bpjs  a INNER JOIN b_master_cc b on b.no_cc = a.sub_dept_id INNER JOIN mastercoa_v2 c on c.no_coa = b.coa_bpjs_ks GROUP BY status_staff, no_cc, id_pc),

total_bpjs_tk as (select tgl_jurnal, status_staff, '-' no_cc, '-' cc_name, '2.51.31' no_coa, 'BIAYA YANG MASIH HARUS DIBAYAR - BPJS' nama_coa, id_pc, profit_center, 0 debit, ROUND(SUM(debit),2) credit, CONCAT('AKRUAL BPJS TK (', status_staff, ') ', UPPER(DATE_FORMAT('$tgl_hris', '%M %Y')), ' (', $lbl_pc, ')') keterangan from (select * from bpjs_jkk
UNION ALL
select * from bpjs_jkm
UNION ALL
select * from bpjs_jht
UNION ALL
select * from bpjs_jpn) a GROUP BY status_staff, id_pc ORDER BY id_pc, status_staff ASC),

total_bpjs_ks as (select tgl_jurnal, status_staff, '-' no_cc, '-' cc_name, '2.51.31' no_coa, 'BIAYA YANG MASIH HARUS DIBAYAR - BPJS' nama_coa, id_pc, profit_center, 0 debit, ROUND(sum(debit),2) credit, CONCAT('AKRUAL BPJS KS (', status_staff, ') ', UPPER(DATE_FORMAT('$tgl_hris', '%M %Y')), ' (', $lbl_pc, ')') keterangan from (select * from bpjs_ks) a GROUP BY status_staff, id_pc ORDER BY id_pc, status_staff ASC)

select '' no_journal, id_pc, profit_center, no_coa, nama_coa, no_cc, cc_name, '-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr, debit, credit, keterangan deskripsi from (select * from bpjs_jkk
UNION ALL
select * from bpjs_jkm
UNION ALL
select * from bpjs_jht
UNION ALL
select * from bpjs_jpn
UNION ALL
select * from bpjs_ks
UNION ALL
select * from total_bpjs_tk
UNION
select * from total_bpjs_ks) a";
} elseif ($mj_type2 == 'CMJ004') {
    // ========================================================================
    // ACCRUAL RELIGIOUS HOLIDAY ALLOWANCE (THR) — patokannya berkas
    // "Template Accrual Journal - THR.xlsx" dari bagian Accounting.
    //
    // Sumbernya SATU tabel saja, thr_jurnals, satu baris per karyawan per
    // periode. Nilai satu baris = thr + adj_level + adj_resign, lalu
    // dijumlahkan per sub departemen. Sub departemen itulah cost center-nya.
    //
    // KENAPA ROUND() DI TIAP BARIS, BUKAN DI HASIL JUMLAHNYA
    // Ketiga kolom itu bertipe float(15,2): yang tersimpan hanya hampiran,
    // sedangkan yang ditampilkan (dan yang diekspor ke Excel) sudah dibulatkan
    // 2 angka. Menjumlah nilai mentahnya lebih dulu membuat kesalahan hampiran
    // itu menumpuk - selisihnya memang kecil, tapi nyata: pada Okt 2026
    // hasilnya 937.594.778,92 padahal template memberi 937.594.777,11.
    // Dengan ROUND per baris, angkanya sama persis dengan template.
    //
    // COA BEBAN DIPILIH DARI group2 (kolom "Group" di template), karena
    // b_master_cc belum punya kolom coa_thr seperti coa_gaji/coa_meals.
    // Sub departemen yang group2-nya di luar keempat ini TIDAK ikut terbentuk
    // - sengaja, supaya tidak ada beban yang diam-diam masuk ke COA tebakan.
    //
    // Baris bernilai 0 dibuang (WHERE net <> 0). Template memang memuatnya,
    // tetapi di sana itu daftar seluruh sub departemen; di jurnal, baris 0
    // tidak membawa apa-apa.
    //
    // ------------------------------------------------------------------------
    // FKG & TJ TIDAK IKUT SAMA SEKALI (3 Des 2026)
    //
    // Diminta pemakai: "untuk jurnal akrual thr untuk profit center nya selain
    // nag dan nak jangan masuk ya". Upah orang FKG & TJ dibayar lebih dulu lalu
    // DITAGIHKAN - itu piutang, bukan beban - jadi THR-nya pun bukan beban yang
    // perlu diakrualkan di buku NAG/NAK.
    //
    // MENGENALINYA TIDAK BISA LEWAT id_pc - ini yang perlu diingat sebelum
    // ada yang "menyederhanakan" penyaringnya jadi id_pc IN ('NAG','NAK').
    // Di HRIS, id_pc cost center FKG & TJ SUDAH berisi NAG/NAK (diperiksa
    // 3 Des 2026 baca-saja ke HRIS produksi: seluruh 242 baris b_master_cc
    // cuma ber-id_pc NAG 223 atau NAK 19), jadi saringan id_pc tidak akan
    // membuang apa pun.
    //
    // Yang membedakan ketujuh departemen itu DUA hal, dan dua-duanya dipakai:
    //   (1) nomornya berpola DEPFKG... / DEPTJ...  - inilah yang disebut
    //       pemakai ("departemen TJ dan FKG"), jadi inilah yang utama;
    //   (2) COA upahnya 1.34.99 PIUTANG LAIN-LAIN - akun NERACA, tanpa satu
    //       pun flag grup beban di mastercoa_v2.
    //
    // Diperiksa 3 Des 2026 di HRIS produksi: kedua penanda itu menunjuk ke
    // TUJUH cost center yang SAMA PERSIS (7 dari 242 untuk masing-masing),
    // tidak ada yang kena salah satu saja. Dipakai berdua karena masing-masing
    // menutupi cara gagal yang lain: kalau suatu saat Accounting mengganti
    // coa_gaji salah satunya jadi COA beban, penanda (1) masih menahan; kalau
    // HRIS mengganti pola nomornya, penanda (2) masih menahan.
    //
    // Ukurannya kecil tapi nyata (HRIS produksi): Nov 2026 satu cost center,
    // DEPFKG08SUB002 DRIVER, Rp 220.683,33; Okt 2026 tidak ada sama sekali.
    // Sebelum ini baris itu masuk jurnal lewat COA 1.34.99 - lihat riwayat
    // berkas kalau perlu aturan lamanya.
    // ========================================================================
    $sql = "WITH thr AS (
    SELECT $pc_erp id_pc, $pc_nama profit_center, b.no_cc, b.cc_name, b.group2,
           SUM(ROUND(COALESCE(t.thr,0),2)
             + ROUND(COALESCE(t.adj_level,0),2)
             + ROUND(COALESCE(t.adj_resign,0),2)) net
    FROM thr_jurnals t
    LEFT  JOIN employee_atribut ea ON ea.enroll_id = t.enroll_id
    INNER JOIN b_master_cc      b  ON b.no_cc      = t.sub_dept_id
    LEFT  JOIN mastercoa_v2     cu ON cu.no_coa    = TRIM(b.coa_gaji)
    WHERE CONCAT(t.periode_tahun,'-',LPAD(t.periode_bulan,2,'0')) = DATE_FORMAT('$tgl_hris','%Y-%m')
      AND (ea.join_date IS NULL OR ea.join_date <= DATE_FORMAT('$tgl_hris','%Y-%m-25'))
      /* DEPARTEMEN FKG & TJ TIDAK IKUT - lihat catatan panjang di atas.
         Diperiksa DUA CARA, dan keduanya harus lolos. Bukan berlebihan:
         masing-masing menutupi cara gagal yang lain. */
      /* (1) nomor departemennya - inilah yang disebut pemakai. */
      AND UPPER(TRIM(b.no_cc)) NOT LIKE 'DEPFKG%'
      AND UPPER(TRIM(b.no_cc)) NOT LIKE 'DEPTJ%'
      /* (2) sifat COA upahnya: punya baris di mastercoa_v2 tapi TIDAK punya
             satu pun flag grup beban = akun neraca (1.34.99 Piutang
             Lain-lain), artinya upahnya ditagihkan. Yang COA-nya tidak
             ketemu di master tetap IKUT - lebih baik begitu daripada
             membuang baris gara-gara master yang belum lengkap. */
      AND (cu.no_coa IS NULL
           OR cu.support_gen_adm = 'Y' OR cu.support_prod = 'Y'
           OR cu.prod = 'Y' OR cu.support_sell = 'Y')
    GROUP BY b.no_cc, b.id_pc
),
beban AS (
    SELECT a.id_pc, a.profit_center, c.no_coa, c.nama_coa, a.no_cc, a.cc_name, a.net,
           IF(a.net > 0,  a.net, 0) debit,
           IF(a.net < 0, -a.net, 0) credit,
           CONCAT('AKRUAL THR NON STAFF ', UPPER(a.cc_name), ' ',
                  UPPER(DATE_FORMAT('$tgl_hris','%M %Y')), ' (',
                  $lbl_pc_a, ')') deskripsi
    FROM thr a
    INNER JOIN mastercoa_v2 c ON c.no_coa =
        CASE a.group2
            WHEN 'PRODUCTION'                          THEN '5.54.01'
            WHEN 'SUPPORTING PRODUCTION'               THEN '5.64.01'
            WHEN 'SUPPORTING SELLING'                  THEN '6.05.01'
            WHEN 'SUPPORTING GENERAL & ADMINISTRATION' THEN '7.34.01' END
    WHERE a.net <> 0
),
akrual AS (
    SELECT id_pc, profit_center, '2.51.22' no_coa,
           'BIAYA YANG MASIH HARUS DIBAYAR - THR' nama_coa, '-' no_cc, '-' cc_name, SUM(net) net,
           IF(SUM(net) < 0, -SUM(net), 0) debit,
           IF(SUM(net) > 0,  SUM(net), 0) credit,
           CONCAT('AKRUAL THR NON STAFF ', $lbl_pc, ' ',
                  UPPER(DATE_FORMAT('$tgl_hris','%M %Y'))) deskripsi
    FROM beban GROUP BY id_pc
)
select '' no_journal, id_pc, profit_center, no_coa, nama_coa, no_cc, cc_name,
       '-' reff_number, '' reff_date, '-' buyer, '-' ws, 'IDR' curr, debit, credit, deskripsi
from (select id_pc, profit_center, no_coa, nama_coa, no_cc, cc_name, debit, credit, deskripsi, 1 urut from beban
      UNION ALL
      select id_pc, profit_center, no_coa, nama_coa, no_cc, cc_name, debit, credit, deskripsi, 2 urut from akrual) a
order by urut, id_pc, no_cc";

    // PENAHAN JURNAL GANDA. Dua kategori lain menandai tabel HRIS-nya sendiri
    // (jurnal.no_journal, log_jurnal_bpjs) lalu menyaring "yang belum
    // ditandai". THR tidak bisa begitu: thr_jurnals milik HRIS dan hanya boleh
    // DIBACA, tidak boleh ditulisi. Jadi catatannya disimpan di sisi ERP,
    // tabel log_jurnal_thr — lihat save_mj_hris.php.
    $per_thr = date('Y-m-01', strtotime($tgl_hris));
    $cek_thr = mysqli_query($conn2, "select no_journal from log_jurnal_thr
                                      where periode = '$per_thr' and status = 'POST' limit 1");
    $row_thr = $cek_thr ? mysqli_fetch_assoc($cek_thr) : null;
    if ($row_thr) {
        echo json_encode([
            "data" => [],
            "info" => "Period " . date('F Y', strtotime($per_thr))
                    . " has already been journalised as " . $row_thr['no_journal']
                    . ". Cancel that journal first if you need to create it again."
        ]);
        exit;
    }
} else {
    $sql = "";
}

if(!$sql){
    echo json_encode([
        "error" => "SQL kosong",
        "mj_type2" => $mj_type2
    ]);
    exit;
}


/* ================= EXECUTE ================= */

$q = mysqli_query($conn3, $sql);

if(!$q){
    echo json_encode([
        "error" => mysqli_error($conn3),
        "query" => $sql
    ]);
    exit;
}


// ============================================================================
// BARIS BERNILAI NOL DIBUANG
//
// Diminta pemakai 3 Des 2026: "yang debit dan credit nya sama 0 ngga perlu
// dijurnal dan tidak perlu muncul". Baris seperti itu memang tidak membawa
// apa-apa - ia tidak mengubah saldo COA mana pun dan tidak memengaruhi
// keseimbangan debit/kredit - tapi ikut memenuhi layar dan ikut masuk buku
// besar sebagai baris kosong yang nanti harus dijelaskan ke orang lain.
//
// Lahirnya wajar: query-nya memecah payroll per profit center x cost center,
// dan sebuah departemen bisa saja tidak punya pinjaman karyawan, potongan
// bazzar, atau BPJS pada periode itu - hasilnya 0 di kedua sisi. Pada periode
// Nov 2026 misalnya, baris PIUTANG KARYAWAN dan BPJS untuk NIRWANA ALABARE
// KNITTING semuanya nol.
//
// DIBUANG DI SINI, bukan di masing-masing query, karena ada EMPAT cabang SQL
// (CMJ001 WAGES & SALARY, CMJ003 BPJS, CMJ004 THR, dan cabang kosong) yang
// semuanya bermuara ke gelung ini. Satu tempat berarti tidak ada cabang yang
// ketinggalan kalau nanti ada jenis jurnal baru. CMJ004 kebetulan sudah
// menyaringnya sendiri di SQL (WHERE net <> 0) - penyaring di sini tidak
// mengganggunya, cuma tidak menemukan apa-apa lagi untuk dibuang.
//
// Yang DIBUANG hanya baris yang nol DI KEDUA SISI. Baris yang salah satu
// sisinya berisi tetap ikut - termasuk baris bernilai negatif, yang memang
// ada di data payroll (potongan insentif/lembur).
//
// AKIBATNYA KE PENYIMPANAN: layar inilah yang mengirim barisnya waktu Save
// (create_memorial_journal.php mengambil isi DataTable apa adanya), jadi yang
// hilang di sini otomatis tidak terjurnal. Penjaga keduanya tetap dipasang di
// save_mj_hris.php - berkas itu bisa dipanggil tanpa lewat layar ini.
$data = [];
while ($r = mysqli_fetch_assoc($q)) {
    if (round((float) $r['debit'], 2) == 0 && round((float) $r['credit'], 2) == 0) {
        continue;
    }
    $data[] = $r;
}

/* ================= RESPONSE ================= */

echo json_encode([
    "data" => $data
]);

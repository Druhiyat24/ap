/* ============================================================================
   MIGRASI PRODUKSI - PERSIAPAN TAHUN 2027
   Dibuat 1 Des 2026. JALANKAN SEKALI di basis data produksi (signalbit_erp),
   SEBELUM 1 Januari 2027.

   Isinya TAMBAHAN semua - tidak ada baris/tabel/objek 2026 yang diubah atau
   dihapus. Aman diulang (IF NOT EXISTS / penjaga NOT EXISTS / DROP-CREATE
   khusus objek 2027).

   Yang dibuat:
     1. Kolom jan_2027..dec_2027 di saldo_awal_tb, fs_saldo_awal_tb,
        sb_saldo_awal_tb. Halaman FS / TB / FS1 membentuk nama kolom dari
        tanggal filter (mis. jan_2027); tanpa kolom ini halamannya error begitu
        tanggalnya masuk 2027.
     2. tbl_bln_tb: peta Copy Saldo Dec_2026->Jan_2027 s.d. Nov_2027->Dec_2027.
        Tanpa baris ini Copy Saldo Desember gagal DIAM-DIAM (tbl_saldo_tb
        sudah terisi, saldo_awal_tb tidak ter-update).
     3. tbl_tgl_tb: rentang tanggal 12 bulan 2027. Dipakai FS/TB/Cash Flow,
        dashboard, dan penentu "akhir bulan" untuk pilihan kurs di AP & AR.
     4. Tabel b_trial_balance_2027, tb_monthly_2027, tb_pinjaman_2027
        (struktur = versi 2026).
     5. View act_tb_pinjaman_2027 (salinan act_tb_pinjaman_2026, tahun diganti).
     6. Prosedur b_trial_balance_2027, tb_monthly_2027, tb_pinjaman_2027
        (salinan versi 2026, tahun diganti).
     7. Event dashboard_bank_2027 & trial_balance_2027: tiap 10 menit, mulai
        1 Jan 2027 00:00.

   Event 2026 SENGAJA dibiarkan jalan supaya jurnal susulan Desember / audit
   2026 tetap terhitung. Matikan sendiri kalau buku 2026 sudah final:
     ALTER EVENT dashboard_bank_2026 DISABLE;
     ALTER EVENT trial_balance_2026 DISABLE;

   CATATAN tb_pinjaman: rekening 1.10.41 & 1.10.42 SENGAJA tidak dibaca
   (keputusan user 1 Des 2026), sama dengan versi 2026. Versi 2025 di produksi
   memang memuat keduanya - jangan dijadikan acuan.
   ============================================================================ */

-- 1. Kolom saldo bulanan 2027 ----------------------------------------------
ALTER TABLE `saldo_awal_tb`
  ADD COLUMN IF NOT EXISTS `jan_2027` decimal(20,2) NULL DEFAULT NULL AFTER `dec_2026`,
  ADD COLUMN IF NOT EXISTS `feb_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jan_2027`,
  ADD COLUMN IF NOT EXISTS `mar_2027` decimal(20,2) NULL DEFAULT NULL AFTER `feb_2027`,
  ADD COLUMN IF NOT EXISTS `apr_2027` decimal(20,2) NULL DEFAULT NULL AFTER `mar_2027`,
  ADD COLUMN IF NOT EXISTS `may_2027` decimal(20,2) NULL DEFAULT NULL AFTER `apr_2027`,
  ADD COLUMN IF NOT EXISTS `jun_2027` decimal(20,2) NULL DEFAULT NULL AFTER `may_2027`,
  ADD COLUMN IF NOT EXISTS `jul_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jun_2027`,
  ADD COLUMN IF NOT EXISTS `aug_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jul_2027`,
  ADD COLUMN IF NOT EXISTS `sep_2027` decimal(20,2) NULL DEFAULT NULL AFTER `aug_2027`,
  ADD COLUMN IF NOT EXISTS `oct_2027` decimal(20,2) NULL DEFAULT NULL AFTER `sep_2027`,
  ADD COLUMN IF NOT EXISTS `nov_2027` decimal(20,2) NULL DEFAULT NULL AFTER `oct_2027`,
  ADD COLUMN IF NOT EXISTS `dec_2027` decimal(20,2) NULL DEFAULT NULL AFTER `nov_2027`;

ALTER TABLE `fs_saldo_awal_tb`
  ADD COLUMN IF NOT EXISTS `jan_2027` decimal(20,2) NULL DEFAULT NULL AFTER `dec_2026`,
  ADD COLUMN IF NOT EXISTS `feb_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jan_2027`,
  ADD COLUMN IF NOT EXISTS `mar_2027` decimal(20,2) NULL DEFAULT NULL AFTER `feb_2027`,
  ADD COLUMN IF NOT EXISTS `apr_2027` decimal(20,2) NULL DEFAULT NULL AFTER `mar_2027`,
  ADD COLUMN IF NOT EXISTS `may_2027` decimal(20,2) NULL DEFAULT NULL AFTER `apr_2027`,
  ADD COLUMN IF NOT EXISTS `jun_2027` decimal(20,2) NULL DEFAULT NULL AFTER `may_2027`,
  ADD COLUMN IF NOT EXISTS `jul_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jun_2027`,
  ADD COLUMN IF NOT EXISTS `aug_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jul_2027`,
  ADD COLUMN IF NOT EXISTS `sep_2027` decimal(20,2) NULL DEFAULT NULL AFTER `aug_2027`,
  ADD COLUMN IF NOT EXISTS `oct_2027` decimal(20,2) NULL DEFAULT NULL AFTER `sep_2027`,
  ADD COLUMN IF NOT EXISTS `nov_2027` decimal(20,2) NULL DEFAULT NULL AFTER `oct_2027`,
  ADD COLUMN IF NOT EXISTS `dec_2027` decimal(20,2) NULL DEFAULT NULL AFTER `nov_2027`;

ALTER TABLE `sb_saldo_awal_tb`
  ADD COLUMN IF NOT EXISTS `jan_2027` decimal(20,2) NULL DEFAULT NULL AFTER `dec_2026`,
  ADD COLUMN IF NOT EXISTS `feb_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jan_2027`,
  ADD COLUMN IF NOT EXISTS `mar_2027` decimal(20,2) NULL DEFAULT NULL AFTER `feb_2027`,
  ADD COLUMN IF NOT EXISTS `apr_2027` decimal(20,2) NULL DEFAULT NULL AFTER `mar_2027`,
  ADD COLUMN IF NOT EXISTS `may_2027` decimal(20,2) NULL DEFAULT NULL AFTER `apr_2027`,
  ADD COLUMN IF NOT EXISTS `jun_2027` decimal(20,2) NULL DEFAULT NULL AFTER `may_2027`,
  ADD COLUMN IF NOT EXISTS `jul_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jun_2027`,
  ADD COLUMN IF NOT EXISTS `aug_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jul_2027`,
  ADD COLUMN IF NOT EXISTS `sep_2027` decimal(20,2) NULL DEFAULT NULL AFTER `aug_2027`,
  ADD COLUMN IF NOT EXISTS `oct_2027` decimal(20,2) NULL DEFAULT NULL AFTER `sep_2027`,
  ADD COLUMN IF NOT EXISTS `nov_2027` decimal(20,2) NULL DEFAULT NULL AFTER `oct_2027`,
  ADD COLUMN IF NOT EXISTS `dec_2027` decimal(20,2) NULL DEFAULT NULL AFTER `nov_2027`;

-- 2. Peta Copy Saldo (tbl_bln_tb) ------------------------------------------
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Dec_2026', 'Jan_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Dec_2026');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Jan_2027', 'Feb_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Jan_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Feb_2027', 'Mar_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Feb_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Mar_2027', 'Apr_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Mar_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Apr_2027', 'May_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Apr_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'May_2027', 'Jun_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'May_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Jun_2027', 'Jul_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Jun_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Jul_2027', 'Aug_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Jul_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Aug_2027', 'Sep_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Aug_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Sep_2027', 'Oct_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Sep_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Oct_2027', 'Nov_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Oct_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Nov_2027', 'Dec_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Nov_2027');

-- 3. Rentang tanggal per bulan 2027 (tbl_tgl_tb) ---------------------------
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '01', '2027', '2027-01-01', '2027-01-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '01' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '02', '2027', '2027-02-01', '2027-02-28' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '02' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '03', '2027', '2027-03-01', '2027-03-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '03' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '04', '2027', '2027-04-01', '2027-04-30' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '04' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '05', '2027', '2027-05-01', '2027-05-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '05' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '06', '2027', '2027-06-01', '2027-06-30' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '06' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '07', '2027', '2027-07-01', '2027-07-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '07' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '08', '2027', '2027-08-01', '2027-08-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '08' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '09', '2027', '2027-09-01', '2027-09-30' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '09' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '10', '2027', '2027-10-01', '2027-10-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '10' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '11', '2027', '2027-11-01', '2027-11-30' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '11' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '12', '2027', '2027-12-01', '2027-12-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '12' AND tahun = '2027');

-- 4. Tabel per tahun (struktur sama dgn 2026) -------------------------------
CREATE TABLE IF NOT EXISTS `b_trial_balance_2027` LIKE `b_trial_balance_2026`;
CREATE TABLE IF NOT EXISTS `tb_monthly_2027` LIKE `tb_monthly_2026`;
CREATE TABLE IF NOT EXISTS `tb_pinjaman_2027` LIKE `tb_pinjaman_2026`;

-- 5. View act_tb_pinjaman_2027 (dipakai Cash Flow Direct) -------------------
CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `act_tb_pinjaman_2027` AS select 'saldo_jan' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`jan_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`jan_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_feb' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`feb_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`feb_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_mar' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`mar_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`mar_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_apr' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`apr_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`apr_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_may' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`may_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`may_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_jun' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`jun_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`jun_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_jul' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`jul_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`jul_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_aug' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`aug_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`aug_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_sep' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`sep_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`sep_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_oct' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`oct_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`oct_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_nov' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`nov_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`nov_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_dec' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`dec_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`dec_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a`;

-- 6. Prosedur pengisi tabel 2027 --------------------------------------------
DELIMITER $$
DROP PROCEDURE IF EXISTS `b_trial_balance_2027`$$
CREATE PROCEDURE `b_trial_balance_2027`()
BEGIN

DECLARE i INT DEFAULT 1; 

delete from b_trial_balance_2027;

ALTER TABLE b_trial_balance_2027 AUTO_INCREMENT = 1;

    insert into b_trial_balance_2027 select '',no_coa,nama_coa,indname1,indname2,indname3,indname4,indname5,saldo_awal,saldo_jan,saldo_feb,saldo_mar,saldo_apr,saldo_may,saldo_jun,saldo_jul,saldo_aug,saldo_sep,saldo_oct,saldo_nov,saldo_dec,CURRENT_TIMESTAMP() from 

    (select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

    left join

    (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

    LEFT JOIN

    (select nocoa coa_no, saldo saldo_awal,(saldo + coalesce((debit_idr - credit_idr),0)) saldo_jan from 

    (select no_coa nocoa,jan_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '01' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '01' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) jan on jan.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_feb from 

    (select no_coa nocoa,feb_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '02' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '02' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) feb on feb.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_mar from 

    (select no_coa nocoa,mar_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '03' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '03' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) mar on mar.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_apr from 

    (select no_coa nocoa,apr_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '04' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '04' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) apr on apr.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_may from 

    (select no_coa nocoa,may_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '05' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '05' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) may on may.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_jun from 

    (select no_coa nocoa,jun_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '06' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '06' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) jun on jun.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_jul from 

    (select no_coa nocoa,jul_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '07' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '07' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) jul on jul.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_aug from 

    (select no_coa nocoa,aug_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '08' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '08' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) aug on aug.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_sep from 

    (select no_coa nocoa,sep_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '09' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '09' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) sep on sep.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_oct from 

    (select no_coa nocoa,oct_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '10' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '10' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) oct on oct.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_nov from 

    (select no_coa nocoa,nov_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '11' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '11' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) nov on nov.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_dec from 

    (select no_coa nocoa,dec_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '12' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '12' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) des on des.coa_no = coa.no_coa 

    order by no_coa asc ;

END$$

DROP PROCEDURE IF EXISTS `tb_monthly_2027`$$
CREATE PROCEDURE `tb_monthly_2027`()
BEGIN

DECLARE i INT DEFAULT 1; 

delete from tb_monthly_2027;

WHILE (i <= 1) DO

    insert into tb_monthly_2027 select id,ind_name,sum(saldo_jan) saldo_jan,sum(saldo_feb) saldo_feb,sum(saldo_mar) saldo_mar,sum(saldo_apr) saldo_apr,sum(saldo_may) saldo_may,sum(saldo_jun) saldo_jun,sum(saldo_jul) saldo_jul,sum(saldo_aug) saldo_aug,sum(saldo_sep) saldo_sep,sum(saldo_oct) saldo_oct,sum(saldo_nov) saldo_nov,sum(saldo_dec) saldo_dec from ((

SELECT id,ind_name,saldo_jan,saldo_feb,saldo_mar,saldo_apr,saldo_may,saldo_jun,saldo_jul,saldo_aug,saldo_sep,saldo_oct,saldo_nov,saldo_dec FROM (

SELECT id,ind_name FROM tbl_master_cashflow) cf LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_jan FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='01' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='01' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) jnl ON jnl.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_feb FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='02' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='02' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) feb ON feb.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_mar FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='03' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='03' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) mar ON mar.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_apr FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='04' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='04' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) apr ON apr.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_may FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='05' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='05' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) may ON may.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_jun FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='06' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='06' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) jun ON jun.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_jul FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='07' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='07' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) jul ON jul.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_aug FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='08' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='08' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) aug ON aug.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_sep FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='09' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='09' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) sep ON sep.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_oct FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='10' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='10' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) oct ON oct.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_nov FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='11' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='11' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) nov ON nov.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_dec FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='12' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='12' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) des ON des.id_direct_credit=cf.id) UNION (

SELECT id,ind_name,-saldo_jan,-saldo_feb,-saldo_mar,-saldo_apr,-saldo_may,-saldo_jun,-saldo_jul,-saldo_aug,-saldo_sep,-saldo_oct,-saldo_nov,-saldo_dec FROM (

SELECT id,ind_name FROM tbl_master_cashflow) cf LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_jan FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='01' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='01' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) jnl ON jnl.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_feb FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='02' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='02' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) feb ON feb.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_mar FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='03' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='03' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) mar ON mar.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_apr FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='04' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='04' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) apr ON apr.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_may FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='05' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='05' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) may ON may.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_jun FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='06' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='06' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) jun ON jun.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_jul FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='07' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='07' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) jul ON jul.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_aug FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='08' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='08' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) aug ON aug.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_sep FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='09' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='09' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) sep ON sep.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_oct FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='10' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='10' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) oct ON oct.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_nov FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='11' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='11' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) nov ON nov.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_dec FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='12' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='12' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) des ON des.id_direct_debit=cf.id ORDER BY cf.id ASC)) a group by a.id ;

    SET i = i+1;

END WHILE;

END$$

DROP PROCEDURE IF EXISTS `tb_pinjaman_2027`$$
CREATE PROCEDURE `tb_pinjaman_2027`()
BEGIN

DECLARE i INT DEFAULT 1; 

delete from tb_pinjaman_2027;

WHILE (i <= 1) DO

    insert into tb_pinjaman_2027 select '17' id,'PENERIMAAN PINJAMAN',-sum(jan_2027) jan_2027,-sum(feb_2027) feb_2027,-sum(mar_2027) mar_2027,-sum(apr_2027) apr_2027,-sum(may_2027) may_2027,-sum(jun_2027) jun_2027,-sum(jul_2027) jul_2027,-sum(aug_2027) aug_2027,-sum(sep_2027) sep_2027,-sum(oct_2027) oct_2027,-sum(nov_2027) nov_2027,-sum(dec_2027) dec_2027 from (select no_coa nocoa,nama_coa namacoa,IF(jan_2027 > 0,jan_2027,0) jan_2027,IF(feb_2027 > 0,feb_2027,0) feb_2027,IF(mar_2027 > 0,mar_2027,0) mar_2027,IF(apr_2027 > 0,apr_2027,0) apr_2027,IF(may_2027 > 0,may_2027,0) may_2027,IF(jun_2027 > 0,jun_2027,0) jun_2027,IF(jul_2027 > 0,jul_2027,0) jul_2027,IF(aug_2027 > 0,aug_2027,0) aug_2027,IF(sep_2027 > 0,sep_2027,0) sep_2027,IF(oct_2027 > 0,oct_2027,0) oct_2027,IF(nov_2027 > 0,nov_2027,0) nov_2027,IF(dec_2027 > 0,dec_2027,0) dec_2027  from saldo_awal_tb where no_coa = '1.10.01' OR no_coa = '1.10.02') a

UNION

select a.id,a.ind_name,saldo_jan,saldo_feb,saldo_mar,saldo_apr,saldo_may,saldo_jun,saldo_jul,saldo_aug,saldo_sep,saldo_oct,saldo_nov,saldo_dec from (select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_jan from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,jan_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '01' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '01' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) a left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_feb from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,feb_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '02' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '02' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) b on b.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_mar from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,mar_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '03' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '03' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) c on c.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_apr from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,apr_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '04' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '04' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) d on d.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_may from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,may_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '05' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '05' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) e on e.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_jun from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,jun_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '06' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '06' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) f on f.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_jul from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,jul_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '07' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '07' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) g on g.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_aug from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,aug_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '08' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '08' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) h on h.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_sep from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,sep_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '09' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '09' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) i on i.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_oct from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,oct_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '10' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '10' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) j on j.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_nov from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,nov_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '11' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '11' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) k on k.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_dec from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,dec_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '12' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '12' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) l on l.id =a.id ;

    SET i = i+1;

END WHILE;

END$$

-- 7. Event: jalan tiap 10 menit mulai 1 Jan 2027 ---------------------------
CREATE EVENT IF NOT EXISTS `dashboard_bank_2027` ON SCHEDULE EVERY 600 SECOND STARTS '2027-01-01 00:00:00'
  ON COMPLETION NOT PRESERVE ENABLE DO BEGIN CALL b_trial_balance_2027(); END$$
CREATE EVENT IF NOT EXISTS `trial_balance_2027` ON SCHEDULE EVERY 600 SECOND STARTS '2027-01-01 00:00:00'
  ON COMPLETION NOT PRESERVE ENABLE DO BEGIN CALL tb_monthly_2027();CALL tb_pinjaman_2027(); END$$
DELIMITER ;

-- 8. Cek hasil ---------------------------------------------------------------
-- kolom: 12 per tabel
SELECT table_name, COUNT(*) n FROM information_schema.columns
  WHERE table_schema = DATABASE() AND column_name LIKE '%\_2027'
    AND table_name IN ('saldo_awal_tb','fs_saldo_awal_tb','sb_saldo_awal_tb') GROUP BY table_name;
-- 12 dan 12
SELECT (SELECT COUNT(*) FROM tbl_bln_tb WHERE to_saldo LIKE '%\_2027') bln_tb,
       (SELECT COUNT(*) FROM tbl_tgl_tb WHERE tahun = '2027') tgl_tb;
-- 4 objek (3 BASE TABLE + 1 VIEW), 3 prosedur, 2 event
SELECT table_name, table_type FROM information_schema.tables
  WHERE table_schema = DATABASE() AND table_name IN ('b_trial_balance_2027','tb_monthly_2027','tb_pinjaman_2027','act_tb_pinjaman_2027');
SELECT routine_name FROM information_schema.routines
  WHERE routine_schema = DATABASE() AND routine_name IN ('b_trial_balance_2027','tb_monthly_2027','tb_pinjaman_2027');
SELECT event_name, status, starts FROM information_schema.events
  WHERE event_schema = DATABASE() AND event_name IN ('dashboard_bank_2027','trial_balance_2027');

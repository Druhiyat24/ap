-- ===========================================================================
-- db_migrate_LIVE_20261202_profit_center_fkg_tj.sql
-- Jalankan di PRODUKSI: signalbit_erp @ 10.10.5.12
--
-- Menyelaraskan b_master_cc sisi ERP dengan HRIS: 7 cost center milik
-- profit center baru FKG & TJ. Tanpa ini, jurnal HRIS tetap benar (nama
-- cost center ikut dari HRIS), tetapi halaman detail/edit Memorial Journal
-- hanya bisa menampilkan KODE cost center-nya, tanpa nama.
--
-- Nilainya DISALIN APA ADANYA dari HRIS, termasuk group2 'SUPPORTING
-- GENERAL' dan COA 1.34.99 - tidak ada yang ditebak di sini.
--
-- AMAN DIJALANKAN ULANG: baris yang no_cc-nya sudah ada tidak disentuh.
-- master_pc TIDAK diubah - 4 profit center-nya sudah ada di produksi.
-- ===========================================================================

INSERT INTO b_master_cc (no_cc, cc_name, id_cc, group1, id_group1, group2, id_group2, group21, id_group3, profit_center, id_pc, status, coa_gaji, coa_tunj, coa_lembur, coa_bonus, coa_meals, coa_bpjs_jkk, coa_bpjs_jkm, coa_bpjs_jpn, coa_bpjs_jht, coa_bpjs_ks, kode_mkt)
SELECT no_cc, cc_name, id_cc, group1, id_group1, group2, id_group2, group21, id_group3, profit_center, id_pc, status, coa_gaji, coa_tunj, coa_lembur, coa_bonus, coa_meals, coa_bpjs_jkk, coa_bpjs_jkm, coa_bpjs_jpn, coa_bpjs_jht, coa_bpjs_ks, kode_mkt FROM (
    SELECT 'DEPFKG08SUB002' AS no_cc, 'DRIVER' AS cc_name, 'DEPFKG08' AS id_cc, 'HR-GA' AS group1, '-' AS id_group1, 'SUPPORTING GENERAL' AS group2, '-' AS id_group2, 'OFFICE' AS group21, '-' AS id_group3, 'PT. FU KWOK KNITTING & GARMENT' AS profit_center, 'FKG' AS id_pc, 'Active' AS status, '1.34.99' AS coa_gaji, '1.34.99' AS coa_tunj, '1.34.99' AS coa_lembur, '1.34.99' AS coa_bonus, '1.34.99' AS coa_meals, '1.34.99' AS coa_bpjs_jkk, '1.34.99' AS coa_bpjs_jkm, '1.34.99' AS coa_bpjs_jpn, '1.34.99' AS coa_bpjs_jht, '1.34.99' AS coa_bpjs_ks, NULL AS kode_mkt
    UNION ALL
    SELECT 'DEPFKG11SUB001' AS no_cc, 'MARKETING' AS cc_name, 'DEPFKG11' AS id_cc, 'MARKETING' AS group1, '-' AS id_group1, 'SUPPORTING GENERAL' AS group2, '-' AS id_group2, 'OFFICE' AS group21, '-' AS id_group3, 'PT. FU KWOK KNITTING & GARMENT' AS profit_center, 'FKG' AS id_pc, 'Active' AS status, '1.34.99' AS coa_gaji, '1.34.99' AS coa_tunj, '1.34.99' AS coa_lembur, '1.34.99' AS coa_bonus, '1.34.99' AS coa_meals, '1.34.99' AS coa_bpjs_jkk, '1.34.99' AS coa_bpjs_jkm, '1.34.99' AS coa_bpjs_jpn, '1.34.99' AS coa_bpjs_jht, '1.34.99' AS coa_bpjs_ks, NULL AS kode_mkt
    UNION ALL
    SELECT 'DEPFKG11SUB002' AS no_cc, 'MERCHANDISER' AS cc_name, 'DEPFKG11' AS id_cc, 'MARKETING' AS group1, '-' AS id_group1, 'SUPPORTING GENERAL' AS group2, '-' AS id_group2, 'OFFICE' AS group21, '-' AS id_group3, 'PT. FU KWOK KNITTING & GARMENT' AS profit_center, 'FKG' AS id_pc, 'Active' AS status, '1.34.99' AS coa_gaji, '1.34.99' AS coa_tunj, '1.34.99' AS coa_lembur, '1.34.99' AS coa_bonus, '1.34.99' AS coa_meals, '1.34.99' AS coa_bpjs_jkk, '1.34.99' AS coa_bpjs_jkm, '1.34.99' AS coa_bpjs_jpn, '1.34.99' AS coa_bpjs_jht, '1.34.99' AS coa_bpjs_ks, NULL AS kode_mkt
    UNION ALL
    SELECT 'DEPFKG17SUB002' AS no_cc, 'QUALITY ASSURANCE' AS cc_name, 'DEPFKG17' AS id_cc, 'QUALITY ASSURANCE' AS group1, '-' AS id_group1, 'SUPPORTING GENERAL' AS group2, '-' AS id_group2, 'OFFICE' AS group21, '-' AS id_group3, 'PT. FU KWOK KNITTING & GARMENT' AS profit_center, 'FKG' AS id_pc, 'Active' AS status, '1.34.99' AS coa_gaji, '1.34.99' AS coa_tunj, '1.34.99' AS coa_lembur, '1.34.99' AS coa_bonus, '1.34.99' AS coa_meals, '1.34.99' AS coa_bpjs_jkk, '1.34.99' AS coa_bpjs_jkm, '1.34.99' AS coa_bpjs_jpn, '1.34.99' AS coa_bpjs_jht, '1.34.99' AS coa_bpjs_ks, NULL AS kode_mkt
    UNION ALL
    SELECT 'DEPFKG18SUB001' AS no_cc, 'QUALITY CONTROL' AS cc_name, 'DEPFKG18' AS id_cc, 'QUALITY CONTROL' AS group1, '-' AS id_group1, 'SUPPORTING GENERAL' AS group2, '-' AS id_group2, 'OFFICE' AS group21, '-' AS id_group3, 'PT. FU KWOK KNITTING & GARMENT' AS profit_center, 'FKG' AS id_pc, 'Active' AS status, '1.34.99' AS coa_gaji, '1.34.99' AS coa_tunj, '1.34.99' AS coa_lembur, '1.34.99' AS coa_bonus, '1.34.99' AS coa_meals, '1.34.99' AS coa_bpjs_jkk, '1.34.99' AS coa_bpjs_jkm, '1.34.99' AS coa_bpjs_jpn, '1.34.99' AS coa_bpjs_jht, '1.34.99' AS coa_bpjs_ks, NULL AS kode_mkt
    UNION ALL
    SELECT 'DEPTJ11SUB001' AS no_cc, 'MARKETING' AS cc_name, 'DEPTJ11' AS id_cc, 'MARKETING' AS group1, '-' AS id_group1, 'SUPPORTING GENERAL' AS group2, '-' AS id_group2, 'OFFICE' AS group21, '-' AS id_group3, 'PT. TEEJAY MAURITIUS' AS profit_center, 'TJ' AS id_pc, 'Active' AS status, '1.34.99' AS coa_gaji, '1.34.99' AS coa_tunj, '1.34.99' AS coa_lembur, '1.34.99' AS coa_bonus, '1.34.99' AS coa_meals, '1.34.99' AS coa_bpjs_jkk, '1.34.99' AS coa_bpjs_jkm, '1.34.99' AS coa_bpjs_jpn, '1.34.99' AS coa_bpjs_jht, '1.34.99' AS coa_bpjs_ks, NULL AS kode_mkt
    UNION ALL
    SELECT 'DEPTJ11SUB002' AS no_cc, 'MERCHANDISER' AS cc_name, 'DEPTJ11' AS id_cc, 'MARKETING' AS group1, '-' AS id_group1, 'SUPPORTING GENERAL' AS group2, '-' AS id_group2, 'OFFICE' AS group21, '-' AS id_group3, 'PT. TEEJAY MAURITIUS' AS profit_center, 'TJ' AS id_pc, 'Active' AS status, '1.34.99' AS coa_gaji, '1.34.99' AS coa_tunj, '1.34.99' AS coa_lembur, '1.34.99' AS coa_bonus, '1.34.99' AS coa_meals, '1.34.99' AS coa_bpjs_jkk, '1.34.99' AS coa_bpjs_jkm, '1.34.99' AS coa_bpjs_jpn, '1.34.99' AS coa_bpjs_jht, '1.34.99' AS coa_bpjs_ks, NULL AS kode_mkt
) t
WHERE NOT EXISTS (SELECT 1 FROM b_master_cc x WHERE x.no_cc = t.no_cc);

-- Pemeriksaan: harus 7 baris, id_pc FKG=5 / TJ=2.
SELECT id_pc, COUNT(*) baris FROM b_master_cc WHERE id_pc IN ('FKG','TJ') GROUP BY id_pc;

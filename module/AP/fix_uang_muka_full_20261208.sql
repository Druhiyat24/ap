-- ===========================================================================
-- Uang muka CBD ber-PPh: selaraskan 2 PV penyelesai ke NILAI PENUH
-- (lanjutan fix_uang_muka_full.sql, 24 Sep 2026 - resep & alasannya sama)
--
-- Saat Bank Out, COA uang muka didebit nilai PENUH karena PPh disetor ke
-- kantor pajak ATAS NAMA SUPPLIER. PV penyelesainya hanya mengkredit NETTO,
-- jadi sisa sebesar PPh menggantung di dua tempat sekaligus:
--   - 1.49.99 Uang Muka  : sisa debit (Ending Balance di Purchase Advance
--                          Report tidak pernah 0)
--   - 2.11.99 Utang Usaha: sisa kredit yang tidak akan pernah dibayar,
--                          karena kontrabon_h.total kedua PV ini = 0
--
-- Dokumen yang dibetulkan (diperiksa ke produksi 8 Des 2026 - HANYA dua ini
-- yang masih punya sisa; tiga dokumen lain sudah dibetulkan 24 Sep 2026):
--   PV-AP/REG/NAG/2026/11/02756  FTR/C/NAG/0926/00695  sisa 80.000,00
--   PV-AP/REG/NAG/2026/11/02757  FTR/C/NAG/0926/00696  sisa 91.875,00
--
-- Tiap PV disesuaikan pada TIGA tempat sekaligus:
--   1. jurnal Dr Utang Usaha (offset uang muka)
--   2. jurnal Cr Uang Muka
--   3. kontrabon_ftr.total_ftr  <- WAJIB, kalau tidak, sisa PPh akan terus
--      muncul sbg "masih bisa dipotong" di form PV AP dan bisa terpotong 2x.
-- Jurnal tetap balance karena (1) dan (2) diubah dengan nilai yang sama.
--
-- TIDAK diubah: kontrabon_h.pph_idr / dp_value / total dan kontrabon.pph_value
-- - ketiganya masih konsisten satu sama lain (3.200.000 - 80.000 - 3.120.000
-- = 0 = total), sama seperti perlakuan 24 Sep 2026.
--
-- Periode November 2026 masih Open dan saldo awal Desember (fs_saldo_awal_tb
-- .dec_2026) masih 0 - diperiksa 8 Des 2026 - jadi tidak ada angka turunan
-- yang jadi basi karena perubahan ini.
--
-- Semua UPDATE memakai id + nilai lama sebagai pengaman, jadi aman
-- dijalankan ulang (baris yang sudah benar berubah 0 baris).
--
-- Dijalankan di: [ ] lokal   [ ] produksi (signalbit_erp @ 10.10.5.12)
-- ===========================================================================

-- SEBELUM - lihat kondisi kedua PV
SELECT j.id, j.no_journal, j.no_coa, j.reff_doc, j.debit, j.credit
FROM tbl_list_journal j
WHERE j.id IN (1119299, 1119301, 1119303, 1119305);

SELECT id, no_kbon, no_ftr, total_ftr FROM kontrabon_ftr WHERE id IN (361, 362);

-- ───────────────────────────────────────────────────────────────────────────
-- PV-AP/REG/NAG/2026/11/02756   (uang muka penuh = 3,200,000.00)
UPDATE tbl_list_journal SET debit = 3200000.00, debit_idr = 3200000.00
 WHERE id = 1119299 AND no_journal = 'PV-AP/REG/NAG/2026/11/02756' AND no_coa = '2.11.99' AND debit = 3120000.0000;
UPDATE tbl_list_journal SET credit = 3200000.00, credit_idr = 3200000.00
 WHERE id = 1119301 AND no_journal = 'PV-AP/REG/NAG/2026/11/02756' AND no_coa = '1.49.99' AND credit = 3120000.0000;
UPDATE kontrabon_ftr SET total_ftr = 3200000.00
 WHERE id = 361 AND no_kbon = 'PV-AP/REG/NAG/2026/11/02756' AND no_ftr = 'FTR/C/NAG/0926/00695' AND total_ftr = 3120000;

-- ───────────────────────────────────────────────────────────────────────────
-- PV-AP/REG/NAG/2026/11/02757   (uang muka penuh = 3,675,000.00)
UPDATE tbl_list_journal SET debit = 3675000.00, debit_idr = 3675000.00
 WHERE id = 1119303 AND no_journal = 'PV-AP/REG/NAG/2026/11/02757' AND no_coa = '2.11.99' AND debit = 3583125.0000;
UPDATE tbl_list_journal SET credit = 3675000.00, credit_idr = 3675000.00
 WHERE id = 1119305 AND no_journal = 'PV-AP/REG/NAG/2026/11/02757' AND no_coa = '1.49.99' AND credit = 3583125.0000;
UPDATE kontrabon_ftr SET total_ftr = 3675000.00
 WHERE id = 362 AND no_kbon = 'PV-AP/REG/NAG/2026/11/02757' AND no_ftr = 'FTR/C/NAG/0926/00696' AND total_ftr = 3583125;

-- ───────────────────────────────────────────────────────────────────────────
-- SESUDAH - 1) kedua jurnal harus tetap balance (selisih 0)
SELECT no_journal, ROUND(SUM(debit) - SUM(credit), 2) AS selisih
FROM tbl_list_journal
WHERE no_journal IN ('PV-AP/REG/NAG/2026/11/02756','PV-AP/REG/NAG/2026/11/02757')
  AND type_journal = 'AP - Kontrabon'
GROUP BY no_journal;

-- SESUDAH - 2) uang muka kedua FTR harus habis: Bank Out (debit 1.49.99)
--    dikurangi seluruh potongan PV (kredit 1.49.99 dgn reff_doc = no FTR).
SELECT bo.no_ftr,
       bo.uang_muka,
       COALESCE(pv.potongan, 0) AS potongan,
       ROUND(bo.uang_muka - COALESCE(pv.potongan, 0), 2) AS sisa
FROM (SELECT 'FTR/C/NAG/0926/00695' AS no_ftr, 3200000.00 AS uang_muka
      UNION ALL
      SELECT 'FTR/C/NAG/0926/00696', 3675000.00) bo
LEFT JOIN (SELECT reff_doc, SUM(credit) AS potongan
             FROM tbl_list_journal
            WHERE reff_doc IN ('FTR/C/NAG/0926/00695','FTR/C/NAG/0926/00696')
              AND no_coa = '1.49.99' AND status <> 'Cancel'
            GROUP BY reff_doc) pv ON pv.reff_doc = bo.no_ftr;

-- SESUDAH - 3) sisa Utang Usaha kedua PV harus 0
SELECT no_journal, ROUND(SUM(credit) - SUM(debit), 2) AS sisa_utang_usaha
FROM tbl_list_journal
WHERE no_journal IN ('PV-AP/REG/NAG/2026/11/02756','PV-AP/REG/NAG/2026/11/02757')
  AND no_coa = '2.11.99'
GROUP BY no_journal;

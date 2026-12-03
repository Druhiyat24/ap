-- ===========================================================================
-- PREPAID EXPENSE - MEMBUANG JURNAL BUATAN REGISTRASI (aturan 27 Nov 2026)
--
-- Latar belakangnya: sampai 2 Des 2026, menu Prepaid Registration membuat
-- jurnal penuh begitu di-Save - Dr beban / Cr prepaid, sejumlah SELURUH
-- registrasi, di tanggal Start Amortization, bernomor sama dgn nomor
-- registrasinya (PAR/...).
--
-- Aturan itu DIBATALKAN pemakai 3 Des 2026: registrasi tidak membuat jurnal
-- apa pun, dan yang mengkredit COA prepaid nanti jurnal amortisasi HARIAN.
-- Jurnal yang sudah terbit dgn aturan lama jadi SALAH - kalau dibiarkan, ia
-- akan DIHITUNG DUA KALI begitu jurnal harian mulai jalan: sekali dari jurnal
-- lama (penuh, di tanggal start) dan sekali dari jurnal harian.
--
-- DI MANA INI PERLU DIJALANKAN
--   - PRODUKSI : TIDAK PERLU. Migrasi prepaid (db_migrate_LIVE_20261127_
--     prepaid_expense.sql) belum dijalankan di sana, jadi tabel
--     ap_prepaid_reg_h belum ada dan tidak ada satu pun jurnal PAR/.
--     Jalankan ini HANYA kalau migrasinya sempat jalan DAN sempat ada
--     registrasi yang dibuat dgn aturan lama.
--   - LOKAL : perlu, kalau masih ada sisa registrasi uji. Per 3 Des 2026
--     tinggal PAR/NAG/1126/00001 (3 baris); punya PAR/NAG/1226/00001 sudah
--     ikut terhapus sendiri saat registrasinya disimpan ulang.
--
-- PENJAGANYA ADA TIGA, supaya tidak ikut menyapu yang bukan sasaran:
--   1. no_journal ADA di ap_prepaid_reg_h  -> yang dibuang cuma jurnal yang
--      benar-benar milik sebuah registrasi;
--   2. type_journal = 'PREPAID EXPENSE AMORTISASION';
--   3. create_date < '2026-12-03'           -> INI YANG PALING PENTING. Nanti
--      jurnal amortisasi harian juga bernomor PAR/..., dan tanpa batas
--      tanggal ini skrip yang sama akan menghapus jurnal yang BENAR.
--
-- Barisnya disalin dulu ke tbl_list_journal_cancel - pola yang sama dipakai
-- cancelcashout.php - supaya masih bisa dilihat apa yang dibuang.
-- ===========================================================================

START TRANSACTION;

-- 1. lihat dulu apa yang akan terkena (jalankan sendiri, boleh diulang)
SELECT j.no_journal, MIN(j.tgl_journal) tgl, COUNT(*) baris,
       SUM(j.debit_idr) debit, SUM(j.credit_idr) credit
  FROM tbl_list_journal j
  JOIN ap_prepaid_reg_h h ON h.no_reg = j.no_journal
 WHERE j.type_journal = 'PREPAID EXPENSE AMORTISASION'
   AND j.create_date < '2026-12-03'
 GROUP BY j.no_journal
 ORDER BY j.no_journal;

-- 2. disalin ke tabel dokumen batal
INSERT INTO tbl_list_journal_cancel
SELECT j.*
  FROM tbl_list_journal j
  JOIN ap_prepaid_reg_h h ON h.no_reg = j.no_journal
 WHERE j.type_journal = 'PREPAID EXPENSE AMORTISASION'
   AND j.create_date < '2026-12-03';

-- 3. baru dihapus
DELETE j
  FROM tbl_list_journal j
  JOIN ap_prepaid_reg_h h ON h.no_reg = j.no_journal
 WHERE j.type_journal = 'PREPAID EXPENSE AMORTISASION'
   AND j.create_date < '2026-12-03';

-- 4. pemeriksaan sesudahnya - harus 0
SELECT COUNT(*) sisa_harus_nol
  FROM tbl_list_journal j
  JOIN ap_prepaid_reg_h h ON h.no_reg = j.no_journal
 WHERE j.type_journal = 'PREPAID EXPENSE AMORTISASION'
   AND j.create_date < '2026-12-03';

COMMIT;

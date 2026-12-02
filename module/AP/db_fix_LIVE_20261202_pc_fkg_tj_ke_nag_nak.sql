-- ===========================================================================
-- db_fix_LIVE_20261202_pc_fkg_tj_ke_nag_nak.sql
-- Jalankan di PRODUKSI: signalbit_erp @ 10.10.5.12
--
-- MEMBATALKAN penambahan profit center FKG & TJ.
--
-- Pagi ini FKG (PT. FU KWOK KNITTING & GARMENT) dan TJ (PT. TEEJAY MAURITIUS)
-- ditambahkan ke master_pc karena HRIS menambah keduanya. Itu keliru: yang
-- berubah dari kedua perusahaan itu HANYA COA-nya - seluruh COA cost
-- center-nya di HRIS diisi 1.34.99 PIUTANG LAIN-LAIN, karena upah orangnya
-- dibayar lebih dulu lalu ditagihkan. Profit center-nya tetap ikut buku yang
-- menanggung:
--
--     TJ         ->  NAK
--     selain TJ  ->  NAG      (termasuk FKG)
--
-- Jadi pembukuan tetap HANYA mengenal dua profit center. Itu penting, karena
-- banyak menu memang hanya menyediakan dua keranjang: Bank Out/In, Cash,
-- Petty Cash, dan Financial Statement (total_all = total_nag + total_nak).
-- Dengan empat profit center, angka ber-PC FKG/TJ hilang diam-diam dari
-- laporan - tanpa pesan kesalahan apa pun.
--
-- Pemetaannya dikerjakan di kode, bukan di data HRIS (HRIS hanya boleh
-- dibaca): lihat module/AP/memorial_journal/mj_pc_lib.php.
--
-- Berkas ini MELANJUTKAN db_migrate_LIVE_20261202_profit_center_fkg_tj.sql
-- yang sudah dijalankan (7 cost center-nya sudah masuk; yang diperbaiki di
-- sini hanya profit center-nya).
--
-- SUDAH DIPERIKSA DI PRODUKSI (2 Des 2026): dari 96 kolom yang namanya
-- memuat profit_center / id_pc / kode_pc di SELURUH basis data, hanya tiga
-- yang memuat 'FKG'/'TJ'/'PCP003'/'PCP004' - b_master_cc.id_pc (7 baris) dan
-- master_pc (2 baris). Belum ada satu pun baris jurnal ber-PC FKG/TJ, jadi
-- tidak ada data lama yang perlu disentuh.
--
-- AMAN DIJALANKAN ULANG: langkah 1 tidak lagi menemukan baris, langkah 2
-- tidak lagi menemukan master-nya.
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- 1. Tujuh cost center FKG/TJ ikut NAG/NAK.
--
--    Nama panjangnya ikut diganti, bukan dibiarkan 'PT. FU KWOK ...': satu
--    baris master tidak boleh berisi dua keterangan yang saling bertentangan
--    (id_pc NAG tapi nama PC perusahaan lain). Asal cost center-nya tetap
--    terbaca dari kodenya sendiri - DEPFKG... dan DEPTJ...
--
--    Namanya diambil dari master_pc, tidak ditulis mati di sini.
-- ---------------------------------------------------------------------------
UPDATE b_master_cc c
  JOIN master_pc p ON p.kode_pc = CASE WHEN c.id_pc = 'TJ' THEN 'NAK' ELSE 'NAG' END
   SET c.id_pc         = p.kode_pc,
       c.profit_center = p.nama_pc
 WHERE c.id_pc IN ('FKG', 'TJ');

-- ---------------------------------------------------------------------------
-- 2. Hapus FKG & TJ dari master Profit Center.
--
--    Dua penjaga NOT EXISTS di bawah membuat perintah ini menolak berjalan
--    kalau ternyata masih ada yang memakainya - entah cost center yang belum
--    ikut terubah di langkah 1, atau baris jurnal yang terbentuk sebelum
--    perbaikan ini. Lebih baik tidak terhapus daripada meninggalkan baris
--    yang kode PC-nya tidak punya master.
--
--    Kalau lebih suka barisnya disimpan, ganti perintah ini dengan:
--        UPDATE master_pc SET status = 'Non-Active' WHERE kode_pc IN ('FKG','TJ');
--    Dropdown profit center menyaring status = 'Active', jadi hasilnya sama
--    di layar.
-- ---------------------------------------------------------------------------
DELETE FROM master_pc
 WHERE kode_pc IN ('FKG', 'TJ')
   AND NOT EXISTS (SELECT 1 FROM b_master_cc        x WHERE x.id_pc         = master_pc.kode_pc)
   AND NOT EXISTS (SELECT 1 FROM tbl_list_journal   j WHERE j.profit_center = master_pc.kode_pc)
   AND NOT EXISTS (SELECT 1 FROM tbl_memorial_journal m WHERE m.profit_center = master_pc.kode_pc);

-- ---------------------------------------------------------------------------
-- 3. PEMERIKSAAN - jalankan dan lihat hasilnya.
-- ---------------------------------------------------------------------------

-- Harus 2 baris saja: NAG & NAK.
SELECT kode_pc, id_pc, nama_pc, status FROM master_pc ORDER BY kode_pc;

-- Harus KOSONG.
SELECT no_cc, cc_name, id_pc, profit_center FROM b_master_cc WHERE id_pc IN ('FKG', 'TJ');

-- Ketujuh cost center-nya: 5 ber-NAG, 2 ber-NAK, COA upah tetap 1.34.99.
SELECT no_cc, cc_name, id_pc, profit_center, group2, coa_gaji
  FROM b_master_cc
 WHERE no_cc LIKE 'DEPFKG%' OR no_cc LIKE 'DEPTJ%'
 ORDER BY no_cc;

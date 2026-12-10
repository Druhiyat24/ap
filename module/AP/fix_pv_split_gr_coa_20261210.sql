-- ============================================================================
-- PECAH COA GR DI 3 PV  (dibuat 10 Des 2026, atas permintaan bagian akuntansi)
--
-- MASALAH
--   Kalau satu BPB berisi barang dari DUA kategori, jurnal BPB-nya memecah
--   kredit GR ke dua COA - tapi jurnal PV yang menagihnya cuma membuat SATU
--   baris debit dengan satu COA. Akibatnya GR per COA tidak pernah nol:
--   satu COA punya debit menggantung, COA pasangannya punya kredit
--   menggantung, padahal barangnya sudah lunas.
--
--   Keadaan sekarang (dicek di produksi 10 Des 2026):
--     GEN/IN/1026/03258  BPB: 2.10.04 338.500,00   + 2.10.99 80.000,00
--                         PV: 2.10.04 418.500,00   -> 2.10.04 lebih 80.000,00
--     GEN/IN/1026/03366  BPB: 2.10.04 3.615.474,24 + 2.10.99 1.511.926,56
--                         PV: 2.10.04 5.127.400,80 -> 2.10.04 lebih 1.511.926,56
--     GEN/IN/1126/03417  BPB: 2.10.04 26.000,00    + 2.10.99 434.000,00
--                         PV: 2.10.99 460.000,00   -> 2.10.99 lebih 26.000,00
--
-- YANG DIUBAH: 6 baris di tbl_list_journal, HANYA kolom COA dan nilai debit.
--   3 baris lama DIKECILKAN jadi porsi COA yang sudah benar
--   3 baris baru DITAMBAH untuk porsi COA pasangannya
--   Jumlah debit tiap PV TIDAK berubah, jadi jurnalnya tetap balance.
--
-- KENAPA AMAN
--   (1) Ketiga baris PV bertanggal NOVEMBER 2026 - periode Open. September
--       dan Oktober sudah Closed, dan jurnal BPB-nya (Sep/Okt) TIDAK disentuh
--       sama sekali - yang dibaca cuma sebagai acuan angka.
--   (2) Jurnal Bank Out pembayarannya memakai COA UTANG (2.11.xx), bukan COA
--       GR, jadi tidak ikut berubah. Sudah dicek: ketiga PV sudah dibayar
--       (BK/.../1226/00088, 00137, 00163) dan tidak satu pun memuat 2.10.xx.
--   (3) COA GR per baris BPB hanya tersimpan di tbl_list_journal. Tabel
--       ringkasan (dsb_ap_bpb, ap_report_saldo_bpb, ap_saldo_awal_bpb,
--       kbon_upload, ap_journal_temp) sudah diperiksa: tidak ada barisnya
--       untuk ketiga BPB ini.
--   (4) Baris baru dibuat dgn INSERT .. SELECT dari baris aslinya, jadi
--       SELURUH kolom lain (cost center, profit center, supplier, keterangan,
--       status, approve_by, tanggal) pasti sama persis - tidak ada yang
--       ketinggalan karena lupa diketik.
--
-- BOLEH DIJALANKAN ULANG. Tiap INSERT dan UPDATE dikunci pada nilai debit
--   yang LAMA. Sesudah berkas ini jalan sekali, nilai itu sudah berubah, jadi
--   jalan kedua kalinya mengubah 0 baris - tidak ada baris kembar.
--   URUTANNYA WAJIB: INSERT dulu, baru UPDATE.
--
-- CATATAN PENTING - INI BUKAN KASUS TERAKHIR
--   Di 2026 ada 43 BPB yang jurnalnya terpecah ke >1 COA GR, dan 22 di
--   antaranya sisi PV-nya tidak ikut terpecah. Ketiga dokumen di berkas ini
--   cuma yang diminta akuntansi. Di periode yang masih Open ada 4 lagi yang
--   bentuknya sama persis tapi BELUM diminta - didaftar di bagian 4.
--   Selama kode pembuat jurnal PV belum ikut memecah per kategori, kasus baru
--   akan terus muncul.
--
-- Jalankan di: signalbit_erp (produksi)
-- ============================================================================


-- ---------------------------------------------------------------------------
-- 1. SEBELUM - lihat dulu keadaan sekarang
-- ---------------------------------------------------------------------------
-- 1a. Tiga baris yang akan dipecah (harus 3 baris)
SELECT id, no_journal, tgl_journal, no_coa, nama_coa, debit, reff_doc, status
  FROM tbl_list_journal
 WHERE id IN (1111133, 1126891, 1136702);

-- 1b. Selisih GR per COA - sekarang masih menggantung (harus 6 baris, 3 pasang)
SELECT x.bpb, x.no_coa,
       ROUND(SUM(CASE WHEN x.asal='BPB' THEN x.nilai ELSE 0 END),2) AS kredit_bpb,
       ROUND(SUM(CASE WHEN x.asal='PV'  THEN x.nilai ELSE 0 END),2) AS debit_pv,
       ROUND(SUM(CASE WHEN x.asal='PV'  THEN x.nilai ELSE 0 END)
           - SUM(CASE WHEN x.asal='BPB' THEN x.nilai ELSE 0 END),2) AS menggantung
  FROM (
    SELECT no_journal AS bpb, no_coa, 'BPB' AS asal, credit - debit AS nilai
      FROM tbl_list_journal
     WHERE no_journal IN ('GEN/IN/1026/03258','GEN/IN/1026/03366','GEN/IN/1126/03417')
       AND no_coa LIKE '2.10%' AND status <> 'Cancel'
    UNION ALL
    SELECT reff_doc, no_coa, 'PV', debit - credit
      FROM tbl_list_journal
     WHERE reff_doc IN ('GEN/IN/1026/03258','GEN/IN/1026/03366','GEN/IN/1126/03417')
       AND no_coa LIKE '2.10%' AND status <> 'Cancel' AND no_journal LIKE 'PV%'
  ) x
 GROUP BY x.bpb, x.no_coa
 ORDER BY x.bpb, x.no_coa;


-- ---------------------------------------------------------------------------
-- 2. PERBAIKAN
--    Dibungkus transaksi: kalau salah satu angka di bagian 3 tidak cocok,
--    ketik ROLLBACK; dan tidak ada apa pun yang tersimpan.
-- ---------------------------------------------------------------------------
START TRANSACTION;

-- === A. GEN/IN/1026/03258 di PV-AP/REG/NAG/2026/11/02708 ====================
--     2.10.04 418.500,00  ->  2.10.04 338.500,00 + 2.10.99 80.000,00
--     nama_coa-nya memakai ejaan LAMA ("GR/IR ...") supaya seragam dgn
--     baris-baris lain di PV yang sama - nama COA di jurnal memang potret
--     saat dokumennya dibuat, bukan nama master hari ini.

-- A1. baris baru 2.10.99                                     (harus 1 baris)
INSERT INTO tbl_list_journal
      (no_journal, tgl_journal, type_journal, no_coa, nama_coa, no_costcenter,
       nama_costcenter, reff_doc, reff_date, faktur_pajak, tgl_faktur_pajak,
       buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr, status,
       keterangan, create_by, create_date, approve_by, approve_date, cancel_by,
       cancel_date, created_at, updated_at, profit_center, supplier)
SELECT no_journal, tgl_journal, type_journal,
       '2.10.99', 'GR/IR PIHAK KETIGA - LAIN-LAIN', no_costcenter,
       nama_costcenter, reff_doc, reff_date, faktur_pajak, tgl_faktur_pajak,
       buyer, no_ws, curr, rate,
       80000.0000, 0.0000, 80000.00, 0.00, status,
       keterangan, create_by, create_date, approve_by, approve_date, cancel_by,
       cancel_date, created_at, updated_at, profit_center, supplier
  FROM tbl_list_journal
 WHERE id = 1111133 AND no_coa = '2.10.04' AND debit = 418500.0000;

-- A2. baris lama dikecilkan                                  (harus 1 baris)
UPDATE tbl_list_journal
   SET debit = 338500.0000, debit_idr = 338500.00
 WHERE id = 1111133 AND no_coa = '2.10.04' AND debit = 418500.0000;


-- === B. GEN/IN/1126/03417 di PV-AP/REG/NAG/2026/11/02816 ====================
--     2.10.99 460.000,00  ->  2.10.99 434.000,00 + 2.10.04 26.000,00

-- B1. baris baru 2.10.04                                     (harus 1 baris)
INSERT INTO tbl_list_journal
      (no_journal, tgl_journal, type_journal, no_coa, nama_coa, no_costcenter,
       nama_costcenter, reff_doc, reff_date, faktur_pajak, tgl_faktur_pajak,
       buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr, status,
       keterangan, create_by, create_date, approve_by, approve_date, cancel_by,
       cancel_date, created_at, updated_at, profit_center, supplier)
SELECT no_journal, tgl_journal, type_journal,
       '2.10.04', 'GR PIHAK KETIGA - ATK', no_costcenter,
       nama_costcenter, reff_doc, reff_date, faktur_pajak, tgl_faktur_pajak,
       buyer, no_ws, curr, rate,
       26000.0000, 0.0000, 26000.00, 0.00, status,
       keterangan, create_by, create_date, approve_by, approve_date, cancel_by,
       cancel_date, created_at, updated_at, profit_center, supplier
  FROM tbl_list_journal
 WHERE id = 1126891 AND no_coa = '2.10.99' AND debit = 460000.0000;

-- B2. baris lama dikecilkan                                  (harus 1 baris)
UPDATE tbl_list_journal
   SET debit = 434000.0000, debit_idr = 434000.00
 WHERE id = 1126891 AND no_coa = '2.10.99' AND debit = 460000.0000;


-- === C. GEN/IN/1026/03366 di PV-AP/REG/NAG/2026/11/02895 ====================
--     2.10.04 5.127.400,80  ->  2.10.04 3.615.474,24 + 2.10.99 1.511.926,56
--     Baris PPN-nya (1.52.07 kredit 508.120,80) TIDAK ikut dipecah: ia
--     berdiri sendiri dan tidak ada hubungannya dgn kategori barang.

-- C1. baris baru 2.10.99                                     (harus 1 baris)
INSERT INTO tbl_list_journal
      (no_journal, tgl_journal, type_journal, no_coa, nama_coa, no_costcenter,
       nama_costcenter, reff_doc, reff_date, faktur_pajak, tgl_faktur_pajak,
       buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr, status,
       keterangan, create_by, create_date, approve_by, approve_date, cancel_by,
       cancel_date, created_at, updated_at, profit_center, supplier)
SELECT no_journal, tgl_journal, type_journal,
       '2.10.99', 'GR PIHAK KETIGA - LAIN-LAIN', no_costcenter,
       nama_costcenter, reff_doc, reff_date, faktur_pajak, tgl_faktur_pajak,
       buyer, no_ws, curr, rate,
       1511926.5600, 0.0000, 1511926.56, 0.00, status,
       keterangan, create_by, create_date, approve_by, approve_date, cancel_by,
       cancel_date, created_at, updated_at, profit_center, supplier
  FROM tbl_list_journal
 WHERE id = 1136702 AND no_coa = '2.10.04' AND debit = 5127400.8000;

-- C2. baris lama dikecilkan                                  (harus 1 baris)
UPDATE tbl_list_journal
   SET debit = 3615474.2400, debit_idr = 3615474.24
 WHERE id = 1136702 AND no_coa = '2.10.04' AND debit = 5127400.8000;


-- ---------------------------------------------------------------------------
-- 3. SESUDAH - periksa dulu SEBELUM COMMIT
-- ---------------------------------------------------------------------------
-- 3a. Selisih GR per COA - kolom "menggantung" HARUS 0,00 semua (6 baris)
SELECT x.bpb, x.no_coa,
       ROUND(SUM(CASE WHEN x.asal='BPB' THEN x.nilai ELSE 0 END),2) AS kredit_bpb,
       ROUND(SUM(CASE WHEN x.asal='PV'  THEN x.nilai ELSE 0 END),2) AS debit_pv,
       ROUND(SUM(CASE WHEN x.asal='PV'  THEN x.nilai ELSE 0 END)
           - SUM(CASE WHEN x.asal='BPB' THEN x.nilai ELSE 0 END),2) AS menggantung
  FROM (
    SELECT no_journal AS bpb, no_coa, 'BPB' AS asal, credit - debit AS nilai
      FROM tbl_list_journal
     WHERE no_journal IN ('GEN/IN/1026/03258','GEN/IN/1026/03366','GEN/IN/1126/03417')
       AND no_coa LIKE '2.10%' AND status <> 'Cancel'
    UNION ALL
    SELECT reff_doc, no_coa, 'PV', debit - credit
      FROM tbl_list_journal
     WHERE reff_doc IN ('GEN/IN/1026/03258','GEN/IN/1026/03366','GEN/IN/1126/03417')
       AND no_coa LIKE '2.10%' AND status <> 'Cancel' AND no_journal LIKE 'PV%'
  ) x
 GROUP BY x.bpb, x.no_coa
 ORDER BY x.bpb, x.no_coa;

-- 3b. Ketiga PV harus tetap BALANCE - kolom selisih HARUS 0,00 (3 baris)
SELECT no_journal,
       ROUND(SUM(debit),2)  AS total_debit,
       ROUND(SUM(credit),2) AS total_credit,
       ROUND(SUM(debit) - SUM(credit),2) AS selisih
  FROM tbl_list_journal
 WHERE no_journal IN ('PV-AP/REG/NAG/2026/11/02708',
                      'PV-AP/REG/NAG/2026/11/02816',
                      'PV-AP/REG/NAG/2026/11/02895')
   AND status <> 'Cancel'
 GROUP BY no_journal;

-- 3c. Enam baris hasil pecahan - nilainya harus sesuai daftar akuntansi
SELECT no_journal, reff_doc, no_coa, nama_coa, debit, debit_idr, status
  FROM tbl_list_journal
 WHERE reff_doc IN ('GEN/IN/1026/03258','GEN/IN/1026/03366','GEN/IN/1126/03417')
   AND no_journal LIKE 'PV%' AND no_coa LIKE '2.10%'
 ORDER BY reff_doc, no_coa;

-- 3d. Tidak ada baris kembar: tiap (PV, BPB, COA) harus tepat 1 baris
SELECT no_journal, reff_doc, no_coa, COUNT(*) AS jumlah_baris
  FROM tbl_list_journal
 WHERE reff_doc IN ('GEN/IN/1026/03258','GEN/IN/1026/03366','GEN/IN/1126/03417')
   AND no_journal LIKE 'PV%' AND no_coa LIKE '2.10%'
 GROUP BY no_journal, reff_doc, no_coa
HAVING COUNT(*) <> 1;
-- ^ harus KOSONG (0 baris)


-- Kalau 3a sampai 3d semuanya benar:
COMMIT;
-- Kalau ada yang tidak cocok, jangan COMMIT - ketik:  ROLLBACK;


-- ---------------------------------------------------------------------------
-- 4. BELUM DIKERJAKAN - menunggu keputusan akuntansi
--
--    Empat BPB di bawah ini bentuknya SAMA PERSIS (jurnal BPB terpecah, sisi
--    PV tidak ikut terpecah) dan periodenya juga masih Open, tetapi TIDAK ada
--    di daftar yang diminta - jadi sengaja tidak disentuh berkas ini.
--
--      GEN/IN/0926/02976  PV .../2026/11/02878  2.10.04    750.000,00
--                                             + 2.10.99    195.000,00
--      GEN/IN/1126/03635  PV .../2026/12/03049  2.10.04  2.338.246,08
--                                             + 2.10.99  1.007.951,04
--      GEN/IN/1126/03588  PV .../2026/12/03057  2.10.05     60.000,00
--                                             + 2.10.99    236.000,00
--      GEN/IN/1126/03664  PV .../2026/12/03080  2.10.04  9.960.000,00
--                                             + 2.10.99  9.700.000,00
--
--    Selain itu ada 15 lagi di Juli-Oktober 2026 yang periodenya SUDAH
--    CLOSED - tidak boleh disentuh sama sekali.
-- ---------------------------------------------------------------------------

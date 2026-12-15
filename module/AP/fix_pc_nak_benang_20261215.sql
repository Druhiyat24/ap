-- ============================================================================
-- BETULKAN PROFIT CENTER 10 BARIS JURNAL BENANG  (dibuat 15 Des 2026)
-- NAG -> NAK, di tbl_list_journal DAN tbl_memorial_journal.
--
-- MASALAH YANG DILAPORKAN
--   COA 2.10.11 GR PIHAK KETIGA - BENANG muncul di DUA dokumen FX-AP pada
--   tanggal yang sama, nilainya nyaris sama tapi sisinya berlawanan - mis.
--   9 Des 2026: FX-AP/NAG/1226/00004 debit 4.977.116,28 dan
--   FX-AP/NAK/1226/00004 kredit 4.977.117,66 (neto cuma -1,38).
--
-- SEBABNYA
--   2.10.11 itu akun NAK (494 baris USD ber-PC NAK), tapi 10 baris memorial
--   journal reklas "GR/IR BENANG -> UTANG USAHA" ber-PC NAG padahal BPB yang
--   direklas (GB/IN/...) semuanya milik NAK. Alat FX-AP merevaluasi per
--   PROFIT CENTER x COA, jadi satu saldo terbelah dua divisi dan direvaluasi
--   dua kali dengan arah berlawanan.
--
-- BUKTINYA ADA DI DOKUMENNYA SENDIRI
--   GM/NAG/0825/00082 mereklas SEMBILAN BPB benang sekaligus: delapan ber-PC
--   NAK, hanya GB/IN/2508/00010 yang NAG. Transaksi sejenis, dokumen sama,
--   satu baris beda sendiri - salah ketik, bukan keputusan. Dicek juga kelima
--   BPB sumbernya: GB/IN/2508/00010, 2604/00005, 2607/00001, 00003 dan 00004
--   SEMUANYA ber-PC NAK di jurnalnya masing-masing.
--
-- YANG DIUBAH: HANYA kolom profit_center, 10 baris x 2 tabel = 20 baris.
--   Tidak ada nilai, tanggal, COA, atau status yang bergeser.
--   Tiap dokumen kena DUA KAKI yang imbang (Dr 2.10.11 = Cr 2.11.98,
--   USD 82.771,57 di tiap sisi), jadi sesudah dibetulkan tiap dokumen tetap
--   balance PER DIVISI - bukan cuma secara total.
--
-- ############################################################################
-- #  PERIKSA DULU: KETIGA DOKUMEN ADA DI PERIODE YANG SUDAH CLOSED           #
-- #     GM/NAG/0825/00082  31 Agu 2025  -> 202508 Closed                     #
-- #     GM/NAG/0426/00022  17 Apr 2026  -> 202604 Closed                     #
-- #     GM/NAG/0726/00013  13 Jul 2026  -> 202607 Closed                     #
-- #                                                                          #
-- #  Angka TOTAL perusahaan tidak bergeser sama sekali - yang berubah        #
-- #  pembagian NAG/NAK di bulan-bulan itu. Kalau aturan "jangan sentuh       #
-- #  periode Closed" mau dipegang penuh, JANGAN jalankan berkas ini;         #
-- #  konsekuensinya kesalahan yang sama terulang tiap kali FX-AP dijalankan. #
-- ############################################################################
--
-- BOLEH DIJALANKAN ULANG: kedua UPDATE dikunci pada profit_center = 'NAG',
--   jadi jalan kedua kalinya mengubah 0 baris.
--
-- Jalankan di: signalbit_erp (produksi)
-- ============================================================================

-- PEMERIKSAAN 0 - pastikan sasarannya benar.
SELECT DATABASE() basis_data, @@hostname server, NOW() dijalankan;


-- ---------------------------------------------------------------------------
-- 1. SEBELUM - harus 10 baris di tiap tabel, semuanya NAG
-- ---------------------------------------------------------------------------
SELECT 'tbl_list_journal' tabel, id, no_journal, tgl_journal, no_coa,
       profit_center, curr, debit, credit
  FROM tbl_list_journal
 WHERE id IN (734134, 734135, 955651, 955652,
              1013049, 1013050, 1013051, 1013052, 1013053, 1013054)
 ORDER BY tgl_journal, no_coa, id;

SELECT 'tbl_memorial_journal' tabel, id, no_mj, mj_date, no_coa,
       profit_center, curr, debit, credit
  FROM tbl_memorial_journal
 WHERE id IN (72199, 72200, 131009, 131010,
              143889, 143890, 143891, 143892, 143893, 143894)
 ORDER BY mj_date, no_coa, id;


-- ---------------------------------------------------------------------------
-- 2. PERBAIKAN
--    Dibungkus transaksi: kalau angka di bagian 3 tidak cocok, ketik ROLLBACK;
--    dan tidak ada apa pun yang tersimpan.
--
--    Dikunci pada id YANG DISEBUT SATU PER SATU, bukan pada pola nomor
--    dokumen: GM/NAG/0825/00082 memuat 24 baris dan 22 di antaranya SUDAH
--    benar ber-PC NAK. Menyapu per no_journal akan ikut menyentuh baris yang
--    tidak bermasalah.
-- ---------------------------------------------------------------------------
START TRANSACTION;

-- 2a. jurnal                                              (harus 10 baris)
UPDATE tbl_list_journal
   SET profit_center = 'NAK'
 WHERE id IN (734134, 734135, 955651, 955652,
              1013049, 1013050, 1013051, 1013052, 1013053, 1013054)
   AND profit_center = 'NAG';

-- 2b. memorial journal                                    (harus 10 baris)
--     WAJIB ikut. Kalau dilewat, jurnalnya benar tapi menu Memorial Journal
--     masih menampilkan NAG - dan begitu dokumennya di-repost, NAG-nya balik.
UPDATE tbl_memorial_journal
   SET profit_center = 'NAK'
 WHERE id IN (72199, 72200, 131009, 131010,
              143889, 143890, 143891, 143892, 143893, 143894)
   AND profit_center = 'NAG';


-- ---------------------------------------------------------------------------
-- 3. SESUDAH - periksa SEBELUM COMMIT
-- ---------------------------------------------------------------------------
-- 3a. kesepuluh baris di kedua tabel HARUS sudah NAK - kolom masih_nag = 0
SELECT 'tbl_list_journal' tabel,
       SUM(profit_center = 'NAK') sudah_nak,
       SUM(profit_center = 'NAG') masih_nag, COUNT(*) total
  FROM tbl_list_journal
 WHERE id IN (734134, 734135, 955651, 955652,
              1013049, 1013050, 1013051, 1013052, 1013053, 1013054)
UNION ALL
SELECT 'tbl_memorial_journal',
       SUM(profit_center = 'NAK'), SUM(profit_center = 'NAG'), COUNT(*)
  FROM tbl_memorial_journal
 WHERE id IN (72199, 72200, 131009, 131010,
              143889, 143890, 143891, 143892, 143893, 143894);

-- 3b. 2.10.11 tidak boleh punya saldo USD ber-PC NAG lagi - harus KOSONG
SELECT profit_center, COUNT(*) baris, ROUND(SUM(credit - debit), 2) neto_usd
  FROM tbl_list_journal
 WHERE no_coa = '2.10.11' AND curr = 'USD' AND status <> 'Cancel'
 GROUP BY profit_center
HAVING profit_center = 'NAG';

-- 3c. ketiga dokumen GM harus tetap BALANCE, dan kini balance PER DIVISI
SELECT no_journal, profit_center,
       ROUND(SUM(debit_idr), 2)  debit_idr,
       ROUND(SUM(credit_idr), 2) credit_idr,
       ROUND(SUM(debit_idr) - SUM(credit_idr), 2) selisih
  FROM tbl_list_journal
 WHERE no_journal IN ('GM/NAG/0825/00082','GM/NAG/0426/00022','GM/NAG/0726/00013')
   AND status <> 'Cancel'
 GROUP BY no_journal, profit_center
 ORDER BY no_journal, profit_center;
-- ^ kolom selisih HARUS 0,00 di setiap baris

-- 3d. jurnal vs memorial journal harus seia sekata - harus KOSONG
SELECT j.no_journal, j.no_coa, j.profit_center pc_jurnal, m.profit_center pc_mj
  FROM tbl_list_journal j
  JOIN tbl_memorial_journal m
    ON m.no_mj = j.no_journal AND m.no_coa = j.no_coa
   AND m.debit = j.debit AND m.credit = j.credit
 WHERE j.no_journal IN ('GM/NAG/0825/00082','GM/NAG/0426/00022','GM/NAG/0726/00013')
   AND j.profit_center <> m.profit_center;


-- Kalau 3a sampai 3d semuanya benar:
COMMIT;
-- Kalau ada yang tidak cocok, jangan COMMIT - ketik:  ROLLBACK;


-- ============================================================================
-- 4. LANGKAH BERIKUTNYA - BUKAN SQL
--
--    Berkas ini membetulkan SUMBERNYA saja. Sembilan dokumen FX-AP yang
--    sudah telanjur terbit dengan pembagian yang salah TIDAK ikut berubah:
--
--      1 Nov, 4 Nov, 11 Nov, 18 Nov, 25 Nov, 30 Nov,
--      1 Des, 2 Des, 9 Des    (pasangan NAG & NAK di tiap tanggal)
--
--    TIDAK PERLU jurnal koreksi manual. fxApTulisJurnal() di
--    module/AP/fxap_functions.php MENGHAPUS baris dokumen lama lalu menulis
--    ulang dengan NOMOR YANG SAMA, jadi cukup jalankan ulang prosesnya dari
--    menu Auto Jurnal Selisih Kurs AP untuk rentang 1 Nov 2026 s/d hari ini.
--    Dokumen yang hasilnya tidak berubah akan ditulis ulang dengan isi sama.
--
--    SESUDAH itu, pemeriksaan ini harus KOSONG - tidak ada lagi satu COA pun
--    yang direvaluasi di dua profit center pada tanggal yang sama:
--
--      SELECT tgl_journal, no_coa, COUNT(DISTINCT profit_center) jml_pc
--        FROM tbl_list_journal
--       WHERE no_journal LIKE 'FX-AP/%' AND status <> 'Cancel'
--         AND no_coa LIKE '2.1%'
--       GROUP BY tgl_journal, no_coa
--      HAVING COUNT(DISTINCT profit_center) > 1;
--
--    Sekarang pemeriksaan itu mengembalikan 9 baris, semuanya 2.10.11.
-- ============================================================================

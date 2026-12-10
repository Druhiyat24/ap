-- ============================================================================
-- PERBAIKAN COA PV-AP/REG/NAG/2026/11/02809-REV_01   (dibuat 10 Des 2026)
--
-- MASALAH
--   PV ini direvisi 13 Nov 2026 pk 11:15 lewat menu "Edit (New)". Saat itu form
--   edit masih menebak kategori barang dengan penyaring nama_coa like '%GR/IR%',
--   padahal nama COA baru saja berganti jadi "GR PIHAK KETIGA - ...". Tebakan
--   gagal -> Customer Category/Mattype/Matclass/N-Code terkirim KOSONG -> query
--   COA memakai LIKE '%%' yang cocok dengan SEMUA baris -> Limit 1 mengambil
--   baris pertama tabel, yaitu 2.10.01 KAIN dan 2.11.01 UTANG KAIN.
--   Akibatnya 11 BPB General (8 LAIN-LAIN + 3 ATK) pindah ke COA KAIN, dan
--   kesalahan itu ikut terbawa ke jurnal Bank Out pembayarannya.
--
--   Kodenya SUDAH diperbaiki 17 Nov 2026 (commit 98c3b1d4, a7c68f0f) dan sejak
--   10 Des 2026 ditambah penjaga pv_coa_kategori.php yang menolak simpan kalau
--   kategorinya kosong. Berkas ini hanya membereskan data yang terlanjur salah.
--   Dokumen lain TIDAK ada yang kena (sudah disisir 10 Des 2026).
--
-- YANG DIUBAH: 13 baris di tbl_list_journal, HANYA kolom no_coa & nama_coa.
--   Tidak ada nilai uang yang berubah, jadi jurnalnya tetap balance.
--   11 baris GR  : 2.10.01 -> 2.10.99 (8 BPB) / 2.10.04 (3 BPB)
--    1 baris utang PV        : 2.11.01 -> 2.11.99
--    1 baris utang Bank Out  : 2.11.01 -> 2.11.99
--
-- CATATAN: periode November 2026 masih Open (Oktober sudah Closed), jadi
--   perbaikan ini tidak menyentuh periode yang sudah ditutup.
--
-- Jalankan di: signalbit_erp (produksi)
-- ============================================================================

-- ---------------------------------------------------------------------------
-- 1. SEBELUM -- lihat dulu keadaan sekarang
-- ---------------------------------------------------------------------------
SELECT no_journal, reff_doc, no_coa, nama_coa, debit, credit, status
  FROM tbl_list_journal
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01'
    OR (no_journal = 'BK/BCA1979/NAG/1126/00342'
        AND reff_doc = 'PV-AP/REG/NAG/2026/11/02809-REV_01')
 ORDER BY no_journal, id;

-- ---------------------------------------------------------------------------
-- 2. PERBAIKAN
-- ---------------------------------------------------------------------------
START TRANSACTION;

-- 2a. 8 BPB General biasa -> GR PIHAK KETIGA - LAIN-LAIN   (harus 8 baris)
UPDATE tbl_list_journal
   SET no_coa = '2.10.99', nama_coa = 'GR PIHAK KETIGA - LAIN-LAIN'
 WHERE no_journal   = 'PV-AP/REG/NAG/2026/11/02809-REV_01'
   AND type_journal = 'AP - Kontrabon'
   AND no_coa       = '2.10.01'
   AND reff_doc IN ('GEN/IN/0926/02960','GEN/IN/0926/02961','GEN/IN/0926/02962',
                    'GEN/IN/1026/03004','GEN/IN/1026/03151','GEN/IN/1026/03178',
                    'GEN/IN/1126/03368','GEN/IN/1126/03370');

-- 2b. 3 BPB ATK -> GR PIHAK KETIGA - ATK                   (harus 3 baris)
UPDATE tbl_list_journal
   SET no_coa = '2.10.04', nama_coa = 'GR PIHAK KETIGA - ATK'
 WHERE no_journal   = 'PV-AP/REG/NAG/2026/11/02809-REV_01'
   AND type_journal = 'AP - Kontrabon'
   AND no_coa       = '2.10.01'
   AND reff_doc IN ('GEN/IN/1026/03022','GEN/IN/1026/03363','GEN/IN/1126/03430');

-- 2c. baris utang di PV                                    (harus 1 baris)
UPDATE tbl_list_journal
   SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_journal   = 'PV-AP/REG/NAG/2026/11/02809-REV_01'
   AND type_journal = 'AP - Kontrabon'
   AND no_coa       = '2.11.01'
   AND reff_doc     = '-';

-- 2d. baris utang di jurnal Bank Out pembayarannya         (harus 1 baris)
--     Kalau ini dilewat, 2.11.01 akan punya debit menggantung 21.570.000.
UPDATE tbl_list_journal
   SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_journal = 'BK/BCA1979/NAG/1126/00342'
   AND reff_doc   = 'PV-AP/REG/NAG/2026/11/02809-REV_01'
   AND no_coa     = '2.11.01';

COMMIT;

-- ---------------------------------------------------------------------------
-- 3. SESUDAH -- pemeriksaan
-- ---------------------------------------------------------------------------

-- 3a. tidak boleh ada sisa 2.10.01 / 2.11.01 di dua dokumen ini (harus 0 baris)
SELECT 'MASIH ADA SISA' AS cek, no_journal, reff_doc, no_coa, nama_coa
  FROM tbl_list_journal
 WHERE no_coa IN ('2.10.01','2.11.01')
   AND (no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01'
        OR (no_journal = 'BK/BCA1979/NAG/1126/00342'
            AND reff_doc = 'PV-AP/REG/NAG/2026/11/02809-REV_01'));

-- 3b. jurnal PV tetap balance (selisih harus 0)
SELECT no_journal,
       SUM(debit)  AS total_debit,
       SUM(credit) AS total_credit,
       SUM(debit) - SUM(credit) AS selisih
  FROM tbl_list_journal
 WHERE no_journal IN ('PV-AP/REG/NAG/2026/11/02809-REV_01','BK/BCA1979/NAG/1126/00342')
   AND status <> 'Cancel'
 GROUP BY no_journal;

-- 3c. GR per BPB sekarang harus SAMA dengan COA di jurnal BPB-nya sendiri
--     (kolom beda harus kosong semua)
SELECT pv.reff_doc, pv.no_coa AS coa_pv, b.no_coa AS coa_bpb,
       IF(pv.no_coa = b.no_coa, '', 'BEDA') AS beda
  FROM tbl_list_journal pv
  INNER JOIN (SELECT no_journal, MIN(no_coa) no_coa
                FROM tbl_list_journal
               WHERE type_journal = 'AP - BPB' AND no_coa LIKE '2.10%' AND status <> 'Cancel'
               GROUP BY no_journal) b ON b.no_journal = pv.reff_doc
 WHERE pv.no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01'
   AND pv.type_journal = 'AP - Kontrabon'
   AND pv.no_coa LIKE '2.10%'
 ORDER BY pv.reff_doc;

-- 3d. saldo gantung per COA harus NOL untuk 11 BPB + PV + Bank Out ini
SELECT no_coa, nama_coa,
       SUM(debit) AS d, SUM(credit) AS k, SUM(debit - credit) AS net
  FROM tbl_list_journal
 WHERE status <> 'Cancel'
   AND no_coa LIKE '2.1%'
   AND (no_journal LIKE 'PV-AP/REG/NAG/2026/11/02809%'
        OR no_journal IN ('GEN/IN/0926/02960','GEN/IN/0926/02961','GEN/IN/0926/02962',
                          'GEN/IN/1026/03004','GEN/IN/1026/03022','GEN/IN/1026/03151',
                          'GEN/IN/1026/03178','GEN/IN/1026/03363','GEN/IN/1126/03368',
                          'GEN/IN/1126/03370','GEN/IN/1126/03430'))
 GROUP BY no_coa, nama_coa
 ORDER BY no_coa;

-- ===========================================================================
-- PERBAIKAN DATA PRODUKSI (signalbit_erp)
-- Tanggal : 30 November 2026
-- Kolom   : tbl_pv_h.ctb  (Charge To Buyer) pada Payment Voucher EXIM
-- Lingkup : 4 dokumen bernomor PV/NAG/1126/... (diputuskan pemakai 30 Nov 2026)
--
-- ATURANNYA
--   Charge To Buyer hanya diisi kalau memonya DITAGIHKAN ke buyer
--   (memo_h.ditagihkan = 'Y'). Memo yang tidak ditagihkan tidak punya buyer
--   yang ditagih, jadi isinya "-".
--
-- KENAPA KEEMPATNYA SALAH
--   Kotak Charge To Buyer di form EXIM bersifat readonly dan isinya diambil
--   dari tbl_pv_memo_temp - keranjang memo milik user yang sedang LOGIN,
--   bukan dari memo dokumen yang bersangkutan. Keranjang itu bocor: waktu
--   simpan, yang dihapus hanya memo yang ikut tersimpan
--   (delete ... where no_memo = '<memo baris ini>'), sedangkan baris yang
--   dibuang pemakai lewat tombol Delete Row cuma hilang dari layar - memonya
--   tetap tinggal di keranjang. Sisa memo itu menempel selamanya dan, karena
--   query buyernya memakai "limit 1", bisa menyumbang buyer untuk dokumen
--   yang memonya sendiri tidak ditagihkan.
--
--   Paling kelihatan pada PV/NAG/1126/00150: tersimpan "-" sejak 26 Nov
--   (voucher cetaknya pun "-"), lalu 30 Nov 10:46 dokumennya dibuka di menu
--   Edit dan disimpan - berubah jadi "KANMAX ENTERPRISES LTD", padahal buyer
--   memonya EPOCH LAY ENTERPRISE LTD. Nilai sebelum diedit masih terarsip di
--   tbl_edit_pv_h.
--
--   Penyebabnya sudah ditambal di kode (aturan tunggal di
--   module/AP/pv_exim_ctb.php): nilai yang TERSIMPAN sekarang dihitung ulang
--   di server dari memo yang benar-benar masuk ke dokumennya, jadi isi
--   keranjang tidak bisa lagi menempel.
--
-- LINGKUP & RISIKO
--   4 baris di tbl_pv_h. Tidak ada jurnal yang tersentuh - ctb cuma kolom
--   keterangan di header PV, tidak dipakai perhitungan apa pun.
--   PERHATIAN: tiga di antaranya berstatus Approved (00011, 00046, 00133).
--   Kalau vouchernya sudah tercetak dgn nama buyer, cetakan lama akan beda
--   dgn layar sesudah perbaikan ini.
--
--   PV bernomor SELAIN 1126/ sengaja TIDAK ikut (keputusan pemakai 30 Nov
--   2026). Yang dibiarkan: PV/NAG/0326/00436, 00437, 00447, 00456,
--   PV/NAG/0526/00804, 00834, PV/NAG/1026/00143.
-- ===========================================================================

USE signalbit_erp;

-- 1. Keadaan sekarang -------------------------------------------------------
SELECT 'SEBELUM' AS tahap, h.no_pv, h.ctb, h.status, h.create_by, h.create_date,
       h.update_by, h.update_date,
       GROUP_CONCAT(DISTINCT d.reff_doc)    AS memo,
       GROUP_CONCAT(DISTINCT m.ditagihkan)  AS ditagihkan
  FROM tbl_pv_h h
  JOIN tbl_pv   d ON d.no_pv   = h.no_pv
  JOIN memo_h   m ON m.nm_memo = d.reff_doc
 WHERE h.no_pv IN ('PV/NAG/1126/00011','PV/NAG/1126/00046',
                   'PV/NAG/1126/00133','PV/NAG/1126/00150')
 GROUP BY h.no_pv
 ORDER BY h.no_pv;

-- Nilai asli PV/NAG/1126/00150 yang terarsip saat dokumennya diedit
-- (harus tertulis "-")
SELECT 'ARSIP' AS tahap, no_pv, ctb, status, create_date
  FROM tbl_edit_pv_h
 WHERE no_pv = 'PV/NAG/1126/00150';

-- 2. Simpan nilai lama ------------------------------------------------------
CREATE TABLE IF NOT EXISTS bak20261130_ctb_pv_exim (
    no_pv       VARCHAR(50) NOT NULL,
    ctb_lama    VARCHAR(255) DEFAULT NULL,
    status      VARCHAR(50)  DEFAULT NULL,
    disalin     DATETIME     DEFAULT NULL,
    PRIMARY KEY (no_pv)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT IGNORE INTO bak20261130_ctb_pv_exim (no_pv, ctb_lama, status, disalin)
SELECT no_pv, ctb, status, NOW()
  FROM tbl_pv_h
 WHERE no_pv IN ('PV/NAG/1126/00011','PV/NAG/1126/00046',
                 'PV/NAG/1126/00133','PV/NAG/1126/00150');

-- 3. Kembalikan ke "-" ------------------------------------------------------
--    BERPAGAR dua lapis:
--    (a) hanya dokumen yang TIDAK punya satu pun memo ditagihkan = 'Y';
--    (b) hanya yang ctb-nya memang masih terisi.
--    Jadi menjalankan ulang = 0 row affected, dan kalau ternyata ada memo
--    yang ditagihkan, barisnya DILEWATI, bukan dikosongkan.
UPDATE tbl_pv_h h
   SET h.ctb = '-'
 WHERE h.no_pv IN ('PV/NAG/1126/00011','PV/NAG/1126/00046',
                   'PV/NAG/1126/00133','PV/NAG/1126/00150')
   AND TRIM(COALESCE(h.ctb,'')) NOT IN ('','-')
   AND NOT EXISTS (
         SELECT 1
           FROM tbl_pv d
           JOIN memo_h m ON m.nm_memo = d.reff_doc
          WHERE d.no_pv = h.no_pv
            AND m.ditagihkan = 'Y');

-- 4. Hasil ------------------------------------------------------------------
SELECT 'SESUDAH' AS tahap, no_pv, ctb, status, update_by, update_date
  FROM tbl_pv_h
 WHERE no_pv IN ('PV/NAG/1126/00011','PV/NAG/1126/00046',
                 'PV/NAG/1126/00133','PV/NAG/1126/00150')
 ORDER BY no_pv;

-- Harus 0 baris: PV EXIM bernomor 1126/ yang ctb-nya masih terisi padahal
-- tidak satu pun memonya ditagihkan.
SELECT 'SISA' AS tahap, h.no_pv, h.ctb
  FROM tbl_pv_h h
  JOIN tbl_pv   d ON d.no_pv   = h.no_pv
  JOIN memo_h   m ON m.nm_memo = d.reff_doc
 WHERE h.for_pay = 'Export - Import'
   AND h.no_pv LIKE 'PV/NAG/1126/%'
   AND TRIM(COALESCE(h.ctb,'')) NOT IN ('','-')
 GROUP BY h.no_pv, h.ctb
HAVING GROUP_CONCAT(DISTINCT m.ditagihkan) = 'N';

-- Salinan nilai lama, untuk berjaga-jaga
SELECT 'SALINAN' AS tahap, no_pv, ctb_lama, status, disalin
  FROM bak20261130_ctb_pv_exim ORDER BY no_pv;

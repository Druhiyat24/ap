-- ===========================================================================
-- BERKAS GABUNGAN UNTUK PRODUKSI (signalbit_erp)
-- Tanggal : 1 Desember 2026
--
-- YANG BENAR-BENAR PERLU DIJALANKAN HANYA BAGIAN A.
--
--   BAGIAN A  Hak akses menu Bank Reconciliation (menurole id 158 +
--             useraccess). WAJIB - tanpa ini menunya tidak muncul untuk
--             siapa pun. Diperiksa langsung ke produksi 1 Des 2026:
--             id 158 BELUM ada.
--
--   BAGIAN B  Charge To Buyer 4 PV EXIM bernomor 1126/.
--             *** SUDAH DIJALANKAN 30 Nov 2026 pukul 11:26 *** - diperiksa
--             langsung ke produksi 1 Des 2026: tabel salinan
--             bak20261130_ctb_pv_exim sudah ada berisi keempat nilai lama,
--             dan keempat ctb-nya sudah "-". Bagian ini DIBIARKAN di sini
--             sebagai jaring pengaman kalau basis data suatu saat
--             dikembalikan dari cadangan lama; menjalankannya lagi mengenai
--             0 baris. Berkas aslinya
--             (db_fix_LIVE_20261130_ctb_pv_exim.sql) tetap di repo sebagai
--             riwayat - jangan dijalankan sendiri lagi.
--
-- Aman diulang: tidak ada DROP, tidak ada DELETE. Setiap penulisan berpagar
-- NOT EXISTS atau syarat yang gugur sendiri pada putaran kedua. Teruji dua
-- putaran di basis data sekali pakai berisi salinan baris produksi
-- (menurole 146 baris, useraccess 16, tbl_pv_h 4, tbl_pv 16, memo_h 4):
-- 15 pernyataan, 0 gagal, putaran kedua tidak mengubah apa pun.
-- ===========================================================================
USE signalbit_erp;


-- ###########################################################################
-- BAGIAN A - HAK AKSES MENU BANK RECONCILIATION
-- ###########################################################################
/*
   APA YANG BERUBAH. Sampai sekarang butir menu Bank Reconciliation menumpang
   hak akses 'E - Statement' (menurole id 62) - sengaja, supaya menunya bisa
   dicoba tanpa menyentuh basis data produksi dulu. Mulai 1 Des 2026 menu ini
   punya haknya SENDIRI atas permintaan pemakai, jadi siapa yang boleh
   membukanya bisa diatur dari menu User Role seperti menu lain.

   KENAPA id 158, bukan sembarang angka. menu.php mengunci sebagian butir
   menunya dengan strpos($id, '50') terhadap STRING hasil GROUP_CONCAT
   ("50,51,64,..."). Pola itu cocok juga DI DALAM angka lain - id 150 akan
   ikut mencocoki '50'. Angka 158 sudah diperiksa terhadap SELURUH 45 pola
   strpos yang ada di menu.php (31,33,50,51,52,53,64,65,66,77,82,83,84,85,88,
   89,90,91,92,93,94,95,98,100,101,103,104,105,106,107,108,109,110,111,113,
   114,117,118,119,120,121,122,124,127,129): tidak satu pun jadi bagian dari
   "158". Butir menunya sendiri dicocokkan PERSIS dengan == lewat query
   tersendiri ($idBR), bukan strpos.

   156 dilewati karena memuat "56" (Acct - Copy saldo TB) - lihat keterangan
   panjangnya di db_migrate_LIVE_20261127_prepaid_expense.sql. 157 dipesan
   untuk menu Prepaid Expense (migrasi itu belum dijalankan). Id tertinggi di
   menurole produksi saat berkas ini dibuat: 155 (diperiksa langsung 1 Des 2026).

   SIAPA YANG DAPAT AKSESNYA. Disamakan dengan pemegang 'E - Statement' yang
   sekarang (16 orang di produksi per 1 Des 2026) - supaya tidak ada yang
   kehilangan akses yang selama ini sudah ia punya. Mau menambah/mengurangi,
   lakukan dari menu User Role, jangan mengubah berkas ini.

   CATATAN: halaman bank_reconciliation.php sendiri TIDAK punya penjaga akses
   di servernya, sama seperti halaman lain di aplikasi ini - penyaringannya
   ada di menu. Siapa pun yang tahu alamatnya tetap bisa membukanya langsung.
   Itu perilaku lama seluruh aplikasi, bukan bawaan perubahan ini.
*/

-- A0. Keadaan sekarang. Baris 158 harus BELUM ada.
SELECT 'CEK-A' AS tahap, id, menu, status, menu_group
  FROM menurole
 WHERE id IN (155, 156, 157, 158)
 ORDER BY id;

-- A1. Baris menurole ---------------------------------------------------------
INSERT INTO `menurole` (`id`, `menu`, `display_name`, `menu_group`, `status`, `profit_center`)
SELECT 158, 'Bank Reconciliation', 'Bank Reconciliation', 'Bank', 'Menu', 'NAG'
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `menurole`
                    WHERE `id` = 158 OR `menu` = 'Bank Reconciliation');

-- A2. Hak aksesnya -----------------------------------------------------------
--     Disalin dari pemegang 'E - Statement'. fullname ikut disalin supaya
--     tidak kosong di layar User Role.
INSERT INTO `useraccess` (`username`, `fullname`, `menu`, `create_date`, `create_user`)
SELECT ua.`username`, ua.`fullname`, 'Bank Reconciliation', NOW(), 'migrasi-20261201'
  FROM `useraccess` ua
 WHERE ua.`menu` = 'E - Statement'
   AND NOT EXISTS (SELECT 1 FROM `useraccess` x
                    WHERE x.`username` = ua.`username`
                      AND x.`menu` = 'Bank Reconciliation');

-- A3. Pemeriksaan ------------------------------------------------------------
-- Harus 1 baris: id 158, status 'Menu', menu_group 'Bank'.
SELECT 'HASIL-A1' AS tahap, id, menu, display_name, menu_group, status, profit_center
  FROM menurole
 WHERE menu = 'Bank Reconciliation';

-- Harus sebanyak pemegang 'E - Statement' (16 orang per 1 Des 2026).
SELECT 'HASIL-A2' AS tahap, COUNT(*) AS jumlah_user
  FROM useraccess
 WHERE menu = 'Bank Reconciliation';

-- Harus 0 baris: pemegang E - Statement yang belum kebagian.
SELECT 'SISA-A' AS tahap, ua.username
  FROM useraccess ua
 WHERE ua.menu = 'E - Statement'
   AND NOT EXISTS (SELECT 1 FROM useraccess x
                    WHERE x.username = ua.username
                      AND x.menu = 'Bank Reconciliation');


-- ###########################################################################
-- BAGIAN B - CHARGE TO BUYER 4 PV EXIM BERNOMOR 1126/  *** SUDAH DIJALANKAN ***
-- (salinan db_fix_LIVE_20261130_ctb_pv_exim.sql)
-- ###########################################################################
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

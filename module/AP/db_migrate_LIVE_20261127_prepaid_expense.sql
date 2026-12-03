/* ============================================================================
   MIGRASI PRODUKSI - MENU PREPAID EXPENSE / ASSET REGISTRATION
   Dibuat 27 Nov 2026. JALANKAN SEKALI di basis data produksi (signalbit_erp).

   Isinya TAMBAHAN semua - tidak ada satu pun baris/tabel lama yang diubah
   atau dihapus. Aman diulang: semuanya pakai IF NOT EXISTS / penjaga NOT
   EXISTS, jadi kalau terlanjur dijalankan dua kali tidak menggandakan apa pun.

   Yang dibuat:
     1. ap_prepaid_reg_h  - kepala registrasi (1 Bank Out + 1 COA prepaid)
     2. ap_prepaid_reg_d  - rincian beban (COA beban x cost center)
     3. menurole id 157   - 'Acct - Prepaid Expense'
     4. useraccess        - untuk 5 orang yang sekarang memegang
                            'Acct - Prepaid Tax' (ila, indro, jefri, widiya,
                            willy); tambahkan sendiri kalau ada yang kurang.

   KENAPA id 157, bukan sembarang angka: menu.php mengunci butir menu dengan
   strpos($id, '50') terhadap STRING hasil GROUP_CONCAT ("50,51,64,..."). Pola
   itu cocok juga DI DALAM angka lain - id 150 akan ikut mencocoki '50', jadi
   orang yang cuma diberi menu baru ini malah ikut melihat Memorial Journal.
   Angka 157 sudah diperiksa terhadap SEMUA 38 id yang dicek di menu.php
   (31,33,50,51,52,53,64,65,66,82,83,84,85,90,91,92,93,94,95,98,100,101,103,
   104,105,106,107,108,110,113,114,119,120,121,122,124,127,129): tidak satu
   pun jadi bagian dari "157". Id tertinggi di menurole produksi saat ini 155.

   156 SENGAJA DILEWATI, walau itu nomor urut berikutnya: "156" memuat "56",
   dan 56 itu 'Acct - Copy saldo TB'. Sekarang memang belum berbahaya -
   status 56 bukan 'Menu' jadi tidak pernah masuk ke $id, dan tidak ada
   strpos($id,'56') di menu.php - tapi cukup seseorang mengubah statusnya
   jadi 'Menu' suatu hari untuk membangunkan ranjaunya. 157 bersih terhadap
   SELURUH id Acct (50-56, 64, 65, 82, 90, 104-108), apa pun statusnya.

   Collation SENGAJA ditulis utf8mb4_general_ci - sama persis dengan
   tbl_list_journal.no_journal/no_coa dan b_master_cc.no_cc yang akan
   di-join. Kalau dibiarkan ikut default server, join-nya bisa gagal dengan
   "Illegal mix of collations".
   ============================================================================ */

/* ---------------------------------------------------------------- 1. KEPALA */
CREATE TABLE IF NOT EXISTS `ap_prepaid_reg_h` (
  `id`            INT(11)       NOT NULL AUTO_INCREMENT,
  `no_reg`        VARCHAR(50)   NOT NULL COMMENT 'PAR/NAG/mmyy/00001',
  `reg_date`      DATE          NOT NULL COMMENT 'tanggal registrasi, bukan tanggal Bank Out',
  `no_bankout`    VARCHAR(100)  NOT NULL COMMENT 'tbl_list_journal.no_journal, BK/...',
  `bankout_date`  DATE          DEFAULT NULL,
  `reff_doc`      VARCHAR(100)  DEFAULT NULL COMMENT 'PV/...',
  `profit_center` VARCHAR(50)   DEFAULT NULL,
  `no_coa`        VARCHAR(50)   NOT NULL COMMENT 'COA prepaid 1.51.xx',
  `curr`          VARCHAR(10)   NOT NULL DEFAULT 'IDR',
  `rate`          DECIMAL(20,4) NOT NULL DEFAULT 1.0000 COMMENT 'diambil apa adanya dari jurnal Bank Out',
  `amount`        DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'nilai mata uang dokumen - disimpan utk laporan Subledger',
  `amount_idr`    DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'DASAR amortisasi - transaksinya IDR',
  `start_date`    DATE          DEFAULT NULL,
  `end_date`      DATE          DEFAULT NULL,
  `days`          INT(11)       NOT NULL DEFAULT 0 COMMENT 'hari INKLUSIF, start s/d end',
  /* HANYA DUA status - diputuskan pemakai 27 Nov 2026 ("status sepertinya
     post dan cancel saja"). Yang Cancel MEMBEBASKAN Bank Out-nya: dokumen itu
     muncul lagi sbg calon di form Create, karena UNIQUE KEY di bawah memang
     tidak memandang status dan penyaring calonnya membuang yang <> 'Cancel'.
     Tidak ada status antara - alokasi wajib pas 0 sebelum boleh disimpan,
     jadi tidak mungkin ada registrasi setengah jadi. */
  `status`        VARCHAR(20)   NOT NULL DEFAULT 'Post' COMMENT 'Post | Cancel',
  /* Kolom bantu yang DIHITUNG SENDIRI dari status: 1 kalau hidup, NULL kalau
     Cancel. Gunanya cuma satu - jadi bagian UNIQUE KEY di bawah.

     Di MySQL/MariaDB dua NULL TIDAK dianggap sama, jadi baris Cancel boleh
     sebanyak apa pun untuk (bank out, coa) yang sama, sementara yang HIDUP
     tetap tidak boleh lebih dari satu. Itu persis yang diminta: "kalau cancel
     nomor bank out nya bisa dibuat lagi".

     PERSISTENT (bukan VIRTUAL) supaya pasti bisa diindeks di MariaDB 10.4
     maupun 10.11. Karena dihitung sendiri, kode tidak bisa lupa mengisinya. */
  `aktif`         TINYINT(1)    AS (IF(`status` = 'Cancel', NULL, 1)) PERSISTENT,
  `keterangan`    TEXT          DEFAULT NULL COMMENT 'salinan keterangan baris Bank Out-nya',
  `create_by`     VARCHAR(100)  DEFAULT NULL,
  `create_date`   DATETIME      DEFAULT NULL,
  `update_by`     VARCHAR(100)  DEFAULT NULL,
  `update_date`   DATETIME      DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_no_reg` (`no_reg`),
  /* Penjaga aturan pokok "1 registrasi = 1 Bank Out + 1 COA prepaid".
     Ditaruh di basis data, bukan cuma di layar - supaya dua orang yang
     menyimpan berbarengan tidak bisa mendaftarkan dokumen yang sama.
     Kolom `aktif` ikut supaya baris Cancel tidak menghalangi pendaftaran
     ulang (lihat keterangannya di atas). */
  UNIQUE KEY `uq_bankout_coa_aktif` (`no_bankout`, `no_coa`, `aktif`),
  KEY `ix_coa`    (`no_coa`),
  KEY `ix_period` (`start_date`, `end_date`),
  KEY `ix_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* --------------------------------------------------------------- 2. RINCIAN */
CREATE TABLE IF NOT EXISTS `ap_prepaid_reg_d` (
  `id`         INT(11)       NOT NULL AUTO_INCREMENT,
  `no_reg`     VARCHAR(50)   NOT NULL,
  `urut`       INT(11)       NOT NULL DEFAULT 0,
  `coa_exp`    VARCHAR(50)   NOT NULL COMMENT 'COA beban - hanya yang wajib cost center',
  `no_cc`      VARCHAR(255)  NOT NULL COMMENT 'b_master_cc.no_cc',
  `alloc_mode` VARCHAR(20)   NOT NULL DEFAULT 'Percentage' COMMENT 'Percentage | Amount',
  `input_val`  DECIMAL(20,4) NOT NULL DEFAULT 0.0000 COMMENT 'apa yang diketik pemakai',
  `amount_idr` DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'hasilnya dlm rupiah',
  `keterangan` VARCHAR(500)  DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_noreg` (`no_reg`),
  KEY `ix_coa`   (`coa_exp`),
  KEY `ix_cc`    (`no_cc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* ---------------------------------------------------------------- 3. MENUROLE
   Dibungkus penjaga supaya aman diulang. */
INSERT INTO `menurole` (`id`, `menu`, `display_name`, `menu_group`, `status`, `profit_center`)
SELECT 157, 'Acct - Prepaid Expense', NULL, 'Accounting', 'Menu', 'NAG'
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `menurole` WHERE `id` = 157 OR `menu` = 'Acct - Prepaid Expense');

/* -------------------------------------------------------------- 4. USERACCESS
   Disamakan dgn pemegang 'Acct - Prepaid Tax' - pekerjaannya sejenis.
   fullname ikut disalin dari baris yang sudah ada supaya tidak kosong. */
INSERT INTO `useraccess` (`username`, `fullname`, `menu`, `create_date`, `create_user`)
SELECT ua.`username`, ua.`fullname`, 'Acct - Prepaid Expense', NOW(), 'migrasi-20261127'
  FROM `useraccess` ua
 WHERE ua.`menu` = 'Acct - Prepaid Tax'
   AND NOT EXISTS (SELECT 1 FROM `useraccess` x
                    WHERE x.`username` = ua.`username`
                      AND x.`menu` = 'Acct - Prepaid Expense');

/* =============================================================== PEMERIKSAAN
   Jalankan bagian ini sesudahnya - hasilnya harus seperti yang ditulis. */

-- Harus 2 baris: ap_prepaid_reg_h dan ap_prepaid_reg_d
SELECT table_name, table_collation
  FROM information_schema.tables
 WHERE table_schema = DATABASE()
   AND table_name IN ('ap_prepaid_reg_h', 'ap_prepaid_reg_d');

-- Harus 1 baris: id 157, status Menu
SELECT id, menu, menu_group, status, profit_center
  FROM menurole
 WHERE menu = 'Acct - Prepaid Expense';

-- Harus 5 baris (ila, indro, jefri, widiya, willy) - selama daftar pemegang
-- 'Acct - Prepaid Tax' belum berubah.
SELECT username, menu, create_user
  FROM useraccess
 WHERE menu = 'Acct - Prepaid Expense'
 ORDER BY username;

-- Penjaga jebakan strpos(). Yang berbahaya HANYA id yang bisa satu kantong
-- dgn 157 di dalam $id - yaitu menu Acct - jadi penyaringnya dibatasi ke situ
-- (kalau tidak, id 1/5/7/15 dari menu lain ikut terjaring padahal tidak
-- pernah bertemu). Harus 0 baris.
SELECT id, menu, status
  FROM menurole
 WHERE id <> 157
   AND menu LIKE '%Acct%'
   AND (CAST(id AS CHAR) LIKE '%157%' OR '157' LIKE CONCAT('%', CAST(id AS CHAR), '%'));

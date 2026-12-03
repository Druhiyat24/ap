/* ============================================================================
   MIGRASI PRODUKSI - GABUNGAN 3 DESEMBER 2026
   Basis data: signalbit_erp @ 10.10.5.12
   JALANKAN SEKALI, DARI ATAS KE BAWAH, SEBAGAI SATU BERKAS.

   Isinya TIGA bagian, dan semuanya TAMBAHAN - tidak ada satu pun baris,
   kolom, tabel atau objek lama yang diubah atau dihapus. Seluruhnya aman
   diulang (IF NOT EXISTS / penjaga NOT EXISTS / DROP-CREATE khusus objek
   2027), jadi kalau terlanjur dijalankan dua kali tidak menggandakan apa pun.

       BAGIAN A  Menu Prepaid Expense - 2 tabel, menurole 157, useraccess
       BAGIAN B  Saldo awal Prepaid Expense - satu kolom `sumber`
       BAGIAN C  Persiapan tahun 2027 - kolom, peta bulan, tabel, view,
                 prosedur, event

   URUTANNYA MENGIKAT UNTUK A LALU B: bagian B meng-ALTER tabel yang dibuat
   bagian A. Bagian C berdiri sendiri dan boleh di mana saja, tapi ditaruh
   PALING BAWAH dengan sengaja - lihat catatan DELIMITER di bawah.

   ----------------------------------------------------------------------------
   JANGAN DIJALANKAN PER PERNYATAAN

   Bagian C memuat blok DELIMITER $$ (3 prosedur + 2 event). Jalankan berkas
   ini UTUH lewat klien yang mengerti DELIMITER - mysql command line atau
   phpMyAdmin. Kalau ditempel sepotong-sepotong ke alat yang tidak mengerti
   DELIMITER, isi prosedurnya akan terpotong di titik koma pertama.

       mysql -h 10.10.5.12 -u root -p signalbit_erp < db_LIVE_20261203_GABUNGAN.sql

   ----------------------------------------------------------------------------
   BATAS WAKTU

   BAGIAN C WAJIB sudah jalan SEBELUM 1 Januari 2027. Tanpa kolom & peta
   bulan 2027, halaman FS/TB/FS1 error begitu tanggal filternya masuk 2027,
   dan Copy Saldo Desember gagal DIAM-DIAM - tbl_saldo_tb terisi tapi
   saldo_awal_tb tidak ter-update. Bagian A & B tidak ada batas waktunya.

   ----------------------------------------------------------------------------
   YANG SENGAJA TIDAK IKUT DI SINI

   1. Isi daftar saldo awal prepaid. Bagian B cuma menambah kolom penandanya;
      daftarnya disusun akuntansi lewat
      db_inject_LIVE_20261203_prepaid_saldo_awal.sql - berkas terpisah yang
      datang kosong, lengkap dgn lima query pembantu dan empat pemeriksaan.
      Angka yang harus dikejar per 30 Nov 2026 (cut-off 1 Des, dan November
      belum diamortisasi): 1.51.01 Rp 535.731.595,51 + 1.51.02
      Rp 11.908.528,75 + 1.51.99 Rp 81.781.507,12 = Rp 629.421.631,38 -
      akan turun begitu GM November dibuat, pakai angka sesudahnya.
      Menu Prepaid Expense tetap jalan tanpa daftar itu; yang belum muncul
      cuma saldo sebelum cut-off.

   2. Migrasi lama yang TERNYATA SUDAH DIJALANKAN. Diperiksa langsung ke
      produksi 3 Des 2026, satu per satu, dan semuanya sudah ada - jadi tidak
      perlu ikut:
        - saldo awal FS1 piutang/utang antar divisi (25 Nov): tabel salinan
          bak20261125_... ada 2 baris, dan selisih FS1 vs FS2 untuk
          1.91.01/2.21.01 sudah 0,00
        - menurole 158 Bank Reconciliation (1 Des): ada, status Menu
        - FKG & TJ kembali ke NAG/NAK (2 Des): master_pc tinggal NAG & NAK,
          dan 0 cost center ERP ber-id_pc FKG/TJ
        - tbl_ppn_masukan_upload, tbl_log_ftr, log_jurnal_thr,
          ir_kontrabon_h.amount_add_pv, trigger supplier di tbl_list_journal,
          menurole 137/138/141/142/146/147: semuanya sudah ada

   ----------------------------------------------------------------------------
   TIAP BAGIAN ADALAH SALINAN UTUH BERKAS ASLINYA

   Supaya tidak ada risiko salah salin, ketiga bagian di bawah disalin apa
   adanya dari berkasnya masing-masing:
       db_migrate_LIVE_20261127_prepaid_expense.sql
       db_migrate_LIVE_20261203_prepaid_saldo_awal.sql
       db_migrate_LIVE_20261201_tahun_2027.sql
   Termasuk bagian PEMERIKSAAN milik masing-masing, yang akan ikut tercetak
   hasilnya di akhir tiap bagian. KALAU SUATU SAAT SALAH SATU BERKAS ASLINYA
   DIPERBAIKI, berkas gabungan ini ikut diperbarui - kalau tidak, ada dua
   versi yang berbeda dan yang dijalankan orang belum tentu yang benar.
   ============================================================================ */




/* ==========================================================================
   BAGIAN A - MENU PREPAID EXPENSE
   Salinan utuh dari db_migrate_LIVE_20261127_prepaid_expense.sql
   ========================================================================== */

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


/* ==========================================================================
   BAGIAN B - SALDO AWAL PREPAID EXPENSE
   Salinan utuh dari db_migrate_LIVE_20261203_prepaid_saldo_awal.sql
   ========================================================================== */

/* ============================================================================
   MIGRASI PRODUKSI - SALDO AWAL PREPAID EXPENSE
   Dibuat 3 Des 2026. JALANKAN SEKALI di basis data produksi (signalbit_erp),
   SESUDAH db_migrate_LIVE_20261127_prepaid_expense.sql (butuh ap_prepaid_reg_h).

   Isinya SATU KOLOM BARU. Tidak ada tabel baru, tidak ada baris lama yang
   diubah, dan aman diulang (ADD COLUMN IF NOT EXISTS).

   ----------------------------------------------------------------------------
   KENAPA TIDAK ADA TABEL SALDO AWAL

   Rancangan pagi 3 Des 2026 memakai tabel sendiri (ap_prepaid_saldo_awal),
   dengan saldo awal ditawarkan di form Create untuk didaftarkan. DIBATALKAN
   pemakai hari yang sama: saldo awal TIDAK lewat registrasi lagi, dan
   amortisasinya tetap dibuat SISTEM.

   Begitu dua syarat itu digabung, bentuk datanya jadi sama persis dengan
   registrasi biasa - dokumen, COA prepaid, nilai, tanggal mulai & akhir, dan
   pembagian COA beban x cost center. Jadi saldo awal DITULIS LANGSUNG ke
   ap_prepaid_reg_h / ap_prepaid_reg_d lewat SQL, bukan ke tabel sendiri.

   Yang didapat dari situ bukan cuma lebih sedikit tabel: seluruh mesin yang
   sudah ada langsung bekerja untuknya tanpa satu baris kode pun ditambah -
   jurnal amortisasi harian, menu Amortization Schedule, Sub Ledger, papan
   ringkasan, Edit dan Cancel. Kalau dibuat tabel sendiri, kelima hal itu
   harus diajari mengenal bentuk kedua, dan tiap perbaikan nanti harus
   ditempel dua kali.

   Yang membedakan saldo awal dari registrasi biasa cuma SATU: kolom di bawah.

   ----------------------------------------------------------------------------
   ISI DAFTARNYA

   Lihat db_inject_LIVE_20261203_prepaid_saldo_awal.sql - di situ akuntansi
   mengisi daftarnya (dokumen, COA prepaid, sisa saldo, rentang amortisasi,
   pembagian cost center), lengkap dengan query pembantu dan pengendalinya.
   ============================================================================ */

/* --------------------------------------------------------- KOLOM `sumber`
   Menandai registrasi ini lahir dari mana:

       'BANKOUT'     dibuat orang lewat form Create, dari Bank Out yang
                     tanggalnya MULAI dari cut-off (PPD_CUT_OFF, 1 Des 2026)
       'SALDO AWAL'  di-inject lewat SQL, dari Bank Out SEBELUM cut-off yang
                     masih bersisa

   Dipakai tiga tempat, dan semuanya akan diam-diam salah tanpa kolom ini:

     1. Papan ringkasan menu List memakai aturan "Bank Out transactions =
        Registered + Waiting Registration". Saldo awal TIDAK ikut hitungan
        Bank Out (dokumennya lebih tua dari cut-off), jadi kalau ia ikut
        terhitung sbg Registered, penjumlahan itu tidak cocok lagi. Kartu
        Registered sekarang hanya menghitung 'BANKOUT', dan saldo awal punya
        kartunya sendiri.
     2. Nomor dokumennya tidak bisa jadi penanda. Dua-duanya ber-no_bankout
        BK/... - bedanya cuma tanggal, dan tanggal bukan sesuatu yang enak
        dipakai membedakan asal data.
     3. Laporan dan pemeriksaan ke depan perlu bisa memisahkan "yang dicatat
        sistem sejak live" dari "yang dibawa dari periode lalu".

   Bawaannya 'BANKOUT', jadi seluruh registrasi yang sudah ada benar dengan
   sendirinya dan tidak perlu disentuh. */
ALTER TABLE `ap_prepaid_reg_h`
  ADD COLUMN IF NOT EXISTS `sumber` VARCHAR(20) NOT NULL DEFAULT 'BANKOUT'
      COMMENT 'BANKOUT | SALDO AWAL' AFTER `no_bankout`;

/* =============================================================== PEMERIKSAAN
   Jalankan sesudahnya - hasilnya harus seperti yang ditulis. */

-- Harus 1 baris: sumber, varchar(20), default BANKOUT
SELECT column_name, column_type, column_default
  FROM information_schema.columns
 WHERE table_schema = DATABASE()
   AND table_name = 'ap_prepaid_reg_h'
   AND column_name = 'sumber';

-- Harus 0 baris: tidak boleh ada nilai di luar kedua itu
SELECT no_reg, no_bankout, sumber
  FROM ap_prepaid_reg_h
 WHERE sumber NOT IN ('BANKOUT', 'SALDO AWAL');


/* ==========================================================================
   BAGIAN C - PERSIAPAN TAHUN 2027
   Salinan utuh dari db_migrate_LIVE_20261201_tahun_2027.sql
   ========================================================================== */

/* ============================================================================
   MIGRASI PRODUKSI - PERSIAPAN TAHUN 2027
   Dibuat 1 Des 2026. JALANKAN SEKALI di basis data produksi (signalbit_erp),
   SEBELUM 1 Januari 2027.

   Isinya TAMBAHAN semua - tidak ada baris/tabel/objek 2026 yang diubah atau
   dihapus. Aman diulang (IF NOT EXISTS / penjaga NOT EXISTS / DROP-CREATE
   khusus objek 2027).

   Yang dibuat:
     1. Kolom jan_2027..dec_2027 di saldo_awal_tb, fs_saldo_awal_tb,
        sb_saldo_awal_tb. Halaman FS / TB / FS1 membentuk nama kolom dari
        tanggal filter (mis. jan_2027); tanpa kolom ini halamannya error begitu
        tanggalnya masuk 2027.
     2. tbl_bln_tb: peta Copy Saldo Dec_2026->Jan_2027 s.d. Nov_2027->Dec_2027.
        Tanpa baris ini Copy Saldo Desember gagal DIAM-DIAM (tbl_saldo_tb
        sudah terisi, saldo_awal_tb tidak ter-update).
     3. tbl_tgl_tb: rentang tanggal 12 bulan 2027. Dipakai FS/TB/Cash Flow,
        dashboard, dan penentu "akhir bulan" untuk pilihan kurs di AP & AR.
     4. Tabel b_trial_balance_2027, tb_monthly_2027, tb_pinjaman_2027
        (struktur = versi 2026).
     5. View act_tb_pinjaman_2027 (salinan act_tb_pinjaman_2026, tahun diganti).
     6. Prosedur b_trial_balance_2027, tb_monthly_2027, tb_pinjaman_2027
        (salinan versi 2026, tahun diganti).
     7. Event dashboard_bank_2027 & trial_balance_2027: tiap 10 menit, mulai
        1 Jan 2027 00:00.

   Event 2026 SENGAJA dibiarkan jalan supaya jurnal susulan Desember / audit
   2026 tetap terhitung. Matikan sendiri kalau buku 2026 sudah final:
     ALTER EVENT dashboard_bank_2026 DISABLE;
     ALTER EVENT trial_balance_2026 DISABLE;

   CATATAN tb_pinjaman: rekening 1.10.41 & 1.10.42 SENGAJA tidak dibaca
   (keputusan user 1 Des 2026), sama dengan versi 2026. Versi 2025 di produksi
   memang memuat keduanya - jangan dijadikan acuan.
   ============================================================================ */

-- 1. Kolom saldo bulanan 2027 ----------------------------------------------
ALTER TABLE `saldo_awal_tb`
  ADD COLUMN IF NOT EXISTS `jan_2027` decimal(20,2) NULL DEFAULT NULL AFTER `dec_2026`,
  ADD COLUMN IF NOT EXISTS `feb_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jan_2027`,
  ADD COLUMN IF NOT EXISTS `mar_2027` decimal(20,2) NULL DEFAULT NULL AFTER `feb_2027`,
  ADD COLUMN IF NOT EXISTS `apr_2027` decimal(20,2) NULL DEFAULT NULL AFTER `mar_2027`,
  ADD COLUMN IF NOT EXISTS `may_2027` decimal(20,2) NULL DEFAULT NULL AFTER `apr_2027`,
  ADD COLUMN IF NOT EXISTS `jun_2027` decimal(20,2) NULL DEFAULT NULL AFTER `may_2027`,
  ADD COLUMN IF NOT EXISTS `jul_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jun_2027`,
  ADD COLUMN IF NOT EXISTS `aug_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jul_2027`,
  ADD COLUMN IF NOT EXISTS `sep_2027` decimal(20,2) NULL DEFAULT NULL AFTER `aug_2027`,
  ADD COLUMN IF NOT EXISTS `oct_2027` decimal(20,2) NULL DEFAULT NULL AFTER `sep_2027`,
  ADD COLUMN IF NOT EXISTS `nov_2027` decimal(20,2) NULL DEFAULT NULL AFTER `oct_2027`,
  ADD COLUMN IF NOT EXISTS `dec_2027` decimal(20,2) NULL DEFAULT NULL AFTER `nov_2027`;

ALTER TABLE `fs_saldo_awal_tb`
  ADD COLUMN IF NOT EXISTS `jan_2027` decimal(20,2) NULL DEFAULT NULL AFTER `dec_2026`,
  ADD COLUMN IF NOT EXISTS `feb_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jan_2027`,
  ADD COLUMN IF NOT EXISTS `mar_2027` decimal(20,2) NULL DEFAULT NULL AFTER `feb_2027`,
  ADD COLUMN IF NOT EXISTS `apr_2027` decimal(20,2) NULL DEFAULT NULL AFTER `mar_2027`,
  ADD COLUMN IF NOT EXISTS `may_2027` decimal(20,2) NULL DEFAULT NULL AFTER `apr_2027`,
  ADD COLUMN IF NOT EXISTS `jun_2027` decimal(20,2) NULL DEFAULT NULL AFTER `may_2027`,
  ADD COLUMN IF NOT EXISTS `jul_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jun_2027`,
  ADD COLUMN IF NOT EXISTS `aug_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jul_2027`,
  ADD COLUMN IF NOT EXISTS `sep_2027` decimal(20,2) NULL DEFAULT NULL AFTER `aug_2027`,
  ADD COLUMN IF NOT EXISTS `oct_2027` decimal(20,2) NULL DEFAULT NULL AFTER `sep_2027`,
  ADD COLUMN IF NOT EXISTS `nov_2027` decimal(20,2) NULL DEFAULT NULL AFTER `oct_2027`,
  ADD COLUMN IF NOT EXISTS `dec_2027` decimal(20,2) NULL DEFAULT NULL AFTER `nov_2027`;

ALTER TABLE `sb_saldo_awal_tb`
  ADD COLUMN IF NOT EXISTS `jan_2027` decimal(20,2) NULL DEFAULT NULL AFTER `dec_2026`,
  ADD COLUMN IF NOT EXISTS `feb_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jan_2027`,
  ADD COLUMN IF NOT EXISTS `mar_2027` decimal(20,2) NULL DEFAULT NULL AFTER `feb_2027`,
  ADD COLUMN IF NOT EXISTS `apr_2027` decimal(20,2) NULL DEFAULT NULL AFTER `mar_2027`,
  ADD COLUMN IF NOT EXISTS `may_2027` decimal(20,2) NULL DEFAULT NULL AFTER `apr_2027`,
  ADD COLUMN IF NOT EXISTS `jun_2027` decimal(20,2) NULL DEFAULT NULL AFTER `may_2027`,
  ADD COLUMN IF NOT EXISTS `jul_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jun_2027`,
  ADD COLUMN IF NOT EXISTS `aug_2027` decimal(20,2) NULL DEFAULT NULL AFTER `jul_2027`,
  ADD COLUMN IF NOT EXISTS `sep_2027` decimal(20,2) NULL DEFAULT NULL AFTER `aug_2027`,
  ADD COLUMN IF NOT EXISTS `oct_2027` decimal(20,2) NULL DEFAULT NULL AFTER `sep_2027`,
  ADD COLUMN IF NOT EXISTS `nov_2027` decimal(20,2) NULL DEFAULT NULL AFTER `oct_2027`,
  ADD COLUMN IF NOT EXISTS `dec_2027` decimal(20,2) NULL DEFAULT NULL AFTER `nov_2027`;

-- 2. Peta Copy Saldo (tbl_bln_tb) ------------------------------------------
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Dec_2026', 'Jan_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Dec_2026');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Jan_2027', 'Feb_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Jan_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Feb_2027', 'Mar_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Feb_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Mar_2027', 'Apr_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Mar_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Apr_2027', 'May_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Apr_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'May_2027', 'Jun_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'May_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Jun_2027', 'Jul_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Jun_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Jul_2027', 'Aug_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Jul_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Aug_2027', 'Sep_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Aug_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Sep_2027', 'Oct_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Sep_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Oct_2027', 'Nov_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Oct_2027');
INSERT INTO tbl_bln_tb (from_saldo, to_saldo) SELECT 'Nov_2027', 'Dec_2027' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_bln_tb WHERE from_saldo = 'Nov_2027');

-- 3. Rentang tanggal per bulan 2027 (tbl_tgl_tb) ---------------------------
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '01', '2027', '2027-01-01', '2027-01-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '01' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '02', '2027', '2027-02-01', '2027-02-28' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '02' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '03', '2027', '2027-03-01', '2027-03-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '03' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '04', '2027', '2027-04-01', '2027-04-30' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '04' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '05', '2027', '2027-05-01', '2027-05-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '05' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '06', '2027', '2027-06-01', '2027-06-30' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '06' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '07', '2027', '2027-07-01', '2027-07-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '07' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '08', '2027', '2027-08-01', '2027-08-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '08' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '09', '2027', '2027-09-01', '2027-09-30' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '09' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '10', '2027', '2027-10-01', '2027-10-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '10' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '11', '2027', '2027-11-01', '2027-11-30' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '11' AND tahun = '2027');
INSERT INTO tbl_tgl_tb (bulan, tahun, tgl_awal, tgl_akhir) SELECT '12', '2027', '2027-12-01', '2027-12-31' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM tbl_tgl_tb WHERE bulan = '12' AND tahun = '2027');

-- 4. Tabel per tahun (struktur sama dgn 2026) -------------------------------
CREATE TABLE IF NOT EXISTS `b_trial_balance_2027` LIKE `b_trial_balance_2026`;
CREATE TABLE IF NOT EXISTS `tb_monthly_2027` LIKE `tb_monthly_2026`;
CREATE TABLE IF NOT EXISTS `tb_pinjaman_2027` LIKE `tb_pinjaman_2026`;

-- 5. View act_tb_pinjaman_2027 (dipakai Cash Flow Direct) -------------------
CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `act_tb_pinjaman_2027` AS select 'saldo_jan' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`jan_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`jan_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '01' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_feb' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`feb_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`feb_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '02' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_mar' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`mar_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`mar_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '03' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_apr' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`apr_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`apr_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '04' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_may' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`may_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`may_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '05' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_jun' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`jun_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`jun_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '06' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_jul' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`jul_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`jul_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '07' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_aug' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`aug_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`aug_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '08' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_sep' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`sep_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`sep_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '09' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_oct' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`oct_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`oct_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '10' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_nov' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`nov_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`nov_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '11' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a` union select 'saldo_dec' AS `periode`,`a`.`penerimaan_pinjaman` - `a`.`credit_revaluasi` AS `penerimaan_pinjaman`,`a`.`pembayaran_pinjaman` - `a`.`debit_revaluasi` AS `pembayaran_pinjaman` from (select sum(coalesce(`a`.`penerimaan_pinjaman`,0)) AS `penerimaan_pinjaman`,sum(coalesce(`a`.`pembayaran_pinjaman`,0)) AS `pembayaran_pinjaman`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`debit_idr`),0)) AS `debit_revaluasi`,sum(coalesce(if(`a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0,0,`b`.`credit_idr`),0)) AS `credit_revaluasi` from ((select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_akhir` AS `saldo_akhir`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` - `a`.`saldo_awal_idr` when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then `a`.`credit` when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then 0 end AS `penerimaan_pinjaman`,case when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` < 0 then abs(`a`.`debit`) when `a`.`saldo_awal_idr` > 0 and `a`.`saldo_akhir` > 0 then 0 when `a`.`saldo_awal_idr` < 0 and `a`.`saldo_akhir` > 0 then abs(`a`.`saldo_awal_idr`) end AS `pembayaran_pinjaman` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.02' AS `no_coa`,'008-998-1982' AS `akun`,sum(`saldo_awal_tb`.`dec_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.02','2.20.02')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.02' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a` union select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal_idr` AS `saldo_awal_idr`,`a`.`debit` AS `debit`,`a`.`credit` AS `credit`,`a`.`saldo_awal_idr` + `a`.`debit` - `a`.`credit` AS `saldo_akhir` from (select `a`.`no_coa` AS `no_coa`,`a`.`akun` AS `akun`,`a`.`saldo_awal` AS `saldo_awal`,`a`.`saldo_awal` AS `saldo_awal_idr`,`c`.`debit` AS `debit`,`c`.`credit` AS `credit` from ((select '1.10.01' AS `no_coa`,'008-997-1979' AS `akun`,sum(`saldo_awal_tb`.`dec_2027`) AS `saldo_awal` from `saldo_awal_tb` where `saldo_awal_tb`.`no_coa` in ('1.10.01','2.20.01')) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`debit`) AS `debit`,sum(`tbl_list_journal`.`rate` * `tbl_list_journal`.`credit`) AS `credit` from `tbl_list_journal` where `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and `tbl_list_journal`.`no_coa` = '1.10.01' and (`tbl_list_journal`.`no_journal` like '%BM%' or `tbl_list_journal`.`no_journal` like '%BK%')) `c` on(`c`.`no_coa` = `a`.`no_coa`))) `a`) `a`) `a` left join (select `tbl_list_journal`.`no_coa` AS `no_coa`,`tbl_list_journal`.`debit_idr` AS `debit_idr`,`tbl_list_journal`.`credit_idr` AS `credit_idr` from `tbl_list_journal` where `tbl_list_journal`.`keterangan` like '%REVALUASI%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') or `tbl_list_journal`.`keterangan` like '%REVALUATION%' and `tbl_list_journal`.`no_coa` = '1.10.02' and `tbl_list_journal`.`tgl_journal` between (select `tbl_tgl_tb`.`tgl_awal` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027') and (select `tbl_tgl_tb`.`tgl_akhir` from `tbl_tgl_tb` where `tbl_tgl_tb`.`bulan` = '12' and `tbl_tgl_tb`.`tahun` = '2027')) `b` on(`b`.`no_coa` = `a`.`no_coa`))) `a`;

-- 6. Prosedur pengisi tabel 2027 --------------------------------------------
DELIMITER $$
DROP PROCEDURE IF EXISTS `b_trial_balance_2027`$$
CREATE PROCEDURE `b_trial_balance_2027`()
BEGIN

DECLARE i INT DEFAULT 1; 

delete from b_trial_balance_2027;

ALTER TABLE b_trial_balance_2027 AUTO_INCREMENT = 1;

    insert into b_trial_balance_2027 select '',no_coa,nama_coa,indname1,indname2,indname3,indname4,indname5,saldo_awal,saldo_jan,saldo_feb,saldo_mar,saldo_apr,saldo_may,saldo_jun,saldo_jul,saldo_aug,saldo_sep,saldo_oct,saldo_nov,saldo_dec,CURRENT_TIMESTAMP() from 

    (select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

    left join

    (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

    LEFT JOIN

    (select nocoa coa_no, saldo saldo_awal,(saldo + coalesce((debit_idr - credit_idr),0)) saldo_jan from 

    (select no_coa nocoa,jan_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '01' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '01' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) jan on jan.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_feb from 

    (select no_coa nocoa,feb_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '02' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '02' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) feb on feb.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_mar from 

    (select no_coa nocoa,mar_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '03' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '03' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) mar on mar.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_apr from 

    (select no_coa nocoa,apr_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '04' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '04' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) apr on apr.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_may from 

    (select no_coa nocoa,may_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '05' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '05' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) may on may.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_jun from 

    (select no_coa nocoa,jun_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '06' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '06' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) jun on jun.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_jul from 

    (select no_coa nocoa,jul_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '07' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '07' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) jul on jul.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_aug from 

    (select no_coa nocoa,aug_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '08' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '08' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) aug on aug.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_sep from 

    (select no_coa nocoa,sep_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '09' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '09' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) sep on sep.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_oct from 

    (select no_coa nocoa,oct_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '10' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '10' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) oct on oct.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_nov from 

    (select no_coa nocoa,nov_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '11' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '11' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) nov on nov.coa_no = coa.no_coa left join



    (select nocoa coa_no, (saldo + coalesce((debit_idr - credit_idr),0)) saldo_dec from 

    (select no_coa nocoa,dec_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

    left join

    (select no_coa coa_no,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr  from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '12' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '12' and tahun = '2027') group by no_coa) 

    jnl on jnl.coa_no = saldo.nocoa order by nocoa asc) des on des.coa_no = coa.no_coa 

    order by no_coa asc ;

END$$

DROP PROCEDURE IF EXISTS `tb_monthly_2027`$$
CREATE PROCEDURE `tb_monthly_2027`()
BEGIN

DECLARE i INT DEFAULT 1; 

delete from tb_monthly_2027;

WHILE (i <= 1) DO

    insert into tb_monthly_2027 select id,ind_name,sum(saldo_jan) saldo_jan,sum(saldo_feb) saldo_feb,sum(saldo_mar) saldo_mar,sum(saldo_apr) saldo_apr,sum(saldo_may) saldo_may,sum(saldo_jun) saldo_jun,sum(saldo_jul) saldo_jul,sum(saldo_aug) saldo_aug,sum(saldo_sep) saldo_sep,sum(saldo_oct) saldo_oct,sum(saldo_nov) saldo_nov,sum(saldo_dec) saldo_dec from ((

SELECT id,ind_name,saldo_jan,saldo_feb,saldo_mar,saldo_apr,saldo_may,saldo_jun,saldo_jul,saldo_aug,saldo_sep,saldo_oct,saldo_nov,saldo_dec FROM (

SELECT id,ind_name FROM tbl_master_cashflow) cf LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_jan FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='01' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='01' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) jnl ON jnl.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_feb FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='02' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='02' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) feb ON feb.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_mar FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='03' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='03' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) mar ON mar.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_apr FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='04' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='04' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) apr ON apr.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_may FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='05' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='05' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) may ON may.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_jun FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='06' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='06' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) jun ON jun.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_jul FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='07' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='07' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) jul ON jul.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_aug FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='08' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='08' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) aug ON aug.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_sep FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='09' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='09' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) sep ON sep.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_oct FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='10' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='10' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) oct ON oct.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_nov FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='11' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='11' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) nov ON nov.id_direct_credit=cf.id LEFT JOIN (

SELECT id_direct_credit,sum(credit_idr) saldo_dec FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_cre WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='12' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='12' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_credit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_credit) des ON des.id_direct_credit=cf.id) UNION (

SELECT id,ind_name,-saldo_jan,-saldo_feb,-saldo_mar,-saldo_apr,-saldo_may,-saldo_jun,-saldo_jul,-saldo_aug,-saldo_sep,-saldo_oct,-saldo_nov,-saldo_dec FROM (

SELECT id,ind_name FROM tbl_master_cashflow) cf LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_jan FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='01' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='01' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) jnl ON jnl.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_feb FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='02' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='02' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) feb ON feb.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_mar FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='03' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='03' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) mar ON mar.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_apr FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='04' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='04' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) apr ON apr.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_may FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='05' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='05' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) may ON may.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_jun FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='06' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='06' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) jun ON jun.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_jul FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='07' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='07' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) jul ON jul.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_aug FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='08' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='08' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) aug ON aug.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_sep FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='09' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='09' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) sep ON sep.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_oct FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='10' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='10' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) oct ON oct.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_nov FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='11' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='11' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) nov ON nov.id_direct_debit=cf.id LEFT JOIN (

SELECT id_direct_debit,sum(debit_idr) saldo_dec FROM (

SELECT*FROM (

SELECT*FROM (

select * from view_cf_direct_monthly_deb WHERE tgl_journal BETWEEN (

SELECT tgl_awal FROM tbl_tgl_tb WHERE bulan='12' AND tahun='2027') AND (

SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan='12' AND tahun='2027') GROUP BY id) a WHERE a.asal IN ('Bank','Cash','Petty Cash')) a INNER JOIN (

SELECT no_coa,id_direct_debit FROM mastercoa_v2) b ON b.no_coa=a.coa_no) a GROUP BY a.id_direct_debit) des ON des.id_direct_debit=cf.id ORDER BY cf.id ASC)) a group by a.id ;

    SET i = i+1;

END WHILE;

END$$

DROP PROCEDURE IF EXISTS `tb_pinjaman_2027`$$
CREATE PROCEDURE `tb_pinjaman_2027`()
BEGIN

DECLARE i INT DEFAULT 1; 

delete from tb_pinjaman_2027;

WHILE (i <= 1) DO

    insert into tb_pinjaman_2027 select '17' id,'PENERIMAAN PINJAMAN',-sum(jan_2027) jan_2027,-sum(feb_2027) feb_2027,-sum(mar_2027) mar_2027,-sum(apr_2027) apr_2027,-sum(may_2027) may_2027,-sum(jun_2027) jun_2027,-sum(jul_2027) jul_2027,-sum(aug_2027) aug_2027,-sum(sep_2027) sep_2027,-sum(oct_2027) oct_2027,-sum(nov_2027) nov_2027,-sum(dec_2027) dec_2027 from (select no_coa nocoa,nama_coa namacoa,IF(jan_2027 > 0,jan_2027,0) jan_2027,IF(feb_2027 > 0,feb_2027,0) feb_2027,IF(mar_2027 > 0,mar_2027,0) mar_2027,IF(apr_2027 > 0,apr_2027,0) apr_2027,IF(may_2027 > 0,may_2027,0) may_2027,IF(jun_2027 > 0,jun_2027,0) jun_2027,IF(jul_2027 > 0,jul_2027,0) jul_2027,IF(aug_2027 > 0,aug_2027,0) aug_2027,IF(sep_2027 > 0,sep_2027,0) sep_2027,IF(oct_2027 > 0,oct_2027,0) oct_2027,IF(nov_2027 > 0,nov_2027,0) nov_2027,IF(dec_2027 > 0,dec_2027,0) dec_2027  from saldo_awal_tb where no_coa = '1.10.01' OR no_coa = '1.10.02') a

UNION

select a.id,a.ind_name,saldo_jan,saldo_feb,saldo_mar,saldo_apr,saldo_may,saldo_jun,saldo_jul,saldo_aug,saldo_sep,saldo_oct,saldo_nov,saldo_dec from (select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_jan from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,jan_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '01' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '01' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) a left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_feb from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,feb_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '02' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '02' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) b on b.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_mar from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,mar_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '03' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '03' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) c on c.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_apr from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,apr_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '04' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '04' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) d on d.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_may from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,may_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '05' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '05' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) e on e.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_jun from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,jun_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '06' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '06' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) f on f.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_jul from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,jul_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '07' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '07' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) g on g.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_aug from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,aug_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '08' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '08' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) h on h.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_sep from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,sep_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '09' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '09' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) i on i.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_oct from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,oct_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '10' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '10' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) j on j.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_nov from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,nov_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '11' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '11' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) k on k.id =a.id left join

(select '18' id,'PEMBAYARAN PINJAMAN' ind_name,COALESCE(sum(saldo_akhir),0) saldo_dec from (select no_coa,namacoa,round((saldo + debit_idr) - credit_idr,2) saldo_akhir from 

(select no_coa nocoa,nama_coa namacoa,dec_2027 as saldo from saldo_awal_tb order by no_coa asc) saldo

left join

(select no_coa,nama_coa,'' beg_balance,ind_categori1,ind_categori2,ind_categori3,ind_categori4,id_ctg5 from mastercoa_v2 order by no_coa asc) coa

on coa.no_coa = saldo.nocoa

left join

(select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) a on a.id_ctg5A =coa.id_ctg5

LEFT JOIN

(select no_coa coa_no, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '12' and tahun = '2027') and (select tgl_akhir from tbl_tgl_tb where bulan = '12' and tahun = '2027') group by no_coa) 

jnl on jnl.coa_no = coa.no_coa where no_coa IN ('1.10.01','1.10.02') and round((saldo + debit_idr) - credit_idr,2) > 0 order by no_coa asc) a) l on l.id =a.id ;

    SET i = i+1;

END WHILE;

END$$

-- 7. Event: jalan tiap 10 menit mulai 1 Jan 2027 ---------------------------
CREATE EVENT IF NOT EXISTS `dashboard_bank_2027` ON SCHEDULE EVERY 600 SECOND STARTS '2027-01-01 00:00:00'
  ON COMPLETION NOT PRESERVE ENABLE DO BEGIN CALL b_trial_balance_2027(); END$$
CREATE EVENT IF NOT EXISTS `trial_balance_2027` ON SCHEDULE EVERY 600 SECOND STARTS '2027-01-01 00:00:00'
  ON COMPLETION NOT PRESERVE ENABLE DO BEGIN CALL tb_monthly_2027();CALL tb_pinjaman_2027(); END$$
DELIMITER ;

-- 8. Cek hasil ---------------------------------------------------------------
-- kolom: 12 per tabel
SELECT table_name, COUNT(*) n FROM information_schema.columns
  WHERE table_schema = DATABASE() AND column_name LIKE '%\_2027'
    AND table_name IN ('saldo_awal_tb','fs_saldo_awal_tb','sb_saldo_awal_tb') GROUP BY table_name;
-- 12 dan 12
SELECT (SELECT COUNT(*) FROM tbl_bln_tb WHERE to_saldo LIKE '%\_2027') bln_tb,
       (SELECT COUNT(*) FROM tbl_tgl_tb WHERE tahun = '2027') tgl_tb;
-- 4 objek (3 BASE TABLE + 1 VIEW), 3 prosedur, 2 event
SELECT table_name, table_type FROM information_schema.tables
  WHERE table_schema = DATABASE() AND table_name IN ('b_trial_balance_2027','tb_monthly_2027','tb_pinjaman_2027','act_tb_pinjaman_2027');
SELECT routine_name FROM information_schema.routines
  WHERE routine_schema = DATABASE() AND routine_name IN ('b_trial_balance_2027','tb_monthly_2027','tb_pinjaman_2027');
SELECT event_name, status, starts FROM information_schema.events
  WHERE event_schema = DATABASE() AND event_name IN ('dashboard_bank_2027','trial_balance_2027');


/* ====================== AKHIR BERKAS GABUNGAN ====================== */

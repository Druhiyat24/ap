/* ============================================================================
   MIGRASI PRODUKSI - SALDO AWAL PREPAID EXPENSE
   Dibuat 3 Des 2026. JALANKAN SEKALI di basis data produksi (signalbit_erp),
   SESUDAH db_migrate_LIVE_20261127_prepaid_expense.sql (butuh ap_prepaid_reg_h).

   Isinya TAMBAHAN semua: satu tabel baru dan satu kolom baru. Tidak ada satu
   pun baris lama yang diubah atau dihapus, dan aman diulang - CREATE TABLE
   IF NOT EXISTS + ADD COLUMN IF NOT EXISTS.

   ----------------------------------------------------------------------------
   APA ISI TABEL INI

   Menu Prepaid Expense hanya menawarkan Bank Out MULAI dari tanggal cut-off
   (PPD_CUT_OFF di prepaid_lib.php, sekarang 1 Nov 2026). Bank Out yang
   dibayar SEBELUM itu dan masih punya sisa saldo tidak ikut tertawarkan -
   padahal di buku besar saldonya nyata ada. Per 31 Okt 2026 di produksi:

       1.51.01  SEWA        535.731.595,51
       1.51.02  ASURANSI     11.908.528,75
       1.51.99  LAIN-LAIN    80.881.507,12
       ------------------------------------
       jumlah                628.521.631,38

   Tabel ini daftar Bank Out lama itu, dan HANYA memuat dua hal yang memang
   tidak bisa dibaca dari mana pun: nomor Bank Out + COA prepaid-nya, dan
   SISA saldonya. Selebihnya - tanggal, PV, profit center, mata uang, kurs,
   keterangan - dibaca dari jurnal Bank Out-nya sendiri, sama persis seperti
   registrasi biasa membacanya. Jadi tidak ada angka yang disalin dua kali
   dan tidak ada yang bisa melenceng.

   SUMBERNYA BANK OUT SAJA (diputuskan pemakai 3 Des 2026: "saldo awal ini
   hanya bank out saja jadi bukan reff doc nya bank out"). Rancangan pertama
   memakai kode buatan sendiri OB/... dgn nomor Bank Out ditaruh di kolom
   ref_dok - DIBATALKAN. Yang dikenali orang waktu mencocokkan ke buku besar
   memang nomor Bank Out-nya, dan kode baru cuma menambah satu lapis yang
   harus diterjemahkan ulang tiap kali.

   TIDAK ADA start_date / end_date DI SINI, juga permintaan pemakai hari yang
   sama ("tidak ada start date end date kan ini untuk di regis"). Jadwal
   amortisasi lahir waktu DIDAFTARKAN, di form Create, seperti Bank Out
   biasa. Tabel ini cuma menyatakan "dokumen ini masih bersisa sekian".

   ----------------------------------------------------------------------------
   SESUDAH DI-INJECT, APA YANG TERJADI

     - menu Registration, dropdown Create, grup "Opening Balance" - sejajar
       dgn Bank Out. Yang tampil nomor Bank Out-nya sendiri, dan Total
       Amount-nya SISA saldo, bukan nilai dokumen penuh. Begitu didaftarkan,
       registrasinya berisi sumber = 'SALDO AWAL' dan no_bankout = nomor Bank
       Out itu, lalu amortisasi hariannya jalan seperti registrasi lain.

     - menu Sub Ledger, sbg barisnya sendiri selama BELUM didaftarkan, supaya
       jumlah kolom Ending tetap sama dgn saldo buku besar. Kalau
       disembunyikan, laporan ini akan kelihatan kurang 628 juta tanpa
       penjelasan. Baris saldo awal diberi LATAR BELAKANG, baik yang sudah
       maupun belum didaftarkan - tidak ada tulisan tambahan di kolomnya
       (diminta pemakai 3 Des 2026).

   TIDAK ada jurnal yang dibuat waktu meng-inject. Memang tidak boleh: COA
   prepaid-nya SUDAH didebit Bank Out-nya dulu. Yang dibuat sistem nanti cuma
   amortisasi hariannya, mulai tanggal Start yang diisi waktu mendaftarkan.

   RANJAU TANGGAL. Tanggal Start yang diisi waktu mendaftarkan harus hari
   pertama bulan yang amortisasinya BELUM pernah dibuat dengan tangan, dan
   amount_idr di sini harus sisa saldo pada hari sebelum tanggal itu. Kalau
   akuntansi masih memposting GM amortisasi untuk November 2026 sementara
   registrasinya juga dimulai 1 Nov 2026, bulan itu terbeban DUA KALI.
   Keduanya bergeser bersama-sama, dan PPD_CUT_OFF ikut digeser ke sana.

   Collation ditulis utf8mb4_general_ci - sama dgn ap_prepaid_reg_h dan
   tbl_list_journal yang akan di-join.
   ============================================================================ */

/* ------------------------------------------------------------ 1. TABEL BARU */
CREATE TABLE IF NOT EXISTS `ap_prepaid_saldo_awal` (
  `id`          INT(11)       NOT NULL AUTO_INCREMENT,

  /* Nomor Bank Out ASLINYA, apa adanya - BK/BCA1979/NAG/0926/00188. Bukan
     kode baru, bukan nomor PV-nya. Inilah yang di-join ke tbl_list_journal
     dan yang nanti disimpan sbg ap_prepaid_reg_h.no_bankout. */
  `no_bankout`  VARCHAR(100)  NOT NULL COMMENT 'tbl_list_journal.no_journal, BK/...',

  `no_coa`      VARCHAR(50)   NOT NULL COMMENT 'COA prepaid 1.51.xx',

  /* DASAR amortisasinya: SISA saldo dokumen ini, bukan nilai penuhnya.
     Jumlah seluruh baris per COA harus sama dgn saldo COA itu di buku besar -
     lihat bagian PEMERIKSAAN di bawah. */
  `amount_idr`  DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'SISA saldo dalam rupiah',

  /* Sisa dalam mata uang dokumen, untuk dokumen valas. Boleh dibiarkan 0:
     kalau 0, dihitung sendiri dari amount_idr dibagi kurs jurnalnya. Diisi
     hanya kalau akuntansi punya angka OCY yang lebih tepat. */
  `amount`      DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'sisa OCY; 0 = hitung dari amount_idr/rate',

  /* Catatan pengganti. Kosong = pakai keterangan baris jurnal Bank Out-nya.
     Diisi kalau keterangan aslinya tidak cukup menjelaskan sisa ini, mis.
     satu Bank Out yang isinya beberapa barang. */
  `keterangan`  VARCHAR(500)  DEFAULT NULL COMMENT 'kosong = ikut keterangan jurnalnya',

  /* Open = siap didaftarkan.
     Void = dibatalkan sebelum didaftarkan (salah inject) - tidak ditawarkan
            lagi dan tidak ikut dihitung di laporan.
     Tidak ada status 'Registered': sudah-belumnya dibaca dari
     ap_prepaid_reg_h supaya tidak mungkin berbeda dgn kenyataan. */
  `status`      VARCHAR(20)   NOT NULL DEFAULT 'Open' COMMENT 'Open | Void',

  `create_by`   VARCHAR(100)  DEFAULT NULL,
  `create_date` DATETIME      DEFAULT NULL,

  PRIMARY KEY (`id`),
  /* Satuannya (Bank Out x COA prepaid) - sama dgn satuan registrasinya. */
  UNIQUE KEY `uq_bankout_coa` (`no_bankout`, `no_coa`),
  KEY `ix_coa`    (`no_coa`),
  KEY `ix_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* ------------------------------------------------------- 2. KOLOM `sumber`
   Di ap_prepaid_reg_h, menandai registrasi ini lahir dari mana.

   Sejak nomor saldo awal = nomor Bank Out-nya sendiri, kolom ini jadi
   SATU-SATUNYA pembeda - tidak ada lagi awalan yang bisa ditebak. Gunanya
   dua: papan ringkasan di menu List memakai aturan "Bank Out = Registered +
   Waiting" dan hanya tetap cocok kalau kedua sumber bisa dipisah dgn pasti,
   dan Sub Ledger memakainya untuk memberi latar belakang pada baris saldo
   awal yang SUDAH didaftarkan. Bawaannya 'BANKOUT', jadi seluruh baris yang
   sudah ada benar dengan sendirinya. */
ALTER TABLE `ap_prepaid_reg_h`
  ADD COLUMN IF NOT EXISTS `sumber` VARCHAR(20) NOT NULL DEFAULT 'BANKOUT'
      COMMENT 'BANKOUT | SALDO AWAL' AFTER `no_bankout`;

/* =============================================================== PEMERIKSAAN
   Jalankan sesudahnya - hasilnya harus seperti yang ditulis. */

-- Harus 1 baris, collation utf8mb4_general_ci
SELECT table_name, table_collation
  FROM information_schema.tables
 WHERE table_schema = DATABASE()
   AND table_name = 'ap_prepaid_saldo_awal';

-- Harus 1 baris: sumber, varchar(20), default BANKOUT
SELECT column_name, column_type, column_default
  FROM information_schema.columns
 WHERE table_schema = DATABASE()
   AND table_name = 'ap_prepaid_reg_h'
   AND column_name = 'sumber';

-- Harus 0 baris: tidak boleh ada registrasi lama yang sumbernya kosong
SELECT no_reg, no_bankout, sumber
  FROM ap_prepaid_reg_h
 WHERE sumber NOT IN ('BANKOUT', 'SALDO AWAL');

/* ======================================================== ISI DAFTARNYA
   Tabel ini sengaja ditinggal KOSONG oleh migrasi. Daftarnya diisi
   akuntansi lewat db_inject_LIVE_20261203_prepaid_saldo_awal.sql - di situ
   ada query pembantu untuk menyusunnya dan query pengendali yang
   membuktikan jumlahnya sudah pas dengan buku besar.
   =========================================================================== */

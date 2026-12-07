/* ============================================================================
   ISI SALDO AWAL PREPAID EXPENSE
   Dibuat 7 Des 2026. Sumbernya daftar akuntansi "Saldo Awal Prepaid -
   Filled.xlsx" (17 baris), diringkas jadi 12 registrasi + 13 rincian.

   DIJALANKAN DI PRODUKSI (signalbit_erp), UTUH, dari atas ke bawah. Ia memuat
   satu blok PREPARE, jadi pakai mysql CLI atau phpMyAdmin - jangan ditempel
   per pernyataan. Aman diulang.

   Prasyaratnya sudah ada di produksi (diperiksa 7 Des 2026): ap_prepaid_reg_h,
   ap_prepaid_reg_d, kolom `sumber`, menurole 157.

   ANGKA DI DAFTAR INI DIANGGAP FINAL - tidak ada hitungan pencocokan ke buku
   besar di berkas ini (diminta pemakai 7 Des 2026). Yang diperiksa hanya hal
   yang membuat inject-nya gagal atau jurnalnya salah bentuk.

   ----------------------------------------------------------------------------
   JURNALNYA MULAI 1 DESEMBER 2026 SAMPAI END AMORTISASI

   `start_date` keduabelas baris = 1 Des 2026 (@cut), seragam.
   `end_date`   = "End Amortization" dari Excel, apa adanya.
   `amount_idr` = "SALDO 30 NOV 26" = sisa yang belum dibebankan.

   Jadi scheduler membebankan sisa itu rata per hari dari 1 Des 2026 s/d
   end_date, dan tepat habis di end_date.

   Tarif hariannya PERSIS sama dgn aslinya - dicocokkan untuk seluruh 17 baris:
   sisa / (hari 1 Des s/d end) = nilai penuh / (hari start asli s/d end).
   Contoh baris pertama: 8.198.198 / 365 = 22.460,8164 per hari, dan
   4.087.868,59 / 182 hari (1 Des 2026 - 31 Mei 2027) = angka yang sama.

   Alasan tidak memakai start aslinya: amortisasi s/d 30 Nov 2026 sudah
   diposting dgn tangan lewat GM (GM/NAG/1126/00059, 00061, 00064), jadi
   memakai tanggal asli berarti bulan-bulan itu terbebani DUA KALI.

   ----------------------------------------------------------------------------
   PERIODE ASLINYA TETAP DISIMPAN - KOLOM BARU `start_asli`

   Diminta pemakai 7 Des 2026: di Sub Ledger harus tetap kelihatan bulan apa
   amortisasinya BENAR-BENAR mulai. Karena `start_date` sudah dipakai untuk
   tanggal mulai SISTEM, tanggal aslinya disimpan di kolom tersendiri.

       ap_prepaid_reg_h.start_asli   DATE NULL

   KOSONG untuk registrasi biasa - yang lewat form Create memang mulai di
   tanggal yang tertulis, tidak ada "asli" yang berbeda. Terisi hanya untuk
   saldo awal. Sub Ledger menampilkannya sbg kolom Original Start; angka
   Beginning / Amortization / Ending TIDAK ikut berubah - ia tetap mengikuti
   start_date (1 Des), karena di situlah jurnalnya memang mulai.

   ALTER-nya ada di bawah dan memeriksa dirinya sendiri, jadi berkas ini boleh
   dijalankan dua kali tanpa galat.

   ----------------------------------------------------------------------------
   SATU NOMOR DOKUMEN DIBETULKAN

   Excel baris 4 menulis `BK/BCA1979/NAG/0926/00038` untuk 1.51.01
   Rp 29.241.300. Dokumen itu mendebit 1.34.99, bukan 1.51.01. Yang mendebit
   1.51.01 sebesar itu adalah `GM/NAG/0926/00018` (4 Sep 2026, "REKLAS PIUTANG
   LAIN LAIN KE BIAYA DI BAYAR DI MUKA ATAS INSPECTORIO QUALITY RISK
   MANAGEMEN") - tanggal, nilai dan uraiannya cocok, dan COA beban 5.75.03
   BEBAN SEWA PERANGKAT LUNAK memang pasangan untuk subscription itu. Dipakai
   nomor GM-nya. Kalau yang dimaksud dokumen lain, betulkan baris ini dulu.

   ----------------------------------------------------------------------------
   SUMBERNYA TIDAK SELALU BANK OUT

   Daftarnya memuat GM/NAG/0926/00018, GM/NAG/0726/00085 dan
   MEMO/NAG/2611/01603 - saldo prepaid memang bisa lahir dari reklas. INSERT di
   bawah karena itu TIDAK memakai syarat `no_journal LIKE 'BK/%'`; ia membaca
   jurnal dokumen apa pun. Kolomnya tetap bernama `no_bankout` - isinya nomor
   DOKUMEN SUMBER.

   GM/NAG/0726/00085 memang punya DUA baris debit 1.51.99 @ Rp 2.312.001, jadi
   dua baris kembar di Excel itu BENAR: kepalanya Rp 936.889,29.

   ----------------------------------------------------------------------------
   SESUDAH DIJALANKAN

   Jurnalnya belum ada. Ia dibuat tugas terjadwal tengah malam (menumpang
   scheduler selisih kurs), atau bisa dipanggil lebih dulu lewat
   module/AP/prepaid_amo_run.php. Yang terbit: SATU dokumen per TANGGAL per
   profit center bernomor PE/NAG/1226/00001 dst, Dr beban per cost center /
   Cr COA prepaid, keterangan "AMORTISASI <no_reg> <keterangan>".

   Karena hari ini 7 Des, panggilan pertama langsung memposting 1-6 Des 2026
   (aturan H-1: sampai kemarin saja). Periode 202612 masih Open - diperiksa.
   ============================================================================ */

SET @cut     := '2026-12-01';   /* = PPD_CUT_OFF di prepaid_lib.php */
SET @reg_tgl := DATE_SUB(@cut, INTERVAL 1 DAY);        /* 30 Nov 2026 */
SET @mmyy    := DATE_FORMAT(@reg_tgl, '%m%y');         /* 1126 */
SET @oleh    := 'inject-20261207';

/* ===========================================================================
   LANGKAH 1 - KOLOM `start_asli`.  Aman diulang.
   =========================================================================== */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME   = 'ap_prepaid_reg_h'
                AND COLUMN_NAME  = 'start_asli');
SET @sql := IF(@ada = 0,
    'ALTER TABLE `ap_prepaid_reg_h`
       ADD COLUMN `start_asli` DATE NULL
       COMMENT ''start amortisasi ASLI menurut dokumennya - hanya terisi utk saldo awal, NULL utk registrasi biasa''
       AFTER `end_date`',
    'SELECT ''kolom start_asli sudah ada - dilewati'' AS info');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

/* ===========================================================================
   LANGKAH 2 - KEPALA REGISTRASI, 12 baris.

   Tanggal dokumen, PV (reff_doc), profit center, mata uang dan kurs DIBACA
   SENDIRI dari jurnal dokumen sumbernya - tidak ada angka yang disalin dua
   kali. Penjaga NOT EXISTS + UNIQUE KEY uq_bankout_coa_aktif membuatnya aman
   diulang.

   NOMORNYA DARI KOLOM `seq` DI DAFTAR, BUKAN DARI `@urut := @urut + 1`.
   Sengaja: urutan MySQL menaikkan variabel di dalam SELECT ber-ORDER BY TIDAK
   DIJAMIN, jadi cara lama memberi nomor yang berpindah-pindah tiap kali
   dijalankan (terbukti waktu diuji - 00001 sempat jatuh ke 1.51.99). Dgn seq
   yang ditulis di daftar, nomornya pasti: 00001-00004 untuk 1.51.01,
   00005-00008 untuk 1.51.02, 00009-00012 untuk 1.51.99.
   =========================================================================== */
/* CAST .. AS UNSIGNED dipakai DUA KALI dan dua-duanya perlu: di sini supaya
   nomor terakhir dibaca sbg angka, dan di LPAD di bawah supaya hasil
   penjumlahannya tidak jadi desimal. Tanpa yang kedua, nomornya terbit sbg
   "PAR/NAG/1126/1.000" - terbukti waktu diuji 7 Des 2026. */
SET @urut := (SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(no_reg, '/', -1) AS UNSIGNED)), 0)
                FROM ap_prepaid_reg_h
               WHERE no_reg LIKE CONCAT('PAR/NAG/', @mmyy, '/%'));

INSERT INTO `ap_prepaid_reg_h`
  (`no_reg`, `reg_date`, `no_bankout`, `sumber`, `bankout_date`, `reff_doc`,
   `profit_center`, `no_coa`, `curr`, `rate`, `amount`, `amount_idr`,
   `start_date`, `end_date`, `start_asli`, `days`, `status`, `keterangan`,
   `create_by`, `create_date`)
SELECT CONCAT('PAR/NAG/', @mmyy, '/', LPAD(CAST(@urut + d.seq AS UNSIGNED), 5, '0')),
       @reg_tgl, d.no_dok, 'SALDO AWAL', j.tgl, j.pv,
       j.pc, d.no_coa, j.curr, j.rate,
       ROUND(d.sisa_idr / IF(j.rate > 0, j.rate, 1), 2), d.sisa_idr,
       @cut, d.end_date, d.start_asli, DATEDIFF(d.end_date, @cut) + 1,
       'Post', d.keterangan,
       @oleh, NOW()
  FROM (
          SELECT 1 seq, 'BK/BCA1979/NAG/0626/00085' no_dok, '1.51.01' no_coa, 4087868.59 sisa_idr,
                 '2027-05-31' end_date, '2026-06-01' start_asli,
                 'PERPANJANGAN HOSTING 10 GB DAN PERPANJANGAN DOMAIN 1 TAHUN' keterangan
    UNION ALL SELECT 2, 'BK/BCA1979/NAG/0826/00382', '1.51.01', 202147.14,
                 '2027-08-30', '2026-08-31',
                 'PERPANJANGAN HOSTING 10 GB DAN PERPANJANGAN DOMAIN 1 TAHUN'
    UNION ALL SELECT 4, 'GM/NAG/0926/00018', '1.51.01', 5882865.09,
                 '2027-02-06', '2026-03-06',
                 'INSPECTORIO QUALITY RISK MANAGEMENT PROFESIONAL SUBCRIPTION PLAN'
    UNION ALL SELECT 3, 'BK/BCA1979/NAG/0926/00188', '1.51.01', 379024600.59,
                 '2027-09-30', '2026-10-01',
                 'SEWA KANTOR MANDIRI INHEALTH 01 OCT 2026 - 30 SEP 2027'
    UNION ALL SELECT 5, 'BK/BCA1979/NAG/0526/00127', '1.51.02', 4581770.41,
                 '2027-04-28', '2026-04-29',
                 'ASURANSI KENDARAAN PERIODE APRIL 2026 - APRIL 2027'
    UNION ALL SELECT 6, 'BK/BCA1979/NAG/0526/00128', '1.51.02', 816520.00,
                 '2027-04-28', '2026-04-29',
                 'ASURANSI KENDARAAN PERIODE APRIL 2026 - APRIL 2027'
    UNION ALL SELECT 7, 'BK/BCA1979/NAG/0526/00331', '1.51.02', 310019.18,
                 '2027-05-11', '2026-05-12',
                 'ASURANSI KENDARAAN PERIODE 12 MEI 2026 - 12 MEI 2027'
    UNION ALL SELECT 8, 'BK/BCA1979/NAG/1026/00315', '1.51.02', 4616260.27,
                 '2027-10-11', '2026-10-12',
                 'ASURANSI KENDARAAN PERIODE 12 OKTOBER 2026 - 12 OKTOBER 2027'
    UNION ALL SELECT 9, 'BK/BCA1979/NAG/0426/00528', '1.51.99', 764383.56,
                 '2026-12-31', '2026-01-01',
                 'IURAN ANGGOTA BPD API JABAR JANUARI-DESEMBER 2026'
    UNION ALL SELECT 11, 'GM/NAG/0726/00085', '1.51.99', 936889.29,
                 '2026-12-31', '2026-08-01',
                 'MEMBERSHIP FTL EX BK/BCA1979/NAG/0726/00382'
    UNION ALL SELECT 10, 'BK/BCA1979/NAG/0826/00288', '1.51.99', 95251416.48,
                 '2027-08-31', '2026-09-01',
                 'MEMBERSHIP 2001-3500 WORKERS 1 YEAR FOR CYCLE 9'
    UNION ALL SELECT 12, 'MEMO/NAG/2611/01603', '1.51.99', 296703.30,
                 '2026-12-30', '2026-10-01',
                 'IURAN APKB (ASOSIASI PENGUSAHA KAWASAN BERIKAT)'
       ) d
  JOIN (
          SELECT no_journal, no_coa, MIN(tgl_journal) tgl,
                 COALESCE(MAX(NULLIF(reff_doc, '')), '') pv,
                 COALESCE(MAX(NULLIF(profit_center, '')), 'NAG') pc,
                 COALESCE(MAX(NULLIF(curr, '')), 'IDR') curr,
                 COALESCE(MAX(rate), 1) rate
            FROM tbl_list_journal
           WHERE debit_idr > 0 AND status <> 'Cancel' AND no_coa LIKE '1.51.%'
           GROUP BY no_journal, no_coa
       ) j ON j.no_journal = d.no_dok AND j.no_coa = d.no_coa
 WHERE NOT EXISTS (SELECT 1 FROM `ap_prepaid_reg_h` r
                    WHERE r.no_bankout = d.no_dok AND r.no_coa = d.no_coa
                      AND r.status <> 'Cancel')
 ORDER BY d.no_coa, d.no_dok;

/* ===========================================================================
   LANGKAH 3 - RINCIAN BEBAN, 13 baris.

   alloc_mode 'Amount' dan input_val = amount_idr: yang di-inject memang nilai
   rupiah langsung, bukan persentase - jadi begitu dibuka di form Edit
   tampilannya pun Amount.

   Baris Excel yang COA beban DAN cost center-nya sama sudah DIGABUNG supaya
   jurnal hariannya tidak terpecah dua tanpa guna: 00188, 00127, bagian
   7.49.41 dari 00128, dan dua baris kembar GM/0726/00085. Yang tidak digabung
   cuma 00128 - ia memang pecah ke dua cost center (GENERAL AFFAIR & MARKETING).

   Pembulatan 2 desimal dikembalikan ke rincian terbesar supaya jumlah rincian
   PERSIS sama dgn kepalanya.
   =========================================================================== */
INSERT INTO `ap_prepaid_reg_d`
  (`no_reg`, `urut`, `coa_exp`, `no_cc`, `alloc_mode`, `input_val`,
   `amount_idr`, `keterangan`)
SELECT h.no_reg, a.urut, a.coa_exp, a.no_cc, 'Amount', a.amount_idr,
       a.amount_idr, NULL
  FROM (
          SELECT 'BK/BCA1979/NAG/0626/00085' no_dok, '1.51.01' no_coa, 1 urut,
                 '7.99.01' coa_exp, 'DEP10SUB001' no_cc, 4087868.59 amount_idr
    UNION ALL SELECT 'BK/BCA1979/NAG/0826/00382', '1.51.01', 1,
                 '7.99.01', 'DEP10SUB001', 202147.14
    UNION ALL SELECT 'GM/NAG/0926/00018', '1.51.01', 1,
                 '5.75.03', 'DEP17SUB002', 5882865.09
    UNION ALL SELECT 'BK/BCA1979/NAG/0926/00188', '1.51.01', 1,
                 '6.24.01', 'DEP28SUB002', 379024600.59
    UNION ALL SELECT 'BK/BCA1979/NAG/0526/00127', '1.51.02', 1,
                 '7.49.41', 'DEP08SUB003', 4581770.41
    UNION ALL SELECT 'BK/BCA1979/NAG/0526/00128', '1.51.02', 1,
                 '7.49.41', 'DEP08SUB003', 518048.34
    UNION ALL SELECT 'BK/BCA1979/NAG/0526/00128', '1.51.02', 2,
                 '6.18.41', 'DEP11SUB001', 298471.66
    UNION ALL SELECT 'BK/BCA1979/NAG/0526/00331', '1.51.02', 1,
                 '7.49.41', 'DEP25SUB001', 310019.18
    UNION ALL SELECT 'BK/BCA1979/NAG/1026/00315', '1.51.02', 1,
                 '5.81.41', 'DEP24SUB001', 4616260.27
    UNION ALL SELECT 'BK/BCA1979/NAG/0426/00528', '1.51.99', 1,
                 '7.54.03', 'DEP02SUB001', 764383.56
    UNION ALL SELECT 'GM/NAG/0726/00085', '1.51.99', 1,
                 '7.54.03', 'DEP06SUB001', 936889.29
    UNION ALL SELECT 'BK/BCA1979/NAG/0826/00288', '1.51.99', 1,
                 '7.54.03', 'DEP02SUB001', 95251416.48
    UNION ALL SELECT 'MEMO/NAG/2611/01603', '1.51.99', 1,
                 '6.23.03', 'DEP05SUB001', 296703.30
       ) a
  JOIN `ap_prepaid_reg_h` h
    ON h.no_bankout = a.no_dok AND h.no_coa = a.no_coa
   AND h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel'
 WHERE NOT EXISTS (SELECT 1 FROM `ap_prepaid_reg_d` x
                    WHERE x.no_reg = h.no_reg AND x.urut = a.urut)
 ORDER BY h.no_reg, a.urut;

/* ===========================================================================
   PEMERIKSAAN 1 - JUMLAH BARIS. Harus kepala 12, rincian 13.
   Kalau kurang: nomor dokumen salah ketik, COA-nya bukan COA yang didebit
   dokumen itu, atau dokumennya sudah punya registrasi hidup.
   =========================================================================== */
SELECT 'kepala masuk' bagian, COUNT(*) baris, 12 harusnya
  FROM ap_prepaid_reg_h WHERE sumber = 'SALDO AWAL' AND status <> 'Cancel'
UNION ALL
SELECT 'rincian masuk', COUNT(*), 13
  FROM ap_prepaid_reg_d d
  JOIN ap_prepaid_reg_h h ON h.no_reg = d.no_reg
 WHERE h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel';

/* ===========================================================================
   PEMERIKSAAN 2 - RINCIAN HARUS PAS DENGAN KEPALANYA. Harus 0 baris.
   Kalau tidak pas, jurnal amortisasinya tidak akan menghabiskan saldo
   prepaid-nya di end_date - dan itu baru ketahuan berbulan-bulan kemudian.
   =========================================================================== */
SELECT h.no_reg, h.no_bankout, h.no_coa,
       h.amount_idr                              kepala,
       ROUND(COALESCE(SUM(d.amount_idr), 0), 2)  rincian,
       ROUND(h.amount_idr - COALESCE(SUM(d.amount_idr), 0), 2) selisih
  FROM ap_prepaid_reg_h h
  LEFT JOIN ap_prepaid_reg_d d ON d.no_reg = h.no_reg
 WHERE h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel'
 GROUP BY h.no_reg, h.no_bankout, h.no_coa, h.amount_idr
HAVING ABS(h.amount_idr - COALESCE(SUM(d.amount_idr), 0)) >= 0.01;

/* ===========================================================================
   PEMERIKSAAN 3 - COST CENTER YANG TIDAK SAH. Harus 0 baris.
   Jalur SQL melewati pemeriksaan server yang biasa dilakukan form Create, jadi
   diperiksa di sini: COA beban wajib cost center, cost center segrup dgn COA
   itu, se-profit center dgn dokumennya, dan Active. Kalau ada yang muncul,
   jurnalnya tidak akan tampil benar di GL.
   (Sudah dicek 7 Des 2026: kesepuluh pasangan di daftar ini sah.)
   =========================================================================== */
SELECT h.no_reg, d.urut, d.coa_exp, d.no_cc,
       COALESCE(cc.group2, '(cost center tidak ada)') group2,
       COALESCE(cc.status, '-')                      status_cc,
       COALESCE(cc.id_pc, '-')                       id_pc_cc,
       h.profit_center                               pc_dokumen
  FROM ap_prepaid_reg_d d
  JOIN ap_prepaid_reg_h h  ON h.no_reg  = d.no_reg
  LEFT JOIN b_master_cc cc ON cc.no_cc  = d.no_cc
  LEFT JOIN mastercoa_v2 c ON c.no_coa  = d.coa_exp
 WHERE h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel'
   AND (   cc.no_cc IS NULL
        OR cc.status <> 'Active'
        OR cc.id_pc <> h.profit_center
        OR c.no_coa IS NULL
        OR NOT (   (c.support_gen_adm = 'Y' AND cc.group2 = 'SUPPORTING GENERAL & ADMINISTRATION')
                OR (c.support_prod    = 'Y' AND cc.group2 = 'SUPPORTING PRODUCTION')
                OR (c.prod            = 'Y' AND cc.group2 = 'PRODUCTION')
                OR (c.support_sell    = 'Y' AND cc.group2 = 'SUPPORTING SELLING')));

/* ===========================================================================
   PEMERIKSAAN 4 - RENTANG JURNALNYA. Harus 0 baris.
   Semua start_date wajib 1 Des 2026, end_date wajib tidak sebelum itu, dan
   kolom days wajib cocok - itulah yang menentukan jurnalnya jalan 1 Des s/d
   end amortisasi dan habis pas di sana.
   =========================================================================== */
SELECT no_reg, no_bankout, no_coa, start_date, end_date, days,
       CASE WHEN start_date IS NULL OR end_date IS NULL   THEN 'tanggal kosong'
            WHEN start_date <> @cut                        THEN 'start bukan 1 Des 2026'
            WHEN end_date < start_date                     THEN 'end sebelum start'
            WHEN DATEDIFF(end_date, start_date) + 1 > 3660 THEN 'lebih dari 10 tahun'
            ELSE 'kolom days tidak cocok' END sebabnya
  FROM ap_prepaid_reg_h
 WHERE sumber = 'SALDO AWAL' AND status <> 'Cancel'
   AND (start_date IS NULL OR end_date IS NULL
        OR start_date <> @cut
        OR end_date < start_date
        OR DATEDIFF(end_date, start_date) + 1 > 3660
        OR days <> DATEDIFF(end_date, start_date) + 1);

/* ===========================================================================
   HASILNYA - dibaca seperti kartu amortisasi.
   Kolom start_asli itu yang nanti tampil di Sub Ledger sbg Original Start.
   =========================================================================== */
SELECT h.no_reg, h.no_bankout, h.no_coa, h.bankout_date, h.reff_doc,
       h.amount_idr sisa, h.start_date, h.end_date, h.days,
       ROUND(h.amount_idr / h.days, 2) per_hari,
       h.start_asli, DATE_FORMAT(h.start_asli, '%b %Y') mulai_asli,
       COUNT(d.id) rincian
  FROM ap_prepaid_reg_h h
  LEFT JOIN ap_prepaid_reg_d d ON d.no_reg = h.no_reg
 WHERE h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel'
 GROUP BY h.no_reg, h.no_bankout, h.no_coa, h.bankout_date, h.reff_doc,
          h.amount_idr, h.start_date, h.end_date, h.days, h.start_asli
 ORDER BY h.no_coa, h.no_reg;

/* ===========================================================================
   SESUDAH JURNALNYA TERBIT - pembuktian rentangnya.
   Jalankan ini setelah scheduler jalan: tgl_pertama harus 1 Des 2026 untuk
   semuanya, dan begitu jadwalnya habis tgl_terakhir harus sama dgn end_date
   dan terjurnal harus sama dgn terdaftar.
   =========================================================================== */
SELECT h.no_reg, h.start_date, h.end_date,
       MIN(j.tgl_journal) tgl_pertama, MAX(j.tgl_journal) tgl_terakhir,
       h.amount_idr terdaftar, ROUND(SUM(j.credit_idr), 2) terjurnal
  FROM ap_prepaid_reg_h h
  JOIN tbl_list_journal j
    ON j.no_journal LIKE 'PE/%' AND j.credit_idr > 0 AND j.status <> 'Cancel'
   AND j.keterangan LIKE CONCAT('AMORTISASI ', h.no_reg, '%')
 WHERE h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel'
 GROUP BY h.no_reg, h.start_date, h.end_date, h.amount_idr
 ORDER BY h.no_reg;

/* ===========================================================================
   MEMBETULKAN YANG SALAH

   Selama JURNALNYA BELUM TERBIT, yang di-inject boleh dihapus bersih lalu
   diisi ulang:

       DELETE d FROM ap_prepaid_reg_d d
         JOIN ap_prepaid_reg_h h ON h.no_reg = d.no_reg
        WHERE h.sumber = 'SALDO AWAL' AND h.create_by = 'inject-20261207';
       DELETE FROM ap_prepaid_reg_h
        WHERE sumber = 'SALDO AWAL' AND create_by = 'inject-20261207';

   KALAU JURNALNYA SUDAH TERBIT, JANGAN pakai DELETE itu - jurnalnya jadi
   yatim. Pakai menu Asset Registration: Cancel (membalik jurnalnya) atau Edit
   (membangun ulang jurnalnya). Keduanya hanya bekerja pada periode Open.
   =========================================================================== */

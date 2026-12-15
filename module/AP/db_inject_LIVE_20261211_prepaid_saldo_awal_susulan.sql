/* ============================================================================
   SALDO AWAL PREPAID - SATU BARIS SUSULAN
   Dibuat 11 Des 2026. Melengkapi db_inject_LIVE_20261207_prepaid_saldo_awal.sql
   yang SUDAH dijalankan (12 registrasi, PAR/NAG/1126/00001 s/d 00012).

   DOKUMENNYA

     GM/NAG/1126/00069, 30 Nov 2026, Dr 1.51.99 Rp 27.211.500
     reff GEN/IN/1126/03791 - "LICENSE RENEWAL RFID MACHINE @ 3 UNIT DARI
     SML INDONESIA PRIVATE, PT". Lawan kreditnya 1.45.02 PERSEDIAAN UMUM:
     barangnya dipindah dari persediaan ke prepaid, bukan dibebankan langsung.

   ANGKANYA - DIHITUNG, BUKAN DISALIN

     Amortisasinya 28 Okt 2026 s/d 28 Okt 2027 = 366 hari (hitungan hari
     INKLUSIF, sama dgn ppd_hari() di prepaid_lib.php).

       tarif harian         27.211.500 / 366        = 74.348,360656
       lewat s/d 30 Nov     34 hari x tarif         =  2.527.844,26
       SALDO 30 NOV 2026    27.211.500 - 2.527.844,26 = 24.683.655,74   <-- di-inject
       sisa hari            1 Des 2026 s/d 28 Okt 2027 = 332 hari

     Uji yang sama dipakai berkas 7 Des: tarif hariannya TIDAK berubah
     sesudah dipotong - 24.683.655,74 / 332 = 74.348,36, sama dgn
     27.211.500 / 366. Jadi amortisasinya tetap sebesar aslinya per hari dan
     habis TEPAT di 28 Okt 2027.

   ----------------------------------------------------------------------------
   PERINGATAN - PORSI 28 OKT s/d 30 NOV BELUM DIBEBANKAN KE MANA PUN

   Untuk keduabelas baris 7 Des, porsi sebelum 1 Des sudah diposting dgn
   tangan lewat GM (GM/NAG/1126/00059, 00061, 00064). YANG INI BELUM:
   seluruh mutasi 1.51.99 sudah disisir 11 Des 2026 dan GM/NAG/1126/00069
   HANYA mendebit 27.211.500 - tidak ada satu pun kredit terhadapnya.

   Jadi selama GM susulannya belum dibuat:

       buku besar 1.51.99 atas dokumen ini : 27.211.500,00
       Sub Ledger Prepaid Expense          : 24.683.655,74
       selisih yang menggantung            :  2.527.844,26

   Keputusan pemakai 11 Des 2026: inject saldo bersihnya DULU, GM susulan
   menyusul. GM-nya nanti: Dr 6.16.22 / Cr 1.51.99 Rp 2.527.844,26,
   bertanggal 30 Nov 2026 (periode November masih Open).

   ----------------------------------------------------------------------------
   COA BEBAN & COST CENTER

   6.16.22 BEBAN PEMELIHARAAN MESIN - MATERIAL (NON OBJEK PPH)
   DEP11SUB001 MARKETING, profit center NAG  (pemakai, 11 Des 2026)

   DIPERIKSA: 6.16.22 hanya ber-flag `support_sell`, jadi cost centernya WAJIB
   bergrup SUPPORTING SELLING. Dari tujuh cost center bernama MARKETING di NAG
   hanya DEP11SUB001 (Active, SUPPORTING SELLING) yang memenuhi - DEPFKG11SUB001
   juga Active tapi grupnya SUPPORTING GENERAL dan akan ditolak PEMERIKSAAN 3.

   ----------------------------------------------------------------------------
   AMAN DIULANG. Keduanya berpagar NOT EXISTS. Jalankan UTUH di signalbit_erp -
   dalam SATU sesi, karena berkas ini memakai variabel sesi (@dok, @sisa, dst)
   dan satu blok PREPARE.

   SALAH BASIS DATA - KEJADIAN 11 Des 2026. Berkas ini sempat terjalankan di
   salinan LOKAL dan mati di LANGKAH 1 dgn "Unknown column 'start_asli'":
   kolom itu dibawa inject 7 Des yang hanya dijalankan di produksi. Tidak ada
   yang tersimpan (INSERT-nya gagal, jadi LANGKAH 2 juga tidak menemukan
   kepalanya). Sejak itu ditambahkan PEMERIKSAAN 0 (mencetak nama basis data &
   server) dan LANGKAH 0 (membuat kolomnya kalau belum ada), supaya berkas ini
   jalan di salinan mana pun dan salah sasaran langsung kelihatan.

   SESUDAH DIJALANKAN: tugas terjadwal tengah malam (atau
   module/AP/prepaid_amo_run.php) langsung memposting amortisasi 1 s/d 10 Des
   2026 sekaligus - aturan H-1, sampai kemarin saja - sebesar
   10 x 74.348,36 = 743.483,61, lalu lanjut harian.
   ============================================================================ */

/* ===========================================================================
   PEMERIKSAAN 0 - PASTIKAN SASARANNYA BENAR.
   Harus menunjukkan basis data `signalbit_erp`. Kalau bukan, HENTIKAN.
   =========================================================================== */
SELECT DATABASE() basis_data, @@hostname server, NOW() dijalankan;


/* ===========================================================================
   LANGKAH 0 - KOLOM `start_asli`. Aman diulang.

   Kolom ini dibawa inject 7 Des 2026 dan SUDAH ADA di produksi, tapi belum
   tentu ada di salinan lain yang tidak ikut dimigrasi. Tanpa blok ini,
   LANGKAH 1 mati dgn "Unknown column 'start_asli'".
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


SET @cut     := '2026-12-01';                          /* = PPD_CUT_OFF */
SET @reg_tgl := DATE_SUB(@cut, INTERVAL 1 DAY);        /* 30 Nov 2026    */
SET @mmyy    := DATE_FORMAT(@reg_tgl, '%m%y');         /* 1126           */
SET @oleh    := 'inject-20261211';

SET @dok   := 'GM/NAG/1126/00069';
SET @coa   := '1.51.99';
SET @sisa  := 24683655.74;
SET @akhir := '2027-10-28';
SET @asli  := '2026-10-28';


/* ===========================================================================
   LANGKAH 1 - KEPALA REGISTRASI (1 baris)

   Tanggal dokumen, reff, profit center, mata uang dan kurs DIBACA SENDIRI dari
   jurnalnya - tidak ada angka yang disalin dua kali. Nomornya meneruskan deret
   PAR/NAG/1126/..., jadi jatuh di 00013.
   =========================================================================== */
SET @urut := (SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(no_reg, '/', -1) AS UNSIGNED)), 0)
                FROM ap_prepaid_reg_h
               WHERE no_reg LIKE CONCAT('PAR/NAG/', @mmyy, '/%'));

INSERT INTO `ap_prepaid_reg_h`
  (`no_reg`, `reg_date`, `no_bankout`, `sumber`, `bankout_date`, `reff_doc`,
   `profit_center`, `no_coa`, `curr`, `rate`, `amount`, `amount_idr`,
   `start_date`, `end_date`, `start_asli`, `days`, `status`, `keterangan`,
   `create_by`, `create_date`)
SELECT CONCAT('PAR/NAG/', @mmyy, '/', LPAD(CAST(@urut + 1 AS UNSIGNED), 5, '0')),
       @reg_tgl, @dok, 'SALDO AWAL', j.tgl, j.pv,
       j.pc, @coa, j.curr, j.rate,
       ROUND(@sisa / IF(j.rate > 0, j.rate, 1), 2), @sisa,
       @cut, @akhir, @asli, DATEDIFF(@akhir, @cut) + 1,
       'Post', 'LICENSE RENEWAL RFID MACHINE @ 3 UNIT - SML INDONESIA PRIVATE, PT',
       @oleh, NOW()
  FROM (
          SELECT no_journal, no_coa, MIN(tgl_journal) tgl,
                 COALESCE(MAX(NULLIF(reff_doc, '')), '') pv,
                 COALESCE(MAX(NULLIF(profit_center, '')), 'NAG') pc,
                 COALESCE(MAX(NULLIF(curr, '')), 'IDR') curr,
                 COALESCE(MAX(rate), 1) rate
            FROM tbl_list_journal
           WHERE debit_idr > 0 AND status <> 'Cancel' AND no_coa LIKE '1.51.%'
           GROUP BY no_journal, no_coa
       ) j
 WHERE j.no_journal = @dok AND j.no_coa = @coa
   AND NOT EXISTS (SELECT 1 FROM `ap_prepaid_reg_h` r
                    WHERE r.no_bankout = @dok AND r.no_coa = @coa
                      AND r.status <> 'Cancel');


/* ===========================================================================
   LANGKAH 2 - RINCIAN BEBAN (1 baris)

   alloc_mode 'Amount' + input_val = amount_idr: yang di-inject memang nilai
   rupiah langsung, bukan persentase - jadi begitu dibuka di form Edit
   tampilannya pun Amount.
   =========================================================================== */
INSERT INTO `ap_prepaid_reg_d`
  (`no_reg`, `urut`, `coa_exp`, `no_cc`, `alloc_mode`, `input_val`,
   `amount_idr`, `keterangan`)
SELECT h.no_reg, 1, '6.16.22', 'DEP11SUB001', 'Amount', h.amount_idr,
       h.amount_idr, NULL
  FROM `ap_prepaid_reg_h` h
 WHERE h.no_bankout = @dok AND h.no_coa = @coa
   AND h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel'
   AND NOT EXISTS (SELECT 1 FROM `ap_prepaid_reg_d` x
                    WHERE x.no_reg = h.no_reg AND x.urut = 1);


/* ===========================================================================
   PEMERIKSAAN 1 - barisnya masuk. Harus kepala 1, rincian 1.
   =========================================================================== */
SELECT 'kepala' bagian, COUNT(*) baris, 1 harusnya
  FROM ap_prepaid_reg_h WHERE no_bankout = @dok AND no_coa = @coa AND status <> 'Cancel'
UNION ALL
SELECT 'rincian', COUNT(*), 1
  FROM ap_prepaid_reg_d d JOIN ap_prepaid_reg_h h ON h.no_reg = d.no_reg
 WHERE h.no_bankout = @dok AND h.no_coa = @coa AND h.status <> 'Cancel';

/* ===========================================================================
   PEMERIKSAAN 2 - rincian harus PAS dgn kepalanya. Harus 0 baris.
   =========================================================================== */
SELECT h.no_reg, h.amount_idr kepala,
       ROUND(COALESCE(SUM(d.amount_idr), 0), 2) rincian,
       ROUND(h.amount_idr - COALESCE(SUM(d.amount_idr), 0), 2) selisih
  FROM ap_prepaid_reg_h h LEFT JOIN ap_prepaid_reg_d d ON d.no_reg = h.no_reg
 WHERE h.no_bankout = @dok AND h.no_coa = @coa AND h.status <> 'Cancel'
 GROUP BY h.no_reg, h.amount_idr
HAVING ABS(h.amount_idr - COALESCE(SUM(d.amount_idr), 0)) >= 0.01;

/* ===========================================================================
   PEMERIKSAAN 3 - COA beban x cost center harus SAH. Harus 0 baris.
   Jalur SQL melewati pemeriksaan server yang biasa dilakukan form Create.
   =========================================================================== */
SELECT h.no_reg, d.coa_exp, d.no_cc,
       COALESCE(cc.group2, '(cost center tidak ada)') group2,
       COALESCE(cc.status, '-') status_cc, COALESCE(cc.id_pc, '-') id_pc_cc,
       h.profit_center pc_dokumen
  FROM ap_prepaid_reg_d d
  JOIN ap_prepaid_reg_h h  ON h.no_reg  = d.no_reg
  LEFT JOIN b_master_cc cc ON cc.no_cc  = d.no_cc
  LEFT JOIN mastercoa_v2 c ON c.no_coa  = d.coa_exp
 WHERE h.no_bankout = @dok AND h.no_coa = @coa AND h.status <> 'Cancel'
   AND (   cc.no_cc IS NULL
        OR cc.status <> 'Active'
        OR cc.id_pc <> h.profit_center
        OR c.no_coa IS NULL
        OR NOT (   (c.support_gen_adm = 'Y' AND cc.group2 = 'SUPPORTING GENERAL & ADMINISTRATION')
                OR (c.support_prod    = 'Y' AND cc.group2 = 'SUPPORTING PRODUCTION')
                OR (c.prod            = 'Y' AND cc.group2 = 'PRODUCTION')
                OR (c.support_sell    = 'Y' AND cc.group2 = 'SUPPORTING SELLING')));

/* ===========================================================================
   PEMERIKSAAN 4 - rentang jurnalnya. Harus 0 baris.
   =========================================================================== */
SELECT no_reg, start_date, end_date, days
  FROM ap_prepaid_reg_h
 WHERE no_bankout = @dok AND no_coa = @coa AND status <> 'Cancel'
   AND (start_date IS NULL OR end_date IS NULL
        OR start_date <> @cut
        OR end_date < start_date
        OR days <> DATEDIFF(end_date, start_date) + 1);

/* ===========================================================================
   PEMERIKSAAN 5 - tarif hariannya harus SAMA dgn aslinya. Harus 0 baris.
   Inilah yang membuktikan pemotongan saldonya benar.
   =========================================================================== */
SELECT no_reg,
       ROUND(amount_idr / days, 6)                    tarif_sesudah_dipotong,
       ROUND(27211500.00 / 366, 6)                    tarif_asli
  FROM ap_prepaid_reg_h
 WHERE no_bankout = @dok AND no_coa = @coa AND status <> 'Cancel'
   AND ABS(amount_idr / days - 27211500.00 / 366) > 0.001;

/* ===========================================================================
   HASILNYA - dibaca seperti kartu amortisasi.
   =========================================================================== */
SELECT h.no_reg, h.no_bankout, h.reff_doc, h.no_coa, h.profit_center,
       h.amount_idr saldo_1_des, h.start_asli, h.start_date, h.end_date, h.days,
       ROUND(h.amount_idr / h.days, 2) per_hari,
       d.coa_exp, d.no_cc, h.keterangan
  FROM ap_prepaid_reg_h h LEFT JOIN ap_prepaid_reg_d d ON d.no_reg = h.no_reg
 WHERE h.no_bankout = @dok AND h.no_coa = @coa AND h.status <> 'Cancel';

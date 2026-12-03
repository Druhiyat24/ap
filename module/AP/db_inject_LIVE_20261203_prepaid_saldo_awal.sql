/* ============================================================================
   ISI SALDO AWAL PREPAID EXPENSE - BERKAS YANG DIISI SENDIRI
   Dibuat 3 Des 2026. Dijalankan di produksi (signalbit_erp) SESUDAH
   db_migrate_LIVE_20261203_prepaid_saldo_awal.sql (butuh kolom `sumber`).

   BERKAS INI SENGAJA DATANG KOSONG. Daftarnya tidak boleh dikarang kode:
   isinya Bank Out lama yang masih bersisa di cut-off, dan hanya akuntansi
   yang tahu berapa sisanya serta ke beban mana ia jatuh.

   ----------------------------------------------------------------------------
   SALDO AWAL = REGISTRASI, DITULIS LEWAT SQL

   Tidak ada tabel saldo awal tersendiri. Yang di-inject berkas ini adalah
   REGISTRASI biasa - ap_prepaid_reg_h + ap_prepaid_reg_d - dgn satu pembeda:
   kolom `sumber` berisi 'SALDO AWAL' (yang lewat form Create selalu
   'BANKOUT').

   Dgn begitu seluruh mesin yang sudah ada langsung bekerja untuknya tanpa
   satu baris kode pun ditambah: jurnal amortisasi harian, menu Amortization
   Schedule, Sub Ledger, papan ringkasan, Edit dan Cancel.

   ----------------------------------------------------------------------------
   YANG DIISI: DUA DAFTAR

   DAFTAR 1 - KEPALA, satu baris per (Bank Out x COA prepaid):
       no_bankout   nomor Bank Out ASLInya, apa adanya (BK/BCA1979/NAG/...).
       no_coa       COA prepaid: 1.51.01 / 1.51.02 / 1.51.99.
       sisa_idr     SISA saldo dokumen ini per SEHARI SEBELUM start_date -
                    BUKAN nilai dokumen penuh.
       start_date   hari pertama yang diamortisasi SISTEM. Lihat ranjau.
       end_date     akhir jadwal aslinya.
       keterangan   boleh kosong = ikut keterangan jurnal Bank Out-nya.

   DAFTAR 2 - RINCIAN BEBAN, satu baris per (dokumen x COA beban x cost
   center). Inilah yang TIDAK ADA di mana pun dan harus dinyatakan: jurnal
   Bank Out lama tidak memuat pembagian cost center-nya.
       no_bankout, no_coa   menunjuk ke barisnya di daftar 1
       urut                 1, 2, 3, ... per dokumen
       coa_exp              COA beban - HARUS yang wajib cost center
       no_cc                cost center, harus sah untuk grup COA beban itu
                            DAN profit center dokumennya
       amount_idr           nilainya. JUMLAHNYA PER DOKUMEN HARUS PAS dengan
                            sisa_idr di daftar 1 - ada query pemeriksanya.

   Selebihnya - tanggal Bank Out, PV, profit center, mata uang, kurs, uraian -
   DIBACA SENDIRI dari jurnal Bank Out-nya oleh INSERT di bawah. Tidak ada
   angka yang perlu disalin dua kali.

   ----------------------------------------------------------------------------
   RANJAU YANG PALING MUDAH KENA: BULAN TERBEBAN DUA KALI

   start_date harus hari pertama bulan yang amortisasinya BELUM pernah dibuat
   dgn tangan, dan sisa_idr harus sisa pada hari SEBELUM tanggal itu.

   DIPERIKSA 3 Des 2026 di produksi: amortisasi NOVEMBER 2026 BELUM diposting
   sama sekali (0 baris kredit ke 1.51.xx sepanjang November). Jadi SEBELUM
   mengisi berkas ini, putuskan dulu:

     (a) GM amortisasi November dibuat dulu seperti biasa -> start_date
         1 Des 2026, dan sisa_idr dihitung per 30 Nov 2026 SESUDAH GM itu
         masuk; ATAU
     (b) November diserahkan ke sistem -> start_date 1 Nov 2026, sisa_idr
         per 31 Okt 2026, dan GM November TIDAK dibuat.

   Cut-off di prepaid_lib.php (PPD_CUT_OFF) sekarang 1 Des 2026, yang
   mengikuti pilihan (a). Kalau yang dipilih (b), geser juga tetapan itu.

   ----------------------------------------------------------------------------
   SESUDAH DI-INJECT

   Jurnal amortisasinya BELUM ada - ia dibuat tugas terjadwal tengah malam
   (menumpang scheduler selisih kurs), atau bisa dipanggil lebih dulu lewat
   module/AP/prepaid_amo_run.php. Yang terbit: satu dokumen per HARI per
   registrasi, bernomor <no_reg>-0001 dst, Dr beban per cost center /
   Cr COA prepaid.
   ============================================================================ */

SET @cut     := '2026-12-01';   /* = PPD_CUT_OFF. Geser bersama tetapannya. */
SET @reg_tgl := DATE_SUB(@cut, INTERVAL 1 DAY);        /* 30 Nov 2026 */
SET @mmyy    := DATE_FORMAT(@reg_tgl, '%m%y');         /* 1126 */
SET @oleh    := 'inject-20261203';

/* NOMOR REGISTRASI SALDO AWAL MEMAKAI BULAN SEBELUM CUT-OFF -> PAR/NAG/1126/...
   sementara transaksi sungguhan yang didaftarkan lewat layar mulai di
   PAR/NAG/1226/... (diminta pemakai 3 Des 2026: "untuk saldo awal akan kita
   pakai nomor regis 1126 karena transaksi awal pasti 1226, biar rapi").

   Rapinya nyata, bukan cuma rasa: dua kelompok itu tidak pernah berebut
   nomor. ppd_nomor_baru() mencari nomor berikutnya HANYA di dalam awalan
   bulannya sendiri, jadi deretan 1126 dan 1226 jalan sendiri-sendiri dan
   saldo awal yang di-inject belakangan pun tidak menggeser penomoran
   Desember.

   TANGGAL REGISTRASINYA ikut ke tanggal yang sama (30 Nov 2026) supaya nomor
   dan tanggal tidak bercerita lain. Akibat yang disengaja: saldo awal jatuh
   di luar rentang bawaan menu List (bulan berjalan), jadi daftar kerja harian
   tidak penuh oleh 19 baris warisan - yang mencarinya buka kartu Opening
   Balance, yang memang dibuat untuk itu.

   Kedua-duanya DITURUNKAN dari @cut, bukan ditulis mati: begitu cut-off
   digeser, nomor dan tanggalnya ikut bergeser sendiri.

/* ===========================================================================
   PEMBANTU 1 - BERAPA YANG HARUS DIKEJAR

   Saldo COA prepaid di buku besar per sehari sebelum cut-off. Jumlah seluruh
   sisa_idr per COA harus PERSIS sebesar angka ini.

   Hasilnya 3 Des 2026 di produksi, dgn cut-off 1 Des DAN November belum
   diamortisasi:
       1.51.01  SEWA        535.731.595,51
       1.51.02  ASURANSI     11.908.528,75
       1.51.99  LAIN-LAIN    81.781.507,12
       jumlah               629.421.631,38
   Angka itu akan TURUN begitu GM November dibuat - pakai angka sesudahnya.
   =========================================================================== */
SELECT j.no_coa,
       c.nama_coa,
       ROUND(SUM(j.debit_idr - j.credit_idr), 2) saldo_buku_besar
  FROM tbl_list_journal j
  LEFT JOIN (SELECT no_coa, MAX(nama_coa) nama_coa FROM mastercoa_v2 GROUP BY no_coa) c
         ON c.no_coa = j.no_coa
 WHERE j.no_coa IN (SELECT no_coa FROM mastercoa_v2 c2
                     LEFT JOIN master_coa_ctg5 g ON g.id_ctg5 = c2.id_ctg5
                    WHERE g.ind_name = 'BIAYA DIBAYAR DIMUKA'
                       OR c2.ind_categori5 = 'BIAYA DIBAYAR DIMUKA')
   AND j.status <> 'Cancel'
   AND j.tgl_journal < @cut
 GROUP BY j.no_coa, c.nama_coa
 ORDER BY j.no_coa;

/* ===========================================================================
   PEMBANTU 2 - BANK OUT PREPAID YANG BISA JADI SALDO AWAL

   Tiap Bank Out yang pernah mendebit COA prepaid sebelum cut-off, dgn nilai
   dokumen PENUHnya. Yang perlu dikerjakan tinggal menentukan berapa SISANYA
   per baris - itu yang tidak ada di jurnal.
   =========================================================================== */
SELECT j.no_journal  no_bankout,
       j.no_coa,
       MIN(j.tgl_journal)                        tgl_bankout,
       MAX(j.reff_doc)                           pv,
       MAX(j.curr)                               curr,
       MAX(j.rate)                               rate,
       ROUND(SUM(j.debit_idr), 2)                nilai_penuh,
       GROUP_CONCAT(DISTINCT j.keterangan SEPARATOR ' | ') keterangan
  FROM tbl_list_journal j
 WHERE j.no_coa IN (SELECT no_coa FROM mastercoa_v2 c2
                     LEFT JOIN master_coa_ctg5 g ON g.id_ctg5 = c2.id_ctg5
                    WHERE g.ind_name = 'BIAYA DIBAYAR DIMUKA'
                       OR c2.ind_categori5 = 'BIAYA DIBAYAR DIMUKA')
   AND j.no_journal LIKE 'BK/%'
   AND j.status    <> 'Cancel'
   AND j.debit_idr  > 0
   AND j.tgl_journal >= DATE_SUB(@cut, INTERVAL 18 MONTH)
   AND j.tgl_journal <  @cut
 GROUP BY j.no_journal, j.no_coa
 ORDER BY j.no_coa, MIN(j.tgl_journal);

/* ===========================================================================
   PEMBANTU 3 - BARANG YANG MASIH BERJALAN, DAN BEBANNYA KE MANA

   Amortisasi tangan bulan terakhir sebelum cut-off. Dua gunanya: menentukan
   sisa di Pembantu 2, dan - lewat lawan jurnalnya - melihat ke COA beban &
   cost center mana selama ini bebannya jatuh. Itu bahan untuk DAFTAR 2.

   Kalau kolom no_costcenter-nya kosong, memang begitu keadaannya: 1.515 dari
   1.554 baris 1.51.xx tidak punya cost center. Pembagiannya harus ditentukan
   akuntansi, dan itu salah satu alasan menu ini dibuat.
   =========================================================================== */
SELECT g.no_journal, g.tgl_journal, g.no_coa, g.nama_coa,
       COALESCE(g.no_costcenter, '-') no_costcenter,
       ROUND(g.debit_idr, 2)  debit,
       ROUND(g.credit_idr, 2) credit,
       g.keterangan
  FROM tbl_list_journal g
 WHERE g.no_journal IN (
         SELECT DISTINCT x.no_journal FROM tbl_list_journal x
          WHERE x.no_coa IN (SELECT no_coa FROM mastercoa_v2 c2
                              LEFT JOIN master_coa_ctg5 gg ON gg.id_ctg5 = c2.id_ctg5
                             WHERE gg.ind_name = 'BIAYA DIBAYAR DIMUKA'
                                OR c2.ind_categori5 = 'BIAYA DIBAYAR DIMUKA')
            AND x.credit_idr > 0 AND x.status <> 'Cancel'
            AND x.tgl_journal >= DATE_FORMAT(DATE_SUB(@cut, INTERVAL 1 MONTH), '%Y-%m-01')
            AND x.tgl_journal <  @cut)
   AND g.status <> 'Cancel'
 ORDER BY g.no_journal, g.debit_idr DESC;

/* ===========================================================================
   PEMBANTU 4 - SALDO YANG BUKAN DARI BANK OUT

   Tidak semua saldo prepaid lahir dari Bank Out: ada yang dari GM reklas atau
   MEMO. Dokumen seperti itu TIDAK BISA di-inject - menu ini sumbernya Bank
   Out saja. Query ini mendaftarnya supaya kelihatan berapa besar bagian itu;
   kalau jumlahnya besar, selisih di pengendali tidak akan bisa dinolkan tanpa
   keputusan tersendiri.
   =========================================================================== */
SELECT j.no_coa, j.tgl_journal, j.no_journal, j.keterangan,
       ROUND(SUM(j.debit_idr), 2) nilai
  FROM tbl_list_journal j
 WHERE j.no_coa IN (SELECT no_coa FROM mastercoa_v2 c2
                     LEFT JOIN master_coa_ctg5 g ON g.id_ctg5 = c2.id_ctg5
                    WHERE g.ind_name = 'BIAYA DIBAYAR DIMUKA'
                       OR c2.ind_categori5 = 'BIAYA DIBAYAR DIMUKA')
   AND j.no_journal NOT LIKE 'BK/%'
   AND j.status    <> 'Cancel'
   AND j.debit_idr  > 0
   AND j.tgl_journal >= DATE_SUB(@cut, INTERVAL 18 MONTH)
   AND j.tgl_journal <  @cut
 GROUP BY j.no_coa, j.tgl_journal, j.no_journal, j.keterangan
 ORDER BY j.no_coa, j.tgl_journal;

/* ===========================================================================
   PEMBANTU 5 - COA BEBAN & COST CENTER YANG SAH

   Pasangan yang boleh dipakai di DAFTAR 2. Aturannya sama dgn yang dipakai
   form Create: COA beban harus yang WAJIB cost center (punya salah satu flag
   grup di mastercoa_v2), dan cost center harus segrup DAN se-profit center.
   =========================================================================== */
SELECT c.no_coa coa_exp, c.nama_coa, cc.no_cc, cc.cc_name, cc.group2, cc.id_pc
  FROM mastercoa_v2 c
  JOIN b_master_cc cc
    ON (   (c.support_gen_adm = 'Y' AND cc.group2 = 'SUPPORTING GENERAL & ADMINISTRATION')
        OR (c.support_prod    = 'Y' AND cc.group2 = 'SUPPORTING PRODUCTION')
        OR (c.prod            = 'Y' AND cc.group2 = 'PRODUCTION')
        OR (c.support_sell    = 'Y' AND cc.group2 = 'SUPPORTING SELLING'))
 WHERE cc.status = 'Active'
 ORDER BY c.no_coa, cc.no_cc;

/* ===========================================================================
   DAFTAR 1 - KEPALA.  ISI DI SINI, LALU HAPUS KOMENTARNYA.

   Dua baris contoh di bawah SENGAJA berangka bohong - ia bentuk, bukan isi.

   Nomor registrasinya dibuat sendiri, melanjutkan nomor terakhir awalan
   PAR/NAG/<mmyy>/ - yang untuk saldo awal berarti bulan SEBELUM cut-off.
   Penjaga NOT EXISTS membuatnya aman diulang: dokumen yang sudah punya
   registrasi hidup tidak akan digandakan.
   =========================================================================== */

/*
SET @urut := (SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(no_reg, '/', -1) AS UNSIGNED)), 0)
                FROM ap_prepaid_reg_h
               WHERE no_reg LIKE CONCAT('PAR/NAG/', @mmyy, '/%'));

INSERT INTO `ap_prepaid_reg_h`
  (`no_reg`, `reg_date`, `no_bankout`, `sumber`, `bankout_date`, `reff_doc`,
   `profit_center`, `no_coa`, `curr`, `rate`, `amount`, `amount_idr`,
   `start_date`, `end_date`, `days`, `status`, `keterangan`,
   `create_by`, `create_date`)
SELECT CONCAT('PAR/NAG/', @mmyy, '/', LPAD(@urut := @urut + 1, 5, '0')),
       @reg_tgl, d.no_bankout, 'SALDO AWAL', j.tgl, j.pv,
       j.pc, d.no_coa, j.curr, j.rate,
       ROUND(d.sisa_idr / IF(j.rate > 0, j.rate, 1), 2), d.sisa_idr,
       d.start_date, d.end_date, DATEDIFF(d.end_date, d.start_date) + 1,
       'Post', COALESCE(NULLIF(TRIM(d.keterangan), ''), j.ket),
       @oleh, NOW()
  FROM (
          SELECT 'BK/BCA1979/NAG/0926/00188' no_bankout, '1.51.01' no_coa,
                 237437214.25 sisa_idr, '2026-12-01' start_date, '2027-09-30' end_date,
                 '' keterangan
    UNION ALL SELECT 'BK/BCA1979/NAG/0626/00085', '1.51.01',
                 4500000.00, '2026-12-01', '2027-05-31', 'HOSTING 10 GB'
       ) d
  JOIN (
          SELECT no_journal, no_coa, MIN(tgl_journal) tgl,
                 COALESCE(MAX(reff_doc), '') pv, COALESCE(MAX(profit_center), 'NAG') pc,
                 COALESCE(MAX(curr), 'IDR') curr, COALESCE(MAX(rate), 1) rate,
                 GROUP_CONCAT(DISTINCT keterangan SEPARATOR ' | ') ket
            FROM tbl_list_journal
           WHERE no_journal LIKE 'BK/%' AND debit_idr > 0 AND status <> 'Cancel'
           GROUP BY no_journal, no_coa
       ) j ON j.no_journal = d.no_bankout AND j.no_coa = d.no_coa
 WHERE NOT EXISTS (SELECT 1 FROM `ap_prepaid_reg_h` r
                    WHERE r.no_bankout = d.no_bankout AND r.no_coa = d.no_coa
                      AND r.status <> 'Cancel')
 ORDER BY d.no_coa, d.no_bankout;
*/

/* ===========================================================================
   DAFTAR 2 - RINCIAN BEBAN.  ISI DI SINI, LALU HAPUS KOMENTARNYA.

   alloc_mode ditulis 'Amount' dan input_val = amount_idr: yang di-inject
   memang nilai rupiah langsung, bukan persentase. Begitu dibuka di form Edit,
   tampilannya pun Amount - sama dgn apa yang dinyatakan di sini.
   =========================================================================== */

/*
INSERT INTO `ap_prepaid_reg_d`
  (`no_reg`, `urut`, `coa_exp`, `no_cc`, `alloc_mode`, `input_val`,
   `amount_idr`, `keterangan`)
SELECT h.no_reg, a.urut, a.coa_exp, a.no_cc, 'Amount', a.amount_idr,
       a.amount_idr, NULLIF(TRIM(a.keterangan), '')
  FROM (
          SELECT 'BK/BCA1979/NAG/0926/00188' no_bankout, '1.51.01' no_coa, 1 urut,
                 '6.01.01' coa_exp, 'DEP11SUB001' no_cc, 237437214.25 amount_idr,
                 '' keterangan
    UNION ALL SELECT 'BK/BCA1979/NAG/0626/00085', '1.51.01', 1,
                 '7.21.01', 'DEP07SUB001', 4500000.00, ''
       ) a
  JOIN `ap_prepaid_reg_h` h
    ON h.no_bankout = a.no_bankout AND h.no_coa = a.no_coa
   AND h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel'
 WHERE NOT EXISTS (SELECT 1 FROM `ap_prepaid_reg_d` x
                    WHERE x.no_reg = h.no_reg AND x.urut = a.urut)
 ORDER BY h.no_reg, a.urut;
*/

/* ===========================================================================
   PEMERIKSAAN 1 - DOKUMEN YANG TIDAK MASUK

   Harus 0 baris. Yang muncul di sini: nomor Bank Out salah ketik, COA-nya
   bukan COA yang didebit dokumen itu, atau dokumennya sudah punya registrasi
   hidup. Bandingkan jumlah baris DAFTAR 1 dgn jumlah baris yang benar-benar
   masuk - inilah selisihnya.
   =========================================================================== */
SELECT 'kepala masuk' bagian, COUNT(*) baris
  FROM ap_prepaid_reg_h WHERE sumber = 'SALDO AWAL' AND status <> 'Cancel'
UNION ALL
SELECT 'rincian masuk', COUNT(*)
  FROM ap_prepaid_reg_d d
  JOIN ap_prepaid_reg_h h ON h.no_reg = d.no_reg
 WHERE h.sumber = 'SALDO AWAL' AND h.status <> 'Cancel';

/* ===========================================================================
   PEMERIKSAAN 2 - RINCIAN HARUS PAS DENGAN KEPALANYA

   Harus 0 baris. Kalau ada yang muncul, jurnal amortisasinya nanti TIDAK
   akan menghabiskan saldo prepaid-nya - dan itu baru ketahuan berbulan-bulan
   kemudian. Betulkan rinciannya, jangan kepalanya.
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
   PEMERIKSAAN 3 - COST CENTER YANG TIDAK SAH

   Harus 0 baris. Aturannya sama dgn form Create: COA beban wajib cost center,
   cost center harus segrup dgn COA itu, se-profit center dgn dokumennya, dan
   berstatus Active. Form memeriksanya di server; yang di-inject lewat SQL
   melewati pemeriksaan itu, jadi diperiksa di sini.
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
   PEMERIKSAAN 4 - RENTANG AMORTISASI

   Harus 0 baris. Yang dicari: tanggal kosong, akhir sebelum awal, rentang
   lebih dari 10 tahun (batas yang sama dipakai form), dan start_date yang
   TIDAK sama dgn cut-off - yang terakhir bukan salah, tapi perlu disengaja.
   =========================================================================== */
SELECT no_reg, no_bankout, no_coa, start_date, end_date, days,
       CASE WHEN start_date IS NULL OR end_date IS NULL THEN 'tanggal kosong'
            WHEN end_date < start_date                  THEN 'akhir sebelum awal'
            WHEN DATEDIFF(end_date, start_date) + 1 > 3660 THEN 'lebih dari 10 tahun'
            WHEN days <> DATEDIFF(end_date, start_date) + 1 THEN 'kolom days tidak cocok'
            ELSE 'start_date bukan tanggal cut-off' END sebabnya
  FROM ap_prepaid_reg_h
 WHERE sumber = 'SALDO AWAL' AND status <> 'Cancel'
   AND (start_date IS NULL OR end_date IS NULL
        OR end_date < start_date
        OR DATEDIFF(end_date, start_date) + 1 > 3660
        OR days <> DATEDIFF(end_date, start_date) + 1
        OR start_date <> @cut);

/* ===========================================================================
   PENGENDALI - JUMLAHNYA HARUS SAMA DENGAN BUKU BESAR

   selisih_harus_nol WAJIB 0,00 untuk ketiga COA sebelum menu ini dipakai
   bekerja. Selama belum nol, Sub Ledger memang akan beda sebesar selisih itu
   dari buku besar - itu daftar yang belum lengkap, bukan laporan yang salah.
   Kalau selisihnya memang saldo yang bukan dari Bank Out (Pembantu 4), itu
   keputusan tersendiri - catat, jangan dipaksa nol dgn angka karangan.
   =========================================================================== */
SELECT g.no_coa,
       ROUND(g.gl, 2)                              buku_besar,
       ROUND(COALESCE(s.saldo_awal, 0), 2)         saldo_awal_terdaftar,
       COALESCE(s.n, 0)                            jumlah_dokumen,
       ROUND(g.gl - COALESCE(s.saldo_awal, 0), 2)  selisih_harus_nol
  FROM (SELECT no_coa, SUM(debit_idr - credit_idr) gl
          FROM tbl_list_journal
         WHERE no_coa IN (SELECT no_coa FROM mastercoa_v2 c2
                           LEFT JOIN master_coa_ctg5 g2 ON g2.id_ctg5 = c2.id_ctg5
                          WHERE g2.ind_name = 'BIAYA DIBAYAR DIMUKA'
                             OR c2.ind_categori5 = 'BIAYA DIBAYAR DIMUKA')
           AND status <> 'Cancel'
           AND tgl_journal < @cut
         GROUP BY no_coa) g
  LEFT JOIN (SELECT no_coa, COUNT(*) n, SUM(amount_idr) saldo_awal
               FROM ap_prepaid_reg_h
              WHERE sumber = 'SALDO AWAL' AND status <> 'Cancel'
              GROUP BY no_coa) s ON s.no_coa = g.no_coa
 ORDER BY g.no_coa;

/* ===========================================================================
   MEMBETULKAN YANG SALAH

   Selama JURNALNYA BELUM TERBIT, cara paling bersih membuang satu dokumen
   adalah menghapus kedua barisnya:

     DELETE d FROM ap_prepaid_reg_d d JOIN ap_prepaid_reg_h h ON h.no_reg = d.no_reg
      WHERE h.sumber = 'SALDO AWAL' AND h.no_bankout = 'BK/...' AND h.no_coa = '1.51.01';
     DELETE FROM ap_prepaid_reg_h
      WHERE sumber = 'SALDO AWAL' AND no_bankout = 'BK/...' AND no_coa = '1.51.01';

   KALAU JURNALNYA SUDAH TERBIT, jangan dihapus lewat SQL - jurnalnya akan
   tertinggal dan bebannya jalan terus tanpa induk. Pakai menu Registration:
   Edit untuk membetulkan nilai/rentang/pembagian (jurnalnya dibangun ulang
   sendiri), atau Cancel untuk membatalkan seluruhnya (jurnalnya disalin ke
   tabel dokumen batal lalu dihapus). Keduanya menolak kalau ada baris jurnal
   yang sudah masuk periode tutup - itu memang maksudnya.

   Melihat apa yang sudah masuk:

     SELECT h.no_reg, h.no_bankout, h.no_coa, h.amount_idr, h.start_date,
            h.end_date, h.status, COUNT(d.id) baris_rincian
       FROM ap_prepaid_reg_h h
       LEFT JOIN ap_prepaid_reg_d d ON d.no_reg = h.no_reg
      WHERE h.sumber = 'SALDO AWAL'
      GROUP BY h.no_reg, h.no_bankout, h.no_coa, h.amount_idr, h.start_date,
               h.end_date, h.status
      ORDER BY h.no_coa, h.no_bankout;
   =========================================================================== */

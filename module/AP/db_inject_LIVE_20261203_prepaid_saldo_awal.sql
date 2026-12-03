/* ============================================================================
   ISI SALDO AWAL PREPAID EXPENSE - BERKAS YANG DIISI SENDIRI
   Dibuat 3 Des 2026. Dijalankan di produksi (signalbit_erp) SESUDAH
   db_migrate_LIVE_20261203_prepaid_saldo_awal.sql.

   BERKAS INI SENGAJA DATANG KOSONG. Daftarnya TIDAK boleh dikarang kode:
   isinya Bank Out lama yang masih bersisa di tanggal cut-off, dan hanya
   akuntansi yang tahu berapa sisanya. Yang disiapkan di sini kerangkanya,
   empat query pembantu untuk menyusun daftarnya, dan query pengendali yang
   membuktikan daftar itu sudah pas dengan buku besar.

   ----------------------------------------------------------------------------
   YANG DIISI CUMA TIGA HAL

     no_bankout   nomor Bank Out ASLInya, apa adanya (BK/BCA1979/NAG/0926/00188).
                  Bukan nomor PV, bukan kode buatan sendiri.
     no_coa       COA prepaid-nya: 1.51.01 / 1.51.02 / 1.51.99.
     amount_idr   SISA saldo dokumen ini - BUKAN nilai dokumen penuh.

   Dua kolom lain boleh diisi kalau perlu:

     amount       sisa dalam mata uang dokumen, untuk dokumen valas. Dibiarkan
                  0 artinya dihitung sendiri dari amount_idr dibagi kurs
                  jurnalnya.
     keterangan   catatan pengganti. Kosong = pakai keterangan baris jurnal
                  Bank Out-nya, dan itu yang lebih sering benar.

   Selebihnya - tanggal, PV, profit center, mata uang, kurs, uraian - DIBACA
   DARI JURNAL Bank Out-nya sendiri. Jadi tidak ada angka yang disalin dua
   kali, dan tidak ada yang bisa melenceng.

   TIDAK ADA start_date / end_date di sini. Jadwal amortisasi diisi waktu
   dokumennya DIDAFTARKAN lewat menu Create, sama seperti Bank Out biasa.

   RANJAU YANG PALING MUDAH KENA: BULAN TERBEBAN DUA KALI.
   Tanggal Start yang diisi waktu mendaftarkan harus hari pertama bulan yang
   amortisasinya BELUM pernah dibuat dengan tangan, dan amount_idr di sini
   harus sisa pada hari SEBELUM tanggal itu. Kalau akuntansi masih memposting
   GM amortisasi untuk November 2026 sementara registrasinya juga dimulai
   1 Nov 2026, bulan itu terbeban dua kali - sekali oleh GM, sekali oleh
   amortisasi harian sistem. Kalau GM terakhir yang dibuat tangan bulan
   November 2026, berarti mulai 1 Des 2026 dan sisanya dihitung per
   30 Nov 2026 - BUKAN per 31 Okt. Sesudah itu PPD_CUT_OFF di
   prepaid_lib.php ikut digeser ke tanggal yang sama.

   SESUDAH DI-INJECT: barisnya muncul di kartu "Opening Balance" menu
   Registration, di dropdown Create grup "Opening Balance" (dgn Total Amount
   = sisanya), dan di Sub Ledger sbg baris berlatar kuning sampai
   didaftarkan - tanpa tulisan tambahan apa pun di kolomnya. Tidak ada jurnal
   yang dibuat; COA prepaid-nya sudah didebit Bank Out-nya dulu.

   SALAH ISI? Selama BELUM didaftarkan, barisnya boleh di-UPDATE atau
   di-DELETE bebas (lihat bagian paling bawah). Sesudah didaftarkan, yang
   dipakai sistem adalah angka di registrasinya - saldo awalnya tinggal jejak.
   ============================================================================ */

SET @cut := '2026-11-01';   /* cut-off. Geser kalau tanggalnya berubah waktu live. */

/* ===========================================================================
   PEMBANTU 1 - BERAPA YANG HARUS DIKEJAR

   Saldo COA prepaid di buku besar per sehari sebelum cut-off. Jumlah seluruh
   baris saldo awal per COA harus PERSIS sebesar angka ini.

   Hasilnya 3 Des 2026 di produksi (cut-off 1 Nov 2026):
       1.51.01  SEWA        535.731.595,51
       1.51.02  ASURANSI     11.908.528,75
       1.51.99  LAIN-LAIN    80.881.507,12
       jumlah               628.521.631,38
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
   PEMBANTU 2 - SELURUH BANK OUT PREPAID YANG BISA JADI SALDO AWAL

   Inilah bakal daftarnya: tiap Bank Out yang pernah mendebit COA prepaid
   sebelum cut-off, dgn nilai dokumen penuhnya. Yang perlu dikerjakan tinggal
   menentukan BERAPA SISANYA per baris - itu yang tidak ada di jurnal.

   18 bulan terakhir saja. Dokumen yang lebih tua dari itu praktis sudah habis
   teramortisasi; kalau ternyata masih ada yang bersisa, naikkan angkanya.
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
   PEMBANTU 3 - BARANG YANG MASIH BERJALAN DI CUT-OFF

   Amortisasi tangan bulan terakhir sebelum cut-off. Tiap barisnya satu barang
   yang jadwalnya masih berjalan, dan keterangannya biasanya sudah memuat
   periodenya ("PERIODE APRIL 2026 - APRIL 2027", "01 OCTOBER 2026 TO 30
   SEPTEMBER 2027"). Dipakai untuk menentukan sisa di Pembantu 2 dan, nanti,
   tanggal Start/End waktu mendaftarkan.

   Hasilnya 3 Des 2026 di produksi: 17 baris (1.51.01 lima, 1.51.02 tujuh,
   1.51.99 lima).

   AWAS: tidak semua saldo punya baris di sini. Yang dibayar tapi belum pernah
   dibuatkan jadwal sama sekali tidak akan muncul - padahal saldonya ikut di
   buku besar. Contoh yang ditemukan 3 Des 2026: sewa mesin dari
   GM/NAG/0526/00061 (Mei 2026) dan iuran keanggotaan yang dibayar Okt 2026.
   Itu sebabnya daftar saldo awal disusun dari Pembantu 2, bukan dari sini.
   =========================================================================== */
SELECT j.no_coa,
       j.no_journal                                      gm_amortisasi,
       j.tgl_journal,
       j.keterangan                                      barang,
       ROUND(j.credit_idr, 2)                            sebulan_terakhir,
       ROUND(j.credit_idr / DAY(LAST_DAY(j.tgl_journal)), 2) perkiraan_sehari
  FROM tbl_list_journal j
 WHERE j.no_coa IN (SELECT no_coa FROM mastercoa_v2 c2
                     LEFT JOIN master_coa_ctg5 g ON g.id_ctg5 = c2.id_ctg5
                    WHERE g.ind_name = 'BIAYA DIBAYAR DIMUKA'
                       OR c2.ind_categori5 = 'BIAYA DIBAYAR DIMUKA')
   AND j.status  <> 'Cancel'
   AND j.credit_idr > 0
   AND j.tgl_journal >= DATE_FORMAT(DATE_SUB(@cut, INTERVAL 1 MONTH), '%Y-%m-01')
   AND j.tgl_journal <  @cut
 ORDER BY j.no_coa, j.credit_idr DESC;

/* ===========================================================================
   PEMBANTU 4 - SALDO YANG BUKAN DARI BANK OUT

   Tidak semua saldo prepaid lahir dari Bank Out: ada yang dari GM reklas atau
   dari MEMO. Dokumen seperti itu TIDAK BISA masuk tabel saldo awal - menu ini
   sumbernya Bank Out saja (keputusan pemakai 3 Des 2026).

   Query ini mendaftarnya supaya kelihatan berapa besar bagian itu. Kalau
   jumlahnya besar, selisih di query pengendali tidak akan bisa dinolkan tanpa
   keputusan tersendiri - entah direklas dulu ke Bank Out yang bersangkutan,
   entah dibiarkan di luar subledger dan dicatat sbg selisih yang diketahui.
   Contoh 3 Des 2026: GM/NAG/0926/00018 reklas piutang lain-lain ke prepaid
   Rp 29,2 jt, dan sewa mesin GM/NAG/0526/00061.
   =========================================================================== */
SELECT j.no_coa,
       j.tgl_journal,
       j.no_journal,
       j.keterangan,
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
   ISI DAFTARNYA DI SINI

   Contoh di bawah SENGAJA DIKOMENTARI dan angkanya SENGAJA tidak lengkap -
   ia bentuk, bukan isi. Hapus komentarnya, ganti seluruh barisnya dgn daftar
   yang sebenarnya, lalu jalankan.

   Dibungkus penjaga NOT EXISTS supaya aman kalau terlanjur dijalankan dua
   kali: pasangan (no_bankout, no_coa) yang sama tidak akan digandakan.
   =========================================================================== */

/*
INSERT INTO `ap_prepaid_saldo_awal`
  (`no_bankout`, `no_coa`, `amount_idr`, `amount`, `keterangan`,
   `status`, `create_by`, `create_date`)
SELECT * FROM (
  SELECT 'BK/BCA1979/NAG/0926/00188' no_bankout, '1.51.01' no_coa,
         416428344.07 amount_idr, 0 amount,
         'RENTAL + SERVICE CHARGE 01 OCT 2026 - 30 SEP 2027, sisa per 31 Okt 2026' keterangan,
         'Open' status, 'inject-20261203' create_by, NOW() create_date
  UNION ALL SELECT 'BK/BCA1979/NAG/0526/00127', '1.51.02',
         0.00, 0, NULL, 'Open', 'inject-20261203', NOW()
) x
 WHERE NOT EXISTS (SELECT 1 FROM `ap_prepaid_saldo_awal` s
                    WHERE s.no_bankout = x.no_bankout AND s.no_coa = x.no_coa);
*/

/* ===========================================================================
   PEMERIKSAAN 1 - NOMOR YANG TIDAK KETEMU DI JURNAL

   Harus 0 baris. Yang muncul di sini salah ketik nomornya, atau COA-nya
   bukan COA yang didebit dokumen itu. Barisnya TIDAK dibuang diam-diam oleh
   programnya - ia tetap tampil di layar dgn tanggal kosong supaya kelihatan
   dan bisa dibetulkan - tapi lebih enak ketahuan di sini.
   =========================================================================== */
SELECT s.no_bankout, s.no_coa, s.amount_idr
  FROM ap_prepaid_saldo_awal s
 WHERE NOT EXISTS (SELECT 1 FROM tbl_list_journal j
                    WHERE j.no_journal = s.no_bankout
                      AND j.no_coa     = s.no_coa
                      AND j.debit_idr  > 0
                      AND j.status    <> 'Cancel');

/* ===========================================================================
   PEMERIKSAAN 2 - SISA TIDAK BOLEH MELEBIHI NILAI DOKUMEN

   Harus 0 baris. Sisa yang lebih besar dari nilai dokumennya pasti salah
   ketik - tidak mungkin tersisa lebih banyak daripada yang pernah dibayar.
   =========================================================================== */
SELECT s.no_bankout, s.no_coa,
       s.amount_idr                       sisa,
       ROUND(SUM(j.debit_idr), 2)         nilai_dokumen
  FROM ap_prepaid_saldo_awal s
  JOIN tbl_list_journal j
    ON j.no_journal = s.no_bankout AND j.no_coa = s.no_coa
   AND j.debit_idr > 0 AND j.status <> 'Cancel'
 GROUP BY s.no_bankout, s.no_coa, s.amount_idr
HAVING s.amount_idr > ROUND(SUM(j.debit_idr), 2) + 0.01;

/* ===========================================================================
   PENGENDALI - JALANKAN SESUDAH MENG-INSERT

   selisih_harus_nol WAJIB 0,00 untuk ketiga COA sebelum menu ini dipakai
   bekerja. Selama belum nol, Sub Ledger memang akan beda sebesar selisih itu
   dari buku besar - dan itu bukan kesalahan laporan, melainkan daftar saldo
   awal yang belum lengkap. Kalau selisihnya memang saldo yang bukan dari
   Bank Out (lihat Pembantu 4), itu keputusan tersendiri - catat, jangan
   dipaksa nol dgn angka karangan.
   =========================================================================== */
SELECT g.no_coa,
       ROUND(g.gl, 2)                              buku_besar,
       ROUND(COALESCE(s.saldo_awal, 0), 2)         saldo_awal_terdaftar,
       COALESCE(s.n, 0)                            jumlah_baris,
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
               FROM ap_prepaid_saldo_awal
              WHERE status = 'Open'
              GROUP BY no_coa) s ON s.no_coa = g.no_coa
 ORDER BY g.no_coa;

/* ===========================================================================
   MEMBETULKAN BARIS YANG SALAH

   Selama BELUM didaftarkan (tidak ada baris di ap_prepaid_reg_h dgn
   no_bankout + no_coa itu), barisnya bebas diubah atau dibuang:

     UPDATE ap_prepaid_saldo_awal
        SET amount_idr = 123456789.00
      WHERE no_bankout = 'BK/BCA1979/NAG/0926/00188' AND no_coa = '1.51.01';

     DELETE FROM ap_prepaid_saldo_awal
      WHERE no_bankout = 'BK/BCA1979/NAG/0926/00188' AND no_coa = '1.51.01';

   Kalau SUDAH didaftarkan, jangan sentuh barisnya - betulkan lewat menu
   Registration (Edit), karena di situlah angka yang benar-benar dipakai
   jurnal amortisasi harian. Daftar mana yang sudah terpakai:

     SELECT s.no_bankout, s.no_coa, s.amount_idr, r.no_reg, r.status, r.sumber
       FROM ap_prepaid_saldo_awal s
       LEFT JOIN ap_prepaid_reg_h r
              ON r.no_bankout = s.no_bankout AND r.no_coa = s.no_coa
             AND r.status <> 'Cancel'
      ORDER BY s.no_coa, s.no_bankout;

   Baris yang terlanjur di-inject padahal tidak seharusnya ada, tapi tidak
   enak dihapus karena sudah dilihat orang: beri status 'Void'. Ia langsung
   hilang dari dropdown, kartu dan laporan, tapi jejaknya tetap ada.
   =========================================================================== */

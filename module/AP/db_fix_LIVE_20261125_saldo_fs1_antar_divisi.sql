/* ============================================================================
   PERBAIKAN DATA PRODUKSI - SALDO AWAL FS1 PIUTANG/UTANG ANTAR DIVISI
   Tanggal   : 25 November 2026
   Basis data: signalbit_erp @ servernag

   APA YANG TERJADI
   ----------------
   Financial Statement 1 (FS1) YTD Okt 2026 menampilkan:
       Piutang Antar Divisi (1.91.01)   26.742.085.719,38
       Utang Antar Divisi   (2.21.01)  (26.742.085.719,38)
   sedangkan FS2 YTD (dan jurnal aktif) hanya 23.229.157.061,88.
   Selisih 3.512.928.657,50 di dua sisi -> neraca tetap seimbang, tapi
   aset dan liabilitas FS1 sama-sama kebesaran.

   Mutasi jurnal bulan berjalan SUDAH SAMA. Yang beda saldo awalnya:
   FS1 membaca saldo_awal_tb, FS2 membaca fs_saldo_awal_tb (NAG + NAK).

   Penyebab: saldo_awal_tb kolom Apr 2025 s/d Des 2025 terakhir di-Copy
   Saldo 8 Jul 2026. Sesudah itu beberapa jurnal 2025 untuk 1.91.01/2.21.01
   dibatalkan (pindah ke tbl_list_journal_cancel), antara lain
       GM/NAG/0425/00076, GM/NAG/0425/00077, GM/NAG/0525/00091,
       GM/NAG/0625/00083, GM/NAG/0725/00082, GM/NAG/0825/00137
   Copy Saldo FS1 bulan 2025 tidak diulang, jadi jurnal batal itu masih
   "tertanam" di saldo awal. Copy Saldo Jan-Okt 2026 yang dijalankan
   sesudahnya berangkat dari saldo Des 2025 yang sudah salah, sehingga
   selisih 3.512.928.657,50 terbawa terus sampai sekarang.

   fs_saldo_awal_tb (FS2) sudah benar: diperiksa 25 Nov 2026, untuk
   SEMUA kolom Jan 2025 s/d Nov 2026 nilainya = akumulasi jurnal aktif.
   Seluruh COA lain di saldo_awal_tb kolom Okt 2026 juga sudah sama dgn
   FS2 (kecuali 3.30.01/3.40.01 - itu memang beda cara simpan laba,
   jumlah keduanya sama, JANGAN disentuh).

   YANG DIPERBAIKI BERKAS INI
   --------------------------
   saldo_awal_tb, HANYA COA 1.91.01 dan 2.21.01, kolom apr_2025 s/d
   nov_2026, diisi = jumlah fs_saldo_awal_tb NAG + NAK kolom yang sama.
   Kolom lain dan COA lain tidak disentuh.

   Dampak: Piutang & Utang Antar Divisi di FS1 (SFP, TB, GL, CF) turun
   3.512.928.657,50 di kedua sisi. Ekuitas tidak berubah.

   CATATAN WAKTU: jalankan SEBELUM Copy Saldo FS1 bulan Des 2026. Kalau
   Copy Saldo Des 2026 sudah terlanjur dijalankan, ulangi Copy Saldo
   Des 2026 sesudah berkas ini.

   AMAN DIJALANKAN ULANG: putaran kedua hanya menulis nilai yang sama.
   SALINAN NILAI LAMA disimpan di bak20261125_saldo_awal_tb_antar_divisi.
   ============================================================================ */


/* ============================================================================
   BAGIAN 0 - LIHAT DULU (tidak mengubah apa pun)

   Harapannya: 2 baris, selisih_okt = 3.512.928.657,50 dan -3.512.928.657,50
   ============================================================================ */
SELECT 'keadaan sebelum' AS bagian, @@hostname AS server, DATABASE() AS basis_data;

SELECT s.no_coa,
       s.oct_2026 AS fs1_okt_2026,
       f.oct_2026 AS fs2_okt_2026,
       s.oct_2026 - f.oct_2026 AS selisih_okt,
       s.nov_2026 - f.nov_2026 AS selisih_nov
FROM saldo_awal_tb s
JOIN (SELECT no_coa, SUM(oct_2026) oct_2026, SUM(nov_2026) nov_2026
      FROM fs_saldo_awal_tb
      WHERE no_coa IN ('1.91.01','2.21.01') AND profit_center IN ('NAG','NAK')
      GROUP BY no_coa) f ON f.no_coa = s.no_coa
WHERE s.no_coa IN ('1.91.01','2.21.01')
ORDER BY s.no_coa;


/* ============================================================================
   BAGIAN 1 - SIMPAN SALINAN NILAI LAMA
   ============================================================================ */
CREATE TABLE IF NOT EXISTS `bak20261125_saldo_awal_tb_antar_divisi` LIKE `saldo_awal_tb`;

INSERT INTO `bak20261125_saldo_awal_tb_antar_divisi`
SELECT s.* FROM saldo_awal_tb s
WHERE s.no_coa IN ('1.91.01','2.21.01')
  AND NOT EXISTS (SELECT 1 FROM `bak20261125_saldo_awal_tb_antar_divisi` b WHERE b.id = s.id);


/* ============================================================================
   BAGIAN 2 - PERBAIKI
   ============================================================================ */
UPDATE saldo_awal_tb s
JOIN (SELECT no_coa,
             SUM(apr_2025) apr_2025, SUM(may_2025) may_2025, SUM(jun_2025) jun_2025,
             SUM(jul_2025) jul_2025, SUM(aug_2025) aug_2025, SUM(sep_2025) sep_2025,
             SUM(oct_2025) oct_2025, SUM(nov_2025) nov_2025, SUM(dec_2025) dec_2025,
             SUM(jan_2026) jan_2026, SUM(feb_2026) feb_2026, SUM(mar_2026) mar_2026,
             SUM(apr_2026) apr_2026, SUM(may_2026) may_2026, SUM(jun_2026) jun_2026,
             SUM(jul_2026) jul_2026, SUM(aug_2026) aug_2026, SUM(sep_2026) sep_2026,
             SUM(oct_2026) oct_2026, SUM(nov_2026) nov_2026
      FROM fs_saldo_awal_tb
      WHERE no_coa IN ('1.91.01','2.21.01') AND profit_center IN ('NAG','NAK')
      GROUP BY no_coa) f ON f.no_coa = s.no_coa
SET s.apr_2025 = f.apr_2025, s.may_2025 = f.may_2025, s.jun_2025 = f.jun_2025,
    s.jul_2025 = f.jul_2025, s.aug_2025 = f.aug_2025, s.sep_2025 = f.sep_2025,
    s.oct_2025 = f.oct_2025, s.nov_2025 = f.nov_2025, s.dec_2025 = f.dec_2025,
    s.jan_2026 = f.jan_2026, s.feb_2026 = f.feb_2026, s.mar_2026 = f.mar_2026,
    s.apr_2026 = f.apr_2026, s.may_2026 = f.may_2026, s.jun_2026 = f.jun_2026,
    s.jul_2026 = f.jul_2026, s.aug_2026 = f.aug_2026, s.sep_2026 = f.sep_2026,
    s.oct_2026 = f.oct_2026, s.nov_2026 = f.nov_2026
WHERE s.no_coa IN ('1.91.01','2.21.01');


/* ============================================================================
   BAGIAN 3 - PERIKSA HASIL

   Harapannya: semua selisih 0, dan fs1_okt_2026 = 22.884.677.618,84 /
   -22.884.677.618,84 (saldo awal Okt; FS1 YTD Okt 2026 sesudah ditambah
   mutasi Okt = 23.229.157.061,88, sama dgn FS2).
   ============================================================================ */
SELECT s.no_coa,
       s.oct_2026 AS fs1_okt_2026,
       f.oct_2026 AS fs2_okt_2026,
       s.oct_2026 - f.oct_2026 AS selisih_okt,
       s.nov_2026 - f.nov_2026 AS selisih_nov
FROM saldo_awal_tb s
JOIN (SELECT no_coa, SUM(oct_2026) oct_2026, SUM(nov_2026) nov_2026
      FROM fs_saldo_awal_tb
      WHERE no_coa IN ('1.91.01','2.21.01') AND profit_center IN ('NAG','NAK')
      GROUP BY no_coa) f ON f.no_coa = s.no_coa
WHERE s.no_coa IN ('1.91.01','2.21.01')
ORDER BY s.no_coa;

SELECT 'salinan tersimpan' AS cek, COUNT(*) AS baris, '2' AS harapan
FROM bak20261125_saldo_awal_tb_antar_divisi;

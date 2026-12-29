-- ============================================================================
-- Betulkan 2 transaksi kas yang diberi kategori Cash Flow sisi MASUK padahal
-- uangnya KELUAR (nilainya ada di kolom credit).
--
-- AKIBAT KALAU DIBIARKAN: untuk baris Cash In, Cash Flow Realisation hanya
-- menjumlahkan kolom DEBIT. Karena nilai kedua dokumen ini ada di kolom CREDIT,
-- nilainya tidak terbaca sebagai penerimaan MAUPUN sebagai pengeluaran - total
-- 1.379.799.000 menguap dari laporan tanpa meninggalkan jejak.
--
-- Ditemukan 29 Des 2026 saat menelusuri kenapa KAS KECIL KANTOR 1 (1.01.02)
-- menutup di 3.682.545.000 di Report Cash tetapi cuma 1.344.345.152 di Cash
-- Flow Realisation, periode 1 Jan - 29 Des 2026.
--
-- CARA MEMPERBAIKINYA memakai kategori CERMIN: nama subkategorinya SAMA PERSIS,
-- hanya dipindah ke sisi Cash Out. Jadi tidak ada yang ditebak soal jenis
-- transaksinya - yang dibetulkan murni arah uangnya.
--   KKK/K/2026/08/00005   id  6  Cash In  PEMINDAHBUKUAN INTERNAL
--                      -> id 38  Cash Out PEMINDAHBUKUAN INTERNAL
--   KKK/K/2026/08/00004   id  7  Cash In  LAIN-LAIN
--                      -> id 39  Cash Out LAIN-LAIN
--
-- Kalau PEMBAYARAN PEMERIKSAAN UJI 10 PCS MINI BOILER mau dimasukkan ke
-- kategori yang lebih spesifik, ganti saja angka di @cat_00004 di bawah:
--   25 = KEPERLUAN PABRIK        28 = PEMELIHARAAN MESIN
--
-- DUA TABEL, BUKAN SATU. id_cash_flow disimpan di c_petty_cashout_h (dokumen)
-- DAN c_report_pettycash (buku kas), selalu ditulis berpasangan - lihat
-- save_pv_cash.php / update_pv_cash.php. Dua-duanya harus diubah: kalau hanya
-- buku kasnya, begitu dokumen itu diedit lewat menu nilainya balik lagi ke
-- yang lama.
--
-- RUANG LINGKUP: dicek 29 Des 2026 di SELURUH basis data - semua akun kas dan
-- semua rekening bank - hanya DUA baris ini yang kategorinya salah sisi.
--
-- TIDAK menyentuh jurnal/GL sama sekali. id_cash_flow cuma dipakai laporan
-- cash flow, jadi saldo buku, Report Cash, dan neraca tidak berubah.
-- ============================================================================

SET @cat_00004 := 39;   -- Cash Out - LAIN-LAIN
SET @cat_00005 := 38;   -- Cash Out - PEMINDAHBUKUAN INTERNAL


-- ----------------------------------------------------------------------------
-- LANGKAH 1 - lihat dulu yang akan berubah. Harus keluar 4 baris, dan kolom
-- type_cashflow-nya masih "Cash In" semua.
-- ----------------------------------------------------------------------------
SELECT 'c_report_pettycash' AS tabel, r.id, r.no_doc AS dokumen, r.transaksi_date AS tanggal,
       r.deskripsi, r.debit, r.credit, r.id_cash_flow AS kategori_id,
       m.type_cashflow, m.show_subcategory
FROM c_report_pettycash r
LEFT JOIN master_cash_flow m ON m.id = r.id_cash_flow
WHERE r.no_doc IN ('KKK/K/2026/08/00004','KKK/K/2026/08/00005')
UNION ALL
SELECT 'c_petty_cashout_h', h.id, h.no_pco, h.tgl_pco,
       h.deskripsi, 0, h.amount, h.id_cash_flow,
       m.type_cashflow, m.show_subcategory
FROM c_petty_cashout_h h
LEFT JOIN master_cash_flow m ON m.id = h.id_cash_flow
WHERE h.no_pco IN ('KKK/K/2026/08/00004','KKK/K/2026/08/00005');


-- ----------------------------------------------------------------------------
-- LANGKAH 2 - perbaiki. Keempat perintah harus melaporkan "1 row affected".
-- Syarat id_cash_flow LAMA sengaja ikut ditulis: kalau berkas ini tidak sengaja
-- dijalankan dua kali, yang kedua tidak mengubah apa-apa (0 row affected).
-- ----------------------------------------------------------------------------
UPDATE c_report_pettycash SET id_cash_flow = @cat_00004
WHERE no_doc = 'KKK/K/2026/08/00004' AND id_cash_flow = 7;

UPDATE c_petty_cashout_h  SET id_cash_flow = @cat_00004
WHERE no_pco = 'KKK/K/2026/08/00004' AND id_cash_flow = 7;

UPDATE c_report_pettycash SET id_cash_flow = @cat_00005
WHERE no_doc = 'KKK/K/2026/08/00005' AND id_cash_flow = 6;

UPDATE c_petty_cashout_h  SET id_cash_flow = @cat_00005
WHERE no_pco = 'KKK/K/2026/08/00005' AND id_cash_flow = 6;


-- ----------------------------------------------------------------------------
-- LANGKAH 3 - pastikan hasilnya benar.
-- (a) Jalankan ulang LANGKAH 1: type_cashflow keempat baris harus "Cash Out".
-- (b) Query di bawah harus TIDAK menghasilkan baris apa pun - artinya sudah
--     tidak ada lagi transaksi yang kategorinya salah sisi, di kas maupun bank.
-- ----------------------------------------------------------------------------
SELECT 'KAS' AS sumber, r.akun, r.transaksi_date, r.no_doc, r.deskripsi,
       m.type_cashflow, m.show_subcategory, r.debit, r.credit
FROM c_report_pettycash r
JOIN master_cash_flow m ON m.id = r.id_cash_flow
WHERE r.status <> 'Cancel'
  AND ((m.type_cashflow = 'Cash In'  AND r.credit > 0)
    OR (m.type_cashflow = 'Cash Out' AND r.debit  > 0))
UNION ALL
SELECT 'BANK', b.akun, b.transaksi_date, b.no_doc, b.deskripsi,
       m.type_cashflow, m.show_subcategory, b.debit, b.credit
FROM b_reportbank b
JOIN master_cash_flow m ON m.id = b.id_cash_flow
WHERE b.status <> 'Cancel' AND b.no_doc NOT LIKE 'FX/%'
  AND ((m.type_cashflow = 'Cash In'  AND b.credit > 0)
    OR (m.type_cashflow = 'Cash Out' AND b.debit  > 0));


-- ============================================================================
-- JANGAN KAGET - ANGKANYA AKAN TERLIHAT LEBIH ANEH DULU
--
-- Sesudah SQL ini, Cash Flow Realisation KAS KECIL KANTOR 1 periode
-- 1 Jan - 29 Des 2026 berubah jadi:
--   TOTAL CASH DISBURSEMENT   8.111.415.600  ->  9.491.214.600
--   SALDO AKHIR KAS DAN BANK  1.344.345.152  ->    -35.453.848
--
-- Angka minus itu BENAR dan memang diharapkan. Sisa selisih terhadap Report
-- Cash (3.682.545.000) persis sama dengan 182 transaksi Januari s/d Juli 2026
-- yang sampai sekarang belum punya kategori sama sekali, net +3.717.998.848.
-- Begitu baris-baris itu ikut dikategorikan, saldo akhirnya kembali ke
-- 3.682.545.000 - sama dengan Report Cash. Jadi ini langkah 1 dari 2.
--
-- SATU HAL LAGI UNTUK DIPUTUSKAN AKUNTAN, TIDAK DIUBAH DI SINI:
-- sisi bank dari setoran 18 Agu 2026 itu, BM/BCA1979/NAG/0826/00015 debit
-- 1.364.799.000 di rekening 008-997-1979, kategorinya PIUTANG USAHA (id 1)
-- dengan keterangan "TEEJAY MAURITIUS". Jadi sesudah perbaikan ini, uang yang
-- sama keluar dari kas sebagai PEMINDAHBUKUAN INTERNAL tetapi masuk di bank
-- sebagai PIUTANG USAHA - tidak saling meniadakan di laporan. Perlu diputuskan
-- mana yang benar: kalau itu memang setoran hasil tagihan Teejay yang sempat
-- mampir di kas kantor, sisi banknya yang sudah tepat dan sisi kasnya mungkin
-- lebih pas sebagai pengeluaran biasa; kalau murni pindah buku, sisi banknya
-- yang perlu diganti ke PEMINDAHBUKUAN INTERNAL (id 6).
-- ============================================================================

-- Financial Statement: beban yang ditanggung pihak berelasi (11 Des 2026)
--
-- 1) SFP - EKUITAS: baris "Akumulasi Beban Ditanggung Pihak Berelasi"
--    (COA 3.31.01, ind_categori4 = 'AKUMULASI BEBAN DITANGGUNG PIHAK BERELASI').
--    Urutan tampil mengikuti id, jadi baris ini muncul sesudah
--    "Pendapatan Komprehensif Lain-lain" dan sebelum "Laba Tahun Berjalan".
-- 2) SPL: kategori baru 'BEBAN DITANGGUNG PIHAK BERELASI'
--    (COA 8.97.01 / 8.98.01 / 8.99.01, ind_categori4 = 'BEBAN DITANGGUNG PIHAK BERELASI').
--    Dibaca kode SPL utk baris "Beban yang Ditanggung Pihak Berelasi".
--
-- sub_kategori WAJIB sama dgn mastercoa_v2.ind_categori4 (dicocokkan lewat nama).
-- Aman dijalankan ulang: tiap INSERT dijaga NOT EXISTS.

INSERT INTO fs_kategori_laporan (kategori, sub_kategori, sub_kategori_eng, ref, keterangan, status, kategori_show)
SELECT 'EKUITAS', 'Akumulasi Beban Ditanggung Pihak Berelasi', 'Accumulated expense covered by related party', '', 'SFP', 'Y', ''
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM fs_kategori_laporan WHERE kategori = 'EKUITAS' AND sub_kategori = 'Akumulasi Beban Ditanggung Pihak Berelasi');

INSERT INTO fs_kategori_laporan (kategori, sub_kategori, sub_kategori_eng, ref, keterangan, status, kategori_show)
SELECT 'BEBAN DITANGGUNG PIHAK BERELASI', 'Beban Ditanggung Pihak Berelasi', 'Expenses borne by related parties', '', 'SPL', 'Y', ''
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM fs_kategori_laporan WHERE kategori = 'BEBAN DITANGGUNG PIHAK BERELASI');

-- Cek
SELECT id, kategori, sub_kategori, sub_kategori_eng, keterangan FROM fs_kategori_laporan
WHERE sub_kategori LIKE '%Pihak Berelasi%';

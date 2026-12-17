-- Financial Statement SFP: baris "Uang jaminan" di ASET LANCAR (17 Des 2026)
--
-- COA baru 1.54.01 UANG JAMINAN - SEWA (id_ctg4 119, ind_categori4 = 'UANG JAMINAN').
-- Tanpa baris ini saldonya tidak tampil di SFP FS1 YTD, FS2 YTD & FS2 Monthly.
-- Urutan tampil mengikuti id, jadi baris ini muncul paling bawah di Aset Lancar
-- (sesudah "Pajak dibayar dimuka").
--
-- sub_kategori WAJIB sama dgn mastercoa_v2.ind_categori4 (dicocokkan lewat nama).
-- Aman dijalankan ulang: dijaga NOT EXISTS.

INSERT INTO fs_kategori_laporan (kategori, sub_kategori, sub_kategori_eng, ref, keterangan, status, kategori_show)
SELECT 'ASET LANCAR', 'Uang jaminan', 'Security deposits', '', 'SFP', 'Y', ''
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM fs_kategori_laporan WHERE kategori = 'ASET LANCAR' AND sub_kategori = 'Uang jaminan');

-- Cek
SELECT id, kategori, sub_kategori, sub_kategori_eng, keterangan FROM fs_kategori_laporan
WHERE sub_kategori = 'Uang jaminan';

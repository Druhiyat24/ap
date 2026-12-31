-- ============================================================================
-- Betulkan pembagian nilai Debit Note ANTAR BPB yang jatuh ke BPB yang salah.
--
-- BEDA DENGAN SKRIP 29 Des SEBELUMNYA. Di skrip itu satu baris DN memuat
-- beberapa BPB dan nomor BPB yang lain TIDAK disebut sama sekali, jadi
-- ketahuan dgn membandingkan JUMLAH BPB di request lawan di DN. Di sembilan
-- DN berikut nomornya DISEBUT dua-duanya - sebagian grup request kebetulan
-- hanya berisi satu BPB sehingga nomornya benar, dan hanya sebagian yang
-- bercampur. Jumlah BPB-nya jadi sama, deteksi lama lolos, padahal NILAI per
-- BPB-nya melenceng. Uji yang benar: bandingkan NILAI per BPB, bukan jumlahnya.
-- Contoh yang dilaporkan pemakai, DN/NAG/1026/0920:
--   GACC/IN/0926/05593  seharusnya   595.000  tercatat   249.011  (-345.989)
--   GACC/IN/0926/05594  seharusnya 1.575.000  tercatat 1.920.989  (+345.989)
-- Di Other Receivable Report akibatnya satu BPB bersaldo +345.989 dan
-- pasangannya -345.989, padahal total DN-nya sendiri sudah benar.
--
-- CAKUPAN: 9 DN - yang alokasinya di DESEMBER 2026 (periode terbuka) dan yang
-- BELUM punya alokasi sama sekali. SENGAJA tidak diikutkan: 2 DN beralokasi
-- Okt-Nov 2026 dan 80 DN beralokasi sebelum Okt 2026 (312 BPB) - itu
-- menggeser saldo per-BPB di periode yang sudah tutup.
-- TIDAK termasuk juga 46 DN yang TOTAL tagihannya berbeda dari total
-- requestnya; itu bukan soal pembagian (uangnya memang beda) dan tidak bisa
-- dibetulkan dengan membagi ulang - perlu dilihat akuntansi.
--
-- YANG TIDAK BERUBAH: total value & amount tiap DN tetap sama persis. Jurnal
-- tidak disentuh sama sekali.
--
-- Dibuat 2026-12-29 dari data produksi (baca saja). Dari 311 baris DN:
-- 269 memang sudah satu BPB, 41 dipecah, 0 meragukan.
-- Aman dijalankan ulang: tiap perintah dijaga id + nm_memo + value ASLI, dan
-- INSERT ditulis SEBELUM UPDATE baris yang sama.
-- ============================================================================

CREATE TABLE IF NOT EXISTS tbl_debitnote_det_bak_20261229b AS
 SELECT * FROM tbl_debitnote_det WHERE id IN (15218,15360,15363,15364,15365,15367,15368,15377,15378,15380,15391,15392,15393,15506,15516,15526,15527,15532,15539,15542,15550,15555,15556,15559,15570,15573,15577,15580,15592,15593,15598,15603,15605,15624,15660,15885,15898,15935,16569,16615,17145);

START TRANSACTION;

-- ---------- DN/NAG/1026/0909 ----------
-- id 15218 | 2195 / 0.534 | value 1172.13 | amount 1172.13 | GACC/IN/1026/06032 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,444.82,rate,444.82,'GACC/IN/1026/06179',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'833 / 0.534',header5
 FROM tbl_debitnote_det WHERE id = 15218 and nm_memo = 'GACC/IN/1026/06032' and value = 1172.13;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,301.18,rate,301.18,'GACC/IN/1026/06245',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'564 / 0.534',header5
 FROM tbl_debitnote_det WHERE id = 15218 and nm_memo = 'GACC/IN/1026/06032' and value = 1172.13;
UPDATE tbl_debitnote_det SET value = 426.13, amount = 426.13, header4 = '798 / 0.534' WHERE id = 15218 and nm_memo = 'GACC/IN/1026/06032' and value = 1172.13;

-- ---------- DN/NAG/1026/0920 ----------
-- id 15360 | 220 / 7 | value 1540.00 | amount 0.09 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,784.00,rate,0.05,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'112 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15360 and nm_memo = 'GACC/IN/0926/05594' and value = 1540.00;
UPDATE tbl_debitnote_det SET value = 756.00, amount = 0.04, header4 = '108 / 7' WHERE id = 15360 and nm_memo = 'GACC/IN/0926/05594' and value = 1540.00;

-- id 15363 | 11388 / 7 | value 79716.00 | amount 4.50 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,40446.00,rate,2.28,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'5778 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15363 and nm_memo = 'GACC/IN/0926/05594' and value = 79716.00;
UPDATE tbl_debitnote_det SET value = 39270.00, amount = 2.22, header4 = '5610 / 7' WHERE id = 15363 and nm_memo = 'GACC/IN/0926/05594' and value = 79716.00;

-- id 15364 | 900 / 7 | value 6300.00 | amount 0.36 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,3115.00,rate,0.18,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'445 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15364 and nm_memo = 'GACC/IN/0926/05594' and value = 6300.00;
UPDATE tbl_debitnote_det SET value = 3185.00, amount = 0.18, header4 = '455 / 7' WHERE id = 15364 and nm_memo = 'GACC/IN/0926/05594' and value = 6300.00;

-- id 15365 | 2875 / 7 | value 20125.00 | amount 1.14 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,10213.00,rate,0.58,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1459 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15365 and nm_memo = 'GACC/IN/0926/05594' and value = 20125.00;
UPDATE tbl_debitnote_det SET value = 9912.00, amount = 0.56, header4 = '1416 / 7' WHERE id = 15365 and nm_memo = 'GACC/IN/0926/05594' and value = 20125.00;

-- id 15367 | 2768 / 7 | value 19376.00 | amount 1.09 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,9849.00,rate,0.55,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1407 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15367 and nm_memo = 'GACC/IN/0926/05594' and value = 19376.00;
UPDATE tbl_debitnote_det SET value = 9527.00, amount = 0.54, header4 = '1361 / 7' WHERE id = 15367 and nm_memo = 'GACC/IN/0926/05594' and value = 19376.00;

-- id 15368 | 5398 / 7 | value 37786.00 | amount 2.13 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,19173.00,rate,1.08,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2739 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15368 and nm_memo = 'GACC/IN/0926/05594' and value = 37786.00;
UPDATE tbl_debitnote_det SET value = 18613.00, amount = 1.05, header4 = '2659 / 7' WHERE id = 15368 and nm_memo = 'GACC/IN/0926/05594' and value = 37786.00;

-- id 15377 | 4274 / 7 | value 29918.00 | amount 1.69 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,16338.00,rate,0.92,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2334 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15377 and nm_memo = 'GACC/IN/0926/05594' and value = 29918.00;
UPDATE tbl_debitnote_det SET value = 13580.00, amount = 0.77, header4 = '1940 / 7' WHERE id = 15377 and nm_memo = 'GACC/IN/0926/05594' and value = 29918.00;

-- id 15378 | 40361 / 7 | value 282527.00 | amount 15.95 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,143353.00,rate,8.09,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'20479 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15378 and nm_memo = 'GACC/IN/0926/05594' and value = 282527.00;
UPDATE tbl_debitnote_det SET value = 139174.00, amount = 7.86, header4 = '19882 / 7' WHERE id = 15378 and nm_memo = 'GACC/IN/0926/05594' and value = 282527.00;

-- id 15380 | 8145 / 7 | value 57015.00 | amount 3.22 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,28441.00,rate,1.61,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'4063 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15380 and nm_memo = 'GACC/IN/0926/05594' and value = 57015.00;
UPDATE tbl_debitnote_det SET value = 28574.00, amount = 1.61, header4 = '4082 / 7' WHERE id = 15380 and nm_memo = 'GACC/IN/0926/05594' and value = 57015.00;

-- id 15391 | 13512 / 7 | value 94584.00 | amount 5.34 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,40229.00,rate,2.27,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'5747 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15391 and nm_memo = 'GACC/IN/0926/05594' and value = 94584.00;
UPDATE tbl_debitnote_det SET value = 54355.00, amount = 3.07, header4 = '7765 / 7' WHERE id = 15391 and nm_memo = 'GACC/IN/0926/05594' and value = 94584.00;

-- id 15392 | 487 / 7 | value 3409.00 | amount 0.19 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,1729.00,rate,0.10,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'247 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15392 and nm_memo = 'GACC/IN/0926/05594' and value = 3409.00;
UPDATE tbl_debitnote_det SET value = 1680.00, amount = 0.09, header4 = '240 / 7' WHERE id = 15392 and nm_memo = 'GACC/IN/0926/05594' and value = 3409.00;

-- id 15393 | 9099 / 7 | value 63693.00 | amount 3.60 | GACC/IN/0926/05594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,32319.00,rate,1.83,'GACC/IN/0926/05593',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'4617 / 7',header5
 FROM tbl_debitnote_det WHERE id = 15393 and nm_memo = 'GACC/IN/0926/05594' and value = 63693.00;
UPDATE tbl_debitnote_det SET value = 31374.00, amount = 1.77, header4 = '4482 / 7' WHERE id = 15393 and nm_memo = 'GACC/IN/0926/05594' and value = 63693.00;

-- ---------- DN/NAG/1026/0946 ----------
-- id 15506 | 140 / 1.91 | value 267.40 | amount 267.40 | GACC/IN/1026/06093 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,242.57,rate,242.57,'GACC/IN/1026/06168',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'127 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15506 and nm_memo = 'GACC/IN/1026/06093' and value = 267.40;
UPDATE tbl_debitnote_det SET value = 24.83, amount = 24.83, header4 = '13 / 1.91' WHERE id = 15506 and nm_memo = 'GACC/IN/1026/06093' and value = 267.40;

-- id 15516 | 48 / 1.91 | value 91.68 | amount 91.68 | GACC/IN/1026/06093 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,63.03,rate,63.03,'GACC/IN/1026/06176',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'33 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15516 and nm_memo = 'GACC/IN/1026/06093' and value = 91.68;
UPDATE tbl_debitnote_det SET value = 28.65, amount = 28.65, header4 = '15 / 1.91' WHERE id = 15516 and nm_memo = 'GACC/IN/1026/06093' and value = 91.68;

-- id 15526 | 96 / 1.91 | value 183.36 | amount 183.36 | GACC/IN/1026/06176 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,36.29,rate,36.29,'GACC/IN/1026/06194',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'19 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15526 and nm_memo = 'GACC/IN/1026/06176' and value = 183.36;
UPDATE tbl_debitnote_det SET value = 147.07, amount = 147.07, header4 = '77 / 1.91' WHERE id = 15526 and nm_memo = 'GACC/IN/1026/06176' and value = 183.36;

-- id 15527 | 60 / 1.91 | value 114.60 | amount 114.60 | GACC/IN/1026/06176 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,45.84,rate,45.84,'GACC/IN/1026/06194',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'24 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15527 and nm_memo = 'GACC/IN/1026/06176' and value = 114.60;
UPDATE tbl_debitnote_det SET value = 68.76, amount = 68.76, header4 = '36 / 1.91' WHERE id = 15527 and nm_memo = 'GACC/IN/1026/06176' and value = 114.60;

-- id 15532 | 108 / 1.91 | value 206.28 | amount 206.28 | GACC/IN/1026/06142 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,164.26,rate,164.26,'GACC/IN/1026/06194',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'86 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15532 and nm_memo = 'GACC/IN/1026/06142' and value = 206.28;
UPDATE tbl_debitnote_det SET value = 42.02, amount = 42.02, header4 = '22 / 1.91' WHERE id = 15532 and nm_memo = 'GACC/IN/1026/06142' and value = 206.28;

-- id 15539 | 42 / 1.91 | value 80.22 | amount 80.22 | GACC/IN/1026/06093 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,57.30,rate,57.30,'GACC/IN/1026/06168',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'30 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15539 and nm_memo = 'GACC/IN/1026/06093' and value = 80.22;
UPDATE tbl_debitnote_det SET value = 22.92, amount = 22.92, header4 = '12 / 1.91' WHERE id = 15539 and nm_memo = 'GACC/IN/1026/06093' and value = 80.22;

-- id 15542 | 72 / 1.91 | value 137.52 | amount 137.52 | GACC/IN/1026/06094 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,11.46,rate,11.46,'GACC/IN/1026/06263',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'6 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15542 and nm_memo = 'GACC/IN/1026/06094' and value = 137.52;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,36.29,rate,36.29,'GACC/IN/1026/06445',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'19 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15542 and nm_memo = 'GACC/IN/1026/06094' and value = 137.52;
UPDATE tbl_debitnote_det SET value = 89.77, amount = 89.77, header4 = '47 / 1.91' WHERE id = 15542 and nm_memo = 'GACC/IN/1026/06094' and value = 137.52;

-- id 15550 | 24 / 1.91 | value 45.84 | amount 45.84 | GACC/IN/1026/06093 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,38.20,rate,38.20,'GACC/IN/1026/06393',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'20 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15550 and nm_memo = 'GACC/IN/1026/06093' and value = 45.84;
UPDATE tbl_debitnote_det SET value = 7.64, amount = 7.64, header4 = '4 / 1.91' WHERE id = 15550 and nm_memo = 'GACC/IN/1026/06093' and value = 45.84;

-- id 15555 | 112 / 1.91 | value 213.92 | amount 213.92 | GACC/IN/1026/06094 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,202.46,rate,202.46,'GACC/IN/1026/06142',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'106 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15555 and nm_memo = 'GACC/IN/1026/06094' and value = 213.92;
UPDATE tbl_debitnote_det SET value = 11.46, amount = 11.46, header4 = '6 / 1.91' WHERE id = 15555 and nm_memo = 'GACC/IN/1026/06094' and value = 213.92;

-- id 15556 | 84 / 1.91 | value 160.44 | amount 160.44 | GACC/IN/1026/06093 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,59.21,rate,59.21,'GACC/IN/1026/06094',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'31 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15556 and nm_memo = 'GACC/IN/1026/06093' and value = 160.44;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,80.22,rate,80.22,'GACC/IN/1026/06142',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'42 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15556 and nm_memo = 'GACC/IN/1026/06093' and value = 160.44;
UPDATE tbl_debitnote_det SET value = 21.01, amount = 21.01, header4 = '11 / 1.91' WHERE id = 15556 and nm_memo = 'GACC/IN/1026/06093' and value = 160.44;

-- id 15559 | 211 / 1.91 | value 403.01 | amount 403.01 | GACC/IN/1026/06143 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,49.66,rate,49.66,'GACC/IN/1026/06168',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'26 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15559 and nm_memo = 'GACC/IN/1026/06143' and value = 403.01;
UPDATE tbl_debitnote_det SET value = 353.35, amount = 353.35, header4 = '185 / 1.91' WHERE id = 15559 and nm_memo = 'GACC/IN/1026/06143' and value = 403.01;

-- id 15570 | 54 / 1.91 | value 103.14 | amount 103.14 | GACC/IN/1026/06093 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,68.76,rate,68.76,'GACC/IN/1026/06194',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15570 and nm_memo = 'GACC/IN/1026/06093' and value = 103.14;
UPDATE tbl_debitnote_det SET value = 34.38, amount = 34.38, header4 = '18 / 1.91' WHERE id = 15570 and nm_memo = 'GACC/IN/1026/06093' and value = 103.14;

-- id 15573 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1026/06142 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,12.60,rate,12.60,'GACC/IN/1026/06194',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'6 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15573 and nm_memo = 'GACC/IN/1026/06142' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 63.00, amount = 63.00, header4 = '30 / 2.10' WHERE id = 15573 and nm_memo = 'GACC/IN/1026/06142' and value = 75.60;

-- id 15577 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1026/06093 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,73.50,rate,73.50,'GACC/IN/1026/06340',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'35 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15577 and nm_memo = 'GACC/IN/1026/06093' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 2.10, amount = 2.10, header4 = '1 / 2.10' WHERE id = 15577 and nm_memo = 'GACC/IN/1026/06093' and value = 75.60;

-- id 15580 | 48 / 2.10 | value 100.80 | amount 100.80 | GACC/IN/1026/06187 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,46.20,rate,46.20,'GACC/IN/1026/06229',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'22 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15580 and nm_memo = 'GACC/IN/1026/06187' and value = 100.80;
UPDATE tbl_debitnote_det SET value = 54.60, amount = 54.60, header4 = '26 / 2.10' WHERE id = 15580 and nm_memo = 'GACC/IN/1026/06187' and value = 100.80;

-- id 15592 | 150 / 2.10 | value 315.00 | amount 315.00 | GACC/IN/1026/06185 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,4.20,rate,4.20,'GACC/IN/1026/06187',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15592 and nm_memo = 'GACC/IN/1026/06185' and value = 315.00;
UPDATE tbl_debitnote_det SET value = 310.80, amount = 310.80, header4 = '148 / 2.10' WHERE id = 15592 and nm_memo = 'GACC/IN/1026/06185' and value = 315.00;

-- id 15593 | 96 / 2.10 | value 201.60 | amount 201.60 | GACC/IN/1026/06185 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,100.80,rate,100.80,'GACC/IN/1026/06187',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'48 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15593 and nm_memo = 'GACC/IN/1026/06185' and value = 201.60;
UPDATE tbl_debitnote_det SET value = 100.80, amount = 100.80, header4 = '48 / 2.10' WHERE id = 15593 and nm_memo = 'GACC/IN/1026/06185' and value = 201.60;

-- id 15598 | 262 / 2.10 | value 550.20 | amount 550.20 | GACC/IN/1026/06168 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,218.40,rate,218.40,'GACC/IN/1026/06194',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'104 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15598 and nm_memo = 'GACC/IN/1026/06168' and value = 550.20;
UPDATE tbl_debitnote_det SET value = 331.80, amount = 331.80, header4 = '158 / 2.10' WHERE id = 15598 and nm_memo = 'GACC/IN/1026/06168' and value = 550.20;

-- id 15603 | 72 / 2.10 | value 151.20 | amount 151.20 | GACC/IN/1026/06093 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,33.60,rate,33.60,'GACC/IN/1026/06142',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'16 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15603 and nm_memo = 'GACC/IN/1026/06093' and value = 151.20;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,75.60,rate,75.60,'GACC/IN/1026/06219',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15603 and nm_memo = 'GACC/IN/1026/06093' and value = 151.20;
UPDATE tbl_debitnote_det SET value = 42.00, amount = 42.00, header4 = '20 / 2.10' WHERE id = 15603 and nm_memo = 'GACC/IN/1026/06093' and value = 151.20;

-- id 15605 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1026/06142 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,67.20,rate,67.20,'GACC/IN/1026/06219',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'32 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15605 and nm_memo = 'GACC/IN/1026/06142' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 8.40, amount = 8.40, header4 = '4 / 2.10' WHERE id = 15605 and nm_memo = 'GACC/IN/1026/06142' and value = 75.60;

-- id 15624 | 243 / 2.10 | value 510.30 | amount 510.30 | GACC/IN/1026/06255 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,128.10,rate,128.10,'GACC/IN/1026/06309',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'61 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15624 and nm_memo = 'GACC/IN/1026/06255' and value = 510.30;
UPDATE tbl_debitnote_det SET value = 382.20, amount = 382.20, header4 = '182 / 2.10' WHERE id = 15624 and nm_memo = 'GACC/IN/1026/06255' and value = 510.30;

-- ---------- DN/NAG/1026/0956 ----------
-- id 15660 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1026/06517 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,33.60,rate,33.60,'GACC/IN/1026/06553',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'16 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15660 and nm_memo = 'GACC/IN/1026/06517' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 42.00, amount = 42.00, header4 = '20 / 2.10' WHERE id = 15660 and nm_memo = 'GACC/IN/1026/06517' and value = 75.60;

-- ---------- DN/NAG/1126/0975 ----------
-- id 15885 | 1200 / 0.74 | value 888.00 | amount 888.00 | GACC/IN/1026/06586 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,676.36,rate,676.36,'GACC/IN/1026/06595',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'914 / 0.74',header5
 FROM tbl_debitnote_det WHERE id = 15885 and nm_memo = 'GACC/IN/1026/06586' and value = 888.00;
UPDATE tbl_debitnote_det SET value = 211.64, amount = 211.64, header4 = '286 / 0.74' WHERE id = 15885 and nm_memo = 'GACC/IN/1026/06586' and value = 888.00;

-- id 15898 | 1030 / 0.699 | value 719.97 | amount 719.97 | GACC/IN/1026/06523 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,244.65,rate,244.65,'GACC/IN/1026/06568',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'350 / 0.699',header5
 FROM tbl_debitnote_det WHERE id = 15898 and nm_memo = 'GACC/IN/1026/06523' and value = 719.97;
UPDATE tbl_debitnote_det SET value = 475.32, amount = 475.32, header4 = '680 / 0.699' WHERE id = 15898 and nm_memo = 'GACC/IN/1026/06523' and value = 719.97;

-- ---------- DN/NAG/1126/0976 ----------
-- id 15935 | 20 / 0.741 | value 14.82 | amount 14.82 | GACC/IN/1026/06458 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,3.71,rate,3.71,'GACC/IN/1026/06562',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'5 / 0.741',header5
 FROM tbl_debitnote_det WHERE id = 15935 and nm_memo = 'GACC/IN/1026/06458' and value = 14.82;
UPDATE tbl_debitnote_det SET value = 11.11, amount = 11.11, header4 = '15 / 0.741' WHERE id = 15935 and nm_memo = 'GACC/IN/1026/06458' and value = 14.82;

-- ---------- DN/NAG/1126/1037 ----------
-- id 16569 | 2315 / 0.534 | value 1236.21 | amount 1236.21 | GACC/IN/1126/07125 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,561.23,rate,561.23,'GACC/IN/1126/07246',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1051 / 0.534',header5
 FROM tbl_debitnote_det WHERE id = 16569 and nm_memo = 'GACC/IN/1126/07125' and value = 1236.21;
UPDATE tbl_debitnote_det SET value = 674.98, amount = 674.98, header4 = '1264 / 0.534' WHERE id = 16569 and nm_memo = 'GACC/IN/1126/07125' and value = 1236.21;

-- ---------- DN/NAG/1126/1038 ----------
-- id 16615 | 830 / 0.740 | value 614.20 | amount 614.20 | GACC/IN/1126/07167 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,357.42,rate,357.42,'GACC/IN/1126/07190',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'483 / 0.740',header5
 FROM tbl_debitnote_det WHERE id = 16615 and nm_memo = 'GACC/IN/1126/07167' and value = 614.20;
UPDATE tbl_debitnote_det SET value = 256.78, amount = 256.78, header4 = '347 / 0.740' WHERE id = 16615 and nm_memo = 'GACC/IN/1126/07167' and value = 614.20;

-- ---------- DN/NAK/1126/0780 ----------
-- id 17145 | 2 / 3559200 | value 7118400.00 | amount 390.63 | GEN/IN/1126/03494 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,3559200.00,rate,195.32,'GEN/IN/1126/03495',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1 / 3559200',header5
 FROM tbl_debitnote_det WHERE id = 17145 and nm_memo = 'GEN/IN/1126/03494' and value = 7118400.00;
UPDATE tbl_debitnote_det SET value = 3559200.00, amount = 195.31, header4 = '1 / 3559200' WHERE id = 17145 and nm_memo = 'GEN/IN/1126/03494' and value = 7118400.00;

COMMIT;

-- ============================================================================
-- PEMERIKSAAN 1 - INI YANG UTAMA. Nilai tiap BPB harus sama dengan nilai di
-- requestnya. Query ini harus TIDAK menghasilkan baris apa pun.
-- ============================================================================
SELECT q.no_dn, q.no_bpb, q.req_val AS seharusnya, COALESCE(d.dn_val,0) AS di_dn,
       ROUND(COALESCE(d.dn_val,0) - q.req_val, 2) AS selisih
  FROM (SELECT h.no_dn, r.no_bpb, ROUND(SUM(r.qty*r.price),2) req_val
          FROM req_dn_h h JOIN req_dn r ON r.no_req = h.no_req
         WHERE h.no_dn IN ('DN/NAG/1026/0909','DN/NAG/1026/0920','DN/NAG/1026/0946','DN/NAG/1026/0956','DN/NAG/1126/0975','DN/NAG/1126/0976','DN/NAG/1126/1037','DN/NAG/1126/1038','DN/NAK/1126/0780')
           AND h.cancel_by IS NULL AND r.no_bpb <> ''
         GROUP BY h.no_dn, r.no_bpb) q
  LEFT JOIN (SELECT no_dn, nm_memo, ROUND(SUM(value),2) dn_val
               FROM tbl_debitnote_det
              WHERE nm_memo <> '' AND id_memo_det = '' GROUP BY no_dn, nm_memo) d
         ON d.no_dn = q.no_dn AND d.nm_memo = q.no_bpb
 WHERE ABS(COALESCE(d.dn_val,0) - q.req_val) > 0.05;

-- ============================================================================
-- PEMERIKSAAN 2 - total tiap DN TIDAK BOLEH bergeser.
-- ============================================================================
SELECT no_dn, ROUND(SUM(value),2) total_value, ROUND(SUM(amount),2) total_amount,
       COUNT(*) baris, COUNT(DISTINCT nm_memo) bpb_terpakai
  FROM tbl_debitnote_det
 WHERE no_dn IN ('DN/NAG/1026/0909','DN/NAG/1026/0920','DN/NAG/1026/0946','DN/NAG/1026/0956','DN/NAG/1126/0975','DN/NAG/1126/0976','DN/NAG/1126/1037','DN/NAG/1126/1038','DN/NAK/1126/0780')
   AND id_memo_det = '' AND nm_memo <> ''
 GROUP BY no_dn ORDER BY no_dn;
-- Harus sama persis dengan daftar ini:
--   no_dn            | total_value | total_amount | baris | bpb_terpakai
--   DN/NAG/1026/0909 |     7884.70 |      7884.70 |    14 | 5
--   DN/NAG/1026/0920 |  2219500.00 |       125.30 |    50 | 3
--   DN/NAG/1026/0946 |    19353.03 |     19353.03 |   150 | 24
--   DN/NAG/1026/0956 |      902.54 |       902.54 |    12 | 7
--   DN/NAG/1126/0975 |     7564.34 |      7564.34 |    19 | 5
--   DN/NAG/1126/0976 |     2304.39 |      2304.39 |    41 | 5
--   DN/NAG/1126/1037 |     6520.35 |      6520.35 |    50 | 6
--   DN/NAG/1126/1038 |     4645.21 |      4645.22 |    16 | 4
--   DN/NAK/1126/0780 | 14236800.00 |       781.25 |     4 | 3

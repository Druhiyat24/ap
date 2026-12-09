-- Pecah baris Debit Note yang lebur (1 baris = beberapa BPB) jadi 1 baris per BPB.
-- LANJUTAN db_inject_LIVE_20261207_pecah_dn_per_bpb.sql - 4 DN yang terlewat di sana,
-- karena harga di req_dn dibulatkan (0,11 / 0,13) sedangkan di BPB & DN aslinya
-- 0,108 / 0,133 - pencocokan lewat harga req_dn tidak kena.
--
-- Akibat barisnya lebur, Deduction (ALK) di Other Receivable Report (1.34.05)
-- jatuh ke BPB yang salah: sebagian BPB ter-potong melebihi nilainya (Ending
-- minus), sebagian lain kurang (Ending plus). Total per DN sudah benar.
--
-- DN yang dibetulkan (diperiksa ke produksi 8 Des 2026):
--   DN/NAG/0926/0762   7 BPB melenceng, total 1.134,58 USD
--   DN/NAG/0926/0763   7 BPB melenceng, total   610,44 USD
--   DN/NAG/0926/0764   2 BPB melenceng, total    19,10 USD
--   DN/NAG/0926/0775   2 BPB melenceng, total   110,69 USD
-- 14 baris item dibetulkan, 26 baris tbl_debitnote_det di-UPDATE + 17 baris baru.
--
-- Target tiap BPB = NILAI BPB ITU SENDIRI ((qty - qty_reject) x price).
-- Sah karena keempat DN menagih tepat 100% nilai BPB-nya - diperiksa:
-- jumlah nilai BPB per DN = req_dn_h.total_amount, selisih 0,0000.
--
-- Keempatnya hanya punya SATU alokasi, 0001/ALK/NAG/1126 tgl 3 Nov 2026, jadi
-- saldo akhir Oktober tidak berubah sama sekali.
--
-- Nilai & jumlah per DN TETAP; yang berpindah cuma nm_memo (BPB) tiap baris.
-- Aman dijalankan ulang: tiap INSERT & UPDATE dijaga nm_memo + value asli
-- barisnya, dan INSERT selalu dijalankan SEBELUM UPDATE baris yang sama.
--
-- Dijalankan di: [ ] lokal   [ ] produksi (signalbit_erp @ 10.10.5.12)

CREATE TABLE IF NOT EXISTS tbl_debitnote_det_bak_20261208 AS
 SELECT * FROM tbl_debitnote_det WHERE id IN (13354,13355,13358,13359,13362,13363,13406,13407,13408,13426,13433,13434,13438,13468,13469,13480,13487,13488,13537,13644,13645,13646,13647,13648,13649,13650);

START TRANSACTION;

-- DN/NAG/0926/0762 | ACCESORIES SEWING THREAD ASTRA 22XTC TEXT 27
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,114.60,rate,114.60,'GACC/IN/0826/04853',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'60 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13354 AND nm_memo = 'GACC/IN/0826/04815' AND value = 290.32;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,171.90,rate,171.90,'GACC/IN/0826/04862',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'90 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13354 AND nm_memo = 'GACC/IN/0826/04815' AND value = 290.32;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04815', value = 3.82, amount = 3.82, header4 = '2 / 1.91'
 WHERE id = 13354 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/04815' AND value = 290.32;

-- DN/NAG/0926/0762 | ACCESORIES SEWING THREAD ASTRA 22YTB TEXT 27
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,3.82,rate,3.82,'GACC/IN/0826/04862',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13355 AND nm_memo = 'GACC/IN/0826/04815' AND value = 80.22;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04815', value = 76.40, amount = 76.40, header4 = '40 / 1.91'
 WHERE id = 13355 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/04815' AND value = 80.22;

-- DN/NAG/0926/0762 | ACCESORIES SEWING THREAD ASTRA 36ZTC TEXT 27
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04815', value = 57.30, amount = 57.30, header4 = '30 / 1.91'
 WHERE id = 13358 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/04903' AND value = 57.30;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,122.24,rate,122.24,'GACC/IN/0826/04903',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'64 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13359 AND nm_memo = 'GACC/IN/0826/04815' AND value = 124.15;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04815', value = 1.91, amount = 1.91, header4 = '1 / 1.91'
 WHERE id = 13359 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/04815' AND value = 124.15;

-- DN/NAG/0926/0762 | ACCESORIES SEWING THREAD ASTRA 43JTB TEXT 27
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,82.13,rate,82.13,'GACC/IN/0826/05055',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'43 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13362 AND nm_memo = 'GACC/IN/0826/04815' AND value = 114.60;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04815', value = 32.47, amount = 32.47, header4 = '17 / 1.91'
 WHERE id = 13362 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/04815' AND value = 114.60;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/05055', value = 97.41, amount = 97.41, header4 = '51 / 1.91'
 WHERE id = 13363 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/05055' AND value = 97.41;

-- DN/NAG/0926/0762 | ACCESORIES SEWING THREAD SEAMSOFT C2712 TEXT 24
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,187.20,rate,187.20,'GACC/IN/0826/04943',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 5.2',header5
   FROM tbl_debitnote_det WHERE id = 13406 AND nm_memo = 'GACC/IN/0826/04803' AND value = 296.40;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04803', value = 109.20, amount = 109.20, header4 = '21 / 5.2'
 WHERE id = 13406 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/04803' AND value = 296.40;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04943', value = 119.60, amount = 119.60, header4 = '23 / 5.2'
 WHERE id = 13407 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/04943' AND value = 119.60;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04943', value = 31.20, amount = 31.20, header4 = '6 / 5.2'
 WHERE id = 13408 AND no_dn = 'DN/NAG/0926/0762' AND nm_memo = 'GACC/IN/0826/04943' AND value = 31.20;

-- DN/NAG/0926/0763 | ACCESORIES SEWING THREAD ASTRA 246TJ TEXT 27
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,45.84,rate,45.84,'GACC/IN/0826/04808',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'24 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13426 AND nm_memo = 'GACC/IN/0826/04735' AND value = 68.76;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04735', value = 22.92, amount = 22.92, header4 = '12 / 1.91'
 WHERE id = 13426 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04735' AND value = 68.76;

-- DN/NAG/0926/0763 | ACCESORIES SEWING THREAD ASTRA 43JTB TEXT 27
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,47.75,rate,47.75,'GACC/IN/0826/04808',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'25 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13433 AND nm_memo = 'GACC/IN/0826/04735' AND value = 68.76;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04735', value = 21.01, amount = 21.01, header4 = '11 / 1.91'
 WHERE id = 13433 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04735' AND value = 68.76;

-- DN/NAG/0926/0763 | ACCESORIES SEWING THREAD ASTRA 45QTB TEXT 27
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,45.84,rate,45.84,'GACC/IN/0826/04812',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'24 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13434 AND nm_memo = 'GACC/IN/0826/04735' AND value = 68.76;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04735', value = 22.92, amount = 22.92, header4 = '12 / 1.91'
 WHERE id = 13434 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04735' AND value = 68.76;

-- DN/NAG/0926/0763 | ACCESORIES SEWING THREAD ASTRA 90DTB TEXT 27
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,66.85,rate,66.85,'GACC/IN/0826/04808',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'35 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13438 AND nm_memo = 'GACC/IN/0826/04735' AND value = 68.76;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04735', value = 1.91, amount = 1.91, header4 = '1 / 1.91'
 WHERE id = 13438 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04735' AND value = 68.76;

-- DN/NAG/0926/0763 | ACCESORIES SEWING THREAD EPIC C2712 TEXT 24
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04732', value = 21.48, amount = 21.48, header4 = '6 / 3.58'
 WHERE id = 13468 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04732' AND value = 21.48;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,10.74,rate,10.74,'GACC/IN/0826/04827',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'3 / 3.58',header5
   FROM tbl_debitnote_det WHERE id = 13469 AND nm_memo = 'GACC/IN/0826/04732' AND value = 21.48;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04732', value = 10.74, amount = 10.74, header4 = '3 / 3.58'
 WHERE id = 13469 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04732' AND value = 21.48;

-- DN/NAG/0926/0763 | ACCESORIES SEWING THREAD GRAMAX 43JTB TEXT 18
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,71.40,rate,71.40,'GACC/IN/0826/04880',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'34 / 2.1',header5
   FROM tbl_debitnote_det WHERE id = 13480 AND nm_memo = 'GACC/IN/0826/04735' AND value = 79.80;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04735', value = 8.40, amount = 8.40, header4 = '4 / 2.1'
 WHERE id = 13480 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04735' AND value = 79.80;

-- DN/NAG/0926/0763 | ACCESORIES SEWING THREAD GRAMAX C1750 TEXT 18
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,37.80,rate,37.80,'GACC/IN/0826/04735',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'18 / 2.1',header5
   FROM tbl_debitnote_det WHERE id = 13487 AND nm_memo = 'GACC/IN/0826/04802' AND value = 168.00;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,121.80,rate,121.80,'GACC/IN/0826/04802',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'58 / 2.1',header5
   FROM tbl_debitnote_det WHERE id = 13487 AND nm_memo = 'GACC/IN/0826/04802' AND value = 168.00;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04732', value = 8.40, amount = 8.40, header4 = '4 / 2.1'
 WHERE id = 13487 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04802' AND value = 168.00;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04802', value = 63.00, amount = 63.00, header4 = '30 / 2.1'
 WHERE id = 13488 AND no_dn = 'DN/NAG/0926/0763' AND nm_memo = 'GACC/IN/0826/04732' AND value = 63.00;

-- DN/NAG/0926/0764 | ACCESORIES SEWING THREAD ASTRA PM88H TEXT 27
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,19.10,rate,19.10,'GACC/IN/0926/05209',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'10 / 1.91',header5
   FROM tbl_debitnote_det WHERE id = 13537 AND nm_memo = 'GACC/IN/0826/04978' AND value = 68.76;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04978', value = 49.66, amount = 49.66, header4 = '26 / 1.91'
 WHERE id = 13537 AND no_dn = 'DN/NAG/0926/0764' AND nm_memo = 'GACC/IN/0826/04978' AND value = 68.76;

-- DN/NAG/0926/0775 | ACCESORIES SEWING WEB ELASTIC 1 3/4
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04792', value = 37.69, amount = 37.69, header4 = '348.98 / 0.108'
 WHERE id = 13644 AND no_dn = 'DN/NAG/0926/0775' AND nm_memo = 'GACC/IN/0826/04792' AND value = 37.69;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04792', value = 75.82, amount = 75.82, header4 = '702.04 / 0.108'
 WHERE id = 13645 AND no_dn = 'DN/NAG/0926/0775' AND nm_memo = 'GACC/IN/0826/04792' AND value = 75.82;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,59.72,rate,59.72,'GACC/IN/0826/04917',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'552.96 / 0.108',header5
   FROM tbl_debitnote_det WHERE id = 13646 AND nm_memo = 'GACC/IN/0826/04917' AND value = 170.42;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04792', value = 110.70, amount = 110.70, header4 = '1025 / 0.108'
 WHERE id = 13646 AND no_dn = 'DN/NAG/0926/0775' AND nm_memo = 'GACC/IN/0826/04917' AND value = 170.42;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04917', value = 63.17, amount = 63.17, header4 = '584.91 / 0.108'
 WHERE id = 13647 AND no_dn = 'DN/NAG/0926/0775' AND nm_memo = 'GACC/IN/0826/04917' AND value = 63.17;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04917', value = 63.17, amount = 63.17, header4 = '584.91 / 0.108'
 WHERE id = 13648 AND no_dn = 'DN/NAG/0926/0775' AND nm_memo = 'GACC/IN/0826/04917' AND value = 63.17;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,126.34,rate,126.34,'GACC/IN/0826/04917',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'949.92 / 0.133',header5
   FROM tbl_debitnote_det WHERE id = 13649 AND nm_memo = 'GACC/IN/0826/04917' AND value = 256.07;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04917', value = 129.73, amount = 129.73, header4 = '1201.2 / 0.108'
 WHERE id = 13649 AND no_dn = 'DN/NAG/0926/0775' AND nm_memo = 'GACC/IN/0826/04917' AND value = 256.07;
UPDATE tbl_debitnote_det SET nm_memo = 'GACC/IN/0826/04917', value = 73.15, amount = 73.15, header4 = '550 / 0.133'
 WHERE id = 13650 AND no_dn = 'DN/NAG/0926/0775' AND nm_memo = 'GACC/IN/0826/04917' AND value = 73.15;

-- 14 item dibetulkan, 26 baris DET di-UPDATE

COMMIT;

-- PEMERIKSAAN - tiap BPB harus sama persis dgn nilai BPB-nya (selisih 0).
SELECT d.no_dn, d.nm_memo AS bpb,
       ROUND(d.dn_usd, 4)  AS dn_usd,
       ROUND(b.bpb_usd, 4) AS bpb_usd,
       ROUND(d.dn_usd - b.bpb_usd, 4) AS selisih
  FROM (SELECT no_dn, nm_memo, SUM(value) dn_usd FROM tbl_debitnote_det
         WHERE no_dn IN ('DN/NAG/0926/0762','DN/NAG/0926/0763','DN/NAG/0926/0764','DN/NAG/0926/0775')
           AND nm_memo <> '' AND id_memo_det = '' GROUP BY no_dn, nm_memo) d
  LEFT JOIN (SELECT bpbno_int, ROUND(SUM((qty - COALESCE(qty_reject,0)) * price),4) bpb_usd
               FROM bpb GROUP BY bpbno_int) b ON b.bpbno_int = d.nm_memo
 WHERE ROUND(d.dn_usd - COALESCE(b.bpb_usd,0), 2) <> 0
 ORDER BY d.no_dn, d.nm_memo;

-- PEMERIKSAAN - total tiap DN tidak boleh bergeser.
SELECT no_dn, ROUND(SUM(value),2) total_value, ROUND(SUM(amount),2) total_amount, COUNT(*) baris
  FROM tbl_debitnote_det
 WHERE no_dn IN ('DN/NAG/0926/0762','DN/NAG/0926/0763','DN/NAG/0926/0764','DN/NAG/0926/0775')
   AND id_memo_det = ''
 GROUP BY no_dn;
-- Harus: 0762 = 6.378,93 | 0763 = 9.279,93 | 0764 = 1.150,81 | 0775 = 739,49

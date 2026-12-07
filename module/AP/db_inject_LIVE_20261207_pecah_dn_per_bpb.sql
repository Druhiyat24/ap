-- Pecah baris Debit Note yang lebur (1 baris = beberapa BPB) jadi 1 baris per BPB.
-- Supaya alokasi DN di Other Receivable Report (1.34.05) terbagi ke tiap BPB.
-- Hanya DN yang alokasinya di NOVEMBER 2026 dan tidak punya alokasi sebelum November,
-- jadi saldo akhir Oktober tidak berubah. Jumlah value & amount per DN tetap sama.
-- Dibuat 2026-12-07 09:15 dari data produksi. DN: 9, baris dipecah: 60.
-- Aman dijalankan ulang: tiap perintah dijaga nm_memo & value asli barisnya.

CREATE TABLE IF NOT EXISTS tbl_debitnote_det_bak_20261207 AS
 SELECT * FROM tbl_debitnote_det WHERE id IN (13675,13681,13942,13943,13945,14054,14058,14059,14061,14063,14066,14069,14070,14075,14076,14077,14079,14091,14094,14095,14097,14098,14101,14134,14137,14138,14139,14140,14144,14146,14152,14156,14161,14163,14167,14169,14170,14192,14209,14211,14221,14359,14368,14371,14375,14377,14386,14387,14445,14447,14448,14450,14452,14453,14455,14464,14465,14478,14484,15675);

START TRANSACTION;

-- DN/NAG/0926/0780 | id 13675 | ACCESORIES SEWING THREAD ASTRA ECOVERDE EV65110 TEX 27 C7932 | value 72.58 | USD 72.58 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,43.93,rate,43.93,'GACC/IN/0826/04753',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'23 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 13675 and nm_memo = 'GACC/IN/0826/04693' and value = 72.58;
UPDATE tbl_debitnote_det SET value = 28.65, amount = 28.65, header4 = '15 / 1.91' WHERE id = 13675 and nm_memo = 'GACC/IN/0826/04693' and value = 72.58;

-- DN/NAG/0926/0780 | id 13681 | ACCESORIES SEWING THREAD ASTRA ECOVERDE EV65110 TEX 27 C9700 | value 72.58 | USD 72.58 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,28.65,rate,28.65,'GACC/IN/0826/04733',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'15 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 13681 and nm_memo = 'GACC/IN/0826/04693' and value = 72.58;
UPDATE tbl_debitnote_det SET value = 43.93, amount = 43.93, header4 = '23 / 1.91' WHERE id = 13681 and nm_memo = 'GACC/IN/0826/04693' and value = 72.58;

-- DN/NAG/0926/0802 | id 13942 | ACCESORIES SEWING THREAD ASTRA 04HTK TEXT 27 | value 565.36 | USD 565.36 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,85.95,rate,85.95,'GACC/IN/0926/05170',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'45 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 13942 and nm_memo = 'GACC/IN/0926/05167' and value = 565.36;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,307.51,rate,307.51,'GACC/IN/0926/05172',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'161 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 13942 and nm_memo = 'GACC/IN/0926/05167' and value = 565.36;
UPDATE tbl_debitnote_det SET value = 171.9, amount = 171.9, header4 = '90 / 1.91' WHERE id = 13942 and nm_memo = 'GACC/IN/0926/05167' and value = 565.36;

-- DN/NAG/0926/0802 | id 13943 | ACCESORIES SEWING THREAD ASTRA 13FTL TEXT 27 | value 116.51 | USD 116.51 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,87.86,rate,87.86,'GACC/IN/0926/05145',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'46 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 13943 and nm_memo = 'GACC/IN/0826/05056' and value = 116.51;
UPDATE tbl_debitnote_det SET value = 28.65, amount = 28.65, header4 = '15 / 1.91' WHERE id = 13943 and nm_memo = 'GACC/IN/0826/05056' and value = 116.51;

-- DN/NAG/0926/0802 | id 13945 | ACCESORIES SEWING THREAD ASTRA 13FTL TEXT 27 | value 28.65 | USD 28.65 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,26.74,rate,26.74,'GACC/IN/0926/05145',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'14 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 13945 and nm_memo = 'GACC/IN/0826/05056' and value = 28.65;
UPDATE tbl_debitnote_det SET value = 1.91, amount = 1.91, header4 = '1 / 1.91' WHERE id = 13945 and nm_memo = 'GACC/IN/0826/05056' and value = 28.65;

-- DN/NAG/0926/0803 | id 14054 | ACCESORIES SEWING THREAD ASTRA 04HTK TEXT 27 | value 259.76 | USD 259.76 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,238.75,rate,238.75,'GACC/IN/0926/05169',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'125 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14054 and nm_memo = 'GACC/IN/0826/05059' and value = 259.76;
UPDATE tbl_debitnote_det SET value = 21.01, amount = 21.01, header4 = '11 / 1.91' WHERE id = 14054 and nm_memo = 'GACC/IN/0826/05059' and value = 259.76;

-- DN/NAG/0926/0803 | id 14058 | ACCESORIES SEWING THREAD ASTRA 22YTB TEXT 27 | value 404.92 | USD 404.92 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,328.52,rate,328.52,'GACC/IN/0926/05142',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'172 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14058 and nm_memo = 'GACC/IN/0826/05058' and value = 404.92;
UPDATE tbl_debitnote_det SET value = 76.4, amount = 76.4, header4 = '40 / 1.91' WHERE id = 14058 and nm_memo = 'GACC/IN/0826/05058' and value = 404.92;

-- DN/NAG/0926/0803 | id 14059 | ACCESORIES SEWING THREAD ASTRA 246TJ TEXT 27 | value 91.68 | USD 91.68 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,76.4,rate,76.4,'GACC/IN/0926/05128',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'40 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14059 and nm_memo = 'GACC/IN/0826/05059' and value = 91.68;
UPDATE tbl_debitnote_det SET value = 15.28, amount = 15.28, header4 = '8 / 1.91' WHERE id = 14059 and nm_memo = 'GACC/IN/0826/05059' and value = 91.68;

-- DN/NAG/0926/0803 | id 14061 | ACCESORIES SEWING THREAD ASTRA 43JTB TEXT 27 | value 80.22 | USD 80.22 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,70.67,rate,70.67,'GACC/IN/0926/05128',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'37 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14061 and nm_memo = 'GACC/IN/0826/05059' and value = 80.22;
UPDATE tbl_debitnote_det SET value = 9.55, amount = 9.55, header4 = '5 / 1.91' WHERE id = 14061 and nm_memo = 'GACC/IN/0826/05059' and value = 80.22;

-- DN/NAG/0926/0803 | id 14063 | ACCESORIES SEWING THREAD ASTRA 45QTB TEXT 27 | value 177.63 | USD 177.63 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,80.22,rate,80.22,'GACC/IN/0926/05142',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'42 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14063 and nm_memo = 'GACC/IN/0826/05059' and value = 177.63;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,40.11,rate,40.11,'GACC/IN/0926/05418',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'21 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14063 and nm_memo = 'GACC/IN/0826/05059' and value = 177.63;
UPDATE tbl_debitnote_det SET value = 57.3, amount = 57.3, header4 = '30 / 1.91' WHERE id = 14063 and nm_memo = 'GACC/IN/0826/05059' and value = 177.63;

-- DN/NAG/0926/0803 | id 14066 | ACCESORIES SEWING THREAD ASTRA 92KTB TEXT 27 | value 116.51 | USD 116.51 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,99.32,rate,99.32,'GACC/IN/0926/05128',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'52 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14066 and nm_memo = 'GACC/IN/0826/05059' and value = 116.51;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,5.73,rate,5.73,'GACC/IN/0926/05543',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'3 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14066 and nm_memo = 'GACC/IN/0826/05059' and value = 116.51;
UPDATE tbl_debitnote_det SET value = 11.46, amount = 11.46, header4 = '6 / 1.91' WHERE id = 14066 and nm_memo = 'GACC/IN/0826/05059' and value = 116.51;

-- DN/NAG/0926/0803 | id 14069 | ACCESORIES SEWING THREAD ASTRA C7930 TEXT 27 | value 309.42 | USD 309.42 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,51.57,rate,51.57,'GACC/IN/0926/05335',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'27 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14069 and nm_memo = 'GACC/IN/0826/05059' and value = 309.42;
UPDATE tbl_debitnote_det SET value = 257.85, amount = 257.85, header4 = '135 / 1.91' WHERE id = 14069 and nm_memo = 'GACC/IN/0826/05059' and value = 309.42;

-- DN/NAG/0926/0803 | id 14070 | ACCESORIES SEWING THREAD ASTRA C7940 TEXT 27 | value 22.92 | USD 22.92 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,5.73,rate,5.73,'GACC/IN/0926/05128',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'3 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14070 and nm_memo = 'GACC/IN/0826/05059' and value = 22.92;
UPDATE tbl_debitnote_det SET value = 17.19, amount = 17.19, header4 = '9 / 1.91' WHERE id = 14070 and nm_memo = 'GACC/IN/0826/05059' and value = 22.92;

-- DN/NAG/0926/0803 | id 14075 | ACCESORIES SEWING THREAD ASTRA PM86B TEXT 27 | value 158.53 | USD 158.53 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,5.73,rate,5.73,'GACC/IN/0926/05488',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'3 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14075 and nm_memo = 'GACC/IN/0926/05426' and value = 158.53;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,59.21,rate,59.21,'GACC/IN/0926/05494',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'31 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14075 and nm_memo = 'GACC/IN/0926/05426' and value = 158.53;
UPDATE tbl_debitnote_det SET value = 93.59, amount = 93.59, header4 = '49 / 1.91' WHERE id = 14075 and nm_memo = 'GACC/IN/0926/05426' and value = 158.53;

-- DN/NAG/0926/0803 | id 14076 | ACCESORIES SEWING THREAD ASTRA PM88H TEXT 27 | value 103.14 | USD 103.14 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,80.22,rate,80.22,'GACC/IN/0926/05233',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'42 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14076 and nm_memo = 'GACC/IN/0926/05223' and value = 103.14;
UPDATE tbl_debitnote_det SET value = 22.92, amount = 22.92, header4 = '12 / 1.91' WHERE id = 14076 and nm_memo = 'GACC/IN/0926/05223' and value = 103.14;

-- DN/NAG/0926/0803 | id 14077 | ACCESORIES SEWING THREAD ASTRA QG113 TEXT 27 | value 187.18 | USD 187.18 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,84.04,rate,84.04,'GACC/IN/0926/05142',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'44 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14077 and nm_memo = 'GACC/IN/0926/05122' and value = 187.18;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,87.86,rate,87.86,'GACC/IN/0926/05168',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'46 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14077 and nm_memo = 'GACC/IN/0926/05122' and value = 187.18;
UPDATE tbl_debitnote_det SET value = 15.28, amount = 15.28, header4 = '8 / 1.91' WHERE id = 14077 and nm_memo = 'GACC/IN/0926/05122' and value = 187.18;

-- DN/NAG/0926/0803 | id 14079 | ACCESORIES SEWING THREAD GRAMAX 04HTK TEXT 18 | value 525.00 | USD 525.00 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,426.3,rate,426.3,'GACC/IN/0926/05329',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'203 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14079 and nm_memo = 'GACC/IN/0826/05059' and value = 525.00;
UPDATE tbl_debitnote_det SET value = 98.7, amount = 98.7, header4 = '47 / 2.10' WHERE id = 14079 and nm_memo = 'GACC/IN/0826/05059' and value = 525.00;

-- DN/NAG/0926/0803 | id 14091 | ACCESORIES SEWING THREAD GRAMAX C1750 TEXT 18 | value 462.00 | USD 462.00 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,329.7,rate,329.7,'GACC/IN/0926/05392',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'157 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14091 and nm_memo = 'GACC/IN/0826/05059' and value = 462.00;
UPDATE tbl_debitnote_det SET value = 132.3, amount = 132.3, header4 = '63 / 2.10' WHERE id = 14091 and nm_memo = 'GACC/IN/0826/05059' and value = 462.00;

-- DN/NAG/0926/0803 | id 14094 | ACCESORIES SEWING THREAD GRAMAX C7940 TEXT 18 | value 25.20 | USD 25.20 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,2.1,rate,2.1,'GACC/IN/0926/05569',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14094 and nm_memo = 'GACC/IN/0826/05059' and value = 25.20;
UPDATE tbl_debitnote_det SET value = 23.1, amount = 23.1, header4 = '11 / 2.10' WHERE id = 14094 and nm_memo = 'GACC/IN/0826/05059' and value = 25.20;

-- DN/NAG/0926/0803 | id 14095 | ACCESORIES SEWING THREAD GRAMAX C9675 TEXT 18 | value 403.20 | USD 403.20 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,235.2,rate,235.2,'GACC/IN/0926/05234',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'112 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14095 and nm_memo = 'GACC/IN/0926/05171' and value = 403.20;
UPDATE tbl_debitnote_det SET value = 168, amount = 168, header4 = '80 / 2.10' WHERE id = 14095 and nm_memo = 'GACC/IN/0926/05171' and value = 403.20;

-- DN/NAG/0926/0803 | id 14097 | ACCESORIES SEWING THREAD GRAMAX C9967 TEXT 18 | value 126.00 | USD 126.00 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,25.2,rate,25.2,'GACC/IN/0926/05142',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'12 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14097 and nm_memo = 'GACC/IN/0826/05058' and value = 126.00;
UPDATE tbl_debitnote_det SET value = 100.8, amount = 100.8, header4 = '48 / 2.10' WHERE id = 14097 and nm_memo = 'GACC/IN/0826/05058' and value = 126.00;

-- DN/NAG/0926/0803 | id 14098 | ACCESORIES SEWING THREAD GRAMAX MJ307 TEXT 18 | value 476.70 | USD 476.70 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,189,rate,189,'GACC/IN/0926/05233',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'90 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14098 and nm_memo = 'GACC/IN/0926/05223' and value = 476.70;
UPDATE tbl_debitnote_det SET value = 287.7, amount = 287.7, header4 = '137 / 2.10' WHERE id = 14098 and nm_memo = 'GACC/IN/0926/05223' and value = 476.70;

-- DN/NAG/0926/0803 | id 14101 | ACCESORIES SEWING THREAD GRAMAX QG113 TEXT 18 | value 361.20 | USD 361.20 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,193.2,rate,193.2,'GACC/IN/0926/05142',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'92 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14101 and nm_memo = 'GACC/IN/0926/05128' and value = 361.20;
UPDATE tbl_debitnote_det SET value = 168, amount = 168, header4 = '80 / 2.10' WHERE id = 14101 and nm_memo = 'GACC/IN/0926/05128' and value = 361.20;

-- DN/NAG/0926/0812 | id 14134 | ACCESORIES SEWING THREAD ASTRA 04HTK TEXT 27 | value 494.69 | USD 494.69 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,166.17,rate,166.17,'GACC/IN/0926/05493',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'87 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14134 and nm_memo = 'GACC/IN/0926/05244' and value = 494.69;
UPDATE tbl_debitnote_det SET value = 328.52, amount = 328.52, header4 = '172 / 1.91' WHERE id = 14134 and nm_memo = 'GACC/IN/0926/05244' and value = 494.69;

-- DN/NAG/0926/0812 | id 14137 | ACCESORIES SEWING THREAD ASTRA 22YTB TEXT 27 | value 595.92 | USD 595.92 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,565.36,rate,565.36,'GACC/IN/0926/05493',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'296 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14137 and nm_memo = 'GACC/IN/0926/05224' and value = 595.92;
UPDATE tbl_debitnote_det SET value = 30.56, amount = 30.56, header4 = '16 / 1.91' WHERE id = 14137 and nm_memo = 'GACC/IN/0926/05224' and value = 595.92;

-- DN/NAG/0926/0812 | id 14138 | ACCESORIES SEWING THREAD ASTRA 246TJ TEXT 27 | value 275.04 | USD 275.04 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,257.85,rate,257.85,'GACC/IN/0926/05286',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'135 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14138 and nm_memo = 'GACC/IN/0926/05244' and value = 275.04;
UPDATE tbl_debitnote_det SET value = 17.19, amount = 17.19, header4 = '9 / 1.91' WHERE id = 14138 and nm_memo = 'GACC/IN/0926/05244' and value = 275.04;

-- DN/NAG/0926/0812 | id 14139 | ACCESORIES SEWING THREAD ASTRA 342TF TEXT 27 | value 68.76 | USD 68.76 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,3.82,rate,3.82,'GACC/IN/0926/05244',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14139 and nm_memo = 'GACC/IN/0926/05237' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 64.94, amount = 64.94, header4 = '34 / 1.91' WHERE id = 14139 and nm_memo = 'GACC/IN/0926/05237' and value = 68.76;

-- DN/NAG/0926/0812 | id 14140 | ACCESORIES SEWING THREAD ASTRA 43JTB TEXT 27 | value 297.96 | USD 297.96 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,278.86,rate,278.86,'GACC/IN/0926/05481',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'146 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14140 and nm_memo = 'GACC/IN/0926/05244' and value = 297.96;
UPDATE tbl_debitnote_det SET value = 19.1, amount = 19.1, header4 = '10 / 1.91' WHERE id = 14140 and nm_memo = 'GACC/IN/0926/05244' and value = 297.96;

-- DN/NAG/0926/0812 | id 14144 | ACCESORIES SEWING THREAD ASTRA C1750 TEXT 27 | value 561.54 | USD 561.54 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,395.37,rate,395.37,'GACC/IN/0926/05425',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'207 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14144 and nm_memo = 'GACC/IN/0926/05244' and value = 561.54;
UPDATE tbl_debitnote_det SET value = 166.17, amount = 166.17, header4 = '87 / 1.91' WHERE id = 14144 and nm_memo = 'GACC/IN/0926/05244' and value = 561.54;

-- DN/NAG/0926/0812 | id 14146 | ACCESORIES SEWING THREAD ASTRA C7940 TEXT 27 | value 160.44 | USD 160.44 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,126.06,rate,126.06,'GACC/IN/0926/05659',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'66 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14146 and nm_memo = 'GACC/IN/0926/05244' and value = 160.44;
UPDATE tbl_debitnote_det SET value = 34.38, amount = 34.38, header4 = '18 / 1.91' WHERE id = 14146 and nm_memo = 'GACC/IN/0926/05244' and value = 160.44;

-- DN/NAG/0926/0812 | id 14152 | ACCESORIES SEWING THREAD ASTRA QG113 TEXT 27 | value 760.18 | USD 760.18 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,257.85,rate,257.85,'GACC/IN/0926/05286',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'135 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14152 and nm_memo = 'GACC/IN/0926/05244' and value = 760.18;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,494.69,rate,494.69,'GACC/IN/0926/05390',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'259 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14152 and nm_memo = 'GACC/IN/0926/05244' and value = 760.18;
UPDATE tbl_debitnote_det SET value = 7.64, amount = 7.64, header4 = '4 / 1.91' WHERE id = 14152 and nm_memo = 'GACC/IN/0926/05244' and value = 760.18;

-- DN/NAG/0926/0812 | id 14156 | ACCESORIES SEWING THREAD GRAMAX 22YTB TEXT 18 | value 873.60 | USD 873.60 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,21,rate,21,'GACC/IN/0926/05386',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'10 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14156 and nm_memo = 'GACC/IN/0926/05322' and value = 873.60;
UPDATE tbl_debitnote_det SET value = 852.6, amount = 852.6, header4 = '406 / 2.10' WHERE id = 14156 and nm_memo = 'GACC/IN/0926/05322' and value = 873.60;

-- DN/NAG/0926/0812 | id 14161 | ACCESORIES SEWING THREAD GRAMAX 92KTB TEXT 18 | value 877.80 | USD 877.80 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,37.8,rate,37.8,'GACC/IN/0926/05428',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'18 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14161 and nm_memo = 'GACC/IN/0926/05328' and value = 877.80;
UPDATE tbl_debitnote_det SET value = 840, amount = 840, header4 = '400 / 2.10' WHERE id = 14161 and nm_memo = 'GACC/IN/0926/05328' and value = 877.80;

-- DN/NAG/0926/0812 | id 14163 | ACCESORIES SEWING THREAD GRAMAX C7930 TEXT 18 | value 1115.10 | USD 1115.10 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,8.4,rate,8.4,'GACC/IN/0926/05425',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'4 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14163 and nm_memo = 'GACC/IN/0926/05328' and value = 1115.10;
UPDATE tbl_debitnote_det SET value = 1106.7, amount = 1106.7, header4 = '527 / 2.10' WHERE id = 14163 and nm_memo = 'GACC/IN/0926/05328' and value = 1115.10;

-- DN/NAG/0926/0812 | id 14167 | ACCESORIES SEWING THREAD GRAMAX C9967 TEXT 18 | value 504.00 | USD 504.00 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,405.3,rate,405.3,'GACC/IN/0926/05285',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'193 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14167 and nm_memo = 'GACC/IN/0926/05244' and value = 504.00;
UPDATE tbl_debitnote_det SET value = 98.7, amount = 98.7, header4 = '47 / 2.10' WHERE id = 14167 and nm_memo = 'GACC/IN/0926/05244' and value = 504.00;

-- DN/NAG/0926/0812 | id 14169 | ACCESORIES SEWING THREAD GRAMAX PM86B TEXT 18 | value 661.50 | USD 661.50 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,52.5,rate,52.5,'GACC/IN/0926/05747',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'25 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14169 and nm_memo = 'GACC/IN/0926/05660' and value = 661.50;
UPDATE tbl_debitnote_det SET value = 609, amount = 609, header4 = '290 / 2.10' WHERE id = 14169 and nm_memo = 'GACC/IN/0926/05660' and value = 661.50;

-- DN/NAG/0926/0812 | id 14170 | ACCESORIES SEWING THREAD GRAMAX QG113 TEXT 18 | value 1024.80 | USD 1024.80 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,16.8,rate,16.8,'GACC/IN/0926/05328',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'8 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14170 and nm_memo = 'GACC/IN/0926/05285' and value = 1024.80;
UPDATE tbl_debitnote_det SET value = 1008, amount = 1008, header4 = '480 / 2.10' WHERE id = 14170 and nm_memo = 'GACC/IN/0926/05285' and value = 1024.80;

-- DN/NAG/0926/0816 | id 14192 | ACCESORIES SEWING THREAD ASTRA 22YTB TEXT 27 | value 91.68 | USD 91.68 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,84.04,rate,84.04,'GACC/IN/0926/05497',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'44 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14192 and nm_memo = 'GACC/IN/0926/05489' and value = 91.68;
UPDATE tbl_debitnote_det SET value = 7.64, amount = 7.64, header4 = '4 / 1.91' WHERE id = 14192 and nm_memo = 'GACC/IN/0926/05489' and value = 91.68;

-- DN/NAG/0926/0816 | id 14209 | ACCESORIES SEWING THREAD ASTRA QG113 TEXT 27 | value 103.14 | USD 103.14 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,87.86,rate,87.86,'GACC/IN/0926/05483',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'46 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14209 and nm_memo = 'GACC/IN/0926/05387' and value = 103.14;
UPDATE tbl_debitnote_det SET value = 15.28, amount = 15.28, header4 = '8 / 1.91' WHERE id = 14209 and nm_memo = 'GACC/IN/0926/05387' and value = 103.14;

-- DN/NAG/0926/0816 | id 14211 | ACCESORIES SEWING THREAD GRAMAX 04HTK TEXT 18 | value 75.60 | USD 75.60 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,71.4,rate,71.4,'GACC/IN/0926/05744',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'34 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14211 and nm_memo = 'GACC/IN/0926/05333' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 4.2, amount = 4.2, header4 = '2 / 2.10' WHERE id = 14211 and nm_memo = 'GACC/IN/0926/05333' and value = 75.60;

-- DN/NAG/0926/0816 | id 14221 | ACCESORIES SEWING THREAD GRAMAX C1750 TEXT 18 | value 75.60 | USD 75.60 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,73.5,rate,73.5,'GACC/IN/0926/05619',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'35 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14221 and nm_memo = 'GACC/IN/0926/05423' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 2.1, amount = 2.1, header4 = '1 / 2.10' WHERE id = 14221 and nm_memo = 'GACC/IN/0926/05423' and value = 75.60;

-- DN/NAG/0926/0828 | id 14359 | ACCESORIES SEWING THREAD ASTRA 45QTB TEXT 27 | value 36.29 | USD 36.29 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,19.1,rate,19.1,'GACC/IN/0926/05555',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'10 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14359 and nm_memo = 'GACC/IN/0926/05430' and value = 36.29;
UPDATE tbl_debitnote_det SET value = 17.19, amount = 17.19, header4 = '9 / 1.91' WHERE id = 14359 and nm_memo = 'GACC/IN/0926/05430' and value = 36.29;

-- DN/NAG/0926/0829 | id 14368 | ACCESORIES SEWING THREAD ASTRA 107TF TEXT 27 | value 80.22 | USD 80.22 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,59.21,rate,59.21,'GACC/IN/0926/05613',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'31 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14368 and nm_memo = 'GACC/IN/0926/05429' and value = 80.22;
UPDATE tbl_debitnote_det SET value = 21.01, amount = 21.01, header4 = '11 / 1.91' WHERE id = 14368 and nm_memo = 'GACC/IN/0926/05429' and value = 80.22;

-- DN/NAG/0926/0829 | id 14371 | ACCESORIES SEWING THREAD ASTRA 246TJ TEXT 27 | value 68.76 | USD 68.76 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,47.75,rate,47.75,'GACC/IN/0926/05613',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'25 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14371 and nm_memo = 'GACC/IN/0926/05573' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 21.01, amount = 21.01, header4 = '11 / 1.91' WHERE id = 14371 and nm_memo = 'GACC/IN/0926/05573' and value = 68.76;

-- DN/NAG/0926/0829 | id 14375 | ACCESORIES SEWING THREAD ASTRA 71GTN TEXT 27 | value 103.14 | USD 103.14 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,15.28,rate,15.28,'GACC/IN/0926/05550',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'8 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14375 and nm_memo = 'GACC/IN/0926/05486' and value = 103.14;
UPDATE tbl_debitnote_det SET value = 87.86, amount = 87.86, header4 = '46 / 1.91' WHERE id = 14375 and nm_memo = 'GACC/IN/0926/05486' and value = 103.14;

-- DN/NAG/0926/0829 | id 14377 | ACCESORIES SEWING THREAD ASTRA C1750 TEXT 27 | value 68.76 | USD 68.76 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,17.19,rate,17.19,'GACC/IN/0926/05429',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'9 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14377 and nm_memo = 'GACC/IN/0926/05424' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 51.57, amount = 51.57, header4 = '27 / 1.91' WHERE id = 14377 and nm_memo = 'GACC/IN/0926/05424' and value = 68.76;

-- DN/NAG/0926/0829 | id 14386 | ACCESORIES SEWING THREAD GRAMAX 107TF TEXT 18 | value 75.60 | USD 75.60 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,46.2,rate,46.2,'GACC/IN/0926/05550',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'22 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14386 and nm_memo = 'GACC/IN/0926/05389' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 29.4, amount = 29.4, header4 = '14 / 2.10' WHERE id = 14386 and nm_memo = 'GACC/IN/0926/05389' and value = 75.60;

-- DN/NAG/0926/0829 | id 14387 | ACCESORIES SEWING THREAD GRAMAX 20UTG TEXT 18 | value 75.60 | USD 75.60 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,2.1,rate,2.1,'GACC/IN/0926/05743',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14387 and nm_memo = 'GACC/IN/0926/05677' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 73.5, amount = 73.5, header4 = '35 / 2.10' WHERE id = 14387 and nm_memo = 'GACC/IN/0926/05677' and value = 75.60;

-- DN/NAG/1026/0839 | id 14445 | ACCESORIES SEWING THREAD ASTRA 107TF TEXT 27 | value 80.22 | USD 80.22 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,59.21,rate,59.21,'GACC/IN/0926/05669',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'31 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14445 and nm_memo = 'GACC/IN/0926/05657' and value = 80.22;
UPDATE tbl_debitnote_det SET value = 21.01, amount = 21.01, header4 = '11 / 1.91' WHERE id = 14445 and nm_memo = 'GACC/IN/0926/05657' and value = 80.22;

-- DN/NAG/1026/0839 | id 14447 | ACCESORIES SEWING THREAD ASTRA 22YTB TEXT 27 | value 297.96 | USD 297.96 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,223.47,rate,223.47,'GACC/IN/0926/05657',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'117 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14447 and nm_memo = 'GACC/IN/0926/05578' and value = 297.96;
UPDATE tbl_debitnote_det SET value = 74.49, amount = 74.49, header4 = '39 / 1.91' WHERE id = 14447 and nm_memo = 'GACC/IN/0926/05578' and value = 297.96;

-- DN/NAG/1026/0839 | id 14448 | ACCESORIES SEWING THREAD ASTRA 246TJ TEXT 27 | value 148.98 | USD 148.98 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,17.19,rate,17.19,'GACC/IN/0926/05667',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'9 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14448 and nm_memo = 'GACC/IN/0926/05657' and value = 148.98;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,64.94,rate,64.94,'GACC/IN/0926/05949',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'34 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14448 and nm_memo = 'GACC/IN/0926/05657' and value = 148.98;
UPDATE tbl_debitnote_det SET value = 66.85, amount = 66.85, header4 = '35 / 1.91' WHERE id = 14448 and nm_memo = 'GACC/IN/0926/05657' and value = 148.98;

-- DN/NAG/1026/0839 | id 14450 | ACCESORIES SEWING THREAD ASTRA 43JTB TEXT 27 | value 68.76 | USD 68.76 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,43.93,rate,43.93,'GACC/IN/0926/05616',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'23 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14450 and nm_memo = 'GACC/IN/0926/05578' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 24.83, amount = 24.83, header4 = '13 / 1.91' WHERE id = 14450 and nm_memo = 'GACC/IN/0926/05578' and value = 68.76;

-- DN/NAG/1026/0839 | id 14452 | ACCESORIES SEWING THREAD ASTRA 45QTB TEXT 27 | value 309.42 | USD 309.42 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,265.49,rate,265.49,'GACC/IN/0926/05669',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'139 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14452 and nm_memo = 'GACC/IN/0926/05578' and value = 309.42;
UPDATE tbl_debitnote_det SET value = 43.93, amount = 43.93, header4 = '23 / 1.91' WHERE id = 14452 and nm_memo = 'GACC/IN/0926/05578' and value = 309.42;

-- DN/NAG/1026/0839 | id 14453 | ACCESORIES SEWING THREAD ASTRA 71GTN TEXT 27 | value 412.56 | USD 412.56 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,30.56,rate,30.56,'GACC/IN/0926/05746',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'16 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14453 and nm_memo = 'GACC/IN/0926/05685' and value = 412.56;
UPDATE tbl_debitnote_det SET value = 382, amount = 382, header4 = '200 / 1.91' WHERE id = 14453 and nm_memo = 'GACC/IN/0926/05685' and value = 412.56;

-- DN/NAG/1026/0839 | id 14455 | ACCESORIES SEWING THREAD ASTRA 92KTB TEXT 27 | value 160.44 | USD 160.44 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,93.59,rate,93.59,'GACC/IN/0926/05746',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'49 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14455 and nm_memo = 'GACC/IN/0926/05578' and value = 160.44;
UPDATE tbl_debitnote_det SET value = 66.85, amount = 66.85, header4 = '35 / 1.91' WHERE id = 14455 and nm_memo = 'GACC/IN/0926/05578' and value = 160.44;

-- DN/NAG/1026/0839 | id 14464 | ACCESORIES SEWING THREAD ASTRA PM86B TEXT 27 | value 103.14 | USD 103.14 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,43.93,rate,43.93,'GACC/IN/0926/05904',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'23 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14464 and nm_memo = 'GACC/IN/0926/05578' and value = 103.14;
UPDATE tbl_debitnote_det SET value = 59.21, amount = 59.21, header4 = '31 / 1.91' WHERE id = 14464 and nm_memo = 'GACC/IN/0926/05578' and value = 103.14;

-- DN/NAG/1026/0839 | id 14465 | ACCESORIES SEWING THREAD ASTRA QG113 TEXT 27 | value 206.28 | USD 206.28 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,148.98,rate,148.98,'GACC/IN/1026/06006',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'78 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14465 and nm_memo = 'GACC/IN/0926/05578' and value = 206.28;
UPDATE tbl_debitnote_det SET value = 57.3, amount = 57.3, header4 = '30 / 1.91' WHERE id = 14465 and nm_memo = 'GACC/IN/0926/05578' and value = 206.28;

-- DN/NAG/1026/0839 | id 14478 | ACCESORIES SEWING THREAD GRAMAX C1750 TEXT 18 | value 226.80 | USD 226.80 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,182.7,rate,182.7,'GACC/IN/1026/06015',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'87 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14478 and nm_memo = 'GACC/IN/0926/05667' and value = 226.80;
UPDATE tbl_debitnote_det SET value = 44.1, amount = 44.1, header4 = '21 / 2.10' WHERE id = 14478 and nm_memo = 'GACC/IN/0926/05667' and value = 226.80;

-- DN/NAG/1026/0839 | id 14484 | ACCESORIES SEWING THREAD GRAMAX C9967 TEXT 18 | value 201.60 | USD 201.60 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,50.4,rate,50.4,'GACC/IN/0926/05746',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'24 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14484 and nm_memo = 'GACC/IN/0926/05667' and value = 201.60;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,75.6,rate,75.6,'GACC/IN/0926/05748',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 14484 and nm_memo = 'GACC/IN/0926/05667' and value = 201.60;
UPDATE tbl_debitnote_det SET value = 75.6, amount = 75.6, header4 = '36 / 2.10' WHERE id = 14484 and nm_memo = 'GACC/IN/0926/05667' and value = 201.60;

-- DN/NAG/1026/0960 | id 15675 | ACCESORIES PACKING CARTON BOX 587X385X99MM G83 | value 6797500.00 | USD 373.84 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,3262800,rate,179.44,'GACC/IN/1026/06620',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'240 / 13595',header5
 FROM tbl_debitnote_det WHERE id = 15675 and nm_memo = 'GACC/IN/1026/06375' and value = 6797500.00;
UPDATE tbl_debitnote_det SET value = 3534700, amount = 194.4, header4 = '260 / 13595' WHERE id = 15675 and nm_memo = 'GACC/IN/1026/06375' and value = 6797500.00;

COMMIT;

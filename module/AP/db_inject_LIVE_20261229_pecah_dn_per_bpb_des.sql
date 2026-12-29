-- ============================================================================
-- Pecah baris Debit Note yang LEBUR (1 baris memuat beberapa BPB) jadi 1 baris
-- per BPB, supaya potongan DN di Other Receivable Report (1.34.05) terbagi ke
-- tiap BPB dan tidak menumpuk di BPB yang pertama saja.
--
-- SEBABNYA. Sebelum ar_dev e1b7718 (30 Nov 2026), cari_list_reqdn() di
-- Model_nag.php mengelompokkan baris request dengan GROUP BY item,seasons,
-- no_reff,price - tanpa no_bpb. Beberapa BPB berbarang & berharga sama lebur
-- jadi satu baris, dan nomor BPB yang ikut tersimpan (nm_memo) cuma salah
-- satunya. Laporan membagi per BPB justru lewat nm_memo itu, jadi BPB yang
-- lain tidak pernah kebagian: Ending Balance-nya minus di satu sisi dan utuh
-- di sisi lain. Perbaikan form sudah jalan dan terbukti menahan - 9 DN multi-BPB
-- yang dibuat sejak 1 Des 2026 terpecah benar semuanya - tapi perbaikan itu
-- hanya mencegah yang BARU, tidak merapikan baris yang sudah telanjur ada.
--
-- CAKUPAN: 26 DN - yang alokasinya jatuh di DESEMBER 2026 (periode terbuka)
-- ditambah yang belum punya alokasi sama sekali. DN lama yang alokasinya
-- sebelum Oktober 2026 SENGAJA TIDAK diikutkan (63 DN) - itu akan menggeser
-- saldo per-BPB di periode yang sudah tutup.
-- Skrip 7 & 8 Des 2026 dulu hanya menyasar DN yang alokasinya NOVEMBER, jadi
-- yang alokasinya Desember memang belum pernah tersentuh.
--
-- YANG TIDAK BERUBAH: total value & amount tiap DN tetap sama persis - yang
-- berubah hanya pembagiannya antar BPB. Jurnal tidak disentuh sama sekali.
--
-- Dibuat 2026-12-29 dari data produksi (baca saja). Baris dipecah: 132 -> tambahan baris baru: 154.
-- Pencocokan TIDAK memakai harga saja (itu yang dulu membuat skrip 7 Des
-- meleset di 4 DN karena harga req_dn dibulatkan), melainkan gabungan
-- harga + total qty + nilai + barang + no_reff/seasons, dan tiap grup request
-- cuma boleh dipakai satu baris DN. Dari 864 baris DN, 864 cocok, 0 meragukan.
--
-- Aman dijalankan ulang: tiap perintah dijaga id + nm_memo + value ASLI, dan
-- INSERT sengaja ditulis SEBELUM UPDATE baris yang sama - sesudah UPDATE
-- penjaganya tidak kena lagi, jadi jalan kedua tidak mengubah apa pun.
-- ============================================================================

CREATE TABLE IF NOT EXISTS tbl_debitnote_det_bak_20261229 AS
 SELECT * FROM tbl_debitnote_det WHERE id IN (14908,14912,14918,14919,14924,14925,14926,14939,14944,14946,14967,15016,15018,15023,15027,15030,15031,15038,15041,15043,15045,15049,15052,15067,15070,15072,15080,15081,15082,15091,15092,15093,15095,15096,15100,15102,15114,15117,15119,15121,15124,15155,15177,15182,15183,15190,15193,15201,15202,15203,15204,15209,15210,15211,15214,15216,15274,15280,15285,15286,15442,15505,15632,15633,15634,15637,15825,15826,15829,15830,15990,16005,16011,16020,16021,16022,16030,16036,16037,16044,16045,16095,16114,16121,16122,16123,16130,16143,16169,16181,16182,16193,16203,16212,16226,16229,16340,16347,16350,16387,16394,16401,16407,16432,16472,16494,16495,16658,16876,16879,16880,16897,16905,16910,16914,16925,16928,16935,16936,16937,16949,16970,16984,16997,17002,17005,17006,17019,17029,17054,17055,17069);

START TRANSACTION;

-- ---------- DN/NAG/1026/0897 ----------
-- id 14908 | 72 / 1.91 | value 137.52 | amount 137.52 | GACC/IN/0926/05826 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,17.19,rate,17.19,'GACC/IN/0926/05835',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'9 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14908 and nm_memo = 'GACC/IN/0926/05826' and value = 137.52;
UPDATE tbl_debitnote_det SET value = 120.33, amount = 120.33, header4 = '63 / 1.91' WHERE id = 14908 and nm_memo = 'GACC/IN/0926/05826' and value = 137.52;

-- id 14912 | 76 / 2.1 | value 159.60 | amount 159.60 | GACC/IN/1026/06098 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,142.80,rate,142.80,'GACC/IN/1026/06103',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'68 / 2.1',header5
 FROM tbl_debitnote_det WHERE id = 14912 and nm_memo = 'GACC/IN/1026/06098' and value = 159.60;
UPDATE tbl_debitnote_det SET value = 16.80, amount = 16.80, header4 = '8 / 2.1' WHERE id = 14912 and nm_memo = 'GACC/IN/1026/06098' and value = 159.60;

-- ---------- DN/NAG/1026/0898 ----------
-- id 14918 | 340 / 5.2 | value 1768.00 | amount 1768.00 | GACC/IN/1026/06092 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,1716.00,rate,1716.00,'GACC/IN/1026/06105',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'330 / 5.2',header5
 FROM tbl_debitnote_det WHERE id = 14918 and nm_memo = 'GACC/IN/1026/06092' and value = 1768.00;
UPDATE tbl_debitnote_det SET value = 52.00, amount = 52.00, header4 = '10 / 5.2' WHERE id = 14918 and nm_memo = 'GACC/IN/1026/06092' and value = 1768.00;

-- ---------- DN/NAG/1026/0899 ----------
-- id 14919 | 92 / 1.91 | value 175.72 | amount 175.72 | GACC/IN/0926/05665 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,80.22,rate,80.22,'GACC/IN/0926/05831',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'42 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14919 and nm_memo = 'GACC/IN/0926/05665' and value = 175.72;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,30.56,rate,30.56,'GACC/IN/0926/05945',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'16 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14919 and nm_memo = 'GACC/IN/0926/05665' and value = 175.72;
UPDATE tbl_debitnote_det SET value = 64.94, amount = 64.94, header4 = '34 / 1.91' WHERE id = 14919 and nm_memo = 'GACC/IN/0926/05665' and value = 175.72;

-- id 14924 | 47 / 1.91 | value 89.77 | amount 89.77 | GACC/IN/0926/05670 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,68.76,rate,68.76,'GACC/IN/0926/05683',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14924 and nm_memo = 'GACC/IN/0926/05670' and value = 89.77;
UPDATE tbl_debitnote_det SET value = 21.01, amount = 21.01, header4 = '11 / 1.91' WHERE id = 14924 and nm_memo = 'GACC/IN/0926/05670' and value = 89.77;

-- id 14925 | 79 / 1.91 | value 150.89 | amount 150.89 | GACC/IN/0926/05665 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,141.34,rate,141.34,'GACC/IN/0926/05869',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'74 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14925 and nm_memo = 'GACC/IN/0926/05665' and value = 150.89;
UPDATE tbl_debitnote_det SET value = 9.55, amount = 9.55, header4 = '5 / 1.91' WHERE id = 14925 and nm_memo = 'GACC/IN/0926/05665' and value = 150.89;

-- id 14926 | 72 / 1.91 | value 137.52 | amount 137.52 | GACC/IN/0926/05676 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,11.46,rate,11.46,'GACC/IN/0926/05683',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'6 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14926 and nm_memo = 'GACC/IN/0926/05676' and value = 137.52;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,87.86,rate,87.86,'GACC/IN/0926/05878',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'46 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14926 and nm_memo = 'GACC/IN/0926/05676' and value = 137.52;
UPDATE tbl_debitnote_det SET value = 38.20, amount = 38.20, header4 = '20 / 1.91' WHERE id = 14926 and nm_memo = 'GACC/IN/0926/05676' and value = 137.52;

-- ---------- DN/NAG/1026/0900 ----------
-- id 14939 | 212 / 1.91 | value 404.92 | amount 404.92 | GACC/IN/0926/05829 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,15.28,rate,15.28,'GACC/IN/0926/05837',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'8 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14939 and nm_memo = 'GACC/IN/0926/05829' and value = 404.92;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,26.74,rate,26.74,'GACC/IN/0926/05895',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'14 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14939 and nm_memo = 'GACC/IN/0926/05829' and value = 404.92;
UPDATE tbl_debitnote_det SET value = 362.90, amount = 362.90, header4 = '190 / 1.91' WHERE id = 14939 and nm_memo = 'GACC/IN/0926/05829' and value = 404.92;

-- id 14944 | 49 / 1.91 | value 93.59 | amount 93.59 | GACC/IN/0926/05745 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,32.47,rate,32.47,'GACC/IN/0926/05762',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'17 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14944 and nm_memo = 'GACC/IN/0926/05745' and value = 93.59;
UPDATE tbl_debitnote_det SET value = 61.12, amount = 61.12, header4 = '32 / 1.91' WHERE id = 14944 and nm_memo = 'GACC/IN/0926/05745' and value = 93.59;

-- id 14946 | 187 / 1.91 | value 357.17 | amount 357.17 | GACC/IN/0926/05673 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,259.76,rate,259.76,'GACC/IN/0926/05749',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'136 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 14946 and nm_memo = 'GACC/IN/0926/05673' and value = 357.17;
UPDATE tbl_debitnote_det SET value = 97.41, amount = 97.41, header4 = '51 / 1.91' WHERE id = 14946 and nm_memo = 'GACC/IN/0926/05673' and value = 357.17;

-- id 14967 | 228 / 4.22 | value 962.16 | amount 962.16 | GACC/IN/0926/05982 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,919.96,rate,919.96,'GACC/IN/0926/05984',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'218 / 4.22',header5
 FROM tbl_debitnote_det WHERE id = 14967 and nm_memo = 'GACC/IN/0926/05982' and value = 962.16;
UPDATE tbl_debitnote_det SET value = 42.20, amount = 42.20, header4 = '10 / 4.22' WHERE id = 14967 and nm_memo = 'GACC/IN/0926/05982' and value = 962.16;

-- ---------- DN/NAG/1026/0903 ----------
-- id 15016 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,49.66,rate,49.66,'GACC/IN/1026/06012',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'26 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15016 and nm_memo = 'GACC/IN/0926/05765' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 19.10, amount = 19.10, header4 = '10 / 1.91' WHERE id = 15016 and nm_memo = 'GACC/IN/0926/05765' and value = 68.76;

-- id 15018 | 252 / 1.66 | value 418.32 | amount 418.32 | GACC/IN/0926/05875 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,351.92,rate,351.92,'GACC/IN/0926/05876',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'212 / 1.66',header5
 FROM tbl_debitnote_det WHERE id = 15018 and nm_memo = 'GACC/IN/0926/05875' and value = 418.32;
UPDATE tbl_debitnote_det SET value = 66.40, amount = 66.40, header4 = '40 / 1.66' WHERE id = 15018 and nm_memo = 'GACC/IN/0926/05875' and value = 418.32;

-- id 15023 | 42 / 1.91 | value 80.22 | amount 80.22 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,53.48,rate,53.48,'GACC/IN/0926/05885',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'28 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15023 and nm_memo = 'GACC/IN/0926/05765' and value = 80.22;
UPDATE tbl_debitnote_det SET value = 26.74, amount = 26.74, header4 = '14 / 1.91' WHERE id = 15023 and nm_memo = 'GACC/IN/0926/05765' and value = 80.22;

-- id 15027 | 42 / 1.91 | value 80.22 | amount 80.22 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,13.37,rate,13.37,'GACC/IN/0926/05877',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'7 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15027 and nm_memo = 'GACC/IN/0926/05765' and value = 80.22;
UPDATE tbl_debitnote_det SET value = 66.85, amount = 66.85, header4 = '35 / 1.91' WHERE id = 15027 and nm_memo = 'GACC/IN/0926/05765' and value = 80.22;

-- id 15030 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/0926/05838 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,55.39,rate,55.39,'GACC/IN/0926/05870',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'29 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15030 and nm_memo = 'GACC/IN/0926/05838' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 13.37, amount = 13.37, header4 = '7 / 1.91' WHERE id = 15030 and nm_memo = 'GACC/IN/0926/05838' and value = 68.76;

-- id 15031 | 254 / 1.91 | value 485.14 | amount 485.14 | GACC/IN/0926/05838 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,416.38,rate,416.38,'GACC/IN/0926/05870',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'218 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15031 and nm_memo = 'GACC/IN/0926/05838' and value = 485.14;
UPDATE tbl_debitnote_det SET value = 68.76, amount = 68.76, header4 = '36 / 1.91' WHERE id = 15031 and nm_memo = 'GACC/IN/0926/05838' and value = 485.14;

-- id 15038 | 180 / 1.91 | value 343.80 | amount 343.80 | GACC/IN/0926/05765 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,261.67,rate,261.67,'GACC/IN/0926/05836',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'137 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15038 and nm_memo = 'GACC/IN/0926/05765' and value = 343.80;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,57.30,rate,57.30,'GACC/IN/0926/05879',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'30 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15038 and nm_memo = 'GACC/IN/0926/05765' and value = 343.80;
UPDATE tbl_debitnote_det SET value = 24.83, amount = 24.83, header4 = '13 / 1.91' WHERE id = 15038 and nm_memo = 'GACC/IN/0926/05765' and value = 343.80;

-- id 15041 | 216 / 1.91 | value 412.56 | amount 412.56 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,36.29,rate,36.29,'GACC/IN/0926/05828',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'19 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15041 and nm_memo = 'GACC/IN/0926/05765' and value = 412.56;
UPDATE tbl_debitnote_det SET value = 376.27, amount = 376.27, header4 = '197 / 1.91' WHERE id = 15041 and nm_memo = 'GACC/IN/0926/05765' and value = 412.56;

-- id 15043 | 216 / 1.91 | value 412.56 | amount 412.56 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,68.76,rate,68.76,'GACC/IN/0926/05828',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15043 and nm_memo = 'GACC/IN/0926/05765' and value = 412.56;
UPDATE tbl_debitnote_det SET value = 343.80, amount = 343.80, header4 = '180 / 1.91' WHERE id = 15043 and nm_memo = 'GACC/IN/0926/05765' and value = 412.56;

-- id 15045 | 72 / 1.91 | value 137.52 | amount 137.52 | GACC/IN/0926/05868 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,87.86,rate,87.86,'GACC/IN/0926/05899',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'46 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15045 and nm_memo = 'GACC/IN/0926/05868' and value = 137.52;
UPDATE tbl_debitnote_det SET value = 49.66, amount = 49.66, header4 = '26 / 1.91' WHERE id = 15045 and nm_memo = 'GACC/IN/0926/05868' and value = 137.52;

-- id 15049 | 345 / 1.91 | value 658.95 | amount 658.95 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,250.21,rate,250.21,'GACC/IN/0926/05894',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'131 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15049 and nm_memo = 'GACC/IN/0926/05765' and value = 658.95;
UPDATE tbl_debitnote_det SET value = 408.74, amount = 408.74, header4 = '214 / 1.91' WHERE id = 15049 and nm_memo = 'GACC/IN/0926/05765' and value = 658.95;

-- id 15052 | 275 / 1.66 | value 456.50 | amount 456.50 | GACC/IN/0926/05978 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,44.82,rate,44.82,'GACC/IN/1026/06056',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'27 / 1.66',header5
 FROM tbl_debitnote_det WHERE id = 15052 and nm_memo = 'GACC/IN/0926/05978' and value = 456.50;
UPDATE tbl_debitnote_det SET value = 411.68, amount = 411.68, header4 = '248 / 1.66' WHERE id = 15052 and nm_memo = 'GACC/IN/0926/05978' and value = 456.50;

-- id 15067 | 308 / 1.91 | value 588.28 | amount 588.28 | GACC/IN/0926/05978 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,553.90,rate,553.90,'GACC/IN/0926/05986',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'290 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15067 and nm_memo = 'GACC/IN/0926/05978' and value = 588.28;
UPDATE tbl_debitnote_det SET value = 34.38, amount = 34.38, header4 = '18 / 1.91' WHERE id = 15067 and nm_memo = 'GACC/IN/0926/05978' and value = 588.28;

-- id 15070 | 180 / 1.91 | value 343.80 | amount 343.80 | GACC/IN/0926/05836 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,22.92,rate,22.92,'GACC/IN/0926/05986',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'12 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15070 and nm_memo = 'GACC/IN/0926/05836' and value = 343.80;
UPDATE tbl_debitnote_det SET value = 320.88, amount = 320.88, header4 = '168 / 1.91' WHERE id = 15070 and nm_memo = 'GACC/IN/0926/05836' and value = 343.80;

-- id 15072 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,21.01,rate,21.01,'GACC/IN/0926/05870',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'11 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15072 and nm_memo = 'GACC/IN/0926/05765' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 47.75, amount = 47.75, header4 = '25 / 1.91' WHERE id = 15072 and nm_memo = 'GACC/IN/0926/05765' and value = 68.76;

-- id 15080 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,46.20,rate,46.20,'GACC/IN/0926/05894',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'22 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15080 and nm_memo = 'GACC/IN/0926/05765' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 29.40, amount = 29.40, header4 = '14 / 2.10' WHERE id = 15080 and nm_memo = 'GACC/IN/0926/05765' and value = 75.60;

-- id 15081 | 337 / 2.10 | value 707.70 | amount 707.70 | GACC/IN/0926/05894 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,102.90,rate,102.90,'GACC/IN/0926/05903',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'49 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15081 and nm_memo = 'GACC/IN/0926/05894' and value = 707.70;
UPDATE tbl_debitnote_det SET value = 604.80, amount = 604.80, header4 = '288 / 2.10' WHERE id = 15081 and nm_memo = 'GACC/IN/0926/05894' and value = 707.70;

-- id 15082 | 72 / 2.10 | value 151.20 | amount 151.20 | GACC/IN/1026/06166 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,25.20,rate,25.20,'GACC/IN/1026/06189',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'12 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15082 and nm_memo = 'GACC/IN/1026/06166' and value = 151.20;
UPDATE tbl_debitnote_det SET value = 126.00, amount = 126.00, header4 = '60 / 2.10' WHERE id = 15082 and nm_memo = 'GACC/IN/1026/06166' and value = 151.20;

-- id 15091 | 180 / 2.10 | value 378.00 | amount 378.00 | GACC/IN/0926/05873 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,63.00,rate,63.00,'GACC/IN/0926/05885',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'30 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15091 and nm_memo = 'GACC/IN/0926/05873' and value = 378.00;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,4.20,rate,4.20,'GACC/IN/0926/05975',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15091 and nm_memo = 'GACC/IN/0926/05873' and value = 378.00;
UPDATE tbl_debitnote_det SET value = 310.80, amount = 310.80, header4 = '148 / 2.10' WHERE id = 15091 and nm_memo = 'GACC/IN/0926/05873' and value = 378.00;

-- id 15092 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/0926/05838 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,73.50,rate,73.50,'GACC/IN/0926/05875',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'35 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15092 and nm_memo = 'GACC/IN/0926/05838' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 2.10, amount = 2.10, header4 = '1 / 2.10' WHERE id = 15092 and nm_memo = 'GACC/IN/0926/05838' and value = 75.60;

-- id 15093 | 214 / 2.10 | value 449.40 | amount 449.40 | GACC/IN/0926/05813 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,33.60,rate,33.60,'GACC/IN/0926/05838',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'16 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15093 and nm_memo = 'GACC/IN/0926/05813' and value = 449.40;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,373.80,rate,373.80,'GACC/IN/0926/05875',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'178 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15093 and nm_memo = 'GACC/IN/0926/05813' and value = 449.40;
UPDATE tbl_debitnote_det SET value = 42.00, amount = 42.00, header4 = '20 / 2.10' WHERE id = 15093 and nm_memo = 'GACC/IN/0926/05813' and value = 449.40;

-- id 15095 | 252 / 2.10 | value 529.20 | amount 529.20 | GACC/IN/0926/05880 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,310.80,rate,310.80,'GACC/IN/0926/05885',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'148 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15095 and nm_memo = 'GACC/IN/0926/05880' and value = 529.20;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,25.20,rate,25.20,'GACC/IN/1026/06014',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'12 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15095 and nm_memo = 'GACC/IN/0926/05880' and value = 529.20;
UPDATE tbl_debitnote_det SET value = 193.20, amount = 193.20, header4 = '92 / 2.10' WHERE id = 15095 and nm_memo = 'GACC/IN/0926/05880' and value = 529.20;

-- id 15096 | 235 / 2.10 | value 493.50 | amount 493.50 | GACC/IN/0926/05875 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,394.80,rate,394.80,'GACC/IN/0926/05880',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'188 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15096 and nm_memo = 'GACC/IN/0926/05875' and value = 493.50;
UPDATE tbl_debitnote_det SET value = 98.70, amount = 98.70, header4 = '47 / 2.10' WHERE id = 15096 and nm_memo = 'GACC/IN/0926/05875' and value = 493.50;

-- id 15100 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/0926/05765 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,10.50,rate,10.50,'GACC/IN/0926/05894',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'5 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15100 and nm_memo = 'GACC/IN/0926/05765' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 65.10, amount = 65.10, header4 = '31 / 2.10' WHERE id = 15100 and nm_memo = 'GACC/IN/0926/05765' and value = 75.60;

-- id 15102 | 288 / 2.10 | value 604.80 | amount 604.80 | GACC/IN/0926/05986 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,8.40,rate,8.40,'GACC/IN/1026/06095',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'4 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15102 and nm_memo = 'GACC/IN/0926/05986' and value = 604.80;
UPDATE tbl_debitnote_det SET value = 596.40, amount = 596.40, header4 = '284 / 2.10' WHERE id = 15102 and nm_memo = 'GACC/IN/0926/05986' and value = 604.80;

-- id 15114 | 158 / 2.10 | value 331.80 | amount 331.80 | GACC/IN/0926/05972 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,205.80,rate,205.80,'GACC/IN/1026/06039',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'98 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15114 and nm_memo = 'GACC/IN/0926/05972' and value = 331.80;
UPDATE tbl_debitnote_det SET value = 126.00, amount = 126.00, header4 = '60 / 2.10' WHERE id = 15114 and nm_memo = 'GACC/IN/0926/05972' and value = 331.80;

-- id 15117 | 216 / 2.10 | value 453.60 | amount 453.60 | GACC/IN/0926/05838 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,252.00,rate,252.00,'GACC/IN/0926/05894',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'120 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15117 and nm_memo = 'GACC/IN/0926/05838' and value = 453.60;
UPDATE tbl_debitnote_det SET value = 201.60, amount = 201.60, header4 = '96 / 2.10' WHERE id = 15117 and nm_memo = 'GACC/IN/0926/05838' and value = 453.60;

-- id 15119 | 180 / 2.10 | value 378.00 | amount 378.00 | GACC/IN/0926/05877 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,105.00,rate,105.00,'GACC/IN/0926/05900',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'50 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15119 and nm_memo = 'GACC/IN/0926/05877' and value = 378.00;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,2.10,rate,2.10,'GACC/IN/1026/06091',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15119 and nm_memo = 'GACC/IN/0926/05877' and value = 378.00;
UPDATE tbl_debitnote_det SET value = 270.90, amount = 270.90, header4 = '129 / 2.10' WHERE id = 15119 and nm_memo = 'GACC/IN/0926/05877' and value = 378.00;

-- id 15121 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/0926/05870 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,16.80,rate,16.80,'GACC/IN/0926/05899',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'8 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15121 and nm_memo = 'GACC/IN/0926/05870' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 58.80, amount = 58.80, header4 = '28 / 2.10' WHERE id = 15121 and nm_memo = 'GACC/IN/0926/05870' and value = 75.60;

-- id 15124 | 108 / 4.22 | value 455.76 | amount 455.76 | GACC/IN/0926/05976 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,211.00,rate,211.00,'GACC/IN/0926/05986',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'50 / 4.22',header5
 FROM tbl_debitnote_det WHERE id = 15124 and nm_memo = 'GACC/IN/0926/05976' and value = 455.76;
UPDATE tbl_debitnote_det SET value = 244.76, amount = 244.76, header4 = '58 / 4.22' WHERE id = 15124 and nm_memo = 'GACC/IN/0926/05976' and value = 455.76;

-- ---------- DN/NAG/1026/0904 ----------
-- id 15155 | 156 / 2.10 | value 327.60 | amount 327.60 | GACC/IN/0926/05947 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,75.60,rate,75.60,'GACC/IN/0926/05971',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15155 and nm_memo = 'GACC/IN/0926/05947' and value = 327.60;
UPDATE tbl_debitnote_det SET value = 252.00, amount = 252.00, header4 = '120 / 2.10' WHERE id = 15155 and nm_memo = 'GACC/IN/0926/05947' and value = 327.60;

-- ---------- DN/NAG/1026/0905 ----------
-- id 15177 | 180 / 1.91 | value 343.80 | amount 343.80 | GACC/IN/1026/06016 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,19.10,rate,19.10,'GACC/IN/1026/06055',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'10 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15177 and nm_memo = 'GACC/IN/1026/06016' and value = 343.80;
UPDATE tbl_debitnote_det SET value = 324.70, amount = 324.70, header4 = '170 / 1.91' WHERE id = 15177 and nm_memo = 'GACC/IN/1026/06016' and value = 343.80;

-- id 15182 | 144 / 1.91 | value 275.04 | amount 275.04 | GACC/IN/0926/05902 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,194.82,rate,194.82,'GACC/IN/1026/06055',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'102 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15182 and nm_memo = 'GACC/IN/0926/05902' and value = 275.04;
UPDATE tbl_debitnote_det SET value = 80.22, amount = 80.22, header4 = '42 / 1.91' WHERE id = 15182 and nm_memo = 'GACC/IN/0926/05902' and value = 275.04;

-- id 15183 | 376 / 1.66 | value 624.16 | amount 624.16 | GACC/IN/1026/06055 -> 4 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,381.80,rate,381.80,'GACC/IN/1026/06100',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'230 / 1.66',header5
 FROM tbl_debitnote_det WHERE id = 15183 and nm_memo = 'GACC/IN/1026/06055' and value = 624.16;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,9.96,rate,9.96,'GACC/IN/1026/06140',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'6 / 1.66',header5
 FROM tbl_debitnote_det WHERE id = 15183 and nm_memo = 'GACC/IN/1026/06055' and value = 624.16;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,71.38,rate,71.38,'GACC/IN/1026/06215',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'43 / 1.66',header5
 FROM tbl_debitnote_det WHERE id = 15183 and nm_memo = 'GACC/IN/1026/06055' and value = 624.16;
UPDATE tbl_debitnote_det SET value = 161.02, amount = 161.02, header4 = '97 / 1.66' WHERE id = 15183 and nm_memo = 'GACC/IN/1026/06055' and value = 624.16;

-- id 15190 | 180 / 2.10 | value 378.00 | amount 378.00 | GACC/IN/1026/06016 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,63.00,rate,63.00,'GACC/IN/1026/06055',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'30 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15190 and nm_memo = 'GACC/IN/1026/06016' and value = 378.00;
UPDATE tbl_debitnote_det SET value = 315.00, amount = 315.00, header4 = '150 / 2.10' WHERE id = 15190 and nm_memo = 'GACC/IN/1026/06016' and value = 378.00;

-- id 15193 | 214 / 4.22 | value 903.08 | amount 903.08 | GACC/IN/1026/06051 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,278.52,rate,278.52,'GACC/IN/1026/06140',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'66 / 4.22',header5
 FROM tbl_debitnote_det WHERE id = 15193 and nm_memo = 'GACC/IN/1026/06051' and value = 903.08;
UPDATE tbl_debitnote_det SET value = 624.56, amount = 624.56, header4 = '148 / 4.22' WHERE id = 15193 and nm_memo = 'GACC/IN/1026/06051' and value = 903.08;

-- ---------- DN/NAG/1026/0907 ----------
-- id 15201 | 60 / 1.91 | value 114.60 | amount 114.60 | GACC/IN/1026/06057 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,99.32,rate,99.32,'GACC/IN/1026/06173',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'52 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15201 and nm_memo = 'GACC/IN/1026/06057' and value = 114.60;
UPDATE tbl_debitnote_det SET value = 15.28, amount = 15.28, header4 = '8 / 1.91' WHERE id = 15201 and nm_memo = 'GACC/IN/1026/06057' and value = 114.60;

-- id 15202 | 382 / 1.91 | value 729.62 | amount 729.62 | GACC/IN/1026/06057 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,725.80,rate,725.80,'GACC/IN/1026/06173',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'380 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15202 and nm_memo = 'GACC/IN/1026/06057' and value = 729.62;
UPDATE tbl_debitnote_det SET value = 3.82, amount = 3.82, header4 = '2 / 1.91' WHERE id = 15202 and nm_memo = 'GACC/IN/1026/06057' and value = 729.62;

-- id 15203 | 293 / 1.91 | value 559.63 | amount 559.63 | GACC/IN/1026/06256 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,5.73,rate,5.73,'GACC/IN/1026/06270',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'3 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15203 and nm_memo = 'GACC/IN/1026/06256' and value = 559.63;
UPDATE tbl_debitnote_det SET value = 553.90, amount = 553.90, header4 = '290 / 1.91' WHERE id = 15203 and nm_memo = 'GACC/IN/1026/06256' and value = 559.63;

-- id 15204 | 584 / 1.91 | value 1115.44 | amount 1115.44 | GACC/IN/1026/06191 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,252.12,rate,252.12,'GACC/IN/1026/06261',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'132 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15204 and nm_memo = 'GACC/IN/1026/06191' and value = 1115.44;
UPDATE tbl_debitnote_det SET value = 863.32, amount = 863.32, header4 = '452 / 1.91' WHERE id = 15204 and nm_memo = 'GACC/IN/1026/06191' and value = 1115.44;

-- id 15209 | 461 / 2.10 | value 968.10 | amount 968.10 | GACC/IN/1026/06102 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,65.10,rate,65.10,'GACC/IN/1026/06114',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'31 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15209 and nm_memo = 'GACC/IN/1026/06102' and value = 968.10;
UPDATE tbl_debitnote_det SET value = 903.00, amount = 903.00, header4 = '430 / 2.10' WHERE id = 15209 and nm_memo = 'GACC/IN/1026/06102' and value = 968.10;

-- id 15210 | 312 / 2.10 | value 655.20 | amount 655.20 | GACC/IN/1026/06218 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,231.00,rate,231.00,'GACC/IN/1026/06233',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'110 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15210 and nm_memo = 'GACC/IN/1026/06218' and value = 655.20;
UPDATE tbl_debitnote_det SET value = 424.20, amount = 424.20, header4 = '202 / 2.10' WHERE id = 15210 and nm_memo = 'GACC/IN/1026/06218' and value = 655.20;

-- id 15211 | 702 / 2.10 | value 1474.20 | amount 1474.20 | GACC/IN/1026/06057 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,58.80,rate,58.80,'GACC/IN/1026/06097',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'28 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15211 and nm_memo = 'GACC/IN/1026/06057' and value = 1474.20;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,863.10,rate,863.10,'GACC/IN/1026/06141',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'411 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 15211 and nm_memo = 'GACC/IN/1026/06057' and value = 1474.20;
UPDATE tbl_debitnote_det SET value = 552.30, amount = 552.30, header4 = '263 / 2.10' WHERE id = 15211 and nm_memo = 'GACC/IN/1026/06057' and value = 1474.20;

-- ---------- DN/NAG/1026/0908 ----------
-- id 15214 | 24 / 1.91 | value 45.84 | amount 45.84 | GACC/IN/1026/06231 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,32.47,rate,32.47,'GACC/IN/1026/06266',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'17 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15214 and nm_memo = 'GACC/IN/1026/06231' and value = 45.84;
UPDATE tbl_debitnote_det SET value = 13.37, amount = 13.37, header4 = '7 / 1.91' WHERE id = 15214 and nm_memo = 'GACC/IN/1026/06231' and value = 45.84;

-- id 15216 | 114 / 1.91 | value 217.74 | amount 217.74 | GACC/IN/1026/06231 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,38.20,rate,38.20,'GACC/IN/1026/06266',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'20 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15216 and nm_memo = 'GACC/IN/1026/06231' and value = 217.74;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,156.62,rate,156.62,'GACC/IN/1026/06306',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'82 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15216 and nm_memo = 'GACC/IN/1026/06231' and value = 217.74;
UPDATE tbl_debitnote_det SET value = 22.92, amount = 22.92, header4 = '12 / 1.91' WHERE id = 15216 and nm_memo = 'GACC/IN/1026/06231' and value = 217.74;

-- ---------- DN/NAG/1026/0918 ----------
-- id 15274 | 72 / 3.58 | value 257.76 | amount 257.76 | GACC/IN/0926/05905 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,207.64,rate,207.64,'GACC/IN/1026/06010',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'58 / 3.58',header5
 FROM tbl_debitnote_det WHERE id = 15274 and nm_memo = 'GACC/IN/0926/05905' and value = 257.76;
UPDATE tbl_debitnote_det SET value = 50.12, amount = 50.12, header4 = '14 / 3.58' WHERE id = 15274 and nm_memo = 'GACC/IN/0926/05905' and value = 257.76;

-- id 15280 | 36 / 3.58 | value 128.88 | amount 128.88 | GACC/IN/0926/05973 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,100.24,rate,100.24,'GACC/IN/1026/06011',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'28 / 3.58',header5
 FROM tbl_debitnote_det WHERE id = 15280 and nm_memo = 'GACC/IN/0926/05973' and value = 128.88;
UPDATE tbl_debitnote_det SET value = 28.64, amount = 28.64, header4 = '8 / 3.58' WHERE id = 15280 and nm_memo = 'GACC/IN/0926/05973' and value = 128.88;

-- id 15285 | 300 / 5.20 | value 1560.00 | amount 1560.00 | GACC/IN/1026/06144 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,171.60,rate,171.60,'GACC/IN/1026/06220',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'33 / 5.20',header5
 FROM tbl_debitnote_det WHERE id = 15285 and nm_memo = 'GACC/IN/1026/06144' and value = 1560.00;
UPDATE tbl_debitnote_det SET value = 1388.40, amount = 1388.40, header4 = '267 / 5.20' WHERE id = 15285 and nm_memo = 'GACC/IN/1026/06144' and value = 1560.00;

-- id 15286 | 72 / 5.20 | value 374.40 | amount 374.40 | GACC/IN/1026/06144 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,187.20,rate,187.20,'GACC/IN/1026/06220',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 5.20',header5
 FROM tbl_debitnote_det WHERE id = 15286 and nm_memo = 'GACC/IN/1026/06144' and value = 374.40;
UPDATE tbl_debitnote_det SET value = 187.20, amount = 187.20, header4 = '36 / 5.20' WHERE id = 15286 and nm_memo = 'GACC/IN/1026/06144' and value = 374.40;

-- ---------- DN/NAG/1026/0931 ----------
-- id 15442 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/1026/06514 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,26.74,rate,26.74,'GACC/IN/1026/06520',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'14 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 15442 and nm_memo = 'GACC/IN/1026/06514' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 42.02, amount = 42.02, header4 = '22 / 1.91' WHERE id = 15442 and nm_memo = 'GACC/IN/1026/06514' and value = 68.76;

-- ---------- DN/NAG/1026/0945 ----------
-- id 15505 | 36 / 4.22 | value 151.92 | amount 151.92 | GACC/IN/1026/06594 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,88.62,rate,88.62,'GACC/IN/1026/06632',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'21 / 4.22',header5
 FROM tbl_debitnote_det WHERE id = 15505 and nm_memo = 'GACC/IN/1026/06594' and value = 151.92;
UPDATE tbl_debitnote_det SET value = 63.30, amount = 63.30, header4 = '15 / 4.22' WHERE id = 15505 and nm_memo = 'GACC/IN/1026/06594' and value = 151.92;

-- ---------- DN/NAG/1026/0947 ----------
-- id 15632 | 12 / 214730 | value 2576760.00 | amount 142.06 | GACC/IN/0926/05375 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,1073650.00,rate,59.19,'GACC/IN/0926/05840',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'5 / 214730',header5
 FROM tbl_debitnote_det WHERE id = 15632 and nm_memo = 'GACC/IN/0926/05375' and value = 2576760.00;
UPDATE tbl_debitnote_det SET value = 1503110.00, amount = 82.87, header4 = '7 / 214730' WHERE id = 15632 and nm_memo = 'GACC/IN/0926/05375' and value = 2576760.00;

-- id 15633 | 23000 / 163 | value 3749000.00 | amount 206.68 | GACC/IN/0926/05375 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,1304000.00,rate,71.89,'GACC/IN/0926/05840',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'8000 / 163',header5
 FROM tbl_debitnote_det WHERE id = 15633 and nm_memo = 'GACC/IN/0926/05375' and value = 3749000.00;
UPDATE tbl_debitnote_det SET value = 2445000.00, amount = 134.79, header4 = '15000 / 163' WHERE id = 15633 and nm_memo = 'GACC/IN/0926/05375' and value = 3749000.00;

-- ---------- DN/NAG/1026/0948 ----------
-- id 15634 | 18177 / 0.36 | value 6543.72 | amount 6543.72 | GACC/IN/0926/05609 -> 4 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,1620.00,rate,1620.00,'GACC/IN/0926/05668',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'4500 / 0.36',header5
 FROM tbl_debitnote_det WHERE id = 15634 and nm_memo = 'GACC/IN/0926/05609' and value = 6543.72;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,1620.00,rate,1620.00,'GACC/IN/0926/05687',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'4500 / 0.36',header5
 FROM tbl_debitnote_det WHERE id = 15634 and nm_memo = 'GACC/IN/0926/05609' and value = 6543.72;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,2118.24,rate,2118.24,'GACC/IN/0926/05695',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'5884 / 0.36',header5
 FROM tbl_debitnote_det WHERE id = 15634 and nm_memo = 'GACC/IN/0926/05609' and value = 6543.72;
UPDATE tbl_debitnote_det SET value = 1185.48, amount = 1185.48, header4 = '3293 / 0.36' WHERE id = 15634 and nm_memo = 'GACC/IN/0926/05609' and value = 6543.72;

-- id 15637 | 3209 / 0.712 | value 2284.81 | amount 2284.81 | GACC/IN/0926/05585 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,123.89,rate,123.89,'GACC/IN/0926/05609',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'174 / 0.712',header5
 FROM tbl_debitnote_det WHERE id = 15637 and nm_memo = 'GACC/IN/0926/05585' and value = 2284.81;
UPDATE tbl_debitnote_det SET value = 2160.92, amount = 2160.92, header4 = '3035 / 0.712' WHERE id = 15637 and nm_memo = 'GACC/IN/0926/05585' and value = 2284.81;

-- ---------- DN/NAG/1126/0973 ----------
-- id 15825 | 5919 / 0.534 | value 3160.75 | amount 3160.75 | GACC/IN/1026/06569 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,2666.80,rate,2666.80,'GACC/IN/1026/06712',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'4994 / 0.534',header5
 FROM tbl_debitnote_det WHERE id = 15825 and nm_memo = 'GACC/IN/1026/06569' and value = 3160.75;
UPDATE tbl_debitnote_det SET value = 493.95, amount = 493.95, header4 = '925 / 0.534' WHERE id = 15825 and nm_memo = 'GACC/IN/1026/06569' and value = 3160.75;

-- id 15826 | 450 / 0.534 | value 240.30 | amount 240.30 | GACC/IN/1026/06569 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,165.54,rate,165.54,'GACC/IN/1026/06712',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'310 / 0.534',header5
 FROM tbl_debitnote_det WHERE id = 15826 and nm_memo = 'GACC/IN/1026/06569' and value = 240.30;
UPDATE tbl_debitnote_det SET value = 74.76, amount = 74.76, header4 = '140 / 0.534' WHERE id = 15826 and nm_memo = 'GACC/IN/1026/06569' and value = 240.30;

-- id 15829 | 1899 / 0.741 | value 1407.16 | amount 1407.16 | GACC/IN/1026/06725 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,795.83,rate,795.83,'GACC/IN/1026/06755',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1074 / 0.741',header5
 FROM tbl_debitnote_det WHERE id = 15829 and nm_memo = 'GACC/IN/1026/06725' and value = 1407.16;
UPDATE tbl_debitnote_det SET value = 611.33, amount = 611.33, header4 = '825 / 0.741' WHERE id = 15829 and nm_memo = 'GACC/IN/1026/06725' and value = 1407.16;

-- id 15830 | 150 / 0.741 | value 111.15 | amount 111.15 | GACC/IN/1026/06725 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,70.39,rate,70.39,'GACC/IN/1026/06755',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'95 / 0.741',header5
 FROM tbl_debitnote_det WHERE id = 15830 and nm_memo = 'GACC/IN/1026/06725' and value = 111.15;
UPDATE tbl_debitnote_det SET value = 40.76, amount = 40.76, header4 = '55 / 0.741' WHERE id = 15830 and nm_memo = 'GACC/IN/1026/06725' and value = 111.15;

-- ---------- DN/NAG/1126/0981 ----------
-- id 15990 | 350 / 0.699 | value 244.65 | amount 244.65 | GACC/IN/0926/05954 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,90.87,rate,90.87,'GACC/IN/1026/06033',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'130 / 0.699',header5
 FROM tbl_debitnote_det WHERE id = 15990 and nm_memo = 'GACC/IN/0926/05954' and value = 244.65;
UPDATE tbl_debitnote_det SET value = 153.78, amount = 153.78, header4 = '220 / 0.699' WHERE id = 15990 and nm_memo = 'GACC/IN/0926/05954' and value = 244.65;

-- ---------- DN/NAG/1126/0982 ----------
-- id 16005 | 175 / 1.91 | value 334.25 | amount 334.25 | GACC/IN/1026/06239 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,290.32,rate,290.32,'GACC/IN/1026/06290',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'152 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16005 and nm_memo = 'GACC/IN/1026/06239' and value = 334.25;
UPDATE tbl_debitnote_det SET value = 43.93, amount = 43.93, header4 = '23 / 1.91' WHERE id = 16005 and nm_memo = 'GACC/IN/1026/06239' and value = 334.25;

-- id 16011 | 87 / 1.91 | value 166.17 | amount 166.17 | GACC/IN/1026/06239 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,101.23,rate,101.23,'GACC/IN/1026/06344',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'53 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16011 and nm_memo = 'GACC/IN/1026/06239' and value = 166.17;
UPDATE tbl_debitnote_det SET value = 64.94, amount = 64.94, header4 = '34 / 1.91' WHERE id = 16011 and nm_memo = 'GACC/IN/1026/06239' and value = 166.17;

-- id 16020 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/1026/06239 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,26.74,rate,26.74,'GACC/IN/1026/06290',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'14 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16020 and nm_memo = 'GACC/IN/1026/06239' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 42.02, amount = 42.02, header4 = '22 / 1.91' WHERE id = 16020 and nm_memo = 'GACC/IN/1026/06239' and value = 68.76;

-- id 16021 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/1026/06290 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,15.28,rate,15.28,'GACC/IN/1026/06345',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'8 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16021 and nm_memo = 'GACC/IN/1026/06290' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 53.48, amount = 53.48, header4 = '28 / 1.91' WHERE id = 16021 and nm_memo = 'GACC/IN/1026/06290' and value = 68.76;

-- id 16022 | 216 / 1.91 | value 412.56 | amount 412.56 | GACC/IN/1026/06345 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,322.79,rate,322.79,'GACC/IN/1026/06379',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'169 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16022 and nm_memo = 'GACC/IN/1026/06345' and value = 412.56;
UPDATE tbl_debitnote_det SET value = 89.77, amount = 89.77, header4 = '47 / 1.91' WHERE id = 16022 and nm_memo = 'GACC/IN/1026/06345' and value = 412.56;

-- id 16030 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/1026/06239 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,59.21,rate,59.21,'GACC/IN/1026/06290',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'31 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16030 and nm_memo = 'GACC/IN/1026/06239' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 9.55, amount = 9.55, header4 = '5 / 1.91' WHERE id = 16030 and nm_memo = 'GACC/IN/1026/06239' and value = 68.76;

-- id 16036 | 360 / 1.91 | value 687.60 | amount 687.60 | GACC/IN/1026/06342 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,250.21,rate,250.21,'GACC/IN/1026/06381',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'131 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16036 and nm_memo = 'GACC/IN/1026/06342' and value = 687.60;
UPDATE tbl_debitnote_det SET value = 437.39, amount = 437.39, header4 = '229 / 1.91' WHERE id = 16036 and nm_memo = 'GACC/IN/1026/06342' and value = 687.60;

-- id 16037 | 144 / 1.91 | value 275.04 | amount 275.04 | GACC/IN/1026/06259 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,38.20,rate,38.20,'GACC/IN/1026/06342',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'20 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16037 and nm_memo = 'GACC/IN/1026/06259' and value = 275.04;
UPDATE tbl_debitnote_det SET value = 236.84, amount = 236.84, header4 = '124 / 1.91' WHERE id = 16037 and nm_memo = 'GACC/IN/1026/06259' and value = 275.04;

-- id 16044 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/1026/06239 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,40.11,rate,40.11,'GACC/IN/1026/06290',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'21 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16044 and nm_memo = 'GACC/IN/1026/06239' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 28.65, amount = 28.65, header4 = '15 / 1.91' WHERE id = 16044 and nm_memo = 'GACC/IN/1026/06239' and value = 68.76;

-- id 16045 | 36 / 1.91 | value 68.76 | amount 68.76 | GACC/IN/1026/06290 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,28.65,rate,28.65,'GACC/IN/1026/06314',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'15 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16045 and nm_memo = 'GACC/IN/1026/06290' and value = 68.76;
UPDATE tbl_debitnote_det SET value = 40.11, amount = 40.11, header4 = '21 / 1.91' WHERE id = 16045 and nm_memo = 'GACC/IN/1026/06290' and value = 68.76;

-- id 16095 | 72 / 2.10 | value 151.20 | amount 151.20 | GACC/IN/1026/06239 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,119.70,rate,119.70,'GACC/IN/1026/06290',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'57 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16095 and nm_memo = 'GACC/IN/1026/06239' and value = 151.20;
UPDATE tbl_debitnote_det SET value = 31.50, amount = 31.50, header4 = '15 / 2.10' WHERE id = 16095 and nm_memo = 'GACC/IN/1026/06239' and value = 151.20;

-- id 16114 | 216 / 2.10 | value 453.60 | amount 453.60 | GACC/IN/1026/06381 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,92.40,rate,92.40,'GACC/IN/1026/06395',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'44 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16114 and nm_memo = 'GACC/IN/1026/06381' and value = 453.60;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,14.70,rate,14.70,'GACC/IN/1026/06507',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'7 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16114 and nm_memo = 'GACC/IN/1026/06381' and value = 453.60;
UPDATE tbl_debitnote_det SET value = 346.50, amount = 346.50, header4 = '165 / 2.10' WHERE id = 16114 and nm_memo = 'GACC/IN/1026/06381' and value = 453.60;

-- id 16121 | 72 / 2.10 | value 151.20 | amount 151.20 | GACC/IN/1026/06216 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,75.60,rate,75.60,'GACC/IN/1026/06257',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'36 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16121 and nm_memo = 'GACC/IN/1026/06216' and value = 151.20;
UPDATE tbl_debitnote_det SET value = 75.60, amount = 75.60, header4 = '36 / 2.10' WHERE id = 16121 and nm_memo = 'GACC/IN/1026/06216' and value = 151.20;

-- id 16122 | 360 / 2.10 | value 756.00 | amount 756.00 | GACC/IN/1026/06290 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,474.60,rate,474.60,'GACC/IN/1026/06314',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'226 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16122 and nm_memo = 'GACC/IN/1026/06290' and value = 756.00;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,21.00,rate,21.00,'GACC/IN/1026/06519',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'10 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16122 and nm_memo = 'GACC/IN/1026/06290' and value = 756.00;
UPDATE tbl_debitnote_det SET value = 260.40, amount = 260.40, header4 = '124 / 2.10' WHERE id = 16122 and nm_memo = 'GACC/IN/1026/06290' and value = 756.00;

-- id 16123 | 144 / 2.10 | value 302.40 | amount 302.40 | GACC/IN/1026/06257 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,277.20,rate,277.20,'GACC/IN/1026/06290',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'132 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16123 and nm_memo = 'GACC/IN/1026/06257' and value = 302.40;
UPDATE tbl_debitnote_det SET value = 25.20, amount = 25.20, header4 = '12 / 2.10' WHERE id = 16123 and nm_memo = 'GACC/IN/1026/06257' and value = 302.40;

-- id 16130 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1026/06637 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,21.00,rate,21.00,'GACC/IN/1026/06674',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'10 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16130 and nm_memo = 'GACC/IN/1026/06637' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 54.60, amount = 54.60, header4 = '26 / 2.10' WHERE id = 16130 and nm_memo = 'GACC/IN/1026/06637' and value = 75.60;

-- id 16143 | 108 / 2.10 | value 226.80 | amount 226.80 | GACC/IN/1026/06258 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,73.50,rate,73.50,'GACC/IN/1026/06290',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'35 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16143 and nm_memo = 'GACC/IN/1026/06258' and value = 226.80;
UPDATE tbl_debitnote_det SET value = 153.30, amount = 153.30, header4 = '73 / 2.10' WHERE id = 16143 and nm_memo = 'GACC/IN/1026/06258' and value = 226.80;

-- id 16169 | 36 / 5.20 | value 187.20 | amount 187.20 | GACC/IN/1026/06314 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,10.40,rate,10.40,'GACC/IN/1026/06505',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 5.20',header5
 FROM tbl_debitnote_det WHERE id = 16169 and nm_memo = 'GACC/IN/1026/06314' and value = 187.20;
UPDATE tbl_debitnote_det SET value = 176.80, amount = 176.80, header4 = '34 / 5.20' WHERE id = 16169 and nm_memo = 'GACC/IN/1026/06314' and value = 187.20;

-- id 16181 | 174 / 5.20 | value 904.80 | amount 904.80 | GACC/IN/1026/06383 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,863.20,rate,863.20,'GACC/IN/1026/06497',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'166 / 5.20',header5
 FROM tbl_debitnote_det WHERE id = 16181 and nm_memo = 'GACC/IN/1026/06383' and value = 904.80;
UPDATE tbl_debitnote_det SET value = 41.60, amount = 41.60, header4 = '8 / 5.20' WHERE id = 16181 and nm_memo = 'GACC/IN/1026/06383' and value = 904.80;

-- id 16182 | 36 / 5.20 | value 187.20 | amount 187.20 | GACC/IN/1026/06497 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,10.40,rate,10.40,'GACC/IN/1026/06519',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 5.20',header5
 FROM tbl_debitnote_det WHERE id = 16182 and nm_memo = 'GACC/IN/1026/06497' and value = 187.20;
UPDATE tbl_debitnote_det SET value = 176.80, amount = 176.80, header4 = '34 / 5.20' WHERE id = 16182 and nm_memo = 'GACC/IN/1026/06497' and value = 187.20;

-- ---------- DN/NAG/1126/0984 ----------
-- id 16193 | 36 / 3.58 | value 128.88 | amount 128.88 | GACC/IN/1026/06558 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,78.76,rate,78.76,'GACC/IN/1026/06770',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'22 / 3.58',header5
 FROM tbl_debitnote_det WHERE id = 16193 and nm_memo = 'GACC/IN/1026/06558' and value = 128.88;
UPDATE tbl_debitnote_det SET value = 50.12, amount = 50.12, header4 = '14 / 3.58' WHERE id = 16193 and nm_memo = 'GACC/IN/1026/06558' and value = 128.88;

-- ---------- DN/NAG/1126/0985 ----------
-- id 16203 | 45 / 1.91 | value 85.95 | amount 85.95 | GACC/IN/1026/06554 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,26.74,rate,26.74,'GACC/IN/1026/06560',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'14 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16203 and nm_memo = 'GACC/IN/1026/06554' and value = 85.95;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,53.48,rate,53.48,'GACC/IN/1026/06718',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'28 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16203 and nm_memo = 'GACC/IN/1026/06554' and value = 85.95;
UPDATE tbl_debitnote_det SET value = 5.73, amount = 5.73, header4 = '3 / 1.91' WHERE id = 16203 and nm_memo = 'GACC/IN/1026/06554' and value = 85.95;

-- id 16212 | 108 / 2.10 | value 226.80 | amount 226.80 | GACC/IN/1026/06560 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,174.30,rate,174.30,'GACC/IN/1026/06677',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'83 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16212 and nm_memo = 'GACC/IN/1026/06560' and value = 226.80;
UPDATE tbl_debitnote_det SET value = 52.50, amount = 52.50, header4 = '25 / 2.10' WHERE id = 16212 and nm_memo = 'GACC/IN/1026/06560' and value = 226.80;

-- ---------- DN/NAG/1126/0986 ----------
-- id 16226 | 36 / 5.20 | value 187.20 | amount 187.20 | GACC/IN/1026/06557 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,62.40,rate,62.40,'GACC/IN/1026/06682',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'12 / 5.20',header5
 FROM tbl_debitnote_det WHERE id = 16226 and nm_memo = 'GACC/IN/1026/06557' and value = 187.20;
UPDATE tbl_debitnote_det SET value = 124.80, amount = 124.80, header4 = '24 / 5.20' WHERE id = 16226 and nm_memo = 'GACC/IN/1026/06557' and value = 187.20;

-- id 16229 | 36 / 5.20 | value 187.20 | amount 187.20 | GACC/IN/1026/06388 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,5.20,rate,5.20,'GACC/IN/1026/06552',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1 / 5.20',header5
 FROM tbl_debitnote_det WHERE id = 16229 and nm_memo = 'GACC/IN/1026/06388' and value = 187.20;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,5.20,rate,5.20,'GACC/IN/1026/06642',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'1 / 5.20',header5
 FROM tbl_debitnote_det WHERE id = 16229 and nm_memo = 'GACC/IN/1026/06388' and value = 187.20;
UPDATE tbl_debitnote_det SET value = 176.80, amount = 176.80, header4 = '34 / 5.20' WHERE id = 16229 and nm_memo = 'GACC/IN/1026/06388' and value = 187.20;

-- ---------- DN/NAG/1126/1007 ----------
-- id 16340 | 24 / 1.91 | value 45.84 | amount 45.84 | GACC/IN/1026/06561 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,28.65,rate,28.65,'GACC/IN/1026/06636',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'15 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16340 and nm_memo = 'GACC/IN/1026/06561' and value = 45.84;
UPDATE tbl_debitnote_det SET value = 17.19, amount = 17.19, header4 = '9 / 1.91' WHERE id = 16340 and nm_memo = 'GACC/IN/1026/06561' and value = 45.84;

-- id 16347 | 54 / 1.91 | value 103.14 | amount 103.14 | GACC/IN/1026/06549 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,3.82,rate,3.82,'GACC/IN/1026/06561',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16347 and nm_memo = 'GACC/IN/1026/06549' and value = 103.14;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,42.02,rate,42.02,'GACC/IN/1026/06640',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'22 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16347 and nm_memo = 'GACC/IN/1026/06549' and value = 103.14;
UPDATE tbl_debitnote_det SET value = 57.30, amount = 57.30, header4 = '30 / 1.91' WHERE id = 16347 and nm_memo = 'GACC/IN/1026/06549' and value = 103.14;

-- id 16350 | 65 / 2.10 | value 136.50 | amount 136.50 | GACC/IN/1026/06631 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,4.20,rate,4.20,'GACC/IN/1026/06684',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16350 and nm_memo = 'GACC/IN/1026/06631' and value = 136.50;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,14.70,rate,14.70,'GACC/IN/1026/06719',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'7 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16350 and nm_memo = 'GACC/IN/1026/06631' and value = 136.50;
UPDATE tbl_debitnote_det SET value = 117.60, amount = 117.60, header4 = '56 / 2.10' WHERE id = 16350 and nm_memo = 'GACC/IN/1026/06631' and value = 136.50;

-- ---------- DN/NAG/1126/1010 ----------
-- id 16387 | 54 / 1.91 | value 103.14 | amount 103.14 | GACC/IN/1126/06899 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,5.73,rate,5.73,'GACC/IN/1126/06975',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'3 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16387 and nm_memo = 'GACC/IN/1126/06899' and value = 103.14;
UPDATE tbl_debitnote_det SET value = 97.41, amount = 97.41, header4 = '51 / 1.91' WHERE id = 16387 and nm_memo = 'GACC/IN/1126/06899' and value = 103.14;

-- id 16394 | 12 / 2.10 | value 25.20 | amount 25.20 | GACC/IN/1126/06974 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,6.30,rate,6.30,'GACC/IN/1126/07025',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'3 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16394 and nm_memo = 'GACC/IN/1126/06974' and value = 25.20;
UPDATE tbl_debitnote_det SET value = 18.90, amount = 18.90, header4 = '9 / 2.10' WHERE id = 16394 and nm_memo = 'GACC/IN/1126/06974' and value = 25.20;

-- id 16401 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1126/06933 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,33.60,rate,33.60,'GACC/IN/1126/06977',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'16 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16401 and nm_memo = 'GACC/IN/1126/06933' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 42.00, amount = 42.00, header4 = '20 / 2.10' WHERE id = 16401 and nm_memo = 'GACC/IN/1126/06933' and value = 75.60;

-- id 16407 | 48 / 2.10 | value 100.80 | amount 100.80 | GACC/IN/1126/06894 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,65.10,rate,65.10,'GACC/IN/1126/06899',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'31 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16407 and nm_memo = 'GACC/IN/1126/06894' and value = 100.80;
UPDATE tbl_debitnote_det SET value = 35.70, amount = 35.70, header4 = '17 / 2.10' WHERE id = 16407 and nm_memo = 'GACC/IN/1126/06894' and value = 100.80;

-- ---------- DN/NAG/1126/1016 ----------
-- id 16432 | 4 / 893550 | value 3574200.00 | amount 199.16 | GEN/IN/1026/03287 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,1787100.00,rate,99.58,'GEN/IN/1126/03460',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'2 / 893550',header5
 FROM tbl_debitnote_det WHERE id = 16432 and nm_memo = 'GEN/IN/1026/03287' and value = 3574200.00;
UPDATE tbl_debitnote_det SET value = 1787100.00, amount = 99.58, header4 = '2 / 893550' WHERE id = 16432 and nm_memo = 'GEN/IN/1026/03287' and value = 3574200.00;

-- ---------- DN/NAG/1126/1028 ----------
-- id 16472 | 197 / 0.534 | value 105.20 | amount 105.20 | GACC/IN/1026/06647 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,20.83,rate,20.83,'GACC/IN/1026/06759',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'39 / 0.534',header5
 FROM tbl_debitnote_det WHERE id = 16472 and nm_memo = 'GACC/IN/1026/06647' and value = 105.20;
UPDATE tbl_debitnote_det SET value = 84.37, amount = 84.37, header4 = '158 / 0.534' WHERE id = 16472 and nm_memo = 'GACC/IN/1026/06647' and value = 105.20;

-- id 16494 | 104 / 0.872 | value 90.69 | amount 90.69 | GACC/IN/1126/06983 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,68.89,rate,68.89,'GACC/IN/1126/07064',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'79 / 0.872',header5
 FROM tbl_debitnote_det WHERE id = 16494 and nm_memo = 'GACC/IN/1126/06983' and value = 90.69;
UPDATE tbl_debitnote_det SET value = 21.80, amount = 21.80, header4 = '25 / 0.872' WHERE id = 16494 and nm_memo = 'GACC/IN/1126/06983' and value = 90.69;

-- id 16495 | 995 / 0.872 | value 867.64 | amount 867.64 | GACC/IN/1026/06658 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,132.54,rate,132.54,'GACC/IN/1126/06983',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'152 / 0.872',header5
 FROM tbl_debitnote_det WHERE id = 16495 and nm_memo = 'GACC/IN/1026/06658' and value = 867.64;
UPDATE tbl_debitnote_det SET value = 735.10, amount = 735.10, header4 = '843 / 0.872' WHERE id = 16495 and nm_memo = 'GACC/IN/1026/06658' and value = 867.64;

-- ---------- DN/NAG/1126/1040 ----------
-- id 16658 | 500 / 13668 | value 6834000.00 | amount 374.42 | GACC/IN/1126/06982 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,1640160.00,rate,89.86,'GACC/IN/1126/07270',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'120 / 13668',header5
 FROM tbl_debitnote_det WHERE id = 16658 and nm_memo = 'GACC/IN/1126/06982' and value = 6834000.00;
UPDATE tbl_debitnote_det SET value = 5193840.00, amount = 284.56, header4 = '380 / 13668' WHERE id = 16658 and nm_memo = 'GACC/IN/1126/06982' and value = 6834000.00;

-- ---------- DN/NAG/1126/1051 ----------
-- id 16876 | 48 / 1.91 | value 91.68 | amount 91.68 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,53.48,rate,53.48,'GACC/IN/1126/06898',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'28 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16876 and nm_memo = 'GACC/IN/1026/06781' and value = 91.68;
UPDATE tbl_debitnote_det SET value = 38.20, amount = 38.20, header4 = '20 / 1.91' WHERE id = 16876 and nm_memo = 'GACC/IN/1026/06781' and value = 91.68;

-- id 16879 | 24 / 1.91 | value 45.84 | amount 45.84 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,22.92,rate,22.92,'GACC/IN/1126/06876',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'12 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16879 and nm_memo = 'GACC/IN/1026/06781' and value = 45.84;
UPDATE tbl_debitnote_det SET value = 22.92, amount = 22.92, header4 = '12 / 1.91' WHERE id = 16879 and nm_memo = 'GACC/IN/1026/06781' and value = 45.84;

-- id 16880 | 24 / 1.91 | value 45.84 | amount 45.84 | GACC/IN/1126/06876 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,26.74,rate,26.74,'GACC/IN/1126/06898',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'14 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16880 and nm_memo = 'GACC/IN/1126/06876' and value = 45.84;
UPDATE tbl_debitnote_det SET value = 19.10, amount = 19.10, header4 = '10 / 1.91' WHERE id = 16880 and nm_memo = 'GACC/IN/1126/06876' and value = 45.84;

-- id 16897 | 24 / 1.91 | value 45.84 | amount 45.84 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,38.20,rate,38.20,'GACC/IN/1126/06898',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'20 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16897 and nm_memo = 'GACC/IN/1026/06781' and value = 45.84;
UPDATE tbl_debitnote_det SET value = 7.64, amount = 7.64, header4 = '4 / 1.91' WHERE id = 16897 and nm_memo = 'GACC/IN/1026/06781' and value = 45.84;

-- id 16905 | 54 / 1.91 | value 103.14 | amount 103.14 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,97.41,rate,97.41,'GACC/IN/1126/06946',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'51 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16905 and nm_memo = 'GACC/IN/1026/06781' and value = 103.14;
UPDATE tbl_debitnote_det SET value = 5.73, amount = 5.73, header4 = '3 / 1.91' WHERE id = 16905 and nm_memo = 'GACC/IN/1026/06781' and value = 103.14;

-- id 16910 | 42 / 1.91 | value 80.22 | amount 80.22 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,43.93,rate,43.93,'GACC/IN/1126/06892',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'23 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16910 and nm_memo = 'GACC/IN/1026/06781' and value = 80.22;
UPDATE tbl_debitnote_det SET value = 36.29, amount = 36.29, header4 = '19 / 1.91' WHERE id = 16910 and nm_memo = 'GACC/IN/1026/06781' and value = 80.22;

-- id 16914 | 76 / 1.91 | value 145.16 | amount 145.16 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,124.15,rate,124.15,'GACC/IN/1126/06898',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'65 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16914 and nm_memo = 'GACC/IN/1026/06781' and value = 145.16;
UPDATE tbl_debitnote_det SET value = 21.01, amount = 21.01, header4 = '11 / 1.91' WHERE id = 16914 and nm_memo = 'GACC/IN/1026/06781' and value = 145.16;

-- id 16925 | 480 / 1.91 | value 916.80 | amount 916.80 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,49.66,rate,49.66,'GACC/IN/1126/06898',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'26 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16925 and nm_memo = 'GACC/IN/1026/06781' and value = 916.80;
UPDATE tbl_debitnote_det SET value = 867.14, amount = 867.14, header4 = '454 / 1.91' WHERE id = 16925 and nm_memo = 'GACC/IN/1026/06781' and value = 916.80;

-- id 16928 | 144 / 1.91 | value 275.04 | amount 275.04 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,183.36,rate,183.36,'GACC/IN/1126/06898',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'96 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16928 and nm_memo = 'GACC/IN/1026/06781' and value = 275.04;
UPDATE tbl_debitnote_det SET value = 91.68, amount = 91.68, header4 = '48 / 1.91' WHERE id = 16928 and nm_memo = 'GACC/IN/1026/06781' and value = 275.04;

-- id 16935 | 12 / 1.91 | value 22.92 | amount 22.92 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,11.46,rate,11.46,'GACC/IN/1126/06873',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'6 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16935 and nm_memo = 'GACC/IN/1026/06781' and value = 22.92;
UPDATE tbl_debitnote_det SET value = 11.46, amount = 11.46, header4 = '6 / 1.91' WHERE id = 16935 and nm_memo = 'GACC/IN/1026/06781' and value = 22.92;

-- id 16936 | 65 / 1.91 | value 124.15 | amount 124.15 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,63.03,rate,63.03,'GACC/IN/1126/06898',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'33 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16936 and nm_memo = 'GACC/IN/1026/06781' and value = 124.15;
UPDATE tbl_debitnote_det SET value = 61.12, amount = 61.12, header4 = '32 / 1.91' WHERE id = 16936 and nm_memo = 'GACC/IN/1026/06781' and value = 124.15;

-- id 16937 | 12 / 1.91 | value 22.92 | amount 22.92 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,11.46,rate,11.46,'GACC/IN/1126/06898',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'6 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16937 and nm_memo = 'GACC/IN/1026/06781' and value = 22.92;
UPDATE tbl_debitnote_det SET value = 11.46, amount = 11.46, header4 = '6 / 1.91' WHERE id = 16937 and nm_memo = 'GACC/IN/1026/06781' and value = 22.92;

-- id 16949 | 230 / 1.91 | value 439.30 | amount 439.30 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,202.46,rate,202.46,'GACC/IN/1126/06873',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'106 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16949 and nm_memo = 'GACC/IN/1026/06781' and value = 439.30;
UPDATE tbl_debitnote_det SET value = 236.84, amount = 236.84, header4 = '124 / 1.91' WHERE id = 16949 and nm_memo = 'GACC/IN/1026/06781' and value = 439.30;

-- id 16970 | 48 / 1.91 | value 91.68 | amount 91.68 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,49.66,rate,49.66,'GACC/IN/1126/06892',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'26 / 1.91',header5
 FROM tbl_debitnote_det WHERE id = 16970 and nm_memo = 'GACC/IN/1026/06781' and value = 91.68;
UPDATE tbl_debitnote_det SET value = 42.02, amount = 42.02, header4 = '22 / 1.91' WHERE id = 16970 and nm_memo = 'GACC/IN/1026/06781' and value = 91.68;

-- id 16984 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,48.30,rate,48.30,'GACC/IN/1126/06935',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'23 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16984 and nm_memo = 'GACC/IN/1026/06781' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 27.30, amount = 27.30, header4 = '13 / 2.10' WHERE id = 16984 and nm_memo = 'GACC/IN/1026/06781' and value = 75.60;

-- id 16997 | 160 / 2.10 | value 336.00 | amount 336.00 | GACC/IN/1126/06892 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,258.30,rate,258.30,'GACC/IN/1126/06946',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'123 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 16997 and nm_memo = 'GACC/IN/1126/06892' and value = 336.00;
UPDATE tbl_debitnote_det SET value = 77.70, amount = 77.70, header4 = '37 / 2.10' WHERE id = 16997 and nm_memo = 'GACC/IN/1126/06892' and value = 336.00;

-- id 17002 | 12 / 2.10 | value 25.20 | amount 25.20 | GACC/IN/1126/06953 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,23.10,rate,23.10,'GACC/IN/1126/06973',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'11 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 17002 and nm_memo = 'GACC/IN/1126/06953' and value = 25.20;
UPDATE tbl_debitnote_det SET value = 2.10, amount = 2.10, header4 = '1 / 2.10' WHERE id = 17002 and nm_memo = 'GACC/IN/1126/06953' and value = 25.20;

-- id 17005 | 24 / 2.10 | value 50.40 | amount 50.40 | GACC/IN/1026/06781 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,8.40,rate,8.40,'GACC/IN/1126/06935',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'4 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 17005 and nm_memo = 'GACC/IN/1026/06781' and value = 50.40;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,25.20,rate,25.20,'GACC/IN/1126/06953',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'12 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 17005 and nm_memo = 'GACC/IN/1026/06781' and value = 50.40;
UPDATE tbl_debitnote_det SET value = 16.80, amount = 16.80, header4 = '8 / 2.10' WHERE id = 17005 and nm_memo = 'GACC/IN/1026/06781' and value = 50.40;

-- id 17006 | 143 / 2.10 | value 300.30 | amount 300.30 | GACC/IN/1126/06935 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,46.20,rate,46.20,'GACC/IN/1126/06953',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'22 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 17006 and nm_memo = 'GACC/IN/1126/06935' and value = 300.30;
UPDATE tbl_debitnote_det SET value = 254.10, amount = 254.10, header4 = '121 / 2.10' WHERE id = 17006 and nm_memo = 'GACC/IN/1126/06935' and value = 300.30;

-- id 17019 | 92 / 2.10 | value 193.20 | amount 193.20 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,149.10,rate,149.10,'GACC/IN/1126/06978',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'71 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 17019 and nm_memo = 'GACC/IN/1026/06781' and value = 193.20;
UPDATE tbl_debitnote_det SET value = 44.10, amount = 44.10, header4 = '21 / 2.10' WHERE id = 17019 and nm_memo = 'GACC/IN/1026/06781' and value = 193.20;

-- id 17029 | 335 / 2.10 | value 703.50 | amount 703.50 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,33.60,rate,33.60,'GACC/IN/1126/06978',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'16 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 17029 and nm_memo = 'GACC/IN/1026/06781' and value = 703.50;
UPDATE tbl_debitnote_det SET value = 669.90, amount = 669.90, header4 = '319 / 2.10' WHERE id = 17029 and nm_memo = 'GACC/IN/1026/06781' and value = 703.50;

-- id 17054 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1026/06781 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,14.70,rate,14.70,'GACC/IN/1126/06873',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'7 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 17054 and nm_memo = 'GACC/IN/1026/06781' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 60.90, amount = 60.90, header4 = '29 / 2.10' WHERE id = 17054 and nm_memo = 'GACC/IN/1026/06781' and value = 75.60;

-- id 17055 | 36 / 2.10 | value 75.60 | amount 75.60 | GACC/IN/1126/06873 -> 2 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,65.10,rate,65.10,'GACC/IN/1126/07024',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'31 / 2.10',header5
 FROM tbl_debitnote_det WHERE id = 17055 and nm_memo = 'GACC/IN/1126/06873' and value = 75.60;
UPDATE tbl_debitnote_det SET value = 10.50, amount = 10.50, header4 = '5 / 2.10' WHERE id = 17055 and nm_memo = 'GACC/IN/1126/06873' and value = 75.60;

-- id 17069 | 144 / 4.22 | value 607.68 | amount 607.68 | GACC/IN/1126/06973 -> 3 BPB
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,248.98,rate,248.98,'GACC/IN/1126/07027',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'59 / 4.22',header5
 FROM tbl_debitnote_det WHERE id = 17069 and nm_memo = 'GACC/IN/1126/06973' and value = 607.68;
INSERT INTO tbl_debitnote_det (no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,value,rate,amount,nm_memo,no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,header4,header5)
 SELECT no_dn,deskripsi,supplier,customer,supplier_invoice,header1,header2,header3,257.42,rate,257.42,'GACC/IN/1126/07076',no_coa,id_memo_det,id_invoice_exim,no_invoice_exim,'61 / 4.22',header5
 FROM tbl_debitnote_det WHERE id = 17069 and nm_memo = 'GACC/IN/1126/06973' and value = 607.68;
UPDATE tbl_debitnote_det SET value = 101.28, amount = 101.28, header4 = '24 / 4.22' WHERE id = 17069 and nm_memo = 'GACC/IN/1126/06973' and value = 607.68;

COMMIT;

-- ============================================================================
-- PEMERIKSAAN 1 - total tiap DN TIDAK BOLEH bergeser, dan jumlah BPB yang
-- terpakai harus sama dengan jumlah BPB di request-nya.
-- ============================================================================
SELECT no_dn, ROUND(SUM(value),2) total_value, ROUND(SUM(amount),2) total_amount,
       COUNT(*) baris, COUNT(DISTINCT nm_memo) bpb_terpakai
  FROM tbl_debitnote_det
 WHERE no_dn IN ('DN/NAG/1026/0897','DN/NAG/1026/0898','DN/NAG/1026/0899','DN/NAG/1026/0900','DN/NAG/1026/0903','DN/NAG/1026/0904','DN/NAG/1026/0905','DN/NAG/1026/0907','DN/NAG/1026/0908','DN/NAG/1026/0918','DN/NAG/1026/0931','DN/NAG/1026/0945','DN/NAG/1026/0947','DN/NAG/1026/0948','DN/NAG/1126/0973','DN/NAG/1126/0981','DN/NAG/1126/0982','DN/NAG/1126/0984','DN/NAG/1126/0985','DN/NAG/1126/0986','DN/NAG/1126/1007','DN/NAG/1126/1010','DN/NAG/1126/1016','DN/NAG/1126/1028','DN/NAG/1126/1040','DN/NAG/1126/1051')
   AND id_memo_det = '' AND nm_memo <> ''
 GROUP BY no_dn ORDER BY no_dn;
-- Harus sama persis dengan daftar ini:
--   no_dn            | total_value | total_amount | baris | bpb_terpakai
--   DN/NAG/1026/0897 |        874.56 |       874.56 |     8 | 6
--   DN/NAG/1026/0898 |       8297.12 |      8297.12 |     7 | 7
--   DN/NAG/1026/0899 |       2493.85 |      2493.85 |    26 | 15
--   DN/NAG/1026/0900 |      12868.50 |     12868.50 |    43 | 15
--   DN/NAG/1026/0903 |      30838.85 |     30838.85 |   150 | 39
--   DN/NAG/1026/0904 |      10860.99 |     10860.99 |    47 | 23
--   DN/NAG/1026/0905 |      11086.32 |     11086.32 |    27 | 12
--   DN/NAG/1026/0907 |      11038.92 |     11038.92 |    22 | 15
--   DN/NAG/1026/0908 |        401.10 |       401.10 |     7 | 3
--   DN/NAG/1026/0918 |      10123.12 |     10123.12 |    28 | 9
--   DN/NAG/1026/0931 |        313.14 |       313.14 |     4 | 2
--   DN/NAG/1026/0945 |        469.20 |       469.20 |     7 | 4
--   DN/NAG/1026/0947 |    6325760.00 |       348.74 |     4 | 2
--   DN/NAG/1026/0948 |       9273.28 |      9273.28 |     8 | 5
--   DN/NAG/1126/0973 |      10094.19 |     10094.19 |    16 | 5
--   DN/NAG/1126/0981 |        244.65 |       244.65 |     2 | 2
--   DN/NAG/1126/0982 |      40821.45 |     40821.45 |   219 | 44
--   DN/NAG/1126/0984 |        706.32 |       706.32 |    10 | 4
--   DN/NAG/1126/0985 |       2582.85 |      2582.85 |    26 | 8
--   DN/NAG/1126/0986 |       1638.72 |      1638.72 |    12 | 10
--   DN/NAG/1126/1007 |       1468.56 |      1468.56 |    21 | 10
--   DN/NAG/1126/1010 |       3177.52 |      3177.52 |    41 | 16
--   DN/NAG/1126/1016 |   13189575.00 |       734.96 |     4 | 2
--   DN/NAG/1126/1028 |       4090.18 |      4090.19 |    33 | 6
--   DN/NAG/1126/1040 |   16472000.00 |       902.47 |     3 | 3
--   DN/NAG/1126/1051 |      28962.07 |     28962.07 |   243 | 30

-- ============================================================================
-- PEMERIKSAAN 2 - harus TIDAK menghasilkan baris apa pun: tidak ada lagi DN
-- di cakupan ini yang jumlah BPB-nya di request lebih banyak daripada yang
-- benar-benar tercatat di barisnya.
-- ============================================================================
SELECT h.no_dn, COUNT(DISTINCT r.no_bpb) bpb_request,
       (SELECT COUNT(DISTINCT d.nm_memo) FROM tbl_debitnote_det d
         WHERE d.no_dn = h.no_dn AND d.nm_memo <> '') bpb_dn
  FROM req_dn_h h JOIN req_dn r ON r.no_req = h.no_req
 WHERE h.no_dn IN ('DN/NAG/1026/0897','DN/NAG/1026/0898','DN/NAG/1026/0899','DN/NAG/1026/0900','DN/NAG/1026/0903','DN/NAG/1026/0904','DN/NAG/1026/0905','DN/NAG/1026/0907','DN/NAG/1026/0908','DN/NAG/1026/0918','DN/NAG/1026/0931','DN/NAG/1026/0945','DN/NAG/1026/0947','DN/NAG/1026/0948','DN/NAG/1126/0973','DN/NAG/1126/0981','DN/NAG/1126/0982','DN/NAG/1126/0984','DN/NAG/1126/0985','DN/NAG/1126/0986','DN/NAG/1126/1007','DN/NAG/1126/1010','DN/NAG/1126/1016','DN/NAG/1126/1028','DN/NAG/1126/1040','DN/NAG/1126/1051')
   AND h.cancel_by IS NULL AND r.no_bpb <> ''
 GROUP BY h.no_dn HAVING bpb_request > bpb_dn;

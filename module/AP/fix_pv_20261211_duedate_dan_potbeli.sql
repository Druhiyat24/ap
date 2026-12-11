-- ============================================================================
-- DUA PERBAIKAN DATA PV  (dibuat 11 Des 2026, diminta pemakai)
--
--   BAGIAN A  PV-AP/REG/NAK/2026/12/03054 - due date jadi 25 Desember 2026
--   BAGIAN B  PV-AP/INS/NAG/2026/12/00006 - tambah potongan pembelian USD 3.200
--
-- Kedua dokumen masih FIRST APPROVED (belum second approve, belum dibayar) dan
-- bertanggal Desember 2026 - periode Open. Tidak ada periode tertutup yang
-- tersentuh.
--
-- BOLEH DIJALANKAN ULANG. Tiap pernyataan dikunci pada NILAI LAMA, jadi jalan
-- kedua kalinya mengubah 0 baris. Di Bagian B urutannya WAJIB: INSERT dulu,
-- baru UPDATE - itu yang membuat penjaganya bekerja.
--
-- Jalankan di: signalbit_erp (produksi)
-- ============================================================================


-- ===========================================================================
-- BAGIAN A - DUE DATE PV-AP/REG/NAK/2026/12/03054
--
-- Sekarang 25 Nov 2026, diminta jadi 25 Des 2026. Due date tersimpan di DUA
-- tempat dan keduanya dipakai laporan - form PV sendiri menulis ke dua-duanya,
-- jadi kalau cuma satu yang diubah, Aging/Kartu Hutang bisa berbeda dgn layar
-- PV-nya.
--
--   kontrabon_h.tgl_tempo   1 baris  (kepala dokumen)
--   kontrabon.tgl_tempo     3 baris  (per BPB: 03493, 03494, 03495)
--
-- dsb_ap_kbon.due_date SENGAJA TIDAK diubah: tabel itu DIHAPUS SELURUHNYA lalu
-- dibangun ulang tiap kali Dashboard AP dibuka (dashboard-kbon.php), jadi
-- mengubahnya percuma - ia akan ikut benar sendiri.
--
-- TIDAK TERMASUK: rencana bayar PPU/1226/00004 untuk PV ini masih 17 Des 2026.
-- Itu tanggal RENCANA, bukan due date - tidak diubah karena tidak diminta.
-- ===========================================================================

-- A1. SEBELUM - harus memperlihatkan 4 baris bertanggal 2026-11-25
SELECT 'kontrabon_h' tabel, no_kbon, '-' no_bpb, tgl_tempo, status
  FROM kontrabon_h WHERE no_kbon = 'PV-AP/REG/NAK/2026/12/03054'
UNION ALL
SELECT 'kontrabon', no_kbon, no_bpb, tgl_tempo, status
  FROM kontrabon   WHERE no_kbon = 'PV-AP/REG/NAK/2026/12/03054';

-- A2. kepala dokumen                                        (harus 1 baris)
UPDATE kontrabon_h
   SET tgl_tempo = '2026-12-25'
 WHERE no_kbon = 'PV-AP/REG/NAK/2026/12/03054'
   AND tgl_tempo = '2026-11-25';

-- A3. rincian per BPB                                       (harus 3 baris)
UPDATE kontrabon
   SET tgl_tempo = '2026-12-25'
 WHERE no_kbon = 'PV-AP/REG/NAK/2026/12/03054'
   AND tgl_tempo = '2026-11-25';

-- A4. SESUDAH - keempat baris harus 2026-12-25
SELECT 'kontrabon_h' tabel, no_kbon, '-' no_bpb, tgl_tempo, status
  FROM kontrabon_h WHERE no_kbon = 'PV-AP/REG/NAK/2026/12/03054'
UNION ALL
SELECT 'kontrabon', no_kbon, no_bpb, tgl_tempo, status
  FROM kontrabon   WHERE no_kbon = 'PV-AP/REG/NAK/2026/12/03054';


-- ===========================================================================
-- BAGIAN B - POTONGAN PEMBELIAN USD 3.200 DI PV-AP/INS/NAG/2026/12/00006
--
-- ANTORCHA ENTERPRISE PTE.LTD, USD, kurs 18.407, 10 kali cicilan.
-- Sekarang: subtotal 56.700, total 56.700, cicilan 10 x 5.670.
-- Diminta  : potongan pembelian 3.200  ->  yang dibayar 53.500,
--                                          cicilan 10 x 5.350.
--
-- BENTUKNYA MENIRU DOKUMEN NYATA, BUKAN KARANGAN. Dicocokkan ke
-- PV-AP/REG/NAG/2026/11/02793-REV_01 yang potongan pembeliannya 944.384:
--   potongan.pot_beli    = +944.384   (positif)
--   potongan.jml_potong  = -944.384   (negatif, kebalikannya)
--   kontrabon_h.subtotal = 7.888.384  (TETAP KOTOR, tidak dikurangi)
--   kontrabon_h.total    = 6.944.000  (bersih)
--   kontrabon.subtotal   = 7.888.384  (rincian per BPB TETAP KOTOR)
--   jurnal: Cr 5.97.02 BEBAN SELISIH HARGA sebesar potongannya,
--           cost center ikut aturan form: NAG -> DEP24SUB001 MANAGEMENT FACTORY
--
-- CATATAN PENTING TENTANG KOLOM "DPP" DI TABEL CICILAN
--   Di menu PV Installment, kolom DPP tiap cicilan = subtotal KOTOR dibagi
--   jumlah cicilan - bukan nilai bersihnya (lihat buatTabelCicilan() di
--   pv_installment.php: dpp dibaca dari inst_subtotal_h). Potongannya tampil
--   di kolom Potongan tersendiri.
--   Jadi sesudah berkas ini: DPP tetap 5.670, Potongan -320, Total 5.350.
--   Jumlahnya: DPP 56.700, Potongan -3.200, Total 53.500 - persis seperti
--   yang diminta, dan persis seperti kalau PV-nya diketik ulang lewat form.
--
-- KENAPA SISI GR TIDAK IKUT DIKURANGI
--   Jurnal BPB GEN/IN/1126/03501 mengkredit 2.10.07 sebesar USD 56.700 (kurs
--   18.135). Debit GR di PV harus tetap 56.700 supaya saldo GR mesin itu
--   betul-betul nol. Yang berkurang utangnya; selisih 3.200 masuk 5.97.02.
--
-- JURNALNYA TETAP BALANCE, dan selisih kursnya TIDAK berubah:
--   sebelum  Dr 2.10.07 1.028.254.500 + Dr 8.52.02 15.422.400
--            Cr 2.11.07 1.043.676.900
--   sesudah  Dr 2.10.07 1.028.254.500 + Dr 8.52.02 15.422.400
--            Cr 2.11.07   984.774.500 + Cr 5.97.02   58.902.400
--   53.500 x 18.407 = 984.774.500 ; 3.200 x 18.407 = 58.902.400
--   dan 984.774.500 + 58.902.400 = 1.043.676.900 - sama persis dgn semula,
--   karena dua-duanya dinilai dgn kurs kepala yang sama.
-- ===========================================================================

-- B1. SEBELUM
SELECT 'kontrabon_h' bagian, subtotal, tax, total, balance, curr, rate, status
  FROM kontrabon_h WHERE no_kbon = 'PV-AP/INS/NAG/2026/12/00006';

SELECT 'potongan' bagian, pot_beli, jml_potong, jml_return, status
  FROM potongan WHERE no_kbon = 'PV-AP/INS/NAG/2026/12/00006';

SELECT 'cicilan' bagian, COUNT(*) baris,
       ROUND(SUM(dpp),2) dpp, ROUND(SUM(potongan),2) potongan, ROUND(SUM(total),2) total
  FROM kontrabon_h_installment_detail WHERE no_kbon = 'PV-AP/INS/NAG/2026/12/00006';

SELECT 'jurnal' bagian, no_coa, nama_coa, curr, rate, debit, credit, debit_idr, credit_idr
  FROM tbl_list_journal WHERE no_journal = 'PV-AP/INS/NAG/2026/12/00006' ORDER BY id;


-- ---------------------------------------------------------------------------
-- B2. BARIS JURNAL BARU: Cr 5.97.02 BEBAN SELISIH HARGA      (harus 1 baris)
--
--     Dibuat lewat INSERT .. SELECT dari baris utangnya sendiri, jadi seluruh
--     kolom lain (tanggal, keterangan, create_by, approve_by, profit_center,
--     supplier, status) pasti sama persis - tidak ada yang ketinggalan karena
--     lupa diketik. Yang diganti cuma COA, cost center dan nilainya.
--
--     Dikunci pada credit = 56700 (nilai LAMA), jadi sesudah B3 jalan,
--     menjalankan ulang berkas ini tidak membuat baris kembar.
-- ---------------------------------------------------------------------------
INSERT INTO tbl_list_journal
      (no_journal, tgl_journal, type_journal, no_coa, nama_coa, no_costcenter,
       nama_costcenter, reff_doc, reff_date, faktur_pajak, tgl_faktur_pajak,
       buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr, status,
       keterangan, create_by, create_date, approve_by, approve_date, cancel_by,
       cancel_date, created_at, updated_at, profit_center, supplier)
SELECT no_journal, tgl_journal, type_journal,
       '5.97.02', 'BEBAN SELISIH HARGA', 'DEP24SUB001',
       'MANAGEMENT FACTORY', reff_doc, reff_date, faktur_pajak, tgl_faktur_pajak,
       buyer, no_ws, curr, rate,
       0.0000, 3200.0000, 0.00, 58902400.00, status,
       keterangan, create_by, create_date, approve_by, approve_date, cancel_by,
       cancel_date, created_at, updated_at, profit_center, supplier
  FROM tbl_list_journal
 WHERE no_journal = 'PV-AP/INS/NAG/2026/12/00006'
   AND no_coa = '2.11.07' AND credit = 56700.0000;

-- B3. baris utang dikecilkan jadi bersih               (harus 1 baris)
UPDATE tbl_list_journal
   SET credit = 53500.0000, credit_idr = 984774500.00
 WHERE no_journal = 'PV-AP/INS/NAG/2026/12/00006'
   AND no_coa = '2.11.07' AND credit = 56700.0000;

-- B4. tabel potongan                                   (harus 1 baris)
UPDATE potongan
   SET pot_beli = 3200.00, jml_potong = -3200.00
 WHERE no_kbon = 'PV-AP/INS/NAG/2026/12/00006'
   AND pot_beli = 0.00;

-- B5. kepala PV: subtotal TETAP kotor, total & balance jadi bersih
--                                                      (harus 1 baris)
UPDATE kontrabon_h
   SET total = 53500.00, balance = 53500.00
 WHERE no_kbon = 'PV-AP/INS/NAG/2026/12/00006'
   AND total = 56700.00;

-- B6. kesepuluh cicilan: DPP tetap kotor, potongan -320, total 5.350
--                                                      (harus 10 baris)
UPDATE kontrabon_h_installment_detail
   SET potongan = -320.00, total = 5350.00
 WHERE no_kbon = 'PV-AP/INS/NAG/2026/12/00006'
   AND total = 5670.00;

-- B7. rencana bayar yang sudah telanjur dibuat (PPU/1226/00004) ikut menyusut
--     - cicilan 001, 002 dan 003                       (harus 3 baris)
UPDATE ap_payment_plan_det
   SET amount = 5350.00
 WHERE no_kbon LIKE 'PV-AP/INS/NAG/2026/12/00006-%'
   AND amount = 5670.00;


-- ---------------------------------------------------------------------------
-- B8. SESUDAH - periksa semuanya
-- ---------------------------------------------------------------------------
-- 8a. jurnalnya HARUS tetap balance: selisih 0,00
SELECT ROUND(SUM(debit_idr),2)  total_debit_idr,
       ROUND(SUM(credit_idr),2) total_credit_idr,
       ROUND(SUM(debit_idr) - SUM(credit_idr),2) selisih
  FROM tbl_list_journal
 WHERE no_journal = 'PV-AP/INS/NAG/2026/12/00006' AND status <> 'Cancel';

-- 8b. empat baris jurnal, nilainya seperti di catatan kepala berkas
SELECT no_coa, nama_coa, no_costcenter, curr, rate, debit, credit, debit_idr, credit_idr
  FROM tbl_list_journal WHERE no_journal = 'PV-AP/INS/NAG/2026/12/00006' ORDER BY no_coa;

-- 8c. kepala + potongan: subtotal 56.700, pot_beli 3.200, total 53.500
SELECT h.subtotal, p.pot_beli, p.jml_potong, h.total, h.balance,
       ROUND(h.subtotal - p.pot_beli - h.total, 2) harus_nol
  FROM kontrabon_h h JOIN potongan p ON p.no_kbon = h.no_kbon
 WHERE h.no_kbon = 'PV-AP/INS/NAG/2026/12/00006';

-- 8d. cicilan: 10 baris, DPP 56.700, potongan -3.200, total 53.500
SELECT COUNT(*) baris, ROUND(SUM(dpp),2) dpp, ROUND(SUM(potongan),2) potongan,
       ROUND(SUM(total),2) total,
       ROUND(SUM(dpp) + SUM(potongan) - SUM(total), 2) harus_nol
  FROM kontrabon_h_installment_detail WHERE no_kbon = 'PV-AP/INS/NAG/2026/12/00006';

-- 8e. tidak ada baris 5.97.02 kembar - harus KOSONG (0 baris)
SELECT no_coa, COUNT(*) jumlah_baris
  FROM tbl_list_journal
 WHERE no_journal = 'PV-AP/INS/NAG/2026/12/00006'
 GROUP BY no_coa HAVING COUNT(*) <> 1;

-- 8f. rencana bayar
SELECT no_kbon, plan_date, curr, amount FROM ap_payment_plan_det
 WHERE no_kbon LIKE 'PV-AP/INS/NAG/2026/12/00006-%' ORDER BY no_kbon;

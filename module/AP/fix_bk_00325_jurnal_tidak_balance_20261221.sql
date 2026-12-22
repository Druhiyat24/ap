/* ============================================================================
   BK/BCA1979/NAG/1226/00325 - JURNAL TIDAK BALANCE 14.525.955,16.

   Dilaporkan pemakai 21 Des 2026. Dokumen dibuat 21 Des 2026 16:12:52 oleh
   gabby, membayar DUA PV milik APL LOGISTICS, PT:

     PV/NAG/1226/00113   783.710,00   <- yang memang mau dibayar
     PV/NAG/1226/00007        0,00    <- SUDAH LUNAS, ikut tercentang

   PV/NAG/1226/00007 sebetulnya sudah lunas penuh di
   BK/BCA1979/NAG/1226/00034 (Approved, 3 Des 2026). Yang membuatnya masih
   muncul di "Cari PV" adalah SELISIH PEMBULATAN: nilai PV dihitung dari
   tbl_pv tanpa pembulatan (14.525.955,161) sedangkan yang sudah dibayar
   dibaca dari b_bankout_det.total yang bertipe double(16,2) (14.525.955,16),
   jadi sisanya 0,001 - lebih besar dari nol, walaupun di layar tertulis 0,00.

   Amount-nya diisi 0, dan pemeriksa balance di layar memang hanya menghitung
   Amount yang diketik, jadi di layar terlihat balance. Tetapi untuk
   type_pv = 'Biaya' jurnalnya dibuat dari SELURUH isi PV di tbl_pv tanpa
   melihat Amount, sehingga PV yang Amount-nya 0 tetap terposting penuh
   14.525.955,16 TANPA lawan baris bank.

   Baris bank (Cr 1.10.01) hanya 783.710,00 = PV/NAG/1226/00113 saja.

   Dokumennya masih Draft, jadi belum masuk buku besar. Periode Des 2026 Open.

   Penyebabnya sudah ditutup di kode (penjaga Amount <= 0 di
   bank-out/save_pv.php + saringan sisa dibulatkan di bank-out/get_pv_ajax.php),
   jadi berkas ini hanya merapikan satu dokumen yang telanjur.

   JALANKAN BERURUTAN. Bagian 1 & 2 hanya melihat/menyalin; yang mengubah
   cuma bagian 3.
   ============================================================================ */

/* ---------------------------------------------------------------------------
   1. LIHAT DULU - harus 14 baris, sembilan di antaranya ber-reff
      PV/NAG/1226/00007.
   --------------------------------------------------------------------------- */
select id, type_journal, no_coa, nama_coa, no_costcenter, reff_doc,
       debit_idr, credit_idr, status, keterangan
  from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00325'
   and status not in ('Updated','Cancel')
 order by id;

/* Selisihnya harus 14525955.16 SEBELUM dirapikan. */
select count(*) baris,
       round(sum(debit_idr),2) debit,
       round(sum(credit_idr),2) credit,
       round(sum(debit_idr) - sum(credit_idr),2) selisih
  from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00325'
   and status not in ('Updated','Cancel');
/* Harapannya: 14 | 15590576.45 | 1064621.29 | 14525955.16 */

/* Baris PV yang nilainya nol - inilah yang seharusnya tidak pernah ikut. */
select id, no_reff, dpp, ppn, pph, total, for_balance, profit_center, type_pv
  from b_bankout_det
 where no_bankout = 'BK/BCA1979/NAG/1226/00325'
 order by id;
/* Harapannya dua baris: 17806 PV/NAG/1226/00007 semuanya 0.00,
                         17807 PV/NAG/1226/00113 total 783710.00 */

/* ---------------------------------------------------------------------------
   2. SALIN DULU yang mau dihapus - supaya bisa dikembalikan kalau keliru.
   --------------------------------------------------------------------------- */
create table if not exists tbl_list_journal_bak_00325_20261221 like tbl_list_journal;

insert into tbl_list_journal_bak_00325_20261221
select * from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00325'
   and reff_doc   = 'PV/NAG/1226/00007';

/* Harus 9. */
select count(*) tersalin, round(sum(debit_idr) - sum(credit_idr),2) netto
  from tbl_list_journal_bak_00325_20261221;
/* Harapannya: 9 | 14525955.16 */

create table if not exists b_bankout_det_bak_00325_20261221 like b_bankout_det;

insert into b_bankout_det_bak_00325_20261221
select * from b_bankout_det
 where no_bankout = 'BK/BCA1979/NAG/1226/00325'
   and no_reff    = 'PV/NAG/1226/00007';

/* Harus 1. */
select count(*) tersalin from b_bankout_det_bak_00325_20261221;

/* ---------------------------------------------------------------------------
   3. BUANG BARIS PV YANG SUDAH LUNAS.

   Syaratnya ditulis lengkap, bukan hanya id: kalau salah satu id ternyata
   bukan baris yang dimaksud (mis. berkas ini dijalankan di basis data lain),
   DELETE-nya tidak kena apa-apa, bukan menghapus baris yang salah.
   --------------------------------------------------------------------------- */

/* 3a. Sembilan baris jurnal PV/NAG/1226/00007. */
delete from tbl_list_journal
 where id in (1179900, 1179901, 1179902, 1179903,
              1179904, 1179905, 1179906, 1179907, 1179908)
   and no_journal   = 'BK/BCA1979/NAG/1226/00325'
   and type_journal = 'Payment Voucher'
   and reff_doc     = 'PV/NAG/1226/00007'
   and status       = 'Draft';
/* Harus "9 rows affected". Kalau 0, BERHENTI - jangan diulang, lapor dulu. */

/* 3b. Baris detail PV-nya, supaya PV/NAG/1226/00007 tidak lagi tercatat
       ikut dibayar di dokumen ini. Nilainya memang 0,00 jadi tidak mengubah
       perhitungan sisa utang PV mana pun - hanya membersihkan. */
delete from b_bankout_det
 where id          = 17806
   and no_bankout  = 'BK/BCA1979/NAG/1226/00325'
   and no_reff     = 'PV/NAG/1226/00007'
   and type_pv     = 'Biaya'
   and total       = 0
   and for_balance = 0;
/* Harus "1 row affected". */

/* ---------------------------------------------------------------------------
   4. PERIKSA HASILNYA - harus 5 baris dan selisih 0.
   --------------------------------------------------------------------------- */
select count(*) baris,
       round(sum(debit_idr),2) debit,
       round(sum(credit_idr),2) credit,
       round(sum(debit_idr) - sum(credit_idr),2) selisih
  from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00325'
   and status not in ('Updated','Cancel');
/* Harapannya: 5 | 798090.00 | 798090.00 | 0.00 */

select id, no_coa, nama_coa, no_costcenter, reff_doc, debit_idr, credit_idr, keterangan
  from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00325'
   and status not in ('Updated','Cancel')
 order by id;
/* Harapannya:
     1.10.01  BCA 008-997-1979     Cr    783.710,00
     2.18.02  UTANG LAIN-LAIN      Dr    719.000,00   PV/NAG/1226/00113
     2.52.05  PAJAK MASIH HARUS    Cr     14.380,00   PV/NAG/1226/00113
     2.18.02  UTANG LAIN-LAIN      Dr     79.090,00   PV/NAG/1226/00113
     8.53.01  PEMBULATAN            -          0,00
*/

/* Header dan b_reportbank TIDAK diubah: amount-nya memang sudah 783.710,00,
   sesuai PV/NAG/1226/00113 saja. Begitu juga tbl_pv_h.outstanding - jalur
   create tidak pernah menyentuhnya, dan Amount PV 00007 nol. */
select no_bankout, amount, outstanding, status from b_bankout_h
 where no_bankout = 'BK/BCA1979/NAG/1226/00325';

/* ---------------------------------------------------------------------------
   5. KALAU TERNYATA KELIRU - kembalikan.
   --------------------------------------------------------------------------- */
-- insert into tbl_list_journal select * from tbl_list_journal_bak_00325_20261221;
-- insert into b_bankout_det   select * from b_bankout_det_bak_00325_20261221;

/* Tabel salinannya boleh dihapus kalau hasilnya sudah dipastikan benar:
   -- drop table tbl_list_journal_bak_00325_20261221;
   -- drop table b_bankout_det_bak_00325_20261221;
*/

/* ============================================================================
   BK/BCA1979/NAG/1226/00284 - JURNAL "Payment Voucher (Rev 1)" DOBEL.

   Dilaporkan pemakai 21 Des 2026. Dokumen diedit 17 Des 2026 15:10:28; hasil
   editnya memposting seluruh isi PV/NAG/1226/00086 DUA KALI, karena query
   jurnal di update_bankout_pv.php tidak menyaring profit center sedangkan
   perulangannya jalan sekali per profit center (NAG + NAK).

   Akibatnya jurnal aktif jadi 12 baris (seharusnya 8) dan TIDAK BALANCE
   sebesar 279.788.447,00 - persis seluruh nilai PV-nya.

   EMPAT BARIS PALING BAWAH yang dihapus (id 1176305-1176308):
     2.51.01  249.178.710,03  TAGIHAN LISTRIK ... - GARMENT
     2.51.01   30.596.736,97  TAGIHAN LISTRIK ... - KNITTING
     8.51.01       10.000,00  BIAYA MATERAI
     8.51.01        3.000,00  BIAYA ADM
   Kembarannya (id 1176298-1176301) DIPERTAHANKAN.

   Dokumennya masih Draft, jadi belum masuk buku besar. Periode Des 2026 Open.

   Penyebabnya sudah ditutup di kode (update_bankout_pv.php), jadi berkas ini
   hanya merapikan satu dokumen yang telanjur - bukan perbaikan berulang.

   JALANKAN BERURUTAN. Bagian 1 & 2 hanya melihat; yang mengubah cuma bagian 3.
   ============================================================================ */

/* ---------------------------------------------------------------------------
   1. LIHAT DULU - harus muncul 12 baris, empat terakhir kembar.
   --------------------------------------------------------------------------- */
select id, type_journal, no_coa, no_costcenter, reff_doc,
       debit_idr, credit_idr, status, keterangan
  from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00284'
   and status not in ('Updated','Cancel')
 order by id;

/* Selisihnya harus 279788447.00 SEBELUM dihapus. */
select count(*) baris,
       round(sum(debit_idr),2) debit,
       round(sum(credit_idr),2) credit,
       round(sum(debit_idr) - sum(credit_idr),2) selisih
  from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00284'
   and status not in ('Updated','Cancel');

/* ---------------------------------------------------------------------------
   2. SALIN DULU yang mau dihapus - supaya bisa dikembalikan kalau keliru.
   --------------------------------------------------------------------------- */
create table if not exists tbl_list_journal_bak_20261221 like tbl_list_journal;

insert into tbl_list_journal_bak_20261221
select * from tbl_list_journal
 where id in (1176305, 1176306, 1176307, 1176308);

/* Harus 4. */
select count(*) tersalin from tbl_list_journal_bak_20261221;

/* ---------------------------------------------------------------------------
   3. HAPUS EMPAT BARIS KEMBAR.

   Syaratnya ditulis lengkap, bukan hanya id: kalau salah satu id ternyata
   bukan baris yang dimaksud (mis. berkas ini dijalankan di basis data lain),
   DELETE-nya tidak kena apa-apa, bukan menghapus baris yang salah.
   --------------------------------------------------------------------------- */
delete from tbl_list_journal
 where id in (1176305, 1176306, 1176307, 1176308)
   and no_journal   = 'BK/BCA1979/NAG/1226/00284'
   and type_journal = 'Payment Voucher (Rev 1)'
   and reff_doc     = 'PV/NAG/1226/00086'
   and status       = 'Draft';
/* Harus "4 rows affected". Kalau 0, BERHENTI - jangan diulang, lapor dulu. */

/* ---------------------------------------------------------------------------
   4. PERIKSA HASILNYA - harus 8 baris dan selisih 0.
   --------------------------------------------------------------------------- */
select count(*) baris,
       round(sum(debit_idr),2) debit,
       round(sum(credit_idr),2) credit,
       round(sum(debit_idr) - sum(credit_idr),2) selisih
  from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00284'
   and status not in ('Updated','Cancel');
/* Harapannya: 8 | 310385183.97 | 310385183.97 | 0.00 */

select id, no_coa, no_costcenter, reff_doc, debit_idr, credit_idr, keterangan
  from tbl_list_journal
 where no_journal = 'BK/BCA1979/NAG/1226/00284'
   and status not in ('Updated','Cancel')
 order by id;

/* ---------------------------------------------------------------------------
   5. KALAU TERNYATA KELIRU - kembalikan.
   --------------------------------------------------------------------------- */
-- insert into tbl_list_journal select * from tbl_list_journal_bak_20261221;

/* Tabel salinannya boleh dihapus kalau hasilnya sudah dipastikan benar:
   -- drop table tbl_list_journal_bak_20261221;
*/

<?php
/* ---------------------------------------------------------------------------
   Akun Piutang Lain-Lain yang dilaporkan lewat jalur BPB (Other Receivable
   tampilan 36 kolom) - SATU-SATUNYA tempat daftarnya ditulis.

     1.34.05  PIUTANG LAIN-LAIN PIHAK KETIGA - BAHAN BAKU / BAHAN PEMBANTU
     1.34.71  PIUTANG LAIN-LAIN PIHAK KETIGA - JASA   (ditambahkan 15 Des 2026)

   KENAPA PERLU PENYARING SENDIRI. Baris laporan ini bersumber dari BPB
   bertipe Buyer, dan dulu TIDAK disaring COA sama sekali - jadi begitu
   1.34.71 masuk daftar pilihan, kedua akun menampilkan 2.737 baris yang
   sama persis. Sekarang tiap baris ditandai lewat COA jurnal BPB-nya
   sendiri (orCoaSaring), jadi satu BPB cuma muncul di satu akun.

   PATOKANNYA JURNAL BPB, BUKAN MASTER. Yang menentukan sebuah BPB masuk
   akun mana adalah leg piutang di jurnalnya ('AP - BPB' / 'AP - BPB
   RETURN'). BPB yang belum/tidak punya jurnal - mis. baris RO yang RI-nya
   belum ada - jatuh ke akun utama 1.34.05, sama seperti sebelumnya, supaya
   tidak ada baris yang hilang dari kedua laporan.

   AWAS, PENULIS JURNALNYA MASIH MENULIS 1.34.05 MATI:
   proses_approve_update_bpb_general.php, proses_approve_update_bpb_wip.php
   dan proses_repost_bpb.php (2 tempat). Jadi BPB yang COA-nya dipindah
   manual ke 1.34.71 akan BALIK ke 1.34.05 begitu di-repost / approve ulang,
   dan barisnya ikut pindah laporan. Kunci mapping-nya (mattype/matclass/
   ctg_supp) tidak bisa membedakan - 4 BPB kain Desember 2026 yang dipindah
   berkunci sama persis dengan semua BPB kain Buyer lain. Perbaikannya butuh
   keputusan accounting dulu, jangan ditebak dari sini.

   Ditulis gaya PHP 5 (server AP masih memakai ext/mysql), jadi tidak ada
   konstanta bertipe array.
   --------------------------------------------------------------------------- */

if (!function_exists('orCoaBpb')) {

    /** Daftar akunnya. */
    function orCoaBpb()
    {
        return array('1.34.05', '1.34.71');
    }

    /** Akun utama / bawaan. Baris tanpa jurnal BPB dihitung ke sini. */
    function orCoaUtama()
    {
        return '1.34.05';
    }

    /** Bentuk siap tempel di klausa IN - mis. IN (" . orCoaBpbSql() . ") */
    function orCoaBpbSql()
    {
        return "'" . implode("','", orCoaBpb()) . "'";
    }

    /** TRUE kalau akun yang dipilih pemakai memakai tampilan BPB 36 kolom. */
    function orCoaBpbAdalah($coa)
    {
        return in_array((string) $coa, orCoaBpb(), true);
    }

    /** Akun yang dipakai, sudah dibersihkan. Pilihan asing -> akun utama. */
    function orCoaPilih($coa)
    {
        return orCoaBpbAdalah($coa) ? (string) $coa : orCoaUtama();
    }

    /* Sambungan + syarat COA yang ditempel di EKOR query laporan.
       Sengaja satu potongan dipakai bersama other_receivable_report.php dan
       ekspor_or_report_material.php, supaya layar & Excel tidak bisa beda.
       Isi query-nya sendiri tidak disentuh sama sekali.

       Alias 'cj' dipilih karena a-f & ro sudah terpakai di query itu.
       Kalau satu dokumen punya lebih dari satu COA (belum pernah terjadi),
       yang dipakai yang nilainya paling besar - bukan yang kebetulan duluan. */
    function orCoaSaring($coa)
    {
        $pilih = orCoaPilih($coa);
        $utama = orCoaUtama();

        return " LEFT JOIN (select no_journal, SUBSTRING_INDEX(GROUP_CONCAT(no_coa ORDER BY nilai DESC), ',', 1) coa_bpb
                    from (select no_journal, no_coa, SUM(ABS(debit)) + SUM(ABS(credit)) nilai
                          from tbl_list_journal
                          where no_coa in (" . orCoaBpbSql() . ")
                            and type_journal in ('AP - BPB','AP - BPB RETURN')
                          group by no_journal, no_coa) z
                    group by no_journal) cj on cj.no_journal = trim(a.bpbno_int)
                WHERE COALESCE(cj.coa_bpb,'" . $utama . "') = '" . $pilih . "'";
    }
}

<?php
/* ============================================================================
   MUTASI NYATA (REALISASI) - untuk laporan Daily.

   Dipakai mesin proyeksi: di Daily, hari yang SUDAH LEWAT tidak diramalkan
   lagi, melainkan diisi apa yang benar-benar terjadi di bank & kas kecil
   (permintaan pemakai 23 Nov 2026: "data aktual dari realisasi sampai -1 hari
   tanggal berjalan, dari tanggal berjalan sampai akhir filter TO pakai data
   proyeksi").

   DUA PEMAKAI, SATU QUERY - disusun begini dgn sengaja:
     - cf_rinci_aktual()  -> baris per transaksi, untuk lembar sumber "Actual";
     - cf_mutasi_aktual() -> angka laporannya, DIJUMLAHKAN DARI BARIS YANG SAMA.
   Jadi lembar rinciannya mustahil berbeda dgn angka yang dijelaskannya: kalau
   pemakai menjumlah kolom di lembar itu, hasilnya pasti sama dgn laporannya,
   bukan "mestinya sama".

   KONVENSINYA SENGAJA DISAMAKAN DGN SALDO AWAL MESIN PROYEKSI, bukan dgn menu
   Cash Flow Realisation:
     - nilainya MENTAH dalam mata uang rekening (debit - credit), karena
       $cfpGerak memang dipegang dalam mata uang rekening lalu dirupiahkan
       sekali dgn satu kurs laporan;
     - baris penyesuaian selisih kurs (no_doc "FX/...") DIKECUALIKAN, persis
       seperti query saldo awal di mesin proyeksi. Kalau ikut, nilainya dobel:
       saldo awalnya sudah tidak memuatnya, tapi mutasinya memuat.
   Akibat yang disengaja: untuk rekening USD, angka bagian aktual BISA BEDA
   TIPIS dgn menu Cash Flow Realisation - menu itu memakai kurs jurnal per
   transaksi, laporan ini satu kurs per periode. Yang dijaga di sini adalah
   SALDO AKHIRNYA tetap menyambung dgn saldo awalnya; laporan kas yang
   mutasinya tidak menjelaskan perubahan saldonya sendiri lebih buruk daripada
   laporan yang kursnya beda tipis dgn menu sebelah.

   Rekening yang tidak dikenal mesin proyeksi tidak disaring di sini - yang
   menyaring $cfpTaruh (dia menolak kunci yang tidak ada di $cfpAkun) dan
   cfpIkut() waktu dirupiahkan. Satu tempat penyaringan, bukan dua.
   ============================================================================ */

if (!function_exists('cf_rinci_aktual')) {
    /**
     * Baris per transaksi, apa adanya.
     *
     * @return array daftar array: tgl, kunci, akun, id_cash_flow, no_doc,
     *               deskripsi, curr, nilai (mata uang rekening; + masuk, - keluar)
     */
    function cf_rinci_aktual($conn, $mulai, $akhir)
    {
        $mulai = (string) $mulai;
        $akhir = (string) $akhir;
        if ($mulai === '' || $akhir === '' || $mulai > $akhir) { return array(); }

        $a = mysqli_real_escape_string($conn, $mulai);
        $b = mysqli_real_escape_string($conn, $akhir);

        /* coalesce(no_doc,'') - bukan "no_doc not like": kalau no_doc NULL,
           NULL NOT LIKE menghasilkan NULL dan barisnya ikut terbuang diam-diam. */
        $pagar = "status <> 'Cancel'
                  and coalesce(no_doc,'') not like 'FX/%'
                  and transaksi_date between '$a' and '$b'";

        $sql = "select transaksi_date tgl, akun, id_cash_flow, no_doc, deskripsi, curr,
                       (coalesce(debit,0) - coalesce(credit,0)) nilai
                  from b_reportbank where $pagar
                union all
                select transaksi_date, akun, id_cash_flow, no_doc, deskripsi, curr,
                       (coalesce(debit,0) - coalesce(credit,0))
                  from c_report_pettycash where $pagar
                order by 1, 2, 4";

        $hasil = array();
        $q = mysqli_query($conn, $sql);
        while ($q && ($r = mysqli_fetch_assoc($q))) {
            $nilai = (float) $r['nilai'];
            if ($nilai == 0) { continue; }
            $kunci = cfpKunci($r['akun']);
            if ($kunci === '') { continue; }
            $hasil[] = array(
                'tgl'   => (string) $r['tgl'],
                'kunci' => $kunci,
                'akun'  => (string) $r['akun'],
                /* id_cash_flow boleh kosong - pemakainya yang memutuskan baris
                   mana yang menampungnya. Uangnya tidak boleh hilang hanya
                   karena kategorinya belum diisi; di Nov 2026 tidak ada satu
                   pun baris seperti ini, tapi jaring ini tetap dipasang. */
                'id_cash_flow' => ($r['id_cash_flow'] === null || $r['id_cash_flow'] === '')
                                ? 0 : (int) $r['id_cash_flow'],
                'no_doc'    => (string) $r['no_doc'],
                'deskripsi' => (string) $r['deskripsi'],
                'curr'      => (string) $r['curr'],
                'nilai'     => $nilai,
            );
        }
        return $hasil;
    }
}

if (!function_exists('cf_mutasi_aktual')) {
    /**
     * Angka laporannya - DIJUMLAHKAN dari cf_rinci_aktual(), bukan dari query
     * sendiri. Dua query yang "mestinya sama" cepat atau lambat tidak sama.
     *
     * @return array [tanggal][kunciAkun][id_cash_flow] = nilai mata uang akun
     */
    function cf_mutasi_aktual($conn, $mulai, $akhir)
    {
        $hasil = array();
        foreach (cf_rinci_aktual($conn, $mulai, $akhir) as $r) {
            $t = $r['tgl']; $k = $r['kunci']; $id = $r['id_cash_flow'];
            if (!isset($hasil[$t][$k][$id])) { $hasil[$t][$k][$id] = 0; }
            $hasil[$t][$k][$id] += $r['nilai'];
        }
        return $hasil;
    }
}

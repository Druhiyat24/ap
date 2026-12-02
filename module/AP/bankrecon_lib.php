<?php
/* ===========================================================================
   BANK RECONCILIATION - HELPER BERSAMA

   Dipakai bareng oleh bank_reconciliation.php (halaman) dan
   bankrecon_unggah.php (penerima berkas unggahan).

   Isinya cuma pengambil data; tidak ada yang menulis ke basis data.

   Dua angka yang dibandingkan di menu ini:
     1. Saldo akhir menurut BERKAS BANK  -> dibaca oleh bankrecon_baca.php
     2. Saldo akhir menurut NDS          -> brk_nds() di bawah, rumusnya sama
        persis dengan bankreport.php:
            b_saldoawal_bank.amount
          + SUM(debit - credit) b_reportbank
            (akun = rekening, transaksi_date <= tanggal, status <> 'Cancel',
             baris no_doc 'FX/%' di-nol-kan karena itu penyesuaian nilai IDR
             dari revaluasi kurs - tidak ada uang yang benar-benar berpindah)
   =========================================================================== */

/* Folder simpanan berkas mutasi, satu folder per periode.
   Berkas e-statement (PDF) TIDAK disimpan di sini - yang itu sudah punya
   tempat sendiri di file_pdf/ lewat menu E-Statement. */
function brk_folder($periode)
{
    return __DIR__ . '/file_recon/' . preg_replace('/\D/', '', $periode);
}

/* Nomor rekening dipakai jadi nama berkas, jadi disisakan angkanya saja:
   "008-997-1979" -> "0089971979". */
function brk_kunci($akun)
{
    return preg_replace('/\D/', '', $akun);
}

/* Kode periode yang sah: 'YYYYMM01' - bentuknya sengaja sama dengan
   b_estatement.kode_tanggal, jadi e-statement yang sudah diunggah di menu
   lama langsung kebaca di sini tanpa diubah apa pun.

   Periodenya dipilih lewat kalender bulan-tahun, jadi nilainya bisa apa saja
   yang diketik di alamat. Yang tidak masuk akal (bukan angka, bulan di luar
   1-12, atau bulan yang belum datang) dikembalikan ke BULAN LALU - itu yang
   paling sering dibuka, karena rekonsiliasi dikerjakan setelah bulannya tutup. */
function brk_periode_sah($p)
{
    $bawaan = date('Ym', strtotime('first day of last month')) . '01';

    $p = preg_replace('/\D/', '', (string) $p);
    if (strlen($p) !== 8) {
        return $bawaan;
    }

    $thn = (int) substr($p, 0, 4);
    $bln = (int) substr($p, 4, 2);
    if ($bln < 1 || $bln > 12 || $thn < 2000 || $thn > 2100) {
        return $bawaan;
    }
    if (substr($p, 0, 6) > date('Ym')) {
        return $bawaan;
    }

    return substr($p, 0, 6) . '01';
}

/* Nama periode untuk judul: 'October 2026'. */
function brk_periode_nama($periode)
{
    return date('F Y', strtotime(substr($periode, 0, 4) . '-' . substr($periode, 4, 2) . '-01'));
}

/* Tanggal pembanding saldo: akhir bulan periode itu. Untuk bulan yang masih
   berjalan dipotong sampai hari ini - saldo "akhir bulan" belum ada. */
function brk_tgl_akhir($periode)
{
    $thn = substr($periode, 0, 4);
    $bln = substr($periode, 4, 2);
    $akhir = date('Y-m-t', strtotime($thn . '-' . $bln . '-01'));
    $hari_ini = date('Y-m-d');
    return ($akhir > $hari_ini) ? $hari_ini : $akhir;
}

function brk_periode_berjalan($periode)
{
    return substr($periode, 0, 6) === date('Ym');
}

/* Rekening bank yang aktif, lengkap dengan COA overdraft-nya.

   COA overdraft TIDAK ditulis di sini: dicari di mastercoa_v2 berdasarkan
   nama akunnya yang memuat nomor rekening ("OVERDRAFT BCA 008-997-1979").
   Jadi kalau nanti ada rekening pinjaman baru, cukup tambah COA-nya di
   master - berkas ini tidak perlu disentuh. */
function brk_akun($conn)
{
    $od = array();
    $q = mysqli_query($conn, "select no_coa, nama_coa from mastercoa_v2 where nama_coa like '%OVERDRAFT%'");
    while ($r = mysqli_fetch_assoc($q)) {
        $od[] = $r;
    }

    $akun = array();
    $q = mysqli_query($conn, "select bank_name, bank_account, curr, id_coa, coa_name, sob, bank_loan, fac_limit,
                                     profit_center_bank
                              from b_masterbank
                              where status = 'Active' and bank_account <> '' and bank_account <> '-'
                              order by bank_name, bank_account");
    while ($r = mysqli_fetch_assoc($q)) {
        $no = $r['bank_account'];

        // Cocokkan COA overdraft lewat nomor rekening di nama akunnya.
        $od_coa = null; $od_nama = null;
        foreach ($od as $o) {
            if (strpos($o['nama_coa'], $no) !== false) {
                $od_coa = $o['no_coa'];
                $od_nama = $o['nama_coa'];
                break;
            }
        }

        $akun[] = array(
            'bank'     => $r['bank_name'],
            'kode'     => $r['sob'],
            'no'       => $no,
            'curr'     => $r['curr'] ? $r['curr'] : 'IDR',
            'coa'      => $r['id_coa'],
            'coa_nama' => $r['coa_name'],
            'od'       => $od_coa,
            'od_nama'  => $od_nama,
            'pinjaman' => (strtoupper((string) $r['bank_loan']) === 'YES'),
            'limit'    => (float) $r['fac_limit'],
            // Profit center rekening - dipakai jurnal reklas pinjaman.
            'pc'       => $r['profit_center_bank'] ? $r['profit_center_bank'] : 'NAG',
        );
    }
    return $akun;
}

/* Saldo akhir Bank Report NDS untuk semua rekening sekaligus, s/d satu
   tanggal. Dua query saja (saldo awal + mutasi dikelompokkan), bukan dua
   query per rekening - rumusnya tetap sama dengan bankreport.php. */
function brk_nds($conn, $daftar_akun, $tanggal)
{
    if (!count($daftar_akun)) {
        return array();
    }

    $aman = array();
    foreach ($daftar_akun as $a) {
        $aman[] = "'" . mysqli_real_escape_string($conn, $a) . "'";
    }
    $in = implode(',', $aman);
    $tgl = mysqli_real_escape_string($conn, $tanggal);

    $saldo = array();
    $q = mysqli_query($conn, "select account, amount from b_saldoawal_bank where account in ($in)");
    while ($r = mysqli_fetch_assoc($q)) {
        $saldo[$r['account']] = (float) $r['amount'];
    }

    $mutasi = array();
    $q = mysqli_query($conn, "select akun,
                                     sum(if(no_doc like 'FX/%', 0, debit) - if(no_doc like 'FX/%', 0, credit)) mut
                              from b_reportbank
                              where akun in ($in) and transaksi_date <= '$tgl' and status <> 'Cancel'
                              group by akun");
    while ($r = mysqli_fetch_assoc($q)) {
        $mutasi[$r['akun']] = (float) $r['mut'];
    }

    $hasil = array();
    foreach ($daftar_akun as $a) {
        $aw = isset($saldo[$a]) ? $saldo[$a] : 0;
        $mu = isset($mutasi[$a]) ? $mutasi[$a] : 0;
        $hasil[$a] = round($aw + $mu, 2);
    }
    return $hasil;
}

/* Kurs HARIAN terdekat yang tidak melebihi tanggalnya - aturan yang sama
   dengan jurnal reklas pinjaman yang selama ini dibuat manual. */
function brk_kurs($conn, $curr, $tanggal)
{
    if ($curr === 'IDR' || $curr === '') {
        return 1;
    }
    $c = mysqli_real_escape_string($conn, $curr);
    $t = mysqli_real_escape_string($conn, $tanggal);
    $q = mysqli_query($conn, "select rate from masterrate
                              where v_codecurr = 'HARIAN' and curr = '$c' and tanggal <= '$t'
                              order by tanggal desc limit 1");
    $r = mysqli_fetch_assoc($q);
    return $r ? (float) $r['rate'] : 1;
}

/* Berkas mutasi yang sudah diunggah untuk satu periode.
   Hasil bacanya disimpan di berkas .json sebelah berkas aslinya, jadi
   halaman tidak perlu membaca ulang CSV/XLS tiap kali dibuka. */
function brk_simpanan($periode)
{
    $hasil = array();
    $folder = brk_folder($periode);
    if (!is_dir($folder)) {
        return $hasil;
    }
    foreach ((array) glob($folder . '/*.json') as $j) {
        $isi = json_decode((string) file_get_contents($j), true);
        if (is_array($isi) && isset($isi['akun'])) {
            $hasil[$isi['akun']] = $isi;
        }
    }
    return $hasil;
}

/* Satu rekening dianggap SUDAH DIREKONSILIASI (centang hijau di kolom Recon)
   kalau saldo akhir pada berkas mutasi banknya sama dengan End Balance Report.
   Belum ada berkasnya = belum rekon, karena memang belum ada yang dibandingkan.

   Aturannya ditaruh di sini, bukan ditulis dua kali, karena dipakai DUA tempat
   yang harus sepakat: layar (menentukan centang & hidup-matinya tombol
   Generate Journal) dan bankrecon_jurnal.php (penjaga di server). Kalau
   keduanya menyalin rumus sendiri-sendiri, cukup satu kali beda pembulatan
   untuk membuat tombolnya mati padahal servernya mengizinkan, atau sebaliknya.

   Ambang 0,005 dipakai supaya selisih pembulatan satu sen tidak dianggap beda. */
function brk_cocok($simpan, $no_akun, $nds)
{
    $b = (isset($simpan[$no_akun]) && isset($simpan[$no_akun]['hasil']))
         ? $simpan[$no_akun]['hasil'] : null;

    if (!$b || !isset($b['saldo_akhir']) || $b['saldo_akhir'] === null) {
        return false;
    }
    return abs(round((float) $b['saldo_akhir'] - (float) $nds, 2)) < 0.005;
}

/* Riwayat unggah berkas mutasi: SEMUA unggahan untuk satu rekening, bukan
   cuma yang terakhir. Berkas lamanya pun tidak dibuang - masing-masing tetap
   ada di subfolder berkas/, jadi unggahan lama masih bisa dibuka. */
function brk_riwayat($periode, $akun)
{
    $j = brk_folder($periode) . '/' . brk_kunci($akun) . '.riwayat.json';
    if (!is_file($j)) {
        return array();
    }
    $isi = json_decode((string) file_get_contents($j), true);
    return is_array($isi) ? $isi : array();
}

/* E-statement (PDF) dari tabel b_estatement - tabel yang dipakai menu
   E-Statement. Dikembalikan SEMUA barisnya per rekening (terbaru di depan),
   karena tiap unggahan menambah satu baris, tidak menimpa. Baris pertama
   itulah yang berlaku sekarang. */
function brk_estatement_riwayat($conn, $periode)
{
    $p = mysqli_real_escape_string($conn, $periode);
    $hasil = array();
    $q = mysqli_query($conn, "select id, account_bank, file_name, file_name_as, created_user, created_date
                              from b_estatement where kode_tanggal = '$p' order by id desc");
    while ($r = mysqli_fetch_assoc($q)) {
        $hasil[$r['account_bank']][] = $r;
    }
    return $hasil;
}

/* E-statement yang BERLAKU sekarang per rekening (yang terbaru). */
function brk_estatement($conn, $periode)
{
    $hasil = array();
    foreach (brk_estatement_riwayat($conn, $periode) as $akun => $baris) {
        $hasil[$akun] = $baris[0];
    }
    return $hasil;
}

/* ---------------------------------------------------------------------------
   BENTUK UNDUHAN YANG DIPAKAI, PER BANK

   Tiap bank menyediakan banyak bentuk unduhan dan pembacanya memang sanggup
   membaca semuanya - tapi kalau dibebaskan, tiap orang mengunggah bentuk yang
   berbeda dan hasilnya tidak bisa dibandingkan antar bulan. Jadi dipilih SATU
   bentuk per bank, dan patokannya ditulis di layar waktu mengunggah.

   Yang dipilih adalah bentuk yang MEMUAT SALDO AKHIR berlabel, bukan yang
   saldonya harus dihitung sendiri:
     BCA  - Mutasi Rekening (CSV), berlabel "Saldo Akhir :"
     BNI  - Account Statement (XLS), berlabel "Ending Balance :".
            BUKAN "Transaction Inquiry" - berkas itu tidak punya kolom saldo
            sama sekali.
     CIMB - Account Statement Summary (CSV)
     MDR  - Acc_Statement (XLS), berlabel "Closing Balance". BUKAN
            "account_statement" huruf kecil - yang itu tanpa label.
     BRI  - Mutasi Rekening (CSV), kolom SALDO_AKHIR_MUTASI

   JALAN UNDUHNYA IKUT DITULIS (jalan_csv & jalan_pdf, didiktekan pemakai
   2 Des 2026). Menyebut nama berkas yang benar tidak banyak menolong kalau
   orangnya belum tahu harus menekan menu yang mana - tiap bank menaruhnya di
   tempat yang berbeda, dan beberapa punya lebih dari satu unduhan yang
   namanya mirip. Teksnya SENGAJA ditulis persis seperti label di layar
   banknya, termasuk yang berbahasa Indonesia ("Rekening Koran", "E-statement
   Tabungan dan Giro") - yang dicari pemakai memang tulisan itu, bukan
   terjemahannya. jalan_pdf dipakai jendela E-Statement, satu-satunya
   keterangan di sana karena nama berkas PDF tidak dipatok.

   $akun = satu baris dari brk_akun(). Mengembalikan null kalau banknya belum
   terdaftar di sini - layarnya cuma tidak menampilkan patokan, unggahannya
   tetap jalan. */
function brk_patokan_berkas($akun)
{
    $no = brk_kunci($akun['no']);

    $peta = array(
        'BCA' => array('kunci' => 'MutasiRekening_' . $no,
                       'contoh' => 'MutasiRekening_' . $no . '_….csv',
                       'sebut'  => 'Mutasi Rekening (CSV)',
                       'jalan_csv' => 'Accounts > Download Mutasi > Format Download : CSV > Template : Default',
                       'jalan_pdf' => 'Accounts > E-statement > E-statement Tabungan dan Giro'),
        'BNI' => array('kunci' => 'Account Statement_Download Single',
                       'contoh' => 'Account Statement_Download Single_….xls',
                       'sebut'  => 'Account Statement (XLS)',
                       'jalan_csv' => 'Informasi Rekening > Rekening Koran > Format File : Excel',
                       'jalan_pdf' => 'Informasi Rekening > Rekening Koran > Format File : PDF'),
        'CMB' => array('kunci' => 'Account_Statement_Summary',
                       'contoh' => '…_Account_Statement_Summary_….csv',
                       'sebut'  => 'Account Statement Summary (CSV)',
                       'jalan_csv' => 'Accounts > Current Account / Saving Account > Download : Account Statement Summary (XLS)',
                       'jalan_pdf' => 'Accounts > E-statement > Download'),
        'MDR' => array('kunci' => 'Acc_Statement_' . $no,
                       'contoh' => 'Acc_Statement_' . $no . '_….xls',
                       'sebut'  => 'Acc Statement (XLS)',
                       'jalan_csv' => 'Report > Report : Account Statement > Generate > Download : XLS',
                       'jalan_pdf' => 'Report > Report : Account Statement > Generate > Download : PDF'),
        'BRI' => array('kunci' => 'NIRWANA_AG_' . $no,
                       'contoh' => 'NIRWANA_AG_' . $no . '_APPFIN1_….csv',
                       'sebut'  => 'Mutasi Rekening (CSV)',
                       'jalan_csv' => 'Report > E-statement > Format : CSV',
                       'jalan_pdf' => 'Report > E-statement > Format : PDF'),
    );

    $kode = strtoupper((string) $akun['kode']);
    return isset($peta[$kode]) ? $peta[$kode] : null;
}

/* Jurnal reklas pinjaman yang SUDAH ada untuk satu periode.

   Polanya tetap dan bisa dikenali tanpa menebak - terbukti dari jurnal Agustus
   s/d November 2026 yang dibuat manual:
     - tanggal AKHIR BULAN  : COA overdraft di sisi KREDIT  (Dr bank / Cr overdraft)
     - tanggal 1 BULAN BERIKUTNYA : COA overdraft di sisi DEBIT (jurnal baliknya)
   Jadi cukup dicari jurnal yang menyentuh COA overdraft di dua tanggal itu.

   $od_coa = daftar COA overdraft dari brk_akun(). Mengembalikan
   array('reklas' => ..., 'balik' => ...), tiap isinya array berisi no, tgl,
   status, nilai - atau null kalau belum ada. */
function brk_jurnal_reklas($conn, $akhir_bulan, $od_coa)
{
    $kosong = array('reklas' => null, 'balik' => null);
    if (!count($od_coa)) {
        return $kosong;
    }

    $aman = array();
    foreach ($od_coa as $c) {
        $aman[] = "'" . mysqli_real_escape_string($conn, $c) . "'";
    }
    $in = implode(',', $aman);

    /* Dicari SE-BULAN, bukan tepat di tanggalnya. Jurnalnya memang selalu
       bertanggal akhir bulan / tanggal 1, tapi kalau suatu saat dibuat di
       tanggal lain (mis. waktu mencoba-coba) nomornya tetap ketemu - lebih
       baik daripada halaman menulis "not posted" padahal jurnalnya ada.

       Tidak bisa salah tangkap: dalam satu bulan hanya ada SATU jurnal yang
       mengkredit COA overdraft (reklas akhir bulan) dan SATU yang
       mendebitnya (jurnal balik dari bulan sebelumnya, tanggal 1). */
    $awal       = date('Y-m-01', strtotime($akhir_bulan));
    $akhir      = date('Y-m-t',  strtotime($akhir_bulan));
    $awal_depan = date('Y-m-d',  strtotime($akhir_bulan . ' +1 day'));
    $akhir_depan = date('Y-m-t', strtotime($awal_depan));

    // Saklar uji coba - lihat BRK_ABAIKAN_GM di atas berkas ini.
    $abai = BRK_ABAIKAN_GM ? " and no_journal not like 'GM/%' " : '';

    $cari = function ($dari, $sampai, $sisi) use ($conn, $in, $abai) {
        $d = mysqli_real_escape_string($conn, $dari);
        $s = mysqli_real_escape_string($conn, $sampai);
        // Reklas diambil yang PALING AKHIR di bulannya, jurnal balik yang
        // paling awal - sesuai tanggal wajarnya masing-masing.
        $urut = ($sisi === 'kredit') ? 'desc' : 'asc';
        $q = mysqli_query($conn, "select no_journal, tgl_journal, status,
                                         sum(debit) d, sum(credit) k
                                  from tbl_list_journal
                                  where no_coa in ($in)
                                    and tgl_journal between '$d' and '$s'
                                    and status <> 'Cancel'
                                    $abai
                                  group by no_journal, tgl_journal, status
                                  order by tgl_journal $urut, no_journal $urut");
        while ($r = mysqli_fetch_assoc($q)) {
            $nilai = ($sisi === 'kredit') ? (float) $r['k'] : (float) $r['d'];
            if ($nilai > 0) {
                return array('no' => $r['no_journal'], 'tgl' => $r['tgl_journal'],
                             'status' => $r['status'], 'nilai' => $nilai);
            }
        }
        return null;
    };

    return array(
        'reklas' => $cari($awal, $akhir, 'kredit'),
        'balik'  => $cari($awal_depan, $akhir_depan, 'debit'),
    );
}

/* Jurnal reklas PER REKENING - untuk hitungan "sudah berapa dari berapa".

   brk_jurnal_reklas() di atas menjawab "periode ini sudah ada jurnalnya atau
   belum". Itu cukup untuk mengunci tombol, tapi tidak bisa menjawab kalau yang
   terjurnal baru SEBAGIAN - dan itu mungkin terjadi: jurnal Agu s/d Nov 2026
   dibuat manual di Memorial Journal, satu per satu, jadi satu bulan bisa saja
   baru memuat satu dari dua rekening.

   Yang dicari sisi KREDIT COA overdraft-nya, bentuk jurnal reklas akhir bulan
   (Dr bank / Cr overdraft) - sama dgn brk_jurnal_reklas(), hanya saja hasilnya
   dipisah per COA. Satu query untuk semua COA sekaligus; per COA diambil yang
   tanggalnya PALING AKHIR.

   Mengembalikan array: COA overdraft => array(no, tgl, status, nilai). COA yang
   belum ada jurnalnya tidak muncul sama sekali. */
function brk_reklas_per_coa($conn, $akhir_bulan, $od_coa)
{
    $hasil = array();

    $bersih = array();
    foreach ($od_coa as $c) {
        if ($c !== null && $c !== '') { $bersih[$c] = true; }
    }
    if (!count($bersih)) {
        return $hasil;
    }

    $aman = array();
    foreach (array_keys($bersih) as $c) {
        $aman[] = "'" . mysqli_real_escape_string($conn, $c) . "'";
    }
    $in = implode(',', $aman);

    $awal  = mysqli_real_escape_string($conn, date('Y-m-01', strtotime($akhir_bulan)));
    $akhir = mysqli_real_escape_string($conn, date('Y-m-t',  strtotime($akhir_bulan)));
    $abai  = BRK_ABAIKAN_GM ? " and no_journal not like 'GM/%' " : '';

    $q = mysqli_query($conn, "select no_coa, no_journal, tgl_journal, status, sum(credit) k
                              from tbl_list_journal
                              where no_coa in ($in)
                                and tgl_journal between '$awal' and '$akhir'
                                and status <> 'Cancel'
                                $abai
                              group by no_coa, no_journal, tgl_journal, status
                              order by tgl_journal desc, no_journal desc");
    while ($q && ($r = mysqli_fetch_assoc($q))) {
        $coa = $r['no_coa'];
        if (isset($hasil[$coa]) || (float) $r['k'] <= 0) { continue; }
        $hasil[$coa] = array('no' => $r['no_journal'], 'tgl' => $r['tgl_journal'],
                             'status' => $r['status'], 'nilai' => (float) $r['k']);
    }

    return $hasil;
}

/* Nama bulan Indonesia - dipakai di keterangan jurnalnya, mengikuti tulisan
   jurnal manual: "... BULAN OKTOBER 2026". */
function brk_nama_bulan($tanggal)
{
    $nama = array(1 => 'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI',
                  'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER');
    return $nama[(int) date('n', strtotime($tanggal))] . ' ' . date('Y', strtotime($tanggal));
}

/* Awalan nomor jurnal reklas. SENGAJA BUKAN "GM/" - diputuskan pemakai
   27 Nov 2026: "nomor jurnalnya dibedakan saja jangan GM/NAG, takutnya
   bentrok nomor sama inputan memorial jurnal".

   Kekhawatiran itu berdasar. Awalan GM/NAG dipakai bersama oleh DELAPAN
   pembuat nomor lain - approvemj.php, approvemj_bulk.php,
   create-memorial-journal.php, jurnal_meals.php, dan empat berkas di
   memorial_journal/ (save_mj_input, save_mj_ppn, save_mj_hris, save_mj_edit).
   Semuanya memakai max(RIGHT(no,5)) + 1 TANPA kunci apa pun, jadi dua
   penyimpanan yang berbarengan memang bisa mendapat nomor yang sama.

   Dgn seri sendiri, counter-nya tidak pernah bersinggungan dgn GM sama
   sekali. Polanya MENIRU yang sudah ada & sudah jalan di produksi -
   FX-AP/NAG/1126/00005 dan FX-AR/... milik menu Forex Gain/Loss: tabel yang
   sama, bentuk empat segmen yang sama, counter dibaca hanya dari awalannya
   sendiri (lihat fxApNomorBaru() di fxap_functions.php).

   Segmen /NAG/ tetap benar: dua rekening ber-COA overdraft (BCA 008-997-1979
   & 008-998-1982) dua-duanya profit center NAG.

   DUA JURNAL LAMA yang sudah terlanjur bernomor GM (GM/NAG/1026/00054 dan
   GM/NAG/1126/00007) TIDAK perlu diganti: brk_jurnal_reklas() mengenali
   jurnal yang sudah ada lewat PERGERAKAN COA OVERDRAFT-nya, bukan lewat
   nomornya - jadi yang lama tetap terbaca "sudah ada" dan tombol Generate
   tetap tersembunyi di bulan itu. */
if (!defined('BRK_AWALAN_JURNAL')) { define('BRK_AWALAN_JURNAL', 'REC/NAG/'); }

/* ===========================================================================
   SAKLAR SEMENTARA - JURNAL BERAWALAN "GM/" TIDAK DIANGGAP ADA.

   Dipasang 27 Nov 2026 atas permintaan pemakai: "yang oktober tolong jangan
   baca GM dulu, mau saya coba jurnal dulu". Oktober sudah punya jurnal reklas
   buatan tangan (GM/NAG/1026/00054 + GM/NAG/1126/00007), jadi halaman membaca
   "sudah ada" dan tombol Generate tersembunyi - menu ini tidak bisa dicoba
   sampai tuntas di bulan itu.

   Selama saklar ini true, brk_jurnal_reklas() tidak melihat nomor GM/ sama
   sekali, sehingga Oktober tampil "not posted" dan bisa dijurnal lewat menu.
   Jurnal GM-nya sendiri TIDAK disentuh - cuma tidak dibaca.

   >>> KEMBALIKAN KE false SESUDAH UJI COBANYA SELESAI & jurnal ujinya dihapus.

   Kalau dibiarkan true, menu ini akan menawarkan Generate di SETIAP bulan yang
   jurnal reklasnya dibuat manual - dan itu berarti jurnal dobel yang tidak
   ketahuan sampai neracanya dibaca. Karena itu selama true halaman memasang
   pita peringatan merah di atas, supaya mustahil terlupa.
   =========================================================================== */
if (!defined('BRK_ABAIKAN_GM')) { define('BRK_ABAIKAN_GM', false); }

/* Nomor dokumen berikutnya: REC/NAG/<bulan><tahun>/<urut 5 digit>.
   Diambil dari DUA tabel sekaligus supaya tidak bentrok kalau salah satunya
   pernah terisi sendiri - tapi HANYA dari nomor berawalan REC/. */
function brk_nomor_doc($conn, $tanggal)
{
    $awalan = BRK_AWALAN_JURNAL . date('my', strtotime($tanggal)) . '/';
    $like = mysqli_real_escape_string($conn, $awalan) . '%';

    $maks = 0;
    foreach (array(array('tbl_memorial_journal', 'no_mj'),
                   array('tbl_list_journal', 'no_journal')) as $t) {
        $q = mysqli_query($conn, "select max(cast(substring_index(`$t[1]`, '/', -1) as unsigned)) m
                                  from `$t[0]` where `$t[1]` like '$like'");
        $r = mysqli_fetch_assoc($q);
        if ($r && (int) $r['m'] > $maks) { $maks = (int) $r['m']; }
    }

    return $awalan . str_pad($maks + 1, 5, '0', STR_PAD_LEFT);
}

/* Menulis satu dokumen jurnal: ke tbl_memorial_journal DAN tbl_list_journal.
   $baris = daftar array('coa','nama_coa','debit','credit','ket','pc'). */
function brk_tulis_jurnal($conn, $no, $tanggal, $baris, $user)
{
    $waktu = date('Y-m-d H:i:s');
    $e = function ($v) use ($conn) { return mysqli_real_escape_string($conn, (string) $v); };

    foreach ($baris as $b) {
        $d = round((float) $b['debit'], 2);
        $k = round((float) $b['credit'], 2);

        $q1 = "insert into tbl_memorial_journal
                 (no_mj, mj_date, id_cmj, no_coa, no_costcenter, no_reff, reff_date,
                  buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr,
                  keterangan, status, create_by, create_date, profit_center)
               values ('" . $e($no) . "', '" . $e($tanggal) . "', 'CMJ018', '" . $e($b['coa']) . "', '-', '', null,
                       '-', '-', 'IDR', 1, $d, $k, $d, $k,
                       '" . $e($b['ket']) . "', 'Post', '" . $e($user) . "', '$waktu', '" . $e($b['pc']) . "')";
        if (!mysqli_query($conn, $q1)) {
            return 'tbl_memorial_journal: ' . mysqli_error($conn);
        }

        $q2 = "insert into tbl_list_journal
                 (no_journal, tgl_journal, type_journal, no_coa, nama_coa,
                  no_costcenter, nama_costcenter, reff_doc, reff_date,
                  buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr,
                  status, keterangan, create_by, create_date,
                  approve_by, approve_date, cancel_by, cancel_date, profit_center)
               values ('" . $e($no) . "', '" . $e($tanggal) . "', 'OTHERS', '" . $e($b['coa']) . "', '" . $e($b['nama_coa']) . "',
                       '-', '', '', null,
                       '-', '-', 'IDR', 1, $d, $k, $d, $k,
                       'Post', '" . $e($b['ket']) . "', '" . $e($user) . "', '$waktu',
                       '', '', '', '', '" . $e($b['pc']) . "')";
        if (!mysqli_query($conn, $q2)) {
            return 'tbl_list_journal: ' . mysqli_error($conn);
        }
    }
    return null;
}

/* Tulisan angka uang. null = tanda hubung. Minus memakai format akuntansi -
   dikurung, bukan diberi tanda minus di depan: "(40,864,962,179.57)". Warnanya
   tetap merah, jadi terbaca dari dua sisi (bentuk & warna). */
function brk_uang($v, $desimal = 2)
{
    if ($v === null || $v === '') {
        return '<span class="text-muted">&ndash;</span>';
    }
    $t = number_format(abs($v), $desimal);
    return ($v < 0) ? '<span class="brk-neg">(' . $t . ')</span>' : $t;
}

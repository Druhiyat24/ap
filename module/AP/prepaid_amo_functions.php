<?php
/* ============================================================================
   JURNAL AMORTISASI HARIAN - PREPAID EXPENSE

   Dipanggil dari sync_selisih_kurs_scheduler.php - tugas terjadwal yang sudah
   jalan tiap hari jam 00:00. Diminta pemakai 3 Des 2026: "jurnal juga itu
   harus digenerate harian juga di schedule kan jam 12 malam jadi nilai nya
   harian", lalu "itu scheduler nya satukan saja dengan forex ya". Jadi TIDAK
   ada jadwal Windows baru - ini pekerjaan keempat di berkas itu, menyusul
   selisih kurs Bank, AP dan AR.

   Nama berkasnya mengikuti tetangganya (fxap_functions.php,
   fxar_functions.php) karena dijadwalkan bersama; nama fungsinya tetap
   berawalan ppd_ karena isinya milik keluarga Prepaid.

   ----------------------------------------------------------------- BENTUKNYA
   SATU DOKUMEN PER HARI, bernomor <nomor registrasi>-<urut 4 angka>:

       PAR/NAG/1226/00001-0001    amortisasi hari pertama
       PAR/NAG/1226/00001-0002    hari berikutnya
       ...

   Isinya satu hari saja:

     Dr  <COA beban>    cost center barisnya   sebesar amortisasi hari itu
     Cr  <COA prepaid>  cost center '-'        sejumlah hari itu (1 baris)

   Bentuk ini diminta pemakai 3 Des 2026: "harus running number ya jadi tiap
   hari kan ada 1 ... nomor jurnal misal PAR/NAG/1226/00001-001,
   PAR/NAG/1226/00001-002 dst nah reff_doc nya nomor bank out nya".
   Sebelumnya satu dokumen memuat sebulan sekaligus dan bernomor PAM/... -
   itu DIBUANG, termasuk awalan PAM yang tidak terpakai lagi.

   NOMOR REGISTRASINYA ADA DI DALAM NOMOR JURNALNYA, dan itu yang membuat
   reff_doc bisa dipakai untuk nomor Bank Out: hubungan jurnal -> registrasi
   tidak perlu kolom lagi, cukup awalan nomornya. Jadi:

       no_journal = <no_reg>-<urut>   -> jurnal ini milik registrasi mana
       reff_doc   = nomor Bank Out    -> dokumen sumber uangnya
       reff_date  = hari amortisasinya

   Akhiran "-0001" AMAN terhadap penomoran menu lain. Semua menu lain mencari
   urutannya dgn RIGHT(no_journal,5) DAN dibatasi awalan nomornya sendiri
   (BK/, PV/, PC/, FX-AP/, ...), jadi tidak satu pun bisa menjaring nomor
   PAR/. Penomoran registrasi sendiri (ppd_nomor_baru) membaca kolom no_reg di
   ap_prepaid_reg_h, bukan tabel jurnal - diperiksa 3 Des 2026.

   URUTANNYA LANJUT DARI YANG SUDAH ADA, bukan dihitung dari tanggal:
   urut berikutnya = MAX(akhiran yang sudah dipakai registrasi ini) + 1. Kalau
   dihitung dari "hari ke berapa sejak start", mengubah tanggal start akan
   membuat hari lain memakai nomor yang sama dgn dokumen lama yang tidak boleh
   dibongkar (ada di periode tutup) - dua dokumen bernomor sama, isinya beda.

   ------------------------------------------------------- KUNCI IDEMPOTENSINYA
   no_journal LIKE '<no_reg>-%'  -> jurnal milik registrasi ini
   reff_date  = HARI AMORTISASINYA -> hari apa yang dibayar dokumen ini

   reff_date dipakai, BUKAN tgl_journal, karena tgl_journal bisa bergeser
   (lihat periode tutup di bawah) - kalau yang dipakai tgl_journal, hari yang
   digeser akan dianggap belum terjurnal dan diposting ulang tiap malam.
   Saringan awalnya (no_journal LIKE 'PAR/%') memakai indeks no_journal, jadi
   tidak pernah menyapu seluruh tabel jurnal.

   --------------------------------------------------- NILAINYA MENYEMBUHKAN DIRI
   Nilai hari D = kumulatif(D) - SEMUA yang sudah terjurnal untuk hari <= D.

   Bukan "kumulatif(D) - kumulatif(D-1)". Dua-duanya memberi hasil yang sama
   selama tidak ada yang terlewat, tapi rumus ini punya sifat yang penting:
   kalau ada hari yang dulu terjurnal dengan nilai LAMA (mis. registrasinya
   diubah tapi hari itu ada di bulan yang sudah ditutup, jadi tidak boleh
   dibongkar), selisihnya ditambal sendiri di hari berikutnya yang diposting.
   Jadi jumlah seluruh jurnal SELALU berakhir tepat sebesar nilai alokasinya -
   buku besar tidak mungkin melenceng dari jadwalnya.

   -------------------------------------------------------------- PERIODE TUTUP
   Hari yang periodenya sudah ditutup TIDAK diposting di tanggalnya, tapi
   DIGESER ke tanggal periode Open terdekat sesudahnya (ppd_tgl_jurnal -
   aturan pemakai 27 Nov 2026). Hari aslinya tetap tercatat di reff_date dan
   disebut di keterangannya.

   Ini SENGAJA BERBEDA dari bagian selisih kurs di scheduler yang sama, yang
   tanggal tertutupnya dilewati begitu saja. Alasannya: revaluasi kurs
   menghitung ULANG seluruh saldo, jadi hari yang dilewati sembuh sendiri di
   hari berikutnya. Amortisasi tidak - tiap hari punya nilainya sendiri, dan
   hari yang dilewati berarti beban yang hilang selamanya dari buku besar.

   ----------------------------------------------------------- SAMPAI TANGGAL BERAPA
   Diproses s/d KEMARIN (H-1), bukan s/d hari ini - diminta pemakai 3 Des 2026:
   "generate jurnal nya hanya sampai 2 desember saja karena pakai rumus -1
   hari". Masuk akal: beban sebuah hari baru benar-benar jatuh sesudah harinya
   lewat, dan scheduler jalan jam 00:00 - kalau yang diposting "hari ini",
   yang dibebankan adalah hari yang BELUM terjadi.

   Batasnya satu tempat: ppd_amo_sampai(). Jangan ditulis ulang di pemanggil.

   Akhir bulan tidak jadi masalah: pada 1 Januari jam 00:00 yang diposting 31
   Desember, dan selama Desember masih Open ia masuk ke tanggalnya sendiri.
   Kalau Desember sudah ditutup lebih dulu, hari itu digeser ke periode Open
   terdekat - lihat PERIODE TUTUP di atas - jadi nilainya tidak hilang.

   Kalau scheduler-nya tidak jalan beberapa hari, hari-hari yang terlewat
   diposting semua pada panggilan berikutnya - tidak perlu dikejar manual.
   ============================================================================ */

require_once __DIR__ . '/prepaid_lib.php';

/* Pemisah antara nomor registrasi dan urut hariannya. Nomor registrasi
   (PAR/NAG/1226/00001) tidak pernah memuat tanda ini, jadi awalan sebuah
   nomor jurnal selalu bisa dipotong kembali dgn aman. */
if (!defined('PPD_AMO_PISAH')) { define('PPD_AMO_PISAH', '-'); }

/* Status barisnya 'Post', bukan 'Approved' - jurnal ini terbit sendiri tanpa
   persetujuan, sama dengan jurnal selisih kurs & Bank In/Out. Laporan GL
   menyaring dgn status <> 'Cancel', jadi dua-duanya ikut terbaca; yang dipilih
   yang paling jujur menggambarkan asalnya. */
if (!defined('PPD_AMO_STATUS')) { define('PPD_AMO_STATUS', 'Post'); }

/* -------------------------------------------------------------------------
   PEMBANTU
   ------------------------------------------------------------------------- */

/* Tabel registrasinya sudah ada belum. Kalau belum, scheduler harus bilang
   terang-terangan - jangan sampai terbaca sebagai "tidak ada amortisasi". */
function ppd_amo_siap($conn)
{
    if (!ppd_tabel_ada($conn)) { return false; }
    $r = mysqli_query($conn, "SHOW TABLES LIKE 'ap_prepaid_reg_d'");
    return ($r && mysqli_num_rows($r) > 0);
}

/* Batas tanggal yang diproses: KEMARIN. Ditulis sekali di sini dan dipakai
   scheduler, penjalan manual, maupun penyimpanan registrasi - supaya tidak
   ada satu pun jalan masuk yang memakai batas berbeda. */
function ppd_amo_sampai($acuan = '')
{
    $hari_ini = ($acuan !== '') ? $acuan : date('Y-m-d');
    return date('Y-m-d', strtotime($hari_ini . ' -1 day'));
}

/* "03 Des 2026" - bentuk yang sama dipakai keterangan jurnal lama. Ditulis
   sendiri di sini, tidak meminjam fxSkTanggalIndo(), supaya berkas ini tidak
   tergantung pada berkas selisih kurs. */
function ppd_amo_tgl_indo($d)
{
    $bln = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                      'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
    $t = strtotime($d);
    return date('d', $t) . ' ' . $bln[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/* Pola LIKE untuk seluruh jurnal milik satu registrasi: "<no_reg>-%".
   Ditulis sekali di sini supaya kalau bentuk nomornya berubah, yang perlu
   dibetulkan satu tempat - bukan empat query yang tersebar. */
function ppd_amo_pola($conn, $no_reg)
{
    return ppd_esc($conn, $no_reg . PPD_AMO_PISAH) . '%';
}

/* Urut terakhir yang sudah dipakai registrasi ini. 0 kalau belum ada.

   Dibaca dari yang SUDAH TERSIMPAN, bukan dihitung dari tanggal - lihat
   alasannya di kepala berkas ("URUTANNYA LANJUT DARI YANG SUDAH ADA"). */
function ppd_amo_urut_akhir($conn, $no_reg)
{
    $like = ppd_amo_pola($conn, $no_reg);
    $q = mysqli_query($conn,
        "SELECT MAX(CAST(SUBSTRING_INDEX(no_journal, '" . PPD_AMO_PISAH . "', -1) AS UNSIGNED)) n
           FROM tbl_list_journal
          WHERE no_journal LIKE '$like'");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    return ($r && $r['n']) ? (int)$r['n'] : 0;
}

/* Nomor dokumen hari itu: <no_reg>-<urut>.

   EMPAT angka, diminta pemakai 3 Des 2026 ("0001 saja jangan 001 biar bisa
   cover sampai 10 tahun"). Memang pas: penyimpanan registrasi menolak periode
   lebih dari 3.660 hari (10 tahun), jadi 9999 tidak akan pernah terlampaui dan
   lebar nomornya tidak pernah berubah di tengah jalan - kalau lebarnya
   berubah, urutan menurut abjad tidak lagi sama dgn urutan tanggal.

   str_pad cuma menambahi, tidak memotong, jadi seandainya batas 3.660 hari itu
   suatu saat dilonggarkan, nomornya tetap lanjut (-10000) tanpa bentrok. */
function ppd_amo_nomor($no_reg, $urut)
{
    return $no_reg . PPD_AMO_PISAH . str_pad($urut, 4, '0', STR_PAD_LEFT);
}

/* Tanggal posting sebuah hari: hari itu sendiri kalau periodenya masih Open,
   kalau tidak digeser ke periode Open terdekat sesudahnya.

   Jawabannya DICACHE PER BULAN, dan itu bukan sekadar hemat: satu registrasi
   setahun berarti 365 pemeriksaan closing, dan status closing memang disimpan
   per bulan - jadi hasil per bulan pasti sama untuk semua harinya. Tanpa
   cache, satu panggilan scheduler bisa menembak ribuan query. */
function ppd_amo_tgl_post($conn, $hari, &$cache)
{
    $bulan = substr($hari, 0, 7);
    if (!array_key_exists($bulan, $cache)) {
        $c = closing_check($conn, $hari);
        if (!empty($c['ok'])) {
            $cache[$bulan] = null;            // periodenya Open - tidak digeser
        } else {
            $g = ppd_tgl_jurnal($conn, $hari);
            $cache[$bulan] = $g['tgl'];       // digeser ke sini
        }
    }
    return ($cache[$bulan] === null) ? $hari : $cache[$bulan];
}

/* Hari berikutnya / sehari sebelum - ditulis lewat strtotime supaya ganti
   bulan & tahun kabisat tidak perlu dipikirkan. */
function ppd_amo_besok($d) { return date('Y-m-d', strtotime($d . ' +1 day')); }

/* -------------------------------------------------------------------------
   HITUNG

   Tidak menulis apa pun. Mengembalikan:

     array(
       'reg' => array( <no_reg> => array(
            'no_reg','pc','coa','coa_nama','bankout','ket',
            'hari'  => array( array('hari','tgl_post','total','legs'=>[...]) ),
            'sudah' => int,     // hari yang sudah terjurnal sebelumnya
            'geser' => array(<bulan tutup> => <tanggal posting>),
       ) ),
       'peringatan' => array(string, ...)
     )
   ------------------------------------------------------------------------- */
/* $satu = nomor registrasi, kalau cuma satu yang mau dihitung. Dipakai
   penyimpanan registrasi: sesudah di-Save, jurnal registrasi ITU saja yang
   dibangun ulang seketika - pemakai tidak perlu menunggu sampai malam
   (diminta pemakai 3 Des 2026). Scheduler tetap memanggilnya tanpa $satu,
   jadi semua registrasi ikut terkejar. */
function ppd_amo_hitung($conn, $sampai, $satu = '')
{
    $out = array('reg' => array(), 'peringatan' => array());
    $s   = ppd_esc($conn, $sampai);

    /* Profit center yang dikenal master - laporan GL meng-INNER JOIN ke
       master_pc, jadi baris ber-profit center asing HILANG dari GL tanpa
       pesan apa pun. Diperiksa di sini supaya kelihatan di log. */
    $pc_sah = array();
    $q = mysqli_query($conn, "SELECT kode_pc FROM master_pc");
    while ($q && $r = mysqli_fetch_assoc($q)) { $pc_sah[$r['kode_pc']] = true; }

    /* Nama COA & cost center dari MASTER, dibaca sekali untuk semua. */
    $nm_prepaid = ppd_coa_prepaid($conn);
    $nm_beban = array();
    foreach (ppd_coa_beban($conn) as $e) { $nm_beban[$e['coa']] = $e['nama']; }
    $nm_cc = array();
    foreach (ppd_cost_center($conn) as $x) { $nm_cc[$x['cc']] = $x['nama']; }

    $cache_tutup = array();

    $q = mysqli_query($conn,
        "SELECT no_reg, profit_center, no_coa, start_date, end_date,
                no_bankout, keterangan
           FROM ap_prepaid_reg_h
          WHERE status = 'Post'
            AND start_date IS NOT NULL AND end_date IS NOT NULL
            AND start_date <> '0000-00-00' AND end_date <> '0000-00-00'
            AND start_date <= '$s'
            " . ($satu !== '' ? " AND no_reg = '" . ppd_esc($conn, $satu) . "' " : '') . "
          ORDER BY start_date, no_reg");
    $daftar = array();
    while ($q && $r = mysqli_fetch_assoc($q)) { $daftar[] = $r; }

    foreach ($daftar as $h) {
        $no_reg = $h['no_reg'];
        $n      = ppd_esc($conn, $no_reg);
        $pc     = (string)$h['profit_center'];

        if ($pc === '' || !isset($pc_sah[$pc])) {
            $out['peringatan'][] = $no_reg . ': profit center "' . $pc
                                 . '" tidak ada di master_pc - jurnalnya tidak akan tampil di GL';
        }

        /* ---- alokasi, DIGABUNG per (COA beban x cost center) ----
           Dua baris alokasi boleh saja ber-COA & cost center sama; di jurnal
           keduanya tidak bisa dibedakan, dan nilai yang sudah terjurnal pun
           terbaca sebagai satu angka. Jadi digabung DULU - kalau tidak, rumus
           penyembuh diri di bawah akan membandingkan satu baris alokasi
           dengan jumlah dua baris jurnal. */
        $alok = array();
        $qd = mysqli_query($conn,
            "SELECT coa_exp, no_cc, SUM(amount_idr) amt,
                    MIN(NULLIF(TRIM(keterangan), '')) ket
               FROM ap_prepaid_reg_d
              WHERE no_reg = '$n'
              GROUP BY coa_exp, no_cc
              ORDER BY MIN(urut), MIN(id)");
        while ($qd && $rd = mysqli_fetch_assoc($qd)) {
            $alok[$rd['coa_exp'] . '|' . $rd['no_cc']] = array(
                'coa'  => $rd['coa_exp'],
                'cc'   => $rd['no_cc'],
                'amt'  => round((float)$rd['amt'], 2),
                'ket'  => (string)$rd['ket'],
                'sdh'  => array(),   // hari => nilai yang SUDAH terjurnal
            );
        }
        if (!count($alok)) {
            $out['peringatan'][] = $no_reg . ': tidak punya baris alokasi - dilewati';
            continue;
        }

        /* ---- yang sudah terjurnal: per (hari x alokasi) ---- */
        $hari_sudah = array();
        $qj = mysqli_query($conn,
            "SELECT reff_date hari, no_coa, no_costcenter, SUM(debit_idr) amt
               FROM tbl_list_journal
              WHERE no_journal LIKE '" . ppd_amo_pola($conn, $no_reg) . "'
                AND debit_idr > 0 AND status <> 'Cancel'
                AND reff_date IS NOT NULL AND reff_date <> '0000-00-00'
              GROUP BY reff_date, no_coa, no_costcenter");
        while ($qj && $rj = mysqli_fetch_assoc($qj)) {
            $hari_sudah[$rj['hari']] = true;
            $k = $rj['no_coa'] . '|' . $rj['no_costcenter'];
            if (isset($alok[$k])) { $alok[$k]['sdh'][$rj['hari']] = (float)$rj['amt']; }
        }

        /* ---- jalan per hari, dari start sampai mana yang lebih dulu habis ---- */
        $akhir = ($h['end_date'] < $sampai) ? $h['end_date'] : $sampai;
        $info  = array('no_reg'   => $no_reg,
                       'pc'       => $pc,
                       'coa'      => $h['no_coa'],
                       'coa_nama' => isset($nm_prepaid[$h['no_coa']]) ? $nm_prepaid[$h['no_coa']] : '',
                       'bankout'  => (string)$h['no_bankout'],
                       'ket'      => trim((string)$h['keterangan']),
                       'hari'     => array(),
                       'sudah'    => 0,
                       'geser'    => array());

        /* Berapa yang sudah terjurnal per alokasi, ditumpuk sambil jalan -
           inilah bahan rumus penyembuh diri.

           DIMULAI DARI HARI YANG TERJURNAL DI LUAR JADWAL SEKARANG, dan ini
           justru bagian yang paling mudah terlewat. Kalau RENTANG amortisasinya
           diubah - start digeser maju, atau end dimajukan - hari yang dulu
           terjurnal bisa jatuh DI LUAR rentang yang baru. Hari seperti itu
           tidak pernah dilewati gelung di bawah, jadi kalau nilainya tidak
           ikut dihitung di sini:

             - hari sebelum start baru  -> bebannya terjurnal DUA KALI
             - hari sesudah end baru    -> jumlahnya MELEBIHI nilai alokasi

           Biasanya tidak terjadi, karena mengubah registrasi membuang dulu
           seluruh jurnalnya (ppd_amo_hapus). Yang TIDAK dibuang: hari yang ada
           di periode TUTUP - dan hari itulah yang bisa tertinggal di luar
           rentang baru. Dgn dihitung di sini, sisa harinya memposting lebih
           sedikit dan totalnya tetap berhenti tepat di nilai alokasinya. */
        $terposting = array();
        $luar_n = 0;
        $luar_idr = 0.0;
        foreach ($alok as $k => $a) {
            $terposting[$k] = 0.0;
            foreach ($a['sdh'] as $hr_sdh => $v) {
                if ($hr_sdh < $h['start_date'] || $hr_sdh > $h['end_date']) {
                    $terposting[$k] += $v;
                    $luar_idr += $v;
                }
            }
        }
        foreach (array_keys($hari_sudah) as $hr_sdh) {
            if ($hr_sdh < $h['start_date'] || $hr_sdh > $h['end_date']) { $luar_n++; }
        }
        if ($luar_n > 0) {
            /* Sengaja TIDAK menyebut "periode tutup": yang di luar rentang bisa
               juga baris penutup yang baru diposting di bulan Open. Yang perlu
               diketahui cuma faktanya - ada yang terjurnal di luar jadwal, dan
               nilainya ikut dihitung supaya totalnya tetap pas. */
            $out['peringatan'][] = $no_reg . ': ' . $luar_n . ' hari terjurnal di LUAR rentang '
                                 . $h['start_date'] . ' s/d ' . $h['end_date'] . ' (Rp '
                                 . number_format($luar_idr, 2, '.', '')
                                 . ') - ikut diperhitungkan supaya total tetap pas alokasinya';
        }

        for ($d = $h['start_date']; $d <= $akhir; $d = ppd_amo_besok($d)) {

            /* Hari ini SUDAH terjurnal - tidak disentuh lagi (termasuk kalau
               nilainya sudah basi karena registrasinya diubah sesudah bulan
               itu ditutup). Yang sudah ada ikut dihitung sbg terposting,
               jadi selisihnya ditambal di hari berikutnya. */
            if (isset($hari_sudah[$d])) {
                foreach ($alok as $k => $a) {
                    if (isset($a['sdh'][$d])) { $terposting[$k] += $a['sdh'][$d]; }
                }
                $info['sudah']++;
                continue;
            }

            $legs  = array();
            $total = 0.0;
            foreach ($alok as $k => $a) {
                $kum   = ppd_kumulatif($a['amt'], $h['start_date'], $h['end_date'], $d);
                $nilai = round($kum - $terposting[$k], 2);
                if ($nilai <= 0) { continue; }   // bisa 0 kalau alokasinya recehan

                $ket = $a['ket'] !== '' ? $a['ket'] : $info['ket'];
                if ($ket === '') { $ket = $no_reg; }

                $legs[] = array('coa'     => $a['coa'],
                                'nama'    => isset($nm_beban[$a['coa']]) ? $nm_beban[$a['coa']] : '',
                                'cc'      => $a['cc'],
                                'nama_cc' => isset($nm_cc[$a['cc']]) ? $nm_cc[$a['cc']] : '',
                                'nilai'   => $nilai,
                                'ket'     => $ket);
                $terposting[$k] += $nilai;
                $total += $nilai;
            }

            if (!count($legs)) { continue; }

            $tgl_post = ppd_amo_tgl_post($conn, $d, $cache_tutup);
            if ($tgl_post !== $d) { $info['geser'][substr($d, 0, 7)] = $tgl_post; }

            $info['hari'][] = array('hari'     => $d,
                                    'tgl_post' => $tgl_post,
                                    'total'    => round($total, 2),
                                    'legs'     => $legs);
        }

        /* ------------------------------------------------------- SISA AKHIR
           Jadwalnya sudah habis (end_date lewat) tapi masih ada yang belum
           terjurnal. Terjadi kalau rentangnya DIPENDEKKAN sementara hari-hari
           lamanya terkunci di periode tutup: hari yang tersisa tidak cukup -
           bahkan bisa tidak ada sama sekali - untuk menampung kekurangannya.

           Tanpa penutup ini, sisa itu MENGGANTUNG selamanya: saldo prepaid di
           buku besar tidak pernah habis padahal jadwalnya sudah selesai, dan
           tidak ada satu pun layar yang memberi tahu.

           Diposting sekali di tanggal Open terdekat dari end_date. Hari
           acuannya (reff_date) ikut tanggal posting itu, bukan end_date, supaya
           tidak bertabrakan dgn hari yang sudah terjurnal. Panggilan berikutnya
           membaca baris ini sbg "sudah terjurnal", sisanya jadi nol, dan
           penutup ini tidak terbit lagi. */
        if ($h['end_date'] <= $sampai) {
            $legs  = array();
            $total = 0.0;
            $lebih = 0.0;
            foreach ($alok as $k => $a) {
                $sisa = round($a['amt'] - $terposting[$k], 2);
                if ($sisa < 0) { $lebih += $sisa; continue; }
                if ($sisa == 0) { continue; }

                $ket = $a['ket'] !== '' ? $a['ket'] : $info['ket'];
                if ($ket === '') { $ket = $no_reg; }

                $legs[] = array('coa'     => $a['coa'],
                                'nama'    => isset($nm_beban[$a['coa']]) ? $nm_beban[$a['coa']] : '',
                                'cc'      => $a['cc'],
                                'nama_cc' => isset($nm_cc[$a['cc']]) ? $nm_cc[$a['cc']] : '',
                                'nilai'   => $sisa,
                                'ket'     => $ket);
                $terposting[$k] += $sisa;
                $total += $sisa;
            }

            if (count($legs)) {
                $tgl_post = ppd_amo_tgl_post($conn, $h['end_date'], $cache_tutup);
                $info['hari'][] = array('hari'     => $tgl_post,
                                        'tgl_post' => $tgl_post,
                                        'total'    => round($total, 2),
                                        'legs'     => $legs,
                                        'penutup'  => true);
                $out['peringatan'][] = $no_reg . ': jadwalnya sudah habis tapi masih kurang Rp '
                                     . number_format($total, 2, '.', '')
                                     . ' - diposting sekali di ' . $tgl_post . ' sbg penutup';
            }

            /* KELEBIHAN TIDAK DIBALIK SENDIRI. Kalau yang terlanjur terjurnal
               lebih besar dari alokasinya - misalnya alokasinya dikecilkan
               sesudah bulannya ditutup - membalikkannya berarti menulis ke
               buku yang sudah ditutup. Itu keputusan akuntansi, bukan
               keputusan tugas terjadwal; yang bisa dilakukan di sini cuma
               memastikan orang melihatnya. */
            if (round($lebih, 2) < 0) {
                $out['peringatan'][] = $no_reg . ': terjurnal Rp '
                                     . number_format(abs($lebih), 2, '.', '')
                                     . ' LEBIH besar dari alokasinya - ada di periode tutup, '
                                     . 'perlu jurnal balik manual';
            }
        }

        if (count($info['hari']) || $info['sudah']) { $out['reg'][$no_reg] = $info; }
    }

    return $out;
}

/* -------------------------------------------------------------------------
   POST

   Menulis hasil ppd_amo_hitung() dalam SATU transaksi. Kalau ada satu
   registrasi yang gagal, tidak ada yang tersimpan sebagian - pola yang sama
   dengan fxApPost().

   Return array('ok'=>bool, 'message'=>string, 'reg'=>array(ringkasan per
   registrasi), 'baris'=>int, 'nilai'=>float).
   ------------------------------------------------------------------------- */
function ppd_amo_post($conn, $hasil, $user)
{
    $ringkas = array();
    if (empty($hasil['reg'])) {
        return array('ok' => true, 'message' => '', 'reg' => $ringkas, 'baris' => 0, 'nilai' => 0);
    }

    $now = date('Y-m-d H:i:s');
    $u   = ppd_esc($conn, $user);
    $ty  = ppd_esc($conn, PPD_TYPE_JURNAL);
    $st  = ppd_esc($conn, PPD_AMO_STATUS);

    mysqli_query($conn, 'START TRANSACTION');

    $jml_baris = 0;
    $jml_nilai = 0.0;

    foreach ($hasil['reg'] as $no_reg => $info) {
        if (!count($info['hari'])) {
            $ringkas[] = array('no_reg' => $no_reg, 'hari' => 0, 'baris' => 0,
                               'nilai' => 0, 'sudah' => $info['sudah'], 'doc' => array());
            continue;
        }

        $pc  = ppd_esc($conn, $info['pc']);
        /* reff_doc = nomor BANK OUT-nya (diminta pemakai 3 Des 2026). Nomor
           registrasinya tidak hilang - ia jadi awalan nomor jurnalnya. */
        $bo  = ppd_esc($conn, $info['bankout'] !== '' ? $info['bankout'] : '-');
        $urut = ppd_amo_urut_akhir($conn, $no_reg);
        $dibuat = array();      // nomor dokumen yang dibuat panggilan ini
        $r_hari = 0;
        $r_baris = 0;
        $r_nilai = 0.0;

        foreach ($info['hari'] as $hr) {
            /* SATU DOKUMEN PER HARI, nomornya lanjut dari urut terakhir yang
               sudah dipakai registrasi ini. Harinya diproses urut tanggal
               (ppd_amo_hitung menyusunnya begitu), jadi nomor yang lebih besar
               selalu hari yang lebih belakangan. */
            $urut++;
            $nomor = ppd_amo_nomor($no_reg, $urut);
            $dibuat[] = $nomor;

            $doc = ppd_esc($conn, $nomor);
            $tj  = ppd_esc($conn, $hr['tgl_post']);
            $rd  = ppd_esc($conn, $hr['hari']);

            /* Keterangan mengikuti kebiasaan jurnal amortisasi lama:
               "AMORTISASI <nama bebannya> <tanggal>", huruf besar. Kalau
               tanggal postingnya tergeser karena periodenya tutup, hari
               aslinya ikut ditulis - kalau tidak, tidak ada satu pun tempat
               yang menjelaskan kenapa nilainya menumpuk di satu tanggal. */
            $geser = ($hr['tgl_post'] !== $hr['hari']);
            $sebut = ppd_amo_tgl_indo($hr['hari']) . ($geser ? ' (PERIODE TUTUP)' : '');
            /* Baris penutup bukan amortisasi "hari itu" - ia sisa jadwal yang
               tidak kebagian hari. Kalau keterangannya ditulis seperti hari
               biasa, nilainya yang jauh lebih besar akan terbaca seperti salah
               hitung. */
            if (!empty($hr['penutup'])) {
                $sebut = 'PENUTUP SISA JADWAL ' . ppd_amo_tgl_indo($hr['hari']);
            }

            $baris = array();
            foreach ($hr['legs'] as $g) {
                $baris[] = array($g['coa'], $g['nama'], $g['cc'], $g['nama_cc'],
                                 $g['nilai'], 0,
                                 'AMORTISASI ' . $g['ket'] . ' ' . $sebut);
            }
            /* SATU baris credit per hari, cost center '-' - bentuk yang sama
               dgn jurnal amortisasi lama & dgn aturan pemakai 27 Nov 2026
               ("coa 1.51.01 yang di credit 1 baris saja langsung sum"). */
            $ketp = $info['ket'] !== '' ? $info['ket'] : $no_reg;
            $baris[] = array($info['coa'], $info['coa_nama'], '-', '-',
                             0, $hr['total'],
                             'AMORTISASI ' . $ketp . ' ' . $sebut);

            /* Penjaga sebelum menulis: harinya harus seimbang. Diperiksa per
               HARI, bukan per dokumen - supaya kalau nanti ada hari yang
               tidak seimbang, yang ketahuan hari mana. */
            $dr = 0.0; $cr = 0.0;
            foreach ($baris as $b) { $dr += $b[4]; $cr += $b[5]; }
            if (round($dr - $cr, 2) != 0) {
                mysqli_query($conn, 'ROLLBACK');
                return array('ok' => false, 'reg' => $ringkas, 'baris' => 0, 'nilai' => 0,
                             'message' => $no_reg . ' ' . $hr['hari'] . ': jurnal tidak seimbang ('
                                        . $dr . ' vs ' . $cr . ')');
            }

            foreach ($baris as $b) {
                $c   = ppd_esc($conn, $b[0]);
                $nc  = ppd_esc($conn, $b[1]);
                $cc  = ppd_esc($conn, $b[2]);
                $ncc = ppd_esc($conn, $b[3]);
                $db  = (float)$b[4];
                $kr  = (float)$b[5];
                $kt  = ppd_esc($conn, mb_strtoupper(mb_substr($b[6], 0, 290)));

                /* curr IDR & rate 1 WAJIB: laporan GL menghitung ulang
                   ROUND(debit * rate), jadi menulis kurs dokumen asli di sini
                   membuat nilainya terkali dua kali. */
                $ok = mysqli_query($conn,
                    "INSERT INTO tbl_list_journal
                      (no_journal, tgl_journal, type_journal, no_coa, nama_coa,
                       no_costcenter, nama_costcenter, reff_doc, reff_date,
                       buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr,
                       status, keterangan, create_by, create_date,
                       approve_by, approve_date, created_at, profit_center)
                     VALUES
                      ('$doc', '$tj', '$ty', '$c', '$nc',
                       '$cc', '$ncc', '$bo', '$rd',
                       '-', '-', 'IDR', 1, $db, $kr, $db, $kr,
                       '$st', '$kt', '$u', '$now',
                       '$u', '$now', '$now', '$pc')");
                if (!$ok) {
                    $pesan = mysqli_error($conn);
                    mysqli_query($conn, 'ROLLBACK');
                    return array('ok' => false, 'reg' => $ringkas, 'baris' => 0, 'nilai' => 0,
                                 'message' => $no_reg . ' ' . $hr['hari'] . ': ' . $pesan);
                }
                $r_baris++;
            }
            $r_hari++;
            $r_nilai += $hr['total'];
        }

        $jml_baris += $r_baris;
        $jml_nilai += $r_nilai;
        /* Nomornya bisa puluhan dalam sekali jalan - yang ditulis di log cukup
           yang pertama dan yang terakhir, supaya satu barisnya tetap terbaca. */
        $doc_sebut = array();
        if (count($dibuat)) {
            $doc_sebut[] = $dibuat[0];
            if (count($dibuat) > 1) { $doc_sebut[] = '... ' . $dibuat[count($dibuat) - 1]; }
        }
        $ringkas[] = array('no_reg' => $no_reg, 'hari' => $r_hari, 'baris' => $r_baris,
                           'nilai' => round($r_nilai, 2), 'sudah' => $info['sudah'],
                           'doc' => $doc_sebut, 'geser' => $info['geser']);
    }

    mysqli_query($conn, 'COMMIT');

    return array('ok' => true, 'message' => '', 'reg' => $ringkas,
                 'baris' => $jml_baris, 'nilai' => round($jml_nilai, 2));
}

/* -------------------------------------------------------------------------
   MEMBUANG JURNAL AMORTISASI SEBUAH REGISTRASI

   Dipakai prepaid_registration_simpan.php waktu registrasinya DIUBAH atau
   DIBATALKAN: harinya dibuang supaya diposting ulang dgn angka yang baru -
   itulah yang membuat "ubah regis, jurnalnya ikut terupdate" jalan.

   YANG DI PERIODE TUTUP TIDAK DIBONGKAR. Buku yang sudah ditutup tidak boleh
   diubah ke belakang; harinya dibiarkan apa adanya dan jumlahnya dikembalikan
   supaya pemanggilnya bisa memberi tahu. Nilainya tidak hilang: rumus
   penyembuh diri di ppd_amo_hitung() menambal selisihnya di hari berikutnya
   yang diposting.

   $ke_cancel = true -> barisnya disalin dulu ke tbl_list_journal_cancel.

   Return array('hapus'=>int baris dibuang, 'beku'=>int baris di periode tutup,
   'salah'=>string).
   ------------------------------------------------------------------------- */
/* Hari yang MASIH terjurnal tapi berada DI LUAR rentang amortisasi yang
   berlaku sekarang.

   Dipanggil SESUDAH ppd_amo_hapus() waktu registrasinya diubah: yang tersisa
   di sana cuma hari di periode TUTUP, dan kalau rentangnya baru saja dipendekkan
   atau digeser, hari-hari itu jadi yatim - bebannya sudah telanjur masuk buku
   yang tidak boleh dibongkar lagi. Jumlahnya dipakai memberi tahu pemakai;
   angkanya sendiri sudah diperhitungkan ppd_amo_hitung() di sisa hari, jadi
   total jurnalnya tetap berhenti tepat di nilai alokasi.

   Return array('n' => jumlah hari, 'nilai' => rupiahnya). */
function ppd_amo_luar_rentang($conn, $no_reg, $start, $end)
{
    $s = ppd_esc($conn, $start);
    $e = ppd_esc($conn, $end);
    $q = mysqli_query($conn,
        "SELECT COUNT(DISTINCT reff_date) n, COALESCE(SUM(credit_idr), 0) nilai
           FROM tbl_list_journal
          WHERE no_journal LIKE '" . ppd_amo_pola($conn, $no_reg) . "'
            AND status <> 'Cancel'
            AND reff_date IS NOT NULL AND reff_date <> '0000-00-00'
            AND (reff_date < '$s' OR reff_date > '$e')");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    return array('n' => $r ? (int)$r['n'] : 0, 'nilai' => $r ? (float)$r['nilai'] : 0.0);
}

/* Potongan SQL "seluruh jurnal milik registrasi ini".

   DUA POLA SEKALIGUS: nomor jurnal yang SAMA PERSIS dgn nomor registrasinya
   (sisa aturan 27 Nov 2026, waktu registrasi masih membuat jurnal sendiri)
   dan yang berawalan nomor itu lalu berakhiran urut harian. Kalau cuma pola
   kedua yang diperiksa, jurnal lama yang kebetulan masih tertinggal lolos
   dari penjaga closing - dan itu justru baris yang paling tua. */
function ppd_amo_syarat_milik($conn, $no_reg)
{
    return " (no_journal = '" . ppd_esc($conn, $no_reg) . "'"
         . "  OR no_journal LIKE '" . ppd_amo_pola($conn, $no_reg) . "') ";
}

/* Potongan SQL "tanggal jurnalnya ada di periode yang masih Open".

   Ditulis sebagai syarat SQL, bukan diperiksa baris demi baris di PHP: jumlah
   barisnya bisa ribuan. Dua ujinya sama dengan closing_check() - (1) tidak
   lebih tua dari periode Open pertama, (2) periode yang memuatnya tidak
   ber-status selain Open. */
function ppd_amo_syarat_buka($conn)
{
    $s = " AND NOT EXISTS (SELECT 1 FROM tbl_closing_periode p
                            WHERE tgl_journal BETWEEN p.tgl_awal AND p.tgl_akhir
                              AND LOWER(p.status_closing) <> 'open') ";
    $min = closing_min_date($conn);
    if ($min) { $s .= " AND tgl_journal >= '" . ppd_esc($conn, $min) . "' "; }
    return $s;
}

/* BACA SAJA: berapa baris jurnal registrasi ini yang ada di periode TUTUP,
   dan bulan apa saja.

   Dipakai Cancel sebagai PENOLAK (diminta pemakai 3 Des 2026: "ngga bisa
   cancel kalau sudah closing"). Membatalkan registrasi berarti membuang
   jurnalnya; kalau jurnalnya sudah masuk buku yang ditutup, membuangnya
   sama saja membongkar buku itu. Lebih baik ditolak terang-terangan daripada
   dibatalkan setengah - dulu sisa barisnya cuma dilaporkan di pesan, dan itu
   meninggalkan registrasi ber-status Cancel yang bebannya masih jalan di
   buku besar.

   Return array('n' => int, 'bulan' => array('Nov 2026', ...)). */
function ppd_amo_periksa_beku($conn, $no_reg)
{
    $syarat = ppd_amo_syarat_milik($conn, $no_reg);
    $buka   = ppd_amo_syarat_buka($conn);

    $out = array('n' => 0, 'bulan' => array());
    $q = mysqli_query($conn,
        "SELECT DATE_FORMAT(tgl_journal, '%b %Y') bln, COUNT(*) n, MIN(tgl_journal) urut
           FROM tbl_list_journal
          WHERE $syarat AND NOT (1=1 $buka)
          GROUP BY DATE_FORMAT(tgl_journal, '%b %Y')
          ORDER BY urut");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $out['n'] += (int)$r['n'];
        $out['bulan'][] = $r['bln'];
    }
    return $out;
}

function ppd_amo_hapus($conn, $no_reg, $ke_cancel = false)
{
    $syarat = " no_journal LIKE '" . ppd_amo_pola($conn, $no_reg) . "' ";
    $buka   = ppd_amo_syarat_buka($conn);

    $kosong = array('hapus' => 0, 'beku' => 0, 'bulan_beku' => array(), 'salah' => '');

    $q = mysqli_query($conn,
        "SELECT COUNT(*) semua,
                SUM(CASE WHEN 1=1 $buka THEN 1 ELSE 0 END) boleh
           FROM tbl_list_journal WHERE $syarat");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    if (!$r) { $kosong['salah'] = mysqli_error($conn); return $kosong; }

    $semua = (int)$r['semua'];
    $boleh = (int)$r['boleh'];
    if ($semua === 0) { return $kosong; }

    /* BULAN MANA SAJA yang beku - bukan cuma berapa barisnya. Pesan "3 baris
       di periode tutup" tidak memberi tahu apa pun yang bisa ditindaklanjuti;
       "Nov 2026" bisa langsung dicocokkan orang ke bukunya. */
    $bulan_beku = array();
    if ($semua > $boleh) {
        $qb = mysqli_query($conn,
            "SELECT DISTINCT DATE_FORMAT(tgl_journal, '%b %Y') bln, MIN(tgl_journal) urut
               FROM tbl_list_journal
              WHERE $syarat AND NOT (1=1 $buka)
              GROUP BY DATE_FORMAT(tgl_journal, '%b %Y')
              ORDER BY urut");
        while ($qb && $rb = mysqli_fetch_assoc($qb)) { $bulan_beku[] = $rb['bln']; }
    }

    $hasil = array('hapus' => 0, 'beku' => $semua - $boleh,
                   'bulan_beku' => $bulan_beku, 'salah' => '');

    if ($ke_cancel && $boleh > 0) {
        if (!mysqli_query($conn, "INSERT INTO tbl_list_journal_cancel
                                  (SELECT * FROM tbl_list_journal WHERE $syarat $buka)")) {
            $hasil['salah'] = mysqli_error($conn);
            return $hasil;
        }
    }
    if ($boleh > 0) {
        if (!mysqli_query($conn, "DELETE FROM tbl_list_journal WHERE $syarat $buka")) {
            $hasil['salah'] = mysqli_error($conn);
            return $hasil;
        }
    }

    $hasil['hapus'] = $boleh;
    return $hasil;
}

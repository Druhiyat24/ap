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
   SATU TANGGAL SATU NOMOR, dipisah per profit center:

       PE/NAG/1226/00001
       PE/NAK/1226/00001     (profit center lain, seri sendiri)
       PE/NAG/1226/00002     (tanggal berikutnya)

   Isinya amortisasi tanggal itu untuk SEMUA registrasi di profit center itu:

     Dr  <COA beban>    cost center barisnya   sebesar amortisasi hari itu
     Cr  <COA prepaid>  cost center '-'        sejumlah hari itu, 1 baris
                                               PER REGISTRASI

   Lima registrasi yang jatuh di tanggal yang sama tetap SATU nomor dokumen.
   Ditegaskan pemakai 4 Des 2026: "1 tanggal 1 nomor jurnal". Jadi yang jadi
   kunci TANGGAL JURNALNYA, bukan hari bebannya - kalau ada hari yang digeser
   dari periode tutup, hari-hari itu ikut masuk ke dokumen tanggal tujuannya,
   dan hari bebannya masing-masing tetap tercatat per baris di reff_date.

   Diminta pemakai 4 Des 2026: "penomoran pun sehari 1 nomor jurnal, jadi nomor
   regis tidak akan jadi patokan ... jadi walaupun nomor regis ada 5 jurnal per
   hari tetep satu 1 nomor contoh penomoran nya PE/(NAG atau NAK)/1226/00001,
   jadi dipisah saja per profit center nya reff doc tetep nomor bank".

   Bentuk sebelumnya (3 Des 2026) satu dokumen per hari PER REGISTRASI,
   bernomor <no_reg>-0001 - DIBUANG. Yang sebelum itu lagi (27 Nov) satu
   dokumen sebulan ber-awalan PAM/ - juga sudah dibuang. Dua-duanya masih
   DIKENALI waktu membaca (lihat ppd_amo_syarat_milik) supaya jurnal yang sudah
   ada tidak terjurnal dua kali, tapi tidak pernah dibuat lagi.

   ------------------------------------------------- SIAPA PEMILIK SATU BARIS
   Nomor dokumen sekarang DIPAKAI BERSAMA beberapa registrasi, jadi ia tidak
   bisa lagi menjawab "baris ini milik registrasi mana". Yang menjawab
   KETERANGANNYA, yang bentuknya tetap:

       no_journal  = PE/<pc>/<mmyy>/<urut>        -> dokumen tanggal itu
       keterangan  = AMORTISASI <no_reg> <ket>    -> milik registrasi mana
       reff_doc    = nomor Bank Out               -> sumber uangnya, PER BARIS
       reff_date   = hari amortisasinya

   Contohnya: "AMORTISASI PAR/NAG/1226/00001 SEWA GUDANG A".

   reff_doc disimpan per BARIS, bukan per dokumen - itu yang membuat "reff doc
   tetap nomor bank" tetap bisa dipenuhi walau satu dokumen memuat beberapa
   Bank Out sekaligus.

   Keterangan sbg kunci memang tidak seindah kolom sendiri, tapi itu yang
   diminta ("nomor regis akan mengisi deskripsi di concat dengan deskripsi yang
   diisi") dan aman dipakai: nomor registrasi selalu berakhir 5 angka dgn lebar
   tetap, jadi satu nomor tidak mungkin jadi awalan nomor lain.

   YANG WAJIB DIJAGA: susunan "<kata pembuka> <spasi> <no_reg>" di awal
   keterangan, tanpa apa pun di antaranya. Kata pembukanya satu tetapan,
   PPD_AMO_KET_AWAL di prepaid_lib.php (sekarang "AMORTISASI", diminta pemakai
   4 Des 2026), dan KETIGA tempat menurunkan dirinya dari tetapan itu: yang
   MENULIS (ppd_amo_ket), yang MENCARI pemilik baris (ppd_amo_syarat_milik),
   dan yang MERINGKAS untuk modal View (ppd_jurnal_ringkas). Kalau kata itu
   diubah cuma di salah satunya, jurnal yang sudah ada mendadak tidak dikenali
   pemiliknya dan harinya diposting ULANG - bebannya masuk dua kali.

   PENOMORANNYA SERI PER (PROFIT CENTER x BULAN), lanjut dari MAX(RIGHT(
   no_journal,5)) + 1, dan tbl_list_journal_cancel ikut dibaca supaya nomor
   dokumen yang pernah dibatalkan tidak dipakai ulang. Bulannya diambil dari
   TANGGAL JURNALNYA, bukan hari amortisasinya - keduanya bisa beda kalau
   harinya digeser karena periode tutup, dan nomor dokumen harus satu bulan dgn
   tanggal dokumennya seperti seluruh menu lain.

   Awalan PE/ diperiksa baca-saja ke PRODUKSI 4 Des 2026 dan BEBAS: 0 baris di
   tbl_list_journal, tbl_list_journal_cancel dan tbl_memorial_journal, dan tidak
   ada awalan 'PE' di seluruh daftar awalan nomor jurnal produksi.

   ------------------------------------------------------- KUNCI IDEMPOTENSINYA
   ppd_amo_syarat_milik()  -> baris milik registrasi ini (3 pola, lihat atas)
   reff_date               -> hari apa yang dibayar baris ini

   reff_date dipakai, BUKAN tgl_journal, karena tgl_journal bisa bergeser
   (lihat periode tutup di bawah) - kalau yang dipakai tgl_journal, hari yang
   digeser akan dianggap belum terjurnal dan diposting ulang tiap malam.
   Saringan awalnya (no_journal LIKE 'PE/%') memakai indeks no_journal, jadi
   LIKE pada keterangan tidak pernah menyapu seluruh tabel jurnal.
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

/* AWALAN NOMOR JURNALNYA - seri sendiri, lepas dari nomor registrasi.
   Bentuknya PE/<profit center>/<mmyy>/<5 angka>, mis. PE/NAG/1226/00001.

   PPD_AMO_AWALAN sendiri didefinisikan di prepaid_lib.php, bukan di sini -
   ppd_jurnal_ringkas() di sana juga memakainya, dan berkas ini yang me-require
   pustaka itu, tidak sebaliknya. Alasan lengkapnya ada di komentarnya.

   Diperiksa baca-saja ke PRODUKSI 4 Des 2026 dan BEBAS: 0 baris ber-awalan
   'PE/' di tbl_list_journal, tbl_list_journal_cancel maupun
   tbl_memorial_journal (kolomnya no_mj), dan tidak ada awalan 'PE' di seluruh
   daftar awalan nomor jurnal produksi (yang ada GM, GACC, GK, BK, SI, KKK,
   WIP, GEN, MEMO, PV-AP, KKM, BM, GG, GB, dan beberapa yang berupa angka). */

/* Pemisah nomor registrasi dan urut harian pada bentuk LAMA (PAR/.../00001-0001).
   Bentuk itu tidak dibuat lagi sejak 4 Des 2026, tapi tetap dikenali supaya
   jurnal yang sudah ada tidak terjurnal dua kali - lihat ppd_amo_syarat_milik(). */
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

/* ------------------------------------------------- PENOMORAN (sejak 4 Des 2026)

   SATU TANGGAL SATU NOMOR, DIPISAH PER PROFIT CENTER:

       PE/NAG/1226/00001
       ^  ^   ^    ^
       |  |   |    urut 5 angka, seri sendiri per (profit center x bulan)
       |  |   bulan & tahun tanggal jurnalnya
       |  profit center - NAG atau NAK, dipisah atas permintaan pemakai
       awalan tetap

   Nomor registrasi TIDAK ikut di sini. Satu dokumen memuat amortisasi SEMUA
   registrasi yang jatuh di tanggal itu untuk profit center itu - lima
   registrasi tetap satu nomor. Hubungan jurnal -> registrasi dibawa
   KETERANGANNYA - "AMORTISASI <no_reg> <deskripsi>" (lihat ppd_amo_ket dan
   ppd_amo_syarat_milik).

   Bulan serinya diambil dari TANGGAL JURNALNYA (tgl_journal), bukan hari
   amortisasinya (reff_date). Keduanya bisa beda kalau harinya digeser karena
   periodenya tutup - dan nomor dokumen harus satu bulan dgn tanggal
   dokumennya, mengikuti seluruh menu lain. Dokumennya pun dikelompokkan dgn
   tanggal yang sama ini, jadi satu tanggal tidak mungkin punya dua nomor. */
function ppd_amo_awalan_seri($pc, $tgl_journal)
{
    return PPD_AMO_AWALAN . '/' . $pc . '/' . date('my', strtotime($tgl_journal)) . '/';
}

/* Urut terakhir yang sudah dipakai sebuah seri. 0 kalau belum ada.

   tbl_list_journal_cancel IKUT DIBACA: nomor dokumen yang pernah dibatalkan
   tidak boleh dipakai ulang, kalau tidak ada dua dokumen bernomor sama dgn isi
   berbeda - satu di tabel hidup, satu di tabel batal.

   RIGHT(no_journal,5) dipakai, pola yang sama dgn seluruh menu lain, dan
   dibatasi awalan serinya sendiri jadi tidak mungkin menjaring nomor menu
   lain. */
function ppd_amo_urut_seri($conn, $awalan)
{
    $like = ppd_esc($conn, $awalan) . '%';
    $q = mysqli_query($conn,
        "SELECT MAX(CAST(RIGHT(no_journal, 5) AS UNSIGNED)) n FROM (
             SELECT no_journal FROM tbl_list_journal        WHERE no_journal LIKE '$like'
             UNION ALL
             SELECT no_journal FROM tbl_list_journal_cancel  WHERE no_journal LIKE '$like'
         ) x");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    return ($r && $r['n']) ? (int)$r['n'] : 0;
}

/* Nomor dokumen amortisasi untuk satu tanggal di satu profit center.

   NOMOR YANG SUDAH ADA DI TANGGAL ITU DIPAKAI LAGI, bukan dibuatkan yang baru.
   Ini yang membuat "1 tanggal 1 nomor jurnal" tetap benar seiring waktu, bukan
   cuma pada posting pertama:

     hari ke-1   registrasi A & B terjurnal   -> PE/NAG/1226/00003
     lalu B diubah                            -> baris B dibuang dari dokumen itu
     scheduler jalan lagi                     -> baris B yang baru MASUK KEMBALI
                                                 ke PE/NAG/1226/00003

   Tanpa pemakaian ulang ini, putaran terakhir akan menerbitkan
   PE/NAG/1226/00004 di tanggal yang SAMA - dan tanggal itu punya dua nomor.
   Mengubah satu registrasi bukan kejadian langka, jadi cacatnya pasti muncul.

   Dicari MIN(no_journal) supaya jawabannya tidak berubah-ubah kalau karena
   sebab apa pun sebuah tanggal sempat punya dua nomor.

   tbl_list_journal_cancel SENGAJA TIDAK dilihat di sini: kalau seluruh baris
   sebuah tanggal pernah dibatalkan, dokumennya sudah pindah ke tabel batal -
   memakai nomornya lagi berarti ada dua dokumen bernomor sama dgn isi berbeda,
   satu di tabel hidup dan satu di tabel batal. Untuk keadaan itu dibuat nomor
   baru, dan ppd_amo_urut_seri() memang membaca kedua tabel supaya nomornya
   tidak menabrak yang sudah dibatalkan.

   $pakai menyimpan urut terakhir PER SERI selama satu panggilan, karena satu
   kali jalan bisa membuat banyak dokumen di seri yang sama (scheduler yang
   tidak jalan beberapa hari memposting hari-hari yang terlewat sekaligus).
   Tanpa itu, kedua dokumen membaca MAX yang sama dari tabel dan mendapat nomor
   yang sama - baris dokumennya tercampur dan tidak ada yang bersuara, karena
   no_journal memang tidak unik di tabel jurnal. */
function ppd_amo_nomor_hari($conn, $pc, $tgl_journal, &$pakai)
{
    $awalan = ppd_amo_awalan_seri($pc, $tgl_journal);

    /* Sudah ada dokumen amortisasi di tanggal & profit center ini? Pakai itu.
       Disaring lewat AWALAN nomornya (bukan kolom profit_center) supaya indeks
       no_journal terpakai; awalan itu sendiri sudah memuat profit center-nya. */
    $like = ppd_esc($conn, PPD_AMO_AWALAN . '/' . $pc . '/') . '%';
    $t    = ppd_esc($conn, $tgl_journal);
    $q = mysqli_query($conn,
        "SELECT MIN(no_journal) n FROM tbl_list_journal
          WHERE no_journal LIKE '$like' AND tgl_journal = '$t'");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    if ($r && $r['n'] !== null && $r['n'] !== '') { return $r['n']; }

    if (!isset($pakai[$awalan])) { $pakai[$awalan] = ppd_amo_urut_seri($conn, $awalan); }
    $pakai[$awalan]++;
    return $awalan . str_pad($pakai[$awalan], 5, '0', STR_PAD_LEFT);
}

/* Keterangan baris jurnalnya: KATA PEMBUKA, nomor registrasi, lalu
   keterangannya.

       AMORTISASI PAR/NAG/1226/00001 SEWA GUDANG A

   Diminta pemakai 4 Des 2026: "nomor regis akan mengisi deskripsi di concat
   dengan deskripsi yang diisi", lalu "keterangan depannya tambahkan kata
   amortisasi". Nomor registrasi dulu ada di NOMOR jurnalnya; sejak nomornya
   jadi satu per tanggal, keterangan inilah satu-satunya tempat yang menyebut
   registrasi mana - jadi bentuknya bukan soal rapi-rapian,
   ppd_amo_syarat_milik() dan ppd_jurnal_ringkas() membacanya untuk menentukan
   kepemilikan baris.

   SUSUNANNYA MENGIKAT: kata pembuka (PPD_AMO_KET_AWAL) lalu SATU spasi lalu
   nomor registrasi, tanpa apa pun di antaranya. Dua pembaca itu menghitung
   posisi nomornya dari panjang kata pembukanya. */
function ppd_amo_ket($no_reg, $ket, $sebut = '')
{
    $t = PPD_AMO_KET_AWAL . ' ' . $no_reg;
    if ($ket !== '')   { $t .= ' ' . $ket; }
    if ($sebut !== '') { $t .= ' ' . $sebut; }
    return $t;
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
              WHERE " . ppd_amo_syarat_milik($conn, $no_reg) . "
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

                /* Nomor registrasinya TIDAK ditempelkan di sini. Sejak 4 Des
                   2026 ppd_amo_ket() yang menaruhnya di DEPAN tiap keterangan;
                   kalau di sini juga dipakai sbg pengganti, nomornya tertulis
                   dua kali. Kosong boleh - yang tersimpan nanti nomor
                   registrasinya saja. */
                $ket = $a['ket'] !== '' ? $a['ket'] : $info['ket'];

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

                /* Nomor registrasinya TIDAK ditempelkan di sini. Sejak 4 Des
                   2026 ppd_amo_ket() yang menaruhnya di DEPAN tiap keterangan;
                   kalau di sini juga dipakai sbg pengganti, nomornya tertulis
                   dua kali. Kosong boleh - yang tersimpan nanti nomor
                   registrasinya saja. */
                $ket = $a['ket'] !== '' ? $a['ket'] : $info['ket'];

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

    /* ========== 1. DIKELOMPOKKAN ULANG: SATU DOKUMEN PER TANGGAL x PC
       ppd_amo_hitung() menghitung PER REGISTRASI - memang begitu seharusnya,
       rumus penyembuh dirinya milik tiap registrasi. Yang berubah 4 Des 2026
       cuma pembungkusnya: semua yang jatuh di tanggal & profit center yang
       sama masuk SATU dokumen, berapa pun registrasi yang ada di dalamnya.

       KUNCINYA TANGGAL JURNALNYA (tgl_post), BUKAN hari amortisasinya.
       Pemakai menegaskannya 4 Des 2026: "1 tanggal 1 nomor jurnal". Bedanya
       baru kelihatan kalau ada periode TUTUP: beberapa hari beban bisa digeser
       ke satu tanggal Open yang sama, dan kalau yang dipakai kunci hari
       bebannya, tanggal itu akan punya beberapa nomor dokumen sekaligus -
       justru yang tidak diinginkan.

       Hari bebannya TIDAK hilang: ia tetap tersimpan per BARIS di reff_date,
       dan keterangannya menyebut hari aslinya kalau tergeser. Jadi satu
       dokumen bisa memuat baris ber-reff_date berbeda-beda - itu wajar, dan
       memang satu-satunya cara "1 tanggal 1 nomor" bisa dipenuhi tanpa
       kehilangan beban hari mana pun. */
    $grup = array();
    foreach ($hasil['reg'] as $no_reg => $info) {
        foreach ($info['hari'] as $hr) {
            $k = $hr['tgl_post'] . '|' . $info['pc'];
            if (!isset($grup[$k])) {
                $grup[$k] = array('pc'       => $info['pc'],
                                  'tgl_post' => $hr['tgl_post'],
                                  'blok'     => array());
            }
            $grup[$k]['blok'][] = array('no_reg' => $no_reg, 'info' => $info, 'hr' => $hr);
        }
    }
    /* Kuncinya "YYYY-MM-DD|PC", jadi ksort() = urut tanggal lalu profit center.
       Nomor dokumen diberikan mengikuti urutan ini, jadi nomor yang lebih besar
       selalu hari yang lebih belakangan. */
    ksort($grup);

    /* Ringkasan per registrasi - bentuknya DIPERTAHANKAN supaya pemanggilnya
       (prepaid_amo_run.php dan sync_selisih_kurs_scheduler.php) tidak perlu
       diubah. Disiapkan untuk SEMUA registrasi, termasuk yang tidak punya hari
       baru, karena log menyebut yang "up to date" juga. */
    $per_reg = array();
    foreach ($hasil['reg'] as $no_reg => $info) {
        $per_reg[$no_reg] = array('no_reg' => $no_reg, 'hari' => 0, 'baris' => 0,
                                  'nilai' => 0.0, 'sudah' => $info['sudah'],
                                  'doc' => array(), 'geser' => $info['geser']);
    }

    mysqli_query($conn, 'START TRANSACTION');

    $pakai     = array();   // urut terakhir per seri, selama panggilan ini saja
    $jml_baris = 0;
    $jml_nilai = 0.0;

    foreach ($grup as $g) {
        $pc    = ppd_esc($conn, $g['pc']);
        $nomor = ppd_amo_nomor_hari($conn, $g['pc'], $g['tgl_post'], $pakai);
        $doc   = ppd_esc($conn, $nomor);
        $tj    = ppd_esc($conn, $g['tgl_post']);

        /* Tiap baris: 0 coa, 1 nama coa, 2 cc, 3 nama cc, 4 debit, 5 credit,
           6 keterangan, 7 reff_doc (nomor Bank Out), 8 nomor registrasi,
           9 reff_date (hari beban yang dibayar baris itu).

           reff_doc DAN reff_date DISIMPAN PER BARIS, bukan per dokumen. Itu
           yang membuat dua hal sekaligus bisa dipenuhi: "reff doc tetap nomor
           bank" walau satu dokumen memuat beberapa Bank Out, dan "1 tanggal 1
           nomor jurnal" walau dokumen itu membayar beberapa hari beban yang
           tergeser dari periode tutup. */
        $baris = array();

        foreach ($g['blok'] as $b) {
            $no_reg = $b['no_reg'];
            $info   = $b['info'];
            $hr     = $b['hr'];

            /* Penanda yang hanya muncul kalau memang perlu dijelaskan:
                 - harinya digeser karena periodenya tutup -> hari ASLINYA
                   ditulis, kalau tidak tidak ada yang menjelaskan kenapa nilai
                   beberapa hari menumpuk di satu tanggal;
                 - baris penutup sisa jadwal -> nilainya jauh lebih besar dari
                   hari biasa dan akan terbaca seperti salah hitung.
               Di luar dua keadaan itu keterangannya bersih: nomor registrasi +
               keterangan yang diisi pemakai, persis permintaan 4 Des 2026.
               Tanggalnya tidak ditulis lagi - satu dokumen satu hari, dan
               tanggalnya sudah ada di tgl_journal & reff_date. */
            $sebut = ($hr['tgl_post'] !== $hr['hari'])
                   ? '(' . ppd_amo_tgl_indo($hr['hari']) . ' PERIODE TUTUP)' : '';
            if (!empty($hr['penutup'])) { $sebut = '(PENUTUP SISA JADWAL)'; }

            $bo = ($info['bankout'] !== '') ? $info['bankout'] : '-';

            $dr_blok = 0.0;
            foreach ($hr['legs'] as $leg) {
                $baris[] = array($leg['coa'], $leg['nama'], $leg['cc'], $leg['nama_cc'],
                                 $leg['nilai'], 0,
                                 ppd_amo_ket($no_reg, $leg['ket'], $sebut), $bo, $no_reg,
                                 $hr['hari']);
                $dr_blok += $leg['nilai'];
            }
            /* SATU baris credit per registrasi per hari, cost center '-' -
               aturan pemakai 27 Nov 2026 ("coa 1.51.01 yang di credit 1 baris
               saja langsung sum"). Satu per REGISTRASI, bukan satu per
               dokumen: COA prepaid-nya bisa beda antar registrasi, dan
               reff_doc-nya pasti beda. */
            $baris[] = array($info['coa'], $info['coa_nama'], '-', '-',
                             0, $hr['total'],
                             ppd_amo_ket($no_reg, $info['ket'], $sebut), $bo, $no_reg,
                             $hr['hari']);

            /* Penjaga PER BLOK (satu registrasi satu hari). Diperiksa di sini,
               bukan cuma per dokumen: dokumen yang memuat lima registrasi bisa
               seimbang secara keseluruhan sementara salah satu registrasinya
               pincang, dan yang perlu diketahui registrasi MANA. */
            if (round($dr_blok - $hr['total'], 2) != 0) {
                mysqli_query($conn, 'ROLLBACK');
                return array('ok' => false, 'reg' => array(), 'baris' => 0, 'nilai' => 0,
                             'message' => $no_reg . ' ' . $hr['hari'] . ': jurnal tidak seimbang ('
                                        . $dr_blok . ' vs ' . $hr['total'] . ')');
            }

            $per_reg[$no_reg]['hari']++;
            $per_reg[$no_reg]['nilai'] += $hr['total'];
            if (!in_array($nomor, $per_reg[$no_reg]['doc'], true)) {
                $per_reg[$no_reg]['doc'][] = $nomor;
            }
        }

        /* Penjaga PER DOKUMEN. Sudah pasti seimbang kalau tiap bloknya
           seimbang, tapi ini yang dilihat orang di buku besar - jadi tetap
           diperiksa sebelum satu baris pun ditulis. */
        $dr = 0.0; $cr = 0.0;
        foreach ($baris as $x) { $dr += $x[4]; $cr += $x[5]; }
        if (round($dr - $cr, 2) != 0) {
            mysqli_query($conn, 'ROLLBACK');
            return array('ok' => false, 'reg' => array(), 'baris' => 0, 'nilai' => 0,
                         'message' => $nomor . ': dokumen tidak seimbang (' . $dr . ' vs ' . $cr . ')');
        }

        foreach ($baris as $x) {
            $c   = ppd_esc($conn, $x[0]);
            $nc  = ppd_esc($conn, $x[1]);
            $cc  = ppd_esc($conn, $x[2]);
            $ncc = ppd_esc($conn, $x[3]);
            $db  = (float)$x[4];
            $kr  = (float)$x[5];
            $kt  = ppd_esc($conn, mb_strtoupper(mb_substr($x[6], 0, 290)));
            $bo  = ppd_esc($conn, $x[7]);
            $rd  = ppd_esc($conn, $x[9]);   // hari beban baris ini, bukan tgl dokumen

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
                return array('ok' => false, 'reg' => array(), 'baris' => 0, 'nilai' => 0,
                             'message' => $nomor . ' ' . $g['tgl_post'] . ': ' . $pesan);
            }
            $per_reg[$x[8]]['baris']++;
            $jml_baris++;
        }
        $jml_nilai += $cr;
    }

    mysqli_query($conn, 'COMMIT');

    /* Nomornya bisa puluhan dalam sekali jalan - yang ditulis di log cukup
       yang pertama dan yang terakhir, supaya satu barisnya tetap terbaca. */
    foreach ($per_reg as $no_reg => $r) {
        $d = $r['doc'];
        if (count($d) > 1) { $d = array($d[0], '... ' . $d[count($d) - 1]); }
        $r['doc']   = $d;
        $r['nilai'] = round($r['nilai'], 2);
        $ringkas[]  = $r;
    }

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
          WHERE " . ppd_amo_syarat_milik($conn, $no_reg) . "
            AND status <> 'Cancel'
            AND reff_date IS NOT NULL AND reff_date <> '0000-00-00'
            AND (reff_date < '$s' OR reff_date > '$e')");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    return array('n' => $r ? (int)$r['n'] : 0, 'nilai' => $r ? (float)$r['nilai'] : 0.0);
}

/* Potongan SQL "seluruh jurnal milik registrasi ini".

   TIGA POLA SEKALIGUS, dan ketiganya perlu:

     1. keterangan berbentuk "AMORTISASI <no_reg> ...", DI DALAM dokumen
        ber-awalan PE/ -> bentuk yang berlaku sejak 4 Des 2026. Nomor
           dokumennya sudah dibagi bersama registrasi lain, jadi nomor jurnal
           TIDAK bisa lagi dipakai menentukan kepemilikan - keterangannya yang
           bisa. Kata pembukanya diturunkan dari PPD_AMO_KET_AWAL, bukan
           ditulis mati, supaya ia tidak bisa berbeda dari yang dipakai
           ppd_amo_ket() waktu menulis.
     2. no_journal LIKE '<no_reg>-%'  -> bentuk 3 Des 2026 (satu dokumen per
        hari per registrasi, PAR/NAG/1226/00001-0001).
     3. no_journal = '<no_reg>'       -> bentuk 27 Nov 2026 (registrasi masih
        membuat jurnalnya sendiri waktu Save).

   Dua yang terakhir TIDAK dibuat lagi, tapi kalau tidak ikut diperiksa,
   jurnal lama yang masih ada akan dianggap "belum terjurnal" dan harinya
   diposting ULANG - bebannya masuk dua kali. Di produksi memang belum ada
   satu pun (diperiksa 4 Des 2026: 0 baris PAR/), tapi di salinan lokal ada.

   Pola 1 disaring awalan no_journal LEBIH DULU supaya indeks no_journal
   terpakai; tanpa itu LIKE pada keterangan menyapu seluruh tabel jurnal.
   Awalan keterangan aman dipakai sbg kunci karena nomor registrasi selalu
   berakhir 5 angka dgn lebar tetap - satu nomor tidak mungkin jadi awalan
   nomor lain. */
function ppd_amo_syarat_milik($conn, $no_reg)
{
    $n   = ppd_esc($conn, $no_reg);
    $awl = ppd_esc($conn, PPD_AMO_KET_AWAL . ' ' . $no_reg);
    return " ( (no_journal LIKE '" . ppd_esc($conn, PPD_AMO_AWALAN) . "/%'"
         . "    AND keterangan LIKE '" . $awl . "%')"
         . "   OR no_journal LIKE '" . ppd_amo_pola($conn, $no_reg) . "'"
         . "   OR no_journal = '" . $n . "' ) ";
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
    /* Penanda kepemilikan yang SAMA dipakai penjaga closing & pembaca "sudah
       terjurnal" - kalau ketiganya tidak membaca baris yang sama persis, yang
       ditolak dan yang dibuang bisa beda isi.

       Sejak 4 Des 2026 satu dokumen bisa memuat registrasi lain, jadi yang
       dibuang BARISNYA, bukan dokumennya. Dokumen yang tersisa tetap
       seimbang: tiap registrasi menyumbang set baris yang sudah seimbang
       sendiri (Dr beban-beban = Cr prepaid), jadi membuang satu set utuh
       tidak membuat dokumennya pincang. */
    $syarat = ppd_amo_syarat_milik($conn, $no_reg);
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

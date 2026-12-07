<?php
/* ============================================================================
   SUB LEDGER - PREPAID EXPENSE (hitungannya)

   Dipakai bersama oleh TIGA berkas, supaya angka di layar, di AJAX Search dan
   di Excel tidak mungkin berbeda:
     prepaid_subledger.php        layar + kepala tabel
     ajx_prepaid_subledger.php    isi tabel (DataTables)
     ekspor_prepaid_subledger.php Excel

   BENTUKNYA MENIRU SUB LEDGER VAT IN (ppn_masukan_report.php), permintaan
   pemakai 2 Des 2026: tabel bertingkat, tiap grup punya Currency / Amount OCY
   / Eqv IDR. Grupnya lima:

       Beginning + Addition - Amortization + Adjustment = Ending

   Istilahnya "Amortization", BUKAN "Deduction" - diminta pemakai.

   SATU BARIS = SATU REGISTRASI (satu aset prepaid). Yang Cancel tidak ikut:
   dokumen yang dibatalkan tidak punya saldo apa pun.

   ----------------------------------------------------------------------------
   DARI MANA ANGKANYA

   ADDITION      nilai registrasi, jatuh di TANGGAL BANK OUT-nya - karena di
                 situlah COA prepaid benar-benar didebit.

   AMORTIZATION  dihitung dari JADWAL, bukan dibaca dari jurnal: nilai
                 registrasi dibagi rata per hari sepanjang Start s/d End
                 (ppd_kumulatif(), rumus yang SAMA dipakai menu Amortization
                 Schedule). Jadi berapa pun rentang yang dipilih, yang
                 dihitung tepat bagian hari-harinya.

   ADJUSTMENT    memorial journal ber-type OTHERS (CMJ018) yang menyentuh COA
                 prepaid. Baris GM yang reff_doc-nya menyebut nomor registrasi
                 menempel ke registrasi itu; yang tidak menyebut apa pun TETAP
                 DITAMPILKAN sbg barisnya sendiri di bawah - tidak dibuang.
                 Angka yang hilang diam-diam dari sebuah subledger jauh lebih
                 sulit ketahuan daripada baris yang tidak punya induk.

   BEGINNING     keadaan sebelum tanggal From: addition yang Bank Out-nya
                 sudah lewat, dikurangi amortisasi s/d sehari sebelum From,
                 ditambah adjustment sebelum From.

   SALDO AWAL    Bank Out lama yang masih bersisa di cut-off. Di tabel ini
                 ia TIDAK istimewa: isinya registrasi juga (ditulis lewat SQL,
                 ber-sumber 'SALDO AWAL'), jadi ia ikut baris registrasi di
                 atas apa adanya - Beginning, Amortization, Ending dihitung
                 dgn rumus yang sama. Tidak ada penanda apa pun, tanpa warna
                 dan tanpa tulisan tambahan (diminta pemakai 3 Des 2026:
                 "tidak perlu ada keterangan row type dan tidak perlu
                 diwarnai"). Begitu daftarnya di-inject lengkap, jumlah kolom
                 Ending di sini cocok dgn saldo COA prepaid di buku besar.

   ----------------------------------------------------------------------------
   BELUM COCOK DGN BUKU BESAR - SETENGAH JALAN (3 Des 2026)

   Rencananya dua langkah, dan langkah pertamanya SUDAH jalan:

     1. SUDAH - registrasi tidak lagi membuat jurnal (3 Des 2026). Dulu
        PAR/... mengkredit COA prepaid SEKALIGUS di tanggal Start
        Amortization, jadi di buku besar saldo prepaid langsung nol sementara
        subledger ini menunjukkan saldo yang menyusut harian. Yang mendebit
        COA prepaid sekarang cuma jurnal Bank Out-nya (BK/..., Dr Prepaid /
        Cr Bank) - persis sisi Addition di tabel ini.

     2. BELUM - tugas terjadwal tengah malam yang memposting amortisasi HARI
        ITU, memakai angka dari jadwal yang sama dgn berkas ini (ppd_jadwal).
        Sampai itu jalan, kolom Amortization di sini masih "yang seharusnya",
        belum ada padanannya di buku besar - jadi saldo prepaid di buku besar
        sementara ini lebih besar daripada kolom Ending di tabel ini.

   Begitu langkah 2 jalan, keduanya cocok dgn sendirinya: angkanya memang
   dari rumus yang sama, bukan dari dua hitungan yang kebetulan mirip.

   Keterangan itu TIDAK ditulis di layar (diminta pemakai 2 Des 2026: pita
   peringatannya dibuang, &quot;itu nanti notes saja di menu doc nya&quot;) -
   penjelasannya ada di menu-docs, butir Sub Ledger - Prepaid Expense.
   ============================================================================ */

require_once __DIR__ . '/prepaid_lib.php';

/* Profit center ditulis KODENYA saja (NAG/NAK) - pemakai sempat meminta nama
   penuh lalu membatalkannya di hari yang sama, 2 Des 2026: "profit center
   ngga perlu full nama singkatan saja". Di tabel selebar ini kodenya memang
   lebih enak dibaca, dan sebutannya sudah dikenal semua orang.

   Type memorial journal yang dianggap Adjustment. Ditulis sbg daftar, bukan
   satu nilai: kalau suatu saat pemakai memakai kategori lain, tinggal
   ditambah di sini - satu tempat untuk layar, AJAX dan Excel. */
function psl_tipe_adjustment()
{
    return array('OTHERS');
}

/* --------------------------------------------------------------------------
   BARIS ADJUSTMENT DARI MEMORIAL JOURNAL

   Dibaca SEKALI untuk seluruh rentang (dari awal s/d To), lalu dipisah
   sendiri mana yang "sebelum From" dan mana yang "di dalam rentang" - satu
   query, bukan dua, supaya tidak ada syarat yang lupa disamakan.

   (debit - credit) dipakai apa adanya: menambah saldo prepaid kalau debit,
   mengurangi kalau credit. Itu sebabnya kolomnya bisa bernilai negatif, dan
   memang harus boleh negatif.
   -------------------------------------------------------------------------- */
function psl_adjustment($conn, $sampai, $coa = '')
{
    $out = array();

    $tipe = array();
    foreach (psl_tipe_adjustment() as $t) { $tipe[] = "'" . ppd_esc($conn, $t) . "'"; }
    $tipe_in = implode(',', $tipe);

    $w = "j.no_coa IN (" . ppd_coa_in($conn) . ")";
    if ($coa !== '') { $w = "j.no_coa = '" . ppd_esc($conn, $coa) . "'"; }

    /* LANTAI PERIODE: jurnal sebelum PPD_CUT_OFF tidak dipakai sama sekali -
       aturan yang sama dgn seluruh menu Prepaid (ppd_dari_efektif). Tanpa ini,
       seluruh riwayat ikut tersedot ke kolom Beginning: di salinan lokal saja
       ada jurnal GM OTHERS ber-COA prepaid sejak 2023 senilai lebih dari
       Rp 1 M - jurnal amortisasi yang dulu dibuat dgn tangan, jauh sebelum
       menu ini ada, dan sama sekali bukan milik registrasi mana pun. */
    $d1 = ppd_esc($conn, PPD_CUT_OFF);
    $d2 = ppd_esc($conn, $sampai);

    $q = mysqli_query($conn,
        "SELECT j.no_journal, j.tgl_journal, j.no_coa, j.curr, j.rate,
                COALESCE(j.reff_doc, '') reff_doc,
                COALESCE(j.keterangan, '') keterangan,
                COALESCE(j.profit_center, '') profit_center,
                SUM(j.debit - j.credit) ocy,
                SUM(j.debit_idr - j.credit_idr) idr
           FROM tbl_list_journal j
          WHERE $w
            AND j.no_journal LIKE '%GM/%'
            AND j.type_journal IN ($tipe_in)
            AND j.status <> 'Cancel'
            AND j.tgl_journal >= '$d1'
            AND j.tgl_journal <= '$d2'
          GROUP BY j.no_journal, j.tgl_journal, j.no_coa, j.curr, j.rate,
                   j.reff_doc, j.keterangan, j.profit_center
          ORDER BY j.tgl_journal, j.no_journal");

    while ($q && $r = mysqli_fetch_assoc($q)) {
        $r['ocy'] = (float) $r['ocy'];
        $r['idr'] = (float) $r['idr'];
        if (round($r['ocy'], 2) == 0 && round($r['idr'], 2) == 0) { continue; }
        $out[] = $r;
    }

    return $out;
}

/* --------------------------------------------------------------------------
   SATU BARIS SUBLEDGER PER REGISTRASI

   $f boleh memuat 'coa' (COA prepaid).
   -------------------------------------------------------------------------- */
/* Nilai alokasi per registrasi, DIKELOMPOKKAN persis seperti jurnal amortisasi
   harian mengelompokkannya: per (COA beban x cost center), SUM nilainya.

   Dibaca sekali untuk seluruh isi tabel - satu query, bukan satu per baris.

   KENAPA SUBLEDGER PERLU INI (3 Des 2026). Dulu amortisasi di sini dihitung
   dari nilai registrasi UTUH, sedangkan jurnalnya dihitung per alokasi lalu
   dijumlah. Dua-duanya benar, tapi PEMBULATANNYA berbeda: 1.450.000 dibagi 31
   hari selama 3 hari = 140.322,58, sedangkan 10 alokasi masing-masing 145.000
   dibagi 31 hari selama 3 hari = 14.032,26 x 10 = 140.322,60. Selisih 2 rupiah
   - dan selisih itu TUMBUH kalau alokasinya makin banyak.

   Karena jurnalnya WAJIB per alokasi (tiap cost center punya barisnya
   sendiri), yang harus mengikuti adalah subledgernya. Sekarang keduanya
   memakai pengelompokan yang sama, jadi buku besar dan subledger cocok
   sampai sen terakhir - bukan "kurang lebih sama". */
function psl_alokasi($conn, $no_regs)
{
    $out = array();
    if (!is_array($no_regs) || !count($no_regs)) { return $out; }

    $aman = array();
    foreach ($no_regs as $n) { $aman[] = "'" . ppd_esc($conn, $n) . "'"; }

    $q = mysqli_query($conn,
        "SELECT no_reg, SUM(amount_idr) amt
           FROM ap_prepaid_reg_d
          WHERE no_reg IN (" . implode(',', $aman) . ")
          GROUP BY no_reg, coa_exp, no_cc");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $out[$r['no_reg']][] = round((float)$r['amt'], 2);
    }
    return $out;
}

/* Amortisasi KUMULATIF sebuah registrasi s/d tanggal $d - dijumlah dari tiap
   alokasi, bukan dihitung sekali dari nilai utuhnya (lihat psl_alokasi).

   Kalau registrasinya tidak punya baris alokasi sama sekali (mustahil lewat
   layar, tapi mungkin kalau datanya disuntik tangan), dipakai nilai utuhnya -
   lebih baik angkanya mendekati daripada barisnya tampil nol tanpa sebab. */
function psl_kumulatif($alokasi, $total_idr, $start, $end, $d)
{
    if (!is_array($alokasi) || !count($alokasi)) {
        return ppd_kumulatif($total_idr, $start, $end, $d);
    }
    $j = 0.0;
    foreach ($alokasi as $a) { $j += ppd_kumulatif($a, $start, $end, $d); }
    return round($j, 2);
}

/* Kolom `ap_prepaid_reg_h.start_asli` dibawa inject saldo awal 7 Des 2026, jadi
   ia BELUM TENTU ada - di salinan yang belum dimigrasi, atau di produksi
   sebelum berkas inject-nya dijalankan. Diperiksa sekali per permintaan
   halaman; kalau tidak ada, query-nya memilih NULL dan kolom Original Start
   jatuh ke start_date-nya sendiri. Tanpa penjaga ini seluruh Sub Ledger mati
   dgn "Unknown column" di lingkungan yang belum dimigrasi. */
function psl_ada_start_asli($conn)
{
    static $ada = null;
    if ($ada !== null) { return $ada; }
    $q   = mysqli_query($conn, "SHOW COLUMNS FROM ap_prepaid_reg_h LIKE 'start_asli'");
    $ada = (bool) ($q && mysqli_num_rows($q));
    return $ada;
}

/* Bulan amortisasi BENAR-BENAR mulai, untuk kolom Original Start.

   Saldo awal punya DUA tanggal mulai: `start_date` 1 Des 2026 - tanggal
   jurnalnya mulai, dan itu yang dipakai seluruh angka di laporan ini - dan
   `start_asli`, bulan amortisasinya mulai menurut dokumennya sendiri (Jan s/d
   Okt 2026). Yang ditampilkan di sini yang KEDUA, diminta pemakai 7 Des 2026.

   Registrasi biasa start_asli-nya NULL: ia memang mulai di tanggal yang
   tertulis, tidak ada "asli" yang berbeda - jadi dijatuhkan ke start_date dan
   kolomnya tetap terisi, bukan tanda hubung sebaris-baris.

   DITAMPILKAN SBG BULAN, bukan tanggal penuh ("awal nya itu bulan kapan").
   Start & End amortisasi yang berbentuk tanggal memang sudah dibuang dari
   laporan ini 2 Des 2026 ("start date end date dimenu subledger tidak perlu")
   - yang ini kolom lain, dan pertanyaannya juga lain. */
function psl_bulan_mulai($asli, $start)
{
    $pakai = (!empty($asli) && $asli != '0000-00-00') ? $asli : $start;
    if (empty($pakai) || $pakai == '0000-00-00') { return '-'; }
    return date('M Y', strtotime($pakai));
}

function psl_baris($conn, $dari, $sampai, $f = array())
{
    $out = array();
    if (!$dari || !$sampai || $dari > $sampai) { return $out; }

    $coa      = isset($f['coa']) ? trim((string) $f['coa']) : '';
    $sebelum  = ppd_sehari_sebelum($dari);
    $COA_NAMA = ppd_coa_prepaid($conn);

    /* ---- Registrasi yang hidup. Yang dibaca SEMUA, bukan cuma yang
            bersinggungan dgn rentang: saldo awal sebuah registrasi lama tetap
            harus muncul di rentang hari ini. Yang benar-benar kosong di
            seluruh kolom dibuang belakangan. ---- */
    $w = array("h.status = 'Post'");
    if ($coa !== '') { $w[] = "h.no_coa = '" . ppd_esc($conn, $coa) . "'"; }
    $w[] = "h.bankout_date <= '" . ppd_esc($conn, $sampai) . "'";

    $q = mysqli_query($conn,
        "SELECT h.no_reg, h.reg_date, h.no_bankout, h.bankout_date, h.no_coa,
                COALESCE(h.reff_doc, '') reff_doc, COALESCE(h.profit_center, '') profit_center,
                h.curr, h.rate, h.amount, h.amount_idr,
                h.start_date, h.end_date, h.days, COALESCE(h.keterangan, '') keterangan,
                " . (psl_ada_start_asli($conn) ? 'h.start_asli' : 'NULL') . " start_asli
           FROM ap_prepaid_reg_h h
          WHERE " . implode(' AND ', $w) . "
          ORDER BY h.bankout_date, h.no_reg");

    $reg = array();
    while ($q && $r = mysqli_fetch_assoc($q)) { $reg[$r['no_reg']] = $r; }

    /* Nilai per alokasi - dasar hitungan amortisasinya, lihat psl_alokasi(). */
    $ALOK = psl_alokasi($conn, array_keys($reg));

    /* ---- Adjustment: dikelompokkan ke registrasinya lewat reff_doc ---- */
    $adj_sblm = array();   // no_reg => array(ocy, idr)
    $adj_dlm  = array();   // no_reg => array(ocy, idr, doc[], tgl)
    $adj_yatim = array();  // baris GM yang tidak menyebut registrasi mana pun

    foreach (psl_adjustment($conn, $sampai, $coa) as $a) {
        $induk = '';
        $ref = strtoupper($a['reff_doc'] . ' ' . $a['keterangan']);
        foreach ($reg as $no => $r) {
            if ($no !== '' && strpos($ref, strtoupper($no)) !== false) { $induk = $no; break; }
        }

        if ($induk === '') { $adj_yatim[] = $a; continue; }

        if ($a['tgl_journal'] < $dari) {
            if (!isset($adj_sblm[$induk])) { $adj_sblm[$induk] = array('ocy' => 0, 'idr' => 0); }
            $adj_sblm[$induk]['ocy'] += $a['ocy'];
            $adj_sblm[$induk]['idr'] += $a['idr'];
        } else {
            if (!isset($adj_dlm[$induk])) { $adj_dlm[$induk] = array('ocy' => 0, 'idr' => 0, 'doc' => array(), 'tgl' => ''); }
            $adj_dlm[$induk]['ocy'] += $a['ocy'];
            $adj_dlm[$induk]['idr'] += $a['idr'];
            $adj_dlm[$induk]['doc'][$a['no_journal']] = true;
            $adj_dlm[$induk]['tgl'] = $a['tgl_journal'];
        }
    }

    /* ---- Rakit barisnya ---- */
    foreach ($reg as $no => $r) {
        $rate  = (float) $r['rate'];
        if ($rate <= 0) { $rate = 1; }
        $total_idr = (float) $r['amount_idr'];

        /* Amortisasi memakai rumus yang sama dgn menu Amortization Schedule
           DAN dgn jurnal amortisasi harian: dijumlah per alokasi (lihat
           psl_kumulatif), lalu diambil SELISIH dua kumulatif - bukan "nilai
           per hari dikali jumlah hari". Dgn selisih, pembulatan tidak pernah
           menumpuk dan kumulatif di akhir periode pasti pas sebesar nilai
           registrasinya. */
        $alok     = isset($ALOK[$no]) ? $ALOK[$no] : array();
        $amo_sblm = psl_kumulatif($alok, $total_idr, $r['start_date'], $r['end_date'], $sebelum);
        $amo_sd   = psl_kumulatif($alok, $total_idr, $r['start_date'], $r['end_date'], $sampai);
        $amo_idr  = round($amo_sd - $amo_sblm, 2);

        $add_idr  = ($r['bankout_date'] >= $dari && $r['bankout_date'] <= $sampai) ? $total_idr : 0.0;
        $add_sblm = ($r['bankout_date'] <  $dari) ? $total_idr : 0.0;

        $aS = isset($adj_sblm[$no]) ? $adj_sblm[$no] : array('ocy' => 0, 'idr' => 0);
        $aD = isset($adj_dlm[$no])  ? $adj_dlm[$no]  : array('ocy' => 0, 'idr' => 0, 'doc' => array(), 'tgl' => '');

        $beg_idr = round($add_sblm - $amo_sblm + $aS['idr'], 2);
        $end_idr = round($beg_idr + $add_idr - $amo_idr + $aD['idr'], 2);

        /* Baris yang SELURUH angkanya nol tidak ditampilkan - registrasi yang
           belum dimulai dan belum ada apa-apanya cuma menambah panjang tabel. */
        if (round($beg_idr, 2) == 0 && round($add_idr, 2) == 0
            && round($amo_idr, 2) == 0 && round($aD['idr'], 2) == 0 && round($end_idr, 2) == 0) {
            continue;
        }

        $out[] = array(
            'no_reg'       => $r['no_reg'],
            'reg_date'     => $r['reg_date'],
            'no_bankout'   => $r['no_bankout'],
            'bankout_date' => $r['bankout_date'],
            'no_coa'       => $r['no_coa'],
            'coa_nama'     => isset($COA_NAMA[$r['no_coa']]) ? $COA_NAMA[$r['no_coa']] : '',
            'profit_center'=> $r['profit_center'],
            'start_asli'   => (string) $r['start_asli'],
            'mulai_asli'   => psl_bulan_mulai($r['start_asli'], $r['start_date']),
            'start_date'   => $r['start_date'],
            'end_date'     => $r['end_date'],
            'days'         => (int) $r['days'],
            'keterangan'   => $r['keterangan'],
            'curr'         => $r['curr'],
            'rate'         => $rate,
            'beg_ocy'      => round($beg_idr / $rate, 2),  'beg_idr' => $beg_idr,
            'add_ocy'      => round($add_idr / $rate, 2),  'add_idr' => $add_idr,
            'amo_ocy'      => round($amo_idr / $rate, 2),  'amo_idr' => $amo_idr,
            'adj_doc'      => implode(', ', array_keys($aD['doc'])),
            'adj_date'     => $aD['tgl'],
            'adj_ocy'      => round($aD['idr'] / $rate, 2), 'adj_idr' => round($aD['idr'], 2),
            'end_ocy'      => round($end_idr / $rate, 2),  'end_idr' => $end_idr,
            'yatim'        => 0,
        );
    }

    /* ---- Adjustment yang tidak menempel ke registrasi mana pun ----
            Ditulis sbg barisnya sendiri, kolom Registration No sengaja diberi
            tanda "-" supaya jelas ia bukan milik aset mana pun. Mata uang &
            kursnya ikut jurnalnya sendiri. */
    $ya = array();
    foreach ($adj_yatim as $a) {
        $k = $a['no_coa'] . '|' . $a['curr'];
        if (!isset($ya[$k])) {
            $ya[$k] = array('coa' => $a['no_coa'], 'curr' => $a['curr'], 'rate' => (float) $a['rate'],
                            'pc' => $a['profit_center'],
                            'sblm_ocy' => 0, 'sblm_idr' => 0,
                            'ocy' => 0, 'idr' => 0, 'doc' => array(), 'tgl' => '', 'ket' => array());
        }
        if ($a['tgl_journal'] < $dari) {
            $ya[$k]['sblm_ocy'] += $a['ocy'];
            $ya[$k]['sblm_idr'] += $a['idr'];
        } else {
            $ya[$k]['ocy'] += $a['ocy'];
            $ya[$k]['idr'] += $a['idr'];
            $ya[$k]['doc'][$a['no_journal']] = true;
            $ya[$k]['tgl'] = $a['tgl_journal'];
            if ($a['keterangan'] !== '') { $ya[$k]['ket'][$a['keterangan']] = true; }
        }
    }

    foreach ($ya as $y) {
        if (round($y['sblm_idr'], 2) == 0 && round($y['idr'], 2) == 0) { continue; }
        $rate = $y['rate'] > 0 ? $y['rate'] : 1;
        $beg  = round($y['sblm_idr'], 2);
        $end  = round($beg + $y['idr'], 2);
        $out[] = array(
            'no_reg' => '-', 'reg_date' => '', 'no_bankout' => '-', 'bankout_date' => '',
            'no_coa' => $y['coa'],
            'coa_nama' => isset($COA_NAMA[$y['coa']]) ? $COA_NAMA[$y['coa']] : '',
            'profit_center' => $y['pc'],
            'start_asli' => '', 'mulai_asli' => '-',
            'start_date' => '', 'end_date' => '', 'days' => 0,
            'keterangan' => implode(' | ', array_keys($y['ket'])),
            'curr' => $y['curr'], 'rate' => $rate,
            'beg_ocy' => round($y['sblm_ocy'], 2), 'beg_idr' => $beg,
            'add_ocy' => 0, 'add_idr' => 0,
            'amo_ocy' => 0, 'amo_idr' => 0,
            'adj_doc' => implode(', ', array_keys($y['doc'])),
            'adj_date' => $y['tgl'],
            'adj_ocy' => round($y['ocy'], 2), 'adj_idr' => round($y['idr'], 2),
            'end_ocy' => round($end / $rate, 2), 'end_idr' => $end,
            'yatim' => 1,
        );
    }

    return $out;
}

/* Jumlah seluruh kolom uang - dipakai baris GRAND TOTAL di Excel. Di layar
   totalnya dihitung DataTables sendiri dari baris yang sama. */
function psl_total($baris)
{
    $t = array('beg_ocy'=>0,'beg_idr'=>0,'add_ocy'=>0,'add_idr'=>0,'amo_ocy'=>0,'amo_idr'=>0,
               'adj_ocy'=>0,'adj_idr'=>0,'end_ocy'=>0,'end_idr'=>0);
    foreach ($baris as $b) {
        foreach ($t as $k => $v) { $t[$k] = round($v + (float) $b[$k], 2); }
    }
    return $t;
}

<?php
/* ============================================================================
   or_jasa.php - tambahan khusus AKUN JASA (1.34.71) di Other Receivable
   Report. Akun lain tidak tersentuh sama sekali.

   Dipakai bersama oleh:
     - other_receivable_report.php    (layar)
     - ekspor_or_report_material.php  (Excel)

   LATAR. Pemakai minta tiga hal untuk akun jasa (28 Des 2026):
     1. kolom Season di tiap baris;
     2. saldo November dibawa jadi saldo awal 1 Desember;
     3. potongan ALK tampil sebagai BARIS SENDIRI bernilai minus,
        lengkap dengan season-nya.

   KENAPA ALK HARUS BARIS SENDIRI. Kolom "Deduction (ALK)" yang sudah ada
   menempel ke baris BPB lewat tbl_debitnote_det.nm_memo (= nomor BPB).
   Di akun jasa, ALK-nya (mis. 0009/ALK/NAG/1226, 15 Des 2026) melunasi
   Debit Note washing charge ke KANMAX yang barisnya menunjuk INVOICE EKSPOR,
   bukan nomor BPB - jadi tidak ada baris BPB yang bisa ditempeli dan
   kolom itu selalu 0. Karena itu dibuatkan baris tersendiri.

   SEASON. Dua jalur, sesuai asal barisnya:
     - baris BPB  : bpb.id_jo -> jo_det.id_so -> so.id_season -> masterseason
     - baris DN   : tbl_debitnote_det.id_invoice_exim
                    -> tbl_book_invoice_exim_so.id_so -> so.id_season
   act_costing SENGAJA tidak ikut di jalur BPB (query buyer di laporan
   memakainya): ada SO yang belum punya costing dan season-nya tetap harus
   terbaca. masterseason id 28 isinya tanda '-' alias BELUM DIISI; baris
   seperti itu dibiarkan tampil strip atas permintaan pemakai - 10 dari 12
   BPB November 2026 masih begitu, dan 2.197 dari 10.151 SO memakai tanda
   itu, jadi membetulkannya pekerjaan master data, bukan laporan.
   ============================================================================ */

if (!function_exists('orJasaAktif')) {

    /** Nomor akun jasa - satu-satunya tempat ditulis. */
    function orJasaCoa()
    {
        return '1.34.71';
    }

    /** TRUE kalau akun yang dibuka pemakai adalah akun jasa. */
    function orJasaAktif($coa)
    {
        return (string) $coa === orJasaCoa();
    }

    /* Peta nomor BPB -> season. Dibaca SEKALI per halaman (0,25 detik untuk
       14.905 BPB), lalu dicocokkan per baris - tidak ditempel ke query
       laporannya yang sudah sangat panjang. */
    function orJasaSeasonBpb($conn)
    {
        $peta = array();
        $q = mysqli_query($conn, "select b.bpbno_int,
                    GROUP_CONCAT(DISTINCT ms.season_desc ORDER BY ms.season_desc SEPARATOR ', ') season
               from bpb b
              inner join jo_det jod on jod.id_jo = b.id_jo
              inner join so on so.id = jod.id_so
              inner join masterseason ms on ms.id_season = so.id_season
              where b.bpbno_int != '' and b.bpbdate >= '2024-10-01'
                and ms.season_desc is not null
                and trim(ms.season_desc) not in ('','-')
              group by b.bpbno_int");
        while ($q && $r = mysqli_fetch_assoc($q)) {
            $peta[$r['bpbno_int']] = $r['season'];
        }
        return $peta;
    }

    /** Isi kolom Season. '-' kalau master SO-nya memang belum diisi. */
    function orJasaSeason($peta, $no_bpb)
    {
        $k = trim((string) $no_bpb);
        return (isset($peta[$k]) && $peta[$k] !== '') ? $peta[$k] : '-';
    }

    /** Satu sel Season siap cetak. Dipanggil hanya kalau akunnya jasa. */
    function orJasaSelSeason($peta, $no_bpb)
    {
        $s = orJasaSeason($peta, $no_bpb);
        return '<td style="text-align : left;" value = "' . $s . '">' . $s . '</td>';
    }

    /** Kepala kolom Season. */
    function orJasaThSeason($rowspan = true)
    {
        return $rowspan
            ? '<th rowspan="2" style="text-align:center;vertical-align:middle;">Season</th>'
            : '<th style="text-align: center;vertical-align: middle;">Season</th>';
    }

/* ---------------------------------------------------------------------------
   BARIS TAMBAHAN AKUN JASA

   Tiga sumber yang TIDAK terbaca query BPB laporan ini:

   (A) REKLAS GM BER-REFERENSI BPB. GM/NAG/1126/00103 (30 Nov 2026)
       memindahkan 12 BPB dari 1.34.05 ke 1.34.71. BPB-nya tidak muncul di
       akun jasa karena penanda COA dibaca dari jurnal BPB-nya sendiri
       (type 'AP - BPB') yang masih 1.34.05 - GM bertipe 'OTHERS' tidak ikut
       terbaca. Syaratnya referensinya HARUS nomor BPB yang ada; reklas
       gelondongan tanpa referensi (GM/NAG/1126/00037) dan yang referensinya
       nomor ALK (GM/NAG/1126/00105) SENGAJA tidak ikut - keputusan pemakai
       28 Des 2026. Kalau accounting minta ikut, syarat inner join bpb-nya
       yang dilonggarkan.

   (B) DEBIT NOTE WASHING CHARGE. Tagihan jasa ke buyer, tbl_debitnote_h
       dengan no_coa 1.34.71. Tidak lewat BPB sama sekali. Sebelum periode
       -> saldo awal, di dalam periode -> Addition.

   (C) ALOKASI (ALK) yang melunasi DN itu - BARIS SENDIRI bernilai minus,
       sesuai permintaan pemakai, karena tidak ada baris BPB yang bisa
       ditempeli.

   KURS & FOREX mengikuti kebiasaan laporan ini: dokumen dinilai dengan kurs
   pajak TANGGAL DOKUMENNYA, alokasi memakai kurs ALK, dan selisihnya masuk
   kolom Forex dengan rumus yang sama dengan jalur BPB:
   forex = OCY x (kurs dokumen - kurs alokasi). Dengan begitu saldo akhir
   DN yang sudah lunas jadi NOL, baik di USD maupun di rupiah.
   --------------------------------------------------------------------------- */

/* Bobot nilai tiap season di dalam satu DN, dihitung dari QTY invoice ekspor.

   DULU kolom Season baris DN diisi GROUP_CONCAT - satu baris bisa berbunyi
   "FALL25, SPRING 27, SUMMER 26". Pemakai minta dipecah jadi satu baris per
   season (29 Des 2026), jadi yang dibutuhkan bukan lagi namanya saja
   melainkan PORSI NILAI tiap season.

   KENAPA QTY, BUKAN DIBAGI RATA ATAU MENURUT HARGA. Baris Debit Note washing
   charge menyimpan total qty di header4 dan tarif per potong di header5 -
   nilainya memang qty x tarif (tarifnya datar, mis. 0,05/pcs). Satu invoice
   ekspor bisa memuat SO dari dua season sekaligus: 0224/E/NAG/1226 berisi
   SO/0425/00274 FALL25 2.130 pcs + SO/1026/01477 SPRING 27 2.000 pcs = 4.130,
   persis header4-nya. Karena tarifnya datar, membagi menurut qty memberi nilai
   ASLI tiap season (106,50 dan 100,00), bukan taksiran.
   Diperiksa ke produksi 29 Des 2026: dari 180 baris DN ber-invoice ekspor,
   nilai = qty x tarif cocok 180 dari 180, dan qty DN = qty invoice cocok
   179 dari 180 - satu baris beda 100 pcs, lihat catatan di menu-docs.

   Baris yang invoice/SO/season-nya tidak ketemu masuk keranjang '-' supaya
   nilainya TIDAK hilang; season yang di master memang bertanda '-' juga
   dibiarkan apa adanya, sesuai permintaan pemakai.

   Return: array [no_dn][season] => bobot nilai. */
function orJasaBobotSeasonDn($conn, $daftar_dn)
{
    $bobot = array();
    if (!$daftar_dn) { return $bobot; }
    $in = array();
    foreach ($daftar_dn as $d) { $in[] = "'" . addslashes($d) . "'"; }
    $in = implode(',', $in);

    /* qty per (baris DN, season). LEFT JOIN, bukan INNER: baris tanpa invoice
       ekspor tetap terbawa dgn season '-' dan qty 0. */
    $q = mysqli_query($conn, "select d.no_dn, d.id id_baris, d.value,
                COALESCE(NULLIF(TRIM(ms.season_desc),''),'-') season,
                COALESCE(SUM(es.qty),0) qty
           from tbl_debitnote_det d
           left join tbl_book_invoice_exim_so es on es.id_book_invoice = d.id_invoice_exim
           left join so on so.id = es.id_so
           left join masterseason ms on ms.id_season = so.id_season
          where d.no_dn in ($in)
          group by d.id, season");
    $baris = array();
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $id = $r['id_baris'];
        if (!isset($baris[$id])) {
            $baris[$id] = array('no_dn' => $r['no_dn'], 'value' => (float) $r['value'], 'qty' => array());
        }
        $baris[$id]['qty'][$r['season']] = (float) $r['qty'];
    }
    foreach ($baris as $b) {
        $total_qty = array_sum($b['qty']);
        foreach ($b['qty'] as $ssn => $qt) {
            /* total qty 0 (baris tanpa invoice) - seluruh nilainya ke keranjang itu */
            $nilai = ($total_qty > 0) ? ($b['value'] * $qt / $total_qty) : $b['value'];
            if (!isset($bobot[$b['no_dn']][$ssn])) { $bobot[$b['no_dn']][$ssn] = 0; }
            $bobot[$b['no_dn']][$ssn] += $nilai;
        }
    }
    return $bobot;
}

/* Bagi satu angka menurut bobot; jumlah hasilnya DIJAMIN persis sama dengan
   angka aslinya - sisa pembulatan ditaruh di bagian berbobot terbesar. Cara
   yang sama dipakai waktu memecah baris Debit Note lebur. Penting: tanpa ini
   total Deduction (ALK) laporan bisa bergeser satu-dua sen hanya gara-gara
   barisnya dipecah, dan itu akan terlihat seperti laporannya yang salah. */
function orJasaBagi($nilai, $bobot, $desimal = 2)
{
    $hasil = array();
    $jml = array_sum($bobot);
    if ($jml <= 0) {
        $pertama = null;
        foreach ($bobot as $ssn => $w) {
            $hasil[$ssn] = 0;
            if ($pertama === null) { $pertama = $ssn; }
        }
        if ($pertama !== null) { $hasil[$pertama] = round($nilai, $desimal); }
        return $hasil;
    }
    foreach ($bobot as $ssn => $w) { $hasil[$ssn] = round($nilai * $w / $jml, $desimal); }
    $sisa = round($nilai - array_sum($hasil), $desimal);
    if ($sisa != 0) {
        $besar = null; $maks = null;
        foreach ($bobot as $ssn => $w) {
            if ($maks === null || $w > $maks) { $maks = $w; $besar = $ssn; }
        }
        if ($besar !== null) { $hasil[$besar] = round($hasil[$besar] + $sisa, $desimal); }
    }
    return $hasil;
}

/* Kerangka satu baris tambahan - semua kolom uang mulai dari nol. */
function orJasaBarisKosong()
{
    return array(
        'pono' => '-', 'no_bpb' => '-', 'tgl' => '', 'supplier' => '-', 'buyer' => '-',
        'season' => '-', 'no_req' => '-', 'tgl_req' => '-', 'no_dn' => '-', 'tgl_dn' => '-',
        'curr' => 'IDR', 'rate' => 1,
        'beg_ocy' => 0, 'beg_idr' => 0, 'add_ocy' => 0, 'add_idr' => 0,
        'alk_ocy' => 0, 'alk_idr' => 0, 'fgl_idr' => 0, 'end_ocy' => 0, 'end_idr' => 0,
        'no_alk' => '-', 'tgl_alk' => '-',
    );
}

function orJasaBarisTambahan($conn, $start_date, $end_date, $season_bpb)
{
    $s = addslashes($start_date);
    $e = addslashes($end_date);
    $coa = orJasaCoa();
    $baris = array();

    /* (A) reklas GM yang referensinya nomor BPB */
    $q = mysqli_query($conn, "select j.reff_doc no_bpb, min(j.tgl_journal) tgl_gm,
                round(sum(j.debit * j.rate) - sum(j.credit * j.rate), 2) idr,
                max(b.pono) pono, min(b.bpbdate) bpbdate, max(sp.supplier) supplier,
                max(c.buyer) buyer, max(rt.rate) kurs
           from tbl_list_journal j
          inner join (select bpbno_int, min(bpbdate) bpbdate, max(pono) pono,
                             max(id_supplier) id_supplier, max(id_jo) id_jo
                        from bpb where cancel != 'Y' and bpbno_int != '' group by bpbno_int) b
                     on b.bpbno_int = j.reff_doc
           left join mastersupplier sp on sp.id_supplier = b.id_supplier
           left join (select jod.id_jo, max(mb.supplier) buyer from act_costing ac
                        inner join so on ac.id = so.id_cost
                        inner join jo_det jod on so.id = jod.id_so
                        inner join mastersupplier mb on mb.id_supplier = ac.id_buyer
                       group by jod.id_jo) c on c.id_jo = b.id_jo
           left join (select tanggal, max(rate) rate from masterrate where v_codecurr = 'PAJAK' group by tanggal) rt
                     on rt.tanggal = b.bpbdate
          where j.no_coa = '$coa' and j.no_journal like 'GM/%'
            and j.reff_doc is not null and trim(j.reff_doc) not in ('', '-')
            and j.tgl_journal <= '$e'
          group by j.reff_doc order by j.reff_doc");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $idr = (float) $r['idr'];
        if (round($idr, 2) == 0) { continue; }
        $b = orJasaBarisKosong();
        $b['pono']     = $r['pono'] !== null && $r['pono'] !== '' ? $r['pono'] : '-';
        $b['no_bpb']   = $r['no_bpb'];
        $b['tgl']      = $r['bpbdate'];
        $b['supplier'] = $r['supplier'] !== null ? $r['supplier'] : '-';
        $b['buyer']    = $r['buyer'] !== null ? $r['buyer'] : '-';
        $b['season']   = orJasaSeason($season_bpb, $r['no_bpb']);
        $b['rate']     = $r['kurs'] > 0 ? $r['kurs'] : 1;
        if ($r['tgl_gm'] < $start_date) {
            $b['beg_ocy'] = $idr; $b['beg_idr'] = $idr;
        } else {
            $b['add_ocy'] = $idr; $b['add_idr'] = $idr;
        }
        $b['end_ocy'] = $idr; $b['end_idr'] = $idr;
        $baris[] = $b;
    }

    /* (B) PELUNASAN (ALK) atas Debit Note jasa.

       Debit Note-nya SENDIRI tidak masuk laporan ini - tidak ke Addition
       maupun ke saldo awal (keputusan pemakai 28 Des 2026). Alasannya:
       penerimaan piutang akun ini diakui SAAT BPB, sedangkan Debit Note
       washing charge TIDAK punya jurnal sendiri. Buktinya Desember 2026:
       debit akun 1.34.71 hanya Rp 43.292.666,68 - persis kelima BPB-nya -
       sedangkan tiga DN Desember senilai Rp 102.003.678,80 tidak ada sama
       sekali di jurnal; nilai DN November pun baru masuk lewat reklas
       gelondongan GM/NAG/1126/00037.

       Jadi yang masuk HANYA NILAI ALOKASINYA, dan saldo akhir barisnya
       memang MINUS - itu justru tandanya: ada uang masuk atas tagihan yang
       belum pernah dibukukan sebagai piutang. DN yang sudah terbit tapi
       belum ada alokasinya TIDAK ditampilkan sama sekali.

       Nomor alokasinya tidak ditaruh di kolom No BPB (diminta pemakai);
       barisnya dikenali dari No DN, tanggal DN, buyer dan season-nya. Nomor
       ALK-nya sendiri tampil DI DALAM sel Deduction (ALK) dan bisa diklik
       untuk melihat seluruh jurnal alokasinya - permintaan pemakai 29 Des
       2026. Sengaja tidak dibuat kolom baru: nomor kolom di seluruh aturan
       warna nth-child halaman laporan akan bergeser, dan tata letaknya sudah
       disetel pemakai.

       DIPECAH PER SEASON sejak 29 Des 2026: satu DN yang menyangkut tiga
       season jadi TIGA baris, supaya kolom Season tidak lagi berisi daftar
       berkoma. Porsinya dari qty invoice ekspor - lihat orJasaBobotSeasonDn().
       Beberapa ALK atas satu DN tetap menyatu jadi satu baris per season,
       nomornya ditulis berurutan dipisah koma. */
    $q = mysqli_query($conn, "select f.no_ref no_dn, min(g.tgl_alk) tgl_alk,
                max(g.rate) rate_alk, sum(f.amount) ocy,
                round(sum(f.amount * g.rate), 2) idr,
                GROUP_CONCAT(DISTINCT g.no_alk ORDER BY g.no_alk SEPARATOR ', ') no_alk,
                max(h.tgl_dn) tgl_dn, max(h.from_curr) curr, max(mb.supplier) buyer
           from tbl_alokasi_detail f
          inner join tbl_alokasi g on g.no_alk = f.no_alk
           left join tbl_debitnote_h h on h.no_dn = f.no_ref
           left join mastersupplier mb on mb.id_supplier = h.customer
          where f.coa = '$coa' and UPPER(COALESCE(g.status,'')) != 'CANCEL'
            and g.tgl_alk between '$s' and '$e'
          group by f.no_ref order by min(g.tgl_alk), f.no_ref");
    $alk = array();
    while ($q && $r = mysqli_fetch_assoc($q)) {
        if (round((float) $r['idr'], 2) == 0 && round((float) $r['ocy'], 4) == 0) { continue; }
        $alk[] = $r;
    }

    /* Bobot season dibaca SEKALI untuk semua DN yang terpakai, bukan per DN. */
    $dn_dipakai = array();
    foreach ($alk as $r) { $dn_dipakai[] = $r['no_dn']; }
    $bobot_dn = orJasaBobotSeasonDn($conn, $dn_dipakai);

    foreach ($alk as $r) {
        $ocy = (float) $r['ocy'];
        $idr = (float) $r['idr'];

        /* Rincian season DN ini. Kalau tidak ketemu sama sekali, baris tetap
           dibuat SATU dengan season '-' supaya nilainya tidak hilang. */
        $bobot = isset($bobot_dn[$r['no_dn']]) ? $bobot_dn[$r['no_dn']] : array();
        if (!$bobot) { $bobot = array('-' => 1); }
        ksort($bobot);
        $bg_ocy = orJasaBagi($ocy, $bobot, 2);
        $bg_idr = orJasaBagi($idr, $bobot, 2);

        foreach ($bobot as $ssn => $w) {
            /* season yang nilainya nol di dua-duanya tidak perlu jadi baris */
            if (round($bg_ocy[$ssn], 2) == 0 && round($bg_idr[$ssn], 2) == 0) { continue; }

            $b = orJasaBarisKosong();
            $b['tgl']     = $r['tgl_dn'] !== null ? $r['tgl_dn'] : $r['tgl_alk'];
            $b['buyer']   = $r['buyer'] !== null ? $r['buyer'] : '-';
            $b['season']  = $ssn;
            $b['no_dn']   = $r['no_dn'];
            $b['tgl_dn']  = $r['tgl_dn'] !== null ? $r['tgl_dn'] : '-';
            $b['curr']    = ($r['curr'] !== null && $r['curr'] !== '') ? $r['curr'] : 'IDR';
            $b['rate']    = ($r['rate_alk'] > 0) ? (float) $r['rate_alk'] : 1;
            $b['no_alk']  = ($r['no_alk'] !== null && $r['no_alk'] !== '') ? $r['no_alk'] : '-';
            $b['tgl_alk'] = ($r['tgl_alk'] !== null && $r['tgl_alk'] !== '') ? $r['tgl_alk'] : '-';
            $b['alk_ocy'] = $bg_ocy[$ssn];
            $b['alk_idr'] = $bg_idr[$ssn];
            /* Tidak ada selisih kurs yang bisa dihitung: nilai tagihannya memang
               tidak dibawa ke laporan ini, jadi tidak ada lawan untuk dibanding. */
            $b['fgl_idr'] = 0;
            $b['end_ocy'] = -$bg_ocy[$ssn];
            $b['end_idr'] = -$bg_idr[$ssn];
            $baris[] = $b;
        }
    }

    return $baris;
}

/* Satu baris tambahan jadi HTML. $nomor diisi untuk berkas ekspor yang
   punya kolom "No" di depan. */
/* Tiga sel grup Deduction (ALK), dengan NOMOR ALOKASI di bawah angka OCY.
   Di layar nomornya jadi tautan (class or-alk) yang membuka modal berisi
   seluruh jurnal alokasi itu; di berkas ekspor $link = false supaya sel
   angkanya tetap angka murni dan tidak berubah jadi teks di Excel. */
function orJasaGrupAlk($curr, $ocy, $idr, $no_alk, $tgl_alk, $link = true)
{
    $des = ($curr == 'IDR') ? 2 : 4;
    $nm  = ($no_alk === null || $no_alk === '') ? '-' : $no_alk;
    $txt = htmlspecialchars($nm, ENT_QUOTES);
    /* Di layar nomornya jadi tautan ke modal jurnal alokasi; di berkas ekspor
       ($link = false) ditulis sbg teks biasa - tautan HTML tidak ada gunanya
       di Excel. Nomornya punya SEL SENDIRI, tidak ditumpangkan ke sel angka:
       kalau ditumpangkan, Excel membaca seluruh kolom Amount OCY sebagai teks
       dan penjumlahan di Excel diam-diam berhenti bekerja. */
    $sel_doc = ($link && $nm !== '-')
             ? '<a href="#" class="or-alk" data-alk="' . $txt . '">' . $txt . '</a>'
             : $txt;
    $tgl = ($tgl_alk === null || $tgl_alk === '' || $tgl_alk === '-')
         ? '-' : date('d-M-Y', strtotime($tgl_alk));
    return '<td style="text-align:left;">' . $sel_doc . '</td>'
         . '<td>' . $tgl . '</td>'
         . '<td style="text-align:center;">' . $curr . '</td>'
         . '<td style="text-align:right;" value = "' . $ocy . '">' . number_format($ocy, $des) . '</td>'
         . '<td style="text-align:right;" value = "' . $idr . '">' . number_format($idr, 2) . '</td>';
}

function orJasaBarisHtml($b, $nomor = null, $link = true)
{
    $tgl = ($b['tgl'] === '' || $b['tgl'] === null) ? '-' : date('d-M-Y', strtotime($b['tgl']));
    $tdn = ($b['tgl_dn'] === '-' || $b['tgl_dn'] === '' || $b['tgl_dn'] === null)
         ? '-' : date('d-M-Y', strtotime($b['tgl_dn']));
    $cr  = $b['curr'];

    return ' <tr style="font-size:12px;text-align:center;">'
        . ($nomor === null ? '' : '<td>' . $nomor . '</td>')
        . '<td style="text-align : left;" value = "' . $b['pono'] . '">' . $b['pono'] . '</td>'
        . '<td style="text-align : left;" value = "' . $b['no_bpb'] . '">' . $b['no_bpb'] . '</td>'
        . '<td style="width: 100px;" value = "' . $b['tgl'] . '">' . $tgl . '</td>'
        . '<td style="text-align : left;" value = "' . $b['supplier'] . '">' . $b['supplier'] . '</td>'
        . '<td style="text-align : left;" value = "' . $b['buyer'] . '">' . $b['buyer'] . '</td>'
        . '<td style="text-align : left;" value = "' . $b['season'] . '">' . $b['season'] . '</td>'
        . '<td style="text-align : left;" value = "' . $b['no_req'] . '">' . $b['no_req'] . '</td>'
        . '<td style="text-align : left;" value = "' . $b['tgl_req'] . '">' . $b['tgl_req'] . '</td>'
        . '<td style="text-align : left;" value = "' . $b['no_dn'] . '">' . $b['no_dn'] . '</td>'
        . '<td style="text-align : left;" value = "' . $tdn . '">' . $tdn . '</td>'
        . '<td style="text-align : right;" value = "' . $b['rate'] . '">' . number_format($b['rate'], 2) . '</td>'
        . orGrup($cr, $b['beg_ocy'], $b['beg_idr'])
        . orGrup($cr, $b['add_ocy'], $b['add_idr'])
        . orGrup($cr, 0, 0)
        . '<td style="text-align:left;">-</td><td>-</td>'
        . orGrup($cr, 0, 0)
        . orJasaGrupAlk($cr, $b['alk_ocy'], $b['alk_idr'], $b['no_alk'], $b['tgl_alk'], $link)
        . orGrup($cr, 0, 0)
        . orGrup('IDR', $b['fgl_idr'], $b['fgl_idr'])
        . orGrup($cr, $b['end_ocy'], $b['end_idr'])
        . '</tr>';
}
}

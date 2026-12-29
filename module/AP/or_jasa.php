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

/* Peta nomor DN -> season, lewat invoice ekspor tiap baris DN. */
function orJasaSeasonDn($conn)
{
    $peta = array();
    $q = mysqli_query($conn, "select d.no_dn,
                GROUP_CONCAT(DISTINCT ms.season_desc ORDER BY ms.season_desc SEPARATOR ', ') season
           from tbl_debitnote_det d
          inner join tbl_book_invoice_exim_so es on es.id_book_invoice = d.id_invoice_exim
          inner join so on so.id = es.id_so
          inner join masterseason ms on ms.id_season = so.id_season
          where ms.season_desc is not null and trim(ms.season_desc) not in ('','-')
          group by d.no_dn");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $peta[$r['no_dn']] = $r['season'];
    }
    return $peta;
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
    );
}

function orJasaBarisTambahan($conn, $start_date, $end_date, $season_bpb)
{
    $s = addslashes($start_date);
    $e = addslashes($end_date);
    $coa = orJasaCoa();
    $baris = array();
    $season_dn = orJasaSeasonDn($conn);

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
       barisnya dikenali dari No DN, tanggal DN, buyer dan season-nya.
       Dikelompokkan per DN supaya satu DN tetap satu baris walau dilunasi
       lewat beberapa ALK. */
    $q = mysqli_query($conn, "select f.no_ref no_dn, min(g.tgl_alk) tgl_alk,
                max(g.rate) rate_alk, sum(f.amount) ocy,
                round(sum(f.amount * g.rate), 2) idr,
                max(h.tgl_dn) tgl_dn, max(h.from_curr) curr, max(mb.supplier) buyer
           from tbl_alokasi_detail f
          inner join tbl_alokasi g on g.no_alk = f.no_alk
           left join tbl_debitnote_h h on h.no_dn = f.no_ref
           left join mastersupplier mb on mb.id_supplier = h.customer
          where f.coa = '$coa' and UPPER(COALESCE(g.status,'')) != 'CANCEL'
            and g.tgl_alk between '$s' and '$e'
          group by f.no_ref order by min(g.tgl_alk), f.no_ref");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $ocy = (float) $r['ocy'];
        $idr = (float) $r['idr'];
        if (round($idr, 2) == 0 && round($ocy, 4) == 0) { continue; }

        $b = orJasaBarisKosong();
        $b['tgl']     = $r['tgl_dn'] !== null ? $r['tgl_dn'] : $r['tgl_alk'];
        $b['buyer']   = $r['buyer'] !== null ? $r['buyer'] : '-';
        $b['season']  = isset($season_dn[$r['no_dn']]) ? $season_dn[$r['no_dn']] : '-';
        $b['no_dn']   = $r['no_dn'];
        $b['tgl_dn']  = $r['tgl_dn'] !== null ? $r['tgl_dn'] : '-';
        $b['curr']    = ($r['curr'] !== null && $r['curr'] !== '') ? $r['curr'] : 'IDR';
        $b['rate']    = ($r['rate_alk'] > 0) ? (float) $r['rate_alk'] : 1;
        $b['alk_ocy'] = $ocy;
        $b['alk_idr'] = $idr;
        /* Tidak ada selisih kurs yang bisa dihitung: nilai tagihannya memang
           tidak dibawa ke laporan ini, jadi tidak ada lawan untuk dibanding. */
        $b['fgl_idr'] = 0;
        $b['end_ocy'] = -$ocy;
        $b['end_idr'] = -$idr;
        $baris[] = $b;
    }

    return $baris;
}

/* Satu baris tambahan jadi HTML. $nomor diisi untuk berkas ekspor yang
   punya kolom "No" di depan. */
function orJasaBarisHtml($b, $nomor = null)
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
        . orGrup($cr, $b['alk_ocy'], $b['alk_idr'])
        . orGrup($cr, 0, 0)
        . orGrup('IDR', $b['fgl_idr'], $b['fgl_idr'])
        . orGrup($cr, $b['end_ocy'], $b['end_idr'])
        . '</tr>';
}
}

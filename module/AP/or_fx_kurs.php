<?php
/* Other Receivable jalur BPB (1.34.05 + 1.34.71) - selisih kurs BPB valas.
   Berlaku utk alokasi mulai 1 Nov 2026 (periode sebelumnya tidak berubah).
   Kalau USD BPB sudah habis dialokasi, sisa rupiahnya = selisih kurs
   (kurs BPB vs kurs alokasi) -> masuk kolom Forex, Ending jadi 0.
   Dipakai other_receivable_report.php & ekspor_or_report_material.php.
   Penjelasan lengkap di menu-docs (Other Receivable Report). */

include_once 'or_coa.php';

if (!function_exists('orFxAlokasi')) {

    define('OR_FX_MULAI', '2026-11-01');
    define('OR_FX_TOLERANSI', 0.05);   // sisa USD sekecil ini = pembulatan DN

    /* Alokasi per BPB s.d. akhir periode, hanya BPB yg alokasi terakhirnya
       >= OR_FX_MULAI. Nilai USD pakai rumus yg sama dgn kolom ALK di laporan. */
    function orFxAlokasi($conn, $start, $end) {
        $hasil = array();
        if ($end < OR_FX_MULAI) return $hasil;
        $sql = mysqli_query($conn, "select nm_memo,
                round(sum(if(tgl_alk >= '$start', usd, 0)), 4) usd_ini,
                round(sum(usd), 4) usd_total,
                max(tgl_alk) tgl_akhir,
                group_concat(distinct curr) curr
            from (select distinct g.no_alk, g.tgl_alk, g.curr, g.rate, c.nm_memo, c.value, c.amount, f.amount f_amount,
                    if(f.amount > c.amount, c.amount, f.amount) usd
                from (select no_dn, nm_memo, sum(value) value, sum(amount) amount from tbl_debitnote_det
                      where nm_memo != '' and id_memo_det = '' group by no_dn, nm_memo) c
                inner join tbl_alokasi_detail f on f.no_ref = c.no_dn and f.coa in (" . orCoaBpbSql() . ")
                inner join tbl_alokasi g on g.no_alk = f.no_alk
                where g.status != 'Cancel' and g.tgl_alk <= '$end') a
            group by nm_memo
            having max(tgl_alk) >= '" . OR_FX_MULAI . "'");
        if (!$sql) return $hasil;
        while ($r = mysqli_fetch_assoc($sql)) {
            $hasil[$r['nm_memo']] = $r;
        }
        return $hasil;
    }

    /* 'ini'  = BPB lunas USD oleh alokasi di periode ini -> sisa ke Forex.
       'lalu' = sudah lunas di periode lalu (alokasi >= 1 Nov) -> selisih kurs
                sudah diakui di periode itu, saldo awalnya 0.
       ''     = aturan ini tidak berlaku. */
    function orFxJenis($data, $bpb, $curr, $usd_bpb, $start) {
        if ($curr == 'IDR' || !isset($data[$bpb])) return '';
        $d = $data[$bpb];
        if ($d['curr'] != $curr) return '';   // alokasi beda mata uang
        if (abs($usd_bpb - $d['usd_total']) > OR_FX_TOLERANSI) return '';
        if ($d['usd_ini'] != 0) return 'ini';
        if ($d['tgl_akhir'] < $start) return 'lalu';
        return '';
    }
}

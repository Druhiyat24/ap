<?php
/* Charge To Buyer untuk Payment Voucher EXIM - SATU aturan, dipakai bersama
   oleh form create, form edit, dan kedua endpoint simpannya.

   ATURANNYA (ditegaskan pemakai 30 Nov 2026):
   Charge To Buyer hanya diisi kalau memonya DITAGIHKAN ke buyer
   (memo_h.ditagihkan = 'Y'). Memo yang tidak ditagihkan tidak punya buyer
   yang ditagih, jadi isinya "-" - dan "-" itu jawaban yang SAH, bukan data
   hilang yang perlu ditebak.

   KENAPA DIHITUNG DI SERVER, BUKAN DIPERCAYA DARI LAYAR.
   Kotak Charge To Buyer di form bersifat readonly dan diisi dari
   tbl_pv_memo_temp, yaitu keranjang memo milik user yang sedang LOGIN.
   Keranjang itu BOCOR: saat simpan, yang dihapus hanya memo yang ikut
   tersimpan (delete ... where no_memo = '<memo baris ini>'), sedangkan baris
   yang dibuang pemakai lewat tombol Delete Row cuma hilang dari layar -
   barisnya tidak pernah dihapus dari keranjang. Sisa memo itu menempel
   selamanya dan, karena query buyernya memakai "limit 1", bisa menyumbang
   buyer untuk PV yang memonya sendiri tidak ditagihkan.
   Terbukti pada PV/NAG/1126/00150 (30 Nov 2026).

   Karena itu nilai yang TERSIMPAN selalu dihitung ulang di sini dari memo
   yang benar-benar masuk ke dokumennya. */

function pv_exim_ctb($conn, $memos)
{
    $daftar = array();
    foreach ((array)$memos as $m) {
        $m = trim((string)$m);
        if ($m !== '' && $m !== '-') {
            /* kunci array sekaligus membuang nomor memo kembar */
            $daftar["'" . mysqli_real_escape_string($conn, $m) . "'"] = true;
        }
    }
    if (!count($daftar)) {
        return '-';
    }

    $sql = mysqli_query($conn, "select mb.supplier buyer
                                  from memo_h a
                            inner join mastersupplier mb on mb.id_supplier = a.id_buyer
                                 where a.nm_memo in (" . implode(',', array_keys($daftar)) . ")
                                   and a.ditagihkan = 'Y'
                              order by a.id_h desc limit 1");
    $row = $sql ? mysqli_fetch_assoc($sql) : null;
    $buyer = ($row && isset($row['buyer'])) ? trim($row['buyer']) : '';

    return $buyer !== '' ? $buyer : '-';
}

/* Nomor memo dari kiriman baris detail form EXIM (key 'no_ref' per baris). */
function pv_exim_memo_dari_rows($rows)
{
    $out = array();
    foreach ((array)$rows as $r) {
        if (is_array($r) && isset($r['no_ref'])) {
            $out[] = $r['no_ref'];
        }
    }
    return $out;
}

/* Nomor memo yang tersimpan di sebuah PV (tbl_pv.reff_doc). */
function pv_exim_memo_dari_pv($conn, $no_pv)
{
    $out = array();
    $sql = mysqli_query($conn, "select distinct reff_doc from tbl_pv
                                 where no_pv = '" . mysqli_real_escape_string($conn, (string)$no_pv) . "'");
    while ($sql && $r = mysqli_fetch_assoc($sql)) {
        $out[] = $r['reff_doc'];
    }
    return $out;
}

/* Nomor memo yang sedang ada di keranjang seorang pemakai.

   Saringan memo_det (cancel = 'N', sub kategori bukan VAT) DIPERTAHANKAN dari
   query lama: memo yang seluruh barisnya batal atau VAT tidak menghasilkan
   baris detail PV, jadi dulu pun tidak pernah menyumbang buyer. */
function pv_exim_memo_dari_keranjang($conn, $user)
{
    $out = array();
    $sql = mysqli_query($conn, "select distinct t.no_memo
                                  from tbl_pv_memo_temp t
                            inner join memo_h a on a.nm_memo = t.no_memo
                            inner join memo_det d on d.id_h = a.id_h
                                 where t.user = '" . mysqli_real_escape_string($conn, (string)$user) . "'
                                   and d.cancel = 'N' and d.nm_sub_ctg <> 'VAT'");
    while ($sql && $r = mysqli_fetch_assoc($sql)) {
        $out[] = $r['no_memo'];
    }
    return $out;
}

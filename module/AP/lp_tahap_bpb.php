<?php
/* ============================================================================
   lp_tahap_bpb.php - empat tahap perjalanan sebuah BPB, untuk Purchase Report.

   Dipakai bersama oleh EMPAT berkas supaya isinya tidak bisa berbeda:
     - laporan_pembelian.php          (layar Report Detail)
     - laporan_pembelian_global.php   (layar Report Global)
     - ekspor_lap_pembelian.php       (Excel Report Detail)
     - ekspor_lap_pembelian_global.php(Excel Report Global)

   EMPAT TAHAPNYA, dan di mana tercatatnya:
     1. Create BPB        gudang   bpb.username        / bpb.dateinput
     2. Approve BPB       gudang   bpb.confirm_by      / bpb.confirm_date
     3. Verifikasi BPB    AP       bpb_new.create_user / bpb_new.create_date
     4. Approve Verifikasi AP      bpb_new.confirm2    / bpb_new.confirm_date

   Tahap 3 tercatat saat verifikasibpb.php menyimpan (insertfmvbpb.php membuat
   baris bpb_new-nya), tahap 4 saat formapprovebpb.php menyetujui
   (approvebpb.php mengisi confirm2 + confirm_date).

   YANG DITAMPILKAN BARU TANGGALNYA. Nama pemakai tiap tahap tetap ikut
   dibaca dan lp_tahap_user() sudah siap - pemakai minta kolom usernya
   ditahan dulu (28 Des 2026). Kalau nanti dibutuhkan, tinggal menambah
   kolomnya di keempat berkas; querynya tidak perlu diubah lagi.

   KENAPA TIDAK DITEMPEL KE QUERY LAPORANNYA. Query Purchase Report ada TUJUH
   bentuk di tiap berkas (Bahan Baku / BDP / Item General / ALL yang menyatukan
   ketiganya lewat UNION), masing-masing ribuan huruf dan urutan kolomnya harus
   sama persis antar cabang UNION. Menyisipkan delapan kolom di 28 tempat
   berarti 28 kesempatan salah ketik yang baru ketahuan saat laporan dibuka.
   Di sini cukup DUA query ringkas sekali per halaman, hasilnya dipetakan per
   nomor BPB, lalu dibaca di gelung tampilannya.

   HANYA MEMBACA. Tidak ada satu pun perintah yang mengubah data.
   ============================================================================ */

/* Peta tahap per nomor BPB. Kuncinya dibentuk dengan rumus yang SAMA dengan
   kolom No BPB di laporannya - if(bpbno_int!='',bpbno_int,bpbno) - supaya
   nomornya pasti bertemu. Baris dari bpb_knitting tidak ada di tabel bpb,
   jadi tahap 1 & 2-nya kosong; tahap 3 & 4-nya tetap terisi karena BPB
   knitting pun masuk ke bpb_new saat diverifikasi. */
function lp_tahap_bpb($conn, $start_date, $end_date)
{
    $tahap = array();
    $s = addslashes($start_date);
    $e = addslashes($end_date);

    /* Satu BPB punya banyak baris item. nullif(...,'') dipakai supaya nama
       yang KOSONG tidak ikut dihitung - tanpa itu min() atas ('','mega')
       mengembalikan string kosong dan kolomnya jadi strip walau sudah
       di-approve. Tanggalnya pakai min() untuk yang paling awal dibuat dan
       max() untuk yang paling akhir disetujui. */
    $q = mysqli_query($conn, "select if(bpbno_int!='',bpbno_int,bpbno) no_bpb,
            min(nullif(username,''))   create_by,
            min(dateinput)             create_date,
            min(nullif(confirm_by,'')) approve_by,
            max(confirm_date)          approve_date
         from bpb
        where bpbdate between '$s' and '$e'
        group by if(bpbno_int!='',bpbno_int,bpbno)");

    while ($q && $r = mysqli_fetch_assoc($q)) {
        $tahap[$r['no_bpb']] = array(
            'create_by'      => $r['create_by'],
            'create_date'    => $r['create_date'],
            'approve_by'     => $r['approve_by'],
            'approve_date'   => $r['approve_date'],
            'verif_by'       => '',
            'verif_date'     => '',
            'app_verif_by'   => '',
            'app_verif_date' => '',
        );
    }

    $q = mysqli_query($conn, "select no_bpb,
            min(nullif(create_user,'')) verif_by,
            min(create_date)            verif_date,
            min(nullif(confirm2,''))    app_verif_by,
            max(confirm_date)           app_verif_date
         from bpb_new
        where tgl_bpb between '$s' and '$e'
        group by no_bpb");

    while ($q && $r = mysqli_fetch_assoc($q)) {
        $no = $r['no_bpb'];
        if (!isset($tahap[$no])) {
            $tahap[$no] = array('create_by' => '', 'create_date' => '',
                                'approve_by' => '', 'approve_date' => '');
        }
        $tahap[$no]['verif_by']       = $r['verif_by'];
        $tahap[$no]['verif_date']     = $r['verif_date'];
        $tahap[$no]['app_verif_by']   = $r['app_verif_by'];
        $tahap[$no]['app_verif_date'] = $r['app_verif_date'];
    }

    return $tahap;
}

/* Isi tahap untuk satu nomor BPB, selalu lengkap delapan kuncinya - supaya
   pemakainya tidak perlu memeriksa isset() satu per satu. */
function lp_tahap_ambil($tahap, $no_bpb)
{
    $kosong = array('create_by' => '', 'create_date' => '',
                    'approve_by' => '', 'approve_date' => '',
                    'verif_by' => '', 'verif_date' => '',
                    'app_verif_by' => '', 'app_verif_date' => '');

    return isset($tahap[$no_bpb]) ? array_merge($kosong, $tahap[$no_bpb]) : $kosong;
}

/* Tanggal tahap, tanpa jam (diminta pemakai 28 Des 2026). Yang belum terjadi
   ditulis strip. Nilai 0000-00-00 harus ikut dijaga: insertfmvbpb.php mengisi
   confirm_date dengan string kosong saat membuat baris bpb_new, dan MySQL
   menyimpannya sebagai 0000-00-00 00:00:00 - kalau diserahkan ke strtotime()
   hasilnya 30-Nov-1999, tanggal palsu yang kelihatan sah. */
function lp_tahap_tgl($v)
{
    $v = trim((string) $v);
    if ($v === '' || substr($v, 0, 10) === '0000-00-00') {
        return '-';
    }
    $t = strtotime($v);
    return $t ? date('d-M-Y', $t) : '-';
}

/* Nama pemakai di tahap itu; yang belum terjadi ditulis strip. */
function lp_tahap_user($v)
{
    $v = trim((string) $v);
    return $v === '' ? '-' : $v;
}

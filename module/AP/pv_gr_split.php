<?php
/* ============================================================================
   PECAH BARIS GR DI JURNAL PV, MENGIKUTI JURNAL BPB-NYA

   Satu BPB boleh berisi barang dari dua kategori. Jurnal BPB memang sudah
   memecahnya: item dikelompokkan per (mattype, n_code_category) lalu tiap
   grup dapat COA GR sendiri - lihat proses_approve_update_bpb_*.php.

   Jurnal PV dulu TIDAK ikut memecah: ia mencari SATU COA per BPB dari
   kategori yang dikirim form. Akibatnya saldo GR per COA tidak pernah nol -
   satu COA punya debit menggantung, pasangannya punya kredit menggantung,
   padahal barangnya sudah lunas.

   Fungsi ini menjawabnya dari arah yang paling tidak bisa salah: BACA jurnal
   BPB-nya sendiri. Apa pun yang dikredit di sana, itulah yang harus didebit
   di PV.

   TIDAK MENGUBAH APA-APA kalau BPB-nya cuma satu kategori (hampir semua):
   yang dikembalikan tetap satu baris dgn COA yang sudah dihitung pemanggil.

   Nomor COA diambil dari jurnal BPB, tapi NAMANYA dari master - supaya baris
   baru memakai ejaan yang berlaku hari ini, seragam dgn baris lain di PV yang
   sama. Nama COA di jurnal memang cuma potret saat dokumennya dibuat.

   Pembulatan: tiap bagian dihitung pro-rata, SISANYA diberikan ke grup
   TERBESAR (grup terbesar diletakkan paling akhir). Jadi jumlah pecahannya
   pasti sama persis dgn nilai aslinya - jurnalnya tidak mungkin jadi tidak
   balance karena pembulatan.
   ============================================================================ */

/* $conn_jurnal  koneksi tempat tbl_list_journal berada
   $conn_master  koneksi tempat mastercoa_v2 berada
   $no_dok       nomor BPB (atau RO) yang jurnalnya jadi acuan
   $nilai        nilai mata uang asal untuk kolom debit/credit
   $nilai_idr    nilai rupiahnya
   $coa/$nama    COA yang sudah dihitung pemanggil - dipakai apa adanya kalau
                 tidak ada yang perlu dipecah

   Balikannya: array baris, tiap baris array('no_coa','nama_coa','nilai','nilai_idr') */
function pv_gr_split($conn_jurnal, $conn_master, $no_dok, $nilai, $nilai_idr, $coa, $nama)
{
    $satu = array(array('no_coa' => $coa, 'nama_coa' => $nama,
                        'nilai' => $nilai, 'nilai_idr' => $nilai_idr));

    $dok = trim((string) $no_dok);
    $coa = trim((string) $coa);
    if ($dok === '' || $dok === '-' || $coa === '') { return $satu; }

    /* Pecahannya dibatasi pada KELUARGA COA yang sama (2.10.xx saja, atau
       2.12.xx saja). Tanpa batas ini, baris utang atau persediaan di jurnal
       BPB ikut terbawa - dan pihak ketiga bisa tercampur dgn pihak berelasi. */
    $keluarga = substr($coa, 0, 5);
    if (!preg_match('/^2\.1[0-9]\.$/', $keluarga)) { return $satu; }

    $d = mysqli_real_escape_string($conn_jurnal, $dok);
    $k = mysqli_real_escape_string($conn_jurnal, $keluarga);

    /* ABS dipakai supaya arahnya tidak penting: BPB mengkredit GR, retur
       mendebitnya. Yang dicari porsinya, bukan tandanya. */
    $q = mysqli_query($conn_jurnal,
        "SELECT no_coa, ABS(SUM(debit - credit)) porsi
           FROM tbl_list_journal
          WHERE no_journal = '$d'
            AND no_coa LIKE '$k%'
            AND status <> 'Cancel'
          GROUP BY no_coa
         HAVING ABS(SUM(debit - credit)) > 0
          ORDER BY porsi ASC, no_coa ASC");

    $grup = array();
    $jml  = 0.0;
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $p = (float) $r['porsi'];
        $grup[] = array('no_coa' => $r['no_coa'], 'porsi' => $p);
        $jml += $p;
    }

    /* Satu kategori saja (atau jurnal BPB-nya tidak ketemu) - tidak ada yang
       perlu dipecah, pemakaiannya persis seperti sebelum ada berkas ini. */
    if (count($grup) < 2 || $jml <= 0) { return $satu; }

    /* Nama COA hari ini, satu query untuk semua nomor sekaligus. */
    $aman = array();
    foreach ($grup as $g) { $aman[] = "'" . mysqli_real_escape_string($conn_master, $g['no_coa']) . "'"; }
    $nama_master = array();
    $qm = mysqli_query($conn_master,
        "SELECT no_coa, nama_coa FROM mastercoa_v2 WHERE no_coa IN (" . implode(',', $aman) . ")");
    while ($qm && $rm = mysqli_fetch_assoc($qm)) { $nama_master[$rm['no_coa']] = $rm['nama_coa']; }

    $out      = array();
    $sisa     = (float) $nilai;
    $sisa_idr = (float) $nilai_idr;
    $akhir    = count($grup) - 1;

    foreach ($grup as $i => $g) {
        if ($i === $akhir) {
            /* Grup TERBESAR (urutannya menaik) menampung sisa pembulatan. */
            $bagian     = round($sisa, 4);
            $bagian_idr = round($sisa_idr, 2);
        } else {
            $bagian     = round($nilai * $g['porsi'] / $jml, 4);
            $bagian_idr = round($nilai_idr * $g['porsi'] / $jml, 2);
            $sisa      -= $bagian;
            $sisa_idr  -= $bagian_idr;
        }
        $out[] = array(
            'no_coa'    => $g['no_coa'],
            'nama_coa'  => isset($nama_master[$g['no_coa']]) ? $nama_master[$g['no_coa']] : $nama,
            'nilai'     => $bagian,
            'nilai_idr' => $bagian_idr,
        );
    }

    return $out;
}

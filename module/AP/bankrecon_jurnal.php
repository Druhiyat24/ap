<?php
/* ===========================================================================
   BANK RECONCILIATION - PEMBUAT JURNAL REKLAS PINJAMAN

   Membuat DUA jurnal sekaligus, meniru persis jurnal yang selama ini dibuat
   manual lewat menu Memorial Journal:

     1. REKLAS, bertanggal AKHIR BULAN
          Dr  <COA bank>       sebesar saldo minusnya (dalam rupiah)
          Cr  <COA overdraft>
        contoh nyata (dibuat manual, sebelum menu ini ada):
        GM/NAG/1026/00054 (31 Okt 2026)

     2. JURNAL BALIK, bertanggal 1 BULAN BERIKUTNYA - kebalikannya persis
        contoh nyata: GM/NAG/1126/00007 (1 Nov 2026)

   NOMORNYA SERI SENDIRI: REC/NAG/<mmyy>/<00001>, bukan GM/NAG (diputuskan
   pemakai 27 Nov 2026 - alasan lengkapnya di BRK_AWALAN_JURNAL pada
   bankrecon_lib.php). Dua contoh di atas memakai nomor GM karena dibuat
   manual lewat menu Memorial Journal sebelum menu ini ada; keduanya TIDAK
   diganti dan tetap dikenali, sebab jurnal yang sudah ada dicari lewat
   pergerakan COA overdraft-nya, bukan lewat nomornya.

   Keduanya ditulis ke DUA tabel, sama seperti insert_memorial_journal.php:
     - tbl_memorial_journal  (id_cmj = CMJ018)
     - tbl_list_journal      (type_journal = OTHERS)
   CMJ018 memang bernama "OTHERS" di master_category_mj, dan menu Memorial
   Journal mengisi type_journal dari NAMA kategori itu - jadi dua tabel ini
   konsisten dengan dokumen yang dibuat lewat menu aslinya.

   Tabel sb_memorial_journal / status_memorial_journal SENGAJA tidak disentuh:
   dua jurnal reklas yang sudah ada pun tidak punya baris di sana (salinan SB1
   hanya dibuat kalau penggunanya mencentang pilihan itu di menu aslinya).

   Semua baris ber-curr IDR rate 1 - termasuk rekening USD, yang nilainya
   sudah dikali kurs HARIAN akhir bulan lebih dulu. Itu juga yang dilakukan
   jurnal manualnya.
   =========================================================================== */

session_start();
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 0);
include '../../conn/conn.php';
require_once __DIR__ . '/bankrecon_lib.php';

$user = isset($_SESSION['username']) ? $_SESSION['username'] : '';
if ($user === '') {
    header('Location: ../function/logout.php');
    exit();
}

$periode = isset($_POST['periode']) ? preg_replace('/\D/', '', $_POST['periode']) : '';

function brk_pulang_j($periode, $tipe, $teks)
{
    $_SESSION['brk_pesan'] = array('tipe' => $tipe, 'teks' => $teks);
    header('Location: bank_reconciliation.php?p=' . urlencode($periode));
    exit();
}

if (strlen($periode) !== 8) {
    brk_pulang_j($periode, 'err', 'Period is missing.');
}

/* ---------------------------------------------------------------------------
   Hitung ulang SEMUANYA di sini - angka dari layar tidak dipakai sama sekali.
   --------------------------------------------------------------------------- */
$akhir_bulan = date('Y-m-t', strtotime(substr($periode, 0, 4) . '-' . substr($periode, 4, 2) . '-01'));
$tgl_balik   = date('Y-m-d', strtotime($akhir_bulan . ' +1 day'));

$AKUN = brk_akun($conn2);
$no_akun = array();
foreach ($AKUN as $a) { $no_akun[] = $a['no']; }
$NDS = brk_nds($conn2, $no_akun, $akhir_bulan);

$pinjaman = array();
$od_coa = array();
foreach ($AKUN as $a) {
    if ($a['od'] !== null) { $od_coa[] = $a['od']; }
    $saldo = isset($NDS[$a['no']]) ? $NDS[$a['no']] : 0;
    if ($saldo >= 0 || $a['od'] === null) { continue; }

    $kurs = brk_kurs($conn2, $a['curr'], $akhir_bulan);
    $pinjaman[] = array(
        'akun' => $a,
        'idr'  => ($a['curr'] === 'IDR') ? round(abs($saldo), 2) : round(abs($saldo) * $kurs, 2),
    );
}

if (!count($pinjaman)) {
    brk_pulang_j($periode, 'err', 'No account has a negative balance at ' . date('d M Y', strtotime($akhir_bulan))
        . ', so there is nothing to reclassify.');
}

/* Penjaga: rekening yang direklas HARUS sudah direkonsiliasi lebih dulu
   (aturan pemakai 1 Des 2026). Di layar tombolnya memang sudah dimatikan,
   tapi tombol yang mati hanya menghalangi orang yang memakai layarnya -
   POST biasa ke berkas ini tetap lewat. Pelajaran yang sama sudah pernah
   dibayar di pembatasan COA-Cost Center Memorial Journal dan profit center
   Invoice Received: saringan yang cuma di tampilan selalu bisa dilewati.

   Dihitung ulang di sini, dan memakai brk_cocok() yang SAMA dengan layarnya
   supaya keduanya tidak mungkin berbeda pendapat. */
$SIMPAN = brk_simpanan($periode);
$belum_recon = array();
foreach ($pinjaman as $p) {
    $no = $p['akun']['no'];
    if (!brk_cocok($SIMPAN, $no, isset($NDS[$no]) ? $NDS[$no] : 0)) {
        $belum_recon[] = $no;
    }
}
if (count($belum_recon)) {
    brk_pulang_j($periode, 'err', 'Reconcile <b>' . htmlspecialchars(implode(', ', $belum_recon))
        . '</b> first &mdash; the Ending Balance Statement must match the End Balance Report '
        . 'before the reclass journal can be created.');
}

/* Penjaga: jangan membuat dua kali. */
$sudah = brk_jurnal_reklas($conn2, $akhir_bulan, $od_coa);
if ($sudah['reklas']) {
    brk_pulang_j($periode, 'err', 'The reclass journal for this period already exists: <b>'
        . htmlspecialchars($sudah['reklas']['no']) . '</b>. Cancel it in Memorial Journal first if it needs rebuilding.');
}
if ($sudah['balik']) {
    brk_pulang_j($periode, 'err', 'A reversal journal already exists in the next month: <b>'
        . htmlspecialchars($sudah['balik']['no']) . '</b>.');
}

/* ---- Susun barisnya: semua DEBIT dulu, baru semua KREDIT ----
   Urutan itu mengikuti jurnal manualnya, supaya cetakannya sama. */
$bulan_teks = brk_nama_bulan($akhir_bulan);

$baris_reklas = array();
$baris_balik  = array();
$total = 0;

foreach ($pinjaman as $p) {
    $a = $p['akun'];
    $sebut = $a['kode'] . ' ' . substr(preg_replace('/\D/', '', $a['no']), -4);
    $ket   = 'JURNAL SALDO PINJAMAN RK IDR ' . $sebut . ' BULAN ' . $bulan_teks;
    $pc    = $a['pc'] ? $a['pc'] : 'NAG';
    $total += $p['idr'];

    // Reklas: Dr bank, Cr overdraft.
    $baris_reklas['d'][] = array('coa' => $a['coa'], 'nama_coa' => $a['coa_nama'],
                                 'debit' => $p['idr'], 'credit' => 0, 'ket' => $ket, 'pc' => $pc);
    $baris_reklas['k'][] = array('coa' => $a['od'], 'nama_coa' => $a['od_nama'],
                                 'debit' => 0, 'credit' => $p['idr'], 'ket' => $ket, 'pc' => $pc);

    // Jurnal balik: kebalikannya, keterangannya menyebut nomor jurnal aslinya.
    $baris_balik['d'][] = array('coa' => $a['od'], 'nama_coa' => $a['od_nama'],
                                'debit' => $p['idr'], 'credit' => 0, 'ket' => $ket, 'pc' => $pc);
    $baris_balik['k'][] = array('coa' => $a['coa'], 'nama_coa' => $a['coa_nama'],
                                'debit' => 0, 'credit' => $p['idr'], 'ket' => $ket, 'pc' => $pc);
}

$reklas = array_merge($baris_reklas['d'], $baris_reklas['k']);
$balik  = array_merge($baris_balik['d'], $baris_balik['k']);

/* Penjaga terakhir: debit harus sama dengan kredit. */
$td = 0; $tk = 0;
foreach ($reklas as $b) { $td += $b['debit']; $tk += $b['credit']; }
if (round($td - $tk, 2) != 0) {
    brk_pulang_j($periode, 'err', 'Internal check failed: debit and credit do not match.');
}

/* ---- Tulis, dalam satu transaksi ----
   Dua tabelnya InnoDB, jadi kalau ada satu baris yang gagal, SEMUANYA
   dibatalkan - tidak ada jurnal setengah jadi. */
mysqli_query($conn2, 'set autocommit=0');
mysqli_begin_transaction($conn2);

$no_reklas = brk_nomor_doc($conn2, $akhir_bulan);
$galat = brk_tulis_jurnal($conn2, $no_reklas, $akhir_bulan, $reklas, $user);

if ($galat === null) {
    // Keterangan jurnal balik menyebut nomor jurnal yang dibaliknya.
    foreach ($balik as $i => $b) { $balik[$i]['ket'] = 'REKLAS ' . $b['ket'] . ' ' . $no_reklas; }
    $no_balik = brk_nomor_doc($conn2, $tgl_balik);
    $galat = brk_tulis_jurnal($conn2, $no_balik, $tgl_balik, $balik, $user);
}

if ($galat !== null) {
    mysqli_rollback($conn2);
    mysqli_query($conn2, 'set autocommit=1');
    brk_pulang_j($periode, 'err', 'The journal could not be created, nothing was saved: '
        . htmlspecialchars($galat));
}

mysqli_commit($conn2);
mysqli_query($conn2, 'set autocommit=1');

brk_pulang_j($periode, 'ok',
    'Loan reclassification posted &mdash; <b>' . htmlspecialchars($no_reklas) . '</b> dated '
    . date('d M Y', strtotime($akhir_bulan)) . ' and its reversal <b>' . htmlspecialchars($no_balik)
    . '</b> dated ' . date('d M Y', strtotime($tgl_balik)) . ', '
    . number_format($total, 2) . ' each.');

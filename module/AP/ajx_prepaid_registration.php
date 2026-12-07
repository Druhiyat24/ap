<?php
/* ============================================================================
   ISI TABEL ASSET REGISTRATION (AJAX)

   Dipakai DataTables di prepaid_registration.php. Tombol Search tidak lagi
   memuat ulang halaman - ia cuma menarik ulang tabel lewat berkas ini
   (diminta pemakai 1 Des 2026).

   SATU jawaban membawa EMPAT hal sekaligus, karena keempatnya harus berubah
   bersama-sama setiap kali saringan diganti:
     data     baris tabel (larik sel, urutannya sama dgn <th> di halaman)
     ringkas  tiga angka papan ringkasan di atas tabel
     isi      daftar di balik ketiga kartu itu (modal)
     view     rincian tiap registrasi (modal View)
   Kalau dipisah jadi beberapa permintaan, ada saat di mana tabelnya sudah
   periode baru sementara kartunya masih periode lama.

   SELNYA DIBENTUK DI SINI, bukan di JavaScript - supaya tidak ada dua tempat
   yang memformat tanggal & angka.
   ============================================================================ */
include "../../conn/conn.php";
session_start();           /* dipakai ppd_boleh_edit()/ppd_boleh_cancel() */
require __DIR__ . '/prepaid_lib.php';

header('Content-Type: application/json');

$siap = ppd_tabel_ada($conn1);

/* Hak akses dibaca SEKALI, bukan per baris - lihat PPD_HAK_EDIT di
   prepaid_lib.php. Tombolnya dibentuk di sini (bukan di JavaScript), jadi
   yang tidak berhak tidak menerima tombolnya sama sekali, bukan cuma
   disembunyikan dgn CSS. Penjaga sungguhannya tetap di
   prepaid_registration_simpan.php - layar cuma kulitnya. */
$boleh_edit   = ppd_boleh_edit($conn1);
$boleh_cancel = ppd_boleh_cancel($conn1);

/* ---- Saringan: sama persis dgn prepaid_registration.php ---- */
$f_bank   = isset($_POST['bank']) ? trim($_POST['bank']) : '';
$f_st     = (isset($_POST['st']) && in_array($_POST['st'], array('Post', 'Cancel'), true)) ? $_POST['st'] : '';
$f_coa    = isset($_POST['coa']) ? trim($_POST['coa']) : '';
$f_dari   = ppd_tgl_in(isset($_POST['from']) ? $_POST['from'] : '');
$f_sampai = ppd_tgl_in(isset($_POST['to']) ? $_POST['to'] : '');

$baris = $siap ? ppd_daftar($conn1, array(
    'coa' => $f_coa, 'status' => $f_st, 'bank' => $f_bank,
    'dari' => $f_dari, 'sampai' => $f_sampai,
)) : array();

/* ---- Papan ringkasan ----
   Ketiga angka dari SATU tempat, ppd_ringkasan() - sama persis dgn layarnya,
   termasuk aturan tanggalnya (sudah registrasi ikut tanggal registrasi, belum
   ikut tanggal Bank Out). Keterangan panjangnya di prepaid_lib.php. */
$RINGKAS = $siap ? ppd_ringkasan($conn1, $f_dari, $f_sampai, $f_bank)
                 : array('bo' => array('n' => 0, 'nilai' => 0), 'reg' => array('n' => 0, 'nilai' => 0),
                         'wait' => array('n' => 0, 'nilai' => 0),
                         'sa' => array('n' => 0, 'nilai' => 0));
$tot_bo  = $RINGKAS['bo'];
$tot_reg = $RINGKAS['reg'];
$tot_sa  = $RINGKAS['sa'];

$n_belum     = $RINGKAS['wait']['n'];
$nilai_belum = $RINGKAS['wait']['nilai'];

$BANK = $siap ? ppd_akun_bank($conn1) : array();
$COA  = $siap ? ppd_coa_prepaid($conn1) : array();

$RENTANG = 'Period ' . date('d M Y', strtotime(ppd_dari_efektif($f_dari)))
         . ' to ' . ($f_sampai ? date('d M Y', strtotime($f_sampai)) : 'no end date')
         . ' | ' . (($f_bank && isset($BANK[$f_bank])) ? $BANK[$f_bank] : 'all bank accounts');

$ISI = $siap ? ppd_rincian_kartu($conn1, $f_dari, $f_sampai, $f_bank)
             : array('bo' => array(), 'reg' => array(), 'wait' => array(), 'sa' => array());

/* ---- Rincian untuk modal View ---- */
$no_regs = array();
foreach ($baris as $r) { $no_regs[] = $r['no_reg']; }
$JRN = $siap ? ppd_jurnal_ringkas($conn1, $no_regs) : array();

$VIEW = array();
foreach ($baris as $r) {
    $rinci = array();
    foreach ($r['rincian'] as $d) {
        $rinci[] = array(
            'coa'      => $d['coa_exp'],
            'coa_nama' => (string)$d['coa_nama'],
            'cc'       => $d['no_cc'],
            'cc_nama'  => (string)$d['cc_nama'],
            'mode'     => $d['alloc_mode'],
            'input'    => (float)$d['input_val'],
            'amt'      => (float)$d['amount_idr'],
            'ket'      => (string)$d['keterangan']);
    }
    $j = isset($JRN[$r['no_reg']]) ? $JRN[$r['no_reg']] : null;
    $VIEW[$r['no_reg']] = array(
        'no_reg'    => $r['no_reg'],
        'status'    => ppd_status($r),
        'reg_date'  => $r['reg_date'],
        'bankout'   => $r['no_bankout'],
        'bo_date'   => $r['bankout_date'],
        'reff'      => (string)$r['reff_doc'],
        'pc'        => (string)$r['profit_center'],
        'coa'       => $r['no_coa'],
        'coa_nama'  => isset($COA[$r['no_coa']]) ? $COA[$r['no_coa']] : '',
        'curr'      => $r['curr'],
        'rate'      => (float)$r['rate'],
        'amount'    => (float)$r['amount'],
        'amt_idr'   => (float)$r['amount_idr'],
        'start'     => $r['start_date'],
        'end'       => $r['end_date'],
        'days'      => (int)$r['days'],
        'ket'       => (string)$r['keterangan'],
        'oleh'      => (string)$r['create_by'],
        'pada'      => (string)$r['create_date'],
        'ubah_oleh' => (string)$r['update_by'],
        'ubah_pada' => (string)$r['update_date'],
        /* Satu registrasi = banyak dokumen jurnal harian, jadi yang dikirim
           ringkasannya: berapa dokumen, rentang tanggalnya, berapa baris. */
        'jurnal'    => $j ? array('tgl'       => $j['tgl'],
                                  'tgl_akhir' => $j['tgl_akhir'],
                                  'dok'       => (int)$j['dok'],
                                  'baris'     => (int)$j['baris'],
                                  'debit'     => (float)$j['debit'],
                                  'credit'    => (float)$j['credit'],
                                  'jenis'     => (string)$j['jenis']) : null,
        'rinci'     => $rinci);
}

/* ---- Baris tabel ----
   Delapan belas sel, urutannya PERSIS urutan <th> di halamannya. Sel pertama
   kosong: itu kolom pelipat DataTables (tanda "+"), isinya digambar modul
   Responsive sendiri. */
$data = array();
foreach ($baris as $r) {
    $st  = ppd_status($r);
    $amt = (float)$r['amount_idr'];

    /* COA beban ada di tiap baris rincian, bukan di kepala - jadi satu
       registrasi bisa punya beberapa. Ditulis yang unik saja, urut. */
    $exp = array();
    foreach ($r['rincian'] as $d) { $exp[$d['coa_exp']] = true; }
    $exp = array_keys($exp);
    sort($exp);

    $isi = array();
    foreach ($r['rincian'] as $d) {
        $pct = $amt ? ((float)$d['amount_idr'] / $amt * 100) : 0;
        $nm  = $d['cc_nama'] ? $d['cc_nama'] : $d['no_cc'];
        $isi[] = htmlspecialchars($d['coa_exp']) . ' <b>' . htmlspecialchars($nm) . '</b> '
               . number_format($pct, 2) . '%';
    }

    $curr = $r['curr'] . ' @ ' . number_format((float)$r['rate'], 4);
    if ($r['curr'] !== 'IDR') {
        $curr .= ' &rarr; ' . $r['curr'] . ' ' . number_format((float)$r['amount'], 2);
    }

    $no_url = urlencode($r['no_reg']);
    $no_esc = htmlspecialchars($r['no_reg']);

    $aksi = '<div class="ftl-act">'
          . '<a class="ftl-mini is-show ppd-lihat" data-no="' . $no_esc . '"'
          . ' href="prepaid_registration_form.php?no=' . $no_url . '&amp;lihat=1">'
          . '<i class="fa fa-eye" aria-hidden="true"></i> View</a>';
    /* Registrasi yang sudah Cancel tidak punya dua tombol ini sama sekali -
       aturan lama, berlaku untuk siapa pun. Di atasnya baru saringan hak
       akses, masing-masing tombol dengan perannya sendiri. */
    if ($st !== 'Cancel') {
        if ($boleh_edit) {
            $aksi .= '<a class="ftl-mini is-edit" href="prepaid_registration_form.php?no=' . $no_url . '">'
                   . '<i class="fa fa-pencil" aria-hidden="true"></i> Edit</a>';
        }
        if ($boleh_cancel) {
            $aksi .= '<a class="ftl-mini is-cancel ppd-batal" data-no="' . $no_esc . '">'
                   . '<i class="fa fa-ban" aria-hidden="true"></i> Cancel</a>';
        }
    }
    $aksi .= '</div>';

    $data[] = array(
        '',
        $no_esc,
        date('d M Y', strtotime($r['reg_date'])),
        htmlspecialchars($r['no_bankout']),
        $r['bankout_date'] ? date('d M Y', strtotime($r['bankout_date'])) : '-',
        htmlspecialchars((string)$r['reff_doc']),
        number_format($amt),
        $r['start_date'] ? date('d M Y', strtotime($r['start_date'])) : '-',
        $r['end_date']   ? date('d M Y', strtotime($r['end_date']))   : '-',
        ppd_chip($st),
        '<b>' . htmlspecialchars((string)$r['create_by']) . '</b>'
            . '<span>' . ($r['create_date'] ? date('d M Y H:i', strtotime($r['create_date'])) : '') . '</span>',
        $aksi,
        htmlspecialchars((string)$r['keterangan']),
        htmlspecialchars($r['no_coa']),
        htmlspecialchars(implode(', ', $exp)),
        $curr,
        number_format((int)$r['days']),
        implode('<br>', $isi),
    );
}

echo json_encode(array(
    'data'    => $data,
    'ringkas' => array(
        'bo_n'      => (int)$tot_bo['n'],
        'bo_nilai'  => number_format($tot_bo['nilai']),
        'reg_n'     => (int)$tot_reg['n'],
        'reg_nilai' => number_format($tot_reg['nilai']),
        'wait_n'    => (int)$n_belum,
        'wait_nilai' => number_format($nilai_belum),
        /* Saldo awal - tidak ikut saringan tanggal (lihat ppd_sa_ringkas),
           jadi angkanya sama di periode mana pun. Tetap dikirim tiap kali
           supaya kartunya ikut segar begitu ada yang didaftarkan. */
        'sa_n'       => (int)$tot_sa['n'],
        'sa_nilai'   => number_format($tot_sa['nilai']),
    ),
    'isi'     => $ISI,
    'view'    => (object)$VIEW,
    'rentang' => $RENTANG,
    'siap'    => $siap ? 1 : 0,
));

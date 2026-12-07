<?php
/* ============================================================================
   ISI TABEL AMORTIZATION SCHEDULE (AJAX)

   Dipakai DataTables di prepaid_amortization.php. Tombol Search tidak lagi
   memuat ulang halaman - ia cuma menarik ulang tabel lewat berkas ini
   (diminta pemakai 1 Des 2026).

   SELNYA DIBENTUK DI SINI, bukan di JavaScript. Alasannya satu: supaya tidak
   ada dua tempat yang memformat angka & tanggal. Kalau separuh dibentuk PHP
   (saat halaman pertama dibuka) dan separuhnya JavaScript (sesudah Search),
   cepat atau lambat keduanya akan berbeda tanpa ada yang sadar.

   Baris dikirim sebagai LARIK (bukan objek berkunci) - urutannya sama persis
   dengan urutan <th> di halamannya.

   Hitungannya tetap di ppd_jadwal() pada prepaid_lib.php - berkas ini hanya
   membungkusnya jadi JSON.
   ============================================================================ */
include "../../conn/conn.php";
require __DIR__ . '/prepaid_lib.php';

header('Content-Type: application/json');

$kosong = array(
    'data'  => array(),
    'total' => array('alokasi' => '0.00', 'opening' => '0.00',
                     'periode' => '0.00', 'ending'  => '0.00'),
    'pesan' => '',
);

if (!ppd_tabel_ada($conn1)) {
    $kosong['pesan'] = 'Table ap_prepaid_reg_h does not exist yet.';
    echo json_encode($kosong);
    exit;
}

$f_dari   = ppd_tgl_in(isset($_POST['from']) ? $_POST['from'] : '');
$f_sampai = ppd_tgl_in(isset($_POST['to'])   ? $_POST['to']   : '');

/* Rentang terbalik/kosong TIDAK dianggap kesalahan sistem - tabelnya
   dikosongkan dan alasannya dikirim, halamannya yang menampilkan. */
/* Lantai 1 Des 2026 (PPD_CUT_OFF) diulang DI SERVER, tidak percaya layar:
   kunci di datepicker gampang dilewati dgn mengirim POST/GET langsung. */
if ($f_dari) {
    $lantai = ppd_dari_efektif($f_dari);
    /* $f_sampai hanya ikut didorong kalau IA SENDIRI di bawah CUT-OFF -
       itu tandanya seluruh rentangnya sebelum cut-off. Rentang yang memang
       TERBALIK (dua-duanya sudah di atas cut-off) sengaja dibiarkan salah
       supaya tetap ditolak, bukan dibetulkan diam-diam. */
    if ($f_sampai && $f_sampai < PPD_CUT_OFF) { $f_sampai = PPD_CUT_OFF; }
    $f_dari = $lantai;
}

if (!$f_dari || !$f_sampai || $f_dari > $f_sampai) {
    $kosong['pesan'] = 'invalid';
    echo json_encode($kosong);
    exit;
}

$baris = ppd_jadwal($conn1, $f_dari, $f_sampai);

$data = array();
$t_alokasi = 0; $t_opening = 0; $t_periode = 0; $t_ending = 0;

foreach ($baris as $b) {
    $ket = trim((string)$b['alloc_ket']);
    if ($ket === '') { $ket = trim((string)$b['keterangan']); }

    /* NAMA cost center yang ditebalkan, kodenya diredupkan di bawah
       (diminta pemakai 1 Des 2026). */
    $nama_cc = ((string)$b['cc_nama'] !== '') ? $b['cc_nama'] : $b['no_cc'];
    $sel_cc  = '<b>' . htmlspecialchars($nama_cc) . '</b>'
             . '<span>' . htmlspecialchars($b['no_cc']) . '</span>';

    $data[] = array(
        htmlspecialchars($b['no_reg']),
        htmlspecialchars($b['no_bankout']),
        $sel_cc,
        htmlspecialchars($ket !== '' ? $ket : '-'),
        date('d-m-Y', strtotime($b['start_date'])),
        date('d-m-Y', strtotime($b['end_date'])),
        /* Original Start - BULAN saja. Untuk saldo awal ia beda dgn kolom
           Start di sebelahnya (Start = 1 Des 2026, tanggal jurnalnya mulai);
           untuk registrasi biasa keduanya bulan yang sama. */
        htmlspecialchars($b['mulai_asli']),
        number_format($b['alokasi'], 2),
        number_format($b['opening'], 2),
        /* Yang jatuh di dalam rentang - kolom inti halaman ini, jadi
           ditebalkan kalau ada isinya dan diredupkan kalau nol. Dibedakan di
           sini, bukan lewat kelas kolom di JavaScript, karena yang menentukan
           adalah NILAINYA per baris. */
        '<span class="' . ($b['periode'] > 0 ? 'ppd-periode' : 'ppd-nol') . '">'
            . number_format($b['periode'], 2) . '</span>',
        number_format($b['ending'], 2),
    );

    $t_alokasi += $b['alokasi'];
    $t_opening += $b['opening'];
    $t_periode += $b['periode'];
    $t_ending  += $b['ending'];
}

/* Jumlahnya dihitung dari SELURUH rentang filter, bukan halaman yang sedang
   tampil - itu yang dicocokkan orang dengan jurnal. */
echo json_encode(array(
    'data'  => $data,
    'total' => array(
        'alokasi' => number_format($t_alokasi, 2),
        'opening' => number_format($t_opening, 2),
        'periode' => number_format($t_periode, 2),
        'ending'  => number_format($t_ending, 2),
    ),
    'pesan' => '',
));

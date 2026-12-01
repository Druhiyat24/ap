<?php
/* ============================================================================
   MOCKUP - BANK RECONCILIATION

   Ini BUKAN menu yang sebenarnya. Halaman ini cuma untuk dilihat dan dikomentari
   dulu; tidak menyentuh menu/berkas lain satu pun, dan tidak menulis apa pun ke
   basis data. Kalau tata letaknya sudah disetujui, isinya dipindah ke
   bank_reconciliation.php yang betulan.

   ANGKANYA NYATA, bukan karangan:
     - Kolom "Balance per Statement" = hasil baca berkas unduhan asli dari
       5 bank (September & Oktober 2026) yang ada di D:\File Project\CSV & Excel.
     - Kolom "Balance per NDS"       = saldo akhir Bank Report di basis data
       PRODUKSI, rumusnya sama persis dengan bankreport.php:
           b_saldoawal_bank.amount
         + SUM(debit - credit) b_reportbank  (akun = rekening, tanggal <= akhir
           bulan, status <> 'Cancel', baris no_doc 'FX/%' dilewati)
   Di menu yang sebenarnya kedua angka itu diambil langsung saat halaman dibuka.
   Di mockup ini sengaja ditanam supaya bisa dibuka di mana saja tanpa bergantung
   folder berkas contoh.
   ============================================================================ */
include '../header.php';
?>
<link rel="stylesheet" href="../css/app-skin-form.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin-form.css'); ?>">
<link rel="stylesheet" href="../css/app-loading.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-loading.css'); ?>">
<link rel="stylesheet" href="../css/app-ftr-list.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-ftr-list.css'); ?>">

<style>
/* ---- Papan ringkasan di atas tabel ----
   auto-fit + minmax: di layar lebar empat kartu sebaris, di tablet jadi dua,
   di HP jadi satu - tanpa media query sama sekali. */
.brk-ring { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; margin-bottom:14px; }
.brk-tile {
  background:#fff; border:1px solid #e6ebf3; border-radius:14px; padding:12px 14px;
  box-shadow:0 6px 18px rgba(15,23,42,.05); display:flex; align-items:center; gap:12px;
}
.brk-tile-ic {
  width:38px; height:38px; border-radius:11px; flex-shrink:0;
  display:inline-flex; align-items:center; justify-content:center; font-size:16px;
}
.brk-tile-ic.is-biru  { background:#eef3fb; color:#1e3a8a; }
.brk-tile-ic.is-hijau { background:#eaf8f1; color:#15724a; }
.brk-tile-ic.is-kuning{ background:#fff6e5; color:#8a5a00; }
.brk-tile-ic.is-merah { background:#fdecec; color:#b3312c; }
.brk-tile-ki { font-size:10.5px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b; }
.brk-tile-nl { font-size:19px; font-weight:800; color:#0f172a; line-height:1.15; font-variant-numeric:tabular-nums; }
.brk-tile-sub{ font-size:11px; color:#94a3b8; }

/* ---- Tabel ----
   tabular-nums supaya digit sejajar antar baris; angka sepanjang ini kalau
   tidak sejajar sangat sulit dibandingkan sekilas. */
.brk-num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
.brk-neg { color:#b3312c; }
.brk-akun { font-weight:700; color:#1e3a8a; white-space:nowrap; }
.brk-bank { white-space:nowrap; }
.brk-file { font-size:11px; color:#64748b; max-width:230px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:block; }
.brk-fmt  { display:inline-block; padding:1px 7px; border-radius:6px; background:#f1f5fb; color:#475569;
            font-size:10px; font-weight:700; letter-spacing:.04em; }

/* Baris rincian yang terbuka saat barisnya diklik. */
.brk-rinci > td { background:#f8fafc !important; padding:0 !important; }
.brk-rinci-isi { padding:12px 16px; }
.brk-rinci-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(165px, 1fr)); gap:10px 18px; }
.brk-rinci-ki { font-size:10px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; }
.brk-rinci-nl { font-size:12.5px; color:#0f172a; font-variant-numeric:tabular-nums; }
.brk-rinci-cat { margin-top:10px; font-size:11.5px; color:#475569; }
.brk-rinci-cat b { color:#1e3a8a; }

.brk-st { display:inline-flex; align-items:center; gap:5px; padding:3px 11px; border-radius:20px;
          font-size:11px; font-weight:700; white-space:nowrap; }
.brk-st.is-selesai { background:#eaf8f1; color:#15724a; }
.brk-st.is-separuh { background:#eef3fb; color:#1d4ed8; }
.brk-st.is-beda    { background:#fdecec; color:#b3312c; }
.brk-st.is-kosong  { background:#f1f5f9; color:#64748b; }

/* Dua langkah penyelesaian (saldo cocok + e-statement ada) digambar sebagai
   dua titik, bukan dua kolom teks: tabelnya sudah padat. */
.brk-step { display:inline-flex; gap:4px; align-items:center; }
.brk-dot  { width:9px; height:9px; border-radius:50%; background:#dbe4f3; display:inline-block; }
.brk-dot.on { background:#22a06b; }

.brk-legend { display:flex; flex-wrap:wrap; gap:14px; align-items:center;
              padding:10px 18px; border-top:1px solid #eef2f7; font-size:11.5px; color:#64748b; }

/* Panel jurnal pinjaman - dibedakan warnanya supaya jelas ini tindakan, bukan
   laporan. */
.brk-loan-head { background:linear-gradient(90deg,#7a2622 0%, #b3312c 60%, #d4524d 100%) !important; }
.brk-loan-note { font-size:11.5px; color:#64748b; margin-top:10px; }

.brk-kosong { padding:34px 18px; text-align:center; color:#94a3b8; }
.brk-kosong i { font-size:30px; display:block; margin-bottom:10px; color:#cbd5e1; }

/* Di bawah lg tabelnya digulir menyamping, bukan dipadatkan: nilai uang tidak
   boleh dipotong (lihat catatan tata letak di menu-docs). */
.brk-scroll { overflow-x:auto; }
.brk-scroll > table { min-width:1080px; }
</style>

<?php
/* --------------------------------------------------------------------------
   DATA MOCKUP
   -------------------------------------------------------------------------- */

// Rekening aktif, apa adanya dari b_masterbank (status = 'Active').
$AKUN = array(
  array('bank'=>'Bank Central Asia',     'kode'=>'BCA', 'no'=>'008-997-1979',    'curr'=>'IDR', 'coa'=>'1.10.01', 'coa_nama'=>'BCA 008-997-1979',           'od'=>'2.20.01', 'od_nama'=>'OVERDRAFT BCA 008-997-1979', 'limit'=>50000000000),
  array('bank'=>'Bank Central Asia',     'kode'=>'BCA', 'no'=>'008-998-1982',    'curr'=>'USD', 'coa'=>'1.10.02', 'coa_nama'=>'BCA 008-998-1982',           'od'=>'2.20.02', 'od_nama'=>'OVERDRAFT BCA 008-998-1982', 'limit'=>500000),
  array('bank'=>'Bank Central Asia',     'kode'=>'BCA', 'no'=>'008-759-5858',    'curr'=>'IDR', 'coa'=>'1.10.41', 'coa_nama'=>'BCA 008-759-5858',           'od'=>null,      'od_nama'=>null,                         'limit'=>0),
  array('bank'=>'Bank Central Asia',     'kode'=>'BCA', 'no'=>'008-751-5757',    'curr'=>'USD', 'coa'=>'1.10.42', 'coa_nama'=>'BCA 008-751-5757',           'od'=>null,      'od_nama'=>null,                         'limit'=>0),
  array('bank'=>'Bank Negara Indonesia', 'kode'=>'BNI', 'no'=>'442-244-2000',    'curr'=>'IDR', 'coa'=>'1.10.11', 'coa_nama'=>'BNI 442-244-2000',           'od'=>null,      'od_nama'=>null,                         'limit'=>0),
  array('bank'=>'Bank CIMB Niaga',       'kode'=>'CMB', 'no'=>'800-17781-4600',  'curr'=>'IDR', 'coa'=>'1.10.21', 'coa_nama'=>'CIMB NIAGA 800-17781-4600',  'od'=>null,      'od_nama'=>null,                         'limit'=>0),
  array('bank'=>'Bank Mandiri',          'kode'=>'MDR', 'no'=>'130-0002077777',  'curr'=>'IDR', 'coa'=>'1.10.31', 'coa_nama'=>'MANDIRI 130-0002077777',     'od'=>null,      'od_nama'=>null,                         'limit'=>0),
  array('bank'=>'Bank Rakyat Indonesia', 'kode'=>'BRI', 'no'=>'013201001623307', 'curr'=>'IDR', 'coa'=>'1.10.51', 'coa_nama'=>'BRI - 013201001623307',      'od'=>null,      'od_nama'=>null,                         'limit'=>0),
);

// Hasil baca berkas unduhan bank. Semua angka ini keluaran pembaca berkas,
// bukan ketikan tangan. 'sumber' = saldo akhirnya diambil dari bagian mana.
$BERKAS = array(
 '20260901' => array(
  '008-997-1979'    => array('nama'=>'MutasiRekening_0089971979_Sep2026.csv',        'format'=>'BCA-CSV',  'awal'=>-47162243011.19, 'akhir'=>-39240527707.98, 'debit'=>40975937044.79, 'kredit'=>48897652348.00, 'baris'=>389, 'dari'=>'2026-09-01', 'sampai'=>'2026-09-30', 'sumber'=>'Label "Saldo Akhir :" di kaki berkas'),
  '008-998-1982'    => array('nama'=>'MutasiRekening_0089981982_Sep2026.csv',        'format'=>'BCA-CSV',  'awal'=>-446429.73,      'akhir'=>-127879.11,      'debit'=>175761.71,      'kredit'=>494312.33,      'baris'=>30,  'dari'=>'2026-09-02', 'sampai'=>'2026-09-30', 'sumber'=>'Label "Saldo Akhir :" di kaki berkas'),
  '008-759-5858'    => array('nama'=>'MutasiRekening_0087595858_Sep2026.csv',        'format'=>'BCA-CSV',  'awal'=>82437688.34,     'akhir'=>1182204921.96,   'debit'=>1569547637.38,  'kredit'=>2669314871.00,  'baris'=>48,  'dari'=>'2026-09-03', 'sampai'=>'2026-09-30', 'sumber'=>'Label "Saldo Akhir :" di kaki berkas'),
  '008-751-5757'    => array('nama'=>'MutasiRekening_0087515757_Sep2026.csv',        'format'=>'BCA-CSV',  'awal'=>11223.78,        'akhir'=>1503.19,         'debit'=>129200.97,      'kredit'=>119480.38,      'baris'=>15,  'dari'=>'2026-09-04', 'sampai'=>'2026-09-18', 'sumber'=>'Label "Saldo Akhir :" di kaki berkas'),
  '442-244-2000'    => array('nama'=>'Account Statement_Download Single_...685.xls', 'format'=>'BNI-XLS',  'awal'=>13180752312.00,  'akhir'=>15165328211.00,  'debit'=>13294127950.00, 'kredit'=>15278703849.00, 'baris'=>15,  'dari'=>'2026-09-01', 'sampai'=>'2026-09-30', 'sumber'=>'Label "Ending Balance :"'),
  '800-17781-4600'  => array('nama'=>'..._Account_Statement_Summary_...303.csv',     'format'=>'CIMB-CSV', 'awal'=>2483536478.61,   'akhir'=>2603379911.23,   'debit'=>2493247483.15,  'kredit'=>2613090915.77,  'baris'=>8,   'dari'=>'2026-09-01', 'sampai'=>'2026-09-30', 'sumber'=>'Kolom Balance baris transaksi TERATAS (urutan berkas terbalik)'),
  '130-0002077777'  => array('nama'=>'Acc_Statement_1300002077777_2026-09.xls',      'format'=>'MDR-XLS',  'awal'=>10443147.40,     'akhir'=>5393147.40,      'debit'=>23519932500.00, 'kredit'=>23514882500.00, 'baris'=>8,   'dari'=>'2026-09-25', 'sampai'=>'2026-09-30', 'sumber'=>'Label "Closing Balance"'),
  '013201001623307' => array('nama'=>'NIRWANA_AG_013201001623307_APPFIN1_...csv',    'format'=>'BRI-CSV',  'awal'=>0.00,            'akhir'=>1000000.00,      'debit'=>0.00,           'kredit'=>1000000.00,     'baris'=>1,   'dari'=>'2026-09-25', 'sampai'=>'2026-09-25', 'sumber'=>'Kolom SALDO_AKHIR_MUTASI baris TERAKHIR'),
 ),
 '20261001' => array(
  '008-997-1979'    => array('nama'=>'MutasiRekening_0089971979_Okt2026.csv',        'format'=>'BCA-CSV',  'awal'=>-39240527707.98, 'akhir'=>-40864962179.57, 'debit'=>33916758923.59, 'kredit'=>32292324452.00, 'baris'=>473, 'dari'=>'2026-10-01', 'sampai'=>'2026-10-30', 'sumber'=>'Label "Saldo Akhir :" di kaki berkas'),
  '008-998-1982'    => array('nama'=>'MutasiRekening_0089981982_Okt2026.csv',        'format'=>'BCA-CSV',  'awal'=>-127879.11,      'akhir'=>-412445.78,      'debit'=>493631.42,      'kredit'=>209064.75,      'baris'=>41,  'dari'=>'2026-10-01', 'sampai'=>'2026-10-31', 'sumber'=>'Label "Saldo Akhir :" di kaki berkas'),
  '008-759-5858'    => array('nama'=>'MutasiRekening_0087595858_Okt2026.csv',        'format'=>'BCA-CSV',  'awal'=>1182204921.96,   'akhir'=>440806770.99,    'debit'=>2734556587.85,  'kredit'=>1993158436.88,  'baris'=>58,  'dari'=>'2026-10-01', 'sampai'=>'2026-10-29', 'sumber'=>'Label "Saldo Akhir :" di kaki berkas'),
  '008-751-5757'    => array('nama'=>'MutasiRekening_0087515757_Okt2026.csv',        'format'=>'BCA-CSV',  'awal'=>1503.19,         'akhir'=>2356.90,         'debit'=>72000.91,       'kredit'=>72854.62,       'baris'=>15,  'dari'=>'2026-10-02', 'sampai'=>'2026-10-06', 'sumber'=>'Label "Saldo Akhir :" di kaki berkas'),
  '442-244-2000'    => array('nama'=>'Account Statement_Download Single_...523.xls', 'format'=>'BNI-XLS',  'awal'=>15165328211.00,  'akhir'=>10781106296.00,  'debit'=>15183822272.00, 'kredit'=>10799600357.00, 'baris'=>10,  'dari'=>'2026-10-01', 'sampai'=>'2026-10-31', 'sumber'=>'Label "Ending Balance :"'),
  '800-17781-4600'  => array('nama'=>'..._Account_Statement_Summary_...245.csv',     'format'=>'CIMB-CSV', 'awal'=>2603379911.23,   'akhir'=>1959417875.01,   'debit'=>2599235940.94,  'kredit'=>1955273904.72,  'baris'=>6,   'dari'=>'2026-10-01', 'sampai'=>'2026-10-31', 'sumber'=>'Kolom Balance baris transaksi TERATAS (urutan berkas terbalik)'),
  '130-0002077777'  => array('nama'=>'Acc_Statement_1300002077777_2026-10.xls',      'format'=>'MDR-XLS',  'awal'=>5393147.40,      'akhir'=>5343147.40,      'debit'=>21116798263.00, 'kredit'=>21116748263.00, 'baris'=>4,   'dari'=>'2026-10-29', 'sampai'=>'2026-10-31', 'sumber'=>'Label "Closing Balance"'),
  '013201001623307' => array('nama'=>'NIRWANA_AG_013201001623307_APPFIN1_...csv',    'format'=>'BRI-CSV',  'awal'=>1000000.00,      'akhir'=>637749500.00,    'debit'=>129721000.00,   'kredit'=>766470500.00,   'baris'=>13,  'dari'=>'2026-10-01', 'sampai'=>'2026-10-30', 'sumber'=>'Kolom SALDO_AKHIR_MUTASI baris TERAKHIR'),
 ),
 '20261101' => array(),   // bulan berjalan - belum ada yang diunggah
);

// Saldo akhir Bank Report NDS (basis data produksi).
$NDS = array(
 '20260901' => array('008-997-1979'=>-39240527707.98, '008-998-1982'=>-127879.11, '008-759-5858'=>1182204921.96, '008-751-5757'=>1503.19,
                     '442-244-2000'=>15165328211.00, '800-17781-4600'=>2603379911.23, '130-0002077777'=>5393147.40, '013201001623307'=>1000000.00),
 '20261001' => array('008-997-1979'=>-40864962179.57, '008-998-1982'=>-412445.78, '008-759-5858'=>440806770.99, '008-751-5757'=>2356.90,
                     '442-244-2000'=>10781106296.00, '800-17781-4600'=>1959417875.01, '130-0002077777'=>5343147.40, '013201001623307'=>637749500.00),
 // November masih berjalan - angkanya saldo sampai hari ini, belum saldo akhir bulan.
 '20261101' => array('008-997-1979'=>-49367219853.02, '008-998-1982'=>-135617.48, '008-759-5858'=>224972422.73, '008-751-5757'=>1844.60,
                     '442-244-2000'=>4086796.00, '800-17781-4600'=>4761175.01, '130-0002077777'=>21122091410.40, '013201001623307'=>2020000.00),
);

// E-statement (PDF) yang sudah diunggah - dari b_estatement.
$PDF = array(
 '20260901' => array('008-997-1979','008-998-1982','008-759-5858','008-751-5757','442-244-2000','800-17781-4600','130-0002077777','013201001623307'),
 '20261001' => array('008-997-1979','008-998-1982','008-759-5858','008-751-5757','442-244-2000','800-17781-4600','130-0002077777','013201001623307'),
 '20261101' => array(),
);

// Kurs HARIAN di tanggal akhir bulan - dipakai mengubah saldo rekening USD
// jadi rupiah untuk jurnal pinjaman. Aturannya sama persis dengan jurnal
// reklas yang selama ini dibuat manual.
$KURS = array('20260901'=>17998, '20261001'=>18128, '20261101'=>18204);

$PERIODE = array('20260901'=>'September 2026', '20261001'=>'October 2026', '20261101'=>'November 2026 (in progress)');
$AKHIR   = array('20260901'=>'30 Sep 2026',    '20261001'=>'31 Oct 2026',  '20261101'=>'25 Nov 2026 (so far)');

$kode = isset($_GET['p']) && isset($PERIODE[$_GET['p']]) ? $_GET['p'] : '20261001';
$bulan_ini = $PERIODE[$kode];
$tgl_akhir = $AKHIR[$kode];
$kurs      = $KURS[$kode];

/* ---- Hitung status tiap rekening ---- */
$baris = array();
$n_cocok = 0; $n_beda = 0; $n_pdf = 0; $n_belum = 0; $pinjaman = array();
foreach ($AKUN as $a) {
    $no = $a['no'];
    $b  = isset($BERKAS[$kode][$no]) ? $BERKAS[$kode][$no] : null;
    $nds = isset($NDS[$kode][$no]) ? $NDS[$kode][$no] : 0;
    $ada_pdf = in_array($no, $PDF[$kode]);

    $selisih = ($b === null) ? null : round($b['akhir'] - $nds, 2);
    $cocok   = ($selisih !== null && abs($selisih) < 0.005);

    if ($b === null)   $n_belum++;
    elseif ($cocok)    $n_cocok++;
    else               $n_beda++;
    if ($ada_pdf) $n_pdf++;

    if ($b === null)        $st = array('is-kosong',  'Awaiting Upload');
    elseif (!$cocok)        $st = array('is-beda',    'Difference');
    elseif (!$ada_pdf)      $st = array('is-separuh', 'Balance Matched');
    else                    $st = array('is-selesai', 'Reconciled');

    // Saldo minus = rekening terpakai melampaui saldonya (cerukan). Hanya
    // rekening yang punya COA overdraft yang bisa dijurnal.
    if ($nds < 0 && $a['od'] !== null) {
        $idr = ($a['curr'] === 'USD') ? round(abs($nds) * $kurs, 2) : abs($nds);
        $pinjaman[] = array('akun'=>$a, 'saldo'=>$nds, 'idr'=>$idr);
    }

    $baris[] = array('a'=>$a, 'b'=>$b, 'nds'=>$nds, 'selisih'=>$selisih,
                     'cocok'=>$cocok, 'pdf'=>$ada_pdf, 'st'=>$st);
}

function brk_uang($v, $desimal = 2)
{
    if ($v === null) return '<span class="text-muted">&ndash;</span>';
    $t = number_format(abs($v), $desimal);
    return ($v < 0) ? '<span class="brk-neg">-' . $t . '</span>' : $t;
}
?>

<!-- MAIN -->
<div class="container-fluid mt-3 p-3">

  <div class="alert alert-warning py-2 px-3 mb-3" style="font-size:12.5px; border-radius:10px;">
    <b>Mockup</b> &mdash; halaman contoh untuk dilihat dulu. Belum tersambung ke basis data,
    belum bisa unggah, dan belum ada di menu. Angkanya nyata (hasil baca berkas bank asli
    September &amp; Oktober 2026 dibanding Bank Report produksi).
  </div>

  <!-- ============================================================ SARINGAN -->
  <div class="ftl-card mb-3">
    <div class="ftl-head">
      <span class="ftl-head-icon"><i class="fa fa-balance-scale" aria-hidden="true"></i></span>
      <div>
        <h1>Bank Reconciliation</h1>
        <span class="ftl-crumb">Bank &rsaquo; Bank Reconciliation</span>
      </div>
    </div>

    <div class="ftl-body">
      <form id="brk-form" method="get" action="mockup_bank_recon.php">
        <div class="form-row">

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label class="form-label"><b>Period</b></label>
            <select class="form-control form-control-sm" name="p" id="brk-periode">
              <?php foreach ($PERIODE as $k => $nama) {
                  echo '<option value="' . $k . '"' . ($k === $kode ? ' selected' : '') . '>' . $nama . '</option>';
              } ?>
            </select>
          </div>

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label class="form-label"><b>Bank</b></label>
            <select class="form-control form-control-sm" id="brk-bank">
              <option value="">All Banks</option>
              <option>Bank Central Asia</option>
              <option>Bank Negara Indonesia</option>
              <option>Bank CIMB Niaga</option>
              <option>Bank Mandiri</option>
              <option>Bank Rakyat Indonesia</option>
            </select>
          </div>

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label class="form-label"><b>Status</b></label>
            <select class="form-control form-control-sm" id="brk-status">
              <option value="">All Status</option>
              <option value="is-selesai">Reconciled</option>
              <option value="is-separuh">Balance Matched</option>
              <option value="is-beda">Difference</option>
              <option value="is-kosong">Awaiting Upload</option>
            </select>
          </div>

          <div class="col-12 col-xl-6 mb-2 ftl-actions">
            <button type="submit" class="app-btn app-btn-primary app-btn-ctl app-btn-sm">
              <i class="fa fa-search" aria-hidden="true"></i> Search
            </button>
            <button type="button" class="app-btn app-btn-dark app-btn-ctl app-btn-sm" id="brk-upload-all">
              <i class="fa fa-cloud-upload" aria-hidden="true"></i> Upload Files
            </button>
            <button type="button" class="app-btn app-btn-excel app-btn-ctl app-btn-sm">
              <i class="fa fa-file-excel-o" aria-hidden="true"></i> Excel
            </button>
          </div>

        </div>
      </form>
    </div>
  </div>

  <!-- ============================================================ RINGKASAN -->
  <div class="brk-ring">
    <div class="brk-tile">
      <span class="brk-tile-ic is-biru"><i class="fa fa-university" aria-hidden="true"></i></span>
      <div>
        <div class="brk-tile-ki">Bank Accounts</div>
        <div class="brk-tile-nl"><?php echo count($AKUN); ?></div>
        <div class="brk-tile-sub"><?php echo $bulan_ini; ?></div>
      </div>
    </div>
    <div class="brk-tile">
      <span class="brk-tile-ic is-hijau"><i class="fa fa-check" aria-hidden="true"></i></span>
      <div>
        <div class="brk-tile-ki">Balance Matched</div>
        <div class="brk-tile-nl"><?php echo $n_cocok; ?> <span style="font-size:13px;color:#94a3b8;">/ <?php echo count($AKUN); ?></span></div>
        <div class="brk-tile-sub">Statement = NDS Bank Report</div>
      </div>
    </div>
    <div class="brk-tile">
      <span class="brk-tile-ic <?php echo $n_pdf === count($AKUN) ? 'is-hijau' : 'is-kuning'; ?>"><i class="fa fa-file-pdf-o" aria-hidden="true"></i></span>
      <div>
        <div class="brk-tile-ki">E-Statement</div>
        <div class="brk-tile-nl"><?php echo $n_pdf; ?> <span style="font-size:13px;color:#94a3b8;">/ <?php echo count($AKUN); ?></span></div>
        <div class="brk-tile-sub">PDF received from bank</div>
      </div>
    </div>
    <div class="brk-tile">
      <span class="brk-tile-ic <?php echo count($pinjaman) ? 'is-merah' : 'is-biru'; ?>"><i class="fa fa-exchange" aria-hidden="true"></i></span>
      <div>
        <div class="brk-tile-ki">Loan Reclass</div>
        <div class="brk-tile-nl"><?php echo count($pinjaman); ?></div>
        <div class="brk-tile-sub">Accounts with negative balance</div>
      </div>
    </div>
  </div>

  <!-- ================================================================ TABEL -->
  <div class="ftl-card mb-3">
    <div class="ftl-head">
      <span class="ftl-head-icon"><i class="fa fa-list-alt" aria-hidden="true"></i></span>
      <div>
        <h1>Reconciliation &mdash; <?php echo $bulan_ini; ?></h1>
        <span class="ftl-crumb">Closing balance as of <?php echo $tgl_akhir; ?></span>
      </div>
    </div>

    <?php if ($n_belum === count($AKUN)) { ?>
      <div class="brk-kosong">
        <i class="fa fa-cloud-upload" aria-hidden="true"></i>
        Belum ada berkas mutasi yang diunggah untuk <?php echo $bulan_ini; ?>.<br>
        <span style="font-size:12px;">Unggah berkas unduhan dari masing-masing bank untuk memulai rekonsiliasi.</span>
        <div class="mt-3">
          <button type="button" class="app-btn app-btn-primary app-btn-sm" id="brk-upload-kosong">
            <i class="fa fa-cloud-upload" aria-hidden="true"></i> Upload Statement Files
          </button>
        </div>
      </div>
    <?php } else { ?>

    <div class="ftl-body brk-scroll">
      <table class="table ftl-tbl" id="brk-tbl" style="width:100%;">
        <thead>
          <tr>
            <th style="width:30px;"></th>
            <th>Bank</th>
            <th>Account</th>
            <th style="text-align:center;">Cur</th>
            <th>Statement File</th>
            <th class="brk-num">Balance per Statement</th>
            <th class="brk-num">Balance per NDS</th>
            <th class="brk-num">Difference</th>
            <th style="text-align:center;">Steps</th>
            <th style="text-align:center;">Status</th>
            <th style="text-align:center;">Action</th>
          </tr>
        </thead>
        <tbody>
        <?php $i = 0; foreach ($baris as $r) { $i++; $a = $r['a']; $b = $r['b']; ?>
          <tr class="brk-row" data-i="<?php echo $i; ?>" data-bank="<?php echo htmlspecialchars($a['bank']); ?>" data-st="<?php echo $r['st'][0]; ?>">
            <td style="text-align:center;"><i class="fa fa-chevron-right brk-kar" aria-hidden="true" style="color:#94a3b8; font-size:10px;"></i></td>
            <td class="brk-bank"><?php echo htmlspecialchars($a['bank']); ?></td>
            <td class="brk-akun"><?php echo $a['no']; ?></td>
            <td style="text-align:center;"><?php echo $a['curr']; ?></td>
            <td>
              <?php if ($b) { ?>
                <span class="brk-fmt"><?php echo $b['format']; ?></span>
                <span class="brk-file" title="<?php echo htmlspecialchars($b['nama']); ?>"><?php echo htmlspecialchars($b['nama']); ?></span>
              <?php } else { ?>
                <span class="text-muted" style="font-size:11.5px;">not uploaded</span>
              <?php } ?>
            </td>
            <td class="brk-num"><?php echo $b ? brk_uang($b['akhir']) : brk_uang(null); ?></td>
            <td class="brk-num"><?php echo brk_uang($r['nds']); ?></td>
            <td class="brk-num">
              <?php if ($r['selisih'] === null) { echo brk_uang(null); }
                    elseif ($r['cocok']) { echo '<span style="color:#15724a;font-weight:700;">0.00</span>'; }
                    else { echo '<b>' . brk_uang($r['selisih']) . '</b>'; } ?>
            </td>
            <td style="text-align:center;">
              <span class="brk-step" title="1: saldo cocok &nbsp; 2: e-statement sudah ada">
                <span class="brk-dot <?php echo $r['cocok'] ? 'on' : ''; ?>"></span>
                <span class="brk-dot <?php echo $r['pdf'] ? 'on' : ''; ?>"></span>
              </span>
            </td>
            <td style="text-align:center;"><span class="brk-st <?php echo $r['st'][0]; ?>"><?php echo $r['st'][1]; ?></span></td>
            <td class="ftl-act-cell">
              <div class="ftl-act">
                <?php if ($b) { ?>
                  <button type="button" class="ftl-mini is-info brk-lihat"><i class="fa fa-eye"></i> View</button>
                <?php } else { ?>
                  <button type="button" class="ftl-mini is-approve brk-unggah"><i class="fa fa-upload"></i> Upload</button>
                <?php } ?>
                <?php if ($r['pdf']) { ?>
                  <button type="button" class="ftl-mini is-pdf"><i class="fa fa-file-pdf-o"></i> Pdf</button>
                <?php } else { ?>
                  <button type="button" class="ftl-mini is-edit brk-unggah"><i class="fa fa-upload"></i> Pdf</button>
                <?php } ?>
              </div>
            </td>
          </tr>

          <!-- rincian, tertutup; terbuka kalau barisnya diklik -->
          <tr class="brk-rinci" data-i="<?php echo $i; ?>" style="display:none;">
            <td colspan="11">
              <div class="brk-rinci-isi">
                <?php if ($b) { ?>
                <div class="brk-rinci-grid">
                  <div><div class="brk-rinci-ki">Opening Balance</div><div class="brk-rinci-nl"><?php echo brk_uang($b['awal']); ?></div></div>
                  <div><div class="brk-rinci-ki">Total Debit</div><div class="brk-rinci-nl"><?php echo brk_uang($b['debit']); ?></div></div>
                  <div><div class="brk-rinci-ki">Total Credit</div><div class="brk-rinci-nl"><?php echo brk_uang($b['kredit']); ?></div></div>
                  <div><div class="brk-rinci-ki">Closing Balance</div><div class="brk-rinci-nl"><b><?php echo brk_uang($b['akhir']); ?></b></div></div>
                  <div><div class="brk-rinci-ki">Rows Read</div><div class="brk-rinci-nl"><?php echo $b['baris']; ?></div></div>
                  <div><div class="brk-rinci-ki">File Period</div><div class="brk-rinci-nl"><?php echo $b['dari']; ?> &rarr; <?php echo $b['sampai']; ?></div></div>
                  <div><div class="brk-rinci-ki">Bank COA</div><div class="brk-rinci-nl"><?php echo $a['coa'] . ' &middot; ' . htmlspecialchars($a['coa_nama']); ?></div></div>
                  <div><div class="brk-rinci-ki">Check</div><div class="brk-rinci-nl">
                      <?php echo brk_uang($b['awal']) . ' + ' . brk_uang($b['kredit']) . ' &minus; ' . brk_uang($b['debit']) . ' = <b>' . brk_uang($b['akhir']) . '</b>'; ?>
                  </div></div>
                </div>
                <div class="brk-rinci-cat">
                  <i class="fa fa-info-circle" aria-hidden="true"></i>
                  Saldo akhir dibaca dari: <b><?php echo htmlspecialchars($b['sumber']); ?></b>
                </div>
                <?php } else { ?>
                  <div class="text-muted" style="font-size:12px;">Berkas mutasi belum diunggah untuk rekening ini.</div>
                <?php } ?>
              </div>
            </td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
    </div>

    <div class="brk-legend">
      <span><b>Steps</b></span>
      <span><span class="brk-dot on"></span> <span class="brk-dot"></span> &nbsp;1 of 2 &mdash; saldo cocok, e-statement belum ada</span>
      <span><span class="brk-dot on"></span> <span class="brk-dot on"></span> &nbsp;2 of 2 &mdash; rekonsiliasi selesai</span>
      <span class="ml-auto"><i class="fa fa-hand-pointer-o" aria-hidden="true"></i> klik baris untuk rincian</span>
    </div>
    <?php } ?>
  </div>

  <!-- ====================================================== JURNAL PINJAMAN -->
  <?php if (count($pinjaman)) { ?>
  <div class="ftl-card">
    <div class="ftl-head brk-loan-head">
      <span class="ftl-head-icon"><i class="fa fa-exchange" aria-hidden="true"></i></span>
      <div>
        <h1>Bank Loan Reclassification</h1>
        <span class="ftl-crumb">Accounts with a negative closing balance at <?php echo $tgl_akhir; ?></span>
      </div>
    </div>

    <div class="ftl-body brk-scroll">
      <table class="table ftl-tbl" style="width:100%; min-width:900px;">
        <thead>
          <tr>
            <th>Account</th>
            <th style="text-align:center;">Cur</th>
            <th class="brk-num">Closing Balance</th>
            <th class="brk-num">Rate</th>
            <th class="brk-num">Amount (IDR)</th>
            <th>Debit</th>
            <th>Credit</th>
            <th class="brk-num">Facility Used</th>
          </tr>
        </thead>
        <tbody>
        <?php $total_pinjaman = 0; foreach ($pinjaman as $p) { $total_pinjaman += $p['idr'];
              $pakai = $p['akun']['limit'] > 0 ? (abs($p['saldo']) / $p['akun']['limit'] * 100) : null; ?>
          <tr style="cursor:default;">
            <td class="brk-akun"><?php echo $p['akun']['no']; ?><br>
                <span style="font-weight:400;color:#94a3b8;font-size:11px;"><?php echo htmlspecialchars($p['akun']['bank']); ?></span></td>
            <td style="text-align:center;"><?php echo $p['akun']['curr']; ?></td>
            <td class="brk-num"><?php echo brk_uang($p['saldo']); ?></td>
            <td class="brk-num"><?php echo $p['akun']['curr'] === 'USD' ? number_format($kurs) : '<span class="text-muted">&ndash;</span>'; ?></td>
            <td class="brk-num"><b><?php echo number_format($p['idr'], 2); ?></b></td>
            <td style="font-size:11.5px;"><b><?php echo $p['akun']['coa']; ?></b><br>
                <span style="color:#64748b;"><?php echo htmlspecialchars($p['akun']['coa_nama']); ?></span></td>
            <td style="font-size:11.5px;"><b><?php echo $p['akun']['od']; ?></b><br>
                <span style="color:#64748b;"><?php echo htmlspecialchars($p['akun']['od_nama']); ?></span></td>
            <td class="brk-num">
              <?php if ($pakai === null) { echo '<span class="text-muted">&ndash;</span>'; }
                    else { echo '<b>' . number_format($pakai, 1) . '%</b><br><span style="color:#94a3b8;font-size:11px;">of ' . number_format($p['akun']['limit']) . ' ' . $p['akun']['curr'] . '</span>'; } ?>
            </td>
          </tr>
        <?php } ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="4" style="text-align:right; background:#f8fafc; color:#1e3a8a;">Total</th>
            <th class="brk-num" style="background:#f8fafc; color:#1e3a8a;"><?php echo number_format($total_pinjaman, 2); ?></th>
            <th colspan="3" style="background:#f8fafc;"></th>
          </tr>
        </tfoot>
      </table>

      <div class="d-flex flex-wrap align-items-center" style="gap:10px; margin-top:12px;">
        <button type="button" class="app-btn app-btn-danger app-btn-sm" id="brk-jurnal">
          <i class="fa fa-magic" aria-hidden="true"></i> Generate Loan Journal
        </button>
        <button type="button" class="app-btn app-btn-light app-btn-sm" id="brk-pratinjau">
          <i class="fa fa-eye" aria-hidden="true"></i> Preview Journal
        </button>
        <span class="brk-loan-note" style="margin-top:0;">
          Membuat 2 jurnal: reklas per <?php echo $tgl_akhir; ?> dan jurnal baliknya per tanggal 1 bulan berikutnya.
        </span>
      </div>

      <div class="brk-loan-note">
        <i class="fa fa-info-circle" aria-hidden="true"></i>
        Rekening USD dinilai dengan kurs HARIAN tanggal akhir bulan &mdash; aturan yang sama dengan
        jurnal reklas yang selama ini dibuat manual (GM/NAG/1026/00054 &amp; GM/NAG/1126/00007).
      </div>
    </div>
  </div>
  <?php } ?>

</div><!-- /container -->

<!-- ============================================================ MODAL JURNAL -->
<div class="modal fade" id="brk-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border:0; border-radius:14px; overflow:hidden;">
      <div class="ftl-head brk-loan-head">
        <span class="ftl-head-icon"><i class="fa fa-file-text-o" aria-hidden="true"></i></span>
        <div>
          <h1>Journal Preview</h1>
          <span class="ftl-crumb">Bank Loan Reclassification &mdash; <?php echo $bulan_ini; ?></span>
        </div>
        <button type="button" class="close ml-auto" data-dismiss="modal" style="color:#fff; opacity:.85;">&times;</button>
      </div>
      <div class="modal-body" style="background:#fafbfe;">

        <?php
        $blok = array(
          array('judul'=>'Reclass &mdash; ' . $tgl_akhir, 'balik'=>false),
          array('judul'=>'Reversal &mdash; 1st of next month', 'balik'=>true),
        );
        foreach ($blok as $bl) { ?>
          <div class="mb-3">
            <div style="font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#64748b;margin-bottom:6px;">
              <?php echo $bl['judul']; ?>
            </div>
            <table class="table ftl-tbl" style="width:100%;">
              <thead><tr><th>COA</th><th>Account Name</th><th class="brk-num">Debit</th><th class="brk-num">Credit</th></tr></thead>
              <tbody>
              <?php $td = 0; $tk = 0;
                    foreach ($pinjaman as $p) {
                        $pasang = array(
                          array($p['akun']['coa'], $p['akun']['coa_nama'], !$bl['balik']),
                          array($p['akun']['od'],  $p['akun']['od_nama'],  $bl['balik']),
                        );
                        foreach ($pasang as $g) {
                            $debit = $g[2];
                            if ($debit) $td += $p['idr']; else $tk += $p['idr']; ?>
                  <tr style="cursor:default;">
                    <td class="brk-akun"><?php echo $g[0]; ?></td>
                    <td><?php echo htmlspecialchars($g[1]); ?></td>
                    <td class="brk-num"><?php echo $debit ? number_format($p['idr'], 2) : ''; ?></td>
                    <td class="brk-num"><?php echo $debit ? '' : number_format($p['idr'], 2); ?></td>
                  </tr>
              <?php     }
                    } ?>
              </tbody>
              <tfoot><tr>
                <th colspan="2" style="text-align:right;background:#f8fafc;color:#1e3a8a;">Total</th>
                <th class="brk-num" style="background:#f8fafc;color:#1e3a8a;"><?php echo number_format($td, 2); ?></th>
                <th class="brk-num" style="background:#f8fafc;color:#1e3a8a;"><?php echo number_format($tk, 2); ?></th>
              </tr></tfoot>
            </table>
          </div>
        <?php } ?>

      </div>
      <div class="modal-footer" style="border-top:1px solid #eef2f7;">
        <button type="button" class="app-btn app-btn-light app-btn-sm" data-dismiss="modal">Close</button>
        <button type="button" class="app-btn app-btn-danger app-btn-sm" id="brk-posting">
          <i class="fa fa-check" aria-hidden="true"></i> Post Journal
        </button>
      </div>
    </div>
  </div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/sweetalert2@11.js"></script>

<script>
$(function () {

    // Pindah periode langsung kirim - tidak perlu menekan Search dua kali.
    $('#brk-periode').on('change', function () { $('#brk-form').submit(); });

    // Saringan Bank & Status: kerjanya di sisi layar saja, barisnya cuma 8.
    function brkSaring() {
        var bank = $('#brk-bank').val(), st = $('#brk-status').val();
        $('.brk-row').each(function () {
            var tampil = (!bank || $(this).data('bank') === bank) &&
                         (!st   || $(this).data('st')   === st);
            $(this).toggle(tampil);
            if (!tampil) { $('.brk-rinci[data-i="' + $(this).data('i') + '"]').hide(); }
        });
    }
    $('#brk-bank, #brk-status').on('change', brkSaring);

    // Klik baris = buka/tutup rincian. Tombol di kolom Action dikecualikan,
    // kalau tidak menekan tombol ikut membuka rinciannya.
    $('.brk-row').on('click', function (e) {
        if ($(e.target).closest('.ftl-act').length) { return; }
        var i = $(this).data('i');
        var r = $('.brk-rinci[data-i="' + i + '"]');
        r.toggle();
        $(this).find('.brk-kar').toggleClass('fa-chevron-right fa-chevron-down');
    });

    $('#brk-pratinjau').on('click', function () { $('#brk-modal').modal('show'); });

    function brkContoh(judul, isi) {
        Swal.fire({ icon: 'info', title: judul, html: isi, confirmButtonText: 'OK',
                    confirmButtonColor: '#1d4ed8' });
    }

    $('#brk-upload-all, #brk-upload-kosong, .brk-unggah').on('click', function (e) {
        e.stopPropagation();
        brkContoh('Upload Files',
            'Di menu yang sebenarnya tombol ini membuka jendela unggah:<br><br>' +
            '<b>Statement</b> &mdash; CSV / XLS unduhan dari internet banking<br>' +
            '<b>E-Statement</b> &mdash; PDF rekening koran dari bank<br><br>' +
            '<span style="font-size:12px;color:#64748b;">Berkasnya langsung dibaca, nomor rekening &amp; periodenya dicocokkan sendiri.</span>');
    });

    $('.brk-lihat').on('click', function (e) {
        e.stopPropagation();
        brkContoh('View Statement', 'Membuka rincian transaksi hasil baca berkasnya, baris per baris.');
    });

    $('#brk-jurnal, #brk-posting').on('click', function () {
        $('#brk-modal').modal('hide');
        brkContoh('Generate Loan Journal',
            'Di menu yang sebenarnya tombol ini membuat 2 jurnal GM:<br><br>' +
            '<b><?php echo $tgl_akhir; ?></b> &mdash; reklas saldo minus ke akun overdraft<br>' +
            '<b>tanggal 1 bulan berikutnya</b> &mdash; jurnal baliknya');
    });

});
</script>

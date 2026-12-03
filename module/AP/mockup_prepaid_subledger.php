<?php include '../header.php' ?>
<?php
/* ============================================================================
   MOCKUP - SUB LEDGER PREPAID EXPENSE (3 pilihan tata letak)

   Ini BUKAN menu yang sebenarnya. Cuma untuk dilihat & dipilih dulu; tidak
   mengubah berkas lain dan tidak menulis apa pun ke basis data.

   Angkanya NYATA: dibaca lewat psl_baris() - fungsi yang sama dgn menu Sub
   Ledger asli (prepaid_subledger.php), jadi yang berbeda cuma tampilannya.

     A  Tabel lengkap dirapikan  - semua kolom tetap, Currency cukup sekali,
                                   Ending Balance menempel di kanan.
     B  Tabel ringkas            - satu kolom per grup (IDR + mata uang asli),
                                   tambah Period & Description.
     C  Per Prepaid COA          - seperti B, dikelompokkan per COA + subtotal.

   Total OCY dijumlah PER MATA UANG. Di menu asli total OCY menjumlah IDR dan
   USD jadi satu angka (18.299.000 + 1.000 = 18.300.000) - angka itu tidak
   punya arti.
   ============================================================================ */
require_once __DIR__ . '/prepaid_subledger_lib.php';

$siap = ppd_tabel_ada($conn1);

// Saringan lewat GET supaya pilihan A/B/C (di #hash) ikut terbawa.
$fCoa   = trim($_GET['coa'] ?? '');
$fStart = !empty($_GET['start_date']) ? ppd_tgl_in($_GET['start_date']) : date('Y-m-01');
$fEnd   = !empty($_GET['end_date'])   ? ppd_tgl_in($_GET['end_date'])   : date('Y-m-t');
if (!$fStart) { $fStart = date('Y-m-01'); }
if (!$fEnd)   { $fEnd   = date('Y-m-t'); }

$COA  = $siap ? ppd_coa_prepaid($conn1) : array();
$rows = $siap ? psl_baris($conn1, $fStart, $fEnd, array('coa' => $fCoa)) : array();

$GRUP = array('beg' => 'Beginning Balance', 'add' => 'Addition', 'amo' => 'Amortization',
              'adj' => 'Adjustment', 'end' => 'Ending Balance');

function mk_h($t)   { return htmlspecialchars((string) $t, ENT_QUOTES); }
function mk_nf($v)  { return number_format((float) $v, 2); }
function mk_tgl($d) { return $d ? date('d M Y', strtotime($d)) : '-'; }

// Wadah total kosong: IDR per grup + OCY per mata uang per grup.
function mk_total_baru()
{
    return array('n' => 0, 'idr' => array('beg' => 0, 'add' => 0, 'amo' => 0, 'adj' => 0, 'end' => 0), 'ocy' => array());
}
function mk_tambah(&$t, $r)
{
    $t['n']++;
    foreach ($t['idr'] as $k => $v) {
        $t['idr'][$k] = round($v + (float) $r[$k . '_idr'], 2);
        if (!isset($t['ocy'][$r['curr']])) { $t['ocy'][$r['curr']] = array('beg' => 0, 'add' => 0, 'amo' => 0, 'adj' => 0, 'end' => 0); }
        $t['ocy'][$r['curr']][$k] = round($t['ocy'][$r['curr']][$k] + (float) $r[$k . '_ocy'], 2);
    }
}

// Total keseluruhan + per COA (utk pilihan C)
$TOT = mk_total_baru();
$PER_COA = array();
foreach ($rows as $r) {
    mk_tambah($TOT, $r);
    if (!isset($PER_COA[$r['no_coa']])) { $PER_COA[$r['no_coa']] = array('nama' => $r['coa_nama'], 'rows' => array(), 'tot' => mk_total_baru()); }
    $PER_COA[$r['no_coa']]['rows'][] = $r;
    mk_tambah($PER_COA[$r['no_coa']]['tot'], $r);
}

// Sel "Bank Out No": saldo awal & adjustment tanpa induk diberi tanda, bukan disembunyikan.
function mk_sel_doc($r, $dgnReg)
{
    if (!empty($r['saldo_awal'])) {
        $p = explode(' · ', $r['no_bankout']);
        return '<span class="mk-doc">' . mk_h($p[0]) . '</span> <span class="mk-tag mk-tag-amber">NOT REGISTERED</span>';
    }
    if (!empty($r['yatim'])) {
        return '<span class="mk-doc mk-merah">Unlinked adjustment</span>';
    }
    $s = '<span class="mk-doc">' . mk_h($r['no_bankout']) . '</span>';
    if ($dgnReg && $r['no_reg'] !== '') { $s .= '<div class="mk-sub">' . mk_h($r['no_reg']) . '</div>'; }
    return $s;
}

// Sel uang pilihan B/C: IDR tebal; nilai mata uang asli di bawahnya kalau bukan IDR.
function mk_sel_uang($r, $k)
{
    $s = '<div class="mk-idr' . ((float) $r[$k . '_idr'] < 0 ? ' mk-merah' : '') . '">' . mk_nf($r[$k . '_idr']) . '</div>';
    if ($r['curr'] !== 'IDR') { $s .= '<div class="mk-ocy">' . mk_h($r['curr']) . ' ' . mk_nf($r[$k . '_ocy']) . '</div>'; }
    if ($k === 'adj' && $r['adj_doc'] !== '') {
        $s .= '<div class="mk-sub">' . mk_h($r['adj_doc']) . ' &middot; ' . mk_tgl($r['adj_date']) . '</div>';
    }
    return $s;
}

// Sel total pilihan B/C: IDR + baris OCY utk tiap mata uang bukan IDR.
function mk_sel_total($t, $k)
{
    $s = '<div class="mk-idr">' . mk_nf($t['idr'][$k]) . '</div>';
    foreach ($t['ocy'] as $c => $v) {
        if ($c !== 'IDR') { $s .= '<div class="mk-ocy">' . mk_h($c) . ' ' . mk_nf($v[$k]) . '</div>'; }
    }
    return $s;
}

function mk_sel_periode($r)
{
    if (!$r['start_date']) { return '-'; }
    return mk_tgl($r['start_date']) . ' &ndash; ' . mk_tgl($r['end_date']) . '<div class="mk-sub">' . (int) $r['days'] . ' days</div>';
}

function mk_kelas_baris($r)
{
    if (!empty($r['saldo_awal'])) { return 'mk-row-sa'; }
    if (!empty($r['yatim']))      { return 'mk-row-yatim'; }
    return '';
}
?>

<link rel="stylesheet" href="../css/app-skin.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin.css'); ?>">
<link rel="stylesheet" href="../css/app-skin-form.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin-form.css'); ?>">
<style>
/* ---------- umum ---------- */
.mk-badge-mockup{ background:#fff3cd; color:#8a5a00; border-radius:6px; padding:2px 8px; font-size:11px; font-weight:800; letter-spacing:.06em; margin-left:10px; }
.mk-doc{ font-weight:700; color:#1e3a8a; white-space:nowrap; }
.mk-sub{ font-size:11px; color:#94a3b8; white-space:nowrap; }
.mk-idr{ font-weight:700; color:#0f172a; white-space:nowrap; font-variant-numeric:tabular-nums; }
.mk-ocy{ font-size:11px; color:#64748b; white-space:nowrap; font-variant-numeric:tabular-nums; }
.mk-merah{ color:#b3312c !important; }
.mk-tag{ display:inline-block; padding:1px 7px; border-radius:6px; font-size:10px; font-weight:800; letter-spacing:.04em; }
.mk-tag-amber{ background:#fef3c7; color:#92400e; }
.mk-row-sa > td{ background:#fffbeb !important; }
.mk-num{ text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
.mk-curr{ color:#64748b; font-weight:600; font-size:11.5px; text-align:center; }
.mk-kosong{ padding:40px; text-align:center; color:#94a3b8; }

/* ---------- pemilih A / B / C (bukan <button>: app-tema.css memaksa tinggi tombol) ---------- */
.mk-pilih{ display:flex; flex-wrap:wrap; gap:8px; margin-bottom:6px; }
.mk-tab{ display:inline-flex; align-items:center; gap:8px; padding:7px 14px; border-radius:10px; border:1px solid #d9e1ee;
         background:#fff; color:#1e3a8a; font-weight:700; font-size:12.5px; text-decoration:none !important; cursor:pointer; }
.mk-tab b{ display:inline-flex; width:22px; height:22px; border-radius:6px; background:#eef2f9; align-items:center; justify-content:center; }
.mk-tab:hover{ background:#f5f8ff; }
.mk-tab.is-on{ background:#1e3a8a; color:#fff; border-color:#1e3a8a; }
.mk-tab.is-on b{ background:rgba(255,255,255,.18); }
.mk-ket{ font-size:12px; color:#64748b; margin:6px 0 14px; }
.mk-opsi{ display:none; }
.mk-opsi.is-on{ display:block; }
.mk-gulir{ overflow-x:auto; }

/* ---------- kepala tabel: garis warna per grup (lebih spesifik dari aturan !important tema) ---------- */
.mk-tbl{ font-size:12px; border-collapse:separate; border-spacing:0; width:100%; margin:0; }
.mk-tbl thead th{ text-align:center; vertical-align:middle; }
.mk-tbl tbody td{ border-bottom:1px solid #e8edf5; vertical-align:top; padding:8px 10px; }
.mk-tbl th.g-beg{ border-bottom:3px solid #94a3b8 !important; }
.mk-tbl th.g-add{ border-bottom:3px solid #22c07f !important; }
.mk-tbl th.g-amo{ border-bottom:3px solid #f4635f !important; }
.mk-tbl th.g-adj{ border-bottom:3px solid #f0a413 !important; }
.mk-tbl th.g-end{ border-bottom:3px solid #38bdf8 !important; }
.mk-tbl tfoot th, .mk-tbl tfoot td{ background:#eef2f7 !important; border-top:2px solid #1e3a8a !important; vertical-align:top; padding:9px 10px; }
.mk-tbl tfoot .mk-sublabel{ font-weight:600; color:#64748b; font-size:11px; }

/* ---------- A: tabel lengkap, kolom kiri beku + Ending menempel kanan ---------- */
#mkA{ min-width:1500px; }
#mkA tbody td{ vertical-align:middle; white-space:nowrap; }
#mkA thead tr:last-child th{ font-size:10px; text-transform:uppercase; letter-spacing:.06em; }
#mkA .ab-idr{ font-weight:700; color:#0f172a; }
#mkA .ab-end{ background:#f3f8ff; }
#mkA tbody tr:hover td{ background:#f5f8ff; }
#mkA .fz, #mkA .pr{ position:sticky; z-index:2; background:#fff; }
#mkA thead .fz, #mkA thead .pr{ z-index:3; background:#eef2f9 !important; }
#mkA tfoot .fz, #mkA tfoot .pr{ background:#e2e8f0 !important; }
#mkA tbody .pr{ background:#f3f8ff; }
#mkA .fz-ujung{ box-shadow:4px 0 8px -5px rgba(15,23,42,.35); }
#mkA .pr-ujung{ box-shadow:-4px 0 8px -5px rgba(15,23,42,.35); }
#mkA.hanya-1 .fz:not(.fz1){ position:static; box-shadow:none; }
#mkA.hanya-1 .fz1{ box-shadow:4px 0 8px -5px rgba(15,23,42,.35); }
#mkA tfoot td.ab-sep, #mkA tfoot th.ab-sep{ border-top:1px dashed #cbd5e1 !important; }

/* ---------- B & C: tabel ringkas ---------- */
.mk-ringkas td.mk-num{ min-width:118px; }
.mk-ringkas td.mk-ket-isi{ min-width:190px; max-width:320px; white-space:normal; color:#475569; }
.mk-ringkas td.mk-coa{ min-width:150px; white-space:normal; }
.mk-ringkas td.mk-per{ white-space:nowrap; }
.mk-ringkas tbody tr:hover td{ background:#f5f8ff; }
/* C: baris judul COA & subtotal */
.mk-grp-judul td{ background:#eef2f9 !important; color:#1e3a8a; font-weight:800; font-size:12.5px; border-top:2px solid #c9d5ea; }
.mk-grp-judul .mk-sub{ font-weight:600; display:inline; margin-left:8px; }
.mk-grp-sub td{ background:#f8fafc !important; border-bottom:2px solid #d9e1ee !important; }
.mk-grp-sub .mk-lbl{ font-weight:700; color:#475569; }

/* B & C di tablet tegak / HP: tiap baris jadi kartu, label diambil dari data-label */
@media (max-width: 991.98px){
  .mk-ringkas thead{ display:none; }
  .mk-ringkas, .mk-ringkas tbody, .mk-ringkas tfoot, .mk-ringkas tr, .mk-ringkas td, .mk-ringkas th{ display:block; width:100%; }
  .mk-ringkas tr{ border:1px solid #d9e1ee; border-radius:12px; margin-bottom:10px; padding:8px 12px; background:#fff; }
  .mk-ringkas td, .mk-ringkas tfoot th, .mk-ringkas tfoot td{ display:flex; justify-content:space-between; align-items:flex-start; gap:14px;
                    border:0 !important; padding:4px 0 !important; text-align:right; min-width:0 !important; max-width:none !important; }
  .mk-ringkas td::before, .mk-ringkas tfoot th::before, .mk-ringkas tfoot td::before{ content:attr(data-label); font-size:10.5px; font-weight:700;
                    text-transform:uppercase; letter-spacing:.04em; color:#64748b; text-align:left; flex-shrink:0; }
  .mk-ringkas td > div, .mk-ringkas td > span{ text-align:right; }
  .mk-ringkas td:empty, .mk-ringkas tfoot th:empty, .mk-ringkas tfoot td:empty{ display:none; }
  .mk-ringkas tfoot tr{ background:#eef2f7; border-color:#1e3a8a; }
  .mk-grp-judul{ border:0 !important; background:transparent !important; padding:4px 2px !important; }
  .mk-grp-judul td{ display:block !important; background:transparent !important; border:0 !important; }
  .mk-grp-judul td::before{ display:none; }
  .mk-grp-sub{ background:#f8fafc !important; }
  .mk-ringkas .mk-lbl-sel::before{ display:none; }
}
</style>

<div class="container-fluid mt-3 p-3">

  <?php if (!$siap) { ?>
    <div class="alert alert-warning"><b>Not ready.</b> Table <code>ap_prepaid_reg_h</code> does not exist yet.</div>
  <?php } else { ?>

  <!-- ===== Kartu saringan (sama dgn menu asli) ===== -->
  <div class="card app-card border-0 app-anim">
    <div class="card-header app-card-header d-flex align-items-center justify-content-between">
      <h5 class="mb-0"><i class="fa fa-book" aria-hidden="true"></i> SUB LEDGER &mdash; PREPAID EXPENSE <span class="mk-badge-mockup">MOCKUP</span></h5>
    </div>
    <div class="card-body p-3">
      <form id="form-filter" method="get" action="mockup_prepaid_subledger.php">
        <div class="row">
          <div class="col-12 col-md-4">
            <label class="app-flabel">Prepaid COA</label>
            <select class="form-control form-control-sm" name="coa">
              <option value="">ALL</option>
              <?php foreach ($COA as $k => $v) {
                  echo '<option value="' . mk_h($k) . '"' . ($k === $fCoa ? ' selected' : '') . '>' . mk_h($k . ' - ' . $v) . '</option>';
              } ?>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label class="app-flabel">From</label>
            <input type="text" class="form-control form-control-sm tanggal" name="start_date" value="<?php echo date('d M Y', strtotime($fStart)); ?>" autocomplete="off">
          </div>
          <div class="col-6 col-md-2">
            <label class="app-flabel">To</label>
            <input type="text" class="form-control form-control-sm tanggal" name="end_date" value="<?php echo date('d M Y', strtotime($fEnd)); ?>" autocomplete="off">
          </div>
          <div class="col-12 col-md-4 d-flex align-items-end mt-2 mt-md-0">
            <div class="app-actions">
              <button type="submit" class="app-btn app-btn-primary app-btn-ctl"><i class="fa fa-search"></i> Search</button>
              <button type="button" id="btnExport" class="app-btn app-btn-success app-btn-ctl"><i class="fa fa-file-excel-o"></i> Export</button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- ===== Kartu tabel ===== -->
  <div class="card app-card border-0 mt-3 app-anim app-anim-2">
    <div class="card-body p-3 p-md-4">

      <div class="mk-pilih">
        <a class="mk-tab" data-opsi="A" href="#A"><b>A</b> Full table, tidied</a>
        <a class="mk-tab" data-opsi="B" href="#B"><b>B</b> Compact table</a>
        <a class="mk-tab" data-opsi="C" href="#C"><b>C</b> Grouped by Prepaid COA</a>
      </div>
      <div class="mk-ket" id="mkKet"></div>

      <?php if (!count($rows)) { ?>
        <div class="mk-kosong">No data for this period.</div>
      <?php } else { ?>

      <!-- ================= A: tabel lengkap dirapikan ================= -->
      <div class="mk-opsi" id="opsiA" data-ket="All columns kept. Currency is shown once, the Ending Balance stays pinned on the right while you scroll, and OCY totals are split per currency.">
        <div class="mk-gulir">
          <table id="mkA" class="table mk-tbl">
            <thead>
              <tr>
                <th rowspan="2" class="fz fz1">Bank Out No</th>
                <th rowspan="2" class="fz fz2">Bank Out Date</th>
                <th rowspan="2" class="fz fz3" style="text-align:left;">Prepaid COA</th>
                <th rowspan="2" class="fz fz4">Profit Center</th>
                <th rowspan="2" class="fz fz5 fz-ujung">Currency</th>
                <th colspan="2" class="g-beg">Beginning Balance</th>
                <th colspan="2" class="g-add">Addition</th>
                <th colspan="2" class="g-amo">Amortization</th>
                <th colspan="4" class="g-adj">Adjustment</th>
                <th colspan="2" class="g-end pr pr-grup pr-ujung">Ending Balance</th>
              </tr>
              <tr>
                <th>Amount OCY</th><th>Eqv IDR</th>
                <th>Amount OCY</th><th>Eqv IDR</th>
                <th>Amount OCY</th><th>Eqv IDR</th>
                <th>Doc No</th><th>Date</th><th>Amount OCY</th><th>Eqv IDR</th>
                <th class="pr pr1 pr-ujung">Amount OCY</th><th class="pr pr2">Eqv IDR</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r) { ?>
              <tr class="<?php echo mk_kelas_baris($r); ?>">
                <td class="fz fz1"><?php echo mk_sel_doc($r, false); ?></td>
                <td class="fz fz2"><?php echo mk_tgl($r['bankout_date']); ?></td>
                <td class="fz fz3"><?php echo mk_h($r['no_coa'] . ' - ' . $r['coa_nama']); ?></td>
                <td class="fz fz4" style="text-align:center;"><?php echo mk_h($r['profit_center']); ?></td>
                <td class="fz fz5 fz-ujung mk-curr"><?php echo mk_h($r['curr']); ?></td>
                <td class="mk-num"><?php echo mk_nf($r['beg_ocy']); ?></td><td class="mk-num ab-idr"><?php echo mk_nf($r['beg_idr']); ?></td>
                <td class="mk-num"><?php echo mk_nf($r['add_ocy']); ?></td><td class="mk-num ab-idr"><?php echo mk_nf($r['add_idr']); ?></td>
                <td class="mk-num"><?php echo mk_nf($r['amo_ocy']); ?></td><td class="mk-num ab-idr"><?php echo mk_nf($r['amo_idr']); ?></td>
                <td style="text-align:center;"><?php echo $r['adj_doc'] !== '' ? mk_h($r['adj_doc']) : '-'; ?></td>
                <td style="text-align:center;"><?php echo $r['adj_date'] ? mk_tgl($r['adj_date']) : '-'; ?></td>
                <td class="mk-num"><?php echo mk_nf($r['adj_ocy']); ?></td><td class="mk-num ab-idr"><?php echo mk_nf($r['adj_idr']); ?></td>
                <td class="mk-num ab-end pr pr1 pr-ujung"><?php echo mk_nf($r['end_ocy']); ?></td>
                <td class="mk-num ab-end ab-idr pr pr2"><?php echo mk_nf($r['end_idr']); ?></td>
              </tr>
              <?php } ?>
            </tbody>
            <tfoot>
              <?php /* total OCY per mata uang - jangan jumlahkan IDR dgn USD */
              foreach ($TOT['ocy'] as $c => $v) {
                  $tIdr = array('beg' => 0, 'add' => 0, 'amo' => 0, 'adj' => 0, 'end' => 0);
                  foreach ($rows as $r) { if ($r['curr'] === $c) { foreach ($tIdr as $k => $x) { $tIdr[$k] += (float) $r[$k . '_idr']; } } } ?>
              <tr>
                <th class="fz fz1">Total <?php echo mk_h($c); ?></th><th class="fz fz2"></th><th class="fz fz3"></th><th class="fz fz4"></th>
                <th class="fz fz5 fz-ujung mk-curr"><?php echo mk_h($c); ?></th>
                <td class="mk-num"><?php echo mk_nf($v['beg']); ?></td><td class="mk-num ab-idr"><?php echo mk_nf($tIdr['beg']); ?></td>
                <td class="mk-num"><?php echo mk_nf($v['add']); ?></td><td class="mk-num ab-idr"><?php echo mk_nf($tIdr['add']); ?></td>
                <td class="mk-num"><?php echo mk_nf($v['amo']); ?></td><td class="mk-num ab-idr"><?php echo mk_nf($tIdr['amo']); ?></td>
                <td></td><td></td>
                <td class="mk-num"><?php echo mk_nf($v['adj']); ?></td><td class="mk-num ab-idr"><?php echo mk_nf($tIdr['adj']); ?></td>
                <td class="mk-num pr pr1 pr-ujung"><?php echo mk_nf($v['end']); ?></td><td class="mk-num ab-idr pr pr2"><?php echo mk_nf($tIdr['end']); ?></td>
              </tr>
              <?php } ?>
              <tr>
                <th class="fz fz1 ab-sep" style="color:#1e3a8a;">GRAND TOTAL</th>
                <th class="fz fz2 ab-sep mk-sublabel"><?php echo $TOT['n']; ?> row(s)</th><th class="fz fz3 ab-sep"></th><th class="fz fz4 ab-sep"></th>
                <th class="fz fz5 fz-ujung ab-sep mk-curr">IDR</th>
                <?php foreach (array('beg', 'add', 'amo') as $k) { ?>
                  <td class="ab-sep"></td><td class="mk-num ab-idr ab-sep"><?php echo mk_nf($TOT['idr'][$k]); ?></td>
                <?php } ?>
                <td class="ab-sep"></td><td class="ab-sep"></td><td class="ab-sep"></td><td class="mk-num ab-idr ab-sep"><?php echo mk_nf($TOT['idr']['adj']); ?></td>
                <td class="pr pr1 pr-ujung ab-sep"></td><td class="mk-num ab-idr pr pr2 ab-sep" style="color:#1e3a8a;"><?php echo mk_nf($TOT['idr']['end']); ?></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- ================= B: tabel ringkas ================= -->
      <div class="mk-opsi" id="opsiB" data-ket="One column per group: the IDR amount in bold, the original currency underneath when it is not IDR. Amortization period and description are shown, so no other menu is needed. Fits a laptop screen without sideways scrolling; turns into cards on tablet and phone.">
        <div class="mk-gulir">
          <table class="table mk-tbl mk-ringkas">
            <thead>
              <tr>
                <th>Bank Out No</th><th>Bank Out Date</th><th style="text-align:left;">Prepaid COA</th><th>PC</th>
                <th>Amortization Period</th><th style="text-align:left;">Description</th>
                <?php foreach ($GRUP as $k => $l) { echo '<th class="g-' . $k . '">' . $l . '</th>'; } ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r) { ?>
              <tr class="<?php echo mk_kelas_baris($r); ?>">
                <td data-label="Bank Out No"><div><?php echo mk_sel_doc($r, true); ?></div></td>
                <td data-label="Bank Out Date" style="white-space:nowrap;"><?php echo mk_tgl($r['bankout_date']); ?></td>
                <td data-label="Prepaid COA" class="mk-coa"><?php echo mk_h($r['no_coa'] . ' - ' . $r['coa_nama']); ?></td>
                <td data-label="Profit Center" style="text-align:center;"><?php echo mk_h($r['profit_center']); ?></td>
                <td data-label="Period" class="mk-per"><div><?php echo mk_sel_periode($r); ?></div></td>
                <td data-label="Description" class="mk-ket-isi"><?php echo $r['keterangan'] !== '' ? mk_h($r['keterangan']) : '-'; ?></td>
                <?php foreach ($GRUP as $k => $l) { echo '<td data-label="' . $l . '" class="mk-num"><div>' . mk_sel_uang($r, $k) . '</div></td>'; } ?>
              </tr>
              <?php } ?>
            </tbody>
            <tfoot>
              <tr>
                <th class="mk-lbl-sel" style="color:#1e3a8a;">GRAND TOTAL</th>
                <th class="mk-sublabel" data-label="Rows"><?php echo $TOT['n']; ?> row(s)</th>
                <th></th><th></th><th></th><th></th>
                <?php foreach ($GRUP as $k => $l) { echo '<td data-label="' . $l . '" class="mk-num"><div>' . mk_sel_total($TOT, $k) . '</div></td>'; } ?>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- ================= C: per Prepaid COA ================= -->
      <div class="mk-opsi" id="opsiC" data-ket="Same compact columns as B, grouped per Prepaid COA with a subtotal for each - the subtotal Ending Balance is the number to match against that COA in the General Ledger.">
        <div class="mk-gulir">
          <table class="table mk-tbl mk-ringkas">
            <thead>
              <tr>
                <th>Bank Out No</th><th>Bank Out Date</th><th>PC</th>
                <th>Amortization Period</th><th style="text-align:left;">Description</th>
                <?php foreach ($GRUP as $k => $l) { echo '<th class="g-' . $k . '">' . $l . '</th>'; } ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($PER_COA as $coa => $g) { ?>
              <tr class="mk-grp-judul">
                <td colspan="10"><?php echo mk_h($coa . ' - ' . $g['nama']); ?><span class="mk-sub"><?php echo $g['tot']['n']; ?> row(s)</span></td>
              </tr>
                <?php foreach ($g['rows'] as $r) { ?>
              <tr class="<?php echo mk_kelas_baris($r); ?>">
                <td data-label="Bank Out No"><div><?php echo mk_sel_doc($r, true); ?></div></td>
                <td data-label="Bank Out Date" style="white-space:nowrap;"><?php echo mk_tgl($r['bankout_date']); ?></td>
                <td data-label="Profit Center" style="text-align:center;"><?php echo mk_h($r['profit_center']); ?></td>
                <td data-label="Period" class="mk-per"><div><?php echo mk_sel_periode($r); ?></div></td>
                <td data-label="Description" class="mk-ket-isi"><?php echo $r['keterangan'] !== '' ? mk_h($r['keterangan']) : '-'; ?></td>
                <?php foreach ($GRUP as $k => $l) { echo '<td data-label="' . $l . '" class="mk-num"><div>' . mk_sel_uang($r, $k) . '</div></td>'; } ?>
              </tr>
                <?php } ?>
              <tr class="mk-grp-sub">
                <td class="mk-lbl mk-lbl-sel">Subtotal <?php echo mk_h($coa); ?></td>
                <td></td><td></td><td></td><td></td>
                <?php foreach ($GRUP as $k => $l) { echo '<td data-label="' . $l . '" class="mk-num"><div>' . mk_sel_total($g['tot'], $k) . '</div></td>'; } ?>
              </tr>
              <?php } ?>
            </tbody>
            <tfoot>
              <tr>
                <th class="mk-lbl-sel" style="color:#1e3a8a;">GRAND TOTAL</th>
                <th class="mk-sublabel" data-label="Rows"><?php echo $TOT['n']; ?> row(s)</th>
                <th></th><th></th><th></th>
                <?php foreach ($GRUP as $k => $l) { echo '<td data-label="' . $l . '" class="mk-num"><div>' . mk_sel_total($TOT, $k) . '</div></td>'; } ?>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <?php } ?>
    </div>
  </div>
  <?php } ?>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/bootstrap-datepicker.js"></script>
<script language="JavaScript" src="../css/4.1.1/sweetalert2@11.js"></script>
<script>
$(function () {
  $('.tanggal').datepicker({ format: 'dd M yyyy', autoclose: true, todayHighlight: true });

  // Saringan ikut membawa pilihan A/B/C yang sedang terbuka.
  $('#form-filter').on('submit', function () { this.action = 'mockup_prepaid_subledger.php' + (location.hash || '#A'); });
  $('#btnExport').on('click', function () { Swal.fire('Mockup', 'Export is not part of this mockup.', 'info'); });

  // A: kolom kiri beku + Ending menempel kanan. Geserannya DIUKUR dari lebar asli.
  function mkBeku() {
    var $t = $('#mkA');
    if (!$t.length || !$t.is(':visible')) { return; }
    $t.toggleClass('hanya-1', window.innerWidth < 768);   // HP: cukup kolom pertama yang beku
    var left = 0;
    for (var i = 1; i <= 5; i++) {
      $t.find('.fz' + i).css('left', left + 'px');
      left += $t.find('thead .fz' + i).outerWidth();
    }
    var w2 = $t.find('thead .pr2').outerWidth();
    $t.find('.pr2, .pr-grup').css('right', '0px');
    $t.find('.pr1').css('right', w2 + 'px');
  }

  function mkPilih(o) {
    if (['A', 'B', 'C'].indexOf(o) < 0) { o = 'A'; }
    $('.mk-tab').removeClass('is-on').filter('[data-opsi=' + o + ']').addClass('is-on');
    $('.mk-opsi').removeClass('is-on');
    var $o = $('#opsi' + o).addClass('is-on');
    $('#mkKet').text($o.data('ket') || '');
    mkBeku();
  }
  $(window).on('hashchange', function () { mkPilih(location.hash.replace('#', '')); });
  $(window).on('resize', mkBeku);
  mkPilih(location.hash.replace('#', ''));
});
</script>

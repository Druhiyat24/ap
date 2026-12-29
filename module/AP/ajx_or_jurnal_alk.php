<?php
// ============================================================================
// AJAX: isi modal "Allocation Journal" di Other Receivable Report (akun jasa).
// Dipanggil saat nomor ALK di dalam kolom Deduction (ALK) diklik.
//
// Mengembalikan POTONGAN HTML siap tempel, bukan JSON - yang diminta pemakai
// memang tabel jurnalnya, jadi merakitnya di sini lebih pendek daripada
// mengirim data lalu merakit lagi di JavaScript.
//
// Satu baris laporan bisa membawa LEBIH DARI SATU nomor ALK (dipisah koma)
// kalau satu DN dilunasi beberapa alokasi, jadi nomornya dipecah dulu.
// ============================================================================
include '../../conn/conn.php';
header('Content-Type: text/html; charset=utf-8');

function orAlkEsc($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function orAlkNum($v) { return number_format((float) $v, 2); }

$no  = isset($_POST['no_journal']) ? trim($_POST['no_journal']) : '';
$coa = isset($_POST['coa']) ? trim($_POST['coa']) : '';

if ($no === '' || $no === '-') {
    echo '<div class="p-4 text-center text-muted">Allocation number is empty.</div>';
    exit;
}

$daftar = array();
foreach (explode(',', $no) as $x) {
    $x = trim($x);
    if ($x !== '' && $x !== '-') { $daftar[$x] = "'" . mysqli_real_escape_string($conn2, $x) . "'"; }
}
if (!$daftar) {
    echo '<div class="p-4 text-center text-muted">Allocation number is empty.</div>';
    exit;
}
$in = implode(',', $daftar);

$sql = mysqli_query($conn2, "select no_journal, tgl_journal, type_journal, no_coa, nama_coa,
            no_costcenter, nama_costcenter, reff_doc, buyer, no_ws, curr, rate,
            debit, credit, debit_idr, credit_idr, status, keterangan
       from tbl_list_journal
      where no_journal in ($in)
      order by no_journal, id");

if (!$sql || mysqli_num_rows($sql) == 0) {
    echo '<div class="p-4 text-center text-muted">No journal found for '
       . orAlkEsc($no) . '.</div>';
    exit;
}

$tot_d = 0; $tot_c = 0; $tot_di = 0; $tot_ci = 0; $n = 0; $n_coa = 0;
$baris = '';
while ($r = mysqli_fetch_assoc($sql)) {
    $n++;
    $tot_d  += (float) $r['debit'];   $tot_c  += (float) $r['credit'];
    $tot_di += (float) $r['debit_idr']; $tot_ci += (float) $r['credit_idr'];

    // Baris COA yang sedang dilihat pemakai ditandai supaya gampang dicari di
    // jurnal yang panjang - alokasi ini bisa 100+ baris lintas banyak COA.
    $sorot = ($coa !== '' && $r['no_coa'] === $coa);
    if ($sorot) { $n_coa++; }

    $baris .= '<tr' . ($sorot ? ' class="is-sorot"' : '') . '>'
        . '<td class="text-center">' . $n . '</td>'
        . '<td>' . orAlkEsc($r['no_journal']) . '</td>'
        . '<td class="text-center" style="white-space:nowrap;">'
            . ($r['tgl_journal'] ? date('d-M-Y', strtotime($r['tgl_journal'])) : '-') . '</td>'
        . '<td>' . orAlkEsc($r['no_coa']) . '</td>'
        . '<td>' . orAlkEsc($r['nama_coa']) . '</td>'
        . '<td>' . orAlkEsc($r['nama_costcenter'] !== '' ? $r['nama_costcenter'] : $r['no_costcenter']) . '</td>'
        . '<td>' . orAlkEsc($r['reff_doc']) . '</td>'
        . '<td>' . orAlkEsc($r['buyer']) . '</td>'
        . '<td>' . orAlkEsc($r['no_ws']) . '</td>'
        . '<td class="text-center">' . orAlkEsc($r['curr']) . '</td>'
        . '<td class="text-right">' . orAlkNum($r['rate']) . '</td>'
        . '<td class="text-right">' . orAlkNum($r['debit']) . '</td>'
        . '<td class="text-right">' . orAlkNum($r['credit']) . '</td>'
        . '<td class="text-right">' . orAlkNum($r['debit_idr']) . '</td>'
        . '<td class="text-right">' . orAlkNum($r['credit_idr']) . '</td>'
        . '<td class="text-center">' . orAlkEsc($r['status']) . '</td>'
        . '<td>' . orAlkEsc($r['keterangan']) . '</td>'
        . '</tr>';
}

$selisih = round($tot_di - $tot_ci, 2);
?>
<div class="alk-chips">
    <span class="alk-chip">Allocation <b><?php echo orAlkEsc($no); ?></b></span>
    <span class="alk-chip"><b><?php echo $n; ?></b> journal lines</span>
    <?php if ($coa !== '') { ?>
    <span class="alk-chip is-sorot"><b><?php echo $n_coa; ?></b>
        line<?php echo $n_coa == 1 ? '' : 's'; ?> on <?php echo orAlkEsc($coa); ?></span>
    <?php } ?>
    <span class="alk-chip <?php echo $selisih == 0 ? 'is-ok' : 'is-bad'; ?>">Balance (IDR)
        <b><?php echo $selisih == 0 ? 'balanced' : orAlkNum($selisih); ?></b></span>
</div>
<div class="alk-scroll">
<table class="table table-sm table-bordered table-striped">
    <thead>
        <tr>
            <th class="text-center">No</th>
            <th class="text-center">Journal No</th>
            <th class="text-center">Date</th>
            <th class="text-center">COA</th>
            <th class="text-center">COA Name</th>
            <th class="text-center">Cost Center</th>
            <th class="text-center">Reff Doc</th>
            <th class="text-center">Buyer</th>
            <th class="text-center">WS</th>
            <th class="text-center">Curr</th>
            <th class="text-center">Rate</th>
            <th class="text-center">Debit</th>
            <th class="text-center">Credit</th>
            <th class="text-center">Debit IDR</th>
            <th class="text-center">Credit IDR</th>
            <th class="text-center">Status</th>
            <th class="text-center">Description</th>
        </tr>
    </thead>
    <tbody><?php echo $baris; ?></tbody>
    <tfoot>
        <tr style="background:#e2e8f0;font-weight:700;">
            <td colspan="11" class="text-right">Total</td>
            <td class="text-right"><?php echo orAlkNum($tot_d); ?></td>
            <td class="text-right"><?php echo orAlkNum($tot_c); ?></td>
            <td class="text-right"><?php echo orAlkNum($tot_di); ?></td>
            <td class="text-right"><?php echo orAlkNum($tot_ci); ?></td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
</table>
</div>

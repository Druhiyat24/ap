<?php
// ============================================================================
// Detail untuk ekspor Excel Document Handover.
// Input  : type (invoice|bpb) + docs[] (nomor dokumen yang ada di tabel).
// Output : { "<no_doc>": [ {no, tgl, supplier, curr, amount, status}, ... ] }
// 1 transfer bisa berisi beberapa IR / BPB dari supplier berbeda, jadi
// baris per IR / BPB diambil langsung dari tabel transfernya.
// ============================================================================
include '../../conn/conn.php';
header('Content-Type: application/json; charset=utf-8');

$type = (($_POST['type'] ?? 'invoice') === 'bpb') ? 'bpb' : 'invoice';
// docs dikirim sbg 1 string JSON (array POST biasa terpotong di max_input_vars = 1000)
$docs = json_decode($_POST['docs'] ?? '[]', true);
if (!is_array($docs)) $docs = [];

$list = [];
foreach ($docs as $d) {
    $list[] = "'" . mysqli_real_escape_string($conn2, (string) $d) . "'";
}
if (!$list) { echo json_encode(new stdClass()); exit; }
$in = implode(',', $list);

if ($type === 'bpb') {
    $sql = "select no_transfer no_doc, no_bpb no, tgl_bpb tgl, nama_supp supplier, curr, total amount, status
            from ir_trans_bpb where no_transfer in ($in) order by no_transfer, id";
} else {
    // Transfer -> baris IR-nya. IR (Received Invoice) -> dirinya sendiri.
    $sql = "select no_trans no_doc, doc_number no, tgl_doc tgl, nama_supp supplier, '' curr, amount, status, id urut
            from ir_trans_invoice_supp where no_trans in ($in)
            union all
            select doc_number, doc_number, tgl_penerimaan, nama_supp, '', total_amount, status, id
            from ir_invoice_supp_h where doc_number in ($in)
            order by no_doc, urut";
}

$out = [];
$res = mysqli_query($conn2, $sql);
while ($res && ($r = mysqli_fetch_assoc($res))) {
    $out[$r['no_doc']][] = [
        'no'       => $r['no'],
        'tgl'      => $r['tgl'],
        'supplier' => $r['supplier'],
        'curr'     => $r['curr'],
        'amount'   => (float) $r['amount'],
        'status'   => $r['status'],
    ];
}
echo json_encode($out ? $out : new stdClass());

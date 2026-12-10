<?php
// ============================================================================
// Upload dokumen lampiran Request Debit Note.
// SEKARANG BOLEH BERULANG KALI per no_req — dulu tombol upload di list otomatis
// disembunyikan begitu SATU dokumen sudah ada, jadi cuma bisa 1 dokumen per
// request. Tabel req_dn_dok sendiri memang sudah dari dulu tidak punya unique
// constraint di no_req (bisa banyak baris), cuma UI lama yang membatasinya.
//
// BANYAK BERKAS SEKALIGUS (10 Des 2026, diminta user): input-nya kini
// name="txtfile[]" + multiple, jadi satu kali Upload bisa membawa beberapa PDF.
// Bentuk kiriman tunggal (name="txtfile") tetap diterima supaya halaman lama
// yang masih nyangkut di cache browser tidak langsung rusak.
//
// Nama file FISIK dibuat UNIK (kode no_req + timestamp + urutan + random) —
// dulu nama file fisik = nama file asli (spasi dibuang saja), jadi 2 request
// BERBEDA yang kebetulan upload file dgn nama sama akan SALING TIMPA file-nya
// di file_pdf/. Urutan ikut dipakai karena beberapa berkas dalam satu kiriman
// jatuh pada DETIK yang sama. Nama asli tetap disimpan di file_name_as supaya
// user tetap lihat nama yang mereka kenal di daftar dokumen.
//
// Dulu file ini POST biasa (submit form -> redirect penuh via Header()) dan
// bahkan sempat memanggil alert() di PHP (fungsi yang tidak ada di PHP, cuma
// tidak pernah kepanggil krn move_uploaded_file kedua selalu gagal/false sebab
// file sementara sudah dipindah di baris sebelumnya). Sekarang dijadikan AJAX
// murni (respons JSON) supaya modalnya tidak perlu reload halaman dan bisa
// dipakai upload berkali-kali tanpa menutup modal.
// ============================================================================
ini_set('display_errors', '0');
error_reporting(E_ERROR | E_PARSE);
include '../../conn/conn.php';
ini_set('date.timezone', 'Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8');

function rdd_out($a) { echo json_encode($a); exit; }

// Kiriman yang melebihi post_max_size datang KOSONG tanpa pesan apa pun -
// $_POST dan $_FILES dua-duanya kosong padahal browser mengirim data. Ini
// gampang kena kalau beberapa PDF dipilih sekaligus, jadi dijelaskan sendiri.
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    rdd_out(['status' => 'error', 'message' => 'The files are too large to send at once (server limit '
        . ini_get('post_max_size') . '). Please upload them in smaller batches.']);
}

$txt_no_req = trim($_POST['txt_no_req'] ?? '');
$txt_user   = trim($_POST['txt_user'] ?? '');

if ($txt_no_req === '') { rdd_out(['status' => 'error', 'message' => 'No Request is empty.']); }
if (!isset($_FILES['txtfile'])) { rdd_out(['status' => 'error', 'message' => 'Please choose a file to upload.']); }

// ---- ratakan jadi daftar berkas, apa pun bentuk kiriman-nya ----------------
$f = $_FILES['txtfile'];
$daftar = [];
if (is_array($f['name'])) {
    for ($i = 0; $i < count($f['name']); $i++) {
        if ($f['name'][$i] === '') { continue; }
        $daftar[] = ['name' => $f['name'][$i], 'tmp' => $f['tmp_name'][$i], 'error' => $f['error'][$i]];
    }
} elseif ($f['name'] !== '') {
    $daftar[] = ['name' => $f['name'], 'tmp' => $f['tmp_name'], 'error' => $f['error']];
}
if (!$daftar) { rdd_out(['status' => 'error', 'message' => 'Please choose a file to upload.']); }

// PHP diam-diam membuang kelebihan berkas di atas max_file_uploads, jadi user
// bisa merasa memilih 30 tapi yang sampai cuma 20. Lebih baik ditolak terang.
$maksBerkas = (int) ini_get('max_file_uploads');
if ($maksBerkas > 0 && count($daftar) >= $maksBerkas) {
    rdd_out(['status' => 'error', 'message' => 'Too many files at once. The server accepts at most '
        . $maksBerkas . ' files per upload - please split them into smaller batches.']);
}

// ---- PERIKSA SEMUANYA DULU, baru simpan ------------------------------------
// Sengaja dua tahap: kalau satu berkas ditolak, TIDAK ADA yang tersimpan sama
// sekali. Kalau diperiksa sambil menyimpan, user bisa dapat setengah terupload
// lalu bingung mana yang sudah masuk.
//
// HANYA PDF. accept="application/pdf" di form cuma menyaring kotak dialog -
// user tinggal memilih "All files" dan kirim apa saja, sementara server dulu
// tidak memeriksa sama sekali (satu .xlsx lolos 1 Sep 2026). Dua lapis:
// ekstensi dulu, lalu ISI berkasnya - ekstensi gampang diganti, tanda tangan
// isi tidak.
foreach ($daftar as $d) {
    if ($d['error'] !== UPLOAD_ERR_OK) {
        rdd_out(['status' => 'error', 'message' => '"' . $d['name'] . '" failed to upload (error code '
            . $d['error'] . '). Nothing was saved.']);
    }
    if (strtolower(pathinfo($d['name'], PATHINFO_EXTENSION)) !== 'pdf') {
        rdd_out(['status' => 'error', 'message' => 'Only PDF files are allowed. "' . $d['name']
            . '" is not a PDF. Nothing was saved.']);
    }
    // Dicari dalam 1 KB pertama, bukan harus tepat di byte ke-0: sebagian PDF
    // hasil pemindai/penggabung menaruh sedikit sampah di depan dan pembaca PDF
    // memang memaklumi itu. Yang penting berkas lain (xlsx/docx/jpg) tetap
    // tertolak - tak satu pun memuat '%PDF-'.
    if (strpos((string) @file_get_contents($d['tmp'], false, null, 0, 1024), '%PDF-') === false) {
        rdd_out(['status' => 'error', 'message' => '"' . $d['name']
            . '" is not a real PDF (no %PDF- header found). Nothing was saved.']);
    }
}

// ---- simpan ----------------------------------------------------------------
$e        = function ($v) use ($conn2) { return mysqli_real_escape_string($conn2, (string) $v); };
$baseCode = preg_replace('/[^A-Za-z0-9]/', '', $txt_no_req);
$waktu    = date('YmdHis');
$masuk    = 0;
$gagal    = [];

foreach ($daftar as $i => $d) {
    $physical = $baseCode . '_' . $waktu . '_' . ($i + 1) . '_' . mt_rand(1000, 9999) . '.pdf';
    $path     = 'file_pdf/' . $physical;

    if (!move_uploaded_file($d['tmp'], $path)) { $gagal[] = $d['name']; continue; }

    $sql = "INSERT INTO req_dn_dok (no_req, file_name, file_name_as, created_by, created_date) VALUES ('"
         . $e($txt_no_req) . "', '" . $e($physical) . "', '" . $e($d['name']) . "', '"
         . $e($txt_user) . "', '" . date('Y-m-d H:i:s') . "')";

    if (!mysqli_query($conn2, $sql)) { @unlink($path); $gagal[] = $d['name']; continue; }
    $masuk++;
}

// Sampai di sini semua berkas SUDAH lolos pemeriksaan, jadi kegagalan di tahap
// ini berarti masalah server (disk penuh / izin folder / DB). Yang terlanjur
// masuk dibiarkan - dokumennya sah - tapi user diberi tahu mana yang tidak.
if ($gagal) {
    rdd_out(['status' => 'error',
        'message' => $masuk . ' of ' . count($daftar) . ' file(s) saved. Failed: ' . implode(', ', $gagal)
                   . '. Please try the failed one(s) again or contact IT.']);
}

rdd_out(['status' => 'success', 'uploaded' => $masuk]);

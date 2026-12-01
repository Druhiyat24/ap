<?php
/* ===========================================================================
   BANK RECONCILIATION - PENERIMA BERKAS MUTASI

   Menerima satu berkas unduhan internet banking (CSV/XLS/TXT/MT940), langsung
   dibaca saldo akhirnya, lalu disimpan di module/AP/file_recon/<periode>/.

   Yang ditulis HANYA berkas, tidak ada satu pun query INSERT/UPDATE. Hasil
   bacanya ditaruh di berkas .json sebelah berkas aslinya supaya halaman tidak
   perlu membaca ulang CSV/XLS tiap kali dibuka.

   Berkas e-statement (PDF) tidak lewat sini - itu tetap lewat menu
   E-Statement yang sudah ada (tabel b_estatement), menu ini hanya membacanya.
   =========================================================================== */

session_start();
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 0);
include '../../conn/conn.php';
require_once __DIR__ . '/bankrecon_baca.php';
require_once __DIR__ . '/bankrecon_lib.php';

$user = isset($_SESSION['username']) ? $_SESSION['username'] : '';
if ($user === '') {
    header('Location: ../function/logout.php');
    exit();
}

$periode = isset($_POST['periode']) ? preg_replace('/\D/', '', $_POST['periode']) : '';
$akun    = isset($_POST['akun']) ? trim($_POST['akun']) : '';

// Dua jenis berkas lewat jalur yang sama:
//   statement  = mutasi CSV/Excel, dibaca saldonya, disimpan sebagai berkas
//   estatement = rekening koran PDF, diarsipkan di b_estatement (tabel yang
//                dipakai menu E-Statement, jadi dua menu melihat hal yang sama)
$jenis = (isset($_POST['jenis']) && $_POST['jenis'] === 'estatement') ? 'estatement' : 'statement';

function brk_pulang($periode, $tipe, $teks)
{
    $_SESSION['brk_pesan'] = array('tipe' => $tipe, 'teks' => $teks);
    header('Location: bank_reconciliation.php?p=' . urlencode($periode));
    exit();
}

if (strlen($periode) !== 8 || $akun === '') {
    brk_pulang($periode, 'err', 'Period or bank account is missing.');
}

/* ---- Rekening harus benar-benar ada di master ---- */
$daftar = brk_akun($conn2);
$pilih = null;
foreach ($daftar as $a) {
    if ($a['no'] === $akun) { $pilih = $a; break; }
}
if ($pilih === null) {
    brk_pulang($periode, 'err', 'Bank account ' . htmlspecialchars($akun) . ' is not an active account.');
}

/* ---- Periksa berkasnya ---- */
if (!isset($_FILES['berkas']) || $_FILES['berkas']['error'] !== UPLOAD_ERR_OK) {
    $kode = isset($_FILES['berkas']) ? $_FILES['berkas']['error'] : -1;
    $sebab = array(
        UPLOAD_ERR_INI_SIZE   => 'the file is larger than the server limit (upload_max_filesize)',
        UPLOAD_ERR_FORM_SIZE  => 'the file is larger than the form limit',
        UPLOAD_ERR_PARTIAL    => 'the upload was interrupted',
        UPLOAD_ERR_NO_FILE    => 'no file was selected',
        UPLOAD_ERR_NO_TMP_DIR => 'the server has no temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'the server could not write the file',
        UPLOAD_ERR_EXTENSION  => 'a PHP extension blocked the upload',
    );
    $teks = isset($sebab[$kode]) ? $sebab[$kode] : 'unknown error #' . $kode;
    brk_pulang($periode, 'err', 'Upload failed: ' . $teks . '.');
}

$nama_asli = (string) $_FILES['berkas']['name'];
$ext = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));

/* =========================================================================
   E-STATEMENT (PDF)

   Jalurnya pendek: tidak ada yang dibaca dari dalam PDF-nya, cuma disimpan
   dan dicatat. Catatannya masuk ke b_estatement - tabel yang SAMA dengan
   menu E-Statement, jadi apa yang diunggah di sini juga kelihatan di sana
   dan sebaliknya. Satu baris baru per unggahan (tidak menimpa); yang
   ditampilkan selalu id terbesar per rekening + periode, persis seperti
   yang sudah dilakukan menu E-Statement.
   ========================================================================= */
if ($jenis === 'estatement') {

    if ($ext !== 'pdf') {
        brk_pulang($periode, 'err', 'The e-statement must be a PDF file (.'
            . htmlspecialchars($ext) . ' was selected).');
    }

    $folder_pdf = __DIR__ . '/file_pdf';
    if (!is_dir($folder_pdf) && !@mkdir($folder_pdf, 0777, true)) {
        brk_pulang($periode, 'err', 'Upload failed: folder file_pdf could not be created.');
    }

    /* Nama simpanannya dibikin sendiri, BUKAN nama asli dari bank. Dua bank
       menamai berkasnya sama tiap bulan ("E-StatementReport.pdf"), jadi kalau
       memakai nama asli, unggahan bulan ini menimpa berkas bulan lalu di
       folder yang sama - pernah terjadi, bekasnya masih ada sebagai
       "E-StatementReport(1).pdf". Bentuknya: BCA-1979-20261001-<waktu>.pdf */
    $kode_bank = $pilih['kode'] . '-' . substr(preg_replace('/\D/', '', $akun), -4);
    $simpan_nama = $kode_bank . '-' . $periode . '-' . date('ymdHis') . '.pdf';

    if (!@move_uploaded_file($_FILES['berkas']['tmp_name'], $folder_pdf . '/' . $simpan_nama)) {
        brk_pulang($periode, 'err', 'Upload failed: the PDF could not be saved on the server.');
    }

    // file_name_as = nama tampilan, mengikuti pola menu E-Statement.
    $nama_tampil = $kode_bank . '-' . substr($periode, 4, 2) . substr($periode, 2, 2) . '.pdf';

    $q = "insert into b_estatement
            (kode_tanggal, bank_name, account_bank, file_name, file_name_as, created_user, created_date)
          values ('" . mysqli_real_escape_string($conn2, $periode) . "',
                  '" . mysqli_real_escape_string($conn2, $pilih['bank']) . "',
                  '" . mysqli_real_escape_string($conn2, $akun) . "',
                  '" . mysqli_real_escape_string($conn2, $simpan_nama) . "',
                  '" . mysqli_real_escape_string($conn2, $nama_tampil) . "',
                  '" . mysqli_real_escape_string($conn2, $user) . "',
                  '" . date('Y-m-d H:i:s') . "')";

    if (!mysqli_query($conn2, $q)) {
        @unlink($folder_pdf . '/' . $simpan_nama);
        brk_pulang($periode, 'err', 'Upload failed: the e-statement could not be recorded ('
            . htmlspecialchars(mysqli_error($conn2)) . ').');
    }

    brk_pulang($periode, 'ok', 'E-statement for ' . htmlspecialchars($akun)
        . ' uploaded &mdash; it now shows in the E-Statement menu as well.');
}

/* ========================= MUTASI (CSV / Excel) ========================= */

// Daftar putih: hanya jenis berkas yang memang bisa dibaca pembacanya.
$boleh = array('csv', 'txt', 'xls', 'xlsx', 'sta', 'mt940', 'mt942', 'dat');
if (!in_array($ext, $boleh, true)) {
    brk_pulang($periode, 'err', 'File type .' . htmlspecialchars($ext) . ' is not supported. Allowed: '
        . implode(', ', $boleh) . '.');
}

/* ---- Baca dulu dari berkas sementara, simpan hanya kalau terbaca ----

   Berkasnya disalin ke folder sementara DENGAN NAMA ASLINYA, bukan nama acak.
   Dua alasan: pembaca XLS butuh akhiran berkas yang benar, dan untuk berkas
   BCA & Mandiri nomor rekeningnya memang hanya ada di nama berkas
   ("MutasiRekening_0089971979_Okt2026.csv") - kalau namanya diganti, nomor
   rekeningnya hilang dan penjaga "salah baris" jadi tidak bekerja. */
$tmp = $_FILES['berkas']['tmp_name'];

$dir_sementara = sys_get_temp_dir() . '/brk_' . uniqid();
$nama_bersih = preg_replace('/[^A-Za-z0-9 ._-]/', '_', basename($nama_asli));
if ($nama_bersih === '' || $nama_bersih === '.' || $nama_bersih === '..') {
    $nama_bersih = 'statement.' . $ext;
}
$sementara = $dir_sementara . '/' . $nama_bersih;

function brk_bersihkan($dir, $berkas)
{
    @unlink($berkas);
    @rmdir($dir);
}

if (!@mkdir($dir_sementara, 0777, true) || !@copy($tmp, $sementara)) {
    brk_bersihkan($dir_sementara, $sementara);
    brk_pulang($periode, 'err', 'Upload failed: the server could not read the uploaded file.');
}

$hasil = bankrecon_baca($sementara);

if (!$hasil['ok']) {
    brk_bersihkan($dir_sementara, $sementara);
    brk_pulang($periode, 'err', 'The file could not be read: '
        . htmlspecialchars($hasil['pesan'] ? $hasil['pesan'] : 'format not recognised') . '.');
}

/* ---- Peringatan (tidak menghalangi, tapi ditampilkan di barisnya) ----
   Nomor rekening & bulan tidak selalu ada di dalam berkas, dan rentang
   tanggal tiap bank memang beda-beda. Jadi ketidakcocokan dicatat sebagai
   peringatan, bukan ditolak - biar pemakai yang menilai. */
$peringatan = array();

if ($hasil['rekening'] !== null && $hasil['rekening'] !== '') {
    // Dibandingkan sebagai angka tanpa nol di depan: "008-997-1979" di master
    // dan "89971979" di dalam berkas adalah rekening yang sama.
    $dalam_berkas = ltrim(brk_kunci($hasil['rekening']), '0');
    $dipilih      = ltrim(brk_kunci($akun), '0');
    if ($dalam_berkas !== $dipilih) {
        $peringatan[] = 'The account number inside the file (' . $hasil['rekening']
            . ') does not match the selected account (' . $akun . ').';
    }
}

$bulan_periode = substr($periode, 0, 6);
if ($hasil['tgl_akhir']) {
    $bulan_berkas = str_replace('-', '', substr($hasil['tgl_akhir'], 0, 7));
    if ($bulan_berkas !== $bulan_periode) {
        $peringatan[] = 'The last transaction in the file is dated ' . $hasil['tgl_akhir']
            . ', which is outside the selected period.';
    }
}

if ($hasil['saldo_akhir'] === null) {
    $peringatan[] = 'This file does not carry a closing balance, so it cannot be compared yet.';
}

/* Bentuk unduhan yang dipakai sudah disepakati satu per bank (lihat
   brk_patokan_berkas()). Bentuk lain tetap diterima - pembacanya sanggup -
   tapi diberi peringatan, supaya berkas antar bulan tidak campur-campur. */
$patokan = brk_patokan_berkas($pilih);
if ($patokan !== null && stripos($nama_asli, $patokan['kunci']) === false) {
    $peringatan[] = 'This is not the agreed download for ' . $pilih['bank']
        . '. Expected ' . $patokan['sebut'] . ', a file named like "' . $patokan['contoh'] . '".';
}

/* ---- Simpan ---- */
$folder = brk_folder($periode);
if (!is_dir($folder) && !@mkdir($folder, 0777, true)) {
    brk_bersihkan($dir_sementara, $sementara);
    brk_pulang($periode, 'err', 'Upload failed: folder ' . basename($folder) . ' could not be created.');
}

// Penjaga sederhana: folder ini isinya berkas data, jangan sampai ada yang
// dijalankan sebagai skrip kalau nanti ada yang salah unggah.
$penjaga = dirname($folder) . '/.htaccess';
if (!is_file($penjaga)) {
    @file_put_contents($penjaga, "php_flag engine off\nOptions -Indexes\n");
}

$kunci = brk_kunci($akun);

/* Tiap unggahan disimpan SENDIRI-SENDIRI di subfolder berkas/, dengan waktu
   unggah di namanya. Berkas lama TIDAK dibuang: unggahan yang diganti harus
   tetap bisa dibuka dari riwayat - itu yang membuktikan apa yang dipakai
   waktu itu, bukan sekadar catatan bahwa pernah ada penggantian. */
$folder_berkas = $folder . '/berkas';
if (!is_dir($folder_berkas) && !@mkdir($folder_berkas, 0777, true)) {
    brk_bersihkan($dir_sementara, $sementara);
    brk_pulang($periode, 'err', 'Upload failed: folder berkas could not be created.');
}

$simpan_rel = 'berkas/' . $kunci . '-' . date('YmdHis') . '.' . $ext;
if (!@copy($sementara, $folder . '/' . $simpan_rel)) {
    brk_bersihkan($dir_sementara, $sementara);
    brk_pulang($periode, 'err', 'Upload failed: the file could not be saved on the server.');
}
brk_bersihkan($dir_sementara, $sementara);

$catatan = array(
    'akun'       => $akun,
    'periode'    => $periode,
    'nama_asli'  => $nama_asli,
    'berkas'     => $simpan_rel,
    'ukuran'     => (int) $_FILES['berkas']['size'],
    'oleh'       => $user,
    'waktu'      => date('Y-m-d H:i:s'),
    'peringatan' => $peringatan,
    'hasil'      => $hasil,
);

// Riwayat: ditambah, tidak ditimpa. Terbaru ditaruh di DEPAN supaya yang
// berlaku sekarang selalu baris pertama.
$berkas_riwayat = $folder . '/' . $kunci . '.riwayat.json';
$riwayat = array();
if (is_file($berkas_riwayat)) {
    $isi = json_decode((string) file_get_contents($berkas_riwayat), true);
    if (is_array($isi)) { $riwayat = $isi; }
}
array_unshift($riwayat, array(
    'waktu'       => $catatan['waktu'],
    'oleh'        => $user,
    'nama_asli'   => $nama_asli,
    'berkas'      => $simpan_rel,
    'ukuran'      => $catatan['ukuran'],
    'format'      => $hasil['format'],
    'saldo_akhir' => $hasil['saldo_akhir'],
    'peringatan'  => count($peringatan),
));
@file_put_contents($berkas_riwayat, json_encode($riwayat));

// Yang BERLAKU sekarang tetap di <norek>.json, jadi halaman tidak perlu
// membaca seluruh riwayat cuma untuk menampilkan satu baris tabel.
@file_put_contents($folder . '/' . $kunci . '.json', json_encode($catatan));

$pesan = 'Statement for ' . htmlspecialchars($akun) . ' uploaded &mdash; read as ' . htmlspecialchars($hasil['format'])
    . ', closing balance ' . ($hasil['saldo_akhir'] === null ? 'not available' : number_format($hasil['saldo_akhir'], 2)) . '.';

// Peringatannya ikut ditulis di pesan, bukan cuma bikin kotaknya jadi kuning:
// kalau berkasnya salah baris, pemakai harus tahu sebabnya saat itu juga.
if (count($peringatan)) {
    $pesan .= '<br><b>Please check:</b>';
    foreach ($peringatan as $w) {
        $pesan .= '<br>&bull; ' . htmlspecialchars($w);
    }
}

brk_pulang($periode, count($peringatan) ? 'warn' : 'ok', $pesan);

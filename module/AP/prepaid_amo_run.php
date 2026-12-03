<?php
/* ============================================================================
   JALANKAN JURNAL AMORTISASI HARIAN SEKARANG (manual)

   Buka: module/AP/prepaid_amo_run.php
   Keluarannya teks polos, bentuknya SAMA PERSIS dengan baris PREPAID di log
   scheduler - jadi apa yang terbaca di sini sama dengan yang nanti tercatat di
   D:\xampp\task_logs\sync_selisih_kurs.

   KENAPA ADA, padahal sudah ada scheduler-nya: sync_selisih_kurs_scheduler.php
   menyambung LANGSUNG ke produksi (host & sandinya tertulis di dalamnya),
   jadi membukanya dari lingkungan pengembangan berarti menulis ke produksi.
   Berkas ini memakai conn.php - lokal tetap lokal, produksi tetap produksi -
   sehingga aman dipakai mencoba.

   AMAN DIULANG. Hari yang sudah terjurnal dilewati (kunci reff_doc + reff_date),
   jadi menekan muat-ulang sepuluh kali tidak menggandakan apa pun. Panggilan
   kedua akan menjawab "up to date".

   Ini BUKAN menu. Menu Automatic Journal yang sebenarnya - lengkap dgn tabel
   dan tombolnya - belum dibuat; sampai itu ada, berkas ini jalan masuknya.
   ============================================================================ */
session_start();
if (!isset($_SESSION['username']) || trim((string) $_SESSION['username']) === '') {
    http_response_code(403);
    exit('Please log in first.');
}

header('Content-Type: text/plain; charset=utf-8');
date_default_timezone_set('Asia/Jakarta');

include '../../conn/conn.php';
require __DIR__ . '/prepaid_amo_functions.php';

$user = $_SESSION['username'];

/* Sampai tanggal berapa: KEMARIN, sama dengan scheduler - batasnya satu
   tempat, ppd_amo_sampai(). ?sampai=YYYY-MM-DD disediakan untuk mencoba;
   tidak dipakai scheduler dan tidak ada tombolnya di layar mana pun. */
$sampai = ppd_tgl_in(isset($_GET['sampai']) ? $_GET['sampai'] : '');
if (!$sampai) { $sampai = ppd_amo_sampai(); }

$db = mysqli_fetch_assoc(mysqli_query($conn1, 'SELECT @@hostname h, DATABASE() d'));
echo "DB      : " . $db['h'] . " / " . $db['d'] . "\n";
echo "endDate : " . $sampai . "\n";
echo "user    : " . $user . "\n\n";

if (!ppd_amo_siap($conn1)) {
    exit("PREPAID: FAILED - tabel ap_prepaid_reg_h / ap_prepaid_reg_d belum ada,"
       . " jalankan db_migrate_LIVE_20261127_prepaid_expense.sql dulu.\n");
}

$hasil = ppd_amo_hitung($conn1, $sampai);

foreach ($hasil['peringatan'] as $w) { echo "PREPAID WARNING: $w\n"; }

if (empty($hasil['reg'])) {
    echo "PREPAID: no registration to amortize through $sampai.\n";
    exit;
}

$post = ppd_amo_post($conn1, $hasil, $user);
if (!$post['ok']) {
    echo "PREPAID: FAILED - " . $post['message'] . "\n";
    exit;
}

$hari = 0;
foreach ($post['reg'] as $r) {
    if ($r['hari'] == 0) {
        echo "PREPAID " . $r['no_reg'] . ": up to date (" . $r['sudah'] . " day(s) already posted)\n";
        continue;
    }
    $hari += $r['hari'];
    echo "PREPAID " . $r['no_reg'] . ": " . $r['hari'] . " day(s), " . $r['baris'] . " line(s), "
       . number_format($r['nilai'], 2, '.', '') . " -> " . implode(', ', $r['doc'])
       . ($r['sudah'] ? " (" . $r['sudah'] . " already posted)" : "") . "\n";
    foreach ($r['geser'] as $bln => $ke) {
        echo "PREPAID WARNING: " . $r['no_reg'] . " " . $bln . " period closed, carried to " . $ke . "\n";
    }
}
echo "PREPAID done. Through $sampai: $hari day(s), " . $post['baris'] . " line(s), "
   . number_format($post['nilai'], 2, '.', '') . " posted.\n";

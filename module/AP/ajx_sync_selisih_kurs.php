<?php
include '../../conn/conn.php';
require __DIR__ . '/fxsk_functions.php';
require __DIR__ . '/fxap_functions.php';
require __DIR__ . '/fxar_functions.php';
header('Content-Type: application/json');

// Trigger MANUAL (tombol FX Revaluation di memorial-journal.php) - proses sama
// persis dengan sync_selisih_kurs_scheduler.php yang jalan tiap malam, dan
// mengerjakan EMPAT hal yang sama berurutan:
//   1. BANK    - saldo rekening USD        (fxsk_functions.php)
//   2. AP      - saldo utang usaha USD     (fxap_functions.php)
//   3. AR      - saldo piutang usaha USD   (fxar_functions.php)
//   4. PREPAID - amortisasi harian 1.51.xx (prepaid_amo_functions.php)
// Ditambahkan AP & AR pada 25 Nov 2026 - sebelumnya tombol ini hanya
// mengerjakan bank, padahal scheduler malamnya sudah bertiga. PREPAID
// ditambahkan 7 Des 2026 dgn alasan yang sama persis: otomatisnya sudah lama
// menumpang scheduler ini, jadi tombol manualnya ikut di sini juga - diminta
// pemakai ("tombol jurnal manual nya itu ikut tombol FX ya yang di memorial
// jurnal ya kan otomatis nya juga ikut FX"). module/AP/prepaid_amo_run.php
// tetap ada sbg jalan masuk terpisah, tapi bukan lagi satu-satunya.
//
// Tiap bagian dibungkus try/catch sendiri, jadi kalau AP atau AR bermasalah
// hasil bank yang sudah tersimpan tidak ikut batal. Dipanggil manual kapan
// saja aman diulang - idempotent.
//
// Hitungan AP mundur sampai Juli dan AR sampai Oktober, jadi sekali tekan bisa
// makan belasan detik; batas waktu PHP dilonggarkan supaya tidak terputus di
// tengah jalan.
@set_time_limit(600);
$user = isset($_POST['user']) ? trim($_POST['user']) : 'MANUAL SYNC';
$endDate = date('Y-m-d');

$summary = fxSkRunAllAccounts($conn1, $conn2, $endDate, $user);

$totalJurnal = 0;
$totalInsert = 0;
$totalUpdate = 0;
$totalHapus = 0; // jurnal FX yang selisihnya sudah 0 -> dihapus
$errors = [];
$perAccount = [];

foreach ($summary as $acc) {
    if (isset($acc['error'])) {
        $errors[] = $acc['account'] . ': ' . $acc['error'];
        continue;
    }
    $count = count($acc['created']);
    $totalJurnal += $count;
    foreach ($acc['created'] as $c) {
        if ($c['action'] === 'insert') {
            $totalInsert++;
        } elseif ($c['action'] === 'delete') {
            $totalHapus++;
        } else {
            $totalUpdate++;
        }
    }
    $perAccount[] = [
        'account' => $acc['account'],
        'count'   => $count,
    ];
}


// ------------------------------------------------------------- AP & AR --
// Dua-duanya berbentuk sama: hitung seluruh rentang, lalu post dalam satu
// transaksi. Yang beda cuma mesinnya, jadi dirangkai lewat satu daftar.
$ringkas = [];

$bagian = [
    ['kode' => 'ap', 'nama' => 'AP', 'kolom' => 'forex_ap',
     'migrasi' => 'db_migrate_LIVE_20261124_forex_ap_coa.sql',
     'siap' => 'fxApSiap', 'hitung' => 'fxApHitung', 'post' => 'fxApPost', 'awal' => FXAP_MIN_DATE],
    ['kode' => 'ar', 'nama' => 'AR', 'kolom' => 'forex_ar',
     'migrasi' => 'db_migrate_LIVE_20261124_forex_ar_coa.sql',
     'siap' => 'fxArSiap', 'hitung' => 'fxArHitung', 'post' => 'fxArPost', 'awal' => FXAR_MIN_DATE],
];

foreach ($bagian as $b) {
    $hasilBagian = ['insert' => 0, 'update' => 0, 'removed' => 0, 'closed' => [], 'tanpa_coa' => []];
    try {
        if (!call_user_func($b['siap'], $conn1)) {
            // Kode sudah naik tapi migrasinya belum dijalankan - dikatakan
            // terang-terangan, jangan sampai terbaca sebagai "tidak ada selisih".
            throw new Exception('kolom mastercoa_v2.' . $b['kolom'] . ' belum ada - jalankan ' . $b['migrasi'] . ' dulu');
        }

        $hitung = call_user_func($b['hitung'], $conn1, $b['awal'], $endDate);

        if (!empty($hitung['dokumen'])) {
            $post = call_user_func($b['post'], $conn1, $conn2, $hitung, $user);
            if (!$post['ok']) {
                throw new Exception($post['message']);
            }
            foreach ($post['dokumen'] as $d) {
                if ($d['baris'] == 0) {
                    $hasilBagian['removed']++;        // dokumen basi, barisnya dihapus
                } elseif ($d['aksi'] === 'insert') {
                    $hasilBagian['insert']++;
                } else {
                    $hasilBagian['update']++;
                }
            }
        }

        // Tanggal yang ada selisihnya tapi periodenya sudah ditutup - harus
        // kelihatan, bukan hilang diam-diam.
        $tutup = [];
        foreach ($hitung['baris'] as $r) {
            if (!empty($r['periode_tutup'])) { $tutup[substr($r['tanggal'], 0, 7)] = true; }
        }
        ksort($tutup);
        $hasilBagian['closed'] = array_keys($tutup);

        // Khusus AR: faktur yang COA-nya tidak ketemu di jurnal.
        if (!empty($hitung['tanpa_coa'])) {
            foreach ($hitung['tanpa_coa'] as $pcx => $vx) {
                $hasilBagian['tanpa_coa'][] = $pcx . ' ' . number_format($vx, 2, ',', '.') . ' USD';
            }
        }

        $hasilBagian['ok'] = true;
    } catch (Throwable $e) {
        $hasilBagian['ok'] = false;
        $hasilBagian['message'] = $e->getMessage();
        $errors[] = $b['nama'] . ': ' . $e->getMessage();
    }
    $ringkas[$b['kode']] = $hasilBagian;
}

// --------------------------------------------------- amortisasi PREPAID --
// Salinan alur bagian PREPAID di sync_selisih_kurs_scheduler.php. Dibungkus
// try/catch sendiri seperti AP & AR, jadi kalau prepaid bermasalah hasil bank,
// AP dan AR yang sudah tersimpan tidak ikut batal.
//
// DUA BEDA YANG DISENGAJA dgn tiga bagian di atas:
//
//   1. BATASNYA KEMARIN, bukan $endDate (hari ini). Beban sebuah hari baru
//      jatuh sesudah harinya lewat - aturan yang sama dipakai scheduler, satu
//      tempat: ppd_amo_sampai(). Jadi menekan tombol ini jam berapa pun hari
//      ini TIDAK akan menjurnal hari ini.
//   2. Tanggal yang periodenya sudah ditutup TIDAK dilewati, tapi DIGESER ke
//      periode Open terdekat. Revaluasi kurs menghitung ulang seluruh saldo
//      jadi hari yang dilewati sembuh sendiri; amortisasi tidak - hari yang
//      dilewati berarti beban yang hilang selamanya. Pergeseran itu dikirim
//      balik sbg peringatan supaya kelihatan, bukan terjadi diam-diam.
//
// Aman diulang: hari yang sudah terjurnal dilewati (kunci reff_doc +
// reff_date), jadi menekan tombolnya sepuluh kali tidak menggandakan apa pun.
$ppd = ['ok' => false, 'sampai' => '', 'hari' => 0, 'baris' => 0, 'nilai' => 0,
        'dokumen' => [], 'sudah' => 0, 'reg' => 0, 'warning' => []];
try {
    require __DIR__ . '/prepaid_amo_functions.php';

    if (!ppd_amo_siap($conn1)) {
        // Kode sudah naik tapi migrasinya belum dijalankan - dikatakan
        // terang-terangan, jangan sampai terbaca sebagai "tidak ada amortisasi".
        throw new Exception('tabel ap_prepaid_reg_h / ap_prepaid_reg_d belum ada - jalankan db_migrate_LIVE_20261127_prepaid_expense.sql dulu');
    }

    $ppdSampai      = ppd_amo_sampai();
    $ppd['sampai']  = date('d-M-Y', strtotime($ppdSampai));
    $hasilPpd       = ppd_amo_hitung($conn1, $ppdSampai);
    $ppd['warning'] = $hasilPpd['peringatan'];

    if (empty($hasilPpd['reg'])) {
        $ppd['ok'] = true;                 // tidak ada registrasi = bukan kegagalan
    } else {
        $postPpd = ppd_amo_post($conn1, $hasilPpd, $user);
        if (!$postPpd['ok']) {
            throw new Exception($postPpd['message']);
        }
        $dok = [];
        foreach ($postPpd['reg'] as $r) {
            $ppd['reg']++;
            if ($r['hari'] == 0) { $ppd['sudah']++; continue; }
            $ppd['hari'] += $r['hari'];
            /* ppd_amo_post() SUDAH meringkas daftar nomornya untuk log: kalau
               lebih dari satu ia jadi array(pertama, '... terakhir'). Awalan
               '... ' itu dibuang di sini - kalau tidak, nomornya masuk daftar
               sbg "... PE/NAG/1226/00006" dan terbaca seperti nomor dokumen
               yang aneh di layar. Yang tersisa: nomor pertama & terakhir yang
               sungguhan, dan itu memang yang berguna dilihat. */
            foreach ($r['doc'] as $d) {
                $dok[ltrim((string) $d, '. ')] = true;
            }
            // Bulan yang periodenya tutup - jurnalnya menumpuk di tanggal
            // lain, dan itu harus kelihatan.
            foreach ($r['geser'] as $bln => $ke) {
                $ppd['warning'][] = $r['no_reg'] . ' ' . $bln . ' periode tutup, digeser ke ' . $ke;
            }
        }
        ksort($dok);
        $ppd['dokumen'] = array_keys($dok);
        $ppd['baris']   = $postPpd['baris'];
        $ppd['nilai']   = round($postPpd['nilai'], 2);
        $ppd['ok']      = true;
    }
} catch (Throwable $e) {
    $ppd['ok']      = false;
    $ppd['message'] = $e->getMessage();
    $errors[]       = 'PREPAID: ' . $e->getMessage();
}

echo json_encode([
    'ok'           => empty($errors),
    'end_date'     => date('d-M-Y', strtotime($endDate)),
    'total_jurnal' => $totalJurnal,
    'total_insert' => $totalInsert,
    'total_update' => $totalUpdate,
    'total_hapus'  => $totalHapus,
    'per_account'  => $perAccount,
    'ap'           => $ringkas['ap'],
    'ar'           => $ringkas['ar'],
    'prepaid'      => $ppd,
    'errors'       => $errors,
]);

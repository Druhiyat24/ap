<?php
/* ============================================================================
   PREPAID EXPENSE - PENYIMPANAN REGISTRASI

   Dipanggil AJAX dari prepaid_registration_form.php. Jawabannya JSON.

   aksi = 'simpan' -> tambah / ubah registrasi + rincian bebannya
   aksi = 'cancel' -> batalkan registrasi

   TIDAK MEMBUAT JURNAL (diubah 3 Des 2026 - lihat blok "TIDAK ADA JURNAL" di
   bawah). Berkas ini cuma menyimpan registrasinya; yang mengkredit COA
   prepaid nanti jurnal amortisasi HARIAN.

   HANYA DUA status: Post dan Cancel (diputuskan pemakai 27 Nov 2026).
   Membatalkan MEMBEBASKAN Bank Out-nya - dokumen itu muncul lagi sbg calon
   di form Create. Yang menjamin bukan kode ini, melainkan UNIQUE KEY
   (no_bankout, no_coa, aktif) di tabelnya: kolom `aktif` jadi NULL sendiri
   saat status 'Cancel', dan dua NULL tidak dianggap sama.

   ------------------------------------------------------------- PENJAGANYA
   SEMUA pemeriksaan di layar DIULANG di sini. Layar bisa dilewati (tombol
   dihidupkan lewat console, permintaan dikirim langsung), jadi sisi server
   tidak boleh percaya apa pun yang datang:

     - Bank Out-nya harus benar-benar ada & mendebit COA prepaid itu
     - nilainya diambil ULANG dari jurnal, BUKAN dari yang dikirim layar
     - tanggal mulai/akhir harus masuk akal
     - tiap baris: COA beban harus yang wajib cost center, cost center harus
       sah untuk grup COA itu + profit center-nya (keterangan OPSIONAL)
     - jumlah pembagian harus PAS dgn nilai registrasinya

   Semuanya dibungkus SATU transaksi: kalau ada satu saja yang gagal,
   tidak ada yang tersimpan sebagian.
   ============================================================================ */
/* DUA tingkat, bukan satu: berkas ini ada di module/AP/, sedangkan conn.php
   ada di akar ap_dev/conn/. Sama persis dgn get_coa_wajib_cc.php di folder
   ini. __DIR__ dipakai supaya tidak bergantung pada direktori kerja PHP. */
require __DIR__ . '/../../conn/conn.php';
session_start();

/* Jawabannya JSON. Peringatan PHP yang nyasar ke keluaran akan merusaknya -
   jadi keluaran ditahan dulu, lalu dibuang tepat sebelum JSON dikirim.
   Tanpa ini satu notice saja membuat layar melaporkan "Server did not answer
   properly" padahal datanya tersimpan. */
ob_start();
require __DIR__ . '/prepaid_lib.php';
/* ppd_amo_hapus() - membuang jurnal amortisasi harian milik registrasi ini
   waktu registrasinya diubah / dibatalkan, supaya diposting ulang dgn angka
   yang baru oleh scheduler. Berkas yang sama dipakai scheduler-nya sendiri. */
require __DIR__ . '/prepaid_amo_functions.php';

function jawab($ok, $pesan, $judul = '')
{
    if (ob_get_level()) { ob_end_clean(); }   // buang peringatan yang nyasar
    header('Content-Type: application/json');
    echo json_encode(array('ok' => $ok, 'pesan' => $pesan, 'judul' => $judul));
    exit;
}

$user = isset($_SESSION['username']) ? $_SESSION['username']
      : (isset($_SESSION['user']) ? $_SESSION['user'] : '');
if ($user === '') { jawab(false, 'Session expired. Please sign in again.'); }

if (!ppd_tabel_ada($conn1)) {
    jawab(false, 'Table <code>ap_prepaid_reg_h</code> does not exist yet. Run the migration first.');
}

$aksi    = isset($_POST['aksi']) ? $_POST['aksi'] : '';
$no_reg  = isset($_POST['no_reg']) ? trim($_POST['no_reg']) : '';
$doc     = isset($_POST['doc']) ? trim($_POST['doc']) : '';
$coa     = isset($_POST['coa']) ? trim($_POST['coa']) : '';
/* ppd_tgl_in() menerima "2026-11-01" MAUPUN "01 Nov 2026" dan selalu
   mengembalikan Y-m-d. Layarnya memang sudah mengubah sendiri sebelum
   mengirim (ymd() di prepaid_registration_form.php), tapi berkas ini tidak
   boleh bergantung pada itu - ia bisa dipanggil langsung. */
$reg_tgl = ppd_tgl_in(isset($_POST['reg_tgl']) ? $_POST['reg_tgl'] : '');
$start   = ppd_tgl_in(isset($_POST['start']) ? $_POST['start'] : '');
$end     = ppd_tgl_in(isset($_POST['end']) ? $_POST['end'] : '');
$rows    = isset($_POST['rows']) ? json_decode($_POST['rows'], true) : array();
if (!is_array($rows)) $rows = array();

if (!in_array($aksi, array('simpan', 'cancel'), true)) { jawab(false, 'Unknown action.'); }

/* ------------------------------------------------------------- HAK AKSES
   DI SINI penjaganya, bukan cuma di layar. Tombol yang disembunyikan hanya
   menyembunyikan tombol - berkas ini bisa dipanggil langsung.

   Dua peran terpisah, lihat PPD_HAK_EDIT di prepaid_lib.php:
     ubah   (aksi simpan + nomor registrasi sudah ada) -> perlu peran Edit
     cancel                                            -> perlu peran Cancel

   CREATE SENGAJA TIDAK DIJAGA di sini - yang diminta pemakai cuma dua tombol
   Edit & Cancel; membuat registrasi baru tetap ikut menurole 157 yang
   membuka menunya. */
if ($aksi === 'cancel' && !ppd_boleh_cancel($conn1)) {
    jawab(false, 'You do not have access to cancel a prepaid registration.', 'Not allowed');
}
if ($aksi === 'simpan' && $no_reg !== '' && !ppd_boleh_edit($conn1)) {
    jawab(false, 'You do not have access to edit a prepaid registration.', 'Not allowed');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $reg_tgl)) { $reg_tgl = date('Y-m-d'); }

/* ====================================================================== CANCEL
   Dikerjakan paling awal: tidak perlu membaca jurnal atau memeriksa rincian,
   cukup nomor registrasinya. Rincian bebannya SENGAJA tidak dihapus - supaya
   masih bisa dilihat apa yang dulu dibatalkan. */
if ($aksi === 'cancel') {
    if ($no_reg === '') { jawab(false, 'Registration number is required.'); }
    $n = ppd_esc($conn1, $no_reg);

    $q = mysqli_query($conn1, "SELECT status FROM ap_prepaid_reg_h WHERE no_reg = '$n' LIMIT 1");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    if (!$r) { jawab(false, 'Registration not found.'); }
    if ($r['status'] === 'Cancel') { jawab(false, 'This registration is already cancelled.'); }

    /* ------------------------------------------------- PENJAGA PERIODE TUTUP
       Tidak bisa dibatalkan kalau jurnalnya sudah masuk buku yang DITUTUP
       (diminta pemakai 3 Des 2026: "ngga bisa cancel kalau sudah closing").

       Alasannya: membatalkan registrasi berarti membuang jurnalnya, dan
       membuang baris dari periode tertutup sama saja membongkar buku itu.
       Sebelum ini sisa barisnya cuma dilaporkan di pesan - akibatnya ada
       registrasi ber-status Cancel yang bebannya masih jalan di buku besar,
       keadaan yang tidak bisa dijelaskan ke siapa pun. Lebih baik ditolak
       terang-terangan, lengkap dengan jalan keluarnya. */
    $beku = ppd_amo_periksa_beku($conn1, $no_reg);
    if ($beku['n'] > 0) {
        jawab(false,
            'This registration cannot be cancelled. <b>' . $beku['n'] . '</b> of its journal '
          . 'line(s) are in a closed period (<b>' . htmlspecialchars(implode(', ', $beku['bulan']))
          . '</b>), and a closed book cannot be reopened.'
          . '<br><br>Reverse those lines with a memorial journal instead, or reopen the '
          . 'period first if that is still allowed.',
            'Period already closed');
    }

    /* SATU TRANSAKSI - status dan jurnalnya harus hilang bersama-sama.
       Kalau statusnya jadi Cancel tapi jurnalnya tertinggal, nomor Bank
       Out-nya bebas lagi dan pendaftaran berikutnya akan MENGGANDAKAN
       bebannya di buku besar.

       Sejak 3 Des 2026 registrasi memang tidak lagi membuat jurnal, jadi
       biasanya tidak ada yang perlu dibuang di sini. Pembersihnya TETAP
       dipasang karena ada dua hal yang masih bernomor sama dgn
       registrasinya: jurnal lama buatan aturan sebelumnya, dan nanti jurnal
       amortisasi harian. Dua-duanya ikut hilang begitu registrasinya
       dibatalkan - itu memang yang diminta pemakai ("kalau ada update untuk
       regis nya berarti jurnal nya pun akan otomatis terupdate"). */
    mysqli_query($conn1, 'START TRANSACTION');

    $ok = mysqli_query($conn1,
        "UPDATE ap_prepaid_reg_h
            SET status = 'Cancel',
                update_by = '" . ppd_esc($conn1, $user) . "',
                update_date = '" . date('Y-m-d H:i:s') . "'
          WHERE no_reg = '$n'");
    $salah = $ok ? '' : mysqli_error($conn1);

    /* Jurnalnya dipindah ke tbl_list_journal_cancel lalu dihapus - pola yang
       sama dengan cancelcashout.php, jadi dokumen batal tetap bisa dilihat. */
    if ($salah === '' && !ppd_hapus_jurnal($conn1, $no_reg, true)) {
        $salah = mysqli_error($conn1);
    }

    /* Jurnal amortisasi hariannya ikut dibatalkan - asetnya memang sudah
       tidak ada, jadi tidak boleh ada beban yang jatuh lagi. Barisnya DISALIN
       dulu ke tbl_list_journal_cancel baru dihapus (ppd_amo_hapus dgn
       $ke_cancel = true), jadi apa yang dibatalkan tetap bisa dilihat -
       pola yang sama dengan cancelcashout.php.

       Tidak ada lagi urusan periode tutup di sini: penjaga di atas sudah
       menolak pembatalan kalau ada satu saja baris di buku yang ditutup. */
    $amo_batal = array('hapus' => 0, 'beku' => 0, 'salah' => '');
    if ($salah === '') {
        $amo_batal = ppd_amo_hapus($conn1, $no_reg, true);
        if ($amo_batal['salah'] !== '') { $salah = $amo_batal['salah']; }
    }

    if ($salah !== '') {
        mysqli_query($conn1, 'ROLLBACK');
        jawab(false, 'Could not cancel: ' . htmlspecialchars($salah));
    }
    mysqli_query($conn1, 'COMMIT');

    $pesan = '<b>' . htmlspecialchars($no_reg) . '</b> cancelled. '
           . 'Bank Out number is free again, and no amortization will be '
           . 'posted for it any more.';
    /* Rincian berapa baris jurnal yang dipindah ke tabel dokumen batal TIDAK
       ditulis di sini (diminta pemakai 3 Des 2026). Itu urusan dalam, bukan
       yang perlu dibaca orang saat membatalkan; penjelasannya ada di
       menu-docs. $amo_batal tetap dipakai - galatnya yang penting, bukan
       hitungannya. */
    jawab(true, $pesan, 'Registration cancelled');
}

if ($doc === '' || $coa === '') { jawab(false, 'Bank Out number is required.'); }

$d = ppd_esc($conn1, $doc);
$c = ppd_esc($conn1, $coa);

/* --------------------------------------------------------- SUMBER DI JURNAL
   Nilainya dibaca ULANG dari jurnal, tidak dipercayakan ke layar. Kalau
   dokumennya tidak ada / tidak mendebit COA itu, berhenti di sini. */
/* curr, rate dan nilai mata uang aslinya diambil dari BARIS JURNAL COA
   PREPAID-NYA SENDIRI, dan itu memang yang benar - jangan dipindah ke
   b_bankout_h.

   Sempat diubah 3 Des 2026 karena sebuah dokumen USD terbaca sbg IDR di Sub
   Ledger, lalu DIBATALKAN pemakai di hari yang sama: "sudah betul, saya salah
   di bank out nya itu". Dokumen USD yang benar menulis SELURUH barisnya dalam
   mata uang aslinya - sisi bank MAUPUN sisi lawannya - jadi baris prepaid
   sebuah dokumen USD seharusnya berisi curr USD, rate kursnya, dan debit
   dalam USD. Kalau di Sub Ledger ada dokumen USD yang tampil IDR, yang perlu
   dibetulkan BANK OUT-NYA, bukan menu ini. */
$q = mysqli_query($conn1,
    "SELECT MIN(tgl_journal) tgl, MAX(reff_doc) pv, MAX(profit_center) pc,
            MAX(curr) curr, MAX(rate) rate,
            SUM(debit) amt, SUM(debit_idr) amt_idr,
            GROUP_CONCAT(keterangan SEPARATOR ' | ') ket
       FROM tbl_list_journal
      WHERE no_journal = '$d' AND no_coa = '$c'
        AND no_journal LIKE 'BK/%' AND debit_idr > 0 AND status <> 'Cancel'");
$src = $q ? mysqli_fetch_assoc($q) : null;
if (!$src || $src['amt_idr'] === null || (float)$src['amt_idr'] <= 0) {
    jawab(false, 'That Bank Out number has no prepaid line in the journal.');
}

$amt_idr = round((float)$src['amt_idr'], 2);
$pc      = $src['pc'];

/* ------------------------------------------------- SUDAH TERDAFTAR BELUM
   UNIQUE KEY (no_bankout, no_coa) sudah menjaga di basis data, tapi
   diperiksa di sini juga supaya pesannya enak dibaca. */
$q = mysqli_query($conn1,
    "SELECT no_reg FROM ap_prepaid_reg_h
      WHERE no_bankout = '$d' AND no_coa = '$c' AND status <> 'Cancel' LIMIT 1");
$ada = $q ? mysqli_fetch_assoc($q) : null;
if ($ada && $ada['no_reg'] !== $no_reg) {
    jawab(false, 'This Bank Out and prepaid COA are already registered as <b>'
               . htmlspecialchars($ada['no_reg']) . '</b>.');
}

/* ======================================================================= SIMPAN */

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
    jawab(false, 'Start and end of amortization are required.');
}
$hari = ppd_hari($start, $end);
/* End < Start ditolak di sini. ppd_hari() mengembalikan 0 untuk rentang
   terbalik (dan 1 kalau mulai = selesai, satu hari penuh), jadi "$hari < 1"
   tepat menangkap end yang lebih awal dari start - tidak lebih, tidak kurang.
   Layarnya memakai aturan yang sama: tombol Save mati dgn pesan yang sama
   persis (lihat hitung() di prepaid_registration_form.php). Dipastikan ulang
   atas permintaan pemakai 4 Des 2026 ("pastikan end tidak kurang dari start"). */
if ($hari < 1)      { jawab(false, 'End of amortization must not be before the start.'); }
if ($hari > 3660)   { jawab(false, 'Amortization period is longer than 10 years.'); }
if (!count($rows))  { jawab(false, 'At least one expense allocation row is required.'); }

/* ------------- RENTANG YANG SUDAH TERSENTUH PERIODE TUTUP TIDAK BOLEH DIGESER
   Diminta pemakai 4 Des 2026: "edit dibatasi saja tidak bisa start - end
   amortisasi nya sudah closing ya".

   Yang DIBATASI cuma kedua tanggal itu. Alokasi dan keterangannya tetap boleh
   diubah: nilai yang sudah masuk periode tutup tidak dibongkar, dan rumus
   penyembuh diri di scheduler menambal selisihnya di hari-hari berikutnya
   sampai totalnya pas lagi. Menggeser Start atau End lain ceritanya - ia
   mengubah nilai HARIAN seluruh rentangnya, termasuk hari yang sudah terkunci
   di buku, dan tidak ada hari sisa yang bisa menambal itu.

   DIPERIKSA SEBELUM transaksi dibuka, jadi penolakan tidak meninggalkan apa
   pun yang separuh tersimpan. Aturannya ppd_rentang_beku() - fungsi yang SAMA
   dipakai form untuk mematikan kedua kotak tanggalnya, supaya yang terkunci di
   layar sama persis dgn yang ditolak di sini. */
if ($no_reg !== '') {
    $n0 = ppd_esc($conn1, $no_reg);
    $q0 = mysqli_query($conn1,
        "SELECT start_date, end_date FROM ap_prepaid_reg_h WHERE no_reg = '$n0' LIMIT 1");
    $r0 = $q0 ? mysqli_fetch_assoc($q0) : null;
    if ($r0) {
        $bk0 = ppd_rentang_beku($conn1, $r0['start_date'], $r0['end_date']);
        if ($bk0['beku'] && ($start !== (string)$r0['start_date'] || $end !== (string)$r0['end_date'])) {
            jawab(false,
                'Start and end of amortization can no longer be changed. This schedule already '
              . 'reaches into a closed period (<b>' . htmlspecialchars(implode(', ', $bk0['bulan']))
              . '</b>), and moving either date would change the daily amount of days that are '
              . 'already in the closed books.'
              . '<br><br>Current schedule: <b>' . date('d M Y', strtotime($r0['start_date']))
              . '</b> &ndash; <b>' . date('d M Y', strtotime($r0['end_date'])) . '</b>.'
              . '<br>The expense allocation and the description can still be changed.',
                'Period already closed');
        }
    }
}

/* Pemeriksaan tiap baris + penyeimbangan pembagiannya ada di pustaka
   (ppd_periksa_rincian) - supaya bisa diuji sendiri terhadap salinan basis
   data, dan supaya jalan masuk lain nanti tinggal memanggilnya. */
$periksa = ppd_periksa_rincian($conn1, $amt_idr, $pc, $rows);
if (!$periksa['ok']) { jawab(false, $periksa['pesan']); }
$bersih = $periksa['rows'];

/* ----------------------------------------------------------- SATU TRANSAKSI */
mysqli_query($conn1, 'START TRANSACTION');

$now  = date('Y-m-d H:i:s');
$u    = ppd_esc($conn1, $user);
/* KETERANGAN KEPALA - HANYA dari kotak Description yang diisi pemakai.

   TIDAK PERNAH diambil dari keterangan jurnal Bank Out-nya. Dua aturan
   sebelumnya sudah dibatalkan pemakai 4 Des 2026:
     - sampai pagi itu, keterangan DISALIN OTOMATIS dari jurnal Bank Out
       (GROUP_CONCAT keterangan baris prepaid-nya);
     - lalu sempat jadi "yang diketik dipakai, kalau dikosongkan kembali ke
       keterangan Bank Out".
   Dua-duanya dibuang: "keterangan jangan ambil lagi dari yang Bank out nya".
   Akibatnya kelihatan di buku besar - keterangan jurnal amortisasi jadi
   "AMORTISASI PAR/NAG/1126/00001" saja, bukan "... TES UANG SEWA" yang ikut
   terbawa dari dokumen Bank Out uji.

   Jadi KOSONG BERARTI KOSONG. Baris jurnalnya tidak jadi tanpa penjelasan:
   ppd_amo_ket() tetap menuliskan kata AMORTISASI dan nomor registrasinya, dan
   nomor registrasi itulah yang menghubungkan baris ke dokumen sumbernya
   (reff_doc tetap nomor Bank Out di tiap baris).

   Batas 2000 huruf sama dgn sebelumnya, dan kotaknya pun ber-maxlength 2000. */
$ket_in = isset($_POST['ket']) ? trim((string)$_POST['ket']) : '';
$ket  = ppd_esc($conn1, mb_substr($ket_in, 0, 2000));
$tglb = $src['tgl'] ? "'" . ppd_esc($conn1, $src['tgl']) . "'" : 'NULL';
$pvb  = "'" . ppd_esc($conn1, $src['pv']) . "'";
$gagal = '';

/* Potongan SET/VALUES kolom `sumber`, SELALU 'BANKOUT' di sini: yang lewat
   layar ini memang selalu Bank Out sejak cut-off. Saldo awal ber-sumber
   'SALDO AWAL' ditulis langsung ke tabelnya lewat SQL, tidak pernah lewat
   berkas ini.

   Ditulis sbg potongan, bukan ditanam di query-nya, karena kolomnya baru ada
   sesudah migrasi 3 Des 2026 dijalankan - di basis data yang belum, kolomnya
   dilewati dan registrasi tetap tersimpan seperti biasa. */
$sm_set = ppd_sa_siap($conn1) ? " sumber='BANKOUT'," : '';
$sm_kol = ppd_sa_siap($conn1) ? ' sumber,' : '';
$sm_val = ppd_sa_siap($conn1) ? " 'BANKOUT'," : '';

if ($no_reg !== '') {
    /* ---- UBAH ---- */
    $n = ppd_esc($conn1, $no_reg);
    $ok = mysqli_query($conn1,
        "UPDATE ap_prepaid_reg_h SET
            reg_date='" . ppd_esc($conn1, $reg_tgl) . "',
            no_bankout='$d',$sm_set bankout_date=$tglb, reff_doc=$pvb,
            profit_center='" . ppd_esc($conn1, $pc) . "', no_coa='$c',
            curr='" . ppd_esc($conn1, $src['curr']) . "', rate=" . (float)$src['rate'] . ",
            amount=" . (float)$src['amt'] . ", amount_idr=$amt_idr,
            start_date='" . ppd_esc($conn1, $start) . "', end_date='" . ppd_esc($conn1, $end) . "',
            days=$hari, status='Post', keterangan='$ket',
            update_by='$u', update_date='$now'
          WHERE no_reg='$n'");
    if (!$ok) { $gagal = mysqli_error($conn1); }
    /* Rincian lama dihapus lalu ditulis ulang - lebih sederhana & lebih
       aman daripada mencocokkan baris satu per satu, dan masih di dalam
       transaksi yang sama. */
    if ($gagal === '' && !mysqli_query($conn1, "DELETE FROM ap_prepaid_reg_d WHERE no_reg='$n'")) {
        $gagal = mysqli_error($conn1);
    }
    /* JURNALNYA DIBUANG, TIDAK DITULIS ULANG (3 Des 2026).

       Baris jurnal yang bernomor sama dgn registrasinya dihapus lurus -
       tidak dipindah ke tabel dokumen batal, karena ini pengubahan, bukan
       pembatalan. Dulu di bawah ditulis lagi dgn nilai baru; sekarang tidak
       ada yang ditulis, karena jurnalnya BUKAN lagi milik registrasi
       melainkan dibangun harian dari jadwalnya.

       Itulah yang membuat "ubah registrasi -> jurnalnya ikut berubah"
       berjalan sendiri: jadwalnya dihitung dari registrasi, bukan disimpan,
       jadi nilai baru langsung dipakai tugas harian berikutnya; hari-hari
       yang sudah terposting dibuang di sini supaya ikut dibangun ulang. */
    if ($gagal === '' && !ppd_hapus_jurnal($conn1, $no_reg, false)) {
        $gagal = mysqli_error($conn1);
    }
    /* Jurnal amortisasi harian yang sudah terposting ikut dibuang, supaya
       dibangun ulang dari angka yang baru. Hari yang ada di periode TUTUP
       TIDAK dibongkar - jumlahnya dilaporkan di pesan Save. Nilainya tidak
       hilang: ppd_amo_hitung() menambal selisihnya di hari berikutnya yang
       diposting (rumus penyembuh diri, lihat kepala berkasnya). */
    if ($gagal === '') {
        $amo = ppd_amo_hapus($conn1, $no_reg, false);
        if ($amo['salah'] !== '') { $gagal = $amo['salah']; }
    }
    /* Sesudah dibuang, yang tersisa cuma hari di periode tutup. Kalau RENTANG
       amortisasinya baru saja dipendekkan atau digeser, sebagian hari itu bisa
       jatuh di luar rentang yang baru - bebannya sudah telanjur masuk buku
       yang tidak boleh dibongkar. Diperiksa di sini supaya bisa dikatakan di
       pesan Save; angkanya sendiri sudah diperhitungkan scheduler di sisa
       hari, jadi totalnya tetap berhenti tepat di nilai alokasinya. */
    if ($gagal === '' && $amo['beku'] > 0) {
        $amo_luar = ppd_amo_luar_rentang($conn1, $no_reg, $start, $end);
    }
    $nr = $no_reg;
    $judul = 'Registration updated';
} else {
    /* ---- TAMBAH ---- */
    $nr = ppd_nomor_baru($conn1, $reg_tgl, $pc ? $pc : 'NAG');
    $ok = mysqli_query($conn1,
        "INSERT INTO ap_prepaid_reg_h
          (no_reg, reg_date, no_bankout,$sm_kol bankout_date, reff_doc, profit_center, no_coa,
           curr, rate, amount, amount_idr, start_date, end_date, days, status,
           keterangan, create_by, create_date)
         VALUES
          ('" . ppd_esc($conn1, $nr) . "', '" . ppd_esc($conn1, $reg_tgl) . "', '$d',$sm_val $tglb, $pvb,
           '" . ppd_esc($conn1, $pc) . "', '$c',
           '" . ppd_esc($conn1, $src['curr']) . "', " . (float)$src['rate'] . ",
           " . (float)$src['amt'] . ", $amt_idr,
           '" . ppd_esc($conn1, $start) . "', '" . ppd_esc($conn1, $end) . "', $hari,
           'Post', '$ket', '$u', '$now')");
    if (!$ok) { $gagal = mysqli_error($conn1); }
    $judul = 'Registration saved';
}

if ($gagal === '') {
    $n = ppd_esc($conn1, $nr);
    foreach ($bersih as $i => $b) {
        $ok = mysqli_query($conn1,
            "INSERT INTO ap_prepaid_reg_d
              (no_reg, urut, coa_exp, no_cc, alloc_mode, input_val, amount_idr, keterangan)
             VALUES
              ('$n', " . ($i + 1) . ", '" . ppd_esc($conn1, $b['exp']) . "',
               '" . ppd_esc($conn1, $b['cc']) . "', '" . $b['mode'] . "',
               " . (float)$b['v'] . ", " . (float)$b['amt'] . ",
               '" . ppd_esc($conn1, $b['note']) . "')");
        if (!$ok) { $gagal = mysqli_error($conn1); break; }
    }
}

/* ========================================================= TIDAK ADA JURNAL
   Registrasi TIDAK membuat jurnal apa pun. Diminta pemakai 3 Des 2026:
   "pas regis kita perbaiki jangan buat jurnal dulu nanti jurnal nya kan
   dibuat generate per amortisasi harian nya".

   ALASANNYA, supaya tidak ada yang mengembalikannya tanpa sengaja:

   COA prepaid-nya SUDAH didebit oleh jurnal Bank Out-nya (BK/...) - itu
   memang transaksi pembayarannya: Dr Prepaid / Cr Bank. Kalau registrasi
   ikut mengkredit COA itu SEKALIGUS di tanggal Start Amortization (aturan
   27 Nov - 2 Des 2026), saldo prepaid di buku besar langsung nol padahal
   bebannya baru jatuh sedikit-sedikit tiap hari. Subledger-nya tidak akan
   pernah cocok dgn buku besar, dan laporan laba-rugi bulan itu menanggung
   beban yang seharusnya tersebar beberapa bulan.

   Yang mengkredit COA prepaid nanti jurnal amortisasi HARIAN - satu jurnal
   per hari sebesar amortisasi hari itu, dibuat tugas terjadwal tengah malam
   dgn angka dari ppd_jadwal(), jadwal yang sama dipakai menu Amortization
   Schedule & Sub Ledger. Menunya belum dibuat (menu Automatic Journal).

   "UBAH REGISTRASI -> JURNALNYA IKUT BERUBAH" karena itu berjalan sendiri:
   jadwalnya DIHITUNG dari registrasi, tidak disimpan di mana pun. Nilai
   baru langsung dipakai tugas harian berikutnya, dan hari-hari yang sudah
   terposting dibuang di cabang UBAH di atas supaya ikut dibangun ulang.

   PERIODE TUTUP tidak lagi memblokir penyimpanan - tidak ada jurnal yang
   ditulis di sini, jadi tidak ada yang bisa menyusup ke buku yang sudah
   ditutup. Yang tinggal cuma pemberitahuan di pesan Save, supaya pemakai
   tahu hari-hari awal itu nanti tidak bisa dijurnal di tanggalnya sendiri. */

if ($gagal !== '') {
    mysqli_query($conn1, 'ROLLBACK');
    jawab(false, 'Nothing was saved: ' . htmlspecialchars($gagal));
}

mysqli_query($conn1, 'COMMIT');

/* ====================== JURNALNYA TIDAK DIBANGUN DI SINI LAGI (4 Des 2026)
   Diminta pemakai: "ketika create atau ketika edit tidak langsung membentuk
   jurnal tapi jurnal akan terbentuk saat schedule jalan".

   Ini MEMBATALKAN aturan 3 Des 2026 ("bisa ngga disini langsung saja update
   jurnal nya ... biar user ngga perlu nunggu sampai malam"), waktu Save
   memanggil ppd_amo_hitung() + ppd_amo_post() untuk registrasi yang baru
   disimpan, lengkap dgn penjaga waktu 400 hari.

   YANG TETAP DIKERJAKAN DI SINI: MEMBUANG jurnal lama waktu registrasinya
   diubah (ppd_hapus_jurnal + ppd_amo_hapus di atas). Itu bukan membentuk
   jurnal - itu melepas hari-hari yang angkanya sudah basi supaya scheduler
   menghitungnya ulang. Kalau pembuangan ini ikut dihapus, registrasi yang
   diubah akan punya dua lapis jurnal: angka lama yang tidak pernah dicabut
   dan angka baru di atasnya.

   Penjalannya: tugas terjadwal jam 00:00 (sync_selisih_kurs_scheduler.php),
   atau prepaid_amo_run.php kalau mau dijalankan sekarang. Sejak 4 Des 2026
   satu dokumen memuat SEMUA registrasi yang jatuh di hari & profit center yang
   sama (PE/NAG/1226/00001), jadi membangun jurnal satu registrasi sendirian
   saat Save memang sudah tidak masuk akal lagi - dokumennya milik bersama. */
$amo_sampai = ppd_amo_sampai();

/* Pesannya sengaja pendek - diminta pemakai 30 Nov 2026. Yang tidak boleh
   hilang: pemberitahuan kalau Start Amortization-nya jatuh di periode yang
   sudah DITUTUP. Registrasinya tetap tersimpan - cuma jurnal harian untuk
   hari-hari itu tidak akan bisa diposting di tanggalnya sendiri, dan ini
   satu-satunya tempat pemakai bisa tahu. Dibaca lewat closing_check(),
   penjaga yang sama dipakai Bank In/Out & Memorial Journal. */
$pesan = '<b>' . htmlspecialchars($nr) . '</b> &middot; Rp ' . number_format($amt_idr)
       . ' &middot; ' . $hari . ' days &middot; ' . count($bersih) . ' row(s).';

/* Soal jurnalnya: yang ditulis apa yang AKAN terjadi, dan hanya itu - Save
   tidak lagi memposting apa pun (4 Des 2026). Tetap disebut supaya pemakai
   tidak menunggu jurnal yang tidak akan muncul sampai scheduler jalan, dan
   disebut SAMPAI TANGGAL BERAPA supaya "kenapa hari ini belum terjurnal"
   terjawab sendiri (batasnya H-1, lihat ppd_amo_sampai). */
$pesan .= '<br>Amortization journal will be created by the nightly scheduled run'
        . ' (up to ' . date('d M Y', strtotime($amo_sampai)) . ').';

/* Peringatan dari mesinnya sendiri (hari di luar rentang, penutup sisa
   jadwal, kelebihan yang perlu jurnal balik manual). Ditampilkan apa adanya
   - ini satu-satunya tempat pemakai melihatnya kalau ia tidak membaca log
   scheduler. */
if (isset($amo_hitung) && count($amo_hitung['peringatan'])) {
    foreach ($amo_hitung['peringatan'] as $w) {
        $pesan .= '<br><small>' . htmlspecialchars($w) . '</small>';
    }
}

/* Baris yang ada di periode TUTUP tidak ikut dibangun ulang. Bulannya
   disebut, bukan cuma jumlah barisnya - "3 baris di periode tutup" tidak bisa
   ditindaklanjuti siapa pun, "Nov 2026" bisa langsung dicocokkan ke bukunya. */
if (isset($amo) && $amo['beku'] > 0) {
    $pesan .= '<br><small>' . $amo['beku'] . ' line(s) in a closed period ('
            . htmlspecialchars(implode(', ', $amo['bulan_beku']))
            . ') were kept and not rebuilt.';
    if (isset($amo_luar) && $amo_luar['n'] > 0) {
        $pesan .= ' ' . $amo_luar['n'] . ' of those day(s), worth Rp '
                . number_format($amo_luar['nilai'], 2)
                . ', now fall outside the new amortization period.';
    }
    $pesan .= ' The difference is carried into the remaining days, so the total '
            . 'still ends exactly on the allocated amount.</small>';
}
$ck = closing_check($conn1, $start);
if (empty($ck['ok'])) {
    $pesan .= '<br><small>Start of amortization is in a closed period.</small>';
}
jawab(true, $pesan, $judul);

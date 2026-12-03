<?php
/* ============================================================================
   PREPAID EXPENSE - ASSET REGISTRATION (FORM TAMBAH / UBAH / LIHAT)

   Menu: Accounting > Prepaid Expense > Asset Registration > Create
   Hak akses: menurole id 157 'Acct - Prepaid Expense'

   Tiga keadaan, satu berkas:
     tanpa parameter        -> tambah baru
     ?no=PAR/...            -> ubah
     ?no=PAR/...&lihat=1    -> lihat saja (semua isian dikunci)

   ---------------------------------------------------------------- BENTUKNYA
   SATU kartu (seperti menu Create Bank Out): kepala di atas, grid rincian di
   bawah. Pemakai HANYA memilih Bank Out - Prepaid COA, Profit Center,
   Currency dan Rate ikut sendiri dari jurnal Bank Out-nya.

   Transaksinya RUPIAH. Nilai mata uang asli & kursnya ikut disimpan karena
   laporan Subledger nanti pakai USD, tapi yang dibagi ke baris beban selalu
   Total Amount (IDR).

   COA beban ada di TIAP BARIS (bukan di kepala), dan hanya COA yang WAJIB
   cost center yang ditawarkan. Dropdown Cost Center menyusut mengikuti grup
   COA bebannya - aturannya disalin dari cc.php, bukan dikarang.
   ============================================================================ */
include '../header.php';
require __DIR__ . '/prepaid_lib.php';

$siap  = ppd_tabel_ada($conn1);
$no    = isset($_GET['no']) ? trim($_GET['no']) : '';
$lihat = !empty($_GET['lihat']);

$lama = ($siap && $no !== '') ? ppd_satu($conn1, $no) : null;
if ($no !== '' && !$lama) { $no = ''; }       // nomornya tidak ada - perlakukan sbg baru
$ubah = ($lama !== null);
if (!$ubah) { $lihat = false; }
$kunci = $lihat;

$HARI_INI  = date('Y-m-d');
$EXP_COA   = $siap ? ppd_coa_beban($conn1) : array();
$CC_LIST   = $siap ? ppd_cost_center($conn1) : array();

/* Nomor berikutnya cuma untuk ditampilkan. Nomor yang BENAR dibuat ulang
   saat menyimpan, di dalam transaksi - supaya dua orang yang menyimpan
   berbarengan tidak mendapat nomor yang sama. */
$NO_TAMPIL = $ubah ? $lama['no_reg'] : ($siap ? ppd_nomor_baru($conn1, $HARI_INI, 'NAG') : PPD_AWALAN . '/NAG/…');

/* Daftar calon Bank Out TIDAK diambil di sini - query-nya ditulis langsung
   di tempat dropdown-nya (cari "QUERY BANK OUT" di bawah), mengikuti cara
   menu lain seperti bankreport.php. Dua variabel ini diisi oleh loop di
   sana, lalu dipakai lagi oleh JavaScript di bagian paling bawah. */
$CALON = array();   // data tiap pilihan, dikirim ke JavaScript
$pilih_awal = -1;   // pilihan mana yang aktif saat halaman dibuka (mode ubah)

/* SUMBER KEDUA: saldo awal yang di-inject akuntansi (ap_prepaid_saldo_awal).
   Dibaca di SINI, bukan di tempat dropdown-nya, karena label dan placeholder
   kotaknya ikut berubah kalau daftarnya ternyata kosong - selama belum ada
   saldo awal yang di-inject, layarnya tetap persis seperti sebelumnya dan
   tidak ada kata "Opening Balance" di mana pun.

   Dokumen milik registrasi yang sedang diubah ikut dikecualikan, sama seperti
   $kecuali di query Bank Out - tanpa itu pilihannya sendiri hilang begitu
   form edit dibuka. */
$SA_CALON = $siap ? ppd_sa_calon($conn1, $ubah ? $lama['no_bankout'] : '',
                                         $ubah ? $lama['no_coa'] : '') : array();
$ADA_SA   = count($SA_CALON) > 0;
?>
<link rel="stylesheet" href="../css/app-skin-form.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin-form.css'); ?>">
<link rel="stylesheet" href="../css/app-loading.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-loading.css'); ?>">
<link rel="stylesheet" href="../css/app-ftr-list.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-ftr-list.css'); ?>">

<style>
.ppd-num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }

/* Kotak rincian baris Bank Out (read-only). Keterangannya TIDAK dipotong
   elipsis - di situlah periode amortisasinya tertulis. */
.ppd-asal { background:#f6f9ff; border:1px solid #e2eafc; border-radius:10px;
            padding:10px 12px; font-size:12.5px; line-height:1.65; color:#334155; margin-bottom:4px; }
.ppd-asal table { width:100%; margin:0; }
.ppd-asal td { padding:3px 0; border:0; vertical-align:top; }
.ppd-asal td.ppd-num { width:160px; font-weight:600; color:#0f172a; }
.ppd-asal tr.ppd-kep td { padding-bottom:6px; font-weight:700; color:#1e3a8a; }
.ppd-asal tr.ppd-jml td { border-top:1px solid #dbe6fb; padding-top:6px; font-weight:700; color:#1e3a8a; }

/* Isian yang diisi sendiri oleh sistem - dibedakan supaya tidak dikira bisa diketik. */
.ppd-auto { background:#f8fafc !important; }

/* ---- Grid rincian beban ---- */
.ppd-grid { width:100%; }
.ppd-grid th { white-space:nowrap; }
.ppd-grid td { vertical-align:middle; }
.ppd-grid .form-control { font-size:12px; height:31px; }
.ppd-grid td.ppd-num { font-weight:600; }
.ppd-grid .select2-container { font-size:12px; }
.ppd-grid .select2-container--bootstrap4 .select2-selection--single { height:31px; }
.ppd-grid .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered { line-height:29px; }
.ppd-grid .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow { height:29px; }

.ppd-sisa { font-size:13px; font-weight:800; }
.ppd-sisa.is-pas   { color:#15724a; }
.ppd-sisa.is-belum { color:#b3312c; }

/* Isian wajib yang masih kosong. Tandanya baru dipasang SESUDAH Bank Out
   dipilih - kalau dari awal, form kosong langsung merah semua dan tanda
   merahnya kehilangan arti. */
.ppd-kosong { border-color:#e3a0a0 !important; background:#fff8f8 !important; }
.ppd-wajib  { font-size:11.5px; font-weight:600; color:#b3312c; margin-top:3px; }

.ppd-lbl { font-size:11px; font-weight:700; letter-spacing:.06em; text-transform:uppercase;
           color:#64748b; margin-bottom:6px; }

/* Bagian rincian diredupkan selama Bank Out belum dipilih - supaya jelas
   urutan pengisiannya, tidak ada yang diisi dari tengah. */
.ppd-mati { opacity:.45; pointer-events:none; }

/* Deretan tombol di kepala Expense Allocation. flex-wrap supaya di layar
   sempit ketiganya turun rapi, bukan menyundul keluar kartu. */
.ppd-alat { display:flex; gap:8px; flex-wrap:wrap; }

/* Pengatur halaman baris alokasi. Bentuknya sengaja sederhana - ini bukan
   DataTables, cuma menyembunyikan baris yang bukan halamannya (lihat pager()). */
.ppd-pager { display:flex; justify-content:space-between; align-items:center;
             flex-wrap:wrap; gap:8px; padding:8px 4px 2px; }
.ppd-pager-kabar { font-size:12px; color:#64748b; }
.ppd-pager-tombol { display:flex; gap:4px; flex-wrap:wrap; }
.ppd-pager-tombol button { border:1px solid #cbd5e1; background:#fff; color:#334155;
             border-radius:6px; min-width:30px; padding:3px 8px; font-size:12px; line-height:1.4; }
.ppd-pager-tombol button:hover:not(:disabled) { background:#eef2ff; border-color:#a5b4fc; }
.ppd-pager-tombol button:disabled { opacity:.45; cursor:default; }
.ppd-pager-tombol button.is-kini { background:#1d4ed8; border-color:#1d4ed8; color:#fff; font-weight:600; }
/* Halaman yang memuat baris belum lengkap - kalau tidak ditandai, barisnya
   tersembunyi dan pemakai tidak tahu kenapa tombol Save mati. */
.ppd-pager-tombol button.is-kurang { border-color:#ef4444; color:#b91c1c; font-weight:600; }
.ppd-pager-tombol button.is-kurang.is-kini { background:#b91c1c; border-color:#b91c1c; color:#fff; }
</style>

<!-- MAIN -->
<div class="container-fluid mt-3 p-3">

<?php if (!$siap) { ?>
  <div class="alert alert-danger py-2 px-3 mb-3" style="font-size:12.5px; border-radius:10px;">
    <b>Not ready</b> &mdash; table <code>ap_prepaid_reg_h</code> does not exist yet.
    Run <code>module/AP/db_migrate_LIVE_20261127_prepaid_expense.sql</code> first.
  </div>
<?php } ?>

  <div class="ftl-card mb-3">
    <div class="ftl-head">
      <span class="ftl-head-icon"><i class="fa fa-<?php echo $ubah ? 'pencil' : 'plus-square-o'; ?>" aria-hidden="true"></i></span>
      <div>
        <h1><?php echo $lihat ? 'View' : ($ubah ? 'Edit' : 'Create'); ?> Prepaid Asset Registration</h1>
        <span class="ftl-crumb">Accounting &rsaquo; Prepaid Expense &rsaquo; Asset Registration &rsaquo;
          <?php echo $lihat ? 'View' : ($ubah ? 'Edit' : 'Create'); ?></span>
      </div>
    </div>

    <div class="ftl-body">

      <!-- ------------------------------------------------------- KEPALA
           SEMUA isian col-xl-3 - empat sekolom, lebarnya sama persis, tepinya
           lurus dari atas ke bawah. Dua belas isian = 3 baris penuh.

           EMPAT isian TIDAK DIPILIH, ikut sendiri dari Bank Out-nya: Prepaid
           COA, Profit Center, Currency, Rate. Diperiksa ke produksi: 47 dari
           47 Bank Out prepaid cuma punya SATU COA prepaid. -->
      <div class="form-row">

        <div class="col-12 col-sm-6 col-md-3 mb-2">
          <label class="form-label"><b>Registration No.</b></label>
          <input type="text" class="form-control form-control-sm ppd-auto" readonly
                 value="<?php echo htmlspecialchars($NO_TAMPIL); ?>">
        </div>

        <div class="col-12 col-sm-6 col-md-2 mb-2">
          <label class="form-label"><b>Registration Date</b></label>
          <!-- Skin tanggal yang dipakai seluruh aplikasi (class "tanggal" +
               bootstrap-datepicker, format "dd M yyyy") - sama dgn halaman
               daftar & Amortization Schedule. Yang DIKIRIM ke server tetap
               Y-m-d; pengubahannya di ymd(), satu tempat saja. -->
          <input type="text" class="form-control form-control-sm tanggal" id="ppd-reg-tgl" autocomplete="off"
                 value="<?php echo date('d M Y', strtotime($ubah ? $lama['reg_date'] : $HARI_INI)); ?>" <?php echo $kunci ? 'disabled' : ''; ?>>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-2">
          <label class="form-label"><b>Profit Center</b></label>
          <input type="text" class="form-control form-control-sm ppd-auto" id="ppd-pc" readonly value="">
        </div>

        <div class="col-md-3 mb-2"></div>

        <div class="col-12 col-sm-6 col-xl-3 mb-2">
          <!-- Label & placeholder ikut daftarnya: selama belum ada saldo awal
               yang di-inject, bunyinya tetap "Bank Out No." seperti dulu. -->
          <label class="form-label"><b><?php echo $ADA_SA ? 'Source Document' : 'Bank Out No.'; ?></b></label>
          <select class="form-control form-control-sm app-select2" id="ppd-doc" <?php echo $kunci ? 'disabled' : ''; ?>>
            <option value="">-- Select <?php echo $ADA_SA ? 'Source Document' : 'Bank Out Number'; ?> --</option>
            <?php
            /* ================================================ QUERY BANK OUT
               Yang ditawarkan = Bank Out yang MENDEBIT COA prepaid dan
               BELUM TERDAFTAR. Empat syaratnya:

                 1. COA-nya COA prepaid. Daftarnya dibaca dari KATEGORI di
                    master COA (ppd_coa_in -> category 5 "BIAYA DIBAYAR
                    DIMUKA"), bukan dari awalan nomor - supaya COA baru ikut
                    sendiri.
                 2. Bank Out-nya sudah Post / Approved (ppd_syarat_bankout).
                    Draft & Cancel tidak boleh didaftarkan.
                 3. BELUM TERDAFTAR - inilah penjaganya: LEFT JOIN ke
                    ap_prepaid_reg_h, lalu "h.id IS NULL". Registrasi yang
                    statusnya Cancel sengaja TIDAK ikut menghalangi, jadi
                    dokumennya bebas lagi.
                 4. Tanggalnya >= cut-off.

               Satuannya (Bank Out x COA prepaid), bukan per baris jurnal:
               kalau satu dokumen punya dua baris ber-COA prepaid yang sama,
               nilainya DIJUMLAHKAN jadi satu pilihan.

               Saat MENGUBAH, dokumen yang sedang diubah memang sudah
               terdaftar - itu dikecualikan lewat $kecuali, kalau tidak
               dropdown-nya kosong dan datanya kelihatan hilang.

               Pilihan & data untuk JavaScript dibuat dalam SATU loop, sama
               seperti cara bankreport.php mengisi dropdown Account-nya. */
            if ($siap) {
                /* Nama panjangnya cuma untuk DITAMPILKAN. Dibaca sebagai peta
                   terpisah, BUKAN di-JOIN ke query di bawah: query itu memakai
                   SUM(), jadi kalau masternya punya nomor kembar barisnya
                   berlipat dan nilainya ikut salah. Yang DISIMPAN tetap
                   kodenya - profit center 'NAG' dan nomor COA. */
                $PC_NAMA = array();
                $qpc = mysqli_query($conn1,
                    "SELECT kode_pc, CONCAT(id_pc, ' - ', nama_pc) tampil
                       FROM master_pc");
                while ($qpc && $p = mysqli_fetch_assoc($qpc)) {
                    $PC_NAMA[$p['kode_pc']] = $p['tampil'];
                }
                $COA_NAMA = ppd_coa_prepaid($conn1);

                $coa_in = ppd_coa_in($conn1);
                $syarat = ppd_syarat_bankout('j');
                $kecuali = '';
                if ($ubah) {
                    $kecuali = " OR (j.no_journal = '" . ppd_esc($conn1, $lama['no_bankout']) . "'
                                 AND j.no_coa     = '" . ppd_esc($conn1, $lama['no_coa']) . "')";
                }

                /* curr, rate dan nilainya diambil dari BARIS JURNAL COA
                   prepaid-nya sendiri - lihat catatan panjang di
                   prepaid_registration_simpan.php: dokumen USD yang benar
                   menulis seluruh barisnya dalam mata uang aslinya, jadi
                   kalau yang muncul di sini IDR padahal dokumennya USD,
                   yang keliru Bank Out-nya. */
                $sql = "SELECT j.no_journal doc, j.tgl_journal tgl,
                               MAX(j.reff_doc) pv, MAX(j.profit_center) pc,
                               j.no_coa coa, j.curr, MAX(j.rate) rate,
                               SUM(j.debit) amt, SUM(j.debit_idr) amt_idr
                          FROM tbl_list_journal j
                          LEFT JOIN ap_prepaid_reg_h h
                                 ON h.no_bankout = j.no_journal
                                AND h.no_coa     = j.no_coa
                                AND h.status    <> 'Cancel'
                         WHERE j.no_coa IN ($coa_in)
                           AND j.no_journal LIKE 'BK/%'
                           AND j.debit_idr > 0
                           AND j.status <> 'Cancel'
                           AND j.tgl_journal >= '" . ppd_esc($conn1, PPD_CUT_OFF) . "'
                           $syarat
                           AND (h.id IS NULL $kecuali)
                         GROUP BY j.no_journal, j.tgl_journal, j.no_coa, j.curr
                         ORDER BY j.tgl_journal DESC, j.no_journal";

                $qdoc = mysqli_query($conn1, $sql);
                $i = 0;
                /* Pilihannya dikumpulkan ke dalam teks dulu, tidak langsung
                   di-echo: kalau ada saldo awal, keduanya harus dibungkus
                   <optgroup> masing-masing, dan grup yang kosong tidak boleh
                   ikut tercetak. */
                $opt_bo = '';
                $opt_sa = '';
                while ($qdoc && $r = mysqli_fetch_assoc($qdoc)) {
                    $pilih = ($ubah && $r['doc'] === $lama['no_bankout'] && $r['coa'] === $lama['no_coa']);
                    if ($pilih) { $pilih_awal = $i; }

                    $opt_bo .= '<option value="' . $i . '"' . ($pilih ? ' selected' : '') . '>'
                             . htmlspecialchars($r['doc']) . ' &middot; ' . htmlspecialchars($r['coa'])
                             . '</option>';

                    /* Dipakai JavaScript untuk mengisi kepala & kotak rincian
                       begitu pilihannya diganti. */
                    $r['rate']    = (float)$r['rate'];
                    $r['amt']     = (float)$r['amt'];
                    $r['amt_idr'] = (float)$r['amt_idr'];
                    $r['asal']    = ppd_asal($conn1, $r['doc'], $r['coa']);

                    /* Dua yang ini HANYA untuk dilihat. Yang dikirim waktu
                       menyimpan tetap $r['coa'] (nomornya saja), dan profit
                       center-nya dibaca ulang dari jurnal di sisi server -
                       jadi yang masuk tabel tetap 'NAG'. */
                    $r['coa_tampil'] = isset($COA_NAMA[$r['coa']])
                                     ? $r['coa'] . ' - ' . $COA_NAMA[$r['coa']]
                                     : $r['coa'];
                    $r['pc_tampil']  = isset($PC_NAMA[$r['pc']])
                                     ? $PC_NAMA[$r['pc']]
                                     : $r['pc'];
                    $CALON[] = $r;
                    $i++;
                }

                /* ======================================= PILIHAN SALDO AWAL
                   Bentuk datanya DIBUAT SAMA dgn calon Bank Out (doc, tgl,
                   pv, pc, coa, curr, rate, amt, amt_idr, asal, ...) supaya
                   JavaScript di bawah tidak perlu tahu sumbernya apa -
                   fungsi muat() yang sama mengisi kepala untuk keduanya.

                   Yang ditawarkan NOMOR BANK OUT-NYA SENDIRI, sama seperti
                   grup di atasnya - bedanya cuma dua: dokumennya lebih tua
                   dari cut-off, dan Total Amount-nya SISA saldo, bukan nilai
                   dokumen penuh. Nilai penuhnya ikut dibawa ('penuh') supaya
                   kotak rincian bisa menunjukkan keduanya - kalau cuma
                   sisanya yang kelihatan, orang akan mengira menu ini salah
                   membaca dokumennya. */
                foreach ($SA_CALON as $s) {
                    $pilih = ($ubah && $s['no_bankout'] === $lama['no_bankout']
                                    && $s['no_coa'] === $lama['no_coa']);
                    if ($pilih) { $pilih_awal = $i; }

                    $opt_sa .= '<option value="' . $i . '"' . ($pilih ? ' selected' : '') . '>'
                             . htmlspecialchars($s['no_bankout']) . ' &middot; ' . htmlspecialchars($s['no_coa'])
                             . '</option>';

                    $ket_sa = $s['keterangan'];
                    if (trim($ket_sa) === '') { $ket_sa = 'Opening balance ' . $s['no_bankout']; }

                    $CALON[] = array(
                        'doc'        => $s['no_bankout'],
                        'tgl'        => $s['tgl'],
                        'pv'         => $s['pv'],
                        'pc'         => $s['pc'],
                        'coa'        => $s['no_coa'],
                        'curr'       => $s['curr'],
                        'rate'       => $s['rate'],
                        'amt'        => $s['sisa_ocy'],
                        'amt_idr'    => $s['sisa_idr'],
                        'asal'       => array(array('ket'     => $ket_sa,
                                                    'amt'     => $s['sisa_ocy'],
                                                    'amt_idr' => $s['sisa_idr'])),
                        'coa_tampil' => isset($COA_NAMA[$s['no_coa']])
                                      ? $s['no_coa'] . ' - ' . $COA_NAMA[$s['no_coa']]
                                      : $s['no_coa'],
                        'pc_tampil'  => isset($PC_NAMA[$s['pc']])
                                      ? $PC_NAMA[$s['pc']]
                                      : $s['pc'],
                        'sumber'     => 'SALDO AWAL',
                        'penuh'      => $s['penuh_idr'],
                    );
                    $i++;
                }

                /* Dicetak sekarang. Tanpa saldo awal, hasilnya sama persis
                   dgn sebelumnya - daftar datar tanpa <optgroup>. */
                if ($opt_sa === '') {
                    echo $opt_bo;
                } else {
                    if ($opt_bo !== '') { echo '<optgroup label="Bank Out">' . $opt_bo . '</optgroup>'; }
                    echo '<optgroup label="Opening Balance">' . $opt_sa . '</optgroup>';
                }
            }
            ?>
          </select>
        </div>

        <div class="col-12 col-sm-6 col-md-2 mb-2">
          <label class="form-label"><b>Method</b></label>
          <input type="text" class="form-control form-control-sm ppd-auto" id="ppd-method" readonly value="Straight line / actual days">
        </div>

        <div class="col-12 col-sm-6 col-md-3 mb-2">
          <label class="form-label"><b>Prepaid COA</b></label>
          <input type="text" class="form-control form-control-sm ppd-auto" id="ppd-coa" readonly value="">
        </div>

        <div class="col-md-3 mb-2"></div>

        <!-- Currency, Rate dan Amount (Currency) TIDAK DITAMPILKAN lagi -
             kotaknya dibuang pemakai 27 Nov 2026 dari tata letak ini.

             Tetap ada sebagai isian TERSEMBUNYI, bukan dihapus, karena:
               - nilainya tetap DISIMPAN ke ap_prepaid_reg_h (curr, rate,
                 amount) - laporan Subledger nanti memakai USD;
               - JavaScript di bawah tetap mengisinya saat Bank Out dipilih;
                 kalau elemennya hilang, pengisiannya diam-diam tidak terjadi
                 dan tidak ada pesan apa pun yang muncul.

             Isinya cuma untuk dilihat (nilai yang disimpan tetap dibaca ulang
             dari jurnal di sisi server), jadi aman walau tersembunyi. -->
        <input type="hidden" id="ppd-curr" value="">
        <input type="hidden" id="ppd-rate" value="">
        <input type="hidden" id="ppd-total-curr" value="0">

        <!-- Yang DIBAGI ke baris beban selalu yang ini - transaksinya IDR. -->
        <div class="col-12 col-sm-6 col-md-3 mb-2">
          <label class="form-label"><b>Total Amount (IDR)</b></label>
          <input type="text" class="form-control form-control-sm ppd-auto text-right" id="ppd-total" readonly value="0">
        </div>

        <div class="col-12 col-sm-6 col-md-2 mb-2">
          <label class="form-label"><b>Start Amortization <span class="text-danger">*</span></b></label>
          <input type="text" class="form-control form-control-sm tanggal" id="ppd-start" required autocomplete="off"
                 placeholder="Start Date"
                 value="<?php echo ($ubah && $lama['start_date']) ? date('d M Y', strtotime($lama['start_date'])) : ''; ?>" <?php echo $kunci ? 'disabled' : ''; ?>>
        </div>

        <div class="col-12 col-sm-6 col-md-2 mb-2">
          <label class="form-label"><b>End Amortization <span class="text-danger">*</span></b></label>
          <input type="text" class="form-control form-control-sm tanggal" id="ppd-end" required autocomplete="off"
                 placeholder="End Date"
                 value="<?php echo ($ubah && $lama['end_date']) ? date('d M Y', strtotime($lama['end_date'])) : ''; ?>" <?php echo $kunci ? 'disabled' : ''; ?>>
        </div>

        <div class="col-12 col-sm-6 col-md-1 mb-2">
          <label class="form-label"><b>Duration</b></label>
          <input type="text" class="form-control form-control-sm ppd-auto" id="ppd-hari" readonly value="-">
        </div>

      </div>

      <!-- Rincian baris Bank Out. SEMBUNYI sampai dokumennya dipilih - supaya
           tidak ada kotak kosong berisi kalimat ajakan di layar awal. -->
      <div id="ppd-asal-wrap" style="display:none;">
        <div class="ppd-asal" id="ppd-asal"></div>
      </div>

      <hr style="border-color:#eef2f7;">

      <!-- ------------------------------------------------------ RINCIAN -->
      <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
        <div class="ppd-lbl" style="margin:0;">Expense Allocation</div>
        <?php if (!$kunci) { ?>
        <!-- Alokasi bisa puluhan baris; mengisinya satu per satu lewat Add Row
             tidak masuk akal. Templatnya dibuat di halaman ini juga, lengkap
             dgn daftar COA & cost center yang SAH untuk Bank Out yang sedang
             dipilih - supaya pemakai tidak perlu menebak kodenya. -->
        <div class="ppd-alat">
          <button type="button" class="app-btn app-btn-excel app-btn-sm" id="ppd-template">
            <i class="fa fa-download" aria-hidden="true"></i> Template
          </button>
          <button type="button" class="app-btn app-btn-primary app-btn-sm" id="ppd-unggah">
            <i class="fa fa-upload" aria-hidden="true"></i> Upload
          </button>
          <button type="button" class="app-btn app-btn-success app-btn-sm" id="ppd-tambah">
            <i class="fa fa-plus" aria-hidden="true"></i> Add Row
          </button>
          <input type="file" id="ppd-berkas" accept=".xlsx,.xls,.csv" style="display:none;">
        </div>
        <?php } ?>
      </div>

      <div id="ppd-blok" class="<?php echo $ubah ? '' : 'ppd-mati'; ?>">
        <div class="ftl-tblwrap">
          <table class="table ftl-tbl ppd-grid">
            <thead>
              <tr>
                <th style="width:40px;text-align:center;">#</th>
                <th style="min-width:300px;">Expense COA</th>
                <th style="min-width:260px;">Cost Center</th>
                <th style="min-width:110px;">Method</th>
                <th style="min-width:110px;">Input Value</th>
                <th class="ppd-num">Percentage</th>
                <th class="ppd-num">Amount (IDR)</th>
                <th style="min-width:210px;">Description</th>
                <th class="ppd-num">Daily Avg.</th>
                <th style="text-align:center;">&nbsp;</th>
              </tr>
            </thead>
            <tbody id="ppd-isi"></tbody>
            <tfoot>
              <tr>
                <th colspan="5" style="text-align:right;background:#f8fafc;color:#1e3a8a;">Total</th>
                <th class="ppd-num" style="background:#f8fafc;color:#1e3a8a;" id="ppd-t-pct">0.00%</th>
                <th class="ppd-num" style="background:#f8fafc;color:#1e3a8a;" id="ppd-t-amt">0</th>
                <th style="background:#f8fafc;"></th>
                <th class="ppd-num" style="background:#f8fafc;color:#1e3a8a;" id="ppd-t-day">0</th>
                <th style="background:#f8fafc;"></th>
              </tr>
            </tfoot>
          </table>
        </div>
        <!-- Pengatur halaman baris alokasi. Kosong sampai barisnya lebih dari
             satu halaman - lihat pager() di bawah. -->
        <div class="ppd-pager" id="ppd-pager" style="display:none;">
          <div class="ppd-pager-kabar" id="ppd-pager-kabar"></div>
          <div class="ppd-pager-tombol" id="ppd-pager-tombol"></div>
        </div>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap mt-3" style="gap:10px;">
        <div>
          <div class="ppd-sisa is-belum" id="ppd-sisa">Unallocated: Rp 0</div>
          <!-- Alasan tombol Save masih mati. Tanpa ini tombolnya cuma diam. -->
          <div class="ppd-wajib" id="ppd-pesan-tgl" style="display:none;"></div>
        </div>
        <div class="ftl-actions">
          <a href="prepaid_registration.php" class="app-btn app-btn-danger app-btn-sm">
            <i class="fa fa-arrow-left" aria-hidden="true"></i> Back
          </a>
          <?php /* Tombol Cancel Registration DIBUANG dari form (diminta pemakai
                   3 Des 2026: "cancel di menu edit dihilangkan saja, jadi hanya
                   di tampilan depan/list-nya saja"). Membatalkan registrasi
                   tempatnya di daftar - di situ orang melihat semuanya sekaligus
                   dan tahu mana yang dibatalkannya. Di dalam form, tombol merah
                   itu berdampingan dgn Save dan gampang tertukar.
                   Endpoint-nya TIDAK dicabut: prepaid_registration_simpan.php
                   tetap melayani aksi 'cancel' karena daftarnya memanggil
                   endpoint yang sama. */ ?>
          <?php if (!$kunci) { ?>
          <button type="button" class="app-btn app-btn-primary app-btn-sm" id="ppd-simpan" disabled>
            <i class="fa fa-save" aria-hidden="true"></i> Save &amp; Register
          </button>
          <?php } ?>
        </div>
      </div>

    </div>
  </div>

</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/select2.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/bootstrap-datepicker.js"></script>
<script language="JavaScript" src="../css/4.1.1/sweetalert2@11.js"></script>
<!-- Pembaca/penulis berkas Excel. header.php TIDAK memuat pustaka JS apa pun -
     tiap halaman memuat sendiri yang dipakainya. -->
<script language="JavaScript" src="../css/4.1.1/xlsx.full.min.js"></script>

<script>
var CALON  = <?php echo json_encode($CALON); ?>;
var EXP    = <?php echo json_encode($EXP_COA); ?>;
var CCS    = <?php echo json_encode($CC_LIST); ?>;
var AWAL   = <?php echo $ubah ? json_encode($lama['rincian']) : '[]'; ?>;
var UBAH   = <?php echo $ubah ? 'true' : 'false'; ?>;
var KUNCI  = <?php echo $kunci ? 'true' : 'false'; ?>;
var NO_REG = <?php echo json_encode($ubah ? $lama['no_reg'] : ''); ?>;

$(function () {

    var amt = 0;        // Total Amount (IDR) - dasar pembagian
    var pc  = '';       // profit center Bank Out-nya - penyaring cost center
    var kini = null;
    var urut = 0;
    var PPD_PER_HAL = 10;   // baris alokasi per halaman - lihat pager()
    var ppdHalaman  = 1;

    function uang(n) { return Math.round(n).toLocaleString('en-US'); }
    function esc(s)  { return $('<i>').text(s == null ? '' : s).html(); }
    function tgl(s)  {
        var b = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        var d = String(s).split('-');
        return d[2] + ' ' + b[parseInt(d[1], 10) - 1] + ' ' + d[0];
    }

    function pasangSelect2($s) {
        var o = { width: '100%', dropdownParent: $('body') };
        if ($s.find('option').length < 8) { o.minimumResultsForSearch = Infinity; }
        $s.select2(o);
    }
    $('.app-select2').each(function () { pasangSelect2($(this)); });

    /* Skin tanggal yang sama dgn seluruh aplikasi - lihat cash-projection.php.
       Tanpa baris ini pustakanya memang termuat, tapi tidak terpasang ke kotak
       mana pun: kalendernya tidak pernah muncul dan tanggalnya jatuh ke format
       bawaan plugin (mm/dd/yyyy). */
    $('.tanggal').datepicker({ format: 'dd M yyyy', autoclose: true });

    /* ------------------------------------------------- Bank Out dipilih
       Tidak ada penyaring di atasnya - nomor Bank Out sudah unik. */
    $('#ppd-doc').on('change', function () {
        var i = $(this).val();
        if (i === '' || !CALON[i]) { kosongkan(); return; }
        muat(CALON[i], null);
    });

    /* Mengisi kepala + rincian dari sebuah calon. $rincian diisi hanya waktu
       halaman dibuka dalam mode ubah. */
    function muat(c, rincian) {
        kini = c;
        /* Dasar pembagiannya SELALU rupiah, walau dokumennya USD -
           transaksinya memang IDR. Nilai USD & kursnya cuma ikut tersimpan,
           untuk laporan Subledger nanti. */
        amt = Number(c.amt_idr);
        pc  = c.pc;

        /* Yang ditulis di kotaknya nama panjangnya - cuma untuk dilihat.
           Yang dipakai program tetap kodenya: c.coa yang dikirim waktu
           menyimpan, dan "pc" di atas (penyaring cost center) tetap 'NAG'. */
        $('#ppd-coa').val(c.coa_tampil);
        $('#ppd-pc').val(c.pc_tampil);
        $('#ppd-curr').val(c.curr);
        $('#ppd-rate').val(Number(c.rate).toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 }));
        $('#ppd-total-curr').val(uang(c.amt));
        $('#ppd-total').val(uang(amt));

        /* Kotak rincian Bank Out - supaya jelas Total Amount itu dari mana.
           Nilainya ditulis dalam RUPIAH supaya sejajar dgn Total Amount (IDR).

           Untuk saldo awal, kepalanya diberi tanda OPENING BALANCE dan nomor
           dokumen aslinya dilewati kalau kosong - saldo awal boleh tidak
           punya satu dokumen asli tunggal. */
        var kep = (c.sumber === 'SALDO AWAL' ? 'OPENING BALANCE · ' : '')
                + esc(c.doc) + ' · ' + tgl(c.tgl);
        if (c.pv) { kep += ' · ' + esc(c.pv); }
        if (c.curr !== 'IDR') {
            kep += ' · ' + esc(c.curr) + ' ' + uang(c.amt) + ' @ ' + uang(c.rate);
        }
        var isi = '<table><tr class="ppd-kep"><td>' + kep + '</td><td class="ppd-num"></td></tr>';
        $.each(c.asal, function (k, b) {
            isi += '<tr><td>' + esc(b.ket) + '</td><td class="ppd-num">' + uang(b.amt_idr) + '</td></tr>';
        });
        /* Saldo awal: nilai dokumen penuhnya ikut ditulis, supaya jelas Total
           Amount yang lebih kecil itu memang SISA - bukan salah baca. */
        if (c.sumber === 'SALDO AWAL' && Number(c.penuh) > 0) {
            isi += '<tr><td style="color:#92400e;">Document total &mdash; already amortized ' +
                   uang(Number(c.penuh) - Number(c.amt_idr)) + '</td>' +
                   '<td class="ppd-num" style="color:#92400e;">' + uang(c.penuh) + '</td></tr>';
        }
        if (c.asal.length > 1) {
            isi += '<tr class="ppd-jml"><td>Total &mdash; ' + esc(c.coa) + '</td>' +
                   '<td class="ppd-num">' + uang(amt) + '</td></tr>';
        }
        $('#ppd-asal').html(isi + '</table>');
        $('#ppd-asal-wrap').show();

        $('#ppd-blok').removeClass('ppd-mati');
        $('#ppd-isi').empty();
        urut = 0;
        ppdHalaman = 1;   // dokumen baru dimuat - mulai lagi dari halaman 1
        if (rincian && rincian.length) {
            $.each(rincian, function (k, d) {
                tambahBaris({ exp: d.coa_exp, cc: d.no_cc, mode: d.alloc_mode,
                              v: Number(d.input_val), note: d.keterangan });
            });
        } else {
            tambahBaris(null);
        }
        hitung();
    }

    function kosongkan() {
        amt = 0; pc = ''; kini = null; urut = 0;
        $('#ppd-coa, #ppd-pc, #ppd-curr, #ppd-rate').val('');
        $('#ppd-total, #ppd-total-curr').val('0');
        $('#ppd-asal').empty();
        $('#ppd-asal-wrap').hide();
        $('#ppd-blok').addClass('ppd-mati');
        $('#ppd-isi').empty();
        $('#ppd-hari').val('-');
        hitung();
    }

    /* ---------------------------------------------------------- hitungan */

    /* Jumlah hari INKLUSIF, sama dengan ppd_hari() di PHP. Kalau yang satu
       diubah, yang lain harus ikut. */
    /* Kotak tanggal MENAMPILKAN "01 Nov 2026", sedangkan hitungan hari dan
       server memakai "2026-11-01". Pengubahannya DI SATU TEMPAT ini saja -
       kalau disebar, cepat atau lambat ada satu titik yang terlewat dan
       tanggalnya tersimpan salah tanpa pesan apa pun.

       Bentuk Y-m-d yang masuk dibiarkan apa adanya, jadi fungsi ini aman
       dipanggil dua kali dan tetap bekerja kalau suatu saat kotaknya
       dikembalikan ke <input type="date">. */
    function ymd(v) {
        v = $.trim(v || '');
        if (v === '') { return ''; }
        if (/^\d{4}-\d{2}-\d{2}$/.test(v)) { return v; }
        var d = new Date(v);
        if (isNaN(d.getTime())) { return ''; }
        function p(x) { return (x < 10 ? '0' : '') + x; }
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
    }

    function hari() {
        var a = ymd($('#ppd-start').val()), b = ymd($('#ppd-end').val());
        if (!a || !b) { return 0; }
        var d = (Date.parse(b) - Date.parse(a)) / 86400000;
        return d < 0 ? 0 : Math.round(d) + 1;
    }

    function nilai($b) {
        var v = parseFloat($b.find('.ppd-input').val()) || 0;
        return $b.find('.ppd-mode').val() === 'Percentage' ? amt * v / 100 : v;
    }

    function hitung() {
        var n = hari(), total = 0, lengkap = true;
        $('#ppd-hari').val(n ? n + ' days' : '-');

        $('#ppd-isi tr').each(function () {
            var $b = $(this), v = nilai($b);
            total += v;
            $b.find('.ppd-pct').text(amt ? (v / amt * 100).toFixed(2) + '%' : '0.00%');
            $b.find('.ppd-amt').text(uang(v));
            $b.find('.ppd-day').text(n ? uang(v / n) : '0');

            /* Description TIDAK ikut diperiksa - pemakai minta 27 Nov 2026
               supaya opsional saja. Yang wajib cuma COA beban & cost center. */
            if (!$b.find('.ppd-exp').val() || !$b.find('.ppd-cc').val()) { lengkap = false; }
        });

        $('#ppd-t-pct').text(amt ? (total / amt * 100).toFixed(2) + '%' : '0.00%');
        $('#ppd-t-amt').text(uang(total));
        $('#ppd-t-day').text(n ? uang(total / n) : '0');

        /* Sisa harus NOL - kalau tidak, jurnal amortisasinya nanti tidak akan
           pernah menghabiskan saldo prepaid-nya. Toleransi 1 rupiah untuk
           pembulatan persen. Penjaga yang sama diulang di sisi server. */
        var sisa = amt - total, pas = amt > 0 && Math.abs(sisa) < 1;
        $('#ppd-sisa')
            .text('Unallocated: Rp ' + uang(amt ? sisa : 0))
            .toggleClass('is-pas', pas).toggleClass('is-belum', !pas);

        /* Start & End Amortization WAJIB (ditegaskan pemakai 30 Nov 2026).
           Penjaganya memang sudah ada - n == 0 mematikan tombol Save di
           baris bawah, dan server menolak dgn pesan yang sama persis - tapi
           dulu DIAM. Sekarang alasannya ditulis dan kotaknya diberi tanda.

           Tandanya baru muncul sesudah Bank Out dipilih (amt > 0): sebelum
           itu seluruh form memang belum bisa diisi, dan form kosong yang
           langsung merah semua cuma jadi gangguan. */
        var a = ymd($('#ppd-start').val()), b = ymd($('#ppd-end').val()), kabar = '';
        if (!a || !b)     { kabar = 'Start and end of amortization are required.'; }
        else if (n === 0) { kabar = 'End of amortization must not be before the start.'; }

        var tampak = amt > 0 && !KUNCI;
        $('#ppd-start').toggleClass('ppd-kosong', tampak && !a);
        $('#ppd-end').toggleClass('ppd-kosong', tampak && (!b || (!!a && n === 0)));
        $('#ppd-pesan-tgl').text(kabar).toggle(tampak && kabar !== '');

        $('#ppd-simpan').prop('disabled', KUNCI || !(pas && n > 0 && lengkap && $('#ppd-isi tr').length > 0));

        /* Halamannya disegarkan di sini, bukan di tiap tempat yang mengubah
           baris: hitung() SELALU dipanggil sesudah baris bertambah, berkurang
           atau berubah isinya. Satu titik, jadi tidak ada jalan yang lupa. */
        if (typeof pager === 'function') { pager(); }
    }

    /* ------------------------------------------------------ baris rincian */

    /* Cost center yang SAH untuk sebuah COA beban: grupnya harus salah satu
       grup milik COA itu, dan profit center-nya sama dgn Bank Out-nya.
       Aturan ini disalin dari cc.php, bukan karangan. */
    function ccUntuk(coa) {
        var def = null;
        $.each(EXP, function (i, e) { if (e.coa === coa) { def = e; return false; } });
        if (!def) { return []; }
        return $.grep(CCS, function (c) {
            return (!pc || c.pc === pc) && $.inArray(c.grup, def.grup) !== -1;
        });
    }

    function isiCc($b, pilih) {
        var $s = $b.find('.ppd-cc');
        var daftar = ccUntuk($b.find('.ppd-exp').val());

        if ($s.data('select2')) { $s.select2('destroy'); }
        $s.empty();

        if (!daftar.length) {
            $s.append('<option value="">-- choose expense COA first --</option>');
        } else {
            $s.append('<option value="">-- select cost center --</option>');
            $.each(daftar, function (i, c) {
                $s.append('<option value="' + esc(c.cc) + '"' + (c.cc === pilih ? ' selected' : '') + '>' +
                          esc(c.cc) + ' - ' + esc(c.nama) + '</option>');
            });
        }
        $s.select2({ width: '100%', dropdownParent: $('body') });
        if (KUNCI) { $s.prop('disabled', true); }
    }

    /* Menambah satu baris. select2 baru boleh dipasang SESUDAH barisnya masuk
       DOM - kalau sebelum, lebarnya salah hitung. Tiap select TANPA id -
       id kembar di halaman lama pernah bikin barisnya kosong. */
    function tambahBaris(a) {
        urut++;
        a = a || { exp: '', cc: '', mode: 'Percentage', v: 0, note: '' };

        var pil = '<option value="">-- select expense COA --</option>';
        $.each(EXP, function (i, e) {
            pil += '<option value="' + esc(e.coa) + '"' + (e.coa === a.exp ? ' selected' : '') + '>' +
                   esc(e.coa) + ' - ' + esc(e.nama) + '</option>';
        });

        var mati = KUNCI ? ' disabled' : '';
        var $tr = $(
          '<tr style="cursor:default;">' +
            '<td style="text-align:center;color:#94a3b8;" class="ppd-no">' + urut + '</td>' +
            '<td><select class="form-control form-control-sm ppd-exp"' + mati + '>' + pil + '</select></td>' +
            '<td><select class="form-control form-control-sm ppd-cc"' + mati + '></select></td>' +
            '<td><select class="form-control form-control-sm ppd-mode"' + mati + '>' +
                  '<option' + (a.mode === 'Percentage' ? ' selected' : '') + '>Percentage</option>' +
                  '<option' + (a.mode === 'Amount' ? ' selected' : '') + '>Amount</option>' +
                '</select></td>' +
            '<td><input type="number" min="0" step="0.01" class="form-control form-control-sm ppd-input text-right" value="' + a.v + '"' + mati + '></td>' +
            '<td class="ppd-num ppd-pct">0.00%</td>' +
            '<td class="ppd-num ppd-amt">0</td>' +
            '<td><input type="text" class="form-control form-control-sm ppd-note" value="' + esc(a.note) + '" placeholder="Optional"' + mati + '></td>' +
            '<td class="ppd-num ppd-day">0</td>' +
            '<td style="text-align:center;">' +
              '<a class="ftl-mini is-cancel ppd-hapus"' + (KUNCI ? ' style="opacity:.45;pointer-events:none;"' : '') + '>' +
              '<i class="fa fa-times" aria-hidden="true"></i></a>' +
            '</td>' +
          '</tr>');

        $('#ppd-isi').append($tr);
        $tr.find('.ppd-exp').select2({ width: '100%', dropdownParent: $('body') });
        if (KUNCI) { $tr.find('.ppd-exp').prop('disabled', true); }
        isiCc($tr, a.cc);
        return $tr;
    }

    function nomorUlang() {
        urut = 0;
        $('#ppd-isi tr').each(function () { $(this).find('.ppd-no').text(++urut); });
    }

    /* ==================================================== HALAMAN BARIS (10)
       Diminta pemakai 3 Des 2026: "pastikan paging per 10 ya jangan sampai
       full ke bawah, tapi ketika save walaupun terpaging tetap aman tersimpan".

       INI BUKAN DataTables, DAN ITU DISENGAJA. Baris yang bukan halamannya
       cuma DISEMBUNYIKAN (display:none) - seluruh <tr> tetap ada di DOM.
       Itulah yang membuat Save tetap utuh: kirim() dan hitung() membaca
       $('#ppd-isi tr'), jadi yang terbaca selalu SEMUA baris. Kalau
       barisnya dicopot dari DOM seperti yang dilakukan DataTables, yang
       tersimpan cuma halaman yang kebetulan sedang terbuka dan halaman
       lainnya hilang tanpa pesan apa pun - persis hal yang dikhawatirkan
       pemakai. Jadi JANGAN diganti DataTables tanpa ikut mengubah cara
       kirim() mengumpulkan barisnya.

       Nomor di kolom # tidak ikut diubah - ia nomor baris sebenarnya, bukan
       nomor urut di halaman, supaya pesan galat server ("Row 14: ...") masih
       bisa dicari orang. */
    function pager(ke) {
        var $baris = $('#ppd-isi tr');
        var jml = $baris.length;
        var hal = Math.max(1, Math.ceil(jml / PPD_PER_HAL));

        if (ke === 'akhir') { ppdHalaman = hal; }
        else if (typeof ke === 'number') { ppdHalaman = ke; }
        if (ppdHalaman > hal) { ppdHalaman = hal; }
        if (ppdHalaman < 1) { ppdHalaman = 1; }

        var mulai = (ppdHalaman - 1) * PPD_PER_HAL;
        var kurang = {};

        $baris.each(function (i) {
            var $b = $(this);
            $b.toggle(i >= mulai && i < mulai + PPD_PER_HAL);
            /* Halaman yang memuat baris belum lengkap ditandai - tanpa itu,
               baris yang bikin tombol Save mati bisa tersembunyi di halaman
               lain dan pemakai tidak punya petunjuk apa pun. */
            if (!$b.find('.ppd-exp').val() || !$b.find('.ppd-cc').val()) {
                kurang[Math.floor(i / PPD_PER_HAL) + 1] = true;
            }
        });

        if (hal <= 1) { $('#ppd-pager').hide(); return; }

        var akhir = Math.min(mulai + PPD_PER_HAL, jml);
        $('#ppd-pager-kabar').text('Row ' + (mulai + 1) + '-' + akhir + ' of ' + jml
                                 + ' — all rows are saved, not just this page');

        var t = '<button type="button" data-ke="prev"'
              + (ppdHalaman === 1 ? ' disabled' : '') + '>&laquo;</button>';
        for (var p = 1; p <= hal; p++) {
            t += '<button type="button" data-ke="' + p + '" class="'
               + (p === ppdHalaman ? 'is-kini ' : '')
               + (kurang[p] ? 'is-kurang' : '') + '">' + p + '</button>';
        }
        t += '<button type="button" data-ke="next"'
           + (ppdHalaman === hal ? ' disabled' : '') + '>&raquo;</button>';

        $('#ppd-pager-tombol').html(t);
        $('#ppd-pager').show();
    }

    $('#ppd-pager-tombol').on('click', 'button', function () {
        var ke = $(this).data('ke');
        if (ke === 'prev')      { pager(ppdHalaman - 1); }
        else if (ke === 'next') { pager(ppdHalaman + 1); }
        else                    { pager(parseInt(ke, 10)); }
    });

    $('#ppd-tambah').on('click', function () {
        if (!kini) { return; }
        tambahBaris(null);
        hitung();
        /* Lompat ke halaman terakhir - baris yang baru ditambahkan harus
           kelihatan, kalau tidak pemakai mengira Add Row-nya tidak jalan. */
        pager('akhir');
    });

    /* ============================================================ TEMPLATE
       & UPLOAD (2 Des 2026, permintaan pemakai). Berkasnya dibaca DI BROWSER
       lalu mengisi baris lewat tambahBaris() yang sama - jadi aturan COA ->
       cost center, hitungan, dan penjaga tombol Save-nya persis sama dgn
       isian tangan. Tidak ada endpoint baru, dan tidak ada apa pun yang
       tersimpan sebelum Save ditekan. */

    var JUDUL = ['Expense COA', 'Cost Center', 'Method', 'Input Value', 'Description'];

    /* Penanda baris contoh di templat. Baris yang Description-nya diawali kata
       ini DILEWATI waktu diunggah - jadi contoh yang lupa dihapus tidak pernah
       ikut tersimpan. Bukan aturan tersembunyi: kata itu tertulis di selnya
       sendiri, dan jumlah yang dilewati disebutkan di dialog hasilnya. */
    var TANDA = 'EXAMPLE';

    /* Cost center yang sah tergantung profit center Bank Out-nya, jadi kedua
       tombol ini tidak ada artinya sebelum dokumennya dipilih. */
    function wajibDokumen() {
        if (kini) { return true; }
        Swal.fire({ icon: 'info', title: 'Choose a Bank Out first',
                    html: 'The valid cost centers depend on its profit center.',
                    confirmButtonColor: '#1d4ed8' });
        return false;
    }

    function gagal(html) {
        Swal.fire({ icon: 'error', title: 'Nothing imported', html: html,
                    confirmButtonColor: '#1d4ed8' });
    }

    /* Yang dibaca KODENYA saja: "5.50.01" maupun "5.50.01 - BEBAN ..."
       sama-sama diterima, karena orang biasa menyalin apa adanya dari
       dropdown atau dari lembar acuan. */
    function kode(v) {
        v = $.trim(String(v == null ? '' : v));
        return v === '' ? '' : $.trim(v.split(/\s+[-\u2013]\s+/)[0]);
    }

    /* Dua baris contoh untuk lembar ALLOCATION. Kodenya DIAMBIL DARI MASTER
       yang sedang berlaku lewat ccUntuk() - bukan karangan - jadi pasangan
       COA/cost center yang tertulis di sana pasti sah untuk Bank Out ini.
       Keduanya juga memperlihatkan dua Method sekaligus. */
    function contohBaris() {
        var pakai = [];
        for (var i = 0; i < EXP.length && pakai.length < 2; i++) {
            var d = ccUntuk(EXP[i].coa);
            if (d.length) { pakai.push([EXP[i].coa, d[0].cc]); }
        }
        if (!pakai.length) { return []; }

        var b = [[pakai[0][0], pakai[0][1], 'Percentage', 60,
                  TANDA + ' - 60 means 60% of the amount. Delete this row.']];
        if (pakai.length > 1) {
            b.push([pakai[1][0], pakai[1][1], 'Amount', Math.round(amt * 0.4),
                    TANDA + ' - Amount is the rupiah value. Delete this row.']);
        }
        return b;
    }

    /* ---------------------------------------------------------- TEMPLATE
       Satu lembar isian + dua lembar acuan. Daftar cost center-nya SUDAH
       disaring ke profit center Bank Out yang dipilih, jadi apa pun yang
       tertulis di sana pasti diterima waktu diunggah balik. */
    $('#ppd-template').on('click', function () {
        if (!wajibDokumen()) { return; }

        var wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb,
            XLSX.utils.aoa_to_sheet([JUDUL].concat(contohBaris())), 'ALLOCATION');

        var coa = [['Expense COA', 'Name', 'Cost Center Groups It Uses']];
        $.each(EXP, function (i, e) { coa.push([e.coa, e.nama, e.grup.join('  |  ')]); });
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(coa), 'EXPENSE COA');

        var cc = [['Cost Center', 'Name', 'Group', 'Profit Center']];
        $.each(CCS, function (i, c) {
            if (!pc || c.pc === pc) { cc.push([c.cc, c.nama, c.grup, c.pc]); }
        });
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(cc), 'COST CENTER');

        XLSX.writeFile(wb, 'prepaid_allocation_' +
            String(kini.doc).replace(/[\\\/:*?"<>|]/g, '_') + '.xlsx');
    });

    /* ------------------------------------------------------------ UPLOAD */
    $('#ppd-unggah').on('click', function () {
        if (!wajibDokumen()) { return; }
        $('#ppd-berkas').val('').trigger('click');
    });

    $('#ppd-berkas').on('change', function () {
        var f = this.files && this.files[0];
        if (!f) { return; }
        var baca = new FileReader();
        baca.onload = function (e) {
            var wb;
            try { wb = XLSX.read(new Uint8Array(e.target.result), { type: 'array' }); }
            catch (x) { gagal('This file could not be read as a spreadsheet.'); return; }

            /* Lembar ALLOCATION didahulukan kalau ada - kalau tidak, lembar
               pertama. Tanpa ini, berkas templat yang lembarnya digeser
               pemakai akan terbaca sbg lembar acuan. */
            var nama = ($.inArray('ALLOCATION', wb.SheetNames) !== -1)
                     ? 'ALLOCATION' : wb.SheetNames[0];
            terapkan(XLSX.utils.sheet_to_json(wb.Sheets[nama],
                     { header: 1, raw: true, defval: '' }));
        };
        baca.readAsArrayBuffer(f);
    });

    /* Memeriksa SELURUH berkas dulu, baru mengisi. Sengaja semua-atau-tidak:
       tabel yang terisi separuh lalu dikira lengkap jauh lebih berbahaya
       daripada menolak berkasnya dan menyebutkan barisnya yang mana. */
    function terapkan(aoa) {
        var ih = -1, i;
        for (i = 0; i < aoa.length && i < 20; i++) {
            var cek = $.map(aoa[i] || [], function (x) { return $.trim(String(x)).toLowerCase(); });
            if ($.inArray('expense coa', cek) !== -1) { ih = i; break; }
        }
        if (ih < 0) {
            gagal('Header row not found. The sheet needs a column named <b>Expense COA</b>.<br>' +
                  'Use the <b>Template</b> button to get the right file.');
            return;
        }

        var judul = $.map(aoa[ih] || [], function (x) { return $.trim(String(x)).toLowerCase(); });
        var k = { exp:  $.inArray('expense coa', judul),
                  cc:   $.inArray('cost center', judul),
                  mode: $.inArray('method', judul),
                  v:    $.inArray('input value', judul),
                  note: $.inArray('description', judul) };
        if (k.cc < 0 || k.v < 0) {
            gagal('Columns <b>Cost Center</b> and <b>Input Value</b> are required.<br>' +
                  'Use the <b>Template</b> button to get the right file.');
            return;
        }

        var baik = [], salah = [], contoh = 0;
        for (var r = ih + 1; r < aoa.length; r++) {
            var b = aoa[r] || [];
            var sel = function (n) { return n >= 0 ? $.trim(String(b[n] == null ? '' : b[n])) : ''; };
            var cExp = kode(sel(k.exp)), cCc = kode(sel(k.cc)),
                cMode = sel(k.mode), cV = sel(k.v), cNote = sel(k.note);

            if (cExp === '' && cCc === '' && cV === '') { continue; }

            /* Baris contoh bawaan templat - dilewati, dan jumlahnya disebut
               di dialog hasilnya supaya tidak ada yang hilang diam-diam. */
            if (cNote.toUpperCase().indexOf(TANDA) === 0) { contoh++; continue; }

            var no = r + 1;                       // nomor baris seperti di Excel

            var def = null;
            $.each(EXP, function (x, e) { if (e.coa === cExp) { def = e; return false; } });
            if (!def) {
                salah.push('Row ' + no + ': expense COA <b>' + esc(cExp || '(empty)') +
                           '</b> is not a valid expense account.');
                continue;
            }

            var sah = ccUntuk(cExp), ok = false;
            $.each(sah, function (x, c) { if (c.cc === cCc) { ok = true; return false; } });
            if (!ok) {
                var ada = null;
                $.each(CCS, function (x, c) { if (c.cc === cCc) { ada = c; return false; } });
                salah.push('Row ' + no + ': cost center <b>' + esc(cCc || '(empty)') + '</b> ' +
                    (!ada ? 'is unknown or no longer active.'
                          : (pc && ada.pc !== pc)
                            ? 'belongs to profit center ' + esc(ada.pc) + ', not ' + esc(pc) + '.'
                            : 'is group ' + esc(ada.grup) + ', which COA ' + esc(cExp) + ' does not use.'));
                continue;
            }

            var m = cMode.toLowerCase();
            m = (m === '' || m === '%' || m.indexOf('perc') === 0 || m.indexOf('pers') === 0) ? 'Percentage'
              : (m.indexOf('am') === 0 || m.indexOf('rp') === 0 || m.indexOf('idr') === 0 || m.indexOf('nilai') === 0) ? 'Amount'
              : '';
            if (m === '') {
                salah.push('Row ' + no + ': method <b>' + esc(cMode) +
                           '</b> must be Percentage or Amount.');
                continue;
            }

            var num = parseFloat(String(cV).replace(/[, ]/g, ''));
            if (!isFinite(num) || num < 0) {
                salah.push('Row ' + no + ': input value <b>' + esc(cV || '(empty)') +
                           '</b> is not a number.');
                continue;
            }

            baik.push({ exp: cExp, cc: cCc, mode: m, v: num, note: cNote });
        }

        if (salah.length) {
            gagal('<div style="text-align:left;max-height:320px;overflow:auto;font-size:13px;">' +
                  salah.slice(0, 30).join('<br>') +
                  (salah.length > 30 ? '<br><i>&hellip; and ' + (salah.length - 30) + ' more.</i>' : '') +
                  '</div><br>Nothing was imported &mdash; fix the file and upload again.');
            return;
        }
        if (!baik.length) {
            gagal(contoh ? 'This file still only has the ' + contoh +
                           ' example row(s) from the template. Replace them with your own.'
                         : 'This file has no filled rows.');
            return;
        }

        pasang(baik, contoh);
    }

    function pasang(daftar, contoh) {
        var terisi = 0;
        $('#ppd-isi tr').each(function () { if ($(this).find('.ppd-exp').val()) { terisi++; } });

        var jalan = function () {
            $('#ppd-isi').empty();
            urut = 0;
            ppdHalaman = 1;   // hasil unggahan dilihat dari halaman pertama
            $.each(daftar, function (i, d) { tambahBaris(d); });
            hitung();

            var total = 0;
            $('#ppd-isi tr').each(function () { total += nilai($(this)); });
            var sisa = amt - total;
            Swal.fire({ icon: 'success', title: daftar.length + ' row(s) imported',
                html: 'Allocated: <b>Rp ' + uang(total) + '</b><br>' +
                      'Unallocated: <b>Rp ' + uang(sisa) + '</b>' +
                      (contoh ? '<br><br><i>' + contoh +
                                ' example row(s) from the template were skipped.</i>' : '') +
                      (Math.abs(sisa) < 1 ? ''
                       : '<br><br>The allocation must use up the whole amount before you can save.'),
                confirmButtonColor: '#1d4ed8' });
        };

        if (terisi === 0) { jalan(); return; }

        Swal.fire({ icon: 'warning', title: 'Replace the rows on screen?',
            html: '<b>' + terisi + '</b> row(s) already filled in will be removed and replaced by <b>' +
                  daftar.length + '</b> row(s) from the file.',
            showCancelButton: true, confirmButtonText: 'Yes, replace',
            cancelButtonText: 'Keep them', confirmButtonColor: '#b3312c'
        }).then(function (h) { if (h.isConfirmed) { jalan(); } });
    }

    $('#ppd-isi').on('click', '.ppd-hapus', function () {
        if ($('#ppd-isi tr').length <= 1) { return; }
        $(this).closest('tr').remove();
        nomorUlang();
        hitung();
    });

    /* Ganti COA beban = daftar cost center-nya ikut berganti, dan pilihan
       lama DIKOSONGKAN - cost center lama belum tentu sah untuk COA baru. */
    $('#ppd-isi').on('change', '.ppd-exp', function () {
        isiCc($(this).closest('tr'), null);
        hitung();
    });

    $('#ppd-isi').on('change', '.ppd-cc', hitung);
    $('#ppd-isi').on('change input', '.ppd-input, .ppd-note', hitung);
    /* changeDate ikut didengar: bootstrap-datepicker mengabarkan pilihan
       tanggal lewat peristiwa itu, tidak selalu lewat 'change' biasa. Tanpa
       ini, Duration & tombol Save tidak ikut terbarui saat tanggal dipilih
       dari kalender. */
    $('#ppd-start, #ppd-end').on('change changeDate', hitung);

    /* Ganti Percentage <-> Amount JANGAN mengubah nilai rupiahnya - yang
       ditukar cuma cara menuliskannya. */
    $('#ppd-isi').on('change', '.ppd-mode', function () {
        var $b = $(this).closest('tr');
        var v = parseFloat($b.find('.ppd-input').val()) || 0;
        if ($(this).val() === 'Amount') {
            $b.find('.ppd-input').val(Math.round(amt * v / 100));
        } else {
            $b.find('.ppd-input').val(amt ? +(v / amt * 100).toFixed(4) : 0);
        }
        hitung();
    });

    /* ------------------------------------------------------- penyimpanan */
    function kirim(aksi) {
        var rows = [];
        $('#ppd-isi tr').each(function () {
            var $b = $(this);
            rows.push({
                exp:  $b.find('.ppd-exp').val(),
                cc:   $b.find('.ppd-cc').val(),
                mode: $b.find('.ppd-mode').val(),
                v:    $b.find('.ppd-input').val(),
                note: $.trim($b.find('.ppd-note').val())
            });
        });

        $.post('prepaid_registration_simpan.php', {
            aksi:    aksi,
            no_reg:  NO_REG,
            doc:     kini ? kini.doc : '',
            coa:     kini ? kini.coa : '',
            reg_tgl: ymd($('#ppd-reg-tgl').val()),
            start:   ymd($('#ppd-start').val()),
            end:     ymd($('#ppd-end').val()),
            rows:    JSON.stringify(rows)
        }, null, 'json').done(function (j) {
            if (j && j.ok) {
                Swal.fire({ icon: 'success', title: j.judul, html: j.pesan,
                            confirmButtonColor: '#1d4ed8' })
                    .then(function () { window.location = 'prepaid_registration.php'; });
            } else {
                Swal.fire({ icon: 'error', title: 'Not saved',
                            html: (j && j.pesan) ? j.pesan : 'Unknown error.',
                            confirmButtonColor: '#1d4ed8' });
            }
        }).fail(function (x) {
            Swal.fire({ icon: 'error', title: 'Not saved',
                        html: 'Server did not answer properly.<br><small>' +
                              esc(String(x.responseText).slice(0, 300)) + '</small>',
                        confirmButtonColor: '#1d4ed8' });
        });
    }

    /* KONFIRMASI SEBELUM SIMPAN (diminta pemakai 3 Des 2026: "saya mau ada
       alert validasi dulu, biar user yakin mau save takutnya nanti ngga
       sengaja ke pijit").

       Isinya BUKAN sekadar "yakin?". Yang ditulis justru hal-hal yang tidak
       kelihatan sekaligus di layar - dokumen sumbernya, periode amortisasi
       berikut jumlah harinya, dan berapa banyak jurnal yang akan langsung
       terbit. Tombol Save sekarang benar-benar memposting jurnal ke buku
       besar saat itu juga, jadi kotak ini satu-satunya tempat pemakai masih
       bisa mundur. */
    $('#ppd-simpan').on('click', function () {
        var a = ymd($('#ppd-start').val());
        var b = ymd($('#ppd-end').val());
        var n = hari();
        var baris = $('#ppd-isi tr').length;

        function butir(label, isi) {
            return '<tr>'
                 + '<td style="padding:3px 10px 3px 0;color:#64748b;white-space:nowrap;">' + label + '</td>'
                 + '<td style="padding:3px 0;font-weight:600;color:#0f172a;">' + isi + '</td></tr>';
        }

        var isi = '<table style="margin:0 auto;text-align:left;font-size:13px;">'
                + (UBAH ? butir('Registration', '<b>' + esc(NO_REG) + '</b>') : '')
                + butir('Bank Out', esc(kini ? kini.doc : '-'))
                + butir('Prepaid COA', esc(kini ? kini.coa : '-'))
                + butir('Amount', 'Rp ' + uang(amt))
                + butir('Amortization', (a ? tgl(a) : '-') + ' &rarr; ' + (b ? tgl(b) : '-')
                                      + ' <span style="color:#64748b;font-weight:400;">(' + n + ' days)</span>')
                + butir('Allocation', baris + ' row(s)')
                + '</table>'
                + '<div style="margin-top:12px;font-size:12px;color:#64748b;">'
                + 'The daily amortization journal is posted right away, up to yesterday.'
                + '</div>';

        Swal.fire({
            icon: 'question',
            title: UBAH ? 'Update this registration?' : 'Save this registration?',
            html: isi,
            showCancelButton: true,
            confirmButtonText: UBAH ? 'Yes, update' : 'Yes, save',
            cancelButtonText: 'Check again',
            confirmButtonColor: '#1d4ed8'
            /* Tanpa reverseButtons - urutan tombolnya sengaja disamakan dgn
               kotak Cancel di halaman yang sama. Di seluruh aplikasi cuma satu
               berkas lain yang membaliknya, jadi yang baku memang bawaan. */
        }).then(function (h) { if (h.isConfirmed) { kirim('simpan'); } });
    });

    /* Penangan tombol Cancel ikut dibuang bersama tombolnya (3 Des 2026).
       Yang TIDAK dibuang: cabang 'cancel' di dalam kirim() - fungsi itu
       dipakai bersama Save, dan membuang cabangnya cuma menyisakan jebakan
       kalau tombolnya suatu saat dipasang lagi. Yang membatalkan sekarang
       daftarnya (prepaid_registration.php), memanggil endpoint yang sama. */

    /* ---- keadaan awal ---- */
    if (UBAH && <?php echo $pilih_awal; ?> >= 0) {
        muat(CALON[<?php echo $pilih_awal; ?>], AWAL);
    }
});
</script>

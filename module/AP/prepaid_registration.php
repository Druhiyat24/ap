<?php
/* ============================================================================
   PREPAID EXPENSE - ASSET REGISTRATION (DAFTAR)

   Menu: Accounting > Prepaid Expense > Asset Registration
   Hak akses: menurole id 157 'Acct - Prepaid Expense'

   Halaman ini TIDAK menampilkan satu pun nomor Bank Out yang belum
   didaftarkan - diminta pemakai 27 Nov 2026 ("saya ngga mau nomor bank out
   ini keluar dulu semua"). Nomor Bank Out hanya muncul sbg keterangan asal
   dari registrasi yang sudah ada. Yang belum terdaftar diurus di form Create.

   Susunan kolomnya juga diminta pemakai, persis urutan ini:
   Registration No., Registration Date, BK No., Bank Out Date, PV Ref.,
   Total Amount, Start/End Amortization, Status, Created By, Action.
   Sisanya (Description, COA, Days, alokasi) DISEMBUNYIKAN ke baris rincian,
   bukan dibuang - lihat catatan class="none" di bawah.

   Logika & query-nya ada di prepaid_lib.php.
   ============================================================================ */
include '../header.php';
require __DIR__ . '/prepaid_lib.php';
?>
<link rel="stylesheet" href="../css/app-skin-form.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin-form.css'); ?>">
<link rel="stylesheet" href="../css/app-loading.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-loading.css'); ?>">
<link rel="stylesheet" href="../css/app-ftr-list.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-ftr-list.css'); ?>">

<style>
/* Papan ringkasan: auto-fit + minmax, layar lebar 4 kartu sebaris, tablet 2,
   HP 1 - tanpa media query sama sekali. */
.ppd-ring { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; margin-bottom:14px; }
.ppd-tile { background:#fff; border:1px solid #e6ebf3; border-radius:14px; padding:12px 14px;
            box-shadow:0 6px 18px rgba(15,23,42,.05); display:flex; align-items:center; gap:12px; }
.ppd-tile-ic { width:38px; height:38px; border-radius:11px; flex-shrink:0;
               display:inline-flex; align-items:center; justify-content:center; font-size:16px; }
.ppd-tile-ic.is-biru  { background:#eef3fb; color:#1e3a8a; }
.ppd-tile-ic.is-hijau { background:#eaf8f1; color:#15724a; }
.ppd-tile-ic.is-kuning{ background:#fff6e5; color:#8a5a00; }
.ppd-tile-ic.is-abu   { background:#f1f5fb; color:#475569; }
.ppd-tile-ic.is-merah { background:#fdecec; color:#b3312c; }
/* Kartu saldo awal. Cokelat kuning tua, warna yang dipakai aplikasi ini untuk
   "perlu diperhatikan" - bukan merah (bukan kesalahan), bukan hijau (belum
   selesai). Sub Ledger sengaja TIDAK ikut mewarnai apa pun; penanda mana yang
   belum dikerjakan cuma ada di layar ini. */
.ppd-tile-ic.is-ambar { background:#fef3c7; color:#92400e; }
.ppd-tile-ki { font-size:10.5px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b; }
.ppd-tile-nl { font-size:19px; font-weight:800; color:#0f172a; line-height:1.15; font-variant-numeric:tabular-nums; }
.ppd-tile-sub{ font-size:11px; color:#94a3b8; }

/* tabular-nums supaya digit sejajar antar baris. */
.ppd-num  { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }

/* Dulu dua rupa ini ditulis sbg style="..." di tiap <td>. Sejak barisnya
   dibentuk server dan dikirim sbg larik, rupa kolom dipasang lewat
   columnDefs - jadi perlu punya nama kelas. */
.ppd-nw   { white-space:nowrap; }
.ppd-ref  { white-space:nowrap; color:#64748b; }
.ppd-coa  { font-weight:700; color:#1e3a8a; white-space:nowrap; }
.ppd-aset { font-weight:700; color:#1e3a8a; white-space:nowrap; }

/* Keterangan Bank Out panjang-panjang. TIDAK dipotong elipsis - dibungkus,
   karena di situlah periode amortisasinya tertulis. */
.ppd-ket { white-space:normal; min-width:250px; line-height:1.45; }

/* Alokasi ditulis LENGKAP (COA beban + nama cost center + persen), cuma
   diredupkan - bukan diringkas jadi "5 baris". */
.ppd-cc-isi { white-space:normal; min-width:230px; line-height:1.5; font-size:11.5px; color:#64748b; }
.ppd-cc-isi b { color:#334155; font-weight:600; }

/* Created by: nama di atas, waktunya diredupkan di bawahnya. */
.ppd-oleh { white-space:nowrap; line-height:1.4; }
.ppd-oleh b    { display:block; color:#334155; font-weight:600; }
.ppd-oleh span { display:block; font-size:11px; color:#94a3b8; font-variant-numeric:tabular-nums; }

/* Tanda "+" pembuka baris rincian.
   JEBAKAN: app-ftr-list.css cuma menampilkan tanda ini kalau tabelnya sedang
   ber-class .collapsed (dipasang Responsive waktu kolom tidak muat karena
   layar sempit). Di sini kolomnya disembunyikan dgn class="none" - selalu,
   bukan karena sempit - jadi tandanya dipaksa tampil dari sini. Tanpa baris
   ini, rinciannya tidak bisa dibuka di layar lebar. */
#ppd-tabel tbody td.dtr-control { cursor:pointer; }
#ppd-tabel tbody td.dtr-control:before { display:block !important; }
#ppd-tabel thead th:first-child,
#ppd-tabel tbody td.dtr-control { width:34px; min-width:34px; text-align:center; }
/* ---- Kartu yang bisa diklik (diminta pemakai 30 Nov 2026) ----
   TETAP <div>, BUKAN <button>. Sempat dibuat <button> dan ketahuan waktu
   halamannya dijalankan di Chrome: app-tema.css memaksa setiap <button> di
   isi halaman setinggi 29,5px dgn !important, jadi kartunya terpipihkan.
   role + tabindex sudah cukup supaya tetap bisa dicapai pakai Tab dan
   ditekan pakai Enter / spasi (lihat penangan keydown di bawah). */
.ppd-tile.ppd-klik { cursor:pointer; transition:box-shadow .15s, transform .15s, border-color .15s; }
.ppd-tile.ppd-klik:hover { border-color:#c7d7f2; box-shadow:0 10px 24px rgba(15,23,42,.10); transform:translateY(-1px); }
.ppd-tile.ppd-klik:focus { outline:none; border-color:#1d4ed8; box-shadow:0 0 0 3px rgba(29,78,216,.15); }
.ppd-tile.ppd-mati { opacity:.6; }
.ppd-tile-go { margin-left:auto; flex-shrink:0; color:#cbd5e1; font-size:13px; }
.ppd-tile.ppd-klik:hover .ppd-tile-go { color:#1d4ed8; }
.ppd-tile.ppd-mati .ppd-tile-go { display:none; }

/* ---- Modal ----
   Sengaja LEBAR: isinya tabel, dan kolomnya tidak boleh dipotong elipsis.

   Kepala modalnya TIDAK diwarnai dari sini: app-tema.css sudah membuatnya
   navy bertulisan putih untuk seluruh aplikasi, dan kalau dilawan di sini
   menu ini jadi satu-satunya yang berbeda sendiri. Yang perlu cuma anak
   judulnya ikut terang. */
.ppd-mdl .modal-dialog { max-width:1180px; width:96vw; }
.ppd-mdl .modal-body   { padding:14px 16px; max-height:74vh; overflow:auto; }
.ppd-mdl .modal-footer { padding:10px 16px; border-top:1px solid #eef2f7; }
.ppd-mdl-sub { font-size:11.5px; color:rgba(255,255,255,.75); margin-top:3px; font-weight:400; line-height:1.4; }
.ppd-mdl-catat { font-size:11.5px; color:#8a5a00; background:#fff6e5; border:1px solid #f3e2bd;
                 border-radius:9px; padding:8px 10px; margin-bottom:10px; line-height:1.5; }

.ppd-mdl table { width:100%; margin:0; border-collapse:collapse; font-size:12px; }
.ppd-mdl thead th { position:sticky; top:0; z-index:1; background:#eef3fb; color:#1e3a8a;
                    font-size:10.5px; font-weight:700; letter-spacing:.05em; text-transform:uppercase;
                    white-space:nowrap; text-align:left; padding:8px 10px; border-bottom:1px solid #dbe6fb; }
.ppd-mdl thead th.ppd-num { text-align:right; }
.ppd-mdl tbody td { padding:7px 10px; border-bottom:1px solid #eef2f7; vertical-align:top; color:#334155; line-height:1.5; }
.ppd-mdl tbody tr:hover td { background:#f8fbff; }
.ppd-mdl tfoot td { padding:9px 10px; border-top:2px solid #dbe6fb; background:#f8fafc;
                    font-weight:800; color:#0f172a; }

.ppd-tag { display:inline-block; padding:2px 8px; border-radius:999px; font-size:10.5px; font-weight:700; white-space:nowrap; }
.ppd-tag.is-ok   { background:#eaf8f1; color:#15724a; }
.ppd-tag.is-wait { background:#fff6e5; color:#8a5a00; }
.ppd-tag.is-stop { background:#fdecec; color:#b3312c; }

/* ---- Isi modal View ----
   auto-fit + minmax lagi, jadi 4 kolom di layar lebar dan 1 kolom di HP
   tanpa satu pun media query. */
.ppd-vw   { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:10px 16px; margin-bottom:14px; }
.ppd-vw-k { font-size:10px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; }
.ppd-vw-v { font-size:12.5px; font-weight:600; color:#0f172a; word-break:break-word; line-height:1.45; }
.ppd-vw-v small { display:block; font-size:11px; font-weight:400; color:#64748b; }
.ppd-vw-garis { border-top:1px solid #eef2f7; margin:4px 0 12px; }
</style>

<?php
$HARI_INI = date('Y-m-d');
$siap = ppd_tabel_ada($conn1);

$COA = $siap ? ppd_coa_prepaid($conn1) : array();

/* ---- Saringan dari URL ---- */
$f_coa  = (isset($_GET['coa']) && isset($COA[$_GET['coa']])) ? $_GET['coa'] : '';
$f_st   = (isset($_GET['st']) && in_array($_GET['st'], array('Post','Cancel'))) ? $_GET['st'] : '';
$f_bank = isset($_GET['bank']) ? preg_replace('/[^0-9A-Za-z\-]/', '', $_GET['bank']) : '';
/* Bawaannya BULAN BERJALAN (diminta pemakai 27 Nov 2026). Dipakai kalau
   halaman dibuka dari menu - begitu pemakai menekan Search, apa pun isian
   tanggalnya yang dipakai, termasuk kalau dikosongkan.

   Dikenali dari ada/tidaknya parameter di URL, bukan dari isinya - kalau
   tidak, tanggal yang sengaja dikosongkan akan dipaksa balik ke bulan
   berjalan dan pemakai tidak bisa melihat seluruh periode. */
$dari_menu = !isset($_GET['from']) && !isset($_GET['to']);
/* ppd_tgl_in() menerima "2026-11-01" MAUPUN "01 Nov 2026" - kotak tanggalnya
   kini memakai skin datepicker aplikasi yang mengirim bentuk kedua, tapi
   tautan lama yang masih memakai bentuk pertama tetap terbaca. */
$f_dari   = ppd_tgl_in(isset($_GET['from']) ? $_GET['from'] : '');
$f_sampai = ppd_tgl_in(isset($_GET['to'])   ? $_GET['to']   : '');
if ($dari_menu) {
    $f_dari   = date('Y-m-01');
    $f_sampai = date('Y-m-t');
}

$baris = $siap ? ppd_daftar($conn1, array(
    'coa' => $f_coa, 'status' => $f_st, 'bank' => $f_bank,
    'dari' => $f_dari, 'sampai' => $f_sampai,
)) : array();

/* ---- Papan ringkasan ----
   TIGA angka saja (diminta pemakai 27 Nov 2026):

       Bank Out transactions = Registered + Waiting Registration

   Ketiganya IKUT saringan Date From - Date To dan Bank Account. Tanggal yang
   dipakai: yang SUDAH diregistrasi ikut tanggal registrasinya, yang BELUM
   ikut tanggal Bank Out-nya (diminta pemakai 2 Des 2026). Aturan lengkapnya -
   termasuk kenapa dulu tidak begitu - ada di ppd_ringkasan() di
   prepaid_lib.php, satu tempat yang dipakai layar ini, AJAX-nya, dan isi
   modal ketiga kartunya. Status sengaja TIDAK ikut menyaring: papan ini
   justru pemecahan per statusnya. */
define('PPD_TIP_TGL', 'Registered rows are matched on their registration date; '
                    . 'Bank Out documents not registered yet are matched on their Bank Out date.');

$RINGKAS = $siap ? ppd_ringkasan($conn1, $f_dari, $f_sampai, $f_bank)
                 : array('bo'=>array('n'=>0,'nilai'=>0), 'reg'=>array('n'=>0,'nilai'=>0),
                         'wait'=>array('n'=>0,'nilai'=>0),
                         'sa'=>array('n'=>0,'nilai'=>0,'n_reg'=>0,'nilai_reg'=>0,
                                     'n_wait'=>0,'nilai_wait'=>0));
$tot_bo  = $RINGKAS['bo'];
$tot_reg = $RINGKAS['reg'];
$n_belum     = $RINGKAS['wait']['n'];
$nilai_belum = $RINGKAS['wait']['nilai'];

/* Kartu keempat - saldo awal. Muncul HANYA kalau daftarnya memang ada
   isinya: selama belum ada yang di-inject, papan ringkasannya tetap tiga
   kartu seperti sebelumnya, tanpa kartu kosong yang bikin orang bertanya. */
$tot_sa  = $RINGKAS['sa'];
$ADA_SA  = ($tot_sa['n'] > 0);

/* Rekening bank - bentuknya disamakan dgn menu Bank Report
   ("008-997-1979 (BANK CENTRAL ASIA)"), diminta pemakai. */
$BANK = $siap ? ppd_akun_bank($conn1) : array();

/* Rentang yang BENAR-BENAR dipakai query, ditulis di kepala modal.
   Batas bawahnya ppd_dari_efektif(), bukan isian layarnya mentah-mentah -
   kalau yang ditulis isian layarnya, rentang sebelum cut-off akan terbaca
   seperti salah hitung padahal memang di luar lingkup. */
$RENTANG = 'Period ' . date('d M Y', strtotime(ppd_dari_efektif($f_dari)))
         . ' to ' . ($f_sampai ? date('d M Y', strtotime($f_sampai)) : 'no end date')
         . ' | ' . (($f_bank && isset($BANK[$f_bank])) ? $BANK[$f_bank] : 'all bank accounts');
/* Rincian modal View & modal kartu TIDAK dibaca di sini lagi - keduanya
   ikut jawaban ajx_prepaid_registration.php, supaya isinya selalu sepasang
   dgn baris tabel yang sedang tampil. */
?>

<!-- MAIN -->
<div class="container-fluid mt-3 p-3">

<?php if (!$siap) { ?>
  <div class="alert alert-danger py-2 px-3 mb-3" style="font-size:12.5px; border-radius:10px;">
    <b>Not ready</b> &mdash; table <code>ap_prepaid_reg_h</code> does not exist yet.
    Run <code>module/AP/db_migrate_LIVE_20261127_prepaid_expense.sql</code> first.
  </div>
<?php } ?>

  <!-- ============================================================ SARINGAN
       Susunannya diminta pemakai: Bank Account, Status, Date From, Date To,
       lalu tombol - semuanya SEBARIS (3+2+2+2+3 = 12 kolom). Saringan
       Prepaid COA tidak punya dropdown (tidak ikut disebut), tapi nilainya
       tetap dibawa kalau datang lewat tautan ?coa=... -->
  <div class="ftl-card mb-3">
    <div class="ftl-head">
      <span class="ftl-head-icon"><i class="fa fa-calendar-check-o" aria-hidden="true"></i></span>
      <div>
        <h1>Prepaid Asset Registration</h1>
        <span class="ftl-crumb">Accounting &rsaquo; Prepaid Expense &rsaquo; Asset Registration</span>
      </div>
    </div>

    <div class="ftl-body">
      <form id="ppd-form" method="get" action="prepaid_registration.php">
        <div class="form-row">

          <div class="col-12 col-sm-6 col-xl-3 mb-2">
            <label class="form-label"><b>Bank Account</b></label>
            <select class="form-control form-control-sm app-select2" name="bank">
              <option value="">All Bank Accounts</option>
              <?php foreach ($BANK as $akun => $label) {
                  echo '<option value="' . htmlspecialchars($akun) . '"' . ($akun === $f_bank ? ' selected' : '') . '>'
                     . htmlspecialchars($label) . '</option>';
              } ?>
            </select>
          </div>

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label class="form-label"><b>Status</b></label>
            <select class="form-control form-control-sm app-select2" name="st">
              <option value="">All Status</option>
              <?php foreach (array('Post','Cancel') as $v) {
                  echo '<option value="' . $v . '"' . ($v === $f_st ? ' selected' : '') . '>' . $v . '</option>';
              } ?>
            </select>
          </div>

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <?php /* Judul layang, bukan baris keterangan baru: tata letak
                      saringan ini sudah disetel pemakai dan tidak diubah. */ ?>
            <label class="form-label" title="<?php echo PPD_TIP_TGL; ?>"><b>Date From</b></label>
            <!-- Skin tanggal yang dipakai seluruh aplikasi (class "tanggal" +
                 bootstrap-datepicker, format "dd M yyyy") - sama dgn halaman
                 Amortization Schedule & Cash Projection. -->
            <input type="text" class="form-control form-control-sm tanggal" id="ppd-dari" name="from" autocomplete="off"
                   value="<?php echo $f_dari ? date('d M Y', strtotime($f_dari)) : ''; ?>" placeholder="Start Date">
          </div>

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label class="form-label" title="<?php echo PPD_TIP_TGL; ?>"><b>Date To</b></label>
            <input type="text" class="form-control form-control-sm tanggal" id="ppd-sampai" name="to" autocomplete="off"
                   value="<?php echo $f_sampai ? date('d M Y', strtotime($f_sampai)) : ''; ?>" placeholder="End Date">
          </div>

          <div class="col-12 col-xl-3 mb-2">
            <label class="form-label d-none d-xl-block"><b>&nbsp;</b></label>
            <div class="ftl-actions">
              <button type="submit" class="app-btn app-btn-primary app-btn-ctl app-btn-sm">
                <i class="fa fa-search" aria-hidden="true"></i> Search
              </button>
              <a href="prepaid_registration_form.php" class="app-btn app-btn-info app-btn-ctl app-btn-sm">
                <i class="fa fa-plus" aria-hidden="true"></i> Create
              </a>
              <button type="button" class="app-btn app-btn-excel app-btn-ctl app-btn-sm" id="ppd-excel">
                <i class="fa fa-file-excel-o" aria-hidden="true"></i> Excel
              </button>
            </div>
          </div>

          <?php if ($f_coa) { ?>
            <input type="hidden" name="coa" value="<?php echo htmlspecialchars($f_coa); ?>">
          <?php } ?>

        </div>
      </form>
    </div>
  </div>

  <!-- ============================================================ RINGKASAN
       Ketiganya BISA DIKLIK (diminta pemakai 30 Nov 2026) - yang muncul
       daftar nomor Bank Out-nya, isi modal #ppd-mdl-kartu di bawah.
       Kartu yang angkanya 0 dimatikan, supaya tidak ada yang menekan lalu
       menemukan tabel kosong. -->
  <div class="ppd-ring">
    <div class="ppd-tile <?php echo $tot_bo['n'] ? 'ppd-klik' : 'ppd-mati'; ?>" data-kartu="bo" id="ppd-kartu-bo"
         role="button" tabindex="0">
      <span class="ppd-tile-ic is-biru"><i class="fa fa-university" aria-hidden="true"></i></span>
      <div>
        <div class="ppd-tile-ki">Bank Out Transactions</div>
        <div class="ppd-tile-nl" id="ppd-k-bo-n"><?php echo $tot_bo['n']; ?></div>
        <div class="ppd-tile-sub">Rp <span id="ppd-k-bo-v"><?php echo number_format($tot_bo['nilai']); ?></span></div>
      </div>
      <span class="ppd-tile-go"><i class="fa fa-list-ul" aria-hidden="true"></i></span>
    </div>
    <div class="ppd-tile <?php echo $tot_reg['n'] ? 'ppd-klik' : 'ppd-mati'; ?>" data-kartu="reg" id="ppd-kartu-reg"
         role="button" tabindex="0">
      <span class="ppd-tile-ic is-hijau"><i class="fa fa-check" aria-hidden="true"></i></span>
      <div>
        <div class="ppd-tile-ki">Registered</div>
        <div class="ppd-tile-nl" id="ppd-k-reg-n"><?php echo $tot_reg['n']; ?></div>
        <div class="ppd-tile-sub">Rp <span id="ppd-k-reg-v"><?php echo number_format($tot_reg['nilai']); ?></span></div>
      </div>
      <span class="ppd-tile-go"><i class="fa fa-list-ul" aria-hidden="true"></i></span>
    </div>
    <div class="ppd-tile <?php echo $n_belum ? 'ppd-klik' : 'ppd-mati'; ?>" data-kartu="wait" id="ppd-kartu-wait"
         role="button" tabindex="0">
      <span class="ppd-tile-ic is-kuning"><i class="fa fa-hourglass-half" aria-hidden="true"></i></span>
      <div>
        <div class="ppd-tile-ki">Waiting Registration</div>
        <div class="ppd-tile-nl" id="ppd-k-wait-n"><?php echo $n_belum; ?></div>
        <div class="ppd-tile-sub">Rp <span id="ppd-k-wait-v"><?php echo number_format($nilai_belum); ?></span> &middot; see Create</div>
      </div>
      <span class="ppd-tile-go"><i class="fa fa-list-ul" aria-hidden="true"></i></span>
    </div>
    <?php if ($ADA_SA) { ?>
    <!-- SALDO AWAL. Sengaja TIDAK ikut penjumlahan tiga kartu di atas, dan
         TIDAK ikut saringan tanggal: ia posisi pada tanggal cut-off, bukan
         arus di dalam rentang. Kalau ikut disaring, angkanya selalu nol di
         tampilan bawaan (bulan ini) karena seluruh tanggal dokumennya ada di
         periode lalu - lihat ppd_sa_ringkas(). -->
    <div class="ppd-tile ppd-klik" data-kartu="sa" id="ppd-kartu-sa"
         role="button" tabindex="0">
      <span class="ppd-tile-ic is-ambar"><i class="fa fa-flag-o" aria-hidden="true"></i></span>
      <div>
        <div class="ppd-tile-ki">Opening Balance</div>
        <div class="ppd-tile-nl" id="ppd-k-sa-n"><?php echo $tot_sa['n']; ?></div>
        <div class="ppd-tile-sub">Rp <span id="ppd-k-sa-v"><?php echo number_format($tot_sa['nilai']); ?></span>
          &middot; <span id="ppd-k-sa-w"><?php echo $tot_sa['n_wait']; ?></span> waiting</div>
      </div>
      <span class="ppd-tile-go"><i class="fa fa-list-ul" aria-hidden="true"></i></span>
    </div>
    <?php } ?>
  </div>

  <!-- ============================================================ DAFTAR -->
  <div class="ftl-card mb-3">
    <div class="ftl-head">
      <span class="ftl-head-icon"><i class="fa fa-list-ul" aria-hidden="true"></i></span>
      <div>
        <h1>Registered Prepaid Assets</h1>
        <!-- Angkanya diisi JavaScript dari jawaban AJAX yang sama dgn tabelnya,
             jadi ia ikut berubah waktu Search ditekan. -->
        <span class="ftl-crumb"><span id="ppd-jml">0</span> registration(s) &middot; straight line / actual days</span>
      </div>
    </div>

    <div class="ftl-body">
      <div class="ftl-tblwrap">
        <!-- Kolom ber-class="none" TIDAK PERNAH tampil di tabel, tapi tetap
             ada di baris rincian yang dibuka lewat tanda "+". Disembunyikan
             dari pandangan, BUKAN dibuang - dan tetap ikut tercari lewat
             kotak "Find:". -->
        <table class="table ftl-tbl" id="ppd-tabel" style="width:100%;">
          <thead>
            <tr>
              <th></th>
              <th>Registration No.</th>
              <th>Registration Date</th>
              <th>BK No.</th>
              <th>Bank Out Date</th>
              <th>PV Ref.</th>
              <th class="ppd-num">Total Amount</th>
              <th>Start Amortization</th>
              <th>End Amortization</th>
              <th>Status</th>
              <th>Created By</th>
              <th style="text-align:center;">Action</th>
              <th class="none">Description</th>
              <th class="none">Prepaid COA</th>
              <th class="none">Expense COA</th>
              <th class="none">Currency / Rate</th>
              <th class="none">Days</th>
              <th class="none">Cost Center Allocation</th>
            </tr>
          </thead>
          <tbody>
          <!-- Sengaja KOSONG: barisnya datang dari ajx_prepaid_registration.php,
               jadi tampilan pertama dan tampilan sesudah Search dibentuk kode
               yang SAMA - tidak ada dua tempat yang memformat tanggal & angka. -->
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<!-- ================================================================== MODAL
     Dua-duanya KOSONG waktu halaman dibuka - isinya ditulis JavaScript dari
     data yang sudah ikut terkirim bersama halaman (PPD_ISI & PPD_VIEW).
     Tidak ada AJAX, jadi tidak ada layar menunggu. -->

<!-- Daftar di balik kartu ringkasan -->
<div class="modal fade ppd-mdl app-modal-form" id="ppd-mdl-kartu" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="ppd-mdl-judul">&nbsp;</h5>
          <div class="ppd-mdl-sub" id="ppd-mdl-sub">&nbsp;</div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body" id="ppd-mdl-isi"></div>
      <div class="modal-footer">
        <a href="prepaid_registration_form.php" class="app-btn app-btn-info app-btn-ctl app-btn-sm">
          <i class="fa fa-plus" aria-hidden="true"></i> Create
        </a>
        <button type="button" class="app-btn app-btn-light app-btn-ctl app-btn-sm" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Isi satu registrasi, dibuka dari tombol View di tabel -->
<div class="modal fade ppd-mdl app-modal-form" id="ppd-mdl-view" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="ppd-vw-judul">&nbsp;</h5>
          <div class="ppd-mdl-sub" id="ppd-vw-sub">&nbsp;</div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body" id="ppd-vw-isi"></div>
      <div class="modal-footer">
        <!-- Halaman penuhnya TIDAK dibuang - masih bisa dibuka dari sini,
             dan tombol View di tabel tetap punya href asli jadi "buka di
             tab baru" lewat klik tengah tetap jalan. -->
        <a href="#" class="app-btn app-btn-light app-btn-ctl app-btn-sm" id="ppd-vw-penuh" target="_blank">
          <i class="fa fa-external-link" aria-hidden="true"></i> Open full page
        </a>
        <a href="#" class="app-btn app-btn-warning app-btn-ctl app-btn-sm" id="ppd-vw-ubah">
          <i class="fa fa-pencil" aria-hidden="true"></i> Edit
        </a>
        <button type="button" class="app-btn app-btn-light app-btn-ctl app-btn-sm" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/datatables.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/select2.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/bootstrap-datepicker.js"></script>
<script language="JavaScript" src="../css/4.1.1/sweetalert2@11.js"></script>

<script>
/* Data kedua modal - ikut halaman, tidak lewat AJAX.

   JSON_HEX_* dipakai supaya keterangan yang kebetulan berisi tanda kutip
   atau tag penutup JavaScript tidak bisa memotong blok ini. Tag penutupnya
   sengaja TIDAK ditulis utuh di komentar ini pun: pembaca HTML mengakhiri
   blok script pada tulisan itu, komentar atau bukan. */
/* Keempatnya diisi jawaban ajx_prepaid_registration.php, yang datang bersama
   baris tabelnya - jadi modal tidak mungkin memuat periode yang berbeda dari
   tabel di belakangnya. Nilai awalnya kosong karena tabelnya memang menarik
   data begitu halaman siap. */
var PPD_ISI     = { bo: [], reg: [], wait: [], sa: [] };
var PPD_VIEW    = {};
var PPD_BELUM   = <?php echo (int)$n_belum; ?>;
var PPD_RENTANG = <?php echo json_encode($RENTANG, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

$(function () {

    /* Skin tanggal yang sama dgn seluruh aplikasi - lihat cash-projection.php. */
    $('.tanggal').datepicker({ format: 'dd M yyyy', autoclose: true });

    /* Pola select2 yang dipakai di seluruh aplikasi (lihat
       ap_projection_report.php). */
    $('.app-select2').each(function () {
        var $s = $(this);
        var o = { width: '100%', dropdownParent: $('body') };
        if ($s.find('option').length < 8) { o.minimumResultsForSearch = Infinity; }
        $s.select2(o);
    });

    /* RESPONSIVE dipakai bukan untuk layar sempit saja: kolom ber-class
       "none" SELALU dikolaps ke baris rincian, berapa pun lebar layarnya.
       Modulnya (Responsive 2.2.5) sudah terbundel di datatables.min.js. */
    /* BER-AJAX sejak 1 Des 2026: tombol Search tidak memuat ulang halaman,
       ia cuma menarik ulang tabel ini. Barisnya dibentuk di server (lihat
       ajx_prepaid_registration.php) dan datang sbg larik, urutannya sama
       dgn urutan <th> di atas.

       Jawaban yang sama juga membawa papan ringkasan & isi kedua modal,
       jadi ketiganya tidak mungkin tertinggal di periode lama. */
    var tabel = $('#ppd-tabel').DataTable({
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
        order: [[1, 'desc']],
        responsive: { details: { type: 'column', target: 0 } },
        ajax: {
            url: 'ajx_prepaid_registration.php',
            type: 'POST',
            data: function (d) {
                /* Diambil dari form-nya sendiri, bukan disusun ulang di sini -
                   kalau suatu saat ada saringan baru, ia ikut dgn sendirinya. */
                $.each($('#ppd-form').serializeArray(), function (i, f) { d[f.name] = f.value; });
            },
            dataSrc: function (res) {
                var r = (res && res.ringkas) ? res.ringkas : {};

                $('#ppd-k-bo-n').text(r.bo_n || 0);
                $('#ppd-k-bo-v').text(r.bo_nilai || '0');
                $('#ppd-k-reg-n').text(r.reg_n || 0);
                $('#ppd-k-reg-v').text(r.reg_nilai || '0');
                $('#ppd-k-wait-n').text(r.wait_n || 0);
                $('#ppd-k-wait-v').text(r.wait_nilai || '0');
                /* Kartu saldo awal cuma digambar kalau daftarnya memang
                   berisi - kalau tidak, ketiga baris ini tidak menemukan apa
                   pun dan itu tidak apa-apa. */
                $('#ppd-k-sa-n').text(r.sa_n || 0);
                $('#ppd-k-sa-v').text(r.sa_nilai || '0');
                $('#ppd-k-sa-w').text(r.sa_wait_n || 0);

                /* Kartu yang angkanya nol tidak bisa diklik - sama seperti
                   waktu halaman digambar server. */
                $('#ppd-kartu-bo').toggleClass('ppd-klik', !!r.bo_n).toggleClass('ppd-mati', !r.bo_n);
                $('#ppd-kartu-reg').toggleClass('ppd-klik', !!r.reg_n).toggleClass('ppd-mati', !r.reg_n);
                $('#ppd-kartu-wait').toggleClass('ppd-klik', !!r.wait_n).toggleClass('ppd-mati', !r.wait_n);

                PPD_ISI     = (res && res.isi) ? res.isi : { bo: [], reg: [], wait: [], sa: [] };
                PPD_VIEW    = (res && res.view) ? res.view : {};
                PPD_BELUM   = r.wait_n || 0;
                PPD_RENTANG = (res && res.rentang) ? res.rentang : '';

                var baris = (res && res.data) ? res.data : [];
                $('#ppd-jml').text(baris.length);
                return baris;
            }
        },
        columnDefs: [
            { targets: 0,  orderable: false, searchable: false, className: 'dtr-control' },
            { targets: 1,  className: 'ppd-aset' },
            { targets: [2, 4, 7, 8, 15], className: 'ppd-nw' },
            { targets: 3,  className: 'ftl-doc' },
            { targets: 5,  className: 'ppd-ref' },
            { targets: 6,  className: 'ftl-amt ppd-num' },
            { targets: 10, className: 'ppd-oleh' },
            { targets: 11, orderable: false, searchable: false, className: 'ftl-act-cell' },
            { targets: 12, className: 'ppd-ket' },
            { targets: [13, 14], className: 'ppd-coa' },
            { targets: 16, className: 'ppd-num' },
            { targets: 17, className: 'ppd-cc-isi' }
        ],
        language: { search: 'Find:', searchPlaceholder: 'registration, BK no, description...' }
    });

    /* Search: tarik ulang tabel, JANGAN kirim form-nya. */
    $('#ppd-form').on('submit', function (e) {
        e.preventDefault();
        tabel.ajax.reload();
    });

    /* Cancel dari daftar. Dikonfirmasi dulu - ini membebaskan nomor Bank
       Out-nya, jadi bukan tindakan sepele. */
    $('#ppd-tabel').on('click', '.ppd-batal', function () {
        var no = $(this).data('no');
        Swal.fire({
            icon: 'warning',
            title: 'Cancel this registration?',
            /* Keterangan panjang soal jurnal yang dipindah ke tabel cancel
               DIBUANG atas permintaan pemakai 3 Des 2026 - penjelasannya ada
               di menu-docs, bukan di kotak konfirmasi. Yang ditahan cuma
               catatan periode tutup: itu BUKAN penjelasan cara kerja,
               melainkan sebab yang membuat pembatalannya bisa ditolak. */
            html: '<b>' + $('<i>').text(no).html() + '</b><br><br>' +
                  '<small>Not possible once any of its journal lines sits in a ' +
                  'closed period.</small>',
            showCancelButton: true, confirmButtonText: 'Yes, cancel',
            cancelButtonText: 'Keep it', confirmButtonColor: '#b3312c'
        }).then(function (h) {
            if (!h.isConfirmed) { return; }
            $.post('prepaid_registration_simpan.php', { aksi: 'cancel', no_reg: no }, null, 'json')
             .done(function (j) {
                 if (j && j.ok) {
                     Swal.fire({ icon: 'success', title: j.judul, html: j.pesan,
                                 confirmButtonColor: '#1d4ed8' })
                         /* Tarik ulang tabelnya saja - papan ringkasan &
                            isi modal ikut jawaban yang sama, jadi semuanya
                            segar tanpa halaman berkedip. */
                         .then(function () { tabel.ajax.reload(null, false); });
                 } else {
                     Swal.fire({ icon: 'error', title: 'Not cancelled',
                                 html: (j && j.pesan) ? j.pesan : 'Unknown error.',
                                 confirmButtonColor: '#1d4ed8' });
                 }
             });
        });
    });

    /* ==================================================== MODAL KARTU & VIEW
       Semua isi kedua modal dirakit dari data yang SUDAH ikut halaman
       (PPD_ISI & PPD_VIEW) - tidak ada AJAX, jadi terbuka seketika. */

    function esc(s) { return $('<i>').text(s === null || s === undefined ? '' : s).html(); }

    function uang(v) { return (Number(v) || 0).toLocaleString('en-US', { maximumFractionDigits: 0 }); }

    var BULAN = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    function tgl(s) {
        if (!s) { return '-'; }
        var p = String(s).substr(0, 10).split('-');
        if (p.length !== 3 || p[0] === '0000') { return '-'; }
        return p[2] + ' ' + BULAN[parseInt(p[1], 10) - 1] + ' ' + p[0];
    }
    function jam(s) { return s ? tgl(s) + ' ' + String(s).substr(11, 5) : ''; }

    /* Satu keterangan per kartu: judulnya, kolomnya, dan cara membaca satu
       barisnya. Ditulis sbg data supaya ketiga kartu memakai perakit tabel
       yang SAMA - kalau nanti ada yang perlu dibetulkan, cukup satu tempat. */
    var KARTU = {
        bo: {
            judul: 'Bank Out Transactions',
            sub:   'Prepaid Bank Out transactions in scope: the registered ones by registration date, '
                 + 'the rest by Bank Out date.',
            kolom: [{t:'BK No.'}, {t:'Bank Out Date'}, {t:'Prepaid COA'}, {t:'PV Ref.'},
                    {t:'Amount', c:'ppd-num'}, {t:'Registration'}, {t:'Description'}],
            uang:  4,
            data:  function () { return PPD_ISI.bo || []; },
            nilai: function (r) { return r.nilai; },
            isi:   function (r) {
                return ['<b>' + esc(r.no_journal) + '</b>', tgl(r.tgl), esc(r.no_coa),
                        esc(r.reff) || '-', uang(r.nilai),
                        r.no_reg ? '<span class="ppd-tag is-ok">' + esc(r.no_reg) + '</span>'
                                 : '<span class="ppd-tag is-wait">Waiting</span>',
                        esc(r.ket)];
            }
        },
        reg: {
            judul: 'Registered',
            sub:   'Registered as a prepaid asset in this period (status Post), by registration date.',
            kolom: [{t:'Registration No.'}, {t:'Registration Date'}, {t:'BK No.'}, {t:'Bank Out Date'},
                    {t:'Prepaid COA'}, {t:'PV Ref.'}, {t:'Amount', c:'ppd-num'},
                    {t:'Start'}, {t:'End'}, {t:'Days', c:'ppd-num'}, {t:'Description'}],
            uang:  6,
            data:  function () { return PPD_ISI.reg || []; },
            nilai: function (r) { return r.amount_idr; },
            isi:   function (r) {
                return ['<b>' + esc(r.no_reg) + '</b>', tgl(r.reg_date), esc(r.no_bankout),
                        tgl(r.bankout_date), esc(r.no_coa), esc(r.reff_doc) || '-',
                        uang(r.amount_idr), tgl(r.start_date), tgl(r.end_date),
                        uang(r.days), esc(r.keterangan)];
            }
        },
        /* SALDO AWAL. Dua hal yang membuatnya beda dari tiga kartu di atas:
           ia tidak ikut saringan tanggal (tanpa_rentang), dan kolom
           Registration-nya boleh kosong - memang yang kosong itulah yang
           masih harus dikerjakan.

           Nilai dokumen PENUH ikut ditulis di sebelah sisanya, supaya
           kelihatan berapa yang sudah teramortisasi dgn tangan sebelum
           cut-off - angka yang paling sering ditanyakan waktu mencocokkan. */
        sa: {
            judul: 'Opening Balance',
            sub:   'Bank Out documents paid before the cut-off whose remaining balance was declared by accounting. '
                 + 'Not filtered by the period above - this is a position, not a flow.',
            tanpa_rentang: true,
            kolom: [{t:'BK No.'}, {t:'Bank Out Date'}, {t:'Prepaid COA'}, {t:'PV Ref.'},
                    {t:'Remaining', c:'ppd-num'}, {t:'Document Total', c:'ppd-num'},
                    {t:'Registration'}, {t:'Description'}],
            uang:  4,
            data:  function () { return PPD_ISI.sa || []; },
            nilai: function (r) { return r.sisa_idr; },
            isi:   function (r) {
                return ['<b>' + esc(r.no_bankout) + '</b>', tgl(r.tgl), esc(r.no_coa),
                        esc(r.pv) || '-', uang(r.sisa_idr), uang(r.penuh_idr),
                        r.no_reg ? '<span class="ppd-tag is-ok">' + esc(r.no_reg) + '</span>'
                                 : '<span class="ppd-tag is-wait">Waiting</span>',
                        esc(r.keterangan)];
            }
        },
        wait: {
            judul: 'Waiting Registration',
            sub:   'Prepaid Bank Out documents with no live registration yet, by Bank Out date - register them from Create.',
            kolom: [{t:'BK No.'}, {t:'Bank Out Date'}, {t:'Prepaid COA'}, {t:'PV Ref.'},
                    {t:'Amount', c:'ppd-num'}, {t:'Journal Lines', c:'ppd-num'}, {t:'Description'}],
            uang:  4,
            data:  function () { return PPD_ISI.wait || []; },
            nilai: function (r) { return r.nilai; },
            isi:   function (r) {
                return ['<b>' + esc(r.no_journal) + '</b>', tgl(r.tgl), esc(r.no_coa),
                        esc(r.reff) || '-', uang(r.nilai), esc(r.baris), esc(r.ket)];
            }
        }
    };

    function rakitTabel(sp) {
        var data = sp.data(), th = '', tb = '', tf = '', tot = 0, i, k;

        for (i = 0; i < sp.kolom.length; i++) {
            th += '<th' + (sp.kolom[i].c ? ' class="' + sp.kolom[i].c + '"' : '') + '>' + sp.kolom[i].t + '</th>';
        }

        for (i = 0; i < data.length; i++) {
            var sel = sp.isi(data[i]), td = '';
            for (k = 0; k < sel.length; k++) {
                td += '<td' + (sp.kolom[k].c ? ' class="' + sp.kolom[k].c + '"' : '') + '>' + sel[k] + '</td>';
            }
            tb += '<tr>' + td + '</tr>';
            tot += Number(sp.nilai(data[i])) || 0;
        }

        if (!data.length) {
            tb = '<tr><td colspan="' + sp.kolom.length + '" style="text-align:center;color:#94a3b8;padding:24px;">'
               + 'Nothing in this period.</td></tr>';
        } else {
            tf = '<tr><td colspan="' + sp.uang + '">Total &middot; ' + data.length + ' transaction(s)</td>'
               + '<td class="ppd-num">Rp ' + uang(tot) + '</td>';
            if (sp.kolom.length > sp.uang + 1) {
                tf += '<td colspan="' + (sp.kolom.length - sp.uang - 1) + '"></td>';
            }
            tf += '</tr>';
        }

        return '<table><thead><tr>' + th + '</tr></thead><tbody>' + tb + '</tbody>'
             + (tf ? '<tfoot>' + tf + '</tfoot>' : '') + '</table>';
    }

    $('.ppd-tile').on('click', function () {
        if ($(this).hasClass('ppd-mati')) { return; }
        var sp = KARTU[$(this).data('kartu')];
        if (!sp) { return; }
        var n = sp.data().length, catat = '';

        /* Kalau jumlah baris di sini tidak sama dgn angka di kartunya,
           selisihnya DITULIS, bukan disembunyikan. Itu cuma bisa terjadi
           kalau ada registrasi yang masih hidup sementara Bank Out-nya
           sudah tidak memenuhi syarat lagi (dibatalkan, atau statusnya
           bukan Post/Approved lagi) - dan itu justru perlu kelihatan. */
        if (sp === KARTU.wait && n !== PPD_BELUM) {
            catat = '<div class="ppd-mdl-catat"><b>Note:</b> the card shows ' + PPD_BELUM
                  + ' but this list has ' + n + '. That happens when a live registration points to a '
                  + 'Bank Out that no longer qualifies (cancelled, or no longer Post/Approved). '
                  + 'The list below is the one to trust.</div>';
        }

        $('#ppd-mdl-judul').text(sp.judul);
        $('#ppd-mdl-sub').text(sp.tanpa_rentang ? sp.sub : sp.sub + ' ' + PPD_RENTANG);
        $('#ppd-mdl-isi').html(catat + rakitTabel(sp));
        $('#ppd-mdl-kartu').modal('show');
    });

    /* Kartunya <div>, jadi Enter & spasi harus disambungkan sendiri -
       <button> dapat itu gratis, <div role="button" tabindex="0"> tidak. */
    $('.ppd-tile').on('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
            e.preventDefault();
            $(this).trigger('click');
        }
    });

    /* ---- View: muncul modal, tidak pindah halaman (diminta pemakai
       30 Nov 2026). href tautannya SENGAJA dibiarkan utuh, jadi klik tengah
       atau "buka di tab baru" tetap membuka halaman penuhnya - dan kalau
       JavaScript-nya gagal, tombolnya masih berfungsi seperti dulu. */
    function kotak(k, v) {
        return '<div><div class="ppd-vw-k">' + k + '</div><div class="ppd-vw-v">' + v + '</div></div>';
    }

    function bukaView(d, tautan) {
        var i, b = '';

        b += '<div class="ppd-vw">'
           + kotak('Status', d.status === 'Cancel' ? '<span class="ppd-tag is-stop">Cancel</span>'
                                                   : '<span class="ppd-tag is-ok">Post</span>')
           + kotak('Registration Date', tgl(d.reg_date))
           + kotak('BK No.', esc(d.bankout))
           + kotak('Bank Out Date', tgl(d.bo_date))
           + kotak('PV Ref.', esc(d.reff) || '-')
           + kotak('Profit Center', esc(d.pc) || '-')
           + kotak('Prepaid COA', esc(d.coa) + (d.coa_nama ? '<small>' + esc(d.coa_nama) + '</small>' : ''))
           + kotak('Currency / Rate', esc(d.curr) + ' @ '
                   + Number(d.rate).toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 }))
           + kotak('Total Amount', 'Rp ' + uang(d.amt_idr)
                   + (d.curr !== 'IDR'
                      ? '<small>' + esc(d.curr) + ' '
                        + Number(d.amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                        + '</small>' : ''))
           + kotak('Start Amortization', tgl(d.start))
           + kotak('End Amortization', tgl(d.end))
           + kotak('Days', uang(d.days) + '<small>inclusive, start to end</small>')
           + kotak('Created By', esc(d.oleh) + '<small>' + jam(d.pada) + '</small>')
           + (d.ubah_oleh ? kotak('Updated By', esc(d.ubah_oleh) + '<small>' + jam(d.ubah_pada) + '</small>') : '')
           /* SEJAK 3 DES 2026 registrasi tidak membuat jurnal - yang
              mengkredit COA prepaid jurnal amortisasi HARIAN. Jadi kotak ini
              bukan lagi "sudah terjurnal belum", melainkan "amortisasinya
              sudah mulai dijurnal belum". Kosong itu keadaan NORMAL untuk
              registrasi baru, bukan tanda ada yang gagal - karena itu
              tulisannya "not generated yet", bukan "none".

              Dicocokkan ke nomor registrasinya, karena jurnal miliknya
              bernomor sama. Untuk registrasi lama buatan aturan 27 Nov,
              kotak ini masih menunjukkan jurnal penuhnya yang dulu. */
           + kotak('Amortization Journal', d.jurnal
                   ? '<span class="ppd-tag is-ok">' + d.jurnal.dok + ' day(s)</span><small>'
                     + esc(d.no_reg) + '-0001 &hellip;<br>' + tgl(d.jurnal.tgl)
                     + (d.jurnal.tgl_akhir && d.jurnal.tgl_akhir !== d.jurnal.tgl
                        ? ' - ' + tgl(d.jurnal.tgl_akhir) : '')
                     + ' &middot; ' + d.jurnal.baris + ' line(s) &middot; Cr ' + uang(d.jurnal.credit)
                     + '</small>'
                   : '<span class="ppd-tag is-wait">not generated yet</span>'
                     + '<small>posted daily by the scheduled job</small>')
           + kotak('Description', esc(d.ket) || '-')
           + '</div><div class="ppd-vw-garis"></div>';

        var tb = '', tot = 0;
        for (i = 0; i < d.rinci.length; i++) {
            var x = d.rinci[i], pct = d.amt_idr ? (x.amt / d.amt_idr * 100) : 0;
            tot += Number(x.amt) || 0;
            tb += '<tr><td>' + (i + 1) + '</td>'
                + '<td><b>' + esc(x.coa) + '</b>'
                + (x.coa_nama ? '<br><span style="color:#94a3b8;">' + esc(x.coa_nama) + '</span>' : '') + '</td>'
                + '<td><b>' + esc(x.cc_nama || x.cc) + '</b>'
                + (x.cc_nama ? '<br><span style="color:#94a3b8;">' + esc(x.cc) + '</span>' : '') + '</td>'
                + '<td>' + esc(x.mode) + '</td>'
                + '<td class="ppd-num">'
                + Number(x.input).toLocaleString('en-US', { maximumFractionDigits: 4 })
                + (x.mode === 'Percentage' ? '%' : '') + '</td>'
                + '<td class="ppd-num">' + uang(x.amt) + '</td>'
                + '<td class="ppd-num">' + pct.toFixed(2) + '%</td>'
                + '<td>' + (esc(x.ket) || '<span style="color:#cbd5e1;">-</span>') + '</td></tr>';
        }

        b += '<table><thead><tr><th>#</th><th>Expense COA</th><th>Cost Center</th><th>Mode</th>'
           + '<th class="ppd-num">Input</th><th class="ppd-num">Amount</th><th class="ppd-num">%</th>'
           + '<th>Description</th></tr></thead><tbody>' + tb + '</tbody><tfoot>'
           + '<tr><td colspan="5">Total &middot; ' + d.rinci.length + ' allocation row(s)</td>'
           + '<td class="ppd-num">Rp ' + uang(tot) + '</td>'
           + '<td class="ppd-num">' + (d.amt_idr ? (tot / d.amt_idr * 100).toFixed(2) : '0.00') + '%</td>'
           + '<td></td></tr></tfoot></table>';

        $('#ppd-vw-judul').text(d.no_reg);
        $('#ppd-vw-sub').text('Prepaid asset registration - straight line / actual days');
        $('#ppd-vw-isi').html(b);
        $('#ppd-vw-penuh').attr('href', tautan);
        $('#ppd-vw-ubah').attr('href', tautan.replace('&lihat=1', '')).toggle(d.status !== 'Cancel');
        $('#ppd-mdl-view').modal('show');
    }

    $('#ppd-tabel').on('click', '.ppd-lihat', function (e) {
        var d = PPD_VIEW[$(this).data('no')];
        if (!d) { return; }   /* datanya tidak ada - biarkan tautannya jalan seperti biasa */
        e.preventDefault();
        bukaView(d, $(this).attr('href'));
    });

    /* Excel: saringan yang sedang dipakai dibawa apa adanya, jadi berkasnya
       berisi persis dokumen yang sedang tampil. Diambil dari form-nya sendiri
       (bukan disusun ulang di sini) supaya tidak bisa melenceng kalau suatu
       saat ada saringan baru di form itu. */
    $('#ppd-excel').on('click', function () {
        if (!$('#ppd-tabel tbody tr').length || $('#ppd-tabel .dataTables_empty').length) {
            Swal.fire({ icon: 'info', title: 'Nothing to export',
                        html: 'No registration matches the current filter.',
                        confirmButtonColor: '#1d4ed8' });
            return;
        }
        window.location = 'ekspor_prepaid_registration.php?' + $('#ppd-form').serialize();
    });

});
</script>

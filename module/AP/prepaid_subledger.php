<?php include '../header.php' ?>
<?php
/* ============================================================================
   SUB LEDGER - PREPAID EXPENSE

   Letaknya di menu Sub Ledger, TEPAT DI BAWAH VAT In (diminta pemakai 2 Des
   2026) - bukan di bawah submenu Prepaid Expense, walaupun datanya dari sana.
   Alasannya masuk akal: yang dicari orang di sini "rincian di balik saldo COA
   prepaid", sama seperti VAT In, Other Receivable dan kawan-kawannya.

   TAMPILANNYA DISALIN DARI ppn_masukan_report.php, bukan dikarang sendiri
   (diminta pemakai 2 Des 2026 sambil menunjuk layar VAT In: "styling table
   nya buat seperti ini"). Yang disalin bukan cuma bentuk kepala bertingkat,
   tapi seluruh aturannya: dua kartu terpisah (saringan & tabel), kepala dua
   tingkat ber-garis warna grup, latar warna per grup di sel datanya, garis
   tegak tipis antar kolom yang menebal di ujung tiap grup, baris GRAND TOTAL
   abu-abu dgn garis biru di atasnya, dan kolom beku yang geserannya DIUKUR
   lewat JS.

       Beginning + Addition - Amortization + Adjustment = Ending

   Hitungannya TIDAK di sini - seluruhnya di prepaid_subledger_lib.php, satu
   berkas yang dipakai bersama layar ini, AJAX-nya dan Excel-nya.
   ============================================================================ */
require_once __DIR__ . '/prepaid_subledger_lib.php';

$siap = ppd_tabel_ada($conn1);

$isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
$fCoa   = $isPost ? trim($_POST['coa'] ?? '') : '';

/* Bawaannya BULAN BERJALAN, bukan hari ini: subledger dibaca per periode
   pembukuan, dan satu hari saja hampir selalu kosong. */
$fStart = ($isPost && !empty($_POST['start_date'])) ? ppd_tgl_in($_POST['start_date']) : date('Y-m-01');
$fEnd   = ($isPost && !empty($_POST['end_date']))   ? ppd_tgl_in($_POST['end_date'])   : date('Y-m-t');
if (!$fStart) { $fStart = date('Y-m-01'); }
if (!$fEnd)   { $fEnd   = date('Y-m-t'); }

/* LANTAI TANGGAL FILTER = PPD_CUT_OFF (1 Des 2026), diminta pemakai 7 Des
   2026 ("kunci saja filter nya minimum isi 1 desember"). Sebelum tanggal itu
   menu prepaid memang tidak punya data: registrasinya belum ada dan jurnal
   lamanya sengaja tidak dibaca, jadi rentang yang lebih tua cuma menghasilkan
   tabel kosong yang terbaca seperti laporan rusak.

   DIKUNCI DI TIGA LAPIS, dan ketiganya perlu: datepicker-nya (tanggal lama
   tidak bisa diklik), nilai bawaannya, dan DI SERVER lewat ppd_dari_efektif()
   - yang terakhir yang sebenarnya mengikat, karena pembatasan yang cuma di
   layar gampang dilewati dgn mengirim POST langsung. */
$lantai = ppd_dari_efektif($fStart);
/* $fEnd hanya ikut didorong kalau IA SENDIRI di bawah CUT-OFF -
   itu tandanya seluruh rentangnya sebelum cut-off. Rentang yang memang
   TERBALIK (dua-duanya sudah di atas cut-off) sengaja dibiarkan salah
   supaya tetap ditolak, bukan dibetulkan diam-diam. */
if ($fEnd && $fEnd < PPD_CUT_OFF) { $fEnd = PPD_CUT_OFF; }
$fStart = $lantai;

$COA = $siap ? ppd_coa_prepaid($conn1) : array();
?>

<link rel="stylesheet" href="../css/app-skin.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin.css'); ?>">
<link rel="stylesheet" href="../css/app-skin-form.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin-form.css'); ?>">
<style>
/* ============================================================================
   Tabel sub ledger - 23 kolom, 5 grup bertingkat. Aturannya disalin dari
   #tblPpn (Sub Ledger VAT In) supaya dua subledger ini terbaca SAMA PERSIS;
   yang berbeda cuma nomor kolomnya.

   Peta kolom (1-based):
     1 Bank Out No | 2 Bank Out Date | 3 Prepaid COA | 4 Profit Center
     5 Start Amortization | 6 End Amortization
     7-9 Beginning | 10-12 Addition | 13-15 Amortization
     16-20 Adjustment | 21-23 Ending

   Kolom 5 & 6 ditaruh SESUDAH Profit Center, bukan di sebelah Bank Out Date:
   yang dibekukan tetap empat kolom pertama (diminta pemakai 3 Des 2026,
   "dibekukannya di profit center saja"), jadi dua kolom baru ini menempel di
   luar batas beku dan janji itu tidak ikut bergeser.
   ============================================================================ */
#tblPsl{ font-size:12px; border-collapse:separate; border-spacing:0; min-width:2320px; }

/* ---- Kepala dua tingkat ---- */
#tblPsl thead th{ text-align:center; font-weight:600; border:1px solid rgba(255,255,255,.42) !important; }
#tblPsl thead tr:first-child th{ padding:10px 12px; font-size:12px; letter-spacing:.02em; }
#tblPsl thead tr:last-child th{
  padding:7px 10px; font-size:10px; text-transform:uppercase; letter-spacing:.06em; font-weight:600;
}
/* Garis warna penanda grup di bawah judulnya. Merah utk Amortization karena ia
   MENGURANGI saldo - sama dgn Deduction di VAT In; kuning utk Adjustment. */
#tblPsl thead tr:first-child th.grp{ border-bottom:3px solid transparent !important; }
#tblPsl thead tr:first-child th:nth-child(7){ border-bottom-color:#94a3b8 !important; } /* Beginning */
#tblPsl thead tr:first-child th:nth-child(8){ border-bottom-color:#22c07f !important; } /* Addition */
#tblPsl thead tr:first-child th:nth-child(9){ border-bottom-color:#f4635f !important; } /* Amortization */
#tblPsl thead tr:first-child th:nth-child(10){ border-bottom-color:#f0a413 !important; } /* Adjustment */
#tblPsl thead tr:first-child th:nth-child(11){ border-bottom-color:#38bdf8 !important; } /* Ending */

/* ---- Baris data ---- */
#tblPsl tbody td{
  white-space:nowrap; text-align:center; padding:7px 10px; color:#334155;
  border-right:1px solid #d7dfea !important; border-bottom:1px solid #e3e9f2 !important;
}
#tblPsl tbody td:last-child{ border-right:0 !important; }
#tblPsl tbody td.num{ text-align:right; font-variant-numeric:tabular-nums; }
#tblPsl tbody td:nth-child(1), #tblPsl tbody td:nth-child(3){ text-align:left; }

/* Kolom Currency - isinya berulang "IDR", dibuat kalem supaya tidak ikut
   menarik perhatian dari angkanya. */
#tblPsl tbody td:nth-child(7),  #tblPsl tbody td:nth-child(10),
#tblPsl tbody td:nth-child(13), #tblPsl tbody td:nth-child(18),
#tblPsl tbody td:nth-child(21){ color:#64748b; font-size:11.5px; font-weight:600; }

/* Start & End amortisasi - tanggal, bukan uang: diredupkan supaya tidak ikut
   bersaing dgn kolom angka, tapi tetap terbaca penuh. */
#tblPsl tbody td:nth-child(5), #tblPsl tbody td:nth-child(6){ color:#5b6b80; font-size:11.5px; }

/* Kolom Eqv IDR - angka yang benar-benar dibaca orang, ditebalkan */
#tblPsl tbody td:nth-child(9),  #tblPsl tbody td:nth-child(12),
#tblPsl tbody td:nth-child(15), #tblPsl tbody td:nth-child(20),
#tblPsl tbody td:nth-child(23){ font-weight:700; color:#0f172a; }

/* Garis pemisah lebih tegas di UJUNG tiap grup */
#tblPsl tbody td:nth-child(9),  #tblPsl tbody td:nth-child(12),
#tblPsl tbody td:nth-child(15), #tblPsl tbody td:nth-child(20){ border-right:1px solid #aebbcd !important; }

/* Hanya TABELNYA yang bergulir mendatar; Search/length/info/pagination tetap
   di luar area gulir. CATATAN: kelas .app-dt-scroll dipakai di markup beberapa
   menu TAPI tidak punya aturan global di mana pun - jadi aturannya memang
   harus ditulis di tiap halaman, seperti di VAT In. */
.app-dt-scroll{ overflow-x:auto; }

/* ---- Warna latar per GRUP pada sel data ---- */
#tblPsl tbody td:nth-child(n+7):nth-child(-n+9)  { background:#f1f5f9; } /* Beginning     */
#tblPsl tbody td:nth-child(n+10):nth-child(-n+12){ background:#ecfdf3; } /* Addition (in) */
#tblPsl tbody td:nth-child(n+13):nth-child(-n+15){ background:#fef2f2; } /* Amortization  */
#tblPsl tbody td:nth-child(n+16):nth-child(-n+20){ background:#fffbeb; } /* Adjustment    */
#tblPsl tbody td:nth-child(n+21):nth-child(-n+23){ background:#f0f9ff; } /* Ending        */
#tblPsl tbody tr:hover td{ filter:brightness(.975); }

/* ---- EMPAT kolom pertama DIBEKUKAN, berhenti di Profit Center (diminta
        pemakai: "sudah saja yang dibekukan segini, dibekukannya di profit
        center saja"). Geseran 'left' tiap kolom DIUKUR di JS (pslFreeze)
        dari lebar aslinya - cara yang sama dipakai VAT In, dan lebih tahan
        banting daripada lebar yang dipatok di CSS. ---- */
#tblPsl thead tr:first-child th:nth-child(-n+4),
#tblPsl tbody td:nth-child(-n+4){ position:sticky; z-index:2; }
#tblPsl tbody td:nth-child(-n+4){ background:#fff; }
#tblPsl tbody tr:hover td:nth-child(-n+4){ background:#f5f8ff; }
#tblPsl thead tr:first-child th:nth-child(-n+4){ z-index:3; }
/* Penanda batas area beku di kolom ke-4 */
#tblPsl thead tr:first-child th:nth-child(4),
#tblPsl tbody td:nth-child(4),
#tblPsl tfoot th:nth-child(4){ box-shadow:4px 0 8px -5px rgba(15,23,42,.35); }

/* Baris adjustment yang tidak punya induk registrasi - dibedakan, bukan
   disembunyikan. Satu-satunya baris yang ditandai di tabel ini.

   SALDO AWAL TIDAK DITANDAI APA-APA (diminta pemakai 3 Des 2026: "tidak perlu
   ada keterangan row type dan tidak perlu diwarnai"). Baris Bank Out lama yang
   belum didaftarkan tetap IKUT TAMPIL supaya jumlah kolom Ending cocok dgn
   buku besar, tapi bentuknya sama persis dgn baris lain - tanpa warna, tanpa
   tulisan tambahan. Yang mengurus "mana yang belum dikerjakan" menu
   Registration, bukan laporan ini. */
#tblPsl tbody tr.psl-yatim td:first-child{ color:#b3312c; font-weight:700; }

/* ---- GRAND TOTAL (seluruh baris hasil saringan, bukan cuma halaman ini) ---- */
#tblPsl tfoot th{
  background:#eef2f7; border-top:2px solid #1E3A8A !important; border-right:1px solid #cbd5e1;
  border-bottom:0; padding:10px; font-size:12px; font-weight:700; color:#0f172a;
  white-space:nowrap; text-align:center;
}
#tblPsl tfoot th:last-child{ border-right:0; }
#tblPsl tfoot th.num{ text-align:right; font-variant-numeric:tabular-nums; }
#tblPsl tfoot th:nth-child(-n+4){ position:sticky; z-index:2; background:#e2e8f0; text-align:left; }
/* warna grup senada tbody, sedikit lebih pekat supaya terbaca sbg total */
#tblPsl tfoot th:nth-child(n+7):nth-child(-n+9)  { background:#e2e8f0; }
#tblPsl tfoot th:nth-child(n+10):nth-child(-n+12){ background:#d7f5e4; }
#tblPsl tfoot th:nth-child(n+13):nth-child(-n+15){ background:#fde2e2; }
#tblPsl tfoot th:nth-child(n+16):nth-child(-n+20){ background:#fdf0cf; }
#tblPsl tfoot th:nth-child(n+21):nth-child(-n+23){ background:#d8eefc; }
#tblPsl tfoot th:nth-child(23){ color:#1E3A8A; }
#tblPsl tfoot .ftot-label{ color:#1e3a8a; letter-spacing:.3px; }
#tblPsl tfoot .ftot-sub{ font-weight:600; color:#94a3b8; font-size:11px; }
</style>

<?php /* mt-3 p-3, bukan mt-4 p-4 (diminta pemakai 3 Des 2026: "terasa terlalu
         bawah menu, space atas nya terlalu tinggi"). Bentuk halaman ini
         disalin dari Sub Ledger VAT In yang memang memakai mt-4 p-4; yang
         diikuti sekarang tiga menu Prepaid lainnya - Asset Registration,
         form-nya, dan Amortization Schedule - yang semuanya mt-3 p-3. VAT In
         sendiri SENGAJA tidak ikut diubah: tidak diminta. */ ?>
<div class="container-fluid mt-3 p-3">

  <?php if (!$siap) { ?>
    <div class="alert alert-warning">
      <b>Not ready.</b> Table <code>ap_prepaid_reg_h</code> does not exist yet.
      Run <code>db_migrate_LIVE_20261127_prepaid_expense.sql</code> first.
    </div>
  <?php } else { ?>

  <!-- ===== Kartu saringan ===== -->
  <div class="card app-card border-0 app-anim">
    <div class="card-header app-card-header d-flex align-items-center justify-content-between">
      <h5 class="mb-0"><i class="fa fa-book" aria-hidden="true"></i> SUB LEDGER &mdash; PREPAID EXPENSE</h5>
    </div>
    <div class="card-body p-3">
      <form id="form-filter" method="post" action="prepaid_subledger.php">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="app-flabel">Prepaid COA</label>
            <select class="form-control form-control-sm" name="coa">
              <option value="">ALL</option>
              <?php foreach ($COA as $k => $v) {
                  echo '<option value="' . htmlspecialchars($k) . '"' . ($k === $fCoa ? ' selected' : '') . '>'
                     . htmlspecialchars($k . ' - ' . $v) . '</option>';
              } ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="app-flabel">From</label>
            <input type="text" class="form-control form-control-sm tanggal" name="start_date"
                   value="<?php echo date('d M Y', strtotime($fStart)); ?>" autocomplete="off">
          </div>
          <div class="col-md-2">
            <label class="app-flabel">To</label>
            <input type="text" class="form-control form-control-sm tanggal" name="end_date"
                   value="<?php echo date('d M Y', strtotime($fEnd)); ?>" autocomplete="off">
          </div>
          <div class="col-md-4 d-flex align-items-end">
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
  <div class="card app-card border-0 mt-4 app-anim app-anim-2">
    <div class="card-body p-4">
      <?php /* .app-loading-wrap: area yang ditutup selubung loading saat Export
                - skin yang sama dipakai Sub Ledger VAT In. */ ?>
      <div class="app-loading-wrap" id="pslLoad">
        <div class="app-loading">
          <div class="app-loading-box">
            <div class="app-spinner"><span>NAG</span></div>
            <div class="app-loading-text">Preparing data...</div>
          </div>
        </div>

      <table id="tblPsl" class="table table-hover app-dt" style="width:100%">
        <thead>
          <tr>
            <th rowspan="2">Bank Out No</th>
            <th rowspan="2">Bank Out Date</th>
            <th rowspan="2" style="text-align:left;">Prepaid COA</th>
            <th rowspan="2">Profit Center</th>
            <th rowspan="2">Start Amortization</th>
            <th rowspan="2">End Amortization</th>
            <th class="grp" colspan="3">Beginning Balance</th>
            <th class="grp" colspan="3">Addition</th>
            <th class="grp" colspan="3">Amortization</th>
            <th class="grp" colspan="5">Adjustment</th>
            <th class="grp" colspan="3">Ending Balance</th>
          </tr>
          <tr>
            <th>Currency</th><th>Amount OCY</th><th>Eqv IDR</th>
            <th>Currency</th><th>Amount OCY</th><th>Eqv IDR</th>
            <th>Currency</th><th>Amount OCY</th><th>Eqv IDR</th>
            <th>Doc No</th><th>Date</th><th>Currency</th><th>Amount OCY</th><th>Eqv IDR</th>
            <th>Currency</th><th>Amount OCY</th><th>Eqv IDR</th>
          </tr>
        </thead>
        <tbody></tbody>
        <tfoot>
          <tr>
            <th class="ftot-label">GRAND TOTAL</th>
            <th class="ftot-sub" id="pslFootCount"></th>
            <th></th><th></th>
            <th></th><th></th>
            <th></th><th class="num"></th><th class="num"></th>
            <th></th><th class="num"></th><th class="num"></th>
            <th></th><th class="num"></th><th class="num"></th>
            <th></th><th></th><th></th><th class="num"></th><th class="num"></th>
            <th></th><th class="num"></th><th class="num"></th>
          </tr>
        </tfoot>
      </table>
      </div>

    </div>
  </div>
  <?php } ?>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/datatables.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/bootstrap-datepicker.js"></script>
<script language="JavaScript" src="../css/4.1.1/sweetalert2@11.js"></script>
<script>
$(function () {

  $('.tanggal').datepicker({
    format: 'dd M yyyy', autoclose: true, todayHighlight: true,
    /* Lantainya dicetak dari PPD_CUT_OFF, tidak ditulis mati - begitu tetapan
       itu digeser, kedua kotak tanggal ikut bergeser sendiri. */
    startDate: '<?php echo date('d M Y', strtotime(PPD_CUT_OFF)); ?>'
  });

  /* Kolom uang ditulis SEKALI di sini (0-based), lalu dipakai bersama oleh
     perender sel dan baris GRAND TOTAL - kalau dua tempat menulis daftarnya
     sendiri-sendiri, satu kolom yang lupa ditambah langsung membuat totalnya
     salah tanpa ada yang kelihatan aneh. */
  var KOL_IDR  = [8, 11, 14, 19, 22];
  var KOL_OCY  = [7, 10, 13, 18, 21];
  var KOL_UANG = KOL_OCY.concat(KOL_IDR);

  function nf(v) {
    var n = Number(v) || 0;
    return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  var kolomDef = [];
  $.each(KOL_UANG, function (i, c) {
    kolomDef.push({ targets: c, className: 'num', render: function (d) { return nf(d); } });
  });

  var tPsl = $('#tblPsl').DataTable({
    ordering: false,
    processing: true,
    autoWidth: false,
    /* Bawaannya 10, bukan 25 (diminta pemakai 3 Des 2026). Tabelnya selebar
       23 kolom dan harus digulir ke samping - 25 baris sekaligus membuat
       halamannya memanjang jauh ke bawah sementara kolom kanannya belum
       kelihatan. Pilihan lain tetap ada di dropdown Show. */
    pageLength: 10,
    lengthMenu: [10, 25, 50, 100, 200],
    dom: "<'row'<'col-sm-6'l><'col-sm-6'f>>" +
         "<'app-dt-scroll't>" +
         "<'row mt-2'<'col-sm-5'i><'col-sm-7'p>>",
    ajax: {
      url: 'ajx_prepaid_subledger.php',
      type: 'POST',
      data: function (d) {
        d.coa        = $('[name=coa]').val() || '';
        d.start_date = $('[name=start_date]').val() || '';
        d.end_date   = $('[name=end_date]').val() || '';
      },
      dataSrc: function (res) {
        if (res.pesan) { Swal.fire('Information', res.pesan, 'info'); }
        return res.data || [];
      }
    },
    columnDefs: kolomDef,

    createdRow: function (row, data) {
      /* Baris adjustment yatim dikenali dari Bank Out No yang "-". Baris
         saldo awal TIDAK ditandai - lihat catatan di bagian CSS. */
      if (String(data[0]) === '-') { $(row).addClass('psl-yatim'); }
    },

    /* GRAND TOTAL dari SELURUH baris hasil saringan, bukan cuma halaman yang
       sedang tampil - itu yang dicari orang waktu mencocokkan ke neraca. */
    footerCallback: function () {
      var api = this.api();
      var data = api.rows({ search: 'applied' }).data();

      $('#pslFootCount').text(data.length + ' row(s)');
      $.each(KOL_UANG, function (i, c) {
        var t = 0;
        for (var k = 0; k < data.length; k++) { t += Number(data[k][c]) || 0; }
        $(api.column(c).footer()).text(nf(t));
      });
    }
  });

  /* Geseran kolom beku DIUKUR dari lebar aslinya, tidak dipatok: lebar kolom
     berubah mengikuti isi (nomor Bank Out, nama COA), dan angka yang dipatok
     akan membuat kolom-kolomnya saling menimpa begitu isinya berubah. Sama
     persis dgn ppnFreeze() di Sub Ledger VAT In. */
  function pslFreeze() {
    var $hdr = $('#tblPsl thead tr').first().children('th').slice(0, 4);
    if (!$hdr.length) { return; }
    var left = 0, offs = [];
    $hdr.each(function () { offs.push(left); left += $(this).outerWidth(); });
    $hdr.each(function (i) { $(this).css('left', offs[i] + 'px'); });
    $('#tblPsl tbody tr').each(function () {
      $(this).children('td').slice(0, 4).each(function (i) { $(this).css('left', offs[i] + 'px'); });
    });
    $('#tblPsl tfoot tr').each(function () {
      $(this).children('th').slice(0, 4).each(function (i) { $(this).css('left', offs[i] + 'px'); });
    });
  }
  tPsl.on('draw.dt', pslFreeze);
  $(window).on('resize', function () { pslFreeze(); });

  /* Search memuat ulang TABELNYA, bukan halamannya - saringan yang sedang
     dipakai tidak perlu dikirim bolak-balik lewat POST halaman. */
  $('#form-filter').on('submit', function (e) { e.preventDefault(); tPsl.ajax.reload(); });

  /* ===== Export Excel =====
     Berkasnya diambil lewat fetch() sbg Blob, BARU disodorkan sbg unduhan -
     pola yang sama dipakai Sub Ledger VAT In, dan alasannya ditulis di sana:
     cara lama (submit ke <iframe>) tidak pernah memicu 'load' karena respons
     attachment diperlakukan sbg unduhan, jadi loading-nya menggantung padahal
     berkasnya sudah turun. Dgn fetch, selesainya TEPAT saat blob diterima. */
  var esc = function (t) {
    return String(t == null ? '' : t).replace(/[&<>"']/g, function (m) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
    });
  };

  $('#btnExport').on('click', function () {
    var jml = tPsl ? tPsl.rows({ search: 'applied' }).data().length : 0;
    if (!jml) {
      Swal.fire({ icon: 'info', title: 'Nothing to export',
                  text: 'There is no row in the current result. Adjust the filter, then try again.' });
      return;
    }
    Swal.fire({
      title: 'Export to Excel?',
      html: '<div style="text-align:center;font-size:14px;color:#334155;line-height:1.6">' +
            esc($('[name=start_date]').val()) + ' &nbsp;&rarr;&nbsp; ' + esc($('[name=end_date]').val()) + '</div>',
      icon: 'question', showCancelButton: true,
      confirmButtonText: '<i class="fa fa-file-excel-o"></i> Download',
      cancelButtonText: 'Cancel', confirmButtonColor: '#10b981'
    }).then(function (r) { if (r.isConfirmed) { pslMulaiEkspor(jml); } });
  });

  function pslMulaiEkspor(jml) {
    var mulai = new Date().getTime();
    Swal.fire({
      title: 'Preparing your Excel file',
      html: '<div class="app-spinner" style="margin:6px auto 14px;"><span>NAG</span></div>' +
            '<div style="font-size:12.5px;color:#475569;line-height:1.7">' +
            'Building <b>' + jml.toLocaleString('en-US') + '</b> rows &times; 23 columns.<br>' +
            '<span id="pslDlTick" style="color:#94a3b8;font-size:11.5px;">starting...</span></div>',
      allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false
    });
    $('#pslLoad').addClass('is-loading');

    var tick = setInterval(function () {
      $('#pslDlTick').text(Math.round((new Date().getTime() - mulai) / 1000) + 's elapsed - please keep this tab open');
    }, 1000);
    var beres = function () { clearInterval(tick); $('#pslLoad').removeClass('is-loading'); };

    var body = new URLSearchParams({
      coa:  $('[name=coa]').val() || '',
      from: $('[name=start_date]').val() || '',
      to:   $('[name=end_date]').val() || ''
    });

    fetch('ekspor_prepaid_subledger.php', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString()
    })
      .then(function (res) {
        if (!res.ok) { throw new Error('HTTP ' + res.status); }
        var cd = res.headers.get('Content-Disposition') || '', nm = '';
        var m = cd.match(/filename="?([^"]+)"?/);
        if (m) { nm = m[1]; }
        return res.blob().then(function (b) { return { blob: b, nama: nm || 'SubLedger_Prepaid_Expense.xls' }; });
      })
      .then(function (f) {
        var url = URL.createObjectURL(f.blob);
        var a = document.createElement('a');
        a.href = url; a.download = f.nama;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
        beres();
        Swal.fire({
          icon: 'success', title: 'Excel file ready',
          html: '<div style="font-size:13px;line-height:1.7">' +
                jml.toLocaleString('en-US') + ' rows &bull; ' +
                (f.blob.size / 1048576).toFixed(2) + ' MB &bull; ' +
                Math.max(1, Math.round((new Date().getTime() - mulai) / 1000)) + 's<br>' +
                '<span style="color:#64748b;font-size:12px">' + esc(f.nama) + '</span></div>',
          timer: 4000, timerProgressBar: true
        });
      })
      .catch(function (e) {
        beres();
        Swal.fire({ icon: 'error', title: 'Export failed', text: String(e && e.message ? e.message : e) });
      });
  }

});
</script>

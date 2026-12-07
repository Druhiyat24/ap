<?php
/* ============================================================================
   PREPAID EXPENSE - AMORTIZATION SCHEDULE

   Menu: Accounting > Prepaid Expense > Amortization Schedule
   Hak akses: menurole id 157 'Acct - Prepaid Expense' (sama dgn Asset
   Registration - satu menu induk, satu hak).

   Bentuknya mengikuti mockup pemakai (tab "02 Amortization Schedule"):
   SATU BARIS PER ALOKASI COST CENTER, saringannya TANGGAL SAJA, dan empat
   kolom uangnya memakai istilah mockup itu - Allocated, Opening Scheduled
   Balance, Period Amortization, Ending Scheduled Balance.

   INI JADWAL, BUKAN CATATAN JURNAL. Angkanya dihitung dari registrasi
   (nilai alokasi, tanggal mulai, tanggal selesai) secara garis lurus atas
   hari kalender - bukan dibaca dari jurnal yang sudah terbit. Jadi halaman
   ini menjawab "berapa yang SEHARUSNYA menjadi beban di rentang ini".
   Pencocokan dengan yang benar-benar terjurnal urusan menu Automatic
   Journal, yang belum dibuat.

   Kolom tambahan (BK No., PV Ref., COA, Days, per hari) TIDAK dibuang,
   hanya dikolaps ke baris rincian lewat class="none" - pola yang sama
   dipakai halaman Asset Registration.

   Hitungannya ada di ppd_jadwal() & ppd_kumulatif() pada prepaid_lib.php.
   ============================================================================ */
include '../header.php';
require __DIR__ . '/prepaid_lib.php';
?>
<link rel="stylesheet" href="../css/app-skin-form.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin-form.css'); ?>">
<link rel="stylesheet" href="../css/app-loading.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-loading.css'); ?>">
<link rel="stylesheet" href="../css/app-ftr-list.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-ftr-list.css'); ?>">

<style>
/* tabular-nums supaya digit sejajar antar baris - sama dgn halaman daftar. */
.ppd-num  { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
.ppd-aset { font-weight:700; color:#1e3a8a; white-space:nowrap; }
.ppd-coa  { font-weight:700; color:#1e3a8a; white-space:nowrap; }

/* Nomor Bank Out: tidak ditebalkan seperti nomor registrasi - supaya mata
   tetap jatuh ke kolom pertama dulu, tapi nomornya tetap terbaca utuh. */
.ppd-reff { white-space:nowrap; color:#334155; }

/* Cost center: kodenya di atas, namanya diredupkan di bawah - keduanya
   ditulis utuh, tidak diringkas. */
.ppd-cc    { white-space:nowrap; line-height:1.4; }
.ppd-cc b  { font-weight:600; color:#334155; }
.ppd-cc span { display:block; font-size:11px; color:#94a3b8; }

/* Keterangan dibungkus, bukan dipotong elipsis. */
.ppd-ket { white-space:normal; min-width:230px; line-height:1.45; }

/* Tanggal TIDAK boleh terlipat jadi dua baris. Judul kolomnya pendek
   ("End"), jadi tanpa ini DataTables menyempitkan kolomnya sampai
   "30-11-2026" patah di tengah. */
.ppd-nw { white-space:nowrap; }

/* Yang jatuh di dalam rentang - kolom inti halaman ini, jadi ditebalkan. */
.ppd-periode { font-weight:700; color:#15724a; }
.ppd-nol     { color:#cbd5e1; }

/* Baris jumlah di kaki tabel. */
#ppd-tabel tfoot th { background:#f1f5fb; font-weight:800; color:#0f172a; }
</style>

<?php
/* ---------------------------------------------------------------- SARINGAN
   HANYA tanggal (permintaan pemakai 1 Des 2026: "filter tanggal saja").

   Dibuka dari menu = belum ada parameter sama sekali -> bulan berjalan.
   Dikenali dari ada/tidaknya parameter, bukan dari isinya; kalau dari
   isinya, tanggal yang sengaja dikosongkan akan dipaksa balik ke bulan
   berjalan dan pemakai tidak bisa mengosongkannya. Pola yang sama dipakai
   prepaid_registration.php. */
$siap = ppd_tabel_ada($conn1);

$dari_menu = !isset($_GET['from']) && !isset($_GET['to']);
$f_dari   = ppd_tgl_in(isset($_GET['from']) ? $_GET['from'] : '');
$f_sampai = ppd_tgl_in(isset($_GET['to'])   ? $_GET['to']   : '');
if ($dari_menu) {
    $f_dari   = date('Y-m-01');
    $f_sampai = date('Y-m-t');
}

/* LANTAI TANGGAL FILTER = PPD_CUT_OFF (1 Des 2026), diminta pemakai 7 Des
   2026 ("kunci saja filter nya minimum isi 1 desember"). Sebelum tanggal itu
   menu prepaid memang tidak punya data: registrasinya belum ada dan jurnal
   lamanya sengaja tidak dibaca, jadi rentang yang lebih tua cuma menghasilkan
   tabel kosong yang terbaca seperti laporan rusak.

   DIKUNCI DI TIGA LAPIS, dan ketiganya perlu: datepicker-nya (tanggal lama
   tidak bisa diklik), nilai bawaannya, dan DI SERVER lewat ppd_dari_efektif()
   - yang terakhir yang sebenarnya mengikat, karena pembatasan yang cuma di
   layar gampang dilewati dgn mengirim POST langsung. */
if ($f_dari) {
    $lantai = ppd_dari_efektif($f_dari);
    /* $f_sampai hanya ikut didorong kalau IA SENDIRI di bawah CUT-OFF -
       itu tandanya seluruh rentangnya sebelum cut-off. Rentang yang memang
       TERBALIK (dua-duanya sudah di atas cut-off) sengaja dibiarkan salah
       supaya tetap ditolak, bukan dibetulkan diam-diam. */
    if ($f_sampai && $f_sampai < PPD_CUT_OFF) { $f_sampai = PPD_CUT_OFF; }
    $f_dari = $lantai;
}

/* ISI TABELNYA TIDAK DIBACA DI SINI. Sejak 1 Des 2026 tabelnya DataTables
   ber-AJAX (ajx_prepaid_amortization.php): tombol Search cuma menarik ulang
   tabel, halamannya tidak dimuat ulang. Jadi berkas ini hanya menggambar
   kerangka + nilai awal kotak tanggal; barisnya, jumlah di kaki tabel, dan
   pesan "Invalid period" semuanya datang dari endpoint itu.

   Rentang terbalik ditolak dgn pesan, bukan diam-diam ditukar: menukarnya
   sendiri membuat layar menampilkan rentang yang TIDAK diketik pemakai. */
?>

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
      <span class="ftl-head-icon"><i class="fa fa-calendar" aria-hidden="true"></i></span>
      <div>
        <h1>Amortization Schedule</h1>
        <span class="ftl-crumb">Accounting &rsaquo; Prepaid Expense &rsaquo; Amortization Schedule</span>
      </div>
    </div>

    <div class="ftl-body">
      <form id="ppd-form" method="get" action="prepaid_amortization.php">
        <div class="form-row">

          <!-- Skin tanggal yang SUDAH dipakai seluruh aplikasi: class
               "tanggal" + bootstrap-datepicker format "dd M yyyy" (lihat
               cash-projection.php & list-payment-plan.php). CSS-nya sudah
               dimuat header.php; JS-nya dimuat di bawah, karena header.php
               memang tidak memuat satu pun pustaka JavaScript. Lebarnya
               col-xl-2, sama dgn halaman-halaman itu. -->
          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label for="ppd-dari" class="form-label"><b>Date From</b></label>
            <input type="text" class="form-control form-control-sm tanggal" id="ppd-dari" name="from" autocomplete="off"
                   value="<?php echo $f_dari ? date('d M Y', strtotime($f_dari)) : ''; ?>" placeholder="Start Date">
          </div>

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label for="ppd-sampai" class="form-label"><b>To</b></label>
            <input type="text" class="form-control form-control-sm tanggal" id="ppd-sampai" name="to" autocomplete="off"
                   value="<?php echo $f_sampai ? date('d M Y', strtotime($f_sampai)) : ''; ?>" placeholder="End Date">
          </div>

          <div class="col-12 col-xl-8 mb-2">
            <label class="form-label d-none d-xl-block"><b>&nbsp;</b></label>
            <div class="ftl-actions">
              <button type="submit" class="app-btn app-btn-primary app-btn-ctl app-btn-sm">
                <i class="fa fa-search" aria-hidden="true"></i> Search
              </button>
              <button type="button" class="app-btn app-btn-excel app-btn-ctl app-btn-sm" id="ppd-excel">
                <i class="fa fa-file-excel-o" aria-hidden="true"></i> Excel
              </button>
            </div>
          </div>

        </div>
      </form>
    </div>
  </div>

  <div class="ftl-card">
    <div class="ftl-body">

      <?php /* Keterangan panjang di atas tabel DIBUANG atas permintaan pemakai
               1 Des 2026 - ia sudah tahu rentangnya dari kotak filter di
               atasnya, dan jumlah barisnya terbaca dari "Showing ... entries"
               milik DataTables. Aturannya (garis lurus hari kalender,
               registrasi Cancel tidak dijadwalkan) ada di menu-docs. */ ?>

      <!-- Ditampilkan/disembunyikan JavaScript mengikuti jawaban endpoint,
           supaya pesannya ikut berubah waktu Search ditekan - bukan cuma
           waktu halaman dimuat. -->
      <div class="alert alert-warning py-2 px-3 mb-3" id="ppd-pesan"
           style="font-size:12.5px; border-radius:10px; display:none;">
        <b>Invalid period</b> &mdash; please fill in both dates, with Date From on or before Date To.
      </div>

      <div class="table-responsive">
        <table class="table ftl-tbl" id="ppd-tabel" style="width:100%;">
          <thead>
            <!-- SEPULUH kolom. Tidak ada kolom kendali "+" di depannya
                 (diminta pemakai 1 Des 2026), jadi tidak ada baris rincian
                 yang bisa dibuka; kolom tambahan (PV Ref., Profit Center,
                 COA prepaid & beban, Days, Amount/Day) tidak ditampilkan di
                 sini - semua tetap ikut di berkas Excel-nya.

                 REFERENCE = NOMOR BANK OUT, bukan nomor registrasi (diminta
                 pemakai 1 Des 2026, dan memang begitu di mockup-nya: yang
                 dicari orang waktu menelusuri jadwal ini adalah dokumen
                 sumbernya). Nomor registrasinya dapat kolom sendiri di
                 paling kiri. -->
            <tr>
              <th>Registration No.</th>
              <th>Reference</th>
              <th>Cost Center</th>
              <th>Description</th>
              <th>Start</th>
              <th>End</th>
              <th>Original Start</th>
              <th class="ppd-num">Allocated</th>
              <th class="ppd-num">Opening Scheduled Balance</th>
              <th class="ppd-num">Period Amortization</th>
              <th class="ppd-num">Ending Scheduled Balance</th>
            </tr>
          </thead>
          <!-- Sengaja KOSONG: isinya datang dari ajx_prepaid_amortization.php.
               Dgn begitu tampilan pertama dan tampilan sesudah Search dibentuk
               oleh kode yang SAMA - tidak ada dua tempat yang memformat angka. -->
          <tbody></tbody>
          <tfoot>
            <tr>
              <th colspan="7" style="text-align:right;">Total</th>
              <th class="ppd-num" id="ppd-t-alokasi">0.00</th>
              <th class="ppd-num" id="ppd-t-opening">0.00</th>
              <th class="ppd-num" id="ppd-t-periode">0.00</th>
              <th class="ppd-num" id="ppd-t-ending">0.00</th>
            </tr>
          </tfoot>
        </table>
      </div>

    </div>
  </div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/datatables.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/bootstrap-datepicker.js"></script>
<script language="JavaScript" src="../css/4.1.1/sweetalert2@11.js"></script>

<script>
$(function () {

    /* Skin tanggal yang sama dgn seluruh aplikasi - lihat cash-projection.php. */
    $('.tanggal').datepicker({
        format: 'dd M yyyy', autoclose: true,
        /* Lantainya dicetak dari PPD_CUT_OFF, tidak ditulis mati. */
        startDate: '<?php echo date('d M Y', strtotime(PPD_CUT_OFF)); ?>'
    });

    /* TANPA responsive: tidak ada kolom yang dikolaps, jadi tidak ada tombol
       "+" di depan Reference (diminta pemakai 1 Des 2026).

       BER-AJAX: tombol Search tidak memuat ulang halaman, ia cuma menarik
       ulang tabel ini. Barisnya dibentuk di server (lihat
       ajx_prepaid_amortization.php) dan datang sbg larik, urutannya sama
       dgn urutan <th> di atas. */
    var tabel = $('#ppd-tabel').DataTable({
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
        order: [[4, 'asc'], [0, 'asc']],
        language: { search: 'Find:', searchPlaceholder: 'registration, cost center, description...' },
        ajax: {
            url: 'ajx_prepaid_amortization.php',
            type: 'POST',
            data: function (d) {
                d.from = $('#ppd-dari').val();
                d.to   = $('#ppd-sampai').val();
            },
            dataSrc: function (res) {
                /* Kaki tabel & pesan ikut jawaban yang sama - jadi angka di
                   kaki selalu sepasang dgn baris yang baru digambar. */
                var t = (res && res.total) ? res.total : {};
                $('#ppd-t-alokasi').text(t.alokasi || '0.00');
                $('#ppd-t-opening').text(t.opening || '0.00');
                $('#ppd-t-periode').text(t.periode || '0.00');
                $('#ppd-t-ending').text(t.ending  || '0.00');

                $('#ppd-pesan').toggle(!!(res && res.pesan === 'invalid'));

                return (res && res.data) ? res.data : [];
            }
        },
        columnDefs: [
            { targets: 0, className: 'ppd-aset' },
            { targets: 1, className: 'ppd-reff' },
            { targets: 2, className: 'ppd-cc' },
            { targets: 3, className: 'ppd-ket' },
            /* 4,5,6 = Start, End, Original Start - ketiganya tanggal/bulan,
               jangan dipatahkan barisnya. Original Start diselipkan 7 Des 2026
               dan indeks kolom uang IKUT BERGESER satu. */
            { targets: [4, 5, 6], className: 'ppd-nw' },
            { targets: [7, 8, 9, 10], className: 'ppd-num' }
        ]
    });

    /* Search: tarik ulang tabel, JANGAN kirim form-nya. Halaman tetap diam,
       dan alamatnya tidak berubah - jadi tanggal yang sedang dipakai terbaca
       dari kotaknya, bukan dari URL. */
    $('#ppd-form').on('submit', function (e) {
        e.preventDefault();
        tabel.ajax.reload();
    });

    /* Kaki tabel SENGAJA tidak ikut dihitung ulang saat mencari atau ganti
       halaman: angkanya adalah jumlah SELURUH rentang filter, dan itu yang
       dicocokkan orang dgn jurnal - bukan jumlah halaman yang kebetulan
       sedang tampil. Kalau suatu saat perlu jumlah hasil pencarian,
       tambahkan baris kedua, jangan menimpa yang ini. */

    $('#ppd-excel').on('click', function () {
        if (!$('#ppd-tabel tbody tr').length || $('#ppd-tabel .dataTables_empty').length) {
            Swal.fire({ icon: 'info', title: 'Nothing to export',
                        html: 'No amortization falls within the selected period.',
                        confirmButtonColor: '#1d4ed8' });
            return;
        }
        window.location = 'ekspor_prepaid_amortization.php?' + $('#ppd-form').serialize();
    });

});
</script>

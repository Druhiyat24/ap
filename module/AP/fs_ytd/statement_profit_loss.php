<style>
  /* Reskin CSS-only - struktur HTML/PHP tabel (judul & data dalam 1
     <table> yg sama, kolom dinamis ikut profit_center ALL/NAG/NAK) TIDAK
     disentuh sama sekali (risiko tinggi kalau direstruktur, banyak logic
     colspan tersebar) - cuma warna/spacing diselaraskan ke bahasa visual
     biru-emas yang sudah dipakai di semua tab lain (SFP/CF Direct/CF
     Indirect/Trial Balance/tab-tab FS1) - dulu semua hitam-putih monokrom
     gaya cetak lama. */
  #spl .card-body {
    background: #f9fafb;
  }
  #spl table {
    color: #2c3e50;
  }
  #spl th, #spl td {
    padding: 8px 10px;
  }
  #spl .table-primary {
    background-color: #e9f3ff !important;
  }

  table th, table td {
    padding: 0 !important;
  }

  .laporan-container-spl {
    border: 1px solid #dbe3f0;
    border-radius: 14px;
    padding: 22px 28px 20px;
    background: #fafafa;
    box-shadow: 0 4px 18px rgba(30, 58, 138, 0.08);
  }

  .laporan-table-spl {
    font-size: 13.5px;
    margin: auto;
    width: 100%;
    border-collapse: collapse;
    color: #2c3e50;
  }

  /* ===== Header Styles ===== */
  .judul-left,
  .judul-right {
    font-weight: 700;
    font-size: 16.5px;
    color: #1e3a8a;
    letter-spacing: .2px;
    line-height: 1.3 !important;
    padding-bottom: 2px !important;
    padding-top: 6px !important;
  }

  .judul-left {
    text-align: left;
  }

  .judul-right {
    text-align: right;
    font-style: italic;
    font-size: 15px;
    color: #6b7280;
    font-weight: 600;
  }

  .subjudul-left,
  .subjudul-right {
    line-height: 1.3 !important;
    padding-top: 0;
    font-weight: 700;
    font-size: 14.5px;
    color: #2c3e50;
    padding-bottom: 2px !important;
  }

  .subjudul-left {
    text-align: left;
  }

  .subjudul-right {
    text-align: right;
    font-style: italic;
    color: #6b7280;
    font-weight: 500;
  }

  .tanggal-left {
    text-align: left;
    font-weight: 600;
    color: #2c3e50;
  }

  .tanggal-right {
    text-align: right;
    font-style: italic;
    color: #6b7280;
  }

  .desc-left,
  .desc-right {
    color: #777;
    font-size: 12.5px;
  }

  .desc-left {
    text-align: left;
  }

  .desc-right {
    text-align: right;
    font-style: italic;
    color: #999;
  }

  .periode,
  .persentage,
  .isi-periode,
  .isi-persentage {
    text-align: center;
    border-bottom: 2px solid #1e3a8a;
    color: #1e3a8a;
    font-weight: 600;
    padding-bottom: 6px !important;
  }

  .periode {
    width: 220px !important;
  }

  .isi-periode {
    width: 180px !important;
  }

  .isi-persentage {
    width: 50px !important;
  }

  .judul-periode {
    text-align: center;
    font-weight: 600;
    color: #2c3e50;
    padding-bottom: 6px !important;
  }

  /* ===== Sections ===== */
  .section-left,
  .section-right {
    font-weight: bold;
    color: #1e3a8a;
    font-size: 13.5px;
    letter-spacing: .2px;
  }

  .section-left {
    text-align: left;
  }

  .section-right {
    text-align: right;
    font-style: italic;
    color: #6b7280;
    font-weight: 600;
  }

  .subsection-left,
  .subsection-right {
    font-weight: bold;
    color: #2c3e50;
  }

  .subsection-left {
    text-align: left;
  }

  .subsection-right {
    text-align: right;
    font-style: italic;
    color: #6b7280;
  }

  /* ===== Data Rows ===== */
  .item-left {
    text-align: left;
    padding: 4px 0 !important;
  }

  .item-right {
    text-align: right;
    font-variant-numeric: tabular-nums;
  }

  .item-italic {
    text-align: right;
    font-style: italic;
    color: #6b7280;
  }

  #spl .laporan-table-spl tr:hover .item-left,
  #spl .laporan-table-spl tr:hover .item-right {
    background-color: rgba(37, 99, 235, 0.06);
  }

  /* ===== Totals ===== */
  .total-line {
    border-top: 1px solid #94a3c4;
    line-height: 28px;
    font-weight: bold;
  }

  .total-left {
    text-align: left;
  }

  .total-right {
    text-align: right;
    font-variant-numeric: tabular-nums;
  }

  .total-italic {
    text-align: right;
    font-style: italic;
    color: #6b7280;
  }

  /* ===== Grand Total ===== */
  .grand-total {
    border-top: 2px solid #1e3a8a;
    background: #e8edfa;
    font-weight: bold;
    line-height: 30px;
  }

  .grand-left {
    text-align: left;
    color: #1e3a8a;
  }

  .grand-right {
    text-align: right;
    color: #1e3a8a;
    font-variant-numeric: tabular-nums;
  }

  .grand-italic {
    text-align: right;
    font-style: italic;
    color: #5b6a94;
  }

  /* ===== Spacers ===== */
  .spacer {
    height: 15px;
  }

  .spacer-mid {
    height: 10px;
  }

  .spacer-small {
    height: 5px;
  }


  /* ===== Tombol Export/Print - pill gradien + ikon SVG, konsisten dgn
     tombol Export Excel di tab lain. Dulu tombol kotak flat & emoji
     (📊/🖨️). */
  .export-buttons {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    margin: 4px 4px 14px;
  }

  .btn-export {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 12.5px;
    font-weight: 600;
    letter-spacing: .2px;
    padding: 8px 18px 8px 14px;
    border-radius: 999px;
    border: none;
    cursor: pointer;
    transition: box-shadow 0.15s ease, transform 0.15s ease, background 0.15s ease;
    color: #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  }

  .btn-export.excel {
    background: linear-gradient(135deg, #1f7a4d, #14532d);
    box-shadow: 0 2px 6px rgba(20, 83, 45, 0.28);
  }

  .btn-export.excel:hover {
    background: linear-gradient(135deg, #23935d, #185c36);
    box-shadow: 0 4px 10px rgba(20, 83, 45, 0.35);
    transform: translateY(-1px);
  }

  .btn-export.pdf {
    background: linear-gradient(135deg, #d64545, #a52a2a);
    box-shadow: 0 2px 6px rgba(165, 42, 42, 0.28);
  }

  .btn-export.pdf:hover {
    background: linear-gradient(135deg, #e05a5a, #b93333);
    box-shadow: 0 4px 10px rgba(165, 42, 42, 0.35);
    transform: translateY(-1px);
  }

  .btn-export:active {
    transform: translateY(0);
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.15);
  }

/* ===== Freeze judul (header) SPL YTD - pola sama persis dgn tab SFP:
   baris judul dibungkus <thead> lalu di-sticky; container di-scroll; tabel
   pakai border-collapse: separate supaya sticky tidak "bolong" di Chromium;
   padding-top container 0 supaya tak ada celah di atas header. Scoped #spl,
   class-based (Excel/PDF tidak berubah). */
#spl .laporan-container-spl {
  max-height: 70vh;
  overflow: auto;
  padding-top: 0;
  scrollbar-width: thin;
  scrollbar-color: #b7c3e0 #f1f4fa;
}
#spl .laporan-container-spl::-webkit-scrollbar { height: 10px; width: 10px; }
#spl .laporan-container-spl::-webkit-scrollbar-track { background: #f1f4fa; }
#spl .laporan-container-spl::-webkit-scrollbar-thumb {
  background-color: #b7c3e0; border-radius: 8px; border: 2px solid #f1f4fa;
}
#spl .laporan-table-spl { border-collapse: separate; border-spacing: 0; }
#spl .laporan-table-spl thead { position: sticky; top: 0; z-index: 5; }
#spl .laporan-table-spl thead th { background: #fafafa; }
#spl .laporan-table-spl thead tr:last-child th { box-shadow: inset 0 -1px 0 #ccd6ee; }
</style>

<?php
// Guard pembagian nol - kalau basis (Penjualan Bersih NAG/NAK/ALL) = 0
// (mis. periode belum ada transaksi sama sekali), PHP menghasilkan NAN
// (0/0) atau INF (x/0) yang lolos ke number_format() jadi teks "nan%"/
// "inf%" di tampilan. Semua ~54 baris "fsYtdSplPercent($x, $y)"
// di file ini dibungkus lewat helper ini supaya tampil "0.00%" saja kalau
// basisnya kosong, bukan "nan%".
function fsYtdSplPercent($nilai, $basis) {
    if (empty($basis)) {
        return number_format(0, 2);
    }
    return number_format(($nilai / $basis * 100), 2);
}
?>

<!-- HEADER -->
<!-- <div class=" mt-2">
  <div>

    <?php
    $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = isset($_POST['end_date']) ? $_POST['end_date'] : null;
    $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
    $tanggal_awal = date("Y-m-d", strtotime($start_date));
    $tanggal_akhir = date("Y-m-d", strtotime($end_date));
    $kata_awal = date("M", strtotime($start_date));
    $kata_akhir = date("Y", strtotime($start_date));
    $kata_filter = $kata_awal . '_' . $kata_akhir;

    if ($tanggal_akhir >= $tanggal_awal) {
      echo '
      <a target="_blank" 
      href="ekspor_sfp_ytd.php?start_date='.$start_date.'&end_date='.$end_date.'&kata_filter='.$kata_filter.'"
      class="btn btn-success shadow-sm">
      <i class="fa fa-file-excel-o me-2"></i> Export Excel
      </a>';
    }
    ?>

  </div>
</div> -->

<div class="export-buttons mt-2">
  <button id="btnExcel-spl" class="btn-export excel">
    <svg width="16" height="16" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="2" y="2.5" width="16" height="15" rx="2" fill="#ffffff" fill-opacity=".15"/>
      <rect x="2" y="2.5" width="16" height="15" rx="2" stroke="#ffffff" stroke-width="1.1"/>
      <path d="M2 7.3h16M7.2 2.5v15" stroke="#ffffff" stroke-width="1.1"/>
      <path d="M4.3 10.1l2.1 3.2M6.4 10.1l-2.1 3.2" stroke="#ffffff" stroke-width="1.2" stroke-linecap="round"/>
    </svg>
    Export Excel
  </button>
  <button id="btnPDF-spl" class="btn-export pdf">
    <svg width="16" height="16" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="2" y="2.5" width="16" height="15" rx="2" fill="#ffffff" fill-opacity=".15"/>
      <rect x="2" y="2.5" width="16" height="15" rx="2" stroke="#ffffff" stroke-width="1.1"/>
      <path d="M6 6.5h8M6 10h8M6 13.5h5" stroke="#ffffff" stroke-width="1.1" stroke-linecap="round"/>
    </svg>
    Print PDF
  </button>
</div>

<div class="table-responsive">
  <div class="card shadow-sm border-0">
    <div class="card-body p-4" mt-0>
      <div class="laporan-container-spl" id="laporan-spl-ytd">
        <table class="laporan-table-spl" border="0" role="grid" cellspacing="0">
          <thead>

          <!-- Header Judul -->
          <tr>
            <?php
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
              $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
            }

            if ($profit_center == 'ALL') {
              echo '<th class="judul-left">PT NIRWANA ALABARE</th>
              <th></th>
              <th></th>
              <th></th>
              <th></th>
              <th></th>
              <th></th>
              <th class="judul-right">PT NIRWANA ALABARE</th>';
            }elseif ($profit_center == 'NAG') {
              echo '<th class="judul-left">PT NIRWANA ALABARE GARMENT</th>
              <th></th>
              <th></th>
              <th class="judul-right">PT NIRWANA ALABARE GARMENT</th>';
            }else{
              echo '<th class="judul-left">PT NIRWANA ALABARE KNITTING</th>
              <th></th>
              <th></th>
              <th class="judul-right">PT NIRWANA ALABARE KNITTING</th>';
            }
            ?>
          </tr>

          <tr>
          <th class="judul-left">LAPORAN LABA ATAU RUGI DAN PENGHASILAN KOMPREHENSIF LAINNYA</th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            echo '<th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>';
          }elseif ($profit_center == 'NAG') {
            echo '<th></th>
            <th></th>';
          }else{
            echo '<th></th>
            <th></th>';
          }
          ?>
          <th class="judul-right">STATEMENTS OF PROFIT OR LOSS AND OTHER COMPREHENSIVE INCOME</th>
        </tr>

        <tr>
          <th class="judul-left">
            UNTUK TAHUN YANG BERAKHIR PADA TANGGAL
            <?php
            $sqlakhir = mysqli_query($conn2,"SELECT tgl_akhir FROM tbl_tgl_tb WHERE bulan = '$bulan_akhir' AND tahun = '$tahun_akhir'");
            $rowakhir = mysqli_fetch_array($sqlakhir);
            $tgl_akhir = $rowakhir['tgl_akhir'] ?? null;
            setlocale(LC_TIME, 'id_ID.UTF-8', 'Indonesian_indonesia.1252');
            echo strtoupper(strftime("%d %B %Y", strtotime($tgl_akhir)));
            ?>
          </th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            echo '<th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>';
          }elseif ($profit_center == 'NAG') {
            echo '<th></th>
            <th></th>';
          }else{
            echo '<th></th>
            <th></th>';
          }
          ?>
          <th class="judul-right">
            FOR THE YEARS ENDED
            <?php echo strtoupper(date("d F Y", strtotime($tgl_akhir))); ?>
          </th>
        </tr>
        <tr>
          <th class="desc-left">(Dinyatakan dalam Rupiah, kecuali dinyatakan lain)</th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            echo '<th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>';
          }elseif ($profit_center == 'NAG') {
            echo '<th></th>
            <th></th>';
          }else{
            echo '<th></th>
            <th></th>';
          }
          ?>
          <th class="desc-right">(Expressed in Rupiah, unless otherwise stated)</th>
        </tr>

        <tr>
          <th></th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            $colspan = ' colspan="6" ';
          }else{
            $colspan = ' colspan="2" ';
          }
          ?>
          <th <?= $colspan; ?> class="judul-periode">
            YTD <?php echo strtoupper(date("d F Y", strtotime($tgl_akhir))); ?>
          </th>
          <th></th>
        </tr>

        <tr>
          <th></th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            echo '<th class="periode" colspan="2">Nirwana Alabare Garment</th>
            <th class="periode" colspan="2">Nirwana Alabare Knitting</th>
            <th class="periode" colspan="2">Total</th>';
          }elseif ($profit_center == 'NAG') {
            echo '<th class="periode" colspan="2">Nirwana Alabare Garment</th>';
          }else{
            echo '<th class="periode" colspan="2">Nirwana Alabare Knitting</th>';
          }
          ?>
          <th></th>
        </tr>
        </thead>
        <tbody>

        <!-- Section PENJUALAN KOTOR -->
        <tr class="spacer"></tr>
        <tr>
          <th class="section-left">PENJUALAN KOTOR</th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            echo '<th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>';
          }elseif ($profit_center == 'NAG') {
            echo '<th></th>
            <th></th>';
          }else{
            echo '<th></th>
            <th></th>';
          }
          ?>
          <th class="section-right">GROSS SALES</th>
        </tr>
        <tr class="spacer-small"></tr>
        <?php

        $sql_nets = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('PENJUALAN KOTOR','RETURN PENJUALAN','POTONGAN PENJUALAN')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, id_ctg4, ind_categori4 from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori order by id asc");

        $row_nets = mysqli_fetch_array($sql_nets);
        $penjualan_bersih_nag = isset($row_nets['total_nag']) ? $row_nets['total_nag'] : 0;
        $penjualan_bersih_nak = isset($row_nets['total_nak']) ? $row_nets['total_nak'] : 0;
        $penjualan_bersih_all = isset($row_nets['total_all']) ? $row_nets['total_all'] : 0;

        $sql = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('PENJUALAN KOTOR')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, id_ctg4, ind_categori4 from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori GROUP BY a.id order by id asc");
        $total_penjualan_kotor_nag = 0;
        $total_penjualan_kotor_nak = 0;
        $total_penjualan_kotor_all = 0;
        while($row = mysqli_fetch_array($sql)){
          $penjualan_kotor_nag = $row['total_nag'] ?? 0;
          $penjualan_kotor_nak = $row['total_nak'] ?? 0;
          $penjualan_kotor_all = $row['total_all'] ?? 0;
          $per_penjualan_kotor_nag = fsYtdSplPercent($penjualan_kotor_nag, $penjualan_bersih_nag);
          $per_penjualan_kotor_nak = fsYtdSplPercent($penjualan_kotor_nak, $penjualan_bersih_nak);
          $per_penjualan_kotor_all = fsYtdSplPercent($penjualan_kotor_all, $penjualan_bersih_all);
          $pktr_nag = $penjualan_kotor_nag > 0 ? number_format($penjualan_kotor_nag,2) : '(' . number_format(abs($penjualan_kotor_nag),2) . ')';
          $pktr_nak = $penjualan_kotor_nak > 0 ? number_format($penjualan_kotor_nak,2) : '(' . number_format(abs($penjualan_kotor_nak),2) . ')';
          $pktr_all = $penjualan_kotor_all > 0 ? number_format($penjualan_kotor_all,2) : '(' . number_format(abs($penjualan_kotor_all),2) . ')';
          $total_penjualan_kotor_nag += $penjualan_kotor_nag;
          $total_penjualan_kotor_nak += $penjualan_kotor_nak;
          $total_penjualan_kotor_all += $penjualan_kotor_all;
          $per_total_penjualan_kotor_nag = fsYtdSplPercent($total_penjualan_kotor_nag, $penjualan_bersih_nag);
          $per_total_penjualan_kotor_nak = fsYtdSplPercent($total_penjualan_kotor_nak, $penjualan_bersih_nak);
          $per_total_penjualan_kotor_all = fsYtdSplPercent($total_penjualan_kotor_all, $penjualan_bersih_all);
          $total_pktr_nag = $total_penjualan_kotor_nag > 0 ? number_format($total_penjualan_kotor_nag,2) : '(' . number_format(abs($total_penjualan_kotor_nag),2) . ')';
          $total_pktr_nak = $total_penjualan_kotor_nak > 0 ? number_format($total_penjualan_kotor_nak,2) : '(' . number_format(abs($total_penjualan_kotor_nak),2) . ')';
          $total_pktr_all = $total_penjualan_kotor_all > 0 ? number_format($total_penjualan_kotor_all,2) : '(' . number_format(abs($total_penjualan_kotor_all),2) . ')';
          echo "
          <tr>
          <td class='item-left'>{$row['sub_kategori']}</td>";
          if ($profit_center == 'ALL') {
            echo "<td class='item-right'>{$pktr_nag}</td>";
            echo "<td class='item-right'>{$per_penjualan_kotor_nag}%</td>";
            echo "<td class='item-right'>{$pktr_nak}</td>";
            echo "<td class='item-right'>{$per_penjualan_kotor_nak}%</td>";
            echo "<td class='item-right'>{$pktr_all}</td>";
            echo "<td class='item-right'>{$per_penjualan_kotor_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='item-right'>{$pktr_nag}</td>";
            echo "<td class='item-right'>{$per_penjualan_kotor_nag}%</td>";
          }else{
            echo "<td class='item-right'>{$pktr_nak}</td>";
            echo "<td class='item-right'>{$per_penjualan_kotor_nak}%</td>";
          }
          echo "<td class='item-italic'>{$row['sub_kategori_eng']}</td>
          </tr>
          ";
        }
        ?>

        <tr class="total-line">
          <th class="total-left">TOTAL PENJUALAN KOTOR</th>
          <?php 
          if ($profit_center == 'ALL') {
            echo "<td class='total-right'>{$total_pktr_nag}</td>";
            echo "<td class='item-right'>{$per_total_penjualan_kotor_nag}%</td>";
            echo "<td class='total-right'>{$total_pktr_nak}</td>";
            echo "<td class='item-right'>{$per_total_penjualan_kotor_nak}%</td>";
            echo "<td class='total-right'>{$total_pktr_all}</td>";
            echo "<td class='item-right'>{$per_total_penjualan_kotor_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='total-right'>{$total_pktr_nag}</td>";
            echo "<td class='item-right'>{$per_total_penjualan_kotor_nag}%</td>";
          }else{
            echo "<td class='total-right'>{$total_pktr_nak}</td>";
            echo "<td class='item-right'>{$per_total_penjualan_kotor_nak}%</td>";
          }
          ?>
          <th class="total-italic">GROSS SALES TOTAL</th>
        </tr>

        <!-- Section RETURN PENJUALAN -->
        <tr class="spacer-small"></tr>
        <tr>
          <th class="section-left">RETURN PENJUALAN</th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            echo '<th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>';
          }elseif ($profit_center == 'NAG') {
            echo '<th></th>
            <th></th>';
          }else{
            echo '<th></th>
            <th></th>';
          }
          ?>
          <th class="section-right">SALES RETURN</th>
        </tr>
        <tr class="spacer-small"></tr>
        <?php

        $sql2 = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('RETURN PENJUALAN')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, id_ctg4, ind_categori4 from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori GROUP BY a.id order by id asc");
        $total_retur_penjualan_nag = 0;
        $total_retur_penjualan_nak = 0;
        $total_retur_penjualan_all = 0;
        while($row2 = mysqli_fetch_array($sql2)){
          $retur_penjualan_nag = $row2['total_nag'] ?? 0;
          $retur_penjualan_nak = $row2['total_nak'] ?? 0;
          $retur_penjualan_all = $row2['total_all'] ?? 0;
          $per_retur_penjualan_nag = fsYtdSplPercent($retur_penjualan_nag, $penjualan_bersih_nag);
          $per_retur_penjualan_nak = fsYtdSplPercent($retur_penjualan_nak, $penjualan_bersih_nak);
          $per_retur_penjualan_all = fsYtdSplPercent($retur_penjualan_all, $penjualan_bersih_all);
          $rpj_nag = $retur_penjualan_nag > 0 ? number_format($retur_penjualan_nag,2) : '(' . number_format(abs($retur_penjualan_nag),2) . ')';
          $rpj_nak = $retur_penjualan_nak > 0 ? number_format($retur_penjualan_nak,2) : '(' . number_format(abs($retur_penjualan_nak),2) . ')';
          $rpj_all = $retur_penjualan_all > 0 ? number_format($retur_penjualan_all,2) : '(' . number_format(abs($retur_penjualan_all),2) . ')';
          $total_retur_penjualan_nag += $retur_penjualan_nag;
          $total_retur_penjualan_nak += $retur_penjualan_nak;
          $total_retur_penjualan_all += $retur_penjualan_all;
          $per_total_retur_penjualan_nag = fsYtdSplPercent($total_retur_penjualan_nag, $penjualan_bersih_nag);
          $per_total_retur_penjualan_nak = fsYtdSplPercent($total_retur_penjualan_nak, $penjualan_bersih_nak);
          $per_total_retur_penjualan_all = fsYtdSplPercent($total_retur_penjualan_all, $penjualan_bersih_all);
          $total_rpj_nag = $total_retur_penjualan_nag > 0 ? number_format($total_retur_penjualan_nag,2) : '(' . number_format(abs($total_retur_penjualan_nag),2) . ')';
          $total_rpj_nak = $total_retur_penjualan_nak > 0 ? number_format($total_retur_penjualan_nak,2) : '(' . number_format(abs($total_retur_penjualan_nak),2) . ')';
          $total_rpj_all = $total_retur_penjualan_all > 0 ? number_format($total_retur_penjualan_all,2) : '(' . number_format(abs($total_retur_penjualan_all),2) . ')';
          echo "
          <tr>
          <td class='item-left'>{$row2['sub_kategori']}</td>";
          if ($profit_center == 'ALL') {
            echo "<td class='item-right'>{$rpj_nag}</td>";
            echo "<td class='item-right'>{$per_retur_penjualan_nag}%</td>";
            echo "<td class='item-right'>{$rpj_nak}</td>";
            echo "<td class='item-right'>{$per_retur_penjualan_nak}%</td>";
            echo "<td class='item-right'>{$rpj_all}</td>";
            echo "<td class='item-right'>{$per_retur_penjualan_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='item-right'>{$rpj_nag}</td>";
            echo "<td class='item-right'>{$per_retur_penjualan_nag}%</td>";
          }else{
            echo "<td class='item-right'>{$rpj_nak}</td>";
            echo "<td class='item-right'>{$per_retur_penjualan_nak}%</td>";
          }
          echo "<td class='item-italic'>{$row2['sub_kategori_eng']}</td>
          </tr>
          ";
        }
        ?>

        <tr class="total-line">
          <th class="total-left">TOTAL RETUR PENJUALAN</th>
          <?php 
          if ($profit_center == 'ALL') {
            echo "<td class='total-right'>{$total_rpj_nag}</td>";
            echo "<td class='item-right'>{$per_total_retur_penjualan_nag}%</td>";
            echo "<td class='total-right'>{$total_rpj_nak}</td>";
            echo "<td class='item-right'>{$per_total_retur_penjualan_nak}%</td>";
            echo "<td class='total-right'>{$total_rpj_all}</td>";
            echo "<td class='item-right'>{$per_total_retur_penjualan_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='total-right'>{$total_rpj_nag}</td>";
            echo "<td class='item-right'>{$per_total_retur_penjualan_nag}%</td>";
          }else{
            echo "<td class='total-right'>{$total_rpj_nak}</td>";
            echo "<td class='item-right'>{$per_total_retur_penjualan_nak}%</td>";
          }
          ?>
          <th class="total-italic">SALES RETURN TOTAL</th>
        </tr>

        <!-- Section POTONGAN PENJUALAN -->
        <tr class="spacer-small"></tr>
        <tr>
          <th class="section-left">POTONGAN PENJUALAN</th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            echo '<th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>';
          }elseif ($profit_center == 'NAG') {
            echo '<th></th>
            <th></th>';
          }else{
            echo '<th></th>
            <th></th>';
          }
          ?>
          <th class="section-right">SALES DISCOUNT</th>
        </tr>
        <tr class="spacer-small"></tr>
        <?php

        $sql3 = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('POTONGAN PENJUALAN')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, id_ctg4, ind_categori4 from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori GROUP BY a.id order by id asc");
        $total_potongan_penjualan_nag = 0;
        $total_potongan_penjualan_nak = 0;
        $total_potongan_penjualan_all = 0;
        while($row3 = mysqli_fetch_array($sql3)){
          $potongan_penjualan_nag = $row3['total_nag'] ?? 0;
          $potongan_penjualan_nak = $row3['total_nak'] ?? 0;
          $potongan_penjualan_all = $row3['total_all'] ?? 0;
          $per_potongan_penjualan_nag = fsYtdSplPercent($potongan_penjualan_nag, $penjualan_bersih_nag);
          $per_potongan_penjualan_nak = fsYtdSplPercent($potongan_penjualan_nak, $penjualan_bersih_nak);
          $per_potongan_penjualan_all = fsYtdSplPercent($potongan_penjualan_all, $penjualan_bersih_all);
          $ppj_nag = $potongan_penjualan_nag > 0 ? number_format($potongan_penjualan_nag,2) : '(' . number_format(abs($potongan_penjualan_nag),2) . ')';
          $ppj_nak = $potongan_penjualan_nak > 0 ? number_format($potongan_penjualan_nak,2) : '(' . number_format(abs($potongan_penjualan_nak),2) . ')';
          $ppj_all = $potongan_penjualan_all > 0 ? number_format($potongan_penjualan_all,2) : '(' . number_format(abs($potongan_penjualan_all),2) . ')';
          $total_potongan_penjualan_nag += $potongan_penjualan_nag;
          $total_potongan_penjualan_nak += $potongan_penjualan_nak;
          $total_potongan_penjualan_all += $potongan_penjualan_all;
          $per_total_potongan_penjualan_nag = fsYtdSplPercent($total_potongan_penjualan_nag, $penjualan_bersih_nag);
          $per_total_potongan_penjualan_nak = fsYtdSplPercent($total_potongan_penjualan_nak, $penjualan_bersih_nak);
          $per_total_potongan_penjualan_all = fsYtdSplPercent($total_potongan_penjualan_all, $penjualan_bersih_all);
          $total_ppj_nag = $total_potongan_penjualan_nag > 0 ? number_format($total_potongan_penjualan_nag,2) : '(' . number_format(abs($total_potongan_penjualan_nag),2) . ')';
          $total_ppj_nak = $total_potongan_penjualan_nak > 0 ? number_format($total_potongan_penjualan_nak,2) : '(' . number_format(abs($total_potongan_penjualan_nak),2) . ')';
          $total_ppj_all = $total_potongan_penjualan_all > 0 ? number_format($total_potongan_penjualan_all,2) : '(' . number_format(abs($total_potongan_penjualan_all),2) . ')';
          echo "
          <tr>
          <td class='item-left'>{$row3['sub_kategori']}</td>";
          if ($profit_center == 'ALL') {
            echo "<td class='item-right'>{$ppj_nag}</td>";
            echo "<td class='item-right'>{$per_potongan_penjualan_nag}%</td>";
            echo "<td class='item-right'>{$ppj_nak}</td>";
            echo "<td class='item-right'>{$per_potongan_penjualan_nak}%</td>";
            echo "<td class='item-right'>{$ppj_all}</td>";
            echo "<td class='item-right'>{$per_potongan_penjualan_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='item-right'>{$ppj_nag}</td>";
            echo "<td class='item-right'>{$per_potongan_penjualan_nag}%</td>";
          }else{
            echo "<td class='item-right'>{$ppj_nak}</td>";
            echo "<td class='item-right'>{$per_potongan_penjualan_nak}%</td>";
          }
          echo "<td class='item-italic'>{$row3['sub_kategori_eng']}</td>
          </tr>
          ";
        }
        ?>

        <tr class="total-line">
          <th class="total-left">TOTAL POTONGAN PENJUALAN</th>
          <?php 
          if ($profit_center == 'ALL') {
            echo "<td class='total-right'>{$total_ppj_nag}</td>";
            echo "<td class='item-right'>{$per_total_potongan_penjualan_nag}%</td>";
            echo "<td class='total-right'>{$total_ppj_nak}</td>";
            echo "<td class='item-right'>{$per_total_potongan_penjualan_nak}%</td>";
            echo "<td class='total-right'>{$total_ppj_all}</td>";
            echo "<td class='item-right'>{$per_total_potongan_penjualan_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='total-right'>{$total_ppj_nag}</td>";
            echo "<td class='item-right'>{$per_total_potongan_penjualan_nag}%</td>";
          }else{
            echo "<td class='total-right'>{$total_ppj_nak}</td>";
            echo "<td class='item-right'>{$per_total_potongan_penjualan_nak}%</td>";
          }
          ?>
          <th class="total-italic">SALES DISCOUNT TOTAL</th>
        </tr>

        <tr class="spacer-small"></tr>

        <tr class="grand-total">
          <th class="grand-left">PENJUALAN BERSIH</th>
          <?php
          $total_penjualan_bersih_nag = $total_penjualan_kotor_nag + $total_retur_penjualan_nag + $total_potongan_penjualan_nag;
          $total_penjualan_bersih_nak = $total_penjualan_kotor_nak + $total_retur_penjualan_nak + $total_potongan_penjualan_nak;
          $total_penjualan_bersih_all = $total_penjualan_kotor_all + $total_retur_penjualan_all + $total_potongan_penjualan_all;

          $total_pbsh_nag = $total_penjualan_bersih_nag > 0 ? number_format($total_penjualan_bersih_nag,2) : '(' . number_format(abs($total_penjualan_bersih_nag),2) . ')';
          $total_pbsh_nak = $total_penjualan_bersih_nak > 0 ? number_format($total_penjualan_bersih_nak,2) : '(' . number_format(abs($total_penjualan_bersih_nak),2) . ')';
          $total_pbsh_all = $total_penjualan_bersih_all > 0 ? number_format($total_penjualan_bersih_all,2) : '(' . number_format(abs($total_penjualan_bersih_all),2) . ')';

          if ($profit_center == 'ALL') {
            echo "<th class='grand-right'>{$total_pbsh_nag}</th>";
            echo "<th class='grand-right'>100%</th>";
            echo "<th class='grand-right'>{$total_pbsh_nak}</th>";
            echo "<th class='grand-right'>100%</th>";
            echo "<th class='grand-right'>{$total_pbsh_all}</th>";
            echo "<th class='grand-right'>100%</th>";
          }elseif ($profit_center == 'NAG') {
            echo "<th class='grand-right'>{$total_pbsh_nag}</th>";
            echo "<th class='grand-right'>100%</th>";
          }else{
            echo "<th class='grand-right'>{$total_pbsh_nak}</th>";
            echo "<th class='grand-right'>100%</th>";
          }
          ?>
          <th class="grand-italic">NET SALES</th>
        </tr>
        <tr class="spacer-small"></tr>
        <tr>
          <th class="section-left">BEBAN POKOK PENJUALAN</th>
          <?php
          if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $profit_center = isset($_POST['h_profit_center']) ? $_POST['h_profit_center']: null;
          }

          if ($profit_center == 'ALL') {
            echo '<th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>';
          }elseif ($profit_center == 'NAG') {
            echo '<th></th>
            <th></th>';
          }else{
            echo '<th></th>
            <th></th>';
          }
          ?>
          <th class="section-right">COST OF GOODS SOLD</th>
        </tr>
        <tr class="spacer-small"></tr>
        <?php

        require_once __DIR__ . '/../fs_spl_biaya_produksi.php'; // baris Biaya produksi
        $sql4 = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('BEBAN POKOK PENJUALAN')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, ".fsSplKolomKat4('a')." from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori GROUP BY a.id order by id asc");
        $total_beban_pokok_nag = 0;
        $total_beban_pokok_nak = 0;
        $total_beban_pokok_all = 0;
        while($row4 = mysqli_fetch_array($sql4)){
          $beban_pokok_nag = $row4['total_nag'] ?? 0;
          $beban_pokok_nak = $row4['total_nak'] ?? 0;
          $beban_pokok_all = $row4['total_all'] ?? 0;
          $per_beban_pokok_nag = fsYtdSplPercent($beban_pokok_nag, $penjualan_bersih_nag);
          $per_beban_pokok_nak = fsYtdSplPercent($beban_pokok_nak, $penjualan_bersih_nak);
          $per_beban_pokok_all = fsYtdSplPercent($beban_pokok_all, $penjualan_bersih_all);
          $bpp_nag = $beban_pokok_nag > 0 ? number_format($beban_pokok_nag,2) : '(' . number_format(abs($beban_pokok_nag),2) . ')';
          $bpp_nak = $beban_pokok_nak > 0 ? number_format($beban_pokok_nak,2) : '(' . number_format(abs($beban_pokok_nak),2) . ')';
          $bpp_all = $beban_pokok_all > 0 ? number_format($beban_pokok_all,2) : '(' . number_format(abs($beban_pokok_all),2) . ')';
          $total_beban_pokok_nag += $beban_pokok_nag;
          $total_beban_pokok_nak += $beban_pokok_nak;
          $total_beban_pokok_all += $beban_pokok_all;
          $per_total_beban_pokok_nag = fsYtdSplPercent($total_beban_pokok_nag, $penjualan_bersih_nag);
          $per_total_beban_pokok_nak = fsYtdSplPercent($total_beban_pokok_nak, $penjualan_bersih_nak);
          $per_total_beban_pokok_all = fsYtdSplPercent($total_beban_pokok_all, $penjualan_bersih_all);
          $total_bpp_nag = $total_beban_pokok_nag > 0 ? number_format($total_beban_pokok_nag,2) : '(' . number_format(abs($total_beban_pokok_nag),2) . ')';
          $total_bpp_nak = $total_beban_pokok_nak > 0 ? number_format($total_beban_pokok_nak,2) : '(' . number_format(abs($total_beban_pokok_nak),2) . ')';
          $total_bpp_all = $total_beban_pokok_all > 0 ? number_format($total_beban_pokok_all,2) : '(' . number_format(abs($total_beban_pokok_all),2) . ')';
          echo "
          <tr>
          <td class='item-left'>{$row4['sub_kategori']}</td>";
          if ($profit_center == 'ALL') {
            echo "<td class='item-right'>{$bpp_nag}</td>";
            echo "<td class='item-right'>{$per_beban_pokok_nag}%</td>";
            echo "<td class='item-right'>{$bpp_nak}</td>";
            echo "<td class='item-right'>{$per_beban_pokok_nak}%</td>";
            echo "<td class='item-right'>{$bpp_all}</td>";
            echo "<td class='item-right'>{$per_beban_pokok_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='item-right'>{$bpp_nag}</td>";
            echo "<td class='item-right'>{$per_beban_pokok_nag}%</td>";
          }else{
            echo "<td class='item-right'>{$bpp_nak}</td>";
            echo "<td class='item-right'>{$per_beban_pokok_nak}%</td>";
          }
          echo "<td class='item-italic'>{$row4['sub_kategori_eng']}</td>
          </tr>
          ";
        }
        ?>

        <tr class="total-line">
          <th class="total-left">HARGA POKOK PENJUALAN</th>
          <?php 
          if ($profit_center == 'ALL') {
            echo "<td class='total-right'>{$total_bpp_nag}</td>";
            echo "<td class='item-right'>{$per_total_beban_pokok_nag}%</td>";
            echo "<td class='total-right'>{$total_bpp_nak}</td>";
            echo "<td class='item-right'>{$per_total_beban_pokok_nak}%</td>";
            echo "<td class='total-right'>{$total_bpp_all}</td>";
            echo "<td class='item-right'>{$per_total_beban_pokok_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='total-right'>{$total_bpp_nag}</td>";
            echo "<td class='item-right'>{$per_total_beban_pokok_nag}%</td>";
          }else{
            echo "<td class='total-right'>{$total_bpp_nak}</td>";
            echo "<td class='item-right'>{$per_total_beban_pokok_nak}%</td>";
          }
          ?>
          <th class="total-italic">COST OF GOODS SOLD</th>
        </tr>
        <tr class="spacer-small"></tr>

        <tr class="grand-total">
          <th class="grand-left">LABA RUGI KOTOR</th>
          <?php
          $total_laba_rugi_kotor_nag = $total_penjualan_bersih_nag + $total_beban_pokok_nag;
          $total_laba_rugi_kotor_nak = $total_penjualan_bersih_nak + $total_beban_pokok_nak;
          $total_laba_rugi_kotor_all = $total_penjualan_bersih_all + $total_beban_pokok_all;

          $total_lrk_nag = $total_laba_rugi_kotor_nag > 0 ? number_format($total_laba_rugi_kotor_nag,2) : '(' . number_format(abs($total_laba_rugi_kotor_nag),2) . ')';
          $total_lrk_nak = $total_laba_rugi_kotor_nak > 0 ? number_format($total_laba_rugi_kotor_nak,2) : '(' . number_format(abs($total_laba_rugi_kotor_nak),2) . ')';
          $total_lrk_all = $total_laba_rugi_kotor_all > 0 ? number_format($total_laba_rugi_kotor_all,2) : '(' . number_format(abs($total_laba_rugi_kotor_all),2) . ')';

          $per_total_laba_rugi_kotor_nag = fsYtdSplPercent($total_laba_rugi_kotor_nag, $penjualan_bersih_nag);
          $per_total_laba_rugi_kotor_nak = fsYtdSplPercent($total_laba_rugi_kotor_nak, $penjualan_bersih_nak);
          $per_total_laba_rugi_kotor_all = fsYtdSplPercent($total_laba_rugi_kotor_all, $penjualan_bersih_all);

          if ($profit_center == 'ALL') {
            echo "<th class='grand-right'>{$total_lrk_nag}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_kotor_nag}%</th>";
            echo "<th class='grand-right'>{$total_lrk_nak}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_kotor_nak}%</th>";
            echo "<th class='grand-right'>{$total_lrk_all}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_kotor_all}%</th>";
          }elseif ($profit_center == 'NAG') {
            echo "<th class='grand-right'>{$total_lrk_nag}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_kotor_nag}%</th>";
          }else{
            echo "<th class='grand-right'>{$total_lrk_nak}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_kotor_nak}%</th>";
          }
          ?>
          <th class="grand-italic">GROSS PROFIT / (LOSS)</th>
        </tr>

        <tr class="spacer-small"></tr>
        <?php

        $sql5 = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('BEBAN LAINNYA')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, id_ctg4, ind_categori4 from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori GROUP BY a.id order by id asc");
        $total_beban_lainnya_nag = 0;
        $total_beban_lainnya_nak = 0;
        $total_beban_lainnya_all = 0;
        while($row5 = mysqli_fetch_array($sql5)){
          $beban_lainnya_nag = $row5['total_nag'] ?? 0;
          $beban_lainnya_nak = $row5['total_nak'] ?? 0;
          $beban_lainnya_all = $row5['total_all'] ?? 0;
          $per_beban_lainnya_nag = fsYtdSplPercent($beban_lainnya_nag, $penjualan_bersih_nag);
          $per_beban_lainnya_nak = fsYtdSplPercent($beban_lainnya_nak, $penjualan_bersih_nak);
          $per_beban_lainnya_all = fsYtdSplPercent($beban_lainnya_all, $penjualan_bersih_all);
          $bln_nag = $beban_lainnya_nag > 0 ? number_format($beban_lainnya_nag,2) : '(' . number_format(abs($beban_lainnya_nag),2) . ')';
          $bln_nak = $beban_lainnya_nak > 0 ? number_format($beban_lainnya_nak,2) : '(' . number_format(abs($beban_lainnya_nak),2) . ')';
          $bln_all = $beban_lainnya_all > 0 ? number_format($beban_lainnya_all,2) : '(' . number_format(abs($beban_lainnya_all),2) . ')';
          $total_beban_lainnya_nag += $beban_lainnya_nag;
          $total_beban_lainnya_nak += $beban_lainnya_nak;
          $total_beban_lainnya_all += $beban_lainnya_all;
          $per_total_beban_lainnya_nag = fsYtdSplPercent($total_beban_lainnya_nag, $penjualan_bersih_nag);
          $per_total_beban_lainnya_nak = fsYtdSplPercent($total_beban_lainnya_nak, $penjualan_bersih_nak);
          $per_total_beban_lainnya_all = fsYtdSplPercent($total_beban_lainnya_all, $penjualan_bersih_all);
          $total_bln_nag = $total_beban_lainnya_nag > 0 ? number_format($total_beban_lainnya_nag,2) : '(' . number_format(abs($total_beban_lainnya_nag),2) . ')';
          $total_bln_nak = $total_beban_lainnya_nak > 0 ? number_format($total_beban_lainnya_nak,2) : '(' . number_format(abs($total_beban_lainnya_nak),2) . ')';
          $total_bln_all = $total_beban_lainnya_all > 0 ? number_format($total_beban_lainnya_all,2) : '(' . number_format(abs($total_beban_lainnya_all),2) . ')';
          echo "
          <tr>
          <td class='item-left'>{$row5['sub_kategori']}</td>";
          if ($profit_center == 'ALL') {
            echo "<td class='item-right'>{$bln_nag}</td>";
            echo "<td class='item-right'>{$per_beban_lainnya_nag}%</td>";
            echo "<td class='item-right'>{$bln_nak}</td>";
            echo "<td class='item-right'>{$per_beban_lainnya_nak}%</td>";
            echo "<td class='item-right'>{$bln_all}</td>";
            echo "<td class='item-right'>{$per_beban_lainnya_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='item-right'>{$bln_nag}</td>";
            echo "<td class='item-right'>{$per_beban_lainnya_nag}%</td>";
          }else{
            echo "<td class='item-right'>{$bln_nak}</td>";
            echo "<td class='item-right'>{$per_beban_lainnya_nak}%</td>";
          }
          echo "<td class='item-italic'>{$row5['sub_kategori_eng']}</td>
          </tr>
          ";
        }
        ?>

        <tr class="spacer-small"></tr>

        <tr class="grand-total">
          <th class="grand-left">LABA / (RUGI) SEBELUM BUNGA DAN PAJAK</th>
          <?php
          $total_laba_rugi_sebelum_bunga_nag = $total_laba_rugi_kotor_nag + $total_beban_lainnya_nag;
          $total_laba_rugi_sebelum_bunga_nak = $total_laba_rugi_kotor_nak + $total_beban_lainnya_nak;
          $total_laba_rugi_sebelum_bunga_all = $total_laba_rugi_kotor_all + $total_beban_lainnya_all;

          $total_lrsb_nag = $total_laba_rugi_sebelum_bunga_nag > 0 ? number_format($total_laba_rugi_sebelum_bunga_nag,2) : '(' . number_format(abs($total_laba_rugi_sebelum_bunga_nag),2) . ')';
          $total_lrsb_nak = $total_laba_rugi_sebelum_bunga_nak > 0 ? number_format($total_laba_rugi_sebelum_bunga_nak,2) : '(' . number_format(abs($total_laba_rugi_sebelum_bunga_nak),2) . ')';
          $total_lrsb_all = $total_laba_rugi_sebelum_bunga_all > 0 ? number_format($total_laba_rugi_sebelum_bunga_all,2) : '(' . number_format(abs($total_laba_rugi_sebelum_bunga_all),2) . ')';

          $per_total_laba_rugi_sebelum_bunga_nag = fsYtdSplPercent($total_laba_rugi_sebelum_bunga_nag, $penjualan_bersih_nag);
          $per_total_laba_rugi_sebelum_bunga_nak = fsYtdSplPercent($total_laba_rugi_sebelum_bunga_nak, $penjualan_bersih_nak);
          $per_total_laba_rugi_sebelum_bunga_all = fsYtdSplPercent($total_laba_rugi_sebelum_bunga_all, $penjualan_bersih_all);

          if ($profit_center == 'ALL') {
            echo "<th class='grand-right'>{$total_lrsb_nag}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_bunga_nag}%</th>";
            echo "<th class='grand-right'>{$total_lrsb_nak}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_bunga_nak}%</th>";
            echo "<th class='grand-right'>{$total_lrsb_all}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_bunga_all}%</th>";
          }elseif ($profit_center == 'NAG') {
            echo "<th class='grand-right'>{$total_lrsb_nag}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_bunga_nag}%</th>";
          }else{
            echo "<th class='grand-right'>{$total_lrsb_nak}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_bunga_nak}%</th>";
          }
          ?>
          <th class="grand-italic">PROFIT / (LOSS) BEFORE INTEREST AND TAX</th>
        </tr>

        <tr class="spacer-small"></tr>
        <?php

        $sql6 = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('BEBAN BUNGA')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, id_ctg4, ind_categori4 from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori GROUP BY a.id order by id asc");
        $total_beban_bunga_nag = 0;
        $total_beban_bunga_nak = 0;
        $total_beban_bunga_all = 0;
        while($row6 = mysqli_fetch_array($sql6)){
          $beban_bunga_nag = $row6['total_nag'] ?? 0;
          $beban_bunga_nak = $row6['total_nak'] ?? 0;
          $beban_bunga_all = $row6['total_all'] ?? 0;
          $per_beban_bunga_nag = fsYtdSplPercent($beban_bunga_nag, $penjualan_bersih_nag);
          $per_beban_bunga_nak = fsYtdSplPercent($beban_bunga_nak, $penjualan_bersih_nak);
          $per_beban_bunga_all = fsYtdSplPercent($beban_bunga_all, $penjualan_bersih_all);
          $bbng_nag = $beban_bunga_nag > 0 ? number_format($beban_bunga_nag,2) : '(' . number_format(abs($beban_bunga_nag),2) . ')';
          $bbng_nak = $beban_bunga_nak > 0 ? number_format($beban_bunga_nak,2) : '(' . number_format(abs($beban_bunga_nak),2) . ')';
          $bbng_all = $beban_bunga_all > 0 ? number_format($beban_bunga_all,2) : '(' . number_format(abs($beban_bunga_all),2) . ')';
          $total_beban_bunga_nag += $beban_bunga_nag;
          $total_beban_bunga_nak += $beban_bunga_nak;
          $total_beban_bunga_all += $beban_bunga_all;
          $per_total_beban_bunga_nag = fsYtdSplPercent($total_beban_bunga_nag, $penjualan_bersih_nag);
          $per_total_beban_bunga_nak = fsYtdSplPercent($total_beban_bunga_nak, $penjualan_bersih_nak);
          $per_total_beban_bunga_all = fsYtdSplPercent($total_beban_bunga_all, $penjualan_bersih_all);
          $total_bbng_nag = $total_beban_bunga_nag > 0 ? number_format($total_beban_bunga_nag,2) : '(' . number_format(abs($total_beban_bunga_nag),2) . ')';
          $total_bbng_nak = $total_beban_bunga_nak > 0 ? number_format($total_beban_bunga_nak,2) : '(' . number_format(abs($total_beban_bunga_nak),2) . ')';
          $total_bbng_all = $total_beban_bunga_all > 0 ? number_format($total_beban_bunga_all,2) : '(' . number_format(abs($total_beban_bunga_all),2) . ')';
          echo "
          <tr>
          <td class='item-left'>{$row6['sub_kategori']}</td>";
          if ($profit_center == 'ALL') {
            echo "<td class='item-right'>{$bbng_nag}</td>";
            echo "<td class='item-right'>{$per_beban_bunga_nag}%</td>";
            echo "<td class='item-right'>{$bbng_nak}</td>";
            echo "<td class='item-right'>{$per_beban_bunga_nak}%</td>";
            echo "<td class='item-right'>{$bbng_all}</td>";
            echo "<td class='item-right'>{$per_beban_bunga_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='item-right'>{$bbng_nag}</td>";
            echo "<td class='item-right'>{$per_beban_bunga_nag}%</td>";
          }else{
            echo "<td class='item-right'>{$bbng_nak}</td>";
            echo "<td class='item-right'>{$per_beban_bunga_nak}%</td>";
          }
          echo "<td class='item-italic'>{$row6['sub_kategori_eng']}</td>
          </tr>
          ";
        }
        ?>

        <tr class="spacer-small"></tr>

        <tr class="grand-total">
          <th class="grand-left">LABA / (RUGI) SEBELUM PAJAK</th>
          <?php
          $total_laba_rugi_sebelum_pajak_nag = $total_laba_rugi_sebelum_bunga_nag + $total_beban_bunga_nag;
          $total_laba_rugi_sebelum_pajak_nak = $total_laba_rugi_sebelum_bunga_nak + $total_beban_bunga_nak;
          $total_laba_rugi_sebelum_pajak_all = $total_laba_rugi_sebelum_bunga_all + $total_beban_bunga_all;

          $total_lrsp_nag = $total_laba_rugi_sebelum_pajak_nag > 0 ? number_format($total_laba_rugi_sebelum_pajak_nag,2) : '(' . number_format(abs($total_laba_rugi_sebelum_pajak_nag),2) . ')';
          $total_lrsp_nak = $total_laba_rugi_sebelum_pajak_nak > 0 ? number_format($total_laba_rugi_sebelum_pajak_nak,2) : '(' . number_format(abs($total_laba_rugi_sebelum_pajak_nak),2) . ')';
          $total_lrsp_all = $total_laba_rugi_sebelum_pajak_all > 0 ? number_format($total_laba_rugi_sebelum_pajak_all,2) : '(' . number_format(abs($total_laba_rugi_sebelum_pajak_all),2) . ')';

          $per_total_laba_rugi_sebelum_pajak_nag = fsYtdSplPercent($total_laba_rugi_sebelum_pajak_nag, $penjualan_bersih_nag);
          $per_total_laba_rugi_sebelum_pajak_nak = fsYtdSplPercent($total_laba_rugi_sebelum_pajak_nak, $penjualan_bersih_nak);
          $per_total_laba_rugi_sebelum_pajak_all = fsYtdSplPercent($total_laba_rugi_sebelum_pajak_all, $penjualan_bersih_all);

          if ($profit_center == 'ALL') {
            echo "<th class='grand-right'>{$total_lrsp_nag}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_pajak_nag}%</th>";
            echo "<th class='grand-right'>{$total_lrsp_nak}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_pajak_nak}%</th>";
            echo "<th class='grand-right'>{$total_lrsp_all}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_pajak_all}%</th>";
          }elseif ($profit_center == 'NAG') {
            echo "<th class='grand-right'>{$total_lrsp_nag}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_pajak_nag}%</th>";
          }else{
            echo "<th class='grand-right'>{$total_lrsp_nak}</th>";
            echo "<th class='grand-right'>{$per_total_laba_rugi_sebelum_pajak_nak}%</th>";
          }
          ?>
          <th class="grand-italic">PROFIT / (LOSS) BEFORE TAX</th>
        </tr>

        <tr class="spacer-small"></tr>
        <?php

        $sql7 = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('BEBAN PAJAK')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, id_ctg4, ind_categori4 from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori GROUP BY a.id order by id asc");
        $total_beban_pajak_nag = 0;
        $total_beban_pajak_nak = 0;
        $total_beban_pajak_all = 0;
        while($row7 = mysqli_fetch_array($sql7)){
          $beban_pajak_nag = $row7['total_nag'] ?? 0;
          $beban_pajak_nak = $row7['total_nak'] ?? 0;
          $beban_pajak_all = $row7['total_all'] ?? 0;
          $per_beban_pajak_nag = fsYtdSplPercent($beban_pajak_nag, $penjualan_bersih_nag);
          $per_beban_pajak_nak = fsYtdSplPercent($beban_pajak_nak, $penjualan_bersih_nak);
          $per_beban_pajak_all = fsYtdSplPercent($beban_pajak_all, $penjualan_bersih_all);
          $bpjk_nag = $beban_pajak_nag > 0 ? number_format($beban_pajak_nag,2) : '(' . number_format(abs($beban_pajak_nag),2) . ')';
          $bpjk_nak = $beban_pajak_nak > 0 ? number_format($beban_pajak_nak,2) : '(' . number_format(abs($beban_pajak_nak),2) . ')';
          $bpjk_all = $beban_pajak_all > 0 ? number_format($beban_pajak_all,2) : '(' . number_format(abs($beban_pajak_all),2) . ')';
          $total_beban_pajak_nag += $beban_pajak_nag;
          $total_beban_pajak_nak += $beban_pajak_nak;
          $total_beban_pajak_all += $beban_pajak_all;
          $per_total_beban_pajak_nag = fsYtdSplPercent($total_beban_pajak_nag, $penjualan_bersih_nag);
          $per_total_beban_pajak_nak = fsYtdSplPercent($total_beban_pajak_nak, $penjualan_bersih_nak);
          $per_total_beban_pajak_all = fsYtdSplPercent($total_beban_pajak_all, $penjualan_bersih_all);
          $total_bpjk_nag = $total_beban_pajak_nag > 0 ? number_format($total_beban_pajak_nag,2) : '(' . number_format(abs($total_beban_pajak_nag),2) . ')';
          $total_bpjk_nak = $total_beban_pajak_nak > 0 ? number_format($total_beban_pajak_nak,2) : '(' . number_format(abs($total_beban_pajak_nak),2) . ')';
          $total_bpjk_all = $total_beban_pajak_all > 0 ? number_format($total_beban_pajak_all,2) : '(' . number_format(abs($total_beban_pajak_all),2) . ')';
          echo "
          <tr>
          <td class='item-left'>{$row7['sub_kategori']}</td>";
          if ($profit_center == 'ALL') {
            echo "<td class='item-right'>{$bpjk_nag}</td>";
            echo "<td class='item-right'>{$per_beban_pajak_nag}%</td>";
            echo "<td class='item-right'>{$bpjk_nak}</td>";
            echo "<td class='item-right'>{$per_beban_pajak_nak}%</td>";
            echo "<td class='item-right'>{$bpjk_all}</td>";
            echo "<td class='item-right'>{$per_beban_pajak_all}%</td>";
          }elseif ($profit_center == 'NAG') {
            echo "<td class='item-right'>{$bpjk_nag}</td>";
            echo "<td class='item-right'>{$per_beban_pajak_nag}%</td>";
          }else{
            echo "<td class='item-right'>{$bpjk_nak}</td>";
            echo "<td class='item-right'>{$per_beban_pajak_nak}%</td>";
          }
          echo "<td class='item-italic'>{$row7['sub_kategori_eng']}</td>
          </tr>
          ";
        }
        ?>

        <tr class="spacer-small"></tr>

        <?php
          // Laba Bersih: hanya dihitung (CF Indirect pakai $total_lrsp_*), barisnya diganti Sebelum Penyesuaian
          $total_laba_rugi_bersih_nag = $total_laba_rugi_sebelum_pajak_nag + $total_beban_pajak_nag;
          $total_laba_rugi_bersih_nak = $total_laba_rugi_sebelum_pajak_nak + $total_beban_pajak_nak;
          $total_laba_rugi_bersih_all = $total_laba_rugi_sebelum_pajak_all + $total_beban_pajak_all;

          $total_lrsp_nag = $total_laba_rugi_bersih_nag > 0 ? number_format($total_laba_rugi_bersih_nag,2) : '(' . number_format(abs($total_laba_rugi_bersih_nag),2) . ')';
          $total_lrsp_nak = $total_laba_rugi_bersih_nak > 0 ? number_format($total_laba_rugi_bersih_nak,2) : '(' . number_format(abs($total_laba_rugi_bersih_nak),2) . ')';
          $total_lrsp_all = $total_laba_rugi_bersih_all > 0 ? number_format($total_laba_rugi_bersih_all,2) : '(' . number_format(abs($total_laba_rugi_bersih_all),2) . ')';

          $per_total_laba_rugi_bersih_nag = fsYtdSplPercent($total_laba_rugi_bersih_nag, $penjualan_bersih_nag);
          $per_total_laba_rugi_bersih_nak = fsYtdSplPercent($total_laba_rugi_bersih_nak, $penjualan_bersih_nak);
          $per_total_laba_rugi_bersih_all = fsYtdSplPercent($total_laba_rugi_bersih_all, $penjualan_bersih_all);

        // Penyesuaian beban yang ditanggung pihak berelasi (COA 8.97-8.99).
        // $total_lrsp_* (dipakai CF Indirect) sengaja tidak diubah.
        $sql8 = mysqli_query($conn2,"select id, sub_kategori, sum(saldo_akhir_nag) total_nag, sum(saldo_akhir_nak) total_nak, sum(saldo_akhir_all) total_all, sub_kategori_eng from (select id,ref,sub_kategori,sub_kategori_eng from fs_kategori_laporan where status = 'Y' and kategori in ('BEBAN DITANGGUNG PIHAK BERELASI')) a left JOIN
          (select a.*,sum(b.saldo_akhir) saldo_akhir_nag, sum(c.saldo_akhir) saldo_akhir_nak, sum(b.saldo_akhir + c.saldo_akhir) saldo_akhir_all from 
          (select no_coa, nama_coa, id_ctg2, id_ctg4, ind_categori4 from mastercoa_v2 a left join (select a.id_ctg5 as id_ctg5A,a.ind_name as indname5,a.eng_name as engname5, b.ind_name as indname4,b.eng_name as engname4, c.ind_name as indname3,c.eng_name as engname3, d.ind_name as indname2,d.eng_name as engname2, e.ind_name as indname1,e.eng_name as engname1 from master_coa_ctg5 a INNER JOIN master_coa_ctg4 b on b.id_ctg4 = a.id_ctg4 INNER JOIN master_coa_ctg3 c on c.id_ctg3 = a.id_ctg3 INNER JOIN master_coa_ctg2 d on d.id_ctg2 = a.id_ctg2 INNER JOIN master_coa_ctg1 e on e.id_ctg1 = a.id_ctg1 GROUP BY a.id_ctg5) b on b.id_ctg5A =a.id_ctg5 GROUP BY no_coa) a 
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAG' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAG' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) b on b.no_coa = a.no_coa
          left join 
          (select no_coa, saldo saldo_awal, debit_idr, credit_idr, (saldo + credit_idr - debit_idr) saldo_akhir from (select a.no_coa, saldo, COALESCE(credit_idr,0) credit_idr, COALESCE(debit_idr,0) debit_idr from (select no_coa ,$kata_filter as saldo from fs_saldo_awal_tb where profit_center = 'NAK' order by no_coa asc) a LEFT JOIN (select profit_center, no_coa, sum(credit) credit,sum(debit) debit,IF(sum(debit) = sum(credit),'B','NB') balance,sum(ROUND(credit * rate,2)) credit_idr,sum(ROUND(debit * rate,2)) debit_idr,IF(sum(ROUND(debit * rate,2)) = sum(ROUND(credit * rate,2)),'B','NB') balance_idr from tbl_list_journal where tgl_journal BETWEEN (select tgl_awal from tbl_tgl_tb where bulan = '$bulan_awal' and tahun = '$tahun_awal') and (select tgl_akhir from tbl_tgl_tb where bulan = '$bulan_akhir' and tahun = '$tahun_akhir') and profit_center = 'NAK' group by no_coa) e on e.no_coa = a.no_coa) a order by no_coa asc) c on c.no_coa = a.no_coa GROUP BY id_ctg4) b on b.ind_categori4 = a.sub_kategori GROUP BY a.id order by id asc");
        $beban_berelasi = ['nag' => 0, 'nak' => 0, 'all' => 0];
        while ($row8 = mysqli_fetch_array($sql8)) {
          $beban_berelasi['nag'] += $row8['total_nag'] ?? 0;
          $beban_berelasi['nak'] += $row8['total_nak'] ?? 0;
          $beban_berelasi['all'] += $row8['total_all'] ?? 0;
        }
        $laba_sebelum_berelasi = ['nag' => $total_laba_rugi_bersih_nag, 'nak' => $total_laba_rugi_bersih_nak, 'all' => $total_laba_rugi_bersih_all];
        $laba_setelah_berelasi = [];
        foreach ($laba_sebelum_berelasi as $k => $v) { $laba_setelah_berelasi[$k] = $v + $beban_berelasi[$k]; }
        $basis_berelasi = ['nag' => $penjualan_bersih_nag, 'nak' => $penjualan_bersih_nak, 'all' => $penjualan_bersih_all];

        // cetak sel angka + % sesuai pilihan profit center
        $sel_berelasi = function ($nilai, $kelas) use ($profit_center, $basis_berelasi) {
          $pcs = ($profit_center == 'ALL') ? ['nag', 'nak', 'all'] : (($profit_center == 'NAG') ? ['nag'] : ['nak']);
          $out = '';
          foreach ($pcs as $pc) {
            $v = $nilai[$pc];
            $teks = $v > 0 ? number_format($v,2) : '(' . number_format(abs($v),2) . ')';
            $out .= "<th class='{$kelas}'>{$teks}</th><th class='{$kelas}'>" . fsYtdSplPercent($v, $basis_berelasi[$pc]) . "%</th>";
          }
          return $out;
        };
        ?>

        <tr class="spacer-small"></tr>
        <tr class="grand-total">
          <th class="grand-left">LABA / (RUGI) SEBELUM PENYESUAIAN BEBAN YANG DITANGGUNG PIHAK BERELASI</th>
          <?= $sel_berelasi($laba_sebelum_berelasi, 'grand-right'); ?>
          <th class="grand-italic">NET PROFIT / (LOSS) BEFORE ADJUSTMENT FOR EXPENSES BORNE BY RELATED PARTIES</th>
        </tr>
        <tr>
          <th class="total-left">BEBAN YANG DITANGGUNG PIHAK BERELASI</th>
          <?= $sel_berelasi($beban_berelasi, 'total-right'); ?>
          <th class="total-italic">EXPENSES BORNE BY RELATED PARTIES</th>
        </tr>
        <tr class="grand-total">
          <th class="grand-left">LABA / (RUGI) SETELAH PENYESUAIAN BEBAN YANG DITANGGUNG PIHAK BERELASI</th>
          <?= $sel_berelasi($laba_setelah_berelasi, 'grand-right'); ?>
          <th class="grand-italic">NET PROFIT / (LOSS) AFTER ADJUSTMENT FOR EXPENSES BORNE BY RELATED PARTIES</th>
        </tr>
        </tbody>


      </table>
    </div>
  </div>
</div>
</div>




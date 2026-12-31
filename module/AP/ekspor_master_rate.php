<html>
<head>
    <title>Export Data Ke Excel </title>
</head>
<body>
    <style type="text/css">
        body{
            font-family: sans-serif;
        }
        table{
            margin: 20px auto;
            border-collapse: collapse;
        }
        table th,
        table td{
            border: 1px solid #3c3c3c;
            padding: 3px 8px;

        }
        a{
            background: blue;
            color: #fff;
            padding: 8px 10px;
            text-decoration: none;
            border-radius: 2px;
        }
    </style>

    <?php
    header("Content-type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=Master Rate.xls");
    $type_curr = isset($_GET['type_curr']) ? trim($_GET['type_curr']) : 'ALL';
    $curr      = isset($_GET['curr'])      ? trim($_GET['curr'])      : 'ALL';
    if ($type_curr === '') { $type_curr = 'ALL'; }
    if ($curr === '')      { $curr      = 'ALL'; } ?>

    <h4>MASTER RATE <br/> TYPE <?php echo htmlspecialchars(strtoupper($type_curr)); ?> <br/> CURRENCY <?php echo htmlspecialchars(strtoupper($curr)); ?></h4>

    <table style="width:100%;font-size:10px;" border="1" >
        <tr>
            <th style="text-align: center; vertical-align: middle;">No</th>
            <th style="text-align: center;vertical-align: middle;">Type</th>
            <th style="text-align: center;vertical-align: middle;">Currency</th>
            <th style="text-align: center;vertical-align: middle;">Tanggal</th>
            <th style="text-align: center;vertical-align: middle;">Rate</th>
            <th style="text-align: center;vertical-align: middle;">Rate Jual</th>
            <th style="text-align: center;vertical-align: middle;">Rate Beli</th>
            <th style="text-align: center; vertical-align: middle;">Created By</th>
            <th style="text-align: center; vertical-align: middle;">Created Date</th>
        </tr>
        <?php
        // koneksi database
        include '../../conn/conn.php';

        $type_curr = isset($_GET['type_curr']) ? trim($_GET['type_curr']) : 'ALL';
        $curr      = isset($_GET['curr'])      ? trim($_GET['curr'])      : 'ALL';

        // Filter dibuat sama persis dengan ajx_master_rate.php supaya isi Excel
        // selalu sama dengan yang sedang tampil di layar.
        $f_type = ($type_curr !== '' && $type_curr !== 'ALL')
                ? "and v_codecurr = '" . mysqli_real_escape_string($conn2, $type_curr) . "'" : "";
        $f_curr = ($curr !== '' && $curr !== 'ALL')
                ? "and curr = '" . mysqli_real_escape_string($conn2, $curr) . "'" : "";

        // ap_masterrate TIDAK punya kolom tanggal input, jadi Created Date
        // diambil dari dua sumber:
        //   1. log_masterrate activity='INSERT' - sumber paling sahih, tapi
        //      log-nya baru ada sejak 27 Feb 2026 (359 dari 2.246 grup).
        //   2. Kalau tidak ada log, dipakai 8 angka pertama v_idgroup yang
        //      memang tanggal pembuatan (insert_master_rate.php baris 10).
        // JAMNYA SENGAJA TIDAK DIPAKAI dari v_idgroup. Sampai awal 2026 id itu
        // dibuat dengan date('Ymdhms') - huruf kecil, jadi 'h' = jam 12-jaman
        // dan 'm' = BULAN, bukan menit. Terbukti: 1.823 id sebelum 2026
        // menitnya selalu sama dengan bulannya dan jamnya tidak pernah > 12.
        // Tanggalnya tetap benar, jamnya yang ngawur - jadi yang lama ditulis
        // tanggal saja. Decode ini diuji ke log: 359 dari 359 cocok (<= 2 detik).
        // Baris paling lama memakai v_idgroup = 'X' - itu ditulis strip.
        // Sengaja TIDAK digrup seperti di layar. Di layar satu baris = satu
        // kali input (periode awal-akhir digabung), di Excel satu baris =
        // satu TANGGAL - supaya rate per tanggal gampang dicari/difilter.
        // Jadi 2.246 baris layar menjadi 6.750 baris Excel.
        $sql = mysqli_query($conn2, "select a.v_codecurr, a.v_idgroup, a.tanggal,
            a.curr, a.rate, a.rate_jual, a.rate_beli, a.v_lastupdate,
            l.created_at,
            CASE WHEN a.v_idgroup REGEXP '^[0-9]{8}'
                 THEN STR_TO_DATE(LEFT(a.v_idgroup,8),'%Y%m%d')
                 ELSE NULL END created_tgl
            from ap_masterrate a
            left join (select v_idgroup, MIN(updated_at) created_at from log_masterrate
                       where activity = 'INSERT' group by v_idgroup) l
                   on l.v_idgroup = a.v_idgroup
            where a.v_codecurr != '' and a.v_idgroup != '' $f_type $f_curr
            order by a.tanggal DESC, a.v_codecurr ASC, a.curr ASC");

        // Rate boleh 4 desimal (ada 149 baris begitu di produksi). Yang pas
        // 2 desimal tetap ditulis 2 desimal supaya sama dengan tampilan layar.
        $fRate = function ($v) {
            $v = (float) $v;
            return number_format($v, ($v == round($v, 2)) ? 2 : 4);
        };

        $no = 1;

        while($row = mysqli_fetch_array($sql)){

            $kosong = function ($v) {
                return empty($v) || strpos((string) $v, '0000-00-00') !== false;
            };
            if (!$kosong($row['created_at'])) {
                $created = date("d-M-Y H:i:s", strtotime($row['created_at']));
            } elseif (!$kosong($row['created_tgl'])) {
                $created = date("d-M-Y", strtotime($row['created_tgl']));
            } else {
                $created = '-';
            }

            echo '<tr style="font-size:12px;text-align:left;">
            <td >'.$no++.'</td>
            <td style="" value = "'.$row['v_codecurr'].'">'.$row['v_codecurr'].'</td>
            <td style="" value = "'.$row['curr'].'">'.$row['curr'].'</td>
            <td style="" value = "'.$row['tanggal'].'">'.date("d-M-Y",strtotime($row['tanggal'])).'</td>
            <td style="text-align : right;" value="'.$row['rate'].'">'.$fRate($row['rate']).'</td>
            <td style="text-align : right;" value="'.$row['rate_jual'].'">'.$fRate($row['rate_jual']).'</td>
            <td style="text-align : right;" value="'.$row['rate_beli'].'">'.$fRate($row['rate_beli']).'</td>
            <td value = "'.$row['v_lastupdate'].'">'.$row['v_lastupdate'].'</td>
            <td value = "'.$created.'">'.$created.'</td>
            ';

            ?>
            <?php 
        }
        ?>
    </table>

</body>
</html>

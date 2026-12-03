<?php
/* ============================================================================
   module/menu.php - SATU-SATUNYA tempat navbar aplikasi ini digambar.

   Dulu markup menu ditulis DUA KALI: di header.php (dipakai semua halaman
   dalam folder AP/) dan di index.php (halaman Home). Dua salinan itu sudah
   melenceng - saat disatukan ketemu 16 titik beda, salah satunya BUG NYATA:
   di index.php badge menu Reverse tidak pernah muncul karena
   $notif_rvskbon/$notif_rvsbank/$notif_rvspc dipakai tanpa pernah
   didefinisikan, dan urutannya pun tertukar.

   Cara pakai
   ----------
     halaman di folder AP/ : include __DIR__ . '/../menu.php';   (awalan '../')
     module/index.php      : $UBF_PRE = ''; include __DIR__ . '/menu.php';

   Semua tautan di berkas ini DITULIS dengan awalan '../' (sudut pandang
   halaman di dalam folder AP/). Untuk index.php yang letaknya satu tingkat
   lebih luar, awalan itu dibuang di bagian penutup berkas ini.

   Kenapa lewat buffer keluaran, bukan variabel di tiap href? Karena di blok
   ini ada 219 tautan, 42 di antaranya tersebar di dalam puluhan string
   echo '...' milik PHP. Menyisipkan variabel ke 219 tempat berisiko besar;
   menyaring hasil akhirnya hanya satu baris dan sudah dibuktikan lengkap:
   di seluruh blok, '../' TIDAK PERNAH muncul selain sebagai href="../"
   (tidak ada src=, action=, path JS, maupun href yang dirakit dari variabel).

   Yang dibutuhkan sebelum include: $user, $conn1, $conn2.
   ============================================================================ */

require_once __DIR__ . '/menu_fn.php';

$UBF_PRE = isset($UBF_PRE) ? $UBF_PRE : '../';
ob_start();
?>
    <div class="collapse navbar-collapse" id="navbarNavDropdown">
        <ul class="navbar-nav mr-auto">
        <!-- <div class="dropdown-menu" aria-labelledby="navbarDropdown">
          <a class="dropdown-item" href="#">Action</a>
          <a class="dropdown-item" href="#">Another action</a>
          <div class="dropdown-divider"></div>
          <a class="dropdown-item" href="#">Something else here</a>
      </div> -->

      <!-- navbar master -->
      <li class="nav-item dropdown active">
          <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="fas fa-database mr-1"></span> Master
        </a>
        <div class="dropdown-menu bg-dark " aria-labelledby="navbarDropdown" style="width:200px;">
            <?php
            $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Master'");
            $rs = mysqli_fetch_array($querys);
            $menu = isset($rs['menu']) ? $rs['menu'] :0;
            $id = isset($rs['id']) ? $rs['id'] :0;

            if($id == '49'){                             
              echo '
              <a href="../AP/master-cash-flow.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-paperclip fa-fw"></span>
              <span class="menu-collapsed">Cash Flow - Accounting</span>

              </a>
              <a href="../AP/master-cash-flow-mapping.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-random fa-fw"></span>
              <span class="menu-collapsed">Cash Flow - Finance</span>
              </a>
              <a href="../AP/master-coa-category1.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-paperclip fa-fw "></span>
              <span class="menu-collapsed">Category COA</span>
              </a>
              <a href="../AP/master-coa.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-paperclip fa-fw "></span>
              <span class="menu-collapsed">Chart Of Account</span>
              </a>
              <a href="../AP/master-costcenter.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-paperclip fa-fw "></span>
              <span class="menu-collapsed">Cost Center</span>
              </a>
              <a href="../AP/master-profit-center.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-paperclip fa-fw "></span>
              <span class="menu-collapsed">Profit Center</span>
              </a>
              <a href="../AP/master-bank.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-paperclip fa-fw "></span>
              <span class="menu-collapsed">Bank</span>
              </a>
              <a href="../AP/master-mapping-memo.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-paperclip fa-fw "></span>
              <span class="menu-collapsed">Mapping Memo</span>
              </a>
              <a href="../AP/master-supplier-bank.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-university fa-fw "></span>
              <span class="menu-collapsed">Master Bank Supplier</span>
              </a>
              <a href="../AP/master-pilihan-bank.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-university fa-fw "></span>
              <span class="menu-collapsed">Master Pilihan Bank</span>
              </a>
              <a href="../AP/master-rate.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-paperclip fa-fw "></span>
              <span class="menu-collapsed">Rate</span>
              </a>
              ';
          }else{
              echo '';
          }
          ?>  
      </div>
  </li>

  <!-- navbar AP -->
  <li class="nav-item dropdown active">
      <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown"><span class="fas fa-file-invoice-dollar mr-1"></span> AP<span class="caret"></span></a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">
        <?php
        $querys = mysqli_query($conn1,"select Groupp, purchasing, approve_po from userpassword where username = '$user'");
        $rs = mysqli_fetch_array($querys);
        $group = $rs['Groupp'];
        $pur = $rs['purchasing'];
        $app_po = $rs['approve_po'];

        $queryss = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%BPB%' and useraccess.menu != 'Document Handover - BPB & SJ' and useraccess.menu != 'Document Handover - Accept BPB Warehouse To Accounting' and useraccess.menu != 'Maintain BPB' and useraccess.menu != 'Acct - Rekonsiliasi Jurnal-BPB' and useraccess.menu != 'Acct - Repost Jurnal BPB' and useraccess.menu not like '%create%' and profit_center != 'NAK' and  useraccess.menu != 'Update BPB Fabric' group by username");
        while($rss = mysqli_fetch_array($queryss)){
          $menu = isset($rss['ket']) ? $rss['ket'] :0;
          $id = isset($rss['id']) ? $rss['id'] :0;

          $sql = mysqli_query($conn2,"select count(distinct(no_bpb)) as no_bpb from bpb_new where status = 'GMF' and profit_center = 'NAG'");
          $row = mysqli_fetch_array($sql);
          $count = isset($row['no_bpb']) ? $row['no_bpb'] : 0;
          if($count != '0'){
            $notif = '<span class="notif-badge">'.$count.'</span>';
        }else{
            $notif = '';
        } 

        $sql1 = mysqli_query($conn2,"select count(distinct(no_ro)) as no_ro from bppb_new where status = 'GMF'");
        $row1 = mysqli_fetch_array($sql1);
        $count1 = $row1['no_ro'];
        $countjml = $count + $count1;
        if($count1 != '0'){
            $notif1 = '<span class="notif-badge">'.$count1.'</span>';
        }else{
            $notif1 = '';
        }


    } 

    $queryss2 = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%update%' and  useraccess.menu != 'Update BPB Fabric' group by username");
    $menu2 = '';
    while($rss2 = mysqli_fetch_array($queryss2)){
      $menu2 = isset($rss2['ket']) ? $rss2['ket'] :0;
  }    

  if($menu == 'Y' || $menu2 == 'Y'){  
      echo '
      <li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span class="fa fa-envelope-o fa-fw "></span>
      <span class="menu-collapsed">BPB Garment</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">';
      /* Dulu 14 cabang if/elseif yang mendaftar kombinasi {1,2,19,20} satu per
         satu - dan kombinasi '1,19,20' TERLEWAT, jadi pemakai yang memegang
         Approve BPB + kedua menu Return (tanpa Verifikasi BPB) akan melihat
         submenu BPB Garment KOSONG. Pemeriksaan per butir menutup lubang itu.
         Hari ini belum ada pemakai dgn kombinasi tsb, jadi tampilan sekarang
         tidak berubah. Lihat menu_fn.php. */
      ubf_butir($id, array(
          1  => array('formapprovebpb.php',  'Approve BPB',           'fa fa fa-thumbs-up fa-fw ',     isset($notif)  ? $notif  : ''),
          2  => array('verifikasibpb.php',   'Verifikasi BPB',        'fa fa-share fa-fw '),
          19 => array('formapprovebppb.php', 'Approve BPB Return',    'fa fa fa-thumbs-up fa-fw mr-2', isset($notif1) ? $notif1 : ''),
          20 => array('verifikasibppb.php',  'Verifikasi BPB Return', 'fa fa-share fa-fw '),
      ), '         ');
  if($menu2 == 'Y'){
      echo '<a href="../AP/update_bpb.php" class="dropdown-item bg-dark text-white">
      <span  class="fa fa-pencil fa-fw "></span>
      <span class="menu-collapsed">Update BPB</span>
      </a>
      <a href="../AP/report-faktur-pajak.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-files-o fa-fw "></span>
      <span class="menu-collapsed">Report FP</span>
      </a>';
  }

  echo'</ul>
  </li>';
}
?>

<!-- BPB Knitting -->

<?php
$querys = mysqli_query($conn1,"select Groupp, purchasing, approve_po from userpassword where username = '$user'");
$rs = mysqli_fetch_array($querys);
$group = $rs['Groupp'];
$pur = $rs['purchasing'];
$app_po = $rs['approve_po'];

$menu_nak = '';
$queryss_nak = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%BPB%' and useraccess.menu != 'Document Handover - BPB & SJ' and useraccess.menu != 'Document Handover - Accept BPB Warehouse To Accounting' and useraccess.menu != 'Maintain BPB' and useraccess.menu not like '%create%' and profit_center = 'NAK' group by username");
while($rss_nak = mysqli_fetch_array($queryss_nak)){
    $menu_nak = isset($rss_nak['ket']) ? $rss_nak['ket'] :0;
    $id_nak = isset($rss_nak['id']) ? $rss_nak['id'] :0;

    $sql_nak = mysqli_query($conn2,"select count(distinct(no_bpb)) as no_bpb from bpb_new where status = 'GMF' and profit_center = 'NAK'");
    $row_nak = mysqli_fetch_array($sql_nak);
    $count_nak = $row_nak['no_bpb'];
    if($count_nak != '0'){
      $notif_nak = '<span class="notif-badge">'.$count_nak.'</span>';
  }else{
      $notif_nak = '';
  } 


}


if($menu_nak == 'Y'){  
    echo '
    <li class="dropdown-submenu ">
    <a class="dropdown-item bg-dark text-white" href="#">
    <span class="fa fa-envelope-o fa-fw "></span>
    <span class="menu-collapsed">BPB Knitting</span>
    </a>
    <ul class="dropdown-menu bg-dark text-white" role="menu">';
    /* Dulu 3 cabang if/elseif. Urutan tampil memang 87 dulu lalu 86,
       jadi daftarnya ditulis begitu - ubf_butir() ikut urutan penulisan. */
    ubf_butir($id_nak, array(
        87 => array('verifikasibpb_knitting.php',   'Verifikasi BPB', 'fa fa-share fa-fw '),
        86 => array('formapprovebpb_knitting.php', 'Approve BPB',    'fa fa fa-thumbs-up fa-fw ', $notif_nak),
    ), '      ');
echo'</ul>
</li>';
}
?>

<?php
$querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'FTR'");
$rs = mysqli_fetch_array($querys);
$menu = isset($rs['menu']) ? $rs['menu'] :0;
$id = isset($rs['id']) ? $rs['id'] :0;

/* ---- Hak akses submenu Approval FTR, ditanyakan sekali ----
   Dipisah per modul supaya penyetuju CBD dan DP bisa orang berbeda:
     141 = Approval FTR CBD
     142 = Approval FTR DP
   Dikenali dari NAMA menunya, bukan nomor id. */
$ftrApp = array();
$ftrAppRes = mysqli_query($conn2, "select useraccess.menu menu
    from useraccess inner join menurole on menurole.menu = useraccess.menu
    where useraccess.username = '$user' and menurole.status = 'Menu'
      and useraccess.menu in ('Approval FTR CBD','Approval FTR DP')");
while ($ftrAppRow = mysqli_fetch_assoc($ftrAppRes)) { $ftrApp[$ftrAppRow['menu']] = 1; }

if($id == '4' || !empty($ftrApp)){
  echo '
  <li class="dropdown-submenu ">
  <a class="dropdown-item bg-dark text-white" href="#">
  <span s class="fa fa-money fa-fw "></span>
  <span class="menu-collapsed">FTR</span>
  </a>
  <ul class="dropdown-menu bg-dark text-white" role="menu">';

  if($id == '4'){
      echo '
      <a href="../AP/ftrcbd.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-paper-plane-o fa-fw "></span>
      <span class="menu-collapsed">FTR CBD</span>
      </a>
      <a href="../AP/ftrdp.php" class="dropdown-item bg-dark text-white">
      <span  class="fa fa-paper-plane-o fa-fw "></span>
      <span class="menu-collapsed">FTR DP</span>
      </a>';
  }

  /* ---- Approval: menunya sendiri, dulu tombolnya menempel di daftar ---- */
  if(!empty($ftrApp)){
      echo '
      <li class="dropdown-submenu">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span class="fas fa-check-circle fa-fw "></span>
      <span class="menu-collapsed">Approval</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white ubf-sub" role="menu" data-judul="Approval FTR">';

      foreach (array(
          array('menu' => 'Approval FTR CBD', 'label' => 'FTR CBD', 'berkas' => 'approve_ftrcbd.php', 'tabel' => 'ftr_cbd', 'kolom' => 'no_ftr_cbd'),
          array('menu' => 'Approval FTR DP',  'label' => 'FTR DP',  'berkas' => 'approve_ftrdp.php',  'tabel' => 'ftr_dp',  'kolom' => 'no_ftr_dp'),
      ) as $fm) {
          if (!isset($ftrApp[$fm['menu']])) { continue; }

          /* Lencana: dokumen draft yang menunggu persetujuan. Dibuat tahan
             banting - kalau query-nya gagal, hitungannya 0 dan menu tetap tampil. */
          $ftrPending = 0;
          $ftrRes = @mysqli_query($conn2, "select count(distinct {$fm['kolom']}) cnt from {$fm['tabel']} where status = 'draft'");
          if ($ftrRes && ($ftrRow = mysqli_fetch_assoc($ftrRes))) { $ftrPending = (int) $ftrRow['cnt']; }

          echo '
          <a href="../AP/' . $fm['berkas'] . '" class="dropdown-item bg-dark text-white d-flex align-items-center">
          <span class="fa fa-paper-plane-o fa-fw "></span>
          <span class="menu-collapsed">' . $fm['label'] . '</span>';
          if ($ftrPending > 0) {
              echo '<span class="badge badge-danger ml-auto">' . $ftrPending . '</span>';
          }
          echo '</a>';
      }

      echo '
      </ul>
      </li>';
  }

  echo '
  </ul>
  </li>';
}
?>

<?php
$querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Document Handover - Invoice'");
$rs = mysqli_fetch_array($querys);
$menu = isset($rs['menu']) ? $rs['menu'] :0;
$id = isset($rs['id']) ? $rs['id'] :0;

$querys2 = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, GROUP_CONCAT(menurole.id) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu IN ('Document Handover - BPB & SJ') GROUP BY username");
$rs2 = mysqli_fetch_array($querys2);
$menu2 = isset($rs2['menu']) ? $rs2['menu'] :0;
$id2 = isset($rs2['id']) ? $rs2['id'] :0;

$querys3 = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, GROUP_CONCAT(menurole.id) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Approve Transfer Memo' GROUP BY username");
$rs3 = mysqli_fetch_array($querys3);
$menu3 = isset($rs3['menu']) ? $rs3['menu'] :0;
$id3 = isset($rs3['id']) ? $rs3['id'] :0;

echo '
<li class="dropdown-submenu ">
<a class="dropdown-item bg-dark text-white" href="#">
<span s class="fa fa-list-alt fa-fw "></span>
<span class="menu-collapsed">Document Tracking</span>
</a>
<ul class="dropdown-menu bg-dark text-white" role="menu">';
// Document Handover = gabungan (tab) BPB Transferred + Invoice Received. Tampil
// bila user punya akses salah satunya. Menu lama BPB Transferred & Invoice Received
// DISEMBUNYIKAN dari sidebar (halaman aslinya tetap bisa diakses via link langsung).
if(strpos($id2, '77') !== false || strpos($id, '66') !== false){
  echo '<a href="../AP/document_handover.php" class="dropdown-item text-white" style="background:#1e90ff !important;font-weight:600;">
  <span class="fa fa-exchange fa-fw "></span>
  <span class="menu-collapsed">Document Handover</span>
  </a>';
}

if(strpos($id, '66') !== false){
  echo '<a href="../AP/report_invoice_received.php" class="dropdown-item bg-dark text-white">
  <span class="fa fa-tags fa-fw "></span>
  <span class="menu-collapsed">IR Report</span>
  </a>';
}

if(strpos($id3, '109') !== false){    
  echo '<a href="../AP/approve_transfer_memo.php" class="dropdown-item bg-dark text-white">
  <span class="fa fa-thumbs-o-up fa-fw "></span>
  <span class="menu-collapsed">Approve Transfer Memo</span>
  </a>

  <a href="../AP/transfer_memo.php" class="dropdown-item bg-dark text-white">
  <span class="fa fa-paper-plane fa-fw "></span>
  <span class="menu-collapsed">Transfer Memo</span>
  </a>';
}

echo'</ul>
</li>';
?>
            <!-- <a href="../AP/trf_inv_fintoacc.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-share fa-fw "></span>
                    <span class="menu-collapsed">Transfer Inv Fin - Acc</span>
                </a> -->


                <?php
                $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Kontrabon'");
                $rs = mysqli_fetch_array($querys);
                $menu = isset($rs['menu']) ? $rs['menu'] :0;
                $id = isset($rs['id']) ? $rs['id'] :0;

                if($id == '6'){
                    echo '
                    <li class="dropdown-submenu ">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span s class="fa fa-btc fa-fw "></span>
                    <span class="menu-collapsed">Kontra Bon</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">
                    <a href="../AP/kontrabon.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-ticket fa-fw "></span>
                    <span class="menu-collapsed">Kontra Bon Reg</span>
                    </a>
                    <a href="../AP/kontrabonftrcbd.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-ticket fa-fw "></span>
                    <span class="menu-collapsed">Kontra Bon FTR CBD</span>
                    </a>
                    <a href="../AP/kontrabonftrdp.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-ticket fa-fw "></span>
                    <span class="menu-collapsed">Kontra Bon FTR DP</span>
                    </a>
                    </ul>
                    </li>';
                }else{
                    echo '';
                }

                // Invoice Received - menu sendiri (menggantikan submenu lama "Kontrabon New" yang
                // dulu hanya utk dev/tester lewat hardcode username). Sekarang digating menurole
                // 'Invoice Received' -> bisa diatur lewat Manage User Role (userrole.php).
                // Anak menu tetap: Kontrabon (kontrabon_new.php) & Reference Number (kontrabon_new_ref.php).
                $querysIR = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Invoice Received'");
                $rsIR = mysqli_fetch_array($querysIR);
                $idIR = isset($rsIR['id']) ? $rsIR['id'] :0;

                if($idIR != 0){
                    echo '
                    <li class="dropdown-submenu ">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span class="fa fa-inbox fa-fw "></span>
                    <span class="menu-collapsed">Invoice Received</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">
                    <a href="../AP/kontrabon_new.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-list-alt fa-fw "></span>
                    <span class="menu-collapsed">Invoice Received</span>
                    </a>
                    <a href="../AP/kontrabon_new_ref.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-hashtag fa-fw "></span>
                    <span class="menu-collapsed">Reference Number</span>
                    </a>
                    </ul>
                    </li>';
                }

                // Payment Voucher AP - userrole sendiri, terpisah dari Kontrabon.
                $querysPvAp = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Payment Voucher AP'");
                $rsPvAp = mysqli_fetch_array($querysPvAp);
                $idPvAp = isset($rsPvAp['id']) ? $rsPvAp['id'] :0;

                if($idPvAp == '135'){
                    echo '
                    <li class="dropdown-submenu ">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span s class="fa fa-credit-card fa-fw "></span>
                    <span class="menu-collapsed">Payment Voucher</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">

                    <a href="../AP/payment-voucher-ap.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-ticket fa-fw "></span>
                    <span class="menu-collapsed">Payment Voucher</span>
                    </a>

                    <a href="../AP/payment-voucher-list.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-list-alt fa-fw "></span>
                    <span class="menu-collapsed">Payment Voucher list</span>
                    </a>

                    </ul>
                    </li>';
                }

                /* ---- AP > Payment Plan ----
                   Submenu SENDIRI, sejajar dgn Payment Voucher - bukan di
                   dalamnya. Isinya daftar dokumen rencana bayar; formulirnya
                   dibuka lewat tombol Create di layar itu, jadi tidak perlu
                   butir menu terpisah (sama seperti List/Create Due Date
                   Update di AR).

                   Hak aksesnya SENDIRI (menurole 145), bukan menumpang
                   'Payment Voucher AP': yang mengatur jadwal bayar belum
                   tentu orang yang membuat vouchernya. Pola pemeriksaannya
                   sama dgn 'Petty Cash Flow Realisation' (144) di menu Cash.

                   Tanggal yang diisi di menu ini yang menggerakkan AP Payment
                   Projection Report dan laporan realisasinya. */
                $querysUpp = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Update Payment Plan'");
                $rsUpp = mysqli_fetch_array($querysUpp);
                $idUpp = isset($rsUpp['id']) ? $rsUpp['id'] :0;

                if($idUpp == '145'){
                    echo '
                    <li class="dropdown-submenu ">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span class="fa fa-calendar-check-o fa-fw "></span>
                    <span class="menu-collapsed">Payment Plan</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">

                    <a href="../AP/list-payment-plan.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-calendar fa-fw "></span>
                    <span class="menu-collapsed">Update Payment Plan</span>
                    </a>

                    </ul>
                    </li>';
                }
                ?>


                <?php
                $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'List Payment'");
                $rs = mysqli_fetch_array($querys);
                $menu = isset($rs['menu']) ? $rs['menu'] :0;
                $id = isset($rs['id']) ? $rs['id'] :0;

                if($id == '8'){  
                    echo '
                    <li class="dropdown-submenu ">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span class="fa fa-usd fa-fw"></span>
                    <span class="menu-collapsed">List Payment</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">
                    <a href="../AP/payment.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">List Payment Reg</span>
                    </a>
                    <a href="../AP/listpaymentcbd.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">List Payment CBD</span>
                    </a>
                    <a href="../AP/listpaymentdp.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">List Payment DP</span>
                    </a>
                    </ul>
                    </li>';
                }else{
                    echo '';
                }
                ?>


                <?php
                $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Payment'");
                $rs = mysqli_fetch_array($querys);
                $menu = isset($rs['menu']) ? $rs['menu'] :0;
                $id = isset($rs['id']) ? $rs['id'] :0;

                if($id == '10'){
                    echo '
                    <li class="dropdown-submenu ">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span class="fa fa-usd fa-fw"></span>
                    <span class="menu-collapsed">Payment</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">
                    <a href="../AP/pelunasanftr.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Payment Reg</span>
                    </a>
                    <a href="../AP/pelunasanftrcbd.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Payment CBD</span>
                    </a>
                    <a href="../AP/pelunasanftrdp.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Payment DP</span>
                    </a>
                    </ul>
                    </li>';
                }else{
                    echo '';
                }
                ?>

                <?php
                $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%Closing%' and useraccess.menu != 'Closing Periode' and useraccess.menu != 'Closing Fabric Warehouse'");
                $rs = mysqli_fetch_array($querys);
                $menu = isset($rs['menu']) ? $rs['menu'] :0;
                $id = isset($rs['id']) ? $rs['id'] :0;

                $sql123 = mysqli_query($conn2,"select count(distinct(no_payment)) as no_pay from list_payment where status = 'Approved'");
                $row123 = mysqli_fetch_array($sql123);
                $count123 = $row123['no_pay'];

                $sqlsa = mysqli_query($conn2,"select count(distinct(no_pay)) as no_paysa from saldo_awal where status = 'Approved' and no_pay not like '%LP/NAG%'");
                $rowsa = mysqli_fetch_array($sqlsa);
                $countsa = $rowsa['no_paysa'];

                $countlpsa12 = $count123 + $countsa;
                if($countlpsa12 != '0'){
                    $notif123 = '<span class="notif-badge">'.$countlpsa12.'</span>';
                }else{
                    $notif123 = '';
                }

                $sql456 = mysqli_query($conn2,"select count(distinct(no_payment)) as no_pay from list_payment_cbd where status = 'Approved'");
                $row456 = mysqli_fetch_array($sql456);
                $count456 = $row456['no_pay'];
                if($count456 != '0'){
                    $notif456 = '<span class="notif-badge">'.$count456.'</span>';
                }else{
                    $notif456 = '';
                }

                $sql789 = mysqli_query($conn2,"select count(distinct(no_payment)) as no_pay from list_payment_dp where status = 'Approved'");
                $row789 = mysqli_fetch_array($sql789);
                $count789 = $row789['no_pay'];
                if($count789 != '0'){
                    $notif789 = '<span class="notif-badge">'.$count789.'</span>';
                }else{
                    $notif789 = '';
                }

                if($id == '22'){
                    echo '
                    <li class="dropdown-submenu ">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span class="fa fa-credit-card fa-fw"></span>
                    <span class="menu-collapsed">Closing Payment</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">
                    <a href="../AP/form-closing-payreg.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Close Payment Reg</span>
                    '.$notif123.'
                    </a>
                    <a href="../AP/formclosing-paycbd.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Close Payment CBD</span>
                    '.$notif456.'
                    </a>
                    <a href="../AP/formclosing-paydp.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed"> Close Payment DP</span>
                    '.$notif789.'
                    </a>
                    <a href="../AP/status_closing.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Closing Info</span>
                    </a>
                    </ul>
                    </li>';
                }else{
                    echo '';
                }
                ?>

                <?php
                $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Status'");
                $rs = mysqli_fetch_array($querys);
                $menu = isset($rs['menu']) ? $rs['menu'] :0;
                $id = isset($rs['id']) ? $rs['id'] :0;

                if($id == '30'){       
                    echo '
                    <li class="dropdown-submenu ">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span class="fa fa-list-ul fa-fw"></span>
                    <span class="menu-collapsed">Status</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">
                    <a href="../AP/status.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-paperclip fa-fw"></span>
                    <span class="menu-collapsed">Status</span>
                    </a>
                    </ul>
                    </li>';
                }else{
                    echo '';
                }
                ?>

                <?php
                $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Report'");
                $rs = mysqli_fetch_array($querys);
                $menu = isset($rs['menu']) ? $rs['menu'] :0;
                $id = isset($rs['id']) ? $rs['id'] :0;


                $querys2 = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Development'");
                $rs2 = mysqli_fetch_array($querys2);
                $menu2 = isset($rs2['menu']) ? $rs2['menu'] :0;
                $id2 = isset($rs2['id']) ? $rs2['id'] :0;


                $querys3 = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%Rekap Pelunasan%'");
                $rs3 = mysqli_fetch_array($querys3);
                $menu3 = isset($rs3['menu']) ? $rs3['menu'] :0;
                $id3 = isset($rs3['id']) ? $rs3['id'] :0;

                /* AP > Report > Projection - dua butir turunan, masing-masing
                   punya hak aksesnya sendiri (menurole 146 & 147), persis
                   susunan "Projection" di sidebar ar_dev: Projection Report
                   dan History Projection. Dipakai satu query untuk dua menu
                   supaya tidak menambah bolak-balik ke basis data. */
                $idPrj = 0; $idHis = 0;
                $q_prj = mysqli_query($conn2,"select menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu in ('AP Projection Report','AP History Projection')");
                while ($r_prj = mysqli_fetch_assoc($q_prj)) {
                    if ($r_prj['id'] == '146') { $idPrj = '146'; }
                    if ($r_prj['id'] == '147') { $idHis = '147'; }
                }

                $sql_pr = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Purchase Report'  group by username");
                $menu_pr = '';
                while($rpr = mysqli_fetch_array($sql_pr)){
                    $menu_pr = isset($rpr['ket']) ? $rpr['ket'] :0;
                } 

                echo '<li class="dropdown-submenu ">
                <a class="dropdown-item bg-dark text-white" href="#">
                <span class="fa fa-files-o fa-fw"></span>
                <span class="menu-collapsed">Report</span>
                </a>
                <ul class="dropdown-menu bg-dark text-white" role="menu">';

                if($id2 == '35'){
                    echo '<a href="../AP/pcs_detail.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report (Apr 2022 - Dec 2025)</span>
                    </a>
                    <a href="../AP/payable_card_statement.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report (Jan 2026 - Jun 2026)</span>
                    </a>
                    <a href="../AP/payable_card_statement2.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report</span>
                    </a>
                    <a href="../AP/rekap-pelunasan.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Rekap Pelunasan</span>
                    </a>';
                }elseif($id == '18' && $id3 == '0'){
                    echo '<a href="../AP/pcs_detail.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report (Apr 2022 - Dec 2025)</span>
                    </a>
                    <a href="../AP/payable_card_statement.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report (Jan 2026 - Jun 2026)</span>
                    </a>
                    <a href="../AP/payable_card_statement2.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report</span>
                    </a>';
                }elseif($id == '0' && $id3 == '57'){
                    echo '<a href="../AP/rekap-pelunasan.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Rekap Pelunasan</span>
                    </a>';
                }elseif($id == '18' && $id3 == '57'){
                    echo '<a href="../AP/pcs_detail.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report (Apr 2022 - Dec 2025)</span>
                    </a>
                    <a href="../AP/payable_card_statement.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report (Jan 2026 - Jun 2026)</span>
                    </a>
                    <a href="../AP/payable_card_statement2.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">AP Report</span>
                    </a>
                    <a href="../AP/rekap-pelunasan.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Rekap Pelunasan</span>
                    </a>';
                }else{
                    echo '';
                }
                if($menu_pr == 'Y'){
                    echo '<a href="../AP/laporan_pembelian.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Purchase Report</span>
                    </a>
                    <a href="../AP/laporan_retur_pembelian.php" class="dropdown-item bg-dark text-white">
                    <span class="fa fa-tags fa-fw "></span>
                    <span class="menu-collapsed">Purchase Return Report</span>
                    </a>';
                }else{
                }
                if ($menu_pr == 'Y' || $id == '18' && $id3 == '57' || $id == '0' && $id3 == '57' || $id2 == '35' ||
                    $id == '18' && $id3 == '0') {
                    echo '';
            }

                /* Projection - submenu BERSARANG di dalam Report, bukan butir
                   datar seperti laporan di atasnya. Bentuknya mengikuti
                   "Approval" di bawah FTR pada berkas ini (dropdown-submenu
                   di dalam dropdown-menu), dan isinya mengikuti sidebar
                   ar_dev: Projection Report + History Projection.

                   Induknya baru tampil kalau user punya SALAH SATU turunannya
                   - kalau tidak, yang muncul cuma panah kosong yang tidak
                   bisa dibuka. */
                if ($idPrj == '146' || $idHis == '147') {
                    echo '<li class="dropdown-submenu">
                    <a class="dropdown-item bg-dark text-white" href="#">
                    <span class="fa fa-line-chart fa-fw"></span>
                    <span class="menu-collapsed">Projection</span>
                    </a>
                    <ul class="dropdown-menu bg-dark text-white" role="menu">';
                    if ($idPrj == '146') {
                        echo '<a href="../AP/ap_projection_report.php" class="dropdown-item bg-dark text-white">
                        <span class="fa fa-bar-chart fa-fw"></span>
                        <span class="menu-collapsed">Projection Report</span>
                        </a>';
                    }
                    if ($idHis == '147') {
                        echo '<a href="../AP/ap_history_projection.php" class="dropdown-item bg-dark text-white">
                        <span class="fa fa-history fa-fw"></span>
                        <span class="menu-collapsed">History Projection</span>
                        </a>';
                    }
                    echo '</ul>
                    </li>';
                }

            echo '</ul>
            </li>';
            ?>

            <?php
            $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%Approval%'");
            $rs = mysqli_fetch_array($querys);
            $menu = isset($rs['menu']) ? $rs['menu'] :0;
            $id = isset($rs['id']) ? $rs['id'] :0;

            $sqlkb = mysqli_query($conn2," select count(distinct(no_kbon)) as no_kbon from kontrabon_h where status = 'draft'");
            $rowkb = mysqli_fetch_array($sqlkb);
            $countkb = $rowkb['no_kbon'];
            if($countkb != '0'){
              $notifkb = '<span class="notif-badge">'.$countkb.'</span>';
          }else{
              $notifkb = '';
          }

          $sqllp = mysqli_query($conn2," select count(distinct(no_payment)) as no_pay from list_payment where status = 'draft'");
          $rowlp = mysqli_fetch_array($sqllp);
          $countlp = $rowlp['no_pay'];

          $sqlsa = mysqli_query($conn2,"select count(distinct(no_pay)) as no_paysa from saldo_awal where status = 'draft' and no_pay not like '%LP/NAG%'");
          $rowsa = mysqli_fetch_array($sqlsa);
          $countsa = $rowsa['no_paysa'];

          $countlpsa = $countlp + $countsa;

          if($countlpsa != '0'){
              $notiflp = '<span class="notif-badge">'.$countlpsa.'</span>';
          }else{
              $notiflp = '';
          }


          $sqlpay = mysqli_query($conn2," select COUNT(id) jml from (select a.id, payment_ftr_id, tgl_pelunasan, nama_pc, nama_supp, valuta_ftr curr, sum(ttl_bayar) total from payment_ftr a INNER JOIN master_pc b on b.kode_pc = a.profit_center where a.status = 'draft' GROUP BY payment_ftr_id) a");
          $rowpay = mysqli_fetch_array($sqlpay);
          $countpay = $rowpay['jml'];
          if($countpay != '0'){
              $notifpay = '<span class="notif-badge">'.$countpay.'</span>';
          }else{
              $notifpay = '';
          }

          $sqlpv1 = mysqli_query($conn2," select count(distinct(no_kbon)) as no_kbon from(select no_kbon from kontrabon_h where status = 'draft' and no_kbon not like '%INS%' and create_date >= '2026-07-01'
          UNION
          select no_kbon_det from kontrabon_h_installment_detail where status = 'draft'
          UNION
          select no_kbon from kontrabon_h_dp where status = 'draft'
          UNION
          select no_kbon from kontrabon_h_cbd where status = 'draft') a");
          $rowpv1 = mysqli_fetch_array($sqlpv1);
          $countpv1 = $rowpv1['no_kbon'];
          if($countpv1 != '0'){
              $notifpv1 = '<span class="notif-badge">'.$countpv1.'</span>';
          }else{
              $notifpv1 = '';
          }

          $sqlpv2 = mysqli_query($conn2," select count(distinct(no_kbon)) as no_kbon from(select no_kbon from kontrabon_h where status = 'FIRST APPROVED' and no_kbon not like '%INS%' and create_date >= '2026-07-01'
          UNION
          select no_kbon_det from kontrabon_h_installment_detail where status = 'FIRST APPROVED'
          UNION
          select no_kbon from kontrabon_h_dp where status = 'FIRST APPROVED'
          UNION
          select no_kbon from kontrabon_h_cbd where status = 'FIRST APPROVED') a");
          $rowpv2 = mysqli_fetch_array($sqlpv2);
          $countpv2 = $rowpv2['no_kbon'];
          if($countpv2 != '0'){
              $notifpv2 = '<span class="notif-badge">'.$countpv2.'</span>';
          }else{
              $notifpv2 = '';
          }

          $sqlpvl = mysqli_query($conn2," select count(distinct(pl_number)) pl_number from pv_payment_voucher_list_h where status = 'Draft'");
          $rowpvl = mysqli_fetch_array($sqlpvl);
          $countpvl = $rowpvl['pl_number'];
          if($countpvl != '0'){
              $notifpvl = '<span class="notif-badge">'.$countpvl.'</span>';
          }else{
              $notifpvl = '';
          }

          echo '<li class="dropdown-submenu ">
          <a class="dropdown-item bg-dark text-white" href="#">
          <span class="fa fa-thumbs-o-up fa-fw"></span>
          <span class="menu-collapsed">Approval</span>
          </a>
          <ul class="dropdown-menu bg-dark text-white" role="menu">';

          if(strpos($id, '31') !== false){
              echo '<a href="../AP/formapprovekb.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-ticket fa-fw "></span>
              <span class="menu-collapsed">Kontrabon Reg</span>
              '.$notifkb.'
              </a>';
          }

          if(strpos($id, '33') !== false){
              echo '<a href="../AP/formapprovelp.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-ticket fa-fw "></span>
              <span class="menu-collapsed">List Payment Reg</span>
              '.$notiflp.'
              </a>';
          }

          if(strpos($id, '91') !== false){
              echo '<a href="../AP/form_approve_payment.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-ticket fa-fw "></span>
              <span class="menu-collapsed">Payment Reg</span>
              '.$notifpay.'
              </a>';
          }

          if(strpos($id, '113') !== false){
              echo '<a href="../AP/approve-payment-voucher-ap-first.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-ticket fa-fw "></span>
              <span class="menu-collapsed">Payment Voucher - First</span>
              '.$notifpv1.'
              </a>';
          }

          if(strpos($id, '114') !== false){
              echo '<a href="../AP/approve-payment-voucher-ap-second.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-ticket fa-fw "></span>
              <span class="menu-collapsed">Payment Voucher - Second</span>
              '.$notifpv2.'
              </a>';
          }

          if(strpos($id, '119') !== false){
              echo '<a href="../AP/approve-payment-voucher-list.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-ticket fa-fw "></span>
              <span class="menu-collapsed">Payment Voucher List</span>
              '.$notifpvl.'
              </a>';
          }

          echo '</ul>
          </li>';
          ?>

          <?php
          $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Request Debitnote'");
          $rs = mysqli_fetch_array($querys);
          $menu = isset($rs['menu']) ? $rs['menu'] :0;
          $id = isset($rs['id']) ? $rs['id'] :0;

          if($id == '78'){    
              echo '
              <a href="../AP/request_debitnote.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-registered fa-fw"></span>
              <span class="menu-collapsed">Request Debit Note</span>
              </a>';
          }
          ?>

      </ul>
  </li>


  <!-- END Menu AP -->
  <!-- navbar Bank -->
  <li class="nav-item dropdown active">
      <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown"><span class="fa fa-university mr-1"></span> Bank<span class="caret"></span></a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">
        <?php
        $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Bank'");
        $rs = mysqli_fetch_array($querys);
        $menu = isset($rs['menu']) ? $rs['menu'] :0;
        $id = isset($rs['id']) ? $rs['id'] :0;

        $querys2 = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'E - Statement'");
        $rs2 = mysqli_fetch_array($querys2);
        $menu2 = isset($rs2['menu']) ? $rs2['menu'] :0;
        $id2 = isset($rs2['id']) ? $rs2['id'] :0;

        /* Bank Reconciliation punya hak aksesnya SENDIRI (menurole id 158),
           tidak lagi menumpang E - Statement. Polanya sama dgn baris di atas:
           satu query per menu, dicocokkan PERSIS lewat ==, bukan strpos. */
        $querysBR = mysqli_query($conn2,"select menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Bank Reconciliation'");
        $rsBR = mysqli_fetch_array($querysBR);
        $idBR = isset($rsBR['id']) ? $rsBR['id'] : 0;

        /* Hak tiga butir Projection DIBACA DI SINI, sebelum menu digambar -
           dipakai memutuskan apakah pembungkus "Report" perlu muncul. Dulu
           query ini ada di bawah, waktu Projection masih sejajar dgn Report. */
        $qProj  = mysqli_query($conn2,"select menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Bank Projection Other'");
        $rsProj = mysqli_fetch_array($qProj);
        $idProj = isset($rsProj['id']) ? $rsProj['id'] : 0;

        /* Hak Update Payment Date PV Biaya (menurole 150) TERPISAH dari butir
           Other - ada pemakai yang hanya boleh melihat proyeksinya, bukan
           menggeser tanggal bayar. */
        $qProj2  = mysqli_query($conn2,"select menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Bank Projection Payment Date'");
        $rsProj2 = mysqli_fetch_array($qProj2);
        $idProj2 = isset($rsProj2['id']) ? $rsProj2['id'] : 0;

        /* Hak Cash Flow Report (menurole 151) juga TERPISAH - laporan ini
           membuka saldo seluruh rekening. */
        $qProj3  = mysqli_query($conn2,"select menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Bank Projection Cash Flow'");
        $rsProj3 = mysqli_fetch_array($qProj3);
        $idProj3 = isset($rsProj3['id']) ? $rsProj3['id'] : 0;

        /* Update Payment Date (150) TIDAK ikut di sini: menunya berdiri
           sendiri di bawah, sejajar dgn "Payment Plan" di menu AP. Kalau ikut,
           pemakai yang cuma punya hak itu akan melihat Report > Projection
           yang isinya kosong. */
        /* Butir keempat: History Projection (17 Nov 2026, menurole 152) -
           layar untuk MEMBACA potret yang disimpan Save History. Haknya
           TERPISAH dari laporannya: yang boleh melihat potret lama belum
           tentu yang boleh menjalankan proyeksinya. */
        $qProj4  = mysqli_query($conn2,"select menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Bank Projection History'");
        $rsProj4 = mysqli_fetch_array($qProj4);
        $idProj4 = isset($rsProj4['id']) ? $rsProj4['id'] : 0;

        $adaProj = ($idProj == '148' || $idProj3 == '151' || $idProj4 == '152');

        if($id == '36'){
          echo '
          <a href="../AP/bank-in.php" class="dropdown-item bg-dark text-white">
          <span class="fa fa-sign-in fa-fw mr-3"></span>
          <span class="menu-collapsed">Bank In</span>
          </a>
          <a href="../AP/bank-out.php" class="dropdown-item bg-dark text-white">
          <span class="fa fa-sign-out fa-fw mr-3"></span>
          <span class="menu-collapsed">Bank Out</span>
          </a>
          <a href="../AP/payment-voucher.php" class="dropdown-item bg-dark text-white">
          <span class="fa fa-money fa-fw mr-3"></span>
          <span class="menu-collapsed">Payment Voucher</span>
          </a>';
      }

      /* ------------------------------------------------------------------
         Bank > Payment Plan > Update Payment Date (PV Biaya).

         Submenu SENDIRI, sejajar dgn Report - bukan di dalamnya (permintaan
         pemakai 17 Nov 2026). Bentuknya meniru "Payment Plan" di menu AP:
         isinya daftar dokumennya saja, formulirnya dibuka lewat tombol Create
         di layar itu. Haknya sendiri (menurole 150) - yang mengatur jadwal
         bayar belum tentu orang yang melihat proyeksinya.
         ------------------------------------------------------------------ */
      if($idProj2 == '150'){
          echo '
          <li class="dropdown-submenu ">
          <a class="dropdown-item bg-dark text-white" href="#">
          <span class="fa fa-calendar-check-o fa-fw mr-3"></span>
          <span class="menu-collapsed">Payment Plan</span>
          </a>
          <ul class="dropdown-menu bg-dark text-white" role="menu">
          <a href="../AP/pvbiaya-payment-date.php" class="dropdown-item bg-dark text-white">
          <span class="fa fa-calendar fa-fw mr-3"></span>
          <span class="menu-collapsed">Update Payment Date</span>
          </a>
          </ul>
          </li>';
      }

      /* ------------------------------------------------------------------
         Bank > Report > (laporan datar) + Projection > (dua butir).

         Susunannya disamakan dgn menu AP (permintaan pemakai 17 Nov 2026):
         Projection BUKAN lagi submenu sejajar dgn Report, tapi BERSARANG di
         dalamnya - isinya Other & Cash Flow Report.

         PEMBUNGKUS "Report" DIGAMBAR KALAU PUNYA HAK 'Bank' ATAU SALAH SATU
         BUTIR PROJECTION. Dulu seluruh blok Report ikut if($id == '36') saja;
         kalau syarat itu dibiarkan, pemakai yang cuma diberi hak Projection
         akan kehilangan menunya sama sekali begitu Projection dipindah ke
         dalam Report - dan hilangnya tidak kentara, karena menu lain tetap
         muncul.
         ------------------------------------------------------------------ */
      if($id == '36' || $adaProj){
          echo '
          <li class="dropdown-submenu ">
          <a class="dropdown-item bg-dark text-white" href="#">
          <span class="fa fa-file-excel-o fa-fw mr-3"></span>
          <span class="menu-collapsed">Report</span>
          </a>
          <ul class="dropdown-menu bg-dark text-white" role="menu">';

          if($id == '36'){
              echo '
              <a href="../AP/bankreport.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-file-excel-o fa-fw mr-3"></span>
              <span class="menu-collapsed">Report Bank</span>
              </a>
              <a href="../AP/report-cashflow-realisation.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-line-chart fa-fw mr-3"></span>
              <span class="menu-collapsed">Report Cash Flow Realisation</span>
              </a>';
          }

          if($adaProj){
              echo '
              <li class="dropdown-submenu ">
              <a class="dropdown-item bg-dark text-white" href="#">
              <span class="fa fa-line-chart fa-fw mr-3"></span>
              <span class="menu-collapsed">Projection</span>
              </a>
              <ul class="dropdown-menu bg-dark text-white" role="menu">';

              if($idProj == '148'){
                  echo '
                  <a href="../AP/cash-projection.php" class="dropdown-item bg-dark text-white">
                  <span class="fa fa-exchange fa-fw mr-3"></span>
                  <span class="menu-collapsed">Other</span>
                  </a>';
              }

              if($idProj3 == '151'){
                  echo '
                  <a href="../AP/cash_flow_projection.php" class="dropdown-item bg-dark text-white">
                  <span class="fa fa-area-chart fa-fw mr-3"></span>
                  <span class="menu-collapsed">Projection Report</span>
                  </a>';
              }

              if($idProj4 == '152'){
                  echo '
                  <a href="../AP/cf_history_projection.php" class="dropdown-item bg-dark text-white">
                  <span class="fa fa-history fa-fw mr-3"></span>
                  <span class="menu-collapsed">History Projection</span>
                  </a>';
              }

              echo '
              </ul>
              </li>';
          }

          echo '
          </ul>
          </li>';
      }

      if($id2 == '62'){
          echo '<a href="../AP/e_statement.php" class="dropdown-item bg-dark text-white">
          <span class="fa fa-money fa-fw mr-3"></span>
          <span class="menu-collapsed">E-Statement</span>
          </a>';

      }

      /* Bank Reconciliation - hak aksesnya SENDIRI (menurole id 158), dibaca
         di $idBR. Dulu menu ini menumpang hak E - Statement supaya belum perlu
         menyentuh basis data produksi; sejak 1 Des 2026 dipisah atas permintaan
         pemakai, jadi aksesnya bisa diatur sendiri lewat menu User Role.
         Kalau migrasi 158 belum dijalankan, butir ini TIDAK muncul untuk
         siapa pun - menu lain tidak terpengaruh. */
      if($idBR == '158'){
          echo '<a href="../AP/bank_reconciliation.php" class="dropdown-item bg-dark text-white">
          <span class="fa fa-balance-scale fa-fw mr-3"></span>
          <span class="menu-collapsed">Bank Reconciliation</span>
          </a>';
      }

      $querysPl = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Payment List'");
      $rsPl = mysqli_fetch_array($querysPl);
      $idPl = isset($rsPl['id']) ? $rsPl['id'] : 0;

      if($idPl == '115'){
          echo '<a href="../AP/payment-list.php" class="dropdown-item bg-dark text-white">
          <span class="fa fa-list-alt fa-fw mr-3"></span>
          <span class="menu-collapsed">Payment List</span>
          </a>';
      }

      $querysTl = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Transfer List'");
      $rsTl = mysqli_fetch_array($querysTl);
      $idTl = isset($rsTl['id']) ? $rsTl['id'] : 0;

      if($idTl == '130'){
          echo '<a href="../AP/transfer-list.php" class="dropdown-item bg-dark text-white">
          <span class="fa fa-exchange fa-fw mr-3"></span>
          <span class="menu-collapsed">Transfer List</span>
          </a>';
      }

      /* Projection sudah pindah KE DALAM submenu Report di atas
         (17 Nov 2026) - blok yang dulu di sini sengaja tidak disisakan
         supaya tidak ada dua tempat yang menggambar menu yang sama. */

      ?>
      <?php
      $querys = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and  useraccess.menu like '%Bank%' and useraccess.menu like '%Approval%' and useraccess.menu not like '%reverse%' group by username");
      $rs = mysqli_fetch_array($querys);
      $menu = isset($rs['menu']) ? $rs['menu'] :0;
      $id = isset($rs['id']) ? $rs['id'] :0;

      $querys_app = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and  useraccess.menu like '%Approval Payment List%' group by username");
      $rs_app = mysqli_fetch_array($querys_app);
      $menu_app = isset($rs_app['menu']) ? $rs_app['menu'] :0;
      $id_app = isset($rs_app['id']) ? $rs_app['id'] :0;

      $sqlpl1 = mysqli_query($conn2," select count(distinct(pl_number)) pl_number from pv_payment_list_h where status = 'Draft'");
          $rowpl1 = mysqli_fetch_array($sqlpl1);
          $countpl1 = $rowpl1['pl_number'];
          if($countpl1 != '0'){
              $notifpl1 = '<span class="notif-badge">'.$countpl1.'</span>';
          }else{
              $notifpl1 = '';
          }

      $sqlpl2 = mysqli_query($conn2," select count(distinct(pl_number)) pl_number from pv_payment_list_h where status = 'FIRST APPROVED'");
          $rowpl2 = mysqli_fetch_array($sqlpl2);
          $countpl2 = $rowpl2['pl_number'];
          if($countpl2 != '0'){
              $notifpl2 = '<span class="notif-badge">'.$countpl2.'</span>';
          }else{
              $notifpl2 = '';
          }


      echo '
      <li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span class="fa fa-thumbs-up fa-fw mr-3"></span>
      <span class="menu-collapsed">Approval</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">';

      /* Dulu 7 cabang if/elseif yang mendaftar tiap kombinasi {41,42,43}.
         Lihat menu_fn.php utk alasannya. */
      ubf_butir($id, array(
          41 => array('approve-pv.php',       'Payment Voucher'),
          42 => array('approve-inbank.php',   'Incoming Bank'),
          43 => array('approve_bank_out.php', 'Outgoing bank'),
      ), '          ', 'fa fa-thumbs-up fa-fw mr-3');

          if(strpos($id_app, '117') !== false){
              echo '<a href="../AP/approve-payment-list-first.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-ticket fa-fw mr-3"></span>
              <span class="menu-collapsed">Payment List - First</span>
              '.$notifpl1.'
              </a>';
          }

          if(strpos($id_app, '118') !== false){
              echo '<a href="../AP/approve-payment-list-second.php" class="dropdown-item bg-dark text-white">
              <span class="fa fa-ticket fa-fw mr-3"></span>
              <span class="menu-collapsed">Payment List - Second</span>
              '.$notifpl2.'
              </a>';
          }

      echo '</ul>
      </li>';
      ?>
  </ul>
</li>
<!-- END Menu Bank -->

<!-- navbar Cash -->
<li class="nav-item dropdown active">
  <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown"><span class="fas fa-money-bill-wave mr-1"></span> Cash<span class="caret"></span></a>
  <ul class="dropdown-menu bg-dark text-white" role="menu">
    <?php
    $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Cash'");
    $rs = mysqli_fetch_array($querys);
    $menu = isset($rs['menu']) ? $rs['menu'] :0;
    $id = isset($rs['id']) ? $rs['id'] :0;

    if($id == '38'){                             
      echo '
      <a href="../AP/cash-in.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-sign-in fa-fw"></span>
      <span class="menu-collapsed">Cash In</span>
      </a>
      <a href="../AP/cash-out.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-sign-out fa-fw"></span>
      <span class="menu-collapsed">Cash Out</span>
      </a>
      <a href="../AP/petty-cashin.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-credit-card fa-fw"></span>
      <span class="menu-collapsed">Petty Cash In</span>
      </a>
      <a href="../AP/petty-cashout.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-credit-card fa-fw"></span>
      <span class="menu-collapsed">Petty Cash Out</span>
      </a>';
  }else{
      echo '';
  }
  ?>

  <?php
  /* SUBMENU "Report" di menu Cash - bentuknya disamakan dgn Bank > Report
     (permintaan pemakai 15 Okt 2026), isinya "Report Cash" + "Petty Cash
     Flow Realisation".

     Dua butirnya BEDA HAK AKSES:
       - Report Cash                 : ikut hak akses 'Cash' (menurole 38),
                                       sama seperti sebelum dipindah ke sini.
       - Petty Cash Flow Realisation : hak aksesnya SENDIRI (menurole 144),
                                       BUKAN ikut 'Cash' - supaya bisa
                                       diberikan ke orang tertentu saja tanpa
                                       membuka Cash In/Out dan Petty Cash
                                       In/Out sekalian. Pola pemeriksaannya
                                       sama dgn 'E - Statement' (62) di menu
                                       Bank: query hak akses sendiri lalu
                                       dicocokkan ke id menurole-nya.

     Pembungkus submenunya HANYA dicetak kalau ada minimal satu butir yang
     boleh dilihat - kalau tidak, pemakai yang tidak punya keduanya akan
     melihat submenu "Report" yang isinya kosong. */
  $querysPcfr = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Petty Cash Flow Realisation'");
  $rsPcfr = mysqli_fetch_array($querysPcfr);
  $idPcfr = isset($rsPcfr['id']) ? $rsPcfr['id'] : 0;

  $butirReportCash = '';
  if($id == '38'){
      $butirReportCash .= '
      <a href="../AP/cashreport.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-file-excel-o fa-fw"></span>
      <span class="menu-collapsed">Report Cash</span>
      </a>';
  }
  if($idPcfr == '144'){
      $butirReportCash .= '
      <a href="../AP/petty-cashflow-realisation.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-line-chart fa-fw"></span>
      <span class="menu-collapsed">Petty Cash Flow Realisation</span>
      </a>';
  }
  if($butirReportCash !== ''){
      echo '
      <li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span class="fa fa-file-excel-o fa-fw"></span>
      <span class="menu-collapsed">Report</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">' . $butirReportCash . '
      </ul>
      </li>';
  }
  ?>

  <?php
  $querys = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and  useraccess.menu like '%Cash%' and useraccess.menu like '%Approval%' and useraccess.menu not like '%reverse%' group by username");
  $rs = mysqli_fetch_array($querys);
  $menu = isset($rs['menu']) ? $rs['menu'] :0;
  $id = isset($rs['id']) ? $rs['id'] :0;

  echo '
  <li class="dropdown-submenu ">
  <a class="dropdown-item bg-dark text-white" href="#">
  <span class="fa fa-thumbs-up fa-fw"></span>
  <span class="menu-collapsed">Approval</span>
  </a>
  <ul class="dropdown-menu bg-dark text-white" role="menu">';

  /* Dulu 15 cabang if/elseif yang mendaftar tiap kombinasi {44..47}. */
  ubf_butir($id, array(
      44 => array('approve-cashin.php',        'Cash In'),
      45 => array('approve-cashout.php',       'Cash Out'),
      46 => array('approve-petty-cashin.php',  'Petty Cash In'),
      47 => array('approve-petty-cashout.php', 'Petty Cash Out'),
  ), '      ');
  echo '</ul>
  </li>';
  ?>
</ul>
</li>
<!-- END Menu Cash -->

<!-- navbar Accounting -->
<li class="nav-item dropdown active">
  <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown"><span class="fas fa-chart-line mr-1"></span> Accounting<span class="caret"></span></a>
  <ul class="dropdown-menu bg-dark text-white" role="menu">
    <?php
    $querys = mysqli_query($conn1,"select Groupp, purchasing, approve_po from userpassword where username = '$user'");
    $rs = mysqli_fetch_array($querys);
    $group = $rs['Groupp'];
    $pur = $rs['purchasing'];
    $app_po = $rs['approve_po'];

    $queryss = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%Acct%' and menurole.status = 'Menu' group by username");
    while($rss = mysqli_fetch_array($queryss)){
      $menu = isset($rss['ket']) ? $rss['ket'] :0;
      $id = isset($rss['id']) ? $rss['id'] :0;

  }      

  $queryss2 = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Closing Periode' and menurole.status = 'Menu' group by username");
  while($rss2 = mysqli_fetch_array($queryss2)){
      $menu2 = isset($rss2['ket']) ? $rss2['ket'] :0;
      $id2 = isset($rss2['id']) ? $rss2['id'] :0;

  }          

  if($menu == 'Y'){               
      echo '';
      if(strpos($id, '50') !== false){ 
         echo'<a href="../AP/memorial-journal.php" class="dropdown-item bg-dark text-white">
         <span class="fa fa-bars fa-fw"></span>
         <span class="menu-collapsed">Memorial Journal</span>
         </a>';
     }if(strpos($id, '51') !== false){ 
         echo'<a href="../AP/list-journal.php" class="dropdown-item bg-dark text-white">
         <span class="fa fa-list-alt fa-fw"></span>
         <span class="menu-collapsed">List Journal</span>
         </a>';
     }if(strpos($id, '52') !== false){ 
         echo'<a href="../AP/general_ledger.php" class="dropdown-item bg-dark text-white">
         <span class="fa fa-print fa-list"></span>
         <span class="menu-collapsed">General Ledger</span>
         </a>';
     }if(strpos($id, '104') !== false){ // SEMENTARA tampil lagi utk pembanding (tampilan lama)
         echo'<a href="../AP/trial_balance.php" class="dropdown-item bg-dark text-white">
         <span class="fas fa-chart-line"></span>
         <span class="menu-collapsed">Trial Balance</span>
         </a>';
     }

     echo '<li class="dropdown-submenu ">
     <a class="dropdown-item bg-dark text-white" href="#">
     <span class="fa fa-list-ul fa-fw"></span>
     <span class="menu-collapsed">Sub Ledger</span>
     </a>
     <ul class="dropdown-menu bg-dark text-white" role="menu">';

     if(strpos($id, '64') !== false){
      echo'<a href="../AP/other_receivable_report.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-fax fa-fw"></span>
      <span class="menu-collapsed">Other Receivable</span>
      </a>';
  }
  if(strpos($id, '65') !== false){
      echo'<a href="../AP/other_payable_report.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-fax fa-fw"></span>
      <span class="menu-collapsed">Other Payable</span>
      </a>';
  }
  if(strpos($id, '82') !== false){
      echo'<a href="../AP/purchase_advance_report.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-fax fa-fw"></span>
      <span class="menu-collapsed">Purchase Advance</span>
      </a>';
  }
  if(strpos($id, '105') !== false){
      echo'<a href="../AP/prepaid_tax_report.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-fax fa-fw"></span>
      <span class="menu-collapsed">VAT In Unbilled</span>
      </a>';
  }
  // PPN Masukan (report baru). TODO(role): sebelum produksi bungkus dgn
  // if(strpos($id,'<menurole_id_baru>')!==false){...} + daftarkan menurole/useraccess.
  // Sementara ditampilkan tanpa gating agar bisa diakses saat pembangunan.
  echo'<a href="../AP/ppn_masukan_report.php" class="dropdown-item bg-dark text-white">
  <span class="fa fa-fax fa-fw"></span>
  <span class="menu-collapsed">VAT In</span>
  </a>';

  /* PREPAID SUBLEDGER - letaknya diminta pemakai 2 Des 2026: "menu subledger
     akan kita buat di menu subledger di bawah menu VAT In". Jadi DI SINI,
     bukan di submenu Prepaid Expense - walaupun datanya dari sana. Masuk akal:
     yang dicari orang di grup ini memang "rincian di balik saldo satu COA".

     Hak aksesnya menumpang menurole 157 'Acct - Prepaid Expense', sama dgn
     dua menu Prepaid lainnya - yang boleh mendaftarkan asetnya memang yang
     perlu membaca subledgernya. Kalau suatu saat perlu dipisah, tinggal
     didaftarkan id sendiri.

     DICOCOKKAN PERSIS dgn in_array(explode(...)), BUKAN strpos(): $id di blok
     ini STRING hasil GROUP_CONCAT, dan strpos('150', '50') ikut cocok. */
  if (in_array('157', array_map('trim', explode(',', (string)$id)), true)) {
      echo'<a href="../AP/prepaid_subledger.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-fax fa-fw"></span>
      <span class="menu-collapsed">Prepaid Expense</span>
      </a>';
  }

  echo'</ul>
  </li>';

  /* ---------------------------------------------------------------- PREPAID EXPENSE
     Menu baru (mulai 27 Nov 2026). Letaknya diminta pemakai: "buatkan saja di
     menu accounting sub menu prepaid expense nanti ada sub menu lagi itu" -
     jadi submenu bersarang, sebelahan dgn Sub Ledger.

     RENCANANYA EMPAT BUTIR (dari mockup pemakai): Asset Registration,
     Amortization Schedule, Automatic Journal, Prepaid Subledger. Yang sudah
     ada DUA yang pertama; dua sisanya BELUM dipasang - menu yang mengarah
     ke halaman kosong lebih menyusahkan daripada tidak ada.

     HAK AKSESNYA menurole id 157 'Acct - Prepaid Expense', didaftarkan lewat
     module/AP/db_migrate_LIVE_20261127_prepaid_expense.sql.

     DICOCOKKAN PERSIS, bukan strpos(). Itu bukan gaya-gayaan: $id di blok ini
     adalah STRING hasil GROUP_CONCAT (mis. "50,51,52,104"), dan strpos()
     mencocokkan apa adanya - id '50' ikut cocok di dalam '150'. Dgn
     in_array(explode(..)) angka berapa pun aman, dan kalau suatu hari ada
     yang menambah id 1157 menu ini tidak ikut terbuka.

     157 juga sudah dipilih supaya tidak MEMUAT id Acct lain (156 dilewati
     karena memuat "56" = Acct - Copy saldo TB) - lihat keterangan panjangnya
     di berkas .sql. */
  if (in_array('157', array_map('trim', explode(',', (string)$id)), true)) {
      echo '<li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span class="fa fa-calendar-check-o fa-fw"></span>
      <span class="menu-collapsed">Prepaid Expense</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">
      <a href="../AP/prepaid_registration.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-folder-open-o fa-fw"></span>
      <span class="menu-collapsed">Asset Registration</span>
      </a>
      <a href="../AP/prepaid_amortization.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-calendar fa-fw"></span>
      <span class="menu-collapsed">Amortization Schedule</span>
      </a>
      </ul>
      </li>';
  }

  if(strpos($id, '53') !== false){ // SEMENTARA tampil lagi utk pembanding (tampilan lama)
   echo'<li class="dropdown-submenu ">
   <a class="dropdown-item bg-dark text-white" href="#">
   <span class="fa fa-balance-scale fa-fw"></span>
   <span class="menu-collapsed">Financial Statement</span>
   </a>
   <ul class="dropdown-menu bg-dark text-white" role="menu">
   <a href="../AP/financial-statement-ytd.php" class="dropdown-item bg-dark text-white">
   <span class="fa fa-calendar fa-fw mr-3"></span>
   <span class="menu-collapsed">Year To Date</span>
   </a>
   <a href="../AP/trial-balance-monthly.php" class="dropdown-item bg-dark text-white">
   <span class="fa fa-calendar-o fa-fw mr-3"></span>
   <span class="menu-collapsed">Monthly</span>
   </a>
   </ul>
   </li>';
}

// if($user == 'indro' || $user == 'willy' || $user == 'steven'){ // SEMENTARA tampil lagi utk pembanding (versi server: YTD saja)
//    echo'<li class="dropdown-submenu ">
//    <a class="dropdown-item bg-dark text-white" href="#">
//    <span class="fa fa-balance-scale fa-fw"></span>
//    <span class="menu-collapsed">Financial Statement 2</span>
//    </a>
//    <ul class="dropdown-menu bg-dark text-white" role="menu">
//    <a href="../AP/financial_statement_ytd.php" class="dropdown-item bg-dark text-white">
//    <span class="fa fa-calendar fa-fw mr-3"></span>
//    <span class="menu-collapsed">Year To Date</span>
//    </a>
//    </ul>
//    </li>';
// }

}

// Menu Financial Statement terpadu (menggantikan Trial Balance / FS1 / FS2 lama).
// Digate lewat nama userrole baru: 'FS - ALL' atau 'FS - Trial Balance Only'.
// Cek by-name (bukan strpos id) supaya id 132/133/134 tidak salah-cocok substring.
$user_esc_fs = mysqli_real_escape_string($conn2, $user);
$q_fsmenu = mysqli_query($conn2, "select count(*) as c from useraccess where username = '$user_esc_fs' and menu in ('FS - ALL','FS - Trial Balance Only')");
$has_fs_menu = ($q_fsmenu && ($rw_fs = mysqli_fetch_assoc($q_fsmenu)) && (int)$rw_fs['c'] > 0);
if($has_fs_menu){
 echo'<a href="../AP/financial_statement.php" class="dropdown-item bg-dark text-white">
 <span class="fa fa-balance-scale fa-fw"></span>
 <span class="menu-collapsed">Financial Statement</span>
 </a>';
}

if(strpos($id2, '88') !== false){
        // code...
 echo'<a href="../AP/closing-periode.php" class="dropdown-item bg-dark text-white">
 <span class="fas fa-lock fa-fw"></span>
 <span class="menu-collapsed">Closing Periode</span>
 </a>';
}

echo '<li class="dropdown-submenu ">
<a class="dropdown-item bg-dark text-white" href="#">
<span class="fab fa-rev"></span>
<span class="menu-collapsed">Repost Journal</span>
</a>
<ul class="dropdown-menu bg-dark text-white" role="menu">';
if(strpos($id, '90') !== false){
  echo'<a href="../AP/repost-bank-out.php" class="dropdown-item bg-dark text-white">
  <span class="fas fa-landmark"></span>
  <span class="menu-collapsed">Bank Out</span>
  </a>';
}
if(strpos($id, '107') !== false){
  echo'<a href="../AP/repost-bpb.php" class="dropdown-item bg-dark text-white">
  <span class="fas fa-archive"></span>
  <span class="menu-collapsed">BPB</span>
  </a>';
}
echo'</ul>
</li>';
if(strpos($id, '106') !== false){ 
  echo'<a href="../AP/rekonsiliasi_jurnal_bpb.php" class="dropdown-item bg-dark text-white">
  <span class="fas fa-file-contract"></span>
  <span class="menu-collapsed">Rekonsiliasi Jurnal-BPB</span>
  </a>';
}

if(strpos($id, '108') !== false){ 
  echo'<a href="../AP/edit-journal.php" class="dropdown-item bg-dark text-white">
  <span class="fas fa-pencil-alt"></span>
  <span class="menu-collapsed">Edit Jurnal</span>
  </a>';
}

?>
</ul>
</li>
<!-- END Menu Accounting -->

<!-- navbar Cost Accounting -->
<li class="nav-item dropdown active">
  <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown"><span class="fas fa-calculator mr-1"></span> Cost Accounting<span class="caret"></span></a>
  <ul class="dropdown-menu bg-dark text-white" role="menu">
    <?php

    $queryss = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%Cost Accounting%' and menurole.status = 'Menu' group by username");
    while($rss = mysqli_fetch_array($queryss)){
      $menu = isset($rss['ket']) ? $rss['ket'] :0;
      $id = isset($rss['id']) ? $rss['id'] :0;

  }           

  if(strpos($id, '85') !== false){
      echo '           
      <li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span s class="fa fa-tasks fa-fw "></span>
      <span class="menu-collapsed">Fabric</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">


      <a href="../AP/ca_fabric_list_barcode.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-barcode fa-fw "></span>
      <span class="menu-collapsed">List Barcode</span>
      </a>
      <a href="../AP/ca_fabric_trx_in_new.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-cart-arrow-down fa-fw "></span>
      <span class="menu-collapsed">Trx Item In</span>
      </a>
      <a href="../AP/ca_fabric_trx_in_barcode.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-cart-arrow-down fa-fw "></span>
      <span class="menu-collapsed">Trx Barcode In</span>
      </a>
      
      <a href="../AP/ca_fabric_trx_out_item.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-paper-plane fa-fw "></span>
      <span class="menu-collapsed">Trx Item Out</span>
      </a>
      <a href="../AP/ca_fabric_trx_out_barcode.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-paper-plane fa-fw "></span>
      <span class="menu-collapsed">Trx Barcode Out</span>
      </a>
      
      <a href="../AP/ca_fabric_summary_item.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-calculator fa-fw "></span>
      <span class="menu-collapsed">Summary Item</span>
      </a>
      <a href="../AP/ca_fabric_summary_barcode.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-calculator fa-fw "></span>
      <span class="menu-collapsed">Summary Barcode</span>
      </a>
      <a href="../AP/ca_fabric_summary_sc.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-calculator fa-fw "></span>
      <span class="menu-collapsed">Summary Subcont</span>
      </a>
      <a href="../AP/ca_fabric_summary_subcont.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-calculator fa-fw "></span>
      <span class="menu-collapsed">Summary Subcont New</span>
      </a>
      <a href="../AP/update_bpb_fabric.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-pencil-square fa-fw "></span>
      <span class="menu-collapsed">Update Trx In</span>
      </a>
      <a href="../AP/update_np_revisi.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-pencil-square fa-fw "></span>
      <span class="menu-collapsed">Revisi Barcode</span>
      </a>
      <a href="../AP/adjust-subcont.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-pencil-square fa-fw "></span>
      <span class="menu-collapsed">Update Subcontractor</span>
      </a>

      </ul>
      </li>';
  }


  if(strpos($id, '110') !== false){
      echo '           
      <li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span s class="fa fa-tasks fa-fw "></span>
      <span class="menu-collapsed">Item General</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">

      
      <a href="../AP/item_general_usage.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-cart-arrow-down fa-fw "></span>
      <span class="menu-collapsed">Item General Usage</span>
      </a>

      </ul>
      </li>';
  }

      /* ---- Update BPB: empat jenis barang, tiap jenis BERKASNYA SENDIRI ----
         Hak aksesnya dipisah per jenis di tabel menurole:
           112 = Update BPB Fabric
           139 = Update BPB Accessories
           140 = Update BPB General
           143 = Update BPB WIP          (barang dalam proses / makloon)
         Dulu ketiganya memakai satu set berkas yang dibedakan parameter
         ?jenis= . Sekarang tiap menu menunjuk berkasnya masing-masing,
         supaya satu menu = satu berkas dan tautannya bersih. */
      $ubfDaftar = array(
          array('menu' => 'Update BPB Fabric',      'label' => 'Fabric',      'ikon' => 'fas fa-warehouse',    'berkas' => 'fabric'),
          array('menu' => 'Update BPB Accessories', 'label' => 'Accessories', 'ikon' => 'fas fa-puzzle-piece', 'berkas' => 'accessories'),
          array('menu' => 'Update BPB General',     'label' => 'General',     'ikon' => 'fas fa-tools',        'berkas' => 'general'),
          /* WIP = barang dalam proses (makloon). Satu menu menampung DUA awalan
             nomor BPB: WIP dan SPCK - lihat cari_data_bpb_wip_edit.php. */
          array('menu' => 'Update BPB WIP',         'label' => 'WIP',         'ikon' => 'fas fa-industry',     'berkas' => 'wip'),
      );

      /* Satu query utk keempatnya - jenis mana saja yang boleh dibuka. */
      $ubfBoleh = array();
      $ubfRes = mysqli_query($conn2, "select useraccess.menu menu
          from useraccess inner join menurole on menurole.menu = useraccess.menu
          where useraccess.username = '$user' and menurole.status = 'Menu'
            and useraccess.menu in ('Update BPB Fabric','Update BPB Accessories','Update BPB General','Update BPB WIP')");
      while ($ubfRow = mysqli_fetch_assoc($ubfRes)) { $ubfBoleh[$ubfRow['menu']] = 1; }

      $ubfMenu = array();
      foreach ($ubfDaftar as $m) {
          if (isset($ubfBoleh[$m['menu']])) { $ubfMenu[] = $m; }
      }

      if (!empty($ubfMenu)) {
      echo '
      <li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span s class="far fa-edit fa-fw "></span>
      <span class="menu-collapsed">Update BPB</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">';

      foreach ($ubfMenu as $m) {
          /* Lencana merah: pengajuan yang masih menunggu approval utk jenis
             ini. Dibuat tahan banting - kalau tabelnya belum dimigrasi,
             hitungannya 0 dan menunya tetap tampil. */
          $jns     = mysqli_real_escape_string($conn1, $m['berkas']);
          $pending = 0;
          $resPend = @mysqli_query($conn1, "SELECT COUNT(*) cnt FROM Req_update_bpb_h
              WHERE status NOT IN ('Approved','Cancel') AND jenis = '$jns'");
          if ($resPend && ($rowPend = mysqli_fetch_assoc($resPend))) { $pending = (int) $rowPend['cnt']; }

          echo '
          <li class="dropdown-submenu">
          <a class="dropdown-item bg-dark text-white" href="#">
          <span class="' . $m['ikon'] . ' fa-fw "></span>
          <span class="menu-collapsed">' . $m['label'] . '</span>
          </a>
          <ul class="dropdown-menu bg-dark text-white ubf-sub" role="menu" data-judul="' . $m['label'] . '">
            <a href="../AP/update-bpb-' . $m['berkas'] . '.php" class="dropdown-item bg-dark text-white">
            <span class="fas fa-file-invoice fa-fw "></span>
            <span class="menu-collapsed">Request</span>
            </a>
            <a href="../AP/approve_update_bpb_' . $m['berkas'] . '.php" class="dropdown-item bg-dark text-white d-flex align-items-center">
            <span class="fas fa-check-circle fa-fw "></span>
            <span class="menu-collapsed">Approval</span>';
          if ($pending > 0) {
              echo '<span class="badge badge-danger ml-auto">' . $pending . '</span>';
          }
          echo '</a>
          </ul>
          </li>';
      }

      echo '
      </ul>
      </li>';
      }

      $query_close = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Closing Fabric Warehouse' and menurole.status = 'Menu' group by username");
      while($rs_close = mysqli_fetch_array($query_close)){
      $id_close = isset($rs_close['id']) ? $rs_close['id'] :0;
    }

      echo '
      <li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span class="fas fa-calendar-times fa-fw "></span>
      <span class="menu-collapsed">Closing Period</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">';

  if(strpos($id_close, '111') !== false){
      echo '<a href="../AP/ca_fabric_closing_periode.php" class="dropdown-item bg-dark text-white">
      <span class="fas fa-warehouse fa-fw "></span>
      <span class="menu-collapsed">Fabric Warehouse</span>
      </a>';
  }

      echo '</ul>
      </li>';

  ?>

<!--   <a href="../AP/ca_fabric_trx_in.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-cart-arrow-down fa-fw "></span>
      <span class="menu-collapsed">Trx In</span>
      </a>
<a href="../AP/ca_fabric_trx_out.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-paper-plane fa-fw "></span>
      <span class="menu-collapsed">Trx Out</span>
      </a>
<a href="../AP/ca_fabric_summary.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-calculator fa-fw "></span>
      <span class="menu-collapsed">Summary</span>
      </a> -->
</ul>
</li>
<!-- END Menu Cost Accounting -->


<!-- navbar Exim -->
<li class="nav-item dropdown active">
  <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown"><span class="fas fa-ship mr-1"></span> Exim<span class="caret"></span></a>
  <ul class="dropdown-menu bg-dark text-white" role="menu">
    <?php

    $queryss = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%Exim%' and menurole.status = 'Menu' group by username");
    while($rss = mysqli_fetch_array($queryss)){
      $menu = isset($rss['ket']) ? $rss['ket'] :0;
      $id = isset($rss['id']) ? $rss['id'] :0;

  }           

  if($menu == 'Y'){               
      echo '';
      if(strpos($id, '83') !== false){ 
         echo'<a href="../AP/exim-calculatin-cost-report.php" class="dropdown-item bg-dark text-white">
         <span class="fa fa-bars fa-fw"></span>
         <span class="menu-collapsed">Calculation Cost Report</span>
         </a>';
     }
     // if(strpos($id, '84') !== false){ 
     //     echo'<a href="#" class="dropdown-item bg-dark text-white">
     //     <span class="fa fa-list-alt fa-fw"></span>
     //     <span class="menu-collapsed">Checklist Cost Report</span>
     //     </a>';
     // }


 }

 ?>
</ul>
</li>
<!-- END Menu Exim -->

<li class="nav-item dropdown active">
    <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown"><span class="fas fa-retweet mr-1"></span> Reverse<span class="caret"></span></a>
    <ul class="dropdown-menu bg-dark text-white" role="menu">
      <?php
      $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Reverse'");
      $rs = mysqli_fetch_array($querys);
      $menu = isset($rs['menu']) ? $rs['menu'] :0;
      $id = isset($rs['id']) ? $rs['id'] :0;

      $querymtn = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Maintain BPB'");
      $rsl2 = mysqli_fetch_array($querymtn);
      $menu2 = isset($rsl2['menu']) ? $rsl2['menu'] :0;
      $mtn = isset($rsl2['id']) ? $rsl2['id'] :0;


      echo '
      <li class="dropdown-submenu ">
      <a class="dropdown-item bg-dark text-white" href="#">
      <span class="fa fa-envelope fa-fw"></span>
      <span class="menu-collapsed">BPB</span>
      </a>
      <ul class="dropdown-menu bg-dark text-white" role="menu">';
      if(strpos($mtn, '89') !== false){    
        echo '<a href="../AP/maintain-bpb.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw "></span>
        <span class="menu-collapsed">BPB</span>
        </a>';
    }
    if($id == '34'){
        echo '
        <a href="../AP/formreversebpb.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed">Verifikasi BPB</span>                
        </a>';
    }
    echo '</ul>
    </li>';
    ?>

    <?php
    $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Maintain FTR'");
    $rs = mysqli_fetch_array($querys);
    $menu = isset($rs['menu']) ? $rs['menu'] :0;
    $id = isset($rs['id']) ? $rs['id'] :0;

    if($id == '12'){
        echo '
        <li class="dropdown-submenu ">
        <a class="dropdown-item bg-dark text-white" href="#">
        <span class="fa fa-money fa-fw"></span>
        <span class="menu-collapsed">FTR</span>
        </a>
        <ul class="dropdown-menu bg-dark text-white" role="menu">
        <a href="../AP/pengajuan_ftrcbd.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed">FTR CBD</span>
        </a>
        <a href="../AP/pengajuan_ftrdp.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed">FTR DP</span>
        </a>
        </ul>
        </li>';
    }else{
        echo '';
    }
    ?>

    <?php
    $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Maintain Kontrabon'");
    $rs = mysqli_fetch_array($querys);
    $menu = isset($rs['menu']) ? $rs['menu'] :0;
    $id = isset($rs['id']) ? $rs['id'] :0;

    if($id == '14'){
        echo '
        <li class="dropdown-submenu ">
        <a class="dropdown-item bg-dark text-white" href="#">
        <span class="fa fa-btc fa-fw"></span>
        <span class="menu-collapsed">Kontra Bon</span>
        </a>
        <ul class="dropdown-menu bg-dark text-white" role="menu">
        <a href="../AP/pengajuankb.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed"> Kontrabon Reg</span>
        </a>
        <a href="../AP/pengajuankb_cbd.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed">Kontrabon CBD</span>
        </a>
        <a href="../AP/pengajuankb_dp.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed">Kontrabon DP</span>
        </a>
        </ul>
        </li>';
    }else{
        echo '';
    }
    ?>

    <?php
    $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, menurole.id as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu = 'Maintain List Payment'");
    $rs = mysqli_fetch_array($querys);
    $menu = isset($rs['menu']) ? $rs['menu'] :0;
    $id = isset($rs['id']) ? $rs['id'] :0;

    if($id == '16'){
        echo '
        <li class="dropdown-submenu ">
        <a class="dropdown-item bg-dark text-white" href="#">
        <span class="fa fa-usd fa-fw"></span>
        <span class="menu-collapsed">List Payment</span>
        </a>
        <ul class="dropdown-menu bg-dark text-white" role="menu">
        <a href="../AP/pengajuanpayment.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed">List Payment Reg</span>
        </a>
        <a href="../AP/pengajuanpaymentcbd.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed">List Payment CBD</span>
        </a>
        <a href="../AP/pengajuanpaymentdp.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-minus-square-o fa-fw"></span>
        <span class="menu-collapsed">List Payment DP</span>
        </a>
        </ul>
        </li>';
    }
    ?>

    <?php
    $querys = mysqli_query($conn2,"select 'Y' as ket,GROUP_CONCAT(useraccess.menu) as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%Reverse%' group by username");
    $rs = mysqli_fetch_array($querys);
    $menu = isset($rs['menu']) ? $rs['menu'] :0;
    $id = isset($rs['id']) ? $rs['id'] :0;

    echo '<li class="dropdown-submenu ">
    <a class="dropdown-item bg-dark text-white" href="#">
    <span class="fas fa-history fa-fw"></span>
    <span class="menu-collapsed">Reverse</span>
    </a>
    <ul class="dropdown-menu bg-dark text-white" role="menu">';

    if(strpos($id, '94') !== false){
        echo '<a href="../AP/reverse_kontrabon.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-angle-right fa-fw"></span>
        <span class="menu-collapsed">Kontrabon</span>
        </a>';
    }
    if(strpos($id, '92') !== false){
        echo '<a href="../AP/reverse_payment.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-angle-right fa-fw"></span>
        <span class="menu-collapsed">Payment</span>
        </a>';
    }

    if(strpos($id, '98') !== false){
      echo '<a href="../AP/reverse_bank.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-angle-right fa-fw"></span>
      <span class="menu-collapsed">Bank</span>
      </a>';
  }

  if(strpos($id, '101') !== false){
      echo '<a href="../AP/reverse_petty_cash.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-angle-right fa-fw"></span>
      <span class="menu-collapsed">Petty Cash</span>
      </a>';
  }

  if(strpos($id, '120') !== false){
      echo '<a href="../AP/reverse_payment_voucher.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-angle-right fa-fw"></span>
      <span class="menu-collapsed">Payment Voucher</span>
      </a>';
  }

  if(strpos($id, '121') !== false){
      echo '<a href="../AP/reverse_payment_voucher_list.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-angle-right fa-fw"></span>
      <span class="menu-collapsed">Payment Voucher List</span>
      </a>';
  }

  if(strpos($id, '122') !== false){
      echo '<a href="../AP/reverse_payment_list.php" class="dropdown-item bg-dark text-white">
      <span class="fa fa-angle-right fa-fw"></span>
      <span class="menu-collapsed">Payment List</span>
      </a>';
  }

  echo '</ul>
  </li>';

  ?>

  <?php
  $querys = mysqli_query($conn2,"select useraccess.menu as menu,useraccess.username as username, GROUP_CONCAT(menurole.id ORDER BY menurole.id asc) as id from useraccess inner join menurole on menurole.menu = useraccess.menu where username = '$user' and useraccess.menu like '%Approval%'");
  $rs = mysqli_fetch_array($querys);
  $menu = isset($rs['menu']) ? $rs['menu'] :0;
  $id = isset($rs['id']) ? $rs['id'] :0;

  $sql_rvspay = mysqli_query($conn2," select COUNT(id) jml from (select id from ap_reverse_h where rvs_number like '%PAY%' and status = 'DRAFT') a");
  $row_rvspay = mysqli_fetch_array($sql_rvspay);
  $count_rvspay = $row_rvspay['jml'];
  if($count_rvspay != '0'){
    $notif_rvspay = '<span class="notif-badge">'.$count_rvspay.'</span>';
}else{
    $notif_rvspay = '';
}

$sql_rvskbon = mysqli_query($conn2," select COUNT(id) jml from (select id from ap_reverse_h where rvs_number like '%SI/%' and status = 'DRAFT') a");
  $row_rvskbon = mysqli_fetch_array($sql_rvskbon);
  $count_rvskbon = $row_rvskbon['jml'];
  if($count_rvskbon != '0'){
    $notif_rvskbon = '<span class="notif-badge">'.$count_rvskbon.'</span>';
}else{
    $notif_rvskbon = '';
}

$sql_rvsbank = mysqli_query($conn2," select COUNT(id) jml from (select id from ap_reverse_h where rvs_number like '%BN/%' and status = 'DRAFT') a");
  $row_rvsbank = mysqli_fetch_array($sql_rvsbank);
  $count_rvsbank = $row_rvsbank['jml'];
  if($count_rvsbank != '0'){
    $notif_rvsbank = '<span class="notif-badge">'.$count_rvsbank.'</span>';
}else{
    $notif_rvsbank = '';
}

$sql_rvspc = mysqli_query($conn2," select COUNT(id) jml from (select id from ap_reverse_h where rvs_number like '%PC/%' and status = 'DRAFT') a");
  $row_rvspc = mysqli_fetch_array($sql_rvspc);
  $count_rvspc = $row_rvspc['jml'];
  if($count_rvspc != '0'){
    $notif_rvspc = '<span class="notif-badge">'.$count_rvspc.'</span>';
}else{
    $notif_rvspc = '';
}

$sql_rvspl = mysqli_query($conn2," SELECT COUNT(id) jml FROM ap_reverse_h WHERE rvs_number LIKE 'RVS/PL/%' AND status = 'DRAFT'");
$row_rvspl = mysqli_fetch_array($sql_rvspl);
$count_rvspl = $row_rvspl['jml'];
if($count_rvspl != '0'){
    $notif_rvspl = '<span class="notif-badge">'.$count_rvspl.'</span>';
}else{
    $notif_rvspl = '';
}

$sql_rvspvl = mysqli_query($conn2," SELECT COUNT(id) jml FROM ap_reverse_h WHERE rvs_number LIKE 'RVS/PVL/%' AND status = 'DRAFT'");
$row_rvspvl = mysqli_fetch_array($sql_rvspvl);
$count_rvspvl = $row_rvspvl['jml'];
if($count_rvspvl != '0'){
    $notif_rvspvl = '<span class="notif-badge">'.$count_rvspvl.'</span>';
}else{
    $notif_rvspvl = '';
}

$sql_rvspv = mysqli_query($conn2," SELECT COUNT(id) jml FROM ap_reverse_h WHERE rvs_number LIKE 'RVS/PV/%' AND rvs_number NOT LIKE 'RVS/PVL/%' AND status = 'DRAFT'");
$row_rvspv = mysqli_fetch_array($sql_rvspv);
$count_rvspv = $row_rvspv['jml'];
if($count_rvspv != '0'){
    $notif_rvspv = '<span class="notif-badge">'.$count_rvspv.'</span>';
}else{
    $notif_rvspv = '';
}

echo '<li class="dropdown-submenu ">
<a class="dropdown-item bg-dark text-white" href="#">
<span class="fa fa-thumbs-o-up fa-fw"></span>
<span class="menu-collapsed">Approval</span>
</a>
<ul class="dropdown-menu bg-dark text-white" role="menu">';


if(strpos($id, '95') !== false){
    echo '<a href="../AP/form_approve_reverse_kontrabon.php" class="dropdown-item bg-dark text-white">
    <span class="fas fa-angle-right fa-fw "></span>
    <span class="menu-collapsed">Kontrabon</span>
    '.$notif_rvskbon.'
    </a>';
}

if(strpos($id, '93') !== false){
    echo '<a href="../AP/form_approve_reverse_payment.php" class="dropdown-item bg-dark text-white">
    <span class="fa fa-angle-right fa-fw "></span>
    <span class="menu-collapsed">Payment</span>
    '.$notif_rvspay.'
    </a>';
}

if(strpos($id, '100') !== false){
    echo '<a href="../AP/form_approve_reverse_bank.php" class="dropdown-item bg-dark text-white">
    <span class="fa fa-angle-right fa-fw "></span>
    <span class="menu-collapsed">Bank</span>
    '.$notif_rvsbank.'
    </a>';
}

if(strpos($id, '103') !== false){
    echo '<a href="../AP/form_approve_reverse_petty_cash.php" class="dropdown-item bg-dark text-white">
    <span class="fa fa-angle-right fa-fw "></span>
    <span class="menu-collapsed">Petty Cash</span>
    '.$notif_rvspc.'
    </a>';
}

if(strpos($id, '124') !== false){
    echo '<a href="../AP/form_approve_reverse_payment_list.php" class="dropdown-item bg-dark text-white">
    <span class="fa fa-angle-right fa-fw "></span>
    <span class="menu-collapsed">Payment List</span>
    '.$notif_rvspl.'
    </a>';
}

if(strpos($id, '127') !== false){
    echo '<a href="../AP/form_approve_reverse_payment_voucher_list.php" class="dropdown-item bg-dark text-white">
    <span class="fa fa-angle-right fa-fw "></span>
    <span class="menu-collapsed">Payment Voucher List</span>
    '.$notif_rvspvl.'
    </a>';
}

if(strpos($id, '129') !== false){
    echo '<a href="../AP/form_approve_reverse_payment_voucher.php" class="dropdown-item bg-dark text-white">
    <span class="fa fa-angle-right fa-fw "></span>
    <span class="menu-collapsed">Payment Voucher</span>
    '.$notif_rvspv.'
    </a>';
}

echo '</ul>
</li>';
?>

</ul>
</li>

<!-- navbar Other Menu -->
<li class="nav-item dropdown active">
    <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown"><span class="fa fa-cogs mr-1"></span> Setting<span class="caret"></span></a>
    <ul class="dropdown-menu bg-dark text-white" role="menu">
      <?php
      $querys = mysqli_query($conn1,"select Groupp from userpassword where username = '$user'");
      $rs = mysqli_fetch_array($querys);
      $group = isset($rs['Groupp']) ? $rs['Groupp'] : null;

      if($group != 'STAFF' && $group != null){                      
        echo '
        <a href="../AP/userrole.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-user-plus fa-fw"></span>
        <span class="menu-collapsed">Userrole</span>
        </a>';
    }else{
        echo '';
    }

    /* Project - dipindah ke SINI 16 Nov 2026 (permintaan pemakai). Dulu
       butir navbar tersendiri di sebelah Setting. Butir "Project Progress"
       yang dulu di tempat ini DIHILANGKAN, juga atas permintaan pemakai;
       halamannya (project-progress.php) tidak dihapus, hanya tidak lagi
       ditautkan dari menu. */
    if($user === 'indro'){
        echo '
        <a href="../AP/project.php" class="dropdown-item bg-dark text-white">
        <span class="fa fa-rocket fa-fw"></span>
        <span class="menu-collapsed">Project</span>
        </a>';
    }
    ?>
</ul>
</li>
<!-- END Menu Other Menu -->

<?php if ($user == 'indro'): ?>
<?php /* Butir "Project" PINDAH ke dalam menu Setting (16 Nov 2026, permintaan
         pemakai) - lihat blok Setting di atas. Dulu ia butir navbar sendiri
         di sini.

         Dua butir di bawah memang sudah lama disembunyikan; halamannya tetap
         bisa dibuka lewat tautan langsung.
<li class="nav-item active">
  <a href="../AP/menu-docs.php" class="nav-link">
    <span class="fa fa-book mr-1"></span> Menu Docs
  </a>
</li>
<li class="nav-item active">
  <a href="../AP/journal-balance-tracker.php" class="nav-link">
    <span class="fa fa-balance-scale mr-1"></span> Journal Tracker
  </a>
</li>
*/ ?>
<?php endif; ?>
<!-- END Menu Project -->

      <!-- <li class="nav-item dropdown active">
          <a href="" class="nav-link dropdown-toggle" data-toggle="dropdown">Proses<span class="caret"></span></a>
          <ul class="dropdown-menu" role="menu">

            <li class="dropdown-submenu">
              <a class="dropdown-item" href="#">Another action</a>
              <ul class="dropdown-menu" role="menu">
                <li><a class="dropdown-item" href="#">Another action</a></li>
                <li><a class="dropdown-item" href="#">Another action</a></li>
              </ul>
            </li>

            <li class="dropdown-submenu">
              <a class="dropdown-item" href="#">Another action</a>
              <ul class="dropdown-menu" role="menu">
                <li><a class="dropdown-item" href="#">Another action</a></li>
                <li><a class="dropdown-item" href="#">Another action</a></li>
              </ul>
            </li>

          </ul>
        </li>
    -->
</ul>


<ul class="navbar-nav ml-auto">
   <li class="nav-item active">
      <a class="nav-link ubf-logout" href="../function/logout.php" style="font-size:12px;"><span class="fa fa-power-off">Log-out</a>
      </li>
      <li class="nav-item active">
        <a class="nav-link" href="../index.php" style="font-size:12px;"><span class="fa fa-home">Home</a>
        </li>
        <li class="nav-item active">
          <span class="navbar-text text-white" style="font-size:12px;"><span class="fa fa-user"> <?php echo $user ?> </span></span>
      </li>
  </div>

<?php
/* ---- awalan tautan disesuaikan dgn letak halaman pemanggil ---- */
$ubfMenuHtml = ob_get_clean();
if ($UBF_PRE !== '../') {
    $ubfMenuHtml = str_replace('href="../', 'href="' . $UBF_PRE, $ubfMenuHtml);
}
echo $ubfMenuHtml;

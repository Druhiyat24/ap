<?php
/* ============================================================================
   PREPAID EXPENSE - PUSTAKA BERSAMA

   Dipakai oleh:
     - prepaid_registration.php        daftar registrasi
     - prepaid_registration_form.php   form tambah/ubah
     - prepaid_registration_simpan.php penyimpanan

   SEMUA fungsi di sini menerima $conn sebagai parameter, tidak mengambil
   sambungan global. Itu disengaja: dgn begitu logikanya bisa diuji dari
   skrip terpisah yang menunjuk ke SALINAN LOKAL, tanpa mengubah conn.php
   dan tanpa menyentuh produksi.

   ---------------------------------------------------------------- ATURANNYA
       1 nomor registrasi = 1 Bank Out + 1 COA prepaid
                            + banyak baris beban (COA beban x cost center)

   Kalau satu Bank Out punya dua baris ber-COA prepaid yang SAMA, dua-duanya
   masuk ke satu registrasi dan nilainya dijumlahkan. Penjaganya bukan cuma
   di layar - ada UNIQUE KEY (no_bankout, no_coa) di ap_prepaid_reg_h, jadi
   dua orang yang menyimpan berbarengan pun tidak bisa menggandakannya.

   Transaksinya RUPIAH. Nilai mata uang asli & kursnya ikut disimpan (kolom
   curr/rate/amount) karena laporan Subledger nanti memakai USD, tapi yang
   dibagi ke baris beban selalu amount_idr.
   ============================================================================ */

/* KATEGORI 5 di master COA yang menandai "biaya dibayar dimuka".

   Sengaja NAMA KATEGORI, bukan awalan nomor COA - supaya COA baru yang
   nanti ditambahkan akuntansi di kategori ini langsung ikut terbaca tanpa
   menyentuh kode (diminta pemakai 27 Nov 2026). Yang berkategori "PAJAK
   DIBAYAR DIMUKA" (1.52.xx) TIDAK ikut - itu punya menu sendiri. */
if (!defined('PPD_KATEGORI5')) { define('PPD_KATEGORI5', 'BIAYA DIBAYAR DIMUKA'); }

/* Awalan nomor registrasi: PAR/<profit center>/<mmyy>/<5 angka>.
   Bentuknya mengikuti kebiasaan penomoran aplikasi ini (FX-AP/NAG/...,
   REC/NAG/...). Kode PAR diperiksa baca-saja ke produksi 27 Nov 2026 dan
   BEBAS - 0 baris di tbl_list_journal, tbl_memorial_journal (kolom no_mj)
   maupun tbl_list_journal_cancel. */
if (!defined('PPD_AWALAN')) { define('PPD_AWALAN', 'PAR'); }

/* Awalan nomor JURNAL amortisasinya: PE/<profit center>/<mmyy>/<5 angka>.

   DITARUH DI SINI, bukan di prepaid_amo_functions.php tempat ia dipakai paling
   banyak, karena arah pemuatannya satu arah: amo_functions me-require berkas
   ini, bukan sebaliknya. Halaman yang cuma memuat pustaka ini -
   ajx_prepaid_registration.php lewat ppd_jurnal_ringkas() - akan melihat
   tetapan yang belum ada kalau definisinya di sana. Di PHP 7.4 akibatnya
   warning yang MERUSAK JSON jawabannya, dan di PHP 8 fatal
   (lihat [[php8-kesiapan]]: tetapan yang tidak ada jadi Error). Ketahuan waktu
   diuji lewat HTTP 4 Des 2026, bukan dari php -l. */
if (!defined('PPD_AMO_AWALAN')) { define('PPD_AMO_AWALAN', 'PE'); }

/* KATA PEMBUKA KETERANGAN JURNAL AMORTISASINYA.

   Bentuk keterangannya: "<kata ini> <no_reg> <deskripsi>", mis.
   "AMORTISASI PAR/NAG/1226/00001 SEWA GUDANG A". Kata pembukanya diminta
   pemakai 4 Des 2026 ("keterangan depannya tambahkan kata amortisasi").

   DITULIS SEBAGAI TETAPAN, bukan ditanam di tiap tempat, karena nomor
   registrasi di belakangnya adalah KUNCI pemilik baris jurnal - dipakai
   ppd_amo_syarat_milik() dan ppd_jurnal_ringkas() untuk menjawab "baris ini
   milik registrasi mana". Jadi kata ini menggeser posisi kunci itu: kalau
   diubah di satu tempat saja, jurnal yang sudah ada mendadak tidak dikenali
   pemiliknya dan harinya akan diposting ULANG - bebannya masuk dua kali.
   Satu tetapan, tiga pembaca, semuanya menurunkan panjangnya dari sini. */
if (!defined('PPD_AMO_KET_AWAL')) { define('PPD_AMO_KET_AWAL', 'AMORTISASI'); }

/* Bank Out sebelum tanggal ini TIDAK ditawarkan untuk didaftarkan.

   1 DESEMBER 2026 - diputuskan pemakai 3 Des 2026, menggantikan 1 Nov yang
   dipasang 27 Nov sbg batas uji coba. Dipisahkan ke satu tetapan supaya bisa
   digeser sekali tanpa menyentuh query mana pun.

   ARTINYA: dokumen yang dibayar MULAI 1 Des 2026 diurus menu ini - amortisasi
   hariannya dibuat sistem. Yang dibayar sebelum itu jadi SALDO AWAL (tabel
   ap_prepaid_saldo_awal), dan amortisasinya tetap seperti selama ini.

   DUA HAL YANG HARUS BERGESER BERSAMA kalau tanggal ini diubah lagi:
     1. nilai saldo awal di ap_prepaid_saldo_awal - harus sisa saldo per
        SEHARI SEBELUM tanggal ini;
     2. amortisasi tangan bulan terakhir sebelum tanggal ini harus SUDAH
        diposting. Kalau belum, saldo awalnya kebesaran sebesar amortisasi
        bulan itu.

   Diperiksa ke produksi 3 Des 2026: amortisasi November 2026 BELUM diposting
   (0 baris kredit ke 1.51.xx sepanjang Nov), jadi saldo per 30 Nov masih
   Rp 629.421.631,38 - angka itu akan turun begitu GM November dibuat, dan
   saldo awal harus memakai angka SESUDAHNYA. Calon Bank Out sesudah cut-off
   ini sudah ada satu: BK/BCA1979/NAG/1226/00044 (3 Des 2026, 1.51.99,
   Rp 3.000.000). */
if (!defined('PPD_CUT_OFF')) { define('PPD_CUT_OFF', '2026-12-01'); }

/* Jenis jurnalnya SENGAJA memakai tulisan yang sudah ada sejak Januari 2023
   (termasuk ejaan 'AMORTISASION'-nya) supaya jurnal yang dibuat menu ini masuk
   ke keranjang yang sama dengan 721 baris amortisasi prepaid yang dulu dibuat
   tangan lewat memorial journal. Yang membedakan buatan sistem dan buatan
   tangan adalah NOMORNYA (PAR/... vs GM/NAG/...), bukan jenisnya. */
if (!defined('PPD_TYPE_JURNAL')) { define('PPD_TYPE_JURNAL', 'PREPAID EXPENSE AMORTISASION'); }

/* ---------------------------------------------------- HAK AKSES EDIT & CANCEL
   DUA peran TERPISAH, diminta pemakai 4 Des 2026 ("button edit dan cancel
   dibuatkan userrole"). Dipisah supaya bisa memberi hak mengubah tanpa hak
   membatalkan - membatalkan membebaskan nomor Bank Out-nya dan memindahkan
   jurnalnya ke tabel dokumen batal, jadi bobotnya tidak sama dgn mengubah.

   Menu Prepaid-nya SENDIRI tetap menurole 157 'Acct - Prepaid Expense'. Yang
   dibatasi dua peran ini cuma dua tombol di kolom Action:

     'Acct - Prepaid Expense Edit'    boleh membuka & menyimpan layar Edit
     'Acct - Prepaid Expense Cancel'  boleh membatalkan registrasi

   Yang tidak pegang keduanya tetap bisa membuka menunya, melihat daftar &
   rinciannya, dan membuat registrasi baru - Create tidak diminta dibatasi.

   DICOCOKKAN LEWAT NAMA MENU, BUKAN id-nya: id lahir waktu migrasi dijalankan
   dan tidak harus sama antara basis data lokal dan produksi. Pola yang sama
   dipakai cfa_punya_peran() di cf_history_appr_lib.php. */
if (!defined('PPD_HAK_EDIT'))   { define('PPD_HAK_EDIT',   'Acct - Prepaid Expense Edit'); }
if (!defined('PPD_HAK_CANCEL')) { define('PPD_HAK_CANCEL', 'Acct - Prepaid Expense Cancel'); }

/* closing_check() dipakai DUA tempat: pesan "Start of amortization is in a
   closed period" di prepaid_registration_simpan.php, dan aturan geser tanggal
   di ppd_tgl_jurnal() yang sekarang menganggur (lihat blok JURNAL PREPAID).
   Berkasnya berpenjaga function_exists, jadi aman dipanggil berkali-kali. */
require_once __DIR__ . '/closing_periode_guard.php';

/* -------------------------------------------------------------------------
   PEMBANTU UMUM
   ------------------------------------------------------------------------- */

/* Selisih hari INKLUSIF - 1 Okt s/d 31 Okt = 31 hari, bukan 30. Dasar
   amortisasinya hari kalender (straight line / actual days). Pasangannya di
   layar: fungsi hari() di JavaScript tiap halaman - kalau yang satu diubah,
   yang lain harus ikut. */
function ppd_hari($a, $b)
{
    if (!$a || !$b) return 0;
    $d = (strtotime($b) - strtotime($a)) / 86400;
    return ($d < 0) ? 0 : (int)round($d) + 1;
}

/* HANYA DUA status - diputuskan pemakai 27 Nov 2026 ("status sepertinya post
   dan cancel saja"):

     Post   = registrasi hidup, dipakai menghitung amortisasi
     Cancel = dibatalkan; Bank Out-nya BEBAS dan bisa didaftarkan lagi

   Tidak ada status antara (Draft/Excluded/Partial). Alokasi wajib pas nol
   sebelum boleh disimpan, jadi tidak mungkin ada registrasi setengah jadi.
   Dulu status sempat dihitung dari tanggal (Active/Scheduled/Completed) -
   itu dibuang supaya status cuma punya SATU sumber: kolomnya sendiri. */
function ppd_status($row)
{
    return (isset($row['status']) && $row['status'] === 'Cancel') ? 'Cancel' : 'Post';
}

function ppd_chip($status)
{
    $warna = array(
        'Post'   => 'background:#eaf8f1;color:#15724a;',
        'Cancel' => 'background:#fdecec;color:#b3312c;',
    );
    $s = isset($warna[$status]) ? $warna[$status] : $warna['Post'];
    return '<span class="ftl-badge" style="' . $s . '">' . htmlspecialchars($status) . '</span>';
}

function ppd_esc($conn, $v)
{
    return mysqli_real_escape_string($conn, (string)$v);
}

/* Nama pemakai yang sedang masuk. Berkas ini SENGAJA tidak memanggil
   session_start() sendiri - yang memanggilnya header.php (untuk halaman) atau
   berkas endpoint-nya. Memanggil dua kali cuma memancing notice. */
function ppd_user()
{
    if (isset($_SESSION['username']) && trim((string)$_SESSION['username']) !== '') {
        return trim((string)$_SESSION['username']);
    }
    return isset($_SESSION['user']) ? trim((string)$_SESSION['user']) : '';
}

/* Apakah pemakai yang sedang masuk pegang satu peran.

   menurole DI-JOIN, bukan cuma useraccess: kalau perannya dihapus dari daftar
   peran, sisa baris useraccess-nya tidak boleh tetap memberi hak.

   Jawabannya DIINGAT selama satu permintaan - kolom Action di daftar
   memanggilnya dua kali per baris, dan satu query untuk seratus baris sudah
   cukup. */
function ppd_punya_hak($conn, $peran)
{
    static $ingat = array();

    $user  = ppd_user();
    $kunci = $user . '|' . $peran;
    if (isset($ingat[$kunci])) { return $ingat[$kunci]; }

    $hasil = false;
    if ($user !== '' && $peran !== '') {
        $u = ppd_esc($conn, $user);
        $p = ppd_esc($conn, $peran);
        $q = mysqli_query($conn, "SELECT 1
                                    FROM useraccess a
                                   INNER JOIN menurole m ON m.menu = a.menu
                                   WHERE a.username = '$u' AND a.menu = '$p'
                                   LIMIT 1");
        $hasil = (bool)($q && mysqli_num_rows($q));
    }

    $ingat[$kunci] = $hasil;
    return $hasil;
}

function ppd_boleh_edit($conn)   { return ppd_punya_hak($conn, PPD_HAK_EDIT); }
function ppd_boleh_cancel($conn) { return ppd_punya_hak($conn, PPD_HAK_CANCEL); }

/* Rentang amortisasi sebuah registrasi SUDAH TERSENTUH PERIODE TUTUP?

   Diminta pemakai 4 Des 2026: "edit dibatasi saja tidak bisa start - end
   amortisasi nya sudah closing ya". Jadi begitu tanggal MULAI atau tanggal
   SELESAI-nya jatuh di periode yang sudah ditutup, kedua tanggal itu tidak
   boleh digeser lagi.

   Yang diperiksa TANGGALNYA, bukan ada-tidaknya baris jurnal di periode tutup.
   Dua alasannya:
     - jawabannya tidak berubah-ubah mengikuti sudah/belum scheduler jalan,
       jadi apa yang terkunci di layar sama dengan yang ditolak server;
     - menggeser Start atau End MENGUBAH nilai harian seluruh rentangnya -
       termasuk hari yang sudah masuk buku yang ditutup - dan itu persis yang
       tidak boleh terjadi.

   Dipakai DUA tempat dgn aturan yang sama: form mematikan kedua kotak
   tanggalnya, dan prepaid_registration_simpan.php menolak kalau nilainya
   ternyata tetap berubah. Satu fungsi, jadi layar dan server tidak mungkin
   bercerita lain.

   Return array('beku' => bool, 'bulan' => array('Dec 2026', ...)). */
function ppd_rentang_beku($conn, $start, $end)
{
    $out = array('beku' => false, 'bulan' => array());
    foreach (array($start, $end) as $t) {
        $t = (string)$t;
        if ($t === '' || $t === '0000-00-00') { continue; }
        $c = closing_check($conn, $t);
        if (!empty($c['ok'])) { continue; }          // periodenya Open
        $b = date('M Y', strtotime($t));
        if (!in_array($b, $out['bulan'], true)) { $out['bulan'][] = $b; }
        $out['beku'] = true;
    }
    return $out;
}

/* Penjaga: tabelnya sudah dibuat belum. Dipakai halaman supaya kalau
   migrasinya belum dijalankan yang muncul pesan jelas, bukan layar putih. */
function ppd_tabel_ada($conn)
{
    $r = mysqli_query($conn, "SHOW TABLES LIKE 'ap_prepaid_reg_h'");
    return ($r && mysqli_num_rows($r) > 0);
}

/* -------------------------------------------------------------------------
   NOMOR REGISTRASI
   ------------------------------------------------------------------------- */

/* Nomor berikutnya: PAR/<pc>/<mmyy>/<5 angka>. Counter dibaca HANYA dari
   awalan bulan itu sendiri, jadi tidak pernah bersinggungan dgn penomoran
   lain. Polanya sama dgn brk_nomor_doc() di Bank Reconciliation. */
function ppd_nomor_baru($conn, $tanggal, $pc = 'NAG')
{
    $awalan = PPD_AWALAN . '/' . $pc . '/' . date('my', strtotime($tanggal)) . '/';
    $like   = ppd_esc($conn, $awalan) . '%';
    $q = mysqli_query($conn,
        "SELECT MAX(CAST(SUBSTRING_INDEX(no_reg, '/', -1) AS UNSIGNED)) n
           FROM ap_prepaid_reg_h
          WHERE no_reg LIKE '$like'");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    $n = ($r && $r['n']) ? ((int)$r['n'] + 1) : 1;
    return $awalan . str_pad($n, 5, '0', STR_PAD_LEFT);
}

/* -------------------------------------------------------------------------
   MASTER
   ------------------------------------------------------------------------- */

/* COA prepaid yang diurus menu ini.

   DIBACA DARI KATEGORI, bukan dari awalan nomornya - diminta pemakai 27 Nov
   2026: "where category 5 nya BIAYA DIBAYAR DIMUKA, sesuai yang ada di
   master coa takutnya nanti ada lagi coa baru". Jadi begitu akuntansi
   menambah COA baru di kategori itu, menu ini langsung ikut tanpa perlu
   menyentuh kode.

   DUA JALAN sekaligus, dan itu disengaja:
     (a) join ke master_coa_ctg5 lewat id_ctg5 - ini yang paling benar;
     (b) nama kategori yang tersalin di mastercoa_v2.ind_categori5.
   Salinan nama di (b) PERNAH MELENCENG - contohnya COA 1.53.01 ber-id_ctg5
   &#39;1.53&#39; tapi namanya tertulis &quot;PAJAK DIBAYAR DIMUKA&quot;, dan
   id 1.53 tidak punya baris di master kategorinya. Karena itu (a) tidak
   boleh dipakai sendirian kalau master kategorinya belum lengkap, dan (b)
   tidak boleh dipakai sendirian karena bisa basi. Yang terjaring: 1.51.01,
   1.51.02, 1.51.99 - prepaid PAJAK (1.52.xx) TIDAK ikut, punya menu sendiri.

   PERIKSA KALAU ADA YANG ANEH MUNCUL DI DROPDOWN: berarti salah satu dari
   kedua sumber itu yang perlu dibetulkan di master, bukan kodenya. */
function ppd_coa_prepaid($conn)
{
    $out = array();
    $q = mysqli_query($conn,
        "SELECT c.no_coa, c.nama_coa
           FROM mastercoa_v2 c
           LEFT JOIN master_coa_ctg5 g ON g.id_ctg5 = c.id_ctg5
          WHERE g.ind_name = '" . ppd_esc($conn, PPD_KATEGORI5) . "'
             OR c.ind_categori5 = '" . ppd_esc($conn, PPD_KATEGORI5) . "'
          GROUP BY c.no_coa, c.nama_coa
          ORDER BY c.no_coa");
    while ($q && $r = mysqli_fetch_assoc($q)) { $out[$r['no_coa']] = $r['nama_coa']; }
    return $out;
}

/* Daftar COA prepaid siap pakai di dalam SQL: "'1.51.01','1.51.02',...".
   Dibaca sekali per permintaan halaman (disimpan di variabel statis) - tiap
   query pemanggilnya tidak perlu membaca master lagi.

   Kalau master kategorinya kosong sama sekali, dikembalikan "''" - artinya
   TIDAK ADA yang cocok. Itu disengaja: lebih baik daftarnya kosong dan
   kelihatan, daripada diam-diam menarik seluruh COA. */
function ppd_coa_in($conn)
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $kode = array_keys(ppd_coa_prepaid($conn));
    if (!$kode) { $cache = "''"; return $cache; }
    $aman = array();
    foreach ($kode as $k) { $aman[] = "'" . ppd_esc($conn, $k) . "'"; }
    $cache = implode(',', $aman);
    return $cache;
}

/* Penjaga status Bank Out: dokumennya harus sudah Post atau Approved -
   diminta pemakai 27 Nov 2026 ("minimal harus post atau approve statusnya").
   Draft dan Cancel tidak boleh didaftarkan.

   Dipasang sbg EXISTS, bukan JOIN, supaya baris jurnalnya tidak berlipat
   kalau suatu saat satu nomor Bank Out punya lebih dari satu baris kepala.

   Catatan: &#39;Post&#39; baru ada sejak 10 Nov 2026 (lihat bank_post_rule.php);
   dokumen lama semuanya &#39;Approved&#39;. Ejaan &#39;Approve&#39; ikut
   diterima untuk jaga-jaga. */
function ppd_syarat_bankout($alias = 'j')
{
    return " AND EXISTS (SELECT 1 FROM b_bankout_h bo
                          WHERE bo.no_bankout = $alias.no_journal
                            AND bo.status IN ('Post','Approved','Approve')) ";
}

/* COA beban yang WAJIB cost center, lengkap dgn grupnya.

   Aturannya TIDAK dikarang di sini - disalin dari get_coa_wajib_cc.php yang
   sudah jalan: salah satu dari empat tanda support_gen_adm / support_prod /
   prod / support_sell bernilai 'Y'. Keempat tanda itu sekaligus menentukan
   cost center mana yang sah (lihat ppd_cost_center + cc.php). */
function ppd_coa_beban($conn)
{
    $out = array();
    $q = mysqli_query($conn,
        "SELECT no_coa, nama_coa, support_gen_adm, support_prod, prod, support_sell
           FROM mastercoa_v2
          WHERE support_gen_adm='Y' OR support_prod='Y' OR prod='Y' OR support_sell='Y'
          ORDER BY no_coa");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $grup = array();
        if ($r['support_gen_adm'] === 'Y') $grup[] = 'SUPPORTING GENERAL & ADMINISTRATION';
        if ($r['support_prod']    === 'Y') $grup[] = 'SUPPORTING PRODUCTION';
        if ($r['prod']            === 'Y') $grup[] = 'PRODUCTION';
        if ($r['support_sell']    === 'Y') $grup[] = 'SUPPORTING SELLING';
        $out[] = array('coa' => $r['no_coa'], 'nama' => $r['nama_coa'], 'grup' => $grup);
    }
    return $out;
}

/* Cost center yang masih hidup, lengkap dgn grup & profit center-nya.

   AWAS: cost center bernomor ANGKA (10400 SEWING, 30302 GENERAL AFFAIR)
   semuanya sudah Deactive - yang hidup kode DEPxxSUBxxx. Karena itu daftarnya
   selalu dibaca dari master dgn saringan status='Active', jangan pernah
   ditanam di kode. */
function ppd_cost_center($conn)
{
    $out = array();
    $q = mysqli_query($conn,
        "SELECT no_cc, cc_name, group2, id_pc
           FROM b_master_cc
          WHERE status='Active' AND group2 IS NOT NULL AND group2 <> ''
          ORDER BY no_cc");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $out[] = array('cc' => $r['no_cc'], 'nama' => $r['cc_name'],
                       'grup' => $r['group2'], 'pc' => $r['id_pc']);
    }
    return $out;
}

/* Rekening bank yang aktif. Bentuk labelnya SENGAJA disamakan dgn menu Bank
   Report ("008-997-1979 (BANK CENTRAL ASIA)") - diminta pemakai 27 Nov 2026,
   dan query-nya pun disalin dari sana supaya kalau master banknya berubah
   dua menu itu ikut berubah bersamaan. */
function ppd_akun_bank($conn)
{
    $out = array();
    $q = mysqli_query($conn,
        "SELECT bank_account, CONCAT(bank_account, ' (', UPPER(bank_name), ')') label
           FROM b_masterbank
          WHERE status = 'Active'
          ORDER BY bank_account");
    while ($q && $r = mysqli_fetch_assoc($q)) { $out[$r['bank_account']] = $r['label']; }
    return $out;
}

/* MATA UANG & KURS: DIBACA DARI BARIS JURNAL COA PREPAID-NYA, BUKAN DARI
   KEPALA DOKUMEN DI b_bankout_h. Jangan dipindah.

   Dokumen USD yang benar menulis SELURUH barisnya dalam mata uang aslinya -
   sisi bank maupun sisi lawannya - jadi baris prepaid sebuah dokumen USD
   memang sudah berisi curr USD, rate kursnya, dan debit dalam USD.

   Sempat dipindah ke b_bankout_h 3 Des 2026 karena ada dokumen USD yang
   tampil sbg IDR di Sub Ledger, lalu DIBATALKAN pemakai di hari yang sama:
   "sudah betul, saya salah di bank out nya itu" - dokumen itu yang salah
   diisi, bukan menunya. Jadi kalau gejala yang sama muncul lagi, yang
   diperiksa dulu BANK OUT-NYA: baris non-bank yang ber-curr IDR @ rate 1 di
   dokumen valas itu tanda dokumennya keliru.

   Dua hal yang ikut dibatalkan dan sengaja tidak ditinggal sbg "siapa tahu
   berguna": helper ppd_kurs_sql() dan ppd_ocy(). Fungsi yang tidak dipanggil
   siapa pun cuma mengundang orang memakainya lagi tanpa tahu ceritanya. */

/* Penyaring rekening untuk nomor dokumen Bank Out.

   Nomornya berbentuk BK/<kode bank>/<pc>/<mmyy>/<urut>, dan kode banknya
   (mis. BCA1979) berakhiran EMPAT ANGKA TERAKHIR nomor rekening - itu
   jembatan satu-satunya antara b_masterbank dan nomor dokumennya, karena
   kode itu tidak disimpan di master.

   Dicocokkan ke SEGMEN KEDUA saja, bukan ke seluruh nomor. Kalau dicocokkan
   ke seluruh nomor dgn LIKE '%1979%', dokumen bank lain yang nomor urutnya
   kebetulan 01979 ikut terjaring. */
function ppd_filter_bank($conn, $akun, $kolom)
{
    if (!$akun) return '';
    $k4 = ppd_esc($conn, substr($akun, -4));
    return " AND SUBSTRING_INDEX(SUBSTRING_INDEX($kolom, '/', 2), '/', -1) LIKE '%$k4'";
}

/* -------------------------------------------------------------------------
   CALON REGISTRASI
   ------------------------------------------------------------------------- */

/* CATATAN: fungsi ppd_calon() DIHAPUS 27 Nov 2026. Query pemilihan Bank
   Out sekarang ditulis langsung di tempat dropdown-nya di
   prepaid_registration_form.php ("QUERY BANK OUT"), mengikuti cara menu lain
   seperti bankreport.php - diminta pemakai.

   Yang TETAP di sini cuma potongan syaratnya (ppd_coa_in, ppd_syarat_bankout)
   karena dipakai bersama papan ringkasan di menu List. Kalau potongan itu
   ikut disalin ke halaman, definisi "transaksi Bank Out prepaid" jadi ada
   dua tempat dan penjumlahan kartunya bisa diam-diam tidak cocok. */

/* Baris jurnal Bank Out yang membentuk satu calon - dipakai menunjukkan
   Total Amount itu jumlahnya dari mana. */
function ppd_asal($conn, $doc, $coa)
{
    $d = ppd_esc($conn, $doc);
    $c = ppd_esc($conn, $coa);
    $out = array();
    $q = mysqli_query($conn,
        "SELECT keterangan ket, debit amt, debit_idr amt_idr
           FROM tbl_list_journal
          WHERE no_journal = '$d' AND no_coa = '$c'
            AND debit_idr > 0 AND status <> 'Cancel'
          ORDER BY debit_idr DESC");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $out[] = array('ket' => $r['ket'], 'amt' => (float)$r['amt'],
                       'amt_idr' => (float)$r['amt_idr']);
    }
    return $out;
}

/* -------------------------------------------------------------------------
   SALDO AWAL (OPENING BALANCE)

   Bank Out yang dibayar SEBELUM cut-off dan masih bersisa di buku besar.
   Dokumen seperti itu tidak bisa lewat form Create - yang ditawarkan di sana
   hanya dokumen mulai tanggal cut-off, dan nilainya pun dibaca penuh dari
   jurnal, padahal yang boleh didaftarkan cuma SISA-nya.

   SALDO AWAL BUKAN BENTUK DATA TERSENDIRI. Ia registrasi biasa, ditulis
   langsung ke ap_prepaid_reg_h / ap_prepaid_reg_d lewat SQL
   (db_inject_LIVE_20261203_prepaid_saldo_awal.sql), bukan lewat layar.
   Pembedanya satu kolom: sumber = 'SALDO AWAL'.

   KEPUTUSAN PEMAKAI 3 Des 2026, dua langkah di hari yang sama. Mula-mula
   saldo awal punya tabel sendiri dan ditawarkan di form Create untuk
   didaftarkan; lalu "saldo awal tanpa regis lagi" sementara amortisasinya
   tetap dibuat sistem. Begitu dua syarat itu digabung, isinya jadi sama
   persis dengan registrasi - dokumen, COA, nilai, rentang, pembagian cost
   center - jadi tabel keduanya dibuang.

   HASILNYA: seluruh mesin yang sudah ada langsung bekerja untuknya tanpa satu
   baris kode pun ditambah - jurnal amortisasi harian, Amortization Schedule,
   Sub Ledger, Edit, Cancel. Yang tersisa di bawah ini cuma dua fungsi untuk
   KARTU di menu List; sisanya memang tidak perlu ada.
   ------------------------------------------------------------------------- */

/* Penjaga: kolom penandanya sudah ada belum (migrasi 3 Des 2026).

   Kalau belum, seluruh bagian saldo awal diam: kartunya tidak muncul dan
   seluruh registrasi dihitung sbg Bank Out - dan itu memang benar, karena
   tanpa kolom itu belum ada satu pun saldo awal yang bisa di-inject. Jadi
   kode ini aman dipasang lebih dulu daripada migrasinya. */
function ppd_sa_siap($conn)
{
    static $siap = null;
    if ($siap !== null) return $siap;

    $q = mysqli_query($conn, "SHOW COLUMNS FROM ap_prepaid_reg_h LIKE 'sumber'");
    $siap = ($q && mysqli_num_rows($q) > 0);
    return $siap;
}

/* Daftar registrasi saldo awal yang hidup. Dipakai kartu di menu List dan
   modal di balik kartunya.

   $f boleh memuat 'coa'. TIDAK ada saringan tanggal - lihat ppd_sa_ringkas(). */
function ppd_sa_daftar($conn, $f = array())
{
    $out = array();
    if (!ppd_sa_siap($conn)) { return $out; }

    $w = "status = 'Post' AND sumber = 'SALDO AWAL'";
    if (!empty($f['coa'])) { $w .= " AND no_coa = '" . ppd_esc($conn, $f['coa']) . "'"; }

    $q = mysqli_query($conn,
        "SELECT no_reg, reg_date, no_bankout, bankout_date, no_coa,
                COALESCE(reff_doc, '') reff_doc, COALESCE(profit_center, '') profit_center,
                curr, rate, amount, amount_idr, start_date, end_date, days,
                COALESCE(keterangan, '') keterangan
           FROM ap_prepaid_reg_h
          WHERE $w
          ORDER BY no_coa, bankout_date, no_reg");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $r['rate']       = (float)$r['rate'];
        $r['amount']     = (float)$r['amount'];
        $r['amount_idr'] = (float)$r['amount_idr'];
        $r['days']       = (int)$r['days'];
        $out[] = $r;
    }
    return $out;
}

/* Angka kartu Opening Balance: berapa dokumen dan berapa nilainya.

   TIDAK IKUT SARINGAN TANGGAL, dan itu disengaja. Saldo awal adalah POSISI
   yang dibawa dari periode lalu, bukan arus di dalam sebuah rentang - kalau
   ikut disaring ia selalu kosong di tampilan bawaan (bulan berjalan), karena
   tanggal registrasinya sekali seumur hidup dan tanggal dokumennya jauh lebih
   tua lagi. Yang berpindah mengikuti tanggal tetap kartu Registered. */
function ppd_sa_ringkas($conn)
{
    $out = array('n' => 0, 'nilai' => 0.0);

    foreach (ppd_sa_daftar($conn) as $r) {
        $out['n']++;
        $out['nilai'] += $r['amount_idr'];
    }
    $out['nilai'] = round($out['nilai'], 2);
    return $out;
}


/* -------------------------------------------------------------------------
   REGISTRASI YANG SUDAH ADA
   ------------------------------------------------------------------------- */

/* Daftar untuk menu List. $f = array('coa','status','bank','dari','sampai').

   Yang Cancel IKUT TAMPIL - orang perlu melihat apa yang dibatalkan, dan
   saringan Status yang memisahkannya. Jangan disembunyikan di sini. */
function ppd_daftar($conn, $f = array())
{
    $w = array('1=1');

    if (!empty($f['status'])) { $w[] = "h.status = '" . ppd_esc($conn, $f['status']) . "'"; }
    if (!empty($f['coa']))  { $w[] = "h.no_coa = '" . ppd_esc($conn, $f['coa']) . "'"; }
    /* Date From/To dicocokkan ke TANGGAL REGISTRASI (diminta pemakai 2 Des
       2026). Dulu tanggal Bank Out, dan itu membuat pekerjaan sendiri hilang
       dari pandangan: Bank Out 30 Nov yang diregistrasi 2 Des tidak muncul di
       tampilan bawaan bulan Desember - padahal baru saja dibuat. Sekarang
       baris yang SUDAH diregistrasi ikut bulan registrasinya, sedangkan yang
       BELUM tetap ikut tanggal Bank Out-nya (lihat ppd_ringkasan). Papan
       ringkasan memakai aturan yang sama persis, jadi tabel dan kartunya
       tetap bercerita hal yang sama. */
    if (!empty($f['dari']))   { $w[] = "h.reg_date >= '" . ppd_esc($conn, $f['dari']) . "'"; }
    if (!empty($f['sampai'])) { $w[] = "h.reg_date <= '" . ppd_esc($conn, $f['sampai']) . "'"; }
    /* Saringan rekening memakai jembatan yang sama dgn papan ringkasan
       (lihat ppd_filter_bank) - supaya tabel dan kartunya tidak pernah
       memakai aturan berbeda. */
    if (!empty($f['bank'])) {
        $w[] = ltrim(ppd_filter_bank($conn, $f['bank'], 'h.no_bankout'), ' AND');
    }

    $sql = "SELECT h.* FROM ap_prepaid_reg_h h
             WHERE " . implode(' AND ', $w) . "
             ORDER BY h.reg_date DESC, h.no_reg DESC";

    $out = array();
    $q = mysqli_query($conn, $sql);
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $r['rincian'] = ppd_rincian($conn, $r['no_reg']);
        $out[] = $r;
    }
    return $out;
}

/* -------------------------------------------------------------------------
   ANGKA UNTUK PAPAN RINGKASAN

   Tiga angka yang saling mengunci:

       Bank Out transactions = Registered + Waiting Registration

   Ketiganya IKUT saringan Date From - Date To di atas layar (diminta pemakai
   27 Nov 2026: "itu aktual tanggal filter date from-to ya").

   Tanggal yang dipakai adalah TANGGAL BANK OUT, bukan tanggal registrasi.
   Itu bukan pilihan sembarangan: cuma tanggal Bank Out yang dimiliki
   ketiganya - calon registrasi belum punya tanggal registrasi sama sekali.
   Kalau yang dipakai tanggal registrasi, Waiting tidak akan pernah bisa
   dihitung dan penjumlahannya tidak akan pernah cocok.

   Batas bawahnya diambil yang PALING AKHIR antara tanggal filter dan
   cut-off - lihat ppd_dari_efektif(). Tanpa itu, rentang sebelum cut-off
   menghasilkan Bank Out = sekian tapi Registered + Waiting = 0, dan
   angkanya kelihatan seperti salah hitung padahal memang di luar lingkup.

   Registrasi yang Cancel TIDAK dihitung sbg Registered, dan Bank Out-nya
   kembali masuk hitungan Waiting - memang itu maksud Cancel.
   ------------------------------------------------------------------------- */

/* Batas bawah yang benar-benar dipakai: mana yang lebih akhir antara tanggal
   filter dan cut-off. Dipakai SEMUA hitungan papan ringkasan supaya tidak
   ada yang memakai batas berbeda. */
function ppd_dari_efektif($dari)
{
    if (!$dari) return PPD_CUT_OFF;
    return ($dari > PPD_CUT_OFF) ? $dari : PPD_CUT_OFF;
}

/* Seluruh transaksi Bank Out yang mendebit COA prepaid, dihitung per
   (Bank Out x COA prepaid) - satuan yang sama dgn registrasinya. */
/* Potongan WHERE transaksi Bank Out prepaid - ditulis SEKALI di sini.

   Dipakai bersama oleh angka kartunya (ppd_jumlah_bankout) dan oleh daftar
   isi modal yang muncul waktu kartunya diklik (ppd_rincian_kartu). Kalau
   dua tempat itu menulis syaratnya sendiri-sendiri, angka di kartu dan
   jumlah baris di modalnya bisa diam-diam berbeda - dan orang akan percaya
   yang mana pun yang dilihat duluan.

   Syaratnya juga SAMA PERSIS dgn query dropdown di form Create; kalau
   berbeda sedikit saja, "Bank Out = Registered + Waiting" tidak cocok. */
function ppd_where_bankout($conn, $dari, $sampai, $akun)
{
    $w = "j.tgl_journal >= '" . ppd_esc($conn, ppd_dari_efektif($dari)) . "'";
    if ($sampai) { $w .= " AND j.tgl_journal <= '" . ppd_esc($conn, $sampai) . "'"; }
    $w .= ppd_filter_bank($conn, $akun, 'j.no_journal');
    $w .= ppd_syarat_bankout('j');
    return $w;
}

/* Potongan WHERE registrasi hidup. Tanggalnya TANGGAL REGISTRASI - lihat
   penjelasan panjangnya di ppd_ringkasan(). */
function ppd_where_registrasi($conn, $dari, $sampai, $akun)
{
    $w = "reg_date >= '" . ppd_esc($conn, ppd_dari_efektif($dari)) . "'";
    if ($sampai) { $w .= " AND reg_date <= '" . ppd_esc($conn, $sampai) . "'"; }
    $w .= ppd_filter_bank($conn, $akun, 'no_bankout');
    return $w;
}

/* "Bank Out ini BELUM punya registrasi yang hidup."

   Satuannya (Bank Out x COA prepaid), sama dgn satuan hitungan di mana-mana:
   satu dokumen yang mendebit dua COA prepaid berbeda adalah dua transaksi.
   Registrasi ber-status Cancel tidak dianggap - memang itu maksud Cancel. */
function ppd_belum_regis($alias = 'j')
{
    return " AND NOT EXISTS (SELECT 1 FROM ap_prepaid_reg_h r
                              WHERE r.no_bankout = $alias.no_journal
                                AND r.no_coa     = $alias.no_coa
                                AND r.status    <> 'Cancel')";
}

/* Bank Out prepaid dalam rentang yang BELUM diregistrasi - kartu Waiting.

   Dihitung sendiri, bukan sbg sisa pengurangan, karena sejak 2 Des 2026 kedua
   sisinya memakai tanggal yang berbeda (lihat ppd_ringkasan). */
function ppd_jumlah_menunggu($conn, $dari = null, $sampai = null, $akun = '')
{
    $w = ppd_where_bankout($conn, $dari, $sampai, $akun) . ppd_belum_regis('j');

    $q = mysqli_query($conn,
        "SELECT COUNT(*) n, COALESCE(SUM(nilai), 0) nilai FROM (
            SELECT SUM(j.debit_idr) nilai
              FROM tbl_list_journal j
             WHERE j.no_coa IN (" . ppd_coa_in($conn) . ")
               AND j.no_journal LIKE 'BK/%'
               AND j.debit_idr > 0 AND j.status <> 'Cancel'
               AND $w
             GROUP BY j.no_journal, j.no_coa) a");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    return array('n' => $r ? (int)$r['n'] : 0, 'nilai' => $r ? (float)$r['nilai'] : 0);
}

/* Registrasi yang hidup (Post), disaring lewat TANGGAL REGISTRASI-nya.

   HANYA yang sumbernya Bank Out - registrasi saldo awal punya kartunya
   sendiri. Kalau keduanya dicampur di sini, penjumlahan "Bank Out =
   Registered + Waiting" langsung tidak cocok lagi begitu ada satu saldo awal
   yang didaftarkan: nilainya ikut di Registered padahal tidak pernah ikut di
   Bank Out. Lihat juga ppd_sa_ringkas(). */
function ppd_jumlah_registrasi($conn, $dari = null, $sampai = null, $akun = '')
{
    $w = ppd_where_registrasi($conn, $dari, $sampai, $akun);
    if (ppd_sa_siap($conn)) { $w .= " AND sumber = 'BANKOUT'"; }

    $q = mysqli_query($conn,
        "SELECT COUNT(*) n, COALESCE(SUM(amount_idr), 0) nilai
           FROM ap_prepaid_reg_h
          WHERE status = 'Post' AND $w");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    return array('n' => $r ? (int)$r['n'] : 0, 'nilai' => $r ? (float)$r['nilai'] : 0);
}

/* -------------------------------------------------------------------------
   ISI MODAL KARTU

   Diminta pemakai 30 Nov 2026: ketiga kartu ringkasan bisa diklik, dan yang
   muncul daftar nomor Bank Out-nya.

   Dikembalikan TIGA daftar sekaligus dalam satu panggilan, memakai potongan
   WHERE yang sama dgn angka kartunya:

     bo   - seluruh transaksi Bank Out prepaid, satuannya (Bank Out x COA)
     reg  - registrasi yang hidup, sumbernya ap_prepaid_reg_h
     wait - baris 'bo' yang belum punya registrasi hidup

   'wait' dihitung sbg SISA dari daftar 'bo', persis seperti angka kartunya
   dihitung sbg sisa - bukan query ketiga. Jadi apa yang terbaca di kartu dan
   apa yang terbaca di modalnya berasal dari bahan yang sama.
   ------------------------------------------------------------------------- */
/* -------------------------------------------------------------------------
   TIGA ANGKA PAPAN RINGKASAN - SATU TEMPAT

       Bank Out transactions = Registered + Waiting Registration

   ATURAN TANGGALNYA (diminta pemakai 2 Des 2026):

       sudah diregistrasi  ->  ikut TANGGAL REGISTRASI
       belum diregistrasi  ->  ikut TANGGAL BANK OUT

   Sebelumnya ketiganya memakai tanggal Bank Out. Itu membuat pekerjaan orang
   hilang dari pandangannya sendiri: Bank Out 30 Nov yang diregistrasi 2 Des
   tidak muncul sama sekali di tampilan bawaan bulan Desember - padahal baru
   saja dibuat - dan di November pun ia bukan lagi "Waiting". Dgn aturan baru,
   begitu sesuatu diregistrasi ia PINDAH ke bulan registrasinya; selama belum,
   ia tetap tercatat sbg tunggakan di bulan Bank Out-nya. Tidak ada yang bisa
   jatuh di antara keduanya.

   Bank Out transactions sekarang dihitung sbg PENJUMLAHAN, bukan dikurangi:
   kedua sisinya memakai tanggal yang berbeda, jadi "semua Bank Out dalam
   rentang" bukan lagi induk dari keduanya. Dgn dijumlahkan, ketiga angkanya
   pasti cocok dan tidak mungkin negatif.
   ------------------------------------------------------------------------- */
function ppd_ringkasan($conn, $dari = null, $sampai = null, $akun = '')
{
    $reg  = ppd_jumlah_registrasi($conn, $dari, $sampai, $akun);
    $wait = ppd_jumlah_menunggu($conn, $dari, $sampai, $akun);

    return array(
        'reg'  => $reg,
        'wait' => $wait,
        'bo'   => array('n'     => $reg['n'] + $wait['n'],
                        'nilai' => $reg['nilai'] + $wait['nilai']),
        /* Kartu keempat. Berdiri sendiri - bukan bagian dari penjumlahan
           Bank Out di atas, dan tidak ikut saringan tanggal. */
        'sa'   => ppd_sa_ringkas($conn),
    );
}

function ppd_rincian_kartu($conn, $dari = null, $sampai = null, $akun = '')
{
    $out = array('bo' => array(), 'reg' => array(), 'wait' => array(),
                 'sa' => ppd_sa_daftar($conn));

    /* 1. Registrasi hidup dulu - sekalian jadi penanda baris Bank Out mana
          yang sudah terpakai. Kuncinya (Bank Out x COA prepaid), sama dgn
          satuan hitungannya. */
    $punya = array();
    $w = ppd_where_registrasi($conn, $dari, $sampai, $akun);
    /* Sumbernya disaring sama dgn angka kartunya (ppd_jumlah_registrasi) -
       kalau tidak, isi modal Registered lebih panjang daripada angka di
       kartunya dan orang tidak tahu mana yang benar. */
    if (ppd_sa_siap($conn)) { $w .= " AND sumber = 'BANKOUT'"; }
    $q = mysqli_query($conn,
        "SELECT no_reg, reg_date, no_bankout, bankout_date, no_coa, reff_doc,
                amount_idr, start_date, end_date, days, keterangan, create_by
           FROM ap_prepaid_reg_h
          WHERE status = 'Post' AND $w
          ORDER BY reg_date, no_reg");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $out['reg'][] = $r;
        $punya[$r['no_bankout'] . '|' . $r['no_coa']] = $r['no_reg'];
    }

    /* 2. Transaksi Bank Out yang masuk lingkup periode ini.

          LINGKUPNYA DUA BAGIAN, mengikuti aturan tanggal di ppd_ringkasan():
            a. Bank Out bertanggal dalam rentang yang BELUM diregistrasi
               (inilah daftar Waiting), dan
            b. Bank Out milik registrasi langkah 1 - berapa pun tanggal Bank
               Out-nya, karena yang menentukan sekarang tanggal registrasinya.
          Tanpa bagian (b), kartu Bank Out Transactions tidak akan pernah
          cocok lagi dgn Registered + Waiting.

          GROUP BY (no_journal, no_coa) - bukan per baris jurnal: satu
          dokumen yang punya dua baris ber-COA prepaid sama dihitung SATU
          transaksi, sama seperti di dropdown form Create.

          Keterangan & PV-nya digabung pakai GROUP_CONCAT DISTINCT, bukan
          MAX(): MAX() memilih berdasarkan abjad, dan orang akan mengira itu
          satu-satunya keterangan yang ada. */
    $tgl = "j.tgl_journal >= '" . ppd_esc($conn, ppd_dari_efektif($dari)) . "'";
    if ($sampai) { $tgl .= " AND j.tgl_journal <= '" . ppd_esc($conn, $sampai) . "'"; }

    $pasangan = array();
    foreach (array_keys($punya) as $k) {
        list($bo, $coa) = explode('|', $k, 2);
        $pasangan[] = "('" . ppd_esc($conn, $bo) . "','" . ppd_esc($conn, $coa) . "')";
    }

    $lingkup = "(($tgl" . ppd_belum_regis('j') . ")";
    if (count($pasangan)) {
        $lingkup .= " OR (j.no_journal, j.no_coa) IN (" . implode(',', $pasangan) . ")";
    }
    $lingkup .= ")";

    $w = $lingkup . ppd_filter_bank($conn, $akun, 'j.no_journal') . ppd_syarat_bankout('j');
    $q = mysqli_query($conn,
        "SELECT j.no_journal, j.no_coa, MIN(j.tgl_journal) tgl,
                SUM(j.debit_idr) nilai, COUNT(*) baris,
                GROUP_CONCAT(DISTINCT j.reff_doc SEPARATOR ', ') reff,
                GROUP_CONCAT(DISTINCT j.keterangan SEPARATOR ' | ') ket
           FROM tbl_list_journal j
          WHERE j.no_coa IN (" . ppd_coa_in($conn) . ")
            AND j.no_journal LIKE 'BK/%'
            AND j.debit_idr > 0 AND j.status <> 'Cancel'
            AND $w
          GROUP BY j.no_journal, j.no_coa
          ORDER BY MIN(j.tgl_journal), j.no_journal");
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $k = $r['no_journal'] . '|' . $r['no_coa'];
        $r['no_reg'] = isset($punya[$k]) ? $punya[$k] : '';
        $out['bo'][] = $r;
        if ($r['no_reg'] === '') { $out['wait'][] = $r; }
    }

    return $out;
}

/* Ringkasan jurnal beberapa registrasi sekaligus - SATU query untuk seluruh
   isi tabel, bukan satu query per baris.

   Dicocokkan ke no_journal, karena jurnal milik sebuah registrasi memang
   bernomor sama dengannya.

   Sejak 3 Des 2026 artinya BERUBAH, walau query-nya tidak. Registrasi sudah
   tidak membuat jurnal, jadi yang terjaring di sini cuma dua: jurnal lama
   buatan aturan 27 Nov yang belum tersentuh, dan nanti jurnal amortisasi
   harian. Buat registrasi baru hasilnya kosong, dan modal View memang
   menulis "not generated yet" - bukan tanda ada yang gagal. */
function ppd_jurnal_ringkas($conn, $no_regs)
{
    $out = array();
    if (!is_array($no_regs) || !count($no_regs)) { return $out; }

    $aman = array();
    foreach ($no_regs as $n) { $aman[] = "'" . ppd_esc($conn, $n) . "'"; }
    $in = implode(',', $aman);

    /* DUA BENTUK NOMOR DIBACA SEKALIGUS, karena cara mengenali pemilik sebuah
       baris sudah dua kali berubah dan jurnal lama tidak dibongkar:

         PE/<pc>/<mmyy>/<urut>   (sejak 4 Des 2026) satu dokumen dipakai
             BERSAMA beberapa registrasi, jadi pemiliknya dibaca dari
             KETERANGANNYA, yang berbentuk "AMORTISASI <no_reg> <deskripsi>" -
             nomor registrasi selalu kata KEDUA (ppd_amo_ket di
             prepaid_amo_functions.php). Posisinya dihitung dari panjang
             PPD_AMO_KET_AWAL, bukan ditulis mati, jadi kalau kata pembukanya
             suatu saat diubah query ini ikut sendiri.
         PAR/...-0001 atau PAR/... persis   (27 Nov & 3 Des 2026) pemiliknya
             ada di nomor jurnalnya sendiri, akhiran harian dipotong dgn
             SUBSTRING_INDEX(no_journal, '-', 1).

       Kalau yang lama ikut dibaca, modal View sebuah registrasi lama tetap
       menunjukkan jurnalnya; kalau tidak, kotaknya menulis "not generated yet"
       padahal jurnalnya ada di buku besar.

       SARINGAN AWALAN DULU (LIKE 'PE/%' / 'PAR/%') dan itu bukan hiasan:
       penunjuk itu memakai indeks no_journal, jadi pemotongan keterangan &
       nomor cuma menyentuh baris prepaid - bukan seluruh 600 ribu lebih baris
       jurnal. */
    /* Kata pembuka dibuang dulu, baru kata pertama sisanya diambil - itu nomor
       registrasinya. +2 = lewati kata pembukanya DAN spasi sesudahnya
       (SUBSTRING di MySQL mulai dari 1, bukan 0). */
    $lewati   = strlen(PPD_AMO_KET_AWAL) + 2;
    $dari_ket = "SUBSTRING_INDEX(SUBSTRING(keterangan, $lewati), ' ', 1)";
    $dari_no  = "SUBSTRING_INDEX(no_journal, '-', 1)";
    $ket_awal = ppd_esc($conn, PPD_AMO_KET_AWAL) . ' %';

    $q = mysqli_query($conn,
        "SELECT reg no_reg,
                MIN(tgl_journal) tgl, MAX(tgl_journal) tgl_akhir,
                COUNT(DISTINCT no_journal) dok, COUNT(*) baris,
                SUM(debit_idr) debit, SUM(credit_idr) credit,
                MAX(type_journal) jenis
           FROM (
                 SELECT $dari_ket reg, no_journal, tgl_journal,
                        debit_idr, credit_idr, type_journal
                   FROM tbl_list_journal
                  WHERE no_journal LIKE '" . PPD_AMO_AWALAN . "/%'
                    AND status <> 'Cancel'
                    AND keterangan LIKE '$ket_awal'
                    AND $dari_ket IN ($in)
                 UNION ALL
                 SELECT $dari_no reg, no_journal, tgl_journal,
                        debit_idr, credit_idr, type_journal
                   FROM tbl_list_journal
                  WHERE no_journal LIKE '" . PPD_AWALAN . "/%'
                    AND status <> 'Cancel'
                    AND $dari_no IN ($in)
                ) x
          GROUP BY reg");
    while ($q && $r = mysqli_fetch_assoc($q)) { $out[$r['no_reg']] = $r; }
    return $out;
}

function ppd_satu($conn, $no_reg)
{
    $n = ppd_esc($conn, $no_reg);
    $q = mysqli_query($conn, "SELECT * FROM ap_prepaid_reg_h WHERE no_reg = '$n' LIMIT 1");
    $r = $q ? mysqli_fetch_assoc($q) : null;
    if (!$r) return null;
    $r['rincian'] = ppd_rincian($conn, $no_reg);
    return $r;
}

/* -------------------------------------------------------------------------
   PEMERIKSAAN RINCIAN BEBAN

   Ditaruh di pustaka, BUKAN di dalam berkas penyimpanan, karena dua alasan:
     1. inilah bagian yang paling mudah salah, jadi harus bisa diuji sendiri
        terhadap salinan basis data tanpa web server & tanpa sesi;
     2. kalau suatu saat ada jalan masuk kedua (unggah massal, misalnya),
        penjaganya tinggal dipanggil, tidak disalin.

   Mengembalikan array('ok'=>bool, 'pesan'=>string, 'rows'=>array bersih).
   Nilai rupiah tiap baris dihitung ULANG di sini - yang datang dari layar
   cuma cara menulisnya (Percentage/Amount + angkanya).
   ------------------------------------------------------------------------- */
function ppd_periksa_rincian($conn, $amt_idr, $pc, $rows)
{
    if (!is_array($rows) || !count($rows)) {
        return array('ok' => false, 'pesan' => 'At least one expense allocation row is required.');
    }

    /* Master dibaca sekali, dipakai memeriksa semua baris. */
    $beban = array();
    foreach (ppd_coa_beban($conn) as $e) { $beban[$e['coa']] = $e['grup']; }
    $ccs = array();
    foreach (ppd_cost_center($conn) as $x) { $ccs[$x['cc']] = $x; }

    $bersih = array();
    $total  = 0.0;

    foreach ($rows as $i => $r) {
        $ke   = $i + 1;
        $exp  = isset($r['exp']) ? trim($r['exp']) : '';
        $cc   = isset($r['cc']) ? trim($r['cc']) : '';
        $mode = (isset($r['mode']) && $r['mode'] === 'Amount') ? 'Amount' : 'Percentage';
        $v    = isset($r['v']) ? (float)$r['v'] : 0;
        $note = isset($r['note']) ? trim($r['note']) : '';

        if ($exp === '' || !isset($beban[$exp])) {
            return array('ok' => false, 'pesan' => "Row $ke: expense COA is empty or does not require a cost center.");
        }
        if ($cc === '' || !isset($ccs[$cc])) {
            return array('ok' => false, 'pesan' => "Row $ke: cost center is empty or no longer active.");
        }
        /* Cost center harus sah untuk GRUP COA-nya dan profit center Bank
           Out-nya. Aturan yang sama dengan cc.php - diulang di sini karena
           layar bisa dilewati. */
        if (!in_array($ccs[$cc]['grup'], $beban[$exp], true)) {
            return array('ok' => false, 'pesan' => "Row $ke: cost center <b>$cc</b> is not valid for COA <b>$exp</b>.");
        }
        if ($pc !== '' && $ccs[$cc]['pc'] !== $pc) {
            return array('ok' => false, 'pesan' => "Row $ke: cost center <b>$cc</b> belongs to another profit center.");
        }
        /* Description OPSIONAL - pemakai minta 27 Nov 2026. Boleh kosong,
           disimpan apa adanya. */
        if ($v <= 0) { return array('ok' => false, 'pesan' => "Row $ke: input value must be greater than zero."); }

        $nilai = ($mode === 'Percentage') ? round($amt_idr * $v / 100, 2) : round($v, 2);
        if ($nilai <= 0) { return array('ok' => false, 'pesan' => "Row $ke: allocated amount must be greater than zero."); }

        $total += $nilai;
        $bersih[] = array('exp' => $exp, 'cc' => $cc, 'mode' => $mode,
                          'v' => $v, 'amt' => $nilai, 'note' => $note);
    }

    /* Pembagiannya harus PAS. Toleransi 1 rupiah untuk pembulatan persen -
       selisihnya ditempelkan ke baris TERBESAR supaya jumlahnya tetap bulat
       dan jurnal amortisasinya nanti benar-benar menghabiskan saldo
       prepaid-nya. */
    $selisih = round($amt_idr - $total, 2);
    if (abs($selisih) >= 1) {
        return array('ok' => false, 'pesan' => 'Allocation does not match the registration amount. Unallocated: Rp '
                                             . number_format($selisih, 2) . '.');
    }
    if ($selisih != 0) {
        $besar = 0;
        foreach ($bersih as $k => $b) { if ($b['amt'] > $bersih[$besar]['amt']) $besar = $k; }
        $bersih[$besar]['amt'] = round($bersih[$besar]['amt'] + $selisih, 2);
    }

    return array('ok' => true, 'pesan' => '', 'rows' => $bersih);
}

function ppd_rincian($conn, $no_reg)
{
    $n = ppd_esc($conn, $no_reg);
    $out = array();
    $q = mysqli_query($conn,
        "SELECT d.*, c.nama_coa coa_nama, cc.cc_name cc_nama
           FROM ap_prepaid_reg_d d
           LEFT JOIN mastercoa_v2 c ON c.no_coa = d.coa_exp
           LEFT JOIN b_master_cc cc ON cc.no_cc = d.no_cc
          WHERE d.no_reg = '$n'
          ORDER BY d.urut, d.id");
    while ($q && $r = mysqli_fetch_assoc($q)) { $out[] = $r; }
    return $out;
}

/* =========================================================================
   JURNAL PREPAID

   DIBALIK 3 DES 2026 - BACA INI SEBELUM MEMAKAI FUNGSI DI BAWAH.

   Aturan 27 Nov 2026 dulu: begitu registrasi di-Save, jurnal penuhnya
   langsung dibuat (Dr beban / Cr prepaid, sejumlah SELURUH registrasi, di
   tanggal Start Amortization). Itu DIBATALKAN pemakai 3 Des 2026: "pas regis
   kita perbaiki jangan buat jurnal dulu nanti jurnal nya kan dibuat generate
   per amortisasi harian nya".

   Sekarang pembagian tugasnya:

     BK/...   Dr Prepaid / Cr Bank   - dibuat menu Bank Out, sudah ada
     PAR/...  (registrasi)           - TIDAK membuat jurnal apa pun
     harian   Dr Beban / Cr Prepaid  - satu jurnal per hari, dibuat tugas
                                       terjadwal tengah malam dgn angka dari
                                       ppd_jadwal() (menu Automatic Journal,
                                       BELUM dibuat)

   Jadi prepaid_registration_simpan.php sudah TIDAK memanggil ppd_tulis_jurnal()
   maupun ppd_tgl_jurnal() lagi. Keduanya ditinggal di sini, bukan dibuang,
   karena jurnal harian itu memakai BENTUK YANG SAMA - cuma nilainya sebesar
   amortisasi satu hari dan nomornya sendiri. Kalau nanti ternyata bentuknya
   berbeda, hapus saja; yang penting jangan dipanggil lagi dari penyimpanan
   registrasi.

   Yang MASIH dipakai dari blok ini: ppd_hapus_jurnal(), untuk membuang jurnal
   yang bernomor sama dgn registrasinya waktu registrasi itu diubah atau
   dibatalkan. Itu pembersih dua hal sekaligus - jurnal lama buatan aturan 27
   Nov, dan nanti jurnal amortisasi harian.

   -------------------------------------------------------------------------
   Bentuk yang ditulis ppd_tulis_jurnal() (aturan pemakai 27 Nov 2026, "coa
   1.51.01 yang di credit 1 baris saja langsung sum"): satu baris DEBIT per
   alokasi + SATU baris CREDIT berisi jumlahnya -

     Dr  <COA beban>     cost center = cost center barisnya   (N baris)
     Cr  <COA prepaid>   cost center = '-'                    (1 baris, total)

   Sisi debitnya mengikuti jurnal amortisasi yang sudah ada di produksi
   (contoh GM/NAG/1026/00039 & 00040, 31 Okt 2026) - di sana sisi creditnya
   masih dipecah per baris, di sini sengaja disatukan.

   Nomor jurnalnya = NOMOR REGISTRASI (PAR/...), jadi satu registrasi selalu
   bisa ditemukan kembali dari buku besar hanya dengan nomornya.

   SELALU DITULIS DALAM RUPIAH: curr 'IDR', rate 1, debit = debit_idr. Ini
   bukan kemalasan - laporan GL (ajx_get_data_gl.php) MENGHITUNG ULANG
   nilainya dengan ROUND(debit * rate), jadi kalau kurs dokumen aslinya ikut
   ditulis di sini nilainya akan terkali dua kali (jebakan yang sudah pernah
   kena di memorial journal). Nilai mata uang asli & kursnya tetap tersimpan
   di ap_prepaid_reg_h untuk laporan Subledger.
   ========================================================================= */

/* BELUM DIPANGGIL SIAPA PUN sejak 3 Des 2026 - disiapkan untuk jurnal harian.

   Tanggal jurnalnya = Start Amortization. Kalau periode itu SUDAH DITUTUP,
   digeser ke tanggal 1 bulan berikutnya, dan terus digeser sampai ketemu
   periode yang masih Open (diminta pemakai 27 Nov 2026).

   Status closing dibaca lewat closing_check() di closing_periode_guard.php -
   penjaga yang sama dipakai Bank In/Out & Memorial Journal, jadi aturannya
   tidak mungkin berbeda antar menu.

   Bulannya ditambah dengan hitungan tahun/bulan sendiri, BUKAN
   strtotime('+1 month'): 31 Januari + 1 bulan di PHP jadi 3 Maret. */
function ppd_tgl_jurnal($conn, $start)
{
    $tgl   = $start;
    $geser = 0;
    while ($geser < 60) {
        $c = closing_check($conn, $tgl);
        if (!empty($c['ok'])) { break; }
        $th = (int)substr($tgl, 0, 4);
        $bl = (int)substr($tgl, 5, 2) + 1;
        if ($bl > 12) { $bl = 1; $th++; }
        $tgl = sprintf('%04d-%02d-01', $th, $bl);
        $geser++;
    }
    return array('tgl' => $tgl, 'geser' => $geser, 'start' => $start);
}

/* Membuang jurnal sebuah registrasi.

   $ke_cancel = true dipakai waktu registrasinya DIBATALKAN: barisnya dipindah
   dulu ke tbl_list_journal_cancel lalu dihapus - pola yang sama dengan
   cancelcashout.php / cancelpetcashout.php. Itu sebabnya kolom kedua tabel
   harus tetap sama persis (diperiksa 27 Nov 2026: 32 kolom, urutannya sama).

   $ke_cancel = false dipakai waktu registrasinya DIUBAH - barisnya dihapus
   lurus, tidak dipindah ke tabel dokumen batal, karena ini pengubahan bukan
   pembatalan.

   Sejak 3 Des 2026 yang terbuang di sini BUKAN lagi jurnal buatan registrasi
   (registrasi sudah tidak membuat jurnal), melainkan dua hal lain yang
   bernomor sama dengannya: jurnal lama buatan aturan 27 Nov, dan nanti
   jurnal amortisasi harian yang sudah terposting. Dibuang supaya jurnalnya
   dibangun ulang dari registrasi yang baru - "ubah regis, jurnalnya ikut
   terupdate" (pemakai, 3 Des 2026). */
function ppd_hapus_jurnal($conn, $no_reg, $ke_cancel = false)
{
    $n = ppd_esc($conn, $no_reg);
    if ($ke_cancel) {
        if (!mysqli_query($conn, "INSERT INTO tbl_list_journal_cancel
                                  (SELECT * FROM tbl_list_journal WHERE no_journal = '$n')")) {
            return false;
        }
    }
    return mysqli_query($conn, "DELETE FROM tbl_list_journal WHERE no_journal = '$n'");
}

/* Menulis jurnalnya.

   BELUM DIPANGGIL SIAPA PUN sejak 3 Des 2026 - registrasi tidak lagi membuat
   jurnal. Disiapkan untuk jurnal amortisasi harian, yang bentuknya sama.

   $h    = keterangan kepala: coa (COA prepaid), pc, doc (nomor Bank Out),
           doc_tgl, tgl (tanggal jurnal dari ppd_tgl_jurnal), ket, amt.
   $rows = rincian yang SUDAH lewat ppd_periksa_rincian(), jadi jumlahnya
           pasti sudah pas dengan amt.

   Mengembalikan array('ok'=>bool, 'pesan'=>string, 'baris'=>int). */
function ppd_tulis_jurnal($conn, $no_reg, $h, $rows, $user)
{
    if (!count($rows)) {
        return array('ok' => false, 'pesan' => 'No allocation row to post.', 'baris' => 0);
    }

    /* Nama-nama COA & cost center diambil dari MASTER, bukan dari layar. */
    $pre = ppd_coa_prepaid($conn);
    $nm_prepaid = isset($pre[$h['coa']]) ? $pre[$h['coa']] : '';
    $nm_beban = array();
    foreach (ppd_coa_beban($conn) as $e) { $nm_beban[$e['coa']] = $e['nama']; }
    $nm_cc = array();
    foreach (ppd_cost_center($conn) as $x) { $nm_cc[$x['cc']] = $x['nama']; }

    /* Barisnya disusun DULU, ditulis belakangan. Begitu urutannya, jurnal
       yang tidak seimbang tidak pernah sempat masuk tabel sama sekali -
       bukan masuk dulu lalu digulung. */
    $baris = array();
    $total = 0.0;

    foreach ($rows as $b) {
        $amt = round((float)$b['amt'], 2);
        if ($amt <= 0) { continue; }

        /* Keterangan: punya barisnya kalau ada. Sejak 27 Nov 2026 isian itu
           opsional, jadi harus ada cadangannya - baris jurnal tanpa
           keterangan tidak bisa dibaca siapa pun di buku besar. */
        $ket = trim((string)$b['note']);
        if ($ket === '') { $ket = trim((string)$h['ket']); }
        if ($ket === '') { $ket = 'PREPAID REGISTRATION ' . $no_reg; }

        $baris[] = array(
            'coa'     => $b['exp'],
            'nama'    => isset($nm_beban[$b['exp']]) ? $nm_beban[$b['exp']] : '',
            'cc'      => $b['cc'],
            'nama_cc' => isset($nm_cc[$b['cc']]) ? $nm_cc[$b['cc']] : '',
            'debit'   => $amt,
            'credit'  => 0,
            'ket'     => $ket);
        $total += $amt;
    }

    if (!count($baris)) {
        return array('ok' => false, 'pesan' => 'No allocation row to post.', 'baris' => 0);
    }

    /* SATU baris credit saja untuk COA prepaid-nya, langsung sejumlah
       totalnya - diminta pemakai 27 Nov 2026 ("coa 1.51.01 yang di credit 1
       baris saja langsung sum"). Jadi bentuk jurnalnya: N baris DEBIT per
       alokasi (masing-masing dgn cost center-nya) + SATU baris CREDIT.

       Cost center-nya '-', sama seperti jurnal amortisasi lama di produksi.
       Keterangannya dari kepalanya, karena baris ini tidak lagi mewakili
       satu alokasi tertentu. */
    $ketp = trim((string)$h['ket']);
    if ($ketp === '') { $ketp = 'PREPAID REGISTRATION ' . $no_reg; }

    $baris[] = array(
        'coa'     => $h['coa'],
        'nama'    => $nm_prepaid,
        'cc'      => '-',
        'nama_cc' => '-',
        'debit'   => 0,
        'credit'  => round($total, 2),
        'ket'     => $ketp);

    /* Penjaga SEBELUM menulis: jurnalnya harus seimbang DAN harus sama dengan
       nilai registrasinya. */
    $dr = 0.0;
    $cr = 0.0;
    foreach ($baris as $x) { $dr += $x['debit']; $cr += $x['credit']; }
    if (round($dr - $cr, 2) != 0) {
        return array('ok' => false, 'pesan' => 'Journal is not balanced.', 'baris' => 0);
    }
    if (isset($h['amt']) && round($dr - (float)$h['amt'], 2) != 0) {
        return array('ok' => false, 'pesan' => 'Journal total does not match the registration amount.',
                     'baris' => 0);
    }

    /* ---- menulis ---- */
    $now = date('Y-m-d H:i:s');
    $nj  = ppd_esc($conn, $no_reg);
    $tj  = ppd_esc($conn, $h['tgl']);
    $ty  = ppd_esc($conn, PPD_TYPE_JURNAL);
    $pc  = ppd_esc($conn, $h['pc']);
    $rd  = !empty($h['doc_tgl']) ? "'" . ppd_esc($conn, $h['doc_tgl']) . "'" : 'NULL';
    $rf  = ppd_esc($conn, $h['doc']);
    $u   = ppd_esc($conn, $user);
    $n   = 0;

    foreach ($baris as $x) {
        $c  = ppd_esc($conn, $x['coa']);
        $nc = ppd_esc($conn, $x['nama']);
        $cc = ppd_esc($conn, $x['cc']);
        $ncc = ppd_esc($conn, $x['nama_cc']);
        $kt = ppd_esc($conn, mb_substr($x['ket'], 0, 290));
        $db = (float)$x['debit'];
        $kr = (float)$x['credit'];

        $ok = mysqli_query($conn,
            "INSERT INTO tbl_list_journal
              (no_journal, tgl_journal, type_journal, no_coa, nama_coa,
               no_costcenter, nama_costcenter, reff_doc, reff_date,
               buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr,
               status, keterangan, create_by, create_date,
               approve_by, approve_date, created_at, profit_center)
             VALUES
              ('$nj', '$tj', '$ty', '$c', '$nc',
               '$cc', '$ncc', '$rf', $rd,
               '-', '-', 'IDR', 1, $db, $kr, $db, $kr,
               'Approved', '$kt', '$u', '$now',
               '$u', '$now', '$now', '$pc')");
        if (!$ok) {
            return array('ok' => false, 'pesan' => mysqli_error($conn), 'baris' => $n);
        }
        $n++;
    }

    return array('ok' => true, 'pesan' => '', 'baris' => $n, 'total' => $dr);
}

/* =========================================================================
   AMORTIZATION SCHEDULE

   Menu Accounting > Prepaid Expense > Amortization Schedule. Bentuknya
   mengikuti mockup pemakai (tab "02 Amortization Schedule"): SATU BARIS per
   ALOKASI COST CENTER, bukan per dokumen dan bukan per bulan - jadi kalau
   satu registrasi dibagi ke tiga cost center, ia muncul tiga baris.

   Ini JADWAL, bukan catatan jurnal: angkanya dihitung dari registrasi
   (nilai alokasi, tanggal mulai, tanggal selesai), bukan dibaca dari jurnal
   yang sudah terbit. Jadi halaman ini menjawab "berapa yang SEHARUSNYA jadi
   beban di rentang ini".

   Sejak 3 Des 2026 ppd_jadwal() naik derajat: ia bukan lagi cuma bahan
   laporan, tapi SATU-SATUNYA sumber angka jurnal amortisasi harian nanti.
   Karena jadwalnya dihitung - tidak disimpan - mengubah registrasi otomatis
   mengubah jurnal yang dibangun darinya. Kalau rumus di sini diubah, yang
   ikut berubah bukan cuma tampilan laporan, melainkan isi buku besar.

   Yang tampil hanya registrasi yang periodenya BERSINGGUNGAN dgn rentang
   filter (start <= To dan end >= From). Yang Cancel tidak ikut - dokumen
   yang dibatalkan tidak punya jadwal apa pun.

   Empat angka tiap baris, memakai istilah mockup-nya:
     Allocated                 nilai alokasi penuh untuk cost center itu
     Opening Scheduled Balance sisa yang belum teramortisasi SEBELUM From
     Period Amortization       yang jatuh DI DALAM rentang From-To
     Ending Scheduled Balance  sisa sesudah To
   Hubungannya: Opening - Period = Ending.
   ========================================================================= */

/* Amortisasi KUMULATIF satu alokasi dari tanggal mulai sampai $d (inklusif),
   garis lurus atas HARI KALENDER - dasar yang sama dengan ppd_hari().

   Dibulatkan 2 angka di tiap pemanggilan, bukan di akhir. Itu disengaja:
   Period = kumulatif(To) - kumulatif(From-1), dan kalau masing-masing tidak
   dibulatkan lebih dulu, sisa pecahan menumpuk dan jumlah seluruh periode
   bisa meleset dari nilai alokasinya. */
function ppd_kumulatif($nilai, $start, $end, $d)
{
    $total = ppd_hari($start, $end);
    if ($total <= 0 || !$d) { return 0.0; }
    if ($d < $start) { return 0.0; }

    $lewat = ppd_hari($start, $d);
    if ($lewat > $total) { $lewat = $total; }

    return round((float)$nilai * $lewat / $total, 2);
}

/* Satu hari SEBELUM $d, dipakai sebagai batas "sebelum rentang". */
function ppd_sehari_sebelum($d)
{
    return $d ? date('Y-m-d', strtotime($d . ' -1 day')) : $d;
}

/* Baris-baris jadwal untuk rentang $dari s/d $sampai.

   $f boleh memuat 'coa' (COA prepaid) - saringan tambahan yang sudah
   dipakai halaman lain lewat tautan ?coa=... */
/* Kolom `ap_prepaid_reg_h.start_asli` dibawa inject saldo awal 7 Des 2026, jadi
   ia BELUM TENTU ada - di salinan yang belum dimigrasi, atau di produksi
   sebelum berkas inject-nya dijalankan. Diperiksa sekali per permintaan
   halaman; kalau tidak ada, query-nya memilih NULL. Tanpa penjaga ini menu
   Amortization Schedule mati dgn "Unknown column" di lingkungan yang belum
   dimigrasi. */
function ppd_ada_start_asli($conn)
{
    static $ada = null;
    if ($ada !== null) { return $ada; }
    $q   = mysqli_query($conn, "SHOW COLUMNS FROM ap_prepaid_reg_h LIKE 'start_asli'");
    $ada = (bool) ($q && mysqli_num_rows($q));
    return $ada;
}

/* Bulan amortisasi BENAR-BENAR mulai, untuk kolom Original Start di menu
   Amortization Schedule.

   Saldo awal punya DUA tanggal mulai: `start_date` 1 Des 2026 - tanggal
   jurnalnya mulai, dan itu yang dipakai SELURUH hitungan jadwal - dan
   `start_asli`, bulan amortisasinya mulai menurut dokumennya sendiri (Jan s/d
   Okt 2026). Yang ditampilkan kolom ini yang KEDUA, diminta pemakai 7 Des 2026.

   Registrasi biasa start_asli-nya NULL: ia memang mulai di tanggal yang
   tertulis, tidak ada "asli" yang berbeda - jadi dijatuhkan ke start_date dan
   kolomnya tetap terisi, bukan tanda hubung sebaris-baris.

   DITAMPILKAN SBG BULAN, bukan tanggal penuh ("awal nya itu bulan kapan").
   Kolom Start & End yang berbentuk tanggal tetap ada di sebelahnya. */
function ppd_bulan_mulai($asli, $start)
{
    $pakai = (!empty($asli) && $asli != '0000-00-00') ? $asli : $start;
    if (empty($pakai) || $pakai == '0000-00-00') { return '-'; }
    return date('M Y', strtotime($pakai));
}

function ppd_jadwal($conn, $dari, $sampai, $f = array())
{
    $out = array();
    if (!$dari || !$sampai || $dari > $sampai) { return $out; }

    $d1 = ppd_esc($conn, $dari);
    $d2 = ppd_esc($conn, $sampai);

    $w = array("h.status = 'Post'",
               "h.start_date IS NOT NULL", "h.end_date IS NOT NULL",
               "h.start_date <= '$d2'", "h.end_date >= '$d1'");
    if (!empty($f['coa'])) { $w[] = "h.no_coa = '" . ppd_esc($conn, $f['coa']) . "'"; }

    $sql = "SELECT h.no_reg, h.reg_date, h.no_bankout, h.bankout_date, h.reff_doc,
                   h.profit_center, h.no_coa, h.curr, h.amount, h.amount_idr, h.start_date, h.end_date,
                   h.days, h.keterangan,
                   " . (ppd_ada_start_asli($conn) ? 'h.start_asli' : 'NULL') . " start_asli,
                   d.urut, d.coa_exp, d.no_cc, d.alloc_mode, d.input_val,
                   d.amount_idr alloc_idr, d.keterangan alloc_ket,
                   ce.nama_coa coa_exp_nama, cp.nama_coa coa_prepaid_nama,
                   cc.cc_name cc_nama
              FROM ap_prepaid_reg_h h
        INNER JOIN ap_prepaid_reg_d d  ON d.no_reg  = h.no_reg
         LEFT JOIN mastercoa_v2    ce  ON ce.no_coa = d.coa_exp
         LEFT JOIN mastercoa_v2    cp  ON cp.no_coa = h.no_coa
         LEFT JOIN b_master_cc     cc  ON cc.no_cc  = d.no_cc
             WHERE " . implode(' AND ', $w) . "
          ORDER BY h.start_date, h.no_reg, d.urut, d.id";

    $sebelum = ppd_sehari_sebelum($dari);

    $q = mysqli_query($conn, $sql);
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $alokasi = (float)$r['alloc_idr'];
        $awal    = ppd_kumulatif($alokasi, $r['start_date'], $r['end_date'], $sebelum);
        $akhir   = ppd_kumulatif($alokasi, $r['start_date'], $r['end_date'], $sampai);

        $r['alokasi']   = $alokasi;
        $r['opening']   = round($alokasi - $awal, 2);   // sisa sebelum rentang
        $r['periode']   = round($akhir - $awal, 2);     // yang jatuh di rentang
        $r['ending']    = round($alokasi - $akhir, 2);  // sisa sesudah rentang
        $r['per_hari']  = ((int)$r['days'] > 0) ? round($alokasi / (int)$r['days'], 2) : 0.0;
        $r['mulai_asli'] = ppd_bulan_mulai($r['start_asli'], $r['start_date']);

        $out[] = $r;
    }
    return $out;
}

/* Tanggal dari saringan layar.

   Halaman Amortization Schedule memakai skin tanggal yang sudah dipakai
   seluruh aplikasi (class "tanggal" + bootstrap-datepicker, format
   "dd M yyyy"), jadi yang dikirim browser berbentuk "08 Nov 2026" - bukan
   "2026-11-08" seperti <input type="date">.

   Fungsi ini menerima KEDUANYA dan selalu mengembalikan Y-m-d, atau string
   kosong kalau tidak terbaca. Dipakai halaman DAN berkas ekspornya supaya
   tidak mungkin ada yang mengurai dengan cara berbeda - tautan ekspor
   dibentuk dari isi form yang sama persis. */
function ppd_tgl_in($v)
{
    $v = trim((string)$v);
    if ($v === '') { return ''; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { return $v; }

    $t = strtotime($v);
    return $t ? date('Y-m-d', $t) : '';
}

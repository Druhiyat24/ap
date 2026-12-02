<?php
/* ===========================================================================
   BANK RECONCILIATION

   Menu baru, berdiri sendiri. TIDAK menyentuh menu E-Statement yang sudah ada
   dan tidak membuat tabel baru - kalau nanti menu ini dipakai penuh, barulah
   E-Statement digantikan.

   Yang dikerjakan halaman ini (alur 7 langkah yang diminta):
     1-2. Bank in/out diinput harian seperti biasa (menu yang sudah ada).
     3.   Berkas unduhan internet banking diunggah di sini, per rekening.
     4.   Saldo akhir di dalam berkas dibandingkan dengan saldo akhir
          Bank Report NDS.
     5.   Rekening yang saldonya minus muncul di panel Bank Loan
          Reclassification di bawah, berikut pratinjau jurnalnya.
     6-7. Satu rekening dianggap selesai kalau DUA hal terpenuhi: saldonya
          cocok DAN e-statement (PDF) sudah ada.

   Dua angka yang dibandingkan:
     - Ending Balance Statement = hasil baca berkas unduhan (bankrecon_baca.php)
     - End Balance Report      = saldo akhir Bank Report, rumus sama persis
                               dengan bankreport.php (brk_nds di
                               bankrecon_lib.php)

   Berkas mutasi disimpan sebagai berkas di module/AP/file_recon/<periode>/,
   belum di tabel. E-statement (PDF) dibaca dari tabel b_estatement yang
   dipakai menu E-Statement - menu ini hanya MEMBACA, tidak menulis.
   =========================================================================== */
include '../header.php';
require_once __DIR__ . '/bankrecon_lib.php';
?>
<link rel="stylesheet" href="../css/app-skin-form.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-skin-form.css'); ?>">
<link rel="stylesheet" href="../css/app-loading.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-loading.css'); ?>">
<link rel="stylesheet" href="../css/app-ftr-list.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-ftr-list.css'); ?>">

<style>
/* ---- Papan ringkasan di atas tabel ----
   auto-fit + minmax: di layar lebar empat kartu sebaris, di tablet jadi dua,
   di HP jadi satu - tanpa media query sama sekali. */
.brk-ring { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; margin-bottom:14px; }
.brk-tile {
  background:#fff; border:1px solid #e6ebf3; border-radius:14px; padding:12px 14px;
  box-shadow:0 6px 18px rgba(15,23,42,.05); display:flex; align-items:center; gap:12px;
}
.brk-tile-ic {
  width:38px; height:38px; border-radius:11px; flex-shrink:0;
  display:inline-flex; align-items:center; justify-content:center; font-size:16px;
}
.brk-tile-ic.is-biru  { background:#eef3fb; color:#1e3a8a; }
.brk-tile-ic.is-hijau { background:#eaf8f1; color:#15724a; }
.brk-tile-ic.is-kuning{ background:#fff6e5; color:#8a5a00; }
.brk-tile-ic.is-merah { background:#fdecec; color:#b3312c; }
.brk-tile-ki { font-size:10.5px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b; }
.brk-tile-nl { font-size:19px; font-weight:800; color:#0f172a; line-height:1.15; font-variant-numeric:tabular-nums; }
.brk-tile-sub{ font-size:11px; color:#94a3b8; }

/* ---- Tabel ----
   tabular-nums supaya digit sejajar antar baris; angka sepanjang ini kalau
   tidak sejajar sangat sulit dibandingkan sekilas. */
.brk-num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
/* Judul kolomnya boleh turun ke baris kedua ("Ending Balance / Statement"),
   isinya tidak - angka yang terpotong jadi dua baris tidak terbaca. Kalau
   judulnya ikut nowrap, dua kolom ini memakan lebar yang tidak perlu. */
.ftl-tbl thead th.brk-num { white-space:normal; }
.brk-neg { color:#b3312c; }
.brk-akun { font-weight:700; color:#1e3a8a; white-space:nowrap; }
.brk-bank { white-space:nowrap; }
.brk-file { font-size:11px; color:#64748b; max-width:230px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:block; }
.brk-fmt  { display:inline-block; padding:1px 7px; border-radius:6px; background:#f1f5fb; color:#475569;
            font-size:10px; font-weight:700; letter-spacing:.04em; }
.brk-warn-ic { color:#8a5a00; }

/* ---- Dua pilihan jenis berkas di jendela Upload ----
   Kartu selebar jendela, bukan dua tombol kecil: pilihannya cuma dua dan
   masing-masing perlu satu kalimat penjelas.

   Semua pemilih diawali #brk-modal-pilih supaya menang atas app-tema.css
   (tema itu memakai !important di beberapa tempat, lihat menu-docs). */
#brk-modal-pilih .modal-body { padding:16px; }
#brk-modal-pilih .brk-pilihan {
  display:flex; align-items:center; gap:14px; width:100%; text-align:left; cursor:pointer;
  background:#fff; border:1px solid #e3e9f2; border-radius:12px; padding:14px 16px;
  margin-bottom:10px; transition:border-color .13s, box-shadow .13s, transform .13s;
}
#brk-modal-pilih .brk-pilihan:last-child { margin-bottom:0; }
#brk-modal-pilih .brk-pilihan:hover,
#brk-modal-pilih .brk-pilihan:focus {
  border-color:#1e3a8a; box-shadow:0 8px 22px rgba(30,58,138,.12);
  transform:translateY(-1px); outline:none;
}
#brk-modal-pilih .brk-pilihan:hover .brk-pilihan-arah { color:#1e3a8a; }

#brk-modal-pilih .brk-pilihan-ic {
  width:42px; height:42px; border-radius:12px; flex-shrink:0; font-size:17px;
  display:inline-flex; align-items:center; justify-content:center;
}
#brk-modal-pilih .brk-pilihan-ic.is-biru  { background:#eef3fb; color:#1e3a8a; }
#brk-modal-pilih .brk-pilihan-ic.is-merah { background:#fdecec; color:#b3312c; }

#brk-modal-pilih .brk-pilihan-teks { flex:1; min-width:0; }
#brk-modal-pilih .brk-pilihan-teks b {
  display:block; font-size:13.5px; font-weight:600; color:#0f172a;
  margin-bottom:3px; line-height:1.3;
}
#brk-modal-pilih .brk-pilihan-teks span {
  display:block; font-size:11.5px; font-weight:400; color:#7b8798; line-height:1.5;
}
#brk-modal-pilih .brk-pilihan-ada:empty { display:none; }
#brk-modal-pilih .brk-pilihan-ada {
  margin-top:6px; font-size:11px; color:#8a5a00;
  background:#fff6e5; border-radius:6px; padding:3px 8px;
}
#brk-modal-pilih .brk-pilihan-arah { color:#cbd5e1; font-size:13px; flex-shrink:0; transition:color .13s; }

/* ---- Area pilih berkas di jendela Upload ----
   Isian berkas aslinya disembunyikan tapi TETAP ADA di halaman (bukan
   display:none) supaya peramban masih mau mengirimkannya. */
#brk-modal-unggah .brk-berkas-asli {
  position:absolute; width:1px; height:1px; opacity:0; overflow:hidden; z-index:-1;
}
#brk-modal-unggah .brk-drop {
  display:flex; align-items:center; gap:12px; width:100%; cursor:pointer; margin:0;
  background:#fff; border:1.5px dashed #cdd8ea; border-radius:11px; padding:14px 15px;
  transition:border-color .13s, background .13s;
}
#brk-modal-unggah .brk-drop:hover,
#brk-modal-unggah .brk-drop.is-seret { border-color:#1e3a8a; background:#f6f9ff; }
#brk-modal-unggah .brk-drop.is-isi   { border-style:solid; border-color:#bcd5c7; background:#f8fcfa; }

#brk-modal-unggah .brk-drop-ic {
  width:38px; height:38px; border-radius:11px; flex-shrink:0; font-size:16px;
  display:inline-flex; align-items:center; justify-content:center;
  background:#eef3fb; color:#1e3a8a;
}
#brk-modal-unggah .brk-drop.is-isi .brk-drop-ic { background:#eaf8f1; color:#15724a; }

#brk-modal-unggah .brk-drop-teks { flex:1; min-width:0; }
#brk-modal-unggah .brk-drop-teks b {
  display:block; font-size:12.5px; font-weight:600; color:#0f172a;
  overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
#brk-modal-unggah .brk-drop-teks span {
  display:block; font-size:11px; color:#94a3b8; margin-top:2px;
  overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
#brk-modal-unggah .brk-drop-arah { color:#cbd5e1; font-size:14px; flex-shrink:0; }
#brk-modal-unggah .brk-drop.is-isi .brk-drop-arah { color:#9ec4ae; }

/* Patokan nama berkas: satu bentuk unduhan per bank, supaya seragam antar
   bulan dan antar orang. Lihat brk_patokan_berkas() di bankrecon_lib.php. */
#brk-modal-unggah .brk-patokan {
  display:flex; align-items:flex-start; gap:8px; margin-top:9px;
  background:#f6f9ff; border:1px solid #e1e9f6; border-radius:9px; padding:9px 11px;
  font-size:11px; color:#5b6b85;
}
#brk-modal-unggah .brk-patokan > i { color:#1e3a8a; margin-top:1px; }
/* Pembungkus teksnya memenuhi kotak - kalau menciut mengikuti isi,
   garis pemisah di bawahnya ikut pendek dan terlihat salah pasang. */
#brk-modal-unggah .brk-patokan > span { flex:1; min-width:0; }
#brk-modal-unggah .brk-patokan b {
  display:block; font-size:11.5px; color:#1e3a8a; font-weight:600;
  word-break:break-all; line-height:1.4;
}
#brk-modal-unggah .brk-patokan b + span { display:block; color:#94a3b8; margin-top:1px; }

/* Jalan unduh di situs banknya. Dipisah garis supaya tidak terbaca sebagai
   lanjutan nama berkas - dua keterangan yang berbeda jenisnya. */
#brk-modal-unggah .brk-jalan {
  display:block; margin-top:7px; padding-top:7px; border-top:1px dashed #d8e3f3;
  line-height:1.5;
}
#brk-modal-unggah .brk-jalan-ki {
  display:block; font-size:9.5px; font-weight:700; letter-spacing:.06em;
  text-transform:uppercase; color:#94a3b8;
}
#brk-modal-unggah .brk-jalan-isi { color:#1e3a8a; font-weight:600; font-size:11.5px; }

/* Baris rincian yang terbuka saat barisnya diklik. */
.brk-rinci > td { background:#f8fafc !important; padding:0 !important; }
.brk-rinci-isi { padding:12px 16px; }
.brk-rinci-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(165px, 1fr)); gap:10px 18px; }
.brk-rinci-ki { font-size:10px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; }
.brk-rinci-nl { font-size:12.5px; color:#0f172a; font-variant-numeric:tabular-nums; }
.brk-rinci-cat { margin-top:10px; font-size:11.5px; color:#475569; }

/* ---- Riwayat unggah di dalam rincian baris ----
   Dua kolom di layar lebar (mutasi & e-statement), satu kolom di layar
   sempit. Barisnya sengaja rapat: ini daftar, bukan tabel. */
.brk-riwayat { display:grid; grid-template-columns:repeat(auto-fit, minmax(400px, 1fr));
               gap:16px 24px; margin-top:14px; padding-top:12px; border-top:1px dashed #e2e8f0; }
.brk-riwayat > div > .brk-rinci-ki { margin-bottom:7px; }

/* Satu unggahan = satu baris berkartu: nama berkas di atas, waktu & siapa di
   bawahnya, tombol unduh di kanan. Sebelumnya semuanya disusun satu baris
   dan nama berkasnya yang panjang mendesak sisanya. */
.brk-riw-baris { display:flex; align-items:center; gap:10px;
                 background:#fff; border:1px solid #eef2f7; border-radius:9px;
                 padding:8px 10px; margin-bottom:6px; }
.brk-riw-baris:last-child { margin-bottom:0; }
.brk-riw-baris.is-kini { border-color:#d7e3f5; background:#fcfdff; }

.brk-riw-ic { width:28px; height:28px; border-radius:8px; flex-shrink:0; font-size:12px;
              display:inline-flex; align-items:center; justify-content:center; }
.brk-riw-ic.is-biru  { background:#eef3fb; color:#1e3a8a; }
.brk-riw-ic.is-merah { background:#fdecec; color:#b3312c; }

.brk-riw-isi  { flex:1; min-width:0; }
.brk-riw-nama { display:block; font-size:12px; color:#0f172a; font-weight:600;
                overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.brk-riw-meta { display:block; font-size:11px; color:#94a3b8; margin-top:2px;
                font-variant-numeric:tabular-nums; white-space:nowrap;
                overflow:hidden; text-overflow:ellipsis; }
.brk-riw-meta .brk-fmt { font-size:9.5px; padding:0 5px; }

.brk-riw-kini { background:#eaf8f1; color:#15724a; font-weight:700; font-size:9.5px;
                letter-spacing:.04em; text-transform:uppercase;
                padding:2px 8px; border-radius:20px; white-space:nowrap; flex-shrink:0; }
.brk-riw-baris .ftl-mini { flex-shrink:0; }
.brk-rinci-cat b { color:#1e3a8a; }

.brk-st { display:inline-flex; align-items:center; gap:5px; padding:3px 11px; border-radius:20px;
          font-size:11px; font-weight:700; white-space:nowrap; }
.brk-st.is-selesai { background:#eaf8f1; color:#15724a; }
.brk-st.is-pending { background:#fff6e5; color:#8a5a00; }
.brk-st.is-kosong  { background:#f1f5f9; color:#64748b; }

/* Dua langkah penyelesaian dibuat DUA KOLOM sendiri (Recon & E-Statement),
   centang hijau kalau sudah dan silang merah kalau belum. Sebelumnya dua
   titik dalam satu kolom - lebih hemat tempat, tapi harus ditebak mana yang
   titik pertama dan mana yang kedua. */
.brk-tanda { display:inline-flex; align-items:center; justify-content:center;
             width:22px; height:22px; border-radius:50%; font-size:12px; }
.brk-tanda.ya    { background:#eaf8f1; color:#15724a; }
.brk-tanda.tidak { background:#fdecec; color:#b3312c; }

.brk-legend { display:flex; flex-wrap:wrap; gap:14px; align-items:center;
              padding:10px 18px; border-top:1px solid #eef2f7; font-size:11.5px; color:#64748b; }

/* Panel jurnal pinjaman - dibedakan warnanya supaya jelas ini tindakan, bukan
   laporan. */
.brk-loan-head { background:linear-gradient(90deg,#7a2622 0%, #b3312c 60%, #d4524d 100%) !important; }
/* ---- Tabel panel pinjaman ----
   Kolom COA (Debit/Credit) disusun dua tingkat: nomor COA di atas, nama akun
   di bawahnya - nama akun "OVERDRAFT BCA 008-997-1979" terlalu panjang untuk
   disejajarkan dengan nomornya. */
.brk-loan-tbl td, .brk-loan-tbl th { vertical-align:middle; }
.brk-loan-tbl .brk-akun { line-height:1.35; }
.brk-loan-coa   { font-size:11.5px; line-height:1.35; }
.brk-loan-coa b { display:block; color:#1e3a8a; }
.brk-loan-coa span { display:block; color:#8b97a8; font-size:10.5px;
                     overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.brk-loan-pakai b { display:block; }
.brk-loan-pakai span { display:block; color:#94a3b8; font-size:10.5px; white-space:nowrap; }
.brk-loan-total th { background:#f1f5fb !important; color:#1e3a8a !important;
                     font-size:12px; border-top:1px solid #dde6f3; }

/* Nomor jurnal reklas yang sudah terposting - ditampilkan apa adanya,
   menggantikan kalimat penjelasan yang dulu ada di sini. */
.brk-jurnal { display:inline-flex; align-items:center; gap:6px; font-size:11.5px;
              padding:4px 11px; border-radius:20px; background:#eaf8f1; color:#15724a; }
.brk-jurnal b { font-size:12px; }
.brk-jurnal span { color:#4f8f73; }
.brk-jurnal.is-belum { background:#f1f5f9; color:#64748b; }
.brk-jurnal.is-belum span { color:#94a3b8; }

/* Keterangan kenapa Generate Journal mati. Kuning, bukan merah: ini bukan
   kesalahan, cuma langkah yang belum dikerjakan. */
.brk-kunci { display:inline-flex; align-items:center; gap:6px; font-size:11.5px;
             padding:4px 11px; border-radius:20px; background:#fff6e5; color:#9a6400; }
.brk-kunci b { color:#7a4f00; }

/* Judul tiap blok di pratinjau jurnal: keterangan di kiri, nomor jurnalnya
   (kalau sudah ada) di kanan. */
.brk-blok-judul { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:7px; }
.brk-blok-judul > span:first-child { font-size:11px; font-weight:700; letter-spacing:.06em;
                                     text-transform:uppercase; color:#64748b; }
.brk-blok-judul .brk-jurnal { margin-left:auto; }

/* ---- Kolom Period ----
   readonly supaya tidak bisa diketik sembarangan, tapi TETAP putih dan
   berkursor tangan: isian abu-abu terbaca sebagai kolom mati, padahal ini
   justru kolom yang paling sering diklik. */
.brk-bulan { background:#fff !important; cursor:pointer; font-weight:600; color:#1e3a8a; }
.brk-bulan:focus { background:#fff !important; }
.brk-bulan-ic { background:#eef3fb; border-color:#ced4da; color:#1e3a8a; cursor:pointer; }
.brk-bulan-grup.is-buka .brk-bulan-ic { background:#1e3a8a; color:#fff; }

/* Di bawah lg tabelnya digulir menyamping, bukan dipadatkan: nilai uang tidak
   boleh dipotong (lihat catatan tata letak di menu-docs). */
.brk-scroll { overflow-x:auto; }
.brk-scroll > table { min-width:1020px; }
</style>

<?php
/* --------------------------------------------------------------------------
   DATA
   -------------------------------------------------------------------------- */

// Bawaannya bulan LALU - rekonsiliasi memang dikerjakan setelah bulannya
// tutup. Yang di luar akal (bulan yang belum datang, kode ngawur) dibalikkan
// ke bawaan itu juga; lihat brk_periode_sah().
$kode = brk_periode_sah(isset($_GET['p']) ? $_GET['p'] : '');

$bulan_ini  = brk_periode_nama($kode);
$tgl_akhir_d = brk_tgl_akhir($kode);                  // 'YYYY-MM-DD'
$berjalan   = brk_periode_berjalan($kode);
$tgl_akhir  = date('d M Y', strtotime($tgl_akhir_d)) . ($berjalan ? ' (so far)' : '');

$AKUN = brk_akun($conn2);

$no_akun = array();
foreach ($AKUN as $a) {
    $no_akun[] = $a['no'];
}

$NDS    = brk_nds($conn2, $no_akun, $tgl_akhir_d);
$SIMPAN = brk_simpanan($kode);
$PDF    = brk_estatement($conn2, $kode);
$PDF_RIW = brk_estatement_riwayat($conn2, $kode);

// Jurnal reklas pinjaman yang sudah ada untuk periode ini. Dicari di tanggal
// AKHIR BULAN yang sebenarnya, bukan $tgl_akhir_d yang dipotong hari ini -
// jurnal akhir bulan memang baru ada setelah bulannya tutup.
$akhir_bulan_penuh = date('Y-m-t', strtotime(substr($kode, 0, 4) . '-' . substr($kode, 4, 2) . '-01'));

/* ---- Hitung status tiap rekening ---- */
$baris = array();
$n_cocok = 0; $n_beda = 0; $n_pdf = 0; $pinjaman = array();

foreach ($AKUN as $a) {
    $no = $a['no'];

    $s = isset($SIMPAN[$no]) ? $SIMPAN[$no] : null;
    $b = ($s && isset($s['hasil'])) ? $s['hasil'] : null;
    $nds = isset($NDS[$no]) ? $NDS[$no] : 0;
    $ada_pdf = isset($PDF[$no]);

    $saldo_berkas = ($b && $b['saldo_akhir'] !== null) ? (float) $b['saldo_akhir'] : null;
    $selisih = ($saldo_berkas === null) ? null : round($saldo_berkas - $nds, 2);
    // Aturan centang Recon ada di bankrecon_lib.php, dipakai bersama penjaga
    // di bankrecon_jurnal.php - supaya layar & server tidak bisa berbeda.
    $cocok   = brk_cocok($SIMPAN, $no, $nds);

    // Yang belum ada berkasnya tidak dihitung cocok maupun beda - belum ada
    // yang bisa dibandingkan.
    if ($saldo_berkas !== null) {
        if ($cocok) { $n_cocok++; } else { $n_beda++; }
    }
    if ($ada_pdf) { $n_pdf++; }

    // Status yang dipakai cuma TIGA, memakai istilah yang sudah biasa dipakai
    // pemakai: belum ada berkasnya, masih ada yang kurang, atau sudah beres.
    // KURANGNYA APA tidak ditulis di status - itu dibaca dari dua kolom
    // centang di sebelahnya (Recon & E-Statement).
    if ($saldo_berkas === null)  $st = array('is-kosong',  'Not Uploaded');
    elseif ($cocok && $ada_pdf)  $st = array('is-selesai', 'Complete');
    else                         $st = array('is-pending', 'Pending');

    // Saldo minus = rekening terpakai melampaui saldonya (cerukan).
    if ($nds < 0) {
        $kurs_akun = brk_kurs($conn2, $a['curr'], $tgl_akhir_d);
        $idr = ($a['curr'] === 'IDR') ? abs($nds) : round(abs($nds) * $kurs_akun, 2);
        // 'cocok' ikut dibawa: jurnal reklas hanya boleh dibuat kalau rekening
        // yang direklas SUDAH direkonsiliasi - lihat $reklas_siap di bawah.
        $pinjaman[] = array('akun' => $a, 'saldo' => $nds, 'idr' => $idr,
                            'kurs' => $kurs_akun, 'cocok' => $cocok);
    }

    $baris[] = array('a' => $a, 's' => $s, 'b' => $b, 'nds' => $nds, 'saldo' => $saldo_berkas,
                     'selisih' => $selisih, 'cocok' => $cocok, 'pdf' => $ada_pdf, 'st' => $st);
}

/* ---- Boleh dijurnal atau belum ----
   Aturan pemakai 1 Des 2026: "minimal harus ceklis dulu rekon nya baru bisa
   dijurnal, kalau masih silang atau X itu tombolnya readonly saja".

   Yang wajib bercentang HANYA rekening yang ikut direklas (yang saldonya
   minus) - itu keputusan pemakai, dan memang rekening itulah yang angkanya
   masuk ke jurnal. Enam rekening lain tidak menentukan nilai jurnal apa pun,
   jadi tidak ikut mengunci.

   $belum_recon memuat nomor rekening yang masih bersilang, supaya pesannya
   bisa menyebut rekening mana - bukan sekadar "belum bisa". */
$belum_recon = array();
foreach ($pinjaman as $p) {
    if (empty($p['cocok'])) { $belum_recon[] = $p['akun']['no']; }
}
$reklas_siap = (count($pinjaman) > 0 && !count($belum_recon));


/* Jurnal reklas yang sudah dibuat untuk periode ini (kalau ada). */
$od_coa = array();
foreach ($AKUN as $a) {
    if ($a['od'] !== null) { $od_coa[] = $a['od']; }
}
$JURNAL = brk_jurnal_reklas($conn2, $akhir_bulan_penuh, $od_coa);

/* Sudah berapa rekening minus yang jurnalnya ADA - angka di kartu Loan
   Reclass. Dihitung PER REKENING, bukan per periode: $JURNAL di atas hanya
   tahu "bulan ini sudah ada jurnalnya atau belum", sedangkan jurnal yang
   dibuat manual di Memorial Journal bisa memuat sebagian rekening saja.

   Rekening minus yang COA overdraft-nya belum terpasang tidak akan pernah
   ikut terhitung - memang begitu: bankrecon_jurnal.php juga melewatinya, jadi
   jurnalnya tidak akan pernah terbentuk sampai COA-nya dipasang. */
$od_pinjaman = array();
foreach ($pinjaman as $p) {
    if ($p['akun']['od'] !== null) { $od_pinjaman[] = $p['akun']['od']; }
}
$REKLAS_AKUN = brk_reklas_per_coa($conn2, $akhir_bulan_penuh, $od_pinjaman);

$n_reklas = 0;
foreach ($pinjaman as $p) {
    if ($p['akun']['od'] !== null && isset($REKLAS_AKUN[$p['akun']['od']])) { $n_reklas++; }
}

/* Pesan hasil unggahan (sekali pakai). */
$pesan = isset($_SESSION['brk_pesan']) ? $_SESSION['brk_pesan'] : null;
unset($_SESSION['brk_pesan']);
?>

<!-- MAIN -->
<div class="container-fluid mt-3 p-3">

  <?php if ($pesan) {
      $kelas = ($pesan['tipe'] === 'ok') ? 'alert-success' : (($pesan['tipe'] === 'warn') ? 'alert-warning' : 'alert-danger'); ?>
    <div class="alert <?php echo $kelas; ?> py-2 px-3 mb-3" style="font-size:12.5px; border-radius:10px;">
      <?php echo $pesan['teks']; ?>
    </div>
  <?php } ?>

  <?php /* Pita uji coba. Muncul HANYA selama BRK_ABAIKAN_GM masih true -
           saklar itu membuat jurnal lama bernomor GM/ tidak dianggap ada,
           jadi tombol Generate bisa muncul di bulan yang sebenarnya sudah
           dijurnal manual. Tanpa pita ini saklarnya tidak kelihatan dari
           layar, dan satu klik saja sudah melahirkan jurnal dobel. */
        if (defined('BRK_ABAIKAN_GM') && BRK_ABAIKAN_GM) { ?>
    <div class="alert alert-danger py-2 px-3 mb-3"
         style="font-size:12.5px; border-radius:10px; border-left:4px solid #b3312c;">
      <b><i class="fa fa-flask" aria-hidden="true"></i> Test mode</b> &mdash;
      journals numbered <code>GM/</code> are being ignored, so a month that was already
      reclassified by hand will still offer <b>Generate Journal</b>.
      Turn <code>BRK_ABAIKAN_GM</code> back to <code>false</code> in
      <code>bankrecon_lib.php</code> once testing is done.
    </div>
  <?php } ?>

  <!-- ============================================================ SARINGAN -->
  <div class="ftl-card mb-3">
    <div class="ftl-head">
      <span class="ftl-head-icon"><i class="fa fa-balance-scale" aria-hidden="true"></i></span>
      <div>
        <h1>Bank Reconciliation</h1>
        <span class="ftl-crumb">Bank &rsaquo; Bank Reconciliation</span>
      </div>
    </div>

    <div class="ftl-body">
      <form id="brk-form" method="get" action="bank_reconciliation.php">
        <div class="form-row">

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label class="form-label"><b>Period</b></label>
            <!-- Kalender bulan-tahun, bukan daftar panjang: daftarnya dulu
                 cuma 18 bulan terakhir, sedangkan periodenya bisa sejauh apa
                 pun ke belakang. Yang dikirim tetap kode 'YYYYMM01' lewat
                 isian tersembunyi di bawahnya. -->
            <div class="input-group input-group-sm brk-bulan-grup">
              <input type="text" class="form-control form-control-sm brk-bulan" id="brk-periode-tulis"
                     value="<?php echo $bulan_ini; ?>" readonly autocomplete="off">
              <div class="input-group-append">
                <span class="input-group-text brk-bulan-ic"><i class="fa fa-calendar" aria-hidden="true"></i></span>
              </div>
            </div>
            <input type="hidden" name="p" id="brk-periode" value="<?php echo htmlspecialchars($kode); ?>">
          </div>

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label class="form-label"><b>Account</b></label>
            <?php
            /* Daftar REKENING, bukan nama bank: satu bank bisa punya empat
               rekening, jadi menyaring per bank masih menyisakan empat baris.

               Penamaannya DISAMAKAN dengan menu Bank Out: nomor rekening
               polos tanpa tambahan apa pun, diurutkan menaik, pilihan
               pertamanya "ALL". Bentuk yang sama di dua menu lebih mudah
               dikenali daripada bentuk yang "lebih lengkap" tapi beda sendiri. */
            $akun_saring = array();
            foreach ($AKUN as $a) { $akun_saring[] = $a['no']; }
            sort($akun_saring);
            ?>
            <select class="form-control form-control-sm" id="brk-akun">
              <option value="">ALL</option>
              <?php foreach ($akun_saring as $no) {
                  echo '<option value="' . htmlspecialchars($no) . '">' . htmlspecialchars($no) . '</option>';
              } ?>
            </select>
          </div>

          <div class="col-12 col-sm-6 col-xl-2 mb-2">
            <label class="form-label"><b>Status</b></label>
            <select class="form-control form-control-sm" id="brk-status">
              <option value="">ALL</option>
              <option value="is-selesai">Complete</option>
              <option value="is-pending">Pending</option>
              <option value="is-kosong">Not Uploaded</option>
            </select>
          </div>

          <!-- Tidak ada tombol unggah di sini: unggahnya PER BARIS, lewat
               tombol Upload di kolom Action. Tombol umum di atas dulu ada,
               tapi dibuang karena pemakai harus memilih rekening dua kali
               (sekali di baris, sekali lagi di jendelanya). -->
          <div class="col-12 col-xl-6 mb-2 ftl-actions">
            <button type="submit" class="app-btn app-btn-primary app-btn-ctl app-btn-sm">
              <i class="fa fa-search" aria-hidden="true"></i> Search
            </button>
          </div>

        </div>
      </form>
    </div>
  </div>

  <!-- ============================================================ RINGKASAN -->
  <div class="brk-ring">
    <div class="brk-tile">
      <span class="brk-tile-ic is-biru"><i class="fa fa-university" aria-hidden="true"></i></span>
      <div>
        <div class="brk-tile-ki">Bank Accounts</div>
        <div class="brk-tile-nl"><?php echo count($AKUN); ?></div>
        <div class="brk-tile-sub"><?php echo $bulan_ini; ?></div>
      </div>
    </div>
    <div class="brk-tile">
      <span class="brk-tile-ic <?php echo ($n_cocok === count($AKUN) && count($AKUN)) ? 'is-hijau' : ($n_beda ? 'is-merah' : 'is-kuning'); ?>"><i class="fa fa-check" aria-hidden="true"></i></span>
      <div>
        <div class="brk-tile-ki">Balance Matched</div>
        <div class="brk-tile-nl"><?php echo $n_cocok; ?> <span style="font-size:13px;color:#94a3b8;">/ <?php echo count($AKUN); ?></span></div>
        <div class="brk-tile-sub">Ending Balance Statement = Report</div>
      </div>
    </div>
    <div class="brk-tile">
      <span class="brk-tile-ic <?php echo ($n_pdf === count($AKUN) && count($AKUN)) ? 'is-hijau' : 'is-kuning'; ?>"><i class="fa fa-file-pdf-o" aria-hidden="true"></i></span>
      <div>
        <div class="brk-tile-ki">E-Statement</div>
        <div class="brk-tile-nl"><?php echo $n_pdf; ?> <span style="font-size:13px;color:#94a3b8;">/ <?php echo count($AKUN); ?></span></div>
        <div class="brk-tile-sub">PDF received from bank</div>
      </div>
    </div>
    <?php
    /* Kartu Loan Reclass memakai bentuk pecahan yang SAMA dgn dua kartu di
       sebelahnya: sudah / seharusnya. Warnanya pun aturan yang sama - semua
       beres hijau, sebagian kuning, belum satu pun merah. Biru dipakai kalau
       bulan ini memang tidak ada yang perlu direklas; angkanya ditulis tunggal
       di situ, karena "0 / 0" membuat orang mencari-cari apa yang kurang. */
    $ada_minus = count($pinjaman);
    $warna_reklas = !$ada_minus ? 'is-biru'
        : ($n_reklas === $ada_minus ? 'is-hijau' : ($n_reklas ? 'is-kuning' : 'is-merah'));
    ?>
    <div class="brk-tile">
      <span class="brk-tile-ic <?php echo $warna_reklas; ?>"><i class="fa fa-exchange" aria-hidden="true"></i></span>
      <div>
        <div class="brk-tile-ki">Loan Reclass</div>
        <?php if ($ada_minus) { ?>
          <div class="brk-tile-nl"><?php echo $n_reklas; ?> <span style="font-size:13px;color:#94a3b8;">/ <?php echo $ada_minus; ?></span></div>
          <div class="brk-tile-sub">Negative accounts already journalised</div>
        <?php } else { ?>
          <div class="brk-tile-nl">0</div>
          <div class="brk-tile-sub">No account with negative balance</div>
        <?php } ?>
      </div>
    </div>
  </div>

  <!-- ================================================================ TABEL -->
  <div class="ftl-card mb-3">
    <div class="ftl-head">
      <span class="ftl-head-icon"><i class="fa fa-list-alt" aria-hidden="true"></i></span>
      <div>
        <h1>Reconciliation &mdash; <?php echo $bulan_ini; ?></h1>
        <span class="ftl-crumb">Closing balance as of <?php echo $tgl_akhir; ?></span>
      </div>
    </div>

    <div class="ftl-body brk-scroll">
      <?php /* Lebar kolom ditetapkan sendiri, sama alasannya dgn tabel panel
                pinjaman: kalau dibiarkan, sisa ruang di layar lebar dibagi
                asal-asalan dan kolom angka jadi berjauhan. */ ?>
      <table class="table ftl-tbl" id="brk-tbl" style="width:100%;">
        <colgroup>
          <col style="width:3%">   <!-- panah -->
          <col style="width:18%">  <!-- Bank -->
          <col style="width:11%">  <!-- Account -->
          <col style="width:4%">   <!-- Cur -->
          <col style="width:13%">  <!-- Ending Balance Statement -->
          <col style="width:13%">  <!-- End Balance Report -->
          <col style="width:11%">  <!-- Difference -->
          <col style="width:5%">   <!-- Recon -->
          <col style="width:7%">   <!-- E-Statement -->
          <col style="width:8%">   <!-- Status -->
          <col style="width:7%">   <!-- Action -->
        </colgroup>
        <thead>
          <tr>
            <th style="width:30px;"></th>
            <th>Bank</th>
            <th>Account</th>
            <th style="text-align:center;">Cur</th>
            <th class="brk-num">Ending Balance Statement</th>
            <th class="brk-num">End Balance Report</th>
            <th class="brk-num">Difference</th>
            <th style="text-align:center;">Recon</th>
            <th style="text-align:center;">E-Statement</th>
            <th style="text-align:center;">Status</th>
            <th style="text-align:center;">Action</th>
          </tr>
        </thead>
        <tbody>
        <?php $i = 0; foreach ($baris as $r) { $i++; $a = $r['a']; $b = $r['b']; $s = $r['s'];
              $peringatan = ($s && isset($s['peringatan'])) ? (array) $s['peringatan'] : array(); ?>
          <tr class="brk-row" data-i="<?php echo $i; ?>" data-akun="<?php echo htmlspecialchars($a['no']); ?>" data-st="<?php echo $r['st'][0]; ?>">
            <td style="text-align:center;"><i class="fa fa-chevron-right brk-kar" aria-hidden="true" style="color:#94a3b8; font-size:10px;"></i></td>
            <td class="brk-bank"><?php echo htmlspecialchars($a['bank']); ?></td>
            <td class="brk-akun"><?php echo htmlspecialchars($a['no']); ?></td>
            <td style="text-align:center;"><?php echo htmlspecialchars($a['curr']); ?></td>
            <td class="brk-num"><?php echo brk_uang($r['saldo']); ?></td>
            <td class="brk-num"><?php echo brk_uang($r['nds']); ?></td>
            <td class="brk-num">
              <?php if ($r['selisih'] === null) { echo brk_uang(null); }
                    elseif ($r['cocok']) { echo '<span style="color:#15724a;font-weight:700;">0.00</span>'; }
                    else { echo '<b>' . brk_uang($r['selisih']) . '</b>'; } ?>
            </td>
            <td style="text-align:center;">
              <span class="brk-tanda <?php echo $r['cocok'] ? 'ya' : 'tidak'; ?>"
                    title="<?php echo $r['cocok'] ? 'Ending Balance Statement = End Balance Report'
                                                  : 'Ending Balance Statement does not match the End Balance Report'; ?>">
                <i class="fa <?php echo $r['cocok'] ? 'fa-check' : 'fa-times'; ?>" aria-hidden="true"></i>
              </span>
            </td>
            <td style="text-align:center;">
              <span class="brk-tanda <?php echo $r['pdf'] ? 'ya' : 'tidak'; ?>"
                    title="<?php echo $r['pdf'] ? 'E-statement PDF received from the bank'
                                                : 'E-statement PDF not received yet'; ?>">
                <i class="fa <?php echo $r['pdf'] ? 'fa-check' : 'fa-times'; ?>" aria-hidden="true"></i>
              </span>
            </td>
            <td style="text-align:center;">
              <span class="brk-st <?php echo $r['st'][0]; ?>"><?php echo $r['st'][1]; ?></span>
              <?php /* Tanda peringatan dulu menempel di kolom Statement File yang
                        sudah dibuang; dipindah ke sini supaya tetap kelihatan tanpa
                        harus membuka rincian barisnya dulu. */
                    if (count($peringatan)) { ?>
                <i class="fa fa-exclamation-triangle brk-warn-ic" aria-hidden="true"
                   title="<?php echo htmlspecialchars(implode(' ', $peringatan)); ?>"></i>
              <?php } ?>
            </td>
            <td class="ftl-act-cell">
              <div class="ftl-act">
                <?php
                /* Satu tombol Upload saja, untuk DUA jenis berkas. Yang mana
                   ditanyakan di jendela pemilih; keterangan "sudah ada apa"
                   dititipkan lewat data-* supaya jendelanya bisa menulis
                   "Replace" atau "Upload" sendiri tanpa query lagi. */
                $ket_stmt = $s
                    ? ($b['format'] . ' &middot; ' . htmlspecialchars($s['nama_asli']))
                    : '';
                $ket_pdf = $r['pdf']
                    ? htmlspecialchars($PDF[$a['no']]['file_name'])
                    : '';
                $patokan = brk_patokan_berkas($a);
                ?>
                <button type="button" class="ftl-mini is-approve brk-unggah"
                        data-akun="<?php echo htmlspecialchars($a['no']); ?>"
                        data-bank="<?php echo htmlspecialchars($a['bank']); ?>"
                        data-stmt="<?php echo $ket_stmt; ?>"
                        data-pdf="<?php echo $ket_pdf; ?>"
                        data-contoh="<?php echo $patokan ? htmlspecialchars($patokan['contoh']) : ''; ?>"
                        data-sebut="<?php echo $patokan ? htmlspecialchars($patokan['sebut']) : ''; ?>"
                        data-jalancsv="<?php echo $patokan ? htmlspecialchars($patokan['jalan_csv']) : ''; ?>"
                        data-jalanpdf="<?php echo $patokan ? htmlspecialchars($patokan['jalan_pdf']) : ''; ?>"><i class="fa fa-upload"></i> Upload</button>
                <?php /* Tautan unduh TIDAK ditaruh di sini: berkasnya - termasuk
                          unggahan lama - sudah bisa dibuka dari riwayat di panel
                          rincian (klik barisnya). Di kolom ini cukup satu tombol. */ ?>
              </div>
            </td>
          </tr>

          <!-- rincian, tertutup; terbuka kalau barisnya diklik -->
          <tr class="brk-rinci" data-i="<?php echo $i; ?>" style="display:none;">
            <td colspan="11">
              <div class="brk-rinci-isi">
                <?php if ($s) { ?>
                <div class="brk-rinci-grid">
                  <div><div class="brk-rinci-ki">Opening Balance</div><div class="brk-rinci-nl"><?php echo brk_uang($b['saldo_awal']); ?></div></div>
                  <div><div class="brk-rinci-ki">Total Debit</div><div class="brk-rinci-nl"><?php echo brk_uang($b['total_debit']); ?></div></div>
                  <div><div class="brk-rinci-ki">Total Credit</div><div class="brk-rinci-nl"><?php echo brk_uang($b['total_kredit']); ?></div></div>
                  <div><div class="brk-rinci-ki">Closing Balance</div><div class="brk-rinci-nl"><b><?php echo brk_uang($b['saldo_akhir']); ?></b></div></div>
                  <div><div class="brk-rinci-ki">Rows Read</div><div class="brk-rinci-nl"><?php echo (int) $b['jumlah_baris']; ?></div></div>
                  <div><div class="brk-rinci-ki">File Period</div><div class="brk-rinci-nl"><?php echo htmlspecialchars((string) $b['tgl_awal']); ?> &rarr; <?php echo htmlspecialchars((string) $b['tgl_akhir']); ?></div></div>
                  <div><div class="brk-rinci-ki">Bank COA</div><div class="brk-rinci-nl"><?php echo htmlspecialchars($a['coa'] . ' · ' . $a['coa_nama']); ?></div></div>
                  <div><div class="brk-rinci-ki">Uploaded</div><div class="brk-rinci-nl"><?php echo htmlspecialchars($s['waktu'] . ' · ' . $s['oleh']); ?></div></div>
                </div>

                <?php /* Dua baris keterangan yang dulu di sini - hitungan
                          "awal + kredit - debit = akhir" dan "saldo akhir
                          dibaca dari ..." - sengaja tidak ditampilkan lagi
                          (pemakai: "keterangan ini hide saja"). Datanya tetap
                          tersimpan di berkas .json, jadi kalau suatu saat ada
                          angka yang meleset, asal-usulnya masih bisa dilacak
                          tanpa mengunggah ulang. Peringatan (kuning) TIDAK
                          ikut disembunyikan - itu perlu dilihat. */ ?>
                <?php foreach ($peringatan as $w) { ?>
                <div class="brk-rinci-cat" style="color:#8a5a00;">
                  <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <?php echo htmlspecialchars($w); ?>
                </div>
                <?php } ?>

                <?php } else { ?>
                  <div class="text-muted" style="font-size:12px;">No statement file has been uploaded for this account yet.</div>
                <?php } ?>

                <?php
                /* ---- Riwayat unggah ----
                   Dua sisi, dua sumber: mutasi dari berkas .riwayat.json, dan
                   e-statement dari b_estatement (tiap unggahan di sana memang
                   menambah baris, tidak menimpa). Berkas lama tetap bisa
                   dibuka - itu yang membuktikan apa yang dipakai waktu itu. */
                $riw_stmt = brk_riwayat($kode, $a['no']);
                $riw_pdf  = isset($PDF_RIW[$a['no']]) ? $PDF_RIW[$a['no']] : array();

                if (count($riw_stmt) || count($riw_pdf)) { ?>
                <div class="brk-riwayat">
                  <?php if (count($riw_stmt)) { ?>
                  <div>
                    <div class="brk-rinci-ki">Statement uploads (<?php echo count($riw_stmt); ?>)</div>
                    <?php foreach ($riw_stmt as $n => $h) { ?>
                      <div class="brk-riw-baris<?php echo $n ? '' : ' is-kini'; ?>">
                        <span class="brk-riw-ic is-biru"><i class="fa fa-table" aria-hidden="true"></i></span>
                        <span class="brk-riw-isi">
                          <span class="brk-riw-nama" title="<?php echo htmlspecialchars($h['nama_asli']); ?>"><?php echo htmlspecialchars($h['nama_asli']); ?></span>
                          <span class="brk-riw-meta">
                            <?php echo htmlspecialchars($h['waktu']); ?> &middot; <?php echo htmlspecialchars($h['oleh']); ?>
                            &middot; <span class="brk-fmt"><?php echo htmlspecialchars($h['format']); ?></span>
                          </span>
                        </span>
                        <?php if ($n === 0) { ?><span class="brk-riw-kini">in use</span><?php } ?>
                        <a class="ftl-mini is-info" target="_blank"
                           href="file_recon/<?php echo rawurlencode($kode) . '/berkas/' . rawurlencode(basename($h['berkas'])); ?>"><i class="fa fa-download"></i> Download</a>
                      </div>
                    <?php } ?>
                  </div>
                  <?php } ?>

                  <?php if (count($riw_pdf)) { ?>
                  <div>
                    <div class="brk-rinci-ki">E-Statement uploads (<?php echo count($riw_pdf); ?>)</div>
                    <?php foreach ($riw_pdf as $n => $h) { ?>
                      <div class="brk-riw-baris<?php echo $n ? '' : ' is-kini'; ?>">
                        <span class="brk-riw-ic is-merah"><i class="fa fa-file-pdf-o" aria-hidden="true"></i></span>
                        <span class="brk-riw-isi">
                          <span class="brk-riw-nama" title="<?php echo htmlspecialchars($h['file_name']); ?>"><?php echo htmlspecialchars($h['file_name']); ?></span>
                          <span class="brk-riw-meta">
                            <?php echo htmlspecialchars($h['created_date']); ?> &middot; <?php echo htmlspecialchars($h['created_user']); ?>
                          </span>
                        </span>
                        <?php if ($n === 0) { ?><span class="brk-riw-kini">in use</span><?php } ?>
                        <a class="ftl-mini is-pdf" target="_blank"
                           href="file_pdf/<?php echo rawurlencode($h['file_name']); ?>"><i class="fa fa-download"></i> Download</a>
                      </div>
                    <?php } ?>
                  </div>
                  <?php } ?>
                </div>
                <?php } ?>

              </div>
            </td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
    </div>

    <!-- Blok "belum ada yang diunggah" di bawah tabel sudah dibuang: tiap
         baris punya tombol Upload sendiri, jadi ajakan unggah di bawah cuma
         mengulang apa yang sudah ada di barisnya. -->

    <div class="brk-legend">
      <span><span class="brk-tanda ya"><i class="fa fa-check" aria-hidden="true"></i></span>
            &nbsp;<b>Recon</b> Ending Balance Statement = End Balance Report</span>
      <span><span class="brk-tanda ya"><i class="fa fa-check" aria-hidden="true"></i></span>
            &nbsp;<b>E-Statement</b> PDF received from the bank</span>
      <span class="ml-auto"><i class="fa fa-hand-pointer-o" aria-hidden="true"></i> click a row for details</span>
    </div>
  </div>

  <!-- ====================================================== JURNAL PINJAMAN -->
  <?php if (count($pinjaman)) { ?>
  <div class="ftl-card">
    <div class="ftl-head brk-loan-head">
      <span class="ftl-head-icon"><i class="fa fa-exchange" aria-hidden="true"></i></span>
      <div>
        <h1>Bank Loan Reclassification</h1>
        <span class="ftl-crumb">Accounts with a negative closing balance at <?php echo $tgl_akhir; ?></span>
      </div>
    </div>

    <div class="ftl-body brk-scroll">
      <?php /* Lebar kolomnya ditetapkan sendiri. Tanpa ini tabelnya melar
                mengikuti lebar layar dan sisa ruangnya dibagi asal-asalan -
                kolom angka jadi berjauhan sedangkan Account & Cur terjepit. */ ?>
      <table class="table ftl-tbl brk-loan-tbl" style="width:100%; min-width:980px;">
        <colgroup>
          <col style="width:17%">  <!-- Account -->
          <col style="width:5%">   <!-- Cur -->
          <col style="width:14%">  <!-- Closing Balance -->
          <col style="width:7%">   <!-- Rate -->
          <col style="width:14%">  <!-- Amount (IDR) -->
          <col style="width:16%">  <!-- Debit -->
          <col style="width:16%">  <!-- Credit -->
          <col style="width:11%">  <!-- Facility Used -->
        </colgroup>
        <thead>
          <tr>
            <th>Account</th>
            <th style="text-align:center;">Cur</th>
            <th class="brk-num">Closing Balance</th>
            <th class="brk-num" title="HARIAN rate of the month-end date">Rate</th>
            <th class="brk-num">Amount (IDR)</th>
            <th>Debit</th>
            <th>Credit</th>
            <th class="brk-num">Facility Used</th>
          </tr>
        </thead>
        <tbody>
        <?php $total_pinjaman = 0; foreach ($pinjaman as $p) {
              $ada_od = ($p['akun']['od'] !== null);
              if ($ada_od) { $total_pinjaman += $p['idr']; }
              $pakai = $p['akun']['limit'] > 0 ? (abs($p['saldo']) / $p['akun']['limit'] * 100) : null; ?>
          <tr style="cursor:default;">
            <td class="brk-akun"><?php echo htmlspecialchars($p['akun']['no']); ?><br>
                <span style="font-weight:400;color:#94a3b8;font-size:10.5px;"><?php echo htmlspecialchars($p['akun']['bank']); ?></span></td>
            <td style="text-align:center;"><?php echo htmlspecialchars($p['akun']['curr']); ?></td>
            <td class="brk-num"><?php echo brk_uang($p['saldo']); ?></td>
            <td class="brk-num"><?php echo ($p['akun']['curr'] === 'IDR') ? '<span class="text-muted">&ndash;</span>' : number_format($p['kurs']); ?></td>
            <td class="brk-num"><b><?php echo number_format($p['idr'], 2); ?></b></td>
            <td class="brk-loan-coa">
              <b><?php echo htmlspecialchars($p['akun']['coa']); ?></b>
              <span title="<?php echo htmlspecialchars($p['akun']['coa_nama']); ?>"><?php echo htmlspecialchars($p['akun']['coa_nama']); ?></span>
            </td>
            <td class="brk-loan-coa">
              <?php if ($ada_od) { ?>
                <b><?php echo htmlspecialchars($p['akun']['od']); ?></b>
                <span title="<?php echo htmlspecialchars($p['akun']['od_nama']); ?>"><?php echo htmlspecialchars($p['akun']['od_nama']); ?></span>
              <?php } else { ?>
                <b style="color:#b3312c;">&ndash;</b>
                <span style="color:#b3312c;">no overdraft COA in master</span>
              <?php } ?>
            </td>
            <td class="brk-num brk-loan-pakai">
              <?php if ($pakai === null) { echo '<span class="text-muted">&ndash;</span>'; }
                    else { echo '<b>' . number_format($pakai, 1) . '%</b><span>of '
                           . number_format($p['akun']['limit']) . ' ' . htmlspecialchars($p['akun']['curr']) . '</span>'; } ?>
            </td>
          </tr>
        <?php } ?>
        </tbody>
        <tfoot>
          <tr class="brk-loan-total">
            <th colspan="4" style="text-align:right;">Total reclassified</th>
            <th class="brk-num"><?php echo number_format($total_pinjaman, 2); ?></th>
            <th colspan="3"></th>
          </tr>
        </tfoot>
      </table>

      <div class="d-flex flex-wrap align-items-center" style="gap:10px; margin-top:12px;">
        <button type="button" class="app-btn app-btn-dark app-btn-sm" id="brk-pratinjau">
          <i class="fa fa-eye" aria-hidden="true"></i> Preview Journal
        </button>

        <?php /* Tombol pembuat jurnal hanya muncul kalau belum ada jurnalnya -
                  kalau sudah, nomornya yang ditampilkan di sebelah.

                  MATI selama rekening yang direklas belum bercentang Recon
                  ($reklas_siap). Dibuat disabled, bukan disembunyikan: kalau
                  tombolnya lenyap, pemakai menyangka menunya rusak - kalau
                  mati berikut keterangannya, ia tahu apa yang harus
                  dikerjakan dulu. Preview Journal SENGAJA tetap hidup, ia
                  cuma menampilkan dan tidak menulis apa pun. */
              if (!$JURNAL['reklas'] && !$JURNAL['balik']) { ?>
        <form method="post" action="bankrecon_jurnal.php" id="brk-form-jurnal" style="display:inline;">
          <input type="hidden" name="periode" value="<?php echo htmlspecialchars($kode); ?>">
          <button type="submit" class="app-btn app-btn-danger app-btn-sm" id="brk-buat-jurnal"
                  <?php if (!$reklas_siap) { ?>disabled title="Reconcile the account(s) below first"<?php } ?>>
            <i class="fa fa-magic" aria-hidden="true"></i> Generate Journal
          </button>
        </form>

        <?php if (!$reklas_siap) { ?>
        <span class="brk-kunci">
          <i class="fa fa-lock" aria-hidden="true"></i>
          <span>Reconcile
            <b><?php echo htmlspecialchars(implode(', ', $belum_recon)); ?></b>
            first &mdash; Ending Balance Statement must match End Balance Report.</span>
        </span>
        <?php } ?>
        <?php } ?>

        <?php
        /* Kalau jurnalnya sudah ada, nomornya yang ditampilkan - bukan kalimat
           penjelasan. Nomor itu yang dicari orang waktu membuka halaman ini. */
        foreach (array(array('reklas', 'Reclass'), array('balik', 'Reversal')) as $j) {
            $jr = $JURNAL[$j[0]];
            if ($jr) { ?>
              <span class="brk-jurnal">
                <i class="fa fa-check-circle" aria-hidden="true"></i>
                <b><?php echo htmlspecialchars($jr['no']); ?></b>
                <span><?php echo $j[1] . ' &middot; ' . date('d M Y', strtotime($jr['tgl'])); ?></span>
              </span>
        <?php } else { ?>
              <span class="brk-jurnal is-belum">
                <i class="fa fa-circle-o" aria-hidden="true"></i>
                <span><?php echo $j[1]; ?> not posted</span>
              </span>
        <?php }
        } ?>
      </div>

<!-- Keterangan panjangnya dibuang; aturan kursnya pindah jadi hover di
           judul kolom Rate. -->
    </div>
  </div>
  <?php } ?>

</div><!-- /container -->

<!-- ================================================== MODAL PILIH JENIS -->
<!-- Satu rekening punya DUA berkas yang beda sama sekali: mutasi (CSV/Excel,
     dibaca saldonya) dan rekening koran (PDF, cuma diarsipkan). Ditanya dulu
     di sini supaya tombol di barisnya tetap satu. -->
<div class="modal fade" id="brk-modal-pilih" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border:0; border-radius:14px; overflow:hidden;">
      <div class="ftl-head">
        <span class="ftl-head-icon"><i class="fa fa-cloud-upload" aria-hidden="true"></i></span>
        <div>
          <h1>Upload</h1>
          <span class="ftl-crumb" id="brk-pilih-judul"></span>
        </div>
        <button type="button" class="close ml-auto" data-dismiss="modal" style="color:#fff; opacity:.85;">&times;</button>
      </div>
      <div class="modal-body" style="background:#fafbfe;">

        <?php
        /* Sengaja <div role="button">, BUKAN <button>: app-tema.css memaksa
           SEMUA <button> di badan halaman jadi tinggi 29,5px dengan
           !important, jadi kartu setinggi ini ikut terpipihkan. Lihat catatan
           di menu-docs. */
        ?>
        <div class="brk-pilihan" role="button" tabindex="0" data-jenis="statement">
          <span class="brk-pilihan-ic is-biru"><i class="fa fa-table" aria-hidden="true"></i></span>
          <span class="brk-pilihan-teks">
            <b>Statement &mdash; CSV / Excel</b>
            <span>Downloaded from internet banking. Its closing balance is read and compared.</span>
            <span class="brk-pilihan-ada" id="brk-ada-stmt"></span>
          </span>
          <i class="fa fa-chevron-right brk-pilihan-arah" aria-hidden="true"></i>
        </div>

        <div class="brk-pilihan" role="button" tabindex="0" data-jenis="estatement">
          <span class="brk-pilihan-ic is-merah"><i class="fa fa-file-pdf-o" aria-hidden="true"></i></span>
          <span class="brk-pilihan-teks">
            <b>E-Statement &mdash; PDF</b>
            <span>The statement issued by the bank. Archived only.</span>
            <span class="brk-pilihan-ada" id="brk-ada-pdf"></span>
          </span>
          <i class="fa fa-chevron-right brk-pilihan-arah" aria-hidden="true"></i>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- ============================================================ MODAL UNGGAH -->
<div class="modal fade" id="brk-modal-unggah" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <form method="post" action="bankrecon_unggah.php" enctype="multipart/form-data" id="brk-form-unggah">
      <input type="hidden" name="periode" value="<?php echo htmlspecialchars($kode); ?>">
      <input type="hidden" name="jenis" id="brk-jenis" value="statement">
      <input type="hidden" name="akun" id="brk-pilih-akun" value="">
      <div class="modal-content" style="border:0; border-radius:14px; overflow:hidden;">
        <div class="ftl-head" id="brk-unggah-head">
          <span class="ftl-head-icon"><i class="fa fa-cloud-upload" aria-hidden="true"></i></span>
          <div>
            <h1 id="brk-unggah-judul">Upload Statement</h1>
            <span class="ftl-crumb" id="brk-unggah-sub"></span>
          </div>
          <button type="button" class="close ml-auto" data-dismiss="modal" style="color:#fff; opacity:.85;">&times;</button>
        </div>
        <div class="modal-body" style="background:#fafbfe;">

          <div class="form-group mb-2">
            <label class="form-label"><b id="brk-berkas-label">Statement File</b></label>

            <?php
            /* Isian berkas bawaan peramban ("Choose File | No file chosen")
               tidak bisa diberi gaya sama sekali, jadi yang terlihat adalah
               <label> di bawah ini; isian aslinya disembunyikan di belakangnya.

               Isian aslinya TIDAK dipasangi required: isian yang tersembunyi
               tidak bisa disorot peramban, dan Chrome menolak mengirim formulir
               dgn pesan "invalid form control is not focusable" - diam, tanpa
               keterangan apa pun di layar. Jadi pemeriksaannya di JS. */
            ?>
            <label class="brk-drop" for="brk-berkas" id="brk-drop">
              <span class="brk-drop-ic"><i class="fa fa-cloud-upload" aria-hidden="true"></i></span>
              <span class="brk-drop-teks">
                <b id="brk-drop-judul">Choose a file</b>
                <span id="brk-drop-sub">or drag it here</span>
              </span>
              <i class="fa fa-folder-open-o brk-drop-arah" aria-hidden="true"></i>
            </label>
            <input type="file" name="berkas" id="brk-berkas" class="brk-berkas-asli">

            <?php /* Patokan berkas - lihat brk_patokan_berkas(). Nama berkasnya
                      hanya dipatok untuk unggahan mutasi (e-statement bentuknya
                      cuma satu), tetapi JALAN UNDUH-nya ditampilkan di dua-duanya. */ ?>
            <div class="brk-patokan" id="brk-patokan" style="display:none;">
              <i class="fa fa-info-circle" aria-hidden="true"></i>
              <span>
                <b id="brk-patokan-contoh"></b>
                <span id="brk-patokan-sebut"></span>
                <span class="brk-jalan" id="brk-jalan" style="display:none;">
                  <span class="brk-jalan-ki">Where to download it</span>
                  <span class="brk-jalan-isi" id="brk-jalan-isi"></span>
                </span>
              </span>
            </div>
          </div>

          <div class="alert alert-warning py-2 px-3 mb-0" id="brk-timpa" style="font-size:11.5px; display:none;">
            <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
            <span id="brk-timpa-teks"></span>
          </div>

        </div>
        <div class="modal-footer" style="border-top:1px solid #eef2f7;">
          <button type="button" class="app-btn app-btn-light app-btn-sm" id="brk-kembali">
            <i class="fa fa-arrow-left" aria-hidden="true"></i> Back
          </button>
          <button type="submit" class="app-btn app-btn-primary app-btn-sm">
            <i class="fa fa-upload" aria-hidden="true"></i> <span id="brk-kirim-teks">Upload &amp; Read</span>
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- ============================================================ MODAL JURNAL -->
<?php if (count($pinjaman)) { ?>
<div class="modal fade" id="brk-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border:0; border-radius:14px; overflow:hidden;">
      <div class="ftl-head brk-loan-head">
        <span class="ftl-head-icon"><i class="fa fa-file-text-o" aria-hidden="true"></i></span>
        <div>
          <h1>Journal Preview</h1>
          <span class="ftl-crumb">Bank Loan Reclassification &mdash; <?php echo $bulan_ini; ?></span>
        </div>
        <button type="button" class="close ml-auto" data-dismiss="modal" style="color:#fff; opacity:.85;">&times;</button>
      </div>
      <div class="modal-body" style="background:#fafbfe;">

        <?php
        /* Tanggalnya memakai AKHIR BULAN yang sebenarnya, bukan $tgl_akhir
           yang dipotong hari ini - jurnal reklas memang bertanggal akhir
           bulan walaupun bulannya belum habis. */
        $blok = array(
          array('judul' => 'Reclass',  'tgl' => date('d M Y', strtotime($akhir_bulan_penuh)),
                'balik' => false, 'j' => $JURNAL['reklas']),
          array('judul' => 'Reversal', 'tgl' => date('d M Y', strtotime($akhir_bulan_penuh . ' +1 day')),
                'balik' => true,  'j' => $JURNAL['balik']),
        );
        foreach ($blok as $bl) { ?>
          <div class="mb-3">
            <div class="brk-blok-judul">
              <span><?php echo $bl['judul'] . ' &mdash; ' . $bl['tgl']; ?></span>
              <?php /* Nomor jurnalnya kalau memang sudah terbentuk - itu yang
                        dicari orang waktu membuka pratinjau ini. */
                    if ($bl['j']) { ?>
                <span class="brk-jurnal">
                  <i class="fa fa-check-circle" aria-hidden="true"></i>
                  <b><?php echo htmlspecialchars($bl['j']['no']); ?></b>
                  <span><?php echo htmlspecialchars($bl['j']['status']); ?></span>
                </span>
              <?php } else { ?>
                <span class="brk-jurnal is-belum">
                  <i class="fa fa-circle-o" aria-hidden="true"></i>
                  <span>not posted</span>
                </span>
              <?php } ?>
            </div>
            <table class="table ftl-tbl" style="width:100%;">
              <thead><tr><th>COA</th><th>Account Name</th><th class="brk-num">Debit</th><th class="brk-num">Credit</th></tr></thead>
              <tbody>
              <?php $td = 0; $tk = 0;
                    foreach ($pinjaman as $p) {
                        if ($p['akun']['od'] === null) { continue; }
                        $pasang = array(
                          array($p['akun']['coa'], $p['akun']['coa_nama'], !$bl['balik']),
                          array($p['akun']['od'],  $p['akun']['od_nama'],  $bl['balik']),
                        );
                        foreach ($pasang as $g) {
                            $debit = $g[2];
                            if ($debit) { $td += $p['idr']; } else { $tk += $p['idr']; } ?>
                  <tr style="cursor:default;">
                    <td class="brk-akun"><?php echo htmlspecialchars($g[0]); ?></td>
                    <td><?php echo htmlspecialchars($g[1]); ?></td>
                    <td class="brk-num"><?php echo $debit ? number_format($p['idr'], 2) : ''; ?></td>
                    <td class="brk-num"><?php echo $debit ? '' : number_format($p['idr'], 2); ?></td>
                  </tr>
              <?php     }
                    } ?>
              </tbody>
              <tfoot><tr>
                <th colspan="2" style="text-align:right;background:#f8fafc;color:#1e3a8a;">Total</th>
                <th class="brk-num" style="background:#f8fafc;color:#1e3a8a;"><?php echo number_format($td, 2); ?></th>
                <th class="brk-num" style="background:#f8fafc;color:#1e3a8a;"><?php echo number_format($tk, 2); ?></th>
              </tr></tfoot>
            </table>
          </div>
        <?php } ?>

      </div>
      <div class="modal-footer" style="border-top:1px solid #eef2f7;">
        <button type="button" class="app-btn app-btn-light app-btn-sm" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php } ?>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script language="JavaScript" src="../css/4.1.1/bootstrap-datepicker.js"></script>
<script language="JavaScript" src="../css/4.1.1/sweetalert2@11.js"></script>

<script>
var BRK_BULAN = <?php echo json_encode($bulan_ini); ?>;

<?php
/* Isi kotak konfirmasi jurnal: tanggal, jumlah, dan - kalau bulannya belum
   habis - peringatan bahwa saldonya baru saldo sampai hari ini. */
$j_total = 0;
foreach ($pinjaman as $p) { if ($p['akun']['od'] !== null) { $j_total += $p['idr']; } }
$j_tutup = ($akhir_bulan_penuh < date('Y-m-d'));
$j_ringkas = '<div style="text-align:left;font-size:13px;line-height:1.7;">'
   . '<b>' . date('d M Y', strtotime($akhir_bulan_penuh)) . '</b> &nbsp;Dr bank / Cr overdraft<br>'
   . '<b>' . date('d M Y', strtotime($akhir_bulan_penuh . ' +1 day')) . '</b> &nbsp;reversal<br>'
   . 'Amount: <b>' . number_format($j_total, 2) . '</b> each<br>'
   . 'Both are posted straight away (status Post).';
if (!$j_tutup) {
    $j_ringkas .= '<br><br><span style="color:#b3312c;">This month has not closed yet &mdash; '
       . 'the amount is the balance as of today, not the month-end balance.</span>';
}
$j_ringkas .= '</div>';
?>
var BRK_JURNAL = { ringkas: <?php echo json_encode($j_ringkas); ?>, tutup: <?php echo $j_tutup ? 'true' : 'false'; ?> };

$(function () {

    /* ---- Period: kalender bulan-tahun ----
       minViewMode 'months' = kalendernya berhenti di tingkat bulan, tanggalnya
       tidak pernah muncul. endDate hari ini membuat bulan yang belum datang
       tidak bisa dipilih - belum ada datanya. */
    var $bulan = $('#brk-periode-tulis');
    $bulan.datepicker({
        format: 'MM yyyy',
        startView: 'months',
        minViewMode: 'months',
        autoclose: true,
        endDate: new Date()
    });

    // Ikon kalender di sebelahnya ikut membuka, dan ikut menyala saat terbuka.
    $('.brk-bulan-ic').on('click', function () { $bulan.datepicker('show'); });
    $bulan.on('show',  function () { $('.brk-bulan-grup').addClass('is-buka'); });
    $bulan.on('hide',  function () { $('.brk-bulan-grup').removeClass('is-buka'); });

    /* Memilih bulan HANYA mengisi kodenya, halamannya belum dimuat ulang -
       yang memuat ulang tombol Search. Dulu langsung terkirim, tapi jadi
       tidak bisa mengganti bulan dan bank sekaligus: begitu bulannya dipilih
       halamannya sudah pergi duluan. */
    $bulan.on('changeDate', function (e) {
        var d = e.date;
        if (!d) { return; }
        $('#brk-periode').val(d.getFullYear() + ('0' + (d.getMonth() + 1)).slice(-2) + '01');
    });

    // Saringan Account & Status: kerjanya di sisi layar saja, barisnya sedikit.
    function brkSaring() {
        var akun = $('#brk-akun').val(), st = $('#brk-status').val();
        $('.brk-row').each(function () {
            var tampil = (!akun || String($(this).data('akun')) === akun) &&
                         (!st   || $(this).data('st')   === st);
            $(this).toggle(tampil);
            if (!tampil) { $('.brk-rinci[data-i="' + $(this).data('i') + '"]').hide(); }
        });
    }
    $('#brk-akun, #brk-status').on('change', brkSaring);

    // Klik baris = buka/tutup rincian. Tombol & tautan di kolom Action
    // dikecualikan, kalau tidak menekan tombol ikut membuka rinciannya.
    $('.brk-row').on('click', function (e) {
        if ($(e.target).closest('.ftl-act').length) { return; }
        var i = $(this).data('i');
        $('.brk-rinci[data-i="' + i + '"]').toggle();
        $(this).find('.brk-kar').toggleClass('fa-chevron-right fa-chevron-down');
    });

    /* ---- Unggah: pilih jenis dulu, baru pilih berkas ----
       Baris yang sedang dikerjakan disimpan di sini supaya jendela kedua tahu
       rekening mana dan sudah ada berkas apa, tanpa query lagi. */
    var brkBaris = { akun: '', bank: '', stmt: '', pdf: '', contoh: '', sebut: '' };

    $('.brk-unggah').on('click', function (e) {
        e.stopPropagation();
        var $b = $(this);
        brkBaris = {
            akun: String($b.data('akun') || ''),
            bank: String($b.data('bank') || ''),
            stmt: String($b.data('stmt') || ''),
            pdf:  String($b.data('pdf')  || ''),
            contoh: String($b.data('contoh') || ''),
            sebut:  String($b.data('sebut')  || ''),
            jalanCsv: String($b.data('jalancsv') || ''),
            jalanPdf: String($b.data('jalanpdf') || '')
        };

        $('#brk-pilih-judul').text(brkBaris.bank + ' · ' + brkBaris.akun + ' · ' + BRK_BULAN);

        // .text(), BUKAN .html(): isinya nama berkas dari pemakai.
        $('#brk-ada-stmt').text(brkBaris.stmt
            ? 'Already uploaded: ' + brkBaris.stmt + ' — uploading again replaces it.' : '');
        $('#brk-ada-pdf').text(brkBaris.pdf
            ? 'Already uploaded: ' + brkBaris.pdf + ' — uploading again replaces it.' : '');

        $('#brk-modal-pilih').modal('show');
    });

    // role="button" perlu dilayani papan ketik sendiri - <div> tidak menekan
    // sendiri waktu ditekan Enter/Spasi seperti <button>.
    $('.brk-pilihan').on('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32) {
            e.preventDefault();
            $(this).trigger('click');
        }
    });

    // Pilihan jenis -> siapkan jendela unggahnya sesuai jenis yang dipilih.
    $('.brk-pilihan').on('click', function () {
        var jenis = $(this).data('jenis');
        var pdf = (jenis === 'estatement');
        var ada = pdf ? brkBaris.pdf : brkBaris.stmt;

        $('#brk-jenis').val(jenis);
        $('#brk-pilih-akun').val(brkBaris.akun);
        $('#brk-unggah-judul').text(pdf ? 'Upload E-Statement' : 'Upload Statement');
        $('#brk-unggah-sub').text(brkBaris.bank + ' · ' + brkBaris.akun + ' · ' + BRK_BULAN);
        $('#brk-berkas-label').text(pdf ? 'E-Statement File (PDF)' : 'Statement File');
        $('#brk-kirim-teks').html(pdf ? 'Upload' : 'Upload &amp; Read');

        $('#brk-berkas').val('').attr('accept', pdf ? '.pdf' : '.csv,.txt,.xls,.xlsx,.sta,.dat');
        brkKosongkanDrop(pdf ? 'PDF' : 'the file named below');

        /* Nama berkas hanya dipatok untuk mutasi - e-statement bentuknya cuma
           satu. Jalan unduhnya ada untuk dua-duanya, dan untuk e-statement
           justru itu satu-satunya keterangan yang bisa diberikan. */
        var adaNama = (!pdf && brkBaris.contoh !== '');
        var jalan   = pdf ? brkBaris.jalanPdf : brkBaris.jalanCsv;

        $('#brk-patokan').toggle(adaNama || jalan !== '');
        $('#brk-patokan-contoh').toggle(adaNama).text(brkBaris.contoh);
        $('#brk-patokan-sebut').text(
            pdf ? (brkBaris.bank + ' · E-Statement (PDF)')
                : (adaNama ? (brkBaris.bank + ' · ' + brkBaris.sebut) : ''));

        // .text(), bukan .html(): isinya label menu bank, bukan markah.
        $('#brk-jalan').toggle(jalan !== '');
        $('#brk-jalan-isi').text(jalan);

        $('#brk-timpa').toggle(!!ada);
        $('#brk-timpa-teks').text(ada ? ('This replaces the file already uploaded: ' + ada) : '');

        $('#brk-modal-pilih').modal('hide');
        $('#brk-modal-unggah').modal('show');
    });

    // Back = kembali ke pilihan jenis, bukan menutup semuanya.
    $('#brk-kembali').on('click', function () {
        $('#brk-modal-unggah').modal('hide');
        $('#brk-modal-pilih').modal('show');
    });

    $('#brk-pratinjau').on('click', function () { $('#brk-modal').modal('show'); });

    /* Membuat jurnal = menulis ke basis data dan langsung ber-status Post,
       jadi ditanya dulu dengan angka & tanggalnya ditulis apa adanya. */
    $('#brk-form-jurnal').on('submit', function (e) {
        e.preventDefault();
        var f = this;
        Swal.fire({
            icon: BRK_JURNAL.tutup ? 'question' : 'warning',
            title: 'Post loan reclassification?',
            html: BRK_JURNAL.ringkas,
            showCancelButton: true,
            confirmButtonText: 'Yes, post it',
            confirmButtonColor: '#b3312c',
            cancelButtonText: 'Cancel'
        }).then(function (h) {
            if (!h.isConfirmed) { return; }
            $('#brk-buat-jurnal').prop('disabled', true)
                .html('<i class="fa fa-spinner fa-spin"></i> Posting…');
            f.submit();
        });
    });

    /* ---- Area pilih berkas ----
       Yang terlihat <label class="brk-drop">; isian berkas aslinya ada di
       belakangnya. Label-nya ber-for="brk-berkas", jadi diklik di mana pun
       kotaknya, jendela pilih berkas tetap terbuka - tidak perlu JS. */
    function brkUkuran(b) {
        if (b < 1024) { return b + ' B'; }
        if (b < 1024 * 1024) { return (b / 1024).toFixed(1) + ' KB'; }
        return (b / 1024 / 1024).toFixed(1) + ' MB';
    }

    // Dipakai juga waktu jendelanya baru dibuka, supaya tidak menyisakan nama
    // berkas dari unggahan sebelumnya.
    function brkKosongkanDrop(jenisTeks) {
        $('#brk-drop').removeClass('is-isi');
        $('#brk-drop-judul').text('Choose a file');
        $('#brk-drop-sub').text(jenisTeks || 'or drag it here');
    }

    function brkTampilBerkas() {
        var f = $('#brk-berkas')[0].files;
        if (!f || !f.length) { return; }
        $('#brk-drop').addClass('is-isi');
        $('#brk-drop-judul').text(f[0].name);
        $('#brk-drop-sub').text(brkUkuran(f[0].size) + ' · click to change');
    }
    $('#brk-berkas').on('change', brkTampilBerkas);

    // Seret & lepas: berkas unduhan bank biasanya masih ada di bilah unduhan
    // peramban, jadi lebih cepat diseret daripada dicari lagi di folder.
    $('#brk-drop').on('dragover dragenter', function (e) {
        e.preventDefault(); e.stopPropagation();
        $(this).addClass('is-seret');
    }).on('dragleave dragend drop', function (e) {
        e.preventDefault(); e.stopPropagation();
        $(this).removeClass('is-seret');
    }).on('drop', function (e) {
        var dt = e.originalEvent.dataTransfer;
        if (dt && dt.files && dt.files.length) {
            $('#brk-berkas')[0].files = dt.files;
            brkTampilBerkas();
        }
    });

    /* Berkas unduhan bank bisa agak besar; tombolnya dikunci supaya tidak
       terkirim dua kali. Isian berkasnya sengaja TIDAK ber-required (isian
       tersembunyi tidak bisa disorot peramban), jadi diperiksa di sini. */
    $('#brk-form-unggah').on('submit', function (e) {
        var f = $('#brk-berkas')[0].files;
        if (!f || !f.length) {
            e.preventDefault();
            Swal.fire({ icon: 'info', title: 'No file selected',
                        text: 'Choose the file to upload first.',
                        confirmButtonColor: '#1d4ed8' });
            return;
        }
        var pdf = ($('#brk-jenis').val() === 'estatement');
        $(this).find('button[type="submit"]')
               .prop('disabled', true)
               .html('<i class="fa fa-spinner fa-spin"></i> ' + (pdf ? 'Uploading…' : 'Reading…'));
    });

});
</script>

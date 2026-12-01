<?php
/* ===========================================================================
   Pembaca berkas mutasi bank - dipakai menu Bank Reconciliation.

   Satu pintu: bankrecon_baca($path). Jenis berkasnya dikenali dari ISI, bukan
   dari nama berkas - supaya berkas yang sudah di-rename orang tetap terbaca.

   Yang dikembalikan selalu bentuk yang sama, apa pun banknya:
     format        kode jenis berkas (mis. BCA-CSV)
     rekening      angka nomor rekening yang tertulis di dalam berkas
     saldo_awal    saldo pembuka periode (null kalau berkasnya tidak memuat)
     saldo_akhir   <- ini yang dipakai rekonsiliasi
     total_debit / total_kredit / jumlah_baris
     tgl_awal / tgl_akhir
     sumber        kalimat pendek: saldo akhir itu diambil dari mana
     pesan         kalau gagal, alasannya
   =========================================================================== */

/* Ubah tulisan angka bank jadi angka. Bank menulis macam-macam:
   "1,959,417,875.01" / "-412,445.78" / ".00" / "(1.234,56)" */
function bankrecon_angka($t)
{
    $t = trim((string) $t);
    if ($t === '' || $t === '-') return null;
    $minus = false;
    if (strpos($t, '(') !== false && strpos($t, ')') !== false) $minus = true;  // (123) = negatif
    $t = str_replace(array('(', ')', ' ', "\xc2\xa0"), '', $t);
    if (substr($t, 0, 1) === '-') { $minus = true; $t = substr($t, 1); }
    $t = preg_replace('/[^0-9.,]/', '', $t);
    if ($t === '') return null;
    // Pemisah desimal = tanda baca TERAKHIR kalau diikuti 1-2 digit; sisanya pemisah ribuan.
    $pos = max(strrpos($t, '.'), strrpos($t, ','));
    if ($pos !== false && strlen($t) - $pos - 1 <= 2 && strlen($t) - $pos - 1 >= 1) {
        $utuh = preg_replace('/[^0-9]/', '', substr($t, 0, $pos));
        $pecah = preg_replace('/[^0-9]/', '', substr($t, $pos + 1));
        $n = (float) ($utuh . '.' . $pecah);
    } else {
        $n = (float) preg_replace('/[^0-9]/', '', $t);
    }
    return $minus ? -$n : $n;
}

/* Nomor rekening dibandingkan sebagai angka saja: "008-998-1982" = "0089981982",
   dan nol di depan diabaikan (BRI menulis 13201001623307 utk 013201001623307). */
function bankrecon_norek($t)
{
    $d = preg_replace('/[^0-9]/', '', (string) $t);
    return ltrim($d, '0');
}

function bankrecon_tanggal($t)
{
    $t = trim((string) $t);
    if ($t === '') return null;
    foreach (array('d/m/Y H:i:s', 'd/m/Y', 'd/m/y H.i.s', 'd/m/y', 'd M Y H:i:s', 'd M Y', 'Y-m-d H:i:s', 'Y-m-d') as $f) {
        $d = DateTime::createFromFormat($f, $t);
        // Dicocokkan balik: "01/10/26" lolos juga oleh pola 'd/m/Y' dan jadi
        // tahun 26, bukan 2026. Kalau hasilnya ditulis ulang tidak sama persis
        // dengan tulisan aslinya, berarti polanya salah.
        if ($d !== false && $d->format($f) === $t) return $d->format('Y-m-d');
    }
    $ts = strtotime($t);
    return $ts ? date('Y-m-d', $ts) : null;
}

function bankrecon_kosong()
{
    return array('ok' => false, 'format' => null, 'rekening' => null, 'saldo_awal' => null,
                 'saldo_akhir' => null, 'total_debit' => null, 'total_kredit' => null,
                 'jumlah_baris' => 0, 'tgl_awal' => null, 'tgl_akhir' => null,
                 'sumber' => null, 'pesan' => null);
}

// --------------------------------------------------------------------------
function bankrecon_baca($path)
{
    $h = bankrecon_kosong();
    if (!is_file($path)) { $h['pesan'] = 'Berkas tidak ditemukan.'; return $h; }

    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $awal = (string) file_get_contents($path, false, null, 0, 4096);

    // .xls BIFF selalu diawali tanda tangan OLE2 ini.
    if (substr($awal, 0, 4) === "\xD0\xCF\x11\xE0") return bankrecon_xls($path);
    if ($ext === 'xls' || $ext === 'xlsx')          return bankrecon_xls($path);
    if (strpos($awal, ':62F:') !== false)           return bankrecon_mt940($path);
    if (strpos($awal, ':61:') !== false)            return bankrecon_mt942($path);
    // BNI "Text": lebar tetap, tiap baris diawali nomor rekening + mata uang.
    if (preg_match('/^\d{8,}\s[A-Z]{3}\d{2}\/\d{2}\/\d{4}/m', $awal)) return bankrecon_bni_teks($path);
    return bankrecon_csv($path, $awal);
}

// ------------------------------------------------------------------ CSV ---
function bankrecon_csv($path, $awal)
{
    $h = bankrecon_kosong();

    if (strpos($awal, 'SALDO_AKHIR_MUTASI') !== false)                 return bankrecon_bri($path);
    if (stripos($awal, 'Company ID') === 0 || strpos($awal, 'Ledger Balance') !== false) return bankrecon_cimb($path);
    if (strpos($awal, '"Tanggal","Keterangan"') !== false)             return bankrecon_bca($path);
    if (strpos($awal, 'Post Date,Value Date,Branch,Journal No.') !== false) return bankrecon_bni_csv($path);

    $h['pesan'] = 'Jenis berkas belum dikenali. Pastikan berkasnya hasil unduhan dari internet banking, bukan hasil edit di Excel.';
    return $h;
}

/* BCA - saldo akhir ada di kaki berkas, berlabel "Saldo Akhir :".
   Nomor rekening TIDAK ada di dalam berkas, hanya di nama berkasnya. */
function bankrecon_bca($path)
{
    $h = bankrecon_kosong();
    $h['format'] = 'BCA-CSV';
    $h['sumber'] = 'The "Saldo Akhir :" label in the file footer';
    // Nomor rekening tidak ditulis di dalam berkas BCA, hanya di nama berkasnya:
    // MutasiRekening_0089981982_Okt2026_251126102439.csv
    if (preg_match('/MutasiRekening_(\d+)_/i', basename($path), $m)) $h['rekening'] = bankrecon_norek($m[1]);

    $fh = fopen($path, 'r');
    $baris = 0;
    while (($r = fgetcsv($fh)) !== false) {
        if (!$r || count($r) < 2) continue;
        $label = strtolower(trim($r[0]));
        if (strpos($label, 'saldo awal') === 0)   { $h['saldo_awal']   = bankrecon_angka($r[1]); continue; }
        if (strpos($label, 'saldo akhir') === 0)  { $h['saldo_akhir']  = bankrecon_angka($r[1]); continue; }
        if (strpos($label, 'total kredit') === 0) { $h['total_kredit'] = bankrecon_angka($r[1]); continue; }
        if (strpos($label, 'total debit') === 0)  { $h['total_debit']  = bankrecon_angka($r[1]); continue; }
        $tgl = bankrecon_tanggal($r[0]);
        if ($tgl !== null && count($r) >= 6) {
            $baris++;
            if ($h['tgl_awal'] === null) $h['tgl_awal'] = $tgl;
            $h['tgl_akhir'] = $tgl;
        }
    }
    fclose($fh);
    $h['jumlah_baris'] = $baris;
    $h['ok'] = ($h['saldo_akhir'] !== null);
    if (!$h['ok']) $h['pesan'] = 'Baris "Saldo Akhir :" tidak ada di berkas ini.';
    return $h;
}

/* BRI - tidak ada kaki berkas; saldo akhir = kolom SALDO_AKHIR_MUTASI baris
   TERAKHIR, dan saldo awal = SALDO_AWAL_MUTASI baris PERTAMA. */
function bankrecon_bri($path)
{
    $h = bankrecon_kosong();
    $h['format'] = 'BRI-CSV';
    $h['sumber'] = 'The SALDO_AKHIR_MUTASI column on the last row';

    $fh = fopen($path, 'r');
    $judul = fgetcsv($fh);
    $k = array_flip(array_map('trim', $judul));
    $debit = 0; $kredit = 0; $baris = 0;
    while (($r = fgetcsv($fh)) !== false) {
        if (!$r || count($r) < count($judul) - 2) continue;
        if (trim($r[0]) === '') continue;
        $baris++;
        if ($h['rekening'] === null && isset($k['NOREK'])) $h['rekening'] = bankrecon_norek($r[$k['NOREK']]);
        if ($baris === 1 && isset($k['SALDO_AWAL_MUTASI'])) $h['saldo_awal'] = bankrecon_angka($r[$k['SALDO_AWAL_MUTASI']]);
        if (isset($k['SALDO_AKHIR_MUTASI'])) $h['saldo_akhir'] = bankrecon_angka($r[$k['SALDO_AKHIR_MUTASI']]);
        if (isset($k['MUTASI_DEBET']))  $debit  += (float) bankrecon_angka($r[$k['MUTASI_DEBET']]);
        if (isset($k['MUTASI_KREDIT'])) $kredit += (float) bankrecon_angka($r[$k['MUTASI_KREDIT']]);
        $tgl = isset($k['TGL_TRAN']) ? bankrecon_tanggal($r[$k['TGL_TRAN']]) : null;
        if ($tgl !== null) { if ($h['tgl_awal'] === null) $h['tgl_awal'] = $tgl; $h['tgl_akhir'] = $tgl; }
    }
    fclose($fh);
    $h['jumlah_baris'] = $baris;
    $h['total_debit'] = $debit;
    $h['total_kredit'] = $kredit;
    $h['ok'] = ($h['saldo_akhir'] !== null);
    if (!$h['ok']) $h['pesan'] = 'Tidak ada baris transaksi, saldo akhir tidak bisa ditentukan.';
    return $h;
}

/* CIMB - urutannya TERBALIK (terbaru di atas), jadi saldo akhir = kolom
   Balance baris transaksi PERTAMA.
   Awas: "Ledger Balance" di kepala berkas itu saldo pada hari mengunduh,
   BUKAN saldo akhir periode - jangan dipakai. */
function bankrecon_cimb($path)
{
    $h = bankrecon_kosong();
    $h['format'] = 'CIMB-CSV';
    $h['sumber'] = 'The Balance column on the TOP transaction row (this file is in reverse order)';

    $fh = fopen($path, 'r');
    $k = null; $debit = 0; $kredit = 0; $baris = 0; $saldo_terbawah = null;
    while (($r = fgetcsv($fh)) !== false) {
        if (!$r) continue;
        if ($k === null) {
            if (isset($r[0]) && trim($r[0]) === 'Account No.' && isset($r[1])) $h['rekening'] = bankrecon_norek($r[1]);
            if (isset($r[0]) && trim($r[0]) === 'Post Date') $k = array_flip(array_map('trim', $r));
            continue;
        }
        if (count($r) < 8 || trim($r[0]) === '' || stripos($r[0], 'Generated By') === 0) continue;
        $tgl = bankrecon_tanggal($r[$k['Post Date']]);
        if ($tgl === null) continue;
        $baris++;
        $saldo = bankrecon_angka($r[$k['Balance']]);
        if ($baris === 1) { $h['saldo_akhir'] = $saldo; $h['tgl_akhir'] = $tgl; }
        $saldo_terbawah = $saldo;
        $h['tgl_awal'] = $tgl;
        $debit  += (float) bankrecon_angka($r[$k['Debit Amount']]);
        $kredit += (float) bankrecon_angka($r[$k['Credit Amount']]);
    }
    fclose($fh);
    $h['jumlah_baris'] = $baris;
    $h['total_debit'] = $debit;
    $h['total_kredit'] = $kredit;
    // Saldo awal tidak ditulis di berkas CIMB - dihitung balik dari totalnya.
    if ($h['saldo_akhir'] !== null) $h['saldo_awal'] = $h['saldo_akhir'] + $debit - $kredit;
    $h['ok'] = ($h['saldo_akhir'] !== null);
    if (!$h['ok']) $h['pesan'] = 'Tidak ada baris transaksi, saldo akhir tidak bisa ditentukan.';
    return $h;
}

/* BNI Transaction Inquiry - berkas ini TIDAK punya kolom saldo sama sekali,
   hanya Debit & Kredit. Saldo akhirnya dihitung:
       saldo akhir = saldo awal + kredit - debit
   Saldo awalnya tidak ada di berkas, jadi harus diisi pemanggil (dari hasil
   rekonsiliasi bulan sebelumnya). Lihat bankrecon_lengkapi_saldo_awal(). */
function bankrecon_bni_csv($path)
{
    $h = bankrecon_kosong();
    $h['format'] = 'BNI-CSV';
    $h['sumber'] = 'Calculated: opening + total credit - total debit (this file has no balance column)';

    $fh = fopen($path, 'r');
    fgetcsv($fh);
    $debit = 0; $kredit = 0; $baris = 0;
    while (($r = fgetcsv($fh)) !== false) {
        if (!$r || count($r) < 7 || trim($r[0]) === '') continue;
        $baris++;
        $debit  += (float) bankrecon_angka($r[5]);
        $kredit += (float) bankrecon_angka($r[6]);
        $tgl = bankrecon_tanggal(substr(trim($r[0]), 0, 8));
        if ($tgl !== null) { if ($h['tgl_awal'] === null) $h['tgl_awal'] = $tgl; $h['tgl_akhir'] = $tgl; }
    }
    fclose($fh);
    $h['jumlah_baris'] = $baris;
    $h['total_debit'] = $debit;
    $h['total_kredit'] = $kredit;
    $h['ok'] = true;         // bacanya berhasil; saldo akhir menyusul setelah saldo awal diisi
    $h['perlu_saldo_awal'] = true;
    return $h;
}

/* BNI MT940 - format standar antarbank. Satu berkas bisa berisi beberapa
   blok laporan (satu per tanggal); yang dipakai blok TERAKHIR.
     :60F: saldo pembuka   :62F: saldo penutup
   Formatnya  C/D + YYMMDD + mata uang + jumlah (koma = desimal). */
function bankrecon_mt940($path)
{
    $h = bankrecon_kosong();
    $h['format'] = 'BNI-MT940';
    $h['sumber'] = 'The :62F: tag in the last statement block';

    $isi = file_get_contents($path);
    if (preg_match('/:25:\s*([0-9A-Za-z\-\/]+)/', $isi, $m)) $h['rekening'] = bankrecon_norek($m[1]);

    $pola = '/:(60F|62F):([CD])(\d{6})([A-Z]{3})([0-9,\.]+)/';
    preg_match_all($pola, $isi, $mm, PREG_SET_ORDER);
    $buka = null; $tutup = null;
    foreach ($mm as $m) {
        $nilai = bankrecon_angka(str_replace(',', '.', $m[5]));
        if ($m[2] === 'D') $nilai = -$nilai;
        $tgl = DateTime::createFromFormat('ymd', $m[3]);
        $tgl = $tgl ? $tgl->format('Y-m-d') : null;
        if ($m[1] === '60F') { if ($buka === null) { $buka = $nilai; $h['tgl_awal'] = $tgl; } }
        else                 { $tutup = $nilai; $h['tgl_akhir'] = $tgl; }
    }
    $h['saldo_awal'] = $buka;
    $h['saldo_akhir'] = $tutup;
    $h['jumlah_baris'] = preg_match_all('/:61:/', $isi, $x);
    $h['ok'] = ($tutup !== null);
    if (!$h['ok']) $h['pesan'] = 'Tag :62F: tidak ditemukan.';
    return $h;
}

// ------------------------------------------------------------------ XLS ---
/* Mandiri & BNI sama-sama .xls dan sama-sama memakai LABEL, jadi satu pembaca:
   cari sel yang berisi labelnya, ambil angka pertama di sebelah kanannya.

   Jangan sekali-kali memakai "saldo baris terakhir" di sini: di berkas BNI,
   kolom Balance baris transaksi terakhir memang dikosongkan banknya. */
function bankrecon_xls($path)
{
    $h = bankrecon_kosong();
    require_once __DIR__ . '/../../vendor/autoload.php';

    try {
        $sh = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xls')->load($path)->getActiveSheet();
    } catch (Exception $e) {
        $h['pesan'] = 'Berkas Excel tidak terbaca: ' . $e->getMessage();
        return $h;
    }
    // formatData = true: tanggal di berkas BNI disimpan sebagai angka seri
    // Excel (46296,12...), tanpa ini yang terbaca angkanya, bukan tanggalnya.
    $sel = $sh->rangeToArray('A1:' . $sh->getHighestColumn() . $sh->getHighestRow(), null, true, true);

    // kanan($baris, $kolom) = isi berisi TERAKHIR di sebelah kanan sel itu.
    // Harus yang terakhir, bukan yang pertama: baris total BNI bentuknya
    //   "Total Debet :" | 6 | 15.183.822.272
    // yang pertama itu JUMLAH transaksinya, yang terakhir baru nilainya.
    $kanan = function ($r, $c) use ($sel) {
        $hasil = null;
        for ($i = $c + 1; $i < count($sel[$r]); $i++) {
            if ($sel[$r][$i] !== null && trim((string) $sel[$r][$i]) !== '') $hasil = $sel[$r][$i];
        }
        return $hasil;
    };

    $label = array();
    foreach ($sel as $r => $baris) {
        foreach ($baris as $c => $v) {
            if ($v === null) continue;
            $t = strtolower(trim(rtrim(trim((string) $v), ' :.')));
            if ($t === '') continue;
            if (!isset($label[$t])) $label[$t] = $kanan($r, $c);
        }
    }

    $ambil = function ($nama) use ($label) { return isset($label[$nama]) ? bankrecon_angka($label[$nama]) : null; };

    if (isset($label['closing balance'])) {              // Mandiri
        $h['format'] = 'MDR-XLS';
        $h['sumber'] = 'The "Closing Balance" label';
        $h['saldo_akhir']  = $ambil('closing balance');
        $h['saldo_awal']   = $ambil('opening balance');
        $h['total_debit']  = $ambil('total amount debited');
        $h['total_kredit'] = $ambil('total amount credited');
        $h['rekening']     = isset($label['account no']) ? bankrecon_norek($label['account no']) : null;
    } elseif (isset($label['ending balance'])) {         // BNI Account Statement
        $h['format'] = 'BNI-XLS';
        $h['sumber'] = 'The "Ending Balance :" label';
        $h['saldo_akhir']  = $ambil('ending balance');
        $h['total_debit']  = $ambil('total debet');
        $h['total_kredit'] = $ambil('total credit');
        $h['rekening']     = isset($label['account no']) ? bankrecon_norek($label['account no']) : null;
        // Saldo awal BNI ditulis polos tanpa label, di baris tepat sesudah
        // baris judul tabel. Lebih aman dihitung balik dari totalnya.
        if ($h['saldo_akhir'] !== null && $h['total_debit'] !== null && $h['total_kredit'] !== null) {
            $h['saldo_awal'] = $h['saldo_akhir'] + $h['total_debit'] - $h['total_kredit'];
        }
    } else {                                             // Mandiri bentuk polos
        $kol = null;
        foreach ($sel as $r => $baris) {
            $judul = array_map(function ($x) { return strtolower(trim((string) $x)); }, $baris);
            if (in_array('saldo', $judul) && (in_array('debit', $judul) || in_array('kredit', $judul))) {
                $kol = array_flip($judul); $mulai = $r + 1; break;
            }
        }
        if ($kol === null) { $h['pesan'] = 'Label saldo akhir tidak ditemukan di berkas Excel ini.'; return $h; }
        $h['format'] = 'MDR-XLS-POLOS';
        $h['sumber'] = 'The Saldo column on the last row (this file carries no label)';
        $d = 0; $k = 0; $n = 0;
        for ($r = $mulai; $r < count($sel); $r++) {
            if ($sel[$r][0] === null || trim((string) $sel[$r][0]) === '') continue;
            $n++;
            $h['saldo_akhir'] = bankrecon_angka($sel[$r][$kol['saldo']]);
            $d += (float) bankrecon_angka($sel[$r][$kol['debit']]);
            $k += (float) bankrecon_angka($sel[$r][$kol['kredit']]);
            $tgl = bankrecon_tanggal(substr(trim((string) $sel[$r][0]), 0, 10));
            if ($tgl !== null) { if ($h['tgl_awal'] === null) $h['tgl_awal'] = $tgl; $h['tgl_akhir'] = $tgl; }
        }
        $h['jumlah_baris'] = $n; $h['total_debit'] = $d; $h['total_kredit'] = $k;
        if (preg_match('/statement_(\d{8,})_/i', basename($path), $m)) $h['rekening'] = bankrecon_norek($m[1]);
    }

    // Jumlah baris & rentang tanggal utk bentuk berlabel: hitung dari baris
    // yang kolom pertamanya tanggal.
    if ($h['jumlah_baris'] === 0) {
        $n = 0;
        foreach ($sel as $baris) {
            foreach ($baris as $v) {
                if ($v === null) continue;
                $t = trim((string) $v);
                if (preg_match('#^\d{2}/\d{2}/\d{4}#', $t)) {
                    $n++;
                    $tgl = bankrecon_tanggal(substr($t, 0, 10));
                    if ($tgl !== null) { if ($h['tgl_awal'] === null) $h['tgl_awal'] = $tgl; $h['tgl_akhir'] = $tgl; }
                }
                break;
            }
        }
        $h['jumlah_baris'] = $n;
    }

    $h['ok'] = ($h['saldo_akhir'] !== null);
    return $h;
}

/* BNI "Text" - lebar tetap, satu baris satu transaksi. Tidak ada kaki berkas,
   tapi tiap baris diakhiri saldo berjalan, jadi saldo akhir = saldo di baris
   TERAKHIR. Bentuk ekornya:  <jumlah><DR|CR><spasi...><saldo>   */
function bankrecon_bni_teks($path)
{
    $h = bankrecon_kosong();
    $h['format'] = 'BNI-TEKS';
    $h['sumber'] = 'The running balance at the end of the last line';

    $d = 0; $k = 0; $n = 0;
    foreach (file($path) as $baris) {
        $baris = rtrim($baris, "\r\n");
        if (!preg_match('/^(\d{8,})\s([A-Z]{3})(\d{2}\/\d{2}\/\d{4})/', $baris, $kepala)) continue;
        if (!preg_match('/(\d+)(DR|CR)\s+(\d+)\s*$/', $baris, $ekor)) continue;
        $n++;
        if ($h['rekening'] === null) $h['rekening'] = bankrecon_norek($kepala[1]);
        $tgl = bankrecon_tanggal($kepala[3]);
        if ($tgl !== null) { if ($h['tgl_awal'] === null) $h['tgl_awal'] = $tgl; $h['tgl_akhir'] = $tgl; }
        if ($ekor[2] === 'DR') $d += (float) $ekor[1]; else $k += (float) $ekor[1];
        $h['saldo_akhir'] = (float) $ekor[3];
    }
    $h['jumlah_baris'] = $n;
    $h['total_debit'] = $d;
    $h['total_kredit'] = $k;
    if ($h['saldo_akhir'] !== null) $h['saldo_awal'] = $h['saldo_akhir'] + $d - $k;
    $h['ok'] = ($h['saldo_akhir'] !== null);
    if (!$h['ok']) $h['pesan'] = 'Tidak ada baris transaksi yang terbaca.';
    return $h;
}

/* BNI MT942 - "laporan sementara". Bentuknya mirip MT940 tapi SENGAJA tidak
   memuat saldo: hanya daftar transaksi + jumlah totalnya di :90D:/:90C:.
   Jadi saldo akhirnya dihitung seperti Transaction Inquiry. */
function bankrecon_mt942($path)
{
    $h = bankrecon_kosong();
    $h['format'] = 'BNI-MT942';
    $h['sumber'] = 'Calculated: opening + total credit - total debit (interim report, carries no balance)';

    $isi = file_get_contents($path);
    if (preg_match('/:25:\s*([0-9A-Za-z\-\/]+)/', $isi, $m)) $h['rekening'] = bankrecon_norek($m[1]);
    if (preg_match('/:90D:(\d+)[A-Z]{3}([0-9,\.]+)/', $isi, $m)) $h['total_debit']  = bankrecon_angka(str_replace(',', '.', $m[2]));
    if (preg_match('/:90C:(\d+)[A-Z]{3}([0-9,\.]+)/', $isi, $m)) $h['total_kredit'] = bankrecon_angka(str_replace(',', '.', $m[2]));
    $h['jumlah_baris'] = preg_match_all('/:61:/', $isi, $x);
    $h['ok'] = ($h['total_debit'] !== null && $h['total_kredit'] !== null);
    $h['perlu_saldo_awal'] = true;
    if (!$h['ok']) $h['pesan'] = 'Total debit/kredit (:90D:/:90C:) tidak ditemukan.';
    return $h;
}

/* Untuk berkas yang tidak memuat saldo (BNI Transaction Inquiry): isi saldo
   awalnya dari hasil rekonsiliasi bulan sebelumnya, lalu saldo akhir dihitung. */
function bankrecon_lengkapi_saldo_awal(&$h, $saldo_awal)
{
    if (empty($h['perlu_saldo_awal'])) return;
    $h['saldo_awal'] = (float) $saldo_awal;
    $h['saldo_akhir'] = $h['saldo_awal'] + $h['total_kredit'] - $h['total_debit'];
}

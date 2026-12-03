/* ============================================================================
   MIGRASI PRODUKSI - SALDO AWAL PREPAID EXPENSE
   Dibuat 3 Des 2026. JALANKAN SEKALI di basis data produksi (signalbit_erp),
   SESUDAH db_migrate_LIVE_20261127_prepaid_expense.sql (butuh ap_prepaid_reg_h).

   Isinya SATU KOLOM BARU. Tidak ada tabel baru, tidak ada baris lama yang
   diubah, dan aman diulang (ADD COLUMN IF NOT EXISTS).

   ----------------------------------------------------------------------------
   KENAPA TIDAK ADA TABEL SALDO AWAL

   Rancangan pagi 3 Des 2026 memakai tabel sendiri (ap_prepaid_saldo_awal),
   dengan saldo awal ditawarkan di form Create untuk didaftarkan. DIBATALKAN
   pemakai hari yang sama: saldo awal TIDAK lewat registrasi lagi, dan
   amortisasinya tetap dibuat SISTEM.

   Begitu dua syarat itu digabung, bentuk datanya jadi sama persis dengan
   registrasi biasa - dokumen, COA prepaid, nilai, tanggal mulai & akhir, dan
   pembagian COA beban x cost center. Jadi saldo awal DITULIS LANGSUNG ke
   ap_prepaid_reg_h / ap_prepaid_reg_d lewat SQL, bukan ke tabel sendiri.

   Yang didapat dari situ bukan cuma lebih sedikit tabel: seluruh mesin yang
   sudah ada langsung bekerja untuknya tanpa satu baris kode pun ditambah -
   jurnal amortisasi harian, menu Amortization Schedule, Sub Ledger, papan
   ringkasan, Edit dan Cancel. Kalau dibuat tabel sendiri, kelima hal itu
   harus diajari mengenal bentuk kedua, dan tiap perbaikan nanti harus
   ditempel dua kali.

   Yang membedakan saldo awal dari registrasi biasa cuma SATU: kolom di bawah.

   ----------------------------------------------------------------------------
   ISI DAFTARNYA

   Lihat db_inject_LIVE_20261203_prepaid_saldo_awal.sql - di situ akuntansi
   mengisi daftarnya (dokumen, COA prepaid, sisa saldo, rentang amortisasi,
   pembagian cost center), lengkap dengan query pembantu dan pengendalinya.
   ============================================================================ */

/* --------------------------------------------------------- KOLOM `sumber`
   Menandai registrasi ini lahir dari mana:

       'BANKOUT'     dibuat orang lewat form Create, dari Bank Out yang
                     tanggalnya MULAI dari cut-off (PPD_CUT_OFF, 1 Des 2026)
       'SALDO AWAL'  di-inject lewat SQL, dari Bank Out SEBELUM cut-off yang
                     masih bersisa

   Dipakai tiga tempat, dan semuanya akan diam-diam salah tanpa kolom ini:

     1. Papan ringkasan menu List memakai aturan "Bank Out transactions =
        Registered + Waiting Registration". Saldo awal TIDAK ikut hitungan
        Bank Out (dokumennya lebih tua dari cut-off), jadi kalau ia ikut
        terhitung sbg Registered, penjumlahan itu tidak cocok lagi. Kartu
        Registered sekarang hanya menghitung 'BANKOUT', dan saldo awal punya
        kartunya sendiri.
     2. Nomor dokumennya tidak bisa jadi penanda. Dua-duanya ber-no_bankout
        BK/... - bedanya cuma tanggal, dan tanggal bukan sesuatu yang enak
        dipakai membedakan asal data.
     3. Laporan dan pemeriksaan ke depan perlu bisa memisahkan "yang dicatat
        sistem sejak live" dari "yang dibawa dari periode lalu".

   Bawaannya 'BANKOUT', jadi seluruh registrasi yang sudah ada benar dengan
   sendirinya dan tidak perlu disentuh. */
ALTER TABLE `ap_prepaid_reg_h`
  ADD COLUMN IF NOT EXISTS `sumber` VARCHAR(20) NOT NULL DEFAULT 'BANKOUT'
      COMMENT 'BANKOUT | SALDO AWAL' AFTER `no_bankout`;

/* =============================================================== PEMERIKSAAN
   Jalankan sesudahnya - hasilnya harus seperti yang ditulis. */

-- Harus 1 baris: sumber, varchar(20), default BANKOUT
SELECT column_name, column_type, column_default
  FROM information_schema.columns
 WHERE table_schema = DATABASE()
   AND table_name = 'ap_prepaid_reg_h'
   AND column_name = 'sumber';

-- Harus 0 baris: tidak boleh ada nilai di luar kedua itu
SELECT no_reg, no_bankout, sumber
  FROM ap_prepaid_reg_h
 WHERE sumber NOT IN ('BANKOUT', 'SALDO AWAL');

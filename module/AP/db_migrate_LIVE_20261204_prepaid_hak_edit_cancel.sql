/* ============================================================================
   MIGRASI PRODUKSI - HAK AKSES TOMBOL EDIT & CANCEL (PREPAID EXPENSE)
   Dibuat 4 Des 2026. JALANKAN SEKALI di basis data produksi (signalbit_erp),
   SESUDAH db_LIVE_20261203_GABUNGAN.sql (butuh menurole 157).

   Isinya DUA BARIS menurole. Tidak ada tabel baru, tidak ada kolom baru,
   tidak ada baris lama yang diubah, dan aman diulang.

   ----------------------------------------------------------------------------
   APA YANG BERUBAH DI LAYAR

   Di menu Accounting > Prepaid Expense > Asset Registration, kolom Action
   punya tiga tombol: View, Edit, Cancel. Sampai sekarang ketiganya ikut satu
   hak akses - menurole 157 'Acct - Prepaid Expense' yang membuka menunya.

   Mulai sekarang Edit dan Cancel punya perannya masing-masing:

     'Acct - Prepaid Expense Edit'    tombol Edit + layar Edit + simpan ubahan
     'Acct - Prepaid Expense Cancel'  tombol Cancel + pembatalannya

   DUA peran, bukan satu, atas permintaan pemakai 4 Des 2026. Alasannya:
   membatalkan registrasi membebaskan nomor Bank Out-nya untuk didaftarkan
   ulang DAN memindahkan jurnal amortisasinya ke tbl_list_journal_cancel -
   bobotnya tidak sama dengan mengubah tanggal atau alokasi. Dgn dua peran,
   hak mengubah bisa diberikan tanpa hak membatalkan.

   Yang TIDAK berubah:
     - menurole 157 dan pemegangnya tidak disentuh sama sekali;
     - butir menunya tetap muncul untuk semua pemegang 157;
     - tombol View tetap untuk semua pemegang 157;
     - CREATE tetap ikut 157 - pemakai tidak minta Create dibatasi.

   ----------------------------------------------------------------------------
   TIDAK ADA BARIS USERACCESS DI BERKAS INI

   Diminta pemakai 4 Des 2026: perannya dibuat KOSONG, dia sendiri yang
   menetapkan pemegangnya lewat menu User Access (dua peran baru ini muncul di
   sana sendiri - ajx_user_menu.php membaca seluruh menurole kecuali id 35,
   jadi tidak ada kode yang perlu ditambah).

   AKIBATNYA, DAN INI HARUS DISADARI: begitu berkas ini dijalankan, di hari
   pertama SEMUA pemakai cuma melihat tombol View di menu Asset Registration -
   termasuk keempat pemegang 157 sekarang (ila, indro, steven, willy). Itu
   memang yang diminta, bukan kelalaian.

   Kalau nanti berubah pikiran dan ingin keempatnya langsung dapat, perintahnya
   begini (jalankan terpisah, ganti nama perannya sesuai yang mau diberikan):

     INSERT INTO `useraccess` (`username`, `fullname`, `menu`, `create_date`, `create_user`)
     SELECT ua.`username`, ua.`fullname`, 'Acct - Prepaid Expense Edit', NOW(), 'manual'
       FROM `useraccess` ua
      WHERE ua.`menu` = 'Acct - Prepaid Expense'
        AND NOT EXISTS (SELECT 1 FROM `useraccess` x
                         WHERE x.`username` = ua.`username`
                           AND x.`menu` = 'Acct - Prepaid Expense Edit');

   ----------------------------------------------------------------------------
   KENAPA id 159 DAN 160, DAN KENAPA BUKAN 158

   Rancangan pertama berkas ini memakai 158 & 159 - angka yang kosong di
   SALINAN LOKAL. Dibatalkan sesudah diperiksa langsung ke produksi 4 Des
   2026: di sana id 158 SUDAH DIPAKAI 'Bank Reconciliation', dan MAX(id)
   memang 158 (148 baris). Jadi id di lokal dan di produksi MELENCENG - jangan
   memilih id baru dari salinan lokal.

   Dipilih 159 dan 160. Diperiksa ke produksi 4 Des 2026: tidak ada satu pun
   baris ber-id di atas 158, jadi dua-duanya bebas.

   Keduanya juga AMAN dari jebakan strpos(). Sebagian blok di module/menu.php
   masih memeriksa hak dgn strpos($id, '<angka>'), dan $id itu string hasil
   GROUP_CONCAT seluruh id milik satu pemakai (mis. "50,51,52,104"). Jadi id
   baru yang MEMUAT id lain sbg potongan akan diam-diam membukakan menu orang
   lain - itu sebabnya 156 dilewati waktu menu Prepaid dibuat, karena memuat
   "56" (Acct - Copy saldo TB).

   Daftar angka yang dipakai strpos() di menu.php: 31 33 50 51 52 53 64 65 66
   77 82 83 84 85 88 90 91 92 93 94 95 98 100 101 103 104 105 106 107 108 109
   110 111 113 114 117 118 119 120 121 122 124 127 129.

   Potongan '159' = {1, 5, 9, 15, 59, 159} - tidak satu pun ada di daftar itu.
   Potongan '160' = {1, 6, 0, 16, 60, 160} - juga tidak ada.
   Diperiksa juga ke produksi: tidak ada menu Accounting yang id-nya jadi
   potongan 159 atau 160. Query pemeriksaannya diulang di bawah.

   Pemeriksaan hak Edit/Cancel SENDIRI tidak memakai id sama sekali - ia
   mencocokkan NAMA menu (lihat ppd_punya_hak() di prepaid_lib.php). Itu
   disengaja justru karena id melenceng antara lokal dan produksi.

   ----------------------------------------------------------------------------
   PENJAGANYA DI NAMA, BUKAN DI id - SUPAYA GAGALNYA BERSUARA

   NOT EXISTS di bawah memeriksa NAMA perannya saja, tidak id-nya. Itu pilihan
   sadar, dan bedanya besar:

     dijalankan dua kali        -> namanya sudah ada, insert dilewati. Aman.
     id-nya ternyata terpakai   -> MySQL menolak dgn galat duplicate key.

   Kalau id ikut dimasukkan ke NOT EXISTS (seperti rancangan pertama), keadaan
   kedua jadi SENYAP: insert-nya dilewati tanpa pesan apa pun, perannya tidak
   pernah lahir, dan tombol Edit/Cancel tidak akan pernah bisa diberikan ke
   siapa pun - tanpa ada yang tahu kenapa. Galat lebih baik daripada diam.
   ============================================================================ */

/* ------------------------------------------------------------ 1. MENUROLE
   Bentuk barisnya disamakan dgn 157: menu_group 'Accounting', status 'Menu',
   profit_center 'NAG'. display_name diisi supaya di menu User Access
   terbacanya jelas - kolom itu yang dipakai labelnya kalau tidak NULL. */
INSERT INTO `menurole` (`id`, `menu`, `display_name`, `menu_group`, `status`, `profit_center`)
SELECT 159, 'Acct - Prepaid Expense Edit', 'Prepaid Expense - Edit Registration',
       'Accounting', 'Menu', 'NAG'
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `menurole` WHERE `menu` = 'Acct - Prepaid Expense Edit');

INSERT INTO `menurole` (`id`, `menu`, `display_name`, `menu_group`, `status`, `profit_center`)
SELECT 160, 'Acct - Prepaid Expense Cancel', 'Prepaid Expense - Cancel Registration',
       'Accounting', 'Menu', 'NAG'
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `menurole` WHERE `menu` = 'Acct - Prepaid Expense Cancel');

/* =============================================================== PEMERIKSAAN
   Jalankan bagian ini sesudahnya - hasilnya harus seperti yang ditulis. */

-- Harus 2 baris: 159 Edit dan 160 Cancel, dua-duanya status Menu.
-- Kalau yang keluar 0 atau 1 baris, insert-nya dilewati - jangan dibiarkan.
SELECT id, menu, display_name, menu_group, status, profit_center
  FROM menurole
 WHERE menu IN ('Acct - Prepaid Expense Edit', 'Acct - Prepaid Expense Cancel')
 ORDER BY id;

-- Harus 0 baris: perannya memang sengaja belum diberikan ke siapa pun.
SELECT username, menu
  FROM useraccess
 WHERE menu IN ('Acct - Prepaid Expense Edit', 'Acct - Prepaid Expense Cancel')
 ORDER BY username;

-- Harus 1 baris, 157, dan jumlah pemegangnya TIDAK berubah (4 per 4 Des 2026:
-- ila, indro, steven, willy). Ini buktinya menu Prepaid tetap tampil untuk
-- orang yang sama seperti sebelum berkas ini dijalankan.
SELECT m.id, m.menu, COUNT(u.username) AS pemegang
  FROM menurole m
  LEFT JOIN useraccess u ON u.menu = m.menu
 WHERE m.menu = 'Acct - Prepaid Expense'
 GROUP BY m.id, m.menu;

-- Penjaga jebakan strpos(). Harus 0 baris.
-- Mencari menu Accounting lain yang id-nya jadi POTONGAN dari 159 atau 160 -
-- kalau ada, pemegang id baru ini akan ikut melihat menu itu. Disaring ke
-- menu_group 'Accounting' saja, karena cuma id yang bisa satu kantong $id yang
-- berbahaya; kalau tidak disaring, id 1/5/6/9/16 dari grup lain ikut terjaring
-- padahal tidak pernah dibandingkan dgn id ini.
SELECT id, menu
  FROM menurole
 WHERE menu_group = 'Accounting'
   AND id NOT IN (159, 160)
   AND (LOCATE(CAST(id AS CHAR), '159') > 0 OR LOCATE(CAST(id AS CHAR), '160') > 0);

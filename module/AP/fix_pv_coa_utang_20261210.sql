-- ============================================================================
-- PERBAIKAN COA PV: UTANG USAHA & GR/IR YANG TERISI DARI BARIS PERTAMA MASTER
-- Dibuat 10 Des 2026. Jalankan di signalbit_erp (produksi).
--
-- APA YANG SALAH
--   COA dicari ke mastercoa_v2 dengan LIKE '%nilai%' lalu Limit 1. Kalau nilai
--   kategorinya kosong, polanya jadi '%%' yang cocok dengan SEMUA baris dan
--   Limit 1 mengambil baris PERTAMA tabel - 2.11.01 UTANG KAIN untuk utang,
--   2.10.01 GR KAIN untuk GR/IR. Dokumen tetap tersimpan, hanya COA-nya salah.
--   Varian keduanya: nilai kategori di form 'menempel' ke baris yang dicentang
--   paling awal, sehingga COA utang ikut kategori dokumen lain.
--   Kodenya sudah dijaga sejak 10 Des 2026 (module/AP/pv_coa_kategori.php).
--
-- CARA MENENTUKAN YANG BENAR (bukan tebakan)
--   1. Pasangan GR -> UTANG diambil dari mastercoa_v2 sendiri: baris bpb_credit
--      dan kbn_credit yang tuple kategorinya (cus_ctg/mattype/matclass/n_code)
--      sama persis. Hasilnya 1:1, mis. 2.10.99 -> 2.11.99, 2.10.04 -> 2.11.04.
--   2. Sebuah PV dinyatakan SALAH hanya kalau COA utangnya tidak cocok dengan
--      pasangan SATU PUN baris GR miliknya sendiri. Jadi ini pemeriksaan di
--      dalam dokumen itu saja, tidak bergantung pada data master yang berubah.
--   3. Kalau barisnya campur kategori, dipakai pasangan GR dengan DEBIT TERBESAR
--      (itulah yang akan dihasilkan aplikasi kalau header-nya terisi benar).
--   4. Baris GR hanya dibetulkan kalau jurnal BPB-nya DAN aturan kategori barang
--      (masteritem + kategori supplier) sama-sama menunjuk COA lain.
--
-- YANG SENGAJA TIDAK DISENTUH
--   * SI/APR/2023/06/02598 - sudah direklas manual lewat GM/NAG/0623/00111
--     (Dr 2.11.01 / Cr 2.11.06). Kalau ikut diubah, koreksinya jadi dobel.
--   * Beda COA GR antara jurnal PV dan jurnal BPB yang sebabnya data master
--     berubah di kemudian hari atau beda penggolongan Pihak Ketiga/Berelasi.
--     Itu bukan bug ini dan tidak boleh diseragamkan diam-diam.
--
-- SIFAT BERKAS INI
--   Hanya kolom no_coa/nama_coa. TIDAK ADA nilai uang yang berubah, jadi semua
--   jurnal tetap balance. Idempoten: tiap UPDATE menyebut COA LAMA di WHERE,
--   jadi aman dijalankan ulang dan otomatis melewati yang sudah dibetulkan.
--   Nama COA GR mengikuti gaya baris itu sendiri (GR/IR... atau GR...) supaya
--   laporan lama yang menyaring '%GR/IR%' tidak kehilangan barisnya.
--
--   CATATAN: jurnal PV-AP/REG/NAG/2026/11/02809-REV_01 SUDAH dibetulkan lebih
--   dulu lewat fix_pv_02809_coa_20261210.sql, jadi 12 UPDATE-nya di sini akan
--   mengenai 0 baris - sengaja tetap disertakan supaya berkas ini lengkap.
--   Yang MASIH tersisa dari dokumen itu: barisnya di kontrabon_h (berkas lama
--   belum menyentuh tabel itu), dan itu dibereskan di sini.
-- ============================================================================

-- ============================================================================
-- STATUS: DITAHAN - JANGAN DIJALANKAN DULU  (keputusan user, 10 Des 2026)
--
--   "jangan ubah data lama yang sudah closing, intinya boleh di November dan
--    Desember saja" ... "perbaikan data kita tunggu komplain user saja"
--
--   Jadi:
--   * BAGIAN 2 (periode sudah Closed, 34 dokumen) TIDAK BOLEH DIJALANKAN.
--     Dibiarkan di berkas ini sebagai catatan temuan saja, bukan untuk dipakai.
--   * BAGIAN 1 (periode masih Open: Nov-Des 2025 dan Nov-Des 2026, 7 dokumen)
--     baru dijalankan KALAU ADA USER YANG MENGELUHKAN dokumennya. Sampai itu
--     terjadi, berkas ini hanya arsip.
--   * Perbaikan KODE-nya sudah dipasang (module/AP/pv_coa_kategori.php), jadi
--     dokumen BARU tidak akan menambah kasus seperti ini lagi.
--
--   Kalau nanti dijalankan: salin HANYA pernyataan di Bagian 1, lalu jalankan
--   Bagian 3 untuk memeriksa hasilnya.
-- ============================================================================

-- ===========================================================================
-- BAGIAN 1 - PERIODE YANG MASIH OPEN (Nov-Des 2025 & Nov-Des 2026)
-- ===========================================================================

-- GR/IR 2.10.01 -> 2.10.99  (8 baris)
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/0926/02960' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/0926/02961' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/0926/02962' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1026/03004' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1026/03151' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1026/03178' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1126/03368' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1126/03370' AND no_coa = '2.10.01' AND status <> 'Cancel';

-- GR/IR 2.10.01 -> 2.10.04  (3 baris)
UPDATE tbl_list_journal SET no_coa = '2.10.04',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - ATK', 'GR PIHAK KETIGA - ATK')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1026/03022' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.04',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - ATK', 'GR PIHAK KETIGA - ATK')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1026/03363' AND no_coa = '2.10.01' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.04',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - ATK', 'GR PIHAK KETIGA - ATK')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/11/02809-REV_01' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1126/03430' AND no_coa = '2.10.01' AND status <> 'Cancel';

-- UTANG 2.11.01 -> 2.11.99  (4 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_coa = '2.11.01' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'PV-AP/REG/NAG/2026/11/02809-REV_01')
        OR reff_doc IN (
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'PV-AP/REG/NAG/2026/11/02809-REV_01'));

UPDATE kontrabon_h SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'PV-AP/REG/NAG/2026/11/02809-REV_01');

UPDATE dsb_ap_kbon SET no_coa = '2.11.99'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'PV-AP/REG/NAG/2026/11/02809-REV_01');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.99'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'PV-AP/REG/NAG/2026/11/02809-REV_01');

-- UTANG 2.11.01 -> 2.11.04  (1 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.04', nama_coa = 'UTANG USAHA PIHAK KETIGA - ATK'
 WHERE no_coa = '2.11.01' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/NAG/2025/12/02404-REV_01')
        OR reff_doc IN (
        'SI/APR/NAG/2025/12/02404-REV_01'));

UPDATE kontrabon_h SET no_coa = '2.11.04', nama_coa = 'UTANG USAHA PIHAK KETIGA - ATK'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02404-REV_01');

UPDATE dsb_ap_kbon SET no_coa = '2.11.04'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02404-REV_01');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.04'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02404-REV_01');

-- UTANG 2.11.01 -> 2.11.02  (1 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.02', nama_coa = 'UTANG USAHA PIHAK KETIGA - AKSESORIS'
 WHERE no_coa = '2.11.01' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/NAG/2025/12/02430-REV_01')
        OR reff_doc IN (
        'SI/APR/NAG/2025/12/02430-REV_01'));

UPDATE kontrabon_h SET no_coa = '2.11.02', nama_coa = 'UTANG USAHA PIHAK KETIGA - AKSESORIS'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02430-REV_01');

UPDATE dsb_ap_kbon SET no_coa = '2.11.02'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02430-REV_01');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.02'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02430-REV_01');

-- UTANG 2.11.01 -> 2.11.05  (1 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.05', nama_coa = 'UTANG USAHA PIHAK KETIGA - SPAREPARTS'
 WHERE no_coa = '2.11.01' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/NAG/2025/12/02642-REV_01')
        OR reff_doc IN (
        'SI/APR/NAG/2025/12/02642-REV_01'));

UPDATE kontrabon_h SET no_coa = '2.11.05', nama_coa = 'UTANG USAHA PIHAK KETIGA - SPAREPARTS'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02642-REV_01');

UPDATE dsb_ap_kbon SET no_coa = '2.11.05'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02642-REV_01');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.05'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2025/12/02642-REV_01');

-- ===========================================================================
-- BAGIAN 2 - PERIODE YANG SUDAH CLOSED
-- PERHATIAN: bagian ini mengubah bulan yang sudah ditutup. Neraca saldo bulan
-- itu akan bergeser antar sub-akun utang/GR (total tidak berubah). Jalankan
-- hanya kalau memang dikehendaki; Bagian 1 bisa dijalankan sendiri.
-- ===========================================================================

-- GR/IR 2.10.04 -> 2.10.99  (3 baris)
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/08/01974' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/0826/02370' AND no_coa = '2.10.04' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/09/02200' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/0826/02595' AND no_coa = '2.10.04' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'SI/APR/2023/01/01865' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1222/02463' AND no_coa = '2.10.04' AND status <> 'Cancel';

-- GR/IR 2.10.99 -> 2.10.05  (1 baris)
UPDATE tbl_list_journal SET no_coa = '2.10.05',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - SPAREPARTS', 'GR PIHAK KETIGA - SPAREPARTS')
 WHERE no_journal = 'PV-AP/REG/NAG/2026/10/02629' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/1026/03035' AND no_coa = '2.10.99' AND status <> 'Cancel';

-- GR/IR 2.10.05 -> 2.10.99  (2 baris)
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'SI/APR/2023/01/01958' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/0622/01130' AND no_coa = '2.10.05' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'SI/APR/2023/03/02186' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/0622/01131' AND no_coa = '2.10.05' AND status <> 'Cancel';

-- GR/IR 2.10.07 -> 2.10.99  (3 baris)
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'SI/APR/NAG/2026/06/01468' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/IN/0626/01703' AND no_coa = '2.10.07' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'SI/APR/NAG/2026/06/01468' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/RI/0626/01726' AND no_coa = '2.10.07' AND status <> 'Cancel';
UPDATE tbl_list_journal SET no_coa = '2.10.99',
       nama_coa = IF(nama_coa LIKE 'GR/IR%', 'GR/IR PIHAK KETIGA - LAIN-LAIN', 'GR PIHAK KETIGA - LAIN-LAIN')
 WHERE no_journal = 'SI/APR/NAG/2026/06/01468' AND type_journal = 'AP - Kontrabon'
   AND reff_doc = 'GEN/RI/0626/01727' AND no_coa = '2.10.07' AND status <> 'Cancel';

-- UTANG 2.11.01 -> 2.11.02  (12 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.02', nama_coa = 'UTANG USAHA PIHAK KETIGA - AKSESORIS'
 WHERE no_coa = '2.11.01' AND status <> 'Cancel'
   AND (no_journal IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01')
        OR reff_doc IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01'));

UPDATE kontrabon_h SET no_coa = '2.11.02', nama_coa = 'UTANG USAHA PIHAK KETIGA - AKSESORIS'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01');

UPDATE dsb_ap_kbon SET no_coa = '2.11.02'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.02'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01');

-- UTANG 2.11.07 -> 2.11.05  (6 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.05', nama_coa = 'UTANG USAHA PIHAK KETIGA - SPAREPARTS'
 WHERE no_coa = '2.11.07' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429')
        OR reff_doc IN (
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429'));

UPDATE kontrabon_h SET no_coa = '2.11.05', nama_coa = 'UTANG USAHA PIHAK KETIGA - SPAREPARTS'
 WHERE no_coa = '2.11.07' AND no_kbon IN (
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429');

UPDATE dsb_ap_kbon SET no_coa = '2.11.05'
 WHERE no_coa = '2.11.07' AND no_kbon IN (
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.05'
 WHERE no_coa = '2.11.07' AND no_kbon IN (
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429');

-- UTANG 2.11.01 -> 2.11.99  (8 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_coa = '2.11.01' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/2024/02/04267',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01')
        OR reff_doc IN (
        'SI/APR/2024/02/04267',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01'));

UPDATE kontrabon_h SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/2024/02/04267',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01');

UPDATE dsb_ap_kbon SET no_coa = '2.11.99'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/2024/02/04267',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.99'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/2024/02/04267',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01');

-- UTANG 2.11.04 -> 2.11.99  (4 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_coa = '2.11.04' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200')
        OR reff_doc IN (
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200'));

UPDATE kontrabon_h SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_coa = '2.11.04' AND no_kbon IN (
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200');

UPDATE dsb_ap_kbon SET no_coa = '2.11.99'
 WHERE no_coa = '2.11.04' AND no_kbon IN (
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.99'
 WHERE no_coa = '2.11.04' AND no_kbon IN (
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200');

-- UTANG 2.11.01 -> 2.11.05  (1 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.05', nama_coa = 'UTANG USAHA PIHAK KETIGA - SPAREPARTS'
 WHERE no_coa = '2.11.01' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/NAG/2026/04/00949-REV_01')
        OR reff_doc IN (
        'SI/APR/NAG/2026/04/00949-REV_01'));

UPDATE kontrabon_h SET no_coa = '2.11.05', nama_coa = 'UTANG USAHA PIHAK KETIGA - SPAREPARTS'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2026/04/00949-REV_01');

UPDATE dsb_ap_kbon SET no_coa = '2.11.05'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2026/04/00949-REV_01');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.05'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAG/2026/04/00949-REV_01');

-- UTANG 2.11.01 -> 2.11.04  (1 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.04', nama_coa = 'UTANG USAHA PIHAK KETIGA - ATK'
 WHERE no_coa = '2.11.01' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/NAK/2026/06/01357-REV_01')
        OR reff_doc IN (
        'SI/APR/NAK/2026/06/01357-REV_01'));

UPDATE kontrabon_h SET no_coa = '2.11.04', nama_coa = 'UTANG USAHA PIHAK KETIGA - ATK'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAK/2026/06/01357-REV_01');

UPDATE dsb_ap_kbon SET no_coa = '2.11.04'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAK/2026/06/01357-REV_01');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.04'
 WHERE no_coa = '2.11.01' AND no_kbon IN (
        'SI/APR/NAK/2026/06/01357-REV_01');

-- UTANG 2.11.05 -> 2.11.99  (2 dokumen)
-- Mencakup baris di jurnal PV-nya sendiri DAN baris di jurnal lain
-- (Bank Out / GM) yang menunjuk dokumen itu - kalau yang kedua dilewat,
-- COA lama justru ketinggalan saldo menggantung.
UPDATE tbl_list_journal SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_coa = '2.11.05' AND status <> 'Cancel'
   AND (no_journal IN (
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186')
        OR reff_doc IN (
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186'));

UPDATE kontrabon_h SET no_coa = '2.11.99', nama_coa = 'UTANG USAHA PIHAK KETIGA - LAIN-LAIN'
 WHERE no_coa = '2.11.05' AND no_kbon IN (
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186');

UPDATE dsb_ap_kbon SET no_coa = '2.11.99'
 WHERE no_coa = '2.11.05' AND no_kbon IN (
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186');

UPDATE ap_saldo_awal_kontrabon SET no_coa = '2.11.99'
 WHERE no_coa = '2.11.05' AND no_kbon IN (
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186');

-- ===========================================================================
-- BAGIAN 3 - PEMERIKSAAN SESUDAH DIJALANKAN (hanya SELECT, tidak mengubah apa pun)
-- ===========================================================================

-- 3a. Untuk SETIAP dokumen yang disentuh berkas ini: COA utangnya harus sama
--     dengan pasangan salah satu baris GR miliknya sendiri.
--     Hasil yang diharapkan: kolom cek berisi 'OK' untuk SEMUA baris.
--     Pasangan GR->UTANG di bawah diambil dari mastercoa_v2 (baris bpb_credit dan
--     kbn_credit yang tuple kategorinya sama). SENGAJA tidak memakai kecocokan
--     akhiran angka: akun Berelasi & Makloon tidak berpasangan seperti itu
--     (mis. 2.12.14 MAKLOON KNITTING berpasangan dengan 2.13.14, bukan 2.11.14).
SELECT g.no_journal, g.coa_gr, u.coa_utang,
       IF(EXISTS (SELECT 1 FROM (
             SELECT '2.10.01' AS gr, '2.11.01' AS ut
             UNION ALL SELECT '2.10.02' AS gr, '2.11.02' AS ut
             UNION ALL SELECT '2.10.04' AS gr, '2.11.04' AS ut
             UNION ALL SELECT '2.10.05' AS gr, '2.11.05' AS ut
             UNION ALL SELECT '2.10.06' AS gr, '2.11.06' AS ut
             UNION ALL SELECT '2.10.07' AS gr, '2.11.07' AS ut
             UNION ALL SELECT '2.10.11' AS gr, '2.11.11' AS ut
             UNION ALL SELECT '2.10.99' AS gr, '2.11.99' AS ut
             UNION ALL SELECT '2.12.02' AS gr, '2.13.02' AS ut
             UNION ALL SELECT '2.12.04' AS gr, '2.13.04' AS ut
             UNION ALL SELECT '2.12.05' AS gr, '2.13.05' AS ut
             UNION ALL SELECT '2.12.06' AS gr, '2.13.06' AS ut
             UNION ALL SELECT '2.12.07' AS gr, '2.13.07' AS ut
             UNION ALL SELECT '2.12.11' AS gr, '2.13.11' AS ut
             UNION ALL SELECT '2.12.99' AS gr, '2.13.99' AS ut
          ) p WHERE FIND_IN_SET(p.gr, g.coa_gr) > 0 AND p.ut = u.coa_utang),
          'OK', 'MASIH SALAH') AS cek
  FROM (SELECT no_journal, GROUP_CONCAT(DISTINCT no_coa ORDER BY no_coa) AS coa_gr
          FROM tbl_list_journal
         WHERE type_journal = 'AP - Kontrabon' AND status <> 'Cancel'
           AND (no_coa LIKE '2.10%' OR no_coa LIKE '2.12%')
         GROUP BY no_journal) g
 INNER JOIN (SELECT no_journal, MIN(no_coa) AS coa_utang
          FROM tbl_list_journal
         WHERE type_journal = 'AP - Kontrabon' AND status <> 'Cancel'
           AND (no_coa LIKE '2.11%' OR no_coa LIKE '2.13%')
         GROUP BY no_journal) u ON u.no_journal = g.no_journal
 WHERE g.no_journal IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200',
        'PV-AP/REG/NAG/2026/10/02629',
        'PV-AP/REG/NAG/2026/11/02809-REV_01',
        'SI/APR/2023/01/01865',
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186',
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/02/04267',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02404-REV_01',
        'SI/APR/NAG/2025/12/02430-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'SI/APR/NAG/2025/12/02642-REV_01',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/04/00949-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01468',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01',
        'SI/APR/NAK/2026/06/01357-REV_01')
 ORDER BY cek DESC, g.no_journal;

-- 3b. Berkas ini tidak mengubah satu pun nilai uang, jadi daftar jurnal yang
--     tidak balance harus SAMA PERSIS sebelum dan sesudah dijalankan.
--     Keadaan sebelum dijalankan (diukur 10 Des 2026) ada 5, semuanya sudah
--     tidak balance sejak sebelum perbaikan ini - BUKAN akibat berkas ini:
--       SI/APR/2024/01/03971              selisih     59.314,25
--       SI/APR/2024/08/05647              selisih   -288.495,90
--       SI/APR/NAG/2025/12/02430-REV_01   selisih     -3.547,62
--       SI/APR/NAG/2026/04/00938          selisih    215.778,74
--       SI/APR/NAG/2026/05/01074-REV_01   selisih  1.163.165,42
--     Kalau sesudah dijalankan daftarnya tetap 5 nama itu dengan angka yang
--     sama, berarti aman. Kalau ada nama baru, HENTIKAN dan kabari IT.
--     (Kelima dokumen itu persoalan tersendiri, di luar lingkup berkas ini.)
SELECT no_journal, SUM(debit) AS d, SUM(credit) AS k, SUM(debit) - SUM(credit) AS selisih
  FROM tbl_list_journal
 WHERE status <> 'Cancel'
   AND no_journal IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200',
        'PV-AP/REG/NAG/2026/10/02629',
        'PV-AP/REG/NAG/2026/11/02809-REV_01',
        'SI/APR/2023/01/01865',
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186',
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/02/04267',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02404-REV_01',
        'SI/APR/NAG/2025/12/02430-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'SI/APR/NAG/2025/12/02642-REV_01',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/04/00949-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01468',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01',
        'SI/APR/NAK/2026/06/01357-REV_01')
 GROUP BY no_journal
HAVING ABS(SUM(debit) - SUM(credit)) > 0.005;

-- 3c. COA utang di kontrabon_h harus sama dengan yang di jurnalnya
--     (diharapkan 0 baris).
SELECT h.no_kbon, h.no_coa AS coa_header, j.no_coa AS coa_jurnal
  FROM kontrabon_h h
 INNER JOIN (SELECT no_journal, MIN(no_coa) AS no_coa
               FROM tbl_list_journal
              WHERE type_journal = 'AP - Kontrabon' AND status <> 'Cancel'
                AND (no_coa LIKE '2.11%' OR no_coa LIKE '2.13%')
              GROUP BY no_journal) j ON j.no_journal = h.no_kbon
 WHERE h.no_coa <> j.no_coa
   AND h.no_kbon IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200',
        'PV-AP/REG/NAG/2026/10/02629',
        'PV-AP/REG/NAG/2026/11/02809-REV_01',
        'SI/APR/2023/01/01865',
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186',
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/02/04267',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02404-REV_01',
        'SI/APR/NAG/2025/12/02430-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'SI/APR/NAG/2025/12/02642-REV_01',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/04/00949-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01468',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01',
        'SI/APR/NAK/2026/06/01357-REV_01');

-- 3d. Sisa saldo di COA lama untuk dokumen-dokumen ini. Angka yang tersisa
--     hanyalah milik dokumen lain yang memang sah berada di COA itu; yang
--     penting tidak ada lagi baris dari daftar di atas.
SELECT no_coa, SUM(debit) AS d, SUM(credit) AS k, SUM(debit) - SUM(credit) AS net
  FROM tbl_list_journal
 WHERE status <> 'Cancel'
   AND no_coa IN ('2.10.01','2.11.01','2.11.04','2.11.05','2.11.07')
   AND (no_journal IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200',
        'PV-AP/REG/NAG/2026/10/02629',
        'PV-AP/REG/NAG/2026/11/02809-REV_01',
        'SI/APR/2023/01/01865',
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186',
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/02/04267',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02404-REV_01',
        'SI/APR/NAG/2025/12/02430-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'SI/APR/NAG/2025/12/02642-REV_01',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/04/00949-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01468',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01',
        'SI/APR/NAK/2026/06/01357-REV_01')
        OR reff_doc IN (
        'PV-AP/REG/NAG/2026/07/01782',
        'PV-AP/REG/NAG/2026/08/01974',
        'PV-AP/REG/NAG/2026/09/02200',
        'PV-AP/REG/NAG/2026/10/02629',
        'PV-AP/REG/NAG/2026/11/02809-REV_01',
        'SI/APR/2023/01/01865',
        'SI/APR/2023/01/01958',
        'SI/APR/2023/03/02186',
        'SI/APR/2023/10/03345',
        'SI/APR/2023/12/03741',
        'SI/APR/2024/01/03971',
        'SI/APR/2024/02/04267',
        'SI/APR/2024/03/04334',
        'SI/APR/2024/05/04842',
        'SI/APR/2024/08/05647',
        'SI/APR/2025/02/00284',
        'SI/APR/2025/05/00674',
        'SI/APR/2025/05/00677',
        'SI/APR/2025/05/00875',
        'SI/APR/2025/07/01296',
        'SI/APR/2025/07/01299',
        'SI/APR/2025/07/01310',
        'SI/APR/2025/08/01429',
        'SI/APR/NAG/2025/10/01790-REV_01',
        'SI/APR/NAG/2025/10/01990-REV_01',
        'SI/APR/NAG/2025/11/02282-REV_01',
        'SI/APR/NAG/2025/12/02326-REV_01',
        'SI/APR/NAG/2025/12/02404-REV_01',
        'SI/APR/NAG/2025/12/02430-REV_01',
        'SI/APR/NAG/2025/12/02608-REV_01',
        'SI/APR/NAG/2025/12/02642-REV_01',
        'SI/APR/NAG/2026/03/00610-REV_01',
        'SI/APR/NAG/2026/03/00612-REV_01',
        'SI/APR/NAG/2026/04/00806-REV_01',
        'SI/APR/NAG/2026/04/00938',
        'SI/APR/NAG/2026/04/00949-REV_01',
        'SI/APR/NAG/2026/04/00981-REV_01',
        'SI/APR/NAG/2026/05/01074-REV_01',
        'SI/APR/NAG/2026/06/01323-REV_01',
        'SI/APR/NAG/2026/06/01456-REV_01',
        'SI/APR/NAG/2026/06/01468',
        'SI/APR/NAG/2026/06/01482-REV_01',
        'SI/APR/NAG/2026/06/01485-REV_01',
        'SI/APR/NAK/2026/06/01357-REV_01'))
 GROUP BY no_coa
 ORDER BY no_coa;

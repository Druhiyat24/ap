<?php
/* Mapping memo dipisah per tahun - lihat kolom memo_mapping_v2.tahun.
   Sejak 2027 satu kombinasi kategori bisa punya COA berbeda tiap tahun,
   jadi SETIAP query ke memo_mapping_v2 wajib menyebut tahunnya.

   Dua aturan yang berbeda, jangan ditukar:
   - Halaman master (lihat/tambah/hapus mapping) -> tahun yang DIPILIH user.
   - Transaksi (memo -> PV) -> tahun DOKUMEN, yaitu year(memo_h.tgl_memo).
     Memo lama harus tetap memakai mapping tahun pembuatannya.
*/

if (!function_exists('memoMappingTahun')) {

    /* Tahun yang sedang dilihat di halaman master.
       Urutan: pilihan user -> tahun berjalan. */
    function memoMappingTahun() {
        $t = '';
        if (isset($_POST['tahun_map'])) {
            $t = $_POST['tahun_map'];
        } elseif (isset($_GET['tahun_map'])) {
            $t = $_GET['tahun_map'];
        }

        $t = preg_replace('/[^0-9]/', '', (string) $t);
        if (strlen($t) === 4) {
            return (int) $t;
        }

        return (int) date('Y');
    }

    /* Daftar tahun untuk isi dropdown: yang sudah ada datanya,
       ditambah tahun berjalan dan tahun depan supaya mapping baru bisa dimulai. */
    function memoMappingDaftarTahun($conn) {
        $daftar = array();

        $sql = mysqli_query($conn, "select distinct tahun from memo_mapping_v2 where tahun is not null order by tahun desc");
        if ($sql) {
            while ($r = mysqli_fetch_assoc($sql)) {
                $daftar[] = (int) $r['tahun'];
            }
        }

        $ini = (int) date('Y');
        foreach (array($ini, $ini + 1) as $t) {
            if (!in_array($t, $daftar)) {
                $daftar[] = $t;
            }
        }

        rsort($daftar);
        return $daftar;
    }
}

<?php
// Tombol Excel di laporan: SweetAlert "loading" selama berkasnya disiapkan.
// Diminta pemakai 9 Des 2026.
//
// Ekspor di aplikasi ini berupa UNDUHAN - berkas .xls dikirim langsung oleh
// ekspor_*.php, bukan lewat AJAX - jadi halamannya tidak pernah diberi tahu
// kapan berkasnya selesai. Supaya loading-nya tidak ditutup terlalu cepat
// (ekspor barcode bisa belasan ribu baris), dipakai cara TOKEN:
//
//   1. halaman menambahkan ?dl_token=<angka> ke alamat ekspor;
//   2. berkas ekspor menyetel cookie dl_token berisi angka yang sama tepat
//      sebelum isinya dikirim;
//   3. halaman mengintip cookie itu tiap 400 ms; begitu muncul, artinya
//      server sudah mulai mengirim berkasnya -> loading ditutup.
//
// Jaring pengaman: dialognya boleh ditutup sendiri oleh pemakai (klik di
// luar atau Esc) dan berhenti mengintip setelah 2 menit, jadi tidak pernah
// ada dialog yang nyangkut selamanya.
//
// Dipakai 6 laporan: 4 Cost Accounting Fabric + Purchase Report & Purchase
// Return Report. Satu berkas supaya perilakunya tidak melenceng antar halaman.
?>
<script src="../css/4.1.1/sweetalert2@11.js"></script>
<script type="text/javascript">
function swalEksporMulai(alamat) {
    var token = String(Date.now());
    var pisah = (alamat.indexOf('?') === -1) ? '?' : '&';
    var tujuan = alamat + pisah + 'dl_token=' + token;

    if (typeof Swal === 'undefined') { return tujuan; }

    Swal.fire({
        title: 'Preparing Excel file',
        html: 'Please wait, the report is being generated.<br>' +
              '<small>You may close this message, the download will continue.</small>',
        allowOutsideClick: true,
        allowEscapeKey: true,
        showConfirmButton: false,
        didOpen: function () { Swal.showLoading(); }
    });

    var mulai = Date.now();
    var jam = setInterval(function () {
        var siap = document.cookie.indexOf('dl_token=' + token) !== -1;
        if (siap || Date.now() - mulai > 120000) {
            clearInterval(jam);
            Swal.close();
        }
    }, 400);

    return tujuan;
}
</script>

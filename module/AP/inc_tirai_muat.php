<?php
// Tirai "loading" untuk area TABEL laporan - bukan satu layar penuh.
// Diminta pemakai 9 Des 2026 ("bisakah dibuat loading datatable nya saja").
//
// Cara kerjanya: berkas ini dipasang TEPAT SEBELUM pembungkus tabel
// (#kotakTabel), lalu menyembunyikan pembungkus itu lewat CSS dan menaruh
// panel berputar di tempatnya. Jadi bagian atas halaman - judul, filter,
// tombol - tetap terlihat dan bisa dibaca, yang tertutup hanya tabelnya.
//
// Bonusnya nyata: selama tersembunyi browser tidak perlu menata ribuan baris,
// jadi halamannya ikut lebih cepat siap. Purchase Report sebulan penuh
// menghasilkan HTML sekitar 10 MB.
//
// PENTING - urutannya: pembungkusnya HARUS ditampilkan dulu baru DataTables
// dipasang. DataTables mengukur lebar kolom saat inisialisasi, dan elemen
// display:none lebarnya nol sehingga kolomnya berantakan. Karena itu blok
// $(document).ready di halamannya memanggil tiraiMuatTampilkan() lebih dulu,
// memasang DataTables, baru tiraiMuatSelesai(). Tirainya sendiri masih
// menutupi selama itu, jadi pemakai tidak melihat tabel mentahnya.
//
// Jaring pengaman 60 detik: kalau ada yang tidak beres di JavaScript,
// tabelnya tetap ditampilkan - tidak pernah hilang selamanya.
//
// Dipakai 4 laporan: Purchase Report & Purchase Return Report, masing-masing
// versi Detail dan Global.
?>
<style>
#kotakTabel { display: none; }

#tiraiMuat {
    min-height: 320px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f7f9fd;
    border-top: 1px solid #e5e9f2;
    transition: opacity .2s ease;
}
#tiraiMuat .tirai-isi { text-align: center; }
#tiraiMuat .tirai-putar {
    width: 42px;
    height: 42px;
    margin: 0 auto 12px;
    border: 4px solid #d6ddf0;
    border-top-color: #1E3A8A;
    border-radius: 50%;
    animation: tiraiPutar .8s linear infinite;
}
#tiraiMuat .tirai-teks {
    color: #1E3A8A;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: .3px;
}
#tiraiMuat .tirai-sub {
    color: #6b7280;
    font-size: 12px;
    margin-top: 4px;
}
@keyframes tiraiPutar { to { transform: rotate(360deg); } }
</style>

<div id="tiraiMuat">
    <div class="tirai-isi">
        <div class="tirai-putar"></div>
        <div class="tirai-teks">Loading table</div>
        <div class="tirai-sub">Please wait, preparing the data.</div>
    </div>
</div>

<script type="text/javascript">
// Tampilkan pembungkus tabelnya - dipanggil SEBELUM DataTables dipasang
// supaya lebar kolomnya terukur benar.
function tiraiMuatTampilkan() {
    var k = document.getElementById('kotakTabel');
    if (k) { k.style.display = 'block'; }
}

// Buka tirainya - dipanggil SESUDAH DataTables selesai dipasang.
function tiraiMuatSelesai() {
    tiraiMuatTampilkan();
    var t = document.getElementById('tiraiMuat');
    if (!t) { return; }
    t.style.opacity = '0';
    setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 200);
}

// Jaring pengaman berlapis: kalau blok DataTables di halamannya tidak pernah
// jalan, tabelnya tetap muncul.
window.addEventListener('load', function () { setTimeout(tiraiMuatSelesai, 120); });
setTimeout(tiraiMuatSelesai, 60000);
</script>

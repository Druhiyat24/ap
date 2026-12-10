
<!-- Banner Welcome: dipasang penuh selayar (pilihan B). -->
<style>
#banner_welcome {
    background-image: url('../images/banner-nirwana-3.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    position: relative;
    padding: 24px;
    /* nilai awal; diperhalus oleh skrip di bawah */
    height: calc(100vh - 160px);
    min-height: 420px;
}
#banner_welcome h1 {
    margin: 0;
    text-shadow: 0 2px 6px rgba(0,0,0,.45);
}
</style>

<div id="banner_welcome">
    <h1 class="display-6 text-white"><b style="font-family: MV Boli;font-size: 30px;"><?php echo "Welcome $user"?></b></h1>
</div>

<script>
// Lebarkan banner sampai tepi layar dan tingginya pas sampai bawah,
// tanpa mengubah padding induknya di module/index.php.
function aturBannerWelcome() {
    var b = document.getElementById('banner_welcome');
    if (!b) return;

    b.style.marginLeft = '0px';
    b.style.width = 'auto';

    var kotak = b.getBoundingClientRect();
    b.style.marginLeft = (-kotak.left) + 'px';
    b.style.width = document.documentElement.clientWidth + 'px';

    var tinggi = window.innerHeight - kotak.top;
    b.style.height = tinggi + 'px';

    // buang sisa padding di bawah supaya halaman tidak bisa digulir
    var lebih = document.documentElement.scrollHeight - window.innerHeight;
    if (lebih > 0) b.style.height = (tinggi - lebih) + 'px';
}
window.addEventListener('resize', aturBannerWelcome);
aturBannerWelcome();
</script>

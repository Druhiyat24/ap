/* =====================================================================
   KEMBANG API BERGERAK - edisi Januari / Tahun Baru.
   Navbar ap_dev & ar_dev, plus dasar sidebar ar_dev.

   Berkas kembar, isinya SAMA - ubah dua-duanya:
     ap_dev/module/js/app-navbar-tahunbaru.js
     ar_dev/assets/nds/tahunbaru/nds-tahunbaru.js
   Hanya dimuat kalau login_event() = 'tahunbaru' (31 Des s/d 31 Jan).

   Cara kerja: sebuah <canvas> ditempel DI BELAKANG isi navbar/sidebar
   (z-index -1; wadahnya sudah punya z-index sendiri, jadi menu & dropdown
   tidak terganggu). Roket kecil naik lalu meletus, serpihan emas/warna
   jatuh kena gravitasi lalu padam. Dibuat ringan: serpihan sedikit, satu
   putaran gambar untuk semua kanvas, berhenti saat tab tidak dilihat, dan
   mati kalau pemakai minta animasi dikurangi.
   ===================================================================== */
(function () {
  if (!window.requestAnimationFrame || !document.createElement('canvas').getContext) return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  // emas lebih sering (sesuai rancangan), sesekali berwarna
  var WARNA = ['255,206,84', '255,206,84', '255,226,140', '255,186,60', '255,96,120', '96,160,255', '120,230,170', '190,140,255'];
  var EMAS = '255,200,90', PUTIH = '255,250,236';

  // Tempat kembang api. area(l, t) = batas titik ledak di dalam kanvas.
  // navbar: tetap di pita atas walau menu HP sedang terbuka (navbar jadi tinggi).
  // sidebar: kanvas hanya 420px terbawah (langit di atas pemandangan fajar).
  var TEMPAT = [
    { pilih: 'nav.navbar.bg-primary', nama: 'navbar', r: [22, 32], n: [28, 40], jeda: [.25, .7], titik: 3,
      area: function (l, t) { t = Math.min(t, 70); return { x0: 10, x1: l - 10, y0: t * .25, y1: t * .5, mulai: t }; } },
    { pilih: '.main-header.navbar', nama: 'navbar', r: [17, 25], n: [24, 34], jeda: [.25, .7], titik: 2.8,
      area: function (l, t) { t = Math.min(t, 50); return { x0: 10, x1: l - 10, y0: t * .3, y1: t * .5, mulai: t }; } },
    { pilih: '.main-sidebar', nama: 'sidebar', r: [40, 58], n: [44, 64], jeda: [.6, 1.6], titik: 3.6,
      area: function (l, t) { return { x0: 40, x1: l - 40, y0: t * .17, y1: t * .45, mulai: t * .7 }; } }
  ];

  var panggung = [], simpan = {}, lalu = 0, jalan = false;

  function acak(a, b) { return a + Math.random() * (b - a); }
  function pilih(d) { return d[Math.floor(Math.random() * d.length)]; }

  // bola cahaya (inti putih -> warna -> pudar), dilukis sekali per warna
  function cahaya(rgb) {
    if (simpan[rgb]) return simpan[rgb];
    var c = document.createElement('canvas'); c.width = c.height = 32;
    var g = c.getContext('2d'), r = g.createRadialGradient(16, 16, 0, 16, 16, 16);
    r.addColorStop(0, 'rgba(255,255,255,1)');
    r.addColorStop(.15, 'rgba(255,255,255,.9)');
    r.addColorStop(.3, 'rgba(' + rgb + ',1)');
    r.addColorStop(.5, 'rgba(' + rgb + ',.35)');
    r.addColorStop(1, 'rgba(' + rgb + ',0)');
    g.fillStyle = r; g.fillRect(0, 0, 32, 32);
    return (simpan[rgb] = c);
  }

  function pasang(t) {
    var wadah = document.querySelector(t.pilih);
    if (!wadah) return;
    var kanvas = document.createElement('canvas');
    kanvas.className = 'thb-api-mini thb-api-' + t.nama;
    kanvas.setAttribute('aria-hidden', 'true');
    wadah.insertBefore(kanvas, wadah.firstChild);
    panggung.push({ t: t, kanvas: kanvas, ctx: kanvas.getContext('2d'), l: 0, tg: 0,
                    roket: [], bara: [], jeda: acak(.2, 1) });
  }

  // ukuran kanvas mengikuti wadahnya (navbar bisa berubah tinggi, sidebar bisa diciutkan)
  function ukur(p) {
    var l = p.kanvas.clientWidth, tg = p.kanvas.clientHeight;
    if (l === p.l && tg === p.tg) return;
    var r = Math.min(window.devicePixelRatio || 1, 1.5);
    p.l = l; p.tg = tg;
    p.kanvas.width = Math.round(l * r); p.kanvas.height = Math.round(tg * r);
    p.ctx.setTransform(r, 0, 0, r, 0, 0);
  }

  function luncur(p) {
    var a = p.t.area(p.l, p.tg), x = acak(a.x0, a.x1);
    p.roket.push({ sx: x, sy: a.mulai, tx: x + acak(-6, 6), ty: acak(a.y0, a.y1), x: x, y: a.mulai, u: 0,
                   lama: acak(.45, .75) * (p.t.nama === 'sidebar' ? 1.5 : 1) });
  }

  function ledak(p, x, y) {
    var t = p.t, rad = acak(t.r[0], t.r[1]), n = Math.round(acak(t.n[0], t.n[1]));
    var w1 = pilih(WARNA), w2 = Math.random() < .35 ? pilih(WARNA) : w1, dedalu = Math.random() < .25;
    for (var i = 0; i < n; i++) {
      // arah acak di permukaan bola, dilihat dari depan: tepinya lebih rapat, spt aslinya
      var s = Math.random() * Math.PI * 2, z = acak(-1, 1), v = rad * 1.4 * Math.sqrt(1 - z * z) * acak(.9, 1.05);
      p.bara.push({ x: x, y: y, vx: Math.cos(s) * v, vy: Math.sin(s) * v, umur: 0,
                    hidup: dedalu ? acak(1.6, 2.2) : acak(.9, 1.4), rgb: dedalu ? EMAS : (i % 3 ? w1 : w2),
                    berat: rad * (dedalu ? .35 : .6), px: x, py: y });
    }
    p.bara.push({ kilat: true, x: x, y: y, umur: 0, hidup: .1, rgb: PUTIH, d: Math.min(rad * .8, 30) });
  }

  function gambar(p, dt) {
    var c = p.ctx, t = p.t;
    ukur(p);
    c.clearRect(0, 0, p.l, p.tg);
    if (p.l < 120 || p.tg < 20) return;   // sidebar diciutkan / tersembunyi
    c.globalCompositeOperation = 'lighter';   // latarnya navy gelap: cahaya saling menambah, berpendar

    p.jeda -= dt;
    if (p.jeda <= 0 && p.bara.length < 260) { luncur(p); p.jeda = acak(t.jeda[0], t.jeda[1]); }

    var i, hambat = Math.pow(.25, dt);
    // roket: titik api kecil yang melambat menjelang puncak + percikan
    for (i = p.roket.length - 1; i >= 0; i--) {
      var r = p.roket[i]; r.u += dt;
      var f = Math.min(1, r.u / r.lama), e = 1 - (1 - f) * (1 - f);
      var x0 = r.x, y0 = r.y;
      r.x = r.sx + (r.tx - r.sx) * e; r.y = r.sy + (r.ty - r.sy) * e;
      c.globalAlpha = .5 * Math.min(1, f * 3); c.strokeStyle = 'rgb(' + EMAS + ')'; c.lineWidth = 1;
      c.beginPath(); c.moveTo(x0, y0 + (r.y - y0) * -3); c.lineTo(r.x, r.y); c.stroke();
      c.globalAlpha = Math.min(1, f * 3);
      c.drawImage(cahaya(EMAS), r.x - t.titik, r.y - t.titik, t.titik * 2, t.titik * 2);
      if (f >= 1) { ledak(p, r.x, r.y); p.roket.splice(i, 1); }
    }
    // serpihan: putih-panas -> warna, diperlambat udara, ditarik gravitasi, padam
    for (i = p.bara.length - 1; i >= 0; i--) {
      var b = p.bara[i]; b.umur += dt;
      if (b.umur >= b.hidup) { p.bara.splice(i, 1); continue; }
      var u = b.umur / b.hidup;
      if (b.kilat) {
        c.globalAlpha = 1 - u;
        c.drawImage(cahaya(PUTIH), b.x - b.d / 2, b.y - b.d / 2, b.d, b.d);
        continue;
      }
      b.px = b.x; b.py = b.y;
      b.vx *= hambat; b.vy = b.vy * hambat + b.berat * dt;
      b.x += b.vx * dt; b.y += b.vy * dt;
      var alfa = (u < .6 ? 1 : 1 - (u - .6) / .4) * acak(.75, 1);
      var d = t.titik * (1 - u * .5);
      // ekor panjang = sinar yang memancar dari titik ledak (spt kembang api di rancangan)
      c.globalAlpha = alfa * .8; c.strokeStyle = 'rgb(' + b.rgb + ')'; c.lineWidth = Math.max(.8, d * .3);
      c.beginPath(); c.moveTo(b.x - (b.x - b.px) * 7, b.y - (b.y - b.py) * 7); c.lineTo(b.x, b.y); c.stroke();
      c.globalAlpha = alfa;
      c.drawImage(cahaya(u < .1 ? PUTIH : b.rgb), b.x - d, b.y - d, d * 2, d * 2);
    }
    c.globalAlpha = 1;
  }

  function bingkai(kini) {
    if (!jalan) return;
    var dt = Math.min(.05, Math.max(0, (kini - lalu) / 1000)); lalu = kini;
    for (var i = 0; i < panggung.length; i++) {
      if (window.getComputedStyle(panggung[i].kanvas).display !== 'none') gambar(panggung[i], dt);
    }
    requestAnimationFrame(bingkai);
  }

  function atur() {
    var tampak = !document.hidden && panggung.length > 0;
    if (tampak && !jalan) { jalan = true; lalu = performance.now(); requestAnimationFrame(bingkai); }
    if (!tampak) jalan = false;
  }

  function mulai() {
    for (var i = 0; i < TEMPAT.length; i++) pasang(TEMPAT[i]);
    document.addEventListener('visibilitychange', atur);
    atur();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai);
  else mulai();
})();

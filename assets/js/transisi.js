// Animasi pindah halaman
document.addEventListener('click', function (e) {
  const link = e.target.closest('a[href*="login.php"], a[href*="register.php"]');
  if (!link || e.ctrlKey || e.metaKey || e.shiftKey) return;
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  e.preventDefault();
  document.body.classList.add('keluar');
  setTimeout(() => { location.href = link.href; }, 300);
});
window.addEventListener('pageshow', () => document.body.classList.remove('keluar'));

// Suara + loading saat login berhasil
document.addEventListener('submit', async function (e) {
  const form = e.target;
  if (!form.querySelector('#identifier') || !location.pathname.includes('login.php')) return;
  e.preventDefault();

  const audio = new AudioContext(); // dibuat saat tombol diklik agar tidak diblokir

  try {
    const hasil = await fetch(location.href, { method: 'POST', body: new FormData(form) });
    if (!hasil.ok || hasil.url.includes('login.php')) return form.submit(); // gagal: tampilkan error

    const layar = document.createElement('div');
    layar.className = 'layar-loading';
    layar.innerHTML = '<div class="putar"></div><b>Login berhasil</b><span>Memuat dashboard...</span>';
    document.documentElement.appendChild(layar);

    console.log('suara mulai', audio.state);
    await audio.resume();
    [523, 659, 784, 1047].forEach(function (nada, i) {
      const osc = audio.createOscillator();
      const vol = audio.createGain();
      const mulai = audio.currentTime + i * 0.18;
      osc.frequency.value = nada;
      vol.gain.setValueAtTime(0.3, mulai);
      vol.gain.exponentialRampToValueAtTime(0.001, mulai + 0.5);
      osc.connect(vol).connect(audio.destination);
      osc.start(mulai);
      osc.stop(mulai + 0.5);
    });

    setTimeout(() => { location.href = hasil.url; }, 1800);
  } catch (err) {
    form.submit();
  }
});

// Suara klik halus
let suaraKlik;
document.addEventListener('pointerdown', function (e) {
  if (!e.target.closest('a, button, select, label, .landing-feature-card, .stat-card')) return;

  suaraKlik = suaraKlik || new AudioContext();
  suaraKlik.resume();

  const osc = suaraKlik.createOscillator();
  const vol = suaraKlik.createGain();
  const t = suaraKlik.currentTime;
  osc.frequency.value = 700;
  vol.gain.setValueAtTime(0.3, t);
  vol.gain.exponentialRampToValueAtTime(0.001, t + 0.15);
  osc.connect(vol).connect(suaraKlik.destination);
  osc.start(t);
  osc.stop(t + 0.15);
});

// Tunda pindah halaman sebentar agar bunyinya terdengar
document.addEventListener('click', function (e) {
  const a = e.target.closest('a[href]');
  if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey) return;
  if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-confirm')) return;
  if (a.getAttribute('href').startsWith('#') || a.origin !== location.origin) return;

  e.preventDefault();
  setTimeout(() => { location.href = a.href; }, 180);
});

// Sembunyikan / tampilkan sidebar
(function () {
  const judul = document.querySelector('.topbar-left');
  if (!judul || !document.querySelector('.app-sidebar')) return;

  const tombol = document.createElement('button');
  tombol.type = 'button';
  tombol.className = 'btn-icon tombol-sidebar';
  tombol.textContent = '☰';
  tombol.setAttribute('aria-label', 'Sembunyikan atau tampilkan sidebar');
  judul.prepend(tombol);

  if (localStorage.getItem('sidebarTutup') === '1') {
    document.body.classList.add('sidebar-tutup');
  }

  tombol.addEventListener('click', function () {
    const tutup = document.body.classList.toggle('sidebar-tutup');
    localStorage.setItem('sidebarTutup', tutup ? '1' : '0');
  });
})();

// Suara saat ada notifikasi baru
(function () {
  if (!document.querySelector('.app-sidebar')) return;
  const alamat = document.currentScript.src.split('assets/js/')[0] + 'api/unread_count.php';
  const audio = new AudioContext();
  document.addEventListener('pointerdown', () => audio.resume());

  function ting() {
    audio.resume();
    [988, 1319].forEach(function (nada, i) {
      const osc = audio.createOscillator();
      const vol = audio.createGain();
      const t = audio.currentTime + i * 0.2;
      osc.frequency.value = nada;
      vol.gain.setValueAtTime(0.3, t);
      vol.gain.exponentialRampToValueAtTime(0.001, t + 0.6);
      osc.connect(vol).connect(audio.destination);
      osc.start(t);
      osc.stop(t + 0.6);
    });
  }

  async function cek() {
    const data = await (await fetch(alamat, { cache: 'no-store' })).json();
    if (!data.success) return;

    const kunci = 'notif_' + data.user;
    const lama = localStorage.getItem(kunci);
    localStorage.setItem(kunci, data.count);
    if (lama !== null && data.count > Number(lama)) ting();

    const lonceng = document.querySelector('button[aria-label="Notifikasi"]');
    if (!lonceng) return;
    let angka = document.getElementById('topbarNotifBadge');
    if (!angka && data.count > 0) {
      angka = document.createElement('span');
      angka.id = 'topbarNotifBadge';
      angka.className = 'notif-badge';
      lonceng.appendChild(angka);
    }
    if (angka) {
      angka.textContent = data.count > 9 ? '9+' : data.count;
      angka.hidden = data.count === 0;
    }
  }

  cek();
  setInterval(cek, 10000);
})();
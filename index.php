<?php
/**
 * CampusCare — Landing Page & Entry Point
 * Mengarahkan pengguna yang sudah login ke dashboard sesuai role.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if (Auth::check()) {
    if (Auth::isAdmin()) {
        redirect('petugas/dashboard.php');
    }
    redirect('mahasiswa/dashboard.php');
}

// Ambil statistik ringkas live dari DB jika sudah tersedia
$stats = ['total' => 0, 'selesai' => 0, 'diproses' => 0];
$avgRating = 0.0;
$dbReady = true;

try {
    $complaintModel = new Complaint();
    $stats = $complaintModel->getStats();
    $ratingSummary = (new Rating())->getSummary();
    $avgRating = $ratingSummary['average'];
} catch (Throwable $e) {
    $dbReady = false;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(APP_NAME) ?> — <?= e(APP_TAGLINE) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-mark.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="bg-white">

  <!-- Navbar -->
  <nav class="landing-nav py-3">
    <div class="container d-flex align-items-center justify-content-between gap-3">
      <a href="<?= e(url('index.php')) ?>" class="brand-link">
       <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-mark.png')) ?>">
        <img src="<?= e(url('assets/images/logo-mark.png')) ?>" alt="CampusCare" class="brand-logo">
       <div class="brand-text">
          <span class="brand-name">CampusCare</span>
          <span class="brand-tag">Layanan Fasilitas Kampus</span>
        </div>
      </a>
      <div class="d-none d-md-flex align-items-center gap-4 text-muted small fw-medium">
        <a href="#fitur" class="text-decoration-none text-reset">Fitur</a>
        <a href="#alur" class="text-decoration-none text-reset">Alur Kerja</a>
        <a href="#kategori" class="text-decoration-none text-reset">Kategori</a>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-maroon btn-sm px-3">Masuk</a>
        <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-maroon btn-sm px-3">Daftar</a>
      </div>
    </div>
  </nav>

  <!-- Hero -->
  <section class="landing-hero">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-lg-6">
          <span class="hero-pill">
            <i data-lucide="shield-check" style="width:15px;height:15px;"></i>
            Transparan, Cepat &amp; Terintegrasi
          </span>
          <h1 class="hero-title">
            Laporkan Kerusakan Fasilitas Kampus dalam <span class="text-maroon">Satu Platform.</span>
          </h1>
          <p class="text-muted fs-6 mb-4" style="max-width:520px;line-height:1.7;">
            CampusCare memudahkan mahasiswa menyampaikan pengaduan fasilitas kampus secara terstruktur, lengkap dengan bukti foto, opsi anonim, dan pemantauan progres penanganan secara real-time.
          </p>
          <div class="d-flex flex-wrap gap-3 mb-4">
            <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-maroon px-4 py-2">
              <i data-lucide="plus-circle"></i> Buat Pengaduan Sekarang
            </a>
            <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-maroon px-4 py-2">
              <i data-lucide="log-in"></i> Masuk ke Akun
            </a>
          </div>
          <?php if ($dbReady): ?>
            <div class="d-flex flex-wrap gap-4 pt-2 border-top" style="border-color:var(--cc-border-subtle)!important;">
              <div>
                <div class="fw-bold fs-5 text-dark tabular-nums"><?= (int) $stats['total'] ?></div>
                <div class="small text-muted">Total Laporan</div>
              </div>
              <div>
                <div class="fw-bold fs-5 text-success tabular-nums"><?= (int) $stats['selesai'] ?></div>
                <div class="small text-muted">Telah Selesai</div>
              </div>
              <div>
                <div class="fw-bold fs-5 text-maroon tabular-nums"><?= $avgRating > 0 ? number_format($avgRating, 1) . ' / 5' : '—' ?></div>
                <div class="small text-muted">Rata-rata Kepuasan</div>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <div class="col-lg-6">
          <div class="hero-mockup-card">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
              <div>
                <div class="fw-bold text-dark">Pantau Progres Laporan</div>
                <div class="small text-muted">Update status &amp; penugasan teknisi</div>
              </div>
              <span class="status-badge status-progress"><span class="status-dot"></span>Diproses</span>
            </div>
            <div class="p-3 rounded-3 mb-3" style="background:var(--cc-pink-soft);border:1px solid var(--cc-pink-border);">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="ticket-code">CC-202612-0006</span>
                <span class="small text-muted">Gedung C · R.401</span>
              </div>
              <div class="fw-semibold text-dark mb-2">Dua lampu LED kelas berkedip dan mati</div>
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Progres Penanganan</span>
                <span class="fw-semibold text-maroon">65%</span>
              </div>
              <div class="progress progress-cc">
                <div class="progress-bar" style="width:65%;"></div>
              </div>
            </div>
            <div class="d-flex flex-column gap-2">
              <div class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light">
                <div class="d-flex align-items-center gap-2 small">
                  <i data-lucide="wrench" class="text-maroon" style="width:16px;height:16px;"></i>
                  <span><strong>Agus Prasetyo</strong> — Tim Kelistrikan</span>
                </div>
                <span class="badge bg-white text-dark border">Ditugaskan</span>
              </div>
              <div class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light">
                <div class="d-flex align-items-center gap-2 small">
                  <i data-lucide="bell-ring" class="text-success" style="width:16px;height:16px;"></i>
                  <span>Notifikasi otomatis di setiap tahap</span>
                </div>
                <span class="badge bg-success-subtle text-success">Aktif</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Features -->
  <section id="fitur" class="py-5" style="background:var(--cc-bg);">
    <div class="container py-3">
      <div class="text-center mb-5">
        <span class="text-maroon fw-bold small text-uppercase" style="letter-spacing:0.06em;">Fitur Utama</span>
        <h2 class="fw-bold mt-2 mb-2">Dirancang untuk Kecepatan &amp; Akuntabilitas</h2>
        <p class="text-muted mx-auto" style="max-width:560px;">Seluruh proses pelaporan hingga evaluasi kepuasan terdokumentasi rapi dalam satu sistem terpadu.</p>
      </div>
      <div class="row g-4">
        <div class="col-md-6 col-lg-3">
          <div class="landing-feature-card">
            <div class="stat-icon stat-icon-maroon mb-3"><i data-lucide="camera"></i></div>
            <h5 class="fw-bold fs-6 mb-2">Bukti Foto &amp; Anonim</h5>
            <p class="text-muted small mb-0">Unggah foto kerusakan secara langsung dan pilih opsi anonim bila ingin menjaga privasi identitas pelapor.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="landing-feature-card">
            <div class="stat-icon stat-icon-purple mb-3"><i data-lucide="activity"></i></div>
            <h5 class="fw-bold fs-6 mb-2">Tracking Real-Time</h5>
            <p class="text-muted small mb-0">Pantau status, persentase progres pengerjaan, riwayat perubahan, serta teknisi yang ditugaskan.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="landing-feature-card">
            <div class="stat-icon stat-icon-blue mb-3"><i data-lucide="message-square"></i></div>
            <h5 class="fw-bold fs-6 mb-2">Diskusi &amp; Notifikasi</h5>
            <p class="text-muted small mb-0">Berkomunikasi langsung dengan petugas bila diperlukan detail tambahan dengan notifikasi otomatis.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="landing-feature-card">
            <div class="stat-icon stat-icon-green mb-3"><i data-lucide="star"></i></div>
            <h5 class="fw-bold fs-6 mb-2">Bukti &amp; Evaluasi</h5>
            <p class="text-muted small mb-0">Lihat foto bukti sesudah perbaikan dan berikan rating 1–5 bintang beserta ulasan layanan.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Workflow -->
  <section id="alur" class="py-5 bg-white">
    <div class="container py-3">
      <div class="text-center mb-5">
        <span class="text-maroon fw-bold small text-uppercase" style="letter-spacing:0.06em;">Alur Kerja</span>
        <h2 class="fw-bold mt-2 mb-2">4 Langkah Mudah Menangani Kerusakan</h2>
      </div>
      <div class="row g-4">
        <?php
        $steps = [
            ['01', 'Kirim Laporan', 'Pilih kategori, gedung, ruangan, jelaskan masalah, dan lampirkan foto bukti.'],
            ['02', 'Verifikasi Petugas', 'Admin memeriksa kelengkapan laporan dan memastikan tidak terjadi duplikasi.'],
            ['03', 'Penugasan & Perbaikan', 'Teknisi terkait ditugaskan dan progres pengerjaan diperbarui hingga 100%.'],
            ['04', 'Selesai & Penilaian', 'Petugas mengunggah bukti penyelesaian, lalu mahasiswa memberi rating dan ulasan.'],
        ];
        foreach ($steps as [$num, $title, $desc]):
        ?>
          <div class="col-md-6 col-lg-3">
            <div class="p-4 rounded-4 border h-100" style="border-color:var(--cc-border)!important;">
              <div class="d-inline-flex align-items-center justify-content-center rounded-3 fw-bold mb-3" style="width:42px;height:42px;background:var(--cc-pink);color:var(--cc-maroon);"><?= $num ?></div>
              <h6 class="fw-bold mb-2"><?= e($title) ?></h6>
              <p class="small text-muted mb-0"><?= e($desc) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Categories -->
  <section id="kategori" class="py-5" style="background:var(--cc-bg);">
    <div class="container py-2 text-center">
      <span class="text-maroon fw-bold small text-uppercase" style="letter-spacing:0.06em;">Kategori Fasilitas</span>
      <h2 class="fw-bold mt-2 mb-4">Cakupan Pelaporan Lengkap</h2>
      <div class="d-flex flex-wrap justify-content-center gap-2">
        <?php
        $cats = [
            ['zap', 'Listrik'], ['wind', 'AC'], ['droplets', 'Toilet'],
            ['armchair', 'Meja dan Kursi'], ['wifi', 'Wi-Fi'], ['projector', 'Proyektor'],
            ['sparkles', 'Kebersihan'], ['school', 'Fasilitas Kelas'], ['package', 'Lainnya'],
        ];
        foreach ($cats as [$icon, $name]):
        ?>
          <span class="d-inline-flex align-items-center gap-2 bg-white border rounded-pill px-3 py-2 small fw-medium shadow-sm">
            <i data-lucide="<?= $icon ?>" class="text-maroon" style="width:15px;height:15px;"></i>
            <?= e($name) ?>
          </span>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="py-4 bg-white border-top">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
      <span>&copy; <?= date('Y') ?> <strong class="text-maroon">CampusCare</strong> — Sistem Informasi Pengaduan Fasilitas Kampus.</span>
      <span>Built with PHP Native OOP · MySQL · Bootstrap 5</span>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
  <script>lucide.createIcons();</script>
  <script src="<?= e(url('assets/js/transisi.js')) ?>"></script>
  <script src="<?= e(url('assets/js/transisi.js')) ?>"></script>
</body>
</html>

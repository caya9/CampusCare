<?php
/**
 * CampusCare — Halaman Login (NIM / Email + Password)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'petugas/dashboard.php' : 'mahasiswa/dashboard.php');
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password   = (string) ($_POST['password'] ?? '');

        $auth = new Auth();
        $result = $auth->login($identifier, $password);

        if ($result['success']) {
            set_flash('success', 'Selamat datang kembali, ' . $result['user']['name'] . '!');
            if ($result['user']['role'] === 'admin') {
                redirect('petugas/dashboard.php');
            }
            redirect('mahasiswa/dashboard.php');
        } else {
            $error = $result['message'];
        }
    }
}

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-mark.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="auth-body">
  <div class="auth-wrapper">
    <div class="auth-form-panel">
      <div class="auth-form-box">

        <div class="auth-logo">
          <div class="auth-logo-baris">
            <img src="<?= e(url('assets/images/logo-mark.png')) ?>" alt="">
            <div class="auth-logo-nama">Campus<span>Care</span></div>
          </div>
          <div>Sistem Informasi Pengaduan Fasilitas Kampus</div>
        </div>

        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-cc alert-cc-<?= e($f['type']) ?> mb-3">
            <i data-lucide="<?= $f['type'] === 'success' ? 'check-circle-2' : 'info' ?>" class="alert-cc-icon"></i>
            <div><?= e($f['message']) ?></div>
          </div>
        <?php endforeach; ?>

        <?php if ($error !== ''): ?>
          <div class="alert alert-cc alert-cc-danger mb-3">
            <i data-lucide="alert-circle" class="alert-cc-icon"></i>
            <div><?= e($error) ?></div>
          </div>
        <?php endif; ?>

        <form method="POST" action="" novalidate>
          <?= Auth::csrfField() ?>

          <div class="mb-3">
            <label for="identifier" class="form-label">NIM / Email</label>
            <input type="text" id="identifier" name="identifier" class="form-control" placeholder="Contoh: 2023101001" value="<?= e($identifier) ?>" required autofocus>
          </div>

          <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <div class="input-group">
              <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password Anda" required>
              <button type="button" class="btn btn-outline-secondary border" data-toggle-password="#password" aria-label="Tampilkan password">
                <i data-lucide="eye"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-maroon w-100 justify-content-center py-2 mt-2" data-loading-text="Memverifikasi...">
            Masuk
          </button>
        </form>

        <a href="<?= e(url('auth/forgot_password.php')) ?>" class="d-inline-block text-maroon mt-3">Lupa password?</a>
        <div>Mahasiswa belum punya akun?
          <a href="<?= e(url('auth/register.php')) ?>" class="text-maroon">Daftar</a>
        </div>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
  <script src="<?= e(url('assets/js/transisi.js')) ?>"></script>
  <script src="<?= e(url('assets/js/transisi.js')) ?>"></script>
</body>
</html>

<?php
/**
 * CampusCare — Lupa Password
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'petugas/dashboard.php' : 'mahasiswa/dashboard.php');
}

$error = '';
$resetLink = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman.';
    } else {
        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $auth = new Auth();
        $res = $auth->createResetToken($identifier);
        if ($res['success']) {
            $resetLink = url('auth/reset_password.php?token=' . urlencode($res['token']));
        } else {
            $error = $res['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lupa Password — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-mark.png')) ?>">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="auth-body d-flex align-items-center justify-content-center p-3">
  <div class="cc-card p-4 p-md-5" style="width:100%;max-width:460px;">
    <a href="<?= e(url('index.php')) ?>" class="brand-link mb-4">
      <img src="<?= e(url('assets/images/logo-mark.png')) ?>" alt="CampusCare" class="brand-logo">
      <div class="brand-text">
        <span class="brand-name">CampusCare</span>
        <span class="brand-tag">Pemulihan Akun</span>
      </div>
    </a>

    <h1 class="fw-bold fs-4 mb-1 text-dark">Lupa Password?</h1>
    <p class="text-muted small mb-4">Masukkan NIM atau alamat email yang terdaftar untuk membuat tautan reset password.</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-cc alert-cc-danger mb-3">
        <i data-lucide="alert-circle" class="alert-cc-icon"></i>
        <div><?= e($error) ?></div>
      </div>
    <?php endif; ?>

    <?php if ($resetLink !== ''): ?>
      <div class="alert alert-cc alert-cc-success mb-3">
        <i data-lucide="check-circle-2" class="alert-cc-icon"></i>
        <div>
          <strong>Tautan reset berhasil dibuat!</strong><br>
          <span class="small">Token berlaku selama 60 menit. Karena berjalan di lingkungan lokal (XAMPP tanpa SMTP), klik tombol di bawah untuk melanjutkan:</span>
        </div>
      </div>
      <a href="<?= e($resetLink) ?>" class="btn btn-maroon w-100 justify-content-center mb-3">
        <i data-lucide="key"></i> Buka Halaman Reset Password
      </a>
    <?php else: ?>
      <form method="POST" action="" novalidate>
        <?= Auth::csrfField() ?>
        <div class="mb-3">
          <label for="identifier" class="form-label">NIM atau Email Terdaftar</label>
          <input type="text" id="identifier" name="identifier" class="form-control" placeholder="Contoh: 2023101001" value="<?= e($identifier) ?>" required autofocus>
        </div>
        <button type="submit" class="btn btn-maroon w-100 justify-content-center py-2" data-loading-text="Membuat tautan...">
          <i data-lucide="send"></i> Buat Tautan Reset
        </button>
      </form>
    <?php endif; ?>

    <div class="text-center mt-4">
      <a href="<?= e(url('auth/login.php')) ?>" class="small text-maroon text-decoration-none fw-medium">
        <i data-lucide="arrow-left" style="width:14px;height:14px;"></i> Kembali ke halaman masuk
      </a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
  <script src="<?= e(url('assets/js/transisi.js')) ?>"></script>
</body>
</html>

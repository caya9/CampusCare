<?php
/**
 * CampusCare — Reset Password dengan Token
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

$token = trim((string) ($_GET['token'] ?? ($_POST['token'] ?? '')));
$auth = new Auth();
$tokenUser = $auth->findUserByResetToken($token);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $res = $auth->resetPassword(
            $token,
            (string) ($_POST['password'] ?? ''),
            (string) ($_POST['password_confirmation'] ?? '')
        );
        if ($res['success']) {
            set_flash('success', $res['message']);
            redirect('auth/login.php');
        }
        $error = $res['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password — <?= e(APP_NAME) ?></title>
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

    <?php if (!$tokenUser): ?>
      <div class="alert alert-cc alert-cc-danger mb-3">
        <i data-lucide="alert-circle" class="alert-cc-icon"></i>
        <div>Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan ajukan permintaan baru.</div>
      </div>
      <a href="<?= e(url('auth/forgot_password.php')) ?>" class="btn btn-maroon w-100 justify-content-center">
        Ajukan Reset Ulang
      </a>
    <?php else: ?>
      <h1 class="fw-bold fs-4 mb-1 text-dark">Atur Password Baru</h1>
      <p class="text-muted small mb-4">Halo <strong><?= e($tokenUser['name']) ?></strong>, silakan masukkan password baru untuk akun Anda.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-cc alert-cc-danger mb-3">
          <i data-lucide="alert-circle" class="alert-cc-icon"></i>
          <div><?= e($error) ?></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="" novalidate>
        <?= Auth::csrfField() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <div class="mb-3">
  <label for="password" class="form-label">Password Baru</label>
  <div class="input-group">
    <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required autofocus>
    <button type="button" class="btn btn-outline-secondary border" data-toggle-password="#password" aria-label="Tampilkan password">
      <i data-lucide="eye"></i>
    </button>
  </div>
</div>
<div class="mb-3">
  <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
  <div class="input-group">
    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi password baru" required>
    <button type="button" class="btn btn-outline-secondary border" data-toggle-password="#password_confirmation" aria-label="Tampilkan password">
      <i data-lucide="eye"></i>
    </button>
  </div>
</div>

        <button type="submit" class="btn btn-maroon w-100 justify-content-center py-2" data-loading-text="Menyimpan...">
          <i data-lucide="save"></i> Simpan Password Baru
        </button>
      </form>
    <?php endif; ?>

    <div class="text-center mt-4">
      <a href="<?= e(url('auth/login.php')) ?>" class="small text-maroon text-decoration-none fw-medium">Kembali ke halaman masuk</a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
  <script src="<?= e(url('assets/js/transisi.js')) ?>"></script>
</body>
</html>

<?php
/**
 * CampusCare — Halaman Registrasi Mahasiswa
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'petugas/dashboard.php' : 'mahasiswa/dashboard.php');
}

$error = '';
$old = ['name' => '', 'nim' => '', 'email' => '', 'study_program' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'name'          => trim((string) ($_POST['name'] ?? '')),
        'nim'           => strtoupper(trim((string) ($_POST['nim'] ?? ''))),
        'email'         => strtolower(trim((string) ($_POST['email'] ?? ''))),
        'study_program' => trim((string) ($_POST['study_program'] ?? '')),
        'phone'         => trim((string) ($_POST['phone'] ?? '')),
    ];

    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $auth = new Auth();
        $result = $auth->register($_POST);
        if ($result['success']) {
            set_flash('success', 'Registrasi berhasil! Silakan masuk menggunakan NIM dan password Anda.');
            redirect('auth/login.php');
        }
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun Mahasiswa — <?= e(APP_NAME) ?></title>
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

        <?php if ($error !== ''): ?>
          <div class="alert alert-cc alert-cc-danger mb-3">
            <div><?= e($error) ?></div>
          </div>
        <?php endif; ?>

        <form method="POST" action="" novalidate>
          <?= Auth::csrfField() ?>

          <div class="mb-3">
            <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" id="name" name="name" class="form-control" placeholder="Nama sesuai KTM" value="<?= e($old['name']) ?>" required>
          </div>

          <div class="mb-3">
            <label for="nim" class="form-label">NIM <span class="text-danger">*</span></label>
            <input type="text" id="nim" name="nim" class="form-control" placeholder="Contoh: 2024101055" value="<?= e($old['nim']) ?>" required>
          </div>

          <div class="mb-3">
            <label for="study_program" class="form-label">Program Studi <span class="text-danger">*</span></label>
            <select id="study_program" name="study_program" class="form-select" required>
              <option value="">-- Pilih Program Studi --</option>
              <?php
              $prodis = [
                  'Teknik Informatika', 'Sistem Informasi', 'Teknik Elektro', 'Teknik Sipil',
                  'Teknik Mesin', 'Manajemen', 'Akuntansi', 'Ilmu Komunikasi', 'Desain Komunikasi Visual', 'Lainnya',
              ];
              foreach ($prodis as $p):
              ?>
                <option value="<?= e($p) ?>" <?= $old['study_program'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label for="email" class="form-label">Email Aktif <span class="text-danger">*</span></label>
            <input type="email" id="email" name="email" class="form-control" placeholder="nama@student.ac.id" value="<?= e($old['email']) ?>" required>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
              <input type="password" id="password" name="password" class="form-control" placeholder="Min. 8 karakter" required>
            </div>
            <div class="col-sm-6">
              <label for="password_confirmation" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
              <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi password" required>
            </div>
          </div>

          <button type="submit" class="btn btn-maroon w-100 justify-content-center py-2 mt-2" data-loading-text="Mendaftarkan akun...">
            Daftar Akun
          </button>
        </form>

        <div class="mt-3">Sudah punya akun?
          <a href="<?= e(url('auth/login.php')) ?>" class="text-maroon">Masuk di sini</a>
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

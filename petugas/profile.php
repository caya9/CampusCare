<?php
/**
 * CampusCare — Profil Admin / Petugas
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$admin = require_auth('admin');
$adminId = (int) $admin['id'];
$userModel = new User();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $res = $userModel->updateProfile($adminId, $_POST);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'upload_avatar') {
        $file = $_FILES['avatar'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            set_flash('danger', 'Pilih file foto terlebih dahulu.');
        } else {
            $up = (new Uploader(3 * 1024 * 1024))->uploadImage($file, 'avatars');
            if ($up['success']) {
                $userModel->updateAvatar($adminId, $up['path']);
                set_flash('success', 'Foto profil berhasil diperbarui.');
            } else {
                set_flash('danger', $up['error'] ?? 'Gagal mengunggah foto.');
            }
        }
    } elseif ($action === 'remove_avatar') {
        $userModel->removeAvatar($adminId);
        set_flash('success', 'Foto profil berhasil dihapus.');
    } elseif ($action === 'change_password') {
        $res = $userModel->changePassword(
            $adminId,
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    }

    (new Auth())->refreshSessionUser();
    redirect('petugas/profile.php');
}

$profile = $userModel->getProfile($adminId) ?? $admin;

$pageTitle = 'Profil Petugas';
$pageSubtitle = 'Kelola informasi akun dan keamanan password';
$activeNav = 'profile';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="cc-card">
      <div class="cc-card-body text-center">
        <div class="mb-3 d-inline-block"><?= render_avatar($profile, 'avatar-xl') ?></div>
        <h3 class="fw-bold fs-5 text-dark mb-1"><?= e($profile['name']) ?></h3>
        <div class="text-muted small mb-2"><?= e($profile['nim']) ?> · Admin / Petugas</div>
        <span class="badge bg-maroon-soft text-maroon border border-maroon-soft rounded-pill px-3 py-1">
          <?= e($profile['study_program'] ?? 'Unit Sarpras') ?>
        </span>

        <form method="POST" action="" enctype="multipart/form-data" class="mt-4 pt-3 border-top text-start">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="upload_avatar">
          <label class="form-label">Ubah Foto Profil</label>
          <input type="file" name="avatar" class="form-control form-control-sm mb-2" accept="image/jpeg,image/png,image/webp" required>
          <button type="submit" class="btn btn-maroon btn-sm w-100 justify-content-center">
            <i data-lucide="upload"></i> Simpan Foto
          </button>
        </form>
        <?php if (!empty($profile['avatar'])): ?>
          <form method="POST" action="" class="mt-2" data-confirm="Hapus foto profil saat ini?">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="remove_avatar">
            <button type="submit" class="btn btn-outline-danger btn-sm w-100 justify-content-center">Hapus Foto</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="user-cog"></i> Informasi Akun</h3>
      </div>
      <div class="cc-card-body">
        <form method="POST" action="">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Nama Lengkap</label>
              <input type="text" name="name" class="form-control" value="<?= e($profile['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">ID Petugas</label>
              <input type="text" class="form-control bg-light" value="<?= e($profile['nim']) ?>" disabled>
            </div>
            <div class="col-md-6">
              <label class="form-label">Unit / Bagian</label>
              <input type="text" name="study_program" class="form-control" value="<?= e($profile['study_program']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">No. Telepon</label>
              <input type="text" name="phone" class="form-control" value="<?= e($profile['phone']) ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="<?= e($profile['email']) ?>" required>
            </div>
          </div>
          <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn btn-maroon"><i data-lucide="save"></i> Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>

    <div class="cc-card">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="lock"></i> Ubah Password</h3>
      </div>
      <div class="cc-card-body">
        <form method="POST" action="">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="change_password">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Password Saat Ini</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Password Baru</label>
              <input type="password" name="new_password" class="form-control" placeholder="Min. 8 karakter" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Konfirmasi Password Baru</label>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
          </div>
          <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn btn-outline-maroon"><i data-lucide="key-round"></i> Perbarui Password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

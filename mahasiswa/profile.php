<?php
/**
 * CampusCare — Profil Mahasiswa (Edit Profil, Foto Profil, Ganti Password)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$user = require_auth('mahasiswa');
$userId = (int) $user['id'];
$userModel = new User();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $res = $userModel->updateProfile($userId, $_POST);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'upload_avatar') {
        $file = $_FILES['avatar'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            set_flash('danger', 'Pilih file foto profil terlebih dahulu.');
        } else {
            $up = (new Uploader(3 * 1024 * 1024))->uploadImage($file, 'avatars');
            if ($up['success']) {
                $userModel->updateAvatar($userId, $up['path']);
                set_flash('success', 'Foto profil berhasil diperbarui.');
            } else {
                set_flash('danger', $up['error'] ?? 'Gagal mengunggah foto profil.');
            }
        }
    } elseif ($action === 'remove_avatar') {
        $userModel->removeAvatar($userId);
        set_flash('success', 'Foto profil telah dihapus.');
    } elseif ($action === 'change_password') {
        $res = $userModel->changePassword(
            $userId,
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    }

    (new Auth())->refreshSessionUser();
    redirect('mahasiswa/profile.php');
}

$profile = $userModel->getProfile($userId) ?? $user;

$pageTitle = 'Profil Saya';
$pageSubtitle = 'Kelola informasi akun dan keamanan password Anda';
$activeNav = 'profile';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-4">
  <!-- Avatar & Summary -->
  <div class="col-lg-4">
    <div class="cc-card">
      <div class="cc-card-body text-center">
        <div class="mb-3 d-inline-block">
          <?= render_avatar($profile, 'avatar-xl') ?>
        </div>
        <h3 class="fw-bold fs-5 text-dark mb-1"><?= e($profile['name']) ?></h3>
        <div class="text-muted small mb-2"><?= e($profile['nim']) ?> · Mahasiswa</div>
        <span class="badge bg-maroon-soft text-maroon border border-maroon-soft rounded-pill px-3 py-1">
          <?= e($profile['study_program'] ?? '-') ?>
        </span>

        <form method="POST" action="" enctype="multipart/form-data" class="mt-4 pt-3 border-top text-start">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="upload_avatar">
          <label class="form-label">Ubah Foto Profil</label>
          <input type="file" name="avatar" class="form-control form-control-sm mb-2" accept="image/jpeg,image/png,image/webp" required>
          <div class="small text-muted mb-3">JPG, PNG, WEBP · Maks. 3 MB</div>
          <button type="submit" class="btn btn-maroon btn-sm w-100 justify-content-center">
            <i data-lucide="upload"></i> Simpan Foto
          </button>
        </form>

        <?php if (!empty($profile['avatar'])): ?>
          <form method="POST" action="" class="mt-2" data-confirm="Hapus foto profil saat ini?">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="remove_avatar">
            <button type="submit" class="btn btn-outline-danger btn-sm w-100 justify-content-center">
              <i data-lucide="trash-2"></i> Hapus Foto
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Forms -->
  <div class="col-lg-8">
    <!-- Edit Profile -->
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="user-pen"></i> Informasi Pribadi</h3>
      </div>
      <div class="cc-card-body">
        <form method="POST" action="">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="name" class="form-label">Nama Lengkap</label>
              <input type="text" id="name" name="name" class="form-control" value="<?= e($profile['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">NIM</label>
              <input type="text" class="form-control bg-light" value="<?= e($profile['nim']) ?>" disabled>
            </div>
            <div class="col-md-6">
              <label for="study_program" class="form-label">Program Studi</label>
              <input type="text" id="study_program" name="study_program" class="form-control" value="<?= e($profile['study_program']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="phone" class="form-label">Nomor Telepon / WA</label>
              <input type="text" id="phone" name="phone" class="form-control" value="<?= e($profile['phone']) ?>">
            </div>
            <div class="col-12">
              <label for="email" class="form-label">Email</label>
              <input type="email" id="email" name="email" class="form-control" value="<?= e($profile['email']) ?>" required>
            </div>
          </div>
          <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn btn-maroon">
              <i data-lucide="save"></i> Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Change Password -->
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
              <label for="current_password" class="form-label">Password Saat Ini</label>
              <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label for="new_password" class="form-label">Password Baru</label>
              <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Min. 8 karakter" required>
            </div>
            <div class="col-md-6">
              <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
              <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
            </div>
          </div>
          <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn btn-outline-maroon">
              <i data-lucide="key-round"></i> Perbarui Password
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

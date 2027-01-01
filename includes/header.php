<?php
/**
 * CampusCare - Shared Header & Topbar
 * Variabel opsional sebelum require:
 *   $pageTitle (string)
 *   $pageSubtitle (string)
 *   $activeNav (string)
 *   $headerAction (string HTML opsional)
 */

declare(strict_types=1);

$currentUser = Auth::user();
$isAdminUser = Auth::isAdmin();
$notifModel  = new Notification();
$unreadCount = $currentUser ? $notifModel->getUnreadCount((int) $currentUser['id']) : 0;
$recentNotifs = $currentUser ? $notifModel->getByUser((int) $currentUser['id'], false, 5) : [];
$flashes = get_flashes();
$notifPageUrl = $isAdminUser ? url('petugas/notifications.php') : url('mahasiswa/notifications.php');
$profilePageUrl = $isAdminUser ? url('petugas/profile.php') : url('mahasiswa/profile.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(Auth::csrfToken()) ?>">
  <title><?= e($pageTitle ?? 'Dashboard') ?> — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-mark.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="app-body" data-base-url="<?= e(BASE_URL) ?>">

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="app-shell">
  <?php require ROOT_PATH . '/includes/sidebar.php'; ?>

  <div class="app-main">
    <!-- Top Header -->
    <header class="app-topbar">
      <div class="topbar-left">
        <button type="button" class="btn-icon d-lg-none" id="sidebarToggle" aria-label="Buka navigasi">
          <i data-lucide="menu"></i>
        </button>
        <div>
          <h1 class="topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
          <?php if (!empty($pageSubtitle)): ?>
            <p class="topbar-subtitle mb-0 d-none d-sm-block"><?= e($pageSubtitle) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <div class="topbar-right">
        <?php if (!empty($headerAction)): ?>
          <div class="d-none d-md-flex align-items-center"><?= $headerAction ?></div>
        <?php endif; ?>

        <!-- Notification Bell Dropdown -->
        <div class="dropdown">
          <button type="button" class="btn-icon position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
            <i data-lucide="bell"></i>
            <?php if ($unreadCount > 0): ?>
              <span class="notif-badge" id="topbarNotifBadge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
            <?php endif; ?>
          </button>
          <div class="dropdown-menu dropdown-menu-end notif-dropdown shadow-lg border">
            <div class="notif-dropdown-header">
              <div>
                <strong>Notifikasi</strong>
                <?php if ($unreadCount > 0): ?>
                  <span class="ms-1 badge rounded-pill bg-maroon-soft text-maroon"><?= $unreadCount ?> baru</span>
                <?php endif; ?>
              </div>
              <?php if ($unreadCount > 0): ?>
                <button type="button" class="btn btn-link btn-sm p-0 text-maroon text-decoration-none fw-medium" id="markAllReadDropdown">
                  Tandai semua
                </button>
              <?php endif; ?>
            </div>
            <div class="notif-dropdown-body">
              <?php if (empty($recentNotifs)): ?>
                <div class="text-center py-4 px-3 text-muted small">
                  <i data-lucide="bell-off" class="mb-2 opacity-50" style="width:24px;height:24px;"></i>
                  <div>Belum ada notifikasi.</div>
                </div>
              <?php else: ?>
                <?php foreach ($recentNotifs as $n): ?>
                  <?php
                  $detailLink = $notifPageUrl;
                  if (!empty($n['complaint_id'])) {
                      $detailLink = $isAdminUser
                          ? url('petugas/complaint_detail.php?id=' . (int) $n['complaint_id'])
                          : url('mahasiswa/complaint_detail.php?id=' . (int) $n['complaint_id']);
                  }
                  ?>
                  <a href="<?= e($detailLink) ?>"
                     class="notif-item <?= (int) $n['is_read'] === 0 ? 'is-unread' : '' ?>"
                     data-notif-id="<?= (int) $n['id'] ?>">
                    <span class="notif-dot notif-dot-<?= e($n['type']) ?>"></span>
                    <div class="notif-item-content">
                      <div class="notif-item-title"><?= e($n['title']) ?></div>
                      <div class="notif-item-msg"><?= e(mb_strimwidth($n['message'], 0, 82, '…')) ?></div>
                      <div class="notif-item-time"><?= e(time_ago_id($n['created_at'])) ?></div>
                    </div>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <div class="notif-dropdown-footer">
              <a href="<?= e($notifPageUrl) ?>">Lihat semua notifikasi <i data-lucide="arrow-right" style="width:14px;height:14px;"></i></a>
            </div>
          </div>
        </div>

        <!-- User Profile Dropdown -->
        <?php if ($currentUser): ?>
          <div class="dropdown">
            <button type="button" class="topbar-user-btn" data-bs-toggle="dropdown" aria-expanded="false">
              <?= render_avatar($currentUser, 'avatar-sm') ?>
              <div class="text-start d-none d-md-block">
                <div class="topbar-user-name"><?= e($currentUser['name']) ?></div>
                <div class="topbar-user-role"><?= $isAdminUser ? 'Admin / Petugas' : e($currentUser['nim'] ?? 'Mahasiswa') ?></div>
              </div>
              <i data-lucide="chevron-down" class="text-muted d-none d-md-block" style="width:16px;height:16px;"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border profile-dropdown">
              <li class="px-3 py-2 border-bottom">
                <div class="fw-semibold text-dark small"><?= e($currentUser['name']) ?></div>
                <div class="text-muted" style="font-size:12px;"><?= e($currentUser['email']) ?></div>
              </li>
              <li><a class="dropdown-item" href="<?= e($profilePageUrl) ?>"><i data-lucide="user-circle"></i> Profil Saya</a></li>
              <li><a class="dropdown-item" href="<?= e($notifPageUrl) ?>"><i data-lucide="bell"></i> Notifikasi</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item text-danger" href="<?= e(url('auth/logout.php')) ?>" data-confirm="Apakah Anda yakin ingin keluar dari CampusCare?">
                  <i data-lucide="log-out"></i> Keluar
                </a>
              </li>
            </ul>
          </div>
        <?php endif; ?>
      </div>
    </header>

    <!-- Main Page Content -->
    <main class="app-content">
      <?php if (!empty($flashes)): ?>
        <div class="flash-stack mb-4">
          <?php foreach ($flashes as $f): ?>
            <?php
            $alertType = $f['type'] ?? 'info';
            $iconName = 'info';
            if ($alertType === 'success') $iconName = 'check-circle-2';
            elseif ($alertType === 'danger') $iconName = 'alert-circle';
            elseif ($alertType === 'warning') $iconName = 'alert-triangle';
            ?>
            <div class="alert alert-cc alert-cc-<?= e($alertType) ?> alert-dismissible fade show" role="alert">
              <i data-lucide="<?= $iconName ?>" class="alert-cc-icon"></i>
              <div><?= e($f['message']) ?></div>
              <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

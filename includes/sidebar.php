<?php
/**
 * CampusCare - Role-Aware Left Sidebar Navigation
 */

declare(strict_types=1);

$activeNav = $activeNav ?? '';
$sbUser = Auth::user();
$sbIsAdmin = Auth::isAdmin();
$sbUnread = $unreadCount ?? 0;
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Navigasi utama">
  <div class="sidebar-brand">
    <a href="<?= e($sbIsAdmin ? url('petugas/dashboard.php') : url('mahasiswa/dashboard.php')) ?>" class="brand-link">
      <img src="<?= e(url('assets/images/logo-mark.png')) ?>" alt="CampusCare" class="brand-logo">
      <div class="brand-text">
        <span class="brand-name">CampusCare</span>
        <span class="brand-tag"><?= $sbIsAdmin ? 'Panel Petugas' : 'Portal Mahasiswa' ?></span>
      </div>
    </a>
    <button type="button" class="btn-icon d-lg-none text-muted" id="sidebarClose" aria-label="Tutup navigasi">
      <i data-lucide="x"></i>
    </button>
  </div>

  <?php if (!$sbIsAdmin): ?>
    <div class="px-3 mb-3">
      <a href="<?= e(url('mahasiswa/create_complaint.php')) ?>" class="btn btn-maroon w-100 justify-content-center gap-2 py-2">
        <i data-lucide="plus-circle" style="width:17px;height:17px;"></i>
        <span>Buat Pengaduan</span>
      </a>
    </div>
  <?php endif; ?>

  <nav class="sidebar-nav">
    <?php if ($sbIsAdmin): ?>
      <div class="nav-section-label">Utama</div>
      <a href="<?= e(url('petugas/dashboard.php')) ?>" class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
        <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
      </a>
      <a href="<?= e(url('petugas/complaints.php')) ?>" class="sidebar-link <?= $activeNav === 'complaints' ? 'active' : '' ?>">
        <i data-lucide="clipboard-list"></i><span>Manajemen Pengaduan</span>
      </a>

      <div class="nav-section-label">Operasional</div>
      <a href="<?= e(url('petugas/technicians.php')) ?>" class="sidebar-link <?= $activeNav === 'technicians' ? 'active' : '' ?>">
        <i data-lucide="wrench"></i><span>Data Teknisi</span>
      </a>
      <a href="<?= e(url('petugas/ratings.php')) ?>" class="sidebar-link <?= $activeNav === 'ratings' ? 'active' : '' ?>">
        <i data-lucide="star"></i><span>Rating &amp; Ulasan</span>
      </a>

      <div class="nav-section-label">Akun</div>
      <a href="<?= e(url('petugas/notifications.php')) ?>" class="sidebar-link <?= $activeNav === 'notifications' ? 'active' : '' ?>">
        <i data-lucide="bell"></i><span>Notifikasi</span>
        <?php if ($sbUnread > 0): ?>
          <span class="sidebar-badge"><?= $sbUnread > 99 ? '99+' : $sbUnread ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= e(url('petugas/profile.php')) ?>" class="sidebar-link <?= $activeNav === 'profile' ? 'active' : '' ?>">
        <i data-lucide="user-cog"></i><span>Profil Saya</span>
      </a>
    <?php else: ?>
      <div class="nav-section-label">Menu Utama</div>
      <a href="<?= e(url('mahasiswa/dashboard.php')) ?>" class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
        <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
      </a>
      <a href="<?= e(url('mahasiswa/create_complaint.php')) ?>" class="sidebar-link <?= $activeNav === 'create' ? 'active' : '' ?>">
        <i data-lucide="file-plus-2"></i><span>Buat Pengaduan</span>
      </a>
      <a href="<?= e(url('mahasiswa/complaints.php')) ?>" class="sidebar-link <?= $activeNav === 'complaints' ? 'active' : '' ?>">
        <i data-lucide="history"></i><span>Riwayat Pengaduan</span>
      </a>

      <div class="nav-section-label">Akun</div>
      <a href="<?= e(url('mahasiswa/notifications.php')) ?>" class="sidebar-link <?= $activeNav === 'notifications' ? 'active' : '' ?>">
        <i data-lucide="bell"></i><span>Notifikasi</span>
        <?php if ($sbUnread > 0): ?>
          <span class="sidebar-badge"><?= $sbUnread > 99 ? '99+' : $sbUnread ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= e(url('mahasiswa/profile.php')) ?>" class="sidebar-link <?= $activeNav === 'profile' ? 'active' : '' ?>">
        <i data-lucide="user"></i><span>Profil Saya</span>
      </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <?php if ($sbUser): ?>
      <div class="sidebar-user-card">
        <?= render_avatar($sbUser, 'avatar-sm') ?>
        <div class="sidebar-user-info">
          <div class="sidebar-user-name"><?= e($sbUser['name']) ?></div>
          <div class="sidebar-user-meta"><?= $sbIsAdmin ? 'Administrator' : e($sbUser['study_program'] ?? 'Mahasiswa') ?></div>
        </div>
      </div>
    <?php endif; ?>
    <a href="<?= e(url('auth/logout.php')) ?>" class="sidebar-link text-danger mt-2" data-confirm="Apakah Anda yakin ingin keluar dari aplikasi CampusCare?">
      <i data-lucide="log-out"></i><span>Keluar</span>
    </a>
  </div>
</aside>

<?php
/**
 * CampusCare — Pusat Notifikasi Mahasiswa
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$user = require_auth('mahasiswa');
$userId = (int) $user['id'];
$notifModel = new Notification();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'mark_all') {
        $notifModel->markAllRead($userId);
        set_flash('success', 'Semua notifikasi telah ditandai dibaca.');
    } elseif ($action === 'mark_one') {
        $nid = (int) ($_POST['id'] ?? 0);
        if ($nid > 0) {
            $notifModel->markRead($nid, $userId);
            set_flash('success', 'Notifikasi ditandai telah dibaca.');
        }
    }
    redirect('mahasiswa/notifications.php');
}

$filter = (string) ($_GET['filter'] ?? 'all');
$unreadOnly = ($filter === 'unread');
$notifications = $notifModel->getByUser($userId, $unreadOnly, 60);
$unreadTotal = $notifModel->getUnreadCount($userId);

$pageTitle = 'Notifikasi';
$pageSubtitle = 'Pembaruan otomatis terkait seluruh pengaduan Anda';
$activeNav = 'notifications';

require ROOT_PATH . '/includes/header.php';
?>

<div class="cc-card">
  <div class="cc-card-header">
    <div class="d-flex align-items-center gap-2">
      <a href="<?= e(url('mahasiswa/notifications.php')) ?>" class="btn btn-sm <?= !$unreadOnly ? 'btn-maroon' : 'btn-light border' ?>">Semua</a>
      <a href="<?= e(url('mahasiswa/notifications.php?filter=unread')) ?>" class="btn btn-sm <?= $unreadOnly ? 'btn-maroon' : 'btn-light border' ?>">
        Belum Dibaca <?php if ($unreadTotal > 0): ?><span class="badge bg-white text-maroon ms-1"><?= $unreadTotal ?></span><?php endif; ?>
      </a>
    </div>
    <?php if ($unreadTotal > 0): ?>
      <form method="POST" action="">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="mark_all">
        <button type="submit" class="btn btn-outline-maroon btn-sm">
          <i data-lucide="check-check"></i> Tandai Semua Dibaca
        </button>
      </form>
    <?php endif; ?>
  </div>

  <?php if (empty($notifications)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="bell-off"></i></div>
      <h5><?= $unreadOnly ? 'Tidak Ada Notifikasi Belum Dibaca' : 'Belum Ada Notifikasi' ?></h5>
      <p class="mb-0">Anda sudah up to date! Notifikasi baru akan muncul di sini setiap kali ada pembaruan laporan.</p>
    </div>
  <?php else: ?>
    <div>
      <?php foreach ($notifications as $n): ?>
        <?php
        $isUnread = (int) $n['is_read'] === 0;
        $detailUrl = !empty($n['complaint_id']) ? url('mahasiswa/complaint_detail.php?id=' . (int) $n['complaint_id']) : '';
        ?>
        <div class="d-flex align-items-start gap-3 px-4 py-3 border-bottom <?= $isUnread ? 'bg-maroon-soft' : '' ?>" style="border-color:var(--cc-border-subtle)!important;">
          <span class="notif-dot notif-dot-<?= e($n['type']) ?> mt-2"></span>
          <div class="flex-grow-1">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
              <strong class="text-dark"><?= e($n['title']) ?></strong>
              <span class="small text-muted"><?= e(format_date_id($n['created_at'], true)) ?></span>
            </div>
            <p class="small text-secondary mb-2"><?= e($n['message']) ?></p>
            <div class="d-flex flex-wrap gap-2">
              <?php if ($detailUrl !== ''): ?>
                <a href="<?= e($detailUrl) ?>" class="btn btn-soft-maroon btn-sm">Lihat Pengaduan</a>
              <?php endif; ?>
              <?php if ($isUnread): ?>
                <form method="POST" action="" class="d-inline">
                  <?= Auth::csrfField() ?>
                  <input type="hidden" name="action" value="mark_one">
                  <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                  <button type="submit" class="btn btn-light border btn-sm">Tandai Dibaca</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

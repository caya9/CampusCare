<?php
/**
 * CampusCare — Dashboard Mahasiswa
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$user = require_auth('mahasiswa');
$userId = (int) $user['id'];

$complaintModel = new Complaint();
$notifModel     = new Notification();

$stats = $complaintModel->getStats($userId);
$recentResult = $complaintModel->getPaginated(['user_id' => $userId], 1, 5);
$recentComplaints = $recentResult['items'];
$latestNotifs = $notifModel->getByUser($userId, false, 5);

$pageTitle = 'Dashboard Mahasiswa';
$pageSubtitle = 'Ringkasan pengaduan fasilitas kampus Anda';
$activeNav = 'dashboard';

require ROOT_PATH . '/includes/header.php';
?>

<!-- Welcome Banner -->
<section class="welcome-banner mb-4">
  <div style="position:relative;z-index:1;">
    <div class="small fw-semibold mb-1" style="color:var(--cc-pink);">Halo, <?= e($user['study_program'] ?? 'Mahasiswa') ?></div>
    <h2>Selamat datang, <?= e($user['name']) ?>!</h2>
    <p>Temukan fasilitas kampus yang rusak atau tidak berfungsi dengan baik? Laporkan sekarang dan pantau progres perbaikannya langsung dari sini.</p>
  </div>
  <div style="position:relative;z-index:1;">
    <a href="<?= e(url('mahasiswa/create_complaint.php')) ?>" class="btn btn-banner-white px-4 py-2">
      <i data-lucide="plus-circle"></i> Buat Pengaduan Baru
    </a>
  </div>
</section>

<!-- KPI Stat Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Total Pengaduan</div>
        <div class="stat-value"><?= $stats['total'] ?></div>
        <div class="stat-meta">Semua laporan Anda</div>
      </div>
      <div class="stat-icon stat-icon-maroon"><i data-lucide="layers"></i></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Menunggu Verifikasi</div>
        <div class="stat-value"><?= $stats['menunggu'] ?></div>
        <div class="stat-meta">Menunggu ditinjau</div>
      </div>
      <div class="stat-icon stat-icon-amber"><i data-lucide="clock"></i></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Sedang Diproses</div>
        <div class="stat-value"><?= $stats['diproses'] ?></div>
        <div class="stat-meta">
          <?= $stats['perlu_info'] > 0 ? $stats['perlu_info'] . ' perlu info tambahan' : 'Dalam penanganan' ?>
        </div>
      </div>
      <div class="stat-icon stat-icon-purple"><i data-lucide="loader"></i></div>
    </div>
  </div>
  <div class="col-6 col-md-6 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Selesai</div>
        <div class="stat-value"><?= $stats['selesai'] ?></div>
        <div class="stat-meta">Berhasil ditangani</div>
      </div>
      <div class="stat-icon stat-icon-green"><i data-lucide="check-circle-2"></i></div>
    </div>
  </div>
  <div class="col-12 col-md-6 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Ditolak</div>
        <div class="stat-value"><?= $stats['ditolak'] ?></div>
        <div class="stat-meta">Lihat alasan pada detail</div>
      </div>
      <div class="stat-icon stat-icon-red"><i data-lucide="x-circle"></i></div>
    </div>
  </div>
</div>

<?php if ($stats['perlu_info'] > 0): ?>
  <div class="alert alert-cc alert-cc-warning mb-4">
    <i data-lucide="alert-triangle" class="alert-cc-icon"></i>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100">
      <span>Anda memiliki <strong><?= $stats['perlu_info'] ?> pengaduan</strong> yang membutuhkan informasi tambahan dari Anda agar dapat segera diproses.</span>
      <a href="<?= e(url('mahasiswa/complaints.php?status=' . urlencode('Perlu Informasi Tambahan'))) ?>" class="btn btn-sm btn-warning fw-semibold">Lihat Sekarang</a>
    </div>
  </div>
<?php endif; ?>

<div class="row g-4">
  <!-- Daftar Pengaduan Terbaru -->
  <div class="col-xl-8">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="file-text"></i> Pengaduan Terbaru</h3>
        <a href="<?= e(url('mahasiswa/complaints.php')) ?>" class="btn btn-outline-maroon btn-sm">
          Lihat Semua <i data-lucide="arrow-right"></i>
        </a>
      </div>

      <?php if (empty($recentComplaints)): ?>
        <div class="empty-state">
          <div class="empty-state-icon"><i data-lucide="inbox"></i></div>
          <h5>Belum Ada Pengaduan</h5>
          <p>Anda belum pernah mengirim laporan kerusakan fasilitas kampus. Klik tombol di bawah untuk membuat laporan pertama Anda.</p>
          <a href="<?= e(url('mahasiswa/create_complaint.php')) ?>" class="btn btn-maroon">
            <i data-lucide="plus-circle"></i> Buat Pengaduan Pertama
          </a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-cc">
            <thead>
              <tr>
                <th>No. Tiket</th>
                <th>Pengaduan</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentComplaints as $item): ?>
                <tr>
                  <td><span class="ticket-code"><?= e($item['ticket_number']) ?></span></td>
                  <td>
                    <div class="fw-semibold text-dark" style="max-width:240px;">
                      <?= e(mb_strimwidth($item['title'], 0, 48, '…')) ?>
                    </div>
                    <div class="small text-muted d-flex align-items-center gap-2 mt-1">
                      <span><?= e($item['category_name']) ?></span>
                      <?php if ((int) $item['is_anonymous'] === 1): ?>
                        <span class="anon-pill"><i data-lucide="eye-off" style="width:11px;height:11px;"></i> Anonim</span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <div class="small fw-medium text-dark"><?= e($item['building_code']) ?> · <?= e($item['room']) ?></div>
                    <div class="small text-muted"><?= e($item['floor']) ?></div>
                  </td>
                  <td><?= render_status_badge($item['status']) ?></td>
                  <td class="small text-muted text-nowrap"><?= e(format_date_id($item['created_at'])) ?></td>
                  <td class="text-end">
                    <a href="<?= e(url('mahasiswa/complaint_detail.php?id=' . (int) $item['id'])) ?>" class="btn btn-soft-maroon btn-sm">Detail</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Notifikasi Terbaru -->
  <div class="col-xl-4">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="bell"></i> Notifikasi Terbaru</h3>
        <a href="<?= e(url('mahasiswa/notifications.php')) ?>" class="small text-maroon fw-semibold text-decoration-none">Semua</a>
      </div>
      <?php if (empty($latestNotifs)): ?>
        <div class="empty-state py-5">
          <div class="empty-state-icon"><i data-lucide="bell-off"></i></div>
          <h5>Belum Ada Notifikasi</h5>
          <p class="mb-0">Pemberitahuan otomatis akan muncul di sini saat status laporan Anda berubah.</p>
        </div>
      <?php else: ?>
        <div>
          <?php foreach ($latestNotifs as $n): ?>
            <?php
            $link = !empty($n['complaint_id'])
                ? url('mahasiswa/complaint_detail.php?id=' . (int) $n['complaint_id'])
                : url('mahasiswa/notifications.php');
            ?>
            <a href="<?= e($link) ?>" class="notif-item <?= (int) $n['is_read'] === 0 ? 'is-unread' : '' ?>" data-notif-id="<?= (int) $n['id'] ?>">
              <span class="notif-dot notif-dot-<?= e($n['type']) ?>"></span>
              <div class="notif-item-content">
                <div class="notif-item-title"><?= e($n['title']) ?></div>
                <div class="notif-item-msg"><?= e(mb_strimwidth($n['message'], 0, 95, '…')) ?></div>
                <div class="notif-item-time"><?= e(time_ago_id($n['created_at'])) ?></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

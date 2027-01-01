<?php
/**
 * CampusCare — Riwayat Pengaduan Mahasiswa
 * Filter status, kategori, pencarian, dan pagination.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$user = require_auth('mahasiswa');
$categories = (new Category())->getAllActive();

$filters = [
    'user_id'     => (int) $user['id'],
    'q'           => trim((string) ($_GET['q'] ?? '')),
    'status'      => trim((string) ($_GET['status'] ?? '')),
    'category_id' => (int) ($_GET['category_id'] ?? 0),
];
$page = max(1, (int) ($_GET['page'] ?? 1));

$complaintModel = new Complaint();
$result = $complaintModel->getPaginated($filters, $page, 8);
$items = $result['items'];

$pageTitle = 'Riwayat Pengaduan';
$pageSubtitle = 'Pantau seluruh laporan kerusakan yang pernah Anda kirim';
$activeNav = 'complaints';
$headerAction = '<a href="' . e(url('mahasiswa/create_complaint.php')) . '" class="btn btn-maroon btn-sm"><i data-lucide="plus"></i> Buat Pengaduan</a>';

require ROOT_PATH . '/includes/header.php';
?>

<!-- Filter Toolbar -->
<div class="cc-card mb-4">
  <div class="cc-card-body py-3">
    <form method="GET" action="" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label mb-1">Cari Laporan</label>
        <input type="text" name="q" class="form-control" placeholder="Nomor tiket, judul, atau ruangan..." value="<?= e($filters['q']) ?>">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <?php foreach (Complaint::STATUSES as $st): ?>
            <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label mb-1">Kategori</label>
        <select name="category_id" class="form-select">
          <option value="0">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= $filters['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-maroon w-100 justify-content-center"><i data-lucide="search"></i> Filter</button>
        <?php if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['category_id'] > 0): ?>
          <a href="<?= e(url('mahasiswa/complaints.php')) ?>" class="btn btn-light border px-2" title="Reset filter">
            <i data-lucide="rotate-ccw"></i>
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Results Table -->
<div class="cc-card">
  <div class="cc-card-header">
    <h3 class="cc-card-title"><i data-lucide="history"></i> Daftar Pengaduan Saya</h3>
    <span class="small text-muted">Menampilkan <strong><?= count($items) ?></strong> dari <strong><?= $result['total'] ?></strong> laporan</span>
  </div>

  <?php if (empty($items)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="search-x"></i></div>
      <h5>Tidak Ada Pengaduan Ditemukan</h5>
      <p>Belum ada laporan yang sesuai dengan kriteria pencarian Anda.</p>
      <a href="<?= e(url('mahasiswa/create_complaint.php')) ?>" class="btn btn-maroon">
        <i data-lucide="plus-circle"></i> Buat Pengaduan Baru
      </a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table-cc">
        <thead>
          <tr>
            <th>No. Pengaduan</th>
            <th>Judul</th>
            <th>Kategori</th>
            <th>Lokasi</th>
            <th>Tanggal</th>
            <th>Status</th>
            <th>Progres</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><span class="ticket-code"><?= e($item['ticket_number']) ?></span></td>
              <td>
                <div class="fw-semibold text-dark"><?= e(mb_strimwidth($item['title'], 0, 50, '…')) ?></div>
                <?php if ((int) $item['is_anonymous'] === 1): ?>
                  <span class="anon-pill mt-1"><i data-lucide="eye-off" style="width:11px;height:11px;"></i> Anonim</span>
                <?php endif; ?>
              </td>
              <td><span class="small fw-medium"><?= e($item['category_name']) ?></span></td>
              <td>
                <div class="small fw-medium text-dark"><?= e($item['building_code']) ?> · <?= e($item['room']) ?></div>
                <div class="small text-muted"><?= e($item['floor']) ?></div>
              </td>
              <td class="small text-muted text-nowrap"><?= e(format_date_id($item['created_at'])) ?></td>
              <td><?= render_status_badge($item['status']) ?></td>
              <td style="min-width:110px;">
                <div class="d-flex align-items-center gap-2">
                  <div class="progress progress-cc flex-grow-1" style="height:6px;">
                    <div class="progress-bar" style="width:<?= (int) $item['progress'] ?>%;"></div>
                  </div>
                  <span class="small fw-semibold text-muted tabular-nums"><?= (int) $item['progress'] ?>%</span>
                </div>
              </td>
              <td class="text-end">
                <a href="<?= e(url('mahasiswa/complaint_detail.php?id=' . (int) $item['id'])) ?>" class="btn btn-soft-maroon btn-sm">
                  Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($result['total_pages'] > 1): ?>
      <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="small text-muted">Halaman <?= $result['page'] ?> dari <?= $result['total_pages'] ?></span>
        <?= render_pagination($result['page'], $result['total_pages']) ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

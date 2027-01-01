<?php
/**
 * CampusCare — Manajemen Pengaduan Admin/Petugas
 * Pencarian, filter status, kategori, gedung, tanggal, dan pagination.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

require_auth('admin');

$categories = (new Category())->getAllActive();
$buildings  = (new Building())->getAllActive();

$filters = [
    'q'           => trim((string) ($_GET['q'] ?? '')),
    'status'      => trim((string) ($_GET['status'] ?? '')),
    'category_id' => (int) ($_GET['category_id'] ?? 0),
    'building_id' => (int) ($_GET['building_id'] ?? 0),
    'date_from'   => trim((string) ($_GET['date_from'] ?? '')),
    'date_to'     => trim((string) ($_GET['date_to'] ?? '')),
];
$page = max(1, (int) ($_GET['page'] ?? 1));

$result = (new Complaint())->getPaginated($filters, $page, 10);
$items  = $result['items'];

$hasFilter = ($filters['q'] !== '' || $filters['status'] !== '' || $filters['category_id'] > 0
    || $filters['building_id'] > 0 || $filters['date_from'] !== '' || $filters['date_to'] !== '');

$pageTitle = 'Manajemen Pengaduan';
$pageSubtitle = 'Daftar seluruh laporan kerusakan fasilitas dari mahasiswa';
$activeNav = 'complaints';

require ROOT_PATH . '/includes/header.php';
?>

<!-- Filter Card -->
<div class="cc-card mb-4">
  <div class="cc-card-body py-3">
    <form method="GET" action="" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label mb-1">Pencarian</label>
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Tiket, judul, ruangan, nama..." value="<?= e($filters['q']) ?>">
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">Semua Status</option>
          <?php foreach (Complaint::STATUSES as $st): ?>
            <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label mb-1">Kategori</label>
        <select name="category_id" class="form-select form-select-sm">
          <option value="0">Semua</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $filters['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label mb-1">Gedung</label>
        <select name="building_id" class="form-select form-select-sm">
          <option value="0">Semua</option>
          <?php foreach ($buildings as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= $filters['building_id'] === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-1">
        <label class="form-label mb-1">Dari</label>
        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from']) ?>">
      </div>
      <div class="col-6 col-md-1">
        <label class="form-label mb-1">Sampai</label>
        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to']) ?>">
      </div>
      <div class="col-6 col-md-1 d-flex gap-1">
        <button type="submit" class="btn btn-maroon btn-sm w-100 justify-content-center" title="Terapkan filter">
          <i data-lucide="search"></i>
        </button>
        <?php if ($hasFilter): ?>
          <a href="<?= e(url('petugas/complaints.php')) ?>" class="btn btn-light border btn-sm px-2" title="Reset filter">
            <i data-lucide="rotate-ccw"></i>
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Table -->
<div class="cc-card">
  <div class="cc-card-header">
    <h3 class="cc-card-title"><i data-lucide="clipboard-list"></i> Daftar Seluruh Pengaduan</h3>
    <span class="small text-muted">Menampilkan <strong><?= count($items) ?></strong> dari <strong><?= $result['total'] ?></strong> laporan</span>
  </div>

  <?php if (empty($items)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="search-x"></i></div>
      <h5>Tidak Ada Data</h5>
      <p>Tidak ditemukan pengaduan yang sesuai dengan filter saat ini.</p>
      <?php if ($hasFilter): ?>
        <a href="<?= e(url('petugas/complaints.php')) ?>" class="btn btn-outline-maroon btn-sm">Reset Filter</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table-cc">
        <thead>
          <tr>
            <th>No. Laporan</th>
            <th>Mahasiswa</th>
            <th>Judul</th>
            <th>Kategori</th>
            <th>Lokasi</th>
            <th>Tanggal</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><span class="ticket-code"><?= e($item['ticket_number']) ?></span></td>
              <td>
                <?php if ((int) $item['is_anonymous'] === 1): ?>
                  <span class="anon-pill"><i data-lucide="eye-off" style="width:11px;height:11px;"></i> Anonim</span>
                <?php else: ?>
                  <div class="small fw-semibold text-dark"><?= e($item['reporter_name']) ?></div>
                  <div class="small text-muted"><?= e($item['reporter_nim']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div class="fw-semibold text-dark" style="max-width:240px;"><?= e(mb_strimwidth($item['title'], 0, 50, '…')) ?></div>
                <?php if (!empty($item['technician_name'])): ?>
                  <div class="small text-muted"><i data-lucide="wrench" style="width:12px;height:12px;"></i> <?= e($item['technician_name']) ?></div>
                <?php endif; ?>
              </td>
              <td class="small fw-medium"><?= e($item['category_name']) ?></td>
              <td>
                <div class="small fw-medium text-dark"><?= e($item['building_code']) ?> · <?= e($item['room']) ?></div>
                <div class="small text-muted"><?= e($item['floor']) ?></div>
              </td>
              <td class="small text-muted text-nowrap"><?= e(format_date_id($item['created_at'])) ?></td>
              <td>
                <?= render_status_badge($item['status']) ?>
                <?php if ($item['status'] === 'Diproses'): ?>
                  <div class="small text-muted mt-1"><?= (int) $item['progress'] ?>% selesai</div>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a href="<?= e(url('petugas/complaint_detail.php?id=' . (int) $item['id'])) ?>" class="btn btn-maroon btn-sm">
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

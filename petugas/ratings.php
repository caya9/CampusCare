<?php
/**
 * CampusCare — Rating & Ulasan Mahasiswa (Admin/Petugas)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

require_auth('admin');
$ratingModel = new Rating();

$starFilter = (int) ($_GET['star'] ?? 0);
$summary = $ratingModel->getSummary();
$ratings = $ratingModel->getAll($starFilter);

$pageTitle = 'Rating & Ulasan';
$pageSubtitle = 'Evaluasi kepuasan mahasiswa terhadap penyelesaian pengaduan';
$activeNav = 'ratings';

require ROOT_PATH . '/includes/header.php';
?>

<!-- Summary Cards -->
<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="cc-card h-100">
      <div class="cc-card-body d-flex flex-column justify-content-center align-items-center text-center py-4">
        <div class="display-4 fw-bold text-maroon tabular-nums mb-1"><?= $summary['total'] > 0 ? number_format($summary['average'], 1) : '—' ?></div>
        <div class="mb-2"><?= render_stars($summary['average'], 22) ?></div>
        <div class="small text-muted">Rata-rata dari <strong><?= $summary['total'] ?></strong> penilaian mahasiswa</div>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="bar-chart-2"></i> Distribusi Bintang</h3>
      </div>
      <div class="cc-card-body d-flex flex-column gap-2">
        <?php for ($s = 5; $s >= 1; $s--): ?>
          <?php
          $cnt = $summary['distribution'][$s] ?? 0;
          $pct = $summary['total'] > 0 ? round(($cnt / $summary['total']) * 100) : 0;
          ?>
          <div class="d-flex align-items-center gap-3">
            <a href="<?= e(url('petugas/ratings.php?star=' . $s)) ?>" class="small fw-semibold text-dark text-decoration-none text-nowrap" style="width:65px;">
              <?= $s ?> Bintang
            </a>
            <div class="progress progress-cc flex-grow-1" style="height:8px;">
              <div class="progress-bar" style="width:<?= $pct ?>%;background:#F59E0B;"></div>
            </div>
            <span class="small text-muted tabular-nums text-end" style="width:52px;"><?= $cnt ?> (<?= $pct ?>%)</span>
          </div>
        <?php endfor; ?>
      </div>
    </div>
  </div>
</div>

<!-- Filter & Reviews -->
<div class="cc-card">
  <div class="cc-card-header">
    <h3 class="cc-card-title"><i data-lucide="message-circle-heart"></i> Riwayat Penilaian</h3>
    <div class="d-flex flex-wrap gap-1">
      <a href="<?= e(url('petugas/ratings.php')) ?>" class="btn btn-sm <?= $starFilter === 0 ? 'btn-maroon' : 'btn-light border' ?>">Semua</a>
      <?php for ($s = 5; $s >= 1; $s--): ?>
        <a href="<?= e(url('petugas/ratings.php?star=' . $s)) ?>" class="btn btn-sm <?= $starFilter === $s ? 'btn-maroon' : 'btn-light border' ?>">
          <?= $s ?> ★
        </a>
      <?php endfor; ?>
    </div>
  </div>

  <?php if (empty($ratings)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="star"></i></div>
      <h5>Belum Ada Ulasan</h5>
      <p class="mb-0">Belum ada penilaian mahasiswa pada filter yang dipilih.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table-cc">
        <thead>
          <tr>
            <th>Tiket &amp; Pengaduan</th>
            <th>Mahasiswa</th>
            <th>Teknisi</th>
            <th>Rating</th>
            <th>Ulasan</th>
            <th>Tanggal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ratings as $r): ?>
            <tr>
              <td>
                <a href="<?= e(url('petugas/complaint_detail.php?id=' . (int) $r['complaint_id'])) ?>" class="ticket-code text-decoration-none">
                  <?= e($r['ticket_number']) ?>
                </a>
                <div class="small text-dark fw-medium mt-1"><?= e(mb_strimwidth($r['complaint_title'], 0, 42, '…')) ?></div>
                <div class="small text-muted"><?= e($r['category_name']) ?></div>
              </td>
              <td>
                <?php if ((int) $r['is_anonymous'] === 1): ?>
                  <span class="anon-pill">Anonim</span>
                <?php else: ?>
                  <div class="small fw-semibold text-dark"><?= e($r['user_name']) ?></div>
                  <div class="small text-muted"><?= e($r['user_nim']) ?></div>
                <?php endif; ?>
              </td>
              <td class="small"><?= e($r['technician_name'] ?: '-') ?></td>
              <td class="text-nowrap">
                <?= render_stars((float) $r['rating'], 15) ?>
                <div class="small fw-bold text-dark mt-1"><?= (int) $r['rating'] ?> / 5</div>
              </td>
              <td class="small text-secondary" style="max-width:300px;"><?= e($r['review'] ?: '-') ?></td>
              <td class="small text-muted text-nowrap"><?= e(format_date_id($r['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

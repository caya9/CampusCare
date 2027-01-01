<?php
/**
 * CampusCare — Dashboard Admin / Petugas
 * Statistik live MySQL, grafik Chart.js (tren & distribusi status), daftar butuh tindakan, & ringkasan kategori.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$admin = require_auth('admin');

$complaintModel = new Complaint();
$ratingModel    = new Rating();
$techModel      = new Technician();

$stats          = $complaintModel->getStats();
$categoryStats  = $complaintModel->getStatsByCategory();
$monthlyTrend   = $complaintModel->getMonthlyTrend(6);
$needsAction    = $complaintModel->getNeedsAction(6);
$latestResult   = $complaintModel->getPaginated([], 1, 6);
$latestItems    = $latestResult['items'];
$ratingSummary  = $ratingModel->getSummary();
$activeTechs    = count($techModel->getActiveList());

$chartMonths = array_column($monthlyTrend, 'label');
$chartTotals = array_column($monthlyTrend, 'total');

$pageTitle = 'Dashboard Admin';
$pageSubtitle = 'Ringkasan operasional dan statistik pengaduan fasilitas kampus';
$activeNav = 'dashboard';
$headerAction = '<a href="' . e(url('petugas/complaints.php')) . '" class="btn btn-maroon btn-sm"><i data-lucide="clipboard-list"></i> Kelola Pengaduan</a>';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>';

require ROOT_PATH . '/includes/header.php';
?>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Total Pengaduan</div>
        <div class="stat-value"><?= $stats['total'] ?></div>
        <div class="stat-meta"><?= $activeTechs ?> teknisi aktif</div>
      </div>
      <div class="stat-icon stat-icon-maroon"><i data-lucide="layers"></i></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Menunggu Verifikasi</div>
        <div class="stat-value"><?= $stats['menunggu'] ?></div>
        <div class="stat-meta">Perlu ditinjau segera</div>
      </div>
      <div class="stat-icon stat-icon-amber"><i data-lucide="clock"></i></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Sedang Diproses</div>
        <div class="stat-value"><?= $stats['diproses'] ?></div>
        <div class="stat-meta"><?= $stats['perlu_info'] ?> perlu info tambahan</div>
      </div>
      <div class="stat-icon stat-icon-purple"><i data-lucide="loader"></i></div>
    </div>
  </div>
  <div class="col-6 col-md-6 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Selesai</div>
        <div class="stat-value"><?= $stats['selesai'] ?></div>
        <div class="stat-meta">
          Rating rata-rata: <strong><?= $ratingSummary['average'] > 0 ? number_format($ratingSummary['average'], 1) : '-' ?>/5</strong>
        </div>
      </div>
      <div class="stat-icon stat-icon-green"><i data-lucide="check-circle-2"></i></div>
    </div>
  </div>
  <div class="col-12 col-md-6 col-xl">
    <div class="stat-card">
      <div>
        <div class="stat-label">Ditolak</div>
        <div class="stat-value"><?= $stats['ditolak'] ?></div>
        <div class="stat-meta">Tidak valid / duplikat</div>
      </div>
      <div class="stat-icon stat-icon-red"><i data-lucide="x-circle"></i></div>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="trending-up"></i> Tren Pengaduan (6 Bulan Terakhir)</h3>
        <span class="badge bg-maroon-soft text-maroon border border-maroon-soft rounded-pill px-3 py-1 fw-medium">Data Live MySQL</span>
      </div>
      <div class="cc-card-body">
        <div style="position:relative;height:260px;">
          <canvas id="monthlyTrendChart"></canvas>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="pie-chart"></i> Distribusi Status</h3>
      </div>
      <div class="cc-card-body d-flex flex-column justify-content-center">
        <div style="position:relative;height:210px;">
          <canvas id="statusDonutChart"></canvas>
        </div>
        <div class="d-flex flex-wrap justify-content-center gap-2 mt-3 small text-muted">
          <span><span class="status-dot d-inline-block me-1" style="background:#D97706;"></span>Menunggu (<?= $stats['menunggu'] ?>)</span>
          <span><span class="status-dot d-inline-block me-1" style="background:#2563EB;"></span>Info (<?= $stats['perlu_info'] ?>)</span>
          <span><span class="status-dot d-inline-block me-1" style="background:#7C3AED;"></span>Proses (<?= $stats['diproses'] ?>)</span>
          <span><span class="status-dot d-inline-block me-1" style="background:#059669;"></span>Selesai (<?= $stats['selesai'] ?>)</span>
          <span><span class="status-dot d-inline-block me-1" style="background:#DC2626;"></span>Ditolak (<?= $stats['ditolak'] ?>)</span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Needs Action & Category Summary -->
<div class="row g-4 mb-4">
  <div class="col-xl-7">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="alert-circle"></i> Membutuhkan Tindakan</h3>
        <a href="<?= e(url('petugas/complaints.php?status=' . urlencode('Menunggu Verifikasi'))) ?>" class="small text-maroon fw-semibold text-decoration-none">Lihat Antrean</a>
      </div>
      <?php if (empty($needsAction)): ?>
        <div class="empty-state py-5">
          <div class="empty-state-icon"><i data-lucide="check-check"></i></div>
          <h5>Semua Terkendali!</h5>
          <p class="mb-0">Tidak ada pengaduan yang menunggu verifikasi saat ini.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-cc">
            <thead>
              <tr>
                <th>Tiket</th>
                <th>Pengaduan</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($needsAction as $na): ?>
                <tr>
                  <td><span class="ticket-code"><?= e($na['ticket_number']) ?></span></td>
                  <td>
                    <div class="fw-semibold text-dark"><?= e(mb_strimwidth($na['title'], 0, 42, '…')) ?></div>
                    <div class="small text-muted">
                      <?= e($na['building_code']) ?> · <?= e($na['room']) ?> ·
                      <?= (int) $na['is_anonymous'] === 1 ? '<em>Anonim</em>' : e($na['reporter_name']) ?>
                    </div>
                  </td>
                  <td><?= render_status_badge($na['status']) ?></td>
                  <td class="text-end">
                    <a href="<?= e(url('petugas/complaint_detail.php?id=' . (int) $na['id'])) ?>" class="btn btn-maroon btn-sm">Tindak</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="bar-chart-3"></i> Ringkasan Kategori</h3>
      </div>
      <div class="cc-card-body">
        <?php $maxCat = max(1, (int) ($categoryStats[0]['total'] ?? 1)); ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($categoryStats as $cs): ?>
            <?php $pct = round(((int) $cs['total'] / $maxCat) * 100); ?>
            <div>
              <div class="d-flex justify-content-between small mb-1">
                <span class="fw-medium text-dark d-flex align-items-center gap-2">
                  <i data-lucide="<?= e($cs['icon']) ?>" class="text-maroon" style="width:14px;height:14px;"></i>
                  <?= e($cs['name']) ?>
                </span>
                <span class="fw-bold text-dark tabular-nums"><?= (int) $cs['total'] ?></span>
              </div>
              <div class="progress progress-cc" style="height:7px;">
                <div class="progress-bar" style="width:<?= $pct ?>%;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Latest Complaints -->
<div class="cc-card">
  <div class="cc-card-header">
    <h3 class="cc-card-title"><i data-lucide="clock"></i> Pengaduan Terbaru</h3>
    <a href="<?= e(url('petugas/complaints.php')) ?>" class="btn btn-outline-maroon btn-sm">Semua Pengaduan <i data-lucide="arrow-right"></i></a>
  </div>
  <?php if (empty($latestItems)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="inbox"></i></div>
      <h5>Belum Ada Pengaduan Masuk</h5>
      <p class="mb-0">Pengaduan yang dikirim mahasiswa akan tampil di sini.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table-cc">
        <thead>
          <tr>
            <th>No. Laporan</th>
            <th>Pelapor</th>
            <th>Judul &amp; Kategori</th>
            <th>Lokasi</th>
            <th>Teknisi</th>
            <th>Status</th>
            <th>Tanggal</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($latestItems as $it): ?>
            <tr>
              <td><span class="ticket-code"><?= e($it['ticket_number']) ?></span></td>
              <td>
                <?php if ((int) $it['is_anonymous'] === 1): ?>
                  <span class="anon-pill"><i data-lucide="eye-off" style="width:11px;height:11px;"></i> Anonim</span>
                <?php else: ?>
                  <div class="small fw-semibold text-dark"><?= e($it['reporter_name']) ?></div>
                  <div class="small text-muted"><?= e($it['reporter_nim']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div class="fw-semibold text-dark"><?= e(mb_strimwidth($it['title'], 0, 44, '…')) ?></div>
                <div class="small text-muted"><?= e($it['category_name']) ?></div>
              </td>
              <td class="small"><?= e($it['building_code']) ?> · <?= e($it['room']) ?></td>
              <td class="small"><?= e($it['technician_name'] ?: '-') ?></td>
              <td><?= render_status_badge($it['status']) ?></td>
              <td class="small text-muted text-nowrap"><?= e(format_date_id($it['created_at'])) ?></td>
              <td class="text-end">
                <a href="<?= e(url('petugas/complaint_detail.php?id=' . (int) $it['id'])) ?>" class="btn btn-soft-maroon btn-sm">Detail</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!window.Chart) return;
  Chart.defaults.font.family = "'Inter', sans-serif";
  Chart.defaults.color = '#6B7280';

  // Monthly Trend Line/Bar Chart
  const trendCtx = document.getElementById('monthlyTrendChart');
  if (trendCtx) {
    new Chart(trendCtx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($chartMonths) ?>,
        datasets: [{
          label: 'Jumlah Pengaduan',
          data: <?= json_encode($chartTotals) ?>,
          backgroundColor: 'rgba(122, 28, 51, 0.85)',
          hoverBackgroundColor: '#5A1324',
          borderRadius: 8,
          maxBarThickness: 48
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: '#EEF0F3' }
          },
          x: {
            grid: { display: false }
          }
        }
      }
    });
  }

  // Status Doughnut Chart
  const donutCtx = document.getElementById('statusDonutChart');
  if (donutCtx) {
    new Chart(donutCtx, {
      type: 'doughnut',
      data: {
        labels: ['Menunggu Verifikasi', 'Perlu Info', 'Diproses', 'Selesai', 'Ditolak'],
        datasets: [{
          data: [
            <?= $stats['menunggu'] ?>,
            <?= $stats['perlu_info'] ?>,
            <?= $stats['diproses'] ?>,
            <?= $stats['selesai'] ?>,
            <?= $stats['ditolak'] ?>
          ],
          backgroundColor: ['#D97706', '#2563EB', '#7C3AED', '#059669', '#DC2626'],
          borderWidth: 2,
          borderColor: '#FFFFFF',
          hoverOffset: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: {
          legend: { display: false }
        }
      }
    });
  }
});
</script>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

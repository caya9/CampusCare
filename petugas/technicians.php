<?php
/**
 * CampusCare — Manajemen Data Teknisi (CRUD, Status Aktif, Tugas Teknisi)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

require_auth('admin');
$techModel = new Technician();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $res = $techModel->create($_POST);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $res = $techModel->update($id, $_POST);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $res = $techModel->toggleStatus($id);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $res = $techModel->delete($id);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    }

    redirect('petugas/technicians.php');
}

$technicians = $techModel->getAll(false);

// Optional view assigned tasks for a technician
$viewTechId = (int) ($_GET['tasks'] ?? 0);
$viewTech = $viewTechId > 0 ? $techModel->findById($viewTechId) : null;
$viewTasks = $viewTech ? $techModel->getAssignedComplaints($viewTechId) : [];

$pageTitle = 'Data Teknisi';
$pageSubtitle = 'Kelola teknisi, unit kerja, status aktif, dan beban tugas';
$activeNav = 'technicians';
$headerAction = '<button type="button" class="btn btn-maroon btn-sm" data-bs-toggle="modal" data-bs-target="#addTechModal"><i data-lucide="plus"></i> Tambah Teknisi</button>';

require ROOT_PATH . '/includes/header.php';
?>

<?php if ($viewTech): ?>
  <div class="cc-card mb-4 border-maroon-soft">
    <div class="cc-card-header" style="background:var(--cc-pink-soft);">
      <h3 class="cc-card-title"><i data-lucide="clipboard-list"></i> Daftar Tugas: <?= e($viewTech['name']) ?> (<?= e($viewTech['unit']) ?>)</h3>
      <a href="<?= e(url('petugas/technicians.php')) ?>" class="btn btn-light border btn-sm">Tutup</a>
    </div>
    <?php if (empty($viewTasks)): ?>
      <div class="p-4 text-center text-muted small">Belum ada pengaduan yang ditugaskan ke teknisi ini.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table-cc">
          <thead>
            <tr>
              <th>Tiket</th>
              <th>Pengaduan</th>
              <th>Lokasi</th>
              <th>Status</th>
              <th>Progres</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($viewTasks as $tk): ?>
              <tr>
                <td><span class="ticket-code"><?= e($tk['ticket_number']) ?></span></td>
                <td class="fw-semibold text-dark"><?= e($tk['title']) ?></td>
                <td class="small"><?= e($tk['building_code']) ?> · <?= e($tk['room']) ?></td>
                <td><?= render_status_badge($tk['status']) ?></td>
                <td class="small fw-semibold tabular-nums"><?= (int) $tk['progress'] ?>%</td>
                <td class="text-end"><a href="<?= e(url('petugas/complaint_detail.php?id=' . (int) $tk['id'])) ?>" class="btn btn-soft-maroon btn-sm">Detail</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="cc-card">
  <div class="cc-card-header">
    <h3 class="cc-card-title"><i data-lucide="wrench"></i> Daftar Teknisi Kampus</h3>
    <button type="button" class="btn btn-maroon btn-sm d-md-none" data-bs-toggle="modal" data-bs-target="#addTechModal">
      <i data-lucide="plus"></i> Tambah
    </button>
  </div>

  <?php if (empty($technicians)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="users"></i></div>
      <h5>Belum Ada Data Teknisi</h5>
      <p>Tambahkan teknisi agar dapat ditugaskan menangani pengaduan fasilitas kampus.</p>
      <button type="button" class="btn btn-maroon" data-bs-toggle="modal" data-bs-target="#addTechModal">
        <i data-lucide="plus"></i> Tambah Teknisi Pertama
      </button>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table-cc">
        <thead>
          <tr>
            <th>Nama Teknisi</th>
            <th>Unit &amp; Spesialisasi</th>
            <th>Kontak</th>
            <th>Tugas Aktif / Selesai</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($technicians as $t): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?= render_avatar(['name' => $t['name']], 'avatar-sm') ?>
                  <div>
                    <div class="fw-semibold text-dark"><?= e($t['name']) ?></div>
                    <div class="small text-muted"><?= e($t['email'] ?: '-') ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div class="small fw-semibold text-dark"><?= e($t['unit']) ?></div>
                <div class="small text-muted"><?= e($t['specialty'] ?: '-') ?></div>
              </td>
              <td class="small"><?= e($t['phone']) ?></td>
              <td>
                <a href="<?= e(url('petugas/technicians.php?tasks=' . (int) $t['id'])) ?>" class="text-decoration-none">
                  <span class="badge bg-primary-subtle text-primary me-1"><?= (int) $t['active_tasks'] ?> aktif</span>
                  <span class="badge bg-success-subtle text-success"><?= (int) $t['completed_tasks'] ?> selesai</span>
                </a>
              </td>
              <td>
                <?php if ((int) $t['is_active'] === 1): ?>
                  <span class="status-badge status-done"><span class="status-dot"></span>Aktif</span>
                <?php else: ?>
                  <span class="status-badge status-rejected"><span class="status-dot"></span>Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="btn btn-light border btn-sm"
                          onclick='openEditTech(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit teknisi">
                    <i data-lucide="pencil"></i>
                  </button>
                  <form method="POST" action="" class="d-inline">
                    <?= Auth::csrfField() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                    <button type="submit" class="btn btn-light border btn-sm" title="<?= (int) $t['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>">
                      <i data-lucide="<?= (int) $t['is_active'] === 1 ? 'user-x' : 'user-check' ?>"></i>
                    </button>
                  </form>
                  <form method="POST" action="" class="d-inline"
                        data-confirm="Hapus teknisi <?= e($t['name']) ?>? Jika sudah memiliki riwayat penugasan, teknisi akan dinonaktifkan otomatis."
                        data-confirm-title="Hapus Teknisi">
                    <?= Auth::csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus teknisi">
                      <i data-lucide="trash-2"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah Teknisi -->
<div class="modal fade" id="addTechModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="" class="modal-content rounded-4 border-0 shadow-lg">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold fs-6">Tambah Teknisi Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Unit Kerja <span class="text-danger">*</span></label>
          <input type="text" name="unit" class="form-control" placeholder="Contoh: Tim Kelistrikan & Mekanikal" required>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-sm-6">
            <label class="form-label">No. Telepon <span class="text-danger">*</span></label>
            <input type="text" name="phone" class="form-control" required>
          </div>
          <div class="col-sm-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control">
          </div>
        </div>
        <div>
          <label class="form-label">Spesialisasi</label>
          <input type="text" name="specialty" class="form-control" placeholder="Contoh: Servis AC & Ventilasi">
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-maroon">Simpan Teknisi</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Teknisi -->
<div class="modal fade" id="editTechModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="" class="modal-content rounded-4 border-0 shadow-lg">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="editTechId">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold fs-6">Edit Data Teknisi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="name" id="editTechName" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Unit Kerja <span class="text-danger">*</span></label>
          <input type="text" name="unit" id="editTechUnit" class="form-control" required>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-sm-6">
            <label class="form-label">No. Telepon <span class="text-danger">*</span></label>
            <input type="text" name="phone" id="editTechPhone" class="form-control" required>
          </div>
          <div class="col-sm-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" id="editTechEmail" class="form-control">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Spesialisasi</label>
          <input type="text" name="specialty" id="editTechSpecialty" class="form-control">
        </div>
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" id="editTechActive" name="is_active" value="1">
          <label class="form-check-label" for="editTechActive">Status Aktif</label>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-maroon">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditTech(t) {
  document.getElementById('editTechId').value = t.id;
  document.getElementById('editTechName').value = t.name || '';
  document.getElementById('editTechUnit').value = t.unit || '';
  document.getElementById('editTechPhone').value = t.phone || '';
  document.getElementById('editTechEmail').value = t.email || '';
  document.getElementById('editTechSpecialty').value = t.specialty || '';
  document.getElementById('editTechActive').checked = Number(t.is_active) === 1;
  new bootstrap.Modal(document.getElementById('editTechModal')).show();
}
</script>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

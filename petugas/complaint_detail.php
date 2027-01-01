<?php
/**
 * CampusCare — Detail & Workflow Penanganan Pengaduan (Admin/Petugas)
 * Verifikasi, setujui, tolak (wajib alasan), minta info tambahan, penugasan teknisi,
 * update status/progres 0-100%, unggah bukti sebelum/sesudah, diskusi, dan lihat rating.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$admin = require_auth('admin');
$adminId = (int) $admin['id'];
$complaintId = (int) ($_GET['id'] ?? 0);

$complaintModel = new Complaint();
$techModel      = new Technician();

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'approve') {
        $res = $complaintModel->updateStatus($complaintId, $adminId, 'Diproses', [
            'progress' => 20,
            'note'     => trim((string) ($_POST['note'] ?? 'Pengaduan disetujui dan segera ditindaklanjuti.')),
        ]);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'reject') {
        $res = $complaintModel->updateStatus($complaintId, $adminId, 'Ditolak', [
            'rejection_reason' => (string) ($_POST['rejection_reason'] ?? ''),
        ]);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'request_info') {
        $res = $complaintModel->updateStatus($complaintId, $adminId, 'Perlu Informasi Tambahan', [
            'info_request_note' => (string) ($_POST['info_request_note'] ?? ''),
        ]);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'assign_technician') {
        $techId = (int) ($_POST['technician_id'] ?? 0);
        $notes  = (string) ($_POST['assignment_notes'] ?? '');
        $res = $complaintModel->assignTechnician($complaintId, $techId, $adminId, $notes);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'update_progress') {
        $newStatus = (string) ($_POST['status'] ?? 'Diproses');
        $noteText  = (string) ($_POST['note'] ?? '');
        $res = $complaintModel->updateStatus($complaintId, $adminId, $newStatus, [
            'progress'          => (int) ($_POST['progress'] ?? 0),
            'note'              => $noteText,
            'info_request_note' => $noteText,
            'handling_result'   => (string) ($_POST['handling_result'] ?? ''),
        ]);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'upload_evidence') {
        $file = $_FILES['evidence_file'] ?? null;
        $type = (string) ($_POST['evidence_type'] ?? 'sesudah');
        $caption = (string) ($_POST['caption'] ?? '');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            set_flash('danger', 'Pilih file foto terlebih dahulu.');
        } else {
            $res = $complaintModel->addEvidence($complaintId, $adminId, $file, $type, $caption);
            set_flash($res['success'] ? 'success' : 'danger', $res['message']);
        }
    } elseif ($action === 'send_message') {
        $res = $complaintModel->addMessage($complaintId, $adminId, 'admin', (string) ($_POST['message'] ?? ''));
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
        redirect('petugas/complaint_detail.php?id=' . $complaintId . '#diskusi');
    }

    redirect('petugas/complaint_detail.php?id=' . $complaintId);
}

$complaint = $complaintModel->getDetail($complaintId);
if (!$complaint) {
    set_flash('danger', 'Pengaduan tidak ditemukan.');
    redirect('petugas/complaints.php');
}

$activeTechs = $techModel->getActiveList();
$allowedNext = Complaint::ALLOWED_TRANSITIONS[$complaint['status']] ?? [];
$isTerminal  = in_array($complaint['status'], ['Selesai', 'Ditolak'], true);

$pageTitle = $complaint['ticket_number'];
$pageSubtitle = 'Verifikasi, penugasan teknisi, dan penanganan laporan';
$activeNav = 'complaints';
$headerAction = '<a href="' . e(url('petugas/complaints.php')) . '" class="btn btn-light border btn-sm"><i data-lucide="arrow-left"></i> Kembali</a>';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-4">
  <!-- Main Column -->
  <div class="col-lg-8">
    <!-- Detail Card -->
    <div class="cc-card mb-4">
      <div class="cc-card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="ticket-code"><?= e($complaint['ticket_number']) ?></span>
            <?php if ((int) $complaint['is_anonymous'] === 1): ?>
              <span class="anon-pill"><i data-lucide="eye-off" style="width:12px;height:12px;"></i> Laporan Anonim</span>
            <?php endif; ?>
          </div>
          <?= render_status_badge($complaint['status']) ?>
        </div>

        <h2 class="fw-bold fs-4 text-dark mb-3"><?= e($complaint['title']) ?></h2>
        <p class="text-secondary mb-4" style="white-space:pre-line;line-height:1.7;"><?= e($complaint['description']) ?></p>

        <div class="row g-3 p-3 rounded-3" style="background:var(--cc-bg);border:1px solid var(--cc-border-subtle);">
          <div class="col-6 col-md-3">
            <div class="small text-muted">Pelapor</div>
            <?php if ((int) $complaint['is_anonymous'] === 1): ?>
              <div class="fw-semibold text-dark">Anonim</div>
              <div class="text-muted" style="font-size:11px;">Identitas disembunyikan</div>
            <?php else: ?>
              <div class="fw-semibold text-dark"><?= e($complaint['reporter_name']) ?></div>
              <div class="text-muted" style="font-size:11px;"><?= e($complaint['reporter_nim']) ?></div>
            <?php endif; ?>
          </div>
          <div class="col-6 col-md-3">
            <div class="small text-muted">Kategori</div>
            <div class="fw-semibold text-dark"><?= e($complaint['category_name']) ?></div>
          </div>
          <div class="col-6 col-md-3">
            <div class="small text-muted">Lokasi</div>
            <div class="fw-semibold text-dark"><?= e($complaint['building_code']) ?> · <?= e($complaint['room']) ?></div>
            <div class="text-muted" style="font-size:11px;"><?= e($complaint['floor']) ?></div>
          </div>
          <div class="col-6 col-md-3">
            <div class="small text-muted">Tanggal Masuk</div>
            <div class="fw-semibold text-dark"><?= e(format_date_id($complaint['created_at'])) ?></div>
            <div class="text-muted" style="font-size:11px;"><?= e(date('H:i', strtotime($complaint['created_at']))) ?> WIB</div>
          </div>
          <?php if (!empty($complaint['location_detail'])): ?>
            <div class="col-12 pt-2 border-top" style="border-color:var(--cc-border)!important;">
              <div class="small text-muted">Detail Lokasi</div>
              <div class="small fw-medium text-dark"><?= e($complaint['location_detail']) ?></div>
            </div>
          <?php endif; ?>
        </div>

        <?php if (!empty($complaint['rejection_reason'])): ?>
          <div class="mt-3 p-3 rounded-3" style="background:#FEF2F2;border:1px solid #FECACA;">
            <div class="fw-bold text-danger small mb-1">Alasan Penolakan</div>
            <div class="small text-dark"><?= e($complaint['rejection_reason']) ?></div>
          </div>
        <?php endif; ?>

        <?php if (!empty($complaint['info_request_note'])): ?>
          <div class="mt-3 p-3 rounded-3" style="background:#FFFBEB;border:1px solid #FDE68A;">
            <div class="fw-bold text-warning-emphasis small mb-1">Permintaan Informasi Tambahan</div>
            <div class="small text-dark"><?= e($complaint['info_request_note']) ?></div>
          </div>
        <?php endif; ?>

        <?php if (!empty($complaint['handling_result'])): ?>
          <div class="mt-3 p-3 rounded-3" style="background:#ECFDF5;border:1px solid #A7F3D0;">
            <div class="fw-bold text-success small mb-1">Hasil Penanganan</div>
            <div class="small text-dark" style="white-space:pre-line;"><?= e($complaint['handling_result']) ?></div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Evidence & Upload Before/After -->
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="images"></i> Bukti Foto (Awal, Sebelum &amp; Sesudah)</h3>
        <span class="small text-muted"><?= count($complaint['evidence']) ?> file</span>
      </div>
      <div class="cc-card-body">
        <?php if (empty($complaint['evidence'])): ?>
          <p class="small text-muted mb-3">Belum ada foto bukti yang diunggah.</p>
        <?php else: ?>
          <div class="evidence-grid mb-3">
            <?php foreach ($complaint['evidence'] as $ev): ?>
              <div class="evidence-card">
                <img src="<?= e(url($ev['file_path'])) ?>"
                     alt="<?= e($ev['caption'] ?: evidence_label($ev['evidence_type'])) ?>"
                     class="evidence-thumb"
                     data-lightbox="<?= e(url($ev['file_path'])) ?>"
                     data-lightbox-caption="<?= e(evidence_label($ev['evidence_type']) . ($ev['caption'] ? ' — ' . $ev['caption'] : '')) ?>">
                <div class="evidence-info">
                  <div class="evidence-type"><?= e(evidence_label($ev['evidence_type'])) ?></div>
                  <div class="small text-dark text-truncate"><?= e($ev['caption'] ?: $ev['original_name']) ?></div>
                  <div class="text-muted" style="font-size:11px;"><?= e($ev['uploader_name']) ?> · <?= e(format_date_id($ev['created_at'])) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data" class="border-top pt-3 mt-2">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="upload_evidence">
          <div class="fw-semibold small text-dark mb-2">Unggah Bukti Penanganan (Sebelum / Sesudah)</div>
          <div class="row g-2 align-items-end">
            <div class="col-md-3">
              <select name="evidence_type" class="form-select form-select-sm">
                <option value="sebelum">Foto Sebelum</option>
                <option value="sesudah" selected>Bukti Penyelesaian</option>
              </select>
            </div>
            <div class="col-md-4">
              <input type="file" name="evidence_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" required>
            </div>
            <div class="col-md-3">
              <input type="text" name="caption" class="form-control form-control-sm" placeholder="Keterangan foto...">
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-outline-maroon btn-sm w-100 justify-content-center">Unggah</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Discussion Thread -->
    <div class="cc-card" id="diskusi">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="message-square"></i> Diskusi dengan Mahasiswa</h3>
        <span class="small text-muted"><?= count($complaint['messages']) ?> pesan</span>
      </div>
      <div class="cc-card-body">
        <?php if (empty($complaint['messages'])): ?>
          <div class="text-center py-4 text-muted small">Belum ada percakapan pada pengaduan ini.</div>
        <?php else: ?>
          <div class="chat-thread mb-3">
            <?php foreach ($complaint['messages'] as $msg): ?>
              <?php
              $isMine = (int) $msg['sender_id'] === $adminId;
              $senderLabel = $isMine ? 'Anda (Petugas)' : ((int) $complaint['is_anonymous'] === 1 ? 'Mahasiswa (Anonim)' : $msg['sender_name']);
              ?>
              <div class="chat-bubble-wrap <?= $isMine ? 'is-mine' : '' ?>">
                <?= render_avatar(['name' => $isMine ? $msg['sender_name'] : 'M', 'avatar' => $isMine ? $msg['sender_avatar'] : ''], 'avatar-sm') ?>
                <div class="chat-bubble">
                  <div class="chat-sender"><?= e($senderLabel) ?></div>
                  <div style="white-space:pre-line;"><?= e($msg['message']) ?></div>
                  <div class="chat-time"><?= e(format_date_id($msg['created_at'], true)) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="" class="border-top pt-3">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="send_message">
          <div class="input-group">
            <textarea name="message" rows="2" class="form-control" placeholder="Tulis balasan atau konfirmasi untuk mahasiswa..." required></textarea>
            <button type="submit" class="btn btn-maroon px-3">
              <i data-lucide="send"></i> Kirim
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Right Action Column -->
  <div class="col-lg-4">
    <!-- Quick Verification Actions -->
    <?php if (!$isTerminal && in_array($complaint['status'], ['Menunggu Verifikasi', 'Perlu Informasi Tambahan'], true)): ?>
      <div class="cc-card mb-4 border-maroon-soft">
        <div class="cc-card-header" style="background:var(--cc-pink-soft);">
          <h3 class="cc-card-title"><i data-lucide="shield-check"></i> Verifikasi Pengaduan</h3>
        </div>
        <div class="cc-card-body d-flex flex-column gap-2">
          <form method="POST" action="" data-confirm="Setujui pengaduan ini dan ubah status menjadi Diproses?" data-confirm-title="Setujui Pengaduan">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="btn btn-success w-100 justify-content-center">
              <i data-lucide="check-circle-2"></i> Setujui &amp; Proses
            </button>
          </form>
          <button type="button" class="btn btn-outline-primary w-100 justify-content-center" data-bs-toggle="modal" data-bs-target="#requestInfoModal">
            <i data-lucide="help-circle"></i> Minta Informasi Tambahan
          </button>
          <button type="button" class="btn btn-outline-danger w-100 justify-content-center" data-bs-toggle="modal" data-bs-target="#rejectModal">
            <i data-lucide="x-circle"></i> Tolak Pengaduan
          </button>
        </div>
      </div>
    <?php endif; ?>

    <!-- Assign Technician Card -->
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="wrench"></i> Penugasan Teknisi</h3>
      </div>
      <div class="cc-card-body">
        <?php if (!empty($complaint['assignment'])): ?>
          <?php $asg = $complaint['assignment']; ?>
          <div class="p-3 rounded-3 mb-3" style="background:var(--cc-bg);border:1px solid var(--cc-border-subtle);">
            <div class="fw-bold text-dark"><?= e($asg['technician_name']) ?></div>
            <div class="small text-muted"><?= e($asg['technician_unit']) ?> · <?= e($asg['technician_phone']) ?></div>
            <?php if (!empty($asg['notes'])): ?>
              <div class="small mt-2 text-secondary"><em>"<?= e($asg['notes']) ?>"</em></div>
            <?php endif; ?>
            <div class="text-muted mt-1" style="font-size:11px;">Ditugaskan oleh <?= e($asg['assigned_by_name']) ?> · <?= e(format_date_id($asg['assigned_at'], true)) ?></div>
          </div>
        <?php endif; ?>

        <?php if (!$isTerminal): ?>
          <form method="POST" action="">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="assign_technician">
            <div class="mb-2">
              <label class="form-label"><?= !empty($complaint['assignment']) ? 'Ganti Teknisi' : 'Pilih Teknisi' ?></label>
              <select name="technician_id" class="form-select form-select-sm" required>
                <option value="">-- Pilih Teknisi Aktif --</option>
                <?php foreach ($activeTechs as $t): ?>
                  <option value="<?= (int) $t['id'] ?>" <?= (!empty($complaint['assignment']) && (int) $complaint['assignment']['technician_id'] === (int) $t['id']) ? 'selected' : '' ?>>
                    <?= e($t['name']) ?> (<?= e($t['unit']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Catatan Penugasan</label>
              <textarea name="assignment_notes" rows="2" class="form-control form-control-sm" placeholder="Instruksi kerja untuk teknisi..."></textarea>
            </div>
            <button type="submit" class="btn btn-maroon btn-sm w-100 justify-content-center">
              <i data-lucide="user-check"></i> <?= !empty($complaint['assignment']) ? 'Perbarui Penugasan' : 'Tugaskan Teknisi' ?>
            </button>
          </form>
        <?php elseif (empty($complaint['assignment'])): ?>
          <div class="text-muted small text-center py-2">Tidak ada teknisi yang ditugaskan.</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Update Progress & Status Card -->
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="sliders-horizontal"></i> Progres &amp; Status</h3>
      </div>
      <div class="cc-card-body">
        <div class="d-flex justify-content-between small mb-1">
          <span class="text-muted">Progres saat ini</span>
          <strong class="text-maroon tabular-nums" id="progressValDisplay"><?= (int) $complaint['progress'] ?>%</strong>
        </div>
        <div class="progress progress-cc mb-3">
          <div class="progress-bar" id="progressPreviewBar" style="width:<?= (int) $complaint['progress'] ?>%;"></div>
        </div>

        <?php if ($isTerminal): ?>
          <div class="small text-muted text-center p-2 rounded-3 bg-light">
            Pengaduan sudah berstatus final (<strong><?= e($complaint['status']) ?></strong>) dan tidak dapat diubah kembali.
          </div>
        <?php else: ?>
          <form method="POST" action="">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="update_progress">

            <div class="mb-3">
              <label for="statusSelect" class="form-label">Ubah Status</label>
              <select name="status" id="statusSelect" class="form-select form-select-sm" required>
                <?php if ($complaint['status'] === 'Diproses'): ?>
                  <option value="Diproses" selected>Diproses (Perbarui Progres)</option>
                  <option value="Selesai">Selesai</option>
                  <option value="Perlu Informasi Tambahan">Perlu Informasi Tambahan</option>
                <?php else: ?>
                  <option value="Diproses" selected>Diproses</option>
                <?php endif; ?>
              </select>
            </div>

            <div class="mb-3">
              <label for="progressRange" class="form-label">Persentase Pengerjaan (0–100%)</label>
              <input type="range" class="form-range" min="0" max="100" step="5" id="progressRange" name="progress" value="<?= (int) $complaint['progress'] ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Catatan Penanganan</label>
              <textarea name="note" rows="2" class="form-control form-control-sm" placeholder="Jelaskan progres atau tindakan yang dilakukan..."></textarea>
            </div>

            <div class="mb-3">
              <label class="form-label">Hasil Penanganan <span class="text-muted fw-normal">(jika selesai)</span></label>
              <textarea name="handling_result" rows="2" class="form-control form-control-sm" placeholder="Ringkasan hasil akhir perbaikan..."><?= e($complaint['handling_result'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-maroon btn-sm w-100 justify-content-center">
              <i data-lucide="save"></i> Simpan Pembaruan
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <!-- Rating dari Mahasiswa (jika ada) -->
    <?php if ($complaint['rating']): ?>
      <div class="cc-card mb-4">
        <div class="cc-card-header">
          <h3 class="cc-card-title"><i data-lucide="star"></i> Rating Mahasiswa</h3>
        </div>
        <div class="cc-card-body">
          <div class="mb-2"><?= render_stars((float) $complaint['rating']['rating'], 20) ?> <strong class="ms-1"><?= (int) $complaint['rating']['rating'] ?>/5</strong></div>
          <p class="small text-secondary mb-1"><?= e($complaint['rating']['review'] ?: 'Tanpa ulasan tertulis.') ?></p>
          <div class="text-muted" style="font-size:11px;"><?= e(format_date_id($complaint['rating']['created_at'], true)) ?></div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Riwayat Status -->
    <div class="cc-card">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="git-commit-horizontal"></i> Riwayat Status</h3>
      </div>
      <div class="cc-card-body">
        <div class="timeline-cc">
          <?php foreach ($complaint['history'] as $h): ?>
            <div class="timeline-item">
              <span class="timeline-marker"></span>
              <div class="timeline-head">
                <strong class="small text-dark"><?= e($h['new_status']) ?></strong>
                <span class="timeline-meta"><?= e(format_date_id($h['created_at'], true)) ?></span>
              </div>
              <div class="timeline-meta">Oleh <?= e($h['actor_name']) ?> · Progres <?= (int) $h['progress_value'] ?>%</div>
              <?php if (!empty($h['note'])): ?>
                <div class="timeline-note"><?= e($h['note']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tolak Pengaduan -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="" class="modal-content rounded-4 border-0 shadow-lg">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="reject">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold fs-6 text-danger">Tolak Pengaduan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted">Mahasiswa akan menerima notifikasi beserta alasan penolakan yang Anda tuliskan.</p>
        <label for="rejection_reason" class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
        <textarea name="rejection_reason" id="rejection_reason" rows="3" class="form-control" placeholder="Tuliskan alasan penolakan secara jelas..." required></textarea>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger">Konfirmasi Tolak</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Minta Informasi Tambahan -->
<div class="modal fade" id="requestInfoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="" class="modal-content rounded-4 border-0 shadow-lg">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="request_info">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold fs-6 text-primary">Minta Informasi Tambahan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted">Jelaskan informasi atau foto tambahan apa yang perlu dilengkapi mahasiswa.</p>
        <label for="info_request_note" class="form-label">Catatan Permintaan <span class="text-danger">*</span></label>
        <textarea name="info_request_note" id="info_request_note" rows="3" class="form-control" placeholder="Contoh: Mohon sertakan foto lebih dekat atau nomor ruang yang tepat..." required></textarea>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Kirim Permintaan</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const range = document.getElementById('progressRange');
  const display = document.getElementById('progressValDisplay');
  const bar = document.getElementById('progressPreviewBar');
  const statusSelect = document.getElementById('statusSelect');

  if (range && display && bar) {
    range.addEventListener('input', () => {
      display.textContent = range.value + '%';
      bar.style.width = range.value + '%';
    });
  }
  if (statusSelect && range && display && bar) {
    statusSelect.addEventListener('change', () => {
      if (statusSelect.value === 'Selesai') {
        range.value = 100;
        display.textContent = '100%';
        bar.style.width = '100%';
      }
    });
  }
});
</script>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

<?php
/**
 * CampusCare — Detail Pengaduan Mahasiswa
 * Validasi kepemilikan ketat, timeline status, bukti foto, diskusi pesan, dan rating 1-5 bintang.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$user = require_auth('mahasiswa');
$userId = (int) $user['id'];
$complaintId = (int) ($_GET['id'] ?? 0);

$complaintModel = new Complaint();
$ratingModel    = new Rating();

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    // Validasi kepemilikan
    $checkOwn = $complaintModel->getDetail($complaintId, $userId);
    if (!$checkOwn) {
        set_flash('danger', 'Pengaduan tidak ditemukan atau Anda tidak memiliki akses.');
        redirect('mahasiswa/complaints.php');
    }

    if ($action === 'send_message') {
        $res = $complaintModel->addMessage($complaintId, $userId, 'mahasiswa', (string) ($_POST['message'] ?? ''));
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
        redirect('mahasiswa/complaint_detail.php?id=' . $complaintId . '#diskusi');
    } elseif ($action === 'upload_evidence') {
        $file = $_FILES['extra_photo'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            set_flash('danger', 'Silakan pilih foto terlebih dahulu.');
        } else {
            $res = $complaintModel->addEvidence($complaintId, $userId, $file, 'tambahan', (string) ($_POST['caption'] ?? ''));
            if ($res['success']) {
                (new Notification())->notifyAdmins(
                    $complaintId,
                    'Bukti Tambahan Diunggah',
                    "Mahasiswa mengunggah foto tambahan pada pengaduan {$checkOwn['ticket_number']}.",
                    'info'
                );
                set_flash('success', $res['message']);
            } else {
                set_flash('danger', $res['message']);
            }
        }
        redirect('mahasiswa/complaint_detail.php?id=' . $complaintId . '#bukti');
    } elseif ($action === 'submit_rating') {
        $score  = (int) ($_POST['rating'] ?? 0);
        $review = (string) ($_POST['review'] ?? '');
        $res = $ratingModel->submit($complaintId, $userId, $score, $review);
        set_flash($res['success'] ? 'success' : 'danger', $res['message']);
        redirect('mahasiswa/complaint_detail.php?id=' . $complaintId . '#rating');
    }
}

$complaint = $complaintModel->getDetail($complaintId, $userId);
if (!$complaint) {
    set_flash('danger', 'Pengaduan tidak ditemukan atau bukan milik akun Anda.');
    redirect('mahasiswa/complaints.php');
}

$pageTitle = $complaint['ticket_number'];
$pageSubtitle = 'Detail lengkap dan progres penanganan pengaduan';
$activeNav = 'complaints';
$headerAction = '<a href="' . e(url('mahasiswa/complaints.php')) . '" class="btn btn-light border btn-sm"><i data-lucide="arrow-left"></i> Kembali</a>';

require ROOT_PATH . '/includes/header.php';
?>

<!-- Status Alert Banner -->
<?php if ($complaint['status'] === 'Ditolak' && !empty($complaint['rejection_reason'])): ?>
  <div class="alert alert-cc alert-cc-danger mb-4">
    <i data-lucide="x-circle" class="alert-cc-icon"></i>
    <div>
      <strong>Pengaduan Ditolak</strong><br>
      Alasan: <?= e($complaint['rejection_reason']) ?>
    </div>
  </div>
<?php elseif ($complaint['status'] === 'Perlu Informasi Tambahan' && !empty($complaint['info_request_note'])): ?>
  <div class="alert alert-cc alert-cc-warning mb-4">
    <i data-lucide="alert-triangle" class="alert-cc-icon"></i>
    <div>
      <strong>Petugas Meminta Informasi Tambahan</strong><br>
      <?= e($complaint['info_request_note']) ?>
      <div class="small mt-1">Silakan balas melalui bagian <em>Diskusi</em> atau unggah foto tambahan di bawah.</div>
    </div>
  </div>
<?php elseif ($complaint['status'] === 'Selesai'): ?>
  <div class="alert alert-cc alert-cc-success mb-4">
    <i data-lucide="check-circle-2" class="alert-cc-icon"></i>
    <div>
      <strong>Pengaduan Telah Selesai Ditangani!</strong>
      <?php if (!empty($complaint['resolved_at'])): ?>
        <span class="small"> pada <?= e(format_date_id($complaint['resolved_at'], true)) ?> WIB</span>
      <?php endif; ?>
      <?php if (!$complaint['rating']): ?>
        <div class="small mt-1">Silakan berikan rating &amp; ulasan Anda di panel kanan untuk membantu peningkatan kualitas layanan.</div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="row g-4">
  <!-- Main Column -->
  <div class="col-lg-8">
    <!-- Complaint Header & Info -->
    <div class="cc-card mb-4">
      <div class="cc-card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="ticket-code"><?= e($complaint['ticket_number']) ?></span>
            <?php if ((int) $complaint['is_anonymous'] === 1): ?>
              <span class="anon-pill"><i data-lucide="eye-off" style="width:12px;height:12px;"></i> Anonim</span>
            <?php endif; ?>
          </div>
          <?= render_status_badge($complaint['status']) ?>
        </div>

        <h2 class="fw-bold fs-4 text-dark mb-3"><?= e($complaint['title']) ?></h2>
        <p class="text-secondary mb-4" style="white-space:pre-line;line-height:1.7;"><?= e($complaint['description']) ?></p>

        <div class="row g-3 p-3 rounded-3" style="background:var(--cc-bg);border:1px solid var(--cc-border-subtle);">
          <div class="col-6 col-md-3">
            <div class="small text-muted">Kategori</div>
            <div class="fw-semibold text-dark"><?= e($complaint['category_name']) ?></div>
          </div>
          <div class="col-6 col-md-3">
            <div class="small text-muted">Gedung</div>
            <div class="fw-semibold text-dark"><?= e($complaint['building_code']) ?></div>
          </div>
          <div class="col-6 col-md-3">
            <div class="small text-muted">Lantai &amp; Ruang</div>
            <div class="fw-semibold text-dark"><?= e($complaint['floor']) ?> · <?= e($complaint['room']) ?></div>
          </div>
          <div class="col-6 col-md-3">
            <div class="small text-muted">Tanggal Laporan</div>
            <div class="fw-semibold text-dark"><?= e(format_date_id($complaint['created_at'])) ?></div>
          </div>
          <?php if (!empty($complaint['location_detail'])): ?>
            <div class="col-12 pt-2 border-top" style="border-color:var(--cc-border)!important;">
              <div class="small text-muted">Detail Lokasi</div>
              <div class="small fw-medium text-dark"><?= e($complaint['location_detail']) ?></div>
            </div>
          <?php endif; ?>
        </div>

        <?php if (!empty($complaint['handling_result'])): ?>
          <div class="mt-4 p-3 rounded-3" style="background:#ECFDF5;border:1px solid #A7F3D0;">
            <div class="fw-bold text-success small mb-1 d-flex align-items-center gap-1">
              <i data-lucide="clipboard-check" style="width:16px;height:16px;"></i> Hasil Penanganan Petugas
            </div>
            <div class="small text-dark" style="white-space:pre-line;"><?= e($complaint['handling_result']) ?></div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Evidence Photos -->
    <div class="cc-card mb-4" id="bukti">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="images"></i> Foto Bukti &amp; Dokumentasi</h3>
        <span class="small text-muted"><?= count($complaint['evidence']) ?> file</span>
      </div>
      <div class="cc-card-body">
        <?php if (empty($complaint['evidence'])): ?>
          <p class="small text-muted mb-3">Belum ada foto bukti yang dilampirkan.</p>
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
                  <div class="text-muted" style="font-size:11px;"><?= e(format_date_id($ev['created_at'], true)) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!in_array($complaint['status'], ['Selesai', 'Ditolak'], true)): ?>
          <form method="POST" action="" enctype="multipart/form-data" class="border-top pt-3 mt-2">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="upload_evidence">
            <div class="fw-semibold small text-dark mb-2">Tambah Foto Pendukung</div>
            <div class="row g-2 align-items-end">
              <div class="col-md-5">
                <input type="file" name="extra_photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" required>
              </div>
              <div class="col-md-5">
                <input type="text" name="caption" class="form-control form-control-sm" placeholder="Keterangan singkat (opsional)">
              </div>
              <div class="col-md-2">
                <button type="submit" class="btn btn-outline-maroon btn-sm w-100 justify-content-center">Unggah</button>
              </div>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <!-- Discussion Thread -->
    <div class="cc-card" id="diskusi">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="message-square"></i> Diskusi dengan Petugas</h3>
        <span class="small text-muted"><?= count($complaint['messages']) ?> pesan</span>
      </div>
      <div class="cc-card-body">
        <?php if (empty($complaint['messages'])): ?>
          <div class="text-center py-4 text-muted small">
            <i data-lucide="messages-square" class="mb-2 opacity-50" style="width:26px;height:26px;"></i>
            <div>Belum ada pesan. Anda dapat mengirim tanggapan atau informasi tambahan di bawah ini.</div>
          </div>
        <?php else: ?>
          <div class="chat-thread mb-3">
            <?php foreach ($complaint['messages'] as $msg): ?>
              <?php $isMine = (int) $msg['sender_id'] === $userId; ?>
              <div class="chat-bubble-wrap <?= $isMine ? 'is-mine' : '' ?>">
                <?= render_avatar(['name' => $msg['sender_name'], 'avatar' => $msg['sender_avatar']], 'avatar-sm') ?>
                <div class="chat-bubble">
                  <div class="chat-sender">
                    <?= $isMine ? 'Anda' : e($msg['sender_name']) . ' (Petugas)' ?>
                  </div>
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
            <textarea name="message" rows="2" class="form-control" placeholder="Tulis pesan atau informasi tambahan untuk petugas..." required></textarea>
            <button type="submit" class="btn btn-maroon px-3" data-loading-text="...">
              <i data-lucide="send"></i> Kirim
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Right Column -->
  <div class="col-lg-4">
    <!-- Progress Card -->
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="activity"></i> Progres Penanganan</h3>
      </div>
      <div class="cc-card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="small text-muted">Status saat ini</span>
          <span class="fw-bold fs-5 text-maroon tabular-nums"><?= (int) $complaint['progress'] ?>%</span>
        </div>
        <div class="progress progress-cc mb-3">
          <div class="progress-bar" style="width:<?= (int) $complaint['progress'] ?>%;"></div>
        </div>
        <div class="small text-muted">Terakhir diperbarui: <strong class="text-dark"><?= e(format_date_id($complaint['updated_at'], true)) ?></strong></div>
      </div>
    </div>

    <!-- Technician Card -->
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="wrench"></i> Informasi Teknisi</h3>
      </div>
      <div class="cc-card-body">
        <?php if (!empty($complaint['assignment'])): ?>
          <?php $asg = $complaint['assignment']; ?>
          <div class="d-flex align-items-center gap-3 mb-3">
            <span class="avatar-circle avatar-initials"><i data-lucide="hard-hat" style="width:18px;height:18px;"></i></span>
            <div>
              <div class="fw-bold text-dark"><?= e($asg['technician_name']) ?></div>
              <div class="small text-muted"><?= e($asg['technician_unit']) ?></div>
            </div>
          </div>
          <div class="small d-flex flex-column gap-2 p-3 rounded-3" style="background:var(--cc-bg);">
            <div class="d-flex justify-content-between"><span class="text-muted">Spesialisasi</span><span class="fw-medium"><?= e($asg['technician_specialty'] ?: '-') ?></span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Kontak</span><span class="fw-medium"><?= e($asg['technician_phone']) ?></span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Ditugaskan</span><span class="fw-medium"><?= e(format_date_id($asg['assigned_at'])) ?></span></div>
          </div>
          <?php if (!empty($asg['notes'])): ?>
            <div class="small text-muted mt-3"><strong>Catatan Penugasan:</strong> <?= e($asg['notes']) ?></div>
          <?php endif; ?>
        <?php else: ?>
          <div class="text-center py-3 text-muted small">
            <i data-lucide="user-x" class="mb-2 opacity-50" style="width:24px;height:24px;"></i>
            <div>Belum ada teknisi yang ditugaskan.</div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Rating Card (Hanya tampil jika status Selesai) -->
    <?php if ($complaint['status'] === 'Selesai'): ?>
      <div class="cc-card mb-4 border-maroon-soft" id="rating">
        <div class="cc-card-header" style="background:var(--cc-pink-soft);">
          <h3 class="cc-card-title"><i data-lucide="star"></i> Rating &amp; Ulasan</h3>
        </div>
        <div class="cc-card-body">
          <?php if ($complaint['rating']): ?>
            <div class="mb-2"><?= render_stars((float) $complaint['rating']['rating'], 22) ?> <span class="fw-bold ms-1"><?= (int) $complaint['rating']['rating'] ?>/5</span></div>
            <p class="small text-secondary mb-3"><?= e($complaint['rating']['review'] ?: 'Tidak ada ulasan tertulis.') ?></p>
            <button type="button" class="btn btn-outline-maroon btn-sm w-100 justify-content-center" data-bs-toggle="collapse" data-bs-target="#editRatingForm">
              Ubah Penilaian
            </button>
            <div class="collapse mt-3" id="editRatingForm">
          <?php endif; ?>

          <form method="POST" action="">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="submit_rating">
            <div class="mb-3 text-center">
              <div class="small text-muted mb-2">Seberapa puas Anda dengan penanganannya?</div>
              <div class="star-picker">
                <?php $currScore = (int) ($complaint['rating']['rating'] ?? 5); ?>
                <?php for ($s = 5; $s >= 1; $s--): ?>
                  <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>" <?= $currScore === $s ? 'checked' : '' ?>>
                  <label for="star<?= $s ?>" title="<?= $s ?> bintang">&#9733;</label>
                <?php endfor; ?>
              </div>
            </div>
            <div class="mb-3">
              <label for="review" class="form-label">Ulasan <span class="text-muted fw-normal">(opsional)</span></label>
              <textarea name="review" id="review" rows="3" class="form-control" placeholder="Bagikan pengalaman Anda terkait kecepatan dan kualitas perbaikan..."><?= e($complaint['rating']['review'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-maroon w-100 justify-content-center">
              <i data-lucide="send"></i> <?= $complaint['rating'] ? 'Simpan Perubahan' : 'Kirim Penilaian' ?>
            </button>
          </form>

          <?php if ($complaint['rating']): ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- Status Timeline History -->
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
              <div class="timeline-meta">
                Oleh <?= e($h['actor_name']) ?> · Progres <?= (int) $h['progress_value'] ?>%
              </div>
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

<?php require ROOT_PATH . '/includes/footer.php'; ?>

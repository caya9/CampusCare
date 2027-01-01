<?php
/**
 * CampusCare — Form Buat Pengaduan Mahasiswa
 * Dilengkapi preview foto, validasi file, opsi anonim, peringatan laporan serupa (AJAX), dan konfirmasi.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth_guard.php';

$user = require_auth('mahasiswa');
$categories = (new Category())->getAllActive();
$buildings  = (new Building())->getAllActive();

$error = '';
$old = [
    'category_id'     => '',
    'building_id'     => '',
    'floor'           => '',
    'room'            => '',
    'location_detail' => '',
    'title'           => '',
    'description'     => '',
    'is_anonymous'    => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old = [
        'category_id'     => (string) ($_POST['category_id'] ?? ''),
        'building_id'     => (string) ($_POST['building_id'] ?? ''),
        'floor'           => trim((string) ($_POST['floor'] ?? '')),
        'room'            => trim((string) ($_POST['room'] ?? '')),
        'location_detail' => trim((string) ($_POST['location_detail'] ?? '')),
        'title'           => trim((string) ($_POST['title'] ?? '')),
        'description'     => trim((string) ($_POST['description'] ?? '')),
        'is_anonymous'    => !empty($_POST['is_anonymous']) ? 1 : 0,
    ];

    $complaintModel = new Complaint();
    $photo = $_FILES['photo'] ?? null;
    $res = $complaintModel->create((int) $user['id'], $_POST, $photo);

    if ($res['success']) {
        set_flash('success', $res['message']);
        redirect('mahasiswa/complaint_detail.php?id=' . (int) $res['id']);
    }
    $error = $res['message'];
}

$pageTitle = 'Buat Pengaduan';
$pageSubtitle = 'Laporkan kerusakan fasilitas kampus dengan informasi yang jelas';
$activeNav = 'create';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="cc-card">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="file-plus-2"></i> Formulir Pengaduan Fasilitas</h3>
        <span class="badge bg-maroon-soft text-maroon border border-maroon-soft rounded-pill px-3 py-1 fw-medium">Nomor tiket otomatis</span>
      </div>
      <div class="cc-card-body">
        <?php if ($error !== ''): ?>
          <div class="alert alert-cc alert-cc-danger mb-4">
            <i data-lucide="alert-circle" class="alert-cc-icon"></i>
            <div><?= e($error) ?></div>
          </div>
        <?php endif; ?>

        <!-- Dynamic Similar Complaint Warning Box -->
        <div id="similarWarningBox" class="alert alert-cc alert-cc-warning d-none mb-4">
          <i data-lucide="alert-triangle" class="alert-cc-icon"></i>
          <div class="w-100">
            <div class="fw-semibold mb-1">Ditemukan pengaduan serupa yang masih aktif!</div>
            <div class="small mb-2">Pastikan Anda tidak mengirim laporan duplikat untuk kerusakan yang sama:</div>
            <div id="similarList" class="d-flex flex-column gap-2"></div>
          </div>
        </div>

        <form method="POST" action="" enctype="multipart/form-data" id="createComplaintForm"
              data-confirm="Pastikan seluruh data dan lokasi kerusakan sudah benar sebelum mengirim pengaduan."
              data-confirm-title="Konfirmasi Kirim Pengaduan"
              data-confirm-btn="Ya, Kirim Laporan">
          <?= Auth::csrfField() ?>

          <!-- Step 1: Kategori & Lokasi -->
          <div class="mb-4 pb-3 border-bottom" style="border-color:var(--cc-border-subtle)!important;">
            <div class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
              <span class="badge bg-maroon rounded-pill">1</span> Kategori &amp; Lokasi Kerusakan
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <label for="category_id" class="form-label">Kategori Fasilitas <span class="text-danger">*</span></label>
                <select name="category_id" id="category_id" class="form-select" required>
                  <option value="">-- Pilih Kategori --</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (string) $cat['id'] === $old['category_id'] ? 'selected' : '' ?>>
                      <?= e($cat['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label for="building_id" class="form-label">Gedung <span class="text-danger">*</span></label>
                <select name="building_id" id="building_id" class="form-select" required>
                  <option value="">-- Pilih Gedung --</option>
                  <?php foreach ($buildings as $bld): ?>
                    <option value="<?= (int) $bld['id'] ?>"
                            data-floors="<?= (int) $bld['floors_count'] ?>"
                            <?= (string) $bld['id'] === $old['building_id'] ? 'selected' : '' ?>>
                      <?= e($bld['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label for="floor" class="form-label">Lantai <span class="text-danger">*</span></label>
                <select name="floor" id="floor" class="form-select" required>
                  <option value="">-- Pilih Lantai --</option>
                  <?php for ($f = 1; $f <= 5; $f++): ?>
                    <?php $val = "Lantai {$f}"; ?>
                    <option value="<?= $val ?>" <?= $old['floor'] === $val ? 'selected' : '' ?>><?= $val ?></option>
                  <?php endfor; ?>
                  <option value="Area Luar / Basement" <?= $old['floor'] === 'Area Luar / Basement' ? 'selected' : '' ?>>Area Luar / Basement</option>
                </select>
              </div>
              <div class="col-md-8">
                <label for="room" class="form-label">Ruangan / Area <span class="text-danger">*</span></label>
                <input type="text" name="room" id="room" class="form-control" placeholder="Contoh: R.302, Lab Komputer 1, Toilet Timur" value="<?= e($old['room']) ?>" required>
              </div>
              <div class="col-12">
                <label for="location_detail" class="form-label">Detail Lokasi Spesifik <span class="text-muted fw-normal">(opsional)</span></label>
                <input type="text" name="location_detail" id="location_detail" class="form-control" placeholder="Contoh: Sisi utara dekat jendela, bilik kedua, baris kursi paling belakang" value="<?= e($old['location_detail']) ?>">
              </div>
            </div>
          </div>

          <!-- Step 2: Informasi Laporan -->
          <div class="mb-4 pb-3 border-bottom" style="border-color:var(--cc-border-subtle)!important;">
            <div class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
              <span class="badge bg-maroon rounded-pill">2</span> Rincian Pengaduan
            </div>
            <div class="mb-3">
              <label for="title" class="form-label">Judul Pengaduan <span class="text-danger">*</span></label>
              <input type="text" name="title" id="title" class="form-control" maxlength="160" placeholder="Ringkas masalah yang terjadi (min. 5 karakter)" value="<?= e($old['title']) ?>" required>
              <div class="form-text">Contoh: AC Lab Komputer 302 bocor dan tidak dingin</div>
            </div>
            <div>
              <label for="description" class="form-label">Deskripsi Lengkap <span class="text-danger">*</span></label>
              <textarea name="description" id="description" rows="4" class="form-control" placeholder="Jelaskan kondisi kerusakan, kapan mulai terjadi, dan dampaknya terhadap aktivitas perkuliahan..." required><?= e($old['description']) ?></textarea>
            </div>
          </div>

          <!-- Step 3: Foto Bukti -->
          <div class="mb-4 pb-3 border-bottom" style="border-color:var(--cc-border-subtle)!important;">
            <div class="fw-bold text-dark mb-2 d-flex align-items-center gap-2">
              <span class="badge bg-maroon rounded-pill">3</span> Foto Bukti <span class="text-muted small fw-normal">(sangat disarankan)</span>
            </div>
            <p class="small text-muted mb-3">Unggah foto kerusakan agar petugas dapat memverifikasi dan membawa perlengkapan perbaikan yang tepat. Format JPG, PNG, atau WEBP (maks. 5 MB).</p>

            <input type="file" name="photo" id="photoInput" class="d-none" accept="image/jpeg,image/png,image/webp">
            <div class="upload-dropzone" id="photoDropzone">
              <div class="upload-dropzone-icon"><i data-lucide="image-plus" style="width:24px;height:24px;"></i></div>
              <div class="fw-semibold text-dark mb-1">Klik untuk memilih foto atau seret ke sini</div>
              <div class="small text-muted">JPG, PNG, WEBP · Maksimal 5 MB</div>
            </div>

            <div class="d-none mt-2" id="photoPreviewWrap">
              <div class="upload-preview-wrap">
                <img src="" alt="Preview bukti" id="photoPreviewImg">
              </div>
              <div class="d-flex align-items-center gap-3 mt-2">
                <span class="small text-muted" id="photoPreviewName"></span>
                <button type="button" class="btn btn-outline-danger btn-sm" id="removePhotoBtn">
                  <i data-lucide="trash-2"></i> Hapus Foto
                </button>
                <button type="button" class="btn btn-outline-maroon btn-sm" onclick="document.getElementById('photoInput').click();">
                  <i data-lucide="refresh-cw"></i> Ganti Foto
                </button>
              </div>
            </div>
          </div>

          <!-- Step 4: Privasi -->
          <div class="p-3 rounded-3 mb-4" style="background:var(--cc-pink-soft);border:1px solid var(--cc-pink-border);">
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" role="switch" id="is_anonymous" name="is_anonymous" value="1" <?= $old['is_anonymous'] ? 'checked' : '' ?>>
              <label class="form-check-label fw-semibold text-dark" for="is_anonymous">Kirim sebagai Pengaduan Anonim</label>
              <div class="small text-muted mt-1">
                Jika diaktifkan, nama dan NIM Anda akan disembunyikan pada daftar laporan petugas. Namun laporan tetap terhubung secara aman di akun Anda untuk pemantauan status dan notifikasi.
              </div>
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2 justify-content-end">
            <a href="<?= e(url('mahasiswa/dashboard.php')) ?>" class="btn btn-light border px-4">Batal</a>
            <button type="submit" class="btn btn-maroon px-4" data-loading-text="Mengirim laporan...">
              <i data-lucide="send"></i> Kirim Pengaduan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Tips Sidebar -->
  <div class="col-lg-4">
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h3 class="cc-card-title"><i data-lucide="lightbulb"></i> Tips Laporan Cepat Diproses</h3>
      </div>
      <div class="cc-card-body">
        <ul class="list-unstyled d-flex flex-column gap-3 mb-0 small text-muted">
          <li class="d-flex gap-2">
            <i data-lucide="check-circle-2" class="text-maroon flex-shrink-0" style="width:17px;height:17px;"></i>
            <span>Cantumkan <strong class="text-dark">gedung, lantai, dan ruangan</strong> secara akurat.</span>
          </li>
          <li class="d-flex gap-2">
            <i data-lucide="check-circle-2" class="text-maroon flex-shrink-0" style="width:17px;height:17px;"></i>
            <span>Foto yang jelas dari jarak dekat &amp; sekitar membantu teknisi membawa suku cadang yang tepat.</span>
          </li>
          <li class="d-flex gap-2">
            <i data-lucide="check-circle-2" class="text-maroon flex-shrink-0" style="width:17px;height:17px;"></i>
            <span>Periksa peringatan <strong class="text-dark">pengaduan serupa</strong> agar tidak terjadi laporan ganda.</span>
          </li>
          <li class="d-flex gap-2">
            <i data-lucide="check-circle-2" class="text-maroon flex-shrink-0" style="width:17px;height:17px;"></i>
            <span>Setelah laporan selesai, Anda dapat memberi <strong class="text-dark">rating &amp; ulasan</strong> untuk evaluasi layanan kampus.</span>
          </li>
        </ul>
      </div>
    </div>

    <div class="cc-card">
      <div class="cc-card-body">
        <div class="fw-bold text-dark small mb-2 d-flex align-items-center gap-2">
          <i data-lucide="shield" class="text-maroon" style="width:16px;height:16px;"></i> Pelapor Saat Ini
        </div>
        <div class="d-flex align-items-center gap-3">
          <?= render_avatar($user) ?>
          <div>
            <div class="fw-semibold text-dark"><?= e($user['name']) ?></div>
            <div class="small text-muted"><?= e($user['nim']) ?> · <?= e($user['study_program']) ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  ccInitImageDropzone({
    dropzone: '#photoDropzone',
    input: '#photoInput',
    previewWrap: '#photoPreviewWrap',
    previewImg: '#photoPreviewImg',
    previewName: '#photoPreviewName',
    removeBtn: '#removePhotoBtn',
    maxMb: 5,
  });

  // Dynamic duplicate / similar complaint check via AJAX
  const catEl = document.getElementById('category_id');
  const bldEl = document.getElementById('building_id');
  const roomEl = document.getElementById('room');
  const warnBox = document.getElementById('similarWarningBox');
  const listEl = document.getElementById('similarList');
  let timer = null;

  async function checkSimilar() {
    const cat = catEl.value;
    const bld = bldEl.value;
    const room = roomEl.value.trim();
    if (!cat || !bld || room.length < 2) {
      warnBox.classList.add('d-none');
      return;
    }
    try {
      const qs = new URLSearchParams({ category_id: cat, building_id: bld, room });
      const res = await fetch(`<?= e(url('api/check_similar.php')) ?>?${qs}`);
      const data = await res.json();
      if (data.success && data.items.length > 0) {
        listEl.innerHTML = '';
        data.items.forEach(item => {
          const row = document.createElement('div');
          row.className = 'bg-white border rounded-3 px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2';
          row.innerHTML = `<div><strong class="text-maroon">${escapeHtml(item.ticket_number)}</strong> — <span>${escapeHtml(item.title)}</span> <span class="text-muted">(${escapeHtml(item.building_code)} · ${escapeHtml(item.room)})</span></div><span class="badge bg-warning-subtle text-warning-emphasis">${escapeHtml(item.status)}</span>`;
          listEl.appendChild(row);
        });
        warnBox.classList.remove('d-none');
      } else {
        warnBox.classList.add('d-none');
      }
    } catch (e) {
      warnBox.classList.add('d-none');
    }
  }

  function escapeHtml(str) {
    const d = document.createElement('div');
    d.textContent = str || '';
    return d.innerHTML;
  }

  [catEl, bldEl].forEach(el => el.addEventListener('change', checkSimilar));
  roomEl.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(checkSimilar, 450);
  });
});
</script>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

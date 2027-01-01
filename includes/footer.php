    </main>

    <footer class="app-footer">
      <span>&copy; <?= date('Y') ?> <strong><?= e(APP_NAME) ?></strong> — Sistem Informasi Pengaduan Fasilitas Kampus.</span>
      <span class="text-muted">Versi <?= e(APP_VERSION) ?></span>
    </footer>
  </div>
</div>

<!-- Global Confirmation Modal -->
<div class="modal fade" id="globalConfirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-body p-4 text-center">
        <div class="confirm-icon-wrap mx-auto mb-3" id="confirmIconWrap">
          <i data-lucide="help-circle" id="confirmIcon"></i>
        </div>
        <h5 class="fw-bold mb-2 fs-6" id="confirmModalTitle">Konfirmasi Tindakan</h5>
        <p class="text-muted small mb-4" id="confirmModalMessage">Apakah Anda yakin ingin melanjutkan?</p>
        <div class="d-flex gap-2 justify-content-center">
          <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-maroon px-4" id="confirmModalBtn">Ya, Lanjutkan</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Global Image Lightbox Modal -->
<div class="modal fade" id="imageLightboxModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-transparent border-0">
      <div class="modal-body p-0 position-relative text-center">
        <button type="button" class="btn btn-light rounded-circle position-absolute top-0 end-0 m-2 shadow" data-bs-dismiss="modal" aria-label="Tutup" style="width:36px;height:36px;padding:0;">
          <i data-lucide="x" style="width:18px;height:18px;"></i>
        </button>
        <img src="" alt="Preview bukti" id="lightboxImg" class="img-fluid rounded-4 shadow-lg" style="max-height:82vh;">
        <div class="text-white small mt-2" id="lightboxCaption"></div>
      </div>
    </div>
  </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
<?php if (!empty($extraScripts)): ?>
  <?= $extraScripts ?>
<?php endif; ?>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script src="<?= e(url('assets/js/transisi.js')) ?>"></script>
<script src="<?= e(url('assets/js/transisi.js')) ?>"></script>
</body>
</html>

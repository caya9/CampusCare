/**
 * CampusCare — Global Frontend Interactivity
 * Mengelola Lucide icons, sidebar mobile, modal konfirmasi, lightbox gambar,
 * toast feedback, preview foto dropzone, dan notifikasi AJAX.
 */

(function () {
  'use strict';

  const baseUrl = document.body.dataset.baseUrl || '';
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

  // Initialize Lucide icons
  function initIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  // Mobile sidebar drawer
  function initSidebar() {
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');

    if (!sidebar || !overlay) return;

    function open() {
      sidebar.classList.add('is-open');
      overlay.classList.add('show');
      document.body.style.overflow = 'hidden';
    }
    function close() {
      sidebar.classList.remove('is-open');
      overlay.classList.remove('show');
      document.body.style.overflow = '';
    }

    if (openBtn) openBtn.addEventListener('click', open);
    if (closeBtn) closeBtn.addEventListener('click', close);
    overlay.addEventListener('click', close);
  }

  // Global toast notification helper
  window.ccToast = function (message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const bgMap = {
      success: 'text-bg-success',
      danger: 'text-bg-danger',
      warning: 'text-bg-warning',
      info: 'text-bg-primary',
    };
    const cls = bgMap[type] || 'text-bg-dark';
    const el = document.createElement('div');
    el.className = `toast align-items-center ${cls} border-0 shadow`;
    el.setAttribute('role', 'alert');
    el.innerHTML = `<div class="d-flex"><div class="toast-body small fw-medium"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
    el.querySelector('.toast-body').textContent = message;
    container.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 3800 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  };

  // Global confirmation modal for links & forms with [data-confirm]
  function initConfirmations() {
    const modalEl = document.getElementById('globalConfirmModal');
    if (!modalEl || !window.bootstrap) return;
    const modal = new bootstrap.Modal(modalEl);
    const titleEl = document.getElementById('confirmModalTitle');
    const msgEl = document.getElementById('confirmModalMessage');
    const btnEl = document.getElementById('confirmModalBtn');
    let pendingAction = null;

    btnEl.addEventListener('click', () => {
      modal.hide();
      if (typeof pendingAction === 'function') {
        const fn = pendingAction;
        pendingAction = null;
        fn();
      }
    });

    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('a[data-confirm], button[data-confirm]');
      if (!trigger) return;
      if (trigger.dataset.confirmed === 'true') {
        trigger.dataset.confirmed = '';
        return;
      }
      e.preventDefault();
      titleEl.textContent = trigger.dataset.confirmTitle || 'Konfirmasi Tindakan';
      msgEl.textContent = trigger.dataset.confirm;
      btnEl.textContent = trigger.dataset.confirmBtn || 'Ya, Lanjutkan';

      const href = trigger.tagName === 'A' ? trigger.getAttribute('href') : null;
      const form = trigger.closest('form');

      pendingAction = () => {
        if (href && href !== '#') {
          window.location.href = href;
        } else if (form && trigger.type === 'submit') {
          trigger.dataset.confirmed = 'true';
          if (form.requestSubmit) {
            form.requestSubmit(trigger);
          } else {
            form.submit();
          }
        }
      };
      modal.show();
    });

    document.addEventListener('submit', (e) => {
      const form = e.target;
      if (!form.matches('form[data-confirm]')) return;
      if (form.dataset.confirmed === 'true') {
        form.dataset.confirmed = '';
        return;
      }
      e.preventDefault();
      titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi Pengiriman';
      msgEl.textContent = form.dataset.confirm;
      btnEl.textContent = form.dataset.confirmBtn || 'Ya, Kirim';
      pendingAction = () => {
        form.dataset.confirmed = 'true';
        form.submit();
      };
      modal.show();
    });
  }

  // Image Lightbox
  function initLightbox() {
    const modalEl = document.getElementById('imageLightboxModal');
    if (!modalEl || !window.bootstrap) return;
    const modal = new bootstrap.Modal(modalEl);
    const imgEl = document.getElementById('lightboxImg');
    const captionEl = document.getElementById('lightboxCaption');

    document.addEventListener('click', (e) => {
      const target = e.target.closest('[data-lightbox]');
      if (!target) return;
      e.preventDefault();
      imgEl.src = target.getAttribute('data-lightbox') || target.getAttribute('src');
      captionEl.textContent = target.getAttribute('data-lightbox-caption') || target.getAttribute('alt') || '';
      modal.show();
    });
  }

  // Toggle password visibility
  function initPasswordToggles() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-toggle-password]');
      if (!btn) return;
      const targetSel = btn.getAttribute('data-toggle-password');
      const input = document.querySelector(targetSel);
      if (!input) return;
      const isPass = input.type === 'password';
      input.type = isPass ? 'text' : 'password';
      btn.setAttribute('aria-label', isPass ? 'Sembunyikan password' : 'Tampilkan password');
      btn.innerHTML = isPass ? '<i data-lucide="eye-off"></i>' : '<i data-lucide="eye"></i>';
      initIcons();
    });
  }

  // Mark all notifications read from topbar dropdown
  function initNotificationDropdown() {
    const markAllBtn = document.getElementById('markAllReadDropdown');
    if (markAllBtn) {
      markAllBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        e.stopPropagation();
        try {
          const res = await fetch(`${baseUrl}/api/notifications_read.php`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({ action: 'mark_all' }),
          });
          const data = await res.json();
          if (data.success) {
            document.querySelectorAll('.notif-item.is-unread').forEach((el) => el.classList.remove('is-unread'));
            const badge = document.getElementById('topbarNotifBadge');
            if (badge) badge.remove();
            document.querySelectorAll('.sidebar-badge').forEach((el) => el.remove());
            markAllBtn.remove();
            ccToast('Semua notifikasi ditandai telah dibaca.', 'success');
          }
        } catch (err) {
          ccToast('Gagal memperbarui notifikasi.', 'danger');
        }
      });
    }

    // Mark single notification read on click
    document.querySelectorAll('.notif-item.is-unread[data-notif-id]').forEach((item) => {
      item.addEventListener('click', () => {
        const id = item.getAttribute('data-notif-id');
        if (!id || !navigator.sendBeacon) return;
        const payload = new Blob([JSON.stringify({ action: 'mark_one', id: Number(id), csrf_token: csrfToken })], { type: 'application/json' });
        navigator.sendBeacon(`${baseUrl}/api/notifications_read.php`, payload);
      });
    });
  }

  // Auto-loading state on submit button when form passes validation
  function initSubmitLoading() {
    document.addEventListener('submit', (e) => {
      const form = e.target;
      if (form.matches('form[data-confirm]') && form.dataset.confirmed !== 'true') return;
      const btn = form.querySelector('button[type="submit"][data-loading-text]');
      if (!btn || btn.disabled) return;
      btn.disabled = true;
      btn.dataset.originalHtml = btn.innerHTML;
      btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status"></span>${btn.dataset.loadingText}`;
    });
  }

  // Image dropzone preview helper
  window.ccInitImageDropzone = function (options) {
    const dropzone = document.querySelector(options.dropzone);
    const input = document.querySelector(options.input);
    const previewWrap = document.querySelector(options.previewWrap);
    const previewImg = document.querySelector(options.previewImg);
    const previewName = document.querySelector(options.previewName);
    const removeBtn = document.querySelector(options.removeBtn);
    const maxBytes = (options.maxMb || 5) * 1024 * 1024;

    if (!dropzone || !input) return;

    function reset() {
      input.value = '';
      if (previewWrap) previewWrap.classList.add('d-none');
      dropzone.classList.remove('d-none');
      if (previewImg) previewImg.src = '';
    }

    function handleFile(file) {
      if (!file) return;
      const allowed = ['image/jpeg', 'image/png', 'image/webp'];
      if (!allowed.includes(file.type)) {
        ccToast('Format gambar harus JPG, PNG, atau WEBP.', 'danger');
        reset();
        return;
      }
      if (file.size > maxBytes) {
        ccToast(`Ukuran gambar maksimal ${options.maxMb || 5} MB.`, 'danger');
        reset();
        return;
      }
      const reader = new FileReader();
      reader.onload = (ev) => {
        if (previewImg) previewImg.src = ev.target.result;
        if (previewName) {
          const kb = (file.size / 1024).toFixed(0);
          previewName.textContent = `${file.name} (${kb} KB)`;
        }
        if (previewWrap) previewWrap.classList.remove('d-none');
        dropzone.classList.add('d-none');
      };
      reader.readAsDataURL(file);
    }

    dropzone.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
      if (input.files && input.files[0]) handleFile(input.files[0]);
    });

    ['dragenter', 'dragover'].forEach((evt) => {
      dropzone.addEventListener(evt, (e) => {
        e.preventDefault();
        dropzone.classList.add('is-dragover');
      });
    });
    ['dragleave', 'drop'].forEach((evt) => {
      dropzone.addEventListener(evt, (e) => {
        e.preventDefault();
        dropzone.classList.remove('is-dragover');
      });
    });
    dropzone.addEventListener('drop', (e) => {
      const files = e.dataTransfer.files;
      if (files && files[0]) {
        input.files = files;
        handleFile(files[0]);
      }
    });

    if (removeBtn) {
      removeBtn.addEventListener('click', (e) => {
        e.preventDefault();
        reset();
      });
    }
  };

  // Auto-dismiss flash alerts after 6 seconds
  function initAutoDismissAlerts() {
    document.querySelectorAll('.flash-stack .alert').forEach((alertEl) => {
      setTimeout(() => {
        if (window.bootstrap && alertEl.isConnected) {
          bootstrap.Alert.getOrCreateInstance(alertEl).close();
        }
      }, 6000);
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initIcons();
    initSidebar();
    initConfirmations();
    initLightbox();
    initPasswordToggles();
    initNotificationDropdown();
    initSubmitLoading();
    initAutoDismissAlerts();
  });
})();

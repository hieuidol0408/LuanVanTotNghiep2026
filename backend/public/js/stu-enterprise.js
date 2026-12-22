/**
 * STU ENTERPRISE DASHBOARD JAVASCRIPT (Giao diện Web Blade SSR)
 * Trường Đại học Công nghệ Sài Gòn (STU)
 * Công dụng: Điều khiển các tương tác UI không cần thư viện ngoài (Vanilla JS IIFE):
 * 1) Theme Switcher Sáng/Tối lưu vào localStorage;
 * 2) Thu gọn/mở rộng Sidebar responsive trên Desktop/Mobile;
 * 3) Chuyển Tab mượt mà kèm đồng bộ tham số `?tab=` trên URL (`history.replaceState`);
 * 4) Đóng/mở Modal chuẩn hóa (`window.STUModal.open` / `close`, bấm nền tối hoặc phím Escape).
 */

(function () {
  'use strict';

  // --- 1. THEME SWITCHER (Light / Dark Mode with localStorage) ---
  const THEME_KEY = 'stu_enterprise_theme';

  // Khởi tạo giao diện Sáng/Tối từ localStorage hoặc thiết lập hệ điều hành
  function initTheme() {
    const savedTheme = localStorage.getItem(THEME_KEY) || 
      (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    applyTheme(savedTheme);
  }

  // Áp dụng chủ đề giao diện ('light' hoặc 'dark') lên thẻ <html> và lưu lại
  function applyTheme(theme) {
    if (theme === 'dark') {
      document.documentElement.setAttribute('data-theme', 'dark');
    } else {
      document.documentElement.removeAttribute('data-theme');
    }
    localStorage.setItem(THEME_KEY, theme);
    updateThemeIcons(theme);
  }

  // Chuyển đổi qua lại giữa chế độ Sáng và Tối
  function toggleTheme() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    applyTheme(isDark ? 'light' : 'dark');
  }

  // Cập nhật biểu tượng mặt trời/mặt trăng và nhãn aria trên các nút đổi giao diện
  function updateThemeIcons(theme) {
    const themeButtons = document.querySelectorAll('[data-stu-theme-toggle]');
    themeButtons.forEach(btn => {
      btn.setAttribute('aria-label', theme === 'dark' ? 'Chuyển sang chế độ sáng' : 'Chuyển sang chế độ tối');
      const sunIcon = btn.querySelector('.stu-icon-sun');
      const moonIcon = btn.querySelector('.stu-icon-moon');
      if (sunIcon && moonIcon) {
        if (theme === 'dark') {
          sunIcon.style.display = 'block';
          moonIcon.style.display = 'none';
        } else {
          sunIcon.style.display = 'none';
          moonIcon.style.display = 'block';
        }
      }
    });
  }

  // --- 2. SIDEBAR COLLAPSE & MOBILE OVERLAY ---
  // Khởi tạo thao tác thu gọn Sidebar trên desktop và mở/đóng drawer trên mobile
  function initSidebar() {
    const sidebar = document.querySelector('.stu-sidebar');
    const app = document.querySelector('.stu-app');
    const toggleBtns = document.querySelectorAll('[data-stu-sidebar-toggle]');

    if (!sidebar || !app) return;

    toggleBtns.forEach(btn => {
      btn.addEventListener('click', function () {
        if (window.innerWidth <= 1024) {
          sidebar.classList.toggle('mobile-open');
        } else {
          sidebar.classList.toggle('collapsed');
          app.classList.toggle('sidebar-collapsed');
        }
      });
    });

    // Close mobile sidebar on window resize if > 1024px
    window.addEventListener('resize', function () {
      if (window.innerWidth > 1024) {
        sidebar.classList.remove('mobile-open');
      }
    });
  }

  // --- 3. TABS CONTROLLER ---
  // Khởi tạo bộ điều khiển chuyển tab và đồng bộ tham số ?tab= trên URL
  function initTabs() {
    document.addEventListener('click', function (e) {
      const tabBtn = e.target.closest('.stu-tab-btn');
      if (!tabBtn) return;

      const targetId = tabBtn.getAttribute('data-tab-target');
      if (!targetId) return;

      const tabContainer = tabBtn.closest('.stu-tabs-wrapper');
      if (!tabContainer) return;

      // Deactivate all sibling buttons and update aria-selected
      tabContainer.querySelectorAll('.stu-tab-btn').forEach(btn => {
        btn.classList.remove('active');
        btn.setAttribute('aria-selected', 'false');
      });
      tabBtn.classList.add('active');
      tabBtn.setAttribute('aria-selected', 'true');

      // Deactivate all sibling panes
      tabContainer.querySelectorAll('.stu-tab-pane').forEach(pane => pane.classList.remove('active'));
      const targetPane = tabContainer.querySelector(targetId);
      if (targetPane) {
        targetPane.classList.add('active');
      }

      // Sync ?tab= param in URL without reload if data-tab-key is present
      const tabKey = tabBtn.getAttribute('data-tab-key');
      if (tabKey && window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabKey);
        url.searchParams.delete('upload_doc');
        window.history.replaceState({}, '', url.toString());
      }
    });
  }

  // --- 4. MODAL CONTROLLER ---
  window.STUModal = {
    // Mở hộp thoại nổi (modal) theo ID và khóa cuộn nền
    open: function (modalId) {
      const modal = document.getElementById(modalId);
      if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
      }
    },
    // Đóng hộp thoại nổi (modal) theo ID và mở lại cuộn nền
    close: function (modalId) {
      const modal = document.getElementById(modalId);
      if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
      }
    }
  };

  // Gắn sự kiện mở/đóng modal qua nút bấm, nhấn nền tối hoặc phím Escape
  function initModals() {
    // Open trigger
    document.addEventListener('click', function (e) {
      const openTrigger = e.target.closest('[data-modal-open]');
      if (openTrigger) {
        const modalId = openTrigger.getAttribute('data-modal-open');
        window.STUModal.open(modalId);
      }

      // Close trigger
      const closeTrigger = e.target.closest('[data-modal-close]');
      if (closeTrigger) {
        const modal = closeTrigger.closest('.stu-modal-backdrop');
        if (modal) {
          window.STUModal.close(modal.id);
        }
      }

      // Backdrop click
      if (e.target.classList.contains('stu-modal-backdrop')) {
        window.STUModal.close(e.target.id);
      }
    });

    // Escape key listener
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        const openModal = document.querySelector('.stu-modal-backdrop.show');
        if (openModal) {
          window.STUModal.close(openModal.id);
        }
      }
    });
  }

  // --- 5. DROPDOWN CONTROLLER ---
  // Khởi tạo đóng/mở menu thả xuống (dropdown) khi nhấn nút hoặc ra ngoài
  function initDropdowns() {
    document.addEventListener('click', function (e) {
      const toggle = e.target.closest('[data-stu-dropdown-toggle]');
      const openDropdowns = document.querySelectorAll('.stu-dropdown.open');

      if (toggle) {
        const dropdown = toggle.closest('.stu-dropdown');
        if (dropdown) {
          const isOpen = dropdown.classList.contains('open');
          // Close other open dropdowns
          openDropdowns.forEach(d => {
            if (d !== dropdown) d.classList.remove('open');
          });
          dropdown.classList.toggle('open', !isOpen);
        }
      } else {
        // Click outside closes all dropdowns
        if (!e.target.closest('.stu-dropdown-menu')) {
          openDropdowns.forEach(d => d.classList.remove('open'));
        }
      }
    });
  }

  // --- 6. CUSTOM SELECT DROPDOWN CONTROLLER ---
  // Khởi tạo bộ chọn tùy chỉnh (custom select) để tránh lỗi tràn combo box
  function initCustomSelects() {
    // Đóng toàn bộ danh sách chọn đang mở (trừ phần tử được giữ lại)
    const closeAll = (except = null) => {
      document.querySelectorAll('[data-custom-select].is-open').forEach(el => {
        if (el !== except) {
          el.classList.remove('is-open');
          const tr = el.querySelector('[data-custom-select-trigger]');
          if (tr) tr.setAttribute('aria-expanded', 'false');
        }
      });
    };

    document.addEventListener('click', function (e) {
      const optionBtn = e.target.closest('.stu-custom-select-option');
      if (optionBtn) {
        const wrapper = optionBtn.closest('[data-custom-select]');
        if (wrapper) {
          const input = wrapper.querySelector('[data-custom-select-input]');
          const label = wrapper.querySelector('[data-custom-select-label]');
          const val = optionBtn.getAttribute('data-value') ?? '';
          const text = optionBtn.getAttribute('data-label') ?? optionBtn.textContent.trim();

          if (input) input.value = val;
          if (label) label.textContent = text;
          wrapper.querySelectorAll('.stu-custom-select-option').forEach(opt => {
            opt.classList.toggle('is-selected', opt === optionBtn);
          });
          closeAll();
        }
        return;
      }

      const trigger = e.target.closest('[data-custom-select-trigger]');
      if (trigger) {
        const wrapper = trigger.closest('[data-custom-select]');
        if (wrapper) {
          const willOpen = !wrapper.classList.contains('is-open');
          closeAll(wrapper);
          wrapper.classList.toggle('is-open', willOpen);
          trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
        return;
      }

      if (!e.target.closest('[data-custom-select]')) {
        closeAll();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeAll();
      }
    });
  }

  // --- INITIALIZATION ---
  document.addEventListener('DOMContentLoaded', function () {
    initTheme();
    initSidebar();
    initTabs();
    initModals();
    initDropdowns();
    initCustomSelects();

    // Attach theme toggle buttons
    document.querySelectorAll('[data-stu-theme-toggle]').forEach(btn => {
      btn.addEventListener('click', toggleTheme);
    });
  });

  // Global helper on window
  window.STUTheme = {
    toggle: toggleTheme,
    apply: applyTheme
  };

})();

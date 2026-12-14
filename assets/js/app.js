/**
 * BookNest Vanilla JavaScript Controller
 * Handles Theme Switching, Collapsible Sidebar, Modals, Confirm Dialogs,
 * Toasts, Live AJAX Search, and Native HTML5 Canvas Analytics Charts.
 */
(function () {
  'use strict';

  /* 1. Theme Persistence (Light / Dark Mode) */
  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    try {
      localStorage.setItem('booknest_theme', theme);
    } catch (e) {}
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
      btn.title = theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
    });
    renderAllCharts();
  }

  document.addEventListener('click', function (e) {
    var toggle = e.target.closest('[data-theme-toggle]');
    if (!toggle) return;
    var current = document.documentElement.getAttribute('data-theme') || 'light';
    applyTheme(current === 'dark' ? 'light' : 'dark');
  });

  /* 2. Collapsible Sidebar & Mobile Drawer */
  try {
    if (window.innerWidth > 900 && localStorage.getItem('booknest_sidebar') === 'collapsed') {
      document.body.classList.add('sidebar-collapsed');
    }
  } catch (e) {}

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-sidebar-toggle]')) {
      if (window.innerWidth <= 900) {
        document.body.classList.toggle('sidebar-open');
      } else {
        var collapsed = document.body.classList.toggle('sidebar-collapsed');
        try {
          localStorage.setItem('booknest_sidebar', collapsed ? 'collapsed' : 'expanded');
        } catch (err) {}
        setTimeout(renderAllCharts, 200);
      }
    }
    if (e.target.closest('[data-sidebar-backdrop]')) {
      document.body.classList.remove('sidebar-open');
    }
    var navToggle = e.target.closest('[data-mobile-nav-toggle]');
    if (navToggle) {
      var nav = document.getElementById('site-nav');
      if (nav) nav.classList.toggle('open');
    }
  });

  /* 3. Toast Auto-Dismiss & Manual Close */
  function initToasts() {
    document.querySelectorAll('#toast-container .toast').forEach(function (toast) {
      var closeBtn = toast.querySelector('.toast-close');
      if (closeBtn) {
        closeBtn.addEventListener('click', function () {
          toast.remove();
        });
      }
      setTimeout(function () {
        if (toast.parentNode) toast.remove();
      }, 5500);
    });
  }

  /* 4. Accessible Modals (Open / Close) */
  function openModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    modal.hidden = false;
    var firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea, button');
    if (firstInput) firstInput.focus();
  }

  function closeModal(modal) {
    if (modal) modal.hidden = true;
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) {
      openModal(opener.getAttribute('data-modal-open'));
      return;
    }
    if (e.target.closest('[data-modal-close]')) {
      closeModal(e.target.closest('.modal-backdrop'));
      return;
    }
    if (e.target.classList.contains('modal-backdrop')) {
      closeModal(e.target);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop:not([hidden])').forEach(closeModal);
    }
  });

  /* 5. Reusable Confirmation Dialog for Forms */
  var pendingConfirmForm = null;
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    var msg = form.getAttribute('data-confirm');
    if (!msg || form.dataset.confirmed === '1') return;

    e.preventDefault();
    pendingConfirmForm = form;
    var modal = document.getElementById('confirm-modal');
    if (!modal) {
      form.dataset.confirmed = '1';
      form.submit();
      return;
    }
    var msgEl = document.getElementById('confirm-modal-message');
    if (msgEl) msgEl.textContent = msg;
    openModal('confirm-modal');
  });

  var confirmBtn = document.getElementById('confirm-modal-submit');
  if (confirmBtn) {
    confirmBtn.addEventListener('click', function () {
      if (pendingConfirmForm) {
        pendingConfirmForm.dataset.confirmed = '1';
        pendingConfirmForm.submit();
        pendingConfirmForm = null;
      }
      closeModal(document.getElementById('confirm-modal'));
    });
  }

  /* 6. Live AJAX Entity Picker (Students & Books on Issue/Return Page) */
  function initSearchPickers() {
    document.querySelectorAll('[data-search-picker]').forEach(function (wrapper) {
      var endpoint = wrapper.getAttribute('data-endpoint');
      var type = wrapper.getAttribute('data-type');
      var input = wrapper.querySelector('input[type="text"]');
      var hiddenId = wrapper.querySelector('input[type="hidden"]');
      var resultsBox = wrapper.querySelector('.search-results');
      var summaryBox = wrapper.querySelector('.selected-summary');
      var timer = null;
      var requestNumber = 0;

      if (!input || !hiddenId || !resultsBox) return;

      function fetchResults(q) {
        var request = ++requestNumber;
        fetch(endpoint + '?type=' + encodeURIComponent(type) + '&q=' + encodeURIComponent(q), {
          headers: { 'Accept': 'application/json' }
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (request !== requestNumber || input.value.trim() !== q) return;
            resultsBox.textContent = '';
            if (!data.items || data.items.length === 0) {
              var empty = document.createElement('div');
              empty.className = 'search-result-item';
              empty.textContent = 'No matching records found.';
              resultsBox.appendChild(empty);
              resultsBox.hidden = false;
              return;
            }
            data.items.forEach(function (item) {
              var btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'search-result-item';

              var title = document.createElement('strong');
              title.textContent = item.label;
              var sub = document.createElement('span');
              sub.className = 'search-result-sub';
              sub.textContent = item.meta;

              btn.appendChild(title);
              btn.appendChild(sub);
              btn.addEventListener('click', function () {
                hiddenId.value = item.id;
                input.value = item.label;
                resultsBox.hidden = true;
                if (summaryBox) {
                  summaryBox.textContent = item.summary;
                  summaryBox.hidden = false;
                }
              });
              resultsBox.appendChild(btn);
            });
            resultsBox.hidden = false;
          })
          .catch(function () {
            resultsBox.hidden = true;
          });
      }

      input.addEventListener('input', function () {
        hiddenId.value = '';
        var q = input.value.trim();
        clearTimeout(timer);
        if (q.length < 1) {
          resultsBox.hidden = true;
          return;
        }
        timer = setTimeout(function () {
          fetchResults(q);
        }, 180);
      });

      document.addEventListener('click', function (ev) {
        if (!wrapper.contains(ev.target)) {
          resultsBox.hidden = true;
        }
      });
    });
  }

  /* 7. Native HTML5 Canvas Bar & Line Charts (Zero External Libraries) */
  function renderChart(canvas) {
    var raw = canvas.getAttribute('data-chart');
    if (!raw) return;
    var cfg;
    try {
      cfg = JSON.parse(raw);
    } catch (e) {
      return;
    }

    var rect = canvas.parentElement.getBoundingClientRect();
    var width = Math.max(280, Math.floor(rect.width));
    var height = Math.max(220, Math.floor(rect.height));
    var dpr = window.devicePixelRatio || 1;
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = width + 'px';
    canvas.style.height = height + 'px';

    var ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);

    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    var textColor = isDark ? '#94a3b8' : '#64748b';
    var gridColor = isDark ? 'rgba(148,163,184,0.14)' : 'rgba(15,23,42,0.08)';
    var colorA = isDark ? '#6366f1' : '#4338ca';
    var colorB = isDark ? '#38bdf8' : '#0f172a';

    var labels = cfg.labels || [];
    var seriesA = cfg.issued || [];
    var seriesB = cfg.returned || [];
    var maxVal = Math.max(4, Math.max.apply(null, seriesA.concat(seriesB, [0])));
    maxVal = Math.ceil(maxVal / 2) * 2;

    var pad = { top: 18, right: 16, bottom: 34, left: 36 };
    var plotW = width - pad.left - pad.right;
    var plotH = height - pad.top - pad.bottom;

    ctx.clearRect(0, 0, width, height);
    ctx.font = '11px "Plus Jakarta Sans", system-ui, sans-serif';

    // Horizontal grid lines & Y axis labels
    var ticks = 4;
    for (var t = 0; t <= ticks; t++) {
      var val = Math.round((maxVal / ticks) * t);
      var y = pad.top + plotH - (plotH * t) / ticks;
      ctx.strokeStyle = gridColor;
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(width - pad.right, y);
      ctx.stroke();

      ctx.fillStyle = textColor;
      ctx.textAlign = 'right';
      ctx.textBaseline = 'middle';
      ctx.fillText(String(val), pad.left - 8, y);
    }

    if (labels.length === 0) return;
    var slotW = plotW / labels.length;

    if (cfg.type === 'line') {
      function drawLine(values, strokeColor) {
        ctx.strokeStyle = strokeColor;
        ctx.lineWidth = 2.5;
        ctx.beginPath();
        values.forEach(function (v, idx) {
          var x = pad.left + slotW * idx + slotW / 2;
          var y = pad.top + plotH - (v / maxVal) * plotH;
          if (idx === 0) ctx.moveTo(x, y);
          else ctx.lineTo(x, y);
        });
        ctx.stroke();

        values.forEach(function (v, idx) {
          var x = pad.left + slotW * idx + slotW / 2;
          var y = pad.top + plotH - (v / maxVal) * plotH;
          ctx.fillStyle = strokeColor;
          ctx.beginPath();
          ctx.arc(x, y, 3.5, 0, Math.PI * 2);
          ctx.fill();
        });
      }
      drawLine(seriesA, colorA);
      drawLine(seriesB, colorB);
    } else {
      var barW = Math.min(20, Math.max(8, (slotW - 14) / 2));
      labels.forEach(function (_, idx) {
        var cx = pad.left + slotW * idx + slotW / 2;
        var hA = (seriesA[idx] / maxVal) * plotH;
        var hB = (seriesB[idx] / maxVal) * plotH;

        ctx.fillStyle = colorA;
        ctx.fillRect(cx - barW - 2, pad.top + plotH - hA, barW, hA);

        ctx.fillStyle = colorB;
        ctx.fillRect(cx + 2, pad.top + plotH - hB, barW, hB);
      });
    }

    // X axis labels
    ctx.fillStyle = textColor;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';
    labels.forEach(function (lbl, idx) {
      var x = pad.left + slotW * idx + slotW / 2;
      ctx.fillText(lbl, x, pad.top + plotH + 10);
    });
  }

  function renderAllCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach(renderChart);
  }

  window.addEventListener('resize', function () {
    clearTimeout(window._bnChartResize);
    window._bnChartResize = setTimeout(renderAllCharts, 140);
  });

  document.addEventListener('DOMContentLoaded', function () {
    initToasts();
    initSearchPickers();
    renderAllCharts();
  });
})();
